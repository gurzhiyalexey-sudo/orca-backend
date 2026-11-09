<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_and_receive_sanctum_token(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@orca.local',
            'password' => Hash::make('secret123'),
            'is_admin' => true,
        ]);

        $response = $this->postJson('/api/admin/login', [
            'email' => 'admin@orca.local',
            'password' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'token_type',
                'expires_at',
            ]);

        $this->assertStringContainsString('no-store', (string)$response->headers->get('Cache-Control'));
    }

    public function test_cannot_login_with_invalid_password(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@orca.local',
            'password' => Hash::make('secret123'),
            'is_admin' => true,
        ]);

        $response = $this->postJson('/api/admin/login', [
            'email' => 'admin@orca.local',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Неверный email или пароль');
    }

    public function test_non_admin_user_cannot_login_to_admin(): void
    {
        User::create([
            'name' => 'Regular User',
            'email' => 'user@orca.local',
            'password' => Hash::make('password123'),
            'is_admin' => false,
        ]);

        $response = $this->postJson('/api/admin/login', [
            'email' => 'user@orca.local',
            'password' => 'password123',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('message', 'Неверный email или пароль');
    }

    public function test_protected_route_rejects_unauthenticated_request(): void
    {
        $response = $this->getJson('/api/admin/recipes');

        $response->assertStatus(401);
    }

    public function test_protected_route_rejects_non_admin_token(): void
    {
        $user = User::create([
            'name' => 'User',
            'email' => 'user@orca.local',
            'password' => Hash::make('pass'),
            'is_admin' => false,
        ]);

        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/admin/recipes');

        $response->assertStatus(403);
    }

    public function test_logout_revokes_token(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@orca.local',
            'password' => Hash::make('pass'),
            'is_admin' => true,
        ]);

        $token = $admin->createToken('admin-token')->plainTextToken;

        // Verify token works
        $check = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/admin/recipes');
        $check->assertStatus(200);

        // Logout
        $logout = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/admin/logout');
        $logout->assertStatus(204);

        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();
        \Laravel\Sanctum\Sanctum::$accessTokenRetrievalCallback = null;

        // Token should now be invalid
        $afterLogout = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/admin/recipes');
        $afterLogout->assertStatus(401);
    }

    public function test_login_rate_limiting(): void
    {
        RateLimiter::clear('login-ip:127.0.0.1');
        RateLimiter::clear('login-pair:127.0.0.1|test@orca.local');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/admin/login', [
                'email' => 'test@orca.local',
                'password' => 'wrong',
            ]);
        }

        // 6th attempt should be rate limited
        $response = $this->postJson('/api/admin/login', [
            'email' => 'test@orca.local',
            'password' => 'wrong',
        ]);

        $response->assertStatus(429);
    }
}

