<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SupabaseAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupabaseSessionController extends Controller
{
    /**
     * Browser sudah login ke Supabase Auth dan mengirim access token-nya.
     * Token diverifikasi ke Supabase, lalu user Laravel yang sesuai dibuat/diperbarui dan diloginkan.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'access_token' => ['required', 'string', 'max:8192'],
            'remember' => ['boolean'],
        ]);

        $supabaseUser = SupabaseAuth::user($data['access_token']);
        if (! $supabaseUser) {
            throw ValidationException::withMessages(['email' => 'Sesi login tidak valid atau sudah kedaluwarsa. Silakan masuk lagi.']);
        }
        if (empty($supabaseUser['email_confirmed_at'])) {
            throw ValidationException::withMessages(['email' => 'Email belum dikonfirmasi. Klik link konfirmasi di emailmu dulu.']);
        }

        $email = strtolower($supabaseUser['email']);
        // Cocokkan lewat id Supabase; akun lama (sebelum Supabase Auth) disambungkan lewat email yang sudah dikonfirmasi.
        $user = User::where('supabase_id', $supabaseUser['id'])->first()
            ?? User::where('email', $email)->whereNull('supabase_id')->first()
            ?? new User;

        if (User::where('email', $email)->when($user->exists, fn ($q) => $q->whereKeyNot($user->getKey()))->exists()) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah dipakai akun lain.']);
        }

        $user->forceFill([
            'supabase_id' => $supabaseUser['id'],
            'email' => $email,
            'name' => $user->name ?: ($supabaseUser['user_metadata']['name'] ?? Str::before($email, '@')),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        Auth::login($user, $data['remember'] ?? false);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Keluar dari sesi Laravel. Browser juga memanggil supabase.auth.signOut() sebelum ini.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
