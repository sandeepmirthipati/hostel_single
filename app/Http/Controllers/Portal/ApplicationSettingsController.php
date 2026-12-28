<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\UpdateApplicationSettingsRequest;
use App\Models\User;
use App\Services\ApplicationSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationSettingsController extends Controller
{
    public function index(Request $request, ApplicationSettingsService $settings): View
    {
        return view('portal.super-admin.application-settings.index', [
            'user' => $request->user(),
            'values' => $settings->all(),
            'defaults' => ApplicationSettingsService::defaults(),
            'bannerStyles' => ApplicationSettingsService::BANNER_STYLES,
            'diagnostics' => $settings->communicationDiagnostics(),
            'effectiveRecipient' => $settings->effectiveEnquiryRecipientEmail(),
            'lastUpdated' => $settings->lastUpdated(),
            'storageAvailable' => $settings->storageAvailable(),
            'hasOverrides' => $settings->overrides() !== [],
        ]);
    }

    public function update(UpdateApplicationSettingsRequest $request, ApplicationSettingsService $settings): RedirectResponse
    {
        if (!$settings->storageAvailable()) {
            return redirect()
                ->route('portal.super-admin.application-settings')
                ->withErrors([
                    'application_settings' => 'Application Settings database storage is not yet migrated. Canonical defaults remain active.',
                ]);
        }

        /** @var User $actor */
        $actor = $request->user();
        $changes = $settings->update($request->validated(), $actor, $request);

        if ($changes === []) {
            return redirect()
                ->route('portal.super-admin.application-settings')
                ->with('status', 'No application setting changes were detected. Active settings remain unchanged.');
        }

        $count = count($changes);

        return redirect()
            ->route('portal.super-admin.application-settings')
            ->with('status', 'Application Settings updated successfully (' . $count . ' setting' . ($count === 1 ? '' : 's') . ' saved).');
    }

    public function reset(Request $request, ApplicationSettingsService $settings): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor !== null && $actor->is_active && $actor->hasRole(User::ROLE_SUPER_ADMIN), 403);

        if (!$settings->storageAvailable()) {
            return redirect()
                ->route('portal.super-admin.application-settings')
                ->withErrors([
                    'application_settings' => 'Application Settings database storage is not yet migrated. Canonical defaults are already active.',
                ]);
        }

        $changes = $settings->reset($actor, $request);

        if ($changes === []) {
            return redirect()
                ->route('portal.super-admin.application-settings')
                ->with('status', 'Application Settings are already set to canonical defaults.');
        }

        $count = count($changes);

        return redirect()
            ->route('portal.super-admin.application-settings')
            ->with('status', 'Application Settings reset to defaults (' . $count . ' setting' . ($count === 1 ? '' : 's') . ' restored).');
    }
}
