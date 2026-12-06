@extends('layouts.app')
@section('content')
<main class="checkout-page py-4 py-lg-5" data-checkout-page>
    <div class="container">
        <header class="mb-4">
            <div class="zyr-eyebrow">Secure checkout</div>
            <h1 class="h2 fw-bold mt-2 mb-1">Review and confirm your order</h1>
            <p class="text-muted mb-0">Each vendor is fulfilled and paid separately within this order.</p>
        </header>

        <div class="alert alert-danger d-none" data-checkout-error role="alert"></div>
        <div class="alert alert-warning d-none" data-quote-change role="alert"></div>

        <form data-checkout-form method="POST" action="{{ route('checkout.store') }}">
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
            <input type="hidden" name="quote_hash" value="{{ $quote['quote_hash'] }}" data-quote-hash>
            <input type="hidden" name="acknowledge_quote" value="0" data-acknowledge-quote>
            <div class="row g-4 align-items-start">
                <div class="col-12 col-lg-8">
                    <section class="zyr-card p-3 p-md-4 mb-4">
                        <div class="mb-3">
                            <h2 class="h5 fw-bold mb-1">Delivery address</h2>
                            <p class="small text-muted mb-0">Choose a saved address or enter a new one.</p>
                        </div>
                        <label class="form-label" for="checkout-address">Saved addresses</label>
                        <select id="checkout-address" class="form-select" name="address_id" data-address-select>
                            <option value="">Enter a new address</option>
                            @foreach($addresses as $address)
                                <option value="{{ $address->id }}" @selected($address->is_default)>{{ $address->label }} - {{ $address->line1 }}, {{ $address->city }}</option>
                            @endforeach
                        </select>
                        <div class="row g-3 mt-1" data-new-address>
                            <div class="col-12 col-md-6"><label class="form-label" for="checkout-recipient">Recipient name</label><input id="checkout-recipient" class="form-control" name="address[recipient_name]" autocomplete="name"></div>
                            <div class="col-12 col-md-6"><label class="form-label" for="checkout-phone">Phone</label><input id="checkout-phone" class="form-control" name="address[phone]" type="tel" autocomplete="tel"></div>
                            <div class="col-12"><label class="form-label" for="checkout-line1">Address line 1</label><input id="checkout-line1" class="form-control" name="address[line1]" autocomplete="address-line1"></div>
                            <div class="col-12"><label class="form-label" for="checkout-line2">Address line 2 <span class="text-muted">(optional)</span></label><input id="checkout-line2" class="form-control" name="address[line2]" autocomplete="address-line2"></div>
                            <div class="col-12 col-sm-5"><label class="form-label" for="checkout-city">City</label><input id="checkout-city" class="form-control" name="address[city]" autocomplete="address-level2"></div>
                            <div class="col-12 col-sm-5"><label class="form-label" for="checkout-province">Province</label><input id="checkout-province" class="form-control" name="address[province]" autocomplete="address-level1"></div>
                            <div class="col-12 col-sm-2"><label class="form-label" for="checkout-postal">ZIP code</label><input id="checkout-postal" class="form-control" name="address[postal_code]" autocomplete="postal-code"></div>
                            <input type="hidden" name="address[country_code]" value="PH">
                        </div>
                    </section>

                    <section aria-labelledby="vendor-checkout-heading">
                        <h2 id="vendor-checkout-heading" class="h5 fw-bold mb-3">Vendor fulfillment and payment</h2>
                        @foreach($quote['vendors'] as $vendor)
                            <article class="zyr-card p-3 p-md-4 mb-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                                    <div><h3 class="h6 fw-bold mb-1">{{ $vendor['vendor_name'] }}</h3><p class="small text-muted mb-0">{{ count($vendor['items']) }} item(s)</p></div>
                                    <strong class="text-nowrap">&#8369;{{ $vendor['total'] }}</strong>
                                </div>
                                <ul class="list-unstyled small border-top border-bottom py-2 my-3 mb-0">
                                    @foreach($vendor['items'] as $item)
                                        <li class="d-flex justify-content-between gap-3 py-1"><span>{{ $item['quantity'] }} x {{ $item['name'] }}</span><span class="text-nowrap">&#8369;{{ $item['line_total'] }}</span></li>
                                    @endforeach
                                </ul>
                                <input type="hidden" name="vendors[{{ $vendor['vendor_id'] }}][vendor_id]" value="{{ $vendor['vendor_id'] }}">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="fulfillment-{{ $vendor['vendor_id'] }}">Fulfillment</label>
                                        <select id="fulfillment-{{ $vendor['vendor_id'] }}" class="form-select" name="vendors[{{ $vendor['vendor_id'] }}][fulfillment_method]">
                                            @foreach($vendor['fulfillment_methods'] as $method)
                                                <option value="{{ $method }}">{{ ucfirst($method) }}@if($method === 'delivery') (+&#8369;{{ $vendor['shipping_fee'] }})@endif</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <label class="form-label" for="payment-{{ $vendor['vendor_id'] }}">Payment method</label>
                                        <select id="payment-{{ $vendor['vendor_id'] }}" class="form-select" name="vendors[{{ $vendor['vendor_id'] }}][payment_method_id]">
                                            @foreach($vendor['payment_methods'] as $method)
                                                <option value="{{ $method['id'] }}">{{ ucfirst(str_replace('_', ' ', $method['type'])) }} - {{ $method['provider'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12"><label class="form-label" for="details-{{ $vendor['vendor_id'] }}">Delivery or pickup details <span class="text-muted">(optional)</span></label><textarea id="details-{{ $vendor['vendor_id'] }}" class="form-control" rows="2" name="vendors[{{ $vendor['vendor_id'] }}][delivery_details][instructions]" placeholder="Drop-off notes or pickup contact"></textarea></div>
                                </div>
                                <p class="small text-muted mt-3 mb-0">Processing {{ $vendor['processing_days'] ?? 'Not specified' }} days - Estimated delivery {{ $vendor['estimated_delivery_days'] ?? 'Not specified' }} days</p>
                            </article>
                        @endforeach
                    </section>
                </div>

                <aside class="col-12 col-lg-4">
                    <div class="zyr-card p-3 p-md-4 checkout-summary">
                        <h2 class="h5 fw-bold">Final order total</h2>
                        <div class="d-flex justify-content-between gap-3 mt-4"><span class="text-muted">Merchandise</span><span class="text-nowrap">&#8369;{{ $quote['merchandise_subtotal'] }}</span></div>
                        <div class="d-flex justify-content-between gap-3 mt-2"><span class="text-muted">Delivery fees</span><span class="text-nowrap">&#8369;{{ $quote['shipping_total'] }}</span></div>
                        <hr>
                        <div class="d-flex justify-content-between gap-3"><strong>Grand total</strong><strong class="fs-5 text-primary text-nowrap">&#8369;{{ $quote['grand_total'] }}</strong></div>
                        <div class="alert alert-info small mt-3 mb-0" data-live-quote role="status">Checking the latest delivery and payment totals...</div>
                        <button class="btn btn-primary w-100 mt-3" type="submit"><i data-lucide="lock-keyhole" width="17"></i> Confirm order</button>
                        <p class="small text-muted mt-3 mb-0">Your order and inventory changes are committed together.</p>
                    </div>
                </aside>
            </div>
        </form>
    </div>
</main>
@endsection