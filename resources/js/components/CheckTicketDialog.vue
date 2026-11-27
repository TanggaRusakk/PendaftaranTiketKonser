<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

const open = defineModel<boolean>('open', { required: true });

const query = ref('');
const error = ref('');
const searching = ref(false);

const close = () => (open.value = false);
const onKey = (e: KeyboardEvent) => e.key === 'Escape' && close();
onMounted(() => window.addEventListener('keydown', onKey));
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));

async function search() {
    if (!query.value.trim()) {
        error.value = 'Masukkan kode booking, email, atau NIK.';
        return;
    }
    searching.value = true;
    error.value = '';
    try {
        const response = await fetch(`/ticket/check?search=${encodeURIComponent(query.value.trim())}`, { headers: { Accept: 'application/json' } });
        const data = await response.json();
        if (!response.ok || !data.success) {
            error.value = data.message ?? 'Tiket tidak ditemukan.';
            return;
        }
        close();
        query.value = '';
        router.visit(`/ticket/${encodeURIComponent(data.ticket.booking_code)}`);
    } catch {
        error.value = 'Terjadi kesalahan. Silakan coba lagi.';
    } finally {
        searching.value = false;
    }
}
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-[#302d3d]/40 px-5" @click.self="close">
        <div role="dialog" aria-modal="true" aria-labelledby="check-ticket-title" class="w-full max-w-md rounded-2xl bg-background p-6 shadow-2xl">
            <div class="flex items-center justify-between">
                <h2 id="check-ticket-title" class="font-serif text-2xl text-[#49365d]">Cek e-ticket</h2>
                <button type="button" class="rounded-lg p-1.5 hover:bg-muted" aria-label="Tutup" @click="close"><X class="h-5 w-5" /></button>
            </div>
            <p class="mt-2 text-sm text-muted-foreground">Cari dengan kode booking, email, atau NIK.</p>
            <form class="mt-6" @submit.prevent="search">
                <label for="check-ticket-query" class="sr-only">Kode booking, email, atau NIK</label>
                <input
                    id="check-ticket-query"
                    v-model="query"
                    autofocus
                    type="text"
                    placeholder="Contoh: NEON-2025-AB123"
                    class="w-full rounded-xl border border-input bg-background px-3.5 py-3 outline-none focus:border-primary focus:ring-[3px] focus:ring-primary/15"
                />
                <p v-if="error" class="mt-2 text-sm text-destructive" role="alert">{{ error }}</p>
                <button
                    :disabled="searching"
                    class="mt-4 w-full rounded-xl bg-primary py-3 font-bold text-primary-foreground transition hover:bg-[#855968] disabled:opacity-60"
                >
                    {{ searching ? 'Mencari...' : 'Cari tiket' }}
                </button>
            </form>
        </div>
    </div>
</template>
