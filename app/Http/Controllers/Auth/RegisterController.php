<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\User;
use App\Services\FirebaseAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Kreait\Firebase\Exception\AuthException;

class RegisterController extends Controller
{
    public function __construct(private readonly FirebaseAuthService $firebaseAuth)
    {
    }

    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $statuses = config('cics.student_statuses');

        $data = $request->validate([
            'first_name'       => ['required', 'string', 'max:80'],
            'middle_name'      => ['nullable', 'string', 'max:80'],
            'last_name'        => ['required', 'string', 'max:80'],
            'email'            => ['required', 'email', 'max:255', 'unique:users,email'],
            'firebase_id_token' => ['required', 'string'],
            'birthdate'        => ['required', 'date', 'before:today'],
            'sex'              => ['required', Rule::in(['Male', 'Female'])],
            'contact_number'   => ['required', 'string', 'max:30'],
            'address'          => ['required', 'string', 'max:255'],
            'student_status'   => ['required', Rule::in($statuses)],
            'course_applied'   => ['required', Rule::in(array_keys(config('cics.courses')))],
            'previous_school'  => ['required_unless:student_status,Freshman', 'nullable', 'string', 'max:255'],
            'guardian_name'    => ['nullable', 'string', 'max:120'],
            'guardian_contact' => ['nullable', 'string', 'max:30'],
        ]);

        try {
            $identity = $this->firebaseAuth->verifyIdToken($data['firebase_id_token']);
        } catch (AuthException) {
            return response()->json(['message' => 'Firebase could not verify this account. Please try registering again.'], 401);
        }

        if (
            ! is_string($identity['email'])
            || mb_strtolower($identity['email']) !== mb_strtolower($data['email'])
            || $identity['sign_in_provider'] !== 'password'
            || User::where('firebase_uid', $identity['uid'])->exists()
        ) {
            return response()->json(['message' => 'This Firebase account does not match the registration details.'], 422);
        }

        $user = DB::transaction(function () use ($data, $identity) {
            $user = User::create([
                'name'     => trim($data['first_name'] . ' ' . $data['last_name']),
                'email'    => $data['email'],
                'password' => Str::random(64),
                'role'     => User::ROLE_STUDENT,
                'firebase_uid' => $identity['uid'],
                'email_verified_at' => $identity['email_verified'] ? now() : null,
            ]);

            $user->profile()->create(collect($data)->except(['email', 'firebase_id_token'])->all());
            Application::create([
                'user_id' => $user->id,
                'stage' => 'eligibility_pending',
                'stage_changed_at' => now(),
                'cat_status' => 'pending_confirmation',
            ]);

            return $user;
        });

        $message = 'Account created. Check your email and follow the verification link to continue.';

        if ($identity['email_verified']) {
            auth()->login($user);
            $request->session()->regenerate();
            $message = 'Account created. Your CAT eligibility must be confirmed by college staff before you can submit requirements.';
        }

        $request->session()->flash('success', $message);

        return response()->json([
            'redirect' => $identity['email_verified']
                ? route('student.dashboard')
                : route('verification.notice', ['email' => $user->email]),
            'message' => $message,
        ]);
    }
}
