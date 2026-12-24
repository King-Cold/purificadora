import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { showFlashNotifications } from './utils/swal';

if (import.meta.env.PROD && 'serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    });
}

const rawAppName = import.meta.env.VITE_APP_NAME;
const appName = rawAppName && rawAppName !== 'Laravel' ? rawAppName : 'Puritronic';

router.on('success', (event) => {
    showFlashNotifications(event.detail?.page?.props?.flash);
});

createInertiaApp({
    title: (title) => {
        if (!title) return appName;
        return /puritronic/i.test(title) ? title : `${title} · ${appName}`;
    },
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        showFlashNotifications(props.initialPage?.props?.flash);

        const app = createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);

        const splash = document.getElementById('pwa-splash');
        if (splash && document.documentElement.classList.contains('pwa-standalone')) {
            const elapsed = Date.now() - (window.__pwaSplashStart || Date.now());
            const remaining = Math.max(0, 650 - elapsed);
            setTimeout(() => {
                splash.classList.add('is-hidden');
                try { sessionStorage.setItem('puritronic_splash_shown', '1'); } catch {}
                setTimeout(() => {
                    document.documentElement.classList.remove('pwa-standalone');
                    splash.remove();
                }, 380);
            }, remaining);
        }

        return app;
    },
    progress: {
        color: '#087FC4',
    },
});
