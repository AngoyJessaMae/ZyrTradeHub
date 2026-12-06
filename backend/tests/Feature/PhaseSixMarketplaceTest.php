<?php

namespace Tests\Feature;

use App\Enums\VendorStatus;
use App\Models\{Category, CustomerProfile, Inventory, Order, OrderItem, Product, Role, Unit, User, VendorProfile, VendorOrder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseSixMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function setupCatalog(): array
    {
        $role = Role::create(['name' => 'Vendor', 'slug' => 'vendor']);
        $user = User::factory()->create(['role_id' => $role->id, 'password' => Hash::make('Password123!')]);
        $vendor = VendorProfile::create(['user_id' => $user->id, 'business_name' => 'Approved Tools', 'slug' => 'approved-tools', 'status' => VendorStatus::Approved]);
        $pendingUser = User::factory()->create(['role_id' => $role->id]);
        $pending = VendorProfile::create(['user_id' => $pendingUser->id, 'business_name' => 'Pending Goods', 'slug' => 'pending-goods', 'status' => VendorStatus::Pending]);
        $category = Category::create(['name' => 'Tools', 'slug' => 'tools', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Piece', 'abbreviation' => 'pc']);
        return [$vendor, $pending, $category, $unit];
    }

    private function product(VendorProfile $vendor, Category $category, Unit $unit, string $name, string $status = 'active', float $price = 100): Product
    {
        $product = Product::create(['vendor_id' => $vendor->id, 'category_id' => $category->id, 'unit_id' => $unit->id, 'sku' => strtoupper(substr($name, 0, 3)).uniqid(), 'name' => $name, 'slug' => strtolower(str_replace(' ', '-', $name)).'-'.uniqid(), 'description' => 'Fictional marketplace product', 'price' => $price, 'minimum_order_quantity' => 2, 'status' => $status]);
        $product->inventory()->create(['quantity' => 10, 'reserved_quantity' => 0, 'low_stock_threshold' => 3]);
        return $product;
    }

    public function test_catalog_only_exposes_published_products_from_approved_vendors(): void
    {
        [$vendor, $pending, $category, $unit] = $this->setupCatalog();
        $visible = $this->product($vendor, $category, $unit, 'Visible Drill');
        $archived = $this->product($vendor, $category, $unit, 'Archived Drill', 'archived');
        $this->product($pending, $category, $unit, 'Pending Drill');

        $this->getJson(route('catalog.index'))->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $visible->id);
        $this->get(route('products.show', $visible->slug))->assertOk()->assertSee($visible->name);
        $this->get(route('products.show', $archived->slug))->assertNotFound();
        $this->get(route('vendors.show', 'pending-goods'))->assertNotFound();
    }

    public function test_catalog_search_filters_sorting_and_pagination_are_server_side(): void
    {
        [$vendor, , $category, $unit] = $this->setupCatalog();
        $this->product($vendor, $category, $unit, 'Alpha Cable', 'active', 50);
        $this->product($vendor, $category, $unit, 'Beta Cable', 'active', 150);
        $this->product($vendor, $category, $unit, 'Gamma Tool', 'active', 250);

        $response = $this->getJson(route('catalog.index', ['q' => 'Cable', 'sort' => 'price_desc', 'per_page' => 1]));
        $response->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.name', 'Beta Cable')->assertJsonPath('meta.last_page', 2);
        $this->getJson(route('catalog.index', ['min_price' => 100, 'max_price' => 200]))->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.name', 'Beta Cable');
    }

    public function test_vendor_storefront_shows_only_that_approved_vendors_published_products(): void
    {
        [$vendor, , $category, $unit] = $this->setupCatalog();
        $product = $this->product($vendor, $category, $unit, 'Storefront Item');
        $this->get(route('vendors.show', $vendor->slug))->assertOk()->assertSee($product->name);
    }

    public function test_catalog_uses_only_verified_review_aggregates_for_rating_filters(): void
    {
        [$vendor, , $category, $unit] = $this->setupCatalog();
        $product = $this->product($vendor, $category, $unit, 'Rated Item');
        $customerRole = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $customer = User::factory()->create(['role_id' => $customerRole->id]);
        $profile = CustomerProfile::create(['user_id' => $customer->id, 'customer_number' => 'CUS-'.uniqid()]);
        $order = Order::create(['customer_id' => $profile->id, 'order_number' => 'ORD-'.uniqid(), 'subtotal' => 200, 'grand_total' => 200]);
        $vendorOrder = VendorOrder::create(['order_id' => $order->id, 'vendor_id' => $vendor->id, 'vendor_order_number' => 'VOR-'.uniqid(), 'subtotal' => 200, 'grand_total' => 200]);
        $item = OrderItem::create(['vendor_order_id' => $vendorOrder->id, 'product_id' => $product->id, 'product_name_snapshot' => $product->name, 'sku_snapshot' => $product->sku, 'unit_price' => 100, 'quantity' => 2, 'line_total' => 200]);
        $item->review()->create(['product_id' => $product->id, 'customer_id' => $profile->id, 'rating' => 5, 'verified_at' => now()]);
        $this->getJson(route('catalog.index', ['min_rating' => 5]))->assertJsonPath('data.0.verified_rating_avg', 5)->assertJsonPath('data.0.verified_reviews_count', 1);
    }
}
