<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    maxYearsAhead: number;
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);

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

const form = useForm({
    subject: '',
    body: '',
    deliver_on: addMonths(12),
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'America/Sao_Paulo',
    sender_email: '',
    sender_name: '',
    recipient_type: 'self' as 'self' | 'other',
    recipient_email: '',
    recipient_name: '',
    visibility: 'private' as 'private' | 'public_anonymous',
    website: '',
});

const submit = () => {
    form.post(route('letters.store'), { preserveScroll: true });
};

const choiceClass = (active: boolean) =>
    [
        'flex-1 rounded-lg border px-4 py-3 text-left text-sm transition',
        active
            ? 'border-amber-600 bg-amber-50 ring-1 ring-amber-600 dark:border-amber-400 dark:bg-amber-950/40 dark:ring-amber-400'
            : 'border-stone-300 bg-white hover:border-stone-400 dark:border-stone-700 dark:bg-stone-900',
    ].join(' ');
</script>

<template>
    <Head title="Escreva uma carta para o futuro" />

    <PublicLayout>
        <section class="mx-auto max-w-2xl pt-10 pb-8 text-center">
            <h1 class="font-serif text-4xl font-semibold tracking-tight sm:text-5xl">Escreva hoje. Leia no futuro.</h1>
            <p class="mt-4 text-lg text-stone-600 dark:text-stone-400">
                Escreva uma carta para você (ou para alguém) e escolha quando ela deve chegar. Nós guardamos e entregamos por e-mail na data
                certa.
            </p>
        </section>

        <form
            @submit.prevent="submit"
            class="mx-auto grid max-w-2xl gap-6 rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8 dark:border-stone-800 dark:bg-stone-900"
        >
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
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 font-serif text-base leading-relaxed shadow-sm placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                />
                <InputError :message="form.errors.body" />
            </div>

            <div class="grid gap-2">
                <Label for="deliver_on">Entregar em</Label>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="preset in presets"
                        :key="preset.months"
                        type="button"
                        class="rounded-full border px-3 py-1 text-xs transition"
                        :class="
                            form.deliver_on === addMonths(preset.months)
                                ? 'border-amber-600 bg-amber-50 text-amber-800 dark:border-amber-400 dark:bg-amber-950/40 dark:text-amber-200'
                                : 'border-stone-300 hover:border-stone-400 dark:border-stone-700'
                        "
                        @click="form.deliver_on = addMonths(preset.months)"
                    >
                        {{ preset.label }}
                    </button>
                </div>
                <Input id="deliver_on" v-model="form.deliver_on" type="date" :min="tomorrow" :max="maxDate" required class="w-48" />
                <p class="text-xs text-stone-500">Entregamos às 9h no fuso {{ form.timezone }}.</p>
                <InputError :message="form.errors.deliver_on || form.errors.timezone" />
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

            <div v-if="!user" class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="sender_name">Seu nome <span class="text-stone-400">(opcional)</span></Label>
                    <Input id="sender_name" v-model="form.sender_name" maxlength="100" autocomplete="name" />
                    <InputError :message="form.errors.sender_name" />
                </div>
                <div class="grid gap-2">
                    <Label for="sender_email">Seu e-mail</Label>
                    <Input id="sender_email" v-model="form.sender_email" type="email" autocomplete="email" required />
                    <InputError :message="form.errors.sender_email" />
                </div>
                <p class="text-xs text-stone-500 sm:col-span-2">Vamos enviar um link para confirmar que o e-mail é seu antes de agendar a carta.</p>
            </div>
            <p v-else class="text-sm text-stone-600 dark:text-stone-400">
                Enviando como <strong>{{ user.email }}</strong>.
            </p>

            <fieldset class="grid gap-2">
                <legend class="mb-2 text-sm font-medium">Privacidade</legend>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <button type="button" :class="choiceClass(form.visibility === 'private')" @click="form.visibility = 'private'">
                        <span class="font-medium">Privada</span>
                        <span class="block text-xs text-stone-500">Só quem recebe vai ler.</span>
                    </button>
                    <button type="button" :class="choiceClass(form.visibility === 'public_anonymous')" @click="form.visibility = 'public_anonymous'">
                        <span class="font-medium">Pública e anônima</span>
                        <span class="block text-xs text-stone-500">Pode aparecer no mural, sem nomes nem e-mails, após moderação.</span>
                    </button>
                </div>
                <InputError :message="form.errors.visibility" />
            </fieldset>

            <!-- Honeypot: invisível para pessoas, preenchido por robôs -->
            <div class="hidden" aria-hidden="true">
                <label for="website">Não preencha este campo</label>
                <input id="website" v-model="form.website" type="text" tabindex="-1" autocomplete="off" />
            </div>
            <InputError :message="form.errors.website" />

            <Button type="submit" size="lg" class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                Enviar para o futuro
            </Button>
        </form>
    </PublicLayout>
</template>
