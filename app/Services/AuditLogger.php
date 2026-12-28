<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogger
{
    /**
     * Sensitive keys that must never be persisted into audit metadata.
     *
     * @var list<string>
     */
    private const REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'secret',
    ];

    /**
     * Persist an immutable administrative audit log entry.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        string $action,
        string $entityType,
        ?int $entityId,
        string $summary,
        array $metadata = [],
        ?User $actor = null,
        ?Request $request = null,
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $resolvedRequest = $request ?? request();

        return AuditLog::create([
            'actor_id' => $resolvedActor instanceof User ? $resolvedActor->id : null,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'summary' => $summary,
            'metadata' => $this->sanitizeMetadata($metadata),
            'ip_address' => $resolvedRequest?->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>|null
     */
    private function sanitizeMetadata(array $metadata): ?array
    {
        if ($metadata === []) {
            return null;
        }

        $clean = [];
        foreach ($metadata as $key => $value) {
            if (in_array(strtolower((string) $key), self::REDACTED_KEYS, true)) {
                continue;
            }

            $clean[$key] = is_array($value)
                ? ($this->sanitizeMetadata($value) ?? [])
                : $value;
        }

        return $clean === [] ? null : $clean;
    }
}
