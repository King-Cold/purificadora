import { onMounted, onUnmounted } from 'vue';
import { router } from '@inertiajs/vue3';

/**
 * Recarga silenciosamente los props indicados de Inertia cuando el usuario
 * vuelve a enfocar la pestaña o app (por ejemplo al regresar desde WhatsApp).
 */
export function useAutoRefreshOnFocus(onlyProps, options = {}) {
    const minIntervalMs = options.minIntervalMs ?? 3000;
    const shouldSkip = options.shouldSkip ?? (() => false);

    let lastReloadAt = 0;
    let inFlight = false;

    const triggerReload = () => {
        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            return;
        }
        if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
            return;
        }
        if (inFlight || shouldSkip()) {
            return;
        }
        const now = Date.now();
        if (now - lastReloadAt < minIntervalMs) {
            return;
        }

        lastReloadAt = now;
        inFlight = true;

        router.reload({
            only: onlyProps,
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                inFlight = false;
            },
        });
    };

    const handleVisibilityChange = () => {
        if (document.visibilityState === 'visible') {
            triggerReload();
        }
    };

    onMounted(() => {
        document.addEventListener('visibilitychange', handleVisibilityChange);
        window.addEventListener('focus', triggerReload);
    });

    onUnmounted(() => {
        document.removeEventListener('visibilitychange', handleVisibilityChange);
        window.removeEventListener('focus', triggerReload);
    });
}
