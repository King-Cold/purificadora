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
            host: '10.64.130.30',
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
            },
        }),
        publishRootPwaAssets(),
    ],
});
