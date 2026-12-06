<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\AuditLog;
use App\Enums\StockMovementType;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}
    public function vendorPage() { Gate::authorize('vendor-report', [auth()->user()->vendorProfile?->id]); return view('reports.index', ['admin'=>false,'types'=>ReportService::VENDOR_TYPES]); }
    public function adminPage() { Gate::authorize('admin-report'); return view('reports.index', ['admin'=>true,'types'=>ReportService::ADMIN_TYPES]); }
    public function data(Request $request, string $type) { [$user,$vendorId,$filters]=$this->scope($request,$type); return response()->json($this->reports->preview($user,$type,$vendorId,$filters)); }
    public function csv(Request $request, string $type) { [$user,$vendorId,$filters]=$this->scope($request,$type); $this->audit($user,'csv',$type,$filters); return response()->streamDownload(function() use($user,$type,$vendorId,$filters){ foreach($this->reports->csv($user,$type,$vendorId,$filters) as $line) echo $line; }, $type.'-'.now()->format('YmdHis').'.csv', ['Content-Type'=>'text/csv; charset=UTF-8']); }
    public function pdf(Request $request, string $type) { [$user,$vendorId,$filters]=$this->scope($request,$type); $this->audit($user,'pdf',$type,$filters); $report=$this->reports->report($user,$type,$vendorId,$filters); return Pdf::loadView('reports.pdf',$report)->setPaper('a4','landscape')->download($type.'-'.now()->format('YmdHis').'.pdf'); }
    private function scope(Request $request,string $type): array
    {
        $user=$request->user();
        $admin=$user->hasRole('administrator');
        $vendorId=$admin?null:$user->vendorProfile?->id;
        $admin?Gate::authorize('admin-report'):Gate::authorize('vendor-report',[$vendorId]);
        abort_unless(in_array($type,$admin?ReportService::ADMIN_TYPES:ReportService::VENDOR_TYPES,true),404);
        $statuses=match(true) {
            $type==='stock_movements'=>array_map(fn($status)=>$status->value,StockMovementType::cases()),
            str_contains($type,'inventory')=>['in_stock','low_stock','out_of_stock'],
            str_contains($type,'payment')=>['pending','submitted','verified','failed','partially_refunded','refunded'],
            default=>['pending','confirmed','processing','completed','cancelled','refunded'],
        };
        $data=$request->validate([
            'from'=>['nullable','date_format:Y-m-d'],
            'to'=>['nullable','date_format:Y-m-d','after_or_equal:from'],
            'status'=>['nullable',Rule::in($statuses)],
            'period'=>['nullable',Rule::in(['daily','monthly'])],
            'page'=>['nullable','integer','min:1'],
            'per_page'=>['nullable','integer','min:1','max:100'],
        ]);
        return [$user,$vendorId,$data];
    }
    private function audit($user,string $format,string $type,array $filters): void { AuditLog::create(['user_id'=>$user->id,'action'=>'report.export.'.$format,'auditable_type'=>self::class,'auditable_id'=>null,'new_values'=>['report_type'=>$type,'filters'=>array_intersect_key($filters,array_flip(['from','to','status','period']))],'ip_address'=>request()->ip(),'user_agent'=>substr((string)request()->userAgent(),0,255),'created_at'=>now()]); }
}
