<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_receive_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@laundry.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '081234567899',
            'address' => 'Jl. Perintis Kemerdekaan',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['message', 'token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.role', 'customer');

        $this->assertDatabaseHas('users', [
            'email' => 'budi@laundry.test',
            'role' => 'customer',
        ]);
    }

    public function test_user_can_login_get_me_and_logout(): void
    {
        User::create([
            'name' => 'Pemilik Laundry',
            'email' => 'owner@laundry.test',
            'password' => 'password',
            'role' => 'owner',
        ]);

        $login = $this->postJson('/api/login', [
            'email' => 'owner@laundry.test',
            'password' => 'password',
        ]);

        $login->assertOk()->assertJsonStructure(['message', 'token', 'user']);
        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'owner@laundry.test');

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil');
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@laundry.test',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->postJson('/api/login', [
            'email' => 'admin@laundry.test',
            'password' => 'salah123',
        ])->assertUnauthorized();
    }

    public function test_protected_endpoint_rejects_unauthenticated_request(): void
    {
        $this->getJson('/api/me')->assertUnauthorized();
        $this->getJson('/api/packages')->assertUnauthorized();
    }
}
