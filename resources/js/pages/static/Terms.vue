<script setup lang="ts">
import StaticPage from '@/components/landing/StaticPage.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage<SharedData>();
</script>

<template>
    <StaticPage title="Termos de uso" updated-on="14 de dezembro de 2026">
        <p>Ao usar o {{ page.props.name }}, você concorda com estes termos.</p>

        <h2>O serviço</h2>
        <p>
            O {{ page.props.name }} guarda cartas e cápsulas em grupo e as entrega por e-mail na data escolhida. Fazemos o possível para que toda
            carta chegue no dia certo, mas a entrega depende de fatores fora do nosso controle, como o provedor de e-mail de quem recebe, filtros de
            spam e endereços que deixaram de existir.
        </p>

        <h2>O que você escreve</h2>
        <ul>
            <li>O conteúdo das cartas é seu e de responsabilidade sua.</li>
            <li>
                Não use o serviço para enviar ameaças, assédio, spam, conteúdo ilegal ou mensagens para quem não quer recebê-las. Só indique o e-mail
                de outra pessoa se tiver motivo para acreditar que ela quer receber a sua carta.
            </li>
            <li>Podemos bloquear envios e contas que desrespeitem estes termos.</li>
        </ul>

        <h2>Cartas seladas</h2>
        <p>Uma carta selada não pode ser lida nem editada antes da entrega, nem por você. Ela ainda pode ser cancelada até a data marcada.</p>

        <h2>Cápsulas em grupo</h2>
        <p>
            Quem organiza a cápsula pode remover mensagens antes da abertura e cancelar a cápsula. Quem participa aceita que a sua mensagem e o seu
            nome sejam vistos por todas as pessoas que receberem o link de abertura.
        </p>

        <h2>Limitações</h2>
        <p>
            O serviço é oferecido como está. Não guarde na carta a única cópia de algo importante, como senhas ou documentos. Se o serviço for
            encerrado, avisaremos com antecedência pelo e-mail cadastrado.
        </p>

        <h2>Mudanças</h2>
        <p>Se estes termos mudarem, a data no topo será atualizada. Mudanças importantes serão avisadas por e-mail.</p>

        <p class="text-sm text-stone-500">Veja também a <Link :href="route('privacy')">política de privacidade</Link>.</p>
    </StaticPage>
</template>
