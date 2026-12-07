<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccessManagementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
    }

    public function test_active_user_can_login_with_email_and_username(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'login' => 'andi@fnb-accounting.test',
            'password' => 'Password123!',
        ])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'must_change_password', 'user'])
            ->assertJsonPath('must_change_password', false);

        $this->postJson('/api/v1/auth/login', [
            'login' => 'andi.bdg01',
            'password' => 'Password123!',
        ])
            ->assertOk()
            ->assertJsonPath('user.username', 'andi.bdg01');
    }

    public function test_invalid_credentials_return_401_and_record_audit_log(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'login' => 'andi@fnb-accounting.test',
            'password' => 'WrongPassword123',
        ])->assertUnauthorized();

        $this->assertDatabaseHas('user_activity_logs', [
            'action' => 'user.login_failed',
        ]);
    }

    public function test_inactive_user_cannot_authenticate(): void
    {
        User::where('email', 'budi@fnb-accounting.test')->update(['is_active' => false]);

        $this->postJson('/api/v1/auth/login', [
            'login' => 'budi@fnb-accounting.test',
            'password' => 'Password123!',
        ])->assertForbidden();
    }

    public function test_authenticated_user_can_fetch_me_change_password_and_logout(): void
    {
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'login' => 'citra@fnb-accounting.test',
            'password' => 'Password123!',
        ])->assertOk();

        $token = $loginResponse->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'citra@fnb-accounting.test')
            ->assertJsonPath('has_global_organizational_scope', true);

        $this->withToken($token)
            ->postJson('/api/v1/auth/change-password', [
                'current_password' => 'Password123!',
                'password' => 'NewPassword456!',
                'password_confirmation' => 'NewPassword456!',
            ])
            ->assertOk()
            ->assertJsonPath('must_change_password', false);

        $citra = User::where('email', 'citra@fnb-accounting.test')->firstOrFail();
        $this->assertTrue(Hash::check('NewPassword456!', $citra->password));

        $this->withToken($token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        // Reset auth guard so subsequent requests re-verify token against DB.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_self_service_password_recovery_flow(): void
    {
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'nonexistent@fnb-accounting.test',
        ])->assertOk();

        $user = User::where('email', 'eko@fnb-accounting.test')->firstOrFail();
        $token = Password::broker()->createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'RecoveredPass789',
            'password_confirmation' => 'RecoveredPass789',
        ])->assertOk();

        $this->assertTrue(Hash::check('RecoveredPass789', $user->fresh()->password));
        $this->assertDatabaseHas('user_activity_logs', [
            'subject_id' => $user->id,
            'action' => 'user.password_reset_completed',
        ]);
    }
}
