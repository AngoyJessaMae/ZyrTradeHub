<?php

namespace Tests\Feature;

use App\Enums\VendorStatus;
use App\Models\{Category, CustomerProfile, Product, Role, Unit, User, VendorProfile};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseSevenCartTest extends TestCase
{
    use RefreshDatabase;

    private function catalog(): array
    {
        $customerRole = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $vendorRole = Role::create(['name' => 'Vendor', 'slug' => 'vendor']);
        $customer = User::factory()->create(['role_id' => $customerRole->id]);
        CustomerProfile::create(['user_id' => $customer->id, 'customer_number' => 'CUS-'.uniqid()]);
        $vendorUser = User::factory()->create(['role_id' => $vendorRole->id]);
        $vendor = VendorProfile::create(['user_id' => $vendorUser->id, 'business_name' => 'Cart Vendor', 'slug' => 'cart-vendor', 'status' => VendorStatus::Approved]);
        $secondUser = User::factory()->create(['role_id' => $vendorRole->id]);
        $second = VendorProfile::create(['user_id' => $secondUser->id, 'business_name' => 'Second Vendor', 'slug' => 'second-vendor', 'status' => VendorStatus::Approved]);
        $category = Category::create(['name' => 'Cart Category', 'slug' => 'cart-category', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Piece', 'abbreviation' => 'pc']);
        return [$customer, $vendor, $second, $category, $unit];
    }

    private function product(VendorProfile $vendor, Category $category, Unit $unit, string $name, int $stock = 20, int $minimum = 2, float $price = 100): Product
    {
        $product = Product::create(['vendor_id' => $vendor->id, 'category_id' => $category->id, 'unit_id' => $unit->id, 'sku' => strtoupper(substr($name, 0, 3)).uniqid(), 'name' => $name, 'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(), 'description' => 'Demo', 'price' => $price, 'minimum_order_quantity' => $minimum, 'status' => 'active']);
        $product->inventory()->create(['quantity' => $stock, 'reserved_quantity' => 0, 'low_stock_threshold' => 3]);
        return $product;
    }

    public function test_cart_persists_and_groups_items_by_vendor_with_database_totals(): void
    {
        [$customer, $vendor, $second, $category, $unit] = $this->catalog();
        $first = $this->product($vendor, $category, $unit, 'Bulk Cable', 20, 2, 125.50);
        $other = $this->product($second, $category, $unit, 'Packing Tape', 20, 1, 40);
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => $first->id, 'quantity' => 2])->assertOk();
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => $other->id, 'quantity' => 3])->assertOk();
        $this->actingAs($customer)->getJson(route('cart.show'))->assertOk()->assertJsonPath('item_count', 5)->assertJsonPath('merchandise_subtotal', '371.00')->assertJsonCount(2, 'vendors');
        $this->actingAs($customer)->get('/cart')->assertOk()->assertSee('Shopping cart');
    }

    public function test_cart_rejects_invalid_products_and_quantity_restrictions(): void
    {
        [$customer, $vendor, , $category, $unit] = $this->catalog();
        $product = $this->product($vendor, $category, $unit, 'Limited Stock', 4, 3);
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 2])->assertStatus(422);
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 5])->assertStatus(422);
        $product->update(['status' => 'archived']);
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 3])->assertStatus(422);
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => 99999, 'quantity' => 1])->assertStatus(422);
    }

    public function test_multi_item_update_is_atomic_and_isolated_between_customers(): void
    {
        [$customer, $vendor, , $category, $unit] = $this->catalog();
        $first = $this->product($vendor, $category, $unit, 'Atomic One', 10, 1);
        $second = $this->product($vendor, $category, $unit, 'Atomic Two', 10, 2);
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => $first->id, 'quantity' => 1]);
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => $second->id, 'quantity' => 2]);
        $this->actingAs($customer)->patchJson(route('cart.items.update-many'), ['items' => [['product_id' => $first->id, 'quantity' => 5], ['product_id' => $second->id, 'quantity' => 99]]])->assertStatus(422);
        $this->actingAs($customer)->getJson(route('cart.show'))->assertJsonPath('vendors.0.items.0.quantity', 1)->assertJsonPath('vendors.0.items.1.quantity', 2);
        $other = User::factory()->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
        $this->actingAs($other)->getJson(route('cart.show'))->assertJsonPath('item_count', 0);
    }
}
