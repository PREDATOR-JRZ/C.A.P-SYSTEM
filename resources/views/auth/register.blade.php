@extends('layouts.app')
@section('title', 'Register')
@section('content')
<form method="POST" action="{{ route('register') }}" class="card registration-card" data-auth-wizard data-step-count="4" data-firebase-auth="register" data-verification-url="{{ route('verification.notice') }}">
    @csrf
    <h2>Register a Student Account</h2>
    <p class="muted">Complete each section to create your CICS applicant account.</p>
    @if ($errors->any()) <div class="alert error">Please review your registration details.</div> @endif

    <ol class="auth-step-progress" style="--step-count:4" aria-label="Registration steps">
        <li aria-current="step" data-auth-step-indicator>1. Personal</li>
        <li data-auth-step-indicator>2. Application</li>
        <li data-auth-step-indicator>3. Contact</li>
        <li data-auth-step-indicator>4. Account</li>
    </ol>

    <section class="auth-step-panel" data-auth-step aria-labelledby="registration-personal-heading">
        <h3 id="registration-personal-heading">Personal information</h3>
        <div class="grid-form">
            @foreach ([['first_name','First name','text',true,'e.g. Juan'],['middle_name','Middle name','text',false,'e.g. Santos'],['last_name','Last name','text',true,'e.g. Dela Cruz'],['birthdate','Birthdate','date',true,'']] as [$n,$l,$t,$r,$placeholder])
                <div>
                    <label>{{ $l }}</label>
                    <input type="{{ $t }}" name="{{ $n }}" value="{{ old($n) }}" @if($placeholder !== '') placeholder="{{ $placeholder }}" @endif @if(in_array($n, ['first_name', 'middle_name', 'last_name'], true)) maxlength="80" @endif @if($n === 'birthdate') max="{{ today()->subDay()->toDateString() }}" @endif @required($r)>
                    @error($n)<div class="err">{{ $message }}</div>@enderror
                </div>
            @endforeach
            <div><label>Sex</label>
                <select name="sex" required><option value="">Select…</option>@foreach (['Male','Female'] as $s)<option @selected(old('sex')===$s)>{{ $s }}</option>@endforeach</select>
                @error('sex')<div class="err">{{ $message }}</div>@enderror</div>
        </div>
    </section>

    <section class="auth-step-panel" data-auth-step aria-labelledby="registration-application-heading" hidden>
        <h3 id="registration-application-heading">Application details</h3>
        <p class="muted">Choose your student status and the CICS course you want to apply for.</p>
        <div class="grid-form">
            <div><label>Status</label>
                <select name="student_status" id="student_status" required>
                    <option value="">Select…</option>
                    @foreach (config('cics.student_statuses') as $s)<option @selected(old('student_status')===$s)>{{ $s }}</option>@endforeach
                </select>@error('student_status')<div class="err">{{ $message }}</div>@enderror</div>
            <div><label>Course applying for</label>
                <select name="course_applied" required>
                    <option value="">Select…</option>
                    @foreach (config('cics.courses') as $code => $name)<option value="{{ $code }}" @selected(old('course_applied')===$code)>{{ $code }} — {{ $name }}</option>@endforeach
                </select>@error('course_applied')<div class="err">{{ $message }}</div>@enderror</div>
            <div id="prev_school_box"><label>Previous school <span class="muted">(Transferee / Shifter / Irregular)</span></label>
                    <input name="previous_school" id="previous_school" maxlength="255" value="{{ old('previous_school') }}" placeholder="Enter your previous school">@error('previous_school')<div class="err">{{ $message }}</div>@enderror</div>
        </div>
    </section>

    <section class="auth-step-panel" data-auth-step aria-labelledby="registration-contact-heading" hidden>
        <h3 id="registration-contact-heading">Contact information</h3>
        <div class="grid-form">
            <div><label>Contact number</label><input name="contact_number" maxlength="30" value="{{ old('contact_number') }}" placeholder="e.g. 0917 123 4567" required>@error('contact_number')<div class="err">{{ $message }}</div>@enderror</div>
            <div><label>Home address</label><input name="address" maxlength="255" value="{{ old('address') }}" placeholder="Street, barangay, city" required>@error('address')<div class="err">{{ $message }}</div>@enderror</div>
            <div><label>Parent / Guardian</label><input name="guardian_name" maxlength="120" value="{{ old('guardian_name') }}" placeholder="Enter parent or guardian name"></div>
            <div><label>Guardian contact number</label><input name="guardian_contact" maxlength="30" value="{{ old('guardian_contact') }}" placeholder="e.g. 0917 123 4567"></div>
        </div>
    </section>

    <section class="auth-step-panel" data-auth-step aria-labelledby="registration-account-heading" hidden>
        <h3 id="registration-account-heading">Account details</h3>
        <p class="muted">Firebase will email you a verification link before you can sign in.</p>
        <div class="grid-form">
            <div><label>Email</label><input type="email" name="email" maxlength="255" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
            <div><label>Password</label><input type="password" name="password" minlength="8" placeholder="Create a password (at least 8 characters)" autocomplete="new-password" required>@error('password')<div class="err">{{ $message }}</div>@enderror</div>
            <div><label>Confirm password</label><input type="password" name="password_confirmation" minlength="8" placeholder="Re-enter your password" autocomplete="new-password" required></div>
        </div>
    </section>

    <div class="auth-step-actions">
        <button class="btn ghost" type="button" data-auth-step-back hidden>Back</button>
        <button class="btn" type="button" data-auth-step-next>Next</button>
        <button class="btn" type="submit" data-auth-step-submit hidden>Create account</button>
    </div>
    <div class="err" role="status" aria-live="polite" data-auth-message></div>
    <p class="muted">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
</form>
<script type="application/json" id="firebase-config">@json(config('services.firebase.web'))</script>
<script defer src="{{ asset('js/auth-wizard.js') }}"></script>
<script type="module" src="{{ asset('js/firebase-auth.js') }}"></script>
@endsection
