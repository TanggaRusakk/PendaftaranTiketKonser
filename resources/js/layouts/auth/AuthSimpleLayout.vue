<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <SiteLayout>
        <div class="flex justify-center bg-[#eee8f5] px-5 py-14 sm:py-20">
            <div class="w-full max-w-md rounded-2xl border border-[#ddd0e9] bg-background p-6 sm:p-8">
                <div class="mb-7 space-y-2">
                    <h1 class="font-serif text-3xl text-[#49365d]">{{ title }}</h1>
                    <p class="text-sm leading-6 text-muted-foreground">{{ description }}</p>
                </div>
                <slot />
            </div>
        </div>
    </SiteLayout>
</template>
