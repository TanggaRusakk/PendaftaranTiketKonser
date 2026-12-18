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
