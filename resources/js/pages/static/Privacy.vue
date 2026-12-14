<script setup lang="ts">
import StaticPage from '@/components/landing/StaticPage.vue';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage<SharedData>();
</script>

<template>
    <StaticPage title="Política de privacidade" updated-on="14 de dezembro de 2026">
        <p>Esta página explica, sem rodeios, o que o {{ page.props.name }} guarda, como protege e o que você pode fazer com os seus dados.</p>

        <h2>O que guardamos</h2>
        <ul>
            <li>O seu e-mail e, se você informar, o seu nome.</li>
            <li>Para cada carta: assunto, texto, metas, data ou intervalo de entrega, fuso horário e o e-mail de quem vai receber.</li>
            <li>Fotos e recados de voz que você anexar.</li>
            <li>Nas cápsulas em grupo: o nome e o e-mail de quem organiza e de cada pessoa que deixa uma mensagem.</li>
            <li>Se você criar uma conta: a senha, guardada apenas como hash.</li>
        </ul>

        <h2>Como protegemos</h2>
        <ul>
            <li>O assunto e o texto das cartas, as metas e as mensagens das cápsulas ficam cifrados no banco de dados.</li>
            <li>Fotos e áudios ficam num armazenamento privado, que só é acessado pelos links da própria carta. Esses arquivos não são cifrados.</li>
            <li>Os links de abertura e de gerenciamento são guardados apenas como hash: nem quem tem acesso ao banco consegue reconstruí-los.</li>
            <li>
                O painel da equipe mostra só dados de funcionamento (datas, situação da entrega, totais) e os e-mails aparecem mascarados. Não há tela
                para ler o conteúdo das cartas.
            </li>
            <li>Quando a carta é selada, nem você consegue lê-la antes da data.</li>
        </ul>

        <h2>Para que usamos</h2>
        <p>
            Só para entregar as cartas e as cápsulas: confirmar o seu e-mail, mandar os avisos e o link de abertura na data certa. Não vendemos dados,
            não exibimos anúncios e não há mural público.
        </p>

        <h2>Com quem compartilhamos</h2>
        <p>
            Os e-mails são enviados por um provedor de envio de e-mails, que recebe o endereço de destino e o conteúdo dos avisos. O texto da carta
            nunca vai no e-mail: ele só é exibido no site, na abertura. O e-mail de confirmação mostra o assunto da carta, exceto quando ela é selada.
            A hospedagem do site também processa os dados para manter o serviço no ar.
        </p>

        <h2>Cookies</h2>
        <p>
            Usamos apenas cookies necessários: o da sessão (para manter você conectado) e o de proteção contra falsificação de formulários. A
            preferência de tema claro ou escuro fica guardada só no seu navegador. Não há cookies de publicidade nem de rastreamento.
        </p>

        <h2>Seus direitos</h2>
        <ul>
            <li>Ver e editar as suas cartas pela conta, enquanto não forem seladas ou entregues.</li>
            <li>Cancelar qualquer carta antes da entrega, pela conta ou pelo link de gerenciamento.</li>
            <li>Alterar o seu nome e e-mail nas configurações da conta.</li>
            <li>
                Excluir a sua conta. As cartas já agendadas continuam guardadas e são entregues na data, porque foram escritas para o futuro. Se não
                quiser isso, cancele-as antes de excluir a conta.
            </li>
        </ul>
        <p>Você também pode pedir acesso, correção ou exclusão dos seus dados, nos termos da Lei Geral de Proteção de Dados (Lei nº 13.709/2018).</p>

        <p class="text-sm text-stone-500">Veja também os <Link :href="route('terms')">termos de uso</Link>.</p>
    </StaticPage>
</template>
