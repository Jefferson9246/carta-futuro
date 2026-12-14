<script setup lang="ts">
import type { LetterStatus } from '@/types';
import { computed } from 'vue';

const props = defineProps<{
    status: LetterStatus;
    label: string;
}>();

const classes = computed(() => {
    switch (props.status) {
        case 'scheduled':
        case 'sending':
            return 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200';
        case 'delivered':
            return 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200';
        case 'failed':
            return 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200';
        case 'awaiting_confirmation':
            return 'bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-200';
        default:
            return 'bg-stone-200 text-stone-700 dark:bg-stone-800 dark:text-stone-300';
    }
});
</script>

<template>
    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap" :class="classes">{{ label }}</span>
</template>
