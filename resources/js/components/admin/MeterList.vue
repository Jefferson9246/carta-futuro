<script setup lang="ts">
import { computed } from 'vue';

/**
 * Lista de medidores: nome, barra e número por linha, barras alinhadas.
 * Uma cor só (a barra mede quantidade); o total define o comprimento máximo.
 */
const props = defineProps<{
    items: { label: string; value: number }[];
    /** Base dos percentuais. Sem ela, usa o maior valor da lista. */
    total?: number;
    showPercent?: boolean;
}>();

const base = computed(() => props.total ?? Math.max(1, ...props.items.map((i) => i.value)));
const pct = (value: number) => (base.value ? Math.round((value / base.value) * 100) : 0);
</script>

<template>
    <ul class="grid gap-3">
        <li
            v-for="item in items"
            :key="item.label"
            class="grid grid-cols-[minmax(8rem,12rem)_1fr_auto] items-center gap-3 text-sm max-sm:grid-cols-[1fr_auto]"
        >
            <span class="truncate">{{ item.label }}</span>
            <span
                class="meter-track h-2 overflow-hidden rounded-full max-sm:order-last max-sm:col-span-2"
                role="meter"
                :aria-label="item.label"
                :aria-valuenow="item.value"
                aria-valuemin="0"
                :aria-valuemax="base"
            >
                <span class="meter-fill block h-full rounded-full" :style="{ width: `${Math.min(100, (item.value / base) * 100)}%` }" />
            </span>
            <span class="text-right tabular-nums text-muted-foreground">
                {{ item.value.toLocaleString('pt-BR') }}<template v-if="showPercent"> · {{ pct(item.value) }}%</template>
            </span>
        </li>
    </ul>
</template>

<style scoped>
/* Cor validada (dataviz): amber-600 passa nos dois modos; trilho = tom claro da mesma rampa. */
.meter-track {
    background: #fef3c7;
}
.meter-fill {
    background: #d97706;
}
:global(.dark) .meter-track {
    background: #451a03;
}
</style>
