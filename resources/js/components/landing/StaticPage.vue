<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps<{
    title: string;
    updatedOn?: string;
}>();
</script>

<template>
    <PublicLayout>
        <Head :title="title" />

        <article
            class="mx-auto max-w-2xl pt-10 text-stone-700 dark:text-stone-300 [&_a]:underline [&_a]:underline-offset-2 [&_h2]:mt-10 [&_h2]:font-serif [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:text-stone-900 dark:[&_h2]:text-stone-100 [&_li]:mt-2 [&_p]:mt-4 [&_ul]:mt-4 [&_ul]:list-disc [&_ul]:pl-6"
        >
            <h1 class="font-serif text-4xl font-semibold tracking-tight text-stone-900 dark:text-stone-100">{{ title }}</h1>
            <p v-if="updatedOn" class="text-sm text-stone-500">Última atualização: {{ updatedOn }}</p>
            <slot />
        </article>
    </PublicLayout>
</template>
