<?php

namespace Tests\Feature;

use App\Enums\VendorStatus;
use App\Models\{Category,CustomerProfile,Inventory,Order,OrderItem,Payment,PaymentSubmission,Product,Role,Unit,User,VendorOrder,VendorProfile};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PhaseTwoDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase_two_schema_and_clean_development_seed_are_available(): void
    {
        $tables = [
            'roles', 'users', 'vendor_profiles', 'customer_profiles', 'addresses', 'categories', 'units',
            'products', 'product_images', 'inventories', 'stock_movements', 'vendor_payment_methods',
            'vendor_fulfillment_settings', 'orders', 'vendor_orders', 'order_addresses', 'order_items',
            'payments', 'payment_submissions', 'refunds', 'order_status_histories', 'reviews',
            'notifications', 'audit_logs', 'sessions', 'password_reset_tokens',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }

        $this->seed();

        $this->assertSame(3, Role::count());
        $this->assertSame(1, User::where('email', 'admin@zyrtradehub.test')->count());
        $this->assertSame(0, VendorProfile::count());
        $this->assertSame(0, CustomerProfile::count());
        $this->assertSame(0, Product::count());
        $this->assertSame(0, Inventory::count());
    }

    public function test_core_order_and_catalog_relationships_work(): void
    {
        $this->seed();
        $vendorRole = Role::where('slug', 'vendor')->firstOrFail();
        $customerRole = Role::where('slug', 'customer')->firstOrFail();
        $vendorUser = User::factory()->create(['role_id' => $vendorRole->id]);
        $customerUser = User::factory()->create(['role_id' => $customerRole->id]);
        $vendor = VendorProfile::create(['user_id' => $vendorUser->id, 'business_name' => 'Test Vendor', 'slug' => 'test-vendor', 'status' => VendorStatus::Approved]);
        $customer = CustomerProfile::create(['user_id' => $customerUser->id, 'customer_number' => 'CUS-TEST-001']);
        $category = Category::create(['name' => 'Test Category', 'slug' => 'test-category']);
        $unit = Unit::create(['name' => 'Test Unit', 'abbreviation' => 'tu']);
        $product = Product::create(['vendor_id' => $vendor->id, 'category_id' => $category->id, 'unit_id' => $unit->id, 'sku' => 'TEST-001', 'name' => 'Test Product', 'slug' => 'test-product', 'price' => 100, 'status' => 'active']);
        Inventory::create(['product_id' => $product->id, 'quantity' => 10, 'reserved_quantity' => 0, 'low_stock_threshold' => 2]);
        $product = Product::with(['vendor', 'category', 'unit', 'inventory'])->firstOrFail();
        $this->assertNotNull($product->vendor);
        $this->assertNotNull($product->category);
        $this->assertNotNull($product->unit);
        $this->assertSame($product->id, $product->inventory->product_id);

        $vendor = $product->vendor;
        $order = Order::create(['customer_id'=>$customer->id,'order_number'=>'ORD-TEST-0001','status'=>'pending','payment_status'=>'pending','fulfillment_status'=>'unfulfilled','subtotal'=>100,'grand_total'=>100]);
        $vendorOrder = VendorOrder::create(['order_id'=>$order->id,'vendor_id'=>$vendor->id,'vendor_order_number'=>'VORD-TEST-0001','subtotal'=>100,'grand_total'=>100]);
        $item = OrderItem::create(['vendor_order_id'=>$vendorOrder->id,'product_id'=>$product->id,'product_name_snapshot'=>$product->name,'sku_snapshot'=>$product->sku,'unit_price'=>100,'quantity'=>1,'line_total'=>100]);
        $payment = Payment::create(['vendor_order_id'=>$vendorOrder->id,'method_type'=>'e_wallet','status'=>'pending','amount'=>100]);
        PaymentSubmission::create(['payment_id'=>$payment->id,'proof_path'=>'proofs/test-one.jpg']);
        PaymentSubmission::create(['payment_id'=>$payment->id,'proof_path'=>'proofs/test-two.jpg']);

        $this->assertCount(1, $order->vendorOrders);
        $this->assertSame($vendorOrder->id, $item->vendorOrder->id);
        $this->assertSame($payment->id, $vendorOrder->payment->id);
        $this->assertCount(2, $payment->submissions);
    }
}
