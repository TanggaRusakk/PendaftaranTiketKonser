<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { authMessage, isMailFailure, startLaravelSession, useSupabase } from '@/lib/supabase';
import { Head, router } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

const supabase = useSupabase();
const form = reactive({ name: '', email: '', password: '', password_confirmation: '' });
const error = ref('');
const sent = ref(false);
const processing = ref(false);

// Supabase Auth: daftar dengan email + password; nama disimpan di user_metadata.
async function submit() {
    error.value = '';
    if (form.password.length < 8) return (error.value = 'Password minimal 8 karakter.');
    if (form.password !== form.password_confirmation) return (error.value = 'Konfirmasi password tidak sama.');

    processing.value = true;
    try {
        const { data, error: e } = await (
            await supabase()
        ).auth.signUp({
            email: form.email.trim(),
            password: form.password,
            options: { data: { name: form.name.trim() }, emailRedirectTo: `${location.origin}/login` },
        });
        if (e) throw e;

        // Email yang sudah terdaftar tidak memberi error (agar akun tidak bisa ditebak): identities kosong.
        if (data.user?.identities?.length === 0) throw new Error('User already registered');

        if (data.session) {
            // Konfirmasi email dimatikan di Supabase: langsung masuk.
            startLaravelSession(data.session.access_token, false, {
                onError: (message) => (error.value = message),
                onFinish: () => (processing.value = false),
            });
            return;
        }
        sent.value = true; // Supabase mengirim email konfirmasi lebih dulu
    } catch (e) {
        if (isMailFailure(e as Error)) return registerWithoutEmail();
        error.value = authMessage(e as Error);
    }
    processing.value = false;
}

// Server email mati: minta server membuat akun tanpa email konfirmasi, lalu login lewat Supabase Auth seperti biasa.
function registerWithoutEmail() {
    router.post(
        route('auth.register-without-email'),
        { name: form.name.trim(), email: form.email.trim().toLowerCase(), password: form.password },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: async () => {
                try {
                    const { data, error: e } = await (
                        await supabase()
                    ).auth.signInWithPassword({ email: form.email.trim(), password: form.password });
                    if (e) throw e;
                    startLaravelSession(data.session.access_token, false, {
                        onError: (message) => (error.value = message),
                        onFinish: () => (processing.value = false),
                    });
                } catch (e) {
                    error.value = authMessage(e as Error);
                    processing.value = false;
                }
            },
            onError: (errors) => {
                if (errors.status === 'confirmation_sent') sent.value = true;
                else error.value = errors.email ?? errors.password ?? errors.name ?? 'Pendaftaran gagal. Silakan coba lagi.';
                processing.value = false;
            },
        },
    );
}
</script>

<template>
    <AuthBase title="Buat akun" description="Satu akun untuk memesan tiket dan menyimpan semua e-ticket kamu.">
        <Head title="Daftar" />

        <div v-if="sent" class="rounded-xl bg-[#e7f2eb] p-4 text-sm leading-6 text-[#35644c]" role="status">
            Akun dibuat. Kami mengirim link konfirmasi ke <strong>{{ form.email }}</strong
            >. Klik link itu untuk masuk.
        </div>

        <form v-else @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="name">Nama lengkap</Label>
                    <Input
                        id="name"
                        type="text"
                        required
                        autofocus
                        tabindex="1"
                        autocomplete="name"
                        v-model="form.name"
                        placeholder="Nama sesuai kartu identitas"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input id="email" type="email" required tabindex="2" autocomplete="email" v-model="form.email" placeholder="nama@email.com" />
                </div>

                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <Input
                        id="password"
                        type="password"
                        required
                        tabindex="3"
                        autocomplete="new-password"
                        v-model="form.password"
                        placeholder="Minimal 8 karakter"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">Ulangi password</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        required
                        tabindex="4"
                        autocomplete="new-password"
                        v-model="form.password_confirmation"
                        placeholder="Ketik ulang password"
                    />
                    <InputError :message="error" />
                </div>

                <Button type="submit" class="mt-2 h-11 w-full" tabindex="5" :disabled="processing">
                    <LoaderCircle v-if="processing" class="h-4 w-4 animate-spin" />
                    Buat akun
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Sudah punya akun?
                <TextLink :href="route('login')" class="underline underline-offset-4" tabindex="6">Masuk</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
