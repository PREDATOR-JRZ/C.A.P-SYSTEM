<?php

namespace App\Services;

use Kreait\Firebase\Contract\Auth;
use Kreait\Firebase\Factory;
use RuntimeException;

class FirebaseAuthService
{
    private ?Auth $auth = null;

    /**
     * @return array{uid: string, email: string|null, email_verified: bool, sign_in_provider: string|null}
     */
    public function verifyIdToken(string $idToken): array
    {
        $claims = $this->auth()->verifyIdToken($idToken, true)->claims();

        return [
            'uid' => $claims->get('sub'),
            'email' => $claims->get('email'),
            'email_verified' => $claims->get('email_verified') === true,
            'sign_in_provider' => data_get($claims->get('firebase'), 'sign_in_provider'),
        ];
    }

    private function auth(): Auth
    {
        if ($this->auth !== null) {
            return $this->auth;
        }

        $credentials = config('services.firebase.credentials');

        if (! is_string($credentials) || $credentials === '' || ! is_file($credentials)) {
            throw new RuntimeException('FIREBASE_CREDENTIALS must point to a Firebase service-account JSON file.');
        }

        return $this->auth = (new Factory())
            ->withServiceAccount($credentials)
            ->createAuth();
    }
}
