<script setup lang="ts">
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { PenLine, Users } from 'lucide-vue-next';

defineProps<{
    capsule: {
        title: string;
        description: string | null;
        organizerName: string | null;
        createdOn: string;
        openDate: string;
    };
    viewerName: string | null;
    contributions: { id: number; authorName: string; body: string; isMine: boolean }[];
}>();
</script>

<template>
    <Head :title="capsule.title">
        <meta name="robots" content="noindex, nofollow" />
        <meta name="referrer" content="no-referrer" />
    </Head>

    <PublicLayout>
        <section class="mx-auto max-w-3xl pb-8 pt-10 text-center">
            <p class="flex items-center justify-center gap-1.5 text-sm uppercase tracking-wide text-stone-500">
                <Users class="size-4" /> Cápsula criada em {{ capsule.createdOn }}
            </p>
            <h1 class="mt-2 font-serif text-4xl font-semibold tracking-tight">{{ capsule.title }}</h1>
            <p v-if="capsule.description" class="mt-4 whitespace-pre-line text-lg text-stone-600 dark:text-stone-400">{{ capsule.description }}</p>
            <p class="mt-4 text-sm text-stone-500">
                {{ viewerName ? `${viewerName}, ` : ''
                }}{{ contributions.length === 1 ? '1 mensagem' : `${contributions.length} mensagens` }} guardadas até {{ capsule.openDate }}.
            </p>
        </section>

        <div v-if="!contributions.length" class="mx-auto max-w-xl rounded-2xl border border-dashed p-8 text-center text-stone-500">
            Ninguém deixou mensagem nesta cápsula.
        </div>

        <div class="mx-auto grid max-w-3xl gap-6 sm:grid-cols-2">
            <article
                v-for="(contribution, index) in contributions"
                :key="contribution.id"
                class="capsule-card rounded-2xl border border-stone-200 bg-white p-6 shadow-sm dark:border-stone-800 dark:bg-stone-900"
                :class="{ 'ring-2 ring-amber-400': contribution.isMine }"
                :style="{ animationDelay: `${index * 120}ms` }"
            >
                <div class="whitespace-pre-line font-serif leading-relaxed text-stone-800 dark:text-stone-200">{{ contribution.body }}</div>
                <p class="mt-4 text-right font-serif italic text-stone-500">
                    — {{ contribution.authorName }}<span v-if="contribution.isMine" class="not-italic"> (você)</span>
                </p>
            </article>
        </div>

        <div class="mx-auto mt-12 max-w-xl rounded-2xl border border-dashed border-stone-300 p-6 text-center dark:border-stone-700">
            <p class="font-serif text-lg">Que tal começar a próxima?</p>
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                <Button as-child>
                    <Link :href="route('capsules.create')"><Users /> Criar outra cápsula</Link>
                </Button>
                <Button variant="outline" as-child>
                    <Link :href="route('home')"><PenLine /> Escrever uma carta</Link>
                </Button>
            </div>
        </div>
    </PublicLayout>
</template>

<style scoped>
.capsule-card {
    animation: rise 0.6s ease-out both;
}
@keyframes rise {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
}
@media (prefers-reduced-motion: reduce) {
    .capsule-card {
        animation: none;
    }
}
</style>
