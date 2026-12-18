<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { authMessage, useSupabase } from '@/lib/supabase';
import { type SharedData } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

const supabase = useSupabase();
const page = usePage<SharedData>();
const form = reactive({ current_password: '', password: '', password_confirmation: '' });
const error = ref('');
const saved = ref(false);
const processing = ref(false);

// Password disimpan di Supabase Auth. Supabase tidak meminta password lama, jadi dicek dulu dengan login ulang.
async function updatePassword() {
    error.value = '';
    saved.value = false;
    if (form.password.length < 8) return (error.value = 'Password baru minimal 8 karakter.');
    if (form.password !== form.password_confirmation) return (error.value = 'Konfirmasi password tidak sama.');

    processing.value = true;
    try {
        const client = await supabase();
        const check = await client.auth.signInWithPassword({ email: page.props.auth.user!.email, password: form.current_password });
        if (check.error) throw new Error('Password saat ini salah.');
        const { error: e } = await client.auth.updateUser({ password: form.password });
        if (e) throw e;
        Object.assign(form, { current_password: '', password: '', password_confirmation: '' });
        saved.value = true;
    } catch (e) {
        error.value = authMessage(e as Error);
    }
    processing.value = false;
}
</script>

<template>
    <AppLayout>
        <Head title="Ubah password" />

        <SettingsLayout>
            <div class="space-y-6">
                <HeadingSmall title="Ubah password" description="Gunakan password yang panjang dan sulit ditebak." />

                <form @submit.prevent="updatePassword" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="current_password">Password saat ini</Label>
                        <Input
                            id="current_password"
                            v-model="form.current_password"
                            type="password"
                            class="mt-1 block w-full"
                            required
                            autocomplete="current-password"
                            placeholder="Password saat ini"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password">Password baru</Label>
                        <Input
                            id="password"
                            v-model="form.password"
                            type="password"
                            class="mt-1 block w-full"
                            required
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter"
                        />
                    </div>

                    <div class="grid gap-2">
                        <Label for="password_confirmation">Ulangi password baru</Label>
                        <Input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            class="mt-1 block w-full"
                            required
                            autocomplete="new-password"
                            placeholder="Ketik ulang password baru"
                        />
                        <InputError :message="error" />
                    </div>

                    <div class="flex items-center gap-4">
                        <Button :disabled="processing">Simpan password</Button>
                        <p v-if="saved" class="text-sm text-neutral-600" role="status">Tersimpan.</p>
                    </div>
                </form>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
