<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import InputError from '@/Components/InputError.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowUpRight,
    Ban,
    MapPin,
    Phone,
    RefreshCw,
    ShieldAlert,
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

// Modal de Cancelación
const showCancelModal = ref(false);
const cancelForm = useForm({
    reason: '',
});

useAutoRefreshOnFocus(['order', 'last_updated_at'], {
    shouldSkip: () => isReloading.value || showCancelModal.value || cancelForm.processing,
});

const openCancelModal = () => {
    cancelForm.clearErrors();
    cancelForm.reason = '';
    showCancelModal.value = true;
};

const closeCancelModal = () => {
    if (cancelForm.processing) return;
    showCancelModal.value = false;
};

const submitCancellation = () => {
    cancelForm.post(route('admin.orders.cancel', props.order.id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
        },
    });
};

const getStageBadgeClass = (stageKey) => {
    switch (stageKey) {
        case 'entregado':
            return 'bg-[#E8F5EE] text-[#26845B] border-[#BBE4CE]';
        case 'en_reparticion':
        case 'asignado_a_ruta':
            return 'bg-[#EEEAF7] text-[#1E1545] border-[#D8CEEE]';
        case 'llevando_a_planta':
        case 'lavando':
        case 'listo_para_entregar':
        case 'confirmed':
        case 'confirmado':
            return 'bg-[#EAF4FB] text-[#0071BA] border-[#C8E3F6]';
        case 'cancelled':
        case 'cancelado':
            return 'bg-[#FDECF3] text-[#B91C3C] border-[#F6C8DB]';
        case 'pending':
        case 'pendiente':
        default:
            return 'bg-[#FEF6E7] text-[#B87A14] border-[#F5DFB5]';
    }
};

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
                        class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold border"
                        :class="getStageBadgeClass(order.operational_progress?.overall_stage_key || order.status)"
                    >
                        {{ order.operational_progress?.overall_stage_label || order.status_label }}
                    </span>

                    <span
                        v-if="order.has_collected_fixed_custody"
                        class="inline-flex items-center gap-1 px-2 sm:px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FEF6E7] text-[#B87A14] border border-[#F5DFB5]"
                    >
                        <ShieldAlert class="w-3 h-3" />
                        <span>Fijos en custodia</span>
                    </span>
                </template>

                <template #actions>
                    <button
                        v-if="order.can_cancel && (order.is_pending || order.is_confirmed) && !order.has_collected_fixed_custody"
                        type="button"
                        @click="openCancelModal"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-medium text-[#B91C3C] bg-[#FDECF3] hover:bg-[#FADCE8] border border-[#F6C8DB] transition cursor-pointer"
                    >
                        <Ban class="w-3.5 h-3.5" />
                        <span>Cancelar</span>
                    </button>

                    <button
                        type="button"
                        @click="reloadData"
                        :disabled="isReloading"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-medium text-[#211B35] bg-white hover:bg-[#F5F4F8] border border-[#E7E4ED] transition cursor-pointer"
                        title="Actualizar información"
                    >
                        <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin text-[#0071BA]': isReloading }" />
                        <span>{{ isReloading ? 'Actualizando...' : 'Actualizar' }}</span>
                    </button>

                    <Link
                        :href="route('admin.orders.index')"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-medium text-[#777386] hover:text-[#211B35] bg-white hover:bg-[#F5F4F8] border border-[#E7E4ED] transition"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>Volver</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-6 sm:py-8">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- Avisos puntuales (solo cuando aplican) -->
                <div
                    v-if="order.has_collected_fixed_custody"
                    class="px-4 py-3.5 rounded-2xl bg-[#FEF6E7] border border-[#F5DFB5] text-[#8A460D] flex items-start gap-3 text-xs sm:text-sm"
                >
                    <ShieldAlert class="w-4 h-4 mt-0.5 shrink-0 text-[#B87A14]" />
                    <p class="leading-relaxed">
                        <strong class="font-semibold">Fijos bajo custodia activa:</strong> este pedido tiene botellones del cliente recolectados; no puede cancelarse de forma ordinaria hasta devolverlos o registrar incidencia.
                    </p>
                </div>

                <div
                    v-if="order.is_cancelled"
                    class="px-4 py-3.5 rounded-2xl bg-[#FDECF3] border border-[#F6C8DB] text-[#B91C3C] flex items-start gap-3 text-xs sm:text-sm"
                >
                    <Ban class="w-4 h-4 mt-0.5 shrink-0" />
                    <p class="leading-relaxed">
                        <strong class="font-semibold">Pedido cancelado</strong>
                        <span v-if="order.cancellation_reason"> · Motivo: "{{ order.cancellation_reason }}"</span>
                    </p>
                </div>

                <!-- Layout principal minimalista de 2 columnas -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    <!-- COLUMNA IZQUIERDA (7 cols): Pedido, Domicilio y Seguimiento -->
                    <div class="lg:col-span-7 space-y-6">

                        <!-- 1. Resumen del Pedido y Envases -->
                        <section class="bg-white rounded-2xl border border-[#E7E4ED] overflow-hidden">
                            <div class="bg-[#F8F7FC] px-5 sm:px-6 py-3 border-b border-[#ECEAF3] flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-xs font-semibold uppercase tracking-wider text-[#211B35]">
                                    Detalle del pedido
                                </h2>
                                <span class="text-xs text-[#777386] tabular-nums">
                                    {{ order.created_at }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-5">
                                <!-- Cifras principales sin cajas repetitivas -->
                                <div class="grid grid-cols-3 gap-4 pb-5 border-b border-[#F1EFF6]">
                                    <div>
                                        <span class="text-[11px] font-medium uppercase tracking-wider text-[#777386] block">Total</span>
                                        <span class="mt-1 text-2xl font-bold text-[#211B35] tabular-nums block">{{ order.total_bottles }}</span>
                                        <span class="text-[11px] text-[#777386]">Botellones 20L</span>
                                    </div>
                                    <div>
                                        <span class="text-[11px] font-medium uppercase tracking-wider text-[#777386] block">Fijos</span>
                                        <span class="mt-1 text-2xl font-bold text-[#0071BA] tabular-nums block">{{ order.fixed_quantity }}</span>
                                        <span v-if="order.operational_progress?.fixed" class="text-[11px] text-[#777386]">
                                            Rec. {{ order.operational_progress.fixed.collected_quantity }} · Ent. {{ order.operational_progress.fixed.delivered_quantity }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-[11px] font-medium uppercase tracking-wider text-[#777386] block">Cambio</span>
                                        <span class="mt-1 text-2xl font-bold text-[#211B35] tabular-nums block">{{ order.exchange_quantity }}</span>
                                        <span v-if="order.operational_progress?.exchange" class="text-[11px] text-[#777386]">
                                            Ent. {{ order.operational_progress.exchange.delivered_quantity }}
                                        </span>
                                    </div>
                                </div>

                                <p v-if="order.operational_progress?.explanation" class="text-sm text-[#4B475C] leading-relaxed">
                                    {{ order.operational_progress.explanation }}
                                </p>

                                <div v-if="order.operational_progress?.fixed?.cancellation_reason" class="text-xs text-[#B91C3C]">
                                    Motivo cancelación (Fijos): {{ order.operational_progress.fixed.cancellation_reason }}
                                </div>
                                <div v-if="order.operational_progress?.exchange?.cancellation_reason" class="text-xs text-[#B91C3C]">
                                    Motivo cancelación (Cambio): {{ order.operational_progress.exchange.cancellation_reason }}
                                </div>

                                <div v-if="order.notes" class="pt-4 border-t border-[#F1EFF6]">
                                    <span class="text-[11px] font-medium uppercase tracking-wider text-[#777386] block mb-1">Observaciones</span>
                                    <p class="text-sm text-[#211B35]">{{ order.notes }}</p>
                                </div>
                            </div>
                        </section>

                        <!-- 2. Domicilio de Entrega y Paradas (solo si hay paradas) -->
                        <section class="bg-white rounded-2xl border border-[#E7E4ED] overflow-hidden">
                            <div class="bg-[#F8F7FC] px-5 sm:px-6 py-3 border-b border-[#ECEAF3] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 text-[#211B35]">
                                    <MapPin class="w-3.5 h-3.5 text-[#0071BA]" />
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Entrega y domicilio</h2>
                                </div>
                                <span
                                    v-if="order.address?.zone_label"
                                    class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-[#EAF4FB] text-[#0071BA] border border-[#C8E3F6]"
                                >
                                    Zona {{ order.address.zone_label }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <div>
                                    <p class="text-sm font-semibold text-[#211B35]">
                                        {{ order.address?.full_address || 'Sin dirección registrada' }}
                                    </p>
                                    <p v-if="order.address?.reference" class="mt-1 text-xs text-[#777386]">
                                        Referencia: {{ order.address.reference }}
                                    </p>
                                    <p v-if="order.address?.between_streets" class="mt-0.5 text-xs text-[#777386]">
                                        Entre calles: {{ order.address.between_streets }}
                                    </p>
                                    <p v-if="hasDistinctRecipient || order.address?.recipient_phone" class="mt-2 text-xs text-[#4B475C]">
                                        <span v-if="hasDistinctRecipient">Recibe: {{ order.address.recipient_name }}</span>
                                        <span v-if="hasDistinctRecipient && order.address?.recipient_phone"> · </span>
                                        <span v-if="order.address?.recipient_phone">Tel: {{ order.address.recipient_phone }}</span>
                                    </p>
                                </div>

                                <!-- Paradas de ruta (solo cuando existen) -->
                                <div v-if="order.route_stops?.length > 0" class="pt-4 border-t border-[#F1EFF6]">
                                    <h3 class="text-[11px] font-medium uppercase tracking-wider text-[#777386] mb-2.5">
                                        Visitas de reparto
                                    </h3>
                                    <div class="divide-y divide-[#F5F4F8] text-xs">
                                        <div
                                            v-for="stop in order.route_stops"
                                            :key="stop.id"
                                            class="py-2 first:pt-0 last:pb-0 flex flex-wrap items-center justify-between gap-2"
                                        >
                                            <div>
                                                <span class="font-mono font-semibold text-[#211B35]">{{ stop.route_folio || 'Ruta' }}</span>
                                                <span class="text-[#777386] ml-2">Parada #{{ stop.stop_number }} · {{ stop.driver_name }}</span>
                                                <span v-if="stop.failure_reason" class="block text-[#B91C3C] mt-0.5">{{ stop.failure_reason }}</span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span class="text-[#777386] font-mono">{{ stop.completed_at || '' }}</span>
                                                <span
                                                    class="px-2 py-0.5 rounded-full text-[11px] font-semibold border"
                                                    :class="stop.status === 'completed'
                                                        ? 'bg-[#E8F5EE] text-[#26845B] border-[#BBE4CE]'
                                                        : stop.status === 'failed'
                                                            ? 'bg-[#FDECF3] text-[#B91C3C] border-[#F6C8DB]'
                                                            : 'bg-[#FEF6E7] text-[#B87A14] border-[#F5DFB5]'"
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
                        <section class="bg-white rounded-2xl border border-[#E7E4ED] overflow-hidden">
                            <div class="bg-[#F8F7FC] px-5 sm:px-6 border-b border-[#ECEAF3] flex items-center justify-between gap-4">
                                <div class="flex items-center gap-5">
                                    <button
                                        type="button"
                                        @click="activityTab = 'history'"
                                        class="py-3 text-xs font-semibold uppercase tracking-wider border-b-2 transition cursor-pointer"
                                        :class="activityTab === 'history'
                                            ? 'border-[#1E1545] text-[#1E1545]'
                                            : 'border-transparent text-[#777386] hover:text-[#211B35]'"
                                    >
                                        Historial ({{ order.history?.length || 0 }})
                                    </button>
                                    <button
                                        type="button"
                                        @click="activityTab = 'movements'"
                                        class="py-3 text-xs font-semibold uppercase tracking-wider border-b-2 transition cursor-pointer"
                                        :class="activityTab === 'movements'
                                            ? 'border-[#1E1545] text-[#1E1545]'
                                            : 'border-transparent text-[#777386] hover:text-[#211B35]'"
                                    >
                                        Movimientos ({{ order.custody_movements?.length || 0 }})
                                    </button>
                                </div>
                            </div>

                            <!-- Pestaña Historial -->
                            <div v-if="activityTab === 'history'" class="p-5 sm:p-6">
                                <div v-if="order.history && order.history.length > 0" class="divide-y divide-[#F5F4F8]">
                                    <div
                                        v-for="(hist, idx) in order.history"
                                        :key="hist.id || idx"
                                        class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-start justify-between gap-1.5"
                                    >
                                        <div class="space-y-0.5">
                                            <div class="text-sm font-semibold text-[#211B35]">
                                                {{ hist.new_status_label }}
                                                <span v-if="hist.reason" class="font-normal text-xs text-[#777386]">
                                                    — {{ hist.reason }}
                                                </span>
                                            </div>
                                            <div class="text-xs text-[#777386]">
                                                {{ hist.user_name }} · {{ hist.user_role }}
                                            </div>
                                        </div>
                                        <span class="text-xs text-[#777386] font-mono tabular-nums shrink-0">
                                            {{ hist.created_at }}
                                        </span>
                                    </div>
                                </div>
                                <p v-else class="text-xs text-[#9B96AA]">Sin registros de cambio de estado.</p>
                            </div>

                            <!-- Pestaña Movimientos de Envases -->
                            <div v-else class="p-5 sm:p-6">
                                <div v-if="order.custody_movements?.length > 0" class="overflow-x-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead class="text-[11px] uppercase text-[#777386] border-b border-[#ECEAF3]">
                                            <tr>
                                                <th class="pb-2 pr-3 font-medium">Fecha</th>
                                                <th class="pb-2 pr-3 font-medium">Movimiento</th>
                                                <th class="pb-2 pr-3 font-medium">Trayecto</th>
                                                <th class="pb-2 pr-3 text-center font-medium">Cant.</th>
                                                <th class="pb-2 font-medium">Responsable</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#F5F4F8]">
                                            <tr v-for="m in order.custody_movements" :key="m.id">
                                                <td class="py-2.5 pr-3 font-mono text-[#777386] whitespace-nowrap">{{ m.created_at }}</td>
                                                <td class="py-2.5 pr-3 font-medium text-[#211B35]">
                                                    {{ movementLabel(m.movement_type) }}
                                                    <span class="block text-[11px] text-[#777386] font-normal">
                                                        {{ bottleTypeLabel(m.bottle_type) }} · {{ conditionLabel(m.bottle_condition) }}
                                                    </span>
                                                </td>
                                                <td class="py-2.5 pr-3 text-[#4B475C] whitespace-nowrap">
                                                    {{ locationLabel(m.origin) }} &rarr; {{ locationLabel(m.destination) }}
                                                </td>
                                                <td class="py-2.5 pr-3 text-center font-mono font-semibold text-[#211B35]">{{ m.quantity }}</td>
                                                <td class="py-2.5 text-[#4B475C]">
                                                    {{ m.user_name }}
                                                    <span v-if="m.confirmed_by_name && m.confirmed_by_name !== m.user_name" class="text-[#777386]">
                                                        ({{ m.confirmed_by_name }})
                                                    </span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <p v-else class="text-xs text-[#9B96AA]">Sin movimientos físicos registrados.</p>
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA DERECHA (5 cols): Cliente + Cobros -->
                    <div class="lg:col-span-5 space-y-6">

                        <!-- 4. Cliente Solicitante y Registro (unificado) -->
                        <section class="bg-white rounded-2xl border border-[#E7E4ED] overflow-hidden">
                            <div class="bg-[#F8F7FC] px-5 sm:px-6 py-3 border-b border-[#ECEAF3] flex items-center justify-between gap-2">
                                <h2 class="text-xs font-semibold uppercase tracking-wider text-[#211B35]">Cliente</h2>
                                <Link
                                    v-if="order.customer"
                                    :href="route('admin.customers.show', order.customer.id)"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-[#0071BA] hover:text-[#0F4C81] transition"
                                >
                                    <span>Ver ficha</span>
                                    <ArrowUpRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div v-if="order.customer" class="p-5 sm:p-6 space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="text-base font-semibold text-[#211B35]">{{ order.customer.name }}</p>
                                        <p v-if="order.customer.nickname" class="text-xs text-[#0071BA] font-medium mt-0.5">
                                            "{{ order.customer.nickname }}"
                                        </p>
                                    </div>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                        :class="order.customer.has_account
                                            ? 'bg-[#EAF4FB] text-[#0071BA] border-[#C8E3F6]'
                                            : 'bg-[#F5F4F8] text-[#777386] border-[#E7E4ED]'"
                                    >
                                        {{ order.customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                    </span>
                                </div>

                                <div v-if="order.customer.phone" class="flex items-center gap-2 text-xs text-[#4B475C]">
                                    <Phone class="w-3.5 h-3.5 text-[#777386]" />
                                    <span>{{ order.customer.phone }}</span>
                                </div>

                                <div class="pt-3.5 border-t border-[#F1EFF6] flex items-center justify-between gap-2 text-xs">
                                    <span class="text-[#777386]">Registrado por</span>
                                    <span class="font-medium text-[#211B35]">
                                        {{ order.creator ? `${order.creator.name} (${order.creator.role})` : 'Cliente web' }}
                                    </span>
                                </div>
                            </div>
                        </section>

                        <!-- 5. Cobros y Pagos -->
                        <section class="bg-white rounded-2xl border border-[#E7E4ED] overflow-hidden">
                            <div class="bg-[#F8F7FC] px-5 sm:px-6 py-3 border-b border-[#ECEAF3] flex items-center justify-between gap-2">
                                <h2 class="text-xs font-semibold uppercase tracking-wider text-[#211B35]">Cobro y pagos</h2>
                                <span
                                    v-if="order.charges?.length > 0"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                    :class="chargesTotals.pending === 0
                                        ? 'bg-[#E8F5EE] text-[#26845B] border-[#BBE4CE]'
                                        : 'bg-[#FEF6E7] text-[#B87A14] border-[#F5DFB5]'"
                                >
                                    {{ chargesTotals.pending === 0 ? 'Liquidado' : 'Saldo pendiente' }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6">
                                <!-- Resumen financiero -->
                                <div v-if="order.charges?.length > 0" class="grid grid-cols-3 gap-3">
                                    <div>
                                        <span class="text-[11px] text-[#777386] block">Total</span>
                                        <span class="mt-0.5 text-lg font-bold text-[#211B35] tabular-nums block">
                                            ${{ chargesTotals.total.toFixed(2) }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-[11px] text-[#777386] block">Pagado</span>
                                        <span class="mt-0.5 text-lg font-bold text-[#26845B] tabular-nums block">
                                            ${{ chargesTotals.paid.toFixed(2) }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-[11px] text-[#777386] block">Pendiente</span>
                                        <span
                                            class="mt-0.5 text-lg font-bold tabular-nums block"
                                            :class="chargesTotals.pending > 0 ? 'text-[#B91C3C]' : 'text-[#777386]'"
                                        >
                                            ${{ chargesTotals.pending.toFixed(2) }}
                                        </span>
                                    </div>
                                </div>
                                <p v-else class="text-xs text-[#9B96AA]">Sin cargos generados aún.</p>
                            </div>
                        </section>

                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: CANCELAR PEDIDO (MOTIVO OBLIGATORIO) -->
        <transition
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showCancelModal"
                class="fixed inset-0 z-50 bg-[#1E1545]/50 backdrop-blur-[2px] flex items-center justify-center p-4"
                @click.self="closeCancelModal"
            >
                <div class="bg-white rounded-2xl max-w-md w-full p-6 border border-[#E7E4ED] shadow-xl space-y-5">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-xl bg-[#FDECF3] text-[#B91C3C] flex items-center justify-center shrink-0">
                            <Ban class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-semibold text-[#211B35]">
                                Cancelar Pedido {{ order.folio }}
                            </h3>
                            <p class="text-xs text-[#777386]">
                                Acción definitiva · Motivo obligatorio
                            </p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="cancel_reason" class="block text-xs font-semibold uppercase tracking-wider text-[#211B35]">
                                Motivo de cancelación <span class="text-[#D9266F]">*</span>
                            </label>
                            <span class="text-[11px] text-[#777386]">
                                {{ (cancelForm.reason || '').length }} / 500
                            </span>
                        </div>
                        <textarea
                            id="cancel_reason"
                            v-model="cancelForm.reason"
                            rows="3"
                            maxlength="500"
                            placeholder="Explica el motivo de cancelación (mínimo 3 caracteres)..."
                            class="w-full rounded-xl border-[#E7E4ED] text-xs sm:text-sm focus:border-[#B91C3C] focus:ring-[#B91C3C] transition"
                        ></textarea>
                        <InputError :message="cancelForm.errors.reason" class="mt-1" />
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="closeCancelModal"
                            :disabled="cancelForm.processing"
                            class="px-4 py-2 rounded-xl text-xs sm:text-sm font-medium text-[#777386] hover:text-[#211B35] bg-[#F5F4F8] hover:bg-[#EEEAF7] transition cursor-pointer"
                        >
                            Volver
                        </button>
                        <button
                            type="button"
                            @click="submitCancellation"
                            :disabled="cancelForm.processing || !cancelForm.reason || cancelForm.reason.trim().length < 3"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-white bg-[#B91C3C] hover:bg-[#991B3B] disabled:opacity-50 transition cursor-pointer"
                        >
                            <Ban class="w-3.5 h-3.5" />
                            <span>{{ cancelForm.processing ? 'Cancelando...' : 'Confirmar cancelación' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </transition>

    </AuthenticatedLayout>
</template>
