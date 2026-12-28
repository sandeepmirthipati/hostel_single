<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreHostelAdminRequest;
use App\Http\Requests\Portal\UpdateHostelAdminRequest;
use App\Models\User;
use App\Services\AccountStatusService;
use App\Services\AuditLogger;
use App\Services\SystemConfigurationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class HostelAdminManagementController extends Controller
{

    public function index(Request $request, SystemConfigurationService $settings): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'in:all,active,inactive'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $status = (string) ($validated['status'] ?? 'all');

        $query = User::query()
            ->where('role', User::ROLE_HOSTEL_ADMIN);

        if ($search !== '') {
            $escaped = addcslashes($search, '\\%_');
            $pattern = "%{$escaped}%";
            $query->where(function ($subQuery) use ($pattern): void {
                $subQuery->where('name', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern);
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $hostelAdmins = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($settings->adminPerPage())
            ->withQueryString();

        $summary = $this->hostelAdminSummary();

        return view('portal.super-admin.hostel-admins.index', [
            'user' => $request->user(),
            'hostelAdmins' => $hostelAdmins,
            'search' => $search,
            'status' => $status,
            'summary' => $summary,
        ]);
    }

    public function create(Request $request): View
    {
        return view('portal.super-admin.hostel-admins.create', [
            'user' => $request->user(),
        ]);
    }

    public function store(StoreHostelAdminRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $validated = $request->validated();

        $created = DB::transaction(function () use ($validated, $request, $auditLogger): User {
            $hostelAdmin = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => User::ROLE_HOSTEL_ADMIN,
                'is_active' => true,
            ]);

            $auditLogger->record(
                action: 'hostel_admin.created',
                entityType: 'user',
                entityId: $hostelAdmin->id,
                summary: "Created Hostel Admin account ({$hostelAdmin->email})",
                metadata: [
                    'role' => User::ROLE_HOSTEL_ADMIN,
                    'is_active' => true,
                ],
                actor: $request->user(),
                request: $request,
            );

            return $hostelAdmin;
        });

        return redirect()
            ->route('portal.super-admin.hostel-admins')
            ->with('status', "Hostel Admin account for {$created->name} ({$created->email}) has been created.");
    }

    public function edit(Request $request, User $hostelAdmin): View
    {
        $this->ensureTargetIsHostelAdmin($hostelAdmin);

        return view('portal.super-admin.hostel-admins.edit', [
            'user' => $request->user(),
            'hostelAdmin' => $hostelAdmin,
        ]);
    }

    public function update(UpdateHostelAdminRequest $request, User $hostelAdmin, AuditLogger $auditLogger): RedirectResponse
    {
        $this->ensureTargetIsHostelAdmin($hostelAdmin);

        $validated = $request->validated();
        $changedFields = [];

        if ($hostelAdmin->name !== $validated['name']) {
            $changedFields[] = 'name';
        }
        if ($hostelAdmin->email !== $validated['email']) {
            $changedFields[] = 'email';
        }

        if ($changedFields !== []) {
            DB::transaction(function () use ($hostelAdmin, $validated, $changedFields, $request, $auditLogger): void {
                $hostelAdmin->forceFill([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                ])->save();

                $auditLogger->record(
                    action: 'hostel_admin.updated',
                    entityType: 'user',
                    entityId: $hostelAdmin->id,
                    summary: "Updated Hostel Admin profile ({$hostelAdmin->email})",
                    metadata: [
                        'changed_fields' => $changedFields,
                    ],
                    actor: $request->user(),
                    request: $request,
                );
            });
        }

        return redirect()
            ->route('portal.super-admin.hostel-admins.edit', $hostelAdmin)
            ->with('status', $changedFields !== []
                ? 'Hostel Admin profile details updated successfully.'
                : 'No profile changes were detected.');
    }

    public function toggleStatus(Request $request, User $hostelAdmin, AccountStatusService $statusService): RedirectResponse
    {
        $this->ensureTargetIsHostelAdmin($hostelAdmin);

        // Shared service: transaction, session revocation, token rotation and audit logging.
        $newStatus = $statusService->toggle($hostelAdmin, $request->user(), $request);

        $message = $newStatus
            ? "Hostel Admin account ({$hostelAdmin->email}) has been activated."
            : "Hostel Admin account ({$hostelAdmin->email}) has been deactivated and active sessions have been revoked.";

        $redirectTo = $request->input('redirect_to') === 'edit'
            ? route('portal.super-admin.hostel-admins.edit', $hostelAdmin)
            : route('portal.super-admin.hostel-admins', $request->only(['search', 'status', 'page']));

        return redirect()->to($redirectTo)->with('status', $message);
    }

    private function ensureTargetIsHostelAdmin(User $target): void
    {
        if ($target->role !== User::ROLE_HOSTEL_ADMIN) {
            abort(404);
        }
    }

    /**
     * @return array{total: int, active: int, inactive: int}
     */
    private function hostelAdminSummary(): array
    {
        $rows = User::query()
            ->where('role', User::ROLE_HOSTEL_ADMIN)
            ->select('is_active')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('is_active')
            ->get();

        $active = 0;
        $inactive = 0;

        foreach ($rows as $row) {
            if ((bool) $row->is_active) {
                $active += (int) $row->aggregate;
            } else {
                $inactive += (int) $row->aggregate;
            }
        }

        return [
            'total' => $active + $inactive,
            'active' => $active,
            'inactive' => $inactive,
        ];
    }
}
