<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

        <title inertia>{{ config('app.name', 'Puritronic') }}</title>

        <!-- Favicon -->
        <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=8">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=8">
        <link rel="icon" href="/favicon.ico?v=8" sizes="any">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=8">

        <!-- PWA Meta Tags -->
        <meta name="theme-color" content="#07377B">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="Puritronic Hocabá">
        <link rel="manifest" href="/manifest.webmanifest?v=8">

        <style>
            #pwa-splash {
                display: none;
                position: fixed;
                inset: 0;
                z-index: 99999;
                background: #07377B;
                color: #ffffff;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 24px;
                font-family: 'Outfit', 'Inter', system-ui, -apple-system, sans-serif;
                transition: opacity 0.35s ease, visibility 0.35s ease;
            }
            html.pwa-standalone #pwa-splash {
                display: flex;
            }
            #pwa-splash.is-hidden {
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
            }
            .pwa-splash-rings {
                position: relative;
                width: 148px;
                height: 148px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .pwa-splash-ring {
                position: absolute;
                inset: 0;
                border-radius: 9999px;
                border: 1.5px solid rgba(124, 196, 248, 0.28);
                animation: pwaRingPulse 2s cubic-bezier(0.22, 1, 0.36, 1) infinite;
            }
            .pwa-splash-ring.r2 {
                inset: -14px;
                border-color: rgba(8, 127, 196, 0.22);
                animation-delay: 0.45s;
            }
            .pwa-splash-logo-wrap {
                position: relative;
                width: 108px;
                height: 108px;
                border-radius: 28px;
                background: rgba(255, 255, 255, 0.08);
                border: 1px solid rgba(255, 255, 255, 0.14);
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 14px;
                animation: pwaLogoIn 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
            }
            .pwa-splash-logo-wrap img {
                width: 100%;
                height: 100%;
                object-fit: contain;
            }
            .pwa-splash-brand {
                margin-top: 22px;
                text-align: center;
                animation: pwaFadeUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) 0.1s both;
            }
            .pwa-splash-title {
                font-size: 24px;
                font-weight: 800;
                letter-spacing: 0.12em;
                line-height: 1;
                margin: 0;
            }
            .pwa-splash-bar {
                width: 132px;
                height: 3px;
                border-radius: 9999px;
                background: #D92332;
                margin: 9px auto 8px auto;
            }
            .pwa-splash-sub {
                font-size: 11px;
                font-weight: 700;
                letter-spacing: 0.26em;
                color: #7CC4F8;
                text-transform: uppercase;
                margin: 0;
            }
            .pwa-splash-loader {
                position: absolute;
                bottom: max(42px, env(safe-area-inset-bottom, 42px));
                width: 140px;
                height: 3.5px;
                border-radius: 9999px;
                background: rgba(255, 255, 255, 0.14);
                overflow: hidden;
            }
            .pwa-splash-loader::after {
                content: '';
                display: block;
                width: 48%;
                height: 100%;
                border-radius: 9999px;
                background: #38BDF8;
                animation: pwaBarSlide 1.1s ease-in-out infinite;
            }
            @keyframes pwaRingPulse {
                0% { transform: scale(0.92); opacity: 0.85; }
                100% { transform: scale(1.22); opacity: 0; }
            }
            @keyframes pwaLogoIn {
                from { opacity: 0; transform: scale(0.86); }
                to { opacity: 1; transform: scale(1); }
            }
            @keyframes pwaFadeUp {
                from { opacity: 0; transform: translateY(10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            @keyframes pwaBarSlide {
                0% { transform: translateX(-110%); }
                100% { transform: translateX(230%); }
            }
        </style>
        <script>
            (function () {
                var standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
                if (standalone && !sessionStorage.getItem('puritronic_splash_shown')) {
                    document.documentElement.classList.add('pwa-standalone');
                    window.__pwaSplashStart = Date.now();
                }
            })();
        </script>

        <!-- Fonts (carga asíncrona no bloqueante para render inicial instantáneo) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            rel="preload"
            as="style"
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Manrope:wght@400;600;700&family=Outfit:wght@600;700;800&family=Poppins:wght@400;600;700&display=swap"
            onload="this.onload=null;this.rel='stylesheet'"
        >
        <noscript>
            <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Manrope:wght@400;600;700&family=Outfit:wght@600;700;800&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
        </noscript>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        <div id="pwa-splash" aria-hidden="true">
            <div class="pwa-splash-rings">
                <div class="pwa-splash-ring"></div>
                <div class="pwa-splash-ring r2"></div>
                <div class="pwa-splash-logo-wrap">
                    <img src="/images/puritronic-emblem.webp" alt="Puritronic Hocabá">
                </div>
            </div>
            <div class="pwa-splash-brand">
                <p class="pwa-splash-title">PURITRONIC</p>
                <div class="pwa-splash-bar"></div>
                <p class="pwa-splash-sub">Hocabá · Agua Purificada</p>
            </div>
            <div class="pwa-splash-loader"></div>
        </div>
        @inertia
    </body>
</html>
 