<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\SystemConfigurationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function showLoginForm(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if ($user instanceof User && $user->is_active) {
            return redirect()->to($this->dashboardRouteFor($user));
        }

        return view('auth.login', [
            'selectedRole' => $request->query('role', old('selected_role', '')),
        ]);
    }

    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:120'],
            'password' => ['required', 'string', 'min:4', 'max:255'],
            'selected_role' => ['nullable', 'string', Rule::in(User::ROLES)],
            'remember' => ['nullable', 'boolean'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['email']) . '|' . $request->ip());

        // Admin-configurable throttling (3-10 attempts, 30-900s); defaults equal the original 5 / 60s.
        $policy = app(SystemConfigurationService::class);
        $maxAttempts = $policy->loginMaxAttempts();
        $decaySeconds = $policy->loginLockoutSeconds();

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $msg = "Too many login attempts. Please try again in {$seconds} seconds.";
            return $this->errorResponse($request, $msg, 429);
        }

        $remember = (bool) ($validated['remember'] ?? false);

        if (!Auth::attempt(['email' => $validated['email'], 'password' => $validated['password']], $remember)) {
            RateLimiter::hit($throttleKey, $decaySeconds);
            return $this->errorResponse($request, 'These credentials do not match our records.', 422);
        }

        /** @var User $user */
        $user = Auth::user();

        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::hit($throttleKey, $decaySeconds);

            return $this->errorResponse($request, 'This account is currently inactive. Please contact hostel administration.', 403);
        }

        // Role selection in the UI is an interface choice; the database role is the security boundary.
        if (!empty($validated['selected_role']) && $user->role !== $validated['selected_role']) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            RateLimiter::hit($throttleKey, $decaySeconds);

            return $this->errorResponse($request, 'These credentials do not match the selected role.', 403);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $roleLabel = self::roleLabel($user->role);
        $redirectTo = $this->dashboardRouteFor($user);

        if ($request->expectsJson()) {
            return response()->json([
                'authenticated' => true,
                'role' => $user->role,
                'role_label' => $roleLabel,
                'dashboard_pending' => true,
                'redirect_to' => $redirectTo,
                'message' => "Signed in as {$roleLabel}. Redirecting to your portal destination.",
            ]);
        }

        return redirect()->to($redirectTo)->with('auth_status', [
            'role_label' => $roleLabel,
            'message' => "Signed in as {$roleLabel}.",
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function dashboardRouteFor(User $user): string
    {
        return match ($user->role) {
            User::ROLE_SUPER_ADMIN => route('portal.super-admin.dashboard'),
            User::ROLE_HOSTEL_ADMIN => route('portal.hostel-admin.dashboard'),
            User::ROLE_HOSTEL_WARDEN => route('portal.warden.dashboard'),
            default => route('portal.student.dashboard'),
        };
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            User::ROLE_SUPER_ADMIN => 'Super Admin',
            User::ROLE_HOSTEL_ADMIN => 'Hostel Admin',
            User::ROLE_HOSTEL_WARDEN => 'Hostel Warden',
            User::ROLE_HOSTEL_STUDENT => 'Hostel Student',
            default => 'User',
        };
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
            ->route('login')
            ->withErrors(['email' => $message])
            ->withInput($request->only('email', 'selected_role', 'remember'));
    }
}
