@extends('layouts.app')
@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <section class="zyr-card p-4 p-md-5">
            <div class="zyr-eyebrow mb-2">Account access</div>
            <h1 class="h3 fw-bold">Choose a new password</h1>
            <form method="POST" action="{{ route('password.update') }}" class="mt-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-ui.field name="email" label="Email address" type="email" :value="$email" autocomplete="email" required />
                <x-ui.field name="password" label="New password" type="password" autocomplete="new-password" minlength="8" required />
                <x-ui.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" minlength="8" required />
                <button class="btn btn-primary w-100" type="submit"><i data-lucide="key-round" width="17" aria-hidden="true"></i> Reset password</button>
            </form>
        </section>
    </div>
</div>
@endsection