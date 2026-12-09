@extends('layouts.dashboard', ['title' => "Vendor: {$vendor->business_name}"])

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0">Vendor profile</h1>
        <a href="{{ route('admin.vendors.index') }}" class="btn btn-outline-secondary btn-sm">Back to vendors</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="zyr-card p-4">
                <h2 class="h5 fw-semibold mb-3">Business details</h2>
                <div class="row g-3">
                    <div class="col-sm-6"><p class="small text-secondary mb-1">Legal name</p><p class="fw-medium">{{ $vendor->legal_name }}</p></div>
                    <div class="col-sm-6"><p class="small text-secondary mb-1">Business name</p><p class="fw-medium">{{ $vendor->business_name }}</p></div>
                    <div class="col-sm-6"><p class="small text-secondary mb-1">Registration number</p><p class="fw-medium">{{ $vendor->registration_number ?? '—' }}</p></div>
                    <div class="col-sm-6"><p class="small text-secondary mb-1">Status</p><x-ui.status :value="$vendor->status" /></div>
                    <div class="col-sm-6"><p class="small text-secondary mb-1">Contact email</p><p class="fw-medium">{{ $vendor->contact_email }}</p></div>
                    <div class="col-sm-6"><p class="small text-secondary mb-1">Phone</p><p class="fw-medium">{{ $vendor->phone ?? '—' }}</p></div>
                    <div class="col-sm-12"><p class="small text-secondary mb-1">Address</p><p class="fw-medium">{{ $vendor->address ?? '—' }}</p></div>
                    <div class="col-sm-12"><p class="small text-secondary mb-1">Description</p><p class="fw-medium">{{ $vendor->description ?? '—' }}</p></div>
                </div>
            </div>

            <div class="zyr-card p-4 mt-4">
                <h2 class="h5 fw-semibold mb-3">Owner</h2>
                <div class="row g-3">
                    <div class="col-sm-6"><p class="small text-secondary mb-1">Name</p><p class="fw-medium">{{ $vendor->owner?->name ?? '—' }}</p></div>
                    <div class="col-sm-6"><p class="small text-secondary mb-1">Email</p><p class="fw-medium">{{ $vendor->owner?->email ?? '—' }}</p></div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="zyr-card p-4">
                <h2 class="h5 fw-semibold mb-3">Actions</h2>
                <div class="d-grid gap-2">
                    @if($vendor->status->value === 'pending')
                        <button type="button" class="btn btn-primary" data-admin-action data-url="{{ route('admin.vendors.approve', $vendor) }}">Approve application</button>
                        <button type="button" class="btn btn-outline-danger" data-admin-action data-reason="1" data-url="{{ route('admin.vendors.reject', $vendor) }}">Reject application</button>
                    @endif
                    @if($vendor->status->value === 'approved')
                        <button type="button" class="btn btn-outline-danger" data-admin-action data-reason="1" data-url="{{ route('admin.vendors.suspend', $vendor) }}">Suspend vendor</button>
                    @endif
                    @if($vendor->status->value === 'suspended')
                        <button type="button" class="btn btn-primary" data-admin-action data-url="{{ route('admin.vendors.reactivate', $vendor) }}">Reactivate vendor</button>
                    @endif
                </div>
            </div>

            @if($vendor->status->value !== 'pending' && $vendor->products->isNotEmpty())
                <div class="zyr-card p-4 mt-4">
                    <h2 class="h5 fw-semibold mb-3">Products ({{ $vendor->products->count() }})</h2>
                    <div class="d-flex flex-column gap-2">
                        @foreach($vendor->products->take(5) as $product)
                            <span class="text-dark d-flex align-items-center justify-content-between p-2 bg-light rounded">
                                <span class="small">{{ $product->name }}</span>
                                <x-ui.status :value="$product->status" />
                            </span>
                        @endforeach
                        @if($vendor->products->count() > 5)
                            <a href="{{ route('admin.products.index', ['vendor_id' => $vendor->id]) }}" class="small text-primary">View all {{ $vendor->products->count() }} products</a>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
