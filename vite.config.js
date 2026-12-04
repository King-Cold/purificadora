import fs from 'node:fs';
import path from 'node:path';
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa';

function publishRootPwaAssets() {
    return {
        name: 'publish-root-pwa-assets',
        enforce: 'post',
        closeBundle: {
            sequential: true,
            order: 'post',
            handler() {
                const buildDir = path.resolve('public/build');
                const publicDir = path.resolve('public');
                if (!fs.existsSync(buildDir)) return;

                for (const entry of fs.readdirSync(publicDir)) {
                    if (/^workbox-.*\.js$/.test(entry) || entry === 'sw.js' || entry === 'manifest.webmanifest') {
                        fs.rmSync(path.join(publicDir, entry), { force: true });
                    }
                }

                for (const entry of fs.readdirSync(buildDir)) {
                    if (/^workbox-.*\.js$/.test(entry) || entry === 'sw.js' || entry === 'manifest.webmanifest') {
                        fs.copyFileSync(path.join(buildDir, entry), path.join(publicDir, entry));
                    }
                }
            },
        },
    };
}

export default defineConfig({

    server: {
        host: '0.0.0.0',
        port: 5173,
        cors: true,
        hmr: {
            host: '192.168.0.101',
        },
    },
    plugins: [
        laravel({
            input: 'resources/js/app.js',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        VitePWA({
            registerType: 'autoUpdate',
            injectRegister: null,
            manifest: {
                name: 'Puritronic',
                short_name: 'Puritronic',
                description: 'Sistema de Gestión Puritronic',
                start_url: '/',
                scope: '/',
                theme_color: '#1E1545',
                background_color: '#ffffff',
                display: 'standalone',
                orientation: 'portrait',
                icons: [
                    {
                        src: '/pwa-192x192.png',
                        sizes: '192x192',
                        type: 'image/png',
                    },
                    {
                        src: '/pwa-512x512.png',
                        sizes: '512x512',
                        type: 'image/png',
                    },
                ],
            },
            workbox: {
                globPatterns: ['**/*.{js,css,ico,png,svg,woff2}'],
                navigateFallback: null,
                modifyURLPrefix: {
                    '': '/build/',
                },
                runtimeCaching: [
                    {
                        urlPattern: ({ request, url }) =>
                            url.pathname === '/repartidor/reparto' &&
                            request.headers.get('X-Inertia') === 'true',
                        handler: 'NetworkFirst',
                        options: {
                            cacheName: 'repartidor-reparto-inertia-v1',
                            networkTimeoutSeconds: 4,
                            matchOptions: {
                                ignoreSearch: true,
                            },
                            cacheableResponse: {
                                statuses: [200],
                            },
                            expiration: {
                                maxEntries: 6,
                                maxAgeSeconds: 60 * 60 * 24 * 7,
                            },
                        },
                    },
                    {
                        urlPattern: ({ request, url }) =>
                            url.pathname === '/repartidor/reparto' &&
                            request.headers.get('X-Inertia') !== 'true' &&
                            (request.mode === 'navigate' || (request.headers.get('Accept') || '').includes('text/html')),
                        handler: 'NetworkFirst',
                        options: {
                            cacheName: 'repartidor-reparto-html-v1',
                            networkTimeoutSeconds: 4,
                            matchOptions: {
                                ignoreSearch: true,
                            },
                            cacheableResponse: {
                                statuses: [200],
                            },
                            expiration: {
                                maxEntries: 4,
                                maxAgeSeconds: 60 * 60 * 24 * 7,
                            },
                        },
                    },
                ],
            },
        }),
        publishRootPwaAssets(),
    ],
});
