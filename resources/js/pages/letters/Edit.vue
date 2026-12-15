<script setup lang="ts">
import LetterFormFields from '@/components/letters/LetterFormFields.vue';
import { Button } from '@/components/ui/button';
import { useUploadLimits } from '@/composables/useUploadLimits';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, LetterAttachmentItem, LetterFormData } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

const props = defineProps<{
    letterId: string;
    values: LetterFormData;
    attachments: LetterAttachmentItem[];
    voice: LetterAttachmentItem | null;
    canReplyToSender: boolean;
    replySenderName: string | null;
    maxYearsAhead: number;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Minhas cartas', href: '/dashboard' },
    { title: props.values.subject, href: route('my-letters.show', props.letterId) },
    { title: 'Editar', href: route('my-letters.edit', props.letterId) },
];

const form = useForm<LetterFormData>({ ...props.values });

const { requestSizeError } = useUploadLimits();

const submit = () => {
    const sizeError = requestSizeError(form);
    if (sizeError) {
        form.setError('attachments', sizeError);
        return;
    }

    // Arquivos só seguem em multipart via POST; o _method faz o Laravel tratar como PUT.
    form.transform((data) => ({ ...data, _method: 'put' })).post(route('my-letters.update', props.letterId), {
        preserveScroll: true,
        forceFormData: true,
    });
};
</script>

<template>
    <Head title="Editar carta" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="mx-auto grid w-full max-w-3xl gap-6 p-4 sm:p-6">
            <h1 class="text-2xl font-semibold tracking-tight">Editar carta</h1>

            <LetterFormFields
                :form="form"
                :max-years-ahead="maxYearsAhead"
                :existing-attachments="attachments"
                :existing-voice="voice"
                :can-reply-to-sender="canReplyToSender"
                :reply-sender-name="replySenderName"
            />

            <div class="flex justify-end gap-2">
                <Button variant="outline" as-child>
                    <Link :href="route('my-letters.show', letterId)">Voltar</Link>
                </Button>
                <Button type="submit" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                    Salvar alterações
                </Button>
            </div>
        </form>
    </AppLayout>
</template>
