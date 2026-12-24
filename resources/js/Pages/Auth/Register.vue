<script setup>
import InputError from '@/Components/InputError.vue';
import LegalPolicyModal from '@/Components/LegalPolicyModal.vue';
import Modal from '@/Components/Modal.vue';
import PasswordStrengthMeter from '@/Components/PasswordStrengthMeter.vue';
import {
    MAX_SELF_SERVICE_BOTTLES,
    evaluatePassword,
    sanitizePersonName,
    sanitizePhone,
    validateBottlesCount,
    validateEmailDomain,
    validatePersonName,
    validatePhone,
} from '@/Utils/formValidators';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { AlertCircle, ArrowLeft, ArrowRight, Eye, EyeOff, Home, Lock, Mail, Minus, Phone, Plus, User, UserPlus } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

const selectedBottleType = ref('exchange'); // 'exchange' | 'fixed'
const bottlesCount = ref(0);
const bottlesLimitWarning = ref('');

const form = useForm({
    name: '',
    phone: '',
    email: '',
    password: '',
    password_confirmation: '',
    terms: false,
    bottle_type: 'exchange',
    bottles_count: 0,
    fixed_bottles_count: 0,
    exchange_bottles_count: 0,
});

const touched = reactive({
    name: false,
    phone: false,
    email: false,
    password: false,
    password_confirmation: false,
    bottles: false,
    terms: false,
});
const submitAttempted = ref(false);

const syncRegisterBottles = () => {
    const raw = String(bottlesCount.value ?? '').trim();
    if (raw === '') {
        bottlesLimitWarning.value = '';
        form.bottle_type = selectedBottleType.value;
        form.bottles_count = 0;
        form.fixed_bottles_count = 0;
        form.exchange_bottles_count = 0;
        return;
    }

    const parsed = Number(raw);
    if (!Number.isInteger(parsed) || parsed < 0) {
        bottlesLimitWarning.value = 'Ingresa únicamente números enteros desde 0 hasta 10.';
        return;
    }

    if (parsed > MAX_SELF_SERVICE_BOTTLES) {
        bottlesLimitWarning.value = `La cantidad máxima permitida es de ${MAX_SELF_SERVICE_BOTTLES} botellones.`;
        return;
    }

    bottlesLimitWarning.value = '';
    bottlesCount.value = parsed;
    form.bottle_type = selectedBottleType.value;
    form.bottles_count = parsed;
    if (selectedBottleType.value === 'fixed') {
        form.fixed_bottles_count = parsed;
        form.exchange_bottles_count = 0;
    } else {
        form.fixed_bottles_count = 0;
        form.exchange_bottles_count = parsed;
    }
};

const stepBottles = (delta) => {
    const base = Number.isInteger(Number(bottlesCount.value)) ? Number(bottlesCount.value) : 0;
    const next = Math.min(MAX_SELF_SERVICE_BOTTLES, Math.max(0, base + delta));
    bottlesCount.value = next;
    touched.bottles = true;
    syncRegisterBottles();
};

const selectBottleType = (type) => {
    selectedBottleType.value = type;
    syncRegisterBottles();
};

const onNameInput = () => {
    form.clearErrors('name');
    form.name = sanitizePersonName(form.name);
};

const onPhoneInput = () => {
    form.clearErrors('phone');
    form.phone = sanitizePhone(form.phone);
};

const onEmailBlur = () => {
    form.clearErrors('email');
    form.email = String(form.email || '').trim().toLowerCase();
    touched.email = true;
};

const clientErrors = computed(() => {
    const nameErr = (submitAttempted.value || touched.name) ? validatePersonName(form.name) : '';
    const phoneErr = (submitAttempted.value || touched.phone) ? validatePhone(form.phone) : '';
    const emailErr = (submitAttempted.value || touched.email) ? validateEmailDomain(form.email) : '';

    const pwdEval = evaluatePassword(form.password, {
        name: form.name,
        email: form.email,
        phone: form.phone,
    });
    const passwordErr = (submitAttempted.value || touched.password) ? pwdEval.error : '';

    let confirmErr = '';
    if (submitAttempted.value || touched.password_confirmation) {
        if (!form.password_confirmation) {
            confirmErr = 'Confirma tu contraseña.';
        } else if (form.password !== form.password_confirmation) {
            confirmErr = 'Las contraseñas no coinciden.';
        }
    }

    const bottlesErr = bottlesLimitWarning.value || ((submitAttempted.value || touched.bottles)
        ? validateBottlesCount(bottlesCount.value === '' ? 0 : bottlesCount.value, MAX_SELF_SERVICE_BOTTLES)
        : '');

    const termsErr = (submitAttempted.value || touched.terms) && !form.terms
        ? 'Debes aceptar los Términos y Condiciones y la Política de Privacidad.'
        : '';

    return {
        name: nameErr,
        phone: phoneErr,
        email: emailErr,
        password: passwordErr,
        password_confirmation: confirmErr,
        bottles: bottlesErr,
        terms: termsErr,
    };
});

const fieldError = (key) => {
    if (key === 'bottles') {
        return (
            form.errors.bottle_type ||
            form.errors.bottles_count ||
            form.errors.fixed_bottles_count ||
            form.errors.exchange_bottles_count ||
            clientErrors.value.bottles
        );
    }
    return form.errors[key] || clientErrors.value[key] || '';
};

const showPassword = ref(false);
const showConfirmPassword = ref(false);
const showBottlesModal = ref(false);
const showLegalModal = ref(false);
const legalModalTab = ref('terms');

const openLegalModal = (tab = 'terms') => {
    legalModalTab.value = tab;
    showLegalModal.value = true;
};

const totalBottles = computed(() => {
    const num = Number(bottlesCount.value);
    return Number.isInteger(num) ? Math.min(MAX_SELF_SERVICE_BOTTLES, Math.max(0, num)) : 0;
});

const submit = () => {
    submitAttempted.value = true;
    form.clearErrors();
    form.name = sanitizePersonName(form.name).trim().replace(/\s+/g, ' ');
    form.phone = sanitizePhone(form.phone);
    form.email = String(form.email || '').trim().toLowerCase();
    syncRegisterBottles();

    const errs = clientErrors.value;
    if (errs.name || errs.phone || errs.email || errs.password || errs.password_confirmation || errs.bottles || errs.terms) {
        return;
    }

    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Crear cuenta · Puritronic" />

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
        <main class="flex-1 w-full max-w-6xl mx-auto px-4 sm:px-6 py-4 sm:py-6 flex items-center justify-center relative z-10">
            <div class="w-full max-w-[1000px] relative auth-enter">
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
                    <div class="lg:col-span-5 bg-gradient-to-b from-[#EFF7FE] to-[#E2F2FD] border border-[#D4EBFB] rounded-[20px] p-5 sm:p-6 flex items-center justify-center relative overflow-hidden">
                        <img
                            src="/images/landing-water-drops.webp"
                            alt=""
                            class="absolute top-4 right-4 w-6 h-auto pointer-events-none select-none opacity-85"
                            aria-hidden="true"
                        />

                        <div class="w-48 sm:w-60 lg:w-full max-w-[330px] mx-auto relative z-10">
                            <img
                                src="/images/register.svg"
                                alt="Crear cuenta en Puritronic"
                                class="w-full h-auto object-contain mx-auto"
                            />
                        </div>
                    </div>

                    <!-- Columna formulario -->
                    <div class="lg:col-span-7 py-2 sm:py-4 px-2 sm:px-5 flex flex-col justify-center">
                        <div class="w-full max-w-lg mx-auto space-y-5">
                            <div class="space-y-2 text-center lg:text-left">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-semibold bg-[#F2F9FE] text-[#087FC4] border border-[#CFE6FA]">
                                    <UserPlus class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                    <span>Nuevo cliente</span>
                                </span>

                                <h1 class="text-2xl sm:text-[28px] font-bold text-[#0B2559] tracking-tight leading-tight">
                                    Crear cuenta
                                </h1>
                                <p class="text-xs sm:text-sm text-[#526071] leading-relaxed">
                                    Completa tus datos para comenzar a realizar pedidos.
                                </p>
                            </div>

                            <form @submit.prevent="submit" novalidate class="space-y-3.5">
                                <!-- Nombre Completo -->
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <label for="name" class="block text-xs font-semibold text-[#0B2559]">
                                            Nombre completo
                                        </label>
                                        <span class="text-[11px] text-[#5E7187]">Solo letras</span>
                                    </div>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#6B7D92]">
                                            <User class="w-4 h-4" />
                                        </div>
                                        <input
                                            id="name"
                                            type="text"
                                            v-model="form.name"
                                            @input="onNameInput"
                                            @blur="touched.name = true"
                                            required
                                            maxlength="120"
                                            autofocus
                                            autocomplete="name"
                                            placeholder="Tu nombre y apellido"
                                            :class="[
                                                'w-full pl-10 pr-4 min-h-[42px] rounded-xl border bg-white focus:ring-2 text-sm text-[#0B2559] placeholder-[#8CA0B5] transition duration-150 outline-none',
                                                fieldError('name')
                                                    ? 'border-[#E82147] focus:border-[#E82147] focus:ring-[#E82147]/15'
                                                    : 'border-[#D4E6F4] focus:border-[#087FC4] focus:ring-[#087FC4]/15',
                                            ]"
                                        />
                                    </div>
                                    <InputError :message="fieldError('name')" />
                                </div>

                                <!-- Celular y Correo Electrónico -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <label for="phone" class="block text-xs font-semibold text-[#0B2559]">
                                                Celular (10 dígitos)
                                            </label>
                                            <span
                                                class="text-[11px] font-semibold tabular-nums"
                                                :class="form.phone.length === 10 && !validatePhone(form.phone) ? 'text-[#089D9B]' : 'text-[#5E7187]'"
                                            >
                                                {{ form.phone.length }}/10
                                            </span>
                                        </div>
                                        <div class="relative">
                                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#6B7D92]">
                                                <Phone class="w-4 h-4" />
                                            </div>
                                            <input
                                                id="phone"
                                                type="tel"
                                                inputmode="numeric"
                                                pattern="[0-9]{10}"
                                                v-model="form.phone"
                                                @input="onPhoneInput"
                                                @blur="touched.phone = true"
                                                required
                                                maxlength="10"
                                                autocomplete="tel-national"
                                                placeholder="Ej. 9991234567"
                                                :class="[
                                                    'w-full pl-10 pr-4 min-h-[42px] rounded-xl border bg-white focus:ring-2 text-sm text-[#0B2559] placeholder-[#8CA0B5] tabular-nums transition duration-150 outline-none',
                                                    fieldError('phone')
                                                        ? 'border-[#E82147] focus:border-[#E82147] focus:ring-[#E82147]/15'
                                                        : 'border-[#D4E6F4] focus:border-[#087FC4] focus:ring-[#087FC4]/15',
                                                ]"
                                            />
                                        </div>
                                        <InputError :message="fieldError('phone')" />
                                    </div>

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
                                                @blur="onEmailBlur"
                                                required
                                                maxlength="255"
                                                autocomplete="username"
                                                placeholder="ejemplo@correo.com"
                                                :class="[
                                                    'w-full pl-10 pr-4 min-h-[42px] rounded-xl border bg-white focus:ring-2 text-sm text-[#0B2559] placeholder-[#8CA0B5] transition duration-150 outline-none',
                                                    fieldError('email')
                                                        ? 'border-[#E82147] focus:border-[#E82147] focus:ring-[#E82147]/15'
                                                        : 'border-[#D4E6F4] focus:border-[#087FC4] focus:ring-[#087FC4]/15',
                                                ]"
                                            />
                                        </div>
                                        <InputError :message="fieldError('email')" />
                                    </div>
                                </div>

                                <!-- Contraseña y Confirmación en 2 columnas en tablet/desktop -->
                                <div class="space-y-2.5">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div class="space-y-1.5">
                                            <label for="password" class="block text-xs font-semibold text-[#0B2559]">
                                                Contraseña
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#6B7D92]">
                                                    <Lock class="w-4 h-4" />
                                                </div>
                                                <input
                                                    id="password"
                                                    :type="showPassword ? 'text' : 'password'"
                                                    v-model="form.password"
                                                    @blur="touched.password = true"
                                                    required
                                                    minlength="8"
                                                    maxlength="64"
                                                    autocomplete="new-password"
                                                    placeholder="Mín. 8 caracteres"
                                                    :class="[
                                                        'w-full pl-10 pr-9 min-h-[42px] rounded-xl border bg-white focus:ring-2 text-sm text-[#0B2559] placeholder-[#8CA0B5] transition duration-150 outline-none',
                                                        fieldError('password')
                                                            ? 'border-[#E82147] focus:border-[#E82147] focus:ring-[#E82147]/15'
                                                            : 'border-[#D4E6F4] focus:border-[#087FC4] focus:ring-[#087FC4]/15',
                                                    ]"
                                                />
                                                <button
                                                    type="button"
                                                    @click="showPassword = !showPassword"
                                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#6B7D92] hover:text-[#0B2559] focus:outline-none cursor-pointer"
                                                    aria-label="Mostrar u ocultar contraseña"
                                                >
                                                    <EyeOff v-if="showPassword" class="w-4 h-4" />
                                                    <Eye v-else class="w-4 h-4" />
                                                </button>
                                            </div>
                                            <InputError :message="fieldError('password')" />
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="password_confirmation" class="block text-xs font-semibold text-[#0B2559]">
                                                Confirmar contraseña
                                            </label>
                                            <div class="relative">
                                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#6B7D92]">
                                                    <Lock class="w-4 h-4" />
                                                </div>
                                                <input
                                                    id="password_confirmation"
                                                    :type="showConfirmPassword ? 'text' : 'password'"
                                                    v-model="form.password_confirmation"
                                                    @blur="touched.password_confirmation = true"
                                                    required
                                                    minlength="8"
                                                    maxlength="64"
                                                    autocomplete="new-password"
                                                    placeholder="Repítela aquí"
                                                    :class="[
                                                        'w-full pl-10 pr-9 min-h-[42px] rounded-xl border bg-white focus:ring-2 text-sm text-[#0B2559] placeholder-[#8CA0B5] transition duration-150 outline-none',
                                                        fieldError('password_confirmation')
                                                            ? 'border-[#E82147] focus:border-[#E82147] focus:ring-[#E82147]/15'
                                                            : 'border-[#D4E6F4] focus:border-[#087FC4] focus:ring-[#087FC4]/15',
                                                    ]"
                                                />
                                                <button
                                                    type="button"
                                                    @click="showConfirmPassword = !showConfirmPassword"
                                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#6B7D92] hover:text-[#0B2559] focus:outline-none cursor-pointer"
                                                    aria-label="Mostrar u ocultar confirmación"
                                                >
                                                    <EyeOff v-if="showConfirmPassword" class="w-4 h-4" />
                                                    <Eye v-else class="w-4 h-4" />
                                                </button>
                                            </div>
                                            <InputError :message="fieldError('password_confirmation')" />
                                        </div>
                                    </div>

                                    <PasswordStrengthMeter
                                        :password="form.password"
                                        :personal-context="{ name: form.name, email: form.email, phone: form.phone }"
                                    />
                                </div>

                                <!-- Modalidad exclusiva y cantidad de botellones de 20L -->
                                <div class="p-4 bg-[#F4FAFE] border border-[#D4E6F4] rounded-2xl space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs font-semibold text-[#0B2559] inline-flex items-center gap-1.5">
                                                <i class="fa-solid fa-bottle-water text-[#087FC4]"></i>
                                                Tipo de botellones (20 L)
                                            </span>
                                            <button
                                                type="button"
                                                @click="showBottlesModal = true"
                                                class="w-5 h-5 rounded-full inline-flex items-center justify-center text-[#087FC4] hover:bg-[#E5F4FD] transition cursor-pointer"
                                                title="¿Qué son botellones fijos y de cambio?"
                                                aria-label="Ver explicación de botellones fijos y de cambio"
                                            >
                                                <AlertCircle class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-white border border-[#CFE6FA] text-[#087FC4] tabular-nums">
                                            Límite: {{ totalBottles }} / {{ MAX_SELF_SERVICE_BOTTLES }} máx.
                                        </span>
                                    </div>

                                    <!-- Selector de 1 sola modalidad -->
                                    <div class="grid grid-cols-2 gap-2">
                                        <button
                                            type="button"
                                            @click="selectBottleType('exchange')"
                                            class="px-3 py-2.5 rounded-xl border text-left transition cursor-pointer"
                                            :class="selectedBottleType === 'exchange'
                                                ? 'bg-[#E5F4FD] border-[#087FC4] text-[#0B2559] ring-1 ring-[#087FC4]/30'
                                                : 'bg-white border-[#D4E6F4] text-[#526071] hover:border-[#9ECAEB]'"
                                        >
                                            <span class="block text-xs font-bold">De cambio</span>
                                            <span class="block text-[10px]">Intercambias vacío por lleno</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="selectBottleType('fixed')"
                                            class="px-3 py-2.5 rounded-xl border text-left transition cursor-pointer"
                                            :class="selectedBottleType === 'fixed'
                                                ? 'bg-[#EAF1FB] border-[#0B3B78] text-[#0B2559] ring-1 ring-[#0B3B78]/25'
                                                : 'bg-white border-[#D4E6F4] text-[#526071] hover:border-[#9ECAEB]'"
                                        >
                                            <span class="block text-xs font-bold">Fijos (tuyos)</span>
                                            <span class="block text-[10px]">Rotulados con tu nombre</span>
                                        </button>
                                    </div>

                                    <!-- Cantidad única (máximo 10) -->
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1.5">
                                            <label for="reg_bottles_count" class="block text-[11px] font-medium text-[#526071]">
                                                ¿Cuántos botellones {{ selectedBottleType === 'fixed' ? 'fijos' : 'de cambio' }} tienes?
                                            </label>
                                            <span class="text-[11px] font-semibold text-[#0B2559]">Máx. {{ MAX_SELF_SERVICE_BOTTLES }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button
                                                type="button"
                                                @click="stepBottles(-1)"
                                                :disabled="totalBottles <= 0"
                                                aria-label="Restar botellón"
                                                class="h-[38px] w-10 rounded-xl bg-white border border-[#D4E6F4] text-[#0B3B78] hover:bg-[#E5F4FD] disabled:opacity-40 flex items-center justify-center transition cursor-pointer shrink-0"
                                            >
                                                <Minus class="w-4 h-4" />
                                            </button>
                                            <input
                                                id="reg_bottles_count"
                                                type="number"
                                                inputmode="numeric"
                                                min="0"
                                                :max="MAX_SELF_SERVICE_BOTTLES"
                                                step="1"
                                                v-model="bottlesCount"
                                                @input="touched.bottles = true; syncRegisterBottles()"
                                                @blur="touched.bottles = true"
                                                class="flex-1 min-h-[38px] px-3 text-center text-sm font-semibold text-[#0B2559] tabular-nums rounded-xl border border-[#D4E6F4] bg-white focus:border-[#087FC4] focus:ring-2 focus:ring-[#087FC4]/15 outline-none transition"
                                            />
                                            <button
                                                type="button"
                                                @click="stepBottles(1)"
                                                :disabled="totalBottles >= MAX_SELF_SERVICE_BOTTLES"
                                                aria-label="Sumar botellón"
                                                class="h-[38px] w-10 rounded-xl bg-white border border-[#D4E6F4] text-[#0B3B78] hover:bg-[#E5F4FD] disabled:opacity-40 flex items-center justify-center transition cursor-pointer shrink-0"
                                            >
                                                <Plus class="w-4 h-4" />
                                            </button>
                                        </div>
                                        <p class="mt-1 text-[11px] text-[#5E7187]">
                                            Solo podrás solicitar de esta modalidad y hasta {{ MAX_SELF_SERVICE_BOTTLES }} botellones como máximo.
                                        </p>
                                        <InputError class="mt-1" :message="fieldError('bottles')" />
                                    </div>
                                </div>

                                <!-- Aceptación de Términos y Política de Privacidad -->
                                <div class="space-y-1.5 pt-1">
                                    <label for="terms" class="flex items-start gap-2.5 cursor-pointer select-none">
                                        <input
                                            id="terms"
                                            type="checkbox"
                                            v-model="form.terms"
                                            @change="touched.terms = true"
                                            required
                                            class="mt-0.5 h-4 w-4 rounded border-[#BFD8EC] text-[#0B3B78] focus:ring-[#087FC4]/30 cursor-pointer shrink-0"
                                        />
                                        <span class="text-xs text-[#526071] leading-relaxed">
                                            Acepto los
                                            <button
                                                type="button"
                                                @click.prevent="openLegalModal('terms')"
                                                class="font-semibold text-[#087FC4] hover:text-[#0B3B78] underline cursor-pointer"
                                            >
                                                Términos y Condiciones
                                            </button>
                                            y la
                                            <button
                                                type="button"
                                                @click.prevent="openLegalModal('privacy')"
                                                class="font-semibold text-[#087FC4] hover:text-[#0B3B78] underline cursor-pointer"
                                            >
                                                Política de Privacidad
                                            </button>
                                            de Puritronic.
                                        </span>
                                    </label>
                                    <InputError :message="fieldError('terms')" />
                                </div>

                                <!-- Botón de Envío -->
                                <div class="pt-1">
                                    <button
                                        type="submit"
                                        :disabled="form.processing"
                                        class="w-full min-h-[48px] px-6 rounded-full bg-[#0B3B78] hover:bg-[#082E5E] text-white font-semibold text-sm sm:text-[15px] shadow-[0_8px_22px_rgba(11,59,120,0.22)] transition duration-150 disabled:opacity-55 disabled:pointer-events-none flex items-center justify-center gap-2 cursor-pointer"
                                    >
                                        <span>{{ form.processing ? 'Creando cuenta...' : 'Crear cuenta' }}</span>
                                        <ArrowRight class="w-4 h-4" />
                                    </button>
                                </div>
                            </form>

                            <!-- Enlace a Login -->
                            <div class="pt-4 border-t border-[#E6F0F8] text-center">
                                <p class="text-xs text-[#526071]">
                                    ¿Ya tienes una cuenta registrada?
                                    <Link
                                        :href="route('login')"
                                        class="font-semibold text-[#087FC4] hover:text-[#0B3B78] ml-1 transition-colors"
                                    >
                                        Inicia sesión aquí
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

        <!-- Modal Informativo: Botellones Fijos vs Botellones de Cambio -->
        <Modal :show="showBottlesModal" @close="showBottlesModal = false" max-width="md">
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6F0F8] pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-10 h-10 rounded-xl bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                            <AlertCircle class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-[#0B2559] leading-tight">
                                Tipos de botellones de 20 L
                            </h3>
                            <p class="text-xs text-[#526071]">
                                ¿Cómo funcionan los envases fijos y de cambio?
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showBottlesModal = false"
                        class="w-8 h-8 rounded-full text-[#5E7187] hover:text-[#0B2559] hover:bg-[#F2F9FE] flex items-center justify-center transition cursor-pointer"
                        aria-label="Cerrar ventana"
                    >
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>

                <div class="space-y-3">
                    <div class="p-3.5 rounded-2xl bg-[#EAF1FB]/75 border border-[#C7DAFA] space-y-1.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5 text-[#0B3B78] font-semibold text-xs sm:text-sm">
                                <i class="fa-solid fa-tag text-xs text-[#0B3B78]"></i>
                                <span>Botellones Fijos</span>
                            </div>
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-[#0B3B78] bg-white border border-[#C7DAFA] px-2 py-0.5 rounded-full">
                                Con tu nombre
                            </span>
                        </div>
                        <p class="text-xs text-[#526071] leading-relaxed">
                            Son envases rotulados o marcados con tu nombre. Al pedir a domicilio, el repartidor recoge tus botellones vacíos, los llevamos a planta para lavado y llenado, y te regresamos <strong>exactamente tus mismos envases</strong>.
                        </p>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-[#EAF5FD]/85 border border-[#CFE6FA] space-y-1.5">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5 text-[#087FC4] font-semibold text-xs sm:text-sm">
                                <i class="fa-solid fa-arrow-right-arrow-left text-xs text-[#087FC4]"></i>
                                <span>Botellones de Cambio</span>
                            </div>
                            <span class="text-[10px] font-semibold uppercase tracking-wider text-[#087FC4] bg-white border border-[#CFE6FA] px-2 py-0.5 rounded-full">
                                Estándar 20 L
                            </span>
                        </div>
                        <p class="text-xs text-[#526071] leading-relaxed">
                            Son envases comerciales estándar de 20 litros. Al momento de la entrega, entregas tus botellones vacíos al repartidor y recibes otros botellones llenos y sellados <strong>al instante</strong>.
                        </p>
                    </div>
                </div>

                <div class="p-3 rounded-xl bg-[#F4FAFE] border border-[#D4E6F4] text-[11px] text-[#526071] flex items-start gap-2 leading-relaxed">
                    <i class="fa-solid fa-circle-info text-[#087FC4] text-xs mt-0.5 shrink-0"></i>
                    <span>
                        <strong>Nota:</strong> Si no estás seguro de cuántos envases tienes, puedes dejarlo en 0 o poner una cantidad aproximada y ajustarlo después en tu perfil.
                    </span>
                </div>

                <div class="pt-1 flex justify-end">
                    <button
                        type="button"
                        @click="showBottlesModal = false"
                        class="w-full sm:w-auto px-6 py-2.5 rounded-full bg-[#0B3B78] hover:bg-[#082E5E] text-white font-semibold text-xs transition cursor-pointer"
                    >
                        Entendido
                    </button>
                </div>
            </div>
        </Modal>

        <LegalPolicyModal
            :show="showLegalModal"
            v-model:active-tab="legalModalTab"
            allow-accept
            @close="showLegalModal = false"
            @accept="form.terms = true"
        />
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
