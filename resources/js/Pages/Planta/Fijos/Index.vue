<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { alertWarning, confirmAction } from '@/utils/swal';
import {
    AlertTriangle,
    Check,
    CheckCheck,
    Droplets,
    Factory,
    MoreHorizontal,
    PackageCheck,
    Search,
    SlidersHorizontal,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    activeTab: {
        type: String,
        default: 'por-recibir',
    },
    fixedPending: {
        type: Array,
        default: () => [],
    },
    fixedPendingCount: {
        type: Number,
        default: 0,
    },
    fixedToFill: {
        type: Array,
        default: () => [],
    },
    fixedToFillCount: {
        type: Number,
        default: 0,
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
const formError = computed(() => page.props.errors?.fill || page.props.errors?.received_quantity || null);

const currentTab = ref(props.activeTab || 'por-recibir');
const searchQuery = ref('');

const matchesQuery = (item) => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return true;
    return [item.customer_nickname, item.customer_name, item.order_folio]
        .filter(Boolean)
        .some((v) => String(v).toLowerCase().includes(q));
};

const filteredPending = computed(() => props.fixedPending.filter(matchesQuery));
const filteredToFill = computed(() => props.fixedToFill.filter(matchesQuery));

const setTab = (tab) => {
    currentTab.value = tab;
    searchQuery.value = '';
    router.get(route('planta.fijos.index'), { tab }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const totalPendingBottles = computed(() =>
    props.fixedPending.reduce((acc, curr) => acc + (curr.expected_quantity || 0), 0)
);
const totalFillBottles = computed(() =>
    props.fixedToFill.reduce((acc, curr) => acc + (curr.pending_quantity || 0), 0)
);

/* =========================================================================
   PESTAÑA 1: POR RECIBIR (1 toque directo: Recibir y llenar | Solo recibir)
   ========================================================================= */
const submittingItem = ref({});
const batchProcessing = ref(false);

const handleReceiveAndFillSingle = (item) => {
    if (submittingItem.value[item.order_item_id]) return;
    submittingItem.value[item.order_item_id] = 'both';
    router.post(
        route('planta.fijos.receive-and-fill'),
        { order_item_id: item.order_item_id },
        {
            preserveScroll: true,
            onFinish: () => {
                submittingItem.value[item.order_item_id] = null;
            },
        }
    );
};

const handleReceiveOnlySingle = (item) => {
    if (submittingItem.value[item.order_item_id]) return;
    submittingItem.value[item.order_item_id] = 'receive';
    router.post(
        route('planta.reception.confirm-fixed'),
        {
            order_item_id: item.order_item_id,
            received_quantity: item.expected_quantity,
            damaged_quantity: 0,
            difference_reason: null,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                submittingItem.value[item.order_item_id] = null;
            },
        }
    );
};

const eligibleForBatch = computed(() =>
    props.fixedPending.filter((item) => (item.damaged_quantity || 0) === 0)
);
const eligibleBottlesCount = computed(() =>
    eligibleForBatch.value.reduce((acc, curr) => acc + (curr.expected_quantity || 0), 0)
);

const handleReceiveAndFillAll = async () => {
    if (eligibleForBatch.value.length === 0 || batchProcessing.value) return;

    const result = await confirmAction({
        title: '¿Recibir y dejar llenos todos?',
        text: `Se confirmarán ${eligibleBottlesCount.value} botellón(es) fijos de ${eligibleForBatch.value.length} pedido(s) y quedarán listos en Reparto.`,
        confirmText: 'Sí, recibir y llenar',
        tone: 'primary',
    });

    if (!result) return;

    batchProcessing.value = true;
    router.post(route('planta.fijos.receive-and-fill-all'), {}, {
        preserveScroll: true,
        onFinish: () => {
            batchProcessing.value = false;
        },
    });
};

const handleReceiveOnlyAll = async () => {
    if (eligibleForBatch.value.length === 0 || batchProcessing.value) return;

    const result = await confirmAction({
        title: '¿Solo recibir todos en Planta?',
        text: `Se recibirán ${eligibleBottlesCount.value} botellón(es) y pasarán a la lista "Por llenar".`,
        confirmText: 'Sí, recibir todos',
        tone: 'primary',
    });

    if (!result) return;

    batchProcessing.value = true;
    router.post(route('planta.reception.confirm-all-fixed'), {}, {
        preserveScroll: true,
        onFinish: () => {
            batchProcessing.value = false;
        },
    });
};

// Incidencia en recepción (faltantes / daños)
const showReceptionIncidentModal = ref(false);
const itemForReceptionIncident = ref(null);
const receptionIncidentForm = useForm({
    order_item_id: null,
    received_quantity: 0,
    damaged_quantity: 0,
    damage_type: 'rotura',
    damage_notes: '',
    difference_reason: '',
});

const openReceptionIncidentModal = (item) => {
    itemForReceptionIncident.value = item;
    receptionIncidentForm.order_item_id = item.order_item_id;
    receptionIncidentForm.received_quantity = item.expected_quantity;
    receptionIncidentForm.damaged_quantity = 0;
    receptionIncidentForm.damage_type = 'rotura';
    receptionIncidentForm.damage_notes = '';
    receptionIncidentForm.difference_reason = '';
    receptionIncidentForm.clearErrors();
    showReceptionIncidentModal.value = true;
};

const closeReceptionIncidentModal = () => {
    showReceptionIncidentModal.value = false;
    itemForReceptionIncident.value = null;
};

const receptionShortage = computed(() => {
    if (!itemForReceptionIncident.value) return 0;
    const total = Number(receptionIncidentForm.received_quantity || 0) + Number(receptionIncidentForm.damaged_quantity || 0);
    return Math.max(0, itemForReceptionIncident.value.expected_quantity - total);
});

const submitReceptionIncident = () => {
    if (!itemForReceptionIncident.value || receptionIncidentForm.processing) return;

    if (receptionShortage.value > 0 && receptionIncidentForm.difference_reason.trim().length < 5) {
        alertWarning('Indica el motivo de los botellones faltantes (mínimo 5 caracteres).');
        return;
    }

    if (receptionIncidentForm.damaged_quantity > 0 && receptionIncidentForm.damage_notes.trim().length < 5) {
        alertWarning('Describe brevemente el daño detectado (mínimo 5 caracteres).');
        return;
    }

    receptionIncidentForm.post(route('planta.reception.confirm-fixed'), {
        preserveScroll: true,
        onSuccess: () => closeReceptionIncidentModal(),
    });
};

/* =========================================================================
   PESTAÑA 2: POR LLENAR (1 toque directo + modal opcional solo si es parcial)
   ========================================================================= */
const handleFillSingleDirect = (item) => {
    if (submittingItem.value[item.order_item_id]) return;
    submittingItem.value[item.order_item_id] = 'fill';
    router.post(
        route('planta.fijos.mark-filled'),
        {
            order_item_id: item.order_item_id,
            quantity: item.pending_quantity,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                submittingItem.value[item.order_item_id] = null;
            },
        }
    );
};

const handleFillAllDirect = async () => {
    if (props.fixedToFill.length === 0 || batchProcessing.value) return;

    const result = await confirmAction({
        title: '¿Marcar todos como llenos?',
        text: `Los ${totalFillBottles.value} botellón(es) de ${props.fixedToFill.length} pedido(s) quedarán listos en Reparto.`,
        confirmText: 'Sí, llenar todos',
        tone: 'primary',
    });

    if (!result) return;

    batchProcessing.value = true;
    router.post(route('planta.fijos.mark-all-filled'), {}, {
        preserveScroll: true,
        onFinish: () => {
            batchProcessing.value = false;
        },
    });
};

// Modal parcial (solo si no se llenan todos)
const showFillModal = ref(false);
const itemToFill = ref(null);
const fillForm = useForm({
    order_item_id: null,
    quantity: 1,
});

const openFillModal = (item) => {
    itemToFill.value = item;
    fillForm.order_item_id = item.order_item_id;
    fillForm.quantity = item.pending_quantity;
    fillForm.clearErrors();
    showFillModal.value = true;
};

const closeFillModal = () => {
    showFillModal.value = false;
    itemToFill.value = null;
};

const incrementFillQty = () => {
    if (itemToFill.value && fillForm.quantity < itemToFill.value.pending_quantity) {
        fillForm.quantity++;
    }
};

const decrementFillQty = () => {
    if (fillForm.quantity > 1) {
        fillForm.quantity--;
    }
};

const submitFill = () => {
    if (!itemToFill.value || fillForm.processing) return;

    fillForm.post(route('planta.fijos.mark-filled'), {
        preserveScroll: true,
        onSuccess: () => closeFillModal(),
    });
};

// Incidencia durante lavado o llenado
const showFillIncidentModal = ref(false);
const itemForFillIncident = ref(null);
const fillIncidentForm = useForm({
    order_item_id: null,
    quantity: 1,
    damage_type: 'rotura',
    notes: '',
});

const openFillIncidentModal = (item) => {
    itemForFillIncident.value = item;
    fillIncidentForm.order_item_id = item.order_item_id;
    fillIncidentForm.quantity = 1;
    fillIncidentForm.damage_type = 'rotura';
    fillIncidentForm.notes = '';
    fillIncidentForm.clearErrors();
    showFillIncidentModal.value = true;
};

const closeFillIncidentModal = () => {
    showFillIncidentModal.value = false;
    itemForFillIncident.value = null;
};

const submitFillIncident = () => {
    if (!itemForFillIncident.value || fillIncidentForm.processing) return;

    if (fillIncidentForm.notes.trim().length < 5) {
        alertWarning('Describe brevemente el daño detectado (mínimo 5 caracteres).');
        return;
    }

    fillIncidentForm.post(route('planta.fijos.report-incident'), {
        preserveScroll: true,
        onSuccess: () => closeFillIncidentModal(),
    });
};

const actionSheetState = ref({ open: false, tab: 'por-recibir', item: null });

const openRowSheet = (item, tab) => {
    actionSheetState.value = { open: true, tab, item };
};

const closeRowSheet = () => {
    actionSheetState.value = { open: false, tab: 'por-recibir', item: null };
};

const handleFijosEscape = (e) => {
    if (e.key !== 'Escape') return;
    if (actionSheetState.value.open) closeRowSheet();
    else if (showFillModal.value) closeFillModal();
    else if (showFillIncidentModal.value) closeFillIncidentModal();
    else if (showReceptionIncidentModal.value) closeReceptionIncidentModal();
};

onMounted(() => {
    window.addEventListener('keydown', handleFijosEscape);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleFijosEscape);
});

useAutoRefreshOnFocus(
    ['fixedPending', 'fixedPendingCount', 'fixedToFill', 'fixedToFillCount'],
    {
        shouldSkip: () =>
            actionSheetState.value.open ||
            showFillModal.value ||
            showFillIncidentModal.value ||
            showReceptionIncidentModal.value ||
            batchProcessing.value ||
            Object.values(submittingItem.value).some(Boolean),
    }
);
</script>

<template>
    <Head title="Fijos planta" />

    <AuthenticatedLayout wide>
        <div class="planta-page bg-[#EBF3FA] min-h-full pb-28 md:pb-12">
            <!-- Encabezado sólido marino profundo -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0C2D48] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(12,45,72,0.45)]">
                <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7">
                    <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.05em] text-[#7CC4F8]">
                        Planta · Botellones de clientes
                    </p>
                    <h1 class="planta-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                        Fijos en Planta
                    </h1>
                </div>
            </header>

            <div class="max-w-5xl mx-auto px-3.5 sm:px-6 lg:px-8 pt-5 space-y-4">

                <div
                    v-if="formError"
                    class="p-3.5 rounded-[20px] bg-white border border-[#F0BAC7] text-[#C91F47] text-xs sm:text-sm flex items-start gap-2.5 shadow-sm"
                >
                    <AlertTriangle class="w-4 h-4 shrink-0 mt-0.5" />
                    <div class="font-semibold">{{ formError }}</div>
                </div>

                <!-- 2 pestañas en píldora + buscador rápido cuando hay varios -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                    <div class="bg-white rounded-full border border-[#D4E4F4] shadow-sm p-1 grid grid-cols-2 sm:inline-grid gap-1">
                        <button
                            @click="setTab('por-recibir')"
                            type="button"
                            class="planta-display px-4 sm:px-5 py-2.5 rounded-full text-xs font-bold transition min-h-[42px] inline-flex items-center justify-center gap-2 cursor-pointer"
                            :class="currentTab === 'por-recibir'
                                ? 'bg-[#0891B2] text-white shadow-sm'
                                : 'text-[#475569] hover:text-[#0C2D48]'"
                        >
                            <PackageCheck class="w-4 h-4 shrink-0" />
                            <span>Por recibir</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums"
                                :class="currentTab === 'por-recibir' ? 'bg-white/25 text-white' : 'bg-[#0891B2] text-white'"
                            >
                                {{ fixedPendingCount }}
                            </span>
                        </button>

                        <button
                            @click="setTab('por-llenar')"
                            type="button"
                            class="planta-display px-4 sm:px-5 py-2.5 rounded-full text-xs font-bold transition min-h-[42px] inline-flex items-center justify-center gap-2 cursor-pointer"
                            :class="currentTab === 'por-llenar'
                                ? 'bg-[#2B95E0] text-white shadow-sm'
                                : 'text-[#475569] hover:text-[#0C2D48]'"
                        >
                            <Droplets class="w-4 h-4 shrink-0" />
                            <span>Por llenar</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums"
                                :class="currentTab === 'por-llenar' ? 'bg-white/25 text-white' : 'bg-[#2B95E0] text-white'"
                            >
                                {{ fixedToFillCount }}
                            </span>
                        </button>
                    </div>

                    <div
                        v-if="(currentTab === 'por-recibir' && fixedPending.length > 1) || (currentTab === 'por-llenar' && fixedToFill.length > 1)"
                        class="relative sm:w-64"
                    >
                        <Search class="w-3.5 h-3.5 text-[#5A7490] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                        <input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Buscar cliente, apodo o folio..."
                            class="w-full h-10 pl-9 pr-8 rounded-full border-[#BFD6EC] bg-white text-xs font-semibold text-[#0C2D48] placeholder-[#6B829C] focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20 shadow-sm"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            @click="searchQuery = ''"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full text-[#5A7490] hover:text-[#0C2D48] flex items-center justify-center cursor-pointer"
                            aria-label="Limpiar búsqueda"
                        >
                            <X class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- PESTAÑA 1: POR RECIBIR (CON BOTÓN DIRECTO "RECIBIR Y LLENAR")             -->
                <!-- ========================================================================= -->
                <div v-if="currentTab === 'por-recibir'" class="space-y-3">
                    <!-- Barra masiva: solo se muestra cuando hay 2 o más pedidos -->
                    <div
                        v-if="fixedPending.length > 1"
                        class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-[#0C2D48] text-white p-3.5 sm:px-4 sm:py-3 rounded-[22px] shadow-sm"
                    >
                        <span class="text-xs font-medium text-[#C8E4FA] tabular-nums">
                            <strong class="font-bold text-white">{{ fixedPending.length }} pedidos</strong>
                            · {{ totalPendingBottles }} envases en lote
                        </span>

                        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
                            <button
                                @click="handleReceiveOnlyAll"
                                :disabled="batchProcessing || eligibleForBatch.length === 0"
                                type="button"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-full text-[11px] sm:text-xs font-bold bg-white/15 hover:bg-white/25 text-white transition min-h-[38px] cursor-pointer disabled:opacity-50 whitespace-nowrap"
                                title="Recibir en Planta para lavar después"
                            >
                                <Check class="w-3.5 h-3.5 text-[#7CC4F8] shrink-0" />
                                <span>Solo recibir todos</span>
                            </button>

                            <button
                                @click="handleReceiveAndFillAll"
                                :disabled="batchProcessing || eligibleForBatch.length === 0"
                                type="button"
                                class="planta-display inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-full text-[11px] sm:text-xs font-bold bg-[#0891B2] hover:bg-[#0E7490] text-white transition min-h-[38px] cursor-pointer disabled:opacity-50 shadow-sm whitespace-nowrap"
                            >
                                <CheckCheck class="w-3.5 h-3.5 shrink-0" />
                                <span>Recibir y llenar todos</span>
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="filteredPending.length === 0"
                        class="bg-white rounded-[22px] border border-[#D4E4F4] p-10 text-center space-y-2 shadow-sm"
                    >
                        <div class="w-12 h-12 rounded-2xl bg-[#0891B2] text-white mx-auto flex items-center justify-center shadow-sm">
                            <PackageCheck class="w-6 h-6" />
                        </div>
                        <p class="planta-display text-sm font-bold text-[#0C2D48]">
                            {{ searchQuery ? 'Sin coincidencias en Por recibir' : 'No hay fijos pendientes de recibir' }}
                        </p>
                        <p class="text-xs text-[#64748B]">
                            {{ searchQuery ? 'Prueba con otro apodo, nombre o folio.' : 'Cuando el repartidor recoja fijos de clientes, aparecerán aquí.' }}
                        </p>
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="item in filteredPending"
                            :key="item.order_item_id"
                            class="bg-white rounded-[22px] border border-[#D4E4F4] p-4 sm:px-5 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] space-y-3.5"
                        >
                            <!-- Fila superior: bloque de cantidad + identidad del cliente + folio -->
                            <div class="flex items-center gap-3.5">
                                <div class="w-[52px] h-[52px] rounded-2xl bg-[#0891B2] text-white flex flex-col items-center justify-center shrink-0 shadow-sm">
                                    <span class="planta-display text-xl font-extrabold tabular-nums leading-none">
                                        {{ item.expected_quantity }}
                                    </span>
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-white/85 mt-0.5 leading-none">
                                        {{ item.expected_quantity === 1 ? 'fijo' : 'fijos' }}
                                    </span>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="planta-display font-bold text-[#0C2D48] text-base leading-tight break-words">
                                            {{ item.customer_nickname || item.customer_name || 'Cliente' }}
                                        </h3>
                                        <span class="font-mono text-[10px] font-bold text-[#52657A] bg-[#F1F6FB] border border-[#DCE8F4] px-2 py-0.5 rounded-full shrink-0">
                                            {{ item.order_folio }}
                                        </span>
                                    </div>
                                    <p v-if="item.customer_nickname && item.customer_name" class="text-xs font-medium text-[#52657A] leading-snug break-words mt-0.5">
                                        {{ item.customer_name }}
                                    </p>
                                </div>
                            </div>

                            <!-- Fila inferior: acciones limpias -->
                            <div class="flex items-center gap-2 pt-2.5 border-t border-[#EBF3FA]">
                                <button
                                    @click="openReceptionIncidentModal(item)"
                                    type="button"
                                    class="hidden sm:inline-flex h-10 px-3.5 rounded-full items-center gap-1.5 text-xs font-bold text-[#92400E] bg-[#FFFBEB] hover:bg-[#FEF3C7] border border-[#F59E0B] transition cursor-pointer"
                                    title="Reportar faltantes o envase dañado"
                                >
                                    <AlertTriangle class="w-3.5 h-3.5 text-[#D97706]" />
                                    <span>Incidencia</span>
                                </button>

                                <button
                                    @click="handleReceiveOnlySingle(item)"
                                    :disabled="Boolean(submittingItem[item.order_item_id])"
                                    type="button"
                                    class="hidden sm:inline-flex h-10 px-3.5 rounded-full items-center gap-1.5 text-xs font-bold text-[#0C2D48] bg-[#EBF4FC] hover:bg-[#DCEAF7] border border-[#BFD6EC] transition cursor-pointer disabled:opacity-50"
                                    title="Recibir y dejar en 'Por llenar'"
                                >
                                    <Check class="w-3.5 h-3.5 text-[#0891B2]" />
                                    <span>Solo recibir</span>
                                </button>

                                <button
                                    @click="handleReceiveAndFillSingle(item)"
                                    :disabled="Boolean(submittingItem[item.order_item_id])"
                                    type="button"
                                    class="planta-display flex-1 sm:flex-initial h-11 sm:h-10 px-5 rounded-full flex items-center justify-center gap-1.5 text-xs sm:text-sm font-bold text-white bg-[#0891B2] hover:bg-[#0E7490] transition cursor-pointer disabled:opacity-50 shadow-sm sm:ml-auto"
                                    title="Recibir y marcar llenados en un paso"
                                >
                                    <CheckCheck class="w-4 h-4 shrink-0" />
                                    <span>{{ submittingItem[item.order_item_id] === 'both' ? 'Guardando...' : 'Recibir y llenar' }}</span>
                                </button>

                                <button
                                    type="button"
                                    @click="openRowSheet(item, 'por-recibir')"
                                    class="sm:hidden h-11 w-11 rounded-full flex items-center justify-center text-[#0C2D48] bg-[#F4F9FD] hover:bg-[#EBF4FC] border border-[#BFD6EC] transition cursor-pointer shrink-0"
                                    aria-label="Más opciones"
                                >
                                    <MoreHorizontal class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- PESTAÑA 2: POR LLENAR (1 TOQUE COMPLETO + PARCIAL OPCIONAL)               -->
                <!-- ========================================================================= -->
                <div v-if="currentTab === 'por-llenar'" class="space-y-3">
                    <!-- Barra masiva: solo cuando hay 2 o más pedidos -->
                    <div
                        v-if="fixedToFill.length > 1"
                        class="flex items-center justify-between gap-3 bg-[#0C2D48] text-white p-3.5 sm:px-4 sm:py-3 rounded-[22px] shadow-sm"
                    >
                        <span class="text-xs font-medium text-[#C8E4FA] tabular-nums">
                            <strong class="font-bold text-white">{{ fixedToFill.length }} pedidos</strong>
                            · {{ totalFillBottles }} envases en planta
                        </span>

                        <button
                            @click="handleFillAllDirect"
                            :disabled="batchProcessing"
                            type="button"
                            class="planta-display inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold bg-[#2B95E0] hover:bg-[#1E7EC4] text-white transition min-h-[38px] cursor-pointer disabled:opacity-50 shadow-sm shrink-0"
                        >
                            <CheckCheck class="w-4 h-4" />
                            <span>Llenar todos ({{ totalFillBottles }})</span>
                        </button>
                    </div>

                    <div
                        v-if="filteredToFill.length === 0"
                        class="bg-white rounded-[22px] border border-[#D4E4F4] p-10 text-center space-y-2 shadow-sm"
                    >
                        <div class="w-12 h-12 rounded-2xl bg-[#2B95E0] text-white mx-auto flex items-center justify-center shadow-sm">
                            <Droplets class="w-6 h-6" />
                        </div>
                        <p class="planta-display text-sm font-bold text-[#0C2D48]">
                            {{ searchQuery ? 'Sin coincidencias en Por llenar' : 'No hay fijos pendientes por llenar' }}
                        </p>
                        <p class="text-xs text-[#64748B]">
                            {{ searchQuery ? 'Prueba con otro apodo, nombre o folio.' : 'Todo envase marcado como lleno pasa directo a Reparto.' }}
                        </p>
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="item in filteredToFill"
                            :key="item.order_item_id"
                            class="bg-white rounded-[22px] border border-[#D4E4F4] p-4 sm:px-5 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] space-y-3.5"
                        >
                            <div class="flex items-center gap-3.5">
                                <div class="w-[52px] h-[52px] rounded-2xl bg-[#2B95E0] text-white flex flex-col items-center justify-center shrink-0 shadow-sm">
                                    <span class="planta-display text-xl font-extrabold tabular-nums leading-none">
                                        {{ item.pending_quantity }}
                                    </span>
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-white/85 mt-0.5 leading-none">
                                        {{ item.pending_quantity === 1 ? 'fijo' : 'fijos' }}
                                    </span>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <h3 class="planta-display font-bold text-[#0C2D48] text-base leading-tight break-words">
                                            {{ item.customer_nickname || item.customer_name || 'Cliente' }}
                                        </h3>
                                        <span class="font-mono text-[10px] font-bold text-[#52657A] bg-[#F1F6FB] border border-[#DCE8F4] px-2 py-0.5 rounded-full shrink-0">
                                            {{ item.order_folio }}
                                        </span>
                                    </div>
                                    <p v-if="item.customer_nickname && item.customer_name" class="text-xs font-medium text-[#52657A] leading-snug break-words mt-0.5">
                                        {{ item.customer_name }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 pt-2.5 border-t border-[#EBF3FA]">
                                <button
                                    @click="openFillIncidentModal(item)"
                                    type="button"
                                    class="hidden sm:inline-flex h-10 px-3.5 rounded-full items-center gap-1.5 text-xs font-bold text-[#0C2D48] bg-[#F4F9FD] hover:bg-[#E2EFFB] border border-[#BFD6EC] transition cursor-pointer"
                                    title="Reportar envase dañado en lavado/llenado"
                                >
                                    <AlertTriangle class="w-3.5 h-3.5 text-[#D97706]" />
                                    <span>Incidencia</span>
                                </button>

                                <button
                                    v-if="item.pending_quantity > 1"
                                    @click="openFillModal(item)"
                                    type="button"
                                    class="hidden sm:inline-flex h-10 px-3.5 rounded-full items-center gap-1.5 text-xs font-bold text-[#0C2D48] bg-[#EBF4FC] hover:bg-[#DCEAF7] border border-[#BFD6EC] transition cursor-pointer"
                                    title="Llenar cantidad parcial"
                                >
                                    <SlidersHorizontal class="w-3.5 h-3.5 text-[#2B95E0]" />
                                    <span>Parcial</span>
                                </button>

                                <button
                                    @click="handleFillSingleDirect(item)"
                                    :disabled="Boolean(submittingItem[item.order_item_id])"
                                    type="button"
                                    class="planta-display flex-1 sm:flex-initial h-11 sm:h-10 px-5 rounded-full flex items-center justify-center gap-1.5 text-xs sm:text-sm font-bold text-white bg-[#2B95E0] hover:bg-[#1E7EC4] transition cursor-pointer disabled:opacity-50 shadow-sm sm:ml-auto"
                                >
                                    <Check class="w-4 h-4 shrink-0" />
                                    <span>{{ submittingItem[item.order_item_id] === 'fill' ? 'Guardando...' : `Llenar (${item.pending_quantity})` }}</span>
                                </button>

                                <button
                                    type="button"
                                    @click="openRowSheet(item, 'por-llenar')"
                                    class="sm:hidden h-11 w-11 rounded-full flex items-center justify-center text-[#0C2D48] bg-[#F4F9FD] hover:bg-[#EBF4FC] border border-[#BFD6EC] transition cursor-pointer shrink-0"
                                    aria-label="Más opciones"
                                >
                                    <MoreHorizontal class="w-4 h-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: INCIDENCIA EN RECEPCIÓN -->
        <div
            v-if="showReceptionIncidentModal && itemForReceptionIncident"
            @click.self="closeReceptionIncidentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0C2D48]/55 backdrop-blur-[2px] p-4"
        >
            <div class="planta-page bg-[#EDF4FB] rounded-[26px] max-w-md w-full overflow-hidden shadow-2xl">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(12,45,72,0.06)] flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-[#D97706] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                            <AlertTriangle class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-[#B45309] uppercase tracking-wider block">Incidencia en recepción</span>
                            <h3 class="planta-display text-lg font-bold text-[#0C2D48] leading-tight truncate mt-0.5">
                                {{ itemForReceptionIncident.customer_nickname || itemForReceptionIncident.customer_name || 'Cliente' }}
                            </h3>
                            <p class="text-xs text-[#64748B]">Esperados: {{ itemForReceptionIncident.expected_quantity }} fijos</p>
                        </div>
                    </div>
                    <button
                        @click="closeReceptionIncidentModal"
                        type="button"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4 overflow-y-auto max-h-[70dvh]">
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-sm space-y-3 text-xs">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3 bg-[#ECFDF5] rounded-xl border border-[#A7F3D0] space-y-1">
                                <label class="font-bold text-[#047857] block">Aptos recibidos</label>
                                <input
                                    v-model.number="receptionIncidentForm.received_quantity"
                                    type="number"
                                    min="0"
                                    :max="itemForReceptionIncident.expected_quantity"
                                    class="w-full text-base font-bold text-[#0C2D48] tabular-nums rounded-xl border-[#A7F3D0] bg-white"
                                />
                            </div>

                            <div class="p-3 bg-[#FFFBEB] rounded-xl border border-[#FCD34D] space-y-1">
                                <label class="font-bold text-[#92400E] block">Dañados / rotos</label>
                                <input
                                    v-model.number="receptionIncidentForm.damaged_quantity"
                                    type="number"
                                    min="0"
                                    :max="itemForReceptionIncident.expected_quantity"
                                    class="w-full text-base font-bold text-[#0C2D48] tabular-nums rounded-xl border-[#FCD34D] bg-white"
                                />
                            </div>
                        </div>

                        <div v-if="receptionIncidentForm.damaged_quantity > 0" class="p-3 bg-[#F4F9FD] rounded-xl border border-[#C5DCF0] space-y-2">
                            <label class="font-bold text-[#0C2D48] block">Tipo y descripción del daño</label>
                            <select v-model="receptionIncidentForm.damage_type" class="w-full text-xs rounded-xl border-[#BFD6EC] bg-white">
                                <option value="rotura">Rotura / Quebrado</option>
                                <option value="fisura">Fisura / Fuga</option>
                                <option value="contaminacion">Contaminación</option>
                                <option value="deformacion">Deformación</option>
                                <option value="otro">Otro</option>
                            </select>
                            <input
                                v-model="receptionIncidentForm.damage_notes"
                                type="text"
                                placeholder="Descripción del daño..."
                                class="w-full text-xs rounded-xl border-[#BFD6EC] bg-white"
                            />
                        </div>

                        <div v-if="receptionShortage > 0" class="p-3 bg-[#FFF1F3] rounded-xl border border-[#F0BAC7] space-y-1">
                            <label class="font-bold text-[#C91F47] block">Faltan {{ receptionShortage }} envase(s). Motivo:</label>
                            <input
                                v-model="receptionIncidentForm.difference_reason"
                                type="text"
                                placeholder="Ej. Chofer entregó 1 menos..."
                                class="w-full text-xs rounded-xl border-[#F0BAC7] bg-white"
                            />
                        </div>
                    </div>

                    <div
                        v-if="Object.keys(receptionIncidentForm.errors || {}).length > 0"
                        role="alert"
                        class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                    >
                        <p v-for="(err, key) in receptionIncidentForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            @click="closeReceptionIncidentModal"
                            type="button"
                            class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0C2D48] border border-[#BFD6EC] text-xs font-bold shadow-sm cursor-pointer transition"
                        >
                            Cancelar
                        </button>
                        <button
                            @click="submitReceptionIncident"
                            :disabled="receptionIncidentForm.processing"
                            type="button"
                            class="planta-display h-11 px-4 rounded-full bg-[#D97706] hover:bg-[#B45309] text-white text-xs font-bold disabled:opacity-50 shadow-sm cursor-pointer transition"
                        >
                            {{ receptionIncidentForm.processing ? 'Guardando...' : 'Guardar incidencia' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: LLENADO PARCIAL (SOLO EXCEPCIÓN) -->
        <div
            v-if="showFillModal && itemToFill"
            @click.self="closeFillModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0C2D48]/55 backdrop-blur-[2px] p-4"
        >
            <div class="planta-page bg-[#EDF4FB] rounded-[26px] max-w-sm w-full overflow-hidden shadow-2xl">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(12,45,72,0.06)] flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#0891B2] uppercase tracking-wider block">Llenado parcial</span>
                        <h3 class="planta-display text-lg font-bold text-[#0C2D48] mt-0.5">
                            {{ itemToFill.customer_nickname || itemToFill.customer_name || 'Cliente' }}
                        </h3>
                    </div>
                    <button
                        @click="closeFillModal"
                        type="button"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl text-center space-y-3 shadow-sm">
                        <span class="text-xs font-bold text-[#0C2D48] block">Unidades llenadas (de {{ itemToFill.pending_quantity }})</span>
                        <div class="flex items-center justify-center gap-5">
                            <button
                                @click="decrementFillQty"
                                :disabled="fillForm.quantity <= 1"
                                type="button"
                                class="h-11 w-11 rounded-full bg-[#0C2D48] hover:bg-[#144063] text-white font-bold disabled:opacity-35 cursor-pointer shadow-sm"
                            >-</button>
                            <span class="planta-display text-4xl font-bold text-[#0C2D48] tabular-nums w-12 text-center leading-none">{{ fillForm.quantity }}</span>
                            <button
                                @click="incrementFillQty"
                                :disabled="fillForm.quantity >= itemToFill.pending_quantity"
                                type="button"
                                class="h-11 w-11 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white font-bold disabled:opacity-35 cursor-pointer shadow-sm"
                            >+</button>
                        </div>
                    </div>

                    <div
                        v-if="Object.keys(fillForm.errors || {}).length > 0"
                        role="alert"
                        class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                    >
                        <p v-for="(err, key) in fillForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            @click="closeFillModal"
                            type="button"
                            class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0C2D48] border border-[#BFD6EC] text-xs font-bold shadow-sm cursor-pointer transition"
                        >
                            Cancelar
                        </button>
                        <button
                            @click="submitFill"
                            :disabled="fillForm.processing"
                            type="button"
                            class="planta-display h-11 px-4 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-xs font-bold disabled:opacity-50 shadow-sm cursor-pointer transition"
                        >
                            {{ fillForm.processing ? 'Guardando...' : `Confirmar (${fillForm.quantity})` }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: INCIDENCIA EN LLENADO -->
        <div
            v-if="showFillIncidentModal && itemForFillIncident"
            @click.self="closeFillIncidentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0C2D48]/55 backdrop-blur-[2px] p-4"
        >
            <div class="planta-page bg-[#EDF4FB] rounded-[26px] max-w-md w-full overflow-hidden shadow-2xl">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(12,45,72,0.06)] flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-[#D97706] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                            <AlertTriangle class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-[#B45309] uppercase tracking-wider block">Incidencia en llenado</span>
                            <h3 class="planta-display text-lg font-bold text-[#0C2D48] leading-tight truncate mt-0.5">
                                {{ itemForFillIncident.customer_nickname || itemForFillIncident.customer_name || 'Cliente' }}
                            </h3>
                        </div>
                    </div>
                    <button
                        @click="closeFillIncidentModal"
                        type="button"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4 overflow-y-auto max-h-[70dvh]">
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-sm space-y-3.5 text-xs">
                        <div>
                            <label class="font-bold text-[#0C2D48] block mb-1.5">Cantidad dañada (máx. {{ itemForFillIncident.pending_quantity }})</label>
                            <input
                                v-model.number="fillIncidentForm.quantity"
                                type="number"
                                min="1"
                                :max="itemForFillIncident.pending_quantity"
                                class="w-28 h-11 text-center text-base font-bold text-[#0C2D48] tabular-nums bg-[#F7FAFD] focus:bg-white rounded-xl border border-[#BFD6EC] focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/20"
                            />
                        </div>
                        <div>
                            <label class="font-bold text-[#0C2D48] block mb-1.5">Tipo de daño</label>
                            <select v-model="fillIncidentForm.damage_type" class="w-full h-11 px-3 text-sm font-medium text-[#0C2D48] bg-[#F7FAFD] focus:bg-white rounded-xl border border-[#BFD6EC] focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/20">
                                <option value="rotura">Rotura</option>
                                <option value="fisura">Fisura / Fuga</option>
                                <option value="contaminacion">Contaminación</option>
                                <option value="deformacion">Deformación</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-bold text-[#0C2D48] block mb-1.5">Descripción (obligatorio)</label>
                            <textarea
                                v-model="fillIncidentForm.notes"
                                rows="2"
                                placeholder="Detalle del daño..."
                                class="w-full p-3 text-sm text-[#0C2D48] bg-[#F7FAFD] focus:bg-white rounded-xl border border-[#BFD6EC] focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/20 placeholder:text-xs placeholder:text-[#7C93AA]"
                            ></textarea>
                        </div>
                    </div>

                    <div
                        v-if="Object.keys(fillIncidentForm.errors || {}).length > 0"
                        role="alert"
                        class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                    >
                        <p v-for="(err, key) in fillIncidentForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            @click="closeFillIncidentModal"
                            type="button"
                            class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0C2D48] border border-[#BFD6EC] text-xs font-bold shadow-sm cursor-pointer transition"
                        >
                            Cancelar
                        </button>
                        <button
                            @click="submitFillIncident"
                            :disabled="fillIncidentForm.processing"
                            type="button"
                            class="planta-display h-11 px-4 rounded-full bg-[#D97706] hover:bg-[#B45309] text-white text-xs font-bold disabled:opacity-50 shadow-sm cursor-pointer transition"
                        >
                            {{ fillIncidentForm.processing ? 'Registrando...' : 'Registrar daño' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- HOJA INFERIOR (BOTTOM SHEET): ACCIONES SECUNDARIAS DE FIJOS EN MÓVIL -->
        <div
            v-if="actionSheetState.open && actionSheetState.item"
            @click.self="closeRowSheet"
            class="fixed inset-0 z-50 flex items-end justify-center bg-[#0C2D48]/55 backdrop-blur-[2px] sm:hidden"
        >
            <div class="planta-page bg-[#EDF4FB] rounded-t-[28px] w-full overflow-hidden shadow-2xl">
                <div class="bg-white px-5 pt-3 pb-4 shadow-[0_1px_0_rgba(12,45,72,0.06)]">
                    <div class="w-10 h-1 rounded-full bg-[#CBD5E1] mx-auto mb-3"></div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <span class="inline-block px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-[#0C2D48] text-white">
                                {{ actionSheetState.item.order_folio }}
                            </span>
                            <h3 class="planta-display text-lg font-bold text-[#0C2D48] truncate mt-1.5">
                                {{ actionSheetState.item.customer_nickname || actionSheetState.item.customer_name || 'Cliente' }}
                            </h3>
                        </div>
                        <button
                            type="button"
                            @click="closeRowSheet"
                            class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer shrink-0 transition"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <div class="p-4 space-y-2.5 pb-[max(1.5rem,env(safe-area-inset-bottom))]">
                    <template v-if="actionSheetState.tab === 'por-recibir'">
                        <button
                            type="button"
                            @click="() => { const it = actionSheetState.item; closeRowSheet(); handleReceiveOnlySingle(it); }"
                            class="w-full p-3.5 rounded-2xl bg-white border border-[#D4E4F4] shadow-sm text-left flex items-center gap-3 cursor-pointer"
                        >
                            <div class="w-10 h-10 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0">
                                <Check class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0C2D48]">Solo recibir</span>
                                <span class="block text-xs text-[#64748B]">Pasar a lista "Por llenar"</span>
                            </div>
                        </button>
                        <button
                            type="button"
                            @click="() => { const it = actionSheetState.item; closeRowSheet(); openReceptionIncidentModal(it); }"
                            class="w-full p-3.5 rounded-2xl bg-white border border-[#F3D59B] shadow-sm text-left flex items-center gap-3 cursor-pointer"
                        >
                            <div class="w-10 h-10 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0">
                                <AlertTriangle class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0C2D48]">Reportar faltante o daño</span>
                                <span class="block text-xs text-[#B45309]">Registrar incidencia en recepción</span>
                            </div>
                        </button>
                    </template>

                    <template v-else>
                        <button
                            v-if="actionSheetState.item.pending_quantity > 1"
                            type="button"
                            @click="() => { const it = actionSheetState.item; closeRowSheet(); openFillModal(it); }"
                            class="w-full p-3.5 rounded-2xl bg-white border border-[#D4E4F4] shadow-sm text-left flex items-center gap-3 cursor-pointer"
                        >
                            <div class="w-10 h-10 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                                <SlidersHorizontal class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0C2D48]">Llenar cantidad parcial</span>
                                <span class="block text-xs text-[#64748B]">Elegir cuántos envases marcar llenos</span>
                            </div>
                        </button>
                        <button
                            type="button"
                            @click="() => { const it = actionSheetState.item; closeRowSheet(); openFillIncidentModal(it); }"
                            class="w-full p-3.5 rounded-2xl bg-white border border-[#F3D59B] shadow-sm text-left flex items-center gap-3 cursor-pointer"
                        >
                            <div class="w-10 h-10 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0">
                                <AlertTriangle class="w-4 h-4" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0C2D48]">Reportar daño en lavado/llenado</span>
                                <span class="block text-xs text-[#B45309]">Registrar envase dañado</span>
                            </div>
                        </button>
                    </template>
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
