<?php

namespace Tests\Feature;

use App\Enums\{FulfillmentStatus, OrderStatus, PaymentStatus, VendorStatus};
use App\Models\{AuditLog, Category, CustomerProfile, Inventory, Order, OrderItem, Payment, Product, Role, Unit, User, VendorOrder, VendorProfile};
use App\Notifications\MarketplaceNotification;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseThirteenSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function cancellationFixture(): array
    {
        $roles = [];
        foreach (['administrator', 'vendor', 'customer'] as $slug) {
            $roles[$slug] = Role::create(['name' => ucfirst($slug), 'slug' => $slug]);
        }
        $customer = User::factory()->create(['role_id' => $roles['customer']->id]);
        $otherCustomer = User::factory()->create(['role_id' => $roles['customer']->id]);
        $vendorUser = User::factory()->create(['role_id' => $roles['vendor']->id]);
        $vendor = VendorProfile::create(['user_id' => $vendorUser->id, 'business_name' => 'Security Vendor', 'slug' => 'security-vendor', 'status' => VendorStatus::Approved]);
        $profile = CustomerProfile::create(['user_id' => $customer->id, 'customer_number' => 'CUS-'.Str::random(8)]);
        CustomerProfile::create(['user_id' => $otherCustomer->id, 'customer_number' => 'CUS-'.Str::random(8)]);
        $category = Category::create(['name' => 'Security Category', 'slug' => 'security-category']);
        $unit = Unit::create(['name' => 'Security Unit', 'abbreviation' => 'sec']);
        $product = Product::create(['vendor_id' => $vendor->id, 'category_id' => $category->id, 'unit_id' => $unit->id, 'sku' => 'SEC-001', 'name' => 'Security Product', 'slug' => 'security-product', 'price' => 20, 'status' => 'active']);
        $inventory = Inventory::create(['product_id' => $product->id, 'quantity' => 3, 'reserved_quantity' => 0, 'low_stock_threshold' => 1]);
        $order = Order::create(['customer_id' => $profile->id, 'order_number' => 'ORD-SEC-001', 'status' => OrderStatus::Pending, 'payment_status' => PaymentStatus::Pending, 'fulfillment_status' => FulfillmentStatus::Unfulfilled, 'subtotal' => 40, 'shipping_total' => 0, 'grand_total' => 40, 'placed_at' => now()]);
        $vendorOrder = VendorOrder::create(['order_id' => $order->id, 'vendor_id' => $vendor->id, 'vendor_order_number' => 'VOR-SEC-001', 'status' => OrderStatus::Pending, 'payment_status' => PaymentStatus::Pending, 'fulfillment_status' => FulfillmentStatus::Unfulfilled, 'subtotal' => 40, 'shipping_total' => 0, 'grand_total' => 40]);
        OrderItem::create(['vendor_order_id' => $vendorOrder->id, 'product_id' => $product->id, 'product_name_snapshot' => $product->name, 'sku_snapshot' => $product->sku, 'unit_price' => 20, 'quantity' => 2, 'line_total' => 40, 'fulfillment_status' => FulfillmentStatus::Unfulfilled]);
        $payment = Payment::create(['vendor_order_id' => $vendorOrder->id, 'method_type' => 'bank_transfer', 'status' => PaymentStatus::Pending, 'amount' => 40, 'refunded_amount' => 0]);

        return [$customer, $otherCustomer, $vendorUser, $vendor, $order, $vendorOrder, $inventory, $payment];
    }

    public function test_login_rate_limit_returns_429_and_audits_without_credentials(): void
    {
        Role::create(['name' => 'Customer', 'slug' => 'customer']);
        config(['security.rate_limits.login.max_attempts' => 1, 'security.rate_limits.login.decay_seconds' => 60]);

        $this->post('/login', ['email' => 'locked@example.test', 'password' => 'never-log-this-secret'])
            ->assertRedirect();

        $this->post('/login', ['email' => 'locked@example.test', 'password' => 'never-log-this-secret'])
            ->assertStatus(429)->assertSee('Please wait before trying again');
        $response = $this->postJson('/login', ['email' => 'locked@example.test', 'password' => 'never-log-this-secret']);

        $response->assertStatus(429)->assertHeader('retry-after');
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login.failed']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.rate_limited']);
        $serializedLogs = json_encode(AuditLog::query()->get()->toArray(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('never-log-this-secret', $serializedLogs);
        $this->assertStringNotContainsString('locked@example.test', $serializedLogs);
    }

    public function test_inactive_accounts_cannot_authenticate(): void
    {
        $role = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $user = User::factory()->create(['role_id' => $role->id, 'email' => 'disabled@example.test', 'status' => 'disabled', 'password' => Hash::make('Password123!')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'Password123!'])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'auth.login.blocked', 'result' => 'denied']);
    }

    public function test_existing_session_is_blocked_after_account_is_disabled(): void
    {
        $role = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)->getJson('/api/notifications')->assertOk();
        DB::table('users')->where('id', $user->id)->update(['status' => 'disabled']);

        $this->getJson('/api/notifications')->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'security.access_denied']);
    }

    public function test_password_change_hashes_new_password_and_audits_without_plaintext(): void
    {
        $role = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $user = User::factory()->create(['role_id' => $role->id, 'password' => Hash::make('OldPassword123!')]);

        $this->actingAs($user)->from('/profile')->put('/profile/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])->assertRedirect('/profile');

        $this->assertTrue(Hash::check('NewPassword456!', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['user_id' => $user->id, 'action' => 'auth.password_changed']);
        $this->assertStringNotContainsString('NewPassword456!', json_encode(AuditLog::latest('id')->first()->toArray(), JSON_THROW_ON_ERROR));
    }

    public function test_payment_proof_upload_route_uses_configured_limit(): void
    {
        [$customer, , , , , , , $payment] = $this->cancellationFixture();
        config(['security.rate_limits.payment_proof.max_attempts' => 1, 'security.rate_limits.payment_proof.decay_seconds' => 60]);

        $this->actingAs($customer)->postJson('/payments/'.$payment->id.'/proof', [])->assertUnprocessable();
        $this->postJson('/payments/'.$payment->id.'/proof', [])->assertStatus(429)->assertHeader('retry-after');
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.rate_limited', 'result' => 'rate_limited']);
    }

    public function test_expensive_report_previews_use_configured_limit(): void
    {
        [, , $vendorUser] = $this->cancellationFixture();
        config(['security.rate_limits.reports.max_attempts' => 1, 'security.rate_limits.reports.decay_seconds' => 60]);

        $this->actingAs($vendorUser)->getJson('/api/vendor/reports/sales_summary')->assertOk();
        $this->getJson('/api/vendor/reports/sales_summary')->assertStatus(429)->assertHeader('retry-after');
    }

    public function test_audit_metadata_redacts_secrets_and_rolls_back_with_mutations(): void
    {
        $role = Role::create(['name' => 'Administrator', 'slug' => 'administrator']);
        $admin = User::factory()->create(['role_id' => $role->id]);
        $audit = app(AuditService::class);
        $record = $audit->record($admin, 'security.metadata.test', null, 'success', ['safe_value' => 'visible', 'password' => 'secret', 'nested' => ['access_token' => 'private', 'record_id' => 7]]);

        $this->assertSame(['safe_value' => 'visible', 'nested' => ['record_id' => 7]], $record->metadata);
        try {
            DB::transaction(function () use ($audit, $admin) {
                $audit->record($admin, 'audit.rolled_back', $admin);
                throw new \RuntimeException('force rollback');
            });
        } catch (\RuntimeException) {
        }
        $this->assertDatabaseMissing('audit_logs', ['action' => 'audit.rolled_back']);
    }

    public function test_notifications_are_listed_and_marked_read_only_by_the_owner(): void
    {
        [$customer, $otherCustomer] = $this->cancellationFixture();
        $customer->notify(new MarketplaceNotification('test.notice', 'Private notice', '/dashboard', ['record_id' => 10]));
        $notification = $customer->notifications()->firstOrFail();

        $this->actingAs($otherCustomer)->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 0)->assertJsonCount(0, 'notifications');
        $this->actingAs($otherCustomer)->patchJson('/api/notifications/'.$notification->id.'/read')->assertNotFound();
        $this->actingAs($customer)->getJson('/api/notifications')->assertOk()->assertJsonPath('unread_count', 1)->assertJsonPath('notifications.0.message', 'Private notice');
        $this->patchJson('/api/notifications/'.$notification->id.'/read')->assertOk()->assertJsonPath('unread_count', 0);
    }

    public function test_customer_cancellation_restores_stock_audits_once_and_notifies_both_parties(): void
    {
        [$customer, $otherCustomer, $vendorUser, $vendor, $order, $vendorOrder, $inventory] = $this->cancellationFixture();

        $this->actingAs($otherCustomer)->postJson('/orders/'.$order->id.'/cancel')->assertForbidden();
        $this->actingAs($customer)->post('/orders/'.$order->id.'/cancel')->assertRedirect(route('checkout.success', $order));

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => OrderStatus::Cancelled->value]);
        $this->assertDatabaseHas('vendor_orders', ['id' => $vendorOrder->id, 'status' => OrderStatus::Cancelled->value]);
        $this->assertSame(5, $inventory->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', ['inventory_id' => $inventory->id, 'type' => 'return', 'quantity_delta' => 2]);
        $this->assertSame(1, AuditLog::where('action', 'order.cancelled')->count());
        $this->assertSame(1, $customer->notifications()->where('data->kind', 'order.cancelled')->count());
        $this->assertSame(1, $vendorUser->notifications()->where('data->kind', 'order.cancelled')->count());

        $this->postJson('/orders/'.$order->id.'/cancel')->assertStatus(409);
        $this->assertSame(1, AuditLog::where('action', 'order.cancelled')->count());
    }

    public function test_customer_order_tracking_only_lists_the_authenticated_customers_orders(): void
    {
        [$customer, $otherCustomer, , , $order] = $this->cancellationFixture();

        $this->actingAs($customer)->get(route('customer.orders'))->assertOk()->assertSee($order->order_number);
        $this->actingAs($otherCustomer)->get(route('customer.orders'))->assertOk()->assertDontSee($order->order_number)->assertSee('No orders yet');
    }

    public function test_audit_pages_are_admin_only_and_read_only(): void
    {
        $adminRole = Role::create(['name' => 'Administrator', 'slug' => 'administrator']);
        $customerRole = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $customer = User::factory()->create(['role_id' => $customerRole->id]);
        $log = app(AuditService::class)->record($admin, 'security.review.test', null, 'denied', ['route' => 'admin.test']);

        $this->actingAs($customer)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($admin)->get('/admin/audit-logs?q=security.review.test')->assertOk()->assertSee('security.review.test');
        $this->get('/admin/audit-logs/'.$log->id)->assertOk()->assertSee('admin.test');
        $this->deleteJson('/admin/audit-logs/'.$log->id)->assertStatus(405);
    }

    public function test_sensitive_administrator_mutations_are_rate_limited(): void
    {
        $adminRole = Role::create(['name' => 'Administrator', 'slug' => 'administrator']);
        $vendorRole = Role::create(['name' => 'Vendor', 'slug' => 'vendor']);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);
        $vendorUser = User::factory()->create(['role_id' => $vendorRole->id]);
        $vendor = VendorProfile::create(['user_id' => $vendorUser->id, 'business_name' => 'Limited Vendor', 'slug' => 'limited-vendor', 'status' => VendorStatus::Pending]);
        config(['security.rate_limits.admin_mutation.max_attempts' => 1, 'security.rate_limits.admin_mutation.decay_seconds' => 60]);

        $this->actingAs($admin)->postJson('/admin/vendors/'.$vendor->id.'/approve')->assertOk();
        $this->postJson('/admin/vendors/'.$vendor->id.'/approve')->assertStatus(429)->assertHeader('retry-after');
        $this->assertSame(1, AuditLog::where('action', 'vendor.approved')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.rate_limited', 'result' => 'rate_limited']);
    }
}