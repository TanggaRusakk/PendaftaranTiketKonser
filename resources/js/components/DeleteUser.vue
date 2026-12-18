<script setup lang="ts">
import { authMessage, useSupabase } from '@/lib/supabase';
import { type SharedData } from '@/types';
import { useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

// Components
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const passwordInput = ref<HTMLInputElement | null>(null);

const supabase = useSupabase();
const page = usePage<SharedData>();

const form = useForm({
    password: '',
    access_token: '',
});

// Password dicek oleh Supabase Auth (login ulang); Laravel menerima access token baru sebagai bukti, bukan password-nya.
const deleteUser = async (e: Event) => {
    e.preventDefault();
    form.clearErrors();
    form.processing = true;

    let client;
    try {
        client = await supabase();
        const { data, error } = await client.auth.signInWithPassword({ email: page.props.auth.user!.email, password: form.password });
        if (error) throw new Error('Password salah.');
        form.access_token = data.session.access_token;
    } catch (err) {
        form.processing = false;
        form.setError('password', authMessage(err as Error));
        passwordInput.value?.focus();
        return;
    }

    form.transform(({ access_token }) => ({ access_token })).delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => {
            client.auth.signOut({ scope: 'local' });
            closeModal();
        },
        onError: () => passwordInput.value?.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    form.clearErrors();
    form.reset();
};
</script>

<template>
    <div class="space-y-6">
        <HeadingSmall title="Hapus akun" description="Hapus akunmu secara permanen." />
        <div class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
            <div class="relative space-y-0.5 text-red-600 dark:text-red-100">
                <p class="font-medium">Perhatian</p>
                <p class="text-sm">Akun yang dihapus tidak bisa dikembalikan. Tiket yang sudah dipesan tetap berlaku.</p>
            </div>
            <Dialog>
                <DialogTrigger as-child>
                    <Button variant="destructive">Hapus akun</Button>
                </DialogTrigger>
                <DialogContent>
                    <form class="space-y-6" @submit="deleteUser">
                        <DialogHeader class="space-y-3">
                            <DialogTitle>Yakin ingin menghapus akunmu?</DialogTitle>
                            <DialogDescription> Akun akan dihapus permanen. Masukkan password untuk mengonfirmasi. </DialogDescription>
                        </DialogHeader>

                        <div class="grid gap-2">
                            <Label for="password" class="sr-only">Password</Label>
                            <Input id="password" type="password" name="password" ref="passwordInput" v-model="form.password" placeholder="Password" />
                            <InputError :message="form.errors.password" />
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button variant="secondary" @click="closeModal"> Batal </Button>
                            </DialogClose>

                            <Button variant="destructive" :disabled="form.processing">
                                <button type="submit">Hapus akun</button>
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    </div>
</template>
