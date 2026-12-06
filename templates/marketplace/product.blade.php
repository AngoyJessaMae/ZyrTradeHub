@extends('layouts.marketplace')
@section('content')
@php
    $primary = $product->images->first();
    $available = (int) ($product->inventory?->quantity ?? 0);
    $canOrder = $available >= $product->minimum_order_quantity;
    $description = trim((string) $product->description);
    $isPlaceholder = str_starts_with(strtolower($description), 'fictional demonstration product');
@endphp
<main class="py-4 py-lg-5">
    <div class="container">
        <nav aria-label="Breadcrumb" class="mb-4"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('marketplace.index') }}">Marketplace</a></li><li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li></ol></nav>
        <div class="row g-4 g-lg-5">
            <div class="col-12 col-lg-6">
                <div class="product-gallery-main" data-product-gallery>
                    @if($primary)
                        <img id="product-gallery-main-image" src="{{ Storage::disk('public')->url($primary->path) }}" alt="{{ $primary->alt_text ?: $product->name }}">
                    @else
                        <i data-lucide="package-open" width="64" aria-hidden="true"></i>
                    @endif
                </div>
                @if($product->images->count() > 1)
                    <div class="d-flex flex-wrap gap-2 mt-3" aria-label="Product images">
                        @foreach($product->images as $image)
                            <button class="product-gallery-select" type="button" data-gallery-image="{{ Storage::disk('public')->url($image->path) }}" data-gallery-alt="{{ $image->alt_text ?: $product->name }}" aria-label="View image {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                                <img src="{{ Storage::disk('public')->url($image->path) }}" alt="" class="product-gallery-thumb" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
            <section class="col-12 col-lg-6" aria-labelledby="product-title">
                <div class="zyr-eyebrow">{{ $product->category?->name }}</div>
                <h1 id="product-title" class="display-6 fw-bold mt-2">{{ $product->name }}</h1>
                <p class="text-muted">SKU {{ $product->sku }} · Sold by <a href="{{ route('vendors.show', $product->vendor->slug) }}">{{ $product->vendor->business_name }}</a></p>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-4"><span class="rating-stars">{{ $product->verified_rating_avg ? number_format($product->verified_rating_avg, 1).' ★' : 'No verified ratings yet' }}</span><span class="small text-muted">({{ $product->verified_reviews_count }} verified reviews)</span></div>
                <div class="price-lg">&#8369;{{ number_format((float) $product->price, 2) }} <span>/ {{ $product->unit?->abbreviation }}</span></div>
                <p class="mt-4">{{ $isPlaceholder ? 'Product details are available from the vendor. Contact them to confirm specifications before ordering.' : ($description ?: 'Wholesale product from an approved marketplace vendor.') }}</p>
                <div class="row g-3 my-3">
                    <div class="col-6"><div class="small text-muted">Minimum order</div><strong>{{ $product->minimum_order_quantity }} {{ $product->unit?->abbreviation }}</strong></div>
                    <div class="col-6"><div class="small text-muted">Availability</div><x-ui.status :value="$available > 0 ? ($available <= $product->inventory->low_stock_threshold ? 'low_stock' : 'in_stock') : 'out_of_stock'" /><div class="small text-muted mt-1">{{ number_format($available) }} available</div></div>
                </div>
                @auth
                    <form data-cart-form action="{{ route('cart.items.store') }}" method="POST" class="d-flex flex-wrap gap-2">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <div class="cart-quantity-control"><label class="form-label small" for="product-quantity">Quantity</label><input id="product-quantity" type="number" name="quantity" class="form-control" min="{{ $product->minimum_order_quantity }}" max="{{ $available }}" value="{{ $product->minimum_order_quantity }}" @disabled(!$canOrder)></div>
                        <button class="btn btn-primary align-self-end" type="submit" @disabled(!$canOrder)><i data-lucide="shopping-cart" width="17" aria-hidden="true"></i> Add to cart</button>
                    </form>
                @else
                    <a class="btn btn-primary" href="{{ route('login') }}">Log in to add to cart</a>
                @endauth
            </section>
        </div>

        <section class="mt-5 pt-4 border-top" aria-labelledby="reviews-heading">
            <h2 id="reviews-heading" class="h4 fw-bold">Verified customer reviews</h2>
            @forelse($product->reviews as $review)
                <article class="zyr-card p-3 p-md-4 mt-3"><div class="d-flex flex-wrap justify-content-between gap-2"><strong>{{ $review->customer?->user?->name }}</strong><span class="rating-stars">{{ $review->rating }} ★</span></div>@if($review->title)<h3 class="h6 mt-2">{{ $review->title }}</h3>@endif<p class="small text-muted mb-0">{{ $review->body }}</p></article>
            @empty
                <x-ui.empty title="No verified reviews yet" message="Verified reviews will appear after completed orders." />
            @endforelse
        </section>

        <section class="mt-5" aria-labelledby="related-heading">
            <h2 id="related-heading" class="h4 fw-bold">Related products</h2>
            <div class="row g-3 g-lg-4 mt-1">
                @forelse($related as $relatedProduct)
                    <div class="col-12 col-sm-6 col-lg-3"><x-ui.product-card :product="$relatedProduct" /></div>
                @empty
                    <div class="col-12"><x-ui.empty title="No related products yet" /></div>
                @endforelse
            </div>
        </section>
    </div>
</main>
@endsection