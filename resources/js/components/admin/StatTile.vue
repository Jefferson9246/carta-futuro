<script setup lang="ts">
/** Número de destaque do painel: rótulo + valor (+ detalhe opcional). */
defineProps<{
    label: string;
    value: number | string;
    detail?: string;
}>();

const compact = (value: number | string) =>
    typeof value === 'number' ? new Intl.NumberFormat('pt-BR', { notation: 'compact', maximumFractionDigits: 1 }).format(value) : value;
</script>

<template>
    <div class="rounded-xl border bg-card p-4">
        <p class="text-sm text-muted-foreground">{{ label }}</p>
        <p class="mt-1 text-3xl font-semibold">{{ compact(value) }}</p>
        <p v-if="detail" class="mt-1 text-xs text-muted-foreground">{{ detail }}</p>
    </div>
</template>
