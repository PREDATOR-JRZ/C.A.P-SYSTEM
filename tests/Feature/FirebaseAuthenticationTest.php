<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FirebaseAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class FirebaseAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_pages_render_the_firebase_auth_module(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('firebase-auth.js')
            ->assertDontSee('Welcome back')
            ->assertDontSee('auth-wizard.js')
            ->assertDontSee('Login steps')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('firebase-forgot-password', false)
            ->assertSee('Forgot password?')
            ->assertDontSee('Set up Firebase sign-in for an existing account');

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('firebase-auth.js')
            ->assertSee('auth-wizard.js')
            ->assertSee('1. Personal')
            ->assertSee('2. Application')
            ->assertSee('data-auth-step-back', false)
            ->assertSee('data-auth-step-next', false)
            ->assertDontSee('Bachelor of Science in Computer Science')
            ->assertSee('placeholder="e.g. Juan"', false)
            ->assertSee('placeholder="you@example.com"', false)
            ->assertSee('placeholder="Re-enter your password"', false)
            ->assertSee('data-firebase-auth="register"', false);

        $this->get(route('verification.notice', ['email' => 'student@example.com']))
            ->assertOk()
            ->assertSee('Verify your email')
            ->assertSee('student@example.com')
            ->assertSee('firebase-email-verification.js')
            ->assertSee('data-firebase-email-verification', false);
    }

    public function test_registration_links_firebase_uid_and_requires_verified_email_before_login(): void
    {
        $this->mockFirebaseIdentity([
            'uid' => 'firebase-student-1',
            'email' => 'student@example.com',
            'email_verified' => false,
            'sign_in_provider' => 'password',
        ]);

        $response = $this->postJson(route('register'), [
            'first_name' => 'Student',
            'middle_name' => '',
            'last_name' => 'One',
            'email' => 'student@example.com',
            'firebase_id_token' => 'valid-id-token',
            'birthdate' => '2000-01-01',
            'sex' => 'Female',
            'contact_number' => '09170000000',
            'address' => 'Test Address',
            'student_status' => 'Freshman',
            'course_applied' => 'BSIT',
            'previous_school' => '',
            'guardian_name' => '',
            'guardian_contact' => '',
        ]);

        $response->assertOk()
            ->assertJsonPath('redirect', route('verification.notice', ['email' => 'student@example.com']));

        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertSame('firebase-student-1', $user->firebase_uid);
        $this->assertNull($user->email_verified_at);
        $this->assertDatabaseHas('applications', [
            'user_id' => $user->id,
            'stage' => 'eligibility_pending',
        ]);
        $this->assertGuest();
    }

    public function test_verified_firebase_login_links_an_existing_local_account(): void
    {
        $user = User::create([
            'name' => 'Existing Student',
            'email' => 'student@example.com',
            'password' => 'unused-local-password',
            'role' => User::ROLE_STUDENT,
        ]);

        $this->mockFirebaseIdentity([
            'uid' => 'firebase-student-2',
            'email' => 'STUDENT@example.com',
            'email_verified' => true,
            'sign_in_provider' => 'password',
        ]);

        $this->postJson(route('login.store'), ['id_token' => 'valid-id-token'])
            ->assertOk()
            ->assertJsonPath('redirect', route('student.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('firebase-student-2', $user->fresh()->firebase_uid);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_unverified_firebase_login_cannot_authenticate_or_link_a_local_account(): void
    {
        $user = User::create([
            'name' => 'Existing Student',
            'email' => 'student@example.com',
            'password' => 'unused-local-password',
            'role' => User::ROLE_STUDENT,
        ]);
        $this->mockFirebaseIdentity([
            'uid' => 'firebase-unverified',
            'email' => 'student@example.com',
            'email_verified' => false,
            'sign_in_provider' => 'password',
        ]);

        $this->postJson(route('login.store'), ['id_token' => 'valid-id-token'])
            ->assertForbidden();

        $this->assertGuest();
        $this->assertNull($user->fresh()->firebase_uid);
    }

    public function test_non_password_firebase_provider_cannot_authenticate(): void
    {
        User::create([
            'name' => 'Existing Student',
            'email' => 'student@example.com',
            'password' => 'unused-local-password',
            'role' => User::ROLE_STUDENT,
        ]);
        $this->mockFirebaseIdentity([
            'uid' => 'firebase-google-user',
            'email' => 'student@example.com',
            'email_verified' => true,
            'sign_in_provider' => 'google.com',
        ]);

        $this->postJson(route('login.store'), ['id_token' => 'valid-id-token'])
            ->assertForbidden();

        $this->assertGuest();
    }

    private function mockFirebaseIdentity(array $identity): void
    {
        $firebaseAuth = Mockery::mock(FirebaseAuthService::class);
        $firebaseAuth->shouldReceive('verifyIdToken')
            ->once()
            ->with('valid-id-token')
            ->andReturn($identity);

        $this->app->instance(FirebaseAuthService::class, $firebaseAuth);
    }
}
