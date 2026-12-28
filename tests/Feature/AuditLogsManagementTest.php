<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SystemConfigurationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuditLogsManagementTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Audit Super Admin',
            'email' => 'audit.super@abchostel.example',
            'password' => Hash::make('SuperPass123'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ], $overrides));
    }

    private function seedLog(array $overrides = []): AuditLog
    {
        return AuditLog::create(array_merge([
            'actor_id' => null,
            'action' => 'system_configuration.updated',
            'entity_type' => 'system_configuration',
            'entity_id' => null,
            'summary' => 'Updated System Configuration (1 setting changed)',
            'metadata' => ['categories' => ['operational'], 'changes' => ['admin_per_page' => ['from' => 10, 'to' => 25]]],
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ], $overrides));
    }

    public function test_super_admin_can_access_audit_logs_with_no_cache_and_empty_state(): void
    {
        $admin = $this->superAdmin();

        $response = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs'));
        $response->assertOk()
            ->assertSee('Administrative Audit Logs')
            ->assertSee('No Audit Events Recorded Yet')
            ->assertSee('Read-Only');

        $cc = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cc);
        $this->assertStringContainsString('no-cache', $cc);

        // No destructive or export buttons exist in rendered markup
        $response->assertDontSee('Clear Logs')
            ->assertDontSee('Delete Log')
            ->assertDontSee('Purge')
            ->assertDontSee('Export CSV');
    }

    public function test_guests_non_super_admins_and_inactive_accounts_are_denied(): void
    {
        $log = $this->seedLog();

        $this->get(route('portal.super-admin.audit-logs'))->assertRedirect(route('login'));
        $this->get(route('portal.super-admin.audit-logs.show', $log))->assertRedirect(route('login'));

        foreach ([User::ROLE_HOSTEL_ADMIN, User::ROLE_HOSTEL_WARDEN, User::ROLE_HOSTEL_STUDENT] as $role) {
            $this->flushSession();
            $actor = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($actor)->get(route('portal.super-admin.audit-logs'))->assertStatus(403);
            $this->actingAs($actor)->get(route('portal.super-admin.audit-logs.show', $log))->assertStatus(403);
        }

        $this->flushSession();
        $inactive = $this->superAdmin(['email' => 'inactive.audit@abchostel.example', 'is_active' => false]);
        $this->actingAs($inactive)->get(route('portal.super-admin.audit-logs'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_audit_log_routes_are_strictly_read_only(): void
    {
        $admin = $this->superAdmin();
        $log = $this->seedLog();

        $this->actingAs($admin)->post(route('portal.super-admin.audit-logs'))->assertStatus(405);
        $this->actingAs($admin)->put(route('portal.super-admin.audit-logs'))->assertStatus(405);
        $this->actingAs($admin)->patch(route('portal.super-admin.audit-logs'))->assertStatus(405);
        $this->actingAs($admin)->delete(route('portal.super-admin.audit-logs'))->assertStatus(405);

        $this->actingAs($admin)->post(route('portal.super-admin.audit-logs.show', $log))->assertStatus(405);
        $this->actingAs($admin)->put(route('portal.super-admin.audit-logs.show', $log))->assertStatus(405);
        $this->actingAs($admin)->patch(route('portal.super-admin.audit-logs.show', $log))->assertStatus(405);
        $this->actingAs($admin)->delete(route('portal.super-admin.audit-logs.show', $log))->assertStatus(405);

        $this->assertSame(1, AuditLog::count());
    }

    public function test_newest_first_ordering_and_configured_pagination_with_query_string(): void
    {
        $admin = $this->superAdmin();

        // Set admin_per_page to 15 via System Configuration
        SystemSetting::create(['category' => 'operational', 'key' => 'admin_per_page', 'value' => '15']);
        app(SystemConfigurationService::class)->flush();

        $older = $this->seedLog([
            'actor_id' => $admin->id,
            'action' => 'hostel_admin.created',
            'summary' => 'Oldest event',
            'created_at' => now()->subDays(10),
        ]);
        for ($i = 1; $i <= 16; $i++) {
            $this->seedLog([
                'actor_id' => $admin->id,
                'action' => 'hostel_admin.updated',
                'summary' => sprintf('Event %02d', $i),
                'created_at' => now()->subMinutes(20 - $i),
            ]);
        }
        $newest = AuditLog::orderByDesc('created_at')->orderByDesc('id')->firstOrFail();

        $page1 = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['category' => 'hostel_admin']));
        $page1->assertOk();
        $paginator = $page1->viewData('logs');
        $this->assertSame(15, $paginator->perPage());
        $this->assertSame(15, $paginator->count());
        $this->assertSame(17, $paginator->total());
        $this->assertSame($newest->id, $paginator->items()[0]->id);
        $page1->assertSee('category=hostel_admin', false);

        $page2 = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['category' => 'hostel_admin', 'page' => 2]));
        $this->assertSame(2, $page2->viewData('logs')->count());
        $this->assertSame($older->id, $page2->viewData('logs')->items()[1]->id);
    }

    public function test_search_escapes_wildcards_and_never_searches_raw_metadata(): void
    {
        $admin = $this->superAdmin(['name' => 'Priya SearchActor', 'email' => 'priya.search@abchostel.example']);

        $pctLog = $this->seedLog([
            'actor_id' => $admin->id,
            'summary' => 'Updated discount 100% policy',
            'metadata' => ['secret_needle' => 'HIDDENMETA999'],
        ]);
        $this->seedLog([
            'actor_id' => $admin->id,
            'summary' => 'Updated discount 100X policy',
            'metadata' => ['other' => 'value'],
        ]);
        $underLog = $this->seedLog([
            'actor_id' => $admin->id,
            'entity_type' => 'user',
            'entity_id' => 456,
            'summary' => 'Check role_flag update',
        ]);
        $this->seedLog([
            'actor_id' => $admin->id,
            'summary' => 'Check roleXflag update',
        ]);

        // Literal % wildcard
        $pct = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['search' => '%']));
        $this->assertSame([$pctLog->id], $pct->viewData('logs')->pluck('id')->all());

        // Literal _ wildcard
        $under = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['search' => 'role_flag']));
        $this->assertSame([$underLog->id], $under->viewData('logs')->pluck('id')->all());

        // Reference ID search (#id and entity_id)
        $byId = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['search' => '#' . $underLog->id]));
        $this->assertContains($underLog->id, $byId->viewData('logs')->pluck('id')->all());

        $byEntityId = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['search' => '456']));
        $this->assertSame([$underLog->id], $byEntityId->viewData('logs')->pluck('id')->all());

        // Actor email search
        $byEmail = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['search' => 'priya.search@']));
        $this->assertSame(4, $byEmail->viewData('logs')->total());

        // Raw metadata blob must NOT be searchable
        $byMeta = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['search' => 'HIDDENMETA999']));
        $this->assertSame(0, $byMeta->viewData('logs')->total());
    }

    public function test_category_action_actor_and_timezone_date_filters_and_validation(): void
    {
        $admin = $this->superAdmin();
        $otherActor = $this->superAdmin(['name' => 'Second Actor', 'email' => 'second.actor@abchostel.example']);

        // Default timezone is Asia/Kolkata (UTC+5:30).
        // 2026-12-26 20:00 UTC === 2026-12-27 01:30 IST -> falls on local date 2026-12-27!
        $istNextDay = $this->seedLog([
            'actor_id' => $otherActor->id,
            'action' => 'application_settings.updated',
            'entity_type' => 'application_settings',
            'summary' => 'IST midnight crossover event',
            'created_at' => CarbonImmutable::create(2026, 12, 26, 20, 0, 0, 'UTC'),
        ]);
        $systemLog = $this->seedLog([
            'actor_id' => null,
            'action' => 'user.deactivated',
            'entity_type' => 'user',
            'entity_id' => 999,
            'summary' => 'System actor deactivation',
            'created_at' => CarbonImmutable::create(2026, 12, 25, 10, 0, 0, 'UTC'),
        ]);

        // Category filter
        $cat = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['category' => 'application_settings']));
        $this->assertSame([$istNextDay->id], $cat->viewData('logs')->pluck('id')->all());

        // Exact action filter
        $act = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['action' => 'user.deactivated']));
        $this->assertSame([$systemLog->id], $act->viewData('logs')->pluck('id')->all());

        // Actor filter (specific actor & system/null actor)
        $byActor = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['actor_id' => (string) $otherActor->id]));
        $this->assertSame([$istNextDay->id], $byActor->viewData('logs')->pluck('id')->all());

        $bySystem = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['actor_id' => 'system']));
        $this->assertSame([$systemLog->id], $bySystem->viewData('logs')->pluck('id')->all());

        // Timezone-aware date range (2026-12-27 in Asia/Kolkata matches 2026-12-26 20:00 UTC)
        $byDate = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', [
            'date_from' => '2026-12-27',
            'date_to' => '2026-12-27',
        ]));
        $this->assertSame([$istNextDay->id], $byDate->viewData('logs')->pluck('id')->all());
        $byDate->assertSee('27 Dec 2026, 01:30 AM');

        // Filtered empty state
        $empty = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['category' => 'hostel_admin']));
        $empty->assertOk()->assertSee('No Matching Audit Events Found');

        // Invalid filters rejected cleanly
        $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['category' => 'invalid']))->assertSessionHasErrors('category');
        $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['action' => 'invalid.action']))->assertSessionHasErrors('action');
        $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['actor_id' => 'abc']))->assertSessionHasErrors('actor_id');
        $this->actingAs($admin)->get(route('portal.super-admin.audit-logs', ['date_from' => '2026-12-28', 'date_to' => '2026-12-20']))->assertSessionHasErrors('date_to');
    }

    public function test_detail_view_redacts_sensitive_metadata_escapes_xss_and_handles_missing_target(): void
    {
        $admin = $this->superAdmin();
        $existingTarget = User::factory()->create(['role' => User::ROLE_HOSTEL_ADMIN, 'name' => 'Priya Target']);

        $logWithSecrets = $this->seedLog([
            'actor_id' => null,
            'action' => 'hostel_admin.deactivated',
            'entity_type' => 'user',
            'entity_id' => $existingTarget->id,
            'summary' => '<script>alert("xss")</script> Status change',
            'metadata' => [
                'target_role' => 'hostel_admin',
                'previous_is_active' => true,
                'new_is_active' => false,
                'password' => 'PLAIN_SECRET_PW',
                'password_hash' => '$2y$12$FAKEHASH',
                'api_key' => 'SECRET_API_KEY_123',
                'db_password' => 'SECRET_DB_PASS',
                'smtp_password' => 'SECRET_SMTP_PASS',
                'session_id' => 'SECRET_SESSION_ID',
                'remember_token' => 'SECRET_REMEMBER_TOKEN',
                'message' => 'PRIVATE_ENQUIRY_MESSAGE',
                'note' => '<b>bold-note</b>',
            ],
        ]);

        $missingTargetLog = $this->seedLog([
            'actor_id' => $admin->id,
            'action' => 'user.activated',
            'entity_type' => 'user',
            'entity_id' => 88888,
            'summary' => 'Missing target user test',
            'metadata' => ['target_role' => 'hostel_student', 'previous_is_active' => false, 'new_is_active' => true],
        ]);

        $show = $this->actingAs($admin)->get(route('portal.super-admin.audit-logs.show', $logWithSecrets));
        $show->assertOk()
            ->assertSee('System / Unknown Actor')
            ->assertSee('Hostel Admin Deactivated')
            ->assertSee(route('portal.super-admin.users.show', $existingTarget), false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;b&gt;bold-note&lt;/b&gt;', false)
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('PLAIN_SECRET_PW')
            ->assertDontSee('$2y$12$FAKEHASH')
            ->assertDontSee('SECRET_API_KEY_123')
            ->assertDontSee('SECRET_DB_PASS')
            ->assertDontSee('SECRET_SMTP_PASS')
            ->assertDontSee('SECRET_SESSION_ID')
            ->assertDontSee('SECRET_REMEMBER_TOKEN')
            ->assertDontSee('PRIVATE_ENQUIRY_MESSAGE');

        // Also ensure list view escapes summary safely
        $this->actingAs($admin)->get(route('portal.super-admin.audit-logs'))
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);

        // Missing target user renders safe fallback without broken link
        $this->actingAs($admin)->get(route('portal.super-admin.audit-logs.show', $missingTargetLog))
            ->assertOk()
            ->assertSee('Target user record is no longer present in the database.');

        // Nonexistent audit log ID -> 404
        $this->actingAs($admin)->get(route('portal.super-admin.audit-logs.show', 999999))->assertStatus(404);
    }

    public function test_dashboard_integrates_latest_five_audit_logs_and_marks_module_available(): void
    {
        $admin = $this->superAdmin();

        // Empty state preserved
        $emptyDash = $this->actingAs($admin)->get(route('portal.super-admin.dashboard'));
        $emptyDash->assertOk()->assertSee('No Administrative Activity Recorded Yet');
        $action = collect($emptyDash->viewData('quickActions'))->firstWhere('title', 'Audit Logs');
        $this->assertTrue($action['available']);
        $this->assertSame('Available', $action['status']);

        // Seed 7 logs -> dashboard shows strictly the latest 5
        $seeded = [];
        for ($i = 1; $i <= 7; $i++) {
            $seeded[] = $this->seedLog([
                'actor_id' => $admin->id,
                'summary' => "Activity Entry #{$i}",
                'created_at' => now()->subMinutes(10 - $i),
            ]);
        }

        $liveDash = $this->actingAs($admin)->get(route('portal.super-admin.dashboard'));
        $liveDash->assertOk()
            ->assertSee('Live Audit Stream')
            ->assertSee('Activity Entry #7')
            ->assertSee('Activity Entry #3')
            ->assertDontSee('Activity Entry #2')
            ->assertDontSee('Activity Entry #1')
            ->assertSee(route('portal.super-admin.audit-logs.show', $seeded[6]), false);
        $this->assertCount(5, $liveDash->viewData('recentActivities'));
    }
}
