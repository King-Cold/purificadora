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
        iconClass: 'text-white',
    },
    {
        label: 'Pedido al paso',
        href: route('repartidor.direct-service.create'),
        icon: PlusCircle,
        primary: false,
        iconClass: 'text-[#5496F0]',
    },
    {
        label: 'Mi carga',
        href: route('repartidor.truck-load.index'),
        icon: Boxes,
        primary: false,
        iconClass: 'text-[#5496F0]',
    },
    {
        label: 'Clientes',
        href: route('repartidor.customers.index'),
        icon: Users,
        primary: false,
        iconClass: 'text-[#5496F0]',
    },
]);
</script>

<template>
    <Head title="Panel de Reparto - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="repartidor-page bg-[#F5F8FE] min-h-full pb-24 lg:pb-10">
            <!-- 1. ENCABEZADO SÓLIDO VERDE RUTA -->
            <header
                aria-label="Bienvenida Repartidor"
                class="relative -mt-px w-full overflow-hidden bg-[#141C5C] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(20,28,92,0.4)]"
            >
                <div class="relative z-10 mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7">
                    <div class="rep-anim-up flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex items-center flex-wrap gap-x-2.5 gap-y-1 text-xs text-[#5496F0]">
                                <span class="inline-flex items-center gap-1.5 font-semibold text-[#5496F0]">
                                    <span class="h-2 w-2 rounded-full bg-[#E1014C] shrink-0"></span>
                                    <span>En ruta</span>
                                </span>
                                <span class="text-white/30">·</span>
                                <span class="tabular-nums">{{ meta.schedule_hours }}</span>
                                <span class="text-white/30 hidden sm:inline">·</span>
                                <span class="hidden sm:inline">{{ formattedDate }}</span>
                            </div>

                            <div class="flex items-baseline flex-wrap gap-x-2.5">
                                <h1 class="rep-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight">
                                    {{ timeGreeting }}, {{ driver.name }}
                                </h1>
                                <span class="text-xs font-medium text-[#8CB9F7] sm:hidden">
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
                                class="rep-display inline-flex items-center gap-2 px-4 py-2.5 rounded-full text-xs font-semibold transition"
                                :class="link.primary
                                    ? 'bg-[#E1014C] hover:bg-[#C20041] text-white shadow-sm'
                                    : 'bg-white/15 hover:bg-white/25 text-white border border-white/20'"
                            >
                                <component :is="link.icon" class="w-3.5 h-3.5 shrink-0" :class="link.iconClass" :stroke-width="2.2" />
                                <span>{{ link.label }}</span>
                            </Link>
                        </div>
                    </div>
                </div>
            </header>

            <div class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8 pt-5 sm:pt-6 space-y-5">
                <!-- ALERTA DE TRANSFERENCIAS PENDIENTES (SOLO SI EXISTEN) -->
                <section
                    v-if="counters.transferencias_pendientes > 0"
                    class="rep-anim-up relative overflow-hidden rounded-[22px] border border-[#F7C5D5] bg-white shadow-[0_8px_24px_-16px_rgba(19,78,179,0.2)] p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                >
                    <Boxes
                        aria-hidden="true"
                        class="pointer-events-none select-none absolute -right-4 -bottom-4 w-24 h-24 -rotate-12 text-[#134EB3]/[0.08]"
                    />
                    <div class="relative z-10 flex items-center gap-3 min-w-0">
                        <div class="h-10 w-10 rounded-full bg-[#FDF0F4] text-[#134EB3] flex items-center justify-center shrink-0">
                            <CheckCircle2 class="w-5 h-5" />
                        </div>
                        <div class="min-w-0">
                            <p class="rep-display text-sm font-bold text-[#141C5C]">
                                {{ counters.transferencias_pendientes }} transferencia(s) pendiente(s) de confirmar
                            </p>
                            <p class="text-xs text-[#64748B] truncate mt-0.5">
                                Revisa las cargas enviadas desde Planta para reflejarlas en tu camión.
                            </p>
                        </div>
                    </div>
                    <Link
                        :href="route('repartidor.truck-load.index')"
                        class="rep-display relative z-10 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full text-xs font-semibold text-white bg-[#E1014C] hover:bg-[#C20041] transition shrink-0"
                    >
                        <span>Revisar ahora</span>
                        <ArrowRight class="w-3.5 h-3.5" />
                    </Link>
                </section>

                <!-- 2. KPI CARDS (LIMPIAS Y COHERENTES) -->
                <section aria-label="Indicadores de Reparto" class="rep-anim-up rep-delay-1 space-y-3">
                    <div class="flex items-center gap-2 px-0.5">
                        <span class="h-4 w-[3px] rounded-full bg-[#134EB3]" aria-hidden="true"></span>
                        <h2 class="rep-display text-[15px] sm:text-base font-bold text-[#141C5C]">
                            Resumen de tu jornada
                        </h2>
                    </div>

                    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                        <!-- KPI 1: Por recoger -->
                        <Link
                            :href="route('repartidor.reparto', { tab: 'por_recoger' })"
                            class="relative overflow-hidden group rounded-[22px] border border-[#D8E4F8] bg-white shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] p-4 sm:p-5 hover:border-[#134EB3]/50 transition"
                        >
                            <div aria-hidden="true" class="pointer-events-none absolute -right-7 -top-7 w-24 h-24 rounded-full bg-[#EAF1FC]"></div>
                            <div class="relative z-10 flex items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Por recoger</p>
                                    <p class="rep-display mt-1.5 text-2xl sm:text-[28px] font-bold text-[#141C5C] tabular-nums leading-none">
                                        {{ formatNumber(counters.por_recoger) }}
                                        <span class="text-xs font-semibold text-[#64748B]">ped.</span>
                                    </p>
                                </div>
                                <div class="h-10 w-10 rounded-full bg-[#EAF1FC] text-[#134EB3] flex items-center justify-center shrink-0">
                                    <ArrowDownToLine class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                                </div>
                            </div>
                            <div class="relative z-10 mt-3.5 pt-2.5 border-t border-[#EEF4FD] flex items-center justify-between gap-2 text-[11px] sm:text-xs">
                                <span class="text-[#64748B] truncate">Fijos en domicilio</span>
                                <span class="font-bold text-[#134EB3] shrink-0">Ver →</span>
                            </div>
                        </Link>

                        <!-- KPI 2: Por subir en planta -->
                        <Link
                            :href="route('repartidor.reparto', { tab: 'por_recoger_planta' })"
                            class="relative overflow-hidden group rounded-[22px] border border-[#D8E4F8] bg-white shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] p-4 sm:p-5 hover:border-[#134EB3]/50 transition"
                        >
                            <div aria-hidden="true" class="pointer-events-none absolute -right-7 -top-7 w-24 h-24 rounded-full bg-[#EAF1FC]"></div>
                            <div class="relative z-10 flex items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Por subir</p>
                                    <p class="rep-display mt-1.5 text-2xl sm:text-[28px] font-bold text-[#141C5C] tabular-nums leading-none">
                                        {{ formatNumber(counters.por_subir) }}
                                        <span class="text-xs font-semibold text-[#64748B]">ped.</span>
                                    </p>
                                </div>
                                <div class="h-10 w-10 rounded-full bg-[#EAF1FC] text-[#141C5C] flex items-center justify-center shrink-0">
                                    <ArrowUpFromLine class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                                </div>
                            </div>
                            <div class="relative z-10 mt-3.5 pt-2.5 border-t border-[#EEF4FD] flex items-center justify-between gap-2 text-[11px] sm:text-xs">
                                <span class="text-[#64748B] truncate">Listos en planta</span>
                                <span class="font-bold text-[#134EB3] shrink-0">Subir →</span>
                            </div>
                        </Link>

                        <!-- KPI 3: Por entregar (acento naranja) -->
                        <Link
                            :href="route('repartidor.reparto', { tab: 'por_entregar' })"
                            class="relative overflow-hidden group rounded-[22px] border border-[#D8E4F8] bg-white shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] p-4 sm:p-5 hover:border-[#E1014C]/50 transition"
                        >
                            <div aria-hidden="true" class="pointer-events-none absolute -right-7 -top-7 w-24 h-24 rounded-full bg-[#FDF0F4]"></div>
                            <div class="relative z-10 flex items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Por entregar</p>
                                    <p class="rep-display mt-1.5 text-2xl sm:text-[28px] font-bold text-[#141C5C] tabular-nums leading-none">
                                        {{ formatNumber(counters.por_entregar) }}
                                        <span class="text-xs font-semibold text-[#64748B]">ped.</span>
                                    </p>
                                </div>
                                <div class="h-10 w-10 rounded-full bg-[#FDF0F4] text-[#134EB3] flex items-center justify-center shrink-0">
                                    <PackageCheck class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                                </div>
                            </div>
                            <div class="relative z-10 mt-3.5 pt-2.5 border-t border-[#EEF4FD] flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs">
                                <span class="text-[#64748B]">Hoy: <strong class="text-[#134EB3] tabular-nums">{{ todaySummary.delivered_orders }}</strong></span>
                                <span class="font-bold text-[#134EB3] shrink-0">Entregar →</span>
                            </div>
                        </Link>

                        <!-- KPI 4: Cobrado hoy en ruta -->
                        <Link
                            :href="route('repartidor.debt.index')"
                            class="relative overflow-hidden group rounded-[22px] border border-[#D8E4F8] bg-white shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] p-4 sm:p-5 hover:border-[#134EB3]/50 transition"
                        >
                            <div aria-hidden="true" class="pointer-events-none absolute -right-7 -top-7 w-24 h-24 rounded-full bg-[#EAF1FC]"></div>
                            <div class="relative z-10 flex items-start justify-between gap-2.5">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B]">Cobrado hoy</p>
                                    <p class="rep-display mt-1.5 text-xl sm:text-2xl font-bold text-[#141C5C] tabular-nums truncate leading-tight">
                                        {{ formatCurrency(todaySummary.collected_amount) }}
                                    </p>
                                </div>
                                <div class="h-10 w-10 rounded-full bg-[#EAF1FC] text-[#134EB3] flex items-center justify-center shrink-0">
                                    <DollarSign class="w-4 h-4 sm:w-5 sm:h-5" :stroke-width="2" />
                                </div>
                            </div>
                            <div class="relative z-10 mt-3.5 pt-2.5 border-t border-[#EEF4FD] flex items-center justify-between flex-wrap gap-x-2 gap-y-0.5 text-[11px] sm:text-xs">
                                <span class="text-[#64748B]">Fiado: <strong class="text-[#C91F47] tabular-nums">{{ formatCurrency(todaySummary.pending_receivable_amount) }}</strong></span>
                                <span class="text-[#64748B] tabular-nums">{{ counters.cobrar_pendientes }} cli.</span>
                            </div>
                        </Link>
                    </div>
                </section>

                <!-- 3. OPERACIÓN EN 2 COLUMNAS SIMÉTRICAS (MI CARGA | PEDIDOS Y ZONAS) -->
                <div class="rep-anim-up rep-delay-2 grid grid-cols-1 lg:grid-cols-2 gap-5 items-stretch">
                    <!-- Columna izquierda: Inventario a bordo del camión -->
                    <section class="rounded-[22px] border border-[#D8E4F8] bg-white shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] p-5 flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="h-9 w-9 rounded-full bg-[#EAF1FC] text-[#134EB3] flex items-center justify-center shrink-0">
                                        <Boxes class="w-4 h-4" />
                                    </div>
                                    <div class="min-w-0">
                                        <h2 class="rep-display text-[15px] sm:text-base font-bold text-[#141C5C]">Inventario a bordo</h2>
                                        <p class="text-xs text-[#64748B]">Cambios y fijos en tu unidad</p>
                                    </div>
                                </div>
                                <Link
                                    :href="route('repartidor.truck-load.index')"
                                    class="rep-display inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-semibold text-[#134EB3] bg-[#EAF1FC] hover:bg-[#DCE7FA] transition shrink-0"
                                >
                                    <span>Mi carga</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="rounded-2xl border border-[#C5D8F5] bg-[#F5F8FE] p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#134EB3]">Llenos</span>
                                        <RefreshCw class="w-4 h-4 text-[#134EB3]" />
                                    </div>
                                    <p class="rep-display mt-2 text-2xl font-bold text-[#141C5C] tabular-nums">
                                        {{ truckInventory.exchange_full_available }}
                                    </p>
                                    <p class="text-xs text-[#64748B] mt-0.5">Cambios disponibles</p>
                                </div>

                                <div class="rounded-2xl border border-[#F7C5D5] bg-[#FEF6F9] p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#134EB3]">Vacíos</span>
                                        <RefreshCw class="w-4 h-4 text-[#134EB3]" />
                                    </div>
                                    <p class="rep-display mt-2 text-2xl font-bold text-[#141C5C] tabular-nums">
                                        {{ truckInventory.exchange_empty_collected }}
                                    </p>
                                    <p class="text-xs text-[#64748B] mt-0.5">Por bajar en planta</p>
                                </div>

                                <div class="rounded-2xl border border-[#D8E4F8] bg-[#F8FAFF] p-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[11px] font-bold uppercase tracking-wide text-[#141C5C]">Fijos</span>
                                        <Tag class="w-4 h-4 text-[#141C5C]" />
                                    </div>
                                    <p class="rep-display mt-2 text-2xl font-bold text-[#141C5C] tabular-nums">
                                        {{ truckInventory.total_fixed_in_truck }}
                                    </p>
                                    <p class="text-xs text-[#64748B] mt-0.5">
                                        {{ (truckInventory.fixed_custody || []).length }} clientes
                                    </p>
                                </div>
                            </div>

                            <!-- Desglose rápido de fijos en camión -->
                            <div v-if="(truckInventory.fixed_custody || []).length > 0" class="mt-4 pt-4 border-t border-[#EEF4FD]">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-[#64748B] mb-2.5">
                                    Fijos en custodia
                                </p>
                                <div class="divide-y divide-[#EEF4FD] rounded-2xl border border-[#D8E4F8] bg-[#F8FAFF]">
                                    <div
                                        v-for="fc in truckInventory.fixed_custody.slice(0, 5)"
                                        :key="fc.customer_id"
                                        class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs"
                                    >
                                        <span class="font-semibold text-[#141C5C] truncate">
                                            {{ fc.customer_nickname || fc.customer_name }}
                                        </span>
                                        <div class="flex items-center gap-1.5 shrink-0 tabular-nums">
                                            <span v-if="fc.full_to_deliver > 0" class="px-2.5 py-0.5 rounded-full bg-[#EAF1FC] text-[#134EB3] font-semibold">
                                                {{ fc.full_to_deliver }} llenos
                                            </span>
                                            <span v-if="fc.empty_collected > 0" class="px-2.5 py-0.5 rounded-full bg-[#FDF0F4] text-[#134EB3] font-semibold">
                                                {{ fc.empty_collected }} vacíos
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Columna derecha: Pedidos por atender y zonas + venta al paso -->
                    <section class="rounded-[22px] border border-[#D8E4F8] bg-white shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] p-5 flex flex-col justify-between gap-4">
                        <div class="space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-9 w-9 rounded-full bg-[#EAF1FC] text-[#134EB3] flex items-center justify-center shrink-0">
                                        <RouteIcon class="w-4 h-4" />
                                    </div>
                                    <h2 class="rep-display text-[15px] sm:text-base font-bold text-[#141C5C]">Pedidos y zonas</h2>
                                </div>
                                <Link
                                    :href="route('repartidor.reparto')"
                                    class="rep-display inline-flex items-center gap-1 px-3 py-1.5 rounded-full text-xs font-semibold text-white bg-[#134EB3] hover:bg-[#141C5C] transition shrink-0"
                                >
                                    <span>Abrir Reparto</span>
                                    <ArrowRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div v-if="totalOperationalPending === 0" class="py-7 text-center space-y-1.5 rounded-2xl bg-[#F5F8FE] border border-dashed border-[#C0D4F4] px-4">
                                <p class="rep-display text-sm font-bold text-[#141C5C]">No hay pedidos pendientes en este momento</p>
                                <p class="text-xs text-[#64748B]">
                                    Conforme lleguen pedidos aparecerán aquí y en Reparto.
                                </p>
                            </div>

                            <div v-else class="space-y-4">
                                <div class="grid grid-cols-3 gap-2.5 text-center">
                                    <Link
                                        :href="route('repartidor.reparto', { tab: 'por_recoger' })"
                                        class="rounded-2xl bg-[#F5F8FE] hover:bg-[#EAF1FC] border border-[#D8E4F8] p-3 transition flex flex-col items-center justify-center gap-1"
                                    >
                                        <ArrowDownToLine class="w-4 h-4 text-[#134EB3]" aria-hidden="true" />
                                        <p class="text-[11px] font-semibold text-[#134EB3]">Recoger</p>
                                        <p class="rep-display text-xl font-bold text-[#141C5C] tabular-nums leading-tight">{{ counters.por_recoger }}</p>
                                    </Link>
                                    <Link
                                        :href="route('repartidor.reparto', { tab: 'por_recoger_planta' })"
                                        class="rounded-2xl bg-[#F5F8FE] hover:bg-[#EAF1FC] border border-[#D8E4F8] p-3 transition flex flex-col items-center justify-center gap-1"
                                    >
                                        <ArrowUpFromLine class="w-4 h-4 text-[#141C5C]" aria-hidden="true" />
                                        <p class="text-[11px] font-semibold text-[#141C5C]">Subir</p>
                                        <p class="rep-display text-xl font-bold text-[#141C5C] tabular-nums leading-tight">{{ counters.por_subir }}</p>
                                    </Link>
                                    <Link
                                        :href="route('repartidor.reparto', { tab: 'por_entregar' })"
                                        class="rounded-2xl bg-[#FEF6F9] hover:bg-[#FBE2EA] border border-[#F7C5D5] p-3 transition flex flex-col items-center justify-center gap-1"
                                    >
                                        <PackageCheck class="w-4 h-4 text-[#134EB3]" aria-hidden="true" />
                                        <p class="text-[11px] font-semibold text-[#134EB3]">Entregar</p>
                                        <p class="rep-display text-xl font-bold text-[#141C5C] tabular-nums leading-tight">{{ counters.por_entregar }}</p>
                                    </Link>
                                </div>

                                <div v-if="(pendingByZone || []).length > 0" class="flex flex-wrap gap-2">
                                    <Link
                                        v-for="zone in pendingByZone"
                                        :key="zone.key"
                                        :href="route('repartidor.reparto', { zone: zone.key })"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#F5F8FE] hover:bg-[#EAF1FC] border border-[#D8E4F8] text-xs font-semibold text-[#141C5C] transition"
                                    >
                                        <MapPin class="w-3.5 h-3.5 text-[#134EB3]" />
                                        <span>{{ zone.label }}</span>
                                        <span class="text-[#64748B] tabular-nums">({{ zone.pending }})</span>
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- Acceso rápido a Pedido al paso (acento naranja en ruta) -->
                        <Link
                            :href="route('repartidor.direct-service.create')"
                            class="p-4 rounded-2xl bg-[#FEF6F9] hover:bg-[#FBE2EA] border border-[#F7C5D5] flex items-center justify-between gap-3 transition group"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-10 w-10 rounded-full bg-[#E1014C] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <PlusCircle class="w-5 h-5" />
                                </div>
                                <div class="min-w-0">
                                    <p class="rep-display text-sm font-bold text-[#141C5C] truncate">Pedido al paso</p>
                                    <p class="text-xs text-[#64748B] truncate">Registrar venta directa en ruta</p>
                                </div>
                            </div>
                            <span class="h-8 w-8 rounded-full bg-white text-[#134EB3] flex items-center justify-center shrink-0 shadow-sm">
                                <ArrowRight class="w-4 h-4 group-hover:translate-x-0.5 transition-transform" />
                            </span>
                        </Link>
                    </section>
                </div>
            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>

<style scoped>
.repartidor-page {
    font-family: 'Manrope', 'Inter', system-ui, -apple-system, sans-serif;
}

.rep-display {
    font-family: 'Outfit', 'Manrope', system-ui, -apple-system, sans-serif;
}

@keyframes repFadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.rep-anim-up {
    animation: repFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.rep-delay-1 {
    animation-delay: 0.06s;
}

.rep-delay-2 {
    animation-delay: 0.12s;
}

@media (prefers-reduced-motion: reduce) {
    .rep-anim-up {
        animation: none !important;
    }
}
</style>
