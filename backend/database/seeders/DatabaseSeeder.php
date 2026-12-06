<?php

namespace Database\Seeders;

use App\Enums\{OrderStatus,PaymentStatus,ProductStatus,StockMovementType,VendorStatus};
use App\Models\{Address,Category,CustomerProfile,Inventory,Order,OrderItem,OrderStatusHistory,Payment,Product,Role,StockMovement,Unit,User,VendorFulfillmentSetting,VendorPaymentMethod,VendorProfile,VendorOrder};
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = collect([
            ['name' => 'Administrator', 'slug' => 'administrator'],
            ['name' => 'Vendor', 'slug' => 'vendor'],
            ['name' => 'Customer', 'slug' => 'customer'],
        ])->mapWithKeys(fn (array $role) => [$role['slug'] => Role::firstOrCreate(['slug' => $role['slug']], $role)]);

        $user = fn (array $attributes, Role $role): User => User::firstOrCreate(
            ['email' => $attributes['email']],
            [...$attributes, 'role_id' => $role->id, 'password' => Hash::make($attributes['password'])]
        );

        $user(['name' => 'ZyrTradeHub Administrator', 'email' => 'admin@zyrtradehub.test', 'password' => 'Admin123!Zyr'], $roles['administrator']);

        $vendors = [
            ['name'=>'Mabini Tools Supply','email'=>'mabini.vendor@zyrtradehub.test','slug'=>'mabini-tools','status'=>VendorStatus::Approved->value,'description'=>'Tools and workshop supplies for maintenance, repair, and construction.'],
            ['name'=>'Luna Home Goods','email'=>'luna.vendor@zyrtradehub.test','slug'=>'luna-home','status'=>VendorStatus::Pending->value,'description'=>'Home organization, lighting, and lifestyle goods.'],
            ['name'=>'Harbor Office Depot','email'=>'harbor.vendor@zyrtradehub.test','slug'=>'harbor-office','status'=>VendorStatus::Suspended->value,'description'=>'Office and school supplies for everyday work.'],
        ];

        $vendorProfiles = [];
        foreach ($vendors as $vendor) {
            $vendorUser = $user(['name'=>$vendor['name'],'email'=>$vendor['email'],'password'=>'Vendor123!Zyr'], $roles['vendor']);
            $profile = VendorProfile::firstOrCreate(['user_id'=>$vendorUser->id], [
                'business_name'=>$vendor['name'], 'slug'=>$vendor['slug'], 'status'=>$vendor['status'], 'description'=>$vendor['description'],
                'approved_at'=>$vendor['status'] === VendorStatus::Approved->value ? now() : null,
            ]);
            $vendorProfiles[$vendor['slug']] = $profile;
            VendorFulfillmentSetting::firstOrCreate(['vendor_id'=>$profile->id], ['carrier_name'=>'Local delivery','flat_shipping_fee'=>85,'processing_days'=>3,'estimated_delivery_days'=>7,'supported_regions'=>['NCR','Luzon'],'fulfillment_methods'=>['delivery','pickup'],'pickup_instructions'=>'Contact the vendor to coordinate pickup after order confirmation.','is_active'=>true]);
            VendorPaymentMethod::firstOrCreate(['vendor_id'=>$profile->id,'provider'=>'Manual e-wallet transfer'], ['type'=>'e_wallet','account_name'=>$vendor['name'],'account_last4'=>'4242','is_default'=>true,'is_active'=>true]);
        }

        $customerData = [
            ['name'=>'Ana Reyes','email'=>'ana.customer@zyrtradehub.test','number'=>'CUS-00001'],
            ['name'=>'Ben Santos','email'=>'ben.customer@zyrtradehub.test','number'=>'CUS-00002'],
            ['name'=>'Clara Dela Cruz','email'=>'clara.customer@zyrtradehub.test','number'=>'CUS-00003'],
        ];
        foreach ($customerData as $customer) {
            $customerUser = $user(['name'=>$customer['name'],'email'=>$customer['email'],'password'=>'Customer123!Zyr'], $roles['customer']);
            $profile = CustomerProfile::firstOrCreate(['user_id'=>$customerUser->id], ['customer_number'=>$customer['number']]);
            Address::firstOrCreate(['user_id'=>$customerUser->id,'label'=>'Primary'], ['type'=>'shipping','recipient_name'=>$customer['name'],'phone'=>'09170000000','line1'=>'100 Ayala Avenue','city'=>'Makati','province'=>'Metro Manila','postal_code'=>'1200','country_code'=>'PH','is_default'=>true]);
        }

        $categories = collect([
            ['name'=>'Tools and Hardware','slug'=>'tools-hardware'],
            ['name'=>'Home and Lifestyle','slug'=>'home-lifestyle'],
            ['name'=>'Office Supplies','slug'=>'office-supplies'],
        ])->mapWithKeys(fn (array $category) => [$category['slug'] => Category::firstOrCreate(['slug'=>$category['slug']], [...$category,'is_active'=>true])]);

        $units = collect([
            ['name'=>'Piece','abbreviation'=>'pc'],
            ['name'=>'Kilogram','abbreviation'=>'kg'],
            ['name'=>'Set','abbreviation'=>'set'],
        ])->mapWithKeys(fn (array $unit) => [$unit['abbreviation'] => Unit::firstOrCreate(['abbreviation'=>$unit['abbreviation']], $unit)]);

        $products = [
            ['sku'=>'MAB-DRILL-001','name'=>'Cordless Drill Kit','slug'=>'cordless-drill-kit','vendor'=>'mabini-tools','category'=>'tools-hardware','unit'=>'set','price'=>3499.00,'quantity'=>20,'status'=>ProductStatus::Active,'description'=>'Cordless drill kit with variable-speed control for workshop and maintenance use.'],
            ['sku'=>'MAB-HAMMER-002','name'=>'Steel Claw Hammer','slug'=>'steel-claw-hammer','vendor'=>'mabini-tools','category'=>'tools-hardware','unit'=>'pc','price'=>499.00,'quantity'=>3,'status'=>ProductStatus::Active,'description'=>'Steel claw hammer for general repair, assembly, and construction tasks.'],
            ['sku'=>'LUN-LAMP-003','name'=>'Woven Desk Lamp','slug'=>'woven-desk-lamp','vendor'=>'luna-home','category'=>'home-lifestyle','unit'=>'pc','price'=>1299.00,'quantity'=>0,'status'=>ProductStatus::Draft,'description'=>'Woven desk lamp for home offices and reading spaces.'],
            ['sku'=>'LUN-BASKET-004','name'=>'Storage Basket Set','slug'=>'storage-basket-set','vendor'=>'luna-home','category'=>'home-lifestyle','unit'=>'set','price'=>899.00,'quantity'=>12,'status'=>ProductStatus::Draft,'description'=>'Storage basket set for organizing household and office essentials.'],
            ['sku'=>'HAR-NOTE-005','name'=>'Recycled Notebook Pack','slug'=>'recycled-notebook-pack','vendor'=>'harbor-office','category'=>'office-supplies','unit'=>'set','price'=>249.00,'quantity'=>0,'status'=>ProductStatus::Archived,'description'=>'Recycled-paper notebooks for everyday planning and note-taking.'],
            ['sku'=>'HAR-PEN-006','name'=>'Fine Point Pen Box','slug'=>'fine-point-pen-box','vendor'=>'harbor-office','category'=>'office-supplies','unit'=>'set','price'=>399.00,'quantity'=>2,'status'=>ProductStatus::Archived,'description'=>'Fine-point pens for office, school, and inventory work.'],
        ];
        foreach ($products as $data) {
            $product = Product::firstOrCreate(['sku'=>$data['sku']], [
                'vendor_id'=>$vendorProfiles[$data['vendor']]->id,'category_id'=>$categories[$data['category']]->id,'unit_id'=>$units[$data['unit']]->id,
                'name'=>$data['name'],'slug'=>$data['slug'],'description'=>$data['description'],'price'=>$data['price'],'status'=>$data['status']->value,'is_featured'=>false,
            ]);
            Inventory::updateOrCreate(['product_id'=>$product->id], ['quantity'=>$data['quantity'],'reserved_quantity'=>0,'low_stock_threshold'=>5]);
        }

        $this->seedDemoTransaction($vendorProfiles['mabini-tools'], User::where('email', 'ana.customer@zyrtradehub.test')->firstOrFail(), Product::where('sku', 'MAB-DRILL-001')->firstOrFail());

        User::firstOrCreate(['email'=>'test@example.com'], ['name'=>'Test User','password'=>Hash::make('Password123!Zyr'),'role_id'=>$roles['customer']->id]);
    }

    private function seedDemoTransaction(VendorProfile $vendor, User $customer, Product $product): void
    {
        if (Order::where('order_number', 'DEMO-ORD-0001')->exists()) return;
        DB::transaction(function () use ($vendor, $customer, $product): void {
        $placedAt = now()->subDays(5);
        $quantity = 2;
        $subtotal = (float) $product->price * $quantity;
        $shipping = (float) ($vendor->fulfillmentSettings?->flat_shipping_fee ?? 0);
        $order = Order::create(['customer_id' => $customer->customerProfile->id, 'order_number' => 'DEMO-ORD-0001', 'currency' => 'PHP', 'status' => OrderStatus::Completed->value, 'payment_status' => PaymentStatus::Verified->value, 'fulfillment_status' => 'delivered', 'subtotal' => $subtotal, 'shipping_total' => $shipping, 'grand_total' => $subtotal + $shipping, 'placed_at' => $placedAt]);
        Order::withoutTimestamps(fn () => $order->forceFill(['created_at' => $placedAt, 'updated_at' => $placedAt])->saveQuietly());
        $vendorOrder = VendorOrder::create(['order_id' => $order->id, 'vendor_id' => $vendor->id, 'vendor_order_number' => 'DEMO-VOR-0001', 'status' => OrderStatus::Completed->value, 'payment_status' => PaymentStatus::Verified->value, 'fulfillment_status' => 'delivered', 'subtotal' => $subtotal, 'shipping_total' => $shipping, 'grand_total' => $subtotal + $shipping, 'fulfillment_snapshot' => ['method' => 'delivery', 'carrier' => $vendor->fulfillmentSettings?->carrier_name, 'fee' => number_format($shipping, 2, '.', '')]]);
        VendorOrder::withoutTimestamps(fn () => $vendorOrder->forceFill(['created_at' => $placedAt, 'updated_at' => $placedAt])->saveQuietly());
        OrderItem::create(['vendor_order_id' => $vendorOrder->id, 'product_id' => $product->id, 'product_name_snapshot' => $product->name, 'sku_snapshot' => $product->sku, 'unit_price' => $product->price, 'quantity' => $quantity, 'line_total' => $subtotal, 'fulfillment_status' => 'delivered', 'product_snapshot' => ['name' => $product->name, 'sku' => $product->sku, 'price' => (string) $product->price]]);
        $method = $vendor->paymentMethods()->where('is_active', true)->first();
        Payment::create(['vendor_order_id' => $vendorOrder->id, 'vendor_payment_method_id' => $method?->id, 'method_type' => $method?->type->value ?? 'bank_transfer', 'provider' => $method?->provider, 'status' => PaymentStatus::Verified->value, 'amount' => $subtotal + $shipping, 'payment_account_snapshot' => ['type' => $method?->type->value, 'provider' => $method?->provider], 'verified_at' => $placedAt]);
        OrderStatusHistory::create(['order_id' => $order->id, 'changed_by' => $customer->id, 'status' => OrderStatus::Completed->value, 'notes' => 'Deterministic demonstration transaction.', 'created_at' => $placedAt]);
        OrderStatusHistory::create(['vendor_order_id' => $vendorOrder->id, 'changed_by' => $customer->id, 'status' => OrderStatus::Completed->value, 'notes' => 'Deterministic demonstration transaction.', 'created_at' => $placedAt]);
        $inventory = $product->inventory()->lockForUpdate()->firstOrFail(); $before = $inventory->quantity; $inventory->decrement('quantity', $quantity); $inventory->refresh();
        StockMovement::create(['inventory_id' => $inventory->id, 'created_by' => $customer->id, 'type' => StockMovementType::Sale->value, 'quantity_delta' => -$quantity, 'quantity_before' => $before, 'quantity_after' => $inventory->quantity, 'reference_type' => VendorOrder::class, 'reference_id' => $vendorOrder->id, 'notes' => 'Deterministic demonstration transaction.']);
        });
    }
}
