<?php

namespace App\Services;

use App\Enums\{FulfillmentStatus, OrderStatus, PaymentStatus, StockMovementType, ProductStatus, VendorStatus};
use App\Models\{Address, CheckoutIdempotency, CustomerProfile, Inventory, Order, OrderAddress, OrderItem, OrderStatusHistory, Payment, Product, StockMovement, User, VendorOrder, VendorPaymentMethod};
use App\Notifications\MarketplaceNotification;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutService
{
    public function __construct(private readonly CartService $cart) {}

    public function quote(Request $request, User $user, ?array $selections = null): array
    {
        $stored = $this->cart->stored($request, $user);
        $products = $this->products($stored);
        return $this->makeQuote($stored, $products, $selections);
    }

    public function checkout(Request $request, User $user, array $data): array
    {
        $profile = $user->customerProfile;
        if (! $profile) $this->fail('Customer profile is required before checkout.', 403);
        $requestHash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
        $result = DB::transaction(function () use ($request, $user, $profile, $data, $requestHash) {
            $existing = CheckoutIdempotency::where('customer_id', $profile->id)->where('idempotency_key', $data['idempotency_key'])->lockForUpdate()->first();
            if ($existing) {
                if ($existing->request_hash !== $requestHash) $this->fail('This checkout token was already used with a different request.', 409);
                if ($existing->status === 'completed') return ['duplicate' => true, ...($existing->response_payload ?? [])];
            } else {
                $existing = CheckoutIdempotency::create(['customer_id' => $profile->id, 'idempotency_key' => $data['idempotency_key'], 'request_hash' => $requestHash, 'status' => 'started', 'expires_at' => now()->addHours(24)]);
            }

            $stored = $this->cart->stored($request, $user);
            if (! $stored) $this->fail('Your cart is empty.');
            $products = $this->products($stored, true);
            $quote = $this->makeQuote($stored, $products, $data['vendors']);
            if ($quote['quote_hash'] !== $data['quote_hash']) $this->quoteChanged($quote);
            if (! ($data['acknowledge_quote'] ?? false) && $quote['quote_hash'] !== $data['quote_hash']) $this->quoteChanged($quote);

            $address = $this->resolveAddress($user, $data);
            $order = Order::create(['customer_id' => $profile->id, 'order_number' => $this->number('ORD'), 'currency' => 'PHP', 'status' => OrderStatus::Pending->value, 'payment_status' => PaymentStatus::Pending->value, 'fulfillment_status' => FulfillmentStatus::Unfulfilled->value, 'subtotal' => $quote['merchandise_subtotal'], 'shipping_total' => $quote['shipping_total'], 'grand_total' => $quote['grand_total'], 'placed_at' => now(), 'customer_note' => $data['customer_note'] ?? null]);
            OrderAddress::create(['order_id' => $order->id, 'type' => 'shipping', ...$this->addressSnapshot($address)]);
            $vendorSummaries = [];

            foreach ($quote['vendors'] as $vendorQuote) {
                $selection = collect($data['vendors'])->firstWhere('vendor_id', $vendorQuote['vendor_id']);
                $vendorOrder = VendorOrder::create(['order_id' => $order->id, 'vendor_id' => $vendorQuote['vendor_id'], 'vendor_order_number' => $this->number('VOR'), 'status' => OrderStatus::Pending->value, 'payment_status' => PaymentStatus::Pending->value, 'fulfillment_status' => FulfillmentStatus::Unfulfilled->value, 'subtotal' => $vendorQuote['subtotal'], 'shipping_total' => $vendorQuote['shipping_fee'], 'grand_total' => $vendorQuote['total'], 'fulfillment_snapshot' => ['method' => $selection['fulfillment_method'], 'details' => $selection['delivery_details'] ?? [], 'carrier' => $vendorQuote['carrier'], 'fee' => $vendorQuote['shipping_fee'], 'processing_days' => $vendorQuote['processing_days'], 'estimated_delivery_days' => $vendorQuote['estimated_delivery_days'], 'pickup_instructions' => $vendorQuote['pickup_instructions']]]);
                foreach ($vendorQuote['items'] as $item) {
                    $product = $products->get($item['product_id']);
                    $lineTotal = $this->cents($product->price) * $item['quantity'];
                    OrderItem::create(['vendor_order_id' => $vendorOrder->id, 'product_id' => $product->id, 'product_name_snapshot' => $product->name, 'sku_snapshot' => $product->sku, 'unit_price' => number_format($this->cents($product->price) / 100, 2, '.', ''), 'quantity' => $item['quantity'], 'line_total' => number_format($lineTotal / 100, 2, '.', ''), 'fulfillment_status' => FulfillmentStatus::Unfulfilled->value, 'product_snapshot' => ['name' => $product->name, 'sku' => $product->sku, 'price' => (string) $product->price, 'unit' => $product->unit?->abbreviation, 'category' => $product->category?->name, 'vendor' => $product->vendor?->business_name]]);
                    $inventory = $product->inventory;
                    $before = (int) $inventory->quantity; $after = $before - $item['quantity'];
                    if ($after < 0 || $after < $inventory->reserved_quantity) $this->fail('Stock changed before checkout could complete.');
                    $inventory->update(['quantity' => $after]);
                    StockMovement::create(['inventory_id' => $inventory->id, 'created_by' => $user->id, 'type' => StockMovementType::Sale->value, 'quantity_delta' => -$item['quantity'], 'quantity_before' => $before, 'quantity_after' => $after, 'reference_type' => VendorOrder::class, 'reference_id' => $vendorOrder->id, 'notes' => 'Checkout '.$order->order_number]);
                }
                $method = VendorPaymentMethod::find($selection['payment_method_id']);
                Payment::create(['vendor_order_id' => $vendorOrder->id, 'vendor_payment_method_id' => $method->id, 'method_type' => $method->type->value, 'provider' => $method->provider, 'status' => PaymentStatus::Pending->value, 'amount' => $vendorQuote['total'], 'payment_account_snapshot' => ['type' => $method->type->value, 'provider' => $method->provider, 'customer_instructions' => $method->customer_instructions, 'account_name' => $method->account_name, 'account_last4' => $method->account_last4]]);
                OrderStatusHistory::create(['vendor_order_id' => $vendorOrder->id, 'changed_by' => $user->id, 'status' => OrderStatus::Pending->value, 'notes' => 'Order created at checkout.']);
                $vendorUser = $products->firstWhere('vendor_id', $vendorQuote['vendor_id'])?->vendor?->user;
                $vendorUser?->notify(new MarketplaceNotification('vendor_order.created', 'A new vendor order was placed.', '/vendor/payments', ['order_id' => $order->id, 'vendor_order_id' => $vendorOrder->id]));
                $vendorSummaries[] = ['vendor_id' => $vendorQuote['vendor_id'], 'vendor_name' => $vendorQuote['vendor_name'], 'vendor_order_number' => $vendorOrder->vendor_order_number, 'subtotal' => $vendorQuote['subtotal'], 'shipping_fee' => $vendorQuote['shipping_fee'], 'total' => $vendorQuote['total']];
            }
            OrderStatusHistory::create(['order_id' => $order->id, 'changed_by' => $user->id, 'status' => OrderStatus::Pending->value, 'notes' => 'Order created at checkout.']);
            $response = ['order_id' => $order->id, 'order_number' => $order->order_number, 'grand_total' => $quote['grand_total'], 'vendor_orders' => $vendorSummaries];
            $existing->update(['order_id' => $order->id, 'status' => 'completed', 'response_payload' => $response]);
            return $response;
        }, 3);

        if (! ($result['duplicate'] ?? false)) $this->cart->clear($request, $user);
        return $result;
    }

    private function products(array $stored, bool $lock = false)
    {
        $query = Product::query()->with(['vendor.fulfillmentSettings', 'vendor.paymentMethods', 'unit', 'category', 'inventory'])->whereIn('id', array_keys($stored))->orderBy('id');
        if ($lock) $query->lockForUpdate();
        $products = $query->get()->keyBy('id');
        if ($lock) {
            $inventories = Inventory::whereIn('product_id', array_keys($stored))->orderBy('product_id')->lockForUpdate()->get()->keyBy('product_id');
            foreach ($products as $product) $product->setRelation('inventory', $inventories->get($product->id));
        }
        return $products;
    }

    private function makeQuote(array $stored, $products, ?array $selections): array
    {
        $groups = []; $subtotalCents = 0; $shippingCents = 0; $selectionMap = collect($selections ?? [])->keyBy('vendor_id');
        if (count($stored) !== $products->count()) $this->fail('One or more cart products are no longer available.');
        if ($selections !== null) {
            $expectedVendors = $products->map(fn ($product) => (int) $product->vendor_id)->unique()->values()->all();
            $submittedVendors = collect($selections)->pluck('vendor_id')->map(fn ($id) => (int) $id)->all();
            if (count($submittedVendors) !== count(array_unique($submittedVendors)) || array_diff($expectedVendors, $submittedVendors) || array_diff($submittedVendors, $expectedVendors)) $this->fail('Every cart vendor must have exactly one fulfillment and payment selection.');
        }
        foreach ($stored as $id => $quantity) {
            $product = $products->get((int) $id);
            if (! $product || $product->status !== ProductStatus::Active || $product->vendor?->status !== VendorStatus::Approved || ! $product->inventory) $this->fail('One or more cart products are no longer available.');
            if ($quantity < $product->minimum_order_quantity) $this->fail('Cart quantity for '.$product->name.' is below its minimum order quantity.');
            if ($quantity > $product->inventory->quantity) $this->fail('Cart quantity for '.$product->name.' exceeds current stock.');
            $vendorId = (int) $product->vendor_id;
            $settings = $product->vendor->fulfillmentSettings;
            $methods = $settings?->is_active ? ($settings->fulfillment_methods ?: []) : [];
            if ($methods === []) $this->fail('Vendor '.$product->vendor->business_name.' has not configured an active fulfillment method yet.');
            $activePayments = $product->vendor->paymentMethods->where('is_active', true);
            if ($activePayments->isEmpty()) $this->fail('Vendor '.$product->vendor->business_name.' has not configured an active payment method yet.');
            $selection = $selectionMap->get($vendorId) ?: ['vendor_id' => $vendorId, 'fulfillment_method' => $methods[0] ?? 'delivery', 'payment_method_id' => $product->vendor->paymentMethods->where('is_active', true)->first()?->id];
            if (! $selection['payment_method_id'] || ! in_array($selection['fulfillment_method'], $methods, true)) $this->fail('Unsupported fulfillment or payment selection for '.$product->vendor->business_name.'.');
            $payment = $product->vendor->paymentMethods->firstWhere('id', (int) $selection['payment_method_id']);
            if (! $payment || ! $payment->is_active) $this->fail('Unsupported payment method for '.$product->vendor->business_name.'.');
            $lineCents = $this->cents($product->price) * $quantity; $subtotalCents += $lineCents;
            $groups[$vendorId] ??= ['vendor_id' => $vendorId, 'vendor_name' => $product->vendor->business_name, 'items' => [], 'subtotal_cents' => 0, 'shipping_fee_cents' => $selection['fulfillment_method'] === 'delivery' ? $this->cents($settings?->flat_shipping_fee ?? 0) : 0, 'carrier' => $settings?->carrier_name, 'processing_days' => $settings?->processing_days, 'estimated_delivery_days' => $settings?->estimated_delivery_days, 'pickup_instructions' => $settings?->pickup_instructions, 'fulfillment_methods' => $methods, 'payment_methods' => $product->vendor->paymentMethods->where('is_active', true)->map(fn ($method) => ['id' => $method->id, 'type' => $method->type->value, 'provider' => $method->display_provider, 'customer_instructions' => $method->customer_instructions])->values()->all()];
            $groups[$vendorId]['subtotal_cents'] += $lineCents; $groups[$vendorId]['items'][] = ['product_id' => $product->id, 'name' => $product->name, 'quantity' => $quantity, 'price' => (string) $product->price, 'line_total' => number_format($lineCents / 100, 2, '.', '')];
        }
        foreach ($groups as &$group) { $shippingCents += $group['shipping_fee_cents']; $group['subtotal'] = number_format($group['subtotal_cents'] / 100, 2, '.', ''); $group['shipping_fee'] = number_format($group['shipping_fee_cents'] / 100, 2, '.', ''); $group['total'] = number_format(($group['subtotal_cents'] + $group['shipping_fee_cents']) / 100, 2, '.', ''); unset($group['subtotal_cents'], $group['shipping_fee_cents']); }
        $quote = ['vendors' => array_values($groups), 'merchandise_subtotal' => number_format($subtotalCents / 100, 2, '.', ''), 'shipping_total' => number_format($shippingCents / 100, 2, '.', ''), 'grand_total' => number_format(($subtotalCents + $shippingCents) / 100, 2, '.', '')];
        $quote['quote_hash'] = hash('sha256', json_encode($quote, JSON_THROW_ON_ERROR)); return $quote;
    }

    private function resolveAddress(User $user, array $data): Address
    {
        if (! empty($data['address_id'])) {
            $address = Address::where('user_id', $user->id)->find((int) $data['address_id']);
            if (! $address) $this->fail('The selected address is invalid.');
            return $address;
        }
        $input = $data['address'] ?? [];
        foreach (['recipient_name', 'line1', 'city', 'province', 'postal_code'] as $field) if (blank($input[$field] ?? null)) $this->fail('A complete delivery address is required.');
        return Address::create(['user_id' => $user->id, 'label' => $input['label'] ?? 'Checkout address', 'type' => 'shipping', 'recipient_name' => $input['recipient_name'], 'phone' => $input['phone'] ?? $user->phone, 'line1' => $input['line1'], 'line2' => $input['line2'] ?? null, 'city' => $input['city'], 'province' => $input['province'], 'postal_code' => $input['postal_code'], 'country_code' => strtoupper($input['country_code'] ?? 'PH'), 'is_default' => false]);
    }

    private function addressSnapshot(Address $address): array { return ['recipient_name' => $address->recipient_name, 'phone' => $address->phone, 'line1' => $address->line1, 'line2' => $address->line2, 'city' => $address->city, 'province' => $address->province, 'postal_code' => $address->postal_code, 'country_code' => $address->country_code]; }
    private function cents($amount): int { return (int) round((float) $amount * 100); }
    private function number(string $prefix): string { return $prefix.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)); }
    private function quoteChanged(array $quote): never { throw new HttpResponseException(response()->json(['message' => 'Product prices or checkout settings changed. Review the updated quote before confirming.', 'requires_quote_acknowledgment' => true, 'quote' => $quote], 409)); }
    private function fail(string $message, int $status = 422): never { throw new HttpResponseException(response()->json(['message' => $message, 'errors' => ['checkout' => [$message]]], $status)); }
}
