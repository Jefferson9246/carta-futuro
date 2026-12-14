<script setup lang="ts">
import type { GoalOutcome, LetterGoalItem } from '@/types';
import { Check, CircleDashed, Minus, X } from 'lucide-vue-next';

/**
 * Metas da carta com o resultado. Com `editable`, mostra os botões para marcar
 * (usado na página de abertura).
 */
defineProps<{
    goals: LetterGoalItem[];
    editable?: boolean;
    disabled?: boolean;
}>();

const emit = defineEmits<{ mark: [goal: LetterGoalItem, outcome: GoalOutcome | null] }>();

const options: { value: GoalOutcome; label: string; active: string }[] = [
    { value: 'achieved', label: 'Cumpri', active: 'border-emerald-600 bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' },
    { value: 'partial', label: 'Em parte', active: 'border-amber-600 bg-amber-50 text-amber-800 dark:bg-amber-950 dark:text-amber-200' },
    { value: 'missed', label: 'Não cumpri', active: 'border-stone-500 bg-stone-100 text-stone-700 dark:bg-stone-800 dark:text-stone-200' },
];

const icons = { achieved: Check, partial: Minus, missed: X } as const;
</script>

<template>
    <ul class="grid gap-3">
        <li v-for="goal in goals" :key="goal.id" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border px-4 py-3">
            <span class="flex min-w-0 items-start gap-2">
                <component :is="goal.outcome ? icons[goal.outcome] : CircleDashed" class="mt-0.5 size-4 shrink-0 text-stone-400" />
                <span class="font-serif">{{ goal.text }}</span>
            </span>

            <span v-if="editable" class="flex gap-1.5">
                <button
                    v-for="option in options"
                    :key="option.value"
                    type="button"
                    class="rounded-full border px-3 py-1 text-xs transition disabled:opacity-50"
                    :class="goal.outcome === option.value ? option.active : 'border-stone-300 hover:border-stone-400 dark:border-stone-700'"
                    :disabled="disabled"
                    :aria-pressed="goal.outcome === option.value"
                    @click="emit('mark', goal, goal.outcome === option.value ? null : option.value)"
                >
                    {{ option.label }}
                </button>
            </span>
            <span v-else-if="goal.outcomeLabel" class="rounded-full bg-muted px-2.5 py-0.5 text-xs">{{ goal.outcomeLabel }}</span>
        </li>
    </ul>
</template>
