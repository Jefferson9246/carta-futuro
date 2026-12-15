<script setup lang="ts">
import ResendConfirmation from '@/components/notices/ResendConfirmation.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CalendarCheck, CircleAlert, Info } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    result: 'confirmed' | 'already' | 'cancelled' | 'invalid';
    deliveryDate?: string;
    email?: string;
    resendUrl?: string | null;
}>();

const content = computed(() => {
    switch (props.result) {
        case 'confirmed':
            return {
                icon: CalendarCheck,
                title: 'Carta confirmada!',
                text: `Ela está guardada e será entregue em ${props.deliveryDate}. Enviamos para ${props.email} um link para gerenciar a carta até lá.`,
            };
        case 'already':
            return {
                icon: Info,
                title: 'Esta carta já estava confirmada',
                text: `Está tudo certo: a entrega continua marcada para ${props.deliveryDate}.`,
            };
        case 'cancelled':
            return {
                icon: Info,
                title: 'Esta carta foi cancelada',
                text: 'Ela não será enviada. Se quiser, escreva uma nova carta.',
            };
        default:
            return {
                icon: CircleAlert,
                title: 'Link inválido ou expirado',
                text: props.resendUrl
                    ? 'O link de confirmação vale por 48 horas. Peça um novo abaixo: a sua carta continua guardada.'
                    : 'Este link não é válido. Se a carta ainda não foi confirmada, escreva de novo para receber um novo link.',
            };
    }
});
</script>

<template>
    <Head :title="content.title" />

    <PublicLayout>
        <div
            class="mx-auto mt-16 max-w-lg rounded-2xl border border-stone-200 bg-white p-8 text-center shadow-sm dark:border-stone-800 dark:bg-stone-900"
        >
            <component :is="content.icon" class="mx-auto size-12 text-amber-700 dark:text-amber-400" />
            <h1 class="mt-4 font-serif text-2xl font-semibold">{{ content.title }}</h1>
            <p class="mt-3 text-stone-600 dark:text-stone-400">{{ content.text }}</p>
            <ResendConfirmation v-if="resendUrl" :url="resendUrl" />
            <Link :href="route('home')" class="mt-6 block text-sm text-amber-800 underline underline-offset-4 dark:text-amber-300">
                Escrever outra carta
            </Link>
        </div>
    </PublicLayout>
</template>
