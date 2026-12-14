<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();

const page = usePage<SharedData>();
</script>

<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-[#faf7f2] p-6 text-stone-800 dark:bg-stone-950 dark:text-stone-100 md:p-10"
    >
        <div class="w-full max-w-sm">
            <div class="flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link :href="route('home')" class="flex flex-col items-center gap-2 font-medium">
                        <AppLogoIcon class="size-12 text-amber-700 dark:text-amber-400" />
                        <span class="font-serif text-lg font-semibold tracking-tight">{{ page.props.name }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="font-serif text-2xl font-semibold tracking-tight">{{ title }}</h1>
                        <p class="text-center text-sm text-muted-foreground">{{ description }}</p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
