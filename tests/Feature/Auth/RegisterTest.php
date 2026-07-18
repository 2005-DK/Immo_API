<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_register_as_owner(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Jean Dupont',
            'email' => 'jean@example.com',
            'phone' => '+22890000001',
            'password' => 'Password!234',
            'password_confirmation' => 'Password!234',
            'role' => 'owner',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'owner')
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email', 'phone', 'role'], 'token']]);

        $this->assertDatabaseHas('users', [
            'email' => 'jean@example.com',
            'role' => 'owner',
        ]);

        $user = User::where('email', 'jean@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('Password!234', $user->password));

        Notification::assertSentTo($user, EmailVerificationOtp::class);
    }

    public function test_a_user_can_register_as_tenant(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Awa Koffi',
            'email' => 'awa@example.com',
            'phone' => '+22890000002',
            'password' => 'Password!234',
            'password_confirmation' => 'Password!234',
            'role' => 'tenant',
        ]);

        $response->assertCreated()->assertJsonPath('data.user.role', 'tenant');
    }

    public function test_registration_fails_with_missing_fields(): void
    {
        $response = $this->postJson('/api/v1/auth/register', []);

        $response->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'password', 'role']);
    }

    public function test_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'duplicate@example.com']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Someone',
            'email' => 'duplicate@example.com',
            'phone' => '+22890000003',
            'password' => 'Password!234',
            'password_confirmation' => 'Password!234',
            'role' => 'tenant',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_registration_fails_with_duplicate_phone(): void
    {
        User::factory()->create(['phone' => '+22890000004']);

        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Someone',
            'email' => 'unique@example.com',
            'phone' => '+22890000004',
            'password' => 'Password!234',
            'password_confirmation' => 'Password!234',
            'role' => 'tenant',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_registration_rejects_admin_role(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Someone',
            'email' => 'admin-try@example.com',
            'phone' => '+22890000005',
            'password' => 'Password!234',
            'password_confirmation' => 'Password!234',
            'role' => 'admin',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['role']);
    }

    public function test_registration_fails_when_password_confirmation_does_not_match(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Someone',
            'email' => 'mismatch@example.com',
            'phone' => '+22890000006',
            'password' => 'Password!234',
            'password_confirmation' => 'Different!234',
            'role' => 'tenant',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['password']);
    }
}
