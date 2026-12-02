<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FirebaseAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Kreait\Firebase\Exception\AuthException;

class LoginController extends Controller
{
    public function __construct(private readonly FirebaseAuthService $firebaseAuth)
    {
    }

    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_token' => ['required', 'string'],
        ]);

        try {
            $identity = $this->firebaseAuth->verifyIdToken($data['id_token']);
        } catch (AuthException) {
            return response()->json(['message' => 'Firebase could not verify this sign-in. Please log in again.'], 401);
        }

        if (! $identity['email_verified'] || ! is_string($identity['email']) || $identity['email'] === '') {
            return response()->json(['message' => 'Verify your email address before logging in.'], 403);
        }

        if ($identity['sign_in_provider'] !== 'password') {
            return response()->json(['message' => 'Use Firebase email and password sign-in for this account.'], 403);
        }

        $user = User::where('firebase_uid', $identity['uid'])->first();

        if (! $user) {
            $user = User::whereRaw('LOWER(email) = ?', [mb_strtolower($identity['email'])])->first();

            if (! $user || ($user->firebase_uid !== null && $user->firebase_uid !== $identity['uid'])) {
                return response()->json(['message' => 'No CICS account is linked to this Firebase sign-in. Register or contact admissions.'], 401);
            }

            $user->firebase_uid = $identity['uid'];
        }

        if ($user->email_verified_at === null) {
            $user->email_verified_at = now();
        }
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'redirect' => route($user->isAdmin() ? 'admin.dashboard' : 'student.dashboard'),
        ]);
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
