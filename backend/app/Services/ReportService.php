<?php

namespace App\Services;

use App\Enums\{OrderStatus, PaymentStatus};
use App\Models\{Inventory, Payment, StockMovement, User, VendorOrder};
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class ReportService
{
    public const MAX_REPORT_ROWS = 10000;
    public const VENDOR_TYPES = ['sales_summary','daily_sales','monthly_sales','inventory_status','low_stock_inventory','order_history','stock_movements','payment_transactions'];
    public const ADMIN_TYPES = ['marketplace_sales','vendor_performance','order_transactions','inventory_overview','payment_overview'];
    public const TIMEZONE = AnalyticsService::REPORTING_TIMEZONE;

    public function report(User $user, string $type, ?int $vendorId = null, array $filters = []): array
    {
        $isAdmin=$user->hasRole('administrator');
        if($isAdmin) {
            abort_if($vendorId!==null,403);
            $vendorId=null;
        } else {
            $ownedVendorId=$user->vendorProfile?->id;
            abort_unless($user->hasRole('vendor')&&$ownedVendorId!==null&&$user->vendorProfile?->status?->value==='approved',403);
            abort_if($vendorId!==null&&$vendorId!==$ownedVendorId,403);
            $vendorId=$ownedVendorId;
        }
        $this->assertType($type, $isAdmin);
        [$start, $end] = $this->window($filters,$type);
        $rows = $this->rows($type, $vendorId, $start, $end, $filters['status'] ?? null);
        return ['type'=>$type,'title'=>$this->title($type),'business_name'=>$vendorId ? ($user->vendorProfile?->business_name ?? 'Vendor') : 'ZyrTradeHub Marketplace','from'=>$start->format('Y-m-d'),'to'=>$end->format('Y-m-d'),'generated_at'=>now()->timezone(self::TIMEZONE)->format('M j, Y g:i A'),'summary'=>$this->summary($type,$rows),'columns'=>$this->columns($type),'rows'=>$rows];
    }

    public function preview(User $user, string $type, ?int $vendorId, array $filters = []): array
    {
        $report = $this->report($user,$type,$vendorId,$filters);
        $perPage=min(max((int)($filters['per_page']??25),1),100); $page=max((int)($filters['page']??1),1); $total=$report['rows']->count();
        $report['rows']=$report['rows']->forPage($page,$perPage)->values(); $report['pagination']=['current_page'=>$page,'per_page'=>$perPage,'total'=>$total,'last_page'=>max((int)ceil($total/$perPage),1)];
        return $report;
    }

    public function csv(User $user,string $type,?int $vendorId,array $filters=[]): \Generator
    {
        $report=$this->report($user,$type,$vendorId,$filters);
        yield $this->csvLine([$report['title'],$report['business_name']]); yield $this->csvLine(['Reporting period',$report['from'].' to '.$report['to']]);
        foreach($report['summary'] as $label=>$value) yield $this->csvLine([$label,$value]); yield $this->csvLine([]); yield $this->csvLine($report['columns']);
        foreach($report['rows'] as $row) yield $this->csvLine(array_map(fn($column)=>$row[$column]??'',$report['columns']));
    }

    private function rows(string $type,?int $vendorId,CarbonImmutable $start,CarbonImmutable $end,?string $status): Collection
    {
        $salesTypes=['sales_summary','daily_sales','monthly_sales','marketplace_sales','vendor_performance'];
        $orders=VendorOrder::query()->with(['vendor','order.customer.user'])->whereBetween(in_array($type,$salesTypes,true)?'updated_at':'created_at',[$start->utc(),$end->utc()])->when($vendorId,fn($q)=>$q->where('vendor_id',$vendorId))->when($status,fn($q)=>$q->where('status',$status));
        if(in_array($type,$salesTypes,true)) {
            if($type==='vendor_performance') {
                return $this->limited($orders)->groupBy('vendor_id')->map(function(Collection $vendorOrders){
                    $recognized=$vendorOrders->filter(fn($order)=>$order->status===OrderStatus::Completed&&$order->payment_status===PaymentStatus::Verified);
                    $gross=$vendorOrders->reject(fn($order)=>in_array($order->status,[OrderStatus::Cancelled,OrderStatus::Refunded],true));
                    return ['vendor'=>$vendorOrders->first()?->vendor?->business_name,'orders'=>$vendorOrders->count(),'gross_total'=>$this->money($gross->sum(fn($order)=>(float)$order->grand_total)),'recognized_sales'=>$this->money($recognized->sum(fn($order)=>(float)$order->subtotal))];
                })->values();
            }
            $rows=$this->limited($orders->where('status',OrderStatus::Completed->value)->where('payment_status',PaymentStatus::Verified->value))->map(fn($o)=>['date'=>$o->updated_at?->timezone(self::TIMEZONE)->format($type==='monthly_sales'?'Y-m':'Y-m-d'),'vendor'=>$o->vendor?->business_name,'order_number'=>$o->vendor_order_number,'orders'=>1,'merchandise'=>$this->money($o->subtotal),'delivery'=>$this->money($o->shipping_total),'grand_total'=>$this->money($o->grand_total),'status'=>$o->status?->value,'payment_status'=>$o->payment_status?->value]);
            if(in_array($type,['daily_sales','monthly_sales','marketplace_sales'],true)) return $this->aggregateSales($rows,$type==='monthly_sales'?'month':'date');
            return $this->aggregateSales($rows,'all');
        }
        if(in_array($type,['order_history','order_transactions'],true)) return $this->limited($orders)->map(fn($o)=>['order_number'=>$o->vendor_order_number,'vendor'=>$o->vendor?->business_name,'customer'=>$o->order?->customer?->user?->name,'date'=>$o->created_at?->timezone(self::TIMEZONE)->format('Y-m-d H:i'),'status'=>$o->status?->value,'payment_status'=>$o->payment_status?->value,'subtotal'=>$this->money($o->subtotal),'delivery'=>$this->money($o->shipping_total),'grand_total'=>$this->money($o->grand_total)]);
        if(in_array($type,['inventory_status','low_stock_inventory','inventory_overview'],true)) return $this->limited(Inventory::query()->with('product.vendor','product.unit')->when($vendorId,fn($q)=>$q->whereHas('product',fn($p)=>$p->where('vendor_id',$vendorId)))->when($type==='low_stock_inventory',fn($q)=>$q->whereColumn('quantity','<=','low_stock_threshold')->where('quantity','>',0))->when($status,fn($q)=>$this->inventoryStatus($q,$status)))->map(fn($i)=>['sku'=>$i->product?->sku,'product'=>$i->product?->name,'vendor'=>$i->product?->vendor?->business_name,'unit'=>$i->product?->unit?->name,'quantity'=>$i->quantity,'reserved'=>$i->reserved_quantity,'low_stock_threshold'=>$i->low_stock_threshold,'status'=>$i->quantity===0?'out_of_stock':($i->quantity<=$i->low_stock_threshold?'low_stock':'in_stock')]);
        if($type==='stock_movements') return $this->limited(StockMovement::query()->with('inventory.product.vendor','creator')->whereBetween('created_at',[$start->utc(),$end->utc()])->when($vendorId,fn($q)=>$q->whereHas('inventory.product',fn($p)=>$p->where('vendor_id',$vendorId)))->when($status,fn($q)=>$q->where('type',$status)))->map(fn($m)=>['date'=>$m->created_at?->timezone(self::TIMEZONE)->format('Y-m-d H:i'),'sku'=>$m->inventory?->product?->sku,'product'=>$m->inventory?->product?->name,'vendor'=>$m->inventory?->product?->vendor?->business_name,'type'=>$m->type?->value,'quantity_delta'=>$m->quantity_delta,'quantity_before'=>$m->quantity_before,'quantity_after'=>$m->quantity_after,'reason'=>$m->notes,'created_by'=>$m->creator?->name]);
        if(in_array($type,['payment_transactions','payment_overview'],true)) return $this->limited(Payment::query()->with('vendorOrder.vendor','vendorOrder.order.customer.user')->whereHas('vendorOrder',fn($q)=>$q->when($vendorId,fn($v)=>$v->where('vendor_id',$vendorId)))->whereBetween('created_at',[$start->utc(),$end->utc()])->when($status,fn($q)=>$q->where('status',$status)))->map(fn($p)=>['date'=>$p->created_at?->timezone(self::TIMEZONE)->format('Y-m-d H:i'),'order_number'=>$p->vendorOrder?->vendor_order_number,'vendor'=>$p->vendorOrder?->vendor?->business_name,'customer'=>$p->vendorOrder?->order?->customer?->user?->name,'method'=>$p->method_type,'status'=>$p->status?->value,'amount'=>$this->money($p->amount),'refunded'=>$this->money($p->refunded_amount)]);
        return collect();
    }

    private function summary(string $type,Collection $rows): array
    {
        if(in_array($type,['sales_summary','daily_sales','monthly_sales','marketplace_sales'],true)) return ['orders'=>(int)$rows->sum('orders'),'merchandise_sales'=>$this->money($rows->sum(fn($r)=>(float)$r['merchandise'])),'delivery_charges'=>$this->money($rows->sum(fn($r)=>(float)$r['delivery'])),'gross_total'=>$this->money($rows->sum(fn($r)=>(float)$r['grand_total']))];
        if($type==='vendor_performance') return ['orders'=>(int)$rows->sum('orders'),'gross_order_value'=>$this->money($rows->sum(fn($r)=>(float)$r['gross_total'])),'recognized_sales'=>$this->money($rows->sum(fn($r)=>(float)$r['recognized_sales']))];
        if(in_array($type,['payment_transactions','payment_overview'],true)) return ['records'=>$rows->count(),'payment_total'=>$this->money($rows->sum(fn($r)=>(float)$r['amount'])),'refunded_total'=>$this->money($rows->sum(fn($r)=>(float)$r['refunded']))];
        if(in_array($type,['inventory_status','low_stock_inventory','inventory_overview'],true)) return ['records'=>$rows->count(),'units_on_hand'=>(int)$rows->sum('quantity'),'units_reserved'=>(int)$rows->sum('reserved'),'low_stock_items'=>$rows->where('status','low_stock')->count(),'out_of_stock_items'=>$rows->where('status','out_of_stock')->count()];
        if($type==='stock_movements') return ['records'=>$rows->count(),'net_quantity_change'=>(int)$rows->sum('quantity_delta')];
        return ['records'=>$rows->count(),'merchandise_total'=>$this->money($rows->sum(fn($r)=>(float)$r['subtotal'])),'delivery_total'=>$this->money($rows->sum(fn($r)=>(float)$r['delivery'])),'order_total'=>$this->money($rows->sum(fn($r)=>(float)$r['grand_total']))];
    }
    private function columns(string $type): array { return match(true) { in_array($type,['daily_sales','monthly_sales'],true)=>['date','orders','merchandise','delivery','grand_total'], $type==='sales_summary'=>['orders','merchandise','delivery','grand_total'], $type==='marketplace_sales'=>['date','orders','merchandise','delivery','grand_total'], $type==='vendor_performance'=>['vendor','orders','gross_total','recognized_sales'], in_array($type,['order_history','order_transactions'],true)=>['order_number','vendor','customer','date','status','payment_status','subtotal','delivery','grand_total'], in_array($type,['inventory_status','low_stock_inventory','inventory_overview'],true)=>['sku','product','vendor','unit','quantity','reserved','low_stock_threshold','status'], $type==='stock_movements'=>['date','sku','product','vendor','type','quantity_delta','quantity_before','quantity_after','reason','created_by'], default=>['date','order_number','vendor','customer','method','status','amount','refunded'] }; }
    private function title(string $type): string { return ucwords(str_replace('_',' ',$type)); }
    private function assertType(string $type,bool $admin): void { abort_unless(in_array($type,$admin?self::ADMIN_TYPES:self::VENDOR_TYPES,true),404); }
    private function window(array $filters,string $type): array { $today=CarbonImmutable::now(self::TIMEZONE); $start=isset($filters['from'])?CarbonImmutable::parse($filters['from'],self::TIMEZONE)->startOfDay():( $type==='monthly_sales'?$today->subMonths(11)->startOfMonth():($type==='daily_sales'?$today->subDays(13)->startOfDay():$today->subDays(30)->startOfDay()) ); $end=isset($filters['to'])?CarbonImmutable::parse($filters['to'],self::TIMEZONE)->endOfDay():($type==='monthly_sales'?$today->endOfMonth():$today->endOfDay()); abort_if($end->lt($start),422,'The reporting period end must be on or after its start.'); abort_if($end->gt($start->addDays(366)),422,'The reporting period cannot exceed 366 days.'); return [$start,$end]; }
    private function csvLine(array $values): string { $h=fopen('php://memory','w+'); fputcsv($h,array_map(fn($v)=>$this->safeCsv($v),$values)); rewind($h); return stream_get_contents($h); }
    private function safeCsv(mixed $value): string { $value=(string)$value; return !is_numeric($value) && preg_match('/^[\s\x00-\x1F]*[=+\-@]/',$value) ? "'" . $value : $value; }
    private function money(mixed $value): string { return number_format((float)$value,2,'.',''); }

    private function aggregateSales(Collection $rows,string $group): Collection
    {
        $key=match($group){'month'=>'date','date'=>'date','vendor'=>'vendor',default=>'all'};
        $groups=$group==='all'?collect(['all'=>$rows]):$rows->groupBy($key);
        return $groups->map(function(Collection $bucket,$label) use($group){
            $result=['orders'=>(int)$bucket->sum('orders'),'merchandise'=>$this->money($bucket->sum(fn($row)=>(float)$row['merchandise'])),'delivery'=>$this->money($bucket->sum(fn($row)=>(float)$row['delivery'])),'grand_total'=>$this->money($bucket->sum(fn($row)=>(float)$row['grand_total']))];
            if($group==='date'||$group==='month') $result=['date'=>$label]+$result;
            if($group==='vendor') $result=['vendor'=>$label]+$result;
            return $result;
        })->values();
    }

    private function limited($query): Collection
    {
        $rows=$query->limit(self::MAX_REPORT_ROWS+1)->get();
        abort_if($rows->count()>self::MAX_REPORT_ROWS,422,'The report contains too many rows. Narrow the date range or filters.');
        return $rows;
    }

    private function inventoryStatus($query,string $status)
    {
        return match($status){'out_of_stock'=>$query->where('quantity',0),'low_stock'=>$query->whereColumn('quantity','<=','low_stock_threshold')->where('quantity','>',0),'in_stock'=>$query->whereColumn('quantity','>','low_stock_threshold'),default=>$query};
    }
}
