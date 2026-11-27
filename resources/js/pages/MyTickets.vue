<script setup lang="ts">
import { useTicketRealtime } from '@/composables/useTicketRealtime';
import SiteLayout from '@/layouts/SiteLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarDays, MapPin } from 'lucide-vue-next';

type Ticket = {
    id: number;
    booking_code: string;
    full_name: string;
    ticket_tier: string;
    quantity: number;
    total_price: number;
    status: string;
    created_at: string;
};

const props = defineProps<{
    event: { title: string; date: string; venue: string; tiers: { id: string; name: string }[] };
    tickets: Ticket[];
}>();

const tierName = (id: string) => props.event.tiers.find((t) => t.id === id)?.name ?? id;
const rupiah = (n: number) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n);
const orderedAt = (iso: string) => new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

const STATUS: Record<string, { label: string; cls: string }> = {
    CONFIRMED: { label: 'Terkonfirmasi', cls: 'bg-[#e7f2eb] text-[#35644c]' },
    PENDING: { label: 'Menunggu', cls: 'bg-[#fbeedc] text-[#8a5a1f]' },
    CANCELLED: { label: 'Dibatalkan', cls: 'bg-[#f7e3e3] text-[#8f3f45]' },
};

// Status yang diubah admin langsung terlihat tanpa refresh.
useTicketRealtime(() => router.reload({ only: ['tickets'] }));
</script>

<template>
    <Head title="Tiket saya" />

    <SiteLayout>
        <div class="mx-auto max-w-4xl px-5 py-12 lg:px-8 lg:py-16">
            <h1 class="font-serif text-4xl text-[#49365d]">Tiket saya</h1>
            <p class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-muted-foreground">
                <span><CalendarDays class="mr-1.5 inline h-4 w-4 text-primary" />{{ event.date }}</span>
                <span><MapPin class="mr-1.5 inline h-4 w-4 text-primary" />{{ event.venue }}</span>
            </p>

            <div v-if="!tickets.length" class="mt-10 rounded-2xl border border-dashed border-[#d9c8c0] bg-card p-8 text-center">
                <p class="font-semibold text-[#49365d]">Kamu belum memesan tiket.</p>
                <p class="mt-2 text-sm text-muted-foreground">Pesanan yang kamu buat dengan akun ini akan muncul di sini beserta kode booking-nya.</p>
                <Link
                    :href="route('order')"
                    class="mt-6 inline-block rounded-xl bg-primary px-5 py-3 font-bold text-primary-foreground transition hover:bg-[#855968]"
                    >Pesan tiket</Link
                >
            </div>

            <ul v-else class="mt-10 space-y-4">
                <li v-for="t in tickets" :key="t.id">
                    <Link
                        :href="route('ticket.show', t.booking_code)"
                        class="grid gap-4 rounded-2xl border border-border bg-card p-5 transition hover:border-primary sm:grid-cols-[1fr_auto] sm:items-center"
                    >
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-lg font-bold tracking-wider text-[#49365d]">{{ t.booking_code }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold" :class="STATUS[t.status]?.cls">{{
                                    STATUS[t.status]?.label ?? t.status
                                }}</span>
                            </div>
                            <p class="mt-2 text-sm text-muted-foreground">
                                {{ tierName(t.ticket_tier) }} · {{ t.quantity }} tiket · atas nama {{ t.full_name }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">Dipesan {{ orderedAt(t.created_at) }}</p>
                        </div>
                        <div class="sm:text-right">
                            <p class="font-bold text-primary">{{ rupiah(t.total_price) }}</p>
                            <p class="mt-1 text-sm font-semibold text-[#49365d]">Lihat e-ticket</p>
                        </div>
                    </Link>
                </li>
            </ul>
        </div>
    </SiteLayout>
</template>
