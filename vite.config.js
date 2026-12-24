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
            host: '192.168.0.102',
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
                name: 'Puritronic Hocabá',
                short_name: 'Puritronic',
                description: 'Purificadora de Agua Puritronic Hocabá',
                start_url: '/login?source=pwa',
                scope: '/',
                theme_color: '#07377B',
                background_color: '#07377B',
                display: 'standalone',
                orientation: 'portrait',
                icons: [
                    {
                        src: '/pwa-192x192.png?v=8',
                        sizes: '192x192',
                        type: 'image/png',
                        purpose: 'any maskable',
                    },
                    {
                        src: '/pwa-512x512.png?v=8',
                        sizes: '512x512',
                        type: 'image/png',
                        purpose: 'any maskable',
                    },
                ],
            },
            workbox: {
                globPatterns: ['**/*.{js,css,ico,png,webp,svg,woff2}'],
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
                    {
                        urlPattern: ({ url }) => url.pathname.startsWith('/images/'),
                        handler: 'CacheFirst',
                        options: {
                            cacheName: 'puritronic-images-v1',
                            cacheableResponse: {
                                statuses: [0, 200],
                            },
                            expiration: {
                                maxEntries: 40,
                                maxAgeSeconds: 60 * 60 * 24 * 30,
                            },
                        },
                    },
                ],
            },
        }),
        publishRootPwaAssets(),
    ],
    build: {
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (!id.includes('node_modules')) return;
                    if (id.includes('lucide-vue-next')) return 'vendor-icons';
                    if (id.includes('sweetalert2')) return 'vendor-swal';
                    if (id.includes('@inertiajs') || id.includes('/vue/') || id.includes('@vue/')) return 'vendor-vue';
                    return 'vendor';
                },
            },
        },
    },
});
