<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class UserAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_an_unverified_reader_and_sends_a_verification_email(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'A Reader',
            'email' => 'reader@example.test',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
            'terms' => '1',
        ]);

        $user = User::query()->where('email', 'reader@example.test')->firstOrFail();

        $response->assertRedirect(route('verification.notice'));
        $this->assertModelExists($user);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertAuthenticatedAs($user, 'web');
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_reader_can_sign_in_and_records_the_login(): void
    {
        $user = User::factory()->create([
            'email' => 'reader@example.test',
            'password' => 'correct-password',
        ]);

        $this->post(route('login.store'), [
            'email' => 'reader@example.test',
            'password' => 'correct-password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_password_reset_request_uses_the_reader_broker(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reader@example.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_signed_verification_link_verifies_the_authenticated_reader(): void
    {
        $user = User::factory()->unverified()->create();
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('verification.notice'));
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(10),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
        );

        $response = $this->get($verificationUrl);

        $response->assertRedirect(route('home'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_unsigned_verification_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('verification.notice'));

        $this->get(route('verification.verify', [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]))->assertForbidden();

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_reader_cannot_access_admin_dashboard_and_remains_in_web_guard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertGuest('admin');
    }

    public function test_admin_guard_does_not_authenticate_reader_routes(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $this->get(route('verification.notice'))->assertRedirect(route('login'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
    }

    public function test_password_reset_request_does_not_disclose_unknown_reader_emails(): void
    {
        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'unknown@example.test',
        ]);

        $response->assertRedirect(route('password.request'));
        $response->assertSessionHas('status', 'If an account matches that email, a reset link has been sent.');
        $response->assertSessionDoesntHaveErrors();
    }

    public function test_password_reset_updates_the_reader_password(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'reader@example.test']);
        $this->post(route('password.email'), ['email' => $user->email]);
        $token = null;
        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function (ResetPassword $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            },
        );

        $this->post(route('password.update'), [
            'email' => $user->email,
            'token' => $token,
            'password' => 'a-new-strong-password',
            'password_confirmation' => 'a-new-strong-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('a-new-strong-password', $user->fresh()->password));
    }
}
