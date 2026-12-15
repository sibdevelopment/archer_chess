<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\GoogleStaffLoginController;
use App\Http\Controllers\Admin\StaffGoogleAccountController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
                ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
                ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::middleware('throttle:20,1')->group(function () {
        Route::get('auth/google', [GoogleStaffLoginController::class, 'redirect'])->name('google.staff.redirect');
        Route::get('auth/google/callback', [GoogleStaffLoginController::class, 'callback'])->name('google.staff.callback');
    });

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
                ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
                ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
                ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
                ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('admin/staff-google-accounts', [StaffGoogleAccountController::class, 'index'])->name('staff-google-accounts.index');
    Route::put('admin/staff-google-accounts/{staffId}', [StaffGoogleAccountController::class, 'update'])->whereNumber('staffId')->name('staff-google-accounts.update');
    Route::delete('admin/staff-google-accounts/{staffId}', [StaffGoogleAccountController::class, 'destroy'])->whereNumber('staffId')->name('staff-google-accounts.destroy');

    Route::get('verify-email', EmailVerificationPromptController::class)
                ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
                ->middleware(['signed', 'throttle:6,1'])
                ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
                ->middleware('throttle:6,1')
                ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
                ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
                ->name('logout');
});

Route::get('/student/login', [AuthenticatedSessionController::class ,'studentLoginPage'])->name('student.login');
Route::post('/student/login/store', [AuthenticatedSessionController::class ,'studentLogin'])->name('student.login.store');


Route::get('/coach/login', [AuthenticatedSessionController::class, 'coachLoginPage'])
    ->name('coach.login')
    ->middleware('auth'); // admin must be logged in
