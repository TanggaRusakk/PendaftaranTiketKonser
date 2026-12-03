import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import type { SupabaseClient } from '@supabase/supabase-js';
import { onMounted, onUnmounted, ref } from 'vue';

export type TicketChange = {
    eventType: 'INSERT' | 'UPDATE' | 'DELETE';
    new: { id: number; total: number; last_event: 'INSERT' | 'UPDATE' | 'DELETE' | null; updated_at: string };
};

let client: SupabaseClient | null = null;

/**
 * Realtime sesuai materi: subscribe `postgres_changes` pada tabel yang sudah di-"Enable Realtime".
 * Tabel yang dipantau adalah ticket_activity (hanya angka, tanpa data pemesan), diisi trigger dari concert_tickets.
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
        client ??= createClient(url, key, {
            auth: { persistSession: false },
            realtime: { params: { eventsPerSecond: 10 } },
        });
        channel = client
            .channel('realtime-ticket-activity')
            .on('postgres_changes', { event: '*', schema: 'public', table: 'ticket_activity' }, (payload) => {
                console.log('Realtime Event:', payload.eventType, payload.new);
                onChange(payload as unknown as TicketChange);
            })
            .subscribe((s) => {
                console.log('Supabase channel status:', s);
                status.value =
                    s === 'SUBSCRIBED' ? 'live' : s === 'CLOSED' ? 'off' : s === 'CHANNEL_ERROR' || s === 'TIMED_OUT' ? 'error' : status.value;
            });
    });

    onUnmounted(() => {
        unmounted = true;
        if (channel) client?.removeChannel(channel);
    });

    return { status };
}
