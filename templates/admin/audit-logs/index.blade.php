@extends('layouts.dashboard')
@section('content')
<div class="d-flex justify-content-between align-items-center gap-3 mb-4">
    <div><div class="zyr-eyebrow">Security and operations</div><h1 class="h2 fw-bold mt-2">Audit activity</h1></div>
</div>
<section class="zyr-card p-4">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-12 col-md-3"><label class="form-label" for="audit-search">Search</label><input id="audit-search" class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120"></div>
        <div class="col-6 col-md-2"><label class="form-label" for="audit-action">Action</label><input id="audit-action" class="form-control" name="action" value="{{ $filters['action'] ?? '' }}" maxlength="64"></div>
        <div class="col-6 col-md-2"><label class="form-label" for="audit-result">Result</label><select id="audit-result" class="form-select" name="result"><option value="">All</option>@foreach(['success','failure','denied','rate_limited','requested'] as $result)<option value="{{ $result }}" @selected(($filters['result'] ?? '') === $result)>{{ ucwords(str_replace('_',' ',$result)) }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><label class="form-label" for="audit-from">From</label><input id="audit-from" class="form-control" type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
        <div class="col-6 col-md-2"><label class="form-label" for="audit-to">To</label><input id="audit-to" class="form-control" type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
        <div class="col-12 col-md-1 d-grid"><button class="btn btn-primary" type="submit" aria-label="Apply filters"><i data-lucide="search" width="17"></i></button></div>
    </form>
    <div class="table-responsive mt-4">
        <table class="table align-middle mb-0">
            <thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Resource</th><th>Result</th><th>IP address</th><th></th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr><td class="text-nowrap">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td><td>{{ $log->user?->name ?? 'System or guest' }}</td><td>{{ $log->action }}</td><td>{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : 'Request' }}</td><td>{{ ucwords(str_replace('_',' ',$log->result)) }}</td><td>{{ $log->ip_address }}</td><td><a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.audit-logs.show',$log) }}" aria-label="View audit event"><i data-lucide="eye" width="16"></i></a></td></tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No audit events match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $logs->links() }}</div>
</section>
@endsection