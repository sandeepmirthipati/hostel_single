<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Homepage Routes (SHMS)
|--------------------------------------------------------------------------
| Only the public homepage, admission enquiry submission, and an honest
| student-login status redirect are registered in this milestone.
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::post('/admission-enquiry', [HomeController::class, 'submitEnquiry'])->name('enquiry.store');
Route::post('/contact-enquiry', [HomeController::class, 'submitContact'])->name('contact.store');

Route::get('/student-login', function () {
    return redirect()->route('home')->with('portal_notice', true);
})->name('student.login');

Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
