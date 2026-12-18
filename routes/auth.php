<?php

use App\Http\Controllers\Auth\SupabaseSessionController;
use Illuminate\Support\Facades\Route;

// Login, daftar, dan reset password dikerjakan Supabase Auth di browser (lihat resources/js/pages/auth).
// Laravel hanya menerima access token Supabase yang sudah diverifikasi lalu membuat sesi.
Route::middleware('guest')->group(function () {
    Route::inertia('register', 'auth/Register')->name('register');
    Route::inertia('login', 'auth/Login')->name('login');
    Route::inertia('forgot-password', 'auth/ForgotPassword')->name('password.request');

    Route::post('auth/supabase', [SupabaseSessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('auth.supabase');

    // Cadangan kalau email konfirmasi Supabase gagal terkirim.
    Route::post('auth/supabase/register-without-email', [SupabaseSessionController::class, 'registerWithoutEmail'])
        ->middleware('throttle:5,1')
        ->name('auth.register-without-email');
});

// Link dari email reset password Supabase membawa sesi pemulihan; halaman ini bisa dibuka login maupun tidak.
Route::inertia('reset-password', 'auth/ResetPassword')->name('password.reset');

Route::post('logout', [SupabaseSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
