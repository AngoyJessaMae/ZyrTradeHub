@extends('layouts.app')
@section('content')
<main class="py-5" data-cart-page data-cart-url="{{ route('cart.show') }}" data-cart-marketplace="{{ route('marketplace.index') }}" data-cart-checkout="{{ route('checkout.index') }}">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4"><div><div class="zyr-eyebrow">Your selection</div><h1 class="h2 fw-bold mt-2 mb-1">Shopping cart</h1><p class="text-muted mb-0">Review quantities before moving to checkout.</p></div><a class="btn btn-outline-primary" href="{{ route('marketplace.index') }}"><i data-lucide="arrow-left" width="17"></i> Continue shopping</a></div>
        <div class="alert alert-danger d-none" data-cart-error role="alert"></div>
        <div class="row g-4"><section class="col-lg-8" data-cart-groups><div class="zyr-card p-5 text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading cart</span></div></div></section><aside class="col-lg-4"><div class="zyr-card p-4 sticky-top" style="top:90px"><h2 class="h5 fw-bold">Order summary</h2><div class="d-flex justify-content-between mt-4"><span class="text-muted">Merchandise subtotal</span><strong data-cart-subtotal>₱0.00</strong></div><p class="small text-muted mt-3">Shipping, taxes, and discounts are calculated at checkout.</p><button class="btn btn-primary w-100 mt-3" type="button" data-checkout disabled>Proceed to checkout</button><a class="btn btn-link w-100 mt-2" href="{{ route('marketplace.index') }}">Continue shopping</a></div></aside></div>
    </div>
</main>
@endsection
