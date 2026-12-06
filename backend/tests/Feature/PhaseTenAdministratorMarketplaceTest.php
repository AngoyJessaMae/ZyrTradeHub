<?php

namespace Tests\Feature;

use App\Enums\VendorStatus;
use App\Models\{Category, Inventory, Product, Role, Unit, User, VendorProfile};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseTenAdministratorMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function setupAdminData(): array
    {
        $adminRole = Role::create(['name' => 'Administrator', 'slug' => 'administrator']);
        $vendorRole = Role::create(['name' => 'Vendor', 'slug' => 'vendor']);
        $customerRole = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $vendorUser = User::factory()->create(['role_id' => $vendorRole->id]);
        $customer = User::factory()->create(['role_id' => $customerRole->id]);
        $vendor = VendorProfile::create(['user_id' => $vendorUser->id, 'business_name' => 'Admin Test Vendor', 'slug' => 'admin-test-vendor', 'status' => VendorStatus::Pending]);
        $category = Category::create(['name' => 'Admin Category', 'slug' => 'admin-category', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Admin Piece', 'abbreviation' => 'apc', 'is_active' => true]);
        $product = Product::create(['vendor_id' => $vendor->id, 'category_id' => $category->id, 'unit_id' => $unit->id, 'sku' => 'ADM-001', 'name' => 'Admin Product', 'slug' => 'admin-product', 'price' => 25, 'status' => 'draft']);
        Inventory::create(['product_id' => $product->id, 'quantity' => 5, 'reserved_quantity' => 0, 'low_stock_threshold' => 1]);
        return [$admin, $vendorUser, $customer, $vendor, $category, $unit, $product];
    }

    public function test_only_administrators_can_access_management_and_vendor_workflows_are_controlled(): void
    {
        [$admin, $vendorUser, $customer, $vendor] = $this->setupAdminData();
        $this->actingAs($customer)->get(route('admin.vendors.index'))->assertForbidden();
        $this->actingAs($vendorUser)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($admin)->postJson(route('admin.vendors.approve', $vendor))->assertOk();
        $this->assertDatabaseHas('vendor_profiles', ['id' => $vendor->id, 'status' => 'approved']);
        $this->assertSame(1, $vendorUser->notifications()->where('data->kind', 'vendor.application.approved')->count());
        $this->actingAs($admin)->postJson(route('admin.vendors.suspend', $vendor), ['reason' => 'Policy review'])->assertOk();
        $this->assertDatabaseHas('vendor_profiles', ['id' => $vendor->id, 'status' => 'suspended', 'suspension_reason' => 'Policy review']);
        $this->actingAs($admin)->postJson(route('admin.vendors.reactivate', $vendor))->assertOk();
        $this->assertDatabaseHas('vendor_profiles', ['id' => $vendor->id, 'status' => 'approved']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vendor.approved']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vendor.suspended']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'vendor.reactivated']);
    }

    public function test_rejection_requires_reason_and_rejected_application_is_recorded(): void
    {
        [$admin, , , $vendor] = $this->setupAdminData();
        $this->actingAs($admin)->postJson(route('admin.vendors.reject', $vendor), [])->assertStatus(422)->assertJsonValidationErrors('reason');
        $this->actingAs($admin)->postJson(route('admin.vendors.reject', $vendor), ['reason' => 'Incomplete business information'])->assertOk();
        $this->assertDatabaseHas('vendor_profiles', ['id' => $vendor->id, 'status' => 'suspended', 'application_review_reason' => 'Incomplete business information']);
        $this->assertSame(1, $vendor->user->notifications()->where('data->kind', 'vendor.application.rejected')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'vendor.rejected']);
    }

    public function test_category_and_unit_archival_preserve_referenced_products(): void
    {
        [$admin, , , , $category, $unit, $product] = $this->setupAdminData();
        $this->actingAs($admin)->postJson(route('admin.categories.archive', $category))->assertOk();
        $this->actingAs($admin)->postJson(route('admin.units.archive', $unit))->assertOk();
        $this->assertDatabaseHas('categories', ['id' => $category->id, 'is_active' => 0]);
        $this->assertDatabaseHas('units', ['id' => $unit->id, 'is_active' => 0]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'category_id' => $category->id, 'unit_id' => $unit->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.archived']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'unit.archived']);
    }

    public function test_account_moderation_and_suspended_vendor_visibility_are_controlled(): void
    {
        [$admin, , $customer, $vendor] = $this->setupAdminData();
        $this->actingAs($admin)->postJson(route('admin.customers.status', $customer), ['status' => 'suspended', 'reason' => 'Account review'])->assertOk();
        $this->assertDatabaseHas('users', ['id' => $customer->id, 'status' => 'suspended']);
        $this->actingAs($customer)->postJson(route('admin.customers.status', $customer), ['status' => 'active'])->assertForbidden();
        $vendor->update(['status' => VendorStatus::Suspended]);
        $this->getJson(route('catalog.index'))->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_product_moderation_uses_catalog_business_rules(): void
    {
        [$admin, , , $vendor, , , $product] = $this->setupAdminData();
        $vendor->update(['status' => VendorStatus::Approved]);
        $this->actingAs($admin)->postJson(route('admin.products.moderate', $product), ['status' => 'active'])->assertOk();
        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'active']);
        $vendor->update(['status' => VendorStatus::Suspended]);
        $this->actingAs($admin)->postJson(route('admin.products.moderate', $product), ['status' => 'active'])->assertStatus(422);
    }
}
