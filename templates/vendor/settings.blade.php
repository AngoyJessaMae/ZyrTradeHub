@extends('layouts.dashboard')
@section('content')
<header class="mb-4"><div class="zyr-eyebrow">Vendor operations</div><h1 class="h2 fw-bold mt-2 mb-1">Fulfillment and payment settings</h1><p class="text-muted mb-0">Configure the choices and instructions customers can use for your vendor orders.</p></header>
<div class="row g-4">
    <div class="col-12 col-xl-7">
        <form class="zyr-card p-3 p-md-4" method="POST" action="{{ route('vendor.settings.update') }}" data-loading-form>
            @csrf @method('PUT')
            <h2 class="h5 fw-bold mb-3">Fulfillment options</h2>
            <x-ui.field name="carrier_name" label="Delivery carrier" :value="str_starts_with(strtolower((string) $setting->carrier_name), 'fictional') ? 'Local delivery' : $setting->carrier_name" />
            <div class="row g-3">
                <div class="col-12 col-md-4"><x-ui.field name="flat_shipping_fee" label="Delivery fee (PHP)" type="number" step="0.01" min="0" :value="$setting->flat_shipping_fee ?? 0" required /></div>
                <div class="col-12 col-md-4"><x-ui.field name="processing_days" label="Processing days" type="number" min="0" max="90" :value="$setting->processing_days ?? 3" required /></div>
                <div class="col-12 col-md-4"><x-ui.field name="estimated_delivery_days" label="Estimated delivery days" type="number" min="0" max="180" :value="$setting->estimated_delivery_days ?? 7" required /></div>
            </div>
            <fieldset class="mb-3"><legend class="form-label fw-semibold">Available fulfillment methods</legend><div class="d-flex flex-wrap gap-3"><div class="form-check"><input class="form-check-input" id="method-delivery" type="checkbox" name="fulfillment_methods[]" value="delivery" @checked(in_array('delivery', $setting->fulfillment_methods ?? []))><label class="form-check-label" for="method-delivery">Delivery</label></div><div class="form-check"><input class="form-check-input" id="method-pickup" type="checkbox" name="fulfillment_methods[]" value="pickup" @checked(in_array('pickup', $setting->fulfillment_methods ?? []))><label class="form-check-label" for="method-pickup">Store pickup</label></div></div></fieldset>
            <label class="form-label fw-semibold" for="pickup_instructions">Pickup instructions</label>
            <textarea class="form-control" id="pickup_instructions" name="pickup_instructions" rows="3" maxlength="500">{{ old('pickup_instructions', $setting->pickup_instructions) }}</textarea>
            <button class="btn btn-primary mt-4" type="submit"><i data-lucide="save" width="17" aria-hidden="true"></i> Save fulfillment settings</button>
        </form>
    </div>
    <div class="col-12 col-xl-5">
        <section class="zyr-card p-3 p-md-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Payment methods</h2>
            @forelse($paymentMethods as $method)
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 border-top py-3">
                    <div><strong>{{ ucfirst(str_replace('_', ' ', $method->type->value)) }}</strong><div class="small text-muted">{{ $method->display_provider }} @if($method->account_last4) · ending {{ $method->account_last4 }} @endif</div><div class="small text-muted mt-1">{{ $method->customer_instructions }}</div></div>
                    <x-ui.status :value="$method->is_active ? 'active' : 'inactive'" />
                </div>
            @empty
                <p class="text-muted small mb-0">Add an active payment method before accepting checkout orders.</p>
            @endforelse
        </section>
        <form class="zyr-card p-3 p-md-4" method="POST" action="{{ route('vendor.settings.payment-methods.store') }}" data-loading-form>
            @csrf
            <h2 class="h5 fw-bold mb-3">Add payment method</h2>
            <x-ui.select name="type" label="Type" :options="['bank_transfer'=>'Bank transfer','e_wallet'=>'E-wallet','cash_on_delivery'=>'Cash on delivery','cash_upon_pickup'=>'Cash upon pickup']" required />
            <x-ui.field name="provider" label="Provider" maxlength="80" required />
            <x-ui.field name="customer_instructions" label="Customer payment instructions" maxlength="1000" required />
            <x-ui.field name="account_name" label="Account name" maxlength="160" />
            <x-ui.field name="account_last4" label="Account last four digits" maxlength="4" />
            <button class="btn btn-outline-primary mt-2" type="submit"><i data-lucide="plus" width="17" aria-hidden="true"></i> Add method</button>
        </form>
    </div>
</div>
@endsection