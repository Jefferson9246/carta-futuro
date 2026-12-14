<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle, Users } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    maxYearsAhead: number;
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);

function localDate(offset: { days?: number; years?: number }): string {
    const date = new Date();
    if (offset.days) date.setDate(date.getDate() + offset.days);
    if (offset.years) date.setFullYear(date.getFullYear() + offset.years);
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

const today = localDate({});
const tomorrow = localDate({ days: 1 });
const maxDate = localDate({ years: props.maxYearsAhead });

const form = useForm({
    title: '',
    description: '',
    opens_on: localDate({ years: 5 }),
    closes_on: localDate({ days: 30 }),
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'America/Sao_Paulo',
    organizer_email: '',
    organizer_name: '',
    website: '',
});

const submit = () => form.post(route('capsules.store'), { preserveScroll: true });
</script>

<template>
    <Head title="Criar uma cápsula em grupo" />

    <PublicLayout>
        <section class="mx-auto max-w-2xl pb-8 pt-10 text-center">
            <Users class="mx-auto size-10 text-amber-700 dark:text-amber-400" />
            <h1 class="mt-3 font-serif text-4xl font-semibold tracking-tight">Uma cápsula do tempo em grupo</h1>
            <p class="mt-4 text-lg text-stone-600 dark:text-stone-400">
                Para a turma, a família ou um casamento. Cada pessoa deixa uma mensagem pelo link de convite, e todo mundo recebe a cápsula aberta no
                mesmo dia.
            </p>
        </section>

        <form
            class="mx-auto grid max-w-2xl gap-6 rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-stone-800 dark:bg-stone-900 sm:p-8"
            @submit.prevent="submit"
        >
            <div class="grid gap-2">
                <Label for="title">Nome da cápsula</Label>
                <Input id="title" v-model="form.title" maxlength="150" placeholder="Formandos de 2026" required />
                <InputError :message="form.errors.title" />
            </div>

            <div class="grid gap-2">
                <Label for="description">Convite <span class="text-stone-400">(opcional)</span></Label>
                <textarea
                    id="description"
                    v-model="form.description"
                    rows="3"
                    maxlength="1000"
                    placeholder="Escreva o que você espera de nós daqui a 5 anos."
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-sm placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                />
                <InputError :message="form.errors.description" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="closes_on">Receber mensagens até</Label>
                    <Input id="closes_on" v-model="form.closes_on" type="date" :min="today" :max="form.opens_on || maxDate" required />
                    <InputError :message="form.errors.closes_on" />
                </div>
                <div class="grid gap-2">
                    <Label for="opens_on">Abrir a cápsula em</Label>
                    <Input id="opens_on" v-model="form.opens_on" type="date" :min="tomorrow" :max="maxDate" required />
                    <InputError :message="form.errors.opens_on || form.errors.timezone" />
                </div>
            </div>
            <p class="-mt-3 text-xs text-stone-500">
                A cápsula abre às 9h no fuso {{ form.timezone }}. Ninguém lê as mensagens antes disso, nem você.
            </p>

            <div v-if="!user" class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="organizer_name">Seu nome</Label>
                    <Input id="organizer_name" v-model="form.organizer_name" maxlength="100" autocomplete="name" />
                    <InputError :message="form.errors.organizer_name" />
                </div>
                <div class="grid gap-2">
                    <Label for="organizer_email">Seu e-mail</Label>
                    <Input id="organizer_email" v-model="form.organizer_email" type="email" autocomplete="email" required />
                    <InputError :message="form.errors.organizer_email" />
                </div>
                <p class="text-xs text-stone-500 sm:col-span-2">Vamos confirmar o e-mail antes de liberar o link de convite.</p>
            </div>
            <p v-else class="text-sm text-stone-600 dark:text-stone-400">
                Organizando como <strong>{{ user.email }}</strong
                >.
            </p>

            <div class="hidden" aria-hidden="true">
                <label for="website">Não preencha este campo</label>
                <input id="website" v-model="form.website" type="text" tabindex="-1" autocomplete="off" />
            </div>
            <InputError :message="form.errors.website" />

            <Button type="submit" size="lg" class="w-full" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                Criar cápsula
            </Button>
        </form>
    </PublicLayout>
</template>
