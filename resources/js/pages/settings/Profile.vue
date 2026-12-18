<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { authMessage, useSupabase } from '@/lib/supabase';
import { type SharedData, type User } from '@/types';

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

// Nama disimpan di Laravel.
const form = useForm({ name: user.name });
const submit = () => form.patch(route('profile.update'), { preserveScroll: true });

// Email milik Supabase Auth: Supabase mengirim link konfirmasi ke email baru,
// dan email di aplikasi ikut berubah saat kamu masuk lagi setelah konfirmasi.
const supabase = useSupabase();
const newEmail = ref(user.email);
const emailError = ref('');
const emailMessage = ref('');
const emailProcessing = ref(false);

async function changeEmail() {
    emailError.value = emailMessage.value = '';
    if (newEmail.value.trim().toLowerCase() === user.email) return (emailError.value = 'Email baru sama dengan email sekarang.');
    emailProcessing.value = true;
    try {
        const { error } = await (await supabase()).auth.updateUser({ email: newEmail.value.trim() }, { emailRedirectTo: `${location.origin}/login` });
        if (error) throw error;
        emailMessage.value = 'Cek kotak masuk email lama dan baru, lalu klik link konfirmasinya. Email di akun ini berubah setelah kamu masuk lagi.';
    } catch (e) {
        emailError.value = authMessage(e as Error);
    }
    emailProcessing.value = false;
}
</script>

<template>
    <AppLayout>
        <Head title="Pengaturan akun" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <HeadingSmall title="Profil" description="Ubah nama yang tampil di akun dan tiketmu." />

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="name">Nama lengkap</Label>
                        <Input
                            id="name"
                            class="mt-1 block w-full"
                            v-model="form.name"
                            required
                            autocomplete="name"
                            placeholder="Nama sesuai kartu identitas"
                        />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div class="flex items-center gap-4">
                        <Button :disabled="form.processing">Simpan</Button>

                        <TransitionRoot
                            :show="form.recentlySuccessful"
                            enter="transition ease-in-out"
                            enter-from="opacity-0"
                            leave="transition ease-in-out"
                            leave-to="opacity-0"
                        >
                            <p class="text-sm text-neutral-600">Tersimpan.</p>
                        </TransitionRoot>
                    </div>
                </form>
            </div>

            <div class="flex flex-col space-y-6">
                <HeadingSmall title="Email" description="Email dipakai untuk masuk dan menerima e-ticket." />

                <form @submit.prevent="changeEmail" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="newEmail"
                            required
                            autocomplete="email"
                            placeholder="nama@email.com"
                        />
                        <InputError class="mt-2" :message="emailError" />
                        <p v-if="emailMessage" class="text-sm text-neutral-600" role="status">{{ emailMessage }}</p>
                    </div>

                    <Button :disabled="emailProcessing" variant="secondary">Ganti email</Button>
                </form>
            </div>

            <DeleteUser />
        </SettingsLayout>
    </AppLayout>
</template>
