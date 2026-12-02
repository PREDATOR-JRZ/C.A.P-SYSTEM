@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="auth-wrap"><div class="card">
    <div class="auth-head"><p>College of Information and Computing Sciences</p></div>
    <div class="auth-body">
    <form method="POST" action="{{ route('login.store') }}" data-firebase-auth="login" data-verification-url="{{ route('verification.notice') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
        @error('email')<div class="err">{{ $message }}</div>@enderror
        <label for="password" style="margin-top:1rem">Password</label>
        <input id="password" type="password" name="password" minlength="8" autocomplete="current-password" required>
        <button class="auth-forgot-password" type="button" id="firebase-forgot-password">Forgot password?</button>
        <div class="auth-step-actions">
            <button class="btn" type="submit">Log in</button>
        </div>
        <div class="err" role="status" aria-live="polite" data-auth-message></div>
    </form>
    <p class="muted">New applicant? <a href="{{ route('register') }}">Register a student account</a></p>
</div></div></div>
<script type="application/json" id="firebase-config">@json(config('services.firebase.web'))</script>
<script type="module" src="{{ asset('js/firebase-auth.js') }}"></script>
@endsection
