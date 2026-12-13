<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'student@abchostel.example',
            'password' => Hash::make('secret1234'),
            'role' => User::ROLE_HOSTEL_STUDENT,
            'is_active' => true,
        ]);

        $response = $this->postJson('/login', [
            'email' => 'student@abchostel.example',
            'password' => 'wrong-password',
            'selected_role' => User::ROLE_HOSTEL_STUDENT,
        ]);

        $response->assertStatus(422);
        $this->assertGuest();
    }

    public function test_login_rejects_inactive_account(): void
    {
        User::factory()->create([
            'email' => 'inactive@abchostel.example',
            'password' => Hash::make('secret1234'),
            'role' => User::ROLE_HOSTEL_STUDENT,
            'is_active' => false,
        ]);

        $response = $this->postJson('/login', [
            'email' => 'inactive@abchostel.example',
            'password' => 'secret1234',
            'selected_role' => User::ROLE_HOSTEL_STUDENT,
        ]);

        $response->assertStatus(403);
        $this->assertGuest();
    }

    public function test_login_rejects_mismatched_selected_role(): void
    {
        User::factory()->create([
            'email' => 'student@abchostel.example',
            'password' => Hash::make('secret1234'),
            'role' => User::ROLE_HOSTEL_STUDENT,
            'is_active' => true,
        ]);

        $response = $this->postJson('/login', [
            'email' => 'student@abchostel.example',
            'password' => 'secret1234',
            'selected_role' => User::ROLE_SUPER_ADMIN,
        ]);

        $response->assertStatus(403);
        $this->assertGuest();
    }

    public function test_login_succeeds_for_valid_user_and_logout_works(): void
    {
        $user = User::factory()->create([
            'email' => 'warden@abchostel.example',
            'password' => Hash::make('secret1234'),
            'role' => User::ROLE_HOSTEL_WARDEN,
            'is_active' => true,
        ]);

        $response = $this->postJson('/login', [
            'email' => 'warden@abchostel.example',
            'password' => 'secret1234',
            'selected_role' => User::ROLE_HOSTEL_WARDEN,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'authenticated' => true,
                'role' => User::ROLE_HOSTEL_WARDEN,
                'dashboard_pending' => true,
            ]);
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_role_middleware_enforces_database_role(): void
    {
        Route::middleware(['web', 'role:super_admin'])->get('/_test-super-admin', fn () => 'ok');

        $student = User::factory()->create(['role' => User::ROLE_HOSTEL_STUDENT, 'is_active' => true]);
        $this->actingAs($student)->get('/_test-super-admin')->assertStatus(403);

        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
        $this->actingAs($super)->get('/_test-super-admin')->assertStatus(200);
    }
}
