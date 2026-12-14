<script setup lang="ts">
import StaticPage from '@/components/landing/StaticPage.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage<SharedData>();
</script>

<template>
    <StaticPage :title="`Sobre o ${page.props.name}`">
        <p class="text-lg">
            O {{ page.props.name }} guarda cartas para o futuro. Você escreve hoje, escolhe a data e, quando ela chegar, a carta é entregue para você,
            para alguém especial ou para um grupo inteiro.
        </p>

        <h2>Por que “lacre”</h2>
        <p>
            Antes do envelope adesivo, as cartas eram fechadas com cera. O lacre garantia duas coisas: que ninguém tinha lido no caminho e que a carta
            só seria aberta por quem devia. É essa a ideia aqui. A carta fica guardada e cifrada até o dia marcado, e você pode selá-la de vez, sem
            poder reler nem mudar uma vírgula.
        </p>

        <h2>Abrir é um momento</h2>
        <p>
            A carta não chega como mais uma mensagem na caixa de entrada. No dia certo você recebe um aviso, e a carta se abre no site, com as fotos,
            o recado de voz e as metas que você anotou. Dá para marcar o que se cumpriu e responder ao seu eu do passado, e a resposta vira uma nova
            carta.
        </p>

        <h2>Também em grupo</h2>
        <p>
            Com a <Link :href="route('capsules.create')">cápsula em grupo</Link>, uma turma, uma família ou uma equipe deixam mensagens no mesmo
            envelope. Ninguém lê nada antes da data, e todos recebem o link de abertura ao mesmo tempo.
        </p>

        <h2>Privacidade em primeiro lugar</h2>
        <p>
            Não existe mural público nem leitura pela equipe. Os textos ficam cifrados e o painel administrativo só mostra dados de funcionamento.
            Veja os detalhes na <Link :href="route('privacy')">política de privacidade</Link>.
        </p>
    </StaticPage>
</template>
