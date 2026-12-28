<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HostelAdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Primary Super Admin',
            'email' => 'superadmin@abchostel.example',
            'password' => Hash::make('SuperPass123'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ], $overrides));
    }

    public function test_super_admin_can_access_hostel_admin_listing_with_empty_state_and_no_cache(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)
            ->get(route('portal.super-admin.hostel-admins'));

        $response->assertStatus(200)
            ->assertSee('Hostel Admin Management')
            ->assertSee('No Hostel Admin Accounts Created Yet')
            ->assertSee('Create Hostel Admin');

        $cacheControl = strtolower((string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
    }

    public function test_guests_and_non_super_admin_roles_cannot_access_hostel_admin_management_routes(): void
    {
        $hostelAdmin = User::factory()->create([
            'role' => User::ROLE_HOSTEL_ADMIN,
            'is_active' => true,
        ]);
        $warden = User::factory()->create([
            'role' => User::ROLE_HOSTEL_WARDEN,
            'is_active' => true,
        ]);
        $student = User::factory()->create([
            'role' => User::ROLE_HOSTEL_STUDENT,
            'is_active' => true,
        ]);

        // Guests redirect to login
        $this->get(route('portal.super-admin.hostel-admins'))->assertRedirect(route('login'));
        $this->get(route('portal.super-admin.hostel-admins.create'))->assertRedirect(route('login'));
        $this->post(route('portal.super-admin.hostel-admins.store'), [])->assertRedirect(route('login'));
        $this->get(route('portal.super-admin.hostel-admins.edit', $hostelAdmin))->assertRedirect(route('login'));
        $this->put(route('portal.super-admin.hostel-admins.update', $hostelAdmin), [])->assertRedirect(route('login'));
        $this->patch(route('portal.super-admin.hostel-admins.toggle-status', $hostelAdmin))->assertRedirect(route('login'));

        // Non-Super Admin roles receive 403
        foreach ([$hostelAdmin, $warden, $student] as $actor) {
            $this->actingAs($actor)->get(route('portal.super-admin.hostel-admins'))->assertStatus(403);
            $this->actingAs($actor)->get(route('portal.super-admin.hostel-admins.create'))->assertStatus(403);
            $this->actingAs($actor)->post(route('portal.super-admin.hostel-admins.store'), [
                'name' => 'Unauthorized Create',
                'email' => 'unauth@abchostel.example',
                'password' => 'Pass12345',
                'password_confirmation' => 'Pass12345',
            ])->assertStatus(403);
            $this->actingAs($actor)->get(route('portal.super-admin.hostel-admins.edit', $hostelAdmin))->assertStatus(403);
            $this->actingAs($actor)->put(route('portal.super-admin.hostel-admins.update', $hostelAdmin), [
                'name' => 'Tampered',
                'email' => $hostelAdmin->email,
            ])->assertStatus(403);
            $this->actingAs($actor)->patch(route('portal.super-admin.hostel-admins.toggle-status', $hostelAdmin))->assertStatus(403);
        }
    }

    public function test_super_admin_can_create_hostel_admin_with_locked_role_audit_log_and_login(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $response = $this->actingAs($superAdmin)
            ->post(route('portal.super-admin.hostel-admins.store'), [
                'name' => '  Priya Nair  ',
                'email' => 'Priya.Admin@ABCHostel.Example',
                'password' => 'AdminPass123',
                'password_confirmation' => 'AdminPass123',
                // Tampered fields must be ignored
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => false,
            ]);

        $response->assertRedirect(route('portal.super-admin.hostel-admins'))
            ->assertSessionHas('status');

        $created = User::query()->where('email', 'priya.admin@abchostel.example')->first();
        $this->assertNotNull($created);
        $this->assertSame('Priya Nair', $created->name);
        $this->assertSame(User::ROLE_HOSTEL_ADMIN, $created->role);
        $this->assertTrue($created->is_active);
        $this->assertNotSame('AdminPass123', $created->password);
        $this->assertTrue(Hash::check('AdminPass123', $created->password));

        // Audit log persisted without credentials
        $audit = AuditLog::query()
            ->where('action', 'hostel_admin.created')
            ->where('entity_id', $created->id)
            ->first();
        $this->assertNotNull($audit);
        $this->assertSame($superAdmin->id, $audit->actor_id);
        $this->assertSame('user', $audit->entity_type);
        $this->assertStringNotContainsString('AdminPass123', json_encode($audit->toArray()));

        // Newly created Hostel Admin can sign in to their portal
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'priya.admin@abchostel.example',
            'password' => 'AdminPass123',
            'selected_role' => User::ROLE_HOSTEL_ADMIN,
        ])->assertRedirect(route('portal.hostel-admin.dashboard'));

        $this->assertAuthenticatedAs($created);
    }

    public function test_creation_rejects_duplicate_email_and_invalid_inputs(): void
    {
        $superAdmin = $this->createSuperAdmin();
        User::factory()->create([
            'email' => 'existing@abchostel.example',
            'role' => User::ROLE_HOSTEL_ADMIN,
        ]);

        // Duplicate email (case-insensitive)
        $this->actingAs($superAdmin)
            ->from(route('portal.super-admin.hostel-admins.create'))
            ->post(route('portal.super-admin.hostel-admins.store'), [
                'name' => 'Duplicate Admin',
                'email' => 'EXISTING@abchostel.example',
                'password' => 'ValidPass123',
                'password_confirmation' => 'ValidPass123',
            ])
            ->assertRedirect(route('portal.super-admin.hostel-admins.create'))
            ->assertSessionHasErrors('email');

        // Weak password, mismatched confirmation, invalid email, short name
        $this->actingAs($superAdmin)
            ->from(route('portal.super-admin.hostel-admins.create'))
            ->post(route('portal.super-admin.hostel-admins.store'), [
                'name' => 'A',
                'email' => 'invalid-email',
                'password' => 'onlyletters',
                'password_confirmation' => 'mismatch1',
            ])
            ->assertRedirect(route('portal.super-admin.hostel-admins.create'))
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertSame(1, User::query()->where('role', User::ROLE_HOSTEL_ADMIN)->count());
    }

    public function test_listing_filters_by_role_search_status_and_paginates(): void
    {
        $superAdmin = $this->createSuperAdmin(['name' => 'Hidden Super Admin']);
        User::factory()->create(['name' => 'Hidden Warden', 'role' => User::ROLE_HOSTEL_WARDEN]);
        User::factory()->create(['name' => 'Hidden Student', 'role' => User::ROLE_HOSTEL_STUDENT]);

        for ($i = 1; $i <= 11; $i++) {
            User::factory()->create([
                'name' => sprintf('Admin User %02d', $i),
                'email' => sprintf('admin%02d@abchostel.example', $i),
                'role' => User::ROLE_HOSTEL_ADMIN,
                'is_active' => $i <= 9,
            ]);
        }

        // Page 1 shows 10 items, excludes other roles
        $page1 = $this->actingAs($superAdmin)->get(route('portal.super-admin.hostel-admins'));
        $page1->assertStatus(200)
            ->assertDontSee('Hidden Warden')
            ->assertDontSee('Hidden Student');
        $paginator = $page1->viewData('hostelAdmins');
        $this->assertSame(10, $paginator->count());
        $this->assertSame(11, $paginator->total());
        $this->assertNotContains($superAdmin->id, $paginator->pluck('id')->all());
        $this->assertSame([User::ROLE_HOSTEL_ADMIN], $paginator->pluck('role')->unique()->values()->all());

        // Page 2 shows remaining 1 item
        $page2 = $this->actingAs($superAdmin)->get(route('portal.super-admin.hostel-admins', ['page' => 2]));
        $page2->assertStatus(200);
        $this->assertSame(1, $page2->viewData('hostelAdmins')->count());

        // Search by name/email
        $search = $this->actingAs($superAdmin)->get(route('portal.super-admin.hostel-admins', ['search' => 'admin11@']));
        $search->assertStatus(200)
            ->assertSee('Admin User 11')
            ->assertDontSee('Admin User 01');

        // Filter inactive accounts (2 inactive: 10 and 11)
        $inactive = $this->actingAs($superAdmin)->get(route('portal.super-admin.hostel-admins', ['status' => 'inactive']));
        $inactive->assertStatus(200)
            ->assertSee('Admin User 10')
            ->assertSee('Admin User 11')
            ->assertDontSee('Admin User 01');
        $this->assertSame(2, $inactive->viewData('hostelAdmins')->total());

        // Filter active accounts (9 active)
        $active = $this->actingAs($superAdmin)->get(route('portal.super-admin.hostel-admins', ['status' => 'active']));
        $active->assertStatus(200)
            ->assertSee('Admin User 01')
            ->assertDontSee('Admin User 11');
        $this->assertSame(9, $active->viewData('hostelAdmins')->total());
    }

    public function test_super_admin_can_edit_hostel_admin_without_role_escalation_or_password_exposure(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $otherUser = User::factory()->create([
            'email' => 'taken@abchostel.example',
            'role' => User::ROLE_HOSTEL_WARDEN,
        ]);
        $hostelAdmin = User::factory()->create([
            'name' => 'Initial Admin Name',
            'email' => 'ha@abchostel.example',
            'password' => Hash::make('SecretPass123'),
            'role' => User::ROLE_HOSTEL_ADMIN,
            'is_active' => true,
        ]);

        $editPage = $this->actingAs($superAdmin)
            ->get(route('portal.super-admin.hostel-admins.edit', $hostelAdmin));

        $editPage->assertStatus(200)
            ->assertSee('Initial Admin Name')
            ->assertDontSee($hostelAdmin->password);

        // Cannot steal another user's email
        $this->actingAs($superAdmin)
            ->from(route('portal.super-admin.hostel-admins.edit', $hostelAdmin))
            ->put(route('portal.super-admin.hostel-admins.update', $hostelAdmin), [
                'name' => 'Updated Name',
                'email' => $otherUser->email,
            ])
            ->assertRedirect(route('portal.super-admin.hostel-admins.edit', $hostelAdmin))
            ->assertSessionHasErrors('email');

        // Valid update ignores tampered role/is_active/password fields
        $originalPassword = $hostelAdmin->password;
        $this->actingAs($superAdmin)
            ->put(route('portal.super-admin.hostel-admins.update', $hostelAdmin), [
                'name' => 'Updated Hostel Admin',
                'email' => 'UPDATED.HA@abchostel.example',
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => false,
                'password' => 'HackedPass999',
            ])
            ->assertRedirect(route('portal.super-admin.hostel-admins.edit', $hostelAdmin))
            ->assertSessionHas('status');

        $fresh = $hostelAdmin->fresh();
        $this->assertSame('Updated Hostel Admin', $fresh->name);
        $this->assertSame('updated.ha@abchostel.example', $fresh->email);
        $this->assertSame(User::ROLE_HOSTEL_ADMIN, $fresh->role);
        $this->assertTrue($fresh->is_active);
        $this->assertSame($originalPassword, $fresh->password);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superAdmin->id,
            'action' => 'hostel_admin.updated',
            'entity_type' => 'user',
            'entity_id' => $hostelAdmin->id,
        ]);
    }

    public function test_activation_and_deactivation_enforce_database_session_revocation_and_login_block(): void
    {
        config(['session.driver' => 'database']);

        $superAdmin = $this->createSuperAdmin();
        $hostelAdmin = User::factory()->create([
            'name' => 'Toggle Target',
            'email' => 'toggle@abchostel.example',
            'password' => Hash::make('AdminPass123'),
            'role' => User::ROLE_HOSTEL_ADMIN,
            'is_active' => true,
            'remember_token' => 'initial-remember-token',
        ]);

        // Seed an active DB session for the Hostel Admin
        DB::table('sessions')->insert([
            'id' => 'hostel-admin-active-session',
            'user_id' => $hostelAdmin->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'TestBrowser',
            'payload' => base64_encode(serialize([])),
            'last_activity' => time(),
        ]);

        // Deactivate Hostel Admin
        $this->actingAs($superAdmin)
            ->patch(route('portal.super-admin.hostel-admins.toggle-status', $hostelAdmin))
            ->assertRedirect(route('portal.super-admin.hostel-admins'))
            ->assertSessionHas('status');

        $deactivated = $hostelAdmin->fresh();
        $this->assertFalse($deactivated->is_active);
        $this->assertNotSame('initial-remember-token', $deactivated->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'hostel-admin-active-session']);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superAdmin->id,
            'action' => 'hostel_admin.deactivated',
            'entity_id' => $hostelAdmin->id,
        ]);

        // Inactive Hostel Admin cannot log in
        $this->post('/logout');
        $this->postJson('/login', [
            'email' => $hostelAdmin->email,
            'password' => 'AdminPass123',
        ])->assertStatus(403);
        $this->assertGuest();

        // Reactivate Hostel Admin
        $this->actingAs($superAdmin)
            ->patch(route('portal.super-admin.hostel-admins.toggle-status', $hostelAdmin))
            ->assertRedirect(route('portal.super-admin.hostel-admins'))
            ->assertSessionHas('status');

        $this->assertTrue($hostelAdmin->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $superAdmin->id,
            'action' => 'hostel_admin.activated',
            'entity_id' => $hostelAdmin->id,
        ]);

        // Reactivated Hostel Admin can log in again
        $this->post('/logout');
        $this->post('/login', [
            'email' => $hostelAdmin->email,
            'password' => 'AdminPass123',
        ])->assertRedirect(route('portal.hostel-admin.dashboard'));
        $this->assertAuthenticatedAs($hostelAdmin);
    }

    public function test_super_admin_and_other_roles_cannot_be_targeted_via_hostel_admin_routes(): void
    {
        $superAdmin = $this->createSuperAdmin();
        $warden = User::factory()->create(['role' => User::ROLE_HOSTEL_WARDEN, 'is_active' => true]);
        $student = User::factory()->create(['role' => User::ROLE_HOSTEL_STUDENT, 'is_active' => true]);

        foreach ([$superAdmin, $warden, $student] as $protectedTarget) {
            $this->actingAs($superAdmin)
                ->get(route('portal.super-admin.hostel-admins.edit', $protectedTarget))
                ->assertStatus(404);

            $this->actingAs($superAdmin)
                ->put(route('portal.super-admin.hostel-admins.update', $protectedTarget), [
                    'name' => 'Tampered Name',
                    'email' => $protectedTarget->email,
                ])
                ->assertStatus(404);

            $this->actingAs($superAdmin)
                ->patch(route('portal.super-admin.hostel-admins.toggle-status', $protectedTarget))
                ->assertStatus(404);
        }

        $this->assertTrue($superAdmin->fresh()->is_active);
        $this->assertSame('Primary Super Admin', $superAdmin->fresh()->name);
    }

    public function test_audit_logger_redacts_sensitive_keys(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $log = app(AuditLogger::class)->record(
            action: 'hostel_admin.created',
            entityType: 'user',
            entityId: 99,
            summary: 'Sanitization test',
            metadata: [
                'role' => User::ROLE_HOSTEL_ADMIN,
                'password' => 'PlaintextShouldNotSave',
                'token' => 'SecretToken',
            ],
            actor: $superAdmin,
        );

        $this->assertArrayNotHasKey('password', $log->metadata ?? []);
        $this->assertArrayNotHasKey('token', $log->metadata ?? []);
        $this->assertSame(User::ROLE_HOSTEL_ADMIN, $log->metadata['role'] ?? null);
    }
}
