<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    Activity,
    AlertTriangle,
    ArrowDownToLine,
    ArrowRight,
    ArrowUpFromLine,
    Check,
    ChevronRight,
    ClipboardCheck,
    Droplets,
    Factory,
    Loader2,
    Minus,
    MoreHorizontal,
    Pencil,
    Plus,
    RefreshCw,
    Scale,
    Truck,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    balances: {
        type: Object,
        default: () => ({
            exchange_empty_available: 0,
            exchange_washing_filling: 0,
            exchange_full_ready: 0,
            exchange_full_reserved: 0,
            exchange_unlocated: 0,
            exchange_damaged_total: 0,
        }),
    },
    truckSummary: {
        type: Object,
        default: () => ({
            driver_id: null,
            driver_name: 'Repartidor',
            exchange_full_available: 0,
            exchange_empty_collected: 0,
        }),
    },
    supervisionSummary: {
        type: Object,
        default: () => null,
    },
    initialCountPending: {
        type: Boolean,
        default: false,
    },
    initialCountInfo: {
        type: Object,
        default: null,
    },
    recentExchangeMovements: {
        type: Array,
        default: () => [],
    },
    isOperator: {
        type: Boolean,
        default: true,
    },
    isAdmin: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const formError = computed(() => {
    const errors = page.props.errors || {};
    return errors.quantity || errors.driver || errors.initial_count || errors.empty_count || errors.full_count || null;
});

// Totales del circuito (Planta + Camión = Total esperado)
const plantTotal = computed(() => Number(props.balances.exchange_empty_available || 0) + Number(props.balances.exchange_full_ready || 0));
const truckTotal = computed(() => Number(props.truckSummary.exchange_full_available || 0) + Number(props.truckSummary.exchange_empty_collected || 0));
const activeTotal = computed(() => plantTotal.value + truckTotal.value + Number(props.balances.exchange_washing_filling || 0) + Number(props.balances.exchange_full_reserved || 0));
const targetQuantity = computed(() => Number(props.supervisionSummary?.target_quantity ?? activeTotal.value));
const isTargetExact = computed(() => activeTotal.value === targetQuantity.value);
const targetDifference = computed(() => activeTotal.value - targetQuantity.value);
const targetProgressPct = computed(() => {
    if (targetQuantity.value <= 0) return 100;
    return Math.min(100, Math.max(0, Math.round((activeTotal.value / targetQuantity.value) * 100)));
});

// Helper para ajustar cantidades dentro de límites seguros
const clampQty = (val, max) => {
    const num = parseInt(val, 10) || 1;
    const upper = max > 0 ? max : 1;
    return Math.max(1, Math.min(upper, num));
};

// =========================================================================
// ACCIÓN 1: RECIBIR VACÍOS DEL CAMIÓN (1 CLIC)
// =========================================================================
const receiveForm = useForm({
    quantity: Math.max(1, props.truckSummary.exchange_empty_collected || 1),
    driver_id: props.truckSummary.driver_id,
});

watch(() => props.truckSummary.exchange_empty_collected, (val) => {
    receiveForm.quantity = val > 0 ? val : 1;
    receiveForm.driver_id = props.truckSummary.driver_id;
});

const submitReceiveEmpties = () => {
    if (receiveForm.processing || props.truckSummary.exchange_empty_collected <= 0) return;
    receiveForm.quantity = clampQty(receiveForm.quantity, props.truckSummary.exchange_empty_collected);
    receiveForm.driver_id = props.truckSummary.driver_id;
    receiveForm.post(route('planta.cambios.receive-empties'), {
        preserveScroll: true,
    });
};

// =========================================================================
// ACCIÓN 2: LLENAR CAMBIOS EN PLANTA (1 CLIC)
// =========================================================================
const fillForm = useForm({
    quantity: Math.max(1, Math.min(10, props.balances.exchange_empty_available || 1)),
});

watch(() => props.balances.exchange_empty_available, (val) => {
    fillForm.quantity = val > 0 ? Math.min(fillForm.quantity || val, val) : 1;
});

const submitFill = () => {
    if (fillForm.processing || props.balances.exchange_empty_available <= 0) return;
    fillForm.quantity = clampQty(fillForm.quantity, props.balances.exchange_empty_available);
    fillForm.post(route('planta.cambios.fill'), {
        preserveScroll: true,
    });
};

// =========================================================================
// ACCIÓN 3: SUBIR LLENOS AL CAMIÓN (1 CLIC)
// =========================================================================
const loadForm = useForm({
    quantity: Math.max(1, Math.min(10, props.balances.exchange_full_ready || 1)),
    driver_id: props.truckSummary.driver_id,
});

watch(() => props.balances.exchange_full_ready, (val) => {
    loadForm.quantity = val > 0 ? Math.min(loadForm.quantity || val, val) : 1;
    loadForm.driver_id = props.truckSummary.driver_id;
});

const submitLoadTruck = () => {
    if (loadForm.processing || props.balances.exchange_full_ready <= 0) return;
    loadForm.quantity = clampQty(loadForm.quantity, props.balances.exchange_full_ready);
    loadForm.driver_id = props.truckSummary.driver_id;
    loadForm.post(route('planta.cambios.load-truck'), {
        preserveScroll: true,
    });
};

// =========================================================================
// CONTEO INICIAL (SOLO SI ESTÁ PENDIENTE)
// =========================================================================
const initialCountForm = useForm({
    empty_count: 0,
    full_count: 0,
    notes: '',
});

const submitInitialCount = () => {
    if (initialCountForm.processing) return;
    initialCountForm.post(route('planta.inventory.initial-count'), {
        preserveScroll: true,
    });
};

// =========================================================================
// AJUSTAR / REINICIAR CONTEO COMPLETO (PLANTA + CAMIÓN)
// =========================================================================
const showRecountModal = ref(false);
const recountForm = useForm({
    empty_count: props.balances.exchange_empty_available ?? 0,
    washing_count: props.balances.exchange_washing_filling ?? 0,
    full_count: props.balances.exchange_full_ready ?? 0,
    truck_full_count: props.truckSummary.exchange_full_available ?? 0,
    truck_empty_count: props.truckSummary.exchange_empty_collected ?? 0,
    reason: 'Ajuste de inventario físico',
    notes: '',
    sync_target: false,
});

const openRecountModal = () => {
    recountForm.empty_count = Number(props.balances.exchange_empty_available ?? 0);
    recountForm.washing_count = Number(props.balances.exchange_washing_filling ?? 0);
    recountForm.full_count = Number(props.balances.exchange_full_ready ?? 0);
    recountForm.truck_full_count = Number(props.truckSummary.exchange_full_available ?? 0);
    recountForm.truck_empty_count = Number(props.truckSummary.exchange_empty_collected ?? 0);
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
    return (
        Math.max(0, Number(recountForm.empty_count || 0)) +
        Math.max(0, Number(recountForm.washing_count || 0)) +
        Math.max(0, Number(recountForm.full_count || 0)) +
        Number(props.balances.exchange_full_reserved || 0)
    );
});

const recountTruckTotal = computed(() => {
    return (
        Math.max(0, Number(recountForm.truck_full_count || 0)) +
        Math.max(0, Number(recountForm.truck_empty_count || 0))
    );
});

const recountActiveTotal = computed(() => recountPlantTotal.value + recountTruckTotal.value);

const submitRecount = () => {
    if (recountForm.processing) return;
    recountForm.post(route('planta.inventory.reconcile'), {
        preserveScroll: true,
        onSuccess: () => {
            showRecountModal.value = false;
        },
    });
};

// =========================================================================
// SUMAR NUEVOS (SOLO ADMINISTRADOR)
// =========================================================================
const showNewBottlesModal = ref(false);
const newBottlesForm = useForm({
    quantity: 2,
    bottle_condition: 'empty',
    reason: 'Compra de lote nuevo',
    notes: '',
    sync_target: true,
});

const openNewBottlesModal = () => {
    newBottlesForm.quantity = 2;
    newBottlesForm.bottle_condition = 'empty';
    newBottlesForm.reason = 'Compra de lote nuevo';
    newBottlesForm.notes = '';
    newBottlesForm.sync_target = true;
    newBottlesForm.clearErrors();
    showNewBottlesModal.value = true;
};

const submitNewBottles = () => {
    if (newBottlesForm.processing) return;
    newBottlesForm.post(route('admin.exchange-inventory.new-bottles.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showNewBottlesModal.value = false;
        },
    });
};

// =========================================================================
// REPORTAR DAÑADO O SIN LOCALIZAR
// =========================================================================
const showInconvenienceModal = ref(false);
const inconvenienceForm = useForm({
    quantity: 1,
    origin_stage: 'plant_empty',
    reason: 'rotura',
    location_status: 'separado',
    notes: '',
});

const openInconvenienceModal = () => {
    inconvenienceForm.quantity = 1;
    inconvenienceForm.origin_stage = props.balances.exchange_empty_available > 0 ? 'plant_empty' : 'plant_full';
    inconvenienceForm.reason = 'rotura';
    inconvenienceForm.location_status = 'separado';
    inconvenienceForm.notes = '';
    inconvenienceForm.clearErrors();
    showInconvenienceModal.value = true;
};

const submitInconvenience = () => {
    if (inconvenienceForm.processing) return;
    inconvenienceForm.post(route('planta.cambios.report-inconvenience'), {
        preserveScroll: true,
        onSuccess: () => {
            showInconvenienceModal.value = false;
        },
    });
};

const getMovementMeta = (type) => {
    switch (type) {
        case 'truck_unload_exchange':
            return { label: 'Vacíos recibidos', badge: 'bg-[#0891B2] text-white border-transparent', iconBg: 'bg-[#0891B2] text-white', qtyClass: 'text-[#0891B2]', kind: 'receive' };
        case 'plant_washing_finished':
            return { label: 'Llenado en planta', badge: 'bg-[#2B95E0] text-white border-transparent', iconBg: 'bg-[#2B95E0] text-white', qtyClass: 'text-[#2B95E0]', kind: 'fill' };
        case 'truck_load_exchange':
            return { label: 'Subida a camión', badge: 'bg-[#0C2D48] text-white border-transparent', iconBg: 'bg-[#0C2D48] text-white', qtyClass: 'text-[#0C2D48]', kind: 'load' };
        case 'plant_washing_started':
            return { label: 'Inicio de lavado', badge: 'bg-[#2B95E0] text-white border-transparent', iconBg: 'bg-[#2B95E0] text-white', qtyClass: 'text-[#2B95E0]', kind: 'wash' };
        case 'plant_physical_recount':
            return { label: 'Ajuste / reinicio', badge: 'bg-[#0C2D48] text-white border-transparent', iconBg: 'bg-[#0C2D48] text-white', qtyClass: 'text-[#0C2D48]', kind: 'other' };
        case 'exchange_new_entry':
            return { label: 'Alta de nuevos', badge: 'bg-[#0891B2] text-white border-transparent', iconBg: 'bg-[#0891B2] text-white', qtyClass: 'text-[#0891B2]', kind: 'fill' };
        default:
            return { label: 'Movimiento', badge: 'bg-[#475569] text-white border-transparent', iconBg: 'bg-[#475569] text-white', qtyClass: 'text-[#0C2D48]', kind: 'other' };
    }
};

const activeMobileStep = ref(
    props.truckSummary.exchange_empty_collected > 0
        ? 'receive'
        : props.balances.exchange_empty_available > 0
            ? 'fill'
            : 'load'
);
const showActionsSheet = ref(false);
const showMobileMovements = ref(false);

const handleModalEscape = (e) => {
    if (e.key !== 'Escape') return;
    if (showActionsSheet.value) showActionsSheet.value = false;
    else if (showInconvenienceModal.value) showInconvenienceModal.value = false;
    else if (showRecountModal.value) showRecountModal.value = false;
    else if (showNewBottlesModal.value) showNewBottlesModal.value = false;
};

onMounted(() => window.addEventListener('keydown', handleModalEscape));
onUnmounted(() => window.removeEventListener('keydown', handleModalEscape));

useAutoRefreshOnFocus(
    ['balances', 'truckSummary', 'supervisionSummary', 'recentExchangeMovements', 'initialCountPending'],
    {
        shouldSkip: () =>
            showRecountModal.value ||
            showNewBottlesModal.value ||
            showInconvenienceModal.value ||
            receiveForm.processing ||
            fillForm.processing ||
            loadForm.processing,
    }
);
</script>

<template>
    <Head title="Cambios 20L" />

    <AuthenticatedLayout>
        <div class="planta-page bg-[#EBF3FA] min-h-full pb-28 md:pb-12">
            <!-- Encabezado sólido marino profundo -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0C2D48] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(12,45,72,0.45)]">
                <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.05em] text-[#7CC4F8]">
                            Planta · Circuito de envases
                        </p>
                        <h1 class="planta-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                            Cambios 20 L
                        </h1>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <!-- Móvil: menú único ⋯ -->
                        <button
                            type="button"
                            @click="showActionsSheet = true"
                            class="sm:hidden h-10 w-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center cursor-pointer transition"
                            aria-label="Más acciones"
                        >
                            <MoreHorizontal class="w-4 h-4" />
                        </button>

                        <!-- Escritorio -->
                        <Link
                            :href="route('planta.incidents.index')"
                            class="hidden sm:inline-flex items-center justify-center gap-1.5 px-3.5 h-10 rounded-full bg-[#D97706] hover:bg-[#B45309] text-white text-xs font-bold transition shadow-sm"
                        >
                            <AlertTriangle class="w-3.5 h-3.5" />
                            <span>Incidencias</span>
                        </Link>

                        <button
                            type="button"
                            @click="openRecountModal"
                            class="hidden sm:inline-flex items-center justify-center gap-1.5 px-3.5 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-bold transition cursor-pointer"
                        >
                            <Pencil class="w-3.5 h-3.5 text-[#7CC4F8]" />
                            <span>Ajustar</span>
                        </button>

                        <button
                            v-if="isAdmin"
                            type="button"
                            @click="openNewBottlesModal"
                            class="hidden sm:inline-flex items-center justify-center gap-1.5 px-4 h-10 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-xs font-bold transition cursor-pointer shadow-sm"
                        >
                            <Plus class="w-3.5 h-3.5" />
                            <span>Sumar nuevos</span>
                        </button>
                    </div>
                </div>
            </header>

            <div class="py-5 sm:py-6 max-w-6xl mx-auto px-3.5 sm:px-6 lg:px-8 space-y-4 sm:space-y-5">

            <!-- Alerta de error de negocio -->
            <div
                v-if="formError"
                class="px-4 py-3.5 rounded-[20px] bg-white border-2 border-[#C91F47] text-[#0C2D48] flex items-center gap-3 shadow-sm"
                role="alert"
            >
                <div class="h-9 w-9 rounded-xl bg-[#C91F47] text-white flex items-center justify-center shrink-0">
                    <AlertTriangle class="w-4 h-4" />
                </div>
                <p class="text-sm font-bold text-[#C91F47] flex-1">{{ formError }}</p>
            </div>

            <!-- ===================================================================== -->
            <!-- CONTEO INICIAL FÍSICO (COMPACTO, SOLO SI ESTÁ PENDIENTE)              -->
            <!-- ===================================================================== -->
            <div
                v-if="initialCountPending"
                class="bg-white rounded-[22px] border border-[#D4E4F4] p-4 sm:p-5 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.16)]"
            >
                <form @submit.prevent="submitInitialCount" class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="h-10 w-10 rounded-xl bg-[#0C2D48] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <ClipboardCheck class="w-5 h-5" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="planta-display text-sm font-bold text-[#0C2D48]">Conteo inicial físico en Planta</h2>
                                <span class="px-2.5 py-0.5 rounded-full bg-[#D97706] text-white text-[10px] font-bold uppercase tracking-wider">
                                    Pendiente
                                </span>
                            </div>
                            <p class="text-xs text-[#5A7490] mt-0.5">
                                Captura cuántos botellones hay físicamente en Planta hoy para fijar el inventario base.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-2.5 shrink-0">
                        <div class="w-full sm:w-36">
                            <label class="block text-[11px] font-bold text-[#5A7490] mb-1">Vacíos en planta</label>
                            <input
                                v-model.number="initialCountForm.empty_count"
                                type="number"
                                min="0"
                                required
                                class="w-full rounded-xl bg-[#F4F9FD] focus:bg-white border-[#BFD6EC] text-sm font-bold text-[#0C2D48] focus:border-[#0891B2] focus:ring-[#0891B2]/20 tabular-nums py-2"
                            />
                        </div>
                        <div class="w-full sm:w-36">
                            <label class="block text-[11px] font-bold text-[#5A7490] mb-1">Llenos en planta</label>
                            <input
                                v-model.number="initialCountForm.full_count"
                                type="number"
                                min="0"
                                required
                                class="w-full rounded-xl bg-[#F4F9FD] focus:bg-white border-[#BFD6EC] text-sm font-bold text-[#0C2D48] focus:border-[#0891B2] focus:ring-[#0891B2]/20 tabular-nums py-2"
                            />
                        </div>
                        <button
                            type="submit"
                            :disabled="initialCountForm.processing"
                            class="min-h-[40px] px-5 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-xs font-bold transition-colors cursor-pointer whitespace-nowrap disabled:opacity-50 shadow-sm"
                        >
                            {{ initialCountForm.processing ? 'Guardando...' : 'Guardar conteo' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- ===================================================================== -->
            <!-- 1. RESUMEN COMPACTO EN MÓVIL + 3 TARJETAS EN ESCRITORIO               -->
            <!-- ===================================================================== -->
            <!-- Móvil: 1 sola barra sólida marino con 3 cifras de alto contraste -->
            <div class="sm:hidden bg-[#0C2D48] text-white rounded-[22px] p-3.5 grid grid-cols-3 divide-x divide-white/15 text-center shadow-sm">
                <div class="px-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Vacíos Planta</span>
                    <span class="planta-display text-xl font-bold text-[#38BDF8] tabular-nums mt-0.5 block">{{ balances.exchange_empty_available }}</span>
                </div>
                <div class="px-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Llenos listos</span>
                    <span class="planta-display text-xl font-bold text-white tabular-nums mt-0.5 block">{{ balances.exchange_full_ready }}</span>
                </div>
                <div class="px-1">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Camión (V/Ll)</span>
                    <span class="planta-display text-xl font-bold text-[#7CC4F8] tabular-nums mt-0.5 block">{{ truckSummary.exchange_empty_collected }}/{{ truckSummary.exchange_full_available }}</span>
                </div>
            </div>

            <!-- Escritorio/Tablet: 3 tarjetas limpias (1 Hero marino + 2 blancas) -->
            <div class="hidden sm:grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Total Circuito (Hero oscuro) -->
                <div class="bg-[#0C2D48] text-white rounded-[22px] p-5 flex flex-col justify-between gap-3 shadow-[0_10px_24px_-14px_rgba(12,45,72,0.5)]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#7CC4F8]">Total en circuito</span>
                        <span class="w-9 h-9 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0">
                            <Scale class="w-4 h-4" />
                        </span>
                    </div>
                    <div class="space-y-2.5">
                        <div class="flex items-baseline gap-2">
                            <span class="planta-display text-3xl font-extrabold text-white tracking-tight tabular-nums leading-none">
                                {{ activeTotal }}
                            </span>
                            <span v-if="isAdmin" class="text-xs font-semibold text-white/75 tabular-nums">
                                / {{ targetQuantity }} meta
                            </span>
                            <span v-else class="text-xs font-semibold text-white/75">
                                botellones
                            </span>
                        </div>

                        <div v-if="isAdmin" class="space-y-1.5 pt-2 border-t border-white/15">
                            <div class="flex items-center justify-between text-[11px] font-bold">
                                <span :class="isTargetExact ? 'text-[#7DD3FC]' : 'text-[#FBBF24]'">
                                    <template v-if="isTargetExact">Cuadra al 100% con la meta</template>
                                    <template v-else-if="targetDifference < 0">Faltan {{ Math.abs(targetDifference) }} para la meta</template>
                                    <template v-else>+{{ targetDifference }} sobre la meta</template>
                                </span>
                                <span class="text-white/80 tabular-nums">{{ targetProgressPct }}%</span>
                            </div>
                            <div class="h-1.5 w-full rounded-full bg-white/15 overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-300"
                                    :class="isTargetExact ? 'bg-[#0891B2]' : 'bg-[#D97706]'"
                                    :style="{ width: `${targetProgressPct}%` }"
                                ></div>
                            </div>
                        </div>
                        <div v-else class="flex items-center justify-between pt-2 border-t border-white/15 text-xs text-white/75">
                            <span>Planta {{ plantTotal }} + Camión {{ truckTotal }}</span>
                            <button type="button" @click="openRecountModal" class="font-bold text-[#7CC4F8] hover:text-white cursor-pointer">
                                Ajustar
                            </button>
                        </div>
                    </div>
                </div>

                <!-- En Planta -->
                <div class="bg-white rounded-[22px] border border-[#D4E4F4] p-5 flex flex-col justify-between gap-3 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">En Planta</span>
                        <span class="w-9 h-9 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <Factory class="w-4 h-4" />
                        </span>
                    </div>
                    <div class="space-y-2.5">
                        <div class="planta-display text-3xl font-extrabold text-[#0C2D48] tracking-tight tabular-nums leading-none">
                            {{ plantTotal }}
                        </div>
                        <div class="flex items-center gap-2 pt-2 border-t border-[#EBF3FA] text-xs font-bold tabular-nums">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48]">
                                {{ balances.exchange_empty_available }} vacíos
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#0891B2] text-white">
                                {{ balances.exchange_full_ready }} llenos
                            </span>
                        </div>
                    </div>
                </div>

                <!-- En Camión -->
                <div class="bg-white rounded-[22px] border border-[#D4E4F4] p-5 flex flex-col justify-between gap-3 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">En Camión</span>
                        <span class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <Truck class="w-4 h-4" />
                        </span>
                    </div>
                    <div class="space-y-2.5">
                        <div class="planta-display text-3xl font-extrabold text-[#0C2D48] tracking-tight tabular-nums leading-none">
                            {{ truckTotal }}
                        </div>
                        <div class="flex items-center gap-2 pt-2 border-t border-[#EBF3FA] text-xs font-bold tabular-nums">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#2B95E0] text-white">
                                {{ truckSummary.exchange_full_available }} llenos
                            </span>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48]">
                                {{ truckSummary.exchange_empty_collected }} vacíos
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- 2. FLUJO EN 3 PASOS: PESTAÑAS EN MÓVIL · 3 COLUMNAS EN DESKTOP        -->
            <!-- ===================================================================== -->
            <!-- Pestañas segmentadas para operar 1 paso a la vez en celular -->
            <div class="lg:hidden bg-white rounded-full border border-[#D4E4F4] p-1 shadow-sm grid grid-cols-3 gap-1">
                <button
                    type="button"
                    @click="activeMobileStep = 'receive'"
                    class="planta-display py-2 px-2 rounded-full text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1"
                    :class="activeMobileStep === 'receive' ? 'bg-[#0891B2] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                >
                    <span class="truncate">1. Recibir</span>
                    <span
                        class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                        :class="activeMobileStep === 'receive' ? 'bg-white/25 text-white' : 'bg-[#E6F7FA] text-[#0891B2]'"
                    >
                        {{ truckSummary.exchange_empty_collected }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="activeMobileStep = 'fill'"
                    class="planta-display py-2 px-2 rounded-full text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1"
                    :class="activeMobileStep === 'fill' ? 'bg-[#2B95E0] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                >
                    <span class="truncate">2. Llenar</span>
                    <span
                        class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                        :class="activeMobileStep === 'fill' ? 'bg-white/25 text-white' : 'bg-[#EBF4FC] text-[#2B95E0]'"
                    >
                        {{ balances.exchange_empty_available }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="activeMobileStep = 'load'"
                    class="planta-display py-2 px-2 rounded-full text-xs font-bold transition cursor-pointer flex items-center justify-center gap-1"
                    :class="activeMobileStep === 'load' ? 'bg-[#0C2D48] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                >
                    <span class="truncate">3. Subir</span>
                    <span
                        class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                        :class="activeMobileStep === 'load' ? 'bg-white/25 text-white' : 'bg-[#EBF4FC] text-[#0C2D48]'"
                    >
                        {{ balances.exchange_full_ready }}
                    </span>
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 items-stretch">

                <!-- PASO 1: RECIBIR VACÍOS DEL CAMIÓN -->
                <div
                    class="rounded-[22px] border bg-white flex-col overflow-hidden shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] transition"
                    :class="[
                        activeMobileStep === 'receive' ? 'flex' : 'hidden lg:flex',
                        truckSummary.exchange_empty_collected > 0 ? 'border-[#A5F3FC]' : 'border-[#D4E4F4]'
                    ]"
                >
                    <div class="px-5 py-4 border-b border-[#EBF3FA] flex items-center justify-between gap-3 bg-white">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-10 w-10 rounded-2xl bg-[#0891B2] text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-sm planta-display">
                                1
                            </div>
                            <div class="min-w-0">
                                <h2 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48] truncate">Recibir vacíos</h2>
                                <p class="text-[11px] font-medium text-[#64748B] flex items-center gap-1 truncate">
                                    <span>Camión</span>
                                    <ArrowRight class="w-3 h-3 shrink-0" />
                                    <span>Planta</span>
                                </p>
                            </div>
                        </div>

                        <span
                            class="px-2.5 py-1 rounded-full text-xs font-bold tabular-nums shrink-0"
                            :class="truckSummary.exchange_empty_collected > 0 ? 'bg-[#0891B2] text-white' : 'bg-[#F4F9FD] border border-[#D4E4F4] text-[#64748B]'"
                        >
                            {{ truckSummary.exchange_empty_collected }} disp.
                        </span>
                    </div>

                    <form @submit.prevent="submitReceiveEmpties" class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-4">
                        <div class="rounded-2xl bg-[#F0F6FC] border border-[#D4E4F4] p-4 space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="receive-qty" class="text-xs font-bold text-[#0C2D48]">
                                    Cantidad a recibir
                                </label>
                                <button
                                    v-if="truckSummary.exchange_empty_collected > 0"
                                    type="button"
                                    @click="receiveForm.quantity = truckSummary.exchange_empty_collected"
                                    class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-white text-[#0891B2] border border-[#A5F3FC] hover:bg-[#E6F7FA] transition cursor-pointer"
                                >
                                    Todos ({{ truckSummary.exchange_empty_collected }})
                                </button>
                            </div>

                            <div class="flex items-center justify-center gap-3">
                                <button
                                    type="button"
                                    @click="receiveForm.quantity = Math.max(1, (Number(receiveForm.quantity) || 1) - 1)"
                                    :disabled="receiveForm.quantity <= 1 || truckSummary.exchange_empty_collected <= 0 || receiveForm.processing"
                                    class="h-12 w-12 rounded-full bg-[#0C2D48] hover:bg-[#144063] text-white shadow-sm active:scale-95 transition flex items-center justify-center disabled:opacity-30 disabled:pointer-events-none cursor-pointer shrink-0"
                                    aria-label="Restar vacío"
                                >
                                    <Minus class="w-4 h-4" />
                                </button>

                                <div class="flex-1 max-w-[128px] rounded-2xl bg-white border-2 border-[#BFD6EC] focus-within:border-[#0891B2] px-2.5 py-2 transition">
                                    <input
                                        id="receive-qty"
                                        v-model.number="receiveForm.quantity"
                                        type="number"
                                        inputmode="numeric"
                                        min="1"
                                        :max="Math.max(1, truckSummary.exchange_empty_collected)"
                                        :disabled="truckSummary.exchange_empty_collected <= 0"
                                        class="planta-display no-spinners w-full text-center text-2xl font-bold text-[#0C2D48] bg-transparent border-0 p-0 focus:ring-0 focus:outline-none tabular-nums disabled:text-[#94A3B8]"
                                    />
                                </div>

                                <button
                                    type="button"
                                    @click="receiveForm.quantity = Math.min(Math.max(1, truckSummary.exchange_empty_collected), (Number(receiveForm.quantity) || 1) + 1)"
                                    :disabled="receiveForm.quantity >= truckSummary.exchange_empty_collected || truckSummary.exchange_empty_collected <= 0 || receiveForm.processing"
                                    class="h-12 w-12 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white shadow-sm active:scale-95 transition flex items-center justify-center disabled:opacity-30 disabled:pointer-events-none cursor-pointer shrink-0"
                                    aria-label="Sumar vacío"
                                >
                                    <Plus class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="receiveForm.processing || truckSummary.exchange_empty_collected <= 0"
                            class="planta-display w-full min-h-[48px] px-4 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white font-bold text-sm flex items-center justify-center gap-2 transition cursor-pointer shadow-sm disabled:bg-[#DCE7F2] disabled:text-[#64748B] disabled:shadow-none disabled:cursor-not-allowed"
                        >
                            <Loader2 v-if="receiveForm.processing" class="w-4 h-4 animate-spin" />
                            <ArrowDownToLine v-else class="w-4 h-4" />
                            <span class="tabular-nums">
                                {{ truckSummary.exchange_empty_collected > 0 ? `Recibir ${receiveForm.quantity} vacío(s)` : 'Sin vacíos en camión' }}
                            </span>
                        </button>
                    </form>
                </div>

                <!-- PASO 2: LLENAR CAMBIOS EN PLANTA -->
                <div
                    class="rounded-[22px] border bg-white flex-col overflow-hidden shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] transition"
                    :class="[
                        activeMobileStep === 'fill' ? 'flex' : 'hidden lg:flex',
                        balances.exchange_empty_available > 0 ? 'border-[#BAE6FD]' : 'border-[#D4E4F4]'
                    ]"
                >
                    <div class="px-5 py-4 border-b border-[#EBF3FA] flex items-center justify-between gap-3 bg-white">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-10 w-10 rounded-2xl bg-[#2B95E0] text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-sm planta-display">
                                2
                            </div>
                            <div class="min-w-0">
                                <h2 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48] truncate">Llenar cambios</h2>
                                <p class="text-[11px] font-medium text-[#64748B] flex items-center gap-1 truncate">
                                    <span>Vacíos</span>
                                    <ArrowRight class="w-3 h-3 shrink-0" />
                                    <span>Llenos en Planta</span>
                                </p>
                            </div>
                        </div>

                        <span
                            class="px-2.5 py-1 rounded-full text-xs font-bold tabular-nums shrink-0"
                            :class="balances.exchange_empty_available > 0 ? 'bg-[#2B95E0] text-white' : 'bg-[#F4F9FD] border border-[#D4E4F4] text-[#64748B]'"
                        >
                            {{ balances.exchange_empty_available }} vacíos
                        </span>
                    </div>

                    <form @submit.prevent="submitFill" class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-4">
                        <div class="rounded-2xl bg-[#F0F6FC] border border-[#D4E4F4] p-4 space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="fill-qty" class="text-xs font-bold text-[#0C2D48]">
                                    Cantidad llenada
                                </label>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        v-for="preset in [5, 10]"
                                        :key="preset"
                                        v-show="balances.exchange_empty_available >= preset"
                                        type="button"
                                        @click="fillForm.quantity = preset"
                                        class="text-xs font-bold px-2.5 py-0.5 rounded-full border transition cursor-pointer"
                                        :class="fillForm.quantity === preset
                                            ? 'bg-[#2B95E0] text-white border-[#2B95E0]'
                                            : 'bg-white text-[#0C2D48] border-[#BFD6EC] hover:border-[#2B95E0]'"
                                    >
                                        {{ preset }}
                                    </button>
                                    <button
                                        v-if="balances.exchange_empty_available > 0"
                                        type="button"
                                        @click="fillForm.quantity = balances.exchange_empty_available"
                                        class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-white text-[#2B95E0] border border-[#BAE6FD] hover:bg-[#E6F4FD] transition cursor-pointer"
                                    >
                                        Todos
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center justify-center gap-3">
                                <button
                                    type="button"
                                    @click="fillForm.quantity = Math.max(1, (Number(fillForm.quantity) || 1) - 1)"
                                    :disabled="fillForm.quantity <= 1 || balances.exchange_empty_available <= 0 || fillForm.processing"
                                    class="h-12 w-12 rounded-full bg-[#0C2D48] hover:bg-[#144063] text-white shadow-sm active:scale-95 transition flex items-center justify-center disabled:opacity-30 disabled:pointer-events-none cursor-pointer shrink-0"
                                    aria-label="Restar llenado"
                                >
                                    <Minus class="w-4 h-4" />
                                </button>

                                <div class="flex-1 max-w-[128px] rounded-2xl bg-white border-2 border-[#BFD6EC] focus-within:border-[#2B95E0] px-2.5 py-2 transition">
                                    <input
                                        id="fill-qty"
                                        v-model.number="fillForm.quantity"
                                        type="number"
                                        inputmode="numeric"
                                        min="1"
                                        :max="Math.max(1, balances.exchange_empty_available)"
                                        :disabled="balances.exchange_empty_available <= 0"
                                        class="planta-display no-spinners w-full text-center text-2xl font-bold text-[#0C2D48] bg-transparent border-0 p-0 focus:ring-0 focus:outline-none tabular-nums disabled:text-[#94A3B8]"
                                    />
                                </div>

                                <button
                                    type="button"
                                    @click="fillForm.quantity = Math.min(Math.max(1, balances.exchange_empty_available), (Number(fillForm.quantity) || 1) + 1)"
                                    :disabled="fillForm.quantity >= balances.exchange_empty_available || balances.exchange_empty_available <= 0 || fillForm.processing"
                                    class="h-12 w-12 rounded-full bg-[#2B95E0] hover:bg-[#1E7EC4] text-white shadow-sm active:scale-95 transition flex items-center justify-center disabled:opacity-30 disabled:pointer-events-none cursor-pointer shrink-0"
                                    aria-label="Sumar llenado"
                                >
                                    <Plus class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="fillForm.processing || balances.exchange_empty_available <= 0"
                            class="planta-display w-full min-h-[48px] px-4 rounded-full bg-[#2B95E0] hover:bg-[#1E7EC4] text-white font-bold text-sm flex items-center justify-center gap-2 transition cursor-pointer shadow-sm disabled:bg-[#DCE7F2] disabled:text-[#64748B] disabled:shadow-none disabled:cursor-not-allowed"
                        >
                            <Loader2 v-if="fillForm.processing" class="w-4 h-4 animate-spin" />
                            <Droplets v-else class="w-4 h-4" />
                            <span class="tabular-nums">
                                {{ balances.exchange_empty_available > 0 ? `Llenar ${fillForm.quantity} botellón(es)` : 'En espera de vacíos' }}
                            </span>
                        </button>
                    </form>
                </div>

                <!-- PASO 3: SUBIR LLENOS AL CAMIÓN -->
                <div
                    class="rounded-[22px] border bg-white flex-col overflow-hidden shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] transition"
                    :class="[
                        activeMobileStep === 'load' ? 'flex' : 'hidden lg:flex',
                        balances.exchange_full_ready > 0 ? 'border-[#A7F3D0]' : 'border-[#D4E4F4]'
                    ]"
                >
                    <div class="px-5 py-4 border-b border-[#EBF3FA] flex items-center justify-between gap-3 bg-white">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-10 w-10 rounded-2xl bg-[#10B981] text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-sm planta-display">
                                3
                            </div>
                            <div class="min-w-0">
                                <h2 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48] truncate">Subir al camión</h2>
                                <p class="text-[11px] font-medium text-[#64748B] flex items-center gap-1 truncate">
                                    <span>Planta</span>
                                    <ArrowRight class="w-3 h-3 shrink-0" />
                                    <span class="truncate">{{ truckSummary.driver_name }}</span>
                                </p>
                            </div>
                        </div>

                        <span
                            class="px-2.5 py-1 rounded-full text-xs font-bold tabular-nums shrink-0"
                            :class="balances.exchange_full_ready > 0 ? 'bg-[#0C2D48] text-white' : 'bg-[#F4F9FD] border border-[#D4E4F4] text-[#64748B]'"
                        >
                            {{ balances.exchange_full_ready }} llenos
                        </span>
                    </div>

                    <form @submit.prevent="submitLoadTruck" class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-4">
                        <div class="rounded-2xl bg-[#F0F6FC] border border-[#D4E4F4] p-4 space-y-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <label for="load-qty" class="text-xs font-bold text-[#0C2D48]">
                                    Cantidad para camión
                                </label>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        v-for="preset in [5, 10]"
                                        :key="preset"
                                        v-show="balances.exchange_full_ready >= preset"
                                        type="button"
                                        @click="loadForm.quantity = preset"
                                        class="text-xs font-bold px-2.5 py-0.5 rounded-full border transition cursor-pointer"
                                        :class="loadForm.quantity === preset
                                            ? 'bg-[#10B981] text-white border-[#10B981]'
                                            : 'bg-white text-[#0C2D48] border-[#BFD6EC] hover:border-[#10B981]'"
                                    >
                                        {{ preset }}
                                    </button>
                                    <button
                                        v-if="balances.exchange_full_ready > 0"
                                        type="button"
                                        @click="loadForm.quantity = balances.exchange_full_ready"
                                        class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-white text-[#059669] border border-[#A7F3D0] hover:bg-[#ECFDF5] transition cursor-pointer"
                                    >
                                        Todos
                                    </button>
                                </div>
                            </div>

                            <div class="flex items-center justify-center gap-3">
                                <button
                                    type="button"
                                    @click="loadForm.quantity = Math.max(1, (Number(loadForm.quantity) || 1) - 1)"
                                    :disabled="loadForm.quantity <= 1 || balances.exchange_full_ready <= 0 || loadForm.processing"
                                    class="h-12 w-12 rounded-full bg-[#0C2D48] hover:bg-[#144063] text-white shadow-sm active:scale-95 transition flex items-center justify-center disabled:opacity-30 disabled:pointer-events-none cursor-pointer shrink-0"
                                    aria-label="Restar carga"
                                >
                                    <Minus class="w-4 h-4" />
                                </button>

                                <div class="flex-1 max-w-[128px] rounded-2xl bg-white border-2 border-[#BFD6EC] focus-within:border-[#10B981] px-2.5 py-2 transition">
                                    <input
                                        id="load-qty"
                                        v-model.number="loadForm.quantity"
                                        type="number"
                                        inputmode="numeric"
                                        min="1"
                                        :max="Math.max(1, balances.exchange_full_ready)"
                                        :disabled="balances.exchange_full_ready <= 0"
                                        class="planta-display no-spinners w-full text-center text-2xl font-bold text-[#0C2D48] bg-transparent border-0 p-0 focus:ring-0 focus:outline-none tabular-nums disabled:text-[#94A3B8]"
                                    />
                                </div>

                                <button
                                    type="button"
                                    @click="loadForm.quantity = Math.min(Math.max(1, balances.exchange_full_ready), (Number(loadForm.quantity) || 1) + 1)"
                                    :disabled="loadForm.quantity >= balances.exchange_full_ready || balances.exchange_full_ready <= 0 || loadForm.processing"
                                    class="h-12 w-12 rounded-full bg-[#10B981] hover:bg-[#059669] text-white shadow-sm active:scale-95 transition flex items-center justify-center disabled:opacity-30 disabled:pointer-events-none cursor-pointer shrink-0"
                                    aria-label="Sumar carga"
                                >
                                    <Plus class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <button
                            type="submit"
                            :disabled="loadForm.processing || balances.exchange_full_ready <= 0"
                            class="planta-display w-full min-h-[48px] px-4 rounded-full bg-[#10B981] hover:bg-[#059669] text-white font-bold text-sm flex items-center justify-center gap-2 transition cursor-pointer shadow-sm disabled:bg-[#DCE7F2] disabled:text-[#64748B] disabled:shadow-none disabled:cursor-not-allowed"
                        >
                            <Loader2 v-if="loadForm.processing" class="w-4 h-4 animate-spin" />
                            <ArrowUpFromLine v-else class="w-4 h-4" />
                            <span class="tabular-nums">
                                {{ balances.exchange_full_ready > 0 ? `Subir ${loadForm.quantity} al camión` : 'Sin llenos listos' }}
                            </span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- ===================================================================== -->
            <!-- 3. HISTORIAL RECIENTE DE MOVIMIENTOS                                  -->
            <!-- ===================================================================== -->
            <div class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] overflow-hidden">
                <div class="px-5 py-4 border-b border-[#EBF3FA] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#0C2D48] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <Activity class="w-4 h-4" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48]">Movimientos recientes</h2>
                            <p class="text-[11px] text-[#64748B] truncate">Entradas, llenados y cargas de cambios</p>
                        </div>
                    </div>

                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#EBF4FC] text-[#0C2D48] border border-[#D4E4F4] tabular-nums shrink-0 whitespace-nowrap">
                        {{ recentExchangeMovements.length }}
                    </span>
                </div>

                <!-- Estado vacío compacto -->
                <div v-if="recentExchangeMovements.length === 0" class="py-8 px-5 flex flex-col sm:flex-row items-center justify-center gap-3 text-center sm:text-left">
                    <div class="h-11 w-11 rounded-2xl bg-[#EBF4FC] text-[#2B95E0] flex items-center justify-center shrink-0">
                        <RefreshCw class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="planta-display text-sm font-bold text-[#0C2D48]">Sin movimientos registrados</h3>
                        <p class="text-xs text-[#64748B] mt-0.5">
                            Cuando recibas vacíos, llenes o subas al camión, aparecerán aquí.
                        </p>
                    </div>
                </div>

                <template v-else>
                    <!-- Tabla escritorio/tablet -->
                    <div class="hidden sm:block overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-[#F4F9FD] border-b border-[#EBF3FA] text-xs font-bold text-[#64748B]">
                                    <th class="py-3 px-5">Fecha</th>
                                    <th class="py-3 px-4">Movimiento</th>
                                    <th class="py-3 px-4">Cantidad</th>
                                    <th class="py-3 px-5">Detalle</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EBF3FA] text-sm">
                                <tr v-for="mov in recentExchangeMovements" :key="mov.id" class="hover:bg-[#F7FBFF] transition-colors">
                                    <td class="py-3 px-5 whitespace-nowrap text-xs text-[#64748B] tabular-nums">
                                        {{ mov.date }}
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span :class="['inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-xs font-bold', getMovementMeta(mov.type).badge]">
                                            <ArrowDownToLine v-if="getMovementMeta(mov.type).kind === 'receive'" class="w-3 h-3" />
                                            <Droplets v-else-if="getMovementMeta(mov.type).kind === 'fill'" class="w-3 h-3" />
                                            <ArrowUpFromLine v-else-if="getMovementMeta(mov.type).kind === 'load'" class="w-3 h-3" />
                                            <Check v-else class="w-3 h-3" />
                                            {{ getMovementMeta(mov.type).label }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap text-xs font-bold text-[#0C2D48] tabular-nums">
                                        {{ mov.quantity }} {{ mov.quantity === 1 ? 'botellón' : 'botellones' }}
                                    </td>
                                    <td class="py-3 px-5 text-xs text-[#64748B]">
                                        {{ mov.notes || '-' }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Lista compacta en móvil con íconos sólidos por estado -->
                    <div class="sm:hidden p-3 space-y-2">
                        <div
                            v-for="mov in recentExchangeMovements"
                            :key="mov.id"
                            class="px-3.5 py-3 rounded-2xl bg-[#F7FBFF] border border-[#E2EEF9] flex items-center justify-between gap-3"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div
                                    class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
                                    :class="getMovementMeta(mov.type).iconBg"
                                >
                                    <ArrowDownToLine v-if="getMovementMeta(mov.type).kind === 'receive'" class="w-4 h-4" />
                                    <Droplets v-else-if="getMovementMeta(mov.type).kind === 'fill'" class="w-4 h-4" />
                                    <ArrowUpFromLine v-else-if="getMovementMeta(mov.type).kind === 'load'" class="w-4 h-4" />
                                    <Check v-else class="w-4 h-4" />
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-[#0C2D48] truncate leading-tight">
                                        {{ getMovementMeta(mov.type).label }}
                                    </p>
                                    <p class="text-[11px] font-medium text-[#64748B] mt-0.5 tabular-nums truncate">
                                        {{ mov.date }}
                                    </p>
                                </div>
                            </div>
                            <span
                                class="planta-display text-sm font-bold tabular-nums shrink-0"
                                :class="getMovementMeta(mov.type).qtyClass"
                            >
                                {{ mov.quantity }} u.
                            </span>
                        </div>
                    </div>
                </template>
            </div>
            </div>
        </div>

        <!-- Modal para reportar dañado o sin localizar -->
        <div
            v-if="showInconvenienceModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0C2D48]/50 backdrop-blur-[2px]"
            @click.self="showInconvenienceModal = false"
        >
            <div class="bg-white rounded-[24px] max-w-md w-full p-5 sm:p-6 shadow-[0_20px_50px_-12px_rgba(12,45,72,0.28)] border border-[#D4E4F4] space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="h-10 w-10 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <AlertTriangle class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="planta-display text-base font-bold text-[#0C2D48]">Reportar botellón dañado o perdido</h3>
                            <p class="text-xs text-[#64748B] mt-0.5">
                                Se descontará de los activos y pasará a revisión de Administración.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showInconvenienceModal = false"
                        class="h-8 w-8 rounded-xl bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer shrink-0"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitInconvenience" class="space-y-3.5">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#475569] mb-1">¿Dónde estaba?</label>
                            <select
                                v-model="inconvenienceForm.origin_stage"
                                class="w-full rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-xs font-medium text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-[#0891B2]/20"
                            >
                                <option value="plant_empty">Vacío en Planta ({{ balances.exchange_empty_available }})</option>
                                <option value="plant_full">Lleno en Planta ({{ balances.exchange_full_ready }})</option>
                                <option value="truck_full">Lleno en Camión ({{ truckSummary.exchange_full_available }})</option>
                                <option value="truck_empty">Vacío en Camión ({{ truckSummary.exchange_empty_collected }})</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#475569] mb-1">Cantidad</label>
                            <input
                                v-model.number="inconvenienceForm.quantity"
                                type="number"
                                min="1"
                                required
                                class="w-full rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-xs font-semibold text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-[#0891B2]/20 tabular-nums"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-[#475569] mb-1">Motivo</label>
                            <select
                                v-model="inconvenienceForm.reason"
                                class="w-full rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-xs font-medium text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-[#0891B2]/20"
                            >
                                <option value="rotura">Rotura / golpe</option>
                                <option value="fisura">Fisura o fuga</option>
                                <option value="contaminacion">Contaminación</option>
                                <option value="extraviado">Extraviado / sin localizar</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-[#475569] mb-1">Estado</label>
                            <select
                                v-model="inconvenienceForm.location_status"
                                class="w-full rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-xs font-medium text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-[#0891B2]/20"
                            >
                                <option value="separado">Separado (dañado)</option>
                                <option value="sin_localizar">Sin localizar</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#475569] mb-1">Observación (opcional)</label>
                        <textarea
                            v-model="inconvenienceForm.notes"
                            rows="2"
                            placeholder="Ej. Se quebró al bajar del camión..."
                            class="w-full rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-xs text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-[#0891B2]/20"
                        ></textarea>
                    </div>

                    <div v-if="Object.keys(inconvenienceForm.errors).length > 0" class="p-2.5 rounded-xl bg-[#C91F47] text-xs font-semibold text-white">
                        {{ Object.values(inconvenienceForm.errors)[0] }}
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-[#EBF3FA]">
                        <button
                            type="button"
                            @click="showInconvenienceModal = false"
                            class="px-4 py-2 rounded-xl text-xs font-semibold text-[#747181] bg-[#F4F3F8] hover:bg-[#E9E7F0] border border-[#E9E7F0] transition-colors cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="inconvenienceForm.processing"
                            class="px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#E82147] hover:bg-[#CF1B3E] transition-colors cursor-pointer disabled:bg-[#E9E7F0] disabled:text-[#A6A3B2]"
                        >
                            {{ inconvenienceForm.processing ? 'Guardando...' : 'Reportar incidente' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Ajustar / Reiniciar conteo (Planta y Camión) -->
        <div
            v-if="showRecountModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-3.5 sm:p-4 bg-[#0C2D48]/55 backdrop-blur-[2px]"
            @click.self="showRecountModal = false"
        >
            <div class="planta-page bg-[#EDF4FB] rounded-[26px] max-w-md w-full max-h-[90dvh] overflow-hidden shadow-2xl flex flex-col">
                <!-- Cabecera limpia en 1 línea -->
                <div class="bg-white px-4 sm:px-5 py-3.5 shadow-[0_1px_0_rgba(12,45,72,0.06)] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <Pencil class="w-4 h-4" />
                        </div>
                        <h3 class="planta-display text-base font-bold text-[#0C2D48] leading-tight truncate">
                            Ajustar conteo
                        </h3>
                    </div>
                    <button
                        @click="showRecountModal = false"
                        type="button"
                        aria-label="Cerrar"
                        class="h-8 w-8 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitRecount" class="flex-1 min-h-0 flex flex-col">
                    <div class="p-3.5 sm:p-4 space-y-3 overflow-y-auto flex-1">
                        <!-- Tarjeta unificada: Planta + Camión -->
                        <div class="p-3.5 rounded-2xl bg-white border border-[#D4E4F4] shadow-[0_2px_8px_rgba(12,45,72,0.04)] space-y-3">
                            <!-- En Planta -->
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#0891B2]">En Planta</p>
                                    <button
                                        type="button"
                                        @click="resetRecountToZero"
                                        class="px-2.5 py-0.5 rounded-full bg-[#FFF1F3] hover:bg-[#FFE4E8] border border-[#F0BAC7] text-[#C91F47] text-[10px] font-bold cursor-pointer transition"
                                    >
                                        Poner todo en 0
                                    </button>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Vacíos *</label>
                                        <input v-model.number="recountForm.empty_count" type="number" min="0" max="10000" required class="planta-display no-spinners w-full h-10 text-base font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20" />
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Lavado</label>
                                        <input v-model.number="recountForm.washing_count" type="number" min="0" max="10000" required class="planta-display no-spinners w-full h-10 text-base font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20" />
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Llenos *</label>
                                        <input v-model.number="recountForm.full_count" type="number" min="0" max="10000" required class="planta-display no-spinners w-full h-10 text-base font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20" />
                                    </div>
                                </div>
                            </div>

                            <!-- Separador -->
                            <div class="border-t border-[#EBF3FA] pt-3 space-y-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#2B95E0]">En Camión</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Llenos *</label>
                                        <input v-model.number="recountForm.truck_full_count" type="number" min="0" max="10000" required class="planta-display no-spinners w-full h-10 text-base font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20" />
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Vacíos *</label>
                                        <input v-model.number="recountForm.truck_empty_count" type="number" min="0" max="10000" required class="planta-display no-spinners w-full h-10 text-base font-bold text-center text-[#0C2D48] bg-[#F4F9FD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Franja compacta de total en 1 sola línea -->
                        <div class="rounded-2xl bg-[#0C2D48] text-white px-4 py-2.5 flex items-center justify-between gap-2 tabular-nums shadow-sm">
                            <div class="min-w-0">
                                <span class="text-[11px] font-bold text-white block leading-tight">Total circuito</span>
                                <span class="text-[10px] text-[#9BC9EC] block mt-0.5">Planta {{ recountPlantTotal }} · Camión {{ recountTruckTotal }}</span>
                            </div>
                            <span class="planta-display text-sm font-bold text-[#38BDF8] shrink-0">
                                {{ activeTotal }} → {{ recountActiveTotal }} u.
                            </span>
                        </div>

                        <!-- Motivo y notas compactos -->
                        <div class="p-3.5 rounded-2xl bg-white border border-[#D4E4F4] shadow-[0_2px_8px_rgba(12,45,72,0.04)] space-y-2.5">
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

                        <label v-if="isAdmin && recountActiveTotal > 0" class="flex items-start gap-2.5 p-3 rounded-2xl bg-white border border-[#D4E4F4] cursor-pointer">
                            <input v-model="recountForm.sync_target" type="checkbox" class="mt-0.5 rounded border-[#BFD6EC] text-[#0891B2]" />
                            <span class="text-xs text-[#475569]">
                                <strong class="block text-[#0C2D48]">Actualizar la Meta al nuevo total</strong>
                                Cambiar meta a {{ recountActiveTotal }} u.
                            </span>
                        </label>

                        <div v-if="Object.keys(recountForm.errors || {}).length > 0" role="alert" class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-xs font-semibold text-[#C91F47] space-y-1">
                            <p v-for="(err, key) in recountForm.errors" :key="key">{{ err }}</p>
                        </div>
                    </div>

                    <!-- Pie fijo para que los botones nunca se corten -->
                    <div class="bg-white px-4 py-3 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button type="button" @click="showRecountModal = false" class="h-11 px-4 rounded-full bg-[#F4F9FD] hover:bg-[#E2EFFB] text-[#0C2D48] border border-[#BFD6EC] text-xs sm:text-sm font-bold cursor-pointer transition">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="recountForm.processing" class="planta-display h-11 px-5 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer shadow-sm transition">
                            {{ recountForm.processing ? 'Guardando...' : 'Guardar ajuste' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal: Sumar botellones nuevos (Solo Administrador) -->
        <div
            v-if="showNewBottlesModal && isAdmin"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0C2D48]/50 backdrop-blur-[2px]"
            @click.self="showNewBottlesModal = false"
        >
            <div class="bg-white rounded-[24px] max-w-md w-full p-6 shadow-xl border border-[#D4E4F4] space-y-4">
                <div class="flex items-center justify-between border-b border-[#EBF3FA] pb-3">
                    <div>
                        <h3 class="planta-display text-base font-bold text-[#0C2D48]">Sumar botellones nuevos</h3>
                        <p class="text-xs text-[#64748B]">Ingreso físico de cambios de 20 L en Planta</p>
                    </div>
                    <button @click="showNewBottlesModal = false" type="button" class="h-8 w-8 rounded-xl bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitNewBottles" class="space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold uppercase text-[#64748B]">Cantidad *</label>
                            <div class="flex items-center gap-1">
                                <button
                                    v-for="q in [1, 2, 5, 10]"
                                    :key="q"
                                    type="button"
                                    @click="newBottlesForm.quantity = q"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border transition cursor-pointer"
                                    :class="Number(newBottlesForm.quantity) === q
                                        ? 'bg-[#0C2D48] text-white border-[#0C2D48]'
                                        : 'bg-[#F4F9FD] text-[#0C2D48] border-[#BFD6EC] hover:bg-[#EBF4FC]'"
                                >
                                    +{{ q }}
                                </button>
                            </div>
                        </div>
                        <input v-model.number="newBottlesForm.quantity" type="number" min="1" max="5000" required class="w-full h-11 text-lg font-bold text-[#0C2D48] rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#0891B2] focus:ring-[#0891B2]/20" />
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            @click="newBottlesForm.bottle_condition = 'empty'"
                            class="p-3 rounded-xl border text-left text-xs font-bold transition cursor-pointer"
                            :class="newBottlesForm.bottle_condition === 'empty' ? 'bg-[#2B95E0] border-[#2B95E0] text-white shadow-sm' : 'bg-[#F4F9FD] border-[#BFD6EC] text-[#0C2D48] hover:border-[#2B95E0]'"
                        >
                            Vacío apto
                        </button>
                        <button
                            type="button"
                            @click="newBottlesForm.bottle_condition = 'full'"
                            class="p-3 rounded-xl border text-left text-xs font-bold transition cursor-pointer"
                            :class="newBottlesForm.bottle_condition === 'full' ? 'bg-[#0891B2] border-[#0891B2] text-white shadow-sm' : 'bg-[#F4F9FD] border-[#BFD6EC] text-[#0C2D48] hover:border-[#0891B2]'"
                        >
                            Lleno listo
                        </button>
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-[#F4F9FD] border border-[#D4E4F4] cursor-pointer">
                        <input v-model="newBottlesForm.sync_target" type="checkbox" class="mt-0.5 rounded border-[#BFD6EC] text-[#0891B2] focus:ring-[#0891B2]" />
                        <span class="text-xs text-[#475569]">
                            <strong class="block text-[#0C2D48]">Sumar también a la Meta</strong>
                            Subirá de {{ targetQuantity }} a {{ targetQuantity + (Number(newBottlesForm.quantity) || 0) }} u.
                        </span>
                    </label>

                    <div v-if="Object.keys(newBottlesForm.errors || {}).length > 0" role="alert" class="p-2.5 rounded-xl bg-[#C91F47] text-xs font-semibold text-white space-y-1">
                        <p v-for="(err, key) in newBottlesForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showNewBottlesModal = false" class="h-10 px-4 rounded-full text-xs font-bold text-[#475569] bg-[#EBF4FC] hover:bg-[#DCEAF7] cursor-pointer">Cancelar</button>
                        <button type="submit" :disabled="newBottlesForm.processing" class="h-10 px-5 rounded-full bg-[#0C2D48] hover:bg-[#0891B2] text-white text-xs font-bold disabled:opacity-50 cursor-pointer shadow-sm">
                            {{ newBottlesForm.processing ? 'Guardando...' : 'Confirmar alta' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- HOJA INFERIOR (BOTTOM SHEET): ACCIONES SECUNDARIAS DE CAMBIOS EN MÓVIL -->
        <div
            v-if="showActionsSheet"
            @click.self="showActionsSheet = false"
            class="fixed inset-0 z-50 flex items-end justify-center bg-[#0C2D48]/55 backdrop-blur-[2px] sm:hidden"
        >
            <div class="planta-page bg-[#EDF4FB] rounded-t-[28px] w-full overflow-hidden shadow-2xl pb-[max(1.25rem,env(safe-area-inset-bottom))]">
                <div class="bg-white px-5 pt-3 pb-4 shadow-[0_1px_0_rgba(12,45,72,0.06)] space-y-3">
                    <div class="w-10 h-1 rounded-full bg-[#CBD5E1] mx-auto"></div>
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="planta-display text-base font-bold text-[#0C2D48]">Opciones de Cambios</h3>
                        <button
                            type="button"
                            @click="showActionsSheet = false"
                            aria-label="Cerrar"
                            class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer transition"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <div class="p-4 space-y-2.5">
                    <button
                        type="button"
                        @click="showActionsSheet = false; openRecountModal()"
                        class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#F8FBFE] border border-[#D4E4F4] shadow-[0_2px_8px_rgba(12,45,72,0.05)] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <Pencil class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0C2D48] leading-tight">Ajustar / Reiniciar conteo</span>
                                <span class="block text-xs text-[#64748B] truncate mt-0.5">Corregir envases en Planta y Camión</span>
                            </div>
                        </div>
                        <ChevronRight class="w-4 h-4 text-[#0891B2] shrink-0" />
                    </button>

                    <Link
                        :href="route('planta.incidents.index')"
                        @click="showActionsSheet = false"
                        class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#FFFDF5] border border-[#F59E0B] shadow-[0_2px_8px_rgba(217,119,6,0.08)] text-left flex items-center justify-between gap-3 transition"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <AlertTriangle class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0C2D48] leading-tight">Ir a Incidencias</span>
                                <span class="block text-xs text-[#B45309] truncate mt-0.5">Revisar dañados o sin localizar</span>
                            </div>
                        </div>
                        <ChevronRight class="w-4 h-4 text-[#D97706] shrink-0" />
                    </Link>

                    <button
                        v-if="isAdmin"
                        type="button"
                        @click="showActionsSheet = false; openNewBottlesModal()"
                        class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#F8FBFE] border border-[#D4E4F4] shadow-[0_2px_8px_rgba(12,45,72,0.05)] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <Plus class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0C2D48] leading-tight">Sumar botellones nuevos</span>
                                <span class="block text-xs text-[#64748B] truncate mt-0.5">Agregar lote nuevo al circuito</span>
                            </div>
                        </div>
                        <ChevronRight class="w-4 h-4 text-[#2B95E0] shrink-0" />
                    </button>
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
.no-spinners::-webkit-outer-spin-button,
.no-spinners::-webkit-inner-spin-button {
    -webkit-appearance: none;
    appearance: none;
    margin: 0;
}

.no-spinners {
    -moz-appearance: textfield;
    appearance: textfield;
}
</style>
