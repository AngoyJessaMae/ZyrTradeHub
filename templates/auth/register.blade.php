@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-md-10 col-lg-8">
        <section class="zyr-card p-4 p-md-5">
            <div class="zyr-eyebrow mb-2">{{ $type === 'vendor' ? 'Partner onboarding' : 'Marketplace access' }}</div>
            <h1 class="h3 fw-bold">Create your {{ $type }} account</h1>
            <form method="POST" action="{{ route('register.'.$type.'.store') }}" class="row g-3 mt-2">
                @csrf
                <div class="col-12 col-md-6"><x-ui.field name="name" label="Full name" autocomplete="name" required /></div>
                @if($type === 'vendor')<div class="col-12 col-md-6"><x-ui.field name="business_name" label="Business name" autocomplete="organization" required /></div>@endif
                <div class="col-12 col-md-6"><x-ui.field name="email" label="Email address" type="email" autocomplete="email" required /></div>
                <div class="col-12 col-md-6"><x-ui.field name="phone" label="Phone" type="tel" autocomplete="tel" /></div>
                <div class="col-12 col-md-6"><x-ui.field name="password" label="Password" type="password" autocomplete="new-password" minlength="8" required /><div class="form-text">Use at least 8 characters.</div></div>
                <div class="col-12 col-md-6"><x-ui.field name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" minlength="8" required /></div>
                <div class="col-12 d-flex flex-wrap align-items-center gap-2"><button class="btn btn-primary" type="submit"><i data-lucide="user-round-plus" width="17" aria-hidden="true"></i> Create account</button><a class="btn btn-link" href="{{ route('login') }}">Already have an account?</a></div>
            </form>
            @if($type === 'vendor')<p class="small text-muted mt-4 mb-0">Vendor accounts begin pending approval until reviewed by ZyrTradeHub.</p>@endif
        </section>
    </div>
</div>
@endsection