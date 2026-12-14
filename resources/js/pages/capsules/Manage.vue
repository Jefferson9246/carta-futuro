<script setup lang="ts">
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { BreadcrumbItem, SharedData } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import { Check, Copy, Lock, Trash2, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    inLayout: boolean;
    capsule: {
        title: string;
        description: string | null;
        status: string;
        statusLabel: string;
        openDate: string;
        closeDate: string;
        inviteUrl: string | null;
        acceptsContributions: boolean;
        canCancel: boolean;
        cancelUrl: string;
    };
    contributions: { id: number; authorName: string; confirmedAt: string; removeUrl: string | null }[];
}>();

const page = usePage<SharedData>();
const layout = computed(() => (props.inLayout ? AppLayout : PublicLayout));
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Minhas cartas', href: '/dashboard' },
    { title: props.capsule.title, href: '#' },
];

const copied = ref(false);
async function copyInvite() {
    if (!props.capsule.inviteUrl) return;
    await navigator.clipboard.writeText(props.capsule.inviteUrl);
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
}

const busy = ref(false);
const options = { preserveScroll: true, onStart: () => (busy.value = true), onFinish: () => (busy.value = false) };

function remove(contribution: { authorName: string; removeUrl: string | null }) {
    if (!contribution.removeUrl) return;
    if (!confirm(`Remover a mensagem de ${contribution.authorName}? Ela não poderá ser recuperada.`)) return;
    router.delete(contribution.removeUrl, options);
}

function cancel() {
    if (!confirm('Cancelar a cápsula? Ela não será aberta e o convite deixa de funcionar.')) return;
    router.post(props.capsule.cancelUrl, {}, options);
}
</script>

<template>
    <Head :title="capsule.title">
        <meta name="robots" content="noindex, nofollow" />
    </Head>

    <component :is="layout" v-bind="inLayout ? { breadcrumbs } : {}">
        <div class="mx-auto mt-6 flex w-full max-w-2xl flex-col gap-6 p-4">
            <div
                v-if="page.props.flash.status"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200"
            >
                {{ page.props.flash.status }}
            </div>

            <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-stone-800 dark:bg-stone-900 sm:p-8">
                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-medium text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                    {{ capsule.statusLabel }}
                </span>
                <h1 class="mt-4 font-serif text-2xl font-semibold">{{ capsule.title }}</h1>
                <p class="mt-1 text-sm text-stone-500">Mensagens até {{ capsule.closeDate }} · abre em {{ capsule.openDate }}</p>
                <p v-if="capsule.description" class="mt-4 whitespace-pre-line text-stone-600 dark:text-stone-400">{{ capsule.description }}</p>

                <div v-if="capsule.inviteUrl" class="mt-6 grid gap-2">
                    <span class="text-sm font-medium">Link de convite</span>
                    <div class="flex gap-2">
                        <input
                            :value="capsule.inviteUrl"
                            readonly
                            class="w-full rounded-md border border-stone-300 bg-stone-50 px-3 py-2 text-sm dark:border-stone-700 dark:bg-stone-800"
                            @focus="($event.target as HTMLInputElement).select()"
                        />
                        <Button variant="outline" type="button" @click="copyInvite">
                            <Check v-if="copied" /><Copy v-else /> {{ copied ? 'Copiado' : 'Copiar' }}
                        </Button>
                    </div>
                    <p v-if="!capsule.acceptsContributions" class="text-xs text-stone-500">O prazo para mensagens terminou.</p>
                </div>
            </div>

            <section class="grid gap-3">
                <h2 class="flex items-center gap-2 text-sm font-medium text-stone-500">
                    <Users class="size-4" /> Quem já participou ({{ contributions.length }})
                </h2>
                <p class="flex items-center gap-1.5 text-xs text-stone-500">
                    <Lock class="size-3" /> As mensagens ficam lacradas até a abertura, inclusive para você.
                </p>
                <div v-if="!contributions.length" class="rounded-xl border border-dashed p-6 text-center text-sm text-stone-500">
                    Ninguém participou ainda. Compartilhe o link de convite.
                </div>
                <div
                    v-for="contribution in contributions"
                    :key="contribution.id"
                    class="flex items-center justify-between gap-3 rounded-xl border px-4 py-3"
                >
                    <div>
                        <p class="font-medium">{{ contribution.authorName }}</p>
                        <p class="text-xs text-stone-500">em {{ new Date(contribution.confirmedAt).toLocaleDateString('pt-BR') }}</p>
                    </div>
                    <Button v-if="contribution.removeUrl" variant="ghost" size="sm" :disabled="busy" @click="remove(contribution)">
                        <Trash2 /> Remover
                    </Button>
                </div>
            </section>

            <div v-if="capsule.canCancel" class="flex justify-end">
                <Button variant="destructive" :disabled="busy" @click="cancel">Cancelar cápsula</Button>
            </div>
        </div>
    </component>
</template>
