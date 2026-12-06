<?php

namespace App\Http\Controllers;

use App\Enums\StockMovementType;
use App\Models\{Inventory, Product};
use App\Notifications\LowStockNotification;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class VendorInventoryController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    private function vendor(Request $request) { return $request->user()->vendorProfile; }
    public function index(Request $request)
    {
        $query=Inventory::with('product')->whereHas('product',fn($q)=>$q->where('vendor_id',$this->vendor($request)->id));
        if($request->filled('q')) $query->whereHas('product',fn($q)=>$q->where('name','like','%'.$request->q.'%')->orWhere('sku','like','%'.$request->q.'%'));
        if($request->get('status')==='in_stock') $query->whereColumn('quantity','>','low_stock_threshold');
        if($request->get('status')==='low') $query->whereColumn('quantity','<=','low_stock_threshold')->where('quantity','>',0);
        if($request->get('status')==='out') $query->where('quantity',0);
        return view('vendor/inventory/index',['inventories'=>$query->latest()->paginate(15)->withQueryString()]);
    }
    public function adjust(Request $request, Inventory $inventory)
    {
        abort_unless($inventory->product()->where('vendor_id',$this->vendor($request)->id)->exists(),403); $this->authorize('update',$inventory);
        $data=$request->validate(['type'=>['required',Rule::in(['restock','adjustment'])],'quantity'=>['required','integer','not_in:0','between:-1000000,1000000'],'reason'=>['required','string','min:3','max:500']]);
        if($data['type']==='restock' && $data['quantity']<1) return response()->json(['message'=>'Restock quantity must be positive.'],422);
        $result=DB::transaction(function() use($request,$inventory,$data) {
            $locked=Inventory::whereKey($inventory->id)->lockForUpdate()->firstOrFail(); $before=$locked->quantity; $after=$before+(int)$data['quantity'];
            if($after<0 || $after<$locked->reserved_quantity) return response()->json(['message'=>'Stock cannot become negative or fall below reserved quantity.'],422);
            $locked->update(['quantity'=>$after,'last_counted_at'=>now()]);
            $locked->movements()->create(['created_by'=>$request->user()->id,'type'=>$data['type']==='restock'?StockMovementType::Receipt->value:StockMovementType::Adjustment->value,'quantity_delta'=>$data['quantity'],'quantity_before'=>$before,'quantity_after'=>$after,'notes'=>$data['reason']]);
            $product=$locked->product()->with('vendor.user')->first();
            $notificationKind=$after===0&&$before>0?'out_of_stock':($before>$locked->low_stock_threshold&&$after<=$locked->low_stock_threshold&&$after>0?'low_stock':null);
            if($notificationKind) {
                $vendorUser=$product->vendor->user;
                $already=$vendorUser->notifications()->where('type',LowStockNotification::class)->whereNull('read_at')->where('data->inventory_id',$locked->id)->where('data->kind',$notificationKind)->exists();
                if(!$already) $vendorUser->notify(new LowStockNotification($product,$locked));
            }
            $this->audit->record($request->user(),'inventory.adjusted',$locked,'success',['movement_type'=>$data['type'],'quantity_delta'=>(int)$data['quantity'],'quantity_before'=>$before,'quantity_after'=>$after]);
            return response()->json(['message'=>'Inventory updated.','inventory'=>$locked->fresh('product'),'movement'=>$locked->movements()->latest()->first()]);
        });
        return $result;
    }
}
