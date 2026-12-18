<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Jembatan ke Supabase Auth. Login, daftar, dan password dikelola Supabase Auth di browser;
 * Laravel hanya memverifikasi access token-nya ke Supabase sebelum membuat sesi Laravel.
 */
class SupabaseAuth
{
    private static function baseUrl(): string
    {
        return rtrim((string) config('services.supabase.url'), '/');
    }

    /**
     * Data user Supabase pemilik access token, atau null kalau token tidak valid/kedaluwarsa.
     *
     * @return array<string, mixed>|null
     */
    public static function user(string $accessToken): ?array
    {
        if (! self::baseUrl()) {
            return null;
        }

        try {
            $response = Http::acceptJson()
                ->timeout(10)
                ->withHeaders(['apikey' => config('services.supabase.publishable_key')])
                ->withToken($accessToken)
                ->get(self::baseUrl().'/auth/v1/user');
        } catch (ConnectionException $e) {
            Log::warning('Supabase Auth tidak bisa dihubungi: '.$e->getMessage());

            return null;
        }

        return $response->ok() && $response->json('id') ? $response->json() : null;
    }

    /**
     * Daftar lewat Supabase Auth dari server (sama dengan supabase.auth.signUp di browser).
     * Mengembalikan 'sent' (berhasil, email konfirmasi terkirim), 'mail_failed' (Supabase gagal mengirim email),
     * atau pesan error lain dari Supabase.
     */
    public static function signUp(string $email, string $password, string $name, string $redirectTo): string
    {
        try {
            $response = Http::acceptJson()
                ->timeout(20)
                ->withHeaders(['apikey' => config('services.supabase.publishable_key')])
                ->post(self::baseUrl().'/auth/v1/signup?redirect_to='.urlencode($redirectTo), [
                    'email' => $email,
                    'password' => $password,
                    'data' => ['name' => $name],
                ]);
        } catch (ConnectionException $e) {
            return 'Supabase Auth tidak bisa dihubungi. Coba lagi sebentar.';
        }

        if ($response->successful()) {
            return 'sent';
        }

        $message = (string) ($response->json('msg') ?? $response->json('message') ?? $response->json('error_description') ?? 'Pendaftaran gagal.');

        return str_contains(strtolower($message), 'error sending') ? 'mail_failed' : $message;
    }

    /**
     * Buat akun Supabase yang langsung aktif tanpa email konfirmasi (Admin API, butuh SUPABASE_SECRET_KEY).
     * Hanya dipakai saat server email mati. user_metadata.email_unverified menandai bahwa kepemilikan email
     * belum terbukti, sehingga akun ini tidak bisa menjadi admin atau menyambung ke akun lama.
     *
     * @return array<string, mixed>|string data user, atau pesan error
     */
    public static function createUserWithoutEmail(string $email, string $password, string $name): array|string
    {
        $secret = config('services.supabase.secret_key');
        if (! $secret) {
            return 'Email konfirmasi tidak bisa dikirim saat ini. Silakan coba lagi nanti.';
        }

        try {
            $response = Http::acceptJson()
                ->timeout(20)
                ->withHeaders(['apikey' => $secret])
                ->withToken($secret)
                ->post(self::baseUrl().'/auth/v1/admin/users', [
                    'email' => $email,
                    'password' => $password,
                    'email_confirm' => true,
                    'user_metadata' => ['name' => $name, 'email_unverified' => true],
                ]);
        } catch (ConnectionException $e) {
            return 'Supabase Auth tidak bisa dihubungi. Coba lagi sebentar.';
        }

        if ($response->successful()) {
            return $response->json();
        }

        $message = strtolower((string) ($response->json('msg') ?? $response->json('message') ?? ''));

        return str_contains($message, 'already') || str_contains($message, 'exists')
            ? 'Email ini sudah terdaftar. Silakan masuk.'
            : 'Pendaftaran gagal. Silakan coba lagi nanti.';
    }

    /**
     * Hapus akun di Supabase Auth. Butuh SUPABASE_SECRET_KEY (hanya di server);
     * tanpa itu akun Supabase dibiarkan dan fungsi ini mengembalikan false.
     */
    public static function deleteUser(string $supabaseId): bool
    {
        $secret = config('services.supabase.secret_key');
        if (! $secret || ! self::baseUrl()) {
            return false;
        }

        try {
            return Http::acceptJson()
                ->timeout(10)
                ->withHeaders(['apikey' => $secret])
                ->withToken($secret)
                ->delete(self::baseUrl().'/auth/v1/admin/users/'.$supabaseId)
                ->successful();
        } catch (ConnectionException $e) {
            Log::warning('Gagal menghapus akun Supabase: '.$e->getMessage());

            return false;
        }
    }
}
