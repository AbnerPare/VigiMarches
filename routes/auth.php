<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');

    Route::get('deux-facteurs', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('deux-facteurs', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:20,1')->name('two-factor.verify');
    Route::post('deux-facteurs/sms', [TwoFactorChallengeController::class, 'sendSms'])->middleware('throttle:6,1')->name('two-factor.sms');
});

Route::middleware('auth')->prefix('securite')->name('security.')->group(function () {
    Route::get('/', [TwoFactorSettingsController::class, 'show'])->name('show');
    Route::post('double-authentification', [TwoFactorSettingsController::class, 'begin'])->name('begin');
    Route::post('double-authentification/confirmer', [TwoFactorSettingsController::class, 'confirm'])->middleware('throttle:10,1')->name('confirm');
    Route::post('double-authentification/codes', [TwoFactorSettingsController::class, 'regenerateCodes'])->middleware('throttle:6,1')->name('codes');
    Route::delete('double-authentification', [TwoFactorSettingsController::class, 'disable'])->middleware('throttle:6,1')->name('disable');
    Route::post('telephone', [TwoFactorSettingsController::class, 'sendPhoneCode'])->middleware('throttle:6,1')->name('phone');
    Route::post('telephone/confirmer', [TwoFactorSettingsController::class, 'confirmPhone'])->middleware('throttle:10,1')->name('phone.confirm');
    Route::delete('telephone', [TwoFactorSettingsController::class, 'removePhone'])->name('phone.remove');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
