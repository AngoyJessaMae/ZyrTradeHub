@extends('layouts.app')
@section('content')
@php
    $hasPendingProof = $payment->submissions->contains(fn ($submission) => $submission->status->value === 'pending');
    $isCashPayment = in_array($payment->method_type, ['cash_on_delivery', 'cash_upon_pickup'], true);
    $canSubmitProof = ! $isCashPayment || $payment->vendorOrder->fulfillment_status->value === 'delivered';
    $provider = $payment->vendorPaymentMethod?->display_provider ?? $payment->provider;
    if (str_starts_with(strtolower((string) $provider), 'fictional')) $provider = 'Manual e-wallet transfer';
@endphp
<header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div><div class="zyr-eyebrow">Payment</div><h1 class="h2 fw-bold mt-2 mb-1">{{ $payment->vendorOrder->vendor->business_name }}</h1><p class="text-muted mb-0">Order {{ $payment->vendorOrder->vendor_order_number }} · Amount due &#8369;{{ number_format((float) $payment->amount, 2) }}</p></div>
    <x-ui.status :value="$payment->status->value" />
</header>
<div class="row g-3 g-lg-4">
    <div class="col-12 col-lg-7">
        <section class="zyr-card p-3 p-md-4 mb-3">
            <h2 class="h5 fw-bold">Payment instructions</h2>
            <p class="fw-semibold mb-1">{{ $provider }}</p>
            <p class="text-muted">{{ $payment->vendorPaymentMethod?->customer_instructions ?: 'Follow the vendor instructions and include your order number in the transfer reference.' }}</p>
            @if($payment->payment_account_snapshot)
                <dl class="row small mb-0"><dt class="col-4 col-sm-3">Account</dt><dd class="col-8 col-sm-9">{{ data_get($payment->payment_account_snapshot, 'account_name') }} @if(data_get($payment->payment_account_snapshot, 'account_last4')) · ending {{ data_get($payment->payment_account_snapshot, 'account_last4') }} @endif</dd></dl>
            @endif
        </section>
        <section class="zyr-card p-3 p-md-4">
            <h2 class="h5 fw-bold">Submit payment proof</h2>
            <p class="small text-muted">Accepted files: JPG, PNG, WEBP, or PDF. Maximum size: 5 MB.</p>
            @if(in_array($payment->status->value, ['verified','refunded']))
                <div class="alert alert-success mb-0" role="status">This payment is already {{ $payment->status->value === 'verified' ? 'verified' : 'closed as refunded' }}. Additional proof cannot be submitted.</div>
            @else
                @if($isCashPayment && ! $canSubmitProof)<div class="alert alert-info" role="status">Because this is a cash payment, submit proof after the vendor marks the order as delivered.</div>@endif
                @if($hasPendingProof)<div class="alert alert-info" role="status">A proof is awaiting vendor review.</div>@endif
                <form data-payment-proof-form method="POST" enctype="multipart/form-data" action="{{ route('payments.proof.store', $payment) }}">
                    @csrf
                    <x-ui.field name="reference_number" label="Reference number" maxlength="120" autocomplete="off" />
                    <x-ui.field name="proof" label="Proof file" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required />
                    <button class="btn btn-primary" type="submit" @disabled(! $canSubmitProof || $hasPendingProof)><i data-lucide="upload" width="17" aria-hidden="true"></i> Submit proof</button>
                </form>
                <div class="alert alert-success d-none mt-3" data-payment-success role="status"></div>
                <div class="alert alert-danger d-none mt-3" data-payment-error role="alert"></div>
            @endif
        </section>
    </div>
    <aside class="col-12 col-lg-5">
        <section class="zyr-card p-3 p-md-4">
            <h2 class="h5 fw-bold">Submission history</h2>
            @forelse($payment->submissions->sortByDesc('created_at') as $submission)
                <article class="border-top py-3"><div class="d-flex flex-wrap justify-content-between gap-2"><strong>{{ ucfirst($submission->status->value) }}</strong><time class="small text-muted" datetime="{{ $submission->created_at?->toIso8601String() }}">{{ $submission->created_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') }}</time></div><div class="small text-muted">Reference: {{ $submission->reference_number ?: 'Not provided' }}</div>@if($submission->review_notes)<p class="small mt-2 mb-0">{{ $submission->review_notes }}</p>@endif</article>
            @empty
                <p class="text-muted small mb-0">No proof submitted yet.</p>
            @endforelse
        </section>
    </aside>
</div>
@endsection
