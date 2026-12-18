<?php

use App\Http\Controllers\Auth\SupabaseSessionController;
use Illuminate\Support\Facades\Route;

// Login dan daftar dikerjakan Supabase Auth di browser (lihat resources/js/pages/auth).
// Laravel hanya menerima access token Supabase yang sudah diverifikasi lalu membuat sesi.
// Tidak ada fitur yang mengirim email (lupa password/konfirmasi email) karena mailer dihapus.
Route::middleware('guest')->group(function () {
    Route::inertia('register', 'auth/Register')->name('register');
    Route::inertia('login', 'auth/Login')->name('login');

    Route::post('auth/supabase', [SupabaseSessionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('auth.supabase');
});

Route::post('logout', [SupabaseSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
