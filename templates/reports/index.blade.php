@extends('layouts.dashboard')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <div class="zyr-eyebrow">{{ $admin ? 'Administrator workspace' : 'Vendor workspace' }}</div>
        <h1 class="h2 fw-bold mt-2">Reports</h1>
        <p class="text-muted mb-0">Sales, orders, inventory and payment activity</p>
    </div>
</div>

<section class="zyr-card p-4" data-report-page data-report-endpoint="{{ $admin ? url('/api/admin/reports') : url('/api/vendor/reports') }}">
    <form class="row g-3 align-items-end" data-report-filter>
        <div class="col-12 col-lg-3">
            <label class="form-label" for="report-type">Report type</label>
            <select id="report-type" name="type" class="form-select">
                @foreach($types as $type)
                    <option value="{{ $type }}">{{ ucwords(str_replace('_',' ',$type)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="report-from">From</label>
            <input id="report-from" name="from" type="date" class="form-control">
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="report-to">To</label>
            <input id="report-to" name="to" type="date" class="form-control">
        </div>
        <div class="col-12 col-sm-6 col-lg-2">
            <label class="form-label" for="report-status">Status</label>
            <select id="report-status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach(['pending','confirmed','processing','completed','cancelled','refunded'] as $status)
                    <option value="{{ $status }}">{{ ucwords(str_replace('_',' ',$status)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-sm-3 col-lg-1">
            <label class="form-label" for="report-per-page">Rows</label>
            <select id="report-per-page" name="per_page" class="form-select">
                @foreach([25,50,100] as $count)
                    <option value="{{ $count }}" @selected($count === 25)>{{ $count }}</option>
                @endforeach
            </select>
        </div>
        <input type="hidden" name="page" value="1">
        <div class="col-6 col-sm-3 col-lg-2 d-grid">
            <button type="submit" class="btn btn-primary">Preview</button>
        </div>
    </form>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
        <div class="d-flex gap-2 flex-wrap" data-report-summary aria-live="polite"></div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary disabled" aria-disabled="true" data-report-download="csv">Download CSV</a>
            <a class="btn btn-outline-primary disabled" aria-disabled="true" data-report-download="pdf">Download PDF</a>
        </div>
    </div>

    <div class="table-responsive mt-4">
        <table class="table align-middle mb-0">
            <thead data-report-head></thead>
            <tbody data-report-body><tr><td class="text-muted">Select a report to view its records.</td></tr></tbody>
        </table>
    </div>
    <nav class="d-flex justify-content-between align-items-center gap-3 mt-3" aria-label="Report preview pages">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-report-prev disabled>Previous</button>
        <span class="small text-muted" data-report-pagination aria-live="polite"></span>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-report-next disabled>Next</button>
    </nav>
</section>
@endsection