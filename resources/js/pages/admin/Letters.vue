<script setup lang="ts">
import AdminShell from '@/components/admin/AdminShell.vue';
import Pager from '@/components/admin/Pager.vue';
import LetterStatusBadge from '@/components/letters/LetterStatusBadge.vue';
import { Button } from '@/components/ui/button';
import type { LetterStatus } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { Lock, MailOpen, RotateCw, Sparkles, UserRound } from 'lucide-vue-next';

interface AdminLetter {
    id: string;
    createdAt: string;
    deliverAt: string;
    status: LetterStatus;
    statusLabel: string;
    sender: string;
    recipient: string | null;
    hasAccount: boolean;
    isSealed: boolean;
    isSurpriseDate: boolean;
    attempts: number;
    failureReason: string | null;
    openedAt: string | null;
    canRetry: boolean;
}

defineProps<{
    letters: {
        data: AdminLetter[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { status: string | null };
    statuses: { value: string; label: string }[];
}>();

const date = (iso: string) => new Date(iso).toLocaleDateString('pt-BR');

function filter(status: string | null) {
    router.get(route('admin.letters'), status ? { status } : {}, { preserveScroll: true });
}

function retry(letter: AdminLetter) {
    router.post(route('admin.letters.retry', letter.id), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Cartas · Administração" />

    <AdminShell title="Cartas">
        <p class="text-sm text-muted-foreground">Só metadados de entrega: o conteúdo das cartas nunca aparece aqui, e os e-mails são mascarados.</p>

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="rounded-full border px-3 py-1 text-xs"
                :class="!filters.status ? 'bg-accent font-medium' : 'text-muted-foreground'"
                @click="filter(null)"
            >
                Todas
            </button>
            <button
                v-for="status in statuses"
                :key="status.value"
                type="button"
                class="rounded-full border px-3 py-1 text-xs"
                :class="filters.status === status.value ? 'bg-accent font-medium' : 'text-muted-foreground'"
                @click="filter(status.value)"
            >
                {{ status.label }}
            </button>
        </div>

        <div class="overflow-x-auto rounded-xl border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-normal">Situação</th>
                        <th class="px-4 py-2 font-normal">Remetente → destinatário</th>
                        <th class="px-4 py-2 font-normal">Escrita</th>
                        <th class="px-4 py-2 font-normal">Entrega</th>
                        <th class="px-4 py-2 font-normal">Detalhes</th>
                        <th class="px-4 py-2" />
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!letters.data.length">
                        <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Nenhuma carta.</td>
                    </tr>
                    <tr v-for="letter in letters.data" :key="letter.id" class="border-t align-top">
                        <td class="px-4 py-3"><LetterStatusBadge :status="letter.status" :label="letter.statusLabel" /></td>
                        <td class="px-4 py-3">
                            <span class="flex items-center gap-1">
                                <UserRound v-if="letter.hasAccount" class="size-3.5 text-muted-foreground" aria-label="Tem conta" />
                                {{ letter.sender }}
                            </span>
                            <span class="text-muted-foreground">→ {{ letter.recipient ?? 'para si mesmo' }}</span>
                        </td>
                        <td class="px-4 py-3 tabular-nums">{{ date(letter.createdAt) }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ date(letter.deliverAt) }}</td>
                        <td class="px-4 py-3">
                            <span class="flex flex-wrap gap-1.5 text-xs text-muted-foreground">
                                <span v-if="letter.isSealed" class="inline-flex items-center gap-0.5"><Lock class="size-3" /> selada</span>
                                <span v-if="letter.isSurpriseDate" class="inline-flex items-center gap-0.5"
                                    ><Sparkles class="size-3" /> surpresa</span
                                >
                                <span v-if="letter.openedAt" class="inline-flex items-center gap-0.5"
                                    ><MailOpen class="size-3" /> aberta {{ date(letter.openedAt) }}</span
                                >
                                <span v-if="letter.attempts">{{ letter.attempts }} tentativa(s)</span>
                            </span>
                            <p v-if="letter.failureReason" class="mt-1 max-w-xs text-xs text-red-700 dark:text-red-300">{{ letter.failureReason }}</p>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <Button v-if="letter.canRetry" size="sm" variant="outline" @click="retry(letter)"><RotateCw /> Reenviar</Button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pager :meta="letters" />
    </AdminShell>
</template>
