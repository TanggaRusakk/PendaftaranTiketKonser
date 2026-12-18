<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';

import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type SharedData, type User } from '@/types';

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

// Nama disimpan di Laravel. Email tidak bisa diganti karena butuh email konfirmasi (fitur email dihapus).
const form = useForm({ name: user.name });
const submit = () => form.patch(route('profile.update'), { preserveScroll: true });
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

            <div class="flex flex-col space-y-2">
                <HeadingSmall title="Email" description="Email dipakai untuk masuk." />
                <p class="text-sm font-medium">{{ user.email }}</p>
            </div>

            <DeleteUser />
        </SettingsLayout>
    </AppLayout>
</template>
