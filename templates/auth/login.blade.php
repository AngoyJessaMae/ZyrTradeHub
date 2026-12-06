@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <section class="zyr-card p-4 p-md-5">
            <div class="zyr-eyebrow mb-2">Welcome back</div>
            <h1 class="h3 fw-bold">Sign in to ZyrTradeHub</h1>
            <p class="text-muted">Manage your trade activity from one secure workspace.</p>
            <form method="POST" action="{{ route('login.store') }}" class="mt-4">
                @csrf
                <x-ui.field name="email" label="Email address" type="email" autocomplete="email" required autofocus />
                <x-ui.field name="password" label="Password" type="password" autocomplete="current-password" required />
                <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="remember" value="1" id="remember"><label class="form-check-label" for="remember">Remember me</label></div>
                <button class="btn btn-primary w-100" type="submit"><i data-lucide="log-in" width="17" aria-hidden="true"></i> Sign in</button>
            </form>
            <div class="d-flex flex-wrap justify-content-between gap-2 mt-4 small"><a href="{{ route('password.request') }}">Forgot password?</a><a href="{{ route('register.customer') }}">Create an account</a></div>
        </section>
    </div>
</div>
@endsection