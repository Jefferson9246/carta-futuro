import '../css/app.css';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { initializeTheme } from './composables/useAppearance';

const appName = import.meta.env.VITE_APP_NAME || 'Lacre';

createInertiaApp({
    title: (title) => `${title} · ${appName}`,
    resolve: (name) => resolvePageComponent(`./pages/${name}.vue`, import.meta.glob<DefineComponent>('./pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#4B5563',
    },
});

// Envio grande demais (413): o servidor descarta o formulário inteiro. Em vez do modal
// padrão do Inertia, avisa e mantém a pessoa na página com o que já escreveu.
router.on('invalid', (event) => {
    if (event.detail.response.status === 413) {
        event.preventDefault();
        window.alert(event.detail.response.data?.message ?? 'O envio passou do limite de tamanho. Tente com arquivos menores.');
    }
});

// This will set light / dark mode on page load...
initializeTheme();
