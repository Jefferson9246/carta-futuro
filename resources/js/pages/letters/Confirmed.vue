<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CalendarCheck, CircleAlert, Info } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    result: 'confirmed' | 'already' | 'cancelled' | 'invalid';
    deliveryDate?: string;
    email?: string;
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
                text: 'O link de confirmação vale por 48 horas. Escreva a carta de novo para receber um novo link.',
            };
    }
});
</script>

<template>
    <Head :title="content.title" />

    <PublicLayout>
        <div class="mx-auto mt-16 max-w-lg rounded-2xl border border-stone-200 bg-white p-8 text-center shadow-sm dark:border-stone-800 dark:bg-stone-900">
            <component :is="content.icon" class="mx-auto size-12 text-amber-700 dark:text-amber-400" />
            <h1 class="mt-4 font-serif text-2xl font-semibold">{{ content.title }}</h1>
            <p class="mt-3 text-stone-600 dark:text-stone-400">{{ content.text }}</p>
            <Link :href="route('home')" class="mt-6 inline-block text-sm text-amber-800 underline underline-offset-4 dark:text-amber-300">
                Escrever outra carta
            </Link>
        </div>
    </PublicLayout>
</template>
