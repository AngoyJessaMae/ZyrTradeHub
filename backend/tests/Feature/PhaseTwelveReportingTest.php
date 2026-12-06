<?php

namespace Tests\Feature;

use App\Enums\{OrderStatus,PaymentStatus,VendorStatus};
use App\Models\{AuditLog,Category,CustomerProfile,Inventory,Order,Payment,Product,Role,Unit,User,VendorOrder,VendorProfile};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseTwelveReportingTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        $roles=[]; foreach(['administrator','vendor','customer'] as $slug) $roles[$slug]=Role::create(['name'=>ucfirst($slug),'slug'=>$slug]);
        $admin=User::factory()->create(['role_id'=>$roles['administrator']->id]); $vendorUser=User::factory()->create(['role_id'=>$roles['vendor']->id]); $otherUser=User::factory()->create(['role_id'=>$roles['vendor']->id]); $customer=User::factory()->create(['role_id'=>$roles['customer']->id]);
        $customerProfile=CustomerProfile::create(['user_id'=>$customer->id,'customer_number'=>'CUS-'.Str::random(8)]);
        $vendor=VendorProfile::create(['user_id'=>$vendorUser->id,'business_name'=>'Report Vendor','slug'=>'report-vendor','status'=>VendorStatus::Approved]); $other=VendorProfile::create(['user_id'=>$otherUser->id,'business_name'=>'Other Vendor','slug'=>'other-vendor','status'=>VendorStatus::Approved]);
        $category=Category::create(['name'=>'Report Category','slug'=>'report-category']); $unit=Unit::create(['name'=>'Box','abbreviation'=>'bx']);
        $product=Product::create(['vendor_id'=>$vendor->id,'category_id'=>$category->id,'unit_id'=>$unit->id,'sku'=>'REP-001','name'=>'=HYPERLINK("bad")','slug'=>'report-product','price'=>25,'status'=>'active']); Inventory::create(['product_id'=>$product->id,'quantity'=>4,'reserved_quantity'=>0,'low_stock_threshold'=>1]);
        $this->order($vendor,$customerProfile,100,20,'2026-01-03 10:00:00'); $this->order($other,$customerProfile,200,30,'2026-01-04 10:00:00');
        return [$admin,$vendorUser,$otherUser,$vendor,$product];
    }
    private function order(VendorProfile $vendor,CustomerProfile $customer,float $subtotal,float $shipping,string $date,OrderStatus $status=OrderStatus::Completed,PaymentStatus $paymentStatus=PaymentStatus::Verified): void
    {
        $order=Order::create(['customer_id'=>$customer->id,'order_number'=>'ORD-'.Str::upper(Str::random(8)),'status'=>$status,'payment_status'=>$paymentStatus,'fulfillment_status'=>'delivered','subtotal'=>$subtotal,'shipping_total'=>$shipping,'grand_total'=>$subtotal+$shipping,'placed_at'=>$date]);
        $vo=VendorOrder::create(['order_id'=>$order->id,'vendor_id'=>$vendor->id,'vendor_order_number'=>'VOR-'.Str::upper(Str::random(8)),'status'=>$status,'payment_status'=>$paymentStatus,'fulfillment_status'=>'delivered','subtotal'=>$subtotal,'shipping_total'=>$shipping,'grand_total'=>$subtotal+$shipping]);
        Payment::create(['vendor_order_id'=>$vo->id,'method_type'=>'bank_transfer','status'=>$paymentStatus,'amount'=>$subtotal+$shipping,'refunded_amount'=>0]);
        VendorOrder::withoutTimestamps(fn()=> $vo->forceFill(['created_at'=>$date,'updated_at'=>$date])->save());
    }
    public function test_daily_and_monthly_sales_are_aggregated_into_reporting_buckets(): void
    {
        [, $vendorUser,, $vendor] = $this->data();
        $customer = CustomerProfile::firstOrFail();
        $this->order($vendor, $customer, 50, 10, '2026-01-03 15:00:00');

        $daily = $this->actingAs($vendorUser)->getJson('/api/vendor/reports/daily_sales?from=2026-01-01&to=2026-01-31')->assertOk()->json();
        $this->assertCount(1, $daily['rows']);
        $this->assertSame('2026-01-03', $daily['rows'][0]['date']);
        $this->assertSame(2, $daily['rows'][0]['orders']);
        $this->assertSame('150.00', $daily['summary']['merchandise_sales']);
        $this->assertSame('30.00', $daily['summary']['delivery_charges']);

        $monthly = $this->getJson('/api/vendor/reports/monthly_sales?from=2026-01-01&to=2026-01-31')->assertOk()->json();
        $this->assertCount(1, $monthly['rows']);
        $this->assertSame('2026-01', $monthly['rows'][0]['date']);
        $this->assertSame(2, $monthly['rows'][0]['orders']);
        $this->assertSame('180.00', $monthly['summary']['gross_total']);
    }
    public function test_vendor_filters_totals_and_isolation(): void
    {
        [$admin,$vendorUser,$otherUser,$vendor,$product]=$this->data();
        $response=$this->actingAs($vendorUser)->getJson('/api/vendor/reports/sales_summary?from=2026-01-01&to=2026-01-31');
        $response->assertOk()->assertJsonPath('summary.merchandise_sales','100.00')->assertJsonPath('summary.delivery_charges','20.00');
        $this->assertCount(1,$response->json('rows')); $this->actingAs($otherUser)->getJson('/api/vendor/reports/sales_summary?from=2026-01-01&to=2026-01-31')->assertOk()->assertJsonMissing(['Report Vendor'])->assertJsonPath('summary.merchandise_sales','200.00');
        $this->actingAs($admin)->getJson('/api/vendor/reports/sales_summary')->assertForbidden();
    }

    public function test_report_service_rejects_a_mismatched_vendor_scope(): void
    {
        [, $vendorUser,,, $vendor] = $this->data();
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(\App\Services\ReportService::class)->report($vendorUser,'order_history',$vendor->id+1);
    }

    public function test_admin_marketplace_sales_and_vendor_performance_totals_are_aggregated(): void
    {
        [$admin,,, $vendor] = $this->data();
        $this->order($vendor,CustomerProfile::firstOrFail(),40,5,'2026-01-05 10:00:00',OrderStatus::Cancelled);
        $payload=$this->actingAs($admin)->getJson('/api/admin/reports/marketplace_sales?from=2026-01-01&to=2026-01-31')->assertOk()->json();
        $this->assertSame(2,$payload['summary']['orders']);
        $this->assertSame('300.00',$payload['summary']['merchandise_sales']);
        $this->assertSame('350.00',$payload['summary']['gross_total']);
        $this->assertCount(2,$payload['rows']);

        $performance=$this->getJson('/api/admin/reports/vendor_performance?from=2026-01-01&to=2026-01-31')->assertOk()->json();
        $this->assertCount(2,$performance['rows']);
        $this->assertSame(3,$performance['summary']['orders']);
        $this->assertSame('350.00',$performance['summary']['gross_order_value']);
        $this->assertSame('300.00',$performance['summary']['recognized_sales']);
        $vendorStats=collect($performance['rows'])->firstWhere('vendor',$vendor->business_name);
        $this->assertSame(2,$vendorStats['orders']);
        $this->assertSame('100.00',$vendorStats['recognized_sales']);
    }

    public function test_report_filters_validate_period_and_status_by_report_type(): void
    {
        [, $vendorUser] = $this->data();
        $this->actingAs($vendorUser)->getJson('/api/vendor/reports/order_history?from=2026-01-02&to=2026-01-01')->assertUnprocessable();
        $this->getJson('/api/vendor/reports/order_history?from=2024-01-01&to=2026-01-02')->assertUnprocessable();
        $this->getJson('/api/vendor/reports/order_history?status=verified')->assertUnprocessable();
        $this->getJson('/api/vendor/reports/order_history?from=2026-01-01&to=2026-01-31&status=completed')->assertOk()->assertJsonPath('summary.records',1)->assertJsonPath('summary.order_total','120.00');
    }

    public function test_low_stock_report_excludes_out_of_stock_inventory(): void
    {
        [, $vendorUser,,, $product] = $this->data();
        $lowStock=Product::create(['vendor_id'=>$product->vendor_id,'category_id'=>$product->category_id,'unit_id'=>$product->unit_id,'sku'=>'REP-LOW','name'=>'Low stock item','slug'=>'rep-low','price'=>10,'status'=>'active']);
        $outOfStock=Product::create(['vendor_id'=>$product->vendor_id,'category_id'=>$product->category_id,'unit_id'=>$product->unit_id,'sku'=>'REP-OUT','name'=>'Out of stock item','slug'=>'rep-out','price'=>10,'status'=>'active']);
        Inventory::create(['product_id'=>$lowStock->id,'quantity'=>1,'reserved_quantity'=>0,'low_stock_threshold'=>2]);
        Inventory::create(['product_id'=>$outOfStock->id,'quantity'=>0,'reserved_quantity'=>0,'low_stock_threshold'=>2]);

        $payload=$this->actingAs($vendorUser)->getJson('/api/vendor/reports/low_stock_inventory')->assertOk()->json();
        $this->assertCount(1,$payload['rows']);
        $this->assertSame('Low stock item',$payload['rows'][0]['product']);
        $this->assertSame(1,$payload['summary']['low_stock_items']);
    }

    public function test_preview_paginates_and_admin_export_is_role_protected(): void
    {
        [$admin,$vendorUser,,, $product] = $this->data();
        $this->order($product->vendor,CustomerProfile::firstOrFail(),50,10,'2026-01-05 10:00:00');

        $this->actingAs($vendorUser)->get('/vendor/reports')->assertOk()->assertSee('data-report-page',false)->assertSee('Download CSV')->assertSee('Download PDF');
        $page=$this->getJson('/api/vendor/reports/order_history?from=2026-01-01&to=2026-01-31&per_page=1&page=2')->assertOk()->json();
        $this->assertCount(1,$page['rows']);
        $this->assertSame(2,$page['pagination']['current_page']);
        $this->assertSame(2,$page['pagination']['total']);

        $this->get('/admin/reports/marketplace_sales.csv?from=2026-01-01&to=2026-01-31')->assertForbidden();
        $csv=$this->actingAs($admin)->get('/admin/reports/marketplace_sales.csv?from=2026-01-01&to=2026-01-31')->assertOk();
        $this->assertStringContainsString('ZyrTradeHub Marketplace',$csv->streamedContent());
        $this->assertStringContainsString('410.00',$csv->streamedContent());
    }

    public function test_csv_and_pdf_exports_are_authorized_and_csv_neutralizes_formula_text(): void
    {
        [, $vendorUser,,,$product]=$this->data();
        $csv=$this->actingAs($vendorUser)->get('/vendor/reports/inventory_status.csv'); $csv->assertOk()->assertHeader('content-type','text/csv; charset=UTF-8'); $this->assertStringContainsString("'=HYPERLINK",$csv->streamedContent());
        $this->assertStringContainsString('REP-001',$csv->streamedContent());
        $this->assertStringContainsString('Report Vendor',$csv->streamedContent());
        $this->assertStringNotContainsString('Other Vendor',$csv->streamedContent());
        $orders=$this->get('/vendor/reports/order_history.csv?from=2026-01-01&to=2026-01-31');
        $orders->assertOk();
        $this->assertStringContainsString('Report Vendor',$orders->streamedContent());
        $this->assertStringNotContainsString('Other Vendor',$orders->streamedContent());
        $pdf=$this->get('/vendor/reports/inventory_status.pdf'); $pdf->assertOk()->assertHeader('content-type','application/pdf');
        $this->assertStringStartsWith('%PDF-',$pdf->getContent());
        $html=view('reports.pdf',app(\App\Services\ReportService::class)->report($vendorUser,'inventory_status',$vendorUser->vendorProfile->id))->render();
        $this->assertStringContainsString('Report Vendor',$html);
        $this->assertStringContainsString('REP-001',$html);
        $this->assertStringContainsString('ZyrTradeHub',$html);
        $this->assertSame(2,AuditLog::where('action','report.export.csv')->count());
        $this->assertSame(1,AuditLog::where('action','report.export.pdf')->count());
        $this->app['auth']->forgetGuards();
        $this->get('/vendor/reports/inventory_status.csv')->assertRedirect('/login');
    }
}
