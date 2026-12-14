<script setup lang="ts">
import AttachmentGallery from '@/components/letters/AttachmentGallery.vue';
import GoalList from '@/components/letters/GoalList.vue';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LetterAttachmentItem, LetterGoalItem } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    token: string;
    letter: {
        subject: string | null;
        body: string | null;
        isSealed: boolean;
        deliveryDate: string;
        status: string;
        statusLabel: string;
        isToSelf: boolean;
        recipient: string;
        isChangeable: boolean;
        canCancel: boolean;
        attachments: LetterAttachmentItem[];
        goals: LetterGoalItem[];
        voice: LetterAttachmentItem | null;
    };
}>();

const form = useForm({});

const cancel = () => {
    if (!confirm('Cancelar esta carta? Ela não será enviada e isso não pode ser desfeito.')) return;
    form.post(route('letters.cancel', props.token), { preserveScroll: true });
};

const removeAttachment = (attachment: LetterAttachmentItem) => {
    if (!confirm(`Remover a imagem "${attachment.name}" da carta?`)) return;
    form.delete(route('letters.attachments.destroy', [props.token, attachment.id]), { preserveScroll: true });
};
</script>

<template>
    <Head title="Gerenciar carta" />

    <PublicLayout>
        <div class="mx-auto mt-10 max-w-2xl">
            <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-stone-800 dark:bg-stone-900 sm:p-8">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span
                        class="rounded-full px-2.5 py-1 font-medium"
                        :class="
                            letter.status === 'cancelled'
                                ? 'bg-stone-200 text-stone-700 dark:bg-stone-800 dark:text-stone-300'
                                : 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200'
                        "
                    >
                        {{ letter.statusLabel }}
                    </span>
                </div>

                <h1 class="mt-4 font-serif text-2xl font-semibold">{{ letter.subject ?? 'Carta selada' }}</h1>
                <p class="mt-1 text-sm text-stone-500">
                    Entrega em {{ letter.deliveryDate }} · {{ letter.isToSelf ? 'para você' : `para ${letter.recipient}` }}
                </p>

                <div v-if="letter.body !== null" class="mt-6 whitespace-pre-line font-serif leading-relaxed text-stone-700 dark:text-stone-300">
                    {{ letter.body }}
                </div>
                <p v-else class="mt-6 rounded-lg border border-dashed border-stone-300 p-6 text-center text-sm text-stone-500 dark:border-stone-700">
                    Você selou esta carta. O conteúdo fica guardado, sem que ninguém possa ler, até a data de entrega.
                </p>

                <div v-if="letter.voice" class="mt-6 grid gap-1">
                    <span class="text-sm text-stone-500">Mensagem de voz</span>
                    <audio :src="letter.voice.url" controls preload="none" class="w-full" />
                </div>

                <AttachmentGallery
                    :attachments="letter.attachments"
                    :removable="letter.isChangeable"
                    :disabled="form.processing"
                    class="mt-6"
                    @remove="removeAttachment"
                />

                <section v-if="letter.goals.length" class="mt-8">
                    <h2 class="mb-3 text-sm font-medium text-stone-500">Metas e previsões</h2>
                    <GoalList :goals="letter.goals" />
                </section>
            </div>

            <div v-if="letter.canCancel" class="mt-6 flex justify-end">
                <Button variant="destructive" :disabled="form.processing" @click="cancel">Cancelar envio</Button>
            </div>
        </div>
    </PublicLayout>
</template>
