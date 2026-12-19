<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Role;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_authenticates_admin_guard_and_opens_dashboard(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = Admin::factory()->create([
            'email' => 'editor@example.test',
            'password' => 'correct-password',
        ]);
        $admin->roles()->attach(Role::query()->where('slug', 'editor')->firstOrFail());

        $response = $this->post(route('admin.login.store'), [
            'email' => 'editor@example.test',
            'password' => 'correct-password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Newsroom dashboard')
            ->assertSee('Registered readers');
    }

    public function test_inactive_admin_cannot_sign_in(): void
    {
        Admin::factory()->inactive()->create([
            'email' => 'inactive@example.test',
            'password' => 'correct-password',
        ]);

        $this->post(route('admin.login.store'), [
            'email' => 'inactive@example.test',
            'password' => 'correct-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_admin_registration_is_not_public(): void
    {
        $this->get('/admin/register')->assertNotFound();
        $this->post('/admin/register')->assertNotFound();
    }

    public function test_admin_password_reset_uses_its_separate_broker(): void
    {
        Notification::fake();
        $admin = Admin::factory()->create(['email' => 'admin@example.test']);

        $this->post(route('admin.password.email'), ['email' => $admin->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($admin, ResetPassword::class);
    }

    public function test_super_admin_bootstrap_command_creates_only_a_console_account(): void
    {
        $this->seed(RoleSeeder::class);

        $this->artisan('admin:create-super-admin', [
            '--name' => 'First Admin',
            '--email' => 'first-admin@example.test',
        ])
            ->expectsQuestion('Password', 'correct-password')
            ->expectsQuestion('Confirm password', 'correct-password')
            ->expectsOutput('Super Admin account created.')
            ->assertSuccessful();

        $admin = Admin::query()->where('email', 'first-admin@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('correct-password', $admin->password));
        $this->assertTrue($admin->hasRole('super-admin'));
    }

    public function test_bootstrap_command_refuses_to_create_a_second_admin(): void
    {
        Admin::factory()->create();

        $this->artisan('admin:create-super-admin')
            ->expectsOutput('An admin account already exists. The bootstrap command is disabled.')
            ->assertFailed();
    }
}
