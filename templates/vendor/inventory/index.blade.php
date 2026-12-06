@extends('layouts.dashboard')
@section('content')
<header class="mb-4"><div class="zyr-eyebrow">Stock control</div><h1 class="h2 fw-bold mt-2 mb-1">Inventory</h1><p class="text-muted mb-0">Track quantities and record every stock change.</p></header>
<form method="GET" class="zyr-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-6"><label class="form-label small fw-semibold" for="inventory-search">Search</label><input id="inventory-search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Product name or SKU"></div>
        <div class="col-8 col-md-4"><label class="form-label small fw-semibold" for="inventory-status">Status</label><select id="inventory-status" class="form-select" name="status"><option value="">All inventory</option><option value="in_stock" @selected(request('status')==='in_stock')>In stock</option><option value="low" @selected(request('status')==='low')>Low stock</option><option value="out" @selected(request('status')==='out')>Out of stock</option></select></div>
        <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Filter</button></div>
    </div>
</form>
@if($inventories->count())
    <x-ui.table :headers="['Product','Current stock','Threshold','Status','Last movement','']">
        @foreach($inventories as $inventory)
            @php($status=$inventory->quantity===0?'out_of_stock':($inventory->quantity<=$inventory->low_stock_threshold?'low_stock':'in_stock'))
            <tr data-inventory-row="{{ $inventory->id }}">
                <td><a href="{{ route('vendor.products.show',$inventory->product) }}" class="fw-semibold text-decoration-none">{{ $inventory->product->name }}</a><div class="small text-muted">{{ $inventory->product->sku }}</div></td>
                <td class="fw-bold" data-quantity>{{ number_format($inventory->quantity) }}</td>
                <td>{{ number_format($inventory->low_stock_threshold) }}</td>
                <td data-status><x-ui.status :value="$status" /></td>
                <td class="small text-muted" data-movement>{{ $inventory->movements()->latest()->value('notes') ?: 'No movements yet' }}</td>
                <td class="text-end"><button type="button" class="btn btn-sm btn-primary" data-adjust-inventory="{{ $inventory->id }}" data-adjust-url="{{ route('vendor.inventory.adjust',$inventory) }}" data-product="{{ $inventory->product->name }}">Adjust stock</button></td>
            </tr>
        @endforeach
    </x-ui.table>
    <x-ui.pagination :items="$inventories" />
@else
    <x-ui.empty title="No inventory records found" message="Try another filter or create a product first." icon="boxes" />
@endif

<x-ui.modal-form id="inventoryAdjustmentModal" title="Adjust inventory">
    <form id="inventoryAdjustmentForm" method="POST">
        @csrf
        <div class="alert alert-light small">Every adjustment is recorded in stock movement history. Manual changes require a reason.</div>
        <div class="alert alert-danger d-none" data-inventory-error role="alert"></div>
        <label class="form-label fw-semibold" for="adjustment_type">Change type</label>
        <select class="form-select mb-3" name="type" id="adjustment_type"><option value="restock">Restock</option><option value="adjustment">Manual adjustment</option></select>
        <label class="form-label fw-semibold" for="adjustment_quantity">Quantity change</label>
        <input class="form-control mb-3" type="number" name="quantity" id="adjustment_quantity" min="1" max="1000000" required>
        <label class="form-label fw-semibold" for="adjustment_reason">Reason</label>
        <textarea class="form-control mb-3" name="reason" id="adjustment_reason" rows="3" minlength="3" maxlength="500" required placeholder="e.g. Received supplier shipment"></textarea>
        <div class="d-flex justify-content-end gap-2"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button><x-ui.button type="submit">Save adjustment</x-ui.button></div>
    </form>
</x-ui.modal-form>
@endsection