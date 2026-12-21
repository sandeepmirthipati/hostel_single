<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $roleMeta = match ($user->role) {
            User::ROLE_SUPER_ADMIN => [
                'title' => 'Super Admin Portal',
                'badge' => 'Super Admin',
                'summary' => 'System administration, role governance, and master configuration modules are scheduled for Phase 2.',
                'icon' => 'bi-shield-lock',
            ],
            User::ROLE_HOSTEL_ADMIN => [
                'title' => 'Hostel Admin Portal',
                'badge' => 'Hostel Admin',
                'summary' => 'Admissions, room allocation, fee ledgers, and staff operations modules are scheduled for Phase 2.',
                'icon' => 'bi-building-gear',
            ],
            User::ROLE_HOSTEL_WARDEN => [
                'title' => 'Hostel Warden Portal',
                'badge' => 'Hostel Warden',
                'summary' => 'Attendance tracking, leave approvals, mess coordination, and notice workflows are scheduled for Phase 2.',
                'icon' => 'bi-person-badge',
            ],
            default => [
                'title' => 'Hostel Student Portal',
                'badge' => 'Hostel Student',
                'summary' => 'Personal room profile, fee receipts, dining schedule, and leave request workflows are scheduled for Phase 2.',
                'icon' => 'bi-mortarboard',
            ],
        };

        return view('portal.dashboard-placeholder', [
            'user' => $user,
            'roleMeta' => $roleMeta,
        ]);
    }
}
