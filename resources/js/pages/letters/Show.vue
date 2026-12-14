<script setup lang="ts">
import AttachmentGallery from '@/components/letters/AttachmentGallery.vue';
import GoalList from '@/components/letters/GoalList.vue';
import LetterStatusBadge from '@/components/letters/LetterStatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, LetterDetail, SharedData } from '@/types';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { CalendarCheck, CornerDownRight, Lock, MailOpen, Pencil, Reply, Sparkles } from 'lucide-vue-next';

const props = defineProps<{
    letter: LetterDetail;
    canConfirm: boolean;
}>();

const page = usePage<SharedData>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Minhas cartas', href: '/dashboard' },
    { title: props.letter.subject ?? 'Carta selada', href: route('my-letters.show', props.letter.id) },
];

const action = useForm({});

const cancel = () => {
    if (!confirm('Cancelar esta carta? Ela não será enviada e isso não pode ser desfeito.')) return;
    action.post(route('my-letters.cancel', props.letter.id), { preserveScroll: true });
};

const schedule = () => action.post(route('my-letters.confirm', props.letter.id), { preserveScroll: true });
</script>

<template>
    <Head :title="letter.subject ?? 'Carta selada'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4 sm:p-6">
            <div
                v-if="page.props.flash.status"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200"
            >
                {{ page.props.flash.status }}
            </div>

            <div
                v-if="canConfirm"
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-sky-200 bg-sky-50 p-4 text-sm dark:border-sky-900 dark:bg-sky-950"
            >
                <span>Esta carta foi escrita antes de você entrar e ainda não foi confirmada.</span>
                <Button size="sm" :disabled="action.processing" @click="schedule"><CalendarCheck /> Agendar agora</Button>
            </div>

            <article class="rounded-2xl border bg-card p-6 shadow-sm sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <LetterStatusBadge :status="letter.status" :label="letter.statusLabel" />
                    <span v-if="letter.isSealed" class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-0.5 text-xs">
                        <Lock class="size-3" /> Selada
                    </span>
                    <span
                        v-if="letter.isSurpriseDate && letter.status !== 'delivered'"
                        class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-0.5 text-xs"
                    >
                        <Sparkles class="size-3" /> Data surpresa
                    </span>
                    <span v-if="letter.openedAt" class="inline-flex items-center gap-1 rounded-full bg-muted px-2.5 py-0.5 text-xs">
                        <MailOpen class="size-3" /> Aberta em {{ new Date(letter.openedAt).toLocaleDateString('pt-BR') }}
                    </span>
                </div>

                <h1 v-if="letter.subject" class="mt-4 font-serif text-2xl font-semibold">{{ letter.subject }}</h1>
                <h1 v-else class="mt-4 flex items-center gap-2 font-serif text-2xl font-semibold text-muted-foreground">
                    <Lock class="size-5" /> Carta selada
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ letter.status === 'delivered' ? 'Entregue em' : 'Entrega em' }} {{ letter.deliveryDate }} ·
                    {{ letter.isToSelf ? 'para você' : `para ${letter.recipient}` }}
                </p>

                <div v-if="letter.body !== null" class="mt-6 whitespace-pre-line font-serif leading-relaxed">{{ letter.body }}</div>
                <p v-else class="mt-6 rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                    Você selou esta carta. O conteúdo fica guardado, sem que ninguém possa ler, até a data de entrega.
                </p>

                <div v-if="letter.voice" class="mt-6 grid gap-1">
                    <span class="text-sm text-muted-foreground">Mensagem de voz</span>
                    <audio :src="letter.voice.url" controls preload="none" class="w-full" />
                </div>

                <AttachmentGallery :attachments="letter.attachments" class="mt-6" />

                <section v-if="letter.goals.length" class="mt-8">
                    <h2 class="mb-3 text-sm font-medium text-muted-foreground">Metas e previsões</h2>
                    <GoalList :goals="letter.goals" />
                </section>
            </article>

            <section v-if="letter.parent || letter.replies.length" class="grid gap-2 rounded-xl border p-4 text-sm">
                <Link
                    v-if="letter.parent"
                    :href="route('my-letters.show', letter.parent.id)"
                    class="flex items-center gap-2 rounded-md p-2 hover:bg-accent"
                >
                    <CornerDownRight class="size-4 text-muted-foreground" />
                    Em resposta a <strong>{{ letter.parent.subject ?? 'uma carta selada' }}</strong
                    >, escrita em {{ letter.parent.writtenOn }}
                </Link>
                <Link
                    v-for="reply in letter.replies"
                    :key="reply.id"
                    :href="route('my-letters.show', reply.id)"
                    class="flex items-center gap-2 rounded-md p-2 hover:bg-accent"
                >
                    <Reply class="size-4 text-muted-foreground" />
                    Respondida com <strong>{{ reply.subject ?? 'uma carta selada' }}</strong
                    >, que chega em {{ reply.deliveryDate }}
                </Link>
            </section>

            <div v-if="letter.canCancel" class="flex justify-end gap-2">
                <Button v-if="letter.isChangeable" variant="outline" as-child>
                    <Link :href="route('my-letters.edit', letter.id)"><Pencil /> Editar</Link>
                </Button>
                <Button variant="destructive" :disabled="action.processing" @click="cancel">Cancelar envio</Button>
            </div>
        </div>
    </AppLayout>
</template>
