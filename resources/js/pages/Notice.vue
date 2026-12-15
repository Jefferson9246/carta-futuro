<script setup lang="ts">
import ResendConfirmation from '@/components/notices/ResendConfirmation.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CircleAlert, Info, MailCheck, PartyPopper } from 'lucide-vue-next';
import { computed } from 'vue';

/** Página curta de aviso (confirmações, e-mail enviado, links expirados). */
const props = defineProps<{
    kind: 'success' | 'info' | 'email' | 'error';
    title: string;
    text: string;
    resendUrl?: string | null;
}>();

const icon = computed(() => ({ success: PartyPopper, info: Info, email: MailCheck, error: CircleAlert })[props.kind]);
</script>

<template>
    <Head :title="title" />

    <PublicLayout>
        <div
            class="mx-auto mt-16 max-w-lg rounded-2xl border border-stone-200 bg-white p-8 text-center shadow-sm dark:border-stone-800 dark:bg-stone-900"
        >
            <component :is="icon" class="mx-auto size-12 text-amber-700 dark:text-amber-400" />
            <h1 class="mt-4 font-serif text-2xl font-semibold">{{ title }}</h1>
            <p class="mt-3 text-stone-600 dark:text-stone-400">{{ text }}</p>
            <p v-if="kind === 'email'" class="mt-3 text-sm text-stone-500">Não chegou? Olhe a caixa de spam.</p>
            <ResendConfirmation v-if="resendUrl" :url="resendUrl" />

            <Link :href="route('home')" class="mt-6 block text-sm text-amber-800 underline underline-offset-4 dark:text-amber-300">
                Voltar para o início
            </Link>
        </div>
    </PublicLayout>
</template>
