@extends('layouts.dashboard')
@section('content')
<header class="mb-4"><div class="zyr-eyebrow">Vendor operations</div><h1 class="h2 fw-bold mt-2 mb-1">Payment verification</h1><p class="text-muted mb-0">Review customer-submitted proofs for your vendor orders.</p></header>
<form class="row g-2 align-items-end mb-3" method="GET">
    <div class="col-8 col-md-4"><label class="form-label small fw-semibold" for="submission-status">Status</label><select class="form-select" id="submission-status" name="status"><option value="">All statuses</option>@foreach(['pending','approved','rejected'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
    <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Filter</button></div>
</form>
<x-ui.table :headers="['Vendor order','Customer','Amount','Reference','Status','Actions']">
    @forelse($submissions as $submission)
        <tr>
            <td>{{ $submission->payment->vendorOrder->vendor_order_number }}</td>
            <td>{{ $submission->payment->vendorOrder->order->customer->user->name }}</td>
            <td class="text-nowrap">&#8369;{{ number_format((float) $submission->payment->amount, 2) }}</td>
            <td>{{ $submission->reference_number ?: 'Not provided' }}</td>
            <td><x-ui.status :value="$submission->status->value" /></td>
            <td><div class="d-flex flex-wrap justify-content-end gap-1"><a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener noreferrer" href="{{ route('vendor.payments.proof', $submission) }}" aria-label="Preview payment proof for {{ $submission->payment->vendorOrder->vendor_order_number }}">Preview proof</a>@if($submission->status->value === 'pending')<button class="btn btn-sm btn-primary" type="button" data-payment-review data-url="{{ route('vendor.payments.review', $submission) }}" data-approve="1">Approve</button><button class="btn btn-sm btn-outline-danger" type="button" data-payment-review data-url="{{ route('vendor.payments.review', $submission) }}" data-approve="0">Reject</button>@endif</div></td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted py-5">No payment proofs found.</td></tr>
    @endforelse
</x-ui.table>
<div class="mt-3">{{ $submissions->links() }}</div>
@endsection