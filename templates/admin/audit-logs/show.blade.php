@extends('layouts.dashboard')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4"><div><div class="zyr-eyebrow">Security and operations</div><h1 class="h2 fw-bold mt-2">Audit event</h1></div><a class="btn btn-outline-secondary" href="{{ route('admin.audit-logs.index') }}">Back to activity</a></div>
<section class="zyr-card p-4">
    <dl class="row mb-0">
        <dt class="col-sm-3">Action</dt><dd class="col-sm-9">{{ $log->action }}</dd>
        <dt class="col-sm-3">Result</dt><dd class="col-sm-9">{{ ucwords(str_replace('_',' ',$log->result)) }}</dd>
        <dt class="col-sm-3">Actor</dt><dd class="col-sm-9">{{ $log->user?->name ?? 'System or guest' }}</dd>
        <dt class="col-sm-3">Resource</dt><dd class="col-sm-9">{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : 'Request' }}</dd>
        <dt class="col-sm-3">Timestamp</dt><dd class="col-sm-9">{{ $log->created_at?->format('Y-m-d H:i:s T') }}</dd>
        <dt class="col-sm-3">IP address</dt><dd class="col-sm-9">{{ $log->ip_address ?? 'Not available' }}</dd>
        <dt class="col-sm-3">User agent</dt><dd class="col-sm-9">{{ $log->user_agent ?? 'Not available' }}</dd>
    </dl>
    <hr>
    <h2 class="h6 fw-bold">Safe metadata</h2>
    <pre class="small bg-light border rounded p-3 mb-0">{{ json_encode($log->metadata ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
</section>
@endsection