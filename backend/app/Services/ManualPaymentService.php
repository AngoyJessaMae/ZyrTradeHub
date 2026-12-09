<?php

namespace App\Services;

use App\Enums\{OrderStatus, PaymentMethodType, PaymentStatus, PaymentSubmissionStatus, RefundStatus};
use App\Models\{Order, Payment, PaymentSubmission, Refund, User, VendorOrder};
use App\Notifications\MarketplaceNotification;
use App\Services\AuditService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\Exceptions\HttpResponseException;

class ManualPaymentService
{
    public const MAX_PROOF_BYTES = 5242880;

    public function __construct(private readonly AuditService $audit) {}

    public function submitProof(User $customer, Payment $payment, UploadedFile $proof, ?string $referenceNumber): PaymentSubmission
    {
        $this->assertCustomerOwnsPayment($customer, $payment);
        $this->validateProofContent($proof);

        $submission = DB::transaction(function () use ($customer, $payment, $proof, $referenceNumber) {
            $locked = Payment::query()->with('vendorOrder.vendor.user', 'vendorOrder.order.customer.user')->lockForUpdate()->findOrFail($payment->id);
            if (in_array($locked->status, [PaymentStatus::Verified, PaymentStatus::Refunded], true)) {
                $this->fail('This payment can no longer receive proof.', 422);
            }
            if (in_array($locked->method_type, [PaymentMethodType::CashOnDelivery->value, PaymentMethodType::CashUponPickup->value], true) && $locked->vendorOrder?->fulfillment_status !== \App\Enums\FulfillmentStatus::Delivered) {
                $this->fail('Cash payment proof can be submitted only after the vendor marks the order as delivered.', 422);
            }
            if ($locked->submissions()->where('status', PaymentSubmissionStatus::Pending->value)->exists()) {
                $this->fail('A payment proof is already awaiting vendor verification.', 422);
            }

            $extension = strtolower($proof->extension() ?: 'bin');
            $path = $proof->storeAs('payment-proofs/'.$locked->id, Str::uuid().'.'.$extension, 'local');
            $submission = $locked->submissions()->create([
                'submitted_by' => $customer->id,
                'proof_path' => $path,
                'reference_number' => $referenceNumber,
                'original_filename' => $proof->getClientOriginalName(),
                'mime_type' => $proof->getMimeType(),
                'file_size' => $proof->getSize(),
                'status' => PaymentSubmissionStatus::Pending->value,
                'submitted_at' => now(),
            ]);
            if ($locked->status !== PaymentStatus::Submitted) {
                $locked->update(['status' => PaymentStatus::Submitted->value]);
            }
            $this->audit->record($customer, 'payment.proof.submitted', $submission, 'success', ['payment_id' => $locked->id, 'status' => PaymentSubmissionStatus::Pending->value]);
            $locked->vendorOrder?->vendor?->user?->notify(new MarketplaceNotification('payment.proof.submitted', 'A customer submitted payment proof for an order.', '/vendor/payments', ['payment_id' => $locked->id, 'submission_id' => $submission->id]));
            return $submission;
        }, 3);

        return $submission->load('payment.vendorOrder.vendor');
    }

    public function verify(User $vendorUser, PaymentSubmission $submission, bool $approve, ?string $notes): PaymentSubmission
    {
        $this->assertVendorOwnsSubmission($vendorUser, $submission);
        $customer = null;
        $result = DB::transaction(function () use ($vendorUser, $submission, $approve, $notes, &$customer) {
            $locked = PaymentSubmission::query()->with('payment.vendorOrder.order.customer.user')->lockForUpdate()->findOrFail($submission->id);
            $payment = Payment::query()->with('vendorOrder.order.customer.user')->lockForUpdate()->findOrFail($locked->payment_id);
            if ($locked->status !== PaymentSubmissionStatus::Pending) {
                $this->fail('This payment proof has already been verified.', 409);
            }
            if ($approve) {
                $locked->update(['status' => PaymentSubmissionStatus::Approved->value, 'review_notes' => $notes, 'reviewed_by' => $vendorUser->id, 'reviewed_at' => now()]);
                $payment->update(['status' => PaymentStatus::Verified->value, 'verified_at' => now(), 'failure_reason' => null]);
            } else {
                $locked->update(['status' => PaymentSubmissionStatus::Rejected->value, 'review_notes' => $notes, 'reviewed_by' => $vendorUser->id, 'reviewed_at' => now()]);
                $payment->update(['status' => PaymentStatus::Pending->value, 'failure_reason' => $notes]);
            }
            $this->syncOrderPaymentState($payment);
            $this->syncCompletionState($vendorUser, $payment->vendorOrder()->with('order')->firstOrFail());
            $this->audit->record($vendorUser, $approve ? 'payment.proof.verified' : 'payment.proof.rejected', $locked, 'success', ['payment_id' => $payment->id, 'status' => $locked->status->value]);
            $customer = $payment->vendorOrder->order->customer?->user;
            return $locked;
        }, 3);

        if ($customer) {
            $customer->notify(new \App\Notifications\PaymentStatusNotification($result, $approve));
        }
        return $result->fresh(['payment.vendorOrder.order']);
    }

    public function collectCash(User $vendorUser, Payment $payment, ?string $notes): Payment
    {
        $this->assertVendorOwnsPayment($vendorUser, $payment);
        if (! in_array($payment->method_type, [PaymentMethodType::CashOnDelivery->value, PaymentMethodType::CashUponPickup->value], true)) {
            $this->fail('Only cash on delivery or cash upon pickup payments can be collected.', 422);
        }
        if ($payment->vendorOrder?->fulfillment_status !== \App\Enums\FulfillmentStatus::Delivered) {
            $this->fail('Cash can be collected only after the order is marked as delivered.', 422);
        }
        $payment = DB::transaction(function () use ($vendorUser, $payment, $notes) {
            $locked = Payment::query()->with('vendorOrder.order.customer.user')->lockForUpdate()->findOrFail($payment->id);
            if (in_array($locked->status, [PaymentStatus::Verified, PaymentStatus::Refunded], true)) {
                $this->fail('This payment has already been collected or closed.', 409);
            }
            $locked->update(['status' => PaymentStatus::Verified->value, 'verified_at' => now(), 'collected_at' => now(), 'collected_by' => $vendorUser->id, 'collection_notes' => $notes]);
            $this->syncOrderPaymentState($locked->fresh('vendorOrder.order'));
            $this->syncCompletionState($vendorUser, $locked->vendorOrder()->with('order')->firstOrFail());
            $this->audit->record($vendorUser, 'payment.cash_collected', $locked, 'success', ['status' => PaymentStatus::Verified->value]);
            return $locked;
        }, 3);
        return $payment->fresh('vendorOrder.order');
    }

    public function markDelivered(User $vendorUser, VendorOrder $vendorOrder): VendorOrder
    {
        $this->assertVendorOwnsVendorOrder($vendorUser, $vendorOrder);

        return DB::transaction(function () use ($vendorUser, $vendorOrder) {
            $locked = VendorOrder::query()->with('payment', 'order')->lockForUpdate()->findOrFail($vendorOrder->id);
            if ($locked->status !== OrderStatus::Processing) {
                $this->fail('Only orders currently being processed can be marked as delivered.', 409);
            }
            if ($locked->fulfillment_status === \App\Enums\FulfillmentStatus::Delivered) {
                $this->fail('This order is already marked as delivered.', 409);
            }

            $locked->update(['fulfillment_status' => \App\Enums\FulfillmentStatus::Delivered->value]);
            $this->syncCompletionState($vendorUser, $locked->fresh(['payment', 'order']));
            $this->audit->record($vendorUser, 'order.fulfillment_delivered', $locked, 'success', ['fulfillment_status' => \App\Enums\FulfillmentStatus::Delivered->value]);
            return $locked->fresh(['payment', 'order']);
        }, 3);
    }

    public function advanceToProcessing(User $vendorUser, VendorOrder $vendorOrder): VendorOrder
    {
        $this->assertVendorOwnsVendorOrder($vendorUser, $vendorOrder);
        return DB::transaction(function () use ($vendorUser, $vendorOrder) {
            $locked = VendorOrder::query()->with('payment', 'order.customer.user')->lockForUpdate()->findOrFail($vendorOrder->id);
            $paymentIsCash = in_array($locked->payment?->method_type, [PaymentMethodType::CashOnDelivery->value, PaymentMethodType::CashUponPickup->value], true);
            if ($locked->payment?->status !== PaymentStatus::Verified && ! $paymentIsCash) {
                $this->fail('Payment proof must be verified before this order can be processed.', 422);
            }
            if ($locked->status !== OrderStatus::Pending) {
                $this->fail('This vendor order cannot be moved to processing from its current state.', 409);
            }
            $locked->update(['status' => OrderStatus::Processing->value]);
            $this->audit->record($vendorUser, 'order.status_changed', $locked, 'success', ['status' => OrderStatus::Processing->value]);
            $locked->order?->customer?->user?->notify(new MarketplaceNotification('order.status_changed', 'Your order is now processing.', '/orders/'.$locked->order_id.'/success', ['order_id' => $locked->order_id, 'vendor_order_id' => $locked->id, 'status' => OrderStatus::Processing->value]));
            return $locked;
        }, 3);
    }

    public function resolveRefund(User $vendorUser, Payment $payment, string $idempotencyKey, string $reason, ?string $providerReference = null): Refund
    {
        $this->assertVendorOwnsPayment($vendorUser, $payment);
        $result = DB::transaction(function () use ($vendorUser, $payment, $idempotencyKey, $reason, $providerReference) {
            $locked = Payment::query()->with('vendorOrder.order.customer.user')->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== PaymentStatus::Verified || $locked->vendorOrder?->status !== OrderStatus::Cancelled) {
                $this->fail('Only verified payments for cancelled vendor orders are eligible for manual refund resolution.', 422);
            }
            $existing = Refund::where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($existing) return $existing;
            $remaining = (float) $locked->amount - (float) $locked->refunded_amount;
            if ($remaining <= 0) $this->fail('This payment has already been fully refunded.', 409);
            $refund = Refund::create(['payment_id' => $locked->id, 'resolved_by' => $vendorUser->id, 'idempotency_key' => $idempotencyKey, 'amount' => number_format($remaining, 2, '.', ''), 'status' => RefundStatus::Resolved->value, 'reason' => $reason, 'provider_reference' => $providerReference, 'resolved_at' => now()]);
            $newRefunded = (float) $locked->refunded_amount + $remaining;
            $locked->update(['refunded_amount' => number_format($newRefunded, 2, '.', ''), 'status' => PaymentStatus::Refunded->value, 'refunded_at' => now()]);
            $this->audit->record($vendorUser, 'payment.refund_resolved', $refund, 'success', ['payment_id' => $locked->id, 'amount' => number_format($remaining, 2, '.', ''), 'status' => RefundStatus::Resolved->value]);
            $locked->vendorOrder?->order?->customer?->user?->notify(new MarketplaceNotification('payment.refund_resolved', 'A manual refund resolution was recorded for your order.', '/payments/'.$locked->id, ['payment_id' => $locked->id, 'refund_id' => $refund->id]));
            return $refund;
        }, 3);
        return $result->load('payment.vendorOrder');
    }

    private function syncOrderPaymentState(Payment $payment): void
    {
        $vendorOrder = $payment->vendorOrder()->lockForUpdate()->firstOrFail();
        $vendorOrder->update(['payment_status' => $payment->status->value]);
        $order = $vendorOrder->order()->lockForUpdate()->firstOrFail();
        $previousStatus = $order->status;
        $statuses = $order->vendorOrders()->pluck('payment_status');
        $parentStatus = $statuses->every(fn ($status) => $status === PaymentStatus::Verified->value) ? PaymentStatus::Verified->value : ($statuses->contains(PaymentStatus::Submitted->value) ? PaymentStatus::Submitted->value : PaymentStatus::Pending->value);
        $newStatus = $parentStatus === PaymentStatus::Verified->value && $previousStatus === OrderStatus::Pending ? OrderStatus::Confirmed : $previousStatus;
        $order->update(['payment_status' => $parentStatus, 'status' => $newStatus->value]);
        if ($newStatus !== $previousStatus) {
            $order->customer?->user?->notify(new MarketplaceNotification('order.status_changed', 'Your order is now confirmed.', '/orders/'.$order->id.'/success', ['order_id' => $order->id, 'status' => $newStatus->value]));
        }
    }

    private function syncCompletionState(User $actor, VendorOrder $vendorOrder): void
    {
        $vendorOrder->loadMissing('payment', 'order.vendorOrders.payment');
        if ($vendorOrder->fulfillment_status !== \App\Enums\FulfillmentStatus::Delivered || $vendorOrder->payment?->status !== PaymentStatus::Verified) return;

        if ($vendorOrder->status !== OrderStatus::Completed) {
            $vendorOrder->update(['status' => OrderStatus::Completed->value]);
            $vendorOrder->statusHistories()->create(['changed_by' => $actor->id, 'status' => OrderStatus::Completed->value, 'notes' => 'Order delivered and payment verified.']);
        }

        $allVendorOrdersCompleted = ! VendorOrder::where('order_id', $vendorOrder->order_id)
            ->where('status', '!=', OrderStatus::Completed->value)
            ->exists();
        if ($allVendorOrdersCompleted) {
            $order = Order::query()->lockForUpdate()->find($vendorOrder->order_id);
            if (! $order) return;
            $order->update(['status' => OrderStatus::Completed->value, 'payment_status' => PaymentStatus::Verified->value, 'fulfillment_status' => \App\Enums\FulfillmentStatus::Delivered->value]);
            $order->statusHistories()->create(['changed_by' => $actor->id, 'status' => OrderStatus::Completed->value, 'notes' => 'All vendor orders delivered and payments verified.']);
        }
    }

    private function validateProofContent(UploadedFile $file): void
    {
        if (($file->getSize() ?: 0) > self::MAX_PROOF_BYTES) $this->fail('Payment proof files must not exceed 5 MB.');
        $mime = $file->getMimeType();
        if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            if (@getimagesize($file->getRealPath()) === false) $this->fail('The uploaded image is invalid.');
            return;
        }
        if ($mime === 'application/pdf' && substr((string) file_get_contents($file->getRealPath()), 0, 4) === '%PDF') return;
        $this->fail('Payment proof must be a valid JPG, PNG, WEBP, or PDF file.');
    }

    private function assertCustomerOwnsPayment(User $user, Payment $payment): void { if (! $user->hasRole('customer') || $payment->vendorOrder?->order?->customer?->user_id !== $user->id) abort(403); }
    private function assertVendorOwnsPayment(User $user, Payment $payment): void { if (! $user->hasRole('vendor') || $user->vendorProfile?->status?->value !== 'approved' || $payment->vendorOrder?->vendor?->user_id !== $user->id) abort(403); }
    private function assertVendorOwnsSubmission(User $user, PaymentSubmission $submission): void { $this->assertVendorOwnsPayment($user, $submission->payment()->with('vendorOrder.vendor')->firstOrFail()); }
    private function assertVendorOwnsVendorOrder(User $user, VendorOrder $order): void { if (! $user->hasRole('vendor') || $user->vendorProfile?->status?->value !== 'approved' || $order->vendor?->user_id !== $user->id) abort(403); }
    private function fail(string $message, int $status = 422): never { throw new HttpResponseException(response()->json(['message' => $message, 'errors' => ['payment' => [$message]]], $status)); }
}
