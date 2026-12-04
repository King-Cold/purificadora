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
            return 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]';
        case 'en_reparticion':
        case 'asignado_a_ruta':
            return 'bg-[#ECECFB] text-[#5F5DC4] border-[#DCD9F4]';
        case 'llevando_a_planta':
        case 'lavando':
        case 'listo_para_entregar':
        case 'confirmed':
        case 'confirmado':
            return 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC]';
        case 'cancelled':
        case 'cancelado':
            return 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]';
        case 'pending':
        case 'pendiente':
        default:
            return 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]';
    }
};

const getCustomerInitials = (customer) => {
    const raw = (customer?.nickname || customer?.name || 'CL').replace(/["']/g, '').trim();
    const parts = raw.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return (raw.slice(0, 2) || 'CL').toUpperCase();
};

const getTimelineDotClass = (statusKey) => {
    const k = String(statusKey || '').toLowerCase();
    if (k === 'delivered' || k === 'entregado') return 'bg-[#4BAF58] ring-[#EEF8EF]';
    if (k === 'cancelled' || k === 'cancelado') return 'bg-[#F45288] ring-[#FDECF2]';
    if (k === 'in_route' || k === 'en_ruta') return 'bg-[#5F5DC4] ring-[#ECECFB]';
    if (k === 'in_process' || k === 'confirmed') return 'bg-[#598FEF] ring-[#EEF4FE]';
    return 'bg-[#FA9B13] ring-[#FFEED1]';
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
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-[#C93266] bg-[#FDECF2] hover:bg-[#FADBE6] border border-[#F9C4D6] transition cursor-pointer"
                    >
                        <Ban class="w-3.5 h-3.5" />
                        <span>Cancelar</span>
                    </button>

                    <button
                        type="button"
                        @click="reloadData"
                        :disabled="isReloading"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-[#1E1545] bg-white hover:bg-[#F6F6FD] border border-[#E6E4F0] transition cursor-pointer"
                        title="Actualizar información"
                    >
                        <RefreshCw class="w-3.5 h-3.5 text-[#598FEF]" :class="{ 'animate-spin': isReloading }" />
                        <span>{{ isReloading ? 'Actualizando...' : 'Actualizar' }}</span>
                    </button>

                    <Link
                        :href="route('admin.orders.index')"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-[#5E5A70] hover:text-[#1E1545] bg-white hover:bg-[#F6F6FA] border border-[#E6E4F0] transition"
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

                <!-- Layout principal de 2 columnas con acentos de color -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">

                    <!-- COLUMNA IZQUIERDA (7 cols): Pedido, Domicilio y Seguimiento -->
                    <div class="lg:col-span-7 space-y-5">

                        <!-- 1. Resumen del Pedido y Envases -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-[#ECECFB] text-[#5F5DC4] flex items-center justify-center shrink-0">
                                        <Package class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        Detalle del pedido
                                    </h2>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F4F3F8] border border-[#E6E4F0] text-xs font-semibold text-[#5E5A70] tabular-nums">
                                    <Clock class="w-3.5 h-3.5 text-[#5F5DC4]" aria-hidden="true" />
                                    <span>{{ order.created_at }}</span>
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <!-- 3 KPI cards de envases -->
                                <div class="grid grid-cols-3 gap-2.5 sm:gap-3.5">
                                    <div class="rounded-xl bg-[#F6F6FD] border border-[#DCD9F4] p-3.5 sm:p-4">
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#5F5DC4]">Total</span>
                                            <Package class="w-3.5 h-3.5 text-[#5F5DC4] hidden sm:block" aria-hidden="true" />
                                        </div>
                                        <span class="mt-1.5 text-2xl sm:text-[28px] font-extrabold text-[#1E1545] tabular-nums leading-none block">
                                            {{ order.total_bottles }}
                                        </span>
                                        <span class="mt-1 text-[11px] font-medium text-[#6E6A80] block">Botellones 20L</span>
                                    </div>

                                    <div
                                        class="rounded-xl border p-3.5 sm:p-4"
                                        :class="Number(order.fixed_quantity) > 0
                                            ? 'bg-[#EEF4FE] border-[#C5DAFC]'
                                            : 'bg-[#F8F7FC] border-[#E6E4F0]'"
                                    >
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span
                                                class="text-[11px] font-bold uppercase tracking-wider"
                                                :class="Number(order.fixed_quantity) > 0 ? 'text-[#3B76DF]' : 'text-[#7A758E]'"
                                            >
                                                Fijos
                                            </span>
                                            <Tag
                                                class="w-3.5 h-3.5 hidden sm:block"
                                                :class="Number(order.fixed_quantity) > 0 ? 'text-[#598FEF]' : 'text-[#9A96AB]'"
                                                aria-hidden="true"
                                            />
                                        </div>
                                        <span
                                            class="mt-1.5 text-2xl sm:text-[28px] font-extrabold tabular-nums leading-none block"
                                            :class="Number(order.fixed_quantity) > 0 ? 'text-[#1E3F7A]' : 'text-[#7A758E]'"
                                        >
                                            {{ order.fixed_quantity }}
                                        </span>
                                        <span v-if="order.operational_progress?.fixed" class="mt-1 text-[11px] font-medium text-[#5B6F99] block truncate">
                                            Rec. {{ order.operational_progress.fixed.collected_quantity }} · Ent. {{ order.operational_progress.fixed.delivered_quantity }}
                                        </span>
                                        <span v-else class="mt-1 text-[11px] text-[#8E8A9E] block">Sin fijos</span>
                                    </div>

                                    <div
                                        class="rounded-xl border p-3.5 sm:p-4"
                                        :class="Number(order.exchange_quantity) > 0
                                            ? 'bg-[#F3FBFB] border-[#BFE8E7]'
                                            : 'bg-[#F8F7FC] border-[#E6E4F0]'"
                                    >
                                        <div class="flex items-center justify-between gap-1.5">
                                            <span
                                                class="text-[11px] font-bold uppercase tracking-wider"
                                                :class="Number(order.exchange_quantity) > 0 ? 'text-[#077B79]' : 'text-[#7A758E]'"
                                            >
                                                Cambio
                                            </span>
                                            <RefreshCw
                                                class="w-3.5 h-3.5 hidden sm:block"
                                                :class="Number(order.exchange_quantity) > 0 ? 'text-[#089D9B]' : 'text-[#9A96AB]'"
                                                aria-hidden="true"
                                            />
                                        </div>
                                        <span
                                            class="mt-1.5 text-2xl sm:text-[28px] font-extrabold tabular-nums leading-none block"
                                            :class="Number(order.exchange_quantity) > 0 ? 'text-[#065F5D]' : 'text-[#7A758E]'"
                                        >
                                            {{ order.exchange_quantity }}
                                        </span>
                                        <span v-if="order.operational_progress?.exchange" class="mt-1 text-[11px] font-medium text-[#4A7D7C] block">
                                            Ent. {{ order.operational_progress.exchange.delivered_quantity }}
                                        </span>
                                        <span v-else class="mt-1 text-[11px] text-[#8E8A9E] block">Sin cambios</span>
                                    </div>
                                </div>

                                <div
                                    v-if="order.operational_progress?.explanation"
                                    class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] border-l-4 px-4 py-3 flex items-start gap-2.5"
                                    :class="order.is_cancelled
                                        ? 'border-l-[#F45288]'
                                        : (order.operational_progress?.overall_stage_key === 'entregado'
                                            ? 'border-l-[#4BAF58]'
                                            : 'border-l-[#598FEF]')"
                                >
                                    <CheckCircle2
                                        class="w-4 h-4 shrink-0 mt-0.5"
                                        :class="order.is_cancelled
                                            ? 'text-[#F45288]'
                                            : (order.operational_progress?.overall_stage_key === 'entregado'
                                                ? 'text-[#4BAF58]'
                                                : 'text-[#598FEF]')"
                                        aria-hidden="true"
                                    />
                                    <p class="text-xs sm:text-sm font-medium text-[#1E1545] leading-relaxed">
                                        {{ order.operational_progress.explanation }}
                                    </p>
                                </div>

                                <div v-if="order.operational_progress?.fixed?.cancellation_reason" class="text-xs font-semibold text-[#C93266] bg-[#FDECF2] border border-[#F9C4D6] rounded-xl px-3.5 py-2">
                                    Motivo cancelación (Fijos): {{ order.operational_progress.fixed.cancellation_reason }}
                                </div>
                                <div v-if="order.operational_progress?.exchange?.cancellation_reason" class="text-xs font-semibold text-[#C93266] bg-[#FDECF2] border border-[#F9C4D6] rounded-xl px-3.5 py-2">
                                    Motivo cancelación (Cambio): {{ order.operational_progress.exchange.cancellation_reason }}
                                </div>

                                <div v-if="order.notes" class="rounded-xl bg-[#FFFDF7] border border-[#F3DFC2] px-4 py-3 flex items-start gap-2.5">
                                    <FileText class="w-4 h-4 text-[#E88300] shrink-0 mt-0.5" aria-hidden="true" />
                                    <div>
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#B85C00] block">Observaciones</span>
                                        <p class="text-xs sm:text-sm text-[#1E1545] font-medium mt-0.5">{{ order.notes }}</p>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 2. Domicilio de Entrega y Paradas (solo si hay paradas) -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                        <MapPin class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        Entrega y domicilio
                                    </h2>
                                </div>
                                <span
                                    v-if="order.address?.zone_label"
                                    class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-[#EEF4FE] text-[#3B76DF] border border-[#C5DAFC]"
                                >
                                    Zona {{ order.address.zone_label }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-4 space-y-2">
                                    <p class="text-sm font-bold text-[#1E1545] leading-snug">
                                        {{ order.address?.full_address || 'Sin dirección registrada' }}
                                    </p>
                                    <p v-if="order.address?.reference" class="text-xs text-[#5E5A70]">
                                        <span class="font-bold text-[#5F5DC4]">Referencia:</span> {{ order.address.reference }}
                                    </p>
                                    <p v-if="order.address?.between_streets" class="text-xs text-[#5E5A70]">
                                        <span class="font-bold text-[#5F5DC4]">Entre calles:</span> {{ order.address.between_streets }}
                                    </p>
                                    <div v-if="hasDistinctRecipient || order.address?.recipient_phone" class="flex flex-wrap items-center gap-2 pt-1.5 border-t border-[#EAE8F2]">
                                        <span v-if="hasDistinctRecipient" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E6E4F0] text-xs font-semibold text-[#1E1545]">
                                            <User class="w-3.5 h-3.5 text-[#5F5DC4]" aria-hidden="true" />
                                            <span>Recibe: {{ order.address.recipient_name }}</span>
                                        </span>
                                        <span v-if="order.address?.recipient_phone" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E6E4F0] text-xs font-semibold text-[#3B76DF] tabular-nums">
                                            <Phone class="w-3.5 h-3.5 text-[#598FEF]" aria-hidden="true" />
                                            <span>{{ order.address.recipient_phone }}</span>
                                        </span>
                                    </div>
                                </div>

                                <!-- Paradas de ruta (solo cuando existen) -->
                                <div v-if="order.route_stops?.length > 0" class="pt-2 space-y-2.5">
                                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">
                                        Visitas de reparto
                                    </h3>
                                    <div class="space-y-2 text-xs">
                                        <div
                                            v-for="stop in order.route_stops"
                                            :key="stop.id"
                                            class="p-3 rounded-xl bg-[#FCFBFD] border border-[#E6E4F0] flex flex-wrap items-center justify-between gap-2"
                                        >
                                            <div>
                                                <span class="font-mono font-bold text-[#1E1545]">{{ stop.route_folio || 'Ruta' }}</span>
                                                <span class="text-[#6E6A80] ml-2">Parada #{{ stop.stop_number }} · {{ stop.driver_name }}</span>
                                                <span v-if="stop.failure_reason" class="block text-[#C93266] font-semibold mt-0.5">{{ stop.failure_reason }}</span>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <span v-if="stop.completed_at" class="text-[#7A758E] font-mono tabular-nums">{{ stop.completed_at }}</span>
                                                <span
                                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                                    :class="stop.status === 'completed'
                                                        ? 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]'
                                                        : stop.status === 'failed'
                                                            ? 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]'
                                                            : 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]'"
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
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-3">
                                <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-[#F4F3F8] border border-[#E6E4F0]">
                                    <button
                                        type="button"
                                        @click="activityTab = 'history'"
                                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer"
                                        :class="activityTab === 'history'
                                            ? 'bg-[#5F5DC4] text-white shadow-sm'
                                            : 'text-[#5E5A70] hover:text-[#1E1545]'"
                                    >
                                        Historial ({{ order.history?.length || 0 }})
                                    </button>
                                    <button
                                        type="button"
                                        @click="activityTab = 'movements'"
                                        class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer"
                                        :class="activityTab === 'movements'
                                            ? 'bg-[#089D9B] text-white shadow-sm'
                                            : 'text-[#5E5A70] hover:text-[#1E1545]'"
                                    >
                                        Movimientos ({{ order.custody_movements?.length || 0 }})
                                    </button>
                                </div>
                            </div>

                            <!-- Pestaña Historial como línea de tiempo -->
                            <div v-if="activityTab === 'history'" class="p-5 sm:p-6">
                                <div v-if="order.history && order.history.length > 0" class="relative pl-5 space-y-4 before:content-[''] before:absolute before:left-[5px] before:top-2 before:bottom-2 before:w-0.5 before:bg-[#EAE8F2]">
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
                                                    class="px-2 py-0.5 rounded-md text-[11px] font-bold border"
                                                    :class="getStageBadgeClass(hist.new_status)"
                                                >
                                                    {{ hist.new_status_label }}
                                                </span>
                                                <span v-if="hist.reason" class="text-xs font-medium text-[#1E1545]">
                                                    {{ hist.reason }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] font-medium text-[#7A758E]">
                                                {{ hist.user_name }} · {{ hist.user_role }}
                                            </p>
                                        </div>

                                        <span class="text-[11px] font-semibold text-[#7A758E] bg-[#F8F7FC] border border-[#E6E4F0] px-2 py-0.5 rounded-md tabular-nums shrink-0 self-start">
                                            {{ hist.created_at }}
                                        </span>
                                    </div>
                                </div>
                                <p v-else class="text-xs text-[#8E8A9E]">Sin registros de cambio de estado.</p>
                            </div>

                            <!-- Pestaña Movimientos de Envases -->
                            <div v-else class="p-5 sm:p-6">
                                <div v-if="order.custody_movements?.length > 0" class="overflow-x-auto">
                                    <table class="w-full text-left text-xs">
                                        <thead class="text-[11px] uppercase tracking-wider text-[#6E6A80] border-b border-[#EAE8F2]">
                                            <tr>
                                                <th class="pb-2.5 pr-3 font-bold">Fecha</th>
                                                <th class="pb-2.5 pr-3 font-bold">Movimiento</th>
                                                <th class="pb-2.5 pr-3 font-bold">Trayecto</th>
                                                <th class="pb-2.5 pr-3 text-center font-bold">Cant.</th>
                                                <th class="pb-2.5 font-bold">Responsable</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-[#F2F0F7]">
                                            <tr v-for="m in order.custody_movements" :key="m.id" class="hover:bg-[#FAF9FD]">
                                                <td class="py-3 pr-3 font-mono text-[11px] text-[#7A758E] whitespace-nowrap">{{ m.created_at }}</td>
                                                <td class="py-3 pr-3 font-bold text-[#1E1545]">
                                                    {{ movementLabel(m.movement_type) }}
                                                    <span class="block text-[11px] text-[#7A758E] font-medium">
                                                        {{ bottleTypeLabel(m.bottle_type) }} · {{ conditionLabel(m.bottle_condition) }}
                                                    </span>
                                                </td>
                                                <td class="py-3 pr-3 whitespace-nowrap">
                                                    <span class="px-2 py-0.5 rounded-md bg-[#F4F3FC] text-[#5F5DC4] font-semibold text-[11px]">
                                                        {{ locationLabel(m.origin) }} &rarr; {{ locationLabel(m.destination) }}
                                                    </span>
                                                </td>
                                                <td class="py-3 pr-3 text-center">
                                                    <span class="px-2 py-0.5 rounded-lg bg-[#FDECF2] text-[#C93266] font-extrabold tabular-nums">
                                                        {{ m.quantity }}
                                                    </span>
                                                </td>
                                                <td class="py-3 text-[#4B475C] font-medium">
                                                    {{ m.user_name }}
                                                    <span v-if="m.confirmed_by_name && m.confirmed_by_name !== m.user_name" class="text-[#7A758E]">
                                                        ({{ m.confirmed_by_name }})
                                                    </span>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <p v-else class="text-xs text-[#8E8A9E]">Sin movimientos físicos registrados.</p>
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA DERECHA (5 cols): Cliente + Cobros -->
                    <div class="lg:col-span-5 space-y-5">

                        <!-- 4. Cliente Solicitante y Registro -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-[#DCF6F6] text-[#089D9B] flex items-center justify-center shrink-0">
                                        <User class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        Cliente
                                    </h2>
                                </div>
                                <Link
                                    v-if="order.customer"
                                    :href="route('admin.customers.show', order.customer.id)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#EEF4FE] hover:bg-[#DCE9FD] border border-[#C5DAFC] text-xs font-bold text-[#3B76DF] transition-colors"
                                >
                                    <span>Ver ficha</span>
                                    <ArrowUpRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div v-if="order.customer" class="p-5 sm:p-6 space-y-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-11 h-11 rounded-xl bg-[#ECECFB] border border-[#DCD9F4] text-[#5F5DC4] flex items-center justify-center text-sm font-extrabold shrink-0">
                                            {{ getCustomerInitials(order.customer) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-sm sm:text-base font-extrabold text-[#1E1545] truncate">
                                                {{ order.customer.name }}
                                            </p>
                                            <span
                                                v-if="order.customer.nickname"
                                                class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-[#F4F3FC] text-[#5F5DC4] text-xs font-bold"
                                            >
                                                "{{ order.customer.nickname }}"
                                            </span>
                                        </div>
                                    </div>

                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border shrink-0"
                                        :class="order.customer.has_account
                                            ? 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]'
                                            : 'bg-[#F4F3F8] text-[#6E6A80] border-[#E6E4F0]'"
                                    >
                                        {{ order.customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                    </span>
                                </div>

                                <div
                                    v-if="order.customer.phone"
                                    class="px-3.5 py-2.5 rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] flex items-center justify-between gap-2 text-xs"
                                >
                                    <span class="text-[#6E6A80] font-semibold">Teléfono</span>
                                    <span class="inline-flex items-center gap-1.5 font-bold text-[#1E1545] tabular-nums">
                                        <Phone class="w-3.5 h-3.5 text-[#598FEF]" />
                                        <span>{{ order.customer.phone }}</span>
                                    </span>
                                </div>

                                <div class="pt-3 border-t border-[#F0EEF7] flex items-center justify-between gap-2 text-xs">
                                    <span class="text-[#6E6A80] font-medium">Registrado por</span>
                                    <span class="px-2.5 py-1 rounded-lg bg-[#F4F3F8] text-[#1E1545] font-bold">
                                        {{ order.creator ? `${order.creator.name} (${order.creator.role})` : 'Cliente web' }}
                                    </span>
                                </div>
                            </div>
                        </section>

                        <!-- 5. Cobros y Pagos -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-[#EEF8EF] text-[#4BAF58] flex items-center justify-center shrink-0">
                                        <DollarSign class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        Cobro y pagos
                                    </h2>
                                </div>
                                <span
                                    v-if="order.charges?.length > 0"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                    :class="chargesTotals.pending === 0
                                        ? 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]'
                                        : 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]'"
                                >
                                    {{ chargesTotals.pending === 0 ? 'Liquidado' : 'Saldo pendiente' }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <template v-if="order.charges?.length > 0">
                                    <!-- 3 Cajas financieras coloridas -->
                                    <div class="grid grid-cols-3 gap-2.5">
                                        <div class="rounded-xl bg-[#F8F7FC] border border-[#E6E4F0] p-3">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80] block">Total</span>
                                            <span class="mt-1 text-base sm:text-lg font-extrabold text-[#1E1545] tabular-nums block">
                                                ${{ chargesTotals.total.toFixed(2) }}
                                            </span>
                                        </div>

                                        <div class="rounded-xl bg-[#F3FAF4] border border-[#CBE6CF] p-3">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#2F7D39] block">Pagado</span>
                                            <span class="mt-1 text-base sm:text-lg font-extrabold text-[#2F7D39] tabular-nums block">
                                                ${{ chargesTotals.paid.toFixed(2) }}
                                            </span>
                                        </div>

                                        <div
                                            class="rounded-xl border p-3"
                                            :class="chargesTotals.pending > 0
                                                ? 'bg-[#FDECF2] border-[#F9C4D6]'
                                                : 'bg-[#F8F7FC] border-[#E6E4F0]'"
                                        >
                                            <span
                                                class="text-[11px] font-bold uppercase tracking-wider block"
                                                :class="chargesTotals.pending > 0 ? 'text-[#C93266]' : 'text-[#7A758E]'"
                                            >
                                                Pendiente
                                            </span>
                                            <span
                                                class="mt-1 text-base sm:text-lg font-extrabold tabular-nums block"
                                                :class="chargesTotals.pending > 0 ? 'text-[#C93266]' : 'text-[#7A758E]'"
                                            >
                                                ${{ chargesTotals.pending.toFixed(2) }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Barra de progreso de cobro -->
                                    <div class="space-y-1.5">
                                        <div class="flex items-center justify-between text-[11px] font-semibold text-[#6E6A80]">
                                            <span>Avance de cobro</span>
                                            <span class="tabular-nums font-bold text-[#1E1545]">{{ paidPercentage }}%</span>
                                        </div>
                                        <div class="h-2 w-full rounded-full bg-[#F1EFF6] overflow-hidden">
                                            <div
                                                class="h-full rounded-full transition-all duration-300"
                                                :class="chargesTotals.pending === 0 ? 'bg-[#4BAF58]' : 'bg-[#598FEF]'"
                                                :style="{ width: `${paidPercentage}%` }"
                                            ></div>
                                        </div>
                                    </div>

                                    <!-- Historial de abonos/pagos recibidos -->
                                    <div v-if="order.payments?.length > 0" class="pt-3 border-t border-[#F0EEF7] space-y-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80] block">
                                            Pagos aplicados ({{ order.payments.length }})
                                        </span>
                                        <div class="space-y-1.5">
                                            <div
                                                v-for="p in order.payments"
                                                :key="p.id"
                                                class="px-3 py-2 rounded-xl bg-[#FCFBFD] border border-[#EAE8F2] flex items-center justify-between gap-2 text-xs"
                                            >
                                                <div class="min-w-0">
                                                    <p class="font-bold text-[#1E1545] truncate">
                                                        Recibió: {{ p.received_by }}
                                                    </p>
                                                    <p class="text-[11px] text-[#7A758E] truncate">
                                                        {{ p.date }}
                                                        <template v-if="p.bottles_count"> · {{ p.bottles_count }} {{ p.bottles_count === 1 ? 'botellón' : 'botellones' }}</template>
                                                    </p>
                                                </div>
                                                <span class="px-2.5 py-0.5 rounded-lg bg-[#EEF8EF] border border-[#CBE6CF] text-[#2F7D39] font-extrabold tabular-nums shrink-0">
                                                    +${{ Number(p.amount || 0).toFixed(2) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <p v-else class="text-xs text-[#8E8A9E]">Sin cargos generados aún.</p>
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
