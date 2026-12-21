<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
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

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();

        // Force-rehash with the new password to rotate password_hash_web cleanly
        // and trigger Laravel's OtherDeviceLogout / AuthenticateSession invalidation.
        Auth::logoutOtherDevices($validated['password']);
        $request->session()->put('password_hash_' . Auth::getDefaultDriver(), $user->fresh()->getAuthPassword());

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        $request->session()->regenerate();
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
