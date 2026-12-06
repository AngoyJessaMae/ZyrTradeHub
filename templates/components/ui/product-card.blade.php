@props(['product'])
@php
    $image = $product->images?->firstWhere('is_primary', true) ?: $product->images?->first();
    $description = trim((string) $product->description);
    $isPlaceholder = str_starts_with(strtolower($description), 'fictional demonstration product');
@endphp
<article class="zyr-card overflow-hidden h-100 d-flex flex-column product-card">
    <a href="{{ route('products.show', $product->slug) }}" class="zyr-product-thumb text-decoration-none" aria-label="View {{ $product->name }}">
        @if($image)
            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->alt_text ?: $product->name }}" loading="lazy">
        @else
            <i data-lucide="package-open" aria-hidden="true"></i>
        @endif
    </a>
    <div class="p-3 p-md-4 d-flex flex-column flex-grow-1">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <a class="small text-muted text-decoration-none" href="{{ route('vendors.show', $product->vendor?->slug) }}">{{ $product->vendor?->business_name }}</a>
            @if($product->inventory)<x-ui.status :value="$product->inventory->quantity > 0 ? ($product->inventory->quantity <= $product->inventory->low_stock_threshold ? 'low_stock' : 'in_stock') : 'out_of_stock'" />@endif
        </div>
        <h3 class="h6 fw-bold mb-2"><a class="text-dark text-decoration-none" href="{{ route('products.show', $product->slug) }}">{{ $product->name }}</a></h3>
        <p class="small text-muted flex-grow-1">{{ $isPlaceholder ? 'Product details are available from the vendor.' : ($description ?: 'Wholesale product from an approved marketplace vendor.') }}</p>
        <div class="small text-muted mb-2">MOQ {{ $product->minimum_order_quantity }} {{ $product->unit?->abbreviation }} @if(isset($product->verified_rating_avg)) · <span class="rating-stars">{{ $product->verified_rating_avg ? number_format($product->verified_rating_avg, 1).' ★' : 'No ratings' }}</span> <span>({{ $product->verified_reviews_count ?? 0 }})</span>@endif</div>
        <div class="d-flex justify-content-between align-items-center mt-2 gap-2"><strong class="fs-5 text-nowrap">&#8369;{{ number_format((float) $product->price, 2) }}</strong><span class="small text-muted">/ {{ $product->unit?->abbreviation }}</span></div>
    </div>
</article>