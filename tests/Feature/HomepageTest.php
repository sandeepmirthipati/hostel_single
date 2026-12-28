<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VisitorCounter;
use App\Models\VisitorLog;
use App\Services\VisitorTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;
    public function test_homepage_loads_all_luxury_sections_in_order(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $html = $response->getContent();

        $expectedTexts = [
            'ABC Student Hostel',
            'A Better Way to',
            'Student Living.',
            'Discover Our Residence',
            'At a Glance',
            'Discover Our Facilities',
            'Accommodation &amp; Room Discovery',
            'Residence Services',
            'Dining &amp; Weekly Food Menu',
            'Vegetarian Menu',
            'Non-Vegetarian Menu',
            'Admission &amp; Enquiry',
            'Residence Photography Wall',
            'Timings, Documents &amp; Hostel Rules',
            'Announcements &amp; Notices',
            'Frequently Asked Questions',
            'Get In Touch',
            'We&rsquo;re Here to Help.',
            'Find Our Residence',
            'Your Next Destination',
            'Illustrative Sample Location',
            'View Directions',
            'Privacy Policy',
        ];

        foreach ($expectedTexts as $text) {
            $response->assertSee($text, false);
        }

        $this->assertStringContainsString('A Better Way to Experience Student Living.', preg_replace('/\s+/', ' ', strip_tags($html)));

        // Verify exact section order in rendered HTML
        $orderedSectionIds = [
            'id="home"',
            'id="about"',
            'id="statistics"',
            'id="facilities"',
            'id="rooms"',
            'id="services"',
            'id="dining"',
            'id="admission"',
            'id="gallery"',
            'id="policies"',
            'id="announcements"',
            'id="faq"',
            'id="contact"',
        ];

        $lastPos = -1;
        foreach ($orderedSectionIds as $marker) {
            $pos = strpos($html, $marker);
            $this->assertNotFalse($pos, "Missing section marker {$marker}");
            $this->assertGreaterThan($lastPos, $pos, "Section {$marker} is out of order.");
            $lastPos = $pos;
        }

        // Verify Contact (Visit or Reach Us, no General Message form), Location Map, and Footer
        $this->assertStringContainsString('id="shmsResidenceMap"', $html);
        $this->assertStringContainsString('Visit or Reach Us', $html);
        $this->assertStringContainsString('href="tel:+919876543210"', $html);
        $this->assertStringContainsString('href="mailto:admissions@abchostel.example"', $html);
        $this->assertStringNotContainsString('Send a General Message', $html);
        $this->assertStringNotContainsString('id="contact_message"', $html);

        // Verify Review 3 & Residence Services 3x3 grid
        $this->assertStringContainsString('class="shms-services-icon-grid"', $html);
        foreach ([
            '24/7 Security',
            'High-Speed Wi-Fi',
            'Daily Dining',
            'Purified RO Drinking Water',
            'Uninterrupted Power Backup',
            'Housekeeping',
            'First Aid',
            'Study Lounge',
            'Parking Facility',
        ] as $serviceTitle) {
            $this->assertStringContainsString('>' . $serviceTitle . '</h3>', $html);
        }
        $servicesPos = strpos($html, 'id="services"');
        $diningPos = strpos($html, 'id="dining"');
        $servicesHtml = substr($html, $servicesPos, $diningPos - $servicesPos);
        $this->assertStringNotContainsString('Laundry', $servicesHtml);
        $this->assertStringContainsString('class="shms-menu-viewport"', $html);
        $this->assertStringContainsString('class="shms-timings-table mb-0"', $html);
        $this->assertStringContainsString('<th scope="col">From</th>', $html);
        $this->assertStringContainsString('<th scope="col">To</th>', $html);
        $this->assertStringContainsString('Tentative Time', $html);
        $this->assertStringNotContainsString('To be confirmed', $html);
        $this->assertStringContainsString('shms-rules-compact-list', $html);
        $this->assertStringContainsString('id="shmsNavIndicator"', $html);
        $this->assertStringContainsString('/assets/images/hostel/hero/residence-lounge.jpg', $html);

        $this->assertStringContainsString('id="shmsFooterVisitorBadge"', $html);
        $this->assertStringContainsString('id="shmsFooterVisitorCount"', $html);
        $this->assertStringContainsString('Recorded Visits:', $html);
        $this->assertStringNotContainsString('id="shmsBackToTop"', $html);
        $this->assertStringNotContainsString('Visitor Analytics Pending', $html);
        $this->assertStringNotContainsString('aria-label="Instagram channel enquiry"', $html);
        $this->assertStringContainsString('A thoughtfully managed student residence designed around comfortable living, supportive services and a welcoming community.', $html);

        // Verify ALL 3D experiences have been completely removed
        $this->assertStringNotContainsString('id="shmsHero3DStage"', $html);
        $this->assertStringNotContainsString('id="shmsFacilities3DStage"', $html);
        $this->assertStringNotContainsString('id="shmsRoom3DStage"', $html);
        $this->assertStringNotContainsString('buildingExplorer', $html);
        $this->assertStringContainsString('id="shmsFloatingTopBtn"', $html);
    }

    public function test_navigation_sequence_and_no_duplicate_ids(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        $navMarkers = [
            'data-nav-section="home"',
            'data-nav-section="about"',
            'data-nav-section="facilities"',
            'data-nav-section="rooms"',
            'data-nav-section="services"',
            'data-nav-section="dining"',
            'data-nav-section="admission"',
            'data-nav-section="gallery"',
            'data-nav-section="contact"',
        ];

        $lastPos = -1;
        foreach ($navMarkers as $marker) {
            $pos = strpos($html, $marker);
            $this->assertNotFalse($pos, "Missing nav item {$marker}");
            $this->assertGreaterThan($lastPos, $pos, "Nav item {$marker} is out of sequence.");
            $lastPos = $pos;
        }

        // Ensure zero duplicate HTML id attributes on the page
        preg_match_all('/\bid="([^"]+)"/', $html, $idMatches);
        $ids = $idMatches[1] ?? [];
        $counts = array_count_values($ids);
        $duplicates = array_filter($counts, fn ($c) => $c > 1);
        $this->assertEmpty($duplicates, 'Duplicate HTML IDs detected: ' . implode(', ', array_keys($duplicates)));
    }

    public function test_admission_enquiry_validation_rejects_invalid_data(): void
    {
        $response = $this->post('/admission-enquiry', [
            'student_name' => '',
            'mobile_number' => '123',
            'email' => 'not-an-email',
            'course_occupation' => '',
            'preferred_room_type' => 'Invalid Room',
            'expected_joining_date' => '2020-01-01',
        ]);

        $response->assertRedirect(route('home') . '#admission');
        $response->assertSessionHasErrors([
            'student_name',
            'mobile_number',
            'email',
            'course_occupation',
            'preferred_room_type',
            'expected_joining_date',
        ], null, 'admission');
    }

    public function test_admission_enquiry_accepts_valid_submission(): void
    {
        $response = $this->post('/admission-enquiry', [
            'student_name' => 'Aarav Sharma',
            'mobile_number' => '+91 98765 43210',
            'email' => 'aarav@example.com',
            'course_occupation' => 'B.Tech CSE, 2nd Year',
            'preferred_room_type' => 'Double Sharing',
            'expected_joining_date' => now()->addDays(5)->toDateString(),
            'message' => 'Looking for a quiet room near the study hall.',
        ]);

        $response->assertRedirect(route('home') . '#admission');
        $response->assertSessionHas('enquiry_success');
        $response->assertSessionHasNoErrors();
    }

    public function test_contact_enquiry_validation_and_submission(): void
    {
        $invalid = $this->post('/contact-enquiry', [
            'contact_name' => '',
            'contact_email_or_phone' => 'x',
            'contact_subject' => 'Invalid Topic',
            'contact_message' => '',
        ]);

        $invalid->assertRedirect(route('home') . '#contact');
        $invalid->assertSessionHasErrors([
            'contact_name',
            'contact_email_or_phone',
            'contact_subject',
            'contact_message',
        ], null, 'contact');

        $valid = $this->post('/contact-enquiry', [
            'contact_name' => 'Meera Krishnan',
            'contact_email_or_phone' => 'meera@example.com',
            'contact_subject' => 'Campus visit',
            'contact_message' => 'We would like to visit the hostel residence on Saturday morning.',
        ]);

        $valid->assertRedirect(route('home') . '#contact');
        $valid->assertSessionHas('contact_success');
        $valid->assertSessionHasNoErrors();
    }

    public function test_student_login_route_redirects_with_portal_notice(): void
    {
        $response = $this->get('/student-login');

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('portal_notice', true);
    }

    public function test_all_internal_anchors_modals_and_local_images_resolve(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        $this->assertSame(1, preg_match_all('/<link[^>]+rel="stylesheet"[^>]+build\/assets\/app-/i', $html));
        $this->assertSame(1, preg_match_all('/<script[^>]+type="module"[^>]+build\/assets\/app-/i', $html));

        // Verify all in-page #anchor links point to existing element IDs
        preg_match_all('/href="#([a-zA-Z0-9\-_]+)"/', $html, $anchorMatches);
        $anchors = array_unique($anchorMatches[1] ?? []);
        $this->assertNotEmpty($anchors);

        foreach ($anchors as $id) {
            $this->assertStringContainsString(
                'id="' . $id . '"',
                $html,
                "Anchor href=\"#{$id}\" does not have a matching id=\"{$id}\" element."
            );
        }

        // Verify all Bootstrap modal / offcanvas targets exist in the DOM
        preg_match_all('/data-bs-target="#([a-zA-Z0-9\-_]+)"/', $html, $targetMatches);
        $targets = array_unique($targetMatches[1] ?? []);
        $this->assertNotEmpty($targets);

        foreach ($targets as $targetId) {
            $this->assertStringContainsString(
                'id="' . $targetId . '"',
                $html,
                "Target data-bs-target=\"#{$targetId}\" does not exist in DOM."
            );
        }

        // Verify all 4 room types exist in enquiry select options
        foreach (['Single Sharing', 'Double Sharing', 'Triple Sharing', 'Dormitory'] as $roomType) {
            $this->assertStringContainsString('<option value="' . $roomType . '"', $html);
        }

        // Verify no 3D GLB assets remain and every rendered image asset resolves on disk
        $this->assertFileDoesNotExist(public_path('assets/3d/building/abc-student-hostel.glb'));

        preg_match_all('/src="(\/assets\/[^"]+)"/', $html, $imgMatches);
        $imagePaths = array_unique($imgMatches[1] ?? []);
        $this->assertNotEmpty($imagePaths);
        foreach ($imagePaths as $assetPath) {
            $this->assertFileExists(public_path(ltrim($assetPath, '/')), "Broken image asset: {$assetPath}");
        }
    }

    public function test_reverse_proxy_https_headers_generate_https_asset_and_form_urls(): void
    {
        $html = $this->withHeaders([
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Host' => 'hostel-single.onrender.com',
            'X-Forwarded-Port' => '443',
        ])->get('https://hostel-single.onrender.com/')->assertStatus(200)->getContent();

        $this->assertMatchesRegularExpression('/href="https:\/\/hostel-single\.onrender\.com\/build\/assets\/app-[^"]+\.css"/i', $html);
        $this->assertMatchesRegularExpression('/src="https:\/\/hostel-single\.onrender\.com\/build\/assets\/app-[^"]+\.js"/i', $html);
        $this->assertStringContainsString('shms-portal-dialog', $html);
        $this->assertStringContainsString('action="https://hostel-single.onrender.com/admission-enquiry"', $html);
        $this->assertStringNotContainsString('action="https://hostel-single.onrender.com/contact-enquiry"', $html);
    }

    public function test_footer_visitor_counter_persists_deduplicates_excludes_bots_and_handles_unavailable_db(): void
    {
        $browserUaA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
        $browserUaB = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_2) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.2 Safari/605.1.15';

        // 1. First genuine browser visit records count = 1
        $firstHtml = $this->withHeaders(['User-Agent' => $browserUaA])
            ->get('/')
            ->assertStatus(200)
            ->getContent();

        $this->assertSame(1, VisitorCounter::where('counter_key', VisitorTracker::METRIC_KEY)->value('visits_count'));
        $this->assertSame(1, VisitorLog::count());
        $this->assertStringContainsString('data-visitor-target="1"', $firstHtml);

        // Verify privacy: stored visitor_hash is irreversible 64-char SHA-256 hex digest (no raw IP/UA)
        $log = VisitorLog::first();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $log->visitor_hash);
        $this->assertFalse(Schema::hasColumn('visitor_logs', 'ip_address'));
        $this->assertFalse(Schema::hasColumn('visitor_logs', 'user_agent'));

        // 2. Repeated refresh (both same session AND stateless fresh session) does not increment
        $this->withHeaders(['User-Agent' => $browserUaA])->get('/')->assertStatus(200);
        $this->flushSession();
        $this->withHeaders(['User-Agent' => $browserUaA])->get('/')->assertStatus(200);
        $this->assertSame(1, VisitorCounter::where('counter_key', VisitorTracker::METRIC_KEY)->value('visits_count'));

        // 3. Bots, automation clients, prefetch probes, and empty user-agents are excluded
        foreach ([
            'Googlebot/2.1 (+http://www.google.com/bot.html)',
            'curl/8.4.0',
            'HeadlessChrome/120.0.0.0',
            'Symfony',
            '',
        ] as $botUa) {
            $this->flushSession();
            $this->withHeaders(['User-Agent' => $botUa])->get('/')->assertStatus(200);
        }

        $this->flushSession();
        $this->withHeaders([
            'User-Agent' => $browserUaB,
            'Sec-Purpose' => 'prefetch',
        ])->get('/')->assertStatus(200);
        $this->flushHeaders();

        $this->assertSame(1, VisitorCounter::where('counter_key', VisitorTracker::METRIC_KEY)->value('visits_count'));

        // 4. Administrative staff visits do not increment the public counter
        $admin = User::factory()->create([
            'email' => 'admin.visitor@abchostel.example',
            'password' => Hash::make('secret1234'),
            'role' => User::ROLE_HOSTEL_ADMIN,
            'is_active' => true,
        ]);
        $this->actingAs($admin)
            ->withHeaders(['User-Agent' => $browserUaB])
            ->get('/')
            ->assertStatus(200);
        auth()->logout();
        $this->flushSession();

        $this->assertSame(1, VisitorCounter::where('counter_key', VisitorTracker::METRIC_KEY)->value('visits_count'));

        // 5. Second distinct genuine browser visitor increments count atomically to 2
        $secondHtml = $this->withHeaders(['User-Agent' => $browserUaB])
            ->get('/')
            ->assertStatus(200)
            ->getContent();

        $this->assertSame(2, VisitorCounter::where('counter_key', VisitorTracker::METRIC_KEY)->value('visits_count'));
        $this->assertSame(2, VisitorLog::count());
        $this->assertStringContainsString('data-visitor-target="2"', $secondHtml);

        // 6. Graceful unavailable state when database table is unavailable
        Schema::dropIfExists('visitor_counters');
        $fallbackHtml = $this->withHeaders(['User-Agent' => $browserUaA])
            ->get('/')
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('id="shmsFooterVisitorBadge"', $fallbackHtml);
        $this->assertStringContainsString('Unavailable', $fallbackHtml);
        $this->assertStringNotContainsString('data-visitor-target', $fallbackHtml);
    }

    public function test_footer_renders_social_icons_only_when_configured(): void
    {
        config()->set('hostel.social.instagram', 'https://instagram.com/abchostel.official');
        config()->set('hostel.social.facebook', null);

        $html = $this->get('/')->assertStatus(200)->getContent();

        $this->assertStringContainsString('https://instagram.com/abchostel.official', $html);
        $this->assertStringContainsString('aria-label="Instagram"', $html);
        $this->assertStringNotContainsString('aria-label="Facebook"', $html);
    }
}
