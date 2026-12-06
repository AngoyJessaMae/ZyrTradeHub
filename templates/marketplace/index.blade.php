@extends('layouts.marketplace')
@section('content')
<main class="marketplace-page py-5" data-catalog-url="{{ route('catalog.index') }}">
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div><div class="zyr-eyebrow">Verified wholesale supply</div><h1 class="h2 fw-bold mt-2 mb-1">Browse the marketplace</h1><p class="text-muted mb-0">Compare published products from approved ZyrTradeHub vendors.</p></div>
            <button class="btn btn-outline-primary d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#mobileFilters"><i data-lucide="sliders-horizontal" width="17"></i> Filters</button>
        </div>
        <div class="row g-4">
            <aside class="col-lg-3 d-none d-lg-block"><div class="zyr-card p-4 sticky-top catalog-filter-panel" style="top:90px"><div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 fw-bold mb-0">Filter products</h2><button class="btn btn-link btn-sm p-0" type="button" data-clear-filters>Clear</button></div><form data-catalog-filters>@include('marketplace.partials.filters',['idPrefix'=>'desktop'])</form></div></aside>
            <section class="col-lg-9">
                <form class="catalog-search mb-3" data-catalog-search><label class="visually-hidden" for="catalogSearch">Search products</label><div class="input-group input-group-lg"><span class="input-group-text bg-white"><i data-lucide="search" width="19"></i></span><input id="catalogSearch" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Search products, SKU, or description" autocomplete="off"><button class="btn btn-primary" type="submit">Search</button></div></form>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3"><div><span class="fw-semibold" data-result-count>{{ $products->total() }}</span> products <div class="d-inline-flex flex-wrap gap-1 ms-2" data-active-filters></div></div><label class="d-flex align-items-center gap-2 small text-muted">Sort <select class="form-select form-select-sm" name="sort" data-catalog-sort><option value="newest">Newest</option><option value="price_asc">Price: low to high</option><option value="price_desc">Price: high to low</option><option value="rating">Top rated</option><option value="name">Name</option></select></label></div>
                <div class="catalog-grid row g-4" data-catalog-grid>@forelse($products as $product)<div class="col-12 col-sm-6 col-xl-4"><x-ui.product-card :product="$product" /></div>@empty<div class="col-12"><x-ui.empty title="No products match these filters" message="Try clearing a filter or searching for a different product." /></div>@endforelse</div>
                <div data-catalog-pagination><x-ui.pagination :items="$products" /></div>
            </section>
        </div>
    </div>
</main>
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileFilters" aria-labelledby="mobileFiltersHeading"><div class="offcanvas-header"><h2 class="h5 mb-0" id="mobileFiltersHeading">Filter products</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button></div><div class="offcanvas-body"><form data-catalog-filters>@include('marketplace.partials.filters',['idPrefix'=>'mobile'])</form></div></div>
@endsection
