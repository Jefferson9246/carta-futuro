<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import AttachmentPicker from '@/components/letters/AttachmentPicker.vue';
import GoalsEditor from '@/components/letters/GoalsEditor.vue';
import VoiceRecorder from '@/components/letters/VoiceRecorder.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { LetterAttachmentItem, LetterFormData } from '@/types';
import type { InertiaForm } from '@inertiajs/vue3';
import { Lock, Sparkles } from 'lucide-vue-next';

/**
 * Campos do formulário de carta, usados na página inicial e na edição.
 * Os campos do remetente (nome/e-mail) ficam em cada página.
 */
const props = defineProps<{
    form: InertiaForm<LetterFormData>;
    maxYearsAhead: number;
    existingAttachments?: LetterAttachmentItem[];
    existingVoice?: LetterAttachmentItem | null;
    /** Ao responder uma carta recebida de outra pessoa: nome dela, para a opção "para quem me escreveu". */
    replySenderName?: string | null;
    /** true quando a resposta pode ir para quem escreveu a carta original. */
    canReplyToSender?: boolean;
}>();

/** Data local no formato YYYY-MM-DD. */
function toDateString(date: Date): string {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function addMonths(months: number): string {
    const date = new Date();
    date.setMonth(date.getMonth() + months);
    return toDateString(date);
}

const tomorrow = (() => {
    const date = new Date();
    date.setDate(date.getDate() + 1);
    return toDateString(date);
})();
const maxDate = addMonths(props.maxYearsAhead * 12);

const presets = [
    { label: '6 meses', months: 6 },
    { label: '1 ano', months: 12 },
    { label: '3 anos', months: 36 },
    { label: '5 anos', months: 60 },
    { label: '10 anos', months: 120 },
];

const surpriseRanges = [
    { label: 'Entre 6 meses e 1 ano', from: 6, until: 12 },
    { label: 'Entre 1 e 3 anos', from: 12, until: 36 },
    { label: 'Entre 3 e 5 anos', from: 36, until: 60 },
    { label: 'Entre 5 e 10 anos', from: 60, until: 120 },
];

function setRange(fromMonths: number, untilMonths: number) {
    props.form.deliver_from = addMonths(fromMonths);
    props.form.deliver_until = addMonths(untilMonths);
}

const pillClass = (active: boolean) =>
    [
        'rounded-full border px-3 py-1 text-xs transition',
        active
            ? 'border-amber-600 bg-amber-50 text-amber-800 dark:border-amber-400 dark:bg-amber-950/40 dark:text-amber-200'
            : 'border-stone-300 hover:border-stone-400 dark:border-stone-700',
    ].join(' ');

const choiceClass = (active: boolean) =>
    [
        'flex-1 rounded-lg border px-4 py-3 text-left text-sm transition',
        active
            ? 'border-amber-600 bg-amber-50 ring-1 ring-amber-600 dark:border-amber-400 dark:bg-amber-950/40 dark:ring-amber-400'
            : 'border-stone-300 bg-white hover:border-stone-400 dark:border-stone-700 dark:bg-stone-900',
    ].join(' ');
</script>

<template>
    <div class="grid gap-2">
        <Label for="subject">Assunto</Label>
        <Input id="subject" v-model="form.subject" maxlength="150" placeholder="Querido eu do futuro…" required />
        <InputError :message="form.errors.subject" />
    </div>

    <div class="grid gap-2">
        <Label for="body">Sua carta</Label>
        <textarea
            id="body"
            v-model="form.body"
            rows="12"
            maxlength="20000"
            required
            placeholder="Como você está? O que mudou desde hoje?"
            class="w-full rounded-md border border-input bg-transparent px-3 py-2 font-serif text-base leading-relaxed shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
        />
        <InputError :message="form.errors.body" />
    </div>

    <GoalsEditor :form="form" />

    <VoiceRecorder :form="form" :existing="existingVoice" />

    <AttachmentPicker :form="form" :existing="existingAttachments" />

    <div class="grid gap-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <Label :for="form.date_mode === 'surprise' ? 'deliver_from' : 'deliver_on'">Quando entregar?</Label>
            <div class="flex rounded-lg border border-stone-300 p-0.5 text-xs dark:border-stone-700" role="tablist">
                <button
                    type="button"
                    role="tab"
                    class="rounded-md px-3 py-1 transition"
                    :class="form.date_mode !== 'surprise' ? 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200' : 'text-stone-500'"
                    :aria-selected="form.date_mode !== 'surprise'"
                    @click="form.date_mode = 'exact'"
                >
                    Data exata
                </button>
                <button
                    type="button"
                    role="tab"
                    class="flex items-center gap-1 rounded-md px-3 py-1 transition"
                    :class="form.date_mode === 'surprise' ? 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200' : 'text-stone-500'"
                    :aria-selected="form.date_mode === 'surprise'"
                    @click="form.date_mode = 'surprise'"
                >
                    <Sparkles class="size-3.5" /> Surpresa
                </button>
            </div>
        </div>

        <template v-if="form.date_mode !== 'surprise'">
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="preset in presets"
                    :key="preset.months"
                    type="button"
                    :class="pillClass(form.deliver_on === addMonths(preset.months))"
                    @click="form.deliver_on = addMonths(preset.months)"
                >
                    {{ preset.label }}
                </button>
            </div>
            <Input id="deliver_on" v-model="form.deliver_on" type="date" :min="tomorrow" :max="maxDate" required class="w-48" />
            <InputError :message="form.errors.deliver_on" />
        </template>

        <template v-else>
            <p class="text-xs text-stone-500">Sorteamos um dia dentro do intervalo. Nem você vai saber quando a carta chega.</p>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="range in surpriseRanges"
                    :key="range.label"
                    type="button"
                    :class="pillClass(form.deliver_from === addMonths(range.from) && form.deliver_until === addMonths(range.until))"
                    @click="setRange(range.from, range.until)"
                >
                    {{ range.label }}
                </button>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span class="text-stone-500">Entre</span>
                <Input id="deliver_from" v-model="form.deliver_from" type="date" :min="tomorrow" :max="maxDate" required class="w-44" />
                <span class="text-stone-500">e</span>
                <Input
                    id="deliver_until"
                    v-model="form.deliver_until"
                    type="date"
                    :min="form.deliver_from || tomorrow"
                    :max="maxDate"
                    required
                    class="w-44"
                />
            </div>
            <InputError :message="form.errors.deliver_from || form.errors.deliver_until" />
        </template>

        <p class="text-xs text-stone-500">Entregamos às 9h no fuso {{ form.timezone }}.</p>
        <InputError :message="form.errors.timezone" />
    </div>

    <fieldset class="grid gap-2">
        <legend class="mb-2 text-sm font-medium">Para quem?</legend>
        <div class="flex flex-col gap-3 sm:flex-row">
            <button type="button" :class="choiceClass(form.recipient_type === 'self')" @click="form.recipient_type = 'self'">
                <span class="font-medium">Para mim</span>
                <span class="block text-xs text-stone-500">Chega no seu próprio e-mail.</span>
            </button>
            <button type="button" :class="choiceClass(form.recipient_type === 'other')" @click="form.recipient_type = 'other'">
                <span class="font-medium">Para outra pessoa</span>
                <span class="block text-xs text-stone-500">Ela só recebe na data escolhida.</span>
            </button>
            <button
                v-if="canReplyToSender"
                type="button"
                :class="choiceClass(form.recipient_type === 'sender')"
                @click="form.recipient_type = 'sender'"
            >
                <span class="font-medium">Para {{ replySenderName || 'quem me escreveu' }}</span>
                <span class="block text-xs text-stone-500">Sua resposta chega a quem escreveu a carta original.</span>
            </button>
        </div>
    </fieldset>

    <div v-if="form.recipient_type === 'other'" class="grid gap-4 sm:grid-cols-2">
        <div class="grid gap-2">
            <Label for="recipient_name">Nome de quem recebe <span class="text-stone-400">(opcional)</span></Label>
            <Input id="recipient_name" v-model="form.recipient_name" maxlength="100" />
            <InputError :message="form.errors.recipient_name" />
        </div>
        <div class="grid gap-2">
            <Label for="recipient_email">E-mail de quem recebe</Label>
            <Input id="recipient_email" v-model="form.recipient_email" type="email" required />
            <InputError :message="form.errors.recipient_email" />
        </div>
    </div>

    <slot name="sender" />

    <label
        class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 text-sm transition"
        :class="
            form.is_sealed
                ? 'border-amber-600 bg-amber-50 dark:border-amber-400 dark:bg-amber-950/40'
                : 'border-stone-300 bg-white hover:border-stone-400 dark:border-stone-700 dark:bg-stone-900'
        "
    >
        <input v-model="form.is_sealed" type="checkbox" class="mt-0.5 size-4 accent-amber-600" />
        <span>
            <span class="flex items-center gap-1.5 font-medium"><Lock class="size-3.5" /> Selar a carta</span>
            <span class="block text-xs text-stone-500">
                Depois de agendada, nem você poderá reler ou editar até a data de entrega. Ainda dá para cancelar o envio.
            </span>
        </span>
    </label>
    <InputError :message="form.errors.is_sealed" />
</template>
