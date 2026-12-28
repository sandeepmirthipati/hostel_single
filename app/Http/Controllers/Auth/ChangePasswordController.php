<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ChangePasswordController extends Controller
{
    public function edit(): View
    {
        /** @var User $user */
        $user = Auth::user();

        return view('portal.change-password', [
            'user' => $user,
            'roleLabel' => LoginController::roleLabel($user->role),
        ]);
    }

    public function update(ChangePasswordRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        /** @var User $user */
        $user = $request->user();

        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors([
                'password' => 'Your new password must be different from your current password.',
            ]);
        }

        $currentSessionId = $request->session()->getId();

        DB::transaction(function () use ($user, $validated, $currentSessionId): void {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            // Rotate password hash for recaller/OtherDeviceLogout and invalidate other devices.
            Auth::logoutOtherDevices($validated['password']);

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->where('id', '!=', $currentSessionId)
                    ->delete();
            }
        });

        $guard = Auth::guard();
        $updatedAuthPassword = (string) $user->fresh()->getAuthPassword();
        $sessionPasswordHash = $guard instanceof SessionGuard
            ? $guard->hashPasswordForCookie($updatedAuthPassword)
            : $updatedAuthPassword;

        $request->session()->put('password_hash_' . Auth::getDefaultDriver(), $sessionPasswordHash);
        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        Log::info('SHMS user changed account password', [
            'user_id' => $user->id,
            'role' => $user->role,
        ]);

        return redirect()
            ->route('password.change')
            ->with('status', 'Your password has been updated and other active sessions have been signed out.');
    }
}
