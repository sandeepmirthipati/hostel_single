<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountStatusService;
use App\Services\SystemConfigurationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request, SystemConfigurationService $settings): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::in(array_merge(['all'], User::ROLES))],
            'status' => ['nullable', 'string', 'in:all,active,inactive'],
        ]);

        $search = trim((string) ($validated['search'] ?? ''));
        $role = (string) ($validated['role'] ?? 'all');
        $status = (string) ($validated['status'] ?? 'all');

        $query = User::query()->select([
            'id', 'name', 'email', 'role', 'is_active', 'email_verified_at', 'created_at', 'updated_at',
        ]);

        if ($search !== '') {
            // Portable LIKE escaping (MySQL/MariaDB and SQLite) using an explicit ESCAPE character.
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $pattern = "%{$escaped}%";
            $query->where(function ($sub) use ($pattern): void {
                $sub->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if ($role !== 'all') {
            $query->where('role', $role);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $users = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($settings->adminPerPage())
            ->withQueryString();

        return view('portal.super-admin.users.index', [
            'user' => $request->user(),
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'summary' => $this->summary(),
        ]);
    }

    public function show(Request $request, User $targetUser): View
    {
        $sessionCount = null;
        if (config('session.driver') === 'database') {
            $sessionCount = DB::table(config('session.table', 'sessions'))
                ->where('user_id', $targetUser->id)
                ->count();
        }

        return view('portal.super-admin.users.show', [
            'user' => $request->user(),
            'target' => $targetUser,
            'sessionCount' => $sessionCount,
            'canManageStatus' => AccountStatusService::isManageable($targetUser)
                && $targetUser->id !== $request->user()?->id,
        ]);
    }

    public function toggleStatus(Request $request, User $targetUser, AccountStatusService $statusService): RedirectResponse
    {
        // Only navigation hints are read; role/password input is never consulted.
        $nav = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::in(array_merge(['all'], User::ROLES))],
            'status' => ['nullable', 'string', 'in:all,active,inactive'],
            'page' => ['nullable', 'integer', 'min:1'],
            'redirect_to' => ['nullable', 'string', 'in:show'],
        ]);

        $newStatus = $statusService->toggle($targetUser, $request->user(), $request);

        $message = $newStatus
            ? "Account ({$targetUser->email}) has been activated."
            : "Account ({$targetUser->email}) has been deactivated and active sessions have been revoked.";

        if (($nav['redirect_to'] ?? null) === 'show') {
            return redirect()->route('portal.super-admin.users.show', $targetUser)->with('status', $message);
        }

        return redirect()
            ->route('portal.super-admin.users', array_filter(
                collect($nav)->only(['search', 'role', 'status', 'page'])->all(),
                fn ($value) => $value !== null && $value !== ''
            ))
            ->with('status', $message);
    }

    /**
     * @return array{total: int, active: int, inactive: int}
     */
    private function summary(): array
    {
        $rows = User::query()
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

        return ['total' => $active + $inactive, 'active' => $active, 'inactive' => $inactive];
    }
}
