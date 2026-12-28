<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Read-only query, presentation, and defense-in-depth redaction service for Audit Logs.
 *
 * - Reuses the existing `audit_logs` table and `AuditLog` model.
 * - Never writes, modifies, clears, or deletes audit records.
 * - Applies recursive display-time redaction on top of `AuditLogger`'s write-time redaction.
 */
class AuditLogQueryService
{
    /**
     * Sensitive metadata key fragments / names stripped recursively at presentation time.
     *
     * @var list<string>
     */
    private const DISPLAY_REDACTED_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'password_hash',
        'remember_token',
        'token',
        'reset_token',
        'secret',
        'api_key',
        'app_key',
        'db_password',
        'smtp_password',
        'mail_password',
        'mail_username',
        'session_id',
        'authorization',
        'cookie',
        'set_cookie',
        'message',
        'contact_message',
        'email_message',
        'mobile_number',
        'phone',
    ];

    /**
     * Human-readable category definitions mapped to exact indexed `action` lists.
     *
     * @var array<string, array{label: string, icon: string, actions: list<string>}>
     */
    public const CATEGORIES = [
        'hostel_admin' => [
            'label' => 'Hostel Admin Management',
            'icon' => 'bi-building-gear',
            'actions' => [
                'hostel_admin.created',
                'hostel_admin.updated',
                'hostel_admin.activated',
                'hostel_admin.deactivated',
            ],
        ],
        'user_management' => [
            'label' => 'User Management',
            'icon' => 'bi-people',
            'actions' => [
                'user.activated',
                'user.deactivated',
            ],
        ],
        'system_configuration' => [
            'label' => 'System Configuration',
            'icon' => 'bi-sliders',
            'actions' => [
                'system_configuration.updated',
                'system_configuration.reset',
            ],
        ],
        'application_settings' => [
            'label' => 'Application Settings',
            'icon' => 'bi-gear',
            'actions' => [
                'application_settings.updated',
                'application_settings.reset',
            ],
        ],
    ];

    /**
     * Human-readable labels and tone styling for known audit action keys.
     *
     * @var array<string, array{label: string, category: string, tone: string, icon: string}>
     */
    public const ACTION_META = [
        'hostel_admin.created' => [
            'label' => 'Hostel Admin Created',
            'category' => 'hostel_admin',
            'tone' => 'active',
            'icon' => 'bi-person-plus',
        ],
        'hostel_admin.updated' => [
            'label' => 'Hostel Admin Updated',
            'category' => 'hostel_admin',
            'tone' => 'neutral',
            'icon' => 'bi-pencil-square',
        ],
        'hostel_admin.activated' => [
            'label' => 'Hostel Admin Activated',
            'category' => 'hostel_admin',
            'tone' => 'active',
            'icon' => 'bi-person-check',
        ],
        'hostel_admin.deactivated' => [
            'label' => 'Hostel Admin Deactivated',
            'category' => 'hostel_admin',
            'tone' => 'planned',
            'icon' => 'bi-person-slash',
        ],
        'user.activated' => [
            'label' => 'User Account Activated',
            'category' => 'user_management',
            'tone' => 'active',
            'icon' => 'bi-person-check',
        ],
        'user.deactivated' => [
            'label' => 'User Account Deactivated',
            'category' => 'user_management',
            'tone' => 'planned',
            'icon' => 'bi-person-slash',
        ],
        'system_configuration.updated' => [
            'label' => 'System Configuration Updated',
            'category' => 'system_configuration',
            'tone' => 'neutral',
            'icon' => 'bi-sliders',
        ],
        'system_configuration.reset' => [
            'label' => 'System Configuration Reset',
            'category' => 'system_configuration',
            'tone' => 'planned',
            'icon' => 'bi-arrow-counterclockwise',
        ],
        'application_settings.updated' => [
            'label' => 'Application Settings Updated',
            'category' => 'application_settings',
            'tone' => 'neutral',
            'icon' => 'bi-gear',
        ],
        'application_settings.reset' => [
            'label' => 'Application Settings Reset',
            'category' => 'application_settings',
            'tone' => 'planned',
            'icon' => 'bi-arrow-counterclockwise',
        ],
    ];

    public function __construct(private readonly SystemConfigurationService $systemConfig)
    {
    }

    /**
     * @return list<string>
     */
    public static function categoryKeys(): array
    {
        return array_keys(self::CATEGORIES);
    }

    /**
     * @return list<string>
     */
    public static function knownActions(): array
    {
        return array_keys(self::ACTION_META);
    }

    public function storageAvailable(): bool
    {
        try {
            return Schema::hasTable('audit_logs');
        } catch (Throwable) {
            return false;
        }
    }

    public function displayTimezone(): string
    {
        return (string) ($this->systemConfig->get('timezone_display') ?: 'Asia/Kolkata');
    }

    public function displayDateTimeFormat(): string
    {
        $date = (string) ($this->systemConfig->get('date_format') ?: 'd M Y');
        $time = (string) ($this->systemConfig->get('time_format') ?: 'h:i A');

        return $date . ', ' . $time;
    }

    /**
     * Paginated, index-friendly read-only audit log query (newest first).
     *
     * @param  array{search: string, category: string, action: string, actor_id: string, date_from: string, date_to: string}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = AuditLog::query()
            ->with('actor:id,name,email,role')
            ->select([
                'id',
                'actor_id',
                'action',
                'entity_type',
                'entity_id',
                'summary',
                'ip_address',
                'created_at',
            ]);

        if ($filters['category'] !== 'all' && isset(self::CATEGORIES[$filters['category']])) {
            $query->whereIn('action', self::CATEGORIES[$filters['category']]['actions']);
        }

        if ($filters['action'] !== 'all') {
            $query->where('action', $filters['action']);
        }

        if ($filters['actor_id'] === 'system') {
            $query->whereNull('actor_id');
        } elseif ($filters['actor_id'] !== 'all' && ctype_digit($filters['actor_id'])) {
            $query->where('actor_id', (int) $filters['actor_id']);
        }

        $tz = $this->displayTimezone();
        if ($filters['date_from'] !== '') {
            $startUtc = CarbonImmutable::createFromFormat('Y-m-d', $filters['date_from'], $tz)
                ->startOfDay()
                ->utc();
            $query->where('created_at', '>=', $startUtc);
        }
        if ($filters['date_to'] !== '') {
            $endUtc = CarbonImmutable::createFromFormat('Y-m-d', $filters['date_to'], $tz)
                ->endOfDay()
                ->utc();
            $query->where('created_at', '<=', $endUtc);
        }

        if ($filters['search'] !== '') {
            $this->applySearch($query, $filters['search']);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->systemConfig->adminPerPage())
            ->withQueryString();
    }

    /**
     * Search only safe columns (`id`, `entity_id`, `action`, `summary`, related actor name/email).
     * Never searches raw metadata blobs.
     */
    private function applySearch(Builder $query, string $rawSearch): void
    {
        $term = trim($rawSearch);
        $numericRef = ltrim($term, '#');
        $isNumericRef = $numericRef !== '' && ctype_digit($numericRef);

        // Portable LIKE escaping compatible with both MySQL/MariaDB and SQLite.
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
        $pattern = "%{$escaped}%";

        $query->where(function (Builder $sub) use ($pattern, $isNumericRef, $numericRef): void {
            $sub->whereRaw("action LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("summary LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereHas('actor', function (Builder $actorQuery) use ($pattern): void {
                    $actorQuery->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("email LIKE ? ESCAPE '!'", [$pattern]);
                });

            if ($isNumericRef) {
                $id = (int) $numericRef;
                $sub->orWhere('id', $id)
                    ->orWhere('entity_id', $id);
            }
        });
    }

    /**
     * Lightweight SQL aggregate summary counts (never loads audit rows into memory).
     *
     * @return array{total: int, last_7_days: int, distinct_actors: int}
     */
    public function summaryMetrics(): array
    {
        if (!$this->storageAvailable()) {
            return ['total' => 0, 'last_7_days' => 0, 'distinct_actors' => 0];
        }

        $sevenDaysAgo = now()->subDays(7)->utc();

        return [
            'total' => (int) AuditLog::query()->count(),
            'last_7_days' => (int) AuditLog::query()->where('created_at', '>=', $sevenDaysAgo)->count(),
            'distinct_actors' => (int) AuditLog::query()->whereNotNull('actor_id')->distinct()->count('actor_id'),
        ];
    }

    /**
     * Distinct actors referenced in `audit_logs`, plus whether null/system actor rows exist.
     *
     * @return array{actors: Collection<int, User>, has_system_actors: bool}
     */
    public function actorFilterOptions(): array
    {
        $actorIds = AuditLog::query()
            ->whereNotNull('actor_id')
            ->distinct()
            ->pluck('actor_id');

        $actors = $actorIds->isEmpty()
            ? collect()
            : User::query()
                ->whereIn('id', $actorIds)
                ->select(['id', 'name', 'email', 'role'])
                ->orderBy('name')
                ->get();

        return [
            'actors' => $actors,
            'has_system_actors' => AuditLog::query()->whereNull('actor_id')->exists(),
        ];
    }

    /**
     * Fetch the latest N real audit entries formatted for the Super Admin dashboard.
     *
     * @return array<int, array{id: int, label: string, category_label: string, tone: string, icon: string, summary: string, actor_name: string, timestamp: string, url: string}>
     */
    public function recentActivities(int $limit = 5): array
    {
        if (!$this->storageAvailable()) {
            return [];
        }

        try {
            $logs = AuditLog::query()
                ->with('actor:id,name,role')
                ->select(['id', 'actor_id', 'action', 'summary', 'created_at'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(max(1, min(20, $limit)))
                ->get();

            return $logs->map(function (AuditLog $log): array {
                $meta = self::describeAction($log->action);
                $time = $this->formatTimestamp($log->created_at);

                return [
                    'id' => $log->id,
                    'label' => $meta['label'],
                    'category_label' => $meta['category_label'],
                    'tone' => $meta['tone'],
                    'icon' => $meta['icon'],
                    'summary' => $log->summary,
                    'actor_name' => $log->actor?->name ?? 'System / Unknown Actor',
                    'timestamp' => $time['formatted'],
                    'url' => route('portal.super-admin.audit-logs.show', $log),
                ];
            })->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{label: string, category: string, category_label: string, tone: string, icon: string}
     */
    public static function describeAction(string $action): array
    {
        if (isset(self::ACTION_META[$action])) {
            $meta = self::ACTION_META[$action];

            return [
                'label' => $meta['label'],
                'category' => $meta['category'],
                'category_label' => self::CATEGORIES[$meta['category']]['label'] ?? Str::headline($meta['category']),
                'tone' => $meta['tone'],
                'icon' => $meta['icon'],
            ];
        }

        $prefix = Str::before($action, '.');

        return [
            'label' => Str::headline(str_replace('.', ' ', $action)),
            'category' => $prefix !== '' ? $prefix : 'general',
            'category_label' => Str::headline(str_replace('_', ' ', $prefix !== '' ? $prefix : 'general')),
            'tone' => 'neutral',
            'icon' => 'bi-journal-text',
        ];
    }

    /**
     * @return array{formatted: string, timezone: string, utc_iso: string}
     */
    public function formatTimestamp(?CarbonInterface $at): array
    {
        if ($at === null) {
            return ['formatted' => '—', 'timezone' => $this->displayTimezone(), 'utc_iso' => '—'];
        }

        $tz = $this->displayTimezone();
        $local = $at->copy()->setTimezone($tz);

        return [
            'formatted' => $local->format($this->displayDateTimeFormat()),
            'timezone' => $tz,
            'utc_iso' => $at->copy()->utc()->format('Y-m-d H:i:s') . ' UTC',
        ];
    }

    /**
     * Recursive defense-in-depth metadata redaction at presentation time.
     *
     * @return array<string, mixed>
     */
    public function sanitizeMetadataForDisplay(mixed $metadata): array
    {
        if (!is_array($metadata) || $metadata === []) {
            return [];
        }

        $clean = [];
        foreach ($metadata as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if ($this->isSensitiveKey($normalizedKey)) {
                continue;
            }

            if (is_array($value)) {
                $sanitizedNested = $this->sanitizeMetadataForDisplay($value);
                if ($sanitizedNested !== [] || $value === []) {
                    $clean[(string) $key] = $sanitizedNested;
                }
            } elseif (is_string($value)) {
                $clean[(string) $key] = mb_strlen($value) > 500 ? mb_substr($value, 0, 500) . '…' : $value;
            } elseif (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
                $clean[(string) $key] = $value;
            } else {
                $clean[(string) $key] = '[Unsupported value]';
            }
        }

        return $clean;
    }

    private function isSensitiveKey(string $normalizedKey): bool
    {
        if (in_array($normalizedKey, self::DISPLAY_REDACTED_KEYS, true)) {
            return true;
        }

        foreach (['password', 'secret', 'token', 'api_key', 'private_key', 'credential', 'session_id'] as $fragment) {
            if (str_contains($normalizedKey, $fragment)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Transform sanitized metadata into human-readable structured sections for the detail view.
     *
     * @return array{
     *     has_metadata: bool,
     *     changes: array<int, array{field: string, label: string, from: string, to: string}>,
     *     attributes: array<int, array{label: string, value: string}>
     * }
     */
    public function presentMetadata(AuditLog $log): array
    {
        $clean = $this->sanitizeMetadataForDisplay($log->metadata);
        if ($clean === []) {
            return ['has_metadata' => false, 'changes' => [], 'attributes' => []];
        }

        $changes = [];
        $attributes = [];

        if (isset($clean['changes']) && is_array($clean['changes'])) {
            foreach ($clean['changes'] as $field => $diff) {
                if (is_array($diff) && (array_key_exists('from', $diff) || array_key_exists('to', $diff))) {
                    $changes[] = [
                        'field' => (string) $field,
                        'label' => Str::headline(str_replace('_', ' ', (string) $field)),
                        'from' => $this->formatScalar($diff['from'] ?? null),
                        'to' => $this->formatScalar($diff['to'] ?? null),
                    ];
                }
            }
            unset($clean['changes']);
        }

        if (array_key_exists('previous_is_active', $clean) || array_key_exists('new_is_active', $clean)) {
            $changes[] = [
                'field' => 'is_active',
                'label' => 'Account Status',
                'from' => array_key_exists('previous_is_active', $clean)
                    ? ($clean['previous_is_active'] ? 'Active' : 'Inactive')
                    : '—',
                'to' => array_key_exists('new_is_active', $clean)
                    ? ($clean['new_is_active'] ? 'Active' : 'Inactive')
                    : '—',
            ];
            unset($clean['previous_is_active'], $clean['new_is_active']);
        }

        foreach ($clean as $key => $value) {
            if (is_array($value)) {
                $display = $value === []
                    ? 'None'
                    : implode(', ', array_map(fn ($item) => $this->formatScalar($item), $value));
            } elseif ($key === 'is_active' && is_bool($value)) {
                $display = $value ? 'Active' : 'Inactive';
            } else {
                $display = $this->formatScalar($value);
            }

            $attributes[] = [
                'label' => Str::headline(str_replace('_', ' ', (string) $key)),
                'value' => $display,
            ];
        }

        return [
            'has_metadata' => $changes !== [] || $attributes !== [],
            'changes' => $changes,
            'attributes' => $attributes,
        ];
    }

    private function formatScalar(mixed $value): string
    {
        if ($value === null) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'Enabled (Yes)' : 'Disabled (No)';
        }
        if (is_array($value)) {
            return '[Structured value]';
        }

        $str = trim((string) $value);

        return $str === '' ? '(Empty)' : $str;
    }

    public static function roleLabel(?string $role): string
    {
        return match ($role) {
            User::ROLE_SUPER_ADMIN => 'Super Admin',
            User::ROLE_HOSTEL_ADMIN => 'Hostel Admin',
            User::ROLE_HOSTEL_WARDEN => 'Hostel Warden',
            User::ROLE_HOSTEL_STUDENT => 'Hostel Student',
            default => $role ? Str::headline($role) : 'System',
        };
    }
}
