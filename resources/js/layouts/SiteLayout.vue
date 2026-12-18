<script setup lang="ts">
import CheckTicketDialog from '@/components/CheckTicketDialog.vue';
import { useSupabase } from '@/lib/supabase';
import type { SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronDown, LogOut, Menu, Search, Settings, Ticket, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);
const isAdmin = computed(() => page.props.auth.isAdmin);
const path = computed(() => page.url.split(/[?#]/)[0]);

const menuOpen = ref(false);
const accountOpen = ref(false);
const checkOpen = ref(false);

// Link section halaman utama; di halaman lain otomatis kembali ke "/" lalu lompat ke section-nya.
const sections = [
    { id: 'lineup', label: 'Lineup' },
    { id: 'tickets', label: 'Tiket' },
    { id: 'order', label: 'Pesan' },
    { id: 'faq', label: 'FAQ' },
];
const accountLinks = computed(() =>
    user.value
        ? [
              { href: route('tickets.mine'), label: 'Tiket saya', active: path.value === '/tiket-saya' },
              ...(isAdmin.value ? [{ href: route('dashboard'), label: 'Kelola tiket', active: path.value === '/dashboard' }] : []),
          ]
        : [],
);

const openCheck = () => {
    menuOpen.value = false;
    checkOpen.value = true;
};

// Keluar dari Supabase Auth (hapus sesi di browser) lalu dari sesi Laravel.
const supabase = useSupabase();
async function logout() {
    accountOpen.value = menuOpen.value = false;
    await supabase()
        .then((client) => client.auth.signOut({ scope: 'local' }))
        .catch(() => {});
    router.post(route('logout'));
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-background text-foreground selection:bg-[#d9c7eb] selection:text-[#302d3d]">
        <header class="sticky top-0 z-30 border-b border-border bg-background/95 backdrop-blur">
            <div class="mx-auto flex h-[76px] max-w-6xl items-center justify-between gap-3 px-4 sm:px-5 lg:px-8">
                <Link :href="route('home')" class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#cdb7e5] text-[#49365d]"><Ticket class="h-5 w-5" /></span>
                    <span class="min-w-0">
                        <strong class="block truncate font-serif text-base leading-none text-[#49365d] sm:text-lg">Neon Echoes</strong>
                        <small class="text-[9px] font-semibold uppercase tracking-[0.14em] text-primary sm:text-[10px] sm:tracking-[0.18em]"
                            >Festival 2026</small
                        >
                    </span>
                </Link>

                <nav class="hidden items-center gap-6 text-sm font-semibold text-muted-foreground lg:flex" aria-label="Utama">
                    <a v-for="s in sections" :key="s.id" :href="`${route('home')}#${s.id}`" class="hover:text-primary">{{ s.label }}</a>
                    <Link
                        v-for="l in accountLinks"
                        :key="l.href"
                        :href="l.href"
                        class="hover:text-primary"
                        :class="l.active && 'text-[#49365d] underline decoration-primary decoration-2 underline-offset-8'"
                        :aria-current="l.active ? 'page' : undefined"
                        >{{ l.label }}</Link
                    >
                </nav>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="hidden rounded-full border border-[#d9c8c0] px-4 py-2 text-sm font-semibold text-muted-foreground transition hover:border-primary hover:text-primary sm:block"
                        @click="openCheck"
                    >
                        <Search class="mr-1 inline h-4 w-4" /> Cek tiket
                    </button>

                    <template v-if="!user">
                        <Link :href="route('login')" class="hidden px-2 py-2 text-sm font-semibold text-[#49365d] hover:text-primary sm:block"
                            >Masuk</Link
                        >
                        <Link
                            :href="route('register')"
                            class="rounded-full bg-primary px-4 py-2 text-sm font-bold text-primary-foreground transition hover:bg-[#855968]"
                            >Daftar</Link
                        >
                    </template>

                    <div v-else class="relative hidden sm:block" @keydown.escape="accountOpen = false">
                        <button
                            type="button"
                            class="flex items-center gap-2 rounded-full border border-border bg-card py-1 pl-1 pr-3 text-sm font-semibold text-[#49365d] hover:border-primary"
                            :aria-expanded="accountOpen"
                            aria-haspopup="menu"
                            @click="accountOpen = !accountOpen"
                        >
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-secondary text-xs font-bold uppercase">{{
                                user.name.charAt(0)
                            }}</span>
                            <span class="max-w-28 truncate">{{ user.name }}</span>
                            <ChevronDown class="h-4 w-4" />
                        </button>
                        <div v-if="accountOpen" class="fixed inset-0 z-10" @click="accountOpen = false"></div>
                        <div
                            v-if="accountOpen"
                            role="menu"
                            class="absolute right-0 z-20 mt-2 w-56 rounded-xl border border-border bg-card p-1.5 text-sm shadow-lg"
                        >
                            <p class="truncate px-3 py-2 text-xs text-muted-foreground">{{ user.email }}</p>
                            <Link
                                role="menuitem"
                                :href="route('profile.edit')"
                                class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-muted"
                                @click="accountOpen = false"
                            >
                                <Settings class="h-4 w-4" /> Pengaturan akun
                            </Link>
                            <button
                                type="button"
                                role="menuitem"
                                class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-left hover:bg-muted"
                                @click="logout"
                            >
                                <LogOut class="h-4 w-4" /> Keluar
                            </button>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="rounded-lg p-2 lg:hidden"
                        :aria-expanded="menuOpen"
                        aria-controls="mobile-menu"
                        :aria-label="menuOpen ? 'Tutup menu' : 'Buka menu'"
                        @click="menuOpen = !menuOpen"
                    >
                        <X v-if="menuOpen" class="h-5 w-5" /><Menu v-else class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <div v-if="menuOpen" id="mobile-menu" class="border-t border-border bg-background px-5 py-4 lg:hidden">
                <nav class="flex flex-col gap-1 text-sm font-semibold" aria-label="Menu">
                    <a
                        v-for="s in sections"
                        :key="s.id"
                        :href="`${route('home')}#${s.id}`"
                        class="rounded-lg px-2 py-2.5 hover:bg-muted"
                        @click="menuOpen = false"
                        >{{ s.label }}</a
                    >
                    <button type="button" class="rounded-lg px-2 py-2.5 text-left text-primary hover:bg-muted" @click="openCheck">
                        Cek e-ticket
                    </button>
                    <div class="my-2 border-t border-border"></div>
                    <template v-if="user">
                        <Link
                            v-for="l in accountLinks"
                            :key="l.href"
                            :href="l.href"
                            class="rounded-lg px-2 py-2.5 hover:bg-muted"
                            :class="l.active && 'bg-muted'"
                            >{{ l.label }}</Link
                        >
                        <Link :href="route('profile.edit')" class="rounded-lg px-2 py-2.5 hover:bg-muted">Pengaturan akun</Link>
                        <button type="button" class="rounded-lg px-2 py-2.5 text-left hover:bg-muted" @click="logout">Keluar</button>
                    </template>
                    <Link v-else :href="route('login')" class="rounded-lg px-2 py-2.5 hover:bg-muted">Masuk</Link>
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="bg-[#49365d] px-5 py-10 text-center text-sm text-[#e5dcef]">
            <p class="font-serif text-xl text-white">Neon Echoes Festival</p>
            <p class="mt-2">Satu malam untuk musik, teman, dan cerita baru.</p>
            <p class="mt-5 text-xs text-[#bdb0cc]">© 2026 Neon Echoes Festival. Semua hak dilindungi.</p>
        </footer>

        <CheckTicketDialog v-model:open="checkOpen" />
    </div>
</template>
