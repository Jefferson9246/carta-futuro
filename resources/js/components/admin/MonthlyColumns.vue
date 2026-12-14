<script setup lang="ts">
import { computed, ref } from 'vue';

/**
 * Colunas por mês (uma série, uma cor). Passar o mouse ou o foco numa coluna
 * mostra o valor; "Ver como tabela" dá os mesmos números em texto.
 */
const props = defineProps<{
    data: { month: string; label: string; value: number }[];
    unit: string;
}>();

const HEIGHT = 160;
const max = computed(() => Math.max(1, ...props.data.map((d) => d.value)));
const hovered = ref<number | null>(null);

/** Marcas do eixo: 0, metade e topo, arredondados. */
const ticks = computed(() => {
    const top = Math.max(1, Math.ceil(max.value));
    return [top, Math.round(top / 2), 0].filter((v, i, all) => all.indexOf(v) === i);
});
</script>

<template>
    <div>
        <div class="relative flex gap-2" :style="{ height: `${HEIGHT + 24}px` }">
            <!-- Eixo e grade recessivos -->
            <div class="relative w-8 shrink-0 text-right text-[11px] tabular-nums text-muted-foreground" :style="{ height: `${HEIGHT}px` }">
                <span
                    v-for="tick in ticks"
                    :key="tick"
                    class="absolute right-0 -translate-y-1/2"
                    :style="{ top: `${HEIGHT - (tick / max) * HEIGHT}px` }"
                >
                    {{ tick }}
                </span>
            </div>
            <div class="relative flex-1">
                <div
                    v-for="tick in ticks"
                    :key="`grid-${tick}`"
                    class="absolute inset-x-0 border-t border-border"
                    :style="{ top: `${HEIGHT - (tick / max) * HEIGHT}px` }"
                />
                <div class="absolute inset-x-0 top-0 flex items-end justify-around" :style="{ height: `${HEIGHT}px` }">
                    <button
                        v-for="(item, index) in data"
                        :key="item.month"
                        type="button"
                        class="group relative flex h-full flex-1 items-end justify-center focus:outline-none"
                        :aria-label="`${item.label}: ${item.value} ${unit}`"
                        @mouseenter="hovered = index"
                        @mouseleave="hovered = null"
                        @focus="hovered = index"
                        @blur="hovered = null"
                    >
                        <span
                            class="column block w-full max-w-6 rounded-t"
                            :class="{ 'opacity-70': hovered !== null && hovered !== index }"
                            :style="{ height: `${(item.value / max) * HEIGHT}px` }"
                        />
                        <span
                            v-if="hovered === index"
                            class="pointer-events-none absolute bottom-full z-10 mb-1 whitespace-nowrap rounded-md border bg-popover px-2 py-1 text-xs text-popover-foreground shadow"
                        >
                            {{ item.label }}: <strong>{{ item.value }}</strong> {{ unit }}
                        </span>
                    </button>
                </div>
                <div class="absolute inset-x-0 flex justify-around text-[11px] text-muted-foreground" :style="{ top: `${HEIGHT + 6}px` }">
                    <span v-for="item in data" :key="`label-${item.month}`" class="flex-1 text-center">{{ item.label }}</span>
                </div>
            </div>
        </div>

        <details class="mt-2 text-sm">
            <summary class="cursor-pointer text-muted-foreground">Ver como tabela</summary>
            <table class="mt-2 w-full max-w-xs text-left">
                <thead>
                    <tr class="text-muted-foreground">
                        <th class="font-normal">Mês</th>
                        <th class="text-right font-normal">{{ unit }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in data" :key="`row-${item.month}`">
                        <td>{{ item.label }}</td>
                        <td class="text-right tabular-nums">{{ item.value }}</td>
                    </tr>
                </tbody>
            </table>
        </details>
    </div>
</template>

<style scoped>
/* Uma série: amber-600 (validado claro e escuro). */
.column {
    background: #d97706;
    min-height: 0;
}
</style>
