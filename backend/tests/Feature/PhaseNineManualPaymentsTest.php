<?php

namespace Tests\Feature;

use App\Enums\{OrderStatus, PaymentStatus, VendorStatus};
use App\Models\{Address, Category, CustomerProfile, Product, Role, Unit, User, VendorFulfillmentSetting, VendorPaymentMethod, VendorProfile};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseNineManualPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private function proof(string $name = 'proof.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
    }

    private function setupOrder(): array
    {
        $customerRole = Role::create(['name' => 'Customer', 'slug' => 'customer']);
        $vendorRole = Role::create(['name' => 'Vendor', 'slug' => 'vendor']);
        $customer = User::factory()->create(['role_id' => $customerRole->id]);
        $vendorUser = User::factory()->create(['role_id' => $vendorRole->id]);
        $otherCustomer = User::factory()->create(['role_id' => $customerRole->id]);
        $vendor = VendorProfile::create(['user_id' => $vendorUser->id, 'business_name' => 'Payment Vendor', 'slug' => 'payment-vendor', 'status' => VendorStatus::Approved]);
        VendorFulfillmentSetting::create(['vendor_id' => $vendor->id, 'flat_shipping_fee' => 0, 'fulfillment_methods' => ['delivery', 'pickup'], 'is_active' => true]);
        $method = VendorPaymentMethod::create(['vendor_id' => $vendor->id, 'type' => 'bank_transfer', 'provider' => 'Demo Bank', 'customer_instructions' => 'Transfer to the demo account.', 'account_name' => 'Payment Vendor', 'account_last4' => '4242', 'is_default' => true, 'is_active' => true]);
        $category = Category::create(['name' => 'Payment', 'slug' => 'payment']);
        $unit = Unit::create(['name' => 'Piece', 'abbreviation' => 'pc']);
        $product = Product::create(['vendor_id' => $vendor->id, 'category_id' => $category->id, 'unit_id' => $unit->id, 'sku' => 'PAY-001', 'name' => 'Payment Product', 'slug' => 'payment-product', 'price' => 100, 'minimum_order_quantity' => 1, 'status' => 'active']);
        $product->inventory()->create(['quantity' => 10, 'reserved_quantity' => 0, 'low_stock_threshold' => 2]);
        foreach ([$customer, $otherCustomer] as $user) {
            CustomerProfile::create(['user_id' => $user->id, 'customer_number' => 'CUS-'.Str::random(8)]);
            Address::create(['user_id' => $user->id, 'label' => 'Primary', 'type' => 'shipping', 'recipient_name' => $user->name, 'line1' => '1 Demo Street', 'city' => 'Makati', 'province' => 'Metro Manila', 'postal_code' => '1200', 'country_code' => 'PH']);
        }
        $this->actingAs($customer)->postJson(route('cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $quote = $this->getJson(route('checkout.quote'))->json();
        $payload = ['idempotency_key' => (string) Str::uuid(), 'quote_hash' => $quote['quote_hash'], 'address_id' => Address::where('user_id', $customer->id)->value('id'), 'vendors' => [['vendor_id' => $vendor->id, 'fulfillment_method' => 'delivery', 'payment_method_id' => $method->id]]];
        $order = $this->actingAs($customer)->postJson(route('checkout.store'), $payload)->assertCreated();
        $payment = \App\Models\Payment::firstOrFail();
        return [$customer, $otherCustomer, $vendorUser, $vendor, $order, $payment];
    }

    public function test_payment_proof_access_validation_and_private_storage(): void
    {
        [$customer, $otherCustomer, $vendorUser, , , $payment] = $this->setupOrder();
        $this->actingAs($otherCustomer)->get(route('payments.show', $payment))->assertForbidden();
        $this->actingAs($customer)->post(route('payments.proof.store', $payment), ['proof' => UploadedFile::fake()->create('proof.exe', 10, 'application/octet-stream')])->assertSessionHasErrors('proof');
        $response = $this->actingAs($customer)->postJson(route('payments.proof.store', $payment), ['proof' => $this->proof(), 'reference_number' => 'REF-001'])->assertCreated();
        $this->assertSame(1, $vendorUser->notifications()->where('data->kind', 'payment.proof.submitted')->count());
        $this->assertDatabaseHas('payment_submissions', ['id' => $response->json('submission_id'), 'reference_number' => 'REF-001', 'status' => 'pending']);
        $submission = \App\Models\PaymentSubmission::findOrFail($response->json('submission_id'));
        $this->assertStringStartsWith('payment-proofs/', $submission->proof_path);
        $this->actingAs($otherCustomer)->get(route('payments.proof.show', [$payment, $submission->id]))->assertForbidden();
        $this->actingAs($vendorUser)->get(route('vendor.payments.proof', $submission))->assertOk();
    }

    public function test_rejection_retains_history_and_allows_resubmission(): void
    {
        [$customer, , $vendorUser, , , $payment] = $this->setupOrder();
        $first = $this->actingAs($customer)->postJson(route('payments.proof.store', $payment), ['proof' => $this->proof('first.png')])->assertCreated()->json('submission_id');
        $this->actingAs($vendorUser)->postJson(route('vendor.payments.review', $first), ['approve' => false, 'review_notes' => 'The reference is not readable.'])->assertOk();
        $this->assertDatabaseHas('payment_submissions', ['id' => $first, 'status' => 'rejected']);
        $second = $this->actingAs($customer)->postJson(route('payments.proof.store', $payment), ['proof' => $this->proof('second.png'), 'reference_number' => 'REF-002'])->assertCreated();
        $this->assertDatabaseHas('payment_submissions', ['id' => $second->json('submission_id'), 'status' => 'pending']);
        $this->assertDatabaseHas('notifications', ['notifiable_id' => $customer->id]);
    }

    public function test_duplicate_verification_is_rejected_and_approval_unblocks_processing(): void
    {
        [$customer, , $vendorUser, , $orderResponse, $payment] = $this->setupOrder();
        $submission = $this->actingAs($customer)->postJson(route('payments.proof.store', $payment), ['proof' => $this->proof()])->json('submission_id');
        $this->actingAs($vendorUser)->postJson(route('vendor.payments.review', $submission), ['approve' => true])->assertOk();
        $this->assertSame(1, $customer->notifications()->where('data->kind', 'payment_proof_review')->count());
        $this->actingAs($vendorUser)->postJson(route('vendor.payments.review', $submission), ['approve' => true])->assertStatus(409);
        $vendorOrder = \App\Models\VendorOrder::firstOrFail();
        $this->actingAs($vendorUser)->postJson(route('vendor.orders.processing', $vendorOrder))->assertOk();
        $this->assertSame(1, $customer->notifications()->where('data->kind', 'order.status_changed')->count());
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => PaymentStatus::Verified->value]);
        $this->assertDatabaseHas('vendor_orders', ['id' => $vendorOrder->id, 'status' => OrderStatus::Processing->value]);
    }

    public function test_cash_collection_and_manual_refund_are_authorized_and_recorded(): void
    {
        [$customer, , $vendorUser, $vendor, , $payment] = $this->setupOrder();
        $payment->vendorPaymentMethod->update(['type' => 'cash_on_delivery']);
        $payment->update(['method_type' => 'cash_on_delivery']);
        $payment->vendorOrder->update(['fulfillment_status' => 'delivered']);
        $this->actingAs($vendorUser)->postJson(route('vendor.payments.collect', $payment), ['collection_notes' => 'Collected at delivery'])->assertOk();
        $vendorOrder = $payment->fresh('vendorOrder')->vendorOrder;
        $vendorOrder->update(['status' => OrderStatus::Cancelled->value]);
        $this->actingAs($vendorUser)->postJson(route('vendor.payments.refund', $payment), ['idempotency_key' => (string) Str::uuid(), 'reason' => 'Customer cancellation'])->assertOk();
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => PaymentStatus::Refunded->value]);
        $this->assertDatabaseHas('refunds', ['payment_id' => $payment->id, 'status' => 'resolved']);
        $this->assertNotNull($payment->fresh()->collected_at);
    }
}
