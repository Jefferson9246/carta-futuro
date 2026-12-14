<script setup lang="ts">
import AttachmentGallery from '@/components/letters/AttachmentGallery.vue';
import { Button } from '@/components/ui/button';
import PublicLayout from '@/layouts/PublicLayout.vue';
import type { LetterAttachmentItem } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { MailOpen, PenLine } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps<{
    token: string;
    letter: {
        subject: string;
        body: string;
        isToSelf: boolean;
        senderName: string | null;
        recipientName: string | null;
        writtenOn: string;
        deliveredOn: string | null;
        wasSealed: boolean;
        openedAt: string | null;
        attachments: LetterAttachmentItem[];
    };
}>();

type Phase = 'closed' | 'opening' | 'open';

// Quem já abriu antes vai direto para a carta; a animação é da primeira vez.
const phase = ref<Phase>(props.letter.openedAt ? 'open' : 'closed');

const heading = computed(() => (props.letter.isToSelf ? 'Uma carta do seu passado' : `${props.letter.senderName || 'Alguém'} escreveu para você`));

const firstOpenedOn = computed(() =>
    props.letter.openedAt ? new Date(props.letter.openedAt).toLocaleDateString('pt-BR', { day: 'numeric', month: 'long', year: 'numeric' }) : null,
);

function open() {
    if (phase.value !== 'closed') return;

    // Registra a abertura (POST, para não contar visitas de robôs de e-mail).
    router.post(route('letters.open.mark', props.token), {}, { preserveState: true, preserveScroll: true });

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion) {
        phase.value = 'open';
        return;
    }

    phase.value = 'opening';
    setTimeout(() => (phase.value = 'open'), 1700);
}
</script>

<template>
    <Head :title="phase === 'open' ? letter.subject : heading">
        <meta name="robots" content="noindex, nofollow" />
        <meta name="referrer" content="no-referrer" />
    </Head>

    <PublicLayout>
        <!-- Envelope fechado / abrindo -->
        <section v-if="phase !== 'open'" class="mx-auto flex max-w-xl flex-col items-center pb-8 pt-12 text-center">
            <p class="text-sm uppercase tracking-wide text-stone-500">Escrita em {{ letter.writtenOn }}</p>
            <h1 class="mt-2 font-serif text-3xl font-semibold tracking-tight sm:text-4xl">{{ heading }}</h1>

            <button type="button" class="envelope mt-12" :class="{ 'is-opening': phase === 'opening' }" :aria-label="'Abrir a carta'" @click="open">
                <span class="envelope-back" />
                <span class="envelope-letter">
                    <span class="block h-2 w-3/4 rounded bg-stone-200" />
                    <span class="mt-2 block h-2 w-full rounded bg-stone-200" />
                    <span class="mt-2 block h-2 w-5/6 rounded bg-stone-200" />
                </span>
                <span class="envelope-front" />
                <span class="envelope-flap" />
                <span class="envelope-seal" aria-hidden="true">✦</span>
            </button>

            <p v-if="letter.wasSealed" class="mt-8 max-w-sm text-sm text-stone-500">
                Esta carta foi selada: ninguém, nem quem escreveu, leu o que está aqui dentro desde {{ letter.writtenOn }}.
            </p>

            <Button size="lg" class="mt-8" :disabled="phase === 'opening'" @click="open"><MailOpen /> Abrir a carta</Button>
        </section>

        <!-- Carta aberta -->
        <Transition
            appear
            enter-active-class="transition duration-700 ease-out"
            enter-from-class="translate-y-6 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
        >
            <article v-if="phase === 'open'" class="mx-auto mt-10 max-w-2xl">
                <p class="text-center text-sm text-stone-500">
                    Escrita em {{ letter.writtenOn }}<template v-if="letter.deliveredOn"> · entregue em {{ letter.deliveredOn }}</template>
                </p>

                <div class="mt-4 rounded-2xl border border-stone-200 bg-white p-8 shadow-sm dark:border-stone-800 dark:bg-stone-900 sm:p-12">
                    <p v-if="!letter.isToSelf && letter.recipientName" class="font-serif text-lg text-stone-500">Para {{ letter.recipientName }},</p>
                    <h1 class="mt-2 font-serif text-3xl font-semibold tracking-tight">{{ letter.subject }}</h1>
                    <div class="mt-8 whitespace-pre-line font-serif text-lg leading-relaxed text-stone-800 dark:text-stone-200">
                        {{ letter.body }}
                    </div>
                    <p v-if="letter.senderName" class="mt-10 text-right font-serif text-lg italic">— {{ letter.senderName }}</p>

                    <AttachmentGallery :attachments="letter.attachments" class="mt-10" />
                </div>

                <p v-if="firstOpenedOn" class="mt-4 text-center text-xs text-stone-400">Aberta pela primeira vez em {{ firstOpenedOn }}.</p>

                <div class="mt-10 rounded-2xl border border-dashed border-stone-300 p-6 text-center dark:border-stone-700">
                    <p class="font-serif text-lg">
                        {{
                            letter.isToSelf
                                ? 'E agora, o que você diria para o seu eu do futuro?'
                                : 'Que tal escrever a sua própria carta para o futuro?'
                        }}
                    </p>
                    <Button as-child class="mt-4">
                        <Link :href="route('home')"><PenLine /> Escrever uma carta</Link>
                    </Button>
                </div>
            </article>
        </Transition>
    </PublicLayout>
</template>

<style scoped>
.envelope {
    position: relative;
    width: min(320px, 80vw);
    aspect-ratio: 3 / 2;
    perspective: 900px;
    cursor: pointer;
    transition: transform 0.3s ease;
}
.envelope:hover:not(.is-opening) {
    transform: translateY(-4px) rotate(-1deg);
}
.envelope > span {
    position: absolute;
}
.envelope-back {
    inset: 0;
    border-radius: 6px;
    background: #e9d5b4;
}
.envelope-letter {
    left: 8%;
    right: 8%;
    top: 8%;
    bottom: 8%;
    z-index: 1;
    border-radius: 4px;
    background: #fffdf8;
    padding: 14% 10%;
    box-shadow: 0 1px 3px rgb(0 0 0 / 0.12);
    transition: transform 0.9s cubic-bezier(0.2, 0.8, 0.2, 1) 0.55s;
}
.envelope-front {
    inset: 0;
    z-index: 2;
    border-radius: 6px;
    background: #f0dfc2;
    clip-path: polygon(0 0, 50% 52%, 100% 0, 100% 100%, 0 100%);
    box-shadow: inset 0 -2px 0 rgb(0 0 0 / 0.04);
}
.envelope-flap {
    left: 0;
    right: 0;
    top: 0;
    height: 58%;
    z-index: 3;
    background: #dcc39a;
    clip-path: polygon(0 0, 100% 0, 50% 100%);
    transform-origin: top;
    transition:
        transform 0.6s ease-in-out,
        z-index 0s linear 0.3s;
}
.envelope-seal {
    left: 50%;
    top: 58%;
    z-index: 4;
    display: grid;
    width: 44px;
    height: 44px;
    place-items: center;
    border-radius: 9999px;
    background: #9a3412;
    color: #fde68a;
    font-size: 18px;
    box-shadow: 0 2px 6px rgb(0 0 0 / 0.25);
    transform: translate(-50%, -50%);
    transition:
        opacity 0.25s ease,
        transform 0.25s ease;
}
.is-opening .envelope-seal {
    opacity: 0;
    transform: translate(-50%, -50%) scale(1.6);
}
.is-opening .envelope-flap {
    z-index: 0;
    transform: rotateX(180deg);
}
.is-opening .envelope-letter {
    transform: translateY(-55%);
}

@media (prefers-reduced-motion: reduce) {
    .envelope,
    .envelope > span {
        transition: none !important;
    }
}
</style>
