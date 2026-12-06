@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <section class="zyr-card p-4 p-md-5">
            <div class="zyr-eyebrow mb-2">Account access</div>
            <h1 class="h3 fw-bold">Reset your password</h1>
            <p class="text-muted">Enter your account email to request reset instructions.</p>
            <form method="POST" action="{{ route('password.email') }}" class="mt-4">
                @csrf
                <x-ui.field name="email" label="Email address" type="email" autocomplete="email" required />
                <button class="btn btn-primary w-100" type="submit"><i data-lucide="mail" width="17" aria-hidden="true"></i> Send reset instructions</button>
            </form>
            <a class="small d-inline-block mt-3" href="{{ route('login') }}">Back to sign in</a>
        </section>
    </div>
</div>
@endsection