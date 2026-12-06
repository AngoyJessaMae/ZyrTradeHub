@extends('layouts.dashboard')
@section('content')
<header class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><div class="zyr-eyebrow">Catalog management</div><h1 class="h2 fw-bold mt-2 mb-1">Products</h1><p class="text-muted mb-0">Manage your catalog and publication status.</p></div>
    <x-ui.button href="{{ route('vendor.products.create') }}" icon="plus">Create product</x-ui.button>
</header>
<form method="GET" class="zyr-card p-3 mb-4">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-md-6 col-lg-4"><label class="form-label small fw-semibold" for="vendor-product-search">Search</label><input id="vendor-product-search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Name or SKU"></div>
        <div class="col-6 col-lg-2"><label class="form-label small fw-semibold" for="vendor-product-status">Status</label><select id="vendor-product-status" class="form-select" name="status"><option value="">All statuses</option><option value="draft" @selected(request('status')==='draft')>Draft</option><option value="active" @selected(request('status')==='active')>Published</option><option value="archived" @selected(request('status')==='archived')>Archived</option></select></div>
        <div class="col-6 col-lg-3"><label class="form-label small fw-semibold" for="vendor-product-category">Category</label><select id="vendor-product-category" class="form-select" name="category_id"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(request('category_id')==$category->id)>{{ $category->name }}</option>@endforeach</select></div>
        <div class="col-8 col-lg-2"><label class="form-label small fw-semibold" for="vendor-product-sort">Sort</label><select id="vendor-product-sort" class="form-select" name="sort"><option value="newest" @selected(request('sort','newest')==='newest')>Newest</option><option value="name" @selected(request('sort')==='name')>Name</option><option value="price_asc" @selected(request('sort')==='price_asc')>Price: low to high</option><option value="price_desc" @selected(request('sort')==='price_desc')>Price: high to low</option></select></div>
        <div class="col-4 col-lg-1"><button class="btn btn-outline-primary w-100" type="submit" aria-label="Apply filters"><i data-lucide="search" width="17" aria-hidden="true"></i></button></div>
    </div>
</form>
@if($products->count())
    <x-ui.table :headers="['Product','SKU','Price','Inventory','Status','Actions']">
        @foreach($products as $product)
            <tr><td><a class="fw-semibold text-decoration-none" href="{{ route('vendor.products.show',$product) }}">{{ $product->name }}</a><div class="small text-muted">{{ $product->category?->name }}</div></td><td class="small text-muted">{{ $product->sku }}</td><td><span class="text-nowrap">&#8369;{{ number_format((float) $product->price, 2) }}</span><div class="small text-muted">MOQ {{ $product->minimum_order_quantity }}</div></td><td>@if($product->inventory)<span class="fw-semibold">{{ number_format($product->inventory->quantity) }}</span><div class="small text-muted">Threshold {{ $product->inventory->low_stock_threshold }}</div>@endif</td><td><x-ui.status :value="$product->status->value" /></td><td class="text-end"><a class="btn btn-sm btn-light" href="{{ route('vendor.products.edit',$product) }}" aria-label="Edit {{ $product->name }}"><i data-lucide="pencil" width="16" aria-hidden="true"></i></a></td></tr>
        @endforeach
    </x-ui.table>
    <x-ui.pagination :items="$products" />
@else
    <x-ui.empty title="No products found" message="Create your first product or adjust your filters." icon="package-open"><a class="btn btn-primary mt-3" href="{{ route('vendor.products.create') }}">Create product</a></x-ui.empty>
@endif
@endsection