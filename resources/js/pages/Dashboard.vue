<script setup lang="ts">
import { Input } from '@/components/ui/input';
import { useTicketRealtime, type TicketChange } from '@/composables/useTicketRealtime';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { Trash2 } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

type Ticket = {
    id: number;
    booking_code: string;
    full_name: string;
    email: string;
    phone: string;
    ticket_tier: string;
    quantity: number;
    total_price: number;
    payment_method: string;
    status: string;
    notes: string | null;
    created_at: string;
};

const props = defineProps<{
    isAdmin: boolean;
    tickets?: Ticket[];
    stats?: { orders: number; tickets: number; revenue: number };
    filters?: { search?: string; tier?: string; status?: string };
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

const TIERS: Record<string, string> = { vip: 'VIP', festival: 'Festival', cat1: 'CAT 1', cat2: 'CAT 2' };
const STATUSES = ['CONFIRMED', 'PENDING', 'CANCELLED'];
const STATUS_CLASS: Record<string, string> = {
    CONFIRMED: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
    PENDING: 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
    CANCELLED: 'bg-red-500/15 text-red-700 dark:text-red-300',
};
const selectClass = 'h-9 rounded-md border border-input bg-background px-2 text-sm focus:outline-none focus:ring-1 focus:ring-ring';

const rupiah = (n: number) => 'Rp' + Number(n).toLocaleString('id-ID');

// ===== Filter (Read) =====
const filters = reactive({
    search: props.filters?.search ?? '',
    tier: props.filters?.tier ?? '',
    status: props.filters?.status ?? '',
});

watchDebounced(
    filters,
    () => {
        const query = Object.fromEntries(Object.entries(filters).filter(([, v]) => v));
        router.get(route('dashboard'), query, { preserveState: true, preserveScroll: true, replace: true, only: ['tickets', 'filters'] });
    },
    { debounce: 300, deep: true },
);

// ===== Update & Delete =====
function updateStatus(ticket: Ticket, status: string) {
    router.put(route('dashboard.tickets.update', ticket.id), { status, notes: ticket.notes }, { preserveScroll: true, preserveState: true });
}

function deleteTicket(ticket: Ticket) {
    if (!confirm(`Hapus tiket ${ticket.booking_code} atas nama ${ticket.full_name}?`)) return;
    router.delete(route('dashboard.tickets.destroy', ticket.id), { preserveScroll: true, preserveState: true });
}

// ===== Realtime (Supabase) =====
const events = ref<{ at: string; text: string }[]>([]);

const { status: liveStatus } = useTicketRealtime((change: TicketChange) => {
    events.value.unshift({
        at: new Date().toLocaleTimeString('id-ID'),
        text: `${change.event} ${change.payload.booking_code} (${TIERS[change.payload.ticket_tier] ?? change.payload.ticket_tier}, ${change.payload.status})`,
    });
    events.value = events.value.slice(0, 50);
    // Data lengkap (yang ada NIK/email) tetap diambil lewat Laravel, bukan dari payload realtime.
    if (props.isAdmin) router.reload({ only: ['tickets', 'stats'] });
});

const LIVE_LABEL = {
    off: { text: 'Realtime nonaktif', cls: 'bg-muted text-muted-foreground' },
    connecting: { text: 'Menghubungkan…', cls: 'bg-muted text-muted-foreground' },
    live: { text: '● Live', cls: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' },
    error: { text: '● Terputus', cls: 'bg-red-500/15 text-red-700 dark:text-red-300' },
};
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-4 p-4">
            <div v-if="!isAdmin" class="rounded-xl border border-sidebar-border/70 p-6 text-sm text-muted-foreground dark:border-sidebar-border">
                Akun ini bukan admin, jadi data pemesan tiket tidak ditampilkan. Tambahkan email akun ke <code>ADMIN_EMAILS</code> di file
                <code>.env</code> untuk memberi akses.
            </div>

            <template v-else>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h1 class="text-xl font-semibold">Data Pemesan Tiket</h1>
                    <span class="rounded-full px-3 py-1 text-xs" :class="LIVE_LABEL[liveStatus].cls">{{ LIVE_LABEL[liveStatus].text }}</span>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <p class="text-sm text-muted-foreground">Total pesanan</p>
                        <p class="text-2xl font-semibold">{{ stats?.orders ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <p class="text-sm text-muted-foreground">Tiket terjual (tidak dibatalkan)</p>
                        <p class="text-2xl font-semibold">{{ stats?.tickets ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                        <p class="text-sm text-muted-foreground">Pendapatan</p>
                        <p class="text-2xl font-semibold">{{ rupiah(stats?.revenue ?? 0) }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Input v-model="filters.search" type="search" placeholder="Cari kode booking, nama, email…" aria-label="Cari" class="max-w-xs" />
                    <select v-model="filters.tier" aria-label="Filter kategori" :class="selectClass">
                        <option value="">Semua kategori</option>
                        <option v-for="(label, id) in TIERS" :key="id" :value="id">{{ label }}</option>
                    </select>
                    <select v-model="filters.status" aria-label="Filter status" :class="selectClass">
                        <option value="">Semua status</option>
                        <option v-for="s in STATUSES" :key="s" :value="s">{{ s }}</option>
                    </select>
                </div>

                <div class="overflow-x-auto rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-muted/50 text-muted-foreground">
                            <tr>
                                <th class="p-3 font-medium">Kode</th>
                                <th class="p-3 font-medium">Pemesan</th>
                                <th class="p-3 font-medium">Kategori</th>
                                <th class="p-3 text-right font-medium">Qty</th>
                                <th class="p-3 text-right font-medium">Total</th>
                                <th class="p-3 font-medium">Status</th>
                                <th class="p-3"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-sidebar-border/70">
                            <tr v-for="t in tickets" :key="t.id">
                                <td class="p-3 font-mono text-xs">
                                    <a :href="route('ticket.show', t.booking_code)" class="hover:underline" target="_blank">{{ t.booking_code }}</a>
                                </td>
                                <td class="p-3">
                                    <div>{{ t.full_name }}</div>
                                    <div class="text-xs text-muted-foreground">{{ t.email }} · {{ t.phone }}</div>
                                </td>
                                <td class="p-3">{{ TIERS[t.ticket_tier] ?? t.ticket_tier }}</td>
                                <td class="p-3 text-right">{{ t.quantity }}</td>
                                <td class="p-3 text-right whitespace-nowrap">{{ rupiah(t.total_price) }}</td>
                                <td class="p-3">
                                    <select
                                        :value="t.status"
                                        :aria-label="`Status ${t.booking_code}`"
                                        class="rounded-full border-0 px-2 py-1 text-xs font-medium"
                                        :class="STATUS_CLASS[t.status]"
                                        @change="updateStatus(t, ($event.target as HTMLSelectElement).value)"
                                    >
                                        <option v-for="s in STATUSES" :key="s" :value="s">{{ s }}</option>
                                    </select>
                                </td>
                                <td class="p-3 text-right">
                                    <button
                                        type="button"
                                        class="rounded-md p-1.5 text-muted-foreground hover:bg-red-500/10 hover:text-red-600"
                                        :aria-label="`Hapus ${t.booking_code}`"
                                        @click="deleteTicket(t)"
                                    >
                                        <Trash2 class="size-4" />
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!tickets?.length">
                                <td colspan="7" class="p-6 text-center text-muted-foreground">Belum ada data tiket.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border">
                    <h2 class="text-sm font-semibold">Log realtime Supabase</h2>
                    <p v-if="!events.length" class="mt-2 text-xs text-muted-foreground">
                        Belum ada perubahan. Coba pesan tiket dari halaman utama di tab lain.
                    </p>
                    <ul v-else class="mt-2 max-h-48 space-y-1 overflow-y-auto font-mono text-xs text-muted-foreground">
                        <li v-for="(e, i) in events" :key="i">{{ e.at }} {{ e.text }}</li>
                    </ul>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
