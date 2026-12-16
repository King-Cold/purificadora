<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    Droplets,
    ClipboardList,
    RefreshCw,
    AlertCircle,
    Gift,
    MapPin,
    ChevronRight,
    ChevronDown,
    Truck,
    Receipt,
    Wallet,
    ArrowRight,
    Package,
    UserCog,
    Sparkles,
    Star,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    customer: {
        type: Object,
        default: null,
    },
    activeOrder: {
        type: Object,
        default: null,
    },
    debt: {
        type: Object,
        default: () => ({
            pending_bottles: 0,
            pending_amount: 0,
            clarification_note: 'Son botellones pendientes de pago, no envases por devolver.',
        }),
    },
    weekly_promo: {
        type: Object,
        default: null,
    },
    payment_history: {
        type: Array,
        default: () => [],
    },
    free_deliveries: {
        type: Array,
        default: () => [],
    },
    pendingReviewOrder: {
        type: Object,
        default: null,
    },
    last_updated_at: {
        type: String,
        default: '',
    },
});

const page = usePage();
const isRefreshing = ref(false);
const activeDrawer = ref(null); // null | 'account' | 'promo'
const dismissedReviewIds = ref([]);
const isDismissingReview = ref(false);

const visiblePendingReviewOrder = computed(() => {
    if (!props.pendingReviewOrder) return null;
    if (dismissedReviewIds.value.includes(props.pendingReviewOrder.id)) return null;
    return props.pendingReviewOrder;
});

const dismissPendingReview = () => {
    const orderId = props.pendingReviewOrder?.id;
    if (!orderId || isDismissingReview.value) return;
    if (!dismissedReviewIds.value.includes(orderId)) {
        dismissedReviewIds.value.push(orderId);
    }
    isDismissingReview.value = true;
    router.post(
        route('cliente.orders.review.dismiss', orderId),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            only: ['pendingReviewOrder'],
            onFinish: () => {
                isDismissingReview.value = false;
            },
        }
    );
};

const toggleDrawer = (drawer) => {
    activeDrawer.value = activeDrawer.value === drawer ? null : drawer;
};

const refreshDashboard = () => {
    isRefreshing.value = true;
    router.reload({
        preserveScroll: true,
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

useAutoRefreshOnFocus(
    [
        'activeOrder',
        'debt',
        'weekly_promo',
        'payment_history',
        'free_deliveries',
        'pendingReviewOrder',
        'last_updated_at',
    ],
    {
        shouldSkip: () => isRefreshing.value,
    }
);

const formatCurrency = (val) => {
    const num = Number(val) || 0;
    return num.toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const hasDebt = computed(() => (props.debt?.pending_bottles ?? 0) > 0);
const missingAddress = computed(() => !props.customer?.has_address);
const missingNickname = computed(() => !props.customer?.nickname || !String(props.customer.nickname).trim());
const missingBottles = computed(() => (props.customer?.total_bottles ?? 0) <= 0);
const needsSetup = computed(() => !props.customer || missingAddress.value || missingNickname.value || missingBottles.value);

const greetingName = computed(() => {
    return (
        props.customer?.name ||
        page.props.auth?.user?.name ||
        props.customer?.nickname ||
        'Cliente'
    );
});

const timeGreeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Buenos días';
    if (hour < 19) return 'Buenas tardes';
    return 'Buenas noches';
});

const promoRemaining = computed(() => Math.max(0, promoRequired.value - promoPaid.value));

const promoPaid = computed(() => Math.min(props.weekly_promo?.paid_count ?? 0, props.weekly_promo?.required ?? 9));
const promoRequired = computed(() => props.weekly_promo?.required ?? 9);
const promoPercent = computed(() => {
    if (!props.weekly_promo) return 0;
    if (props.weekly_promo.status === 'available' || props.weekly_promo.status === 'redeemed') return 100;
    return Math.min(100, Math.round((promoPaid.value / Math.max(1, promoRequired.value)) * 100));
});

const activeOrderIsFixed = computed(() => Number(props.activeOrder?.fixed_quantity || 0) > 0);

const activeOrderTotalSteps = computed(() => (activeOrderIsFixed.value ? 4 : 2));

const activeOrderStepIndex = computed(() => {
    const key = props.activeOrder?.operational_progress?.overall_stage_key || props.activeOrder?.status;
    if (!activeOrderIsFixed.value) {
        return key === 'entregado' ? 2 : 1;
    }
    if (key === 'entregado') return 4;
    if (key === 'lavando' || key === 'listo_para_entregar' || key === 'en_reparticion') {
        return 3;
    }
    if (key === 'llevando_a_planta') return 2;
    return 1;
});

const activeOrderBadge = computed(() => {
    const key = props.activeOrder?.operational_progress?.overall_stage_key || props.activeOrder?.status;
    if (key === 'entregado') {
        return 'bg-emerald-50 text-emerald-700';
    }
    if (key === 'en_reparticion' || key === 'asignado_a_ruta' || key === 'in_route') {
        return 'bg-sky-50 text-sky-800';
    }
    if (key === 'confirmado' || key === 'confirmed' || key === 'listo_para_entregar' || key === 'lavando' || key === 'llevando_a_planta') {
        return 'bg-[#E5F4FD] text-[#087FC4]';
    }
    return 'bg-amber-50 text-amber-800';
});
</script>

<template>
    <Head title="Inicio" />

    <AuthenticatedLayout>
        <div class="client-home bg-[#F5FAFF] min-h-full pb-6 sm:pb-8">
            <!-- ========================================== -->
            <!-- 1. ENCABEZADO AZUL DE ANCHO COMPLETO       -->
            <!-- ========================================== -->
            <section
                aria-label="Bienvenida y acción principal"
                class="relative -mt-px w-full overflow-hidden bg-gradient-to-b from-[#07377B] via-[#085CA8] to-[#088FD9] text-white rounded-b-[32px] sm:rounded-b-[36px] shadow-[0_18px_38px_-16px_rgba(6,46,104,0.48)]"
            >
                <!-- Capas suaves de arcos y ondas azules detrás del botellón -->
                <svg
                    aria-hidden="true"
                    class="pointer-events-none select-none absolute inset-0 w-full h-full"
                    viewBox="0 0 600 280"
                    preserveAspectRatio="xMidYMid slice"
                    fill="none"
                >
                    <circle cx="490" cy="172" r="112" fill="#38BDF8" fill-opacity="0.12" />
                    <circle cx="512" cy="176" r="76" fill="#7DD3FC" fill-opacity="0.13" />
                    <circle cx="490" cy="172" r="148" stroke="white" stroke-opacity="0.09" stroke-width="1.5" />
                    <path
                        d="M-20,235 C120,195 255,265 415,210 C505,180 560,195 620,175 L620,295 L-20,295 Z"
                        fill="white"
                        fill-opacity="0.06"
                    />
                </svg>

                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute right-6 top-14 w-44 h-44 rounded-full bg-sky-300/20 blur-2xl"
                ></div>

                <!-- Velo superior para fusión invisible con la barra #07377B -->
                <div
                    aria-hidden="true"
                    class="pointer-events-none absolute inset-x-0 top-0 h-14 bg-gradient-to-b from-[#07377B] via-[#07377B]/70 to-transparent"
                ></div>

                <!-- Botellón 20L protagonista: tapa completa arriba, base difuminada hasta abajo -->
                <img
                    src="/images/client-hero-garrafon.png"
                    alt="Botellón de agua purificada Puritronic 20 litros"
                    class="client-hero-jug client-anim-jug pointer-events-none select-none absolute -right-[58px] sm:-right-8 md:-right-2 top-2.5 sm:top-3 -bottom-1 h-[calc(100%-0.375rem)] sm:h-[calc(100%-0.5rem)] w-auto max-w-none object-contain object-bottom drop-shadow-[0_18px_28px_rgba(4,28,68,0.42)]"
                />

                <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-6 sm:pt-8 sm:pb-8 space-y-6">
                    <!-- Fila superior: Saludo refinado a la izquierda -->
                    <div class="min-h-[112px] sm:min-h-[144px] flex items-center">
                        <div class="client-anim-up pr-[42%] sm:pr-[36%] min-w-0">
                            <p class="text-[13px] sm:text-[15px] font-medium tracking-[0.015em] text-[#BFE3FF]">
                                Hola, {{ timeGreeting }}
                            </p>
                            <h1 class="client-display text-[29px] sm:text-[40px] font-bold tracking-[-0.025em] text-white leading-[1.08] break-words mt-1.5">
                                {{ greetingName }}
                            </h1>
                            <span
                                aria-hidden="true"
                                class="block h-1 w-11 rounded-full bg-[#38BDF8] mt-3.5"
                            ></span>
                        </div>
                    </div>

                    <!-- Fila inferior: Botón principal ancho (~90%) + botón circular actualizar -->
                    <div class="client-anim-up client-delay-1 flex items-center gap-2.5">
                        <Link
                            v-if="!activeOrder"
                            :href="route('cliente.orders.create')"
                            class="client-display flex-1 inline-flex items-center justify-center gap-2.5 px-5 py-3 min-h-[50px] rounded-full text-[15px] font-semibold tracking-[-0.01em] text-[#072B61] bg-white hover:bg-[#EAF6FF] shadow-[0_10px_24px_-10px_rgba(4,28,68,0.40)] transition active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#072B61]"
                        >
                            <Droplets class="w-[18px] h-[18px] text-[#087FC4] shrink-0" aria-hidden="true" />
                            <span>Pedir agua</span>
                            <ArrowRight class="w-4 h-4 text-[#087FC4] shrink-0" aria-hidden="true" />
                        </Link>

                        <Link
                            v-else
                            :href="route('cliente.orders.show', activeOrder.id)"
                            class="client-display flex-1 inline-flex items-center justify-center gap-2.5 px-5 py-3 min-h-[50px] rounded-full text-[15px] font-semibold tracking-[-0.01em] text-[#072B61] bg-white hover:bg-[#EAF6FF] shadow-[0_10px_24px_-10px_rgba(4,28,68,0.40)] transition active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#072B61]"
                        >
                            <Truck class="w-[18px] h-[18px] text-[#087FC4] shrink-0" aria-hidden="true" />
                            <span>Ver pedido activo</span>
                            <ArrowRight class="w-4 h-4 text-[#087FC4] shrink-0" aria-hidden="true" />
                        </Link>

                        <Link
                            :href="route('cliente.orders.index')"
                            class="hidden sm:inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[50px] rounded-full text-xs font-semibold text-white bg-[#073A7A]/70 hover:bg-[#073A7A]/90 backdrop-blur-sm border border-white/25 transition shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <ClipboardList class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>Mis pedidos</span>
                        </Link>

                        <button
                            type="button"
                            @click="refreshDashboard"
                            :disabled="isRefreshing"
                            aria-label="Actualizar panel"
                            title="Actualizar"
                            class="inline-flex items-center justify-center h-[50px] w-[50px] rounded-full text-[#087FC4] bg-white hover:bg-[#EAF6FF] shadow-[0_10px_24px_-10px_rgba(4,28,68,0.40)] transition active:scale-[0.96] cursor-pointer disabled:opacity-60 shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#072B61]"
                        >
                            <RefreshCw class="w-[18px] h-[18px]" :class="{ 'animate-spin': isRefreshing }" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </section>

            <!-- Contenido principal sobre fondo azul hielo muy claro -->
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 space-y-6">

                <!-- ========================================== -->
                <!-- 2. CHECKLIST COMPACTO DE CONFIGURACIÓN     -->
                <!-- ========================================== -->
                <section
                    v-if="needsSetup"
                    aria-label="Pasos rápidos para completar tu perfil"
                    class="rounded-2xl bg-amber-50/90 border border-amber-200 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="h-8 w-8 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                            <Sparkles class="w-4 h-4" aria-hidden="true" />
                        </span>
                        <span class="text-xs sm:text-sm font-bold text-amber-950">
                            Completa tu cuenta para pedir más rápido:
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <Link
                            v-if="missingAddress"
                            :href="route('cliente.addresses.create')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] rounded-xl text-xs font-extrabold text-white bg-amber-700 hover:bg-amber-800 transition"
                        >
                            <MapPin class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            <span>Registrar domicilio</span>
                        </Link>
                        <Link
                            v-if="missingNickname"
                            :href="`${route('profile.edit')}#nickname`"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] rounded-xl text-xs font-extrabold text-white bg-[#0B3B78] hover:bg-[#082E5E] transition"
                        >
                            <UserCog class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            <span>Agregar apodo</span>
                        </Link>
                        <Link
                            v-if="missingBottles"
                            :href="route('profile.edit')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[40px] rounded-xl text-xs font-extrabold text-amber-950 bg-white border border-amber-300 hover:bg-amber-100 transition"
                        >
                            <UserCog class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            <span>Definir botellones</span>
                        </Link>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- 3. PEDIDO ACTIVO CON TRACKER EN 4 PASOS    -->
                <!-- ========================================== -->
                <section
                    v-if="activeOrder"
                    aria-labelledby="active-order-heading"
                    class="rounded-2xl bg-white border border-[#DCEAF3] shadow-sm p-5 space-y-4"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2 min-w-0">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-bold" :class="activeOrderBadge">
                                {{ activeOrder.operational_progress?.overall_stage_label || activeOrder.status_label }}
                            </span>
                            <span class="text-xs font-bold font-mono text-[#0B2559] tabular-nums">
                                {{ activeOrder.folio }}
                            </span>
                        </div>

                        <Link
                            :href="route('cliente.orders.show', activeOrder.id)"
                            class="inline-flex items-center gap-1 text-xs font-extrabold text-[#087FC4] hover:text-[#0B3B78] transition min-h-[36px] px-2 shrink-0"
                        >
                            <span>Detalle</span>
                            <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                        </Link>
                    </div>

                    <div>
                        <h2 id="active-order-heading" class="text-base font-extrabold text-[#0B2559]">
                            {{ activeOrder.total_bottles }} {{ activeOrder.total_bottles === 1 ? 'botellón' : 'botellones' }} en curso
                        </h2>
                        <p v-if="activeOrder.operational_progress?.explanation" class="text-xs sm:text-sm text-slate-600 mt-0.5 leading-relaxed">
                            {{ activeOrder.operational_progress.explanation }}
                        </p>
                    </div>

                    <!-- Barra de progreso tipo delivery acorde al flujo real -->
                    <div
                        class="grid gap-1.5 pt-1"
                        :class="activeOrderTotalSteps === 2 ? 'grid-cols-2' : 'grid-cols-4'"
                        aria-hidden="true"
                    >
                        <div
                            v-for="step in activeOrderTotalSteps"
                            :key="step"
                            class="h-2 rounded-full transition-colors"
                            :class="step <= activeOrderStepIndex ? 'bg-[#087FC4]' : 'bg-[#E5F4FD]'"
                        ></div>
                    </div>
                </section>

                <!-- Banner discreto para calificar el último pedido si aún no tiene reseña -->
                <section
                    v-if="!activeOrder && visiblePendingReviewOrder"
                    aria-label="Calificar pedido reciente"
                    class="rounded-2xl bg-white border border-[#DCEAF3] shadow-sm p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <div class="flex items-start gap-3 min-w-0 flex-1">
                        <div class="h-10 w-10 rounded-xl bg-amber-50 text-amber-500 flex items-center justify-center shrink-0">
                            <Star class="w-5 h-5 fill-amber-400 text-amber-500" aria-hidden="true" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="text-sm font-extrabold text-[#0B2559]">
                                ¿Cómo estuvo tu pedido {{ visiblePendingReviewOrder.folio }}?
                            </h2>
                            <p class="text-xs text-slate-600 mt-0.5">
                                Opcional: puntúalo con estrellas y cuéntanos tu experiencia.
                            </p>
                        </div>
                        <button
                            type="button"
                            @click="dismissPendingReview"
                            :disabled="isDismissingReview"
                            aria-label="Omitir calificación de este pedido"
                            title="No volver a mostrar para este pedido"
                            class="sm:hidden h-8 w-8 rounded-lg text-slate-400 hover:text-[#0B2559] hover:bg-[#F4FAFE] flex items-center justify-center shrink-0 transition cursor-pointer"
                        >
                            <X class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <Link
                            :href="`${route('cliente.orders.show', visiblePendingReviewOrder.id)}#calificar`"
                            class="flex-1 sm:flex-initial inline-flex items-center justify-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-xl text-xs font-extrabold text-white bg-[#0B3B78] hover:bg-[#082E5E] transition"
                        >
                            <Star class="w-3.5 h-3.5 fill-amber-400 text-amber-400" aria-hidden="true" />
                            <span>Calificar pedido</span>
                        </Link>

                        <button
                            type="button"
                            @click="dismissPendingReview"
                            :disabled="isDismissingReview"
                            aria-label="Omitir calificación de este pedido"
                            title="No volver a mostrar para este pedido"
                            class="hidden sm:inline-flex h-[42px] w-[42px] rounded-xl border border-[#DCEAF3] bg-[#F7FBFF] text-slate-500 hover:text-[#0B2559] hover:bg-[#E5F4FD] items-center justify-center transition cursor-pointer"
                        >
                            <X class="w-4 h-4" aria-hidden="true" />
                        </button>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- 4. RESUMEN RÁPIDO (ESTILO BENTO LIMPIO)    -->
                <!-- ========================================== -->
                <div class="client-anim-up client-delay-2 space-y-3.5">
                    <div class="flex items-center justify-between px-0.5">
                        <h2 class="client-display text-[15px] sm:text-base font-bold text-[#0B2559] tracking-[-0.01em] flex items-center gap-2">
                            <span class="h-4 w-[3px] rounded-full bg-[#087FC4]" aria-hidden="true"></span>
                            <span>Tu resumen</span>
                        </h2>
                        <Link
                            :href="route('cliente.debt.index')"
                            class="inline-flex items-center gap-0.5 text-xs font-semibold text-[#087FC4] hover:text-[#0B3B78] transition"
                        >
                            <span>Ver todo</span>
                            <ChevronRight class="w-3.5 h-3.5" aria-hidden="true" />
                        </Link>
                    </div>

                    <div class="grid grid-cols-2 gap-3.5 sm:gap-4 items-stretch">
                        <!-- Tile 1: Estado de cuenta (blanco en reposo; invierte a carmesí o azul al seleccionar) -->
                        <button
                            type="button"
                            @click="toggleDrawer('account')"
                            :aria-expanded="activeDrawer === 'account'"
                            class="relative overflow-hidden min-w-0 h-full flex flex-col justify-between text-left rounded-[24px] p-4 sm:p-5 transition-all duration-200 cursor-pointer hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4] focus-visible:ring-offset-2"
                            :class="activeDrawer === 'account'
                                ? (hasDebt
                                    ? 'bg-gradient-to-br from-[#9F1239] via-[#BE1E42] to-[#C91F47] text-white border border-transparent shadow-[0_14px_28px_-12px_rgba(159,18,57,0.48)]'
                                    : 'bg-gradient-to-br from-[#072B61] via-[#0B3B78] to-[#087FC4] text-white border border-transparent shadow-[0_14px_28px_-12px_rgba(7,43,97,0.48)]')
                                : (hasDebt
                                    ? 'bg-white text-[#0B2559] border border-[#F5DCE2] hover:border-[#E7BCC7] shadow-[0_10px_26px_-16px_rgba(11,59,120,0.16)]'
                                    : 'bg-white text-[#0B2559] border border-[#E4F0FA] hover:border-[#B7DDF7] shadow-[0_10px_26px_-16px_rgba(11,59,120,0.16)]')"
                        >
                            <!-- Sombra circular suave en esquina superior derecha -->
                            <div
                                aria-hidden="true"
                                class="pointer-events-none absolute -right-8 -top-8 w-28 h-28 rounded-full transition-colors"
                                :class="activeDrawer === 'account'
                                    ? 'bg-white/15'
                                    : (hasDebt ? 'bg-[#FFF1F3]' : 'bg-[#EEF7FE]')"
                            ></div>

                            <div class="relative z-10 flex items-center justify-between gap-2 w-full">
                                <span
                                    class="h-10 w-10 rounded-full flex items-center justify-center shrink-0 transition-colors"
                                    :class="activeDrawer === 'account'
                                        ? 'bg-white/20 text-white'
                                        : (hasDebt ? 'bg-[#FFF1F3] text-[#C91F47]' : 'bg-[#E5F4FD] text-[#087FC4]')"
                                >
                                    <AlertCircle v-if="hasDebt" class="w-5 h-5" aria-hidden="true" />
                                    <Wallet v-else class="w-5 h-5" aria-hidden="true" />
                                </span>

                                <ChevronDown
                                    class="w-4 h-4 transition-transform shrink-0"
                                    :class="activeDrawer === 'account'
                                        ? 'rotate-180 text-white'
                                        : 'text-[#94A3B8]'"
                                    aria-hidden="true"
                                />
                            </div>

                            <div class="relative z-10 mt-4 min-w-0 w-full space-y-2.5">
                                <div>
                                    <span
                                        class="text-xs font-medium block truncate transition-colors"
                                        :class="activeDrawer === 'account'
                                            ? (hasDebt ? 'text-[#FFD6DF]' : 'text-[#CFE8FC]')
                                            : 'text-[#5E7187]'"
                                    >
                                        Estado de cuenta
                                    </span>
                                    <span
                                        class="client-display text-2xl sm:text-[26px] font-bold tabular-nums block mt-0.5 tracking-[-0.025em] leading-tight truncate transition-colors"
                                        :class="activeDrawer === 'account'
                                            ? 'text-white'
                                            : (hasDebt ? 'text-[#9F1239]' : 'text-[#0B2559]')"
                                    >
                                        ${{ formatCurrency(debt.pending_amount) }}
                                    </span>
                                </div>

                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold max-w-full truncate transition-colors"
                                    :class="activeDrawer === 'account'
                                        ? (hasDebt ? 'bg-white text-[#9F1239]' : 'bg-white text-[#15803D]')
                                        : (hasDebt ? 'bg-[#FFF1F3] text-[#B91C3C]' : 'bg-[#DCFCE7] text-[#15803D]')"
                                >
                                    <span
                                        class="h-1.5 w-1.5 rounded-full shrink-0"
                                        :class="hasDebt ? 'bg-[#C91F47]' : 'bg-[#16A34A]'"
                                        aria-hidden="true"
                                    ></span>
                                    <span class="truncate">{{ hasDebt ? `${debt.pending_bottles} fiado(s)` : 'Al corriente' }}</span>
                                </span>
                            </div>
                        </button>

                        <!-- Tile 2: Promoción 9+1 (blanco en reposo; invierte a azul al seleccionar) -->
                        <button
                            type="button"
                            @click="toggleDrawer('promo')"
                            :aria-expanded="activeDrawer === 'promo'"
                            class="relative overflow-hidden min-w-0 h-full flex flex-col justify-between text-left rounded-[24px] p-4 sm:p-5 transition-all duration-200 cursor-pointer hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4] focus-visible:ring-offset-2"
                            :class="activeDrawer === 'promo'
                                ? 'bg-gradient-to-br from-[#07377B] via-[#085CA8] to-[#087FC4] text-white border border-transparent shadow-[0_14px_28px_-12px_rgba(8,92,168,0.48)]'
                                : 'bg-white text-[#0B2559] border border-[#E4F0FA] hover:border-[#B7DDF7] shadow-[0_10px_26px_-16px_rgba(11,59,120,0.16)]'"
                        >
                            <!-- Sombra circular suave en esquina superior derecha -->
                            <div
                                aria-hidden="true"
                                class="pointer-events-none absolute -right-8 -top-8 w-28 h-28 rounded-full transition-colors"
                                :class="activeDrawer === 'promo' ? 'bg-white/15' : 'bg-[#EEF7FE]'"
                            ></div>

                            <div class="relative z-10 flex items-center justify-between gap-2 w-full">
                                <span
                                    class="h-10 w-10 rounded-full flex items-center justify-center shrink-0 transition-colors"
                                    :class="activeDrawer === 'promo'
                                        ? 'bg-white/20 text-white'
                                        : 'bg-[#E5F4FD] text-[#087FC4]'"
                                >
                                    <Gift class="w-5 h-5" aria-hidden="true" />
                                </span>

                                <ChevronDown
                                    class="w-4 h-4 transition-transform shrink-0"
                                    :class="activeDrawer === 'promo' ? 'rotate-180 text-white' : 'text-[#94A3B8]'"
                                    aria-hidden="true"
                                />
                            </div>

                            <div class="relative z-10 mt-4 min-w-0 w-full space-y-2.5">
                                <div>
                                    <span
                                        class="text-xs font-medium block truncate transition-colors"
                                        :class="activeDrawer === 'promo' ? 'text-[#CFE8FC]' : 'text-[#5E7187]'"
                                    >
                                        Promo 9 + 1
                                    </span>
                                    <span
                                        class="client-display text-2xl sm:text-[26px] font-bold tabular-nums block mt-0.5 tracking-[-0.025em] leading-tight truncate transition-colors"
                                        :class="activeDrawer === 'promo' ? 'text-white' : 'text-[#0B2559]'"
                                    >
                                        {{ promoPaid }}
                                        <span
                                            class="text-sm font-medium transition-colors"
                                            :class="activeDrawer === 'promo' ? 'text-[#BFE3FF]' : 'text-[#7B93AC]'"
                                        >/ {{ promoRequired }}</span>
                                    </span>
                                </div>

                                <div class="space-y-1.5">
                                    <div
                                        class="h-2 w-full rounded-full overflow-hidden transition-colors"
                                        :class="activeDrawer === 'promo' ? 'bg-white/25' : 'bg-[#E6F3FC]'"
                                        role="progressbar"
                                        :aria-valuenow="promoPaid"
                                        aria-valuemin="0"
                                        :aria-valuemax="promoRequired"
                                        :aria-label="`Progreso de promoción semanal: ${promoPaid} de ${promoRequired}`"
                                    >
                                        <div
                                            class="h-full rounded-full transition-all duration-500"
                                            :class="activeDrawer === 'promo'
                                                ? (weekly_promo?.can_redeem ? 'bg-emerald-300' : 'bg-white')
                                                : (weekly_promo?.can_redeem ? 'bg-emerald-500' : 'bg-gradient-to-r from-[#0B3B78] to-[#087FC4]')"
                                            :style="{ width: `${promoPercent}%` }"
                                        ></div>
                                    </div>

                                    <span
                                        class="block text-[11px] font-medium truncate transition-colors"
                                        :class="activeDrawer === 'promo'
                                            ? (weekly_promo?.can_redeem ? 'text-emerald-200' : 'text-[#E5F4FD]')
                                            : (weekly_promo?.can_redeem ? 'text-emerald-700' : 'text-[#5E7187]')"
                                    >
                                        {{ weekly_promo?.can_redeem ? '¡1 gratis disponible!' : `Faltan ${promoRemaining} para 1 gratis` }}
                                    </span>
                                </div>
                            </div>
                        </button>
                    </div>

                    <!-- Panel expandible: Detalle Estado de Cuenta -->
                    <section
                        v-if="activeDrawer === 'account'"
                        aria-label="Detalle de pagos y adeudos"
                        class="client-anim-panel rounded-2xl bg-white border border-[#DCEAF3] shadow-sm p-4 sm:p-5 space-y-3.5"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
                            <h2 class="text-sm font-extrabold text-[#0B2559] flex items-center gap-2">
                                <Wallet class="w-4 h-4 text-[#087FC4] shrink-0" aria-hidden="true" />
                                <span>Movimientos recientes</span>
                            </h2>
                            <p v-if="debt?.clarification_note" class="text-[11px] text-slate-500">
                                {{ debt.clarification_note }}
                            </p>
                        </div>

                        <div v-if="payment_history.length > 0" class="space-y-2">
                            <div
                                v-for="p in payment_history"
                                :key="p.id"
                                class="flex items-center justify-between gap-2 text-xs py-2.5 px-3 rounded-xl bg-[#F4FAFE] border border-[#DCEAF3]"
                            >
                                <div class="min-w-0">
                                    <span class="font-extrabold text-[#0B2559] tabular-nums block truncate">
                                        ${{ formatCurrency(p.amount) }}
                                        <span v-if="p.order_folio" class="font-mono text-slate-500 font-medium">• {{ p.order_folio }}</span>
                                    </span>
                                    <span class="text-[11px] text-slate-500">{{ p.date }}</span>
                                </div>
                                <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md tabular-nums shrink-0">
                                    {{ p.bottles_count }} u.
                                </span>
                            </div>
                        </div>
                        <p v-else class="text-xs text-slate-500">
                            Aún no hay pagos registrados recientemente.
                        </p>

                        <div v-if="free_deliveries.length > 0" class="pt-3 border-t border-[#DCEAF3] space-y-2">
                            <span class="text-xs font-bold text-[#0B2559] flex items-center gap-1.5">
                                <Receipt class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                Canjes gratuitos ({{ free_deliveries.length }})
                            </span>
                            <div
                                v-for="item in free_deliveries"
                                :key="item.id"
                                class="flex items-center justify-between gap-2 text-xs py-2.5 px-3 rounded-xl bg-[#F4FAFE] border border-[#DCEAF3]"
                            >
                                <span class="font-semibold text-[#0B2559] truncate">
                                    {{ item.order_folio || 'Promoción semanal' }}
                                    <span class="text-[#64748B] font-normal">• {{ item.date }}</span>
                                </span>
                                <span class="font-bold text-[#15803D] bg-[#E8F8F0] px-2.5 py-0.5 rounded-full tabular-nums shrink-0">
                                    {{ item.bottles_count }} gratis
                                </span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#DCEAF3] flex justify-end">
                            <Link
                                :href="route('cliente.debt.index')"
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-[#087FC4] hover:text-[#0B3B78] hover:underline"
                            >
                                <span>Ver estado de cuenta completo y abonos</span>
                                <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                            </Link>
                        </div>
                    </section>

                    <!-- Panel expandible: Sellos Promo 9+1 -->
                    <section
                        v-if="activeDrawer === 'promo'"
                        aria-label="Detalle de promoción semanal 9+1"
                        class="client-anim-panel rounded-[22px] bg-white border border-[#E4F0FA] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 sm:p-5 space-y-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="client-display text-sm sm:text-[15px] font-bold text-[#0B2559] flex items-center gap-2">
                                <Gift class="w-4 h-4 text-[#087FC4] shrink-0" aria-hidden="true" />
                                <span>Sellos semanales (9 pagados + 1 gratis)</span>
                            </h2>
                            <span
                                v-if="weekly_promo"
                                class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                :class="weekly_promo.can_redeem
                                    ? 'bg-[#E8F8F0] text-[#15803D]'
                                    : 'bg-[#E5F4FD] text-[#087FC4]'"
                            >
                                {{ weekly_promo.status_label }}
                            </span>
                        </div>

                        <div class="grid grid-cols-5 sm:grid-cols-10 gap-2" aria-hidden="true">
                            <div
                                v-for="step in 9"
                                :key="step"
                                class="client-display h-10 rounded-xl flex items-center justify-center text-xs font-bold border transition"
                                :class="step <= promoPaid
                                    ? 'bg-[#0B3B78] text-white border-[#0B3B78]'
                                    : 'bg-[#F4FAFE] text-[#7B93AC] border-[#DCEAF3]'"
                            >
                                {{ step }}
                            </div>
                            <div
                                class="client-display h-10 rounded-xl flex items-center justify-center text-xs font-extrabold border transition"
                                :class="weekly_promo?.status === 'available' || weekly_promo?.status === 'redeemed'
                                    ? 'bg-[#16A34A] text-white border-[#16A34A] shadow-sm'
                                    : 'bg-[#E5F4FD]/80 text-[#087FC4] border-dashed border-[#7CC5F3]'"
                            >
                                +1
                            </div>
                        </div>

                        <div v-if="weekly_promo" class="flex flex-wrap items-center justify-between gap-1 text-xs text-[#5E7187]">
                            <span>{{ weekly_promo.label }}</span>
                            <span v-if="weekly_promo.expires_at_label" class="text-[11px] text-[#7B93AC] tabular-nums">
                                Vigencia hasta {{ weekly_promo.expires_at_label }}
                            </span>
                        </div>
                    </section>
                </div>

                <!-- ========================================== -->
                <!-- 5. ACCESOS RÁPIDOS DE MI CUENTA            -->
                <!-- ========================================== -->
                <section aria-label="Configuración de tu servicio" class="client-anim-up client-delay-3 space-y-3.5">
                    <div class="flex items-center justify-between px-0.5">
                        <h2 class="client-display text-[15px] sm:text-base font-bold text-[#0B2559] tracking-[-0.01em] flex items-center gap-2">
                            <span class="h-4 w-[3px] rounded-full bg-[#087FC4]" aria-hidden="true"></span>
                            <span>Tu servicio</span>
                        </h2>
                        <Link
                            :href="route('profile.edit')"
                            class="inline-flex items-center gap-0.5 text-xs font-semibold text-[#087FC4] hover:text-[#0B3B78] transition"
                        >
                            <span>Configurar</span>
                            <ChevronRight class="w-3.5 h-3.5" aria-hidden="true" />
                        </Link>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <!-- Botellones -->
                        <Link
                            :href="route('profile.edit')"
                            class="group relative overflow-hidden rounded-[22px] bg-white border border-[#E4F0FA] hover:border-[#B7DDF7] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] hover:-translate-y-0.5 p-4 sm:p-5 flex items-center justify-between gap-3.5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                        >
                            <div
                                aria-hidden="true"
                                class="pointer-events-none absolute -right-8 -top-8 w-28 h-28 rounded-full bg-[#EEF7FE]"
                            ></div>
                            <div class="relative z-10 flex items-center gap-3.5 min-w-0">
                                <div class="h-11 w-11 rounded-full bg-[#E5F4FD] text-[#087FC4] flex items-center justify-center shrink-0">
                                    <Package v-if="(customer?.fixed_bottles_count ?? 0) > 0" class="w-5 h-5" aria-hidden="true" />
                                    <Droplets v-else class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0">
                                    <span class="client-display text-[15px] sm:text-base font-bold text-[#0B2559] block truncate tabular-nums">
                                        {{ customer?.total_bottles ?? 0 }} {{ (customer?.total_bottles ?? 0) === 1 ? 'botellón' : 'botellones' }} en tu cuenta
                                    </span>
                                    <span class="text-xs text-[#64748B] block truncate mt-0.5">
                                        {{ (customer?.fixed_bottles_count ?? 0) > 0 ? 'Modalidad Fijos · 20 L' : (customer?.exchange_bottles_count ?? 0) > 0 ? 'Modalidad De cambio · 20 L' : 'Botellones de 20 L · Sin configurar' }}
                                    </span>
                                </div>
                            </div>

                            <span class="relative z-10 h-8 w-8 rounded-full bg-white/80 group-hover:bg-[#E5F4FD] text-[#64748B] group-hover:text-[#087FC4] flex items-center justify-center shrink-0 transition">
                                <ChevronRight class="w-4 h-4 group-hover:translate-x-0.5 transition" aria-hidden="true" />
                            </span>
                        </Link>

                        <!-- Domicilio -->
                        <Link
                            :href="route('cliente.addresses.index')"
                            class="group relative overflow-hidden rounded-[22px] bg-white border border-[#E4F0FA] hover:border-[#B7DDF7] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] hover:-translate-y-0.5 p-4 sm:p-5 flex items-center justify-between gap-3.5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                        >
                            <div
                                aria-hidden="true"
                                class="pointer-events-none absolute -right-8 -top-8 w-28 h-28 rounded-full bg-[#ECFDF5]"
                            ></div>
                            <div class="relative z-10 flex items-center gap-3.5 min-w-0">
                                <div class="h-11 w-11 rounded-full bg-[#E8F8F0] text-emerald-600 flex items-center justify-center shrink-0">
                                    <MapPin class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0">
                                    <span class="client-display text-[15px] sm:text-base font-bold text-[#0B2559] block truncate">
                                        {{ customer?.has_address ? customer.address_summary : 'Sin domicilio registrado' }}
                                    </span>
                                    <span class="text-xs text-[#64748B] block truncate mt-0.5">
                                        {{ customer?.zone_label ? `Domicilio · ${customer.zone_label}` : 'Toca para registrar dirección' }}
                                    </span>
                                </div>
                            </div>

                            <span class="relative z-10 h-8 w-8 rounded-full bg-white/80 group-hover:bg-[#E8F8F0] text-[#64748B] group-hover:text-emerald-600 flex items-center justify-center shrink-0 transition">
                                <ChevronRight class="w-4 h-4 group-hover:translate-x-0.5 transition" aria-hidden="true" />
                            </span>
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.client-home {
    font-family: 'Manrope', 'Inter', ui-sans-serif, system-ui, sans-serif;
}

.client-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}

.client-hero-jug {
    -webkit-mask-image: linear-gradient(to bottom, #000 84%, transparent 100%);
    mask-image: linear-gradient(to bottom, #000 84%, transparent 100%);
}

@keyframes clientFadeUp {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes clientJugIn {
    from {
        opacity: 0;
        transform: translateX(22px) scale(0.96);
    }
    to {
        opacity: 1;
        transform: translateX(0) scale(1);
    }
}

@keyframes clientPanelIn {
    from {
        opacity: 0;
        transform: translateY(-6px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.client-anim-up {
    animation: clientFadeUp 0.48s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.client-anim-jug {
    animation: clientJugIn 0.58s cubic-bezier(0.22, 1, 0.36, 1) 0.06s both;
}

.client-anim-panel {
    animation: clientPanelIn 0.24s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.client-delay-1 {
    animation-delay: 0.09s;
}

.client-delay-2 {
    animation-delay: 0.16s;
}

.client-delay-3 {
    animation-delay: 0.24s;
}

@media (prefers-reduced-motion: reduce) {
    .client-anim-up,
    .client-anim-jug,
    .client-anim-panel {
        animation: none;
    }
}
</style>
