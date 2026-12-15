<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { LoaderCircle, RotateCw } from 'lucide-vue-next';
import { ref } from 'vue';

/** Botão "reenviar e-mail de confirmação". A URL é assinada pelo servidor. */
const props = defineProps<{
    url: string;
}>();

const sending = ref(false);

function resend() {
    router.post(props.url, {}, { onStart: () => (sending.value = true), onFinish: () => (sending.value = false) });
}
</script>

<template>
    <button
        type="button"
        class="mt-4 inline-flex items-center gap-2 rounded-md border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-100 disabled:opacity-60 dark:border-stone-700 dark:hover:bg-stone-800"
        :disabled="sending"
        @click="resend"
    >
        <LoaderCircle v-if="sending" class="size-4 animate-spin" />
        <RotateCw v-else class="size-4" />
        Reenviar e-mail de confirmação
    </button>
</template>
