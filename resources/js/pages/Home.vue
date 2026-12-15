<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import LandingSections from '@/components/landing/LandingSections.vue';
import LetterFormFields from '@/components/letters/LetterFormFields.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useUploadLimits } from '@/composables/useUploadLimits';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LetterFormData, ReplyTo, SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { CornerDownRight, LoaderCircle } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    maxYearsAhead: number;
    replyTo?: ReplyTo;
}>();

const page = usePage<SharedData>();
const user = computed(() => page.props.auth.user);

const oneYearFromNow = (() => {
    const date = new Date();
    date.setFullYear(date.getFullYear() + 1);
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
})();

const form = useForm<LetterFormData>({
    subject: props.replyTo ? `Re: ${props.replyTo.subject}`.slice(0, 150) : '',
    body: '',
    date_mode: 'exact',
    deliver_on: oneYearFromNow,
    deliver_from: '',
    deliver_until: '',
    timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || 'America/Sao_Paulo',
    sender_email: props.replyTo?.readerEmail ?? '',
    sender_name: props.replyTo?.readerName ?? '',
    recipient_type: 'self',
    recipient_email: '',
    recipient_name: '',
    is_sealed: false,
    goals: [],
    reply_token: props.replyTo?.token,
    attachments: [],
    voice: null,
    website: '',
});

const { requestSizeError } = useUploadLimits();

const submit = () => {
    const sizeError = requestSizeError(form);
    if (sizeError) {
        form.setError('attachments', sizeError);
        return;
    }

    form.post(route('letters.store'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Escreva uma carta para o futuro" />

    <PublicLayout>
        <section v-if="replyTo" class="mx-auto max-w-2xl pb-8 pt-10 text-center">
            <p class="flex items-center justify-center gap-1.5 text-sm uppercase tracking-wide text-stone-500">
                <CornerDownRight class="size-4" /> Respondendo à carta de {{ replyTo.writtenOn }}
            </p>
            <h1 class="mt-2 font-serif text-4xl font-semibold tracking-tight">
                {{ replyTo.isToSelf ? 'Responda ao seu eu do passado' : `Responda a ${replyTo.senderName || 'quem te escreveu'}` }}
            </h1>
            <p class="mt-4 text-lg text-stone-600 dark:text-stone-400">
                <template v-if="replyTo.goalsTotal">
                    Você cumpriu {{ replyTo.goalsAchieved }} de {{ replyTo.goalsTotal }} {{ replyTo.goalsTotal === 1 ? 'meta' : 'metas' }}.
                </template>
                Conte o que mudou e escolha quando esta resposta deve chegar: ela vira mais uma carta para o futuro.
            </p>
        </section>

        <section v-else class="mx-auto max-w-2xl pb-8 pt-10 text-center">
            <h1 class="font-serif text-4xl font-semibold tracking-tight sm:text-5xl">{{ $page.props.name }}, de você para você</h1>
            <p class="mt-4 text-lg text-stone-600 dark:text-stone-400">
                Escreva uma carta para você (ou para alguém) e escolha quando ela deve chegar. Nós guardamos e entregamos por e-mail na data certa.
            </p>
        </section>

        <form
            @submit.prevent="submit"
            class="mx-auto grid max-w-2xl gap-6 rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-stone-800 dark:bg-stone-900 sm:p-8"
        >
            <LetterFormFields
                :form="form"
                :max-years-ahead="maxYearsAhead"
                :can-reply-to-sender="!!replyTo && !replyTo.isToSelf"
                :reply-sender-name="replyTo?.senderName"
            >
                <template #sender>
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
                        <p class="text-xs text-stone-500 sm:col-span-2">
                            Vamos enviar um link para confirmar que o e-mail é seu antes de agendar a carta.
                        </p>
                    </div>
                    <p v-else class="text-sm text-stone-600 dark:text-stone-400">
                        Enviando como <strong>{{ user.email }}</strong
                        >.
                    </p>
                </template>
            </LetterFormFields>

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

        <LandingSections v-if="!replyTo" :max-years-ahead="maxYearsAhead" />
    </PublicLayout>
</template>
