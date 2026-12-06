<?php

namespace Tests\Feature;

use App\Enums\{OrderStatus, PaymentStatus, VendorStatus};
use App\Models\{Category, CustomerProfile, Inventory, Order, OrderItem, Payment, Product, Role, Unit, User, VendorOrder, VendorProfile};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseElevenAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function setupAnalytics(): array
    {
        $adminRole = Role::create(['name' => 'Administrator', 'slug' => 'administrator']); $vendorRole = Role::create(['name' => 'Vendor', 'slug' => 'vendor']); $customerRole = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]); $vendorUser = User::factory()->create(['role_id' => $vendorRole->id]); $otherVendorUser = User::factory()->create(['role_id' => $vendorRole->id]); $customer = User::factory()->create(['role_id' => $customerRole->id]);
        CustomerProfile::create(['user_id' => $customer->id, 'customer_number' => 'CUS-'.Str::random(8)]);
        $vendor = VendorProfile::create(['user_id' => $vendorUser->id, 'business_name' => 'Analytics Vendor', 'slug' => 'analytics-vendor', 'status' => VendorStatus::Approved]); $otherVendor = VendorProfile::create(['user_id' => $otherVendorUser->id, 'business_name' => 'Other Analytics Vendor', 'slug' => 'other-analytics-vendor', 'status' => VendorStatus::Approved]);
        $category = Category::create(['name' => 'Analytics', 'slug' => 'analytics']); $unit = Unit::create(['name' => 'Analytics Piece', 'abbreviation' => 'an']);
        $product = Product::create(['vendor_id' => $vendor->id, 'category_id' => $category->id, 'unit_id' => $unit->id, 'sku' => 'AN-001', 'name' => 'Analytics Product', 'slug' => 'analytics-product', 'price' => 10, 'status' => 'active']); Inventory::create(['product_id' => $product->id, 'quantity' => 10, 'reserved_quantity' => 0, 'low_stock_threshold' => 2]);
        return [$admin, $vendorUser, $otherVendorUser, $customer, $vendor, $otherVendor, $product];
    }

    private function vendorOrder(VendorProfile $vendor, User $customer, string $status, string $paymentStatus, float $subtotal, float $shipping, string $date): VendorOrder
    {
        $order = Order::create(['customer_id' => CustomerProfile::where('user_id', $customer->id)->value('id'), 'order_number' => 'ORD-'.Str::upper(Str::random(8)), 'status' => $status, 'payment_status' => $paymentStatus, 'fulfillment_status' => 'unfulfilled', 'subtotal' => $subtotal, 'shipping_total' => $shipping, 'grand_total' => $subtotal + $shipping, 'placed_at' => $date]);
        Order::withoutTimestamps(fn () => $order->forceFill(['created_at' => $date, 'updated_at' => $date])->save());
        $vendorOrder = VendorOrder::create(['order_id' => $order->id, 'vendor_id' => $vendor->id, 'vendor_order_number' => 'VOR-'.Str::upper(Str::random(8)), 'status' => $status, 'payment_status' => $paymentStatus, 'fulfillment_status' => 'unfulfilled', 'subtotal' => $subtotal, 'shipping_total' => $shipping, 'grand_total' => $subtotal + $shipping]);
        VendorOrder::withoutTimestamps(fn () => $vendorOrder->forceFill(['created_at' => $date, 'updated_at' => $date])->save());
        $payment = Payment::create(['vendor_order_id' => $vendorOrder->id, 'method_type' => 'bank_transfer', 'status' => $paymentStatus, 'amount' => $subtotal + $shipping, 'refunded_amount' => 0]);
        Order::withoutTimestamps(fn () => $vendorOrder->order->forceFill(['updated_at' => $date])->save());
        return $vendorOrder;
    }

    public function test_vendor_revenue_isolated_and_zero_filled_with_delivery_separate(): void
    {
        [, $vendorUser, $otherVendorUser, $customer, $vendor, $otherVendor, $product] = $this->setupAnalytics();
        $recognized = $this->vendorOrder($vendor, $customer, OrderStatus::Completed->value, PaymentStatus::Verified->value, 100, 20, '2026-01-01 02:00:00');
        $this->vendorOrder($vendor, $customer, OrderStatus::Cancelled->value, PaymentStatus::Verified->value, 500, 40, '2026-01-02 02:00:00');
        $this->vendorOrder($vendor, $customer, OrderStatus::Completed->value, PaymentStatus::Submitted->value, 300, 30, '2026-01-03 02:00:00');
        $this->vendorOrder($otherVendor, $customer, OrderStatus::Completed->value, PaymentStatus::Verified->value, 900, 90, '2026-01-01 02:00:00');
        OrderItem::create(['vendor_order_id' => $recognized->id, 'product_id' => $product->id, 'product_name_snapshot' => $product->name, 'sku_snapshot' => $product->sku, 'unit_price' => 10, 'quantity' => 10, 'line_total' => 100]);
        $payload = $this->actingAs($vendorUser)->getJson(route('analytics.vendor', ['period' => 'daily', 'from' => '2026-01-01', 'to' => '2026-01-03']))->assertOk()->json();
        $this->assertSame('100.00', $payload['metrics']['recognized_merchandise_sales']); $this->assertSame('20.00', $payload['metrics']['delivery_charges']);
        $this->assertSame(['Jan 1', 'Jan 2', 'Jan 3'], $payload['charts']['revenue']['labels']); $this->assertSame([100, 0, 0], $payload['charts']['revenue']['datasets'][0]['data']); $this->assertSame([20, 0, 0], $payload['charts']['revenue']['datasets'][1]['data']);
        $this->assertSame('Analytics Product', $payload['best_selling'][0]['name']);
        $this->actingAs($otherVendorUser)->getJson(route('analytics.vendor', ['from' => '2026-01-01', 'to' => '2026-01-03']))->assertOk()->assertJsonPath('metrics.recognized_merchandise_sales', '900.00');
    }

    public function test_administrator_totals_and_status_distribution_are_database_derived(): void
    {
        [$admin, , $otherVendorUser, $customer, $vendor, $otherVendor] = $this->setupAnalytics();
        $this->vendorOrder($vendor, $customer, OrderStatus::Completed->value, PaymentStatus::Verified->value, 100, 20, '2026-01-01 02:00:00');
        $this->vendorOrder($otherVendor, $customer, OrderStatus::Pending->value, PaymentStatus::Pending->value, 50, 10, '2026-01-02 02:00:00');
        $payload = $this->actingAs($admin)->getJson(route('analytics.admin', ['period' => 'monthly', 'from' => '2026-01-01', 'to' => '2026-02-28']))->assertOk()->json();
        $this->assertSame(2, $payload['metrics']['total_vendor_orders']); $this->assertSame('180.00', $payload['metrics']['gross_order_value']); $this->assertSame('100.00', $payload['metrics']['recognized_marketplace_sales']); $this->assertSame('20.00', $payload['metrics']['delivery_charges']);
        $this->assertSame(['Jan 2026', 'Feb 2026'], $payload['charts']['sales']['labels']); $this->assertSame([100, 0], $payload['charts']['sales']['datasets'][0]['data']);
        $this->assertSame(2, $payload['metrics']['active_vendors']);
        $this->actingAs($otherVendorUser)->getJson(route('analytics.admin'))->assertForbidden();
    }
}
