<?php

namespace App\Services;

use App\Enums\{FulfillmentStatus, OrderStatus, PaymentStatus, PaymentSubmissionStatus, StockMovementType};
use App\Models\{Inventory, Order, OrderStatusHistory, StockMovement, User, VendorOrder};
use App\Notifications\MarketplaceNotification;
use Illuminate\Support\Facades\DB;

class OrderCancellationService
{
    public function __construct(private readonly AuditService $audit) {}

    public function cancel(User $customer, Order $order): Order
    {
        abort_unless($customer->hasRole('customer'), 403);

        return DB::transaction(function () use ($customer, $order) {
            $locked = Order::query()->with('customer')->lockForUpdate()->findOrFail($order->id);
            abort_unless($locked->customer?->user_id === $customer->id, 403);
            abort_unless($locked->status === OrderStatus::Pending, 409, 'Only pending orders can be cancelled.');

            $vendorOrders = VendorOrder::query()->with('vendor.user', 'payment')->where('order_id', $locked->id)->lockForUpdate()->get();
            abort_if($vendorOrders->isEmpty(), 409, 'This order has no vendor orders to cancel.');
            abort_if($vendorOrders->contains(fn (VendorOrder $vendorOrder) => $vendorOrder->payment?->status === PaymentStatus::Verified), 409, 'An order with a verified payment cannot be cancelled here.');

            foreach ($vendorOrders as $vendorOrder) {
                foreach ($vendorOrder->items()->get() as $item) {
                    $inventory = Inventory::query()->where('product_id', $item->product_id)->lockForUpdate()->firstOrFail();
                    $before = $inventory->quantity;
                    $after = $before + $item->quantity;
                    $inventory->update(['quantity' => $after]);
                    StockMovement::create([
                        'inventory_id' => $inventory->id,
                        'created_by' => $customer->id,
                        'type' => StockMovementType::Return->value,
                        'quantity_delta' => $item->quantity,
                        'quantity_before' => $before,
                        'quantity_after' => $after,
                        'reference_type' => Order::class,
                        'reference_id' => $locked->id,
                        'notes' => 'Stock restored after customer order cancellation.',
                    ]);
                }

                $payment = $vendorOrder->payment;
                if ($payment) {
                    $payment->submissions()->where('status', PaymentSubmissionStatus::Pending->value)->update([
                        'status' => PaymentSubmissionStatus::Rejected->value,
                        'review_notes' => 'Order cancelled before payment verification.',
                        'reviewed_at' => now(),
                    ]);
                    $payment->update(['status' => PaymentStatus::Failed->value, 'failure_reason' => 'Order cancelled before payment verification.']);
                }

                $vendorOrder->update([
                    'status' => OrderStatus::Cancelled->value,
                    'payment_status' => PaymentStatus::Failed->value,
                    'fulfillment_status' => FulfillmentStatus::Cancelled->value,
                ]);
                OrderStatusHistory::create(['vendor_order_id' => $vendorOrder->id, 'changed_by' => $customer->id, 'status' => OrderStatus::Cancelled->value, 'notes' => 'Customer cancelled the order.']);
                $vendorOrder->vendor?->user?->notify(new MarketplaceNotification('order.cancelled', 'A customer cancelled a vendor order.', '/vendor/payments', ['order_id' => $locked->id, 'vendor_order_id' => $vendorOrder->id, 'status' => OrderStatus::Cancelled->value]));
            }

            $locked->update([
                'status' => OrderStatus::Cancelled->value,
                'payment_status' => PaymentStatus::Failed->value,
                'fulfillment_status' => FulfillmentStatus::Cancelled->value,
                'cancelled_at' => now(),
            ]);
            OrderStatusHistory::create(['order_id' => $locked->id, 'changed_by' => $customer->id, 'status' => OrderStatus::Cancelled->value, 'notes' => 'Customer cancelled the order.']);
            $this->audit->record($customer, 'order.cancelled', $locked, 'success', ['vendor_order_count' => $vendorOrders->count()]);
            $customer->notify(new MarketplaceNotification('order.cancelled', 'Your order was cancelled.', '/orders/'.$locked->id.'/success', ['order_id' => $locked->id, 'status' => OrderStatus::Cancelled->value]));

            return $locked->fresh();
        }, 3);
    }
}