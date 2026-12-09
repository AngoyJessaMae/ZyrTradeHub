@extends('layouts.dashboard')
@section('content')
<header class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div><div class="zyr-eyebrow">Vendor operations</div><h1 class="h2 fw-bold mt-2 mb-1">Orders</h1><p class="text-muted mb-0">Track every order for your store, including payment and fulfillment status.</p></div>
    <a class="btn btn-outline-primary" href="{{ route('vendor.payments.index') }}"><i data-lucide="credit-card" width="17" aria-hidden="true"></i> Payment proofs</a>
</header>
<form class="row g-2 align-items-end mb-3" method="GET">
    <div class="col-6 col-md-3"><label class="form-label small fw-semibold" for="vendor-order-status">Order status</label><select class="form-select" id="vendor-order-status" name="status"><option value="">All statuses</option>@foreach(['pending','confirmed','processing','completed','cancelled','refunded'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
    <div class="col-6 col-md-3"><label class="form-label small fw-semibold" for="vendor-payment-status">Payment status</label><select class="form-select" id="vendor-payment-status" name="payment_status"><option value="">All statuses</option>@foreach(['pending','submitted','verified','refunded'] as $status)<option value="{{ $status }}" @selected(request('payment_status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
    <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Filter</button></div>
</form>
<x-ui.table :headers="['Vendor order','Customer','Placed','Total','Payment','Order status','Fulfillment','Actions']">
    @forelse($orders as $vendorOrder)
        <tr>
            <td><strong>{{ $vendorOrder->vendor_order_number }}</strong><div class="small text-muted">{{ $vendorOrder->order?->order_number }}</div></td>
            <td>{{ $vendorOrder->order?->customer?->user?->name ?: 'Customer' }}</td>
            <td class="text-nowrap">{{ $vendorOrder->created_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</td>
            <td class="text-nowrap">₱{{ number_format((float) $vendorOrder->grand_total, 2) }}</td>
            <td><x-ui.status :value="$vendorOrder->payment_status->value" /></td>
            <td><x-ui.status :value="$vendorOrder->status->value" /></td>
            <td><x-ui.status :value="$vendorOrder->fulfillment_status->value" /></td>
            <td>
                <div class="d-flex flex-wrap gap-1 justify-content-end">
                    @if($vendorOrder->payment && in_array($vendorOrder->payment->method_type, ['cash_on_delivery','cash_upon_pickup'], true) && $vendorOrder->payment_status->value === 'pending' && $vendorOrder->fulfillment_status->value === 'delivered')
                        <button type="button" class="btn btn-sm btn-outline-primary" data-vendor-order-action data-url="{{ route('vendor.payments.collect', $vendorOrder->payment) }}" data-message="Record this cash payment as collected?" data-body="collection_notes">Collect cash</button>
                    @endif
                    @if($vendorOrder->status->value === 'pending' && $vendorOrder->payment_status->value === 'verified')
                        <button type="button" class="btn btn-sm btn-primary" data-vendor-order-action data-url="{{ route('vendor.orders.processing', $vendorOrder) }}" data-message="Start processing this order?">Start processing</button>
                    @endif
                    @if($vendorOrder->status->value === 'processing' && $vendorOrder->fulfillment_status->value !== 'delivered')
                        <button type="button" class="btn btn-sm btn-outline-primary" data-vendor-order-action data-url="{{ route('vendor.orders.delivered', $vendorOrder) }}" data-message="Mark this order as delivered to the customer?">Mark delivered</button>
                    @endif
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center text-muted py-5">No vendor orders found.</td></tr>
    @endforelse
</x-ui.table>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
