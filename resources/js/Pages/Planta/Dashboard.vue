<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    AlertTriangle,
    ArrowRight,
    Boxes,
    CheckCircle2,
    Droplets,
    Inbox,
    Package,
    RefreshCw,
    Store,
    Tag,
    Truck,
    Zap,
} from 'lucide-vue-next';

const props = defineProps({
    meta: { type: Object, required: true },
    quickRefill: { type: Object, required: true },
    fixedPipeline: { type: Object, required: true },
    exchange: { type: Object, required: true },
    alerts: { type: Object, required: true },
    recentMovements: { type: Array, default: () => [] },
});

const formatCurrency = (val) =>
    new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
    }).format(Number(val || 0));

const formatNumber = (val) => new Intl.NumberFormat('es-MX').format(Number(val || 0));

useAutoRefreshOnFocus(['meta', 'quickRefill', 'fixedPipeline', 'exchange', 'alerts', 'recentMovements']);

const timeGreeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Buenos días';
    if (hour < 19) return 'Buenas tardes';
    return 'Buenas noches';
});

const totalFixedActive = computed(() => {
    return (
        Number(props.fixedPipeline.pending_reception_bottles || 0) +
        Number(props.fixedPipeline.pending_fill_bottles || 0) +
        Number(props.fixedPipeline.ready_for_truck_bottles || 0)
    );
});

const totalExchangeInPlant = computed(() => {
    return (
        Number(props.exchange.plant_empty_available || 0) +
        Number(props.exchange.plant_washing_filling || 0) +
        Number(props.exchange.plant_full_ready || 0) +
        Number(props.exchange.plant_full_reserved || 0)
    );
});

const totalExchangeInTruck = computed(() => {
    return (
        Number(props.exchange.truck_full_available || 0) +
        Number(props.exchange.truck_empty_collected || 0)
    );
});

const exchangeCoveragePct = computed(() => {
    const target = Number(props.exchange.target_quantity || 0);
    const active = Number(props.exchange.active_total || 0);
    if (target <= 0) return 0;
    return Math.min(100, Math.round((active / target) * 100));
});

const quickLinks = computed(() => [
    {
        label: 'Llenado rápido',
        href: route('planta.quick-refill.index'),
        icon: Zap,
        primary: true,
        iconClass: 'text-[#598FEF]',
    },
    {
        label: 'Fijos',
        href: route('planta.fijos.index'),
        icon: Tag,
        primary: false,
        iconClass: 'text-[#5F5DC4]',
    },
    {
        label: 'Cambios',
        href: route('planta.cambios.index'),
        icon: RefreshCw,
        primary: false,
        iconClass: 'text-[#0AB6B4]',
    },
    {
        label: 'Existencias',
        href: route('planta.inventory.index'),
        icon: Boxes,
        primary: false,
        iconClass: 'text-[#4BAF58]',
    },
]);
</script>

<template>
    <Head title="Panel de Planta - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="bg-[#F6F6FA] min-h-full py-4 sm:py-6 pb-24 md:pb-8">
            <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8 space-y-5">

                <!-- 1. HERO COMPACTO CON ONDAS DE AGUA -->
                <section
                    aria-label="Bienvenida Operador de Planta"
                    class="relative overflow-hidden rounded-2xl bg-[#1E1545] text-white p-5 sm:px-7 sm:py-6 shadow-sm"
                >
                    <svg
                        viewBox="0 0 1200 220"
                        preserveAspectRatio="none"
                        class="absolute inset-0 w-full h-full pointer-events-none select-none"
                        aria-hidden="true"
                    >
                        <path
                            d="M0,155 C260,115 480,195 760,150 C960,118 1090,165 1200,130 L1200,220 L0,220 Z"
                            fill="#2C2061"
                            fill-opacity="0.7"
                        />
                        <path
                            d="M0,185 C310,160 540,210 850,175 C1010,158 1120,185 1200,165 L1200,220 L0,220 Z"
                            fill="#0AB6B4"
                            fill-opacity="0.14"
                        />
                        <circle cx="960" cy="40" r="76" fill="#FFFFFF" fill-opacity="0.05" />
                    </svg>

                    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex items-center flex-wrap gap-x-2.5 gap-y-1 text-xs text-[#C7C2DC]">
                                <span
                                    class="inline-flex items-center gap-1.5 font-semibold"
                                    :class="meta.is_store_open ? 'text-[#6EE7B7]' : 'text-[#FCD34D]'"
                                >
                                    <span
                                        class="h-2 w-2 rounded-full shrink-0"
                                        :class="meta.is_store_open ? 'bg-[#4BAF58]' : 'bg-[#FA9B13]'"
                                    ></span>
                                    <span>{{ meta.is_store_open ? 'Planta en horario' : 'Fuera de horario' }}</span>
                                </span>
                                <span class="text-white/25">·</span>
                                <span class="tabular-nums">{{ meta.schedule_hours }}</span>
                                <span class="text-white/25 hidden sm:inline">·</span>
                                <span class="hidden sm:inline">{{ meta.date_label }}</span>
                            </div>

                            <div class="flex items-baseline flex-wrap gap-x-2.5">
                                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                                    {{ timeGreeting }}, {{ $page.props.auth?.user?.name }}
                                </h1>
                                <span class="text-xs font-medium text-[#A9A3C4] sm:hidden">
                                    {{ meta.date_label }}
                                </span>
                            </div>
                        </div>

                        <!-- Accesos compactos solo en escritorio (en móvil está la barra inferior) -->
                        <div class="hidden md:flex flex-wrap items-center gap-2 shrink-0">
                            <Link
                                v-for="link in quickLinks"
                                :key="link.label"
                                :href="link.href"
                                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-colors"
                                :class="link.primary
                                    ? 'bg-white text-[#1E1545] hover:bg-[#F1F0F8] shadow-sm'
                                    : 'bg-white/10 hover:bg-white/15 text-white border border-white/10'"
                            >
                                <component :is="link.icon" class="w-3.5 h-3.5 shrink-0" :class="link.iconClass" :stroke-width="2.2" />
                                <span>{{ link.label }}</span>
                            </Link>
                        </div>
                    </div>
                </section>

                <!-- 2. KPI CARDS (PALETA SUAVE SIN SATURAR) -->
                <section aria-label="Indicadores de Planta" class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                    <!-- KPI 1: Mostrador Hoy -->
                    <Link
                        :href="route('planta.quick-refill.index')"
                        class="group rounded-2xl border border-[#E6E4F0] bg-white p-4 sm:p-5 hover:border-[#598FEF]/50 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#747181]">Mostrador hoy</p>
                                <p class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                    {{ formatNumber(quickRefill.bottles_today) }}
                                    <span class="text-xs sm:text-sm font-semibold text-[#747181]">bot.</span>
                                </p>
                            </div>
                            <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                <Store class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4 pt-2.5 sm:pt-3 border-t border-[#F4F3F8] flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs">
                            <span class="font-bold text-[#3D9B4A] tabular-nums">{{ formatCurrency(quickRefill.amount_today) }}</span>
                            <span class="text-[#747181] tabular-nums">{{ quickRefill.services_today }} servicios</span>
                        </div>
                    </Link>

                    <!-- KPI 2: Fijos en Planta -->
                    <Link
                        :href="route('planta.fijos.index')"
                        class="group rounded-2xl border border-[#E6E4F0] bg-white p-4 sm:p-5 hover:border-[#5F5DC4]/50 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#747181]">Fijos en planta</p>
                                <p class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                    {{ formatNumber(totalFixedActive) }}
                                    <span class="text-xs sm:text-sm font-semibold text-[#747181]">bot.</span>
                                </p>
                            </div>
                            <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[#ECECFB] text-[#5F5DC4] flex items-center justify-center shrink-0">
                                <Tag class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4 pt-2.5 sm:pt-3 border-t border-[#F4F3F8] flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs">
                            <span class="font-semibold text-[#089D9B] tabular-nums">
                                {{ fixedPipeline.pending_reception_bottles }} recibir
                            </span>
                            <span class="font-semibold text-[#E88300] tabular-nums">
                                {{ fixedPipeline.pending_fill_bottles }} llenar
                            </span>
                        </div>
                    </Link>

                    <!-- KPI 3: Cambios en Planta -->
                    <Link
                        :href="route('planta.cambios.index')"
                        class="group rounded-2xl border border-[#E6E4F0] bg-white p-4 sm:p-5 hover:border-[#089D9B]/50 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#747181]">Cambios listos</p>
                                <p class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                    {{ formatNumber(exchange.plant_full_ready) }}
                                    <span class="text-xs sm:text-sm font-semibold text-[#747181]">llenos</span>
                                </p>
                            </div>
                            <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[#DCF6F6] text-[#089D9B] flex items-center justify-center shrink-0">
                                <RefreshCw class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4 pt-2.5 sm:pt-3 border-t border-[#F4F3F8] flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs">
                            <span class="text-[#747181] tabular-nums">{{ exchange.plant_empty_available }} vacíos</span>
                            <span class="font-semibold text-[#5F5DC4] tabular-nums">{{ exchange.truck_full_available }} en camión</span>
                        </div>
                    </Link>

                    <!-- KPI 4: Incidencias -->
                    <Link
                        :href="route('planta.incidents.index')"
                        class="group rounded-2xl border border-[#E6E4F0] bg-white p-4 sm:p-5 hover:border-[#F45288]/50 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#747181]">Incidencias</p>
                                <p class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                    {{ formatNumber(alerts.pending_incidents) }}
                                </p>
                            </div>
                            <div
                                class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl flex items-center justify-center shrink-0"
                                :class="alerts.pending_incidents > 0 ? 'bg-[#FDECF2] text-[#F45288]' : 'bg-[#EEF8EF] text-[#4BAF58]'"
                            >
                                <AlertTriangle v-if="alerts.pending_incidents > 0" class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                                <CheckCircle2 v-else class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4 pt-2.5 sm:pt-3 border-t border-[#F4F3F8] flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs text-[#747181]">
                            <span>No ubic.: <strong class="text-[#1E1545] tabular-nums">{{ exchange.plant_unlocated }}</strong></span>
                            <span>Dañados: <strong class="text-[#1E1545] tabular-nums">{{ exchange.plant_damaged_total }}</strong></span>
                        </div>
                    </Link>
                </section>

                <!-- 3. OPERACIÓN EN 2 COLUMNAS SIMÉTRICAS (FIJOS | CAMBIOS) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-stretch">
                    <!-- Ciclo de Botellones Fijos -->
                    <section class="rounded-2xl border border-[#E6E4F0] bg-white p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div>
                                    <h2 class="text-base font-bold text-[#1E1545]">Ciclo de Botellones Fijos</h2>
                                    <p class="text-xs text-[#747181] mt-0.5">Estado actual por etapa en planta</p>
                                </div>
                                <Link
                                    :href="route('planta.fijos.index')"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[#5F5DC4] hover:text-[#1E1545] transition-colors shrink-0"
                                >
                                    <span>Abrir Fijos</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <Link
                                    :href="route('planta.fijos.index', { tab: 'por-recibir' })"
                                    class="rounded-xl border border-[#B5EBEB] bg-[#F4FCFC] p-4 hover:border-[#089D9B] transition-colors"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#077B79]">1. Por recibir</span>
                                        <Inbox class="w-4 h-4 text-[#089D9B]" />
                                    </div>
                                    <p class="mt-2 text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                        {{ fixedPipeline.pending_reception_bottles }}
                                    </p>
                                    <p class="text-xs text-[#6E6A80] mt-0.5 tabular-nums">
                                        {{ fixedPipeline.pending_reception_orders }} pedidos
                                    </p>
                                </Link>

                                <Link
                                    :href="route('planta.fijos.index', { tab: 'por-llenar' })"
                                    class="rounded-xl border border-[#C5DAFC] bg-[#F5F8FF] p-4 hover:border-[#598FEF] transition-colors"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#3B76DF]">2. Por llenar</span>
                                        <Droplets class="w-4 h-4 text-[#598FEF]" />
                                    </div>
                                    <p class="mt-2 text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                        {{ fixedPipeline.pending_fill_bottles }}
                                    </p>
                                    <p class="text-xs text-[#6E6A80] mt-0.5 tabular-nums">
                                        {{ fixedPipeline.pending_fill_orders }} pedidos
                                    </p>
                                </Link>

                                <div class="rounded-xl border border-[#C6E7CA] bg-[#F5FBF6] p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#358840]">3. Listos</span>
                                        <CheckCircle2 class="w-4 h-4 text-[#4BAF58]" />
                                    </div>
                                    <p class="mt-2 text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                        {{ fixedPipeline.ready_for_truck_bottles }}
                                    </p>
                                    <p class="text-xs text-[#6E6A80] mt-0.5 tabular-nums">
                                        {{ fixedPipeline.ready_for_truck_orders }} por subir
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Circuito Cambios Planta vs Camión -->
                    <section class="rounded-2xl border border-[#E6E4F0] bg-white p-5 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div>
                                    <h2 class="text-base font-bold text-[#1E1545]">Circuito de Cambios 20L</h2>
                                    <p class="text-xs text-[#747181] mt-0.5">Planta vs camión ({{ exchange.driver_name }})</p>
                                </div>
                                <Link
                                    :href="route('planta.cambios.index')"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[#089D9B] hover:text-[#1E1545] transition-colors shrink-0"
                                >
                                    <span>Gestionar</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                <div class="rounded-xl bg-[#F8F8FC] border border-[#E6E4F0] p-3.5 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-[#1E1545] flex items-center gap-1.5">
                                            <Package class="w-4 h-4 text-[#089D9B]" />
                                            En Planta
                                        </span>
                                        <span class="text-xs font-extrabold text-[#089D9B] tabular-nums">{{ totalExchangeInPlant }} total</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-center">
                                        <div class="rounded-lg bg-white border border-[#E6E4F0] py-2 px-1">
                                            <p class="text-[10px] font-semibold text-[#747181]">Llenos</p>
                                            <p class="text-base font-extrabold text-[#4BAF58] tabular-nums">{{ exchange.plant_full_ready }}</p>
                                        </div>
                                        <div class="rounded-lg bg-white border border-[#E6E4F0] py-2 px-1">
                                            <p class="text-[10px] font-semibold text-[#747181]">Vacíos</p>
                                            <p class="text-base font-extrabold text-[#5F5DC4] tabular-nums">{{ exchange.plant_empty_available }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-xl bg-[#F8F8FC] border border-[#E6E4F0] p-3.5 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-[#1E1545] flex items-center gap-1.5">
                                            <Truck class="w-4 h-4 text-[#5F5DC4]" />
                                            En Camión
                                        </span>
                                        <span class="text-xs font-extrabold text-[#5F5DC4] tabular-nums">{{ totalExchangeInTruck }} total</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-center">
                                        <div class="rounded-lg bg-white border border-[#E6E4F0] py-2 px-1">
                                            <p class="text-[10px] font-semibold text-[#747181]">Llenos</p>
                                            <p class="text-base font-extrabold text-[#4BAF58] tabular-nums">{{ exchange.truck_full_available }}</p>
                                        </div>
                                        <div class="rounded-lg bg-white border border-[#E6E4F0] py-2 px-1">
                                            <p class="text-[10px] font-semibold text-[#747181]">Vacíos</p>
                                            <p class="text-base font-extrabold text-[#E88300] tabular-nums">{{ exchange.truck_empty_collected }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-if="exchange.can_view_target && exchange.target_quantity > 0" class="mt-4 pt-3.5 border-t border-[#F4F3F8]">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-[#747181]">Cobertura contra meta de flota</span>
                                <span class="font-bold text-[#1E1545] tabular-nums">
                                    {{ exchange.active_total }} / {{ exchange.target_quantity }} ({{ exchangeCoveragePct }}%)
                                </span>
                            </div>
                            <div class="h-2 rounded-full bg-[#F4F3F8] overflow-hidden">
                                <div
                                    class="h-full rounded-full bg-[#089D9B] transition-all"
                                    :style="{ width: `${exchangeCoveragePct}%` }"
                                ></div>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- 4. ACTIVIDAD DEL DÍA EN 2 COLUMNAS (MOVIMIENTOS | MOSTRADOR) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
                    <!-- Movimientos recientes -->
                    <section class="rounded-2xl border border-[#E6E4F0] bg-white p-5">
                        <div class="flex items-center justify-between gap-3 mb-3.5">
                            <div class="flex items-center gap-2">
                                <Activity class="w-4 h-4 text-[#5F5DC4]" />
                                <h2 class="text-base font-bold text-[#1E1545]">Movimientos recientes</h2>
                            </div>
                            <Link
                                :href="route('planta.history.index')"
                                class="text-xs font-bold text-[#5F5DC4] hover:text-[#1E1545] transition-colors"
                            >
                                Ver historial
                            </Link>
                        </div>

                        <div v-if="recentMovements.length === 0" class="py-8 text-center text-xs text-[#747181]">
                            Aún no hay movimientos de custodia registrados.
                        </div>

                        <ul v-else class="divide-y divide-[#F4F3F8]">
                            <li
                                v-for="mov in recentMovements"
                                :key="mov.id"
                                class="py-3 flex items-center justify-between gap-3"
                            >
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-semibold text-[#1E1545] truncate">
                                        {{ mov.type_label }}
                                    </p>
                                    <p class="text-[11px] text-[#747181] truncate">
                                        {{ mov.bottle_type }} · {{ mov.actor_name }} · {{ mov.time_label }}
                                    </p>
                                </div>
                                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-lg bg-[#F4F3F8] text-xs font-bold text-[#1E1545] tabular-nums">
                                    {{ mov.quantity }} bot.
                                </span>
                            </li>
                        </ul>
                    </section>

                    <!-- Llenados en mostrador hoy -->
                    <section class="rounded-2xl border border-[#E6E4F0] bg-white p-5">
                        <div class="flex items-center justify-between gap-3 mb-3.5">
                            <div>
                                <h2 class="text-base font-bold text-[#1E1545]">Llenados en mostrador hoy</h2>
                                <p class="text-xs text-[#747181]">Últimos registros directos en planta</p>
                            </div>
                            <Link
                                :href="route('planta.quick-refill.index')"
                                class="text-xs font-bold text-[#598FEF] hover:text-[#1E1545] transition-colors shrink-0"
                            >
                                Registrar
                            </Link>
                        </div>

                        <div v-if="quickRefill.recent_refills.length === 0" class="py-8 text-center text-xs text-[#747181]">
                            No se han registrado llenados en mostrador el día de hoy.
                        </div>

                        <ul v-else class="divide-y divide-[#F4F3F8]">
                            <li
                                v-for="item in quickRefill.recent_refills"
                                :key="item.id"
                                class="py-3 flex items-center justify-between gap-3"
                            >
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-semibold text-[#1E1545] tabular-nums">
                                        {{ item.quantity }} {{ item.quantity === 1 ? 'botellón' : 'botellones' }}
                                    </p>
                                    <p class="text-[11px] text-[#747181] truncate">
                                        {{ item.time }} · {{ item.operator_name }}
                                        <span v-if="item.notes"> · {{ item.notes }}</span>
                                    </p>
                                </div>
                                <span class="shrink-0 text-sm font-bold text-[#3D9B4A] tabular-nums">
                                    {{ formatCurrency(item.total_amount) }}
                                </span>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
