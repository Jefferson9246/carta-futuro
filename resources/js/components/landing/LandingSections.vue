<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarClock, Goal, Lock, Mic, PenLine, Reply, Stamp, Users } from 'lucide-vue-next';

defineProps<{
    maxYearsAhead: number;
}>();

const steps = [
    { icon: PenLine, title: 'Escreva', text: 'Uma carta para você, para alguém especial ou para um grupo. Pode juntar fotos e um recado de voz.' },
    { icon: Stamp, title: 'Lacre', text: 'Confirme o e-mail e a carta fica guardada, cifrada, até a data que você escolheu.' },
    { icon: CalendarClock, title: 'Abra no futuro', text: 'No dia certo chega um aviso por e-mail com o link para abrir a carta no site.' },
];

const features = [
    {
        icon: Lock,
        title: 'Carta selada',
        text: 'Depois de agendada, nem você consegue reler. A surpresa fica guardada de verdade.',
    },
    {
        icon: Goal,
        title: 'Metas e previsões',
        text: 'Anote o que quer ter conquistado. Quando a carta chegar, marque o que deu certo.',
    },
    {
        icon: CalendarClock,
        title: 'Data surpresa',
        text: 'Escolha um intervalo e deixe o dia exato ser sorteado. Você só descobre quando chegar.',
    },
    {
        icon: Mic,
        title: 'Recado de voz',
        text: 'Grave até três minutos de áudio. Ouvir a própria voz anos depois é outra experiência.',
    },
    {
        icon: Reply,
        title: 'Responda ao passado',
        text: 'Ao abrir uma carta, escreva a resposta. Ela vira uma nova carta para o futuro.',
    },
    {
        icon: Users,
        title: 'Cápsula em grupo',
        text: 'Turma, família ou equipe deixam mensagens num mesmo envelope, aberto todos juntos.',
    },
];
</script>

<template>
    <div class="mx-auto mt-24 grid max-w-4xl gap-24">
        <section aria-labelledby="como-funciona">
            <h2 id="como-funciona" class="text-center font-serif text-3xl font-semibold tracking-tight">Como funciona</h2>
            <ol class="mt-10 grid gap-8 sm:grid-cols-3">
                <li v-for="(step, index) in steps" :key="step.title" class="text-center">
                    <span
                        class="mx-auto flex size-12 items-center justify-center rounded-full border border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-400"
                    >
                        <component :is="step.icon" class="size-5" />
                    </span>
                    <h3 class="mt-4 font-serif text-xl font-semibold">{{ index + 1 }}. {{ step.title }}</h3>
                    <p class="mt-2 text-stone-600 dark:text-stone-400">{{ step.text }}</p>
                </li>
            </ol>
        </section>

        <section aria-labelledby="diferenciais">
            <h2 id="diferenciais" class="text-center font-serif text-3xl font-semibold tracking-tight">Mais do que um e-mail atrasado</h2>
            <p class="mx-auto mt-3 max-w-xl text-center text-stone-600 dark:text-stone-400">
                Recursos pensados para que abrir a carta seja um momento, não só mais uma mensagem na caixa de entrada.
            </p>
            <ul class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <li
                    v-for="feature in features"
                    :key="feature.title"
                    class="rounded-xl border border-stone-200 bg-white p-5 dark:border-stone-800 dark:bg-stone-900"
                >
                    <component :is="feature.icon" class="size-5 text-amber-700 dark:text-amber-400" />
                    <h3 class="mt-3 font-semibold">{{ feature.title }}</h3>
                    <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">{{ feature.text }}</p>
                </li>
            </ul>
        </section>

        <section
            aria-labelledby="capsula"
            class="rounded-2xl border border-amber-200 bg-amber-50 px-6 py-10 text-center dark:border-amber-900 dark:bg-amber-950/40 sm:px-12"
        >
            <Users class="mx-auto size-8 text-amber-700 dark:text-amber-400" />
            <h2 id="capsula" class="mt-4 font-serif text-3xl font-semibold tracking-tight">Uma cápsula do tempo para o grupo</h2>
            <p class="mx-auto mt-3 max-w-xl text-stone-700 dark:text-stone-300">
                Crie a cápsula, compartilhe o link de convite e cada pessoa deixa a sua mensagem. Ninguém lê nada antes da abertura: no dia marcado,
                todos recebem o link ao mesmo tempo.
            </p>
            <Link
                :href="route('capsules.create')"
                class="mt-6 inline-flex items-center rounded-md bg-stone-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-stone-700 dark:bg-stone-100 dark:text-stone-900 dark:hover:bg-stone-300"
            >
                Criar uma cápsula
            </Link>
        </section>

        <section aria-labelledby="perguntas" class="mx-auto w-full max-w-2xl">
            <h2 id="perguntas" class="text-center font-serif text-3xl font-semibold tracking-tight">Perguntas frequentes</h2>
            <div class="mt-8 divide-y divide-stone-200 border-y border-stone-200 dark:divide-stone-800 dark:border-stone-800">
                <details class="group py-4">
                    <summary class="cursor-pointer list-none font-medium marker:hidden">Preciso criar uma conta?</summary>
                    <p class="mt-2 text-stone-600 dark:text-stone-400">
                        Não. Basta confirmar o seu e-mail. Com uma conta você vê todas as suas cartas num só lugar e pode editá-las antes do envio
                        (exceto as seladas).
                    </p>
                </details>
                <details class="group py-4">
                    <summary class="cursor-pointer list-none font-medium marker:hidden">Até quando posso agendar?</summary>
                    <p class="mt-2 text-stone-600 dark:text-stone-400">
                        Até {{ maxYearsAhead }} anos à frente. Na data surpresa, o intervalo precisa ter pelo menos duas semanas.
                    </p>
                </details>
                <details class="group py-4">
                    <summary class="cursor-pointer list-none font-medium marker:hidden">Alguém pode ler a minha carta?</summary>
                    <p class="mt-2 text-stone-600 dark:text-stone-400">
                        O assunto, o texto e as metas ficam cifrados no banco de dados, e a equipe não tem tela para lê-los. Detalhes na
                        <Link :href="route('privacy')" class="underline underline-offset-2">política de privacidade</Link>.
                    </p>
                </details>
                <details class="group py-4">
                    <summary class="cursor-pointer list-none font-medium marker:hidden">Posso desistir depois de agendar?</summary>
                    <p class="mt-2 text-stone-600 dark:text-stone-400">
                        Sim. Até a data de entrega você pode cancelar a carta, mesmo selada, pela sua conta ou pelo link de gerenciamento que enviamos
                        na confirmação.
                    </p>
                </details>
                <details class="group py-4">
                    <summary class="cursor-pointer list-none font-medium marker:hidden">O que posso anexar?</summary>
                    <p class="mt-2 text-stone-600 dark:text-stone-400">
                        Até cinco fotos (JPG, PNG ou WebP, com até 5 MB cada) e um recado de voz de até três minutos.
                    </p>
                </details>
            </div>
        </section>
    </div>
</template>
