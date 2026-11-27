import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import type { SupabaseClient } from '@supabase/supabase-js';
import { onMounted, onUnmounted, ref } from 'vue';

export type TicketChange = {
    event: 'INSERT' | 'UPDATE' | 'DELETE';
    payload: { id: number; booking_code: string; ticket_tier: string; quantity: number; status: string };
};

let client: SupabaseClient | null = null;

/**
 * Subscribe ke channel Supabase Realtime `concert-tickets`.
 * Isinya di-broadcast oleh trigger database (lihat migration setup_supabase_rls_and_realtime).
 */
export function useTicketRealtime(onChange: (change: TicketChange) => void) {
    const status = ref<'off' | 'connecting' | 'live' | 'error'>('off');
    const page = usePage<SharedData>();
    let channel: ReturnType<SupabaseClient['channel']> | null = null;
    let unmounted = false;

    onMounted(async () => {
        const { url, key } = page.props.supabase ?? {};
        if (!url || !key) return; // Supabase belum dikonfigurasi (mis. lokal pakai SQLite)

        status.value = 'connecting';
        // Lazy-load supaya halaman tidak menunggu library realtime (~60 kB gzip).
        const { createClient } = await import('@supabase/supabase-js');
        if (unmounted) return;
        client ??= createClient(url, key, { auth: { persistSession: false } });
        channel = client
            .channel('concert-tickets')
            .on('broadcast', { event: '*' }, (msg) => onChange({ event: msg.event as TicketChange['event'], payload: msg.payload }))
            .subscribe((s) => {
                console.log('Supabase channel status:', s);
                status.value = s === 'SUBSCRIBED' ? 'live' : s === 'CLOSED' ? 'off' : s === 'CHANNEL_ERROR' || s === 'TIMED_OUT' ? 'error' : status.value;
            });
    });

    onUnmounted(() => {
        unmounted = true;
        if (channel) client?.removeChannel(channel);
    });

    return { status };
}
