<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LoginController extends Controller
{
    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:120'],
            'password' => ['required', 'string', 'min:4', 'max:255'],
            'selected_role' => ['nullable', 'string', Rule::in(User::ROLES)],
            'remember' => ['nullable', 'boolean'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['email']) . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $msg = "Too many login attempts. Please try again in {$seconds} seconds.";
            return $this->errorResponse($request, $msg, 429);
        }

        $remember = (bool) ($validated['remember'] ?? false);

        if (!Auth::attempt(['email' => $validated['email'], 'password' => $validated['password']], $remember)) {
            RateLimiter::hit($throttleKey, 60);
            return $this->errorResponse($request, 'These credentials do not match our records.', 422);
        }

        /** @var User $user */
        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::hit($throttleKey, 60);

            return $this->errorResponse($request, 'This account is currently inactive. Please contact hostel administration.', 403);
        }

        // Role selection in the UI is an interface choice; the database role is the security boundary.
        if (!empty($validated['selected_role']) && $user->role !== $validated['selected_role']) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::hit($throttleKey, 60);

            return $this->errorResponse($request, 'These credentials do not match the selected role.', 403);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $roleLabels = [
            User::ROLE_SUPER_ADMIN => 'Super Admin',
            User::ROLE_HOSTEL_ADMIN => 'Hostel Admin',
            User::ROLE_HOSTEL_WARDEN => 'Hostel Warden',
            User::ROLE_HOSTEL_STUDENT => 'Hostel Student',
        ];

        $roleLabel = $roleLabels[$user->role] ?? 'User';

        if ($request->expectsJson()) {
            return response()->json([
                'authenticated' => true,
                'role' => $user->role,
                'role_label' => $roleLabel,
                'dashboard_pending' => true,
                'message' => "Signed in as {$roleLabel}. Role-specific dashboard destinations are scheduled for the next milestone.",
            ]);
        }

        return redirect()->route('home')->with('auth_status', [
            'role_label' => $roleLabel,
            'message' => "Signed in as {$roleLabel}. Role-specific dashboard destinations are scheduled for the next milestone.",
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function errorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => ['email' => [$message]],
            ], $status);
        }

        return redirect()
            ->route('home')
            ->with('portal_notice', true)
            ->withErrors(['email' => $message])
            ->withInput($request->only('email', 'selected_role', 'remember'));
    }
}
