<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomepageTest extends TestCase
{
    public function test_homepage_loads_all_15_sections_without_images(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);

        // Verify key headings across all 15 documented sections
        $expectedTexts = [
            'ABC Student Hostel',
            'Welcome to Our Hostel',
            'A Comfortable Place to Stay, Learn and Grow',
            'Hostel Overview',
            'Hostel Statistics',
            'Hostel Facilities',
            'Accommodation and Room Details',
            'Weekly Food Menu',
            'Hostel Timings',
            'Hostel Rules and Regulations',
            'Admission and Fee Information',
            'Hostel Management and Staff',
            'Announcements and Notices',
            'Frequently Asked Questions',
            'Contact and Admission Enquiry',
            'Student Services',
            'Privacy Policy',
        ];

        foreach ($expectedTexts as $text) {
            $response->assertSee($text, false);
        }

        // Verify strictly zero <img> tags per image-free design requirement
        $this->assertStringNotContainsString('<img', strtolower($response->getContent()));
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

        $response->assertRedirect(route('home') . '#contact');
        $response->assertSessionHasErrors([
            'student_name',
            'mobile_number',
            'email',
            'course_occupation',
            'preferred_room_type',
            'expected_joining_date',
        ]);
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

        $response->assertRedirect(route('home') . '#contact');
        $response->assertSessionHas('enquiry_success');
        $response->assertSessionHasNoErrors();
    }

    public function test_student_login_route_redirects_with_portal_notice(): void
    {
        $response = $this->get('/student-login');

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('portal_notice', true);
    }

    public function test_all_internal_anchors_and_modal_targets_resolve_without_duplicate_imports(): void
    {
        $html = $this->get('/')->assertStatus(200)->getContent();

        // Ensure Vite compiled CSS stylesheet & module JS entrypoint are each loaded once
        $this->assertSame(1, preg_match_all('/<link[^>]+rel="stylesheet"[^>]+build\/assets\/app-/i', $html));
        $this->assertSame(1, preg_match_all('/<script[^>]+type="module"[^>]+build\/assets\/app-/i', $html));
        $this->assertStringContainsString('id="shmsHero3DStage"', $html);
        $this->assertStringContainsString('id="shmsFacilities3DStage"', $html);
        $this->assertStringContainsString('id="shmsRoom3DStage"', $html);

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

        // Verify all 4 room types have Check availability buttons matching form options
        foreach (['Single Sharing', 'Double Sharing', 'Triple Sharing', 'Dormitory'] as $roomType) {
            $this->assertStringContainsString('data-select-room="' . $roomType . '"', $html);
            $this->assertStringContainsString('<option value="' . $roomType . '"', $html);
        }

        // Verify the compiled 3D architectural building GLB asset exists and has valid glTF 2.0 binary magic
        $buildingGlb = public_path('assets/3d/building/abc-student-hostel.glb');
        $this->assertFileExists($buildingGlb);
        $this->assertSame('glTF', substr((string) file_get_contents($buildingGlb, false, null, 0, 4), 0, 4));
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
        $this->assertStringContainsString('action="https://hostel-single.onrender.com/admission-enquiry"', $html);
    }
}
