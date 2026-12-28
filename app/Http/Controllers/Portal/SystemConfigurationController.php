<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UpdateSystemConfigurationRequest;
use App\Models\User;
use App\Services\SystemConfigurationService;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemConfigurationController extends Controller
{
    public function index(Request $request, SystemConfigurationService $settings): View
    {
        return view('portal.super-admin.system-configuration.index', [
            'user' => $request->user(),
            'values' => $settings->all(),
            'defaults' => SystemConfigurationService::defaults(),
            'dateFormats' => SystemConfigurationService::DATE_FORMATS,
            'timeFormats' => SystemConfigurationService::TIME_FORMATS,
            'perPageOptions' => SystemConfigurationService::PER_PAGE_OPTIONS,
            'timezones' => DateTimeZone::listIdentifiers(),
            'diagnostics' => $settings->diagnostics(),
            'lastUpdated' => $settings->lastUpdated(),
            'storageAvailable' => $settings->storageAvailable(),
            'hasOverrides' => $settings->overrides() !== [],
        ]);
    }

    public function update(UpdateSystemConfigurationRequest $request, SystemConfigurationService $settings): RedirectResponse
    {
        if (!$settings->storageAvailable()) {
            return redirect()
                ->route('portal.super-admin.system-configuration')
                ->withErrors([
                    'configuration' => 'System Configuration database storage is not yet migrated. Canonical defaults remain active.',
                ]);
        }

        /** @var User $actor */
        $actor = $request->user();
        $changes = $settings->update($request->validated(), $actor, $request);

        if ($changes === []) {
            return redirect()
                ->route('portal.super-admin.system-configuration')
                ->with('status', 'No configuration changes were detected. Active settings remain unchanged.');
        }

        $count = count($changes);

        return redirect()
            ->route('portal.super-admin.system-configuration')
            ->with('status', 'System Configuration updated successfully (' . $count . ' setting' . ($count === 1 ? '' : 's') . ' saved).');
    }

    public function reset(Request $request, SystemConfigurationService $settings): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->is_active && $actor->hasRole(User::ROLE_SUPER_ADMIN), 403);

        if (!$settings->storageAvailable()) {
            return redirect()
                ->route('portal.super-admin.system-configuration')
                ->withErrors([
                    'configuration' => 'System Configuration database storage is not yet migrated. Canonical defaults are already active.',
                ]);
        }

        $changes = $settings->reset($actor, $request);

        if ($changes === []) {
            return redirect()
                ->route('portal.super-admin.system-configuration')
                ->with('status', 'System Configuration is already set to canonical defaults.');
        }

        $count = count($changes);

        return redirect()
            ->route('portal.super-admin.system-configuration')
            ->with('status', 'System Configuration reset to defaults (' . $count . ' setting' . ($count === 1 ? '' : 's') . ' restored).');
    }
}
