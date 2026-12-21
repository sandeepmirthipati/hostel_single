<?php

use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Portal\PortalDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Homepage Routes (SHMS)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::post('/admission-enquiry', [HomeController::class, 'submitEnquiry'])->name('enquiry.store');
Route::post('/contact-enquiry', [HomeController::class, 'submitContact'])->name('contact.store');

Route::get('/student-login', function () {
    return redirect()->route('home')->with('portal_notice', true);
})->name('student.login');

/*
|--------------------------------------------------------------------------
| Phase 1 Authentication & Password Recovery Routes (Email/Password Only)
|--------------------------------------------------------------------------
*/
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::middleware('guest')->group(function (): void {
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});

/*
|--------------------------------------------------------------------------
| Phase 1 Role-Protected Portal Placeholders & Change Password Routes
|--------------------------------------------------------------------------
| Role dashboards will be built in a later phase; these destinations serve
| as server-verified role landing placeholders with no-cache protection.
*/
Route::middleware(['auth', 'no.cache'])->group(function (): void {
    Route::get('/portal/super-admin', [PortalDashboardController::class, 'show'])
        ->middleware('role:super_admin')
        ->name('portal.super-admin.dashboard');

    Route::get('/portal/hostel-admin', [PortalDashboardController::class, 'show'])
        ->middleware('role:hostel_admin')
        ->name('portal.hostel-admin.dashboard');

    Route::get('/portal/warden', [PortalDashboardController::class, 'show'])
        ->middleware('role:hostel_warden')
        ->name('portal.warden.dashboard');

    Route::get('/portal/student', [PortalDashboardController::class, 'show'])
        ->middleware('role:hostel_student')
        ->name('portal.student.dashboard');

    Route::get('/account/password', [ChangePasswordController::class, 'edit'])
        ->middleware('role:super_admin,hostel_admin,hostel_warden,hostel_student')
        ->name('password.change');

    Route::put('/account/password', [ChangePasswordController::class, 'update'])
        ->middleware('role:super_admin,hostel_admin,hostel_warden,hostel_student')
        ->name('password.change.update');
});
