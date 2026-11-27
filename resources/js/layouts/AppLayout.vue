<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { BreadcrumbItemType } from '@/types';

// Halaman akun (pengaturan, kelola tiket) memakai header & footer yang sama dengan halaman utama.
withDefaults(defineProps<{ breadcrumbs?: BreadcrumbItemType[] }>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <SiteLayout>
        <div class="mx-auto w-full max-w-6xl px-5 py-10 lg:px-8">
            <slot />
        </div>
    </SiteLayout>
</template>
