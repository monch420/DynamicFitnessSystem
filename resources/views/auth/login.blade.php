@extends('layouts.app')
@section('title', 'Admin Login — Dynamic Workout')
@section('content')
<div class="min-vh-100 d-flex align-items-center justify-content-center p-3" style="background:radial-gradient(ellipse at 10% 10%,rgba(239,68,68,.12),transparent 35%),radial-gradient(ellipse at 90% 90%,rgba(34,197,94,.12),transparent 35%),#0a0c0f">
  <div class="dw-card p-4 p-md-5 w-100" style="max-width:440px">
    <div class="text-center mb-4">
      <img src="{{ asset('assets/images/logo.jpg') }}" width="76" height="76" class="rounded-circle mb-3" alt="Dynamic Workout Fitness Center">
      <div class="section-kicker">Staff access</div>
      <h1 class="h2 mb-1">Dynamic <span class="text-lime">Workout</span></h1>
      <div class="text-muted2 small">Gym Operations · Calabuso, Biñan</div>
    </div>
    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
      @csrf
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" required>
      </div>
      <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" name="remember" id="remember">
        <label class="form-check-label" for="remember">Remember me</label>
      </div>
      <button class="btn btn-lime w-100 py-2">Sign In</button>
      <a href="{{ route('home') }}" class="d-block text-center mt-3 small text-muted2"><i class="bi bi-arrow-left"></i> Back to website</a>
    </form>
  </div>
</div>
@endsection
