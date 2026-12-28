<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SystemConfigurationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SystemConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Chief Super Admin',
            'email' => 'chief.config@abchostel.example',
            'password' => Hash::make('AdminPass123'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_replace(SystemConfigurationService::defaults(), $overrides);
    }

    public function test_super_admin_can_access_system_configuration_with_defaults_and_no_cache_headers(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)->get(route('portal.super-admin.system-configuration'));

        $response->assertStatus(200)
            ->assertSee('System Configuration')
            ->assertSee('Operational &amp; Regional Defaults', false)
            ->assertSee('Security &amp; Access Policies', false)
            ->assertSee('Infrastructure Diagnostics')
            ->assertSee('Asia/Kolkata')
            ->assertSee('INR (&#8377;)', false)
            ->assertSee('Single Hostel (one installation, one hostel)');

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);

        $values = $response->viewData('values');
        $this->assertSame(SystemConfigurationService::defaults(), $values);
        $this->assertSame('Asia/Kolkata', $values['timezone_display']);
        $this->assertSame(10, $values['admin_per_page']);
        $this->assertSame(8, $values['password_min_length']);
        $this->assertFalse($values['password_require_mixed_case']);
        $this->assertFalse($values['password_require_symbols']);
        $this->assertSame(5, $values['login_max_attempts']);
        $this->assertSame(60, $values['login_lockout_seconds']);
        $this->assertSame(60, $values['password_reset_expire_minutes']);

        // Dashboard Quick Action now marks System Configuration as Available
        $dashboard = $this->actingAs($superAdmin)->get(route('portal.super-admin.dashboard'));
        $dashboard->assertStatus(200);
        $quickActions = collect($dashboard->viewData('quickActions'));
        $sysConfigAction = $quickActions->firstWhere('title', 'System Configuration');
        $this->assertNotNull($sysConfigAction);
        $this->assertSame('Available', $sysConfigAction['status']);
        $this->assertTrue($sysConfigAction['available']);
    }

    public function test_guests_non_super_admins_and_inactive_accounts_cannot_access_configuration_routes(): void
    {
        // Guests redirect to login on GET, PUT, and POST /reset
        $this->get(route('portal.super-admin.system-configuration'))->assertRedirect(route('login'));
        $this->put(route('portal.super-admin.system-configuration.update'), $this->validPayload())->assertRedirect(route('login'));
        $this->post(route('portal.super-admin.system-configuration.reset'))->assertRedirect(route('login'));

        // Active non-Super Admin roles receive 403 Forbidden
        foreach ([User::ROLE_HOSTEL_ADMIN, User::ROLE_HOSTEL_WARDEN, User::ROLE_HOSTEL_STUDENT] as $role) {
            $this->flushSession();
            $actor = User::factory()->create([
                'role' => $role,
                'is_active' => true,
            ]);

            $this->actingAs($actor)
                ->get(route('portal.super-admin.system-configuration'))
                ->assertStatus(403);

            $this->actingAs($actor)
                ->put(route('portal.super-admin.system-configuration.update'), $this->validPayload(['admin_per_page' => 25]))
                ->assertStatus(403);

            $this->actingAs($actor)
                ->post(route('portal.super-admin.system-configuration.reset'))
                ->assertStatus(403);
        }

        $this->assertSame(0, SystemSetting::query()->count());

        // Inactive Super Admin is logged out and denied access
        $this->flushSession();
        $inactiveSuperAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => false,
        ]);

        $this->actingAs($inactiveSuperAdmin)
            ->get(route('portal.super-admin.system-configuration'))
            ->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_valid_settings_persist_with_actor_attribution_and_audit_log(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $payload = [
            'academic_session' => '2027-2028',
            'timezone_display' => 'UTC',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i',
            'admin_per_page' => '25',
            'password_min_length' => '12',
            'password_require_mixed_case' => '1',
            'password_require_symbols' => '1',
            'login_max_attempts' => '4',
            'login_lockout_seconds' => '180',
            'password_reset_expire_minutes' => '30',
        ];

        $response = $this->actingAs($superAdmin)
            ->put(route('portal.super-admin.system-configuration.update'), $payload);

        $response->assertRedirect(route('portal.super-admin.system-configuration'))
            ->assertSessionHas('status');

        $service = app(SystemConfigurationService::class);
        $effective = $service->all();

        $this->assertSame('2027-2028', $effective['academic_session']);
        $this->assertSame('UTC', $effective['timezone_display']);
        $this->assertSame('Y-m-d', $effective['date_format']);
        $this->assertSame('H:i', $effective['time_format']);
        $this->assertSame(25, $effective['admin_per_page']);
        $this->assertSame(12, $effective['password_min_length']);
        $this->assertTrue($effective['password_require_mixed_case']);
        $this->assertTrue($effective['password_require_symbols']);
        $this->assertSame(4, $effective['login_max_attempts']);
        $this->assertSame(180, $effective['login_lockout_seconds']);
        $this->assertSame(30, $effective['password_reset_expire_minutes']);

        $storedMinLen = SystemSetting::query()->where('key', 'password_min_length')->first();
        $this->assertNotNull($storedMinLen);
        $this->assertSame('security', $storedMinLen->category);
        $this->assertSame('12', $storedMinLen->value);
        $this->assertSame($superAdmin->id, $storedMinLen->updated_by);

        $audit = AuditLog::query()->where('action', 'system_configuration.updated')->first();
        $this->assertNotNull($audit);
        $this->assertSame($superAdmin->id, $audit->actor_id);
        $this->assertSame('system_configuration', $audit->entity_type);
        $this->assertSame(8, $audit->metadata['changes']['password_min_length']['from']);
        $this->assertSame(12, $audit->metadata['changes']['password_min_length']['to']);

        // Submitting identical values again writes zero new audit records
        $auditCountBefore = AuditLog::query()->count();
        $this->actingAs($superAdmin)
            ->put(route('portal.super-admin.system-configuration.update'), $payload)
            ->assertRedirect(route('portal.super-admin.system-configuration'))
            ->assertSessionHas('status', 'No configuration changes were detected. Active settings remain unchanged.');

        $this->assertSame($auditCountBefore, AuditLog::query()->count());
    }

    public function test_invalid_values_below_security_baseline_or_out_of_bounds_are_rejected(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $invalidLower = [
            'academic_session' => '2026-2030', // non-consecutive years
            'timezone_display' => 'Invalid/Timezone',
            'date_format' => 'm.d.y',
            'time_format' => 'g:i:s',
            'admin_per_page' => 12,
            'password_min_length' => 7, // below 8 floor
            'password_require_mixed_case' => 0,
            'password_require_symbols' => 0,
            'login_max_attempts' => 2, // below 3
            'login_lockout_seconds' => 10, // below 30
            'password_reset_expire_minutes' => 5, // below 15
        ];

        $this->actingAs($superAdmin)
            ->from(route('portal.super-admin.system-configuration'))
            ->put(route('portal.super-admin.system-configuration.update'), $invalidLower)
            ->assertRedirect(route('portal.super-admin.system-configuration'))
            ->assertSessionHasErrors([
                'academic_session',
                'timezone_display',
                'date_format',
                'time_format',
                'admin_per_page',
                'password_min_length',
                'login_max_attempts',
                'login_lockout_seconds',
                'password_reset_expire_minutes',
            ]);

        $invalidUpper = $this->validPayload([
            'academic_session' => 'not-a-year',
            'password_min_length' => 33,
            'login_max_attempts' => 11,
            'login_lockout_seconds' => 901,
            'password_reset_expire_minutes' => 121,
        ]);

        $this->actingAs($superAdmin)
            ->from(route('portal.super-admin.system-configuration'))
            ->put(route('portal.super-admin.system-configuration.update'), $invalidUpper)
            ->assertRedirect(route('portal.super-admin.system-configuration'))
            ->assertSessionHasErrors([
                'academic_session',
                'password_min_length',
                'login_max_attempts',
                'login_lockout_seconds',
                'password_reset_expire_minutes',
            ]);

        $this->assertSame(0, SystemSetting::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_unauthorized_configuration_keys_are_actively_rejected(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $maliciousPayload = array_merge($this->validPayload(['admin_per_page' => 25]), [
            'app_key' => 'base64:tampered',
            'db_password' => 'hijack',
            'mail_password' => 'smtp-secret',
            'currency' => 'USD',
            'role' => 'super_admin',
        ]);

        $this->actingAs($superAdmin)
            ->from(route('portal.super-admin.system-configuration'))
            ->put(route('portal.super-admin.system-configuration.update'), $maliciousPayload)
            ->assertRedirect(route('portal.super-admin.system-configuration'))
            ->assertSessionHasErrors(['configuration']);

        $this->assertSame(0, SystemSetting::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_password_policy_and_reset_expiry_enforce_across_all_workflows(): void
    {
        $superAdmin = $this->createSuperAdmin();

        // Tighten password policy: 12+ chars, mixed case, symbols, 15-min reset link expiry
        $this->actingAs($superAdmin)->put(
            route('portal.super-admin.system-configuration.update'),
            $this->validPayload([
                'password_min_length' => 12,
                'password_require_mixed_case' => 1,
                'password_require_symbols' => 1,
                'password_reset_expire_minutes' => 15,
            ])
        )->assertSessionHasNoErrors();

        // 1. Hostel Admin creation enforces tightened policy
        $this->actingAs($superAdmin)
            ->post(route('portal.super-admin.hostel-admins.store'), [
                'name' => 'Rohan Kulkarni',
                'email' => 'rohan.ha@abchostel.example',
                'password' => 'ShortPass1!', // 11 chars (< 12)
                'password_confirmation' => 'ShortPass1!',
            ])
            ->assertSessionHasErrors(['password']);

        $this->actingAs($superAdmin)
            ->post(route('portal.super-admin.hostel-admins.store'), [
                'name' => 'Rohan Kulkarni',
                'email' => 'rohan.ha@abchostel.example',
                'password' => 'NoSymbolPass12', // 14 chars, mixed case + digits, missing symbol
                'password_confirmation' => 'NoSymbolPass12',
            ])
            ->assertSessionHasErrors(['password']);

        $this->actingAs($superAdmin)
            ->post(route('portal.super-admin.hostel-admins.store'), [
                'name' => 'Rohan Kulkarni',
                'email' => 'rohan.ha@abchostel.example',
                'password' => 'HostelAdmin12!',
                'password_confirmation' => 'HostelAdmin12!',
            ])
            ->assertSessionHasNoErrors();

        $hostelAdmin = User::query()->where('email', 'rohan.ha@abchostel.example')->firstOrFail();

        // 2. Change Password workflow enforces tightened policy without touching existing passwords
        $this->flushSession();
        $this->actingAs($hostelAdmin)
            ->put(route('password.change.update'), [
                'current_password' => 'HostelAdmin12!',
                'password' => 'lowercaseonly12!', // missing uppercase
                'password_confirmation' => 'lowercaseonly12!',
            ])
            ->assertSessionHasErrors(['password']);

        $this->actingAs($hostelAdmin)
            ->put(route('password.change.update'), [
                'current_password' => 'HostelAdmin12!',
                'password' => 'UpdatedAdmin12!',
                'password_confirmation' => 'UpdatedAdmin12!',
            ])
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('UpdatedAdmin12!', $hostelAdmin->fresh()->password));

        // 3. Password Reset enforces both password policy and configured 15-minute token expiry
        $this->post(route('logout'));
        $this->flushSession();

        $expiredToken = Password::broker()->createToken($hostelAdmin);
        DB::table('password_reset_tokens')
            ->where('email', $hostelAdmin->email)
            ->update(['created_at' => now()->subMinutes(20)]); // older than 15m, younger than default 60m

        $this->post(route('password.update'), [
            'token' => $expiredToken,
            'email' => $hostelAdmin->email,
            'password' => 'ResetAttempt12!',
            'password_confirmation' => 'ResetAttempt12!',
        ])->assertSessionHasErrors(['email']);

        $this->assertTrue(Hash::check('UpdatedAdmin12!', $hostelAdmin->fresh()->password));

        // Fresh token rejects non-compliant password, accepts compliant 12+ char mixed-case+symbol password
        $freshToken = Password::broker()->createToken($hostelAdmin);
        $this->post(route('password.update'), [
            'token' => $freshToken,
            'email' => $hostelAdmin->email,
            'password' => 'WeakReset123', // missing symbol
            'password_confirmation' => 'WeakReset123',
        ])->assertSessionHasErrors(['password']);

        $this->post(route('password.update'), [
            'token' => $freshToken,
            'email' => $hostelAdmin->email,
            'password' => 'ResetCompliant12!',
            'password_confirmation' => 'ResetCompliant12!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('ResetCompliant12!', $hostelAdmin->fresh()->password));

        // 4. Super Admin provisioning CLI enforces tightened policy
        User::query()->delete(); // removes users; system_settings updated_by becomes null via nullOnDelete

        $this->artisan('shms:provision-super-admin')
            ->expectsQuestion('Full Name', 'CLI Admin')
            ->expectsQuestion('Email Address', 'cli.super@abchostel.example')
            ->expectsQuestion('Password (minimum 8 characters with letters and numbers)', 'ShortPass123')
            ->expectsQuestion('Confirm Password', 'ShortPass123')
            ->assertExitCode(1);

        $this->assertSame(0, User::query()->count());

        $this->artisan('shms:provision-super-admin')
            ->expectsQuestion('Full Name', 'CLI Admin')
            ->expectsQuestion('Email Address', 'cli.super@abchostel.example')
            ->expectsQuestion('Password (minimum 8 characters with letters and numbers)', 'SuperProvision12!')
            ->expectsQuestion('Confirm Password', 'SuperProvision12!')
            ->assertExitCode(0);

        $this->assertSame(1, User::query()->where('role', User::ROLE_SUPER_ADMIN)->count());

        // 5. Tampered DB row below baseline floor 8 falls back safely to 8
        SystemSetting::query()->updateOrCreate(
            ['key' => 'password_min_length'],
            ['category' => 'security', 'value' => '4']
        );
        $service = app(SystemConfigurationService::class);
        $service->flush();
        $this->assertSame(8, $service->passwordMinLength());
    }

    public function test_login_throttling_enforces_configured_max_attempts_and_lockout_duration(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $this->actingAs($superAdmin)->put(
            route('portal.super-admin.system-configuration.update'),
            $this->validPayload([
                'login_max_attempts' => 3,
                'login_lockout_seconds' => 180,
            ])
        )->assertSessionHasNoErrors();

        $this->post(route('logout'));
        $this->flushSession();

        $target = User::factory()->create([
            'email' => 'throttle.check@abchostel.example',
            'password' => Hash::make('CorrectPass123'),
            'role' => User::ROLE_HOSTEL_ADMIN,
            'is_active' => true,
        ]);

        // First 3 failed attempts return 422 invalid credentials
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson(route('login.attempt'), [
                'email' => $target->email,
                'password' => 'WrongPass999',
            ])->assertStatus(422);
        }

        // 4th attempt is throttled immediately with 429 (configured max = 3 instead of default 5)
        $locked = $this->postJson(route('login.attempt'), [
            'email' => $target->email,
            'password' => 'WrongPass999',
        ]);

        $locked->assertStatus(429)
            ->assertJsonPath('message', fn (string $msg) => str_contains($msg, 'Too many login attempts.'));

        $throttleKey = 'throttle.check@abchostel.example|127.0.0.1';
        $this->assertGreaterThan(100, RateLimiter::availableIn($throttleKey));
    }

    public function test_admin_per_page_setting_controls_hostel_admin_and_user_directories(): void
    {
        $superAdmin = $this->createSuperAdmin();

        User::factory()->count(18)->create([
            'role' => User::ROLE_HOSTEL_ADMIN,
            'is_active' => true,
        ]);

        // Default is 10 per page
        $defaultHaPage = $this->actingAs($superAdmin)->get(route('portal.super-admin.hostel-admins'));
        /** @var LengthAwarePaginator $defaultPaginator */
        $defaultPaginator = $defaultHaPage->viewData('hostelAdmins');
        $this->assertSame(10, $defaultPaginator->perPage());
        $this->assertCount(10, $defaultPaginator->items());

        // Update admin_per_page to 15
        $this->actingAs($superAdmin)->put(
            route('portal.super-admin.system-configuration.update'),
            $this->validPayload(['admin_per_page' => 15])
        )->assertSessionHasNoErrors();

        $updatedHaPage = $this->actingAs($superAdmin)->get(route('portal.super-admin.hostel-admins'));
        /** @var LengthAwarePaginator $haPaginator */
        $haPaginator = $updatedHaPage->viewData('hostelAdmins');
        $this->assertSame(15, $haPaginator->perPage());
        $this->assertCount(15, $haPaginator->items());

        $updatedUsersPage = $this->actingAs($superAdmin)->get(route('portal.super-admin.users'));
        /** @var LengthAwarePaginator $usersPaginator */
        $usersPaginator = $updatedUsersPage->viewData('users');
        $this->assertSame(15, $usersPaginator->perPage());
        $this->assertCount(15, $usersPaginator->items());
    }

    public function test_reset_to_default_and_cache_invalidation_restore_defaults_and_record_audit(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $service = app(SystemConfigurationService::class);

        // Prime cache at defaults
        $this->assertSame(10, $service->adminPerPage());
        $this->assertTrue(Cache::has(SystemConfigurationService::CACHE_KEY));

        // Update settings -> cache invalidated and refreshed with new overrides
        $this->actingAs($superAdmin)->put(
            route('portal.super-admin.system-configuration.update'),
            $this->validPayload([
                'admin_per_page' => 50,
                'password_min_length' => 14,
            ])
        )->assertSessionHasNoErrors();

        $this->assertSame(50, $service->adminPerPage());
        $this->assertSame(14, $service->passwordMinLength());
        $this->assertTrue(Cache::has(SystemConfigurationService::CACHE_KEY));

        // Reset to defaults -> deletes DB rows, invalidates cache, records system_configuration.reset
        $this->actingAs($superAdmin)
            ->post(route('portal.super-admin.system-configuration.reset'))
            ->assertRedirect(route('portal.super-admin.system-configuration'))
            ->assertSessionHas('status');

        $this->assertSame(0, SystemSetting::query()->count());
        $this->assertSame(10, $service->adminPerPage());
        $this->assertSame(8, $service->passwordMinLength());

        $resetAudit = AuditLog::query()->where('action', 'system_configuration.reset')->first();
        $this->assertNotNull($resetAudit);
        $this->assertSame($superAdmin->id, $resetAudit->actor_id);
        $this->assertEqualsCanonicalizing(
            ['admin_per_page', 'password_min_length'],
            $resetAudit->metadata['reset_keys']
        );

        // Resetting again when already at defaults writes no additional audit entry
        $countAfterReset = AuditLog::query()->count();
        $this->actingAs($superAdmin)
            ->post(route('portal.super-admin.system-configuration.reset'))
            ->assertRedirect(route('portal.super-admin.system-configuration'))
            ->assertSessionHas('status', 'System Configuration is already set to canonical defaults.');

        $this->assertSame($countAfterReset, AuditLog::query()->count());
    }

    public function test_diagnostics_report_accurate_mail_wording_and_never_expose_secrets(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $fakeDbSecret = 'DB_SUPER_SECRET_TOKEN_9812';
        $fakeSmtpUser = 'smtp-account-private-user';
        $fakeSmtpPass = 'SMTP_SUPER_SECRET_PASS_7741';
        $appKey = (string) config('app.key');

        config([
            'database.connections.sqlite.password' => $fakeDbSecret,
            'database.connections.mysql.password' => $fakeDbSecret,
            'mail.default' => 'log',
            'mail.mailers.smtp.username' => $fakeSmtpUser,
            'mail.mailers.smtp.password' => $fakeSmtpPass,
        ]);

        $logResponse = $this->actingAs($superAdmin)->get(route('portal.super-admin.system-configuration'));
        $logResponse->assertStatus(200)
            ->assertSee('Log Only — Live email not configured')
            ->assertDontSee($fakeDbSecret)
            ->assertDontSee($fakeSmtpUser)
            ->assertDontSee($fakeSmtpPass);

        if ($appKey !== '') {
            $logResponse->assertDontSee($appKey);
        }

        // Switch mail driver to SMTP with a non-localhost host -> must warn delivery is not verified
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.abchostel.example',
        ]);

        $smtpResponse = $this->actingAs($superAdmin)->get(route('portal.super-admin.system-configuration'));
        $smtpResponse->assertStatus(200)
            ->assertSee('SMTP Settings Present — Delivery not verified')
            ->assertDontSee($fakeDbSecret)
            ->assertDontSee($fakeSmtpUser)
            ->assertDontSee($fakeSmtpPass);
    }
}
