<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class VisitorTracker
{
    public const METRIC_KEY = 'public_homepage';
    public const SESSION_DATE_KEY = 'shms_visit_recorded_date';

    /**
     * Record a genuine public homepage visit (with daily & session deduplication)
     * and return the database-backed count payload for the footer.
     *
     * @return array{available: bool, count: int|null, label: string, description: string}
     */
    public function recordHomepageVisit(Request $request, bool $trackingEnabled = true): array
    {
        try {
            $today = now()->toDateString();

            if ($trackingEnabled && $this->shouldTrackRequest($request, $today)) {
                $visitorHash = $this->anonymousVisitorHash($request, $today);
                $now = now();

                DB::transaction(function () use ($visitorHash, $today, $now): void {
                    DB::table('visitor_counters')->insertOrIgnore([
                        'counter_key' => self::METRIC_KEY,
                        'visits_count' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    $inserted = DB::table('visitor_logs')->insertOrIgnore([
                        'visitor_hash' => $visitorHash,
                        'visit_date' => $today,
                        'first_seen_at' => $now,
                        'last_seen_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    if ($inserted > 0) {
                        DB::table('visitor_counters')
                            ->where('counter_key', self::METRIC_KEY)
                            ->increment('visits_count', 1, ['updated_at' => $now]);
                    }
                }, 3);

                if ($request->hasSession()) {
                    $request->session()->put(self::SESSION_DATE_KEY, $today);
                }
            }

            $count = DB::table('visitor_counters')
                ->where('counter_key', self::METRIC_KEY)
                ->value('visits_count');

            return [
                'available' => true,
                'count' => (int) ($count ?? 0),
                'label' => 'Recorded Visits',
                'description' => 'Database-recorded daily visits (refreshes & bots excluded)',
            ];
        } catch (Throwable $e) {
            Log::warning('SHMS visitor counter database unavailable', [
                'error' => $e->getMessage(),
            ]);

            return [
                'available' => false,
                'count' => null,
                'label' => 'Recorded Visits',
                'description' => 'Visitor count is currently unavailable',
            ];
        }
    }

    /**
     * Determine whether this request represents a genuine non-bot, non-admin,
     * unrecorded public page visit.
     */
    protected function shouldTrackRequest(Request $request, string $today): bool
    {
        if (!$request->isMethod('GET') || $request->expectsJson()) {
            return false;
        }

        // Skip prefetch/prerender/preview probes and explicit skip flags
        $purpose = strtolower((string) $request->header('Purpose', ''));
        $secPurpose = strtolower((string) $request->header('Sec-Purpose', ''));
        $xPurpose = strtolower((string) $request->header('X-Purpose', ''));
        if (
            str_contains($purpose, 'prefetch')
            || str_contains($secPurpose, 'prefetch')
            || str_contains($secPurpose, 'prerender')
            || $xPurpose === 'preview'
            || $request->hasHeader('X-SHMS-Skip-Tracking')
        ) {
            return false;
        }

        // Exclude authenticated administrative/staff sessions
        $user = $request->user();
        if ($user && in_array($user->role, [
            User::ROLE_SUPER_ADMIN,
            User::ROLE_HOSTEL_ADMIN,
            User::ROLE_HOSTEL_WARDEN,
        ], true)) {
            return false;
        }

        // Session-level deduplication prevents repeated refreshes from writing to DB
        if ($request->hasSession() && $request->session()->get(self::SESSION_DATE_KEY) === $today) {
            return false;
        }

        $userAgent = trim((string) $request->userAgent());
        if ($userAgent === '') {
            return false;
        }

        // Exclude crawlers, bots, synthetic monitoring, CLI HTTP clients, and test agents
        if ($this->isBotOrAutomatedTraffic($userAgent)) {
            return false;
        }

        return true;
    }

    /**
     * Detect obvious crawlers, CLI fetchers, headless/browser test automation, and monitoring agents.
     */
    protected function isBotOrAutomatedTraffic(string $userAgent): bool
    {
        $pattern = '/(' . implode('|', [
            'bot',
            'crawl',
            'spider',
            'slurp',
            'mediapartners',
            'adsbot',
            'bingpreview',
            'facebookexternalhit',
            'facebot',
            'twitterbot',
            'linkedinbot',
            'discordbot',
            'telegrambot',
            'whatsapp',
            'slackbot',
            'applebot',
            'duckduckbot',
            'googlebot',
            'yandex',
            'baiduspider',
            'semrush',
            'ahrefs',
            'mj12bot',
            'dotbot',
            'petalbot',
            'screaming frog',
            'lighthouse',
            'pagespeed',
            'gtmetrix',
            'pingdom',
            'uptimerobot',
            'statuscake',
            'headlesschrome',
            'phantomjs',
            'puppeteer',
            'playwright',
            'selenium',
            'webdriver',
            'symfony',
            'curl\/',
            'wget\/',
            'python-requests',
            'python-urllib',
            'httpx',
            'aiohttp',
            'postmanruntime',
            'insomnia',
            'axios\/',
            'node-fetch',
            'undici',
            'go-http-client',
            'libwww-perl',
            'java\/',
            'okhttp',
            'nikto',
            'sqlmap',
            'nmap',
            'masscan',
        ]) . ')/i';

        return preg_match($pattern, $userAgent) === 1;
    }

    /**
     * Build an irreversible HMAC-SHA256 visitor identifier without persisting raw IPs or User-Agents.
     */
    protected function anonymousVisitorHash(Request $request, string $visitDate): string
    {
        $secret = (string) config('app.key', 'shms-anonymous-visitor-key');
        $ip = (string) ($request->ip() ?: '0.0.0.0');
        $ua = mb_substr(trim((string) $request->userAgent()), 0, 160);

        return hash_hmac('sha256', "shms:visit:v1|{$visitDate}|{$ip}|{$ua}", $secret);
    }
}
