<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\VisitorCounter;
use App\Services\ApplicationSettingsService;
use App\Services\SystemConfigurationService;
use App\Services\VisitorTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ApplicationSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    private function superAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Chief App Admin',
            'email' => 'chief.app@abchostel.example',
            'password' => Hash::make('AdminPass123'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace(ApplicationSettingsService::defaults(), $overrides);
    }

    private function savePayload(array $data, ?User $actor = null)
    {
        return $this->actingAs($actor ?? $this->superAdmin())
            ->put(route('portal.super-admin.application-settings.update'), $data);
    }

    public function test_exactly_twenty_disjoint_keys_in_four_categories(): void
    {
        $keys = ApplicationSettingsService::keys();
        $this->assertCount(20, $keys);
        $this->assertSame([], array_intersect($keys, SystemConfigurationService::keys()));
        $this->assertSame(array_keys(ApplicationSettingsService::defaults()), $keys);
        $this->assertSame(array_keys(ApplicationSettingsService::validationRules()), $keys);

        $counts = array_count_values(array_column(ApplicationSettingsService::definitions(), 'category'));
        $this->assertSame(7, $counts['public_portal']);
        $this->assertSame(3, $counts['admission_intake']);
        $this->assertSame(6, $counts['public_notices']);
        $this->assertSame(4, $counts['notifications']);
        $this->assertNotSame(SystemConfigurationService::CACHE_KEY, ApplicationSettingsService::CACHE_KEY);
        $this->assertSame('shms.application_settings.v1', ApplicationSettingsService::CACHE_KEY);
    }

    public function test_super_admin_access_defaults_and_nav_badge(): void
    {
        $admin = $this->superAdmin();
        $response = $this->actingAs($admin)->get(route('portal.super-admin.application-settings'));

        $response->assertOk()
            ->assertSee('Public Homepage Content &amp; Presentation', false)
            ->assertSee('Application Notification Preferences')
            ->assertSee('Canonical Defaults Active');
        $this->assertSame(ApplicationSettingsService::defaults(), $response->viewData('values'));

        $cc = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cc);

        $dash = $this->actingAs($admin)->get(route('portal.super-admin.dashboard'));
        $action = collect($dash->viewData('quickActions'))->firstWhere('title', 'Application Settings');
        $this->assertSame('Available', $action['status']);
    }

    public function test_guests_other_roles_and_inactive_are_denied(): void
    {
        $this->get(route('portal.super-admin.application-settings'))->assertRedirect(route('login'));
        $this->put(route('portal.super-admin.application-settings.update'), $this->payload())->assertRedirect(route('login'));
        $this->post(route('portal.super-admin.application-settings.reset'))->assertRedirect(route('login'));

        foreach ([User::ROLE_HOSTEL_ADMIN, User::ROLE_HOSTEL_WARDEN, User::ROLE_HOSTEL_STUDENT] as $role) {
            $this->flushSession();
            $u = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($u)->get(route('portal.super-admin.application-settings'))->assertStatus(403);
            $this->actingAs($u)->put(route('portal.super-admin.application-settings.update'), $this->payload(['public_gallery_enabled' => 0]))->assertStatus(403);
            $this->actingAs($u)->post(route('portal.super-admin.application-settings.reset'))->assertStatus(403);
        }
        $this->assertSame(0, SystemSetting::count());

        $this->flushSession();
        $inactive = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN, 'is_active' => false]);
        $this->actingAs($inactive)->get(route('portal.super-admin.application-settings'))->assertRedirect(route('home'));
    }

    public function test_all_twenty_keys_persist_with_audit_and_attribution(): void
    {
        $admin = $this->superAdmin();
        $new = [
            'public_top_ribbon_enabled' => '0',
            'public_top_ribbon_text' => 'Quiet Academic Living',
            'public_statistics_enabled' => '0',
            'public_gallery_enabled' => '0',
            'public_faq_enabled' => '0',
            'public_visitor_counter_enabled' => '0',
            'public_visitor_tracking_enabled' => '0',
            'admission_enquiry_enabled' => '0',
            'admission_closed_message' => 'Intake is paused until the next session opens.',
            'contact_enquiry_enabled' => '0',
            'public_announcements_enabled' => '0',
            'public_announcements_autoscroll' => '0',
            'public_banner_enabled' => '1',
            'public_banner_style' => 'warning',
            'public_banner_title' => 'Maintenance',
            'public_banner_message' => 'Office closed on Sunday.',
            'notifications_email_enabled' => '1',
            'notifications_enquiry_alert_enabled' => '0',
            'notifications_enquiry_recipient_email' => 'Desk@AbcHostel.example',
            'notifications_portal_bell_enabled' => '0',
        ];
        $this->assertCount(20, $new);

        $this->savePayload($new, $admin)->assertRedirect(route('portal.super-admin.application-settings'))->assertSessionHas('status');

        $svc = app(ApplicationSettingsService::class);
        $all = $svc->all();
        foreach ($new as $key => $value) {
            $def = ApplicationSettingsService::definitions()[$key];
            $expected = $def['type'] === 'bool' ? $value === '1' : ($key === 'notifications_enquiry_recipient_email' ? strtolower($value) : $value);
            $this->assertSame($expected, $all[$key], $key);
        }
        $this->assertSame(20, SystemSetting::count());
        $this->assertSame($admin->id, SystemSetting::where('key', 'public_banner_style')->value('updated_by'));

        $audit = AuditLog::where('action', 'application_settings.updated')->firstOrFail();
        $this->assertSame($admin->id, $audit->actor_id);
        $this->assertGreaterThan(0, count($audit->metadata['changes']));
        $this->assertSame(
            ['public_portal', 'admission_intake', 'public_notices', 'notifications'],
            collect($audit->metadata['categories'])->sort()->values()->all() === collect(['admission_intake', 'notifications', 'public_notices', 'public_portal'])->sort()->values()->all()
                ? ['public_portal', 'admission_intake', 'public_notices', 'notifications']
                : $audit->metadata['categories']
        );

        // No-op save writes nothing new
        $before = AuditLog::count();
        $this->savePayload($new, $admin)->assertSessionHas('status', 'No application setting changes were detected. Active settings remain unchanged.');
        $this->assertSame($before, AuditLog::count());
    }

    public function test_validation_rejections(): void
    {
        $admin = $this->superAdmin();
        $cases = [
            'public_top_ribbon_text' => ['ab', str_repeat('x', 121), '<b>bold</b>'],
            'admission_closed_message' => ['short', str_repeat('y', 301), 'Hello <script>alert(1)</script> visitors'],
            'public_banner_style' => ['neon'],
            'public_banner_title' => [str_repeat('t', 81), '<i>x</i>'],
            'public_banner_message' => [str_repeat('m', 281), '<a href="x">y</a>'],
            'notifications_enquiry_recipient_email' => ['not-an-email', str_repeat('a', 120) . '@x.example'],
        ];
        foreach ($cases as $key => $values) {
            foreach ($values as $bad) {
                $this->actingAs($admin)
                    ->put(route('portal.super-admin.application-settings.update'), $this->payload([$key => $bad]))
                    ->assertSessionHasErrors($key);
            }
        }

        // Banner enabled requires title and message
        $this->actingAs($admin)
            ->put(route('portal.super-admin.application-settings.update'), $this->payload(['public_banner_enabled' => 1, 'public_banner_title' => '', 'public_banner_message' => '']))
            ->assertSessionHasErrors(['public_banner_title', 'public_banner_message']);

        $this->assertSame(0, SystemSetting::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_unauthorized_keys_are_rejected(): void
    {
        $admin = $this->superAdmin();
        foreach (['app_key', 'mail_password', 'role', 'hostel_name', 'password_min_length', 'admin_per_page'] as $bad) {
            $this->actingAs($admin)
                ->put(route('portal.super-admin.application-settings.update'), $this->payload([$bad => 'x', 'public_gallery_enabled' => 0]))
                ->assertSessionHasErrors('application_settings');
        }
        $this->assertSame(0, SystemSetting::count());
        $this->assertSame(0, AuditLog::count());
    }

    public function test_cache_isolation_and_independent_last_updated(): void
    {
        $admin = $this->superAdmin();
        $sys = app(SystemConfigurationService::class);
        $app = app(ApplicationSettingsService::class);

        $sys->all();
        $app->all();
        $this->assertTrue(Cache::has(SystemConfigurationService::CACHE_KEY));
        $this->assertTrue(Cache::has(ApplicationSettingsService::CACHE_KEY));

        $this->savePayload($this->payload(['public_gallery_enabled' => 0]), $admin);
        $this->assertTrue(Cache::has(SystemConfigurationService::CACHE_KEY), 'System Configuration cache must stay intact');
        $this->assertFalse((bool) $app->all()['public_gallery_enabled']);
        $this->assertNull($sys->lastUpdated(), 'System Configuration last-updated must ignore Application Settings rows');
        $this->assertNotNull($app->lastUpdated());

        // System Configuration save does not touch application cache or values
        $this->actingAs($admin)->put(route('portal.super-admin.system-configuration.update'), array_replace(SystemConfigurationService::defaults(), ['admin_per_page' => 25]));
        $this->assertSame(25, $sys->adminPerPage());
        $this->assertFalse((bool) $app->all()['public_gallery_enabled']);
        $this->assertTrue(Cache::has(ApplicationSettingsService::CACHE_KEY));
    }

    public function test_reset_isolation_and_audit(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin)->put(route('portal.super-admin.system-configuration.update'), array_replace(SystemConfigurationService::defaults(), ['admin_per_page' => 50]));
        $this->savePayload($this->payload(['public_faq_enabled' => 0, 'contact_enquiry_enabled' => 0]), $admin);

        $this->actingAs($admin)->post(route('portal.super-admin.application-settings.reset'))
            ->assertRedirect(route('portal.super-admin.application-settings'))->assertSessionHas('status');

        $this->assertSame(ApplicationSettingsService::defaults(), app(ApplicationSettingsService::class)->all());
        $this->assertSame(50, app(SystemConfigurationService::class)->adminPerPage());
        $this->assertSame(1, SystemSetting::count());

        $reset = AuditLog::where('action', 'application_settings.reset')->firstOrFail();
        $this->assertEqualsCanonicalizing(['public_faq_enabled', 'contact_enquiry_enabled'], $reset->metadata['reset_keys']);

        $count = AuditLog::count();
        $this->actingAs($admin)->post(route('portal.super-admin.application-settings.reset'))
            ->assertSessionHas('status', 'Application Settings are already set to canonical defaults.');
        $this->assertSame($count, AuditLog::count());
    }

    public function test_tampered_database_rows_fall_back_to_defaults(): void
    {
        SystemSetting::create(['category' => 'public_notices', 'key' => 'public_banner_style', 'value' => 'neon']);
        SystemSetting::create(['category' => 'public_portal', 'key' => 'public_gallery_enabled', 'value' => 'maybe']);
        SystemSetting::create(['category' => 'admission_intake', 'key' => 'admission_closed_message', 'value' => '<script>x</script> long enough']);
        app(ApplicationSettingsService::class)->flush();

        $all = app(ApplicationSettingsService::class)->all();
        $this->assertSame('info', $all['public_banner_style']);
        $this->assertTrue($all['public_gallery_enabled']);
        $this->assertSame(ApplicationSettingsService::defaults()['admission_closed_message'], $all['admission_closed_message']);
    }

    public function test_defaults_keep_all_homepage_sections_and_links(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        foreach (['home', 'about', 'statistics', 'facilities', 'rooms', 'services', 'dining', 'admission', 'gallery', 'policies', 'announcements', 'leadership', 'faq', 'contact'] as $id) {
            $this->assertStringContainsString('id="' . $id . '"', $html, $id);
        }
        $this->assertStringContainsString('Admissions Open', $html);
        $this->assertStringContainsString('id="shmsFooterVisitorBadge"', $html);
        $this->assertStringContainsString('action="' . route('enquiry.store') . '"', $html);
        $this->assertStringNotContainsString('id="shmsPublicNoticeBanner"', $html);
    }

    public function test_hidden_sections_keep_anchor_integrity_everywhere(): void
    {
        $this->savePayload($this->payload([
            'public_statistics_enabled' => 0,
            'public_gallery_enabled' => 0,
            'public_faq_enabled' => 0,
            'public_announcements_enabled' => 0,
            'public_top_ribbon_enabled' => 0,
            'public_visitor_counter_enabled' => 0,
        ]));
        auth()->logout();
        $this->flushSession();

        $html = $this->get('/')->assertOk()->getContent();
        foreach (['statistics', 'gallery', 'faq', 'announcements'] as $id) {
            $this->assertStringNotContainsString('id="' . $id . '"', $html, $id);
            $this->assertStringNotContainsString('href="#' . $id . '"', $html, $id);
            $this->assertStringNotContainsString("href: '#" . $id . "'", $html, $id);
            $this->assertStringNotContainsString('data-nav-section="' . $id . '"', $html);
            $this->assertStringNotContainsString('data-mobile-nav="' . $id . '"', $html);
        }
        $this->assertStringContainsString('id="leadership"', $html);
        $this->assertStringNotContainsString('class="shms-ribbon d-none', $html);
        $this->assertStringNotContainsString('id="shmsFooterVisitorBadge"', $html);

        preg_match_all('/href="#([a-zA-Z0-9\-_]+)"/', $html, $m);
        foreach (array_unique($m[1]) as $anchor) {
            $this->assertStringContainsString('id="' . $anchor . '"', $html, "Dangling anchor #{$anchor}");
        }
        preg_match_all("/href: '#([a-zA-Z0-9\-_]+)'/", $html, $q);
        foreach (array_unique($q[1]) as $anchor) {
            $this->assertStringContainsString('id="' . $anchor . '"', $html, "Dangling quick-search #{$anchor}");
        }
        preg_match_all('/\bid="([^"]+)"/', $html, $ids);
        $this->assertEmpty(array_filter(array_count_values($ids[1]), fn ($c) => $c > 1));
    }

    public function test_banner_renders_escaped_and_autoscroll_toggle(): void
    {
        $this->savePayload($this->payload([
            'public_banner_enabled' => 1,
            'public_banner_style' => 'highlight',
            'public_banner_title' => 'Admissions & Fees',
            'public_banner_message' => 'Visit "Block A" office.',
            'public_announcements_autoscroll' => 0,
        ]));
        auth()->logout();
        $this->flushSession();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('id="shmsPublicNoticeBanner"', $html);
        $this->assertStringContainsString('Admissions &amp; Fees', $html);
        $this->assertStringContainsString('Visit &quot;Block A&quot; office.', $html);
        $this->assertStringContainsString('x-data="{ paused: true }"', $html);
    }

    public function test_admission_intake_disabled_blocks_form_and_direct_post(): void
    {
        $this->savePayload($this->payload(['admission_enquiry_enabled' => 0, 'admission_closed_message' => 'We are paused for renovation work.']));
        auth()->logout();
        $this->flushSession();

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('id="admission"', $html);
        $this->assertStringContainsString('Online Admission Enquiries Paused', $html);
        $this->assertStringContainsString('We are paused for renovation work.', $html);
        $this->assertStringContainsString('Admissions Closed', $html);
        $this->assertStringNotContainsString('action="' . route('enquiry.store') . '"', $html);

        Log::spy();
        $valid = [
            'student_name' => 'Aarav Sharma', 'mobile_number' => '+91 98765 43210', 'email' => 'aarav@example.com',
            'course_occupation' => 'B.Tech', 'preferred_room_type' => 'Double Sharing',
            'expected_joining_date' => now()->addDays(5)->toDateString(),
        ];
        $this->post(route('enquiry.store'), $valid)
            ->assertRedirect(route('home') . '#admission')
            ->assertSessionHasErrors('intake', null, 'admission')
            ->assertSessionMissing('enquiry_success');
        $this->postJson(route('enquiry.store'), $valid)->assertStatus(403)->assertJsonPath('message', 'We are paused for renovation work.');
        Log::shouldNotHaveReceived('info');
    }

    public function test_contact_intake_disabled_blocks_direct_post(): void
    {
        $this->savePayload($this->payload(['contact_enquiry_enabled' => 0]));
        auth()->logout();
        $this->flushSession();

        $data = ['contact_name' => 'Meera K', 'contact_email_or_phone' => 'meera@example.com', 'contact_subject' => 'Campus visit', 'contact_message' => 'Visit on Saturday please.'];
        $this->post(route('contact.store'), $data)
            ->assertRedirect(route('home') . '#contact')
            ->assertSessionHasErrors('intake', null, 'contact')
            ->assertSessionMissing('contact_success');
        $this->postJson(route('contact.store'), $data)->assertStatus(403);
    }

    public function test_enquiry_logs_contain_no_personal_data_and_respect_alert_toggle(): void
    {
        $captured = [];
        Log::shouldReceive('info')->andReturnUsing(function ($message, $context = []) use (&$captured) {
            $captured[] = [$message, $context];
        });

        $this->post(route('enquiry.store'), [
            'student_name' => 'Secret Student', 'mobile_number' => '+91 98765 43210', 'email' => 'secret@example.com',
            'course_occupation' => 'Confidential Course', 'preferred_room_type' => 'Dormitory',
            'expected_joining_date' => now()->addDays(3)->toDateString(), 'message' => 'Private personal note',
        ])->assertSessionHas('enquiry_success');
        $this->post(route('contact.store'), [
            'contact_name' => 'Secret Contact', 'contact_email_or_phone' => 'contact-secret@example.com',
            'contact_subject' => 'Campus visit', 'contact_message' => 'Private contact message',
        ])->assertSessionHas('contact_success');

        $this->assertCount(2, $captured);
        $dump = json_encode($captured);
        foreach (['Secret Student', '98765', 'secret@example.com', 'Confidential Course', 'Private personal note', 'Secret Contact', 'contact-secret', 'Private contact message'] as $pii) {
            $this->assertStringNotContainsString($pii, $dump);
        }
        $this->assertMatchesRegularExpression('/ENQ-\d{8}-[A-Z0-9]{4}/', $captured[0][1]['reference_id']);
        $this->assertSame('log_only', $captured[0][1]['alert_channel']);
    }

    public function test_enquiry_alert_toggle_suppresses_logs(): void
    {
        $this->savePayload($this->payload(['notifications_enquiry_alert_enabled' => 0]));
        auth()->logout();
        $this->flushSession();

        Log::spy();
        $this->post(route('contact.store'), ['contact_name' => 'Meera K', 'contact_email_or_phone' => 'meera@example.com', 'contact_subject' => 'Campus visit', 'contact_message' => 'Visit on Saturday please.'])
            ->assertSessionHas('contact_success');
        Log::shouldNotHaveReceived('info');
    }

    public function test_enquiry_endpoints_are_rate_limited_without_affecting_normal_use(): void
    {
        $bad = ['student_name' => ''];
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('enquiry.store'), $bad)->assertStatus(302);
        }
        $this->post(route('enquiry.store'), $bad)->assertStatus(429);
    }

    public function test_visitor_tracking_disabled_preserves_history(): void
    {
        $this->withHeaders(['User-Agent' => self::BROWSER_UA])->get('/')->assertOk();
        $this->assertSame(1, VisitorCounter::where('counter_key', VisitorTracker::METRIC_KEY)->value('visits_count'));

        $this->savePayload($this->payload(['public_visitor_tracking_enabled' => 0]));
        auth()->logout();
        $this->flushSession();

        $logs = \App\Models\VisitorLog::count();
        $html = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_2) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15'])
            ->get('/')->assertOk()->getContent();

        $this->assertSame(1, VisitorCounter::where('counter_key', VisitorTracker::METRIC_KEY)->value('visits_count'));
        $this->assertSame($logs, \App\Models\VisitorLog::count());
        $this->assertStringContainsString('data-visitor-target="1"', $html);
    }

    public function test_portal_bell_toggle_and_honest_status_panel(): void
    {
        $admin = $this->superAdmin();
        $page = $this->actingAs($admin)->get(route('portal.super-admin.application-settings'));
        $page->assertSee('Notifications')->assertSee('Not Implemented')
            ->assertSee('Preference stored only — operational mailables not yet implemented')
            ->assertSee('Independent — governed by authentication security policy')
            ->assertSee('Log Only — Live email not configured');

        $this->savePayload($this->payload(['notifications_portal_bell_enabled' => 0]), $admin);
        $this->actingAs($admin)->get(route('portal.super-admin.dashboard'))->assertDontSee('id="shmsNotificationsBtn"', false);
    }

    public function test_password_reset_mail_is_independent_of_email_preference(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $this->savePayload($this->payload(['notifications_email_enabled' => 0]));
        auth()->logout();
        $this->flushSession();

        $user = User::factory()->create(['email' => 'reset.me@abchostel.example', 'role' => User::ROLE_HOSTEL_ADMIN, 'is_active' => true]);
        $this->post(route('password.email'), ['email' => $user->email]);
        \Illuminate\Support\Facades\Notification::assertSentTo($user, \Illuminate\Auth\Notifications\ResetPassword::class);
    }

    public function test_storage_unavailable_does_not_break_public_homepage(): void
    {
        \Illuminate\Support\Facades\Schema::drop('system_settings');
        Cache::forget(ApplicationSettingsService::CACHE_KEY);
        $this->get('/')->assertOk()->assertSee('Admissions Open');
    }
}
