<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Eye, EyeOff, Home, Lock, LogIn, Mail } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps({
    canResetPassword: {
        type: Boolean,
        default: true,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Iniciar sesión · Puritronic" />

    <div class="auth-page relative min-h-screen w-full bg-[#F7FBFF] antialiased text-[#0B2559] flex flex-col justify-between overflow-hidden selection:bg-[#087FC4] selection:text-white">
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
                :href="route('auth.portal')"
                class="w-10 h-10 rounded-full flex items-center justify-center bg-white border border-[#DCEAF3] text-[#0B2559] hover:text-[#087FC4] hover:border-[#087FC4]/45 shadow-[0_4px_14px_rgba(11,59,120,0.06)] transition duration-150"
                title="Volver"
                aria-label="Volver"
            >
                <ArrowLeft class="w-4 h-4" />
            </Link>

            <Link href="/" class="inline-flex items-center">
                <img
                    src="/images/logo.webp"
                    alt="Puritronic Agua Purificada"
                    class="h-8 sm:h-9 w-auto object-contain"
                />
            </Link>

            <Link
                href="/"
                class="w-10 h-10 rounded-full flex items-center justify-center bg-white border border-[#DCEAF3] text-[#0B2559] hover:text-[#087FC4] hover:border-[#087FC4]/45 shadow-[0_4px_14px_rgba(11,59,120,0.06)] transition duration-150"
                title="Ir al inicio"
                aria-label="Ir al inicio"
            >
                <Home class="w-4 h-4" />
            </Link>
        </header>

        <!-- Contenedor principal -->
        <main class="flex-1 w-full max-w-5xl mx-auto px-4 sm:px-6 py-4 sm:py-6 flex items-center justify-center relative z-10">
            <div class="w-full max-w-[920px] relative auth-enter">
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
                    <!-- Columna ilustración vectorial ampliada -->
                    <div class="lg:col-span-6 bg-gradient-to-b from-[#EFF7FE] to-[#E2F2FD] border border-[#D4EBFB] rounded-[20px] p-5 sm:p-6 flex items-center justify-center relative overflow-hidden">
                        <img
                            src="/images/landing-water-drops.webp"
                            alt=""
                            class="absolute top-4 right-4 w-6 h-auto pointer-events-none select-none opacity-85"
                            aria-hidden="true"
                        />

                        <div class="w-52 sm:w-72 lg:w-full max-w-[340px] mx-auto relative z-10">
                            <img
                                src="/images/login.svg"
                                alt="Iniciar sesión en Puritronic"
                                class="w-full h-auto object-contain mx-auto"
                            />
                        </div>
                    </div>

                    <!-- Columna formulario -->
                    <div class="lg:col-span-6 py-3 sm:py-5 px-2 sm:px-5 flex flex-col justify-center">
                        <div class="w-full max-w-md mx-auto space-y-5">
                            <div class="space-y-2 text-center lg:text-left">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-semibold bg-[#F2F9FE] text-[#087FC4] border border-[#CFE6FA]">
                                    <LogIn class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                    <span>Acceso a tu cuenta</span>
                                </span>

                                <h1 class="text-2xl sm:text-[28px] font-bold text-[#0B2559] tracking-tight leading-tight">
                                    Iniciar sesión
                                </h1>
                                <p class="text-xs sm:text-sm text-[#526071] leading-relaxed">
                                    Ingresa tu correo electrónico y contraseña para continuar.
                                </p>
                            </div>

                            <div
                                v-if="status"
                                class="p-3 rounded-2xl bg-[#E6F7F7] border border-[#BFE8E7] text-xs font-medium text-[#067A79]"
                            >
                                {{ status }}
                            </div>

                            <form @submit.prevent="submit" class="space-y-4">
                                <!-- Correo Electrónico -->
                                <div class="space-y-1.5">
                                    <label for="email" class="block text-xs font-semibold text-[#0B2559]">
                                        Correo electrónico
                                    </label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#6B7D92]">
                                            <Mail class="w-4 h-4" />
                                        </div>
                                        <input
                                            id="email"
                                            type="email"
                                            v-model="form.email"
                                            required
                                            autofocus
                                            autocomplete="username"
                                            placeholder="ejemplo@correo.com"
                                            class="w-full pl-10 pr-4 min-h-[44px] rounded-xl border border-[#D4E6F4] bg-white focus:border-[#087FC4] focus:ring-2 focus:ring-[#087FC4]/15 text-sm text-[#0B2559] placeholder-[#8CA0B5] transition duration-150 outline-none"
                                        />
                                    </div>
                                    <InputError :message="form.errors.email" />
                                </div>

                                <!-- Contraseña -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <label for="password" class="block text-xs font-semibold text-[#0B2559]">
                                            Contraseña
                                        </label>
                                        <Link
                                            v-if="canResetPassword"
                                            :href="route('password.request')"
                                            class="text-xs font-medium text-[#087FC4] hover:text-[#0B3B78] transition-colors"
                                        >
                                            ¿Olvidaste tu contraseña?
                                        </Link>
                                    </div>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#6B7D92]">
                                            <Lock class="w-4 h-4" />
                                        </div>
                                        <input
                                            id="password"
                                            :type="showPassword ? 'text' : 'password'"
                                            v-model="form.password"
                                            required
                                            autocomplete="current-password"
                                            placeholder="••••••••"
                                            class="w-full pl-10 pr-10 min-h-[44px] rounded-xl border border-[#D4E6F4] bg-white focus:border-[#087FC4] focus:ring-2 focus:ring-[#087FC4]/15 text-sm text-[#0B2559] placeholder-[#8CA0B5] transition duration-150 outline-none"
                                        />
                                        <button
                                            type="button"
                                            @click="showPassword = !showPassword"
                                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[#6B7D92] hover:text-[#0B2559] focus:outline-none cursor-pointer"
                                            aria-label="Mostrar u ocultar contraseña"
                                        >
                                            <EyeOff v-if="showPassword" class="w-4 h-4" />
                                            <Eye v-else class="w-4 h-4" />
                                        </button>
                                    </div>
                                    <InputError :message="form.errors.password" />
                                </div>

                                <!-- Recordarme -->
                                <div class="pt-0.5">
                                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                        <Checkbox
                                            name="remember"
                                            v-model:checked="form.remember"
                                            class="rounded-md text-[#0B3B78] focus:ring-[#087FC4]/30 border-[#BFD8EC]"
                                        />
                                        <span class="text-xs text-[#526071] font-medium">Recordarme en este equipo</span>
                                    </label>
                                </div>

                                <!-- Botón enviar -->
                                <div class="pt-1">
                                    <button
                                        type="submit"
                                        :disabled="form.processing"
                                        class="w-full min-h-[48px] px-6 rounded-full bg-[#0B3B78] hover:bg-[#082E5E] text-white font-semibold text-sm sm:text-[15px] shadow-[0_8px_22px_rgba(11,59,120,0.22)] transition duration-150 disabled:opacity-55 disabled:pointer-events-none flex items-center justify-center gap-2 cursor-pointer"
                                    >
                                        <span>{{ form.processing ? 'Iniciando sesión...' : 'Iniciar sesión' }}</span>
                                        <ArrowRight class="w-4 h-4" />
                                    </button>
                                </div>
                            </form>

                            <!-- Enlace a Registro -->
                            <div class="pt-4 border-t border-[#E6F0F8] text-center">
                                <p class="text-xs text-[#526071]">
                                    ¿Aún no tienes cuenta?
                                    <Link
                                        :href="route('register')"
                                        class="font-semibold text-[#087FC4] hover:text-[#0B3B78] ml-1 transition-colors"
                                    >
                                        Regístrate aquí
                                    </Link>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>

        <!-- Footer -->
        <footer class="w-full py-4 text-center text-xs text-[#5E7187] relative z-10">
            Puritronic &copy; {{ new Date().getFullYear() }}
        </footer>
    </div>
</template>

<style scoped>
.auth-page {
    font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
}

@keyframes authFadeUp {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.auth-enter {
    animation: authFadeUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
}

@media (prefers-reduced-motion: reduce) {
    .auth-enter {
        animation: none !important;
    }
}
</style>
