<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import { Head, Link } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    ArrowDownToLine,
    ArrowRight,
    ArrowUpFromLine,
    Boxes,
    CheckCircle2,
    DollarSign,
    MapPin,
    PackageCheck,
    PlusCircle,
    RefreshCw,
    Route as RouteIcon,
    Tag,
    Truck,
    Users,
} from 'lucide-vue-next';

const props = defineProps({
    driver: { type: Object, required: true },
    formattedDate: { type: String, required: true },
    meta: {
        type: Object,
        default: () => ({ is_store_open: true, schedule_hours: '07:00 – 19:00' }),
    },
    activeRoute: { type: Object, default: null },
    availableRoutes: { type: Array, default: () => [] },
    pendingByZone: { type: Array, default: () => [] },
    counters: {
        type: Object,
        default: () => ({
            por_recoger: 0,
            por_subir: 0,
            por_entregar: 0,
            cobrar_pendientes: 0,
            transferencias_pendientes: 0,
        }),
    },
    todaySummary: {
        type: Object,
        default: () => ({
            delivered_orders: 0,
            collected_amount: 0,
            pending_receivable_amount: 0,
        }),
    },
    truckInventory: { type: Object, required: true },
});

const formatCurrency = (val) =>
    new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
    }).format(Number(val || 0));

const formatNumber = (val) => new Intl.NumberFormat('es-MX').format(Number(val || 0));

useAutoRefreshOnFocus([
    'activeRoute',
    'availableRoutes',
    'pendingByZone',
    'counters',
    'todaySummary',
    'truckInventory',
    'meta',
]);

const timeGreeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Buenos días';
    if (hour < 19) return 'Buenas tardes';
    return 'Buenas noches';
});

const totalOperationalPending = computed(() => {
    return (
        Number(props.counters.por_recoger || 0) +
        Number(props.counters.por_subir || 0) +
        Number(props.counters.por_entregar || 0)
    );
});

const quickLinks = computed(() => [
    {
        label: 'Abrir Reparto',
        href: route('repartidor.reparto'),
        icon: Truck,
        primary: true,
        iconClass: 'text-[#598FEF]',
    },
    {
        label: 'Pedido al paso',
        href: route('repartidor.direct-service.create'),
        icon: PlusCircle,
        primary: false,
        iconClass: 'text-[#4BAF58]',
    },
    {
        label: 'Mi carga',
        href: route('repartidor.truck-load.index'),
        icon: Boxes,
        primary: false,
        iconClass: 'text-[#0AB6B4]',
    },
    {
        label: 'Clientes',
        href: route('repartidor.customers.index'),
        icon: Users,
        primary: false,
        iconClass: 'text-[#5F5DC4]',
    },
]);
</script>

<template>
    <Head title="Panel de Reparto - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="bg-[#F6F6FA] min-h-full py-4 sm:py-6 pb-24 lg:pb-8">
            <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8 space-y-5">

                <!-- 1. HERO COMPACTO CON ONDAS DE AGUA -->
                <section
                    aria-label="Bienvenida Repartidor"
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
                                <span class="inline-flex items-center gap-1.5 font-semibold text-[#6EE7B7]">
                                    <span class="h-2 w-2 rounded-full bg-[#4BAF58] shrink-0"></span>
                                    <span>En ruta</span>
                                </span>
                                <span class="text-white/25">·</span>
                                <span class="tabular-nums">{{ meta.schedule_hours }}</span>
                                <span class="text-white/25 hidden sm:inline">·</span>
                                <span class="hidden sm:inline">{{ formattedDate }}</span>
                            </div>

                            <div class="flex items-baseline flex-wrap gap-x-2.5">
                                <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                                    {{ timeGreeting }}, {{ driver.name }}
                                </h1>
                                <span class="text-xs font-medium text-[#A9A3C4] sm:hidden">
                                    {{ formattedDate }}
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

                <!-- ALERTA DE TRANSFERENCIAS PENDIENTES (SOLO SI EXISTEN) -->
                <section
                    v-if="counters.transferencias_pendientes > 0"
                    class="rounded-2xl border border-[#F5B84E] bg-[#FFF8EB] p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-9 w-9 rounded-xl bg-[#FA9B13] text-white flex items-center justify-center shrink-0">
                            <CheckCircle2 class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs sm:text-sm font-bold text-[#9A4E00]">
                                {{ counters.transferencias_pendientes }} transferencia(s) pendiente(s) de confirmar
                            </p>
                            <p class="text-xs text-[#B85C00] truncate">
                                Revisa las cargas enviadas desde Planta para reflejarlas en tu camión.
                            </p>
                        </div>
                    </div>
                    <Link
                        :href="route('repartidor.truck-load.index')"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-[#9A4E00] hover:text-[#1E1545] transition-colors shrink-0"
                    >
                        <span>Revisar ahora</span>
                        <ArrowRight class="w-3.5 h-3.5" />
                    </Link>
                </section>

                <!-- 2. KPI CARDS (PALETA SUAVE SIN SATURAR) -->
                <section aria-label="Indicadores de Reparto" class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                    <!-- KPI 1: Por recoger -->
                    <Link
                        :href="route('repartidor.reparto', { tab: 'por_recoger' })"
                        class="group rounded-2xl border border-[#E6E4F0] bg-white p-4 sm:p-5 hover:border-[#089D9B]/50 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#747181]">Por recoger</p>
                                <p class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                    {{ formatNumber(counters.por_recoger) }}
                                    <span class="text-xs sm:text-sm font-semibold text-[#747181]">ped.</span>
                                </p>
                            </div>
                            <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[#DCF6F6] text-[#089D9B] flex items-center justify-center shrink-0">
                                <ArrowDownToLine class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4 pt-2.5 sm:pt-3 border-t border-[#F4F3F8] flex items-center justify-between gap-2 text-[11px] sm:text-xs">
                            <span class="text-[#747181] truncate">Fijos en domicilio</span>
                            <span class="font-bold text-[#089D9B] shrink-0">Recoger →</span>
                        </div>
                    </Link>

                    <!-- KPI 2: Por subir en planta -->
                    <Link
                        :href="route('repartidor.reparto', { tab: 'por_recoger_planta' })"
                        class="group rounded-2xl border border-[#E6E4F0] bg-white p-4 sm:p-5 hover:border-[#5F5DC4]/50 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#747181]">Por subir</p>
                                <p class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                    {{ formatNumber(counters.por_subir) }}
                                    <span class="text-xs sm:text-sm font-semibold text-[#747181]">ped.</span>
                                </p>
                            </div>
                            <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[#ECECFB] text-[#5F5DC4] flex items-center justify-center shrink-0">
                                <ArrowUpFromLine class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4 pt-2.5 sm:pt-3 border-t border-[#F4F3F8] flex items-center justify-between gap-2 text-[11px] sm:text-xs">
                            <span class="text-[#747181] truncate">Listos en planta</span>
                            <span class="font-bold text-[#5F5DC4] shrink-0">Subir →</span>
                        </div>
                    </Link>

                    <!-- KPI 3: Por entregar -->
                    <Link
                        :href="route('repartidor.reparto', { tab: 'por_entregar' })"
                        class="group rounded-2xl border border-[#E6E4F0] bg-white p-4 sm:p-5 hover:border-[#598FEF]/50 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#747181]">Por entregar</p>
                                <p class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                    {{ formatNumber(counters.por_entregar) }}
                                    <span class="text-xs sm:text-sm font-semibold text-[#747181]">ped.</span>
                                </p>
                            </div>
                            <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                <PackageCheck class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4 pt-2.5 sm:pt-3 border-t border-[#F4F3F8] flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs">
                            <span class="text-[#747181]">Entregados: <strong class="text-[#3D9B4A] tabular-nums">{{ todaySummary.delivered_orders }}</strong></span>
                            <span class="font-bold text-[#598FEF] shrink-0">Entregar →</span>
                        </div>
                    </Link>

                    <!-- KPI 4: Cobrado hoy en ruta -->
                    <Link
                        :href="route('repartidor.debt.index')"
                        class="group rounded-2xl border border-[#E6E4F0] bg-white p-4 sm:p-5 hover:border-[#4BAF58]/50 transition-colors"
                    >
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#747181]">Cobrado hoy</p>
                                <p class="mt-1.5 sm:mt-2 text-xl sm:text-2xl font-extrabold text-[#1E1545] tabular-nums truncate">
                                    {{ formatCurrency(todaySummary.collected_amount) }}
                                </p>
                            </div>
                            <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[#EEF8EF] text-[#4BAF58] flex items-center justify-center shrink-0">
                                <DollarSign class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div class="mt-3 sm:mt-4 pt-2.5 sm:pt-3 border-t border-[#F4F3F8] flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs">
                            <span class="text-[#747181]">Adeudo: <strong class="text-[#E88300] tabular-nums">{{ formatCurrency(todaySummary.pending_receivable_amount) }}</strong></span>
                            <span class="text-[#747181] tabular-nums">{{ counters.cobrar_pendientes }} cli.</span>
                        </div>
                    </Link>
                </section>

                <!-- 3. OPERACIÓN EN 2 COLUMNAS SIMÉTRICAS (MI CARGA | PEDIDOS Y ZONAS) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-stretch">
                    <!-- Columna izquierda: Inventario a bordo del camión -->
                    <section class="rounded-2xl border border-[#E6E4F0] bg-white p-5 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div>
                                    <h2 class="text-base font-bold text-[#1E1545]">Inventario a bordo del camión</h2>
                                    <p class="text-xs text-[#747181] mt-0.5">Resumen de cambios y fijos en unidad</p>
                                </div>
                                <Link
                                    :href="route('repartidor.truck-load.index')"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[#5F5DC4] hover:text-[#1E1545] transition-colors shrink-0"
                                >
                                    <span>Ver Mi carga</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="rounded-xl border border-[#C6E7CA] bg-[#F5FBF6] p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#358840]">Cambios llenos</span>
                                        <RefreshCw class="w-4 h-4 text-[#4BAF58]" />
                                    </div>
                                    <p class="mt-2 text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                        {{ truckInventory.exchange_full_available }}
                                    </p>
                                    <p class="text-xs text-[#6E6A80] mt-0.5">Para venta en ruta</p>
                                </div>

                                <div class="rounded-xl border border-[#F5D399] bg-[#FFF8EB] p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#B85C00]">Cambios vacíos</span>
                                        <RefreshCw class="w-4 h-4 text-[#E88300]" />
                                    </div>
                                    <p class="mt-2 text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                        {{ truckInventory.exchange_empty_collected }}
                                    </p>
                                    <p class="text-xs text-[#6E6A80] mt-0.5">Por bajar en planta</p>
                                </div>

                                <div class="rounded-xl border border-[#C5DAFC] bg-[#F5F8FF] p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#3B76DF]">Fijos camión</span>
                                        <Tag class="w-4 h-4 text-[#598FEF]" />
                                    </div>
                                    <p class="mt-2 text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                        {{ truckInventory.total_fixed_in_truck }}
                                    </p>
                                    <p class="text-xs text-[#6E6A80] mt-0.5">
                                        {{ (truckInventory.fixed_custody || []).length }} clientes
                                    </p>
                                </div>
                            </div>

                            <!-- Desglose rápido de fijos en camión -->
                            <div v-if="(truckInventory.fixed_custody || []).length > 0" class="mt-4 pt-4 border-t border-[#F4F3F8]">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#747181] mb-2.5">
                                    Fijos en custodia
                                </p>
                                <div class="divide-y divide-[#F4F3F8] rounded-xl border border-[#E6E4F0] bg-[#FAF9FD]">
                                    <div
                                        v-for="fc in truckInventory.fixed_custody.slice(0, 5)"
                                        :key="fc.customer_id"
                                        class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs"
                                    >
                                        <span class="font-semibold text-[#1E1545] truncate">
                                            {{ fc.customer_nickname || fc.customer_name }}
                                        </span>
                                        <div class="flex items-center gap-2 shrink-0 tabular-nums">
                                            <span v-if="fc.full_to_deliver > 0" class="px-2 py-0.5 rounded-md bg-[#EEF8EF] text-[#358840] font-bold">
                                                {{ fc.full_to_deliver }} llenos
                                            </span>
                                            <span v-if="fc.empty_collected > 0" class="px-2 py-0.5 rounded-md bg-[#FFEED1] text-[#B85C00] font-bold">
                                                {{ fc.empty_collected }} vacíos
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Columna derecha: Pedidos por atender y zonas + venta al paso -->
                    <section class="rounded-2xl border border-[#E6E4F0] bg-white p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <RouteIcon class="w-4 h-4 text-[#089D9B]" />
                                    <h2 class="text-base font-bold text-[#1E1545]">Pedidos por atender y zonas</h2>
                                </div>
                                <Link
                                    :href="route('repartidor.reparto')"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[#089D9B] hover:text-[#1E1545] transition-colors shrink-0"
                                >
                                    <span>Abrir Reparto</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div v-if="totalOperationalPending === 0" class="py-7 text-center space-y-1.5 rounded-xl bg-[#F8F8FC] border border-dashed border-[#DFDCE8] px-4">
                                <p class="text-sm font-semibold text-[#1E1545]">No hay pedidos pendientes en este momento</p>
                                <p class="text-xs text-[#747181]">
                                    Conforme lleguen pedidos aparecerán aquí y en Reparto.
                                </p>
                            </div>

                            <div v-else class="space-y-4">
                                <div class="grid grid-cols-3 gap-2.5 text-center">
                                    <Link
                                        :href="route('repartidor.reparto', { tab: 'por_recoger' })"
                                        class="rounded-xl bg-[#F4FCFC] hover:bg-[#E7F9F9] border border-[#B5EBEB] p-3 transition-colors flex flex-col items-center justify-center gap-1"
                                    >
                                        <ArrowDownToLine class="w-4 h-4 text-[#089D9B]" aria-hidden="true" />
                                        <p class="text-[11px] font-bold text-[#077B79]">Por recoger</p>
                                        <p class="text-xl font-extrabold text-[#1E1545] tabular-nums leading-tight">{{ counters.por_recoger }}</p>
                                    </Link>
                                    <Link
                                        :href="route('repartidor.reparto', { tab: 'por_recoger_planta' })"
                                        class="rounded-xl bg-[#F6F6FD] hover:bg-[#ECECFB] border border-[#D2D1F2] p-3 transition-colors flex flex-col items-center justify-center gap-1"
                                    >
                                        <ArrowUpFromLine class="w-4 h-4 text-[#5F5DC4]" aria-hidden="true" />
                                        <p class="text-[11px] font-bold text-[#4F4DB2]">Por subir</p>
                                        <p class="text-xl font-extrabold text-[#1E1545] tabular-nums leading-tight">{{ counters.por_subir }}</p>
                                    </Link>
                                    <Link
                                        :href="route('repartidor.reparto', { tab: 'por_entregar' })"
                                        class="rounded-xl bg-[#F5F8FF] hover:bg-[#EEF4FE] border border-[#C5DAFC] p-3 transition-colors flex flex-col items-center justify-center gap-1"
                                    >
                                        <PackageCheck class="w-4 h-4 text-[#598FEF]" aria-hidden="true" />
                                        <p class="text-[11px] font-bold text-[#3B76DF]">Por entregar</p>
                                        <p class="text-xl font-extrabold text-[#1E1545] tabular-nums leading-tight">{{ counters.por_entregar }}</p>
                                    </Link>
                                </div>

                                <div v-if="(pendingByZone || []).length > 0" class="flex flex-wrap gap-2">
                                    <Link
                                        v-for="zone in pendingByZone"
                                        :key="zone.key"
                                        :href="route('repartidor.reparto', { zone: zone.key })"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#F6F6FA] hover:bg-[#EEF4FE] border border-[#E6E4F0] text-xs font-semibold text-[#1E1545] transition-colors"
                                    >
                                        <MapPin class="w-3.5 h-3.5 text-[#598FEF]" />
                                        <span>{{ zone.label }}</span>
                                        <span class="text-[#747181] tabular-nums">({{ zone.pending }} pend.)</span>
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- Acceso rápido compacto a Pedido al paso (también útil en móvil) -->
                        <Link
                            :href="route('repartidor.direct-service.create')"
                            class="p-3.5 rounded-xl bg-[#F5FBF6] hover:bg-[#EEF8EF] border border-[#C6E7CA] flex items-center justify-between gap-3 transition-colors group"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-9 w-9 rounded-xl bg-[#4BAF58] text-white flex items-center justify-center shrink-0">
                                    <PlusCircle class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-bold text-[#1E1545] truncate">Pedido al paso</p>
                                    <p class="text-[11px] text-[#5E5A70] truncate">Registrar venta directa en ruta</p>
                                </div>
                            </div>
                            <ArrowRight class="w-4 h-4 text-[#358840] group-hover:translate-x-0.5 transition-transform shrink-0" />
                        </Link>
                    </section>
                </div>
            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>
