@extends('layouts.app')
@section('title', 'Verify your email')
@section('content')
<div class="auth-wrap"><div class="card">
    <div class="auth-head"><h2>Verify your email</h2><p>One more step to access your CICS applicant account.</p></div>
    <div class="auth-body">
        <p>We sent a verification link to <strong>{{ request('email', 'your email address') }}</strong>.</p>
        <p class="muted">Open the link from your email. Once verified, this page will take you to your dashboard.</p>
        <p class="muted" role="status" aria-live="polite" data-verification-message>Waiting for email verification...</p>
        <button class="btn ghost" type="button" data-verification-resend disabled>Resend verification email</button>
        <p class="muted">Already verified or using a different browser? <a href="{{ route('login') }}">Continue to login</a></p>
        <form method="POST" action="{{ route('login.store') }}" data-firebase-email-verification data-verification-url="{{ route('verification.notice') }}" hidden>
            @csrf
        </form>
    </div>
</div></div>
<script type="application/json" id="firebase-config">@json(config('services.firebase.web'))</script>
<script type="module" src="{{ asset('js/firebase-email-verification.js') }}"></script>
@endsection
