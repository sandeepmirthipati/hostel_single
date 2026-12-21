<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function showForgotForm(): View
    {
        return view('auth.forgot-password', [
            'smtpConfigured' => $this->isSmtpConfigured(),
            'mailDriver' => (string) config('mail.default', 'log'),
        ]);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:120'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'forgot-password:' . Str::transliterate($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => "Too many password reset requests. Please try again in {$seconds} seconds."]);
        }

        // Prevent reset tokens from being written into production log files when MAIL_MAILER=log.
        if (app()->isProduction() && config('mail.default') === 'log') {
            Log::warning('SHMS password reset blocked in production because MAIL_MAILER=log is configured.');
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Password reset email delivery is not configured for production yet. Please contact the Hostel Admin desk.']);
        }

        RateLimiter::hit($throttleKey, 60);

        $user = User::where('email', $email)->first();

        // Only dispatch reset links for existing active accounts, while always returning an identical neutral response.
        if ($user && $user->is_active) {
            $status = Password::broker()->sendResetLink(['email' => $email]);

            if ($status === Password::RESET_THROTTLED) {
                return back()
                    ->withInput($request->only('email'))
                    ->withErrors(['email' => 'Please wait a moment before requesting another password reset link.']);
            }
        }

        return back()->with('status', 'If an active account matches that email address, a password reset link has been sent.');
    }

    public function showResetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:120'],
            'password' => [
                'required',
                'string',
                'confirmed',
                PasswordRule::min(8)->letters()->numbers(),
            ],
        ]);

        $status = Password::broker()->reset(
            [
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))
                        ->where('user_id', $user->id)
                        ->delete();
                }

                event(new PasswordReset($user));

                Log::info('SHMS password reset completed', [
                    'user_id' => $user->id,
                    'role' => $user->role,
                ]);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'Your password has been reset successfully. Please sign in with your new password.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }

    private function isSmtpConfigured(): bool
    {
        return config('mail.default') === 'smtp'
            && !empty(config('mail.mailers.smtp.host'))
            && config('mail.mailers.smtp.host') !== '127.0.0.1';
    }
}
