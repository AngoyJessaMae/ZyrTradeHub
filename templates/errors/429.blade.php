@extends('layouts.app')
@section('content')
<main class="container py-5 text-center">
    <h1 class="h2 fw-bold">Please wait before trying again</h1>
    <p class="text-muted">This action is temporarily rate limited. Try again in {{ max((int) $retryAfter, 1) }} seconds.</p>
    <a class="btn btn-primary" href="{{ url('/') }}">Return to marketplace</a>
</main>
@endsection