<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\SupabaseAuth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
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
        // Akun yang dibuat saat server email mati: kepemilikan emailnya belum terbukti.
        $emailUnverified = ! empty($supabaseUser['user_metadata']['email_unverified']);

        // Cocokkan lewat id Supabase; akun lama (sebelum Supabase Auth) disambungkan lewat email,
        // tetapi hanya kalau emailnya benar-benar sudah dikonfirmasi lewat email.
        $user = User::where('supabase_id', $supabaseUser['id'])->first()
            ?? ($emailUnverified ? null : User::where('email', $email)->whereNull('supabase_id')->first())
            ?? new User;

        if (User::where('email', $email)->when($user->exists, fn ($q) => $q->whereKeyNot($user->getKey()))->exists()) {
            throw ValidationException::withMessages(['email' => 'Email ini sudah dipakai akun lain.']);
        }

        $user->forceFill([
            'supabase_id' => $supabaseUser['id'],
            'email' => $email,
            'name' => $user->name ?: ($supabaseUser['user_metadata']['name'] ?? Str::before($email, '@')),
            // Tanpa email_verified_at, akun tidak bisa menjadi admin (lihat User::isAdmin).
            'email_verified_at' => $user->email_verified_at ?? ($emailUnverified ? null : now()),
        ])->save();

        Auth::login($user, $data['remember'] ?? false);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Cadangan pendaftaran saat Supabase gagal mengirim email konfirmasi (SMTP mati/diblokir).
     * Server mencoba daftar biasa lebih dulu; akun tanpa email hanya dibuat kalau Supabase memang gagal mengirim email.
     * Sukses: browser lalu login dengan supabase.auth.signInWithPassword seperti biasa.
     */
    public function registerWithoutEmail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        $result = SupabaseAuth::signUp($data['email'], $data['password'], $data['name'], url('/login'));

        if ($result === 'sent') {
            // Email ternyata sudah bisa dikirim lagi: pakai alur konfirmasi biasa.
            throw ValidationException::withMessages(['status' => 'confirmation_sent']);
        }
        if ($result !== 'mail_failed') {
            throw ValidationException::withMessages(['email' => $result]);
        }

        $created = SupabaseAuth::createUserWithoutEmail($data['email'], $data['password'], $data['name']);
        if (is_string($created)) {
            throw ValidationException::withMessages(['email' => $created]);
        }

        Log::warning('Akun dibuat tanpa email konfirmasi karena mailer Supabase gagal.', ['supabase_id' => $created['id'] ?? null]);

        return back();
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
