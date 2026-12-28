<?php

namespace Tests\Feature;

use App\Console\Commands\ProvisionSuperAdmin;
use App\Models\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class SuperAdminPhase2ATest extends TestCase
{
    use RefreshDatabase;

    public function test_first_super_admin_provisioning_succeeds_and_hashes_password(): void
    {
        $this->artisan('shms:provision-super-admin')
            ->expectsQuestion('Full Name', 'Aarav Menon')
            ->expectsQuestion('Email Address', 'SuperAdmin@ABCHostel.Example')
            ->expectsQuestion('Password (minimum 8 characters with letters and numbers)', 'StrongPass123')
            ->expectsQuestion('Confirm Password', 'StrongPass123')
            ->expectsOutputToContain('Super Admin account provisioned successfully.')
            ->assertExitCode(0);

        $superAdmin = User::query()->where('role', User::ROLE_SUPER_ADMIN)->first();

        $this->assertNotNull($superAdmin);
        $this->assertSame('Aarav Menon', $superAdmin->name);
        $this->assertSame('superadmin@abchostel.example', $superAdmin->email);
        $this->assertTrue($superAdmin->is_active);
        $this->assertNotSame('StrongPass123', $superAdmin->password);
        $this->assertTrue(Hash::check('StrongPass123', $superAdmin->password));
        $this->assertSame(1, User::query()->where('role', User::ROLE_SUPER_ADMIN)->count());
    }

    public function test_provisioning_validates_input_and_rejects_weak_or_mismatched_passwords(): void
    {
        $this->artisan('shms:provision-super-admin')
            ->expectsQuestion('Full Name', 'A')
            ->expectsQuestion('Email Address', 'not-an-email')
            ->expectsQuestion('Password (minimum 8 characters with letters and numbers)', 'weak')
            ->expectsQuestion('Confirm Password', 'different')
            ->assertExitCode(1);

        $this->assertSame(0, User::query()->count());
    }

    public function test_duplicate_super_admin_provisioning_is_prevented_without_overwriting(): void
    {
        $existing = User::factory()->create([
            'name' => 'Original Super Admin',
            'email' => 'original.super@abchostel.example',
            'password' => Hash::make('OriginalPass123'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->artisan('shms:provision-super-admin')
            ->expectsOutputToContain('Super Admin provisioning has already been completed.')
            ->assertExitCode(1);

        $this->assertSame(1, User::query()->where('role', User::ROLE_SUPER_ADMIN)->count());
        $this->assertSame('Original Super Admin', $existing->fresh()->name);
        $this->assertSame('original.super@abchostel.example', $existing->fresh()->email);
        $this->assertTrue(Hash::check('OriginalPass123', $existing->fresh()->password));
    }

    public function test_super_admin_can_access_dashboard_and_module_foundation_routes(): void
    {
        $superAdmin = User::factory()->create([
            'name' => 'Chief System Admin',
            'email' => 'chief@abchostel.example',
            'password' => Hash::make('PortalPass123'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $dashboard = $this->actingAs($superAdmin)->get(route('portal.super-admin.dashboard'));

        $dashboard->assertStatus(200)
            ->assertSee('ABC Student Hostel')
            ->assertSee('Super Admin Overview')
            ->assertSee('Chief System Admin')
            ->assertSee('Hostel Admin Management')
            ->assertSee('User Management')
            ->assertSee('System Configuration')
            ->assertSee('Application Settings')
            ->assertSee('Audit Logs')
            ->assertSee('Backup Management')
            ->assertSee('My Profile')
            ->assertSee('Change Password')
            ->assertSee('Logout')
            ->assertSee('Not Implemented')
            ->assertSee('No Administrative Activity Recorded Yet');

        $cacheControl = strtolower((string) $dashboard->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);

        foreach ([
            'portal.super-admin.hostel-admins',
            'portal.super-admin.users',
            'portal.super-admin.system-configuration',
            'portal.super-admin.application-settings',
            'portal.super-admin.audit-logs',
            'portal.super-admin.backups',
            'portal.super-admin.profile',
        ] as $routeName) {
            $this->actingAs($superAdmin)->get(route($routeName))->assertStatus(200);
        }

        $this->actingAs($superAdmin)
            ->get(route('portal.super-admin.profile'))
            ->assertSee('chief@abchostel.example')
            ->assertSee('super_admin');
    }

    public function test_hostel_admin_warden_and_student_cannot_access_super_admin_routes(): void
    {
        $nonSuperRoles = [
            User::ROLE_HOSTEL_ADMIN,
            User::ROLE_HOSTEL_WARDEN,
            User::ROLE_HOSTEL_STUDENT,
        ];

        $protectedRoutes = [
            'portal.super-admin.dashboard',
            'portal.super-admin.hostel-admins',
            'portal.super-admin.users',
            'portal.super-admin.system-configuration',
            'portal.super-admin.application-settings',
            'portal.super-admin.audit-logs',
            'portal.super-admin.backups',
            'portal.super-admin.profile',
        ];

        foreach ($nonSuperRoles as $role) {
            $user = User::factory()->create([
                'role' => $role,
                'is_active' => true,
            ]);

            foreach ($protectedRoutes as $routeName) {
                $this->actingAs($user)->get(route($routeName))->assertStatus(403);
            }
        }
    }

    public function test_guests_are_redirected_to_login_from_super_admin_routes(): void
    {
        foreach ([
            'portal.super-admin.dashboard',
            'portal.super-admin.hostel-admins',
            'portal.super-admin.users',
            'portal.super-admin.system-configuration',
            'portal.super-admin.application-settings',
            'portal.super-admin.audit-logs',
            'portal.super-admin.backups',
            'portal.super-admin.profile',
        ] as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }
    }

    public function test_inactive_super_admin_account_cannot_access_dashboard(): void
    {
        $inactiveSuperAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => false,
        ]);

        $response = $this->actingAs($inactiveSuperAdmin)
            ->get(route('portal.super-admin.dashboard'));

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_dashboard_metrics_reflect_actual_database_records(): void
    {
        $superAdmin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        // 2 Hostel Admins (1 active, 1 inactive)
        User::factory()->create(['role' => User::ROLE_HOSTEL_ADMIN, 'is_active' => true]);
        User::factory()->create(['role' => User::ROLE_HOSTEL_ADMIN, 'is_active' => false]);

        // 3 Wardens (2 active, 1 inactive)
        User::factory()->count(2)->create(['role' => User::ROLE_HOSTEL_WARDEN, 'is_active' => true]);
        User::factory()->create(['role' => User::ROLE_HOSTEL_WARDEN, 'is_active' => false]);

        // 4 Students (3 active, 1 inactive)
        User::factory()->count(3)->create(['role' => User::ROLE_HOSTEL_STUDENT, 'is_active' => true]);
        User::factory()->create(['role' => User::ROLE_HOSTEL_STUDENT, 'is_active' => false]);

        // Totals: 10 total, 7 active, 3 inactive, 2 hostel_admins, 3 wardens, 4 students
        $response = $this->actingAs($superAdmin)->get(route('portal.super-admin.dashboard'));
        $response->assertStatus(200);

        $metrics = $response->viewData('metrics');

        $this->assertSame(10, $metrics['total_users']);
        $this->assertSame(7, $metrics['active_users']);
        $this->assertSame(3, $metrics['inactive_users']);
        $this->assertSame(1, $metrics['super_admins']);
        $this->assertSame(2, $metrics['hostel_admins']);
        $this->assertSame(3, $metrics['wardens']);
        $this->assertSame(4, $metrics['students']);

        $response->assertSeeText('10')
            ->assertSeeText('7')
            ->assertSeeText('3')
            ->assertSeeText('2')
            ->assertSeeText('4');
    }

    public function test_empty_operational_database_state_renders_cleanly(): void
    {
        // Only the provisioned Super Admin exists (0 Hostel Admins, 0 Wardens, 0 Students)
        $superAdmin = User::factory()->create([
            'name' => 'Initial Admin',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $initialResponse = $this->actingAs($superAdmin)->get(route('portal.super-admin.dashboard'));
        $initialResponse->assertStatus(200)
            ->assertSee('No Hostel Admin, Warden, or Student accounts exist yet.')
            ->assertSee('No Administrative Activity Recorded Yet');

        $initialMetrics = $initialResponse->viewData('metrics');
        $this->assertSame(1, $initialMetrics['total_users']);
        $this->assertSame(0, $initialMetrics['hostel_admins']);
        $this->assertSame(0, $initialMetrics['wardens']);
        $this->assertSame(0, $initialMetrics['students']);
    }

    public function test_zero_user_database_state_renders_empty_state_cleanly(): void
    {
        $transientAdmin = new User([
            'name' => 'Transient Reviewer',
            'email' => 'transient@abchostel.example',
            'password' => Hash::make('TempPass123'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $emptyResponse = $this->actingAs($transientAdmin)->get(route('portal.super-admin.dashboard'));
        $emptyResponse->assertStatus(200)
            ->assertSee('No User Records Found')
            ->assertSee('No user accounts currently exist in the database.');

        $emptyMetrics = $emptyResponse->viewData('metrics');
        $this->assertSame(0, $emptyMetrics['total_users']);
        $this->assertSame(0, $emptyMetrics['active_users']);
        $this->assertSame(0, $emptyMetrics['inactive_users']);
    }

    public function test_concurrent_provisioning_race_after_validation_is_blocked_without_duplicate(): void
    {
        $raceInjected = false;

        DB::listen(function (QueryExecuted $query) use (&$raceInjected): void {
            if ($raceInjected) {
                return;
            }

            // Inject a concurrent Super Admin right after the Validator unique-email check
            // executes, before the serialized transaction runs.
            if (str_contains($query->sql, 'count(*) as aggregate') && str_contains($query->sql, '"users"')) {
                $raceInjected = true;

                User::factory()->create([
                    'name' => 'First Concurrent Super Admin',
                    'email' => 'first.concurrent@abchostel.example',
                    'password' => Hash::make('FirstPass123'),
                    'role' => User::ROLE_SUPER_ADMIN,
                    'is_active' => true,
                ]);
            }
        });

        $this->artisan('shms:provision-super-admin')
            ->expectsQuestion('Full Name', 'Second Concurrent Admin')
            ->expectsQuestion('Email Address', 'second.concurrent@abchostel.example')
            ->expectsQuestion('Password (minimum 8 characters with letters and numbers)', 'SecondPass123')
            ->expectsQuestion('Confirm Password', 'SecondPass123')
            ->expectsOutputToContain('Super Admin provisioning has already been completed.')
            ->assertExitCode(1);

        $this->assertTrue($raceInjected);
        $this->assertSame(1, User::query()->where('role', User::ROLE_SUPER_ADMIN)->count());
        $this->assertDatabaseMissing('users', ['email' => 'second.concurrent@abchostel.example']);
    }

    public function test_mysql_and_mariadb_advisory_lock_acquires_and_releases_even_on_exception(): void
    {
        foreach (['mysql', 'mariadb'] as $driver) {
            $connection = Mockery::mock(ConnectionInterface::class);
            $connection->shouldReceive('getDriverName')->once()->andReturn($driver);
            $connection->shouldReceive('getDatabaseName')->once()->andReturn('shms_hostel');

            $expectedLockName = 'shms_sa_provision_' . substr(sha1('shms_hostel'), 0, 16);

            $connection->shouldReceive('selectOne')
                ->once()
                ->with('SELECT GET_LOCK(?, ?) AS lock_acquired', [$expectedLockName, 5])
                ->andReturn((object) ['lock_acquired' => 1]);

            $connection->shouldReceive('selectOne')
                ->once()
                ->with('SELECT RELEASE_LOCK(?) AS lock_released', [$expectedLockName])
                ->andReturn((object) ['lock_released' => 1]);

            $command = new class($connection) extends ProvisionSuperAdmin {
                public function __construct(private ConnectionInterface $mockedConnection)
                {
                    parent::__construct();
                }

                protected function provisioningConnection(): ConnectionInterface
                {
                    return $this->mockedConnection;
                }

                public function runLock(callable $callback): mixed
                {
                    return $this->withProvisioningLock($callback);
                }
            };

            $result = $command->runLock(fn () => 'provisioned');
            $this->assertSame('provisioned', $result);

            // Verify RELEASE_LOCK still runs if the inner callback throws
            $throwingConnection = Mockery::mock(ConnectionInterface::class);
            $throwingConnection->shouldReceive('getDriverName')->once()->andReturn($driver);
            $throwingConnection->shouldReceive('getDatabaseName')->once()->andReturn('shms_hostel');
            $throwingConnection->shouldReceive('selectOne')
                ->once()
                ->with('SELECT GET_LOCK(?, ?) AS lock_acquired', [$expectedLockName, 5])
                ->andReturn((object) ['lock_acquired' => 1]);
            $throwingConnection->shouldReceive('selectOne')
                ->once()
                ->with('SELECT RELEASE_LOCK(?) AS lock_released', [$expectedLockName])
                ->andReturn((object) ['lock_released' => 1]);

            $throwingCommand = new class($throwingConnection) extends ProvisionSuperAdmin {
                public function __construct(private ConnectionInterface $mockedConnection)
                {
                    parent::__construct();
                }

                protected function provisioningConnection(): ConnectionInterface
                {
                    return $this->mockedConnection;
                }

                public function runLock(callable $callback): mixed
                {
                    return $this->withProvisioningLock($callback);
                }
            };

            try {
                $throwingCommand->runLock(function (): void {
                    throw new RuntimeException('Simulated transaction failure');
                });
                $this->fail('Expected RuntimeException was not thrown.');
            } catch (RuntimeException $e) {
                $this->assertSame('Simulated transaction failure', $e->getMessage());
            }
        }
    }

    public function test_mysql_advisory_lock_timeout_blocks_concurrent_attempt_cleanly(): void
    {
        $connection = Mockery::mock(ConnectionInterface::class);
        $connection->shouldReceive('getDriverName')->once()->andReturn('mariadb');
        $connection->shouldReceive('getDatabaseName')->once()->andReturn('shms_hostel');

        $expectedLockName = 'shms_sa_provision_' . substr(sha1('shms_hostel'), 0, 16);

        $connection->shouldReceive('selectOne')
            ->once()
            ->with('SELECT GET_LOCK(?, ?) AS lock_acquired', [$expectedLockName, 5])
            ->andReturn((object) ['lock_acquired' => 0]);

        $connection->shouldNotReceive('selectOne')
            ->with('SELECT RELEASE_LOCK(?) AS lock_released', Mockery::any());

        $command = new class($connection) extends ProvisionSuperAdmin {
            public function __construct(private ConnectionInterface $mockedConnection)
            {
                parent::__construct();
            }

            protected function provisioningConnection(): ConnectionInterface
            {
                return $this->mockedConnection;
            }

            public function runLock(callable $callback): mixed
            {
                return $this->withProvisioningLock($callback);
            }
        };

        $callbackExecuted = false;

        try {
            $command->runLock(function () use (&$callbackExecuted): void {
                $callbackExecuted = true;
            });
            $this->fail('Expected lock timeout RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Another Super Admin provisioning process is currently in progress', $e->getMessage());
        }

        $this->assertFalse($callbackExecuted);
    }
}
