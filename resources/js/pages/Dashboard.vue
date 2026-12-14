<script setup lang="ts">
import LetterStatusBadge from '@/components/letters/LetterStatusBadge.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem, LetterSummary } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import { Lock, Mail, Paperclip, PenLine, Users } from 'lucide-vue-next';

defineProps<{
    upcoming: LetterSummary[];
    past: LetterSummary[];
    capsules: { id: string; title: string; openDate: string; statusLabel: string; contributionsCount: number }[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Minhas cartas', href: '/dashboard' }];
</script>

<template>
    <Head title="Minhas cartas" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex w-full max-w-4xl flex-col gap-8 p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Minhas cartas</h1>
                    <p class="text-sm text-muted-foreground">Cartas que você escreveu e ainda vão chegar — e as que já chegaram.</p>
                </div>
                <div class="flex gap-2">
                    <Button variant="outline" as-child>
                        <Link :href="route('capsules.create')"><Users /> Criar cápsula</Link>
                    </Button>
                    <Button as-child>
                        <Link :href="route('home')"><PenLine /> Escrever carta</Link>
                    </Button>
                </div>
            </div>

            <div v-if="!upcoming.length && !past.length && !capsules.length" class="rounded-xl border border-dashed p-10 text-center">
                <Mail class="mx-auto size-10 text-muted-foreground" />
                <p class="mt-3 font-medium">Você ainda não escreveu nenhuma carta.</p>
                <p class="text-sm text-muted-foreground">Que tal escrever a primeira para o seu eu de daqui a um ano?</p>
            </div>

            <section v-if="upcoming.length" class="grid gap-3">
                <h2 class="text-sm font-medium text-muted-foreground">A caminho ({{ upcoming.length }})</h2>
                <Link
                    v-for="letter in upcoming"
                    :key="letter.id"
                    :href="route('my-letters.show', letter.id)"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 transition hover:bg-accent"
                >
                    <div class="min-w-0">
                        <p v-if="letter.subject" class="truncate font-medium">{{ letter.subject }}</p>
                        <p v-else class="flex items-center gap-1.5 font-medium text-muted-foreground"><Lock class="size-4" /> Carta selada</p>
                        <p class="text-sm text-muted-foreground">
                            Chega em {{ letter.deliveryDate }} · {{ letter.isToSelf ? 'para você' : `para ${letter.recipient}` }}
                            <span v-if="letter.attachmentsCount" class="ml-1 inline-flex items-center gap-0.5 align-middle">
                                <Paperclip class="size-3.5" /> {{ letter.attachmentsCount }}
                            </span>
                        </p>
                    </div>
                    <LetterStatusBadge :status="letter.status" :label="letter.statusLabel" />
                </Link>
            </section>

            <section v-if="capsules.length" class="grid gap-3">
                <h2 class="text-sm font-medium text-muted-foreground">Cápsulas que você organiza ({{ capsules.length }})</h2>
                <Link
                    v-for="capsule in capsules"
                    :key="capsule.id"
                    :href="route('my-capsules.show', capsule.id)"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 transition hover:bg-accent"
                >
                    <div class="min-w-0">
                        <p class="flex items-center gap-1.5 truncate font-medium">
                            <Users class="size-4 text-muted-foreground" /> {{ capsule.title }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            Abre em {{ capsule.openDate }} · {{ capsule.contributionsCount }}
                            {{ capsule.contributionsCount === 1 ? 'mensagem' : 'mensagens' }}
                        </p>
                    </div>
                    <span class="rounded-full bg-muted px-2.5 py-0.5 text-xs">{{ capsule.statusLabel }}</span>
                </Link>
            </section>

            <section v-if="past.length" class="grid gap-3">
                <h2 class="text-sm font-medium text-muted-foreground">Entregues e encerradas ({{ past.length }})</h2>
                <Link
                    v-for="letter in past"
                    :key="letter.id"
                    :href="route('my-letters.show', letter.id)"
                    class="flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4 opacity-90 transition hover:bg-accent"
                >
                    <div class="min-w-0">
                        <p class="truncate font-medium">{{ letter.subject }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ letter.deliveryDate }} · {{ letter.isToSelf ? 'para você' : `para ${letter.recipient}` }}
                        </p>
                    </div>
                    <LetterStatusBadge :status="letter.status" :label="letter.statusLabel" />
                </Link>
            </section>
        </div>
    </AppLayout>
</template>
