<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowUpRight,
    Ban,
    CheckCircle2,
    Clock,
    DollarSign,
    FileText,
    MapPin,
    Package,
    Phone,
    RefreshCw,
    ShieldAlert,
    Tag,
    User,
} from 'lucide-vue-next';

const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
    last_updated_at: {
        type: String,
        default: null,
    },
});

const isReloading = ref(false);
const activityTab = ref('history');

const reloadData = () => {
    isReloading.value = true;
    router.reload({
        preserveScroll: true,
        onFinish: () => {
            isReloading.value = false;
        },
    });
};

useAutoRefreshOnFocus(['order', 'last_updated_at'], {
    shouldSkip: () => isReloading.value,
});

const getStageBadgeClass = (stageKey) => {
    switch (stageKey) {
        case 'entregado':
            return 'bg-[#10B981] text-white';
        case 'en_reparticion':
        case 'asignado_a_ruta':
            return 'bg-[#4F46E5] text-white';
        case 'llevando_a_planta':
        case 'lavando':
        case 'listo_para_entregar':
        case 'confirmed':
        case 'confirmado':
            return 'bg-[#2B95E0] text-white';
        case 'cancelled':
        case 'cancelado':
            return 'bg-[#C91F47] text-white';
        case 'pending':
        case 'pendiente':
        default:
            return 'bg-[#D97706] text-white';
    }
};

const getTimelineDotClass = (statusKey) => {
    const k = String(statusKey || '').toLowerCase();
    if (k === 'delivered' || k === 'entregado') return 'bg-[#10B981] ring-[#E2EEF9]';
    if (k === 'cancelled' || k === 'cancelado') return 'bg-[#C91F47] ring-[#E2EEF9]';
    if (k === 'in_route' || k === 'en_ruta') return 'bg-[#4F46E5] ring-[#E2EEF9]';
    if (k === 'in_process' || k === 'confirmed') return 'bg-[#2B95E0] ring-[#E2EEF9]';
    return 'bg-[#D97706] ring-[#E2EEF9]';
};

const paidPercentage = computed(() => {
    if (chargesTotals.value.total <= 0) return 0;
    return Math.min(100, Math.round((chargesTotals.value.paid / chargesTotals.value.total) * 100));
});

const movementLabel = (type) => {
    const map = {
        collection_fixed_from_customer: 'Recolección de fijos del cliente',
        collection_exchange_empty: 'Recolección de vacíos',
        plant_reception_fixed: 'Recepción de fijos en planta',
        plant_prepared_fixed: 'Llenado listo en planta',
        truck_load_fixed: 'Carga de fijos a reparto',
        truck_load_exchange: 'Carga a reparto',
        truck_unload_exchange: 'Descarga a planta',
        delivery_refill_to_customer: 'Entrega al cliente',
        return_empty_fixed_to_customer: 'Devolución de vacíos al cliente',
        plant_initial_count: 'Conteo inicial en planta',
        plant_physical_recount: 'Revisión física en planta',
        plant_washing_started: 'Inicio de lavado en planta',
        plant_washing_finished: 'Fin de lavado en planta',
        exchange_new_entry: 'Ingreso de envases',
        exchange_write_off: 'Baja de envases',
        exchange_recovery: 'Recuperación de envases',
        exchange_target_updated: 'Actualización de envases',
        exchange_inconvenience_reported: 'Incidencia reportada',
        bottle_incident: 'Incidencia de envases',
    };
    return map[type] || String(type || '').replace(/_/g, ' ');
};

const locationLabel = (loc) => {
    const map = {
        customer: 'Cliente',
        truck: 'Reparto',
        plant: 'Planta',
        truck_load_process: 'Carga a reparto',
        delivery_route: 'Ruta de reparto',
    };
    return map[loc] || String(loc || '').replace(/_/g, ' ');
};

const conditionLabel = (cond) => {
    const map = {
        empty: 'Vacíos',
        full: 'Llenos',
        damaged: 'Dañados',
    };
    return map[cond] || cond;
};

const bottleTypeLabel = (type) => {
    if (String(type).toLowerCase().includes('fix') || String(type).toLowerCase() === 'fijo') return 'Fijo';
    if (String(type).toLowerCase().includes('exch') || String(type).toLowerCase() === 'cambio') return 'Cambio';
    return type;
};

const chargesTotals = computed(() => {
    const list = props.order.charges || [];
    const total = list.reduce((sum, c) => sum + Number(c.total_amount || 0), 0);
    const paid = list.reduce((sum, c) => sum + Number(c.paid_amount || 0), 0);
    const pending = Math.max(0, total - paid);
    return { total, paid, pending };
});

const hasDistinctRecipient = computed(() => {
    const recName = props.order.address?.recipient_name?.trim();
    const custName = props.order.customer?.name?.trim();
    return Boolean(recName && recName !== custName);
});
</script>

<template>
    <Head :title="`Pedido ${order.folio}`" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                :title="`Pedido ${order.folio}`"
                icon="fa-solid fa-file-invoice"
                accent="blue"
                compact-mobile
                stack-actions-on-mobile
                :mono-title="true"
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Pedidos', href: route('admin.orders.index') },
                    { label: order.folio },
                ]"
            >
                <template #badges>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold"
                        :class="getStageBadgeClass(order.operational_progress?.overall_stage_key || order.status)"
                    >
                        {{ order.operational_progress?.overall_stage_label || order.status_label }}
                    </span>

                    <span
                        v-if="order.has_collected_fixed_custody"
                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#D97706] text-white"
                    >
                        <ShieldAlert class="w-3 h-3" />
                        <span>Fijos en custodia</span>
                    </span>
                </template>

                <template #actions>
                    <button
                        type="button"
                        @click="reloadData"
                        :disabled="isReloading"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-full text-xs sm:text-sm font-bold text-[#0B1F3A] bg-white hover:bg-[#F4F9FD] border border-[#BFD6EC] transition cursor-pointer"
                        title="Actualizar información"
                    >
                        <RefreshCw class="w-3.5 h-3.5 text-[#2B95E0]" :class="{ 'animate-spin': isReloading }" />
                        <span>{{ isReloading ? 'Actualizando...' : 'Actualizar' }}</span>
                    </button>

                    <Link
                        :href="route('admin.orders.index')"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-full text-xs sm:text-sm font-bold text-[#0B1F3A] bg-white hover:bg-[#F4F9FD] border border-[#BFD6EC] transition"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>Volver</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-5 sm:py-7">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-5 font-sans antialiased text-[#0B1F3A]">

                <!-- Avisos puntuales (solo cuando aplican) -->
                <div
                    v-if="order.has_collected_fixed_custody"
                    class="px-4 py-3.5 rounded-[20px] bg-[#0B1F3A] text-white flex items-start gap-3 text-xs sm:text-sm shadow-sm"
                >
                    <span class="w-8 h-8 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0">
                        <ShieldAlert class="w-4 h-4" />
                    </span>
                    <p class="leading-relaxed text-white/90 pt-0.5">
                        <strong class="font-bold text-white">Fijos bajo custodia activa:</strong> este pedido tiene botellones del cliente recolectados; no puede cancelarse de forma ordinaria hasta devolverlos o registrar incidencia.
                    </p>
                </div>

                <div
                    v-if="order.is_cancelled"
                    class="px-4 py-3.5 rounded-[20px] bg-white border-2 border-[#C91F47] text-[#0B1F3A] flex items-start gap-3 text-xs sm:text-sm shadow-sm"
                >
                    <span class="w-8 h-8 rounded-xl bg-[#C91F47] text-white flex items-center justify-center shrink-0">
                        <Ban class="w-4 h-4" />
                    </span>
                    <p class="leading-relaxed pt-0.5">
                        <strong class="font-bold text-[#C91F47]">Pedido cancelado</strong>
                        <span v-if="order.cancellation_reason" class="text-[#3A5470]"> · Motivo: "{{ order.cancellation_reason }}"</span>
                    </p>
                </div>

                <!-- Layout principal de 2 columnas -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    <!-- COLUMNA IZQUIERDA (7 cols): Pedido, Domicilio y Seguimiento -->
                    <div class="lg:col-span-7 space-y-5">

                        <!-- 1. Resumen del Pedido y Envases -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <Package class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                                        Detalle del pedido
                                    </h2>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#F4F9FD] border border-[#D4E4F4] text-xs font-bold text-[#0B1F3A] tabular-nums">
                                    <Clock class="w-3.5 h-3.5 text-[#4F46E5]" aria-hidden="true" />
                                    <span>{{ order.created_at }}</span>
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <!-- 3 KPI cards de envases -->
                                <div class="grid grid-cols-3 gap-2.5 sm:gap-3.5">
                                    <div class="rounded-2xl bg-[#0B1F3A] text-white p-3.5 sm:p-4">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-white/75">Total</span>
                                            <Package class="w-3.5 h-3.5 text-[#7DD3FC] hidden sm:block" aria-hidden="true" />
                                        </div>
                                        <span class="mt-1.5 text-2xl sm:text-[28px] font-extrabold text-white tabular-nums leading-none block" style="font-family: 'Outfit', sans-serif;">
                                            {{ order.total_bottles }}
                                        </span>
                                        <span class="mt-1 text-[11px] font-medium text-white/70 block">Botellones 20L</span>
                                    </div>

                                    <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-3.5 sm:p-4">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span
                                                class="text-[11px] font-bold uppercase tracking-wider"
                                                :class="Number(order.fixed_quantity) > 0 ? 'text-[#2B95E0]' : 'text-[#5A7490]'"
                                            >
                                                Fijos
                                            </span>
                                            <Tag
                                                class="w-3.5 h-3.5 hidden sm:block"
                                                :class="Number(order.fixed_quantity) > 0 ? 'text-[#2B95E0]' : 'text-[#94A3B8]'"
                                                aria-hidden="true"
                                            />
                                        </div>
                                        <span
                                            class="mt-1.5 text-2xl sm:text-[28px] font-extrabold tabular-nums leading-none block"
                                            style="font-family: 'Outfit', sans-serif;"
                                            :class="Number(order.fixed_quantity) > 0 ? 'text-[#0B1F3A]' : 'text-[#5A7490]'"
                                        >
                                            {{ order.fixed_quantity }}
                                        </span>
                                        <span v-if="order.operational_progress?.fixed" class="mt-1 text-[11px] font-semibold text-[#3A5470] block truncate">
                                            Rec. {{ order.operational_progress.fixed.collected_quantity }} · Ent. {{ order.operational_progress.fixed.delivered_quantity }}
                                        </span>
                                        <span v-else class="mt-1 text-[11px] text-[#5A7490] block">Sin fijos</span>
                                    </div>

                                    <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-3.5 sm:p-4">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span
                                                class="text-[11px] font-bold uppercase tracking-wider"
                                                :class="Number(order.exchange_quantity) > 0 ? 'text-[#2B95E0]' : 'text-[#5A7490]'"
                                            >
                                                Cambio
                                            </span>
                                            <RefreshCw
                                                class="w-3.5 h-3.5 hidden sm:block"
                                                :class="Number(order.exchange_quantity) > 0 ? 'text-[#2B95E0]' : 'text-[#94A3B8]'"
                                                aria-hidden="true"
                                            />
                                        </div>
                                        <span
                                            class="mt-1.5 text-2xl sm:text-[28px] font-extrabold tabular-nums leading-none block"
                                            style="font-family: 'Outfit', sans-serif;"
                                            :class="Number(order.exchange_quantity) > 0 ? 'text-[#0B1F3A]' : 'text-[#5A7490]'"
                                        >
                                            {{ order.exchange_quantity }}
                                        </span>
                                        <span v-if="order.operational_progress?.exchange" class="mt-1 text-[11px] font-semibold text-[#3A5470] block">
                                            Ent. {{ order.operational_progress.exchange.delivered_quantity }}
                                        </span>
                                        <span v-else class="mt-1 text-[11px] text-[#5A7490] block">Sin cambios</span>
                                    </div>
                                </div>

                                <div
                                    v-if="order.operational_progress?.explanation"
                                    class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] px-4 py-3 flex items-start gap-3"
                                >
                                    <span
                                        class="w-7 h-7 rounded-lg text-white flex items-center justify-center shrink-0 mt-0.5"
                                        :class="order.is_cancelled
                                            ? 'bg-[#C91F47]'
                                            : (order.operational_progress?.overall_stage_key === 'entregado'
                                                ? 'bg-[#10B981]'
                                                : 'bg-[#2B95E0]')"
                                    >
                                        <CheckCircle2 class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <p class="text-xs sm:text-sm font-medium text-[#0B1F3A] leading-relaxed pt-0.5">
                                        {{ order.operational_progress.explanation }}
                                    </p>
                                </div>

                                <div v-if="order.operational_progress?.fixed?.cancellation_reason" class="text-xs font-bold text-[#C91F47] bg-white border-2 border-[#C91F47] rounded-xl px-3.5 py-2.5">
                                    Motivo cancelación (Fijos): {{ order.operational_progress.fixed.cancellation_reason }}
                                </div>
                                <div v-if="order.operational_progress?.exchange?.cancellation_reason" class="text-xs font-bold text-[#C91F47] bg-white border-2 border-[#C91F47] rounded-xl px-3.5 py-2.5">
                                    Motivo cancelación (Cambio): {{ order.operational_progress.exchange.cancellation_reason }}
                                </div>

                                <div v-if="order.notes" class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] px-4 py-3 flex items-start gap-3">
                                    <span class="w-7 h-7 rounded-lg bg-[#0B1F3A] text-white flex items-center justify-center shrink-0 mt-0.5">
                                        <FileText class="w-3.5 h-3.5" aria-hidden="true" />
                                    </span>
                                    <div>
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490] block">Observaciones</span>
                                        <p class="text-xs sm:text-sm text-[#0B1F3A] font-medium mt-0.5">{{ order.notes }}</p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 2. Domicilio de Entrega y Paradas (solo si hay paradas) -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <MapPin class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                                        Entrega y domicilio
                                    </h2>
                                </div>
                                <span
                                    v-if="order.address?.zone_label"
                                    class="text-[11px] font-bold px-3 py-1 rounded-full bg-[#2B95E0] text-white"
                                >
                                    Zona {{ order.address.zone_label }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-4 space-y-2">
                                    <p class="text-sm font-bold text-[#0B1F3A] leading-snug break-words">
                                        {{ order.address?.full_address || 'Sin dirección registrada' }}
                                    </p>
                                    <p v-if="order.address?.reference" class="text-xs text-[#3A5470]">
                                        <span class="font-bold text-[#0B1F3A]">Referencia:</span> {{ order.address.reference }}
                                    </p>
                                    <p v-if="order.address?.between_streets" class="text-xs text-[#3A5470]">
                                        <span class="font-bold text-[#0B1F3A]">Entre calles:</span> {{ order.address.between_streets }}
                                    </p>
                                    <div v-if="hasDistinctRecipient || order.address?.recipient_phone" class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#D4E4F4]">
                                        <span v-if="hasDistinctRecipient" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-[#BFD6EC] text-xs font-bold text-[#0B1F3A]">
                                            <User class="w-3.5 h-3.5 text-[#4F46E5]" aria-hidden="true" />
                                            <span>Recibe: {{ order.address.recipient_name }}</span>
                                        </span>
                                        <span v-if="order.address?.recipient_phone" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-[#BFD6EC] text-xs font-bold text-[#0B1F3A] tabular-nums">
                                            <Phone class="w-3.5 h-3.5 text-[#2B95E0]" aria-hidden="true" />
                                            <span>{{ order.address.recipient_phone }}</span>
                                        </span>
                                    </div>
                                </div>

                                <!-- Paradas de ruta (solo cuando existen) -->
                                <div v-if="order.route_stops?.length > 0" class="pt-1 space-y-2.5">
                                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">
                                        Visitas de reparto
                                    </h3>
                                    <div class="space-y-2 text-xs">
                                        <div
                                            v-for="stop in order.route_stops"
                                            :key="stop.id"
                                            class="p-3.5 rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] flex flex-wrap items-center justify-between gap-2"
                                        >
                                            <div>
                                                <span class="font-mono font-bold text-[#0B1F3A]">{{ stop.route_folio || 'Ruta' }}</span>
                                                <span class="text-[#5A7490] ml-2">Parada #{{ stop.stop_number }} · {{ stop.driver_name }}</span>
                                                <span v-if="stop.failure_reason" class="block text-[#C91F47] font-bold mt-0.5">{{ stop.failure_reason }}</span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span v-if="stop.completed_at" class="text-[#5A7490] font-mono tabular-nums">{{ stop.completed_at }}</span>
                                                <span
                                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold text-white"
                                                    :class="stop.status === 'completed'
                                                        ? 'bg-[#10B981]'
                                                        : stop.status === 'failed'
                                                            ? 'bg-[#C91F47]'
                                                            : 'bg-[#D97706]'"
                                                >
                                                    {{ stop.status_label }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 3. Seguimiento: Pestañas limpias (Historial | Movimientos) -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3.5 border-b border-[#E2EEF9] flex flex-wrap items-center justify-between gap-3">
                                <div class="inline-flex items-center gap-1 p-1 rounded-full bg-[#F4F9FD] border border-[#D4E4F4]">
                                    <button
                                        type="button"
                                        @click="activityTab = 'history'"
                                        class="px-4 py-1.5 rounded-full text-xs font-bold transition-colors cursor-pointer"
                                        :class="activityTab === 'history'
                                            ? 'bg-[#0B1F3A] text-white shadow-sm'
                                            : 'text-[#5A7490] hover:text-[#0B1F3A]'"
                                    >
                                        Historial ({{ order.history?.length || 0 }})
                                    </button>
                                    <button
                                        type="button"
                                        @click="activityTab = 'movements'"
                                        class="px-4 py-1.5 rounded-full text-xs font-bold transition-colors cursor-pointer"
                                        :class="activityTab === 'movements'
                                            ? 'bg-[#0B1F3A] text-white shadow-sm'
                                            : 'text-[#5A7490] hover:text-[#0B1F3A]'"
                                    >
                                        Movimientos ({{ order.custody_movements?.length || 0 }})
                                    </button>
                                </div>
                            </div>

                            <!-- Pestaña Historial como línea de tiempo -->
                            <div v-if="activityTab === 'history'" class="p-5 sm:p-6">
                                <div v-if="order.history && order.history.length > 0" class="relative pl-5 space-y-4 before:content-[''] before:absolute before:left-[5px] before:top-2 before:bottom-2 before:w-0.5 before:bg-[#D4E4F4]">
                                    <div
                                        v-for="(hist, idx) in order.history"
                                        :key="hist.id || idx"
                                        class="relative flex flex-col sm:flex-row sm:items-start justify-between gap-2"
                                    >
                                        <span
                                            class="absolute -left-5 top-1.5 w-3 h-3 rounded-full ring-4"
                                            :class="getTimelineDotClass(hist.new_status)"
                                        ></span>

                                        <div class="min-w-0 space-y-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span
                                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                                    :class="getStageBadgeClass(hist.new_status)"
                                                >
                                                    {{ hist.new_status_label }}
                                                </span>
                                                <span v-if="hist.reason" class="text-xs font-semibold text-[#0B1F3A]">
                                                    {{ hist.reason }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] font-medium text-[#5A7490]">
                                                {{ hist.user_name }} · {{ hist.user_role }}
                                            </p>
                                        </div>

                                        <span class="text-[11px] font-bold text-[#3A5470] bg-[#F4F9FD] border border-[#D4E4F4] px-2.5 py-0.5 rounded-full tabular-nums shrink-0 self-start">
                                            {{ hist.created_at }}
                                        </span>
                                    </div>
                                </div>
                                <p v-else class="text-xs text-[#5A7490]">Sin registros de cambio de estado.</p>
                            </div>

                            <!-- Pestaña Movimientos de Envases -->
                            <div v-else class="p-5 sm:p-6">
                                <div v-if="order.custody_movements?.length > 0" class="overflow-x-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead class="text-[11px] uppercase tracking-wider text-[#5A7490] border-b border-[#E2EEF9]">
                                            <tr>
                                                <th class="pb-2.5 pr-3 font-bold">Fecha</th>
                                                <th class="pb-2.5 pr-3 font-bold">Movimiento</th>
                                                <th class="pb-2.5 pr-3 font-bold">Trayecto</th>
                                                <th class="pb-2.5 pr-3 text-center font-bold">Cant.</th>
                                                <th class="pb-2.5 font-bold">Responsable</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#E2EEF9]">
                                            <tr v-for="m in order.custody_movements" :key="m.id" class="hover:bg-[#F4F9FD]">
                                                <td class="py-3 pr-3 font-mono text-[11px] text-[#5A7490] whitespace-nowrap">{{ m.created_at }}</td>
                                                <td class="py-3 pr-3 font-bold text-[#0B1F3A]">
                                                    {{ movementLabel(m.movement_type) }}
                                                    <span class="block text-[11px] text-[#5A7490] font-medium">
                                                        {{ bottleTypeLabel(m.bottle_type) }} · {{ conditionLabel(m.bottle_condition) }}
                                                    </span>
                                                </td>
                                                <td class="py-3 pr-3 whitespace-nowrap">
                                                    <span class="px-2.5 py-0.5 rounded-full bg-[#F4F9FD] border border-[#D4E4F4] text-[#0B1F3A] font-bold text-[11px]">
                                                        {{ locationLabel(m.origin) }} &rarr; {{ locationLabel(m.destination) }}
                                                    </span>
                                                </td>
                                                <td class="py-3 pr-3 text-center">
                                                    <span class="px-2.5 py-0.5 rounded-full bg-[#0B1F3A] text-white font-extrabold tabular-nums">
                                                        {{ m.quantity }}
                                                    </span>
                                                </td>
                                                <td class="py-3 text-[#3A5470] font-semibold">
                                                    {{ m.user_name }}
                                                    <span v-if="m.confirmed_by_name && m.confirmed_by_name !== m.user_name" class="text-[#5A7490]">
                                                        ({{ m.confirmed_by_name }})
                                                    </span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <p v-else class="text-xs text-[#5A7490]">Sin movimientos físicos registrados.</p>
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA DERECHA (5 cols): Cliente + Cobros -->
                    <div class="lg:col-span-5 space-y-5">

                        <!-- 4. Cliente Solicitante y Registro -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-[#0B1F3A] text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <User class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                                        Cliente
                                    </h2>
                                </div>
                                <Link
                                    v-if="order.customer"
                                    :href="route('admin.customers.show', order.customer.id)"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-xs font-bold text-white transition-colors shadow-sm"
                                >
                                    <span>Ver ficha</span>
                                    <ArrowUpRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div v-if="order.customer" class="p-5 sm:p-6 space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-base font-extrabold text-[#0B1F3A] break-words leading-snug">
                                            {{ order.customer.name }}
                                        </p>
                                        <span
                                            v-if="order.customer.nickname"
                                            class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-[#F4F9FD] border border-[#D4E4F4] text-[#0B1F3A] text-xs font-bold"
                                        >
                                            "{{ order.customer.nickname }}"
                                        </span>
                                    </div>

                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold text-white shrink-0"
                                        :class="order.customer.has_account ? 'bg-[#10B981]' : 'bg-[#0B1F3A]'"
                                    >
                                        {{ order.customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                    </span>
                                </div>

                                <div
                                    v-if="order.customer.phone"
                                    class="px-4 py-2.5 rounded-xl bg-[#F4F9FD] border border-[#D4E4F4] flex items-center justify-between gap-2 text-xs"
                                >
                                    <span class="text-[#5A7490] font-bold">Teléfono</span>
                                    <span class="inline-flex items-center gap-1.5 font-bold text-[#0B1F3A] tabular-nums">
                                        <Phone class="w-3.5 h-3.5 text-[#2B95E0]" />
                                        <span>{{ order.customer.phone }}</span>
                                    </span>
                                </div>

                                <div class="pt-3 border-t border-[#E2EEF9] flex items-center justify-between gap-2 text-xs">
                                    <span class="text-[#5A7490] font-semibold">Registrado por</span>
                                    <span class="px-3 py-1 rounded-full bg-[#F4F9FD] border border-[#D4E4F4] text-[#0B1F3A] font-bold">
                                        {{ order.creator ? `${order.creator.name} (${order.creator.role})` : 'Cliente web' }}
                                    </span>
                                </div>
                            </div>
                        </section>

                        <!-- 5. Cobros y Pagos -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <DollarSign class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                                        Cobro y pagos
                                    </h2>
                                </div>
                                <span
                                    v-if="order.charges?.length > 0"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold text-white"
                                    :class="chargesTotals.pending === 0 ? 'bg-[#10B981]' : 'bg-[#D97706]'"
                                >
                                    {{ chargesTotals.pending === 0 ? 'Liquidado' : 'Saldo pendiente' }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <template v-if="order.charges?.length > 0">
                                    <!-- 3 Cajas financieras -->
                                    <div class="grid grid-cols-3 gap-2.5">
                                        <div class="rounded-2xl bg-[#0B1F3A] text-white p-3.5">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wider text-white/75 block">Total</span>
                                            <span class="mt-1 text-base sm:text-lg font-extrabold text-white tabular-nums block" style="font-family: 'Outfit', sans-serif;">
                                                ${{ chargesTotals.total.toFixed(2) }}
                                            </span>
                                        </div>

                                        <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-3.5">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wider text-[#059669] block">Pagado</span>
                                            <span class="mt-1 text-base sm:text-lg font-extrabold text-[#059669] tabular-nums block" style="font-family: 'Outfit', sans-serif;">
                                                ${{ chargesTotals.paid.toFixed(2) }}
                                            </span>
                                        </div>

                                        <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-3.5">
                                            <span
                                                class="text-[10.5px] font-bold uppercase tracking-wider block"
                                                :class="chargesTotals.pending > 0 ? 'text-[#C91F47]' : 'text-[#5A7490]'"
                                            >
                                                Pendiente
                                            </span>
                                            <span
                                                class="mt-1 text-base sm:text-lg font-extrabold tabular-nums block"
                                                style="font-family: 'Outfit', sans-serif;"
                                                :class="chargesTotals.pending > 0 ? 'text-[#C91F47]' : 'text-[#5A7490]'"
                                            >
                                                ${{ chargesTotals.pending.toFixed(2) }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Barra de progreso de cobro -->
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between text-[11px] font-bold text-[#5A7490]">
                                            <span>Avance de cobro</span>
                                            <span class="tabular-nums text-[#0B1F3A]">{{ paidPercentage }}%</span>
                                        </div>
                                        <div class="h-2.5 w-full rounded-full bg-[#E2EEF9] overflow-hidden">
                                            <div
                                                class="h-full rounded-full transition-all duration-300"
                                                :class="chargesTotals.pending === 0 ? 'bg-[#10B981]' : 'bg-[#2B95E0]'"
                                                :style="{ width: `${paidPercentage}%` }"
                                            ></div>
                                        </div>
                                    </div>

                                    <!-- Historial de abonos/pagos recibidos -->
                                    <div v-if="order.payments?.length > 0" class="pt-3 border-t border-[#E2EEF9] space-y-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490] block">
                                            Pagos aplicados ({{ order.payments.length }})
                                        </span>
                                        <div class="space-y-2">
                                            <div
                                                v-for="p in order.payments"
                                                :key="p.id"
                                                class="px-3.5 py-2.5 rounded-xl bg-[#F4F9FD] border border-[#D4E4F4] flex items-center justify-between gap-2 text-xs"
                                            >
                                                <div class="min-w-0">
                                                    <p class="font-bold text-[#0B1F3A] break-words">
                                                        Recibió: {{ p.received_by }}
                                                    </p>
                                                    <p class="text-[11px] text-[#5A7490]">
                                                        {{ p.date }}
                                                        <template v-if="p.bottles_count"> · {{ p.bottles_count }} {{ p.bottles_count === 1 ? 'botellón' : 'botellones' }}</template>
                                                    </p>
                                                </div>
                                                <span class="px-2.5 py-0.5 rounded-full bg-[#10B981] text-white font-extrabold tabular-nums shrink-0">
                                                    +${{ Number(p.amount || 0).toFixed(2) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <p v-else class="text-xs text-[#5A7490]">Sin cargos generados aún.</p>
                            </div>
                        </section>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
