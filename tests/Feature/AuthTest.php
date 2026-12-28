<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_and_homepage_contain_only_email_password_auth(): void
    {
        $loginHtml = $this->get('/login')->assertStatus(200)->getContent();

        $this->assertStringContainsString('name="_token"', $loginHtml);
        $this->assertStringContainsString('name="email"', $loginHtml);
        $this->assertStringContainsString('name="password"', $loginHtml);
        $this->assertStringContainsString('name="remember"', $loginHtml);
        $this->assertStringContainsString(route('password.request'), $loginHtml);

        $lower = strtolower($loginHtml);
        $this->assertStringNotContainsString('continue with google', $lower);
        $this->assertStringNotContainsString('google oauth', $lower);
        $this->assertStringNotContainsString('socialite', $lower);
    }

    public function test_login_rejects_invalid_credentials_and_unregistered_email(): void
    {
        User::factory()->create([
            'email' => 'student@abchostel.example',
            'password' => Hash::make('secret1234'),
            'role' => User::ROLE_HOSTEL_STUDENT,
            'is_active' => true,
        ]);

        $wrongPassword = $this->postJson('/login', [
            'email' => 'student@abchostel.example',
            'password' => 'wrong-password',
            'selected_role' => User::ROLE_HOSTEL_STUDENT,
        ]);

        $wrongPassword->assertStatus(422)
            ->assertJsonPath('message', 'These credentials do not match our records.');
        $this->assertGuest();

        $unregistered = $this->postJson('/login', [
            'email' => 'nobody@abchostel.example',
            'password' => 'wrong-password',
            'selected_role' => User::ROLE_HOSTEL_STUDENT,
        ]);

        $unregistered->assertStatus(422)
            ->assertJsonPath('message', 'These credentials do not match our records.');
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

    public function test_login_rate_limiting_blocks_after_repeated_failures(): void
    {
        User::factory()->create([
            'email' => 'throttle@abchostel.example',
            'password' => Hash::make('secret1234'),
            'role' => User::ROLE_HOSTEL_STUDENT,
            'is_active' => true,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', [
                'email' => 'throttle@abchostel.example',
                'password' => 'bad-pass-' . $i,
            ])->assertStatus(422);
        }

        $this->postJson('/login', [
            'email' => 'throttle@abchostel.example',
            'password' => 'bad-pass-final',
        ])->assertStatus(429);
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

    public function test_all_four_roles_redirect_to_respective_portals_and_enforce_boundaries(): void
    {
        $roleDestinations = [
            User::ROLE_SUPER_ADMIN => route('portal.super-admin.dashboard'),
            User::ROLE_HOSTEL_ADMIN => route('portal.hostel-admin.dashboard'),
            User::ROLE_HOSTEL_WARDEN => route('portal.warden.dashboard'),
            User::ROLE_HOSTEL_STUDENT => route('portal.student.dashboard'),
        ];

        $users = [];
        foreach ($roleDestinations as $role => $destination) {
            $user = User::factory()->create([
                'email' => "{$role}@abchostel.example",
                'password' => Hash::make('PortalPass123'),
                'role' => $role,
                'is_active' => true,
            ]);
            $users[$role] = $user;

            $res = $this->post('/login', [
                'email' => $user->email,
                'password' => 'PortalPass123',
                'selected_role' => $role,
                'remember' => '1',
            ]);

            $res->assertRedirect($destination);
            $this->assertAuthenticatedAs($user);
            $this->assertNotNull($user->fresh()->getRememberToken());

            // Allowed role portal responds 200 with strict no-cache headers
            $portal = $this->get($destination)->assertStatus(200);
            $cacheControl = strtolower((string) $portal->headers->get('Cache-Control'));
            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('no-cache', $cacheControl);

            // Other role destinations are strictly rejected with 403
            foreach ($roleDestinations as $otherRole => $otherUrl) {
                if ($otherRole !== $role) {
                    $this->get($otherUrl)->assertStatus(403);
                }
            }

            $this->post('/logout')->assertRedirect(route('home'));
            $this->assertGuest();
        }
    }

    public function test_session_id_regenerates_on_login_and_invalidates_with_new_token_on_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'warden@abchostel.example',
            'password' => Hash::make('secret1234'),
            'role' => User::ROLE_HOSTEL_WARDEN,
            'is_active' => true,
        ]);

        $this->get('/login')->assertStatus(200);
        $initialSessionId = session()->getId();
        $initialCsrfToken = csrf_token();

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
                'redirect_to' => route('portal.warden.dashboard'),
            ]);
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($initialSessionId, session()->getId());

        $loggedInSessionId = session()->getId();
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertNotSame($loggedInSessionId, session()->getId());
        $this->assertNotSame($initialCsrfToken, csrf_token());

        // Protected route rejects unauthenticated access after logout
        $this->get(route('portal.warden.dashboard'))->assertRedirect(route('login'));
        $this->get(route('password.change'))->assertRedirect(route('login'));
    }

    public function test_role_middleware_enforces_database_role(): void
    {
        Route::middleware(['web', 'role:super_admin'])->get('/_test-super-admin', fn () => 'ok');

        $student = User::factory()->create(['role' => User::ROLE_HOSTEL_STUDENT, 'is_active' => true]);
        $this->actingAs($student)->get('/_test-super-admin')->assertStatus(403);

        $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => true]);
        $this->actingAs($super)->get('/_test-super-admin')->assertStatus(200);
    }

    public function test_forgot_and_reset_password_workflow(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'resident@abchostel.example',
            'password' => Hash::make('OldPass1234'),
            'role' => User::ROLE_HOSTEL_STUDENT,
            'is_active' => true,
        ]);

        $this->get(route('password.request'))->assertStatus(200);

        // Unregistered email receives same neutral confirmation and triggers zero notifications
        $this->post(route('password.email'), ['email' => 'missing@abchostel.example'])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an active account matches that email address, a password reset link has been sent.');
        Notification::assertNothingSent();

        // Registered active user receives ResetPassword notification + identical confirmation text
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'If an active account matches that email address, a password reset link has been sent.');

        $capturedToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$capturedToken): bool {
            $capturedToken = $notification->token;
            return !empty($capturedToken);
        });

        // Show reset password screen
        $this->get(route('password.reset', ['token' => $capturedToken, 'email' => $user->email]))
            ->assertStatus(200)
            ->assertSee('Create a New Password');

        // Invalid token is rejected
        $this->post(route('password.update'), [
            'token' => 'invalid-reset-token',
            'email' => $user->email,
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('OldPass1234', $user->fresh()->password));

        // Valid token resets password and deletes token from broker table
        $this->post(route('password.update'), [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'NewPass1234',
            'password_confirmation' => 'NewPass1234',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('NewPass1234', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        // Token cannot be reused a second time
        $this->post(route('password.update'), [
            'token' => $capturedToken,
            'email' => $user->email,
            'password' => 'AnotherPass99',
            'password_confirmation' => 'AnotherPass99',
        ])->assertSessionHasErrors('email');
    }

    public function test_authenticated_change_password_validates_updates_and_invalidates_other_sessions(): void
    {
        $admin = User::factory()->create([
            'email' => 'hosteladmin@abchostel.example',
            'password' => Hash::make('InitialPass123'),
            'role' => User::ROLE_HOSTEL_ADMIN,
            'is_active' => true,
        ]);

        // Sign in on Session A (simulate another browser/device already logged in)
        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'InitialPass123',
        ])->assertRedirect(route('portal.hostel-admin.dashboard'));

        $stalePasswordHash = session('password_hash_web');
        $this->assertNotEmpty($stalePasswordHash);

        // Wrong current password rejected
        $this->put(route('password.change.update'), [
            'current_password' => 'WrongCurrent1',
            'password' => 'UpdatedPass123',
            'password_confirmation' => 'UpdatedPass123',
        ])->assertSessionHasErrors('current_password');

        // Confirmation mismatch rejected
        $this->put(route('password.change.update'), [
            'current_password' => 'InitialPass123',
            'password' => 'UpdatedPass123',
            'password_confirmation' => 'DifferentPass99',
        ])->assertSessionHasErrors('password');

        // Same password as current rejected
        $this->put(route('password.change.update'), [
            'current_password' => 'InitialPass123',
            'password' => 'InitialPass123',
            'password_confirmation' => 'InitialPass123',
        ])->assertSessionHasErrors('password');

        // Valid change succeeds, keeps current session authenticated, and invalidates stale hashes
        $this->put(route('password.change.update'), [
            'current_password' => 'InitialPass123',
            'password' => 'UpdatedPass456',
            'password_confirmation' => 'UpdatedPass456',
        ])->assertRedirect(route('password.change'))
            ->assertSessionHas('status');

        $this->assertAuthenticatedAs($admin);
        $this->assertTrue(Hash::check('UpdatedPass456', $admin->fresh()->password));
        $this->assertNotSame($stalePasswordHash, session('password_hash_web'));

        // Simulate stale device request holding pre-change password_hash_web -> rejected by AuthenticateSession
        session()->put('password_hash_web', $stalePasswordHash);
        $this->get(route('portal.hostel-admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_super_admin_password_change_flow_with_database_sessions_feedback_and_relogin(): void
    {
        config(['session.driver' => 'database']);

        $superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super.pw@abchostel.example',
            'password' => Hash::make('CurrentPass123'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        // Seed another active DB session belonging to the same user to verify logout-other-devices cleanup
        DB::table('sessions')->insert([
            'id' => 'other-device-session-id',
            'user_id' => $superAdmin->id,
            'ip_address' => '127.0.0.2',
            'user_agent' => 'OtherDevice/1.0',
            'payload' => base64_encode(serialize([])),
            'last_activity' => time(),
        ]);

        $this->post('/login', [
            'email' => $superAdmin->email,
            'password' => 'CurrentPass123',
        ])->assertRedirect(route('portal.super-admin.dashboard'));

        $this->get(route('password.change'))->assertStatus(200);
        $preChangeSessionId = session()->getId();

        // 1. Incorrect current password renders inline validation error and preserves stored password
        $wrongCurrent = $this->followingRedirects()->from(route('password.change'))->put(route('password.change.update'), [
            'current_password' => 'WrongPass999',
            'password' => 'NewSecurePass456',
            'password_confirmation' => 'NewSecurePass456',
        ]);
        $wrongCurrent->assertStatus(200)
            ->assertSee('Your current password does not match our records.');
        $this->assertTrue(Hash::check('CurrentPass123', $superAdmin->fresh()->password));

        // 2. Mismatched password confirmation renders inline validation error and preserves stored password
        $mismatch = $this->followingRedirects()->from(route('password.change'))->put(route('password.change.update'), [
            'current_password' => 'CurrentPass123',
            'password' => 'NewSecurePass456',
            'password_confirmation' => 'MismatchPass789',
        ]);
        $mismatch->assertStatus(200)
            ->assertSee('The new password confirmation does not match.');
        $this->assertTrue(Hash::check('CurrentPass123', $superAdmin->fresh()->password));

        // 3. Valid change updates DB password, cleans up old/other DB sessions, stays signed in, and renders visible success banner
        $updateResponse = $this->from(route('password.change'))->put(route('password.change.update'), [
            'current_password' => 'CurrentPass123',
            'password' => 'NewSecurePass456',
            'password_confirmation' => 'NewSecurePass456',
        ]);
        $updateResponse->assertRedirect(route('password.change'))
            ->assertSessionHas('status');

        $regeneratedSessionId = session()->getId();
        $this->assertNotSame($preChangeSessionId, $regeneratedSessionId);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session-id']);
        $this->assertDatabaseMissing('sessions', ['id' => $preChangeSessionId]);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $superAdmin->id)->count());

        $redirectedView = $this->get(route('password.change'));
        $redirectedView->assertStatus(200)
            ->assertSee('Your password has been updated and other active sessions have been signed out.');

        $this->assertAuthenticatedAs($superAdmin);
        $this->assertTrue(Hash::check('NewSecurePass456', $superAdmin->fresh()->password));

        // 4. Subsequent authenticated navigation succeeds without AuthenticateSession false-logout
        $this->get(route('portal.super-admin.dashboard'))->assertStatus(200);

        // 5. Logout, confirm old password fails, and confirm new password logs in cleanly
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();

        $this->postJson('/login', [
            'email' => $superAdmin->email,
            'password' => 'CurrentPass123',
        ])->assertStatus(422);
        $this->assertGuest();

        $this->post('/login', [
            'email' => $superAdmin->email,
            'password' => 'NewSecurePass456',
        ])->assertRedirect(route('portal.super-admin.dashboard'));
        $this->assertAuthenticatedAs($superAdmin);
    }
}
