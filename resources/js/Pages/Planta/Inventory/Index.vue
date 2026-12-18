<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { alertWarning } from '@/utils/swal';
import {
    AlertTriangle,
    Boxes,
    ClipboardCheck,
    Factory,
    Pencil,
    RefreshCw,
    Tag,
    Truck,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    inventoryState: { type: Object, required: true },
    customersWithFixed: { type: Array, default: () => [] },
    canRecordInitialCount: { type: Boolean, default: false },
    canReportIncident: { type: Boolean, default: false },
    canEditTarget: { type: Boolean, default: false },
});

const page = usePage();

const circuitTotal = computed(() =>
    Number(props.inventoryState?.balances?.circuit_active_total ?? props.inventoryState?.balances?.plant_active_exchange ?? 0)
);
const plantExchangeTotal = computed(() =>
    Number(props.inventoryState?.balances?.plant_active_exchange ?? 0)
);
const truckExchangeTotal = computed(() =>
    Number(props.inventoryState?.balances?.truck_exchange_total ?? 0)
);
const plantSharePct = computed(() =>
    circuitTotal.value > 0 ? Math.round((plantExchangeTotal.value / circuitTotal.value) * 100) : 0
);
const fixedCustodyTotalBottles = computed(() =>
    (props.inventoryState?.fixed_in_plant_by_customer || []).reduce(
        (sum, item) => sum + Number(item.received_at_plant || (Number(item.in_washing || 0) + Number(item.ready_full || 0))),
        0
    )
);

const handleInventoryEscape = (e) => {
    if (e.key !== 'Escape') return;
    if (showFixedIncidentModal.value) showFixedIncidentModal.value = false;
    else if (showRecountModal.value) showRecountModal.value = false;
    else if (showInitialCountConfirmModal.value) showInitialCountConfirmModal.value = false;
};

onMounted(() => window.addEventListener('keydown', handleInventoryEscape));
onUnmounted(() => window.removeEventListener('keydown', handleInventoryEscape));

useAutoRefreshOnFocus(['inventoryState', 'customersWithFixed'], {
    shouldSkip: () =>
        showInitialCountConfirmModal.value ||
        showRecountModal.value ||
        showFixedIncidentModal.value ||
        initialCountForm.processing ||
        recountForm.processing ||
        incidentForm.processing,
});

// ----------------------------------------------------
// Conteo Inicial Físico (solo si está pendiente)
// ----------------------------------------------------
const showInitialCountConfirmModal = ref(false);
const initialCountForm = useForm({
    empty_count: '',
    full_count: '',
    notes: '',
});

const openInitialCountConfirmation = () => {
    if (initialCountForm.empty_count === '' || initialCountForm.full_count === '') {
        alertWarning('Completa las cantidades de botellones vacíos y llenos.');
        return;
    }
    showInitialCountConfirmModal.value = true;
};

const submitInitialCount = () => {
    if (initialCountForm.processing) return;
    initialCountForm.post(route('planta.inventory.initial-count'), {
        preserveScroll: true,
        onSuccess: () => {
            showInitialCountConfirmModal.value = false;
            initialCountForm.reset();
        },
    });
};

// ----------------------------------------------------
// Ajustar / Reiniciar conteo físico (Planta y Camión)
// ----------------------------------------------------
const showRecountModal = ref(false);
const recountForm = useForm({
    empty_count: props.inventoryState?.balances?.exchange_empty_available ?? 0,
    washing_count: 0,
    full_count: props.inventoryState?.balances?.exchange_full_available ?? 0,
    truck_full_count: props.inventoryState?.balances?.truck_full_available ?? 0,
    truck_empty_count: props.inventoryState?.balances?.truck_empty_collected ?? 0,
    reason: 'Ajuste de inventario físico',
    notes: '',
    sync_target: false,
});

const openRecountModal = () => {
    const b = props.inventoryState?.balances || {};
    recountForm.empty_count = Number(b.exchange_empty_available ?? 0);
    recountForm.washing_count = 0;
    recountForm.full_count = Number(b.exchange_full_available ?? 0);
    recountForm.truck_full_count = Number(b.truck_full_available ?? 0);
    recountForm.truck_empty_count = Number(b.truck_empty_collected ?? 0);
    recountForm.reason = 'Ajuste de inventario físico';
    recountForm.notes = '';
    recountForm.sync_target = false;
    recountForm.clearErrors();
    showRecountModal.value = true;
};

const resetRecountToZero = () => {
    recountForm.empty_count = 0;
    recountForm.washing_count = 0;
    recountForm.full_count = 0;
    recountForm.truck_full_count = 0;
    recountForm.truck_empty_count = 0;
    recountForm.reason = 'Reinicio total de conteo';
};

const recountPlantTotal = computed(() => {
    const reserved = Number(props.inventoryState?.balances?.exchange_full_reserved ?? 0);
    return (
        Math.max(0, Number(recountForm.empty_count || 0)) +
        Math.max(0, Number(recountForm.full_count || 0)) +
        reserved
    );
});

const recountTruckTotal = computed(() => {
    return (
        Math.max(0, Number(recountForm.truck_full_count || 0)) +
        Math.max(0, Number(recountForm.truck_empty_count || 0))
    );
});

const recountCircuitTotal = computed(() => recountPlantTotal.value + recountTruckTotal.value);

const submitRecount = () => {
    if (recountForm.processing) return;
    recountForm.post(route('planta.inventory.reconcile'), {
        preserveScroll: true,
        onSuccess: () => {
            showRecountModal.value = false;
        },
    });
};

// ----------------------------------------------------
// Reporte rápido de daño para Fijos en custodia
// ----------------------------------------------------
const showFixedIncidentModal = ref(false);
const fixedIncidentCustomerLabel = ref('');
const incidentForm = useForm({
    bottle_type: 'fijo',
    customer_id: '',
    order_item_id: '',
    quantity: 1,
    stage: 'recepcion',
    bottle_condition: 'empty',
    location_status: 'separado',
    damage_type: 'rotura',
    notes: '',
});

const openFixedIncidentModal = (fixedItem) => {
    incidentForm.clearErrors();
    incidentForm.bottle_type = 'fijo';
    incidentForm.customer_id = fixedItem.customer_id;
    incidentForm.order_item_id = fixedItem.order_item_id;
    incidentForm.stage = fixedItem.ready_full > 0 ? 'almacen' : 'recepcion';
    incidentForm.bottle_condition = fixedItem.ready_full > 0 ? 'full' : 'empty';
    incidentForm.quantity = 1;
    incidentForm.damage_type = 'rotura';
    incidentForm.notes = '';
    fixedIncidentCustomerLabel.value = fixedItem.customer_nickname || fixedItem.customer_name || 'Cliente';
    showFixedIncidentModal.value = true;
};

const submitFixedIncident = () => {
    if (incidentForm.processing) return;
    incidentForm.post(route('planta.inventory.incidents.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showFixedIncidentModal.value = false;
            incidentForm.reset();
        },
    });
};
</script>

<template>
    <Head title="Existencias - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="planta-page bg-[#EBF3FA] min-h-full pb-28 md:pb-12">
            <!-- Encabezado sólido marino profundo -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0C2D48] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(12,45,72,0.45)]">
                <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.05em] text-[#7CC4F8]">
                            Planta · Almacén y corte
                        </p>
                        <h1 class="planta-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                            Existencias
                        </h1>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <Link
                            :href="route('planta.incidents.index')"
                            class="hidden sm:inline-flex items-center gap-1.5 px-3.5 h-10 rounded-full bg-[#D97706] hover:bg-[#B45309] text-white font-bold text-xs transition shadow-sm"
                        >
                            <AlertTriangle class="w-3.5 h-3.5" />
                            <span>Incidencias</span>
                        </Link>

                        <button
                            v-if="canRecordInitialCount && !inventoryState.initial_count_pending"
                            type="button"
                            @click="openRecountModal"
                            class="planta-display inline-flex items-center gap-1.5 px-4 h-10 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white font-bold text-xs shadow-sm transition cursor-pointer"
                        >
                            <Pencil class="w-3.5 h-3.5" />
                            <span class="sm:hidden">Ajustar</span>
                            <span class="hidden sm:inline">Ajustar conteo</span>
                        </button>
                    </div>
                </div>
            </header>

            <div class="max-w-5xl mx-auto px-3.5 sm:px-6 lg:px-8 pt-5 space-y-4">

                <!-- Alertas globales -->
                <div
                    v-if="Object.keys(page.props.errors || {}).length > 0"
                    class="p-3.5 rounded-[20px] bg-white border border-[#F0BAC7] text-[#C91F47] flex items-center gap-3 shadow-sm"
                    role="alert"
                >
                    <div class="h-9 w-9 rounded-xl bg-[#C91F47] text-white flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-4 h-4" />
                    </div>
                    <div class="text-xs sm:text-sm font-semibold">
                        <p v-for="(err, key) in page.props.errors" :key="key">{{ err }}</p>
                    </div>
                </div>

                <!-- 1. RESUMEN SÓLIDO MARINO (FOTO RÁPIDA DE ALMACÉN) -->
                <section class="bg-[#0C2D48] text-white rounded-[22px] p-4 grid grid-cols-3 divide-x divide-white/15 text-center shadow-sm">
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Total circuito</span>
                        <span class="planta-display text-2xl sm:text-3xl font-bold text-white tabular-nums mt-0.5 block leading-none">{{ circuitTotal }}</span>
                    </div>
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Llenos Planta</span>
                        <span class="planta-display text-2xl sm:text-3xl font-bold text-[#34D399] tabular-nums mt-0.5 block leading-none">{{ inventoryState.balances.exchange_full_available }}</span>
                    </div>
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Fijos custodia</span>
                        <span class="planta-display text-2xl sm:text-3xl font-bold text-[#38BDF8] tabular-nums mt-0.5 block leading-none">{{ fixedCustodyTotalBottles }}</span>
                    </div>
                </section>

                <!-- 2. CONTEO INICIAL PENDIENTE (SOLO SI APLICA) -->
                <section
                    v-if="inventoryState.initial_count_pending"
                    class="rounded-[22px] border border-[#F59E0B] bg-white p-4 sm:p-5 space-y-4 shadow-sm"
                >
                    <div class="flex items-start gap-3">
                        <div class="h-10 w-10 rounded-2xl bg-[#D97706] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <ClipboardCheck class="w-5 h-5" />
                        </div>
                        <div>
                            <h2 class="planta-display text-base font-bold text-[#0C2D48]">Conteo físico inicial pendiente</h2>
                            <p class="text-xs text-[#64748B] mt-0.5">
                                Captura cuántos botellones de cambio vacíos y llenos hay hoy en Planta para iniciar.
                            </p>
                        </div>
                    </div>

                    <form v-if="canRecordInitialCount" @submit.prevent="openInitialCountConfirmation" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-[#64748B] mb-1">Vacíos en Planta *</label>
                            <input v-model.number="initialCountForm.empty_count" type="number" min="0" required class="planta-display w-full h-11 rounded-xl border border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white font-bold text-[#0C2D48]" />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase text-[#64748B] mb-1">Llenos en Planta *</label>
                            <input v-model.number="initialCountForm.full_count" type="number" min="0" required class="planta-display w-full h-11 rounded-xl border border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white font-bold text-[#0C2D48]" />
                        </div>
                        <button
                            type="submit"
                            :disabled="initialCountForm.processing"
                            class="planta-display h-11 px-5 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-xs font-bold cursor-pointer shadow-sm transition"
                        >
                            Registrar conteo inicial
                        </button>
                    </form>
                </section>

                <!-- 3. TARJETA COMPARATIVA ÚNICA: DÓNDE ESTÁN LOS CAMBIOS (PLANTA VS CAMIÓN) -->
                <section class="rounded-[22px] border border-[#D4E4F4] bg-white p-4 sm:p-5 space-y-4 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)]">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-10 w-10 rounded-2xl bg-[#0891B2] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <RefreshCw class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h2 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48] leading-tight">Dónde están los Cambios</h2>
                                <p class="text-xs text-[#64748B] tabular-nums mt-0.5">
                                    Planta <strong class="text-[#0C2D48]">{{ plantExchangeTotal }}</strong> · Camión <strong class="text-[#0C2D48]">{{ truckExchangeTotal }}</strong>
                                </p>
                            </div>
                        </div>

                        <button
                            v-if="canRecordInitialCount && !inventoryState.initial_count_pending"
                            type="button"
                            @click="openRecountModal"
                            class="px-3 py-1.5 rounded-full bg-[#EBF4FC] hover:bg-[#DCEAF7] border border-[#BFD6EC] text-xs font-bold text-[#0C2D48] inline-flex items-center gap-1.5 cursor-pointer shrink-0 transition"
                        >
                            <Pencil class="w-3.5 h-3.5 text-[#0891B2]" />
                            <span>Ajustar</span>
                        </button>
                    </div>

                    <!-- Barra visual de proporción Planta vs Camión -->
                    <div v-if="circuitTotal > 0" class="space-y-1.5">
                        <div class="h-2.5 w-full rounded-full bg-[#EBF3FA] overflow-hidden flex">
                            <div
                                class="h-full bg-[#0891B2] transition-all duration-300"
                                :style="{ width: `${plantSharePct}%` }"
                            ></div>
                            <div
                                class="h-full bg-[#2B95E0] transition-all duration-300"
                                :style="{ width: `${100 - plantSharePct}%` }"
                            ></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] font-semibold tabular-nums">
                            <span class="inline-flex items-center gap-1.5 text-[#0891B2]">
                                <span class="w-2 h-2 rounded-full bg-[#0891B2]"></span>
                                Planta ({{ plantSharePct }}%)
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-[#2B95E0]">
                                <span class="w-2 h-2 rounded-full bg-[#2B95E0]"></span>
                                Camión ({{ 100 - plantSharePct }}%)
                            </span>
                        </div>
                    </div>

                    <!-- Desglose compacto en 2 bloques -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-[#F4F9FD] border border-[#DCEAF7] p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0C2D48]">
                                    <Factory class="w-3.5 h-3.5 text-[#0891B2]" />
                                    En Planta
                                </span>
                                <span class="text-xs font-bold text-[#0891B2] tabular-nums">{{ plantExchangeTotal }} u.</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-center">
                                <div class="rounded-xl bg-white border border-[#D4E4F4] py-2.5 px-2">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#64748B]">Vacíos</p>
                                    <p class="planta-display text-xl font-bold text-[#0C2D48] tabular-nums mt-0.5 leading-none">{{ inventoryState.balances.exchange_empty_available }}</p>
                                </div>
                                <div class="rounded-xl bg-white border border-[#A7F3D0] py-2.5 px-2">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#059669]">Llenos listos</p>
                                    <p class="planta-display text-xl font-bold text-[#10B981] tabular-nums mt-0.5 leading-none">{{ inventoryState.balances.exchange_full_available }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-[#F4F9FD] border border-[#DCEAF7] p-3.5 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0C2D48]">
                                    <Truck class="w-3.5 h-3.5 text-[#2B95E0]" />
                                    En Camión
                                </span>
                                <span class="text-xs font-bold text-[#2B95E0] tabular-nums">{{ truckExchangeTotal }} u.</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-center">
                                <div class="rounded-xl bg-white border border-[#BAE6FD] py-2.5 px-2">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#2B95E0]">Llenos</p>
                                    <p class="planta-display text-xl font-bold text-[#0C2D48] tabular-nums mt-0.5 leading-none">{{ inventoryState.balances.truck_full_available ?? 0 }}</p>
                                </div>
                                <div class="rounded-xl bg-white border border-[#D4E4F4] py-2.5 px-2">
                                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#64748B]">Vacíos</p>
                                    <p class="planta-display text-xl font-bold text-[#0C2D48] tabular-nums mt-0.5 leading-none">{{ inventoryState.balances.truck_empty_collected ?? 0 }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- 4. FIJOS EN CUSTODIA DE PLANTA (PROTAGONISTA) -->
                <section class="rounded-[22px] border border-[#D4E4F4] bg-white p-4 sm:p-5 space-y-4 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)]">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-10 w-10 rounded-2xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <Tag class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h2 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48] leading-tight">Fijos en custodia de Planta</h2>
                                <p class="text-xs text-[#64748B] mt-0.5">Envases de clientes guardados actualmente en almacén</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-[#EBF4FC] border border-[#D4E4F4] text-xs font-bold text-[#0C2D48] tabular-nums shrink-0 whitespace-nowrap">
                            {{ inventoryState.fixed_in_plant_by_customer.length }} {{ inventoryState.fixed_in_plant_by_customer.length === 1 ? 'pedido' : 'pedidos' }}
                        </span>
                    </div>

                    <div
                        v-if="inventoryState.fixed_in_plant_by_customer.length === 0"
                        class="rounded-2xl bg-[#F4F9FD] border border-[#E2EEF9] py-7 px-4 text-center space-y-1.5"
                    >
                        <p class="planta-display text-sm font-bold text-[#0C2D48]">Sin fijos en custodia</p>
                        <p class="text-xs text-[#64748B]">Cuando haya botellones de clientes en lavado o listos para subir, aparecerán aquí.</p>
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="item in inventoryState.fixed_in_plant_by_customer"
                            :key="item.order_item_id"
                            class="rounded-2xl bg-[#F7FBFF] border border-[#DCEAF7] p-3.5 sm:p-4 space-y-3"
                        >
                            <div class="flex items-center gap-3.5">
                                <!-- Bloque sólido de cantidad a la izquierda -->
                                <div class="w-[50px] h-[50px] rounded-2xl bg-[#0891B2] text-white flex flex-col items-center justify-center shrink-0 shadow-sm">
                                    <span class="planta-display text-xl font-extrabold tabular-nums leading-none">
                                        {{ item.received_at_plant }}
                                    </span>
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-white/85 mt-0.5 leading-none">
                                        {{ item.received_at_plant === 1 ? 'fijo' : 'fijos' }}
                                    </span>
                                </div>

                                <!-- Identidad + estados -->
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48] leading-tight break-words">
                                            {{ item.customer_nickname || item.customer_name || 'Cliente' }}
                                        </h3>
                                        <span class="font-mono text-[10px] font-bold text-[#52657A] bg-white border border-[#D4E4F4] px-2 py-0.5 rounded-full shrink-0">
                                            {{ item.order_folio }}
                                        </span>
                                    </div>
                                    <p v-if="item.customer_nickname && item.customer_name" class="text-xs font-medium text-[#52657A] break-words mt-0.5">
                                        {{ item.customer_name }}
                                    </p>

                                    <div class="flex items-center gap-1.5 flex-wrap mt-2 tabular-nums">
                                        <span v-if="item.in_washing > 0" class="px-2 py-0.5 rounded-full bg-[#FFFBEB] border border-[#F59E0B]/50 text-[#B45309] text-[11px] font-bold">
                                            Por llenar: {{ item.in_washing }}
                                        </span>
                                        <span v-if="item.ready_full > 0" class="px-2 py-0.5 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[#059669] text-[11px] font-bold">
                                            Listos: {{ item.ready_full }}
                                        </span>
                                        <span v-if="item.damaged > 0" class="px-2 py-0.5 rounded-full bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-[11px] font-bold">
                                            Dañados: {{ item.damaged }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="canReportIncident" class="pt-2.5 border-t border-[#E2EEF9] flex justify-end">
                                <button
                                    type="button"
                                    @click="openFixedIncidentModal(item)"
                                    class="h-9 px-3.5 rounded-full bg-[#FFF1F3] hover:bg-[#FFE4E8] border border-[#F0BAC7] text-[#C91F47] text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer transition"
                                >
                                    <AlertTriangle class="w-3.5 h-3.5" />
                                    <span>Reportar daño</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- MODAL: CONFIRMAR CONTEO INICIAL -->
        <div v-if="showInitialCountConfirmModal" @click.self="showInitialCountConfirmModal = false" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0C2D48]/55 backdrop-blur-[2px]">
            <div class="planta-page bg-[#EDF4FB] rounded-[26px] max-w-md w-full overflow-hidden shadow-2xl">
                <div class="bg-white px-5 py-4 shadow-[0_1px_0_rgba(12,45,72,0.06)] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shadow-sm">
                            <ClipboardCheck class="w-4 h-4" />
                        </div>
                        <h3 class="planta-display text-base font-bold text-[#0C2D48]">Confirmar conteo inicial</h3>
                    </div>
                    <button type="button" @click="showInitialCountConfirmModal = false" class="h-8 w-8 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer transition">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    <div class="rounded-2xl bg-white border border-[#D4E4F4] p-4 text-xs space-y-2 tabular-nums">
                        <div class="flex justify-between text-[#64748B]"><span>Vacíos en Planta</span><strong class="text-[#0C2D48]">{{ initialCountForm.empty_count }} u.</strong></div>
                        <div class="flex justify-between text-[#64748B]"><span>Llenos en Planta</span><strong class="text-[#0C2D48]">{{ initialCountForm.full_count }} u.</strong></div>
                        <div class="pt-2 border-t border-[#EBF3FA] flex justify-between font-bold text-[#0C2D48] text-sm">
                            <span>Total en Planta</span>
                            <span class="planta-display text-[#0891B2]">{{ Number(initialCountForm.empty_count) + Number(initialCountForm.full_count) }} u.</span>
                        </div>
                    </div>
                    <div v-if="Object.keys(initialCountForm.errors || {}).length > 0" role="alert" class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-xs font-semibold text-[#C91F47] space-y-1">
                        <p v-for="(err, key) in initialCountForm.errors" :key="key">{{ err }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showInitialCountConfirmModal = false" class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0C2D48] border border-[#BFD6EC] text-xs font-bold cursor-pointer transition">Volver</button>
                        <button type="button" @click="submitInitialCount" :disabled="initialCountForm.processing" class="planta-display h-11 px-5 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-xs font-bold disabled:opacity-50 cursor-pointer shadow-sm transition">
                            {{ initialCountForm.processing ? 'Guardando...' : 'Confirmar' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL COMPACTO: AJUSTAR / REINICIAR CONTEO (PLANTA Y CAMIÓN) -->
        <div v-if="showRecountModal" class="fixed inset-0 z-50 flex items-center justify-center p-3.5 sm:p-4 bg-[#0C2D48]/55 backdrop-blur-[2px]" @click.self="showRecountModal = false">
            <div class="planta-page bg-[#EDF4FB] rounded-[26px] max-w-md w-full max-h-[90dvh] overflow-hidden shadow-2xl flex flex-col">
                <div class="bg-white px-4 sm:px-5 py-3.5 shadow-[0_1px_0_rgba(12,45,72,0.06)] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <Pencil class="w-4 h-4" />
                        </div>
                        <h3 class="planta-display text-base font-bold text-[#0C2D48] leading-tight truncate">Ajustar conteo</h3>
                    </div>
                    <button type="button" @click="showRecountModal = false" aria-label="Cerrar" class="h-8 w-8 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer shrink-0 transition">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitRecount" class="flex-1 min-h-0 flex flex-col">
                    <div class="p-3.5 sm:p-4 space-y-3 overflow-y-auto flex-1">
                        <!-- Tarjeta unificada Planta + Camión -->
                        <div class="p-3.5 rounded-2xl bg-white border border-[#D4E4F4] shadow-[0_2px_8px_rgba(12,45,72,0.04)] space-y-3">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#0891B2]">En Planta</p>
                                    <button type="button" @click="resetRecountToZero" class="px-2.5 py-0.5 rounded-full bg-[#FFF1F3] hover:bg-[#FFE4E8] border border-[#F0BAC7] text-[#C91F47] text-[10px] font-bold cursor-pointer transition">
                                        Poner todo en 0
                                    </button>
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Vacíos *</label>
                                        <input v-model.number="recountForm.empty_count" type="number" min="0" max="10000" required class="planta-display w-full h-10 text-base font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20" />
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Llenos *</label>
                                        <input v-model.number="recountForm.full_count" type="number" min="0" max="10000" required class="planta-display w-full h-10 text-base font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20" />
                                    </div>
                                </div>
                            </div>

                            <div class="border-t border-[#EBF3FA] pt-3 space-y-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#2B95E0]">En Camión</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Llenos *</label>
                                        <input v-model.number="recountForm.truck_full_count" type="number" min="0" max="10000" required class="planta-display w-full h-10 text-base font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20" />
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Vacíos *</label>
                                        <input v-model.number="recountForm.truck_empty_count" type="number" min="0" max="10000" required class="planta-display w-full h-10 text-base font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Franja compacta total -->
                        <div class="rounded-2xl bg-[#0C2D48] text-white px-4 py-2.5 flex items-center justify-between gap-2 tabular-nums shadow-sm">
                            <div class="min-w-0">
                                <span class="text-[11px] font-bold text-white block leading-tight">Total circuito</span>
                                <span class="text-[10px] text-[#9BC9EC] block mt-0.5">Planta {{ recountPlantTotal }} · Camión {{ recountTruckTotal }}</span>
                            </div>
                            <span class="planta-display text-sm font-bold text-[#38BDF8] shrink-0">{{ recountCircuitTotal }} u.</span>
                        </div>

                        <div class="p-3.5 rounded-2xl bg-white border border-[#D4E4F4] space-y-2.5">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Motivo *</label>
                                <select v-model="recountForm.reason" class="w-full h-10 px-3 text-xs font-bold rounded-xl bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20">
                                    <option value="Ajuste de inventario físico">Ajuste de inventario físico</option>
                                    <option value="Reinicio total de conteo">Reinicio total de conteo</option>
                                    <option value="Corrección de inventario">Corrección de inventario</option>
                                    <option value="Otro ajuste">Otro ajuste</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Notas (opcional)</label>
                                <input v-model="recountForm.notes" type="text" placeholder="Ej: Conteo físico" class="w-full h-10 px-3 text-xs font-medium rounded-xl bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20 placeholder:text-[#94A3B8]" />
                            </div>
                        </div>

                        <label v-if="canEditTarget && recountCircuitTotal > 0" class="flex items-start gap-2.5 p-3 rounded-2xl bg-white border border-[#D4E4F4] cursor-pointer">
                            <input v-model="recountForm.sync_target" type="checkbox" class="mt-0.5 rounded border-[#BFD6EC] text-[#0891B2]" />
                            <span class="text-xs text-[#475569]">
                                <strong class="block text-[#0C2D48]">Actualizar también la Meta</strong>
                                Cambiar meta a {{ recountCircuitTotal }} u.
                            </span>
                        </label>

                        <div v-if="Object.keys(recountForm.errors || {}).length > 0" role="alert" class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-xs font-semibold text-[#C91F47] space-y-1">
                            <p v-for="(err, key) in recountForm.errors" :key="key">{{ err }}</p>
                        </div>
                    </div>

                    <div class="bg-white px-4 py-3 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button type="button" @click="showRecountModal = false" class="h-11 px-4 rounded-full bg-[#F4F9FD] hover:bg-[#E2EFFB] text-[#0C2D48] border border-[#BFD6EC] text-xs sm:text-sm font-bold cursor-pointer transition">Cancelar</button>
                        <button type="submit" :disabled="recountForm.processing" class="planta-display h-11 px-5 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer shadow-sm transition">
                            {{ recountForm.processing ? 'Guardando...' : 'Guardar ajuste' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: REPORTAR DAÑO EN FIJO -->
        <div v-if="showFixedIncidentModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0C2D48]/55 backdrop-blur-[2px]" @click.self="showFixedIncidentModal = false">
            <div class="planta-page bg-[#EDF4FB] rounded-[26px] max-w-md w-full overflow-hidden shadow-2xl flex flex-col">
                <div class="bg-white px-5 py-4 shadow-[0_1px_0_rgba(12,45,72,0.06)] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#C91F47] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <AlertTriangle class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="planta-display text-base font-bold text-[#0C2D48] leading-tight">Reportar daño en Fijo</h3>
                            <p class="text-xs text-[#64748B] truncate mt-0.5">{{ fixedIncidentCustomerLabel }}</p>
                        </div>
                    </div>
                    <button type="button" @click="showFixedIncidentModal = false" aria-label="Cerrar" class="h-8 w-8 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer shrink-0 transition">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitFixedIncident" class="p-4 sm:p-5 space-y-3.5">
                    <div class="p-4 rounded-2xl bg-white border border-[#D4E4F4] space-y-3">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Cantidad *</label>
                                <input v-model.number="incidentForm.quantity" type="number" min="1" required class="planta-display w-full h-10 text-sm font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#C91F47] focus:ring-2 focus:ring-[#C91F47]/20" />
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Problema *</label>
                                <select v-model="incidentForm.damage_type" class="w-full h-10 px-2.5 text-xs font-bold rounded-xl bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48] focus:bg-white focus:border-[#C91F47] focus:ring-2 focus:ring-[#C91F47]/20">
                                    <option value="rotura">Roto / quebrado</option>
                                    <option value="fisura">Fisura o fuga</option>
                                    <option value="contaminacion">Contaminado</option>
                                    <option value="deformacion">Deformado</option>
                                    <option value="otro">Otro</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Descripción *</label>
                            <input v-model="incidentForm.notes" type="text" required placeholder="Ej: Llegó fisurado en base" class="w-full h-10 px-3 text-xs font-medium rounded-xl bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48] focus:bg-white focus:border-[#C91F47] focus:ring-2 focus:ring-[#C91F47]/20 placeholder:text-[#94A3B8]" />
                        </div>
                    </div>

                    <div v-if="Object.keys(incidentForm.errors || {}).length > 0" role="alert" class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-xs font-semibold text-[#C91F47] space-y-1">
                        <p v-for="(err, key) in incidentForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="showFixedIncidentModal = false" class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0C2D48] border border-[#BFD6EC] text-xs sm:text-sm font-bold cursor-pointer transition">Cancelar</button>
                        <button type="submit" :disabled="incidentForm.processing" class="planta-display h-11 px-5 rounded-full bg-[#C91F47] hover:bg-[#A61739] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer shadow-sm transition">
                            {{ incidentForm.processing ? 'Registrando...' : 'Registrar daño' }}
                        </button>
                    </div>
                </form>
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
