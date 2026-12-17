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

const getMovementStyle = (mov) => {
    const raw = `${mov?.movement_type || ''} ${mov?.type_label || ''}`.toLowerCase();
    if (raw.includes('entrega') && raw.includes('cliente')) {
        return {
            icon: CheckCircle2,
            iconClass: 'bg-[#10B981] text-white shadow-sm',
            qtyClass: 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]',
        };
    }
    if (raw.includes('incid') || raw.includes('dañ') || raw.includes('baja') || raw.includes('sin localizar')) {
        return {
            icon: AlertTriangle,
            iconClass: 'bg-[#C91F47] text-white shadow-sm',
            qtyClass: 'bg-[#FFF1F3] text-[#9F1239] border-[#F0BAC7]',
        };
    }
    if (raw.includes('recepci') || raw.includes('descarga') || raw.includes('recolec')) {
        return {
            icon: Inbox,
            iconClass: 'bg-[#0891B2] text-white shadow-sm',
            qtyClass: 'bg-[#E6F7FA] text-[#0E7490] border-[#A5F3FC]',
        };
    }
    if (raw.includes('lavad') || raw.includes('llenad')) {
        return {
            icon: Droplets,
            iconClass: 'bg-[#2B95E0] text-white shadow-sm',
            qtyClass: 'bg-[#EBF4FC] text-[#0369A1] border-[#BAE6FD]',
        };
    }
    if (raw.includes('subida') || raw.includes('carga') || raw.includes('cami')) {
        return {
            icon: Truck,
            iconClass: 'bg-[#0C2D48] text-white shadow-sm',
            qtyClass: 'bg-[#EBF4FC] text-[#0C2D48] border-[#BFD6EC]',
        };
    }
    return {
        icon: Activity,
        iconClass: 'bg-[#475569] text-white shadow-sm',
        qtyClass: 'bg-[#F1F5F9] text-[#334155] border-[#CBD5E1]',
    };
};
</script>

<template>
    <Head title="Panel de Planta - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="planta-page bg-[#EBF3FA] min-h-full pb-28 md:pb-12">
            <!-- 1. ENCABEZADO SÓLIDO MARINO PROFUNDO CON ACCESOS RÁPIDOS -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0C2D48] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(12,45,72,0.45)]">
                <div class="relative z-10 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="space-y-1 min-w-0">
                            <div class="flex items-center flex-wrap gap-x-2 gap-y-1 text-[11px] sm:text-xs text-[#93CCF5]">
                                <span
                                    class="inline-flex items-center gap-1.5 font-semibold"
                                    :class="meta.is_store_open ? 'text-[#6EE7B7]' : 'text-[#FCD34D]'"
                                >
                                    <span
                                        class="h-2 w-2 rounded-full shrink-0"
                                        :class="meta.is_store_open ? 'bg-[#10B981]' : 'bg-[#F59E0B]'"
                                    ></span>
                                    <span>{{ meta.is_store_open ? 'Planta en horario' : 'Fuera de horario' }}</span>
                                </span>
                                <span class="text-white/25">·</span>
                                <span class="tabular-nums">{{ meta.schedule_hours }}</span>
                                <span class="text-white/25 hidden sm:inline">·</span>
                                <span class="hidden sm:inline">{{ meta.date_label }}</span>
                            </div>

                            <p class="text-xs font-medium text-[#7CC4F8] pt-0.5">
                                {{ timeGreeting }},
                            </p>
                            <h1 class="planta-display text-[22px] sm:text-[28px] font-bold tracking-[-0.02em] text-white leading-tight break-words">
                                {{ $page.props.auth?.user?.name }}
                            </h1>
                        </div>

                        <!-- Accesos rápidos en píldora (móvil + escritorio) -->
                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            <Link
                                :href="route('planta.quick-refill.index')"
                                class="planta-display flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-5 h-11 rounded-full text-xs sm:text-sm font-bold bg-[#0891B2] hover:bg-[#0E7490] text-white shadow-sm transition"
                            >
                                <Zap class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span>Llenado rápido</span>
                                <ArrowRight class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            </Link>
                            <Link
                                :href="route('planta.fijos.index')"
                                class="inline-flex items-center justify-center gap-1.5 px-4 h-11 rounded-full text-xs font-bold bg-white/15 hover:bg-white/25 text-white transition"
                            >
                                <Tag class="w-3.5 h-3.5 text-[#7CC4F8]" aria-hidden="true" />
                                <span>Fijos</span>
                            </Link>
                            <Link
                                :href="route('planta.cambios.index')"
                                class="hidden md:inline-flex items-center justify-center gap-1.5 px-4 h-11 rounded-full text-xs font-bold bg-white/15 hover:bg-white/25 text-white transition"
                            >
                                <RefreshCw class="w-3.5 h-3.5 text-[#7CC4F8]" aria-hidden="true" />
                                <span>Cambios</span>
                            </Link>
                            <Link
                                :href="route('planta.inventory.index')"
                                class="hidden md:inline-flex items-center justify-center gap-1.5 px-4 h-11 rounded-full text-xs font-bold bg-white/15 hover:bg-white/25 text-white transition"
                            >
                                <Boxes class="w-3.5 h-3.5 text-[#7CC4F8]" aria-hidden="true" />
                                <span>Existencias</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </header>

            <div class="mx-auto w-full max-w-7xl px-3.5 sm:px-6 lg:px-8 pt-5 space-y-5">

                <!-- 2. RESUMEN COMPACTO SIN REPETICIONES (MOSTRADOR | INCIDENCIAS) -->
                <section aria-label="Indicadores de Planta" class="grid grid-cols-2 gap-3 sm:gap-4">
                    <!-- KPI 1: Mostrador Hoy -->
                    <Link
                        :href="route('planta.quick-refill.index')"
                        class="group relative overflow-hidden rounded-[22px] border border-[#D4E4F4] bg-white p-4 sm:p-5 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] hover:border-[#0891B2] transition flex flex-col justify-between"
                    >
                        <div aria-hidden="true" class="pointer-events-none absolute -right-6 -top-6 w-20 h-20 rounded-full bg-[#E6F7FA]"></div>
                        <div class="relative z-10 flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Mostrador hoy</p>
                                <p class="planta-display mt-1.5 text-2xl font-bold text-[#0C2D48] tabular-nums leading-none">
                                    {{ formatNumber(quickRefill.bottles_today) }}
                                    <span class="text-xs font-semibold text-[#64748B]">bot.</span>
                                </p>
                            </div>
                            <div class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <Store class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div class="relative z-10 mt-3.5 pt-2.5 border-t border-[#EBF3FA] flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs">
                            <span class="font-bold text-[#10B981] tabular-nums">{{ formatCurrency(quickRefill.amount_today) }}</span>
                            <span class="text-[#64748B] tabular-nums">{{ quickRefill.services_today }} serv.</span>
                        </div>
                    </Link>

                    <!-- KPI 2: Incidencias y Alertas -->
                    <Link
                        :href="route('planta.incidents.index')"
                        class="group relative overflow-hidden rounded-[22px] p-4 sm:p-5 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] transition flex flex-col justify-between"
                        :class="alerts.pending_incidents > 0
                            ? 'bg-[#C91F47] text-white'
                            : 'bg-white border border-[#D4E4F4] text-[#0C2D48] hover:border-[#10B981]'"
                    >
                        <div
                            v-if="alerts.pending_incidents <= 0"
                            aria-hidden="true"
                            class="pointer-events-none absolute -right-6 -top-6 w-20 h-20 rounded-full bg-[#ECFDF5]"
                        ></div>
                        <div class="relative z-10 flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider" :class="alerts.pending_incidents > 0 ? 'text-white/85' : 'text-[#64748B]'">
                                    Incidencias
                                </p>
                                <p class="planta-display mt-1.5 text-2xl font-bold tabular-nums leading-none" :class="alerts.pending_incidents > 0 ? 'text-white' : 'text-[#0C2D48]'">
                                    {{ formatNumber(alerts.pending_incidents) }}
                                </p>
                            </div>
                            <div
                                class="h-9 w-9 sm:h-10 sm:w-10 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
                                :class="alerts.pending_incidents > 0 ? 'bg-white/20 text-white' : 'bg-[#10B981] text-white'"
                            >
                                <AlertTriangle v-if="alerts.pending_incidents > 0" class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                                <CheckCircle2 v-else class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                            </div>
                        </div>
                        <div
                            class="relative z-10 mt-3.5 pt-2.5 border-t flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs tabular-nums"
                            :class="alerts.pending_incidents > 0 ? 'border-white/20 text-white/95 font-semibold' : 'border-[#EBF3FA] text-[#64748B]'"
                        >
                            <span>No ubic.: <strong :class="alerts.pending_incidents > 0 ? 'text-white' : 'text-[#0C2D48]'">{{ exchange.plant_unlocated }}</strong></span>
                            <span>Dañados: <strong :class="alerts.pending_incidents > 0 ? 'text-white' : 'text-[#0C2D48]'">{{ exchange.plant_damaged_total }}</strong></span>
                        </div>
                    </Link>
                </section>

                <!-- 3. OPERACIÓN EN 2 COLUMNAS SIMÉTRICAS (FIJOS | CAMBIOS) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 items-stretch">
                    <!-- Ciclo de Botellones Fijos -->
                    <section class="rounded-[22px] border border-[#D4E4F4] bg-white p-4 sm:p-5 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div>
                                    <h2 class="planta-display text-base font-bold text-[#0C2D48]">Ciclo de Botellones Fijos</h2>
                                    <p class="text-xs text-[#64748B] mt-0.5">Estado actual por etapa en planta</p>
                                </div>
                                <Link
                                    :href="route('planta.fijos.index')"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-[#E6F7FA] text-[#0891B2] hover:bg-[#0891B2] hover:text-white transition shrink-0"
                                >
                                    <span>Abrir</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div class="grid grid-cols-3 gap-2.5">
                                <Link
                                    :href="route('planta.fijos.index', { tab: 'por-recibir' })"
                                    class="rounded-2xl p-3 sm:p-3.5 transition flex flex-col justify-between"
                                    :class="fixedPipeline.pending_reception_bottles > 0
                                        ? 'bg-[#0891B2] text-white shadow-sm'
                                        : 'bg-[#F4F9FD] border border-[#D4E4F4] text-[#0C2D48] hover:border-[#0891B2]'"
                                >
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wide" :class="fixedPipeline.pending_reception_bottles > 0 ? 'text-white/90' : 'text-[#0891B2]'">
                                            Recibir
                                        </span>
                                        <span
                                            class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0"
                                            :class="fixedPipeline.pending_reception_bottles > 0 ? 'bg-white/20 text-white' : 'bg-[#0891B2] text-white'"
                                        >
                                            <Inbox class="w-3.5 h-3.5" />
                                        </span>
                                    </div>
                                    <p class="planta-display mt-2.5 text-2xl font-bold tabular-nums leading-none">
                                        {{ fixedPipeline.pending_reception_bottles }}
                                    </p>
                                    <p class="text-[11px] mt-1 tabular-nums" :class="fixedPipeline.pending_reception_bottles > 0 ? 'text-white/80' : 'text-[#64748B]'">
                                        {{ fixedPipeline.pending_reception_orders }} ped.
                                    </p>
                                </Link>

                                <Link
                                    :href="route('planta.fijos.index', { tab: 'por-llenar' })"
                                    class="rounded-2xl p-3 sm:p-3.5 transition flex flex-col justify-between"
                                    :class="fixedPipeline.pending_fill_bottles > 0
                                        ? 'bg-[#2B95E0] text-white shadow-sm'
                                        : 'bg-[#F4F9FD] border border-[#D4E4F4] text-[#0C2D48] hover:border-[#2B95E0]'"
                                >
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wide" :class="fixedPipeline.pending_fill_bottles > 0 ? 'text-white/90' : 'text-[#2B95E0]'">
                                            Llenar
                                        </span>
                                        <span
                                            class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0"
                                            :class="fixedPipeline.pending_fill_bottles > 0 ? 'bg-white/20 text-white' : 'bg-[#2B95E0] text-white'"
                                        >
                                            <Droplets class="w-3.5 h-3.5" />
                                        </span>
                                    </div>
                                    <p class="planta-display mt-2.5 text-2xl font-bold tabular-nums leading-none">
                                        {{ fixedPipeline.pending_fill_bottles }}
                                    </p>
                                    <p class="text-[11px] mt-1 tabular-nums" :class="fixedPipeline.pending_fill_bottles > 0 ? 'text-white/80' : 'text-[#64748B]'">
                                        {{ fixedPipeline.pending_fill_orders }} ped.
                                    </p>
                                </Link>

                                <div
                                    class="rounded-2xl p-3 sm:p-3.5 flex flex-col justify-between"
                                    :class="fixedPipeline.ready_for_truck_bottles > 0
                                        ? 'bg-[#0C2D48] text-white shadow-sm'
                                        : 'bg-[#F4F9FD] border border-[#D4E4F4] text-[#0C2D48]'"
                                >
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wide" :class="fixedPipeline.ready_for_truck_bottles > 0 ? 'text-[#7CC4F8]' : 'text-[#047857]'">
                                            Listos
                                        </span>
                                        <span
                                            class="w-6 h-6 rounded-lg flex items-center justify-center shrink-0"
                                            :class="fixedPipeline.ready_for_truck_bottles > 0 ? 'bg-[#10B981] text-white' : 'bg-[#10B981] text-white'"
                                        >
                                            <CheckCircle2 class="w-3.5 h-3.5" />
                                        </span>
                                    </div>
                                    <p class="planta-display mt-2.5 text-2xl font-bold tabular-nums leading-none">
                                        {{ fixedPipeline.ready_for_truck_bottles }}
                                    </p>
                                    <p class="text-[11px] mt-1 tabular-nums" :class="fixedPipeline.ready_for_truck_bottles > 0 ? 'text-white/75' : 'text-[#64748B]'">
                                        {{ fixedPipeline.ready_for_truck_orders }} subir
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Circuito Cambios Planta vs Camión -->
                    <section class="rounded-[22px] border border-[#D4E4F4] bg-white p-4 sm:p-5 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div>
                                    <h2 class="planta-display text-base font-bold text-[#0C2D48]">Circuito de Cambios 20 L</h2>
                                    <p class="text-xs text-[#64748B] mt-0.5">Planta vs camión ({{ exchange.driver_name }})</p>
                                </div>
                                <Link
                                    :href="route('planta.cambios.index')"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-bold bg-[#EBF4FC] text-[#2B95E0] hover:bg-[#2B95E0] hover:text-white transition shrink-0"
                                >
                                    <span>Gestionar</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-3.5 space-y-2.5">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-xs font-bold text-[#0C2D48] flex items-center gap-1.5">
                                            <Package class="w-3.5 h-3.5 text-[#0891B2]" />
                                            Planta
                                        </span>
                                        <span class="text-[11px] font-bold text-[#0891B2] tabular-nums">{{ totalExchangeInPlant }} u.</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-1.5 text-center">
                                        <div class="rounded-xl bg-white border border-[#D4E4F4] py-2 px-1">
                                            <p class="text-[10px] font-semibold text-[#64748B]">Llenos</p>
                                            <p class="planta-display text-base font-bold text-[#10B981] tabular-nums">{{ exchange.plant_full_ready }}</p>
                                        </div>
                                        <div class="rounded-xl bg-white border border-[#D4E4F4] py-2 px-1">
                                            <p class="text-[10px] font-semibold text-[#64748B]">Vacíos</p>
                                            <p class="planta-display text-base font-bold text-[#0C2D48] tabular-nums">{{ exchange.plant_empty_available }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-3.5 space-y-2.5">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="text-xs font-bold text-[#0C2D48] flex items-center gap-1.5">
                                            <Truck class="w-3.5 h-3.5 text-[#2B95E0]" />
                                            Camión
                                        </span>
                                        <span class="text-[11px] font-bold text-[#2B95E0] tabular-nums">{{ totalExchangeInTruck }} u.</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-1.5 text-center">
                                        <div class="rounded-xl bg-white border border-[#D4E4F4] py-2 px-1">
                                            <p class="text-[10px] font-semibold text-[#64748B]">Llenos</p>
                                            <p class="planta-display text-base font-bold text-[#2B95E0] tabular-nums">{{ exchange.truck_full_available }}</p>
                                        </div>
                                        <div class="rounded-xl bg-white border border-[#D4E4F4] py-2 px-1">
                                            <p class="text-[10px] font-semibold text-[#64748B]">Vacíos</p>
                                            <p class="planta-display text-base font-bold text-[#D97706] tabular-nums">{{ exchange.truck_empty_collected }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-if="exchange.can_view_target && exchange.target_quantity > 0" class="mt-4 pt-3.5 border-t border-[#EBF3FA]">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-[#64748B]">Cobertura contra meta de flota</span>
                                <span class="font-bold text-[#0C2D48] tabular-nums">
                                    {{ exchange.active_total }} / {{ exchange.target_quantity }} ({{ exchangeCoveragePct }}%)
                                </span>
                            </div>
                            <div class="h-2.5 rounded-full bg-[#E6F1FA] overflow-hidden">
                                <div
                                    class="h-full rounded-full bg-[#0891B2] transition-all"
                                    :style="{ width: `${exchangeCoveragePct}%` }"
                                ></div>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- 4. ACTIVIDAD DEL DÍA EN 2 COLUMNAS (MOVIMIENTOS | MOSTRADOR) -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 items-start">
                    <!-- Movimientos recientes -->
                    <section class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] overflow-hidden">
                        <div class="px-4 sm:px-5 py-3.5 border-b border-[#EBF3FA] flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#0C2D48] text-white flex items-center justify-center shrink-0">
                                    <Activity class="w-4 h-4" />
                                </div>
                                <h2 class="planta-display text-base font-bold text-[#0C2D48]">Movimientos recientes</h2>
                            </div>
                            <Link
                                :href="route('planta.history.index')"
                                class="text-xs font-bold text-[#0891B2] hover:text-[#0C2D48] transition-colors shrink-0"
                            >
                                Ver historial
                            </Link>
                        </div>

                        <div v-if="recentMovements.length === 0" class="py-8 px-4 text-center text-xs text-[#64748B] bg-[#F4F9FD]">
                            Aún no hay movimientos de custodia registrados.
                        </div>

                        <div v-else class="p-3.5 space-y-2.5 bg-[#F4F9FD]">
                            <div
                                v-for="mov in recentMovements"
                                :key="mov.id"
                                class="p-3 rounded-2xl bg-white border border-[#D4E4F4] shadow-[0_2px_8px_rgba(12,45,72,0.04)] flex items-center justify-between gap-3"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div
                                        class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                                        :class="getMovementStyle(mov).iconClass"
                                    >
                                        <component :is="getMovementStyle(mov).icon" class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs sm:text-sm font-bold text-[#0C2D48] leading-snug break-words">
                                            {{ mov.type_label }}
                                        </p>
                                        <p class="text-[11px] text-[#64748B] truncate mt-0.5">
                                            {{ mov.bottle_type }} · {{ mov.actor_name }} · {{ mov.time_label }}
                                        </p>
                                    </div>
                                </div>
                                <span
                                    class="shrink-0 inline-flex items-center px-2.5 py-0.5 rounded-full border text-xs font-bold tabular-nums"
                                    :class="getMovementStyle(mov).qtyClass"
                                >
                                    {{ mov.quantity }} bot.
                                </span>
                            </div>
                        </div>
                    </section>

                    <!-- Llenados en mostrador hoy (compacto cuando está vacío) -->
                    <section class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] overflow-hidden">
                        <div class="px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3" :class="quickRefill.recent_refills.length > 0 ? 'border-b border-[#EBF3FA]' : ''">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <Droplets class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <h2 class="planta-display text-base font-bold text-[#0C2D48] leading-tight">Mostrador hoy</h2>
                                    <p class="text-[11px] text-[#64748B] truncate">
                                        {{ quickRefill.recent_refills.length > 0 ? 'Últimos registros en planta' : 'Sin llenados registrados hoy' }}
                                    </p>
                                </div>
                            </div>
                            <Link
                                :href="route('planta.quick-refill.index')"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#0891B2] hover:bg-[#0E7490] text-white shadow-sm transition shrink-0"
                            >
                                + Registrar
                            </Link>
                        </div>

                        <div v-if="quickRefill.recent_refills.length > 0" class="p-3.5 space-y-2 bg-[#F4F9FD]">
                            <div
                                v-for="item in quickRefill.recent_refills"
                                :key="item.id"
                                class="p-3 rounded-2xl bg-white border border-[#D4E4F4] flex items-center justify-between gap-3"
                            >
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-bold text-[#0C2D48] tabular-nums">
                                        {{ item.quantity }} {{ item.quantity === 1 ? 'botellón' : 'botellones' }}
                                    </p>
                                    <p class="text-[11px] text-[#64748B] truncate mt-0.5">
                                        {{ item.time }} · {{ item.operator_name }}
                                        <span v-if="item.notes"> · {{ item.notes }}</span>
                                    </p>
                                </div>
                                <span class="planta-display shrink-0 text-sm font-bold text-[#10B981] tabular-nums">
                                    {{ formatCurrency(item.total_amount) }}
                                </span>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.planta-page {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.planta-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
</style>
