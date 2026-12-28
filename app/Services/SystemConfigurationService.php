<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Throwable;

/**
 * Whitelisted, typed, cached application-wide configuration for the single hostel.
 *
 * - Canonical defaults live in code; the database stores overrides only.
 * - Every stored value is re-validated when read, so a corrupted or tampered row
 *   can never weaken security: invalid values silently fall back to the default.
 * - If storage is unavailable (e.g. migration not yet applied) the code defaults apply.
 * - Never stores or reads secrets (.env values, keys, credentials).
 */
class SystemConfigurationService
{
    public const CACHE_KEY = 'shms.system_configuration.v1';

    public const CATEGORY_OPERATIONAL = 'operational';
    public const CATEGORY_SECURITY = 'security';

    /** Approved security baseline: values can be tightened but never loosened below this. */
    public const PASSWORD_MIN_LENGTH_FLOOR = 8;

    public const DATE_FORMATS = [
        'd M Y' => '25 Dec 2026',
        'd-m-Y' => '25-12-2026',
        'd/m/Y' => '25/12/2026',
        'Y-m-d' => '2026-12-25',
    ];

    public const TIME_FORMATS = [
        'h:i A' => '02:30 PM (12-hour)',
        'H:i' => '14:30 (24-hour)',
    ];

    public const PER_PAGE_OPTIONS = [10, 15, 25, 50];

    public function __construct(private readonly AuditLogger $auditLogger)
    {
    }

    /**
     * Static metadata for every permitted setting. The array keys ARE the whitelist.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            'academic_session' => ['category' => self::CATEGORY_OPERATIONAL, 'type' => 'string'],
            'timezone_display' => ['category' => self::CATEGORY_OPERATIONAL, 'type' => 'string', 'options' => DateTimeZone::listIdentifiers()],
            'date_format' => ['category' => self::CATEGORY_OPERATIONAL, 'type' => 'string', 'options' => array_keys(self::DATE_FORMATS)],
            'time_format' => ['category' => self::CATEGORY_OPERATIONAL, 'type' => 'string', 'options' => array_keys(self::TIME_FORMATS)],
            'admin_per_page' => ['category' => self::CATEGORY_OPERATIONAL, 'type' => 'int', 'options' => self::PER_PAGE_OPTIONS],

            'password_min_length' => ['category' => self::CATEGORY_SECURITY, 'type' => 'int', 'min' => self::PASSWORD_MIN_LENGTH_FLOOR, 'max' => 32],
            'password_require_mixed_case' => ['category' => self::CATEGORY_SECURITY, 'type' => 'bool'],
            'password_require_symbols' => ['category' => self::CATEGORY_SECURITY, 'type' => 'bool'],
            'login_max_attempts' => ['category' => self::CATEGORY_SECURITY, 'type' => 'int', 'min' => 3, 'max' => 10],
            'login_lockout_seconds' => ['category' => self::CATEGORY_SECURITY, 'type' => 'int', 'min' => 30, 'max' => 900],
            'password_reset_expire_minutes' => ['category' => self::CATEGORY_SECURITY, 'type' => 'int', 'min' => 15, 'max' => 120],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::definitions());
    }

    /**
     * @return list<string>
     */
    public static function booleanKeys(): array
    {
        return array_keys(array_filter(self::definitions(), fn (array $d) => $d['type'] === 'bool'));
    }

    /**
     * Canonical defaults. These equal the pre-existing Phase 1 behaviour.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $now = now();
        $startYear = $now->month >= 6 ? $now->year : $now->year - 1;

        return [
            'academic_session' => $startYear . '-' . ($startYear + 1),
            'timezone_display' => 'Asia/Kolkata',
            'date_format' => 'd M Y',
            'time_format' => 'h:i A',
            'admin_per_page' => 10,

            'password_min_length' => 8,
            'password_require_mixed_case' => false,
            'password_require_symbols' => false,
            'login_max_attempts' => 5,
            'login_lockout_seconds' => 60,
            'password_reset_expire_minutes' => 60,
        ];
    }

    /**
     * Server-side validation rules for the configuration form (derived from the definitions).
     *
     * @return array<string, array<int, mixed>>
     */
    public static function validationRules(): array
    {
        $rules = [];
        foreach (self::definitions() as $key => $def) {
            if ($def['type'] === 'bool') {
                $rules[$key] = ['required', 'boolean'];
            } elseif (isset($def['options'])) {
                $rules[$key] = ['required', $def['type'] === 'int' ? 'integer' : 'string', Rule::in($def['options'])];
            } elseif ($def['type'] === 'int') {
                $rules[$key] = ['required', 'integer', 'between:' . $def['min'] . ',' . $def['max']];
            } else {
                $rules[$key] = ['required', 'string'];
            }
        }

        $rules['academic_session'] = [
            'required',
            'string',
            'regex:/^\d{4}-\d{4}$/',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if (!is_string($value) || preg_match('/^(\d{4})-(\d{4})$/', $value, $m) !== 1) {
                    return;
                }
                $start = (int) $m[1];
                $end = (int) $m[2];
                if ($start < 2000 || $start > 2100 || $end !== $start + 1) {
                    $fail('The academic session must specify two consecutive years between 2000 and 2101 (for example, 2026-2027).');
                }
            },
        ];

        return $rules;
    }

    // ---------------------------------------------------------------------
    // Reading
    // ---------------------------------------------------------------------

    /**
     * Effective configuration: defaults overlaid with validated overrides.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return array_replace(self::defaults(), $this->overrides());
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * Validated overrides stored in the database (cached). Never throws.
     *
     * @return array<string, mixed>
     */
    public function overrides(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function (): array {
                $overrides = [];
                foreach (SystemSetting::query()->whereIn('key', self::keys())->get(['key', 'value']) as $row) {
                    $clean = $this->sanitize((string) $row->key, $row->value);
                    if ($clean !== null) {
                        $overrides[$row->key] = $clean;
                    }
                }

                return $overrides;
            });
        } catch (Throwable) {
            // Storage unavailable or table not yet migrated: secure code defaults apply.
            return [];
        }
    }

    public function storageAvailable(): bool
    {
        try {
            return Schema::hasTable('system_settings');
        } catch (Throwable) {
            return false;
        }
    }

    public function lastUpdated(): ?array
    {
        try {
            $row = SystemSetting::query()
                ->whereIn('key', self::keys())
                ->with('updatedBy:id,name')
                ->orderByDesc('updated_at')
                ->first();

            return $row ? ['at' => $row->updated_at, 'by' => $row->updatedBy?->name] : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Convert a raw stored value to a typed value, or null if it is not acceptable.
     */
    private function sanitize(string $key, mixed $raw): mixed
    {
        $def = self::definitions()[$key] ?? null;
        if ($def === null || $raw === null) {
            return null;
        }

        switch ($def['type']) {
            case 'bool':
                return in_array((string) $raw, ['0', '1'], true) ? (string) $raw === '1' : null;

            case 'int':
                if (!is_numeric($raw) || (string) (int) $raw !== (string) $raw) {
                    return null;
                }
                $value = (int) $raw;
                if (isset($def['options'])) {
                    return in_array($value, $def['options'], true) ? $value : null;
                }

                return ($value >= $def['min'] && $value <= $def['max']) ? $value : null;

            default:
                $value = (string) $raw;
                if (isset($def['options'])) {
                    return in_array($value, $def['options'], true) ? $value : null;
                }
                if ($key === 'academic_session') {
                    return preg_match('/^(\d{4})-(\d{4})$/', $value, $m) === 1
                        && (int) $m[1] >= 2000
                        && (int) $m[1] <= 2100
                        && (int) $m[2] === (int) $m[1] + 1
                        ? $value
                        : null;
                }

                return null;
        }
    }

    // ---------------------------------------------------------------------
    // Runtime policy accessors (all fall back to secure defaults)
    // ---------------------------------------------------------------------

    public function passwordMinLength(): int
    {
        return max(self::PASSWORD_MIN_LENGTH_FLOOR, (int) $this->get('password_min_length'));
    }

    /**
     * The single password rule used by every password create/change workflow.
     * Letters and numbers are always mandatory; length can never drop below 8.
     */
    public function passwordRule(): PasswordRule
    {
        $rule = PasswordRule::min($this->passwordMinLength())->letters()->numbers();

        if ($this->get('password_require_mixed_case')) {
            $rule->mixedCase();
        }
        if ($this->get('password_require_symbols')) {
            $rule->symbols();
        }

        return $rule;
    }

    public function passwordPolicyHint(): string
    {
        $parts = ['at least ' . $this->passwordMinLength() . ' characters', 'letters', 'numbers'];
        if ($this->get('password_require_mixed_case')) {
            $parts[] = 'upper and lower case letters';
        }
        if ($this->get('password_require_symbols')) {
            $parts[] = 'at least one symbol';
        }

        return 'Use ' . implode(', ', $parts) . '.';
    }

    public function loginMaxAttempts(): int
    {
        return max(3, min(10, (int) $this->get('login_max_attempts')));
    }

    public function loginLockoutSeconds(): int
    {
        return max(30, min(900, (int) $this->get('login_lockout_seconds')));
    }

    public function passwordResetExpireMinutes(): int
    {
        return max(15, min(120, (int) $this->get('password_reset_expire_minutes')));
    }

    public function adminPerPage(): int
    {
        $value = (int) $this->get('admin_per_page');

        return in_array($value, self::PER_PAGE_OPTIONS, true) ? $value : 10;
    }

    // ---------------------------------------------------------------------
    // Writing
    // ---------------------------------------------------------------------

    /**
     * Persist changed settings. Unknown keys are ignored here (the FormRequest rejects them first).
     *
     * @param  array<string, mixed>  $input
     * @return array<string, array{from: mixed, to: mixed}> The settings that actually changed.
     */
    public function update(array $input, User $actor, ?Request $request = null): array
    {
        $current = $this->all();
        $changes = [];

        foreach (self::definitions() as $key => $def) {
            if (!array_key_exists($key, $input)) {
                continue;
            }

            $new = $this->sanitize($key, $this->serialize($def['type'], $input[$key]));
            if ($new === null) {
                continue; // invalid values are never persisted
            }

            if ($new !== $current[$key]) {
                $changes[$key] = ['from' => $current[$key], 'to' => $new];
            }
        }

        if ($changes === []) {
            return [];
        }

        DB::transaction(function () use ($changes, $actor, $request): void {
            $definitions = self::definitions();
            foreach ($changes as $key => $change) {
                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'category' => $definitions[$key]['category'],
                        'value' => $this->serialize($definitions[$key]['type'], $change['to']),
                        'updated_by' => $actor->id,
                    ]
                );
            }

            $categories = array_values(array_unique(array_map(
                fn (string $key) => $definitions[$key]['category'],
                array_keys($changes)
            )));

            $this->auditLogger->record(
                action: 'system_configuration.updated',
                entityType: 'system_configuration',
                entityId: null,
                summary: 'Updated System Configuration (' . count($changes) . ' setting' . (count($changes) === 1 ? '' : 's') . ' changed)',
                metadata: [
                    'categories' => $categories,
                    'changes' => $changes,
                ],
                actor: $actor,
                request: $request,
            );
        });

        $this->flush();

        return $changes;
    }

    /**
     * Remove every override so canonical defaults apply again.
     *
     * @return array<string, array{from: mixed, to: mixed}> Settings whose effective value changed.
     */
    public function reset(User $actor, ?Request $request = null): array
    {
        $current = $this->all();
        $defaults = self::defaults();
        $changes = [];

        foreach (self::keys() as $key) {
            if ($current[$key] !== $defaults[$key]) {
                $changes[$key] = ['from' => $current[$key], 'to' => $defaults[$key]];
            }
        }

        DB::transaction(function () use ($changes, $actor, $request): void {
            SystemSetting::query()->whereIn('key', self::keys())->delete();

            if ($changes !== []) {
                $this->auditLogger->record(
                    action: 'system_configuration.reset',
                    entityType: 'system_configuration',
                    entityId: null,
                    summary: 'Reset System Configuration to defaults (' . count($changes) . ' setting' . (count($changes) === 1 ? '' : 's') . ' restored)',
                    metadata: [
                        'reset_keys' => array_keys($changes),
                        'changes' => $changes,
                    ],
                    actor: $actor,
                    request: $request,
                );
            }
        });

        $this->flush();

        return $changes;
    }

    public function flush(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Nothing cached or cache unavailable; reads fall back safely.
        }
    }

    private function serialize(string $type, mixed $value): string
    {
        return match ($type) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'int' => (string) (is_numeric($value) ? (int) $value : $value),
            default => (string) $value,
        };
    }

    // ---------------------------------------------------------------------
    // Read-only diagnostics (never exposes credentials, keys or tokens)
    // ---------------------------------------------------------------------

    /**
     * @return array<string, mixed>
     */
    public function diagnostics(): array
    {
        $mailDriver = (string) config('mail.default', 'log');
        $smtpHost = (string) config('mail.mailers.smtp.host', '');

        if ($mailDriver === 'smtp' && $smtpHost !== '' && !in_array($smtpHost, ['127.0.0.1', 'localhost'], true)) {
            $mailStatus = 'SMTP Settings Present — Delivery not verified';
        } elseif (in_array($mailDriver, ['log', 'array'], true)) {
            $mailStatus = 'Log Only — Live email not configured';
        } elseif ($mailDriver === 'smtp') {
            $mailStatus = 'Log Only — Live email not configured';
        } else {
            $mailStatus = 'Driver selected — Delivery not verified';
        }

        $dbConnection = (string) config('database.default');

        return [
            'architecture' => 'Single Hostel (one installation, one hostel)',
            'database_driver' => (string) config("database.connections.{$dbConnection}.driver", $dbConnection),
            'session_driver' => (string) config('session.driver'),
            'session_lifetime' => (int) config('session.lifetime'),
            'cache_driver' => (string) config('cache.default'),
            'mail_driver' => $mailDriver,
            'mail_status' => $mailStatus,
            'mail_verified' => false,
        ];
    }
}
