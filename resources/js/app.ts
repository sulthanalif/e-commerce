import 'driver.js/dist/driver.css';
import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import axios from 'axios';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import { ZiggyVue } from 'ziggy-js';
import CookieConsent from './components/frontend/CookieConsent.vue';
import { initializeTheme } from './composables/useAppearance';
import { initAnalytics } from './lib/analytics';

declare global {
    interface Window {
        APP_NAME: string;
    }
}

axios.defaults.withXSRFToken = true;
axios.defaults.withCredentials = true;

const appName = window.APP_NAME || import.meta.env.VITE_APP_NAME || 'Jaya PC Jakarta';

initAnalytics();

createInertiaApp({
    // Aturan akhiran sama dengan app/Support/Seo.php.
    title: (title) => {
        if (!title) return appName;
        return /jaya pc/i.test(title) ? title : `${title} - ${appName}`;
    },
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
        // Di luar App supaya tampil di semua layout, termasuk halaman error.
        createApp(CookieConsent).mount(
            document.body.appendChild(document.createElement('div')),
        );
    },
    progress: {
        color: '#4B5563',
    },
});

// This will set light / dark mode on page load...
initializeTheme();
