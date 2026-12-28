<?php

namespace App\Services;

use App\Models\SystemSetting;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Whitelisted, typed, cached public-portal and communication preferences for the single hostel.
 *
 * - Shares the `system_settings` table using a strictly disjoint 20-key whitelist
 *   and an independent cache key (`shms.application_settings.v1`).
 * - Canonical defaults preserve 100% of Phase 1 public homepage behaviour.
 * - Every stored value is re-validated on read so corrupt rows safely fall back to defaults.
 * - Never stores secrets, SMTP credentials, or .env configuration.
 */
class ApplicationSettingsService
{
    public const CACHE_KEY = 'shms.application_settings.v1';

    public const CATEGORY_PUBLIC_PORTAL = 'public_portal';
    public const CATEGORY_ADMISSION_INTAKE = 'admission_intake';
    public const CATEGORY_PUBLIC_NOTICES = 'public_notices';
    public const CATEGORY_NOTIFICATIONS = 'notifications';

    public const BANNER_STYLES = [
        'info' => 'Burgundy & Blush Notice (Informational)',
        'highlight' => 'Champagne Highlight (Announcement)',
        'warning' => 'Important Schedule / Maintenance Alert',
    ];

    public function __construct(private readonly AuditLogger $auditLogger)
    {
    }

    /**
     * Static metadata for all 20 permitted Application Settings (7 + 3 + 6 + 4 = 20).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return [
            // Category 1: Public Homepage Content & Presentation (7)
            'public_top_ribbon_enabled' => ['category' => self::CATEGORY_PUBLIC_PORTAL, 'type' => 'bool'],
            'public_top_ribbon_text' => ['category' => self::CATEGORY_PUBLIC_PORTAL, 'type' => 'string', 'min' => 3, 'max' => 120, 'nullable' => false],
            'public_statistics_enabled' => ['category' => self::CATEGORY_PUBLIC_PORTAL, 'type' => 'bool'],
            'public_gallery_enabled' => ['category' => self::CATEGORY_PUBLIC_PORTAL, 'type' => 'bool'],
            'public_faq_enabled' => ['category' => self::CATEGORY_PUBLIC_PORTAL, 'type' => 'bool'],
            'public_visitor_counter_enabled' => ['category' => self::CATEGORY_PUBLIC_PORTAL, 'type' => 'bool'],
            'public_visitor_tracking_enabled' => ['category' => self::CATEGORY_PUBLIC_PORTAL, 'type' => 'bool'],

            // Category 2: Admission & Public Enquiry Intake (3)
            'admission_enquiry_enabled' => ['category' => self::CATEGORY_ADMISSION_INTAKE, 'type' => 'bool'],
            'admission_closed_message' => ['category' => self::CATEGORY_ADMISSION_INTAKE, 'type' => 'string', 'min' => 10, 'max' => 300, 'nullable' => false],
            'contact_enquiry_enabled' => ['category' => self::CATEGORY_ADMISSION_INTAKE, 'type' => 'bool'],

            // Category 3: Public Announcements & Portal Notice Banner (6)
            'public_announcements_enabled' => ['category' => self::CATEGORY_PUBLIC_NOTICES, 'type' => 'bool'],
            'public_announcements_autoscroll' => ['category' => self::CATEGORY_PUBLIC_NOTICES, 'type' => 'bool'],
            'public_banner_enabled' => ['category' => self::CATEGORY_PUBLIC_NOTICES, 'type' => 'bool'],
            'public_banner_style' => ['category' => self::CATEGORY_PUBLIC_NOTICES, 'type' => 'string', 'options' => array_keys(self::BANNER_STYLES)],
            'public_banner_title' => ['category' => self::CATEGORY_PUBLIC_NOTICES, 'type' => 'string', 'min' => 0, 'max' => 80, 'nullable' => true],
            'public_banner_message' => ['category' => self::CATEGORY_PUBLIC_NOTICES, 'type' => 'string', 'min' => 0, 'max' => 280, 'nullable' => true],

            // Category 4: Application Notification Preferences (4)
            'notifications_email_enabled' => ['category' => self::CATEGORY_NOTIFICATIONS, 'type' => 'bool'],
            'notifications_enquiry_alert_enabled' => ['category' => self::CATEGORY_NOTIFICATIONS, 'type' => 'bool'],
            'notifications_enquiry_recipient_email' => ['category' => self::CATEGORY_NOTIFICATIONS, 'type' => 'email', 'max' => 120, 'nullable' => true],
            'notifications_portal_bell_enabled' => ['category' => self::CATEGORY_NOTIFICATIONS, 'type' => 'bool'],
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
     * Canonical defaults matching 100% of pre-existing Phase 1 public portal behaviour.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'public_top_ribbon_enabled' => true,
            'public_top_ribbon_text' => 'Boutique Student Residence & Hospitality',
            'public_statistics_enabled' => true,
            'public_gallery_enabled' => true,
            'public_faq_enabled' => true,
            'public_visitor_counter_enabled' => true,
            'public_visitor_tracking_enabled' => true,

            'admission_enquiry_enabled' => true,
            'admission_closed_message' => 'Online admission enquiries are temporarily paused. Please contact the hostel administration desk during office hours for vacancy assistance.',
            'contact_enquiry_enabled' => true,

            'public_announcements_enabled' => true,
            'public_announcements_autoscroll' => true,
            'public_banner_enabled' => false,
            'public_banner_style' => 'info',
            'public_banner_title' => '',
            'public_banner_message' => '',

            'notifications_email_enabled' => false,
            'notifications_enquiry_alert_enabled' => true,
            'notifications_enquiry_recipient_email' => '',
            'notifications_portal_bell_enabled' => true,
        ];
    }

    /**
     * Server-side validation rules for all 20 whitelisted keys.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function validationRules(): array
    {
        $plainTextRule = function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }
            if (!is_string($value) || !self::isCleanPlainText($value)) {
                $fail('HTML tags and control characters are not permitted in public display text.');
            }
        };

        $rules = [];

        foreach (self::definitions() as $key => $def) {
            if ($def['type'] === 'bool') {
                $rules[$key] = ['required', 'boolean'];
            } elseif (isset($def['options'])) {
                $rules[$key] = ['required', 'string', Rule::in($def['options'])];
            } elseif ($def['type'] === 'email') {
                $rules[$key] = ['nullable', 'string', 'email', 'max:' . $def['max']];
            } elseif (!empty($def['nullable'])) {
                $rules[$key] = ['nullable', 'string', 'max:' . $def['max'], $plainTextRule];
            } else {
                $rules[$key] = ['required', 'string', 'min:' . $def['min'], 'max:' . $def['max'], $plainTextRule];
            }
        }

        return $rules;
    }

    public static function isCleanPlainText(string $value): bool
    {
        if (preg_match('/[<>]/', $value) === 1) {
            return false;
        }

        return preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) !== 1;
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
     * Validated overrides stored in `system_settings` scoped strictly to Application Settings keys.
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

    // ---------------------------------------------------------------------
    // Typed Runtime Accessors
    // ---------------------------------------------------------------------

    public function isAdmissionEnquiryEnabled(): bool
    {
        return (bool) $this->get('admission_enquiry_enabled');
    }

    public function admissionClosedMessage(): string
    {
        return (string) $this->get('admission_closed_message');
    }

    public function isContactEnquiryEnabled(): bool
    {
        return (bool) $this->get('contact_enquiry_enabled');
    }

    public function isVisitorTrackingEnabled(): bool
    {
        return (bool) $this->get('public_visitor_tracking_enabled');
    }

    public function isVisitorCounterEnabled(): bool
    {
        return (bool) $this->get('public_visitor_counter_enabled');
    }

    public function isEnquiryAlertEnabled(): bool
    {
        return (bool) $this->get('notifications_enquiry_alert_enabled');
    }

    public function hasCustomEnquiryRecipient(): bool
    {
        return trim((string) $this->get('notifications_enquiry_recipient_email')) !== '';
    }

    public function effectiveEnquiryRecipientEmail(): string
    {
        $custom = trim((string) $this->get('notifications_enquiry_recipient_email'));

        return $custom !== '' ? $custom : (string) config('hostel.contact.email', '');
    }

    public function isPortalBellEnabled(): bool
    {
        return (bool) $this->get('notifications_portal_bell_enabled');
    }

    /**
     * Read-only communication & intake status summary (never exposes credentials or overclaims delivery).
     *
     * @return array<string, mixed>
     */
    public function communicationDiagnostics(): array
    {
        $mailDriver = (string) config('mail.default', 'log');
        $smtpHost = (string) config('mail.mailers.smtp.host', '');

        if ($mailDriver === 'smtp' && $smtpHost !== '' && !in_array($smtpHost, ['127.0.0.1', 'localhost'], true)) {
            $mailStatus = 'SMTP Settings Present — Delivery not verified';
        } elseif (in_array($mailDriver, ['log', 'array'], true) || $mailDriver === 'smtp') {
            $mailStatus = 'Log Only — Live email not configured';
        } else {
            $mailStatus = 'Driver selected — Delivery not verified';
        }

        return [
            'mail_driver' => $mailDriver,
            'mail_status' => $mailStatus,
            'operational_mail_dispatch' => 'Preference stored only — operational mailables not yet implemented',
            'in_app_notifications' => 'Not Implemented — future phase',
            'sms_whatsapp' => 'Not Configured — deferred future enhancement',
            'password_reset_mail' => 'Independent — governed by authentication security policy',
        ];
    }

    // ---------------------------------------------------------------------
    // Writing
    // ---------------------------------------------------------------------

    /**
     * Persist changed Application Settings and invalidate ONLY `shms.application_settings.v1`.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public function update(array $input, User $actor, ?Request $request = null): array
    {
        $current = $this->all();
        $changes = [];

        foreach (self::definitions() as $key => $def) {
            if (!array_key_exists($key, $input)) {
                continue;
            }

            $serialized = $this->serialize($def['type'], $input[$key]);
            $new = $this->sanitize($key, $serialized);
            if ($new === null) {
                continue;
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
                action: 'application_settings.updated',
                entityType: 'application_settings',
                entityId: null,
                summary: 'Updated Application Settings (' . count($changes) . ' setting' . (count($changes) === 1 ? '' : 's') . ' changed)',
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
     * Remove ONLY Application Settings overrides so canonical defaults apply, leaving System Configuration intact.
     *
     * @return array<string, array{from: mixed, to: mixed}>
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
                    action: 'application_settings.reset',
                    entityType: 'application_settings',
                    entityId: null,
                    summary: 'Reset Application Settings to defaults (' . count($changes) . ' setting' . (count($changes) === 1 ? '' : 's') . ' restored)',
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
            // Safe fallback when cache store is unavailable.
        }
    }

    private function sanitize(string $key, mixed $raw): mixed
    {
        $def = self::definitions()[$key] ?? null;
        if ($def === null) {
            return null;
        }

        if ($raw === null) {
            return !empty($def['nullable']) ? '' : null;
        }

        switch ($def['type']) {
            case 'bool':
                return in_array((string) $raw, ['0', '1'], true) ? (string) $raw === '1' : null;

            case 'email':
                $value = strtolower(trim((string) $raw));
                if ($value === '') {
                    return !empty($def['nullable']) ? '' : null;
                }

                return (mb_strlen($value) <= $def['max'] && filter_var($value, FILTER_VALIDATE_EMAIL) !== false)
                    ? $value
                    : null;

            default:
                $value = trim((string) $raw);

                if (isset($def['options'])) {
                    return in_array($value, $def['options'], true) ? $value : null;
                }

                if ($value === '') {
                    return !empty($def['nullable']) ? '' : null;
                }

                $len = mb_strlen($value);
                $min = (int) ($def['min'] ?? 0);
                $max = (int) ($def['max'] ?? 300);

                if ($len < $min || $len > $max || !self::isCleanPlainText($value)) {
                    return null;
                }

                return $value;
        }
    }

    private function serialize(string $type, mixed $value): string
    {
        if ($type === 'bool') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
        }

        if ($value === null) {
            return '';
        }

        $trimmed = trim((string) $value);

        return $type === 'email' ? strtolower($trimmed) : $trimmed;
    }
}
