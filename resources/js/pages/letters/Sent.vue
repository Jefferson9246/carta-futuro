<script setup lang="ts">
import ResendConfirmation from '@/components/notices/ResendConfirmation.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CalendarCheck, MailCheck } from 'lucide-vue-next';

defineProps<{
    needsConfirmation: boolean;
    email: string;
    deliveryDate: string;
    resendUrl?: string | null;
}>();
</script>

<template>
    <Head :title="needsConfirmation ? 'Confirme seu e-mail' : 'Carta agendada'" />

    <PublicLayout>
        <div
            class="mx-auto mt-16 max-w-lg rounded-2xl border border-stone-200 bg-white p-8 text-center shadow-sm dark:border-stone-800 dark:bg-stone-900"
        >
            <template v-if="needsConfirmation">
                <MailCheck class="mx-auto size-12 text-amber-700 dark:text-amber-400" />
                <h1 class="mt-4 font-serif text-2xl font-semibold">Confira seu e-mail</h1>
                <p class="mt-3 text-stone-600 dark:text-stone-400">
                    Enviamos um link para <strong>{{ email }}</strong
                    >. Clique nele para confirmar e agendar sua carta para <strong>{{ deliveryDate }}</strong
                    >.
                </p>
                <p class="mt-3 text-sm text-stone-500">Não chegou? Olhe a caixa de spam. Sem a confirmação, a carta não será enviada.</p>
                <ResendConfirmation v-if="resendUrl" :url="resendUrl" />
            </template>
            <template v-else>
                <CalendarCheck class="mx-auto size-12 text-amber-700 dark:text-amber-400" />
                <h1 class="mt-4 font-serif text-2xl font-semibold">Carta agendada!</h1>
                <p class="mt-3 text-stone-600 dark:text-stone-400">
                    Ela será entregue em <strong>{{ deliveryDate }}</strong
                    >. Mandamos os detalhes para <strong>{{ email }}</strong
                    >.
                </p>
            </template>

            <Link :href="route('home')" class="mt-6 block text-sm text-amber-800 underline underline-offset-4 dark:text-amber-300">
                Escrever outra carta
            </Link>
        </div>
    </PublicLayout>
</template>
