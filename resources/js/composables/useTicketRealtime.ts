import { getSupabase } from '@/lib/supabase';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/vue3';
import type { RealtimeChannel, SupabaseClient } from '@supabase/supabase-js';
import { onMounted, onUnmounted, ref } from 'vue';

export type TicketChange = {
    eventType: 'INSERT' | 'UPDATE' | 'DELETE';
    new: { id: number; total: number; last_event: 'INSERT' | 'UPDATE' | 'DELETE' | null; updated_at: string };
};

/**
 * Realtime sesuai materi: subscribe `postgres_changes` pada tabel yang sudah di-"Enable Realtime".
 * Tabel yang dipantau adalah ticket_activity (hanya angka, tanpa data pemesan), diisi trigger dari concert_tickets.
 */
export function useTicketRealtime(onChange: (change: TicketChange) => void) {
    const status = ref<'off' | 'connecting' | 'live' | 'error'>('off');
    const page = usePage<SharedData>();
    let client: SupabaseClient | null = null;
    let channel: RealtimeChannel | null = null;
    let unmounted = false;

    onMounted(async () => {
        if (!page.props.supabase?.url) return; // Supabase belum dikonfigurasi (mis. lokal pakai SQLite)

        status.value = 'connecting';
        client = await getSupabase(page.props.supabase);
        if (unmounted) return;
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
