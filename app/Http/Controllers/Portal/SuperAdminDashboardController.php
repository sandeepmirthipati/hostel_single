<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogQueryService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class SuperAdminDashboardController extends Controller
{
    public function index(Request $request, AuditLogQueryService $auditLogQuery): View
    {
        $metrics = $this->buildUserMetrics();

        return view('portal.super-admin.dashboard', [
            'user' => $request->user(),
            'metrics' => $metrics,
            'recentActivities' => $auditLogQuery->recentActivities(5),
            'quickActions' => $this->quickActions(),
        ]);
    }

    public function backups(Request $request): View
    {
        return view('portal.super-admin.module-placeholder', [
            'user' => $request->user(),
            'pageTitle' => 'Backup Management',
            'breadcrumb' => 'Backup Management',
            'statusBadge' => 'Planned — Future Phase',
            'icon' => 'bi-database-check',
            'summary' => 'Automated MySQL backup scheduling, verification, and download workflows are planned for a future administrative phase.',
            'currentRecordCount' => null,
            'currentRecordLabel' => null,
            'plannedCapabilities' => [
                'Create on-demand verified snapshots of the shms_hostel MySQL database.',
                'Schedule automated daily or weekly backups with retention policies.',
                'Inspect backup checksums and storage health status.',
            ],
        ]);
    }

    public function profile(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('portal.super-admin.profile', [
            'user' => $user,
        ]);
    }

    /**
     * Compute real user and role counts from the users table in a single portable query.
     *
     * @return array{
     *     total_users: int,
     *     active_users: int,
     *     inactive_users: int,
     *     super_admins: int,
     *     hostel_admins: int,
     *     wardens: int,
     *     students: int,
     *     operational_users: int,
     *     role_breakdown: array<int, array{key: string, label: string, total: int, active: int, inactive: int, icon: string}>
     * }
     */
    private function buildUserMetrics(): array
    {
        /** @var Collection<int, object> $grouped */
        $grouped = User::query()
            ->select('role', 'is_active')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('role', 'is_active')
            ->get();

        $totalUsers = 0;
        $activeUsers = 0;
        $inactiveUsers = 0;
        $byRole = [
            User::ROLE_SUPER_ADMIN => ['total' => 0, 'active' => 0, 'inactive' => 0],
            User::ROLE_HOSTEL_ADMIN => ['total' => 0, 'active' => 0, 'inactive' => 0],
            User::ROLE_HOSTEL_WARDEN => ['total' => 0, 'active' => 0, 'inactive' => 0],
            User::ROLE_HOSTEL_STUDENT => ['total' => 0, 'active' => 0, 'inactive' => 0],
        ];

        foreach ($grouped as $row) {
            $count = (int) $row->aggregate;
            $isActive = (bool) $row->is_active;
            $role = (string) $row->role;

            $totalUsers += $count;
            if ($isActive) {
                $activeUsers += $count;
            } else {
                $inactiveUsers += $count;
            }

            if (array_key_exists($role, $byRole)) {
                $byRole[$role]['total'] += $count;
                if ($isActive) {
                    $byRole[$role]['active'] += $count;
                } else {
                    $byRole[$role]['inactive'] += $count;
                }
            }
        }

        $roleMeta = [
            User::ROLE_SUPER_ADMIN => ['label' => 'Super Admin', 'icon' => 'bi-shield-lock'],
            User::ROLE_HOSTEL_ADMIN => ['label' => 'Hostel Admin', 'icon' => 'bi-building-gear'],
            User::ROLE_HOSTEL_WARDEN => ['label' => 'Hostel Warden', 'icon' => 'bi-person-badge'],
            User::ROLE_HOSTEL_STUDENT => ['label' => 'Hostel Student', 'icon' => 'bi-mortarboard'],
        ];

        $roleBreakdown = [];
        foreach ($roleMeta as $roleKey => $meta) {
            $roleBreakdown[] = [
                'key' => $roleKey,
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'total' => $byRole[$roleKey]['total'],
                'active' => $byRole[$roleKey]['active'],
                'inactive' => $byRole[$roleKey]['inactive'],
            ];
        }

        $hostelAdmins = $byRole[User::ROLE_HOSTEL_ADMIN]['total'];
        $wardens = $byRole[User::ROLE_HOSTEL_WARDEN]['total'];
        $students = $byRole[User::ROLE_HOSTEL_STUDENT]['total'];

        return [
            'total_users' => $totalUsers,
            'active_users' => $activeUsers,
            'inactive_users' => $inactiveUsers,
            'super_admins' => $byRole[User::ROLE_SUPER_ADMIN]['total'],
            'hostel_admins' => $hostelAdmins,
            'wardens' => $wardens,
            'students' => $students,
            'operational_users' => $hostelAdmins + $wardens + $students,
            'role_breakdown' => $roleBreakdown,
        ];
    }

    /**
     * @return array<int, array{title: string, description: string, route: string, icon: string, status: string, available: bool}>
     */
    private function quickActions(): array
    {
        return [
            [
                'title' => 'My Profile',
                'description' => 'Review your Super Admin account details and status.',
                'route' => route('portal.super-admin.profile'),
                'icon' => 'bi-person-vcard',
                'status' => 'Available',
                'available' => true,
            ],
            [
                'title' => 'Change Password',
                'description' => 'Rotate your password and sign out other devices.',
                'route' => route('password.change'),
                'icon' => 'bi-key',
                'status' => 'Available',
                'available' => true,
            ],
            [
                'title' => 'Hostel Admin Management',
                'description' => 'Create, update, and activate/deactivate Hostel Admin accounts.',
                'route' => route('portal.super-admin.hostel-admins'),
                'icon' => 'bi-building-gear',
                'status' => 'Available',
                'available' => true,
            ],
            [
                'title' => 'User Management',
                'description' => 'Search the directory, view details and activate/deactivate accounts.',
                'route' => route('portal.super-admin.users'),
                'icon' => 'bi-people',
                'status' => 'Available',
                'available' => true,
            ],
            [
                'title' => 'System Configuration',
                'description' => 'Configure operational defaults, security policies and inspect diagnostics.',
                'route' => route('portal.super-admin.system-configuration'),
                'icon' => 'bi-sliders',
                'status' => 'Available',
                'available' => true,
            ],
            [
                'title' => 'Application Settings',
                'description' => 'Manage public homepage visibility, enquiry intake, banners and notification preferences.',
                'route' => route('portal.super-admin.application-settings'),
                'icon' => 'bi-gear',
                'status' => 'Available',
                'available' => true,
            ],
            [
                'title' => 'Audit Logs',
                'description' => 'Inspect read-only administrative and configuration audit entries.',
                'route' => route('portal.super-admin.audit-logs'),
                'icon' => 'bi-journal-text',
                'status' => 'Available',
                'available' => true,
            ],
        ];
    }
}
