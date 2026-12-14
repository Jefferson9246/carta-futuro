<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import type { LetterFormData } from '@/types';
import type { InertiaForm } from '@inertiajs/vue3';
import { Plus, Target, X } from 'lucide-vue-next';
import { computed, nextTick } from 'vue';

/** Lista de metas e previsões da carta (até 10), marcadas por quem lê na abertura. */
const props = defineProps<{
    form: InertiaForm<LetterFormData>;
}>();

const MAX_GOALS = 10;
const MAX_LENGTH = 200;

const examples = ['Ter aprendido a tocar violão', 'Estar morando em outra cidade', 'Ter feito as pazes com o meu irmão'];

async function add() {
    if (props.form.goals.length >= MAX_GOALS) return;
    props.form.goals.push('');
    await nextTick();
    document.getElementById(`goal-${props.form.goals.length - 1}`)?.focus();
}

function remove(index: number) {
    props.form.goals.splice(index, 1);
}

const errors = computed(() =>
    Object.entries(props.form.errors as Record<string, string>)
        .filter(([key]) => key === 'goals' || key.startsWith('goals.'))
        .map(([, message]) => message),
);
</script>

<template>
    <div class="grid gap-2">
        <div class="flex items-baseline justify-between gap-2">
            <span class="flex items-center gap-1.5 text-sm font-medium">
                <Target class="size-4" /> Metas e previsões <span class="font-normal text-stone-400">(opcional)</span>
            </span>
            <span v-if="form.goals.length" class="text-xs text-stone-500">{{ form.goals.length }}/{{ MAX_GOALS }}</span>
        </div>
        <p class="text-xs text-stone-500">Quando a carta chegar, dá para marcar o que se cumpriu e responder ao seu eu do passado.</p>

        <div v-for="(_, index) in form.goals" :key="index" class="flex items-center gap-2">
            <span class="w-5 text-right text-xs text-stone-400">{{ index + 1 }}.</span>
            <Input
                :id="`goal-${index}`"
                v-model="form.goals[index]"
                :maxlength="MAX_LENGTH"
                :placeholder="examples[index % examples.length]"
                @keydown.enter.prevent="add"
            />
            <button
                type="button"
                class="rounded-md p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700 dark:hover:bg-stone-800"
                :aria-label="`Remover meta ${index + 1}`"
                @click="remove(index)"
            >
                <X class="size-4" />
            </button>
        </div>

        <button
            v-if="form.goals.length < MAX_GOALS"
            type="button"
            class="flex w-fit items-center gap-1 rounded-md px-2 py-1 text-sm text-amber-700 hover:bg-amber-50 dark:text-amber-400 dark:hover:bg-amber-950/40"
            @click="add"
        >
            <Plus class="size-4" /> {{ form.goals.length ? 'Adicionar outra' : 'Adicionar uma meta ou previsão' }}
        </button>

        <InputError v-for="message in errors" :key="message" :message="message" />
    </div>
</template>
