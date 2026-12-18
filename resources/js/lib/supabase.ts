import type { SharedData } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import type { SupabaseClient } from '@supabase/supabase-js';

let client: Promise<SupabaseClient> | null = null;

// Satu client Supabase (publishable key) untuk Auth dan Realtime. Library dimuat saat pertama dibutuhkan.
export function getSupabase(config: SharedData['supabase']): Promise<SupabaseClient> {
    if (!config?.url || !config?.key) {
        return Promise.reject(new Error('Supabase belum dikonfigurasi (SUPABASE_URL / SUPABASE_PUBLISHABLE_KEY).'));
    }
    return (client ??= import('@supabase/supabase-js').then(({ createClient }) =>
        createClient(config.url!, config.key!, { realtime: { params: { eventsPerSecond: 10 } } }),
    ));
}

export function useSupabase() {
    const page = usePage<SharedData>();
    return () => getSupabase(page.props.supabase);
}

// Serahkan access token Supabase ke Laravel; Laravel memverifikasinya lalu membuat sesi (SupabaseSessionController).
export function startLaravelSession(
    accessToken: string,
    remember: boolean,
    options: { onError?: (message: string) => void; onFinish?: () => void } = {},
) {
    router.post(
        route('auth.supabase'),
        { access_token: accessToken, remember },
        {
            onError: (errors) => options.onError?.(errors.email ?? errors.access_token ?? 'Gagal masuk. Silakan coba lagi.'),
            onFinish: () => options.onFinish?.(),
        },
    );
}

const MESSAGES: Record<string, string> = {
    'Invalid login credentials': 'Email atau password salah.',
    'Email not confirmed': 'Email belum dikonfirmasi. Buka email dari kami lalu klik link konfirmasinya.',
    'User already registered': 'Email ini sudah terdaftar. Silakan masuk.',
    'Auth session missing!': 'Sesi login Supabase sudah habis. Silakan keluar lalu masuk lagi.',
    'New password should be different from the old password.': 'Password baru harus berbeda dari password lama.',
};

// Supabase gagal mengirim email (SMTP mati/diblokir), mis. "Error sending confirmation email" / "Error sending recovery email".
export const isMailFailure = (e: { message: string }) => /error sending .*email/i.test(e.message);

export const authMessage = (e: { message: string }) =>
    MESSAGES[e.message] ??
    (isMailFailure(e)
        ? 'Email dari kami sedang tidak bisa dikirim. Coba lagi nanti atau hubungi panitia.'
        : /rate limit/i.test(e.message)
          ? 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'
          : e.message);
