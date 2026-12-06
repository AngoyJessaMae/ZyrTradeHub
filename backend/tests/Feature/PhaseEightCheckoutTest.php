<?php

namespace Tests\Feature;

use App\Enums\VendorStatus;
use App\Models\{Address, Category, CustomerProfile, Product, Role, Unit, User, VendorFulfillmentSetting, VendorPaymentMethod, VendorProfile};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseEightCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function setupCheckout(): array
    {
        $customerRole = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $vendorRole = Role::create(['name' => 'Vendor', 'slug' => 'vendor']);
        $customer = User::factory()->create(['role_id' => $customerRole->id]);
        CustomerProfile::create(['user_id' => $customer->id, 'customer_number' => 'CUS-'.Str::random(8)]);
        Address::create(['user_id' => $customer->id, 'label' => 'Primary', 'type' => 'shipping', 'recipient_name' => 'Demo Customer', 'phone' => '09170000000', 'line1' => '1 Demo Street', 'city' => 'Makati', 'province' => 'Metro Manila', 'postal_code' => '1200', 'country_code' => 'PH', 'is_default' => true]);
        $makeVendor = function (string $name, string $slug) use ($vendorRole) {
            $vendorUser = User::factory()->create(['role_id' => $vendorRole->id]);
            $vendor = VendorProfile::create(['user_id' => $vendorUser->id, 'business_name' => $name, 'slug' => $slug, 'status' => VendorStatus::Approved]);
            VendorFulfillmentSetting::create(['vendor_id' => $vendor->id, 'carrier_name' => 'Demo Express', 'flat_shipping_fee' => 50, 'processing_days' => 2, 'estimated_delivery_days' => 5, 'fulfillment_methods' => ['delivery', 'pickup'], 'is_active' => true]);
            $payment = VendorPaymentMethod::create(['vendor_id' => $vendor->id, 'type' => 'e_wallet', 'provider' => 'DemoPay', 'account_name' => $name, 'account_last4' => '4242', 'is_default' => true, 'is_active' => true]);
            return [$vendor, $payment];
        };
        [$first, $firstPayment] = $makeVendor('First Checkout Vendor', 'first-checkout-vendor');
        [$second, $secondPayment] = $makeVendor('Second Checkout Vendor', 'second-checkout-vendor');
        $category = Category::create(['name' => 'Checkout', 'slug' => 'checkout']); $unit = Unit::create(['name' => 'Piece', 'abbreviation' => 'pc']);
        return [$customer, $first, $firstPayment, $second, $secondPayment, $category, $unit];
    }

    private function product(VendorProfile $vendor, Category $category, Unit $unit, string $name, int $stock = 10, int $minimum = 1, float $price = 100): Product
    {
        $product = Product::create(['vendor_id' => $vendor->id, 'category_id' => $category->id, 'unit_id' => $unit->id, 'sku' => strtoupper(Str::random(8)), 'name' => $name, 'slug' => Str::slug($name).'-'.Str::random(5), 'description' => 'Checkout demo', 'price' => $price, 'minimum_order_quantity' => $minimum, 'status' => 'active']);
        $product->inventory()->create(['quantity' => $stock, 'reserved_quantity' => 0, 'low_stock_threshold' => 2]);
        return $product;
    }

    private function addToCart(User $customer, Product $product, int $quantity): void
    {
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => $quantity])->assertOk();
    }

    private function checkoutPayload(User $customer, array $products, array $payments, string $token = null): array
    {
        $this->actingAs($customer);
        $quote = $this->getJson(route('checkout.quote'))->assertOk()->json();
        $vendors = [];
        foreach ($quote['vendors'] as $vendor) $vendors[] = ['vendor_id' => $vendor['vendor_id'], 'fulfillment_method' => 'delivery', 'payment_method_id' => collect($payments)->first(fn ($payment) => $payment->vendor_id === $vendor['vendor_id'])->id];
        return ['idempotency_key' => $token ?: Str::uuid()->toString(), 'quote_hash' => $quote['quote_hash'], 'address_id' => Address::where('user_id', $customer->id)->value('id'), 'vendors' => $vendors];
    }

    public function test_single_vendor_checkout_creates_order_payment_stock_movement_and_clears_cart(): void
    {
        [$customer, $vendor, $payment, , , $category, $unit] = $this->setupCheckout(); $product = $this->product($vendor, $category, $unit, 'Single Vendor Item', 10, 2, 125.50); $this->addToCart($customer, $product, 2);
        $payload = $this->checkoutPayload($customer, [$product], [$payment]);
        $response = $this->actingAs($customer)->postJson(route('checkout.store'), $payload)->assertCreated()->assertJsonPath('grand_total', '301.00');
        $this->assertDatabaseCount('orders', 1); $this->assertDatabaseCount('vendor_orders', 1); $this->assertDatabaseCount('payments', 1); $this->assertDatabaseHas('inventories', ['product_id' => $product->id, 'quantity' => 8]); $this->assertDatabaseHas('stock_movements', ['inventory_id' => $product->inventory->id, 'quantity_delta' => -2]); $this->actingAs($customer)->getJson(route('cart.show'))->assertJsonPath('item_count', 0); $this->get(route('checkout.success', $response->json('order_id')))->assertOk()->assertSee($response->json('order_number'));
        $this->assertSame(1, $vendor->user->notifications()->where('data->kind', 'vendor_order.created')->count());
    }

    public function test_multi_vendor_checkout_creates_one_parent_and_two_vendor_orders(): void
    {
        [$customer, $first, $firstPayment, $second, $secondPayment, $category, $unit] = $this->setupCheckout(); $one = $this->product($first, $category, $unit, 'First Item', 10, 1, 100); $two = $this->product($second, $category, $unit, 'Second Item', 10, 1, 200); $this->addToCart($customer, $one, 2); $this->addToCart($customer, $two, 1);
        $payload = $this->checkoutPayload($customer, [$one, $two], [$firstPayment, $secondPayment]); $this->actingAs($customer)->postJson(route('checkout.store'), $payload)->assertCreated()->assertJsonPath('grand_total', '500.00'); $this->assertDatabaseCount('orders', 1); $this->assertDatabaseCount('vendor_orders', 2); $this->assertDatabaseCount('payments', 2); $this->assertDatabaseCount('order_items', 2);
        $this->assertSame(1, $first->user->notifications()->where('data->kind', 'vendor_order.created')->count());
        $this->assertSame(1, $second->user->notifications()->where('data->kind', 'vendor_order.created')->count());
    }

    public function test_checkout_rejects_stock_moq_price_and_unsupported_selection(): void
    {
        [$customer, $vendor, $payment, , , $category, $unit] = $this->setupCheckout(); $product = $this->product($vendor, $category, $unit, 'Restricted Item', 3, 2, 100); $this->addToCart($customer, $product, 2); $payload = $this->checkoutPayload($customer, [$product], [$payment]);
        $product->update(['price' => 125]); $this->actingAs($customer)->postJson(route('checkout.store'), $payload)->assertStatus(409)->assertJsonPath('requires_quote_acknowledgment', true); $product->refresh(); $payload['quote_hash'] = $this->getJson(route('checkout.quote'))->json('quote_hash'); $payload['vendors'][0]['payment_method_id'] = 99999; $this->actingAs($customer)->postJson(route('checkout.store'), $payload)->assertStatus(422); $product->inventory()->update(['quantity' => 1]); $payload['vendors'][0]['payment_method_id'] = $payment->id; $payload['quote_hash'] = $this->getJson(route('checkout.quote'))->json('quote_hash'); $this->actingAs($customer)->postJson(route('checkout.store'), $payload)->assertStatus(422); $this->assertDatabaseCount('orders', 0);
    }

    public function test_duplicate_idempotency_token_returns_original_result_without_duplicate_stock_deduction(): void
    {
        [$customer, $vendor, $payment, , , $category, $unit] = $this->setupCheckout(); $product = $this->product($vendor, $category, $unit, 'Idempotent Item', 10, 1, 80); $this->addToCart($customer, $product, 2); $payload = $this->checkoutPayload($customer, [$product], [$payment]); $first = $this->actingAs($customer)->postJson(route('checkout.store'), $payload)->assertCreated(); $this->actingAs($customer)->postJson(route('checkout.store'), $payload)->assertOk()->assertJsonPath('order_id', $first->json('order_id')); $this->assertDatabaseCount('orders', 1); $this->assertDatabaseHas('inventories', ['product_id' => $product->id, 'quantity' => 8]);
    }

    public function test_unauthorized_vendor_cannot_checkout_and_failed_multi_item_validation_rolls_back(): void
    {
        [$customer, $vendor, $payment, , , $category, $unit] = $this->setupCheckout(); $first = $this->product($vendor, $category, $unit, 'Rollback First', 10, 1); $second = $this->product($vendor, $category, $unit, 'Rollback Second', 1, 1); $this->addToCart($customer, $first, 1); $this->addToCart($customer, $second, 1); $payload = $this->checkoutPayload($customer, [$first, $second], [$payment]); $second->inventory()->update(['quantity' => 0]); $this->actingAs($customer)->postJson(route('checkout.store'), $payload)->assertStatus(422); $this->assertDatabaseCount('orders', 0); $this->assertDatabaseHas('inventories', ['product_id' => $first->id, 'quantity' => 10]); $this->actingAs($vendor->user)->postJson(route('checkout.store'), $payload)->assertForbidden();
    }

    public function test_competing_customer_purchase_cannot_drive_inventory_negative(): void
    {
        [$customer, $vendor, $payment, , , $category, $unit] = $this->setupCheckout(); $product = $this->product($vendor, $category, $unit, 'Competing Stock', 1, 1, 60); $other = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]); CustomerProfile::create(['user_id' => $other->id, 'customer_number' => 'CUS-'.Str::random(8)]); Address::create(['user_id' => $other->id, 'label' => 'Primary', 'type' => 'shipping', 'recipient_name' => 'Other Customer', 'line1' => '2 Demo Street', 'city' => 'Makati', 'province' => 'Metro Manila', 'postal_code' => '1200', 'country_code' => 'PH']); $this->addToCart($customer, $product, 1); $this->addToCart($other, $product, 1); $firstPayload = $this->checkoutPayload($customer, [$product], [$payment]); $secondPayload = $this->checkoutPayload($other, [$product], [$payment]); $this->actingAs($customer)->postJson(route('checkout.store'), $firstPayload)->assertCreated(); $this->actingAs($other)->postJson(route('checkout.store'), $secondPayload)->assertStatus(422); $this->assertDatabaseHas('inventories', ['product_id' => $product->id, 'quantity' => 0]); $this->assertDatabaseMissing('inventories', ['product_id' => $product->id, 'quantity' => -1]);
    }
}
