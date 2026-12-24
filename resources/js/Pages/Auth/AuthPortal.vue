<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, ChevronRight, Home, LogIn, User, UserPlus } from 'lucide-vue-next';
</script>

<template>
    <Head title="Acceso · Puritronic" />

    <div class="auth-portal relative min-h-screen w-full bg-[#F7FBFF] antialiased text-[#0B2559] flex flex-col justify-between overflow-hidden selection:bg-[#087FC4] selection:text-white">
        <!-- Curvas proporcionales en móvil/tablet -->
        <svg
            viewBox="0 0 430 130"
            preserveAspectRatio="xMidYMin slice"
            class="lg:hidden absolute top-0 inset-x-0 w-full h-[130px] pointer-events-none select-none"
            aria-hidden="true"
        >
            <path
                d="M0,0 L185,0 C140,48 75,85 0,108 Z"
                fill="#DCF0FD"
                fill-opacity="0.85"
            />
            <path
                d="M295,0 L430,0 L430,92 C368,75 330,38 295,0 Z"
                fill="#E5F4FD"
                fill-opacity="0.9"
            />
        </svg>
        <svg
            viewBox="0 0 430 96"
            preserveAspectRatio="xMidYMax slice"
            class="lg:hidden absolute bottom-0 inset-x-0 w-full h-[96px] pointer-events-none select-none"
            aria-hidden="true"
        >
            <path
                d="M0,48 C70,62 130,80 195,96 L0,96 Z"
                fill="#0E84D4"
                fill-opacity="0.85"
            />
            <path
                d="M0,68 C48,76 92,86 138,96 L0,96 Z"
                fill="#0B3B78"
            />
            <path
                d="M240,96 C308,70 368,48 430,32 L430,96 Z"
                fill="#0E84D4"
                fill-opacity="0.9"
            />
            <path
                d="M305,96 C355,78 394,64 430,56 L430,96 Z"
                fill="#0B3B78"
            />
        </svg>

        <!-- Curvas y ondas azul cielo / azul marino en escritorio -->
        <svg
            viewBox="0 0 1440 820"
            preserveAspectRatio="xMidYMid slice"
            class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none select-none"
            aria-hidden="true"
        >
            <path
                d="M0,0 L350,0 C255,105 160,185 85,295 C40,360 15,400 0,435 Z"
                fill="#DCF0FD"
                fill-opacity="0.82"
            />
            <path
                d="M1110,0 L1440,0 L1440,560 C1315,465 1230,295 1175,140 C1150,70 1132,32 1110,0 Z"
                fill="#E3F3FD"
                fill-opacity="0.85"
            />
            <path
                d="M0,590 C105,630 220,735 390,820 L0,820 Z"
                fill="#0E84D4"
                fill-opacity="0.88"
            />
            <path
                d="M0,675 C85,710 175,765 280,820 L0,820 Z"
                fill="#0B3B78"
            />
            <path
                d="M1040,820 C1180,750 1305,635 1440,560 L1440,820 Z"
                fill="#0E84D4"
                fill-opacity="0.9"
            />
            <path
                d="M1160,820 C1265,765 1355,695 1440,652 L1440,820 Z"
                fill="#0B3B78"
            />
        </svg>

        <!-- Barra superior -->
        <header class="w-full max-w-5xl mx-auto px-4 sm:px-6 pt-5 pb-3 flex items-center justify-between relative z-10">
            <Link
                href="/"
                class="w-10 h-10 rounded-full flex items-center justify-center bg-white border border-[#DCEAF3] text-[#0B2559] hover:text-[#087FC4] hover:border-[#087FC4]/45 shadow-[0_4px_14px_rgba(11,59,120,0.06)] transition duration-150"
                title="Volver al inicio"
                aria-label="Volver al inicio"
            >
                <Home class="w-4 h-4" />
            </Link>

            <Link href="/" class="inline-flex items-center">
                <img
                    src="/images/logo.webp"
                    alt="Puritronic Agua Purificada"
                    class="h-8 sm:h-9 w-auto object-contain"
                />
            </Link>

            <div class="w-10" aria-hidden="true" />
        </header>

        <!-- Contenedor principal -->
        <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-4 sm:py-6 flex items-center justify-center relative z-10">
            <div class="w-full max-w-[920px] relative portal-enter">
                <!-- Gotas decorativas reutilizables -->
                <img
                    src="/images/landing-water-drops.webp"
                    alt=""
                    class="hidden md:block absolute -top-12 -right-8 w-9 h-auto pointer-events-none select-none"
                    aria-hidden="true"
                />
                <img
                    src="/images/landing-water-drops.webp"
                    alt=""
                    class="hidden md:block absolute -bottom-10 -left-10 w-8 h-auto -scale-x-100 pointer-events-none select-none"
                    aria-hidden="true"
                />

                <div class="bg-white border border-[#DCEAF3] rounded-[28px] shadow-[0_18px_48px_rgba(11,59,120,0.09)] p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">
                    <!-- Panel visual izquierdo con ilustración vectorial existente ampliada -->
                    <div class="lg:col-span-6 bg-gradient-to-b from-[#EFF7FE] to-[#E2F2FD] border border-[#D4EBFB] rounded-[20px] p-5 sm:p-6 flex items-center justify-center relative overflow-hidden">
                        <img
                            src="/images/landing-water-drops.webp"
                            alt=""
                            class="absolute top-4 right-4 w-6 h-auto pointer-events-none select-none opacity-85"
                            aria-hidden="true"
                        />

                        <div class="w-56 sm:w-72 lg:w-full max-w-[340px] mx-auto relative z-10">
                            <img
                                src="/images/opciondeir.svg"
                                alt="Seleccionar acceso Puritronic"
                                class="w-full h-auto object-contain mx-auto"
                            />
                        </div>
                    </div>

                    <!-- Panel de opciones derecho -->
                    <div class="lg:col-span-6 py-3 sm:py-6 px-2 sm:px-5 flex flex-col justify-center">
                        <div class="w-full max-w-md mx-auto space-y-6">
                            <div class="space-y-2 text-center lg:text-left">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-semibold bg-[#F2F9FE] text-[#087FC4] border border-[#CFE6FA]">
                                    <User class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                    <span>Bienvenido a Puritronic</span>
                                </span>

                                <h1 class="text-2xl sm:text-[28px] font-bold text-[#0B2559] tracking-tight leading-tight">
                                    ¿Cómo deseas ingresar?
                                </h1>
                                <p class="text-xs sm:text-sm text-[#526071] leading-relaxed">
                                    Inicia sesión en tu cuenta o regístrate en segundos para gestionar tus pedidos.
                                </p>
                            </div>

                            <!-- Opciones principales de la plataforma -->
                            <div class="space-y-3">
                                <!-- Opción 1: Iniciar Sesión -->
                                <Link
                                    :href="route('login')"
                                    class="group w-full flex items-center justify-between p-2.5 sm:p-3 pr-4 sm:pr-5 rounded-full bg-[#0B3B78] hover:bg-[#082E5E] text-white shadow-[0_8px_22px_rgba(11,59,120,0.22)] transition duration-150"
                                >
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-10 h-10 rounded-full bg-white/15 text-white flex items-center justify-center shrink-0">
                                            <LogIn class="w-4 h-4" aria-hidden="true" />
                                        </div>
                                        <span class="text-sm sm:text-[15px] font-semibold text-white">
                                            Iniciar sesión
                                        </span>
                                    </div>
                                    <div class="w-8 h-8 rounded-full bg-white/15 text-white flex items-center justify-center shrink-0 ml-3 group-hover:translate-x-0.5 transition-transform duration-150">
                                        <ArrowRight class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                </Link>

                                <!-- Opción 2: Crear Cuenta -->
                                <Link
                                    :href="route('register')"
                                    class="group w-full flex items-center justify-between p-2.5 sm:p-3 pr-4 sm:pr-5 rounded-full bg-white hover:bg-[#F3FAFE] border border-[#CFE6FA] hover:border-[#087FC4] shadow-[0_4px_14px_rgba(11,59,120,0.05)] transition duration-150"
                                >
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-10 h-10 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] group-hover:bg-[#087FC4] group-hover:border-[#087FC4] group-hover:text-white flex items-center justify-center shrink-0 transition-colors duration-150">
                                            <UserPlus class="w-4 h-4" aria-hidden="true" />
                                        </div>
                                        <span class="text-sm sm:text-[15px] font-semibold text-[#0B2559]">
                                            Crear cuenta
                                        </span>
                                    </div>
                                    <div class="w-8 h-8 rounded-full bg-[#F3F9FE] text-[#5E7187] group-hover:bg-[#E5F4FD] group-hover:text-[#087FC4] flex items-center justify-center shrink-0 ml-3 transition-colors duration-150">
                                        <ChevronRight class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer discreto -->
        <footer class="w-full py-4 text-center text-xs text-[#5E7187] relative z-10">
            Puritronic &copy; {{ new Date().getFullYear() }}
        </footer>
    </div>
</template>

<style scoped>
.auth-portal {
    font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
}

@keyframes portalFadeUp {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.portal-enter {
    animation: portalFadeUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
}

@media (prefers-reduced-motion: reduce) {
    .portal-enter {
        animation: none !important;
    }
}
</style>
