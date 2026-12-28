<?php

use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Portal\ApplicationSettingsController;
use App\Http\Controllers\Portal\AuditLogController;
use App\Http\Controllers\Portal\HostelAdminManagementController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\SuperAdminDashboardController;
use App\Http\Controllers\Portal\SystemConfigurationController;
use App\Http\Controllers\Portal\UserManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Homepage Routes (SHMS)
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::post('/admission-enquiry', [HomeController::class, 'submitEnquiry'])
    ->middleware('throttle:10,1')
    ->name('enquiry.store');
Route::post('/contact-enquiry', [HomeController::class, 'submitContact'])
    ->middleware('throttle:10,1')
    ->name('contact.store');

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
    Route::prefix('portal/super-admin')
        ->middleware('role:super_admin')
        ->name('portal.super-admin.')
        ->group(function (): void {
            Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
            Route::get('/hostel-admins', [HostelAdminManagementController::class, 'index'])->name('hostel-admins');
            Route::get('/hostel-admins/create', [HostelAdminManagementController::class, 'create'])->name('hostel-admins.create');
            Route::post('/hostel-admins', [HostelAdminManagementController::class, 'store'])->name('hostel-admins.store');
            Route::get('/hostel-admins/{hostelAdmin}/edit', [HostelAdminManagementController::class, 'edit'])->name('hostel-admins.edit');
            Route::put('/hostel-admins/{hostelAdmin}', [HostelAdminManagementController::class, 'update'])->name('hostel-admins.update');
            Route::patch('/hostel-admins/{hostelAdmin}/status', [HostelAdminManagementController::class, 'toggleStatus'])->name('hostel-admins.toggle-status');
            Route::get('/users', [UserManagementController::class, 'index'])->name('users');
            Route::get('/users/{targetUser}', [UserManagementController::class, 'show'])->whereNumber('targetUser')->name('users.show');
            Route::patch('/users/{targetUser}/status', [UserManagementController::class, 'toggleStatus'])->whereNumber('targetUser')->name('users.toggle-status');
            Route::get('/system-configuration', [SystemConfigurationController::class, 'index'])->name('system-configuration');
            Route::put('/system-configuration', [SystemConfigurationController::class, 'update'])->name('system-configuration.update');
            Route::post('/system-configuration/reset', [SystemConfigurationController::class, 'reset'])->name('system-configuration.reset');
            Route::get('/application-settings', [ApplicationSettingsController::class, 'index'])->name('application-settings');
            Route::put('/application-settings', [ApplicationSettingsController::class, 'update'])->name('application-settings.update');
            Route::post('/application-settings/reset', [ApplicationSettingsController::class, 'reset'])->name('application-settings.reset');
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs');
            Route::get('/audit-logs/{auditLog}', [AuditLogController::class, 'show'])->whereNumber('auditLog')->name('audit-logs.show');
            Route::get('/backups', [SuperAdminDashboardController::class, 'backups'])->name('backups');
            Route::get('/profile', [SuperAdminDashboardController::class, 'profile'])->name('profile');
        });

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
