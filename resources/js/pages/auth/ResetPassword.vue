<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { authMessage, startLaravelSession, useSupabase } from '@/lib/supabase';
import { Head } from '@inertiajs/vue3';
import type { Session } from '@supabase/supabase-js';
import { LoaderCircle } from 'lucide-vue-next';
import { onMounted, reactive, ref } from 'vue';

const supabase = useSupabase();
const form = reactive({ password: '', password_confirmation: '' });
const error = ref('');
const processing = ref(false);

// Link dari email membawa sesi pemulihan di URL; supabase-js menukarnya jadi sesi.
const checked = ref(false);
const session = ref<Session | null>(null);
onMounted(async () => {
    const client = await supabase().catch(() => null);
    session.value = client ? (await client.auth.getSession()).data.session : null;
    checked.value = true;
});

async function submit() {
    error.value = '';
    if (form.password.length < 8) return (error.value = 'Password minimal 8 karakter.');
    if (form.password !== form.password_confirmation) return (error.value = 'Konfirmasi password tidak sama.');

    processing.value = true;
    try {
        const { data, error: e } = await (await supabase()).auth.updateUser({ password: form.password });
        if (e) throw e;
        // Password tersimpan di Supabase; langsung masuk ke aplikasi.
        const current = (await (await supabase()).auth.getSession()).data.session;
        if (current && data.user) {
            startLaravelSession(current.access_token, false, {
                onError: (message) => (error.value = message),
                onFinish: () => (processing.value = false),
            });
            return;
        }
    } catch (e) {
        error.value = authMessage(e as Error);
    }
    processing.value = false;
}
</script>

<template>
    <AuthLayout title="Buat password baru" description="Masukkan password baru untuk akunmu.">
        <Head title="Buat password baru" />

        <p v-if="checked && !session" class="rounded-xl bg-[#f7e3e3] p-4 text-sm leading-6 text-[#8f3f45]" role="alert">
            Link ini tidak valid atau sudah kedaluwarsa. <TextLink :href="route('password.request')">Minta link baru</TextLink>.
        </p>

        <form v-else @submit.prevent="submit">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="password">Password baru</Label>
                    <Input
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="new-password"
                        v-model="form.password"
                        class="mt-1 block w-full"
                        required
                        autofocus
                        placeholder="Minimal 8 karakter"
                    />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation">Ulangi password</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        autocomplete="new-password"
                        v-model="form.password_confirmation"
                        class="mt-1 block w-full"
                        required
                        placeholder="Ketik ulang password"
                    />
                    <InputError :message="error" />
                </div>

                <Button type="submit" class="mt-2 h-11 w-full" :disabled="processing || !checked">
                    <LoaderCircle v-if="processing" class="h-4 w-4 animate-spin" />
                    Simpan password
                </Button>
            </div>
        </form>
    </AuthLayout>
</template>
