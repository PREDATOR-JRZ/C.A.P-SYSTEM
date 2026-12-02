@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="auth-wrap"><div class="card">
    <div class="auth-head"><h2>Welcome back</h2><p>College of Information and Computing Sciences</p></div>
    <div class="auth-body">
    <form method="POST" action="{{ route('login.store') }}" data-auth-wizard data-step-count="2" data-firebase-auth="login">
        @csrf
        <ol class="auth-step-progress" style="--step-count:2" aria-label="Login steps">
            <li aria-current="step" data-auth-step-indicator>1. Email</li>
            <li data-auth-step-indicator>2. Password</li>
        </ol>
        <section class="auth-step-panel" data-auth-step aria-labelledby="login-email-heading">
            <h3 id="login-email-heading">Enter your email</h3>
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            @error('email')<div class="err">{{ $message }}</div>@enderror
        </section>
        <section class="auth-step-panel" data-auth-step aria-labelledby="login-password-heading" hidden>
            <h3 id="login-password-heading">Enter your password</h3>
            <label>Password</label>
            <input type="password" name="password" minlength="8" autocomplete="current-password" required>
            <button class="btn ghost" type="button" id="firebase-link-account">Set up Firebase sign-in for an existing account</button>
        </section>
        <div class="auth-step-actions">
            <button class="btn ghost" type="button" data-auth-step-back hidden>Back</button>
            <button class="btn" type="button" data-auth-step-next>Next</button>
            <button class="btn" type="submit" data-auth-step-submit hidden>Log in</button>
        </div>
        <div class="err" role="status" aria-live="polite" data-auth-message></div>
    </form>
    <p class="muted">New applicant? <a href="{{ route('register') }}">Register a student account</a></p>
</div></div></div>
<script type="application/json" id="firebase-config">@json(config('services.firebase.web'))</script>
<script defer src="{{ asset('js/auth-wizard.js') }}"></script>
<script type="module" src="{{ asset('js/firebase-auth.js') }}"></script>
@endsection
