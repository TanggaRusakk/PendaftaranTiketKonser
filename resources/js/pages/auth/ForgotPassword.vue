<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { authMessage, useSupabase } from '@/lib/supabase';
import { Head } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { ref } from 'vue';

const supabase = useSupabase();
const email = ref('');
const error = ref('');
const sent = ref(false);
const processing = ref(false);

// Supabase Auth mengirim email berisi link ke halaman /reset-password.
async function submit() {
    processing.value = true;
    error.value = '';
    try {
        const { error: e } = await (
            await supabase()
        ).auth.resetPasswordForEmail(email.value.trim(), {
            redirectTo: `${location.origin}/reset-password`,
        });
        if (e) throw e;
        sent.value = true;
    } catch (e) {
        error.value = authMessage(e as Error);
    }
    processing.value = false;
}
</script>

<template>
    <AuthLayout title="Lupa password" description="Masukkan email akunmu, kami kirim link untuk membuat password baru.">
        <Head title="Lupa password" />

        <div v-if="sent" class="mb-4 rounded-xl bg-[#e7f2eb] p-4 text-sm leading-6 text-[#35644c]" role="status">
            Jika email itu terdaftar, link untuk membuat password baru sudah dikirim.
        </div>

        <div class="space-y-6">
            <form @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        autocomplete="email"
                        v-model="email"
                        required
                        autofocus
                        placeholder="nama@email.com"
                    />
                    <InputError :message="error" />
                </div>

                <div class="my-6 flex items-center justify-start">
                    <Button class="h-11 w-full" :disabled="processing">
                        <LoaderCircle v-if="processing" class="h-4 w-4 animate-spin" />
                        Kirim link reset password
                    </Button>
                </div>
            </form>

            <div class="space-x-1 text-center text-sm text-muted-foreground">
                <span>Atau kembali ke</span>
                <TextLink :href="route('login')">halaman masuk</TextLink>
            </div>
        </div>
    </AuthLayout>
</template>
