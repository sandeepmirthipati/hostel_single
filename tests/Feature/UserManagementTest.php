<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Owner Super Admin',
            'email' => 'owner@abchostel.example',
            'password' => Hash::make('SuperPass123'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
    }

    private function user(string $role, array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'password' => Hash::make('UserPass123'),
            'role' => $role,
            'is_active' => true,
        ], $overrides));
    }

    public function test_super_admin_can_access_directory_and_details_with_no_cache_headers(): void
    {
        $admin = $this->superAdmin();
        $target = $this->user(User::ROLE_HOSTEL_WARDEN);

        $index = $this->actingAs($admin)->get(route('portal.super-admin.users'));
        $index->assertStatus(200)->assertSee('User Directory');
        $this->assertStringContainsString('no-store', strtolower((string) $index->headers->get('Cache-Control')));

        $this->actingAs($admin)->get(route('portal.super-admin.users.show', $target))->assertStatus(200);
    }

    public function test_guests_and_other_roles_cannot_access_user_management(): void
    {
        $target = $this->user(User::ROLE_HOSTEL_STUDENT);

        $this->get(route('portal.super-admin.users'))->assertRedirect(route('login'));
        $this->get(route('portal.super-admin.users.show', $target))->assertRedirect(route('login'));
        $this->patch(route('portal.super-admin.users.toggle-status', $target))->assertRedirect(route('login'));

        foreach ([User::ROLE_HOSTEL_ADMIN, User::ROLE_HOSTEL_WARDEN, User::ROLE_HOSTEL_STUDENT] as $role) {
            $actor = $this->user($role);
            $this->flushSession();
            $this->assertSame(403, $this->actingAs($actor)->get(route('portal.super-admin.users'))->status(), "index as {$role}");
            $this->assertSame(403, $this->actingAs($actor)->get(route('portal.super-admin.users.show', $target))->status(), "show as {$role}");
            $this->assertSame(403, $this->actingAs($actor)->patch(route('portal.super-admin.users.toggle-status', $target))->status(), "toggle as {$role}");
        }

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_directory_lists_all_four_roles_with_accurate_counts_and_no_secrets(): void
    {
        $admin = $this->superAdmin();
        $this->user(User::ROLE_HOSTEL_ADMIN, ['name' => 'Alpha HostelAdmin']);
        $warden = $this->user(User::ROLE_HOSTEL_WARDEN, ['name' => 'Beta Warden', 'is_active' => false, 'remember_token' => 'SECRETREMEMBERTOKEN123']);
        $this->user(User::ROLE_HOSTEL_STUDENT, ['name' => 'Gamma Student']);

        $response = $this->actingAs($admin)->get(route('portal.super-admin.users'));
        $response->assertStatus(200)
            ->assertSee('Owner Super Admin')
            ->assertSee('Alpha HostelAdmin')
            ->assertSee('Beta Warden')
            ->assertSee('Gamma Student')
            ->assertSee('Super Admin')
            ->assertSee('Hostel Admin')
            ->assertSee('Hostel Warden')
            ->assertSee('Hostel Student')
            ->assertSee('Protected')
            ->assertDontSee('SECRETREMEMBERTOKEN123')
            ->assertDontSee($warden->password);

        $summary = $response->viewData('summary');
        $this->assertSame(['total' => 4, 'active' => 3, 'inactive' => 1], $summary);
    }

    public function test_search_filters_and_escapes_like_wildcards(): void
    {
        $admin = $this->superAdmin();
        $this->user(User::ROLE_HOSTEL_STUDENT, ['name' => 'Percent 100% Match', 'email' => 'pct@abchostel.example']);
        $this->user(User::ROLE_HOSTEL_STUDENT, ['name' => 'Plain 100X Name', 'email' => 'plain@abchostel.example']);
        $this->user(User::ROLE_HOSTEL_WARDEN, ['name' => 'Under_score Person', 'email' => 'under@abchostel.example']);
        $this->user(User::ROLE_HOSTEL_WARDEN, ['name' => 'UnderXscore Person', 'email' => 'underx@abchostel.example']);

        // Search by name
        $byName = $this->actingAs($admin)->get(route('portal.super-admin.users', ['search' => 'Plain 100X']));
        $this->assertSame(1, $byName->viewData('users')->total());

        // Search by email
        $byEmail = $this->actingAs($admin)->get(route('portal.super-admin.users', ['search' => 'underx@']));
        $this->assertSame(1, $byEmail->viewData('users')->total());

        // Literal % wildcard must only match the name containing a percent sign
        $pct = $this->actingAs($admin)->get(route('portal.super-admin.users', ['search' => '%']));
        $this->assertSame(['Percent 100% Match'], $pct->viewData('users')->pluck('name')->all());

        // Literal _ must not behave as single-char wildcard
        $under = $this->actingAs($admin)->get(route('portal.super-admin.users', ['search' => 'Under_score']));
        $this->assertSame(['Under_score Person'], $under->viewData('users')->pluck('name')->all());
    }

    public function test_role_and_status_filters_and_input_validation(): void
    {
        $admin = $this->superAdmin();
        $this->user(User::ROLE_HOSTEL_ADMIN);
        $this->user(User::ROLE_HOSTEL_WARDEN);
        $this->user(User::ROLE_HOSTEL_WARDEN, ['is_active' => false]);
        $this->user(User::ROLE_HOSTEL_STUDENT);

        $this->assertSame(1, $this->actingAs($admin)->get(route('portal.super-admin.users', ['role' => 'super_admin']))->viewData('users')->total());
        $this->assertSame(1, $this->actingAs($admin)->get(route('portal.super-admin.users', ['role' => 'hostel_admin']))->viewData('users')->total());
        $this->assertSame(2, $this->actingAs($admin)->get(route('portal.super-admin.users', ['role' => 'hostel_warden']))->viewData('users')->total());
        $this->assertSame(1, $this->actingAs($admin)->get(route('portal.super-admin.users', ['role' => 'hostel_student']))->viewData('users')->total());
        $this->assertSame(5, $this->actingAs($admin)->get(route('portal.super-admin.users', ['role' => 'all']))->viewData('users')->total());

        $this->assertSame(1, $this->actingAs($admin)->get(route('portal.super-admin.users', ['status' => 'inactive']))->viewData('users')->total());
        $this->assertSame(4, $this->actingAs($admin)->get(route('portal.super-admin.users', ['status' => 'active']))->viewData('users')->total());
        $this->assertSame(1, $this->actingAs($admin)->get(route('portal.super-admin.users', ['role' => 'hostel_warden', 'status' => 'inactive']))->viewData('users')->total());

        // Invalid filter values are rejected server-side
        $this->actingAs($admin)->get(route('portal.super-admin.users', ['role' => 'root']))->assertSessionHasErrors('role');
        $this->actingAs($admin)->get(route('portal.super-admin.users', ['status' => 'banned']))->assertSessionHasErrors('status');

        // Empty state
        $this->actingAs($admin)->get(route('portal.super-admin.users', ['search' => 'zzz-no-match']))
            ->assertStatus(200)->assertSee('No Matching Users Found');
    }

    public function test_pagination_is_ten_per_page_and_preserves_filters(): void
    {
        $admin = $this->superAdmin();
        User::factory()->count(12)->create(['role' => User::ROLE_HOSTEL_STUDENT, 'is_active' => true]);

        $page1 = $this->actingAs($admin)->get(route('portal.super-admin.users', ['role' => 'hostel_student']));
        $this->assertSame(10, $page1->viewData('users')->count());
        $this->assertSame(12, $page1->viewData('users')->total());
        $page1->assertSee('role=hostel_student', false);

        $page2 = $this->actingAs($admin)->get(route('portal.super-admin.users', ['role' => 'hostel_student', 'page' => 2]));
        $this->assertSame(2, $page2->viewData('users')->count());
    }

    public function test_details_page_is_read_only_and_never_exposes_sensitive_data(): void
    {
        config(['session.driver' => 'database']);
        $admin = $this->superAdmin();
        $target = $this->user(User::ROLE_HOSTEL_STUDENT, [
            'name' => 'Detail Student',
            'remember_token' => 'DETAILREMEMBERTOKEN999',
            'email_verified_at' => now(),
        ]);
        DB::table('password_reset_tokens')->insert(['email' => $target->email, 'token' => 'RESETTOKENVALUE123', 'created_at' => now()]);
        DB::table('sessions')->insert([
            ['id' => 'SESSIONIDENTIFIERAAA111', 'user_id' => $target->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'x', 'payload' => 'p', 'last_activity' => time()],
            ['id' => 'SESSIONIDENTIFIERBBB222', 'user_id' => $target->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'x', 'payload' => 'p', 'last_activity' => time()],
        ]);

        $response = $this->actingAs($admin)->get(route('portal.super-admin.users.show', $target));
        $response->assertStatus(200)
            ->assertSee('Detail Student')
            ->assertSee('Verified on')
            ->assertSee('Hostel Student')
            ->assertDontSee($target->password)
            ->assertDontSee('DETAILREMEMBERTOKEN999')
            ->assertDontSee('RESETTOKENVALUE123')
            ->assertDontSee('SESSIONIDENTIFIERAAA111')
            ->assertDontSee('SESSIONIDENTIFIERBBB222');
        $this->assertSame(2, $response->viewData('sessionCount'));

        // Hostel Admin detail links to the existing Hostel Admin Management edit screen
        $hostelAdmin = $this->user(User::ROLE_HOSTEL_ADMIN);
        $this->actingAs($admin)->get(route('portal.super-admin.users.show', $hostelAdmin))
            ->assertSee(route('portal.super-admin.hostel-admins.edit', $hostelAdmin), false);

        // Unknown user -> 404
        $this->actingAs($admin)->get(route('portal.super-admin.users.show', 99999))->assertStatus(404);
    }

    public function test_super_admin_accounts_are_protected_from_status_changes(): void
    {
        $admin = $this->superAdmin();
        $otherSuper = $this->user(User::ROLE_SUPER_ADMIN, ['email' => 'second.super@abchostel.example']);

        // Self
        $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $admin))->assertStatus(403);
        // Another Super Admin
        $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $otherSuper))->assertStatus(403);

        $this->assertTrue($admin->fresh()->is_active);
        $this->assertTrue($otherSuper->fresh()->is_active);
        $this->assertSame(0, AuditLog::count());

        // UI: no deactivate action for Super Admin rows, detail page shows protection notice
        $this->actingAs($admin)->get(route('portal.super-admin.users'))
            ->assertDontSee(route('portal.super-admin.users.toggle-status', $admin), false)
            ->assertDontSee(route('portal.super-admin.users.toggle-status', $otherSuper), false);
        $this->actingAs($admin)->get(route('portal.super-admin.users.show', $admin))
            ->assertSee('protected and read-only');
    }

    public function test_role_escalation_and_password_tampering_via_status_request_is_ignored(): void
    {
        $admin = $this->superAdmin();
        $warden = $this->user(User::ROLE_HOSTEL_WARDEN);
        $originalHash = $warden->password;

        $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $warden), [
            'role' => User::ROLE_SUPER_ADMIN,
            'password' => 'HackedPass999',
            'is_active' => true,
            'email' => 'hijack@abchostel.example',
        ])->assertRedirect();

        $fresh = $warden->fresh();
        $this->assertSame(User::ROLE_HOSTEL_WARDEN, $fresh->role);
        $this->assertSame($originalHash, $fresh->password);
        $this->assertNotSame('hijack@abchostel.example', $fresh->email);
        $this->assertFalse($fresh->is_active); // toggled exactly once, from active to inactive
    }

    public function test_warden_and_student_deactivation_revokes_sessions_rotates_token_and_audits(): void
    {
        config(['session.driver' => 'database']);
        $admin = $this->superAdmin();

        foreach ([User::ROLE_HOSTEL_WARDEN, User::ROLE_HOSTEL_STUDENT] as $role) {
            $target = $this->user($role, ['remember_token' => 'ORIGINALTOKEN-' . $role]);
            DB::table('sessions')->insert([
                'id' => 'sess-' . $role, 'user_id' => $target->id, 'ip_address' => '127.0.0.1',
                'user_agent' => 'x', 'payload' => 'p', 'last_activity' => time(),
            ]);

            $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $target))
                ->assertRedirect(route('portal.super-admin.users'))
                ->assertSessionHas('status');

            $fresh = $target->fresh();
            $this->assertFalse($fresh->is_active);
            $this->assertNotSame('ORIGINALTOKEN-' . $role, $fresh->remember_token);
            $this->assertDatabaseMissing('sessions', ['id' => 'sess-' . $role]);

            // Inactive account cannot authenticate
            $this->post('/logout');
            $this->postJson('/login', ['email' => $target->email, 'password' => 'UserPass123'])->assertStatus(403);
            $this->assertGuest();

            // Reactivate and verify login works again
            $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $target))->assertRedirect();
            $this->assertTrue($target->fresh()->is_active);
            $this->post('/logout');
            $this->postJson('/login', ['email' => $target->email, 'password' => 'UserPass123'])->assertStatus(200);
            $this->post('/logout');

            // Audit rows use user.* naming with target role in safe metadata
            $deactivated = AuditLog::where('action', 'user.deactivated')->where('entity_id', $target->id)->first();
            $activated = AuditLog::where('action', 'user.activated')->where('entity_id', $target->id)->first();
            $this->assertNotNull($deactivated);
            $this->assertNotNull($activated);
            $this->assertSame($admin->id, $deactivated->actor_id);
            $this->assertSame($role, $deactivated->metadata['target_role']);
            $this->assertFalse($deactivated->metadata['new_is_active']);
            $this->assertTrue($activated->metadata['new_is_active']);
        }

        // No sensitive material in any audit row
        $dump = json_encode(AuditLog::all()->toArray());
        $this->assertStringNotContainsString('ORIGINALTOKEN', $dump);
        $this->assertStringNotContainsString('UserPass123', $dump);
        $this->assertStringNotContainsString('$2y$', $dump);
        $this->assertStringNotContainsString('remember_token', $dump);
    }

    public function test_hostel_admin_status_via_user_management_keeps_hostel_admin_audit_names(): void
    {
        $admin = $this->superAdmin();
        $hostelAdmin = $this->user(User::ROLE_HOSTEL_ADMIN);

        $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $hostelAdmin))->assertRedirect();
        $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $hostelAdmin))->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['action' => 'hostel_admin.deactivated', 'entity_id' => $hostelAdmin->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'hostel_admin.activated', 'entity_id' => $hostelAdmin->id]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.deactivated']);
    }

    public function test_redirect_back_to_details_and_preserved_filters(): void
    {
        $admin = $this->superAdmin();
        $student = $this->user(User::ROLE_HOSTEL_STUDENT);

        $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $student), ['redirect_to' => 'show'])
            ->assertRedirect(route('portal.super-admin.users.show', $student));

        $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $student), [
            'role' => 'hostel_student', 'status' => 'inactive', 'search' => 'abc', 'page' => 1,
        ])->assertRedirect(route('portal.super-admin.users', ['search' => 'abc', 'role' => 'hostel_student', 'status' => 'inactive', 'page' => 1]));

        // Invalid navigation hints are rejected, not blindly redirected
        $this->actingAs($admin)->patch(route('portal.super-admin.users.toggle-status', $student), ['redirect_to' => 'https://evil.example'])
            ->assertSessionHasErrors('redirect_to');
    }

    public function test_hostel_admin_management_still_uses_shared_service_end_to_end(): void
    {
        config(['session.driver' => 'database']);
        $admin = $this->superAdmin();
        $hostelAdmin = $this->user(User::ROLE_HOSTEL_ADMIN, ['remember_token' => 'HA-ORIGINAL']);
        DB::table('sessions')->insert([
            'id' => 'ha-sess', 'user_id' => $hostelAdmin->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'x', 'payload' => 'p', 'last_activity' => time(),
        ]);

        $this->actingAs($admin)->patch(route('portal.super-admin.hostel-admins.toggle-status', $hostelAdmin))
            ->assertRedirect(route('portal.super-admin.hostel-admins'))
            ->assertSessionHas('status');

        $this->assertFalse($hostelAdmin->fresh()->is_active);
        $this->assertNotSame('HA-ORIGINAL', $hostelAdmin->fresh()->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'ha-sess']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'hostel_admin.deactivated', 'entity_id' => $hostelAdmin->id]);

        // Non Hostel Admin targets still 404 on the Hostel Admin route
        $warden = $this->user(User::ROLE_HOSTEL_WARDEN);
        $this->actingAs($admin)->patch(route('portal.super-admin.hostel-admins.toggle-status', $warden))->assertStatus(404);
    }

    public function test_sidebar_and_quick_actions_mark_user_management_available(): void
    {
        $admin = $this->superAdmin();
        $dashboard = $this->actingAs($admin)->get(route('portal.super-admin.dashboard'));
        $dashboard->assertStatus(200);

        $actions = collect($dashboard->viewData('quickActions'))->firstWhere('title', 'User Management');
        $this->assertTrue($actions['available']);
        $this->assertSame('Available', $actions['status']);
    }
}
