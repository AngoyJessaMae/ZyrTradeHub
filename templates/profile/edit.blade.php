@extends('layouts.app')
@section('content')
<header class="mb-4"><div class="zyr-eyebrow">Account settings</div><h1 class="h2 fw-bold mt-2">Your profile</h1></header>
<div class="row g-4">
    <div class="col-12 col-lg-6">
        <section class="zyr-card p-4 h-100">
            <h2 class="h5 fw-bold">Profile details</h2>
            <form method="POST" action="{{ route('profile.update') }}" class="mt-3">
                @csrf @method('PUT')
                <x-ui.field name="name" label="Name" :value="$user->name" autocomplete="name" required />
                <x-ui.field name="email" label="Email address" type="email" :value="$user->email" autocomplete="email" required />
                <x-ui.field name="phone" label="Phone" type="tel" :value="$user->phone" autocomplete="tel" />
                <button class="btn btn-primary" type="submit"><i data-lucide="save" width="17" aria-hidden="true"></i> Save profile</button>
            </form>
        </section>
    </div>
    <div class="col-12 col-lg-6">
        <section class="zyr-card p-4 h-100">
            <h2 class="h5 fw-bold">Change password</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="mt-3">
                @csrf @method('PUT')
                <x-ui.field name="current_password" label="Current password" type="password" autocomplete="current-password" required />
                <x-ui.field name="password" label="New password" type="password" autocomplete="new-password" minlength="8" required />
                <x-ui.field name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" minlength="8" required />
                <button class="btn btn-outline-primary" type="submit"><i data-lucide="key-round" width="17" aria-hidden="true"></i> Change password</button>
            </form>
        </section>
    </div>
</div>
@endsection