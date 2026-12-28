<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Single source of truth for activating / deactivating user accounts.
 *
 * Only Hostel Admin, Hostel Warden and Hostel Student accounts are manageable.
 * Super Admin accounts are protected and can never be changed here.
 */
class AccountStatusService
{
    /**
     * Roles whose status may be changed by a Super Admin.
     *
     * @var list<string>
     */
    public const MANAGEABLE_ROLES = [
        User::ROLE_HOSTEL_ADMIN,
        User::ROLE_HOSTEL_WARDEN,
        User::ROLE_HOSTEL_STUDENT,
    ];

    public function __construct(private readonly AuditLogger $auditLogger)
    {
    }

    public static function isManageable(User $target): bool
    {
        return in_array($target->role, self::MANAGEABLE_ROLES, true);
    }

    /**
     * Flip the target's active status atomically.
     *
     * On deactivation: revokes all database sessions and rotates the remember token.
     * An audit entry is always written inside the same transaction.
     *
     * @return bool The new is_active value.
     */
    public function toggle(User $target, User $actor, ?Request $request = null): bool
    {
        if (!self::isManageable($target)) {
            abort(403, 'This account cannot be modified through account status management.');
        }

        if ($target->id === $actor->id) {
            abort(403, 'You cannot change the status of your own account.');
        }

        $newStatus = DB::transaction(function () use ($target, $actor, $request): bool {
            /** @var User $locked */
            $locked = User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();

            // Re-validate against the freshly locked row (role may have changed concurrently).
            if (!self::isManageable($locked)) {
                abort(403, 'This account cannot be modified through account status management.');
            }

            $previous = (bool) $locked->is_active;
            $new = !$previous;

            $updates = ['is_active' => $new];

            if (!$new) {
                $updates['remember_token'] = Str::random(60);

                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))
                        ->where('user_id', $locked->id)
                        ->delete();
                }
            }

            $locked->forceFill($updates)->save();

            $isHostelAdmin = $locked->role === User::ROLE_HOSTEL_ADMIN;
            $prefix = $isHostelAdmin ? 'hostel_admin' : 'user';
            $label = $isHostelAdmin ? 'Hostel Admin' : ($locked->role === User::ROLE_HOSTEL_WARDEN ? 'Hostel Warden' : 'Hostel Student');

            $this->auditLogger->record(
                action: $prefix . ($new ? '.activated' : '.deactivated'),
                entityType: 'user',
                entityId: $locked->id,
                summary: ($new ? 'Activated' : 'Deactivated') . " {$label} account ({$locked->email})",
                metadata: [
                    'target_role' => $locked->role,
                    'previous_is_active' => $previous,
                    'new_is_active' => $new,
                ],
                actor: $actor,
                request: $request,
            );

            return $new;
        });

        $target->refresh();

        return $newStatus;
    }
}
