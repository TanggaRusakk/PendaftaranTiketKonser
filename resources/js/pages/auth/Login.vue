<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthBase from '@/layouts/AuthLayout.vue';
import { authMessage, startLaravelSession, useSupabase } from '@/lib/supabase';
import { Head } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { onMounted, reactive, ref } from 'vue';

const supabase = useSupabase();
const form = reactive({ email: '', password: '', remember: false });
const error = ref('');
const processing = ref(false);

function enterLaravel(accessToken: string) {
    processing.value = true;
    startLaravelSession(accessToken, form.remember, {
        onError: (message) => (error.value = message),
        onFinish: () => (processing.value = false),
    });
}

// Supabase Auth: login dengan email + password.
async function submit() {
    processing.value = true;
    error.value = '';
    try {
        const { data, error: e } = await (await supabase()).auth.signInWithPassword({ email: form.email.trim(), password: form.password });
        if (e) throw e;
        enterLaravel(data.session.access_token);
    } catch (e) {
        error.value = authMessage(e as Error);
        form.password = '';
        processing.value = false;
    }
}

// Datang dari link konfirmasi email (atau sesi Supabase masih aktif): langsung masuk.
onMounted(async () => {
    const client = await supabase().catch(() => null);
    const session = client && (await client.auth.getSession()).data.session;
    if (session) enterLaravel(session.access_token);
});
</script>

<template>
    <AuthBase title="Masuk" description="Masuk untuk memesan tiket dan melihat e-ticket milikmu.">
        <Head title="Masuk" />

        <form @submit.prevent="submit" class="flex flex-col gap-6">
            <div class="grid gap-6">
                <div class="grid gap-2">
                    <Label for="email">Email</Label>
                    <Input
                        id="email"
                        type="email"
                        required
                        autofocus
                        tabindex="1"
                        autocomplete="email"
                        v-model="form.email"
                        placeholder="nama@email.com"
                    />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password">Password</Label>
                        <TextLink :href="route('password.request')" class="text-sm" tabindex="5"> Lupa password? </TextLink>
                    </div>
                    <Input
                        id="password"
                        type="password"
                        required
                        tabindex="2"
                        autocomplete="current-password"
                        v-model="form.password"
                        placeholder="Password akunmu"
                    />
                    <InputError :message="error" />
                </div>

                <div class="flex items-center justify-between" tabindex="3">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" v-model:checked="form.remember" tabindex="4" />
                        <span>Ingat saya</span>
                    </Label>
                </div>

                <Button type="submit" class="mt-2 h-11 w-full" tabindex="4" :disabled="processing">
                    <LoaderCircle v-if="processing" class="h-4 w-4 animate-spin" />
                    Masuk
                </Button>
            </div>

            <div class="text-center text-sm text-muted-foreground">
                Belum punya akun?
                <TextLink :href="route('register')" :tabindex="5">Daftar</TextLink>
            </div>
        </form>
    </AuthBase>
</template>
