@extends('layouts.dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><div class="zyr-eyebrow">Customer workspace</div><h1 class="h2 fw-bold mt-2 mb-1">Order tracking</h1><p class="text-muted mb-0">Follow payment and fulfillment status for your orders.</p></div>
    <a class="btn btn-outline-primary" href="{{ route('marketplace.index') }}"><i data-lucide="store" width="17"></i> Browse products</a>
</div>
<div class="d-grid gap-3">
    @forelse($orders as $order)
        <article class="zyr-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div><div class="small text-muted">{{ $order->placed_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</div><h2 class="h5 fw-bold mt-1 mb-2">{{ $order->order_number }}</h2><div class="d-flex flex-wrap gap-2"><span class="small text-muted align-self-center">Order</span><x-ui.status :value="$order->status->value" /><span class="small text-muted align-self-center ms-2">Payment</span><x-ui.status :value="$order->payment_status->value" /></div></div>
                <div class="text-sm-end"><div class="small text-muted">Order total</div><strong class="fs-5">₱{{ number_format((float) $order->grand_total, 2) }}</strong></div>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 border-top mt-3 pt-3">
                <div><div class="small text-muted mb-1">Vendor orders</div><div class="d-flex flex-wrap gap-2">@foreach($order->vendorOrders as $vendorOrder)<span class="small">{{ $vendorOrder->vendor?->business_name }} <span class="text-muted">({{ ucfirst($vendorOrder->status->value) }}, {{ ucfirst($vendorOrder->fulfillment_status->value) }})</span>@if($vendorOrder->payment)<a class="ms-1" href="{{ route('payments.show', $vendorOrder->payment) }}">Payment</a>@endif</span>@endforeach</div></div>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('checkout.success', $order) }}">View order</a>
            </div>
        </article>
    @empty
        <x-ui.empty title="No orders yet" message="Your order history will appear here after checkout." icon="package-open"><a class="btn btn-primary mt-3" href="{{ route('marketplace.index') }}">Browse products</a></x-ui.empty>
    @endforelse
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
