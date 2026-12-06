<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Models\{Category, Product, ProductImage, Unit};
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VendorProductController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    private function vendor(Request $request) { return $request->user()->vendorProfile; }
    private function owned(Request $request, Product $product): Product { abort_unless($product->vendor_id === $this->vendor($request)->id, 403); return $product; }
    private function fields(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'name'=>['required','string','max:180'], 'sku'=>['required','string','max:80', Rule::unique('products','sku')->ignore($product?->id)],
            'category_id'=>['required','integer','exists:categories,id'], 'unit_id'=>['required','integer','exists:units,id'],
            'price'=>['required','numeric','min:0'], 'minimum_order_quantity'=>['required','integer','min:1','max:1000000'],
            'initial_inventory'=>['nullable','integer','min:0','max:1000000000'], 'low_stock_threshold'=>['nullable','integer','min:0','max:1000000000'],
            'description'=>['nullable','string','max:5000'], 'status'=>['nullable', Rule::in([ProductStatus::Draft->value,ProductStatus::Active->value,ProductStatus::Archived->value])],
        ]);
    }
    public function index(Request $request)
    {
        $vendor = $this->vendor($request);
        $query = Product::with(['category','unit','inventory','images'])->where('vendor_id',$vendor->id);
        if ($request->filled('q')) $query->where(fn($q) => $q->where('name','like','%'.$request->q.'%')->orWhere('sku','like','%'.$request->q.'%'));
        if ($request->filled('status')) $query->where('status',$request->status);
        if ($request->filled('category_id')) $query->where('category_id',$request->category_id);
        $sorts = ['name'=>'name','newest'=>'created_at','price_asc'=>'price','price_desc'=>'price'];
        $sort = $request->get('sort','newest'); $query->orderBy($sorts[$sort] ?? 'created_at', $sort === 'price_desc' ? 'desc' : ($sort === 'newest' ? 'desc' : 'asc'));
        return view('vendor/products/index',['products'=>$query->paginate(12)->withQueryString(),'categories'=>Category::where('is_active',true)->orderBy('name')->get(),'units'=>Unit::orderBy('name')->get()]);
    }
    public function create(Request $request) { $this->authorize('create', Product::class); return view('vendor/products/form',['product'=>new Product,'categories'=>Category::where('is_active',true)->orderBy('name')->get(),'units'=>Unit::orderBy('name')->get()]); }
    public function store(Request $request)
    {
        $this->authorize('create', Product::class); $data = $this->fields($request); $vendor = $this->vendor($request);
        $product = DB::transaction(function() use ($data,$vendor) {
            $product = $vendor->products()->create([...$data,'slug'=>Str::slug($data['name']).'-'.Str::lower(Str::random(8)),'status'=>$data['status'] ?? ProductStatus::Draft->value]);
            $product->inventory()->create(['quantity'=>(int)($data['initial_inventory'] ?? 0),'reserved_quantity'=>0,'low_stock_threshold'=>(int)($data['low_stock_threshold'] ?? 5)]);
            return $product;
        });
        return redirect()->route('vendor.products.show',$product)->with('success','Product created with initial inventory.');
    }
    public function show(Request $request, Product $product) { $product=$this->owned($request,$product); $this->authorize('view',$product); $product->load(['category','unit','inventory.movements.creator','images']); return view('vendor/products/show',compact('product')); }
    public function edit(Request $request, Product $product) { $product=$this->owned($request,$product); $this->authorize('update',$product); return view('vendor/products/form',['product'=>$product,'categories'=>Category::where('is_active',true)->orderBy('name')->get(),'units'=>Unit::orderBy('name')->get()]); }
    public function update(Request $request, Product $product)
    {
        $product=$this->owned($request,$product); $this->authorize('update',$product); $product->update($this->fields($request,$product)); return redirect()->route('vendor.products.show',$product)->with('success','Product updated.');
    }
    public function publish(Request $request, Product $product) { $product=$this->owned($request,$product); $this->authorize('update',$product); $product->update(['status'=>ProductStatus::Active]); return back()->with('success','Product published.'); }
    public function archive(Request $request, Product $product) { $product=$this->owned($request,$product); $this->authorize('delete',$product); DB::transaction(function() use($request,$product){$locked=Product::lockForUpdate()->findOrFail($product->id);$locked->update(['status'=>ProductStatus::Archived]);$this->audit->record($request->user(),'product.archived',$locked,'success',['status'=>ProductStatus::Archived->value]);}); return back()->with('success','Product archived.'); }
    public function uploadImage(Request $request, Product $product)
    {
        $product=$this->owned($request,$product); $this->authorize('update',$product);
        $data=$request->validate(['image'=>['required','file','image','mimes:jpg,jpeg,png,webp','max:5120'],'alt_text'=>['nullable','string','max:180']]);
        $file=$data['image']; $path='vendors/'.$this->vendor($request)->id.'/products/'.$product->id; $filename=(string) Str::uuid().'.'.$file->extension();
        $stored=Storage::disk('public')->putFileAs($path,$file,$filename); abort_unless($stored,500,'Unable to store image.');
        $product->images()->create(['path'=>$stored,'alt_text'=>$data['alt_text'] ?? $product->name,'is_primary'=>!$product->images()->exists(),'sort_order'=>$product->images()->count()]);
        return back()->with('success','Product image uploaded.');
    }
    public function removeImage(Request $request, ProductImage $image)
    {
        $product=$this->owned($request,$image->product); $this->authorize('update',$product); Storage::disk('public')->delete($image->path); $image->delete();
        if (!$product->images()->where('is_primary',true)->exists()) $product->images()->latest('id')->first()?->update(['is_primary'=>true]);
        return back()->with('success','Product image removed.');
    }
    public function primaryImage(Request $request, ProductImage $image)
    {
        $product=$this->owned($request,$image->product); $this->authorize('update',$product); DB::transaction(fn()=>[$product->images()->update(['is_primary'=>false]),$image->update(['is_primary'=>true])]);
        return back()->with('success','Primary image updated.');
    }
}
