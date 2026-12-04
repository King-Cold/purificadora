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

const setTab = (tab) => {
    currentTab.value = tab;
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
        <template #header>
            <AdminPageHeader
                title="Fijos en Planta"
                mobile-title="Fijos"
                :icon-component="Factory"
                accent="purple"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Planta', href: route('planta.dashboard') },
                    { label: 'Fijos' },
                ]"
            />
        </template>

        <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-4 pb-24 md:pb-12">

            <div
                v-if="formError"
                class="p-3.5 rounded-2xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs sm:text-sm flex items-start gap-2.5"
            >
                <AlertTriangle class="w-4 h-4 shrink-0 mt-0.5" />
                <div class="font-semibold">{{ formError }}</div>
            </div>

            <!-- 2 pestañas minimalistas (Turquesa | Azul) -->
            <div class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_1px_2px_rgba(30,21,69,0.03)] p-1.5">
                <div class="grid grid-cols-2 sm:inline-grid gap-1.5">
                    <button
                        @click="setTab('por-recibir')"
                        type="button"
                        class="px-3.5 sm:px-5 py-2.5 rounded-xl text-xs font-bold transition-colors min-h-[42px] inline-flex items-center justify-center gap-2 cursor-pointer"
                        :class="currentTab === 'por-recibir'
                            ? 'bg-[#089D9B] text-white shadow-sm'
                            : 'bg-transparent text-[#5E5A70] hover:bg-[#DCF6F6] hover:text-[#077B79]'"
                    >
                        <PackageCheck class="w-4 h-4 shrink-0" />
                        <span>Por recibir</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums"
                            :class="currentTab === 'por-recibir' ? 'bg-white/25 text-white' : 'bg-[#DCF6F6] text-[#077B79]'"
                        >
                            {{ fixedPendingCount }}
                        </span>
                    </button>

                    <button
                        @click="setTab('por-llenar')"
                        type="button"
                        class="px-3.5 sm:px-5 py-2.5 rounded-xl text-xs font-bold transition-colors min-h-[42px] inline-flex items-center justify-center gap-2 cursor-pointer"
                        :class="currentTab === 'por-llenar'
                            ? 'bg-[#598FEF] text-white shadow-sm'
                            : 'bg-transparent text-[#5E5A70] hover:bg-[#EEF4FE] hover:text-[#3B76DF]'"
                    >
                        <Droplets class="w-4 h-4 shrink-0" />
                        <span>Por llenar</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums"
                            :class="currentTab === 'por-llenar' ? 'bg-white/25 text-white' : 'bg-[#EEF4FE] text-[#3B76DF]'"
                        >
                            {{ fixedToFillCount }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- PESTAÑA 1: POR RECIBIR (CON BOTÓN DIRECTO "RECIBIR Y LLENAR")             -->
            <!-- ========================================================================= -->
            <div v-if="currentTab === 'por-recibir'" class="space-y-3">
                <div
                    v-if="fixedPending.length > 0"
                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-[#F7F6FB] p-3.5 sm:px-4 sm:py-3 rounded-2xl border border-[#E6E4F0]"
                >
                    <span class="text-xs font-semibold text-[#5E5A70] tabular-nums">
                        <strong class="font-extrabold text-[#1E1545]">{{ fixedPending.length }} {{ fixedPending.length === 1 ? 'pedido' : 'pedidos' }}</strong>
                        · {{ totalPendingBottles }} envases por recibir
                    </span>

                    <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
                        <button
                            @click="handleReceiveOnlyAll"
                            :disabled="batchProcessing || eligibleForBatch.length === 0"
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-2 rounded-xl text-[11px] sm:text-xs font-bold border border-[#76DCDC] bg-white hover:bg-[#DCF6F6] text-[#077B79] transition-colors min-h-[40px] cursor-pointer disabled:opacity-50 whitespace-nowrap"
                            title="Recibir en Planta para lavar después"
                        >
                            <Check class="w-3.5 h-3.5 text-[#089D9B] shrink-0" />
                            <span>Solo recibir todos</span>
                        </button>

                        <button
                            @click="handleReceiveAndFillAll"
                            :disabled="batchProcessing || eligibleForBatch.length === 0"
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 px-2.5 sm:px-3.5 py-2 rounded-xl text-[11px] sm:text-xs font-bold bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white transition-colors min-h-[40px] cursor-pointer disabled:opacity-50 whitespace-nowrap"
                        >
                            <CheckCheck class="w-3.5 h-3.5 shrink-0" />
                            <span>Recibir y llenar todos</span>
                        </button>
                    </div>
                </div>

                <div
                    v-if="fixedPending.length === 0"
                    class="bg-white rounded-2xl border border-[#E6E4F0] p-10 text-center space-y-2"
                >
                    <div class="w-11 h-11 rounded-2xl bg-[#DCF6F6] text-[#089D9B] mx-auto flex items-center justify-center">
                        <PackageCheck class="w-5 h-5" />
                    </div>
                    <p class="text-sm font-bold text-[#1E1545]">No hay fijos pendientes de recibir</p>
                    <p class="text-xs text-[#6E6A80]">Cuando el repartidor recoja fijos de clientes, aparecerán aquí.</p>
                </div>

                <div v-else class="space-y-2.5">
                    <div
                        v-for="item in fixedPending"
                        :key="item.order_item_id"
                        class="bg-white rounded-2xl border border-[#E6E4F0] p-4 sm:px-5 shadow-[0_1px_2px_rgba(30,21,69,0.03)] hover:border-[#B6B5EA] transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3.5"
                    >
                        <!-- Cliente + folio + cantidad en naranja -->
                        <div class="flex items-start justify-between gap-3 min-w-0 flex-1">
                            <div class="min-w-0">
                                <h3 class="font-bold text-[#1E1545] text-[15px] sm:text-base leading-snug">
                                    {{ item.customer_nickname || item.customer_name || 'Cliente' }}
                                </h3>
                                <p class="flex items-center flex-wrap gap-1.5 text-xs text-[#6E6A80] mt-1">
                                    <span class="font-mono text-[11px] font-bold text-[#4B475C] bg-[#F4F3F8] px-2 py-0.5 rounded-md">
                                        {{ item.order_folio }}
                                    </span>
                                    <span v-if="item.customer_nickname && item.customer_name" class="truncate">
                                        {{ item.customer_name }}
                                    </span>
                                </p>
                            </div>

                            <span class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-[#FFEED1] border border-[#F5B84E] text-[#B85C00] text-xs font-extrabold tabular-nums whitespace-nowrap">
                                <PackageCheck class="w-3.5 h-3.5 text-[#E88300] shrink-0" />
                                <span>{{ item.expected_quantity }} {{ item.expected_quantity === 1 ? 'fijo' : 'fijos' }}</span>
                            </span>
                        </div>

                        <!-- Acciones: acción principal en morado #5F5DC4 + menú secundario en móvil -->
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                @click="openReceptionIncidentModal(item)"
                                type="button"
                                class="hidden sm:inline-flex h-10 px-3 rounded-xl items-center gap-1.5 text-xs font-bold text-[#C77605] bg-[#FEF6E6] hover:bg-[#FDEBC8] border border-[#FAD698] transition-colors cursor-pointer"
                                title="Reportar faltantes o envase dañado"
                            >
                                <AlertTriangle class="w-3.5 h-3.5 text-[#FA9B13]" />
                                <span>Incidencia</span>
                            </button>

                            <button
                                @click="handleReceiveOnlySingle(item)"
                                :disabled="Boolean(submittingItem[item.order_item_id])"
                                type="button"
                                class="hidden sm:inline-flex h-10 px-3 rounded-xl items-center gap-1.5 text-xs font-bold text-[#077B79] bg-[#DCF6F6] hover:bg-[#C3EFEF] border border-[#76DCDC] transition-colors cursor-pointer disabled:opacity-50"
                                title="Recibir y dejar en 'Por llenar'"
                            >
                                <Check class="w-3.5 h-3.5 text-[#089D9B]" />
                                <span>Solo recibir</span>
                            </button>

                            <button
                                @click="handleReceiveAndFillSingle(item)"
                                :disabled="Boolean(submittingItem[item.order_item_id])"
                                type="button"
                                class="flex-1 sm:flex-initial h-10 px-4 rounded-xl flex items-center justify-center gap-1.5 text-xs font-bold text-white bg-[#5F5DC4] hover:bg-[#4E4CB0] transition-colors cursor-pointer disabled:opacity-50 shadow-sm"
                                title="Recibir y marcar llenados en un paso"
                            >
                                <CheckCheck class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ submittingItem[item.order_item_id] === 'both' ? 'Guardando...' : 'Recibir y llenar' }}</span>
                            </button>

                            <button
                                type="button"
                                @click="openRowSheet(item, 'por-recibir')"
                                class="sm:hidden h-10 w-10 rounded-xl flex items-center justify-center text-[#077B79] bg-[#DCF6F6] hover:bg-[#C3EFEF] border border-[#76DCDC] transition-colors cursor-pointer shrink-0"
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
                <div
                    v-if="fixedToFill.length > 0"
                    class="flex items-center justify-between gap-3 bg-[#F7F6FB] p-3.5 sm:px-4 sm:py-3 rounded-2xl border border-[#E6E4F0]"
                >
                    <span class="text-xs font-semibold text-[#5E5A70] tabular-nums">
                        <strong class="font-extrabold text-[#1E1545]">{{ fixedToFill.length }} {{ fixedToFill.length === 1 ? 'pedido' : 'pedidos' }}</strong>
                        · {{ totalFillBottles }} envases en planta
                    </span>

                    <button
                        @click="handleFillAllDirect"
                        :disabled="batchProcessing"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-[#4BAF58] hover:bg-[#3D9B4A] text-white transition-colors min-h-[40px] cursor-pointer disabled:opacity-50 shrink-0"
                    >
                        <CheckCheck class="w-4 h-4" />
                        <span>Llenar todos ({{ totalFillBottles }})</span>
                    </button>
                </div>

                <div
                    v-if="fixedToFill.length === 0"
                    class="bg-white rounded-2xl border border-[#E6E4F0] p-10 text-center space-y-2"
                >
                    <div class="w-11 h-11 rounded-2xl bg-[#EEF4FE] text-[#598FEF] mx-auto flex items-center justify-center">
                        <Droplets class="w-5 h-5" />
                    </div>
                    <p class="text-sm font-bold text-[#1E1545]">No hay fijos pendientes por llenar</p>
                    <p class="text-xs text-[#6E6A80]">Todo envase marcado como lleno pasa directo a Reparto.</p>
                </div>

                <div v-else class="space-y-2.5">
                    <div
                        v-for="item in fixedToFill"
                        :key="item.order_item_id"
                        class="bg-white rounded-2xl border border-[#E6E4F0] p-4 sm:px-5 shadow-[0_1px_2px_rgba(30,21,69,0.03)] hover:border-[#BCE3C1] transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3.5"
                    >
                        <div class="flex items-start justify-between gap-3 min-w-0 flex-1">
                            <div class="min-w-0">
                                <h3 class="font-bold text-[#1E1545] text-[15px] sm:text-base leading-snug">
                                    {{ item.customer_nickname || item.customer_name || 'Cliente' }}
                                </h3>
                                <p class="flex items-center flex-wrap gap-1.5 text-xs text-[#6E6A80] mt-1">
                                    <span class="font-mono text-[11px] font-bold text-[#4B475C] bg-[#F4F3F8] px-2 py-0.5 rounded-md">
                                        {{ item.order_folio }}
                                    </span>
                                    <span v-if="item.customer_nickname && item.customer_name" class="truncate">
                                        {{ item.customer_name }}
                                    </span>
                                </p>
                            </div>

                            <span class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-[#FFEED1] border border-[#F5B84E] text-[#B85C00] text-xs font-extrabold tabular-nums whitespace-nowrap">
                                <Droplets class="w-3.5 h-3.5 text-[#E88300] shrink-0" />
                                <span>{{ item.pending_quantity }} {{ item.pending_quantity === 1 ? 'fijo' : 'fijos' }}</span>
                            </span>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                @click="openFillIncidentModal(item)"
                                type="button"
                                class="hidden sm:inline-flex h-10 px-3 rounded-xl items-center gap-1.5 text-xs font-bold text-[#C77605] bg-[#FEF6E6] hover:bg-[#FDEBC8] border border-[#FAD698] transition-colors cursor-pointer"
                                title="Reportar envase dañado en lavado/llenado"
                            >
                                <AlertTriangle class="w-3.5 h-3.5 text-[#FA9B13]" />
                                <span>Incidencia</span>
                            </button>

                            <button
                                v-if="item.pending_quantity > 1"
                                @click="openFillModal(item)"
                                type="button"
                                class="hidden sm:inline-flex h-10 px-3 rounded-xl items-center gap-1.5 text-xs font-bold text-[#4F4DB2] bg-[#ECECFB] hover:bg-[#DFDEF8] border border-[#B6B5EA] transition-colors cursor-pointer"
                                title="Llenar cantidad parcial"
                            >
                                <SlidersHorizontal class="w-3.5 h-3.5 text-[#5F5DC4]" />
                                <span>Parcial</span>
                            </button>

                            <button
                                @click="handleFillSingleDirect(item)"
                                :disabled="Boolean(submittingItem[item.order_item_id])"
                                type="button"
                                class="flex-1 sm:flex-initial h-10 px-4 rounded-xl flex items-center justify-center gap-1.5 text-xs font-bold text-white bg-[#4BAF58] hover:bg-[#3D9B4A] transition-colors cursor-pointer disabled:opacity-50 shadow-sm"
                            >
                                <Check class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ submittingItem[item.order_item_id] === 'fill' ? 'Guardando...' : `Llenar (${item.pending_quantity})` }}</span>
                            </button>

                            <button
                                type="button"
                                @click="openRowSheet(item, 'por-llenar')"
                                class="sm:hidden h-10 w-10 rounded-xl flex items-center justify-center text-[#4F4DB2] bg-[#ECECFB] hover:bg-[#DFDEF8] border border-[#B6B5EA] transition-colors cursor-pointer shrink-0"
                                aria-label="Más opciones"
                            >
                                <MoreHorizontal class="w-4 h-4" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: INCIDENCIA EN RECEPCIÓN -->
        <div
            v-if="showReceptionIncidentModal && itemForReceptionIncident"
            @click.self="closeReceptionIncidentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#1E1545]/50 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#E9E7F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E9E7F0] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#9A670E] uppercase tracking-wider block">Incidencia en recepción</span>
                        <h3 class="text-base font-bold text-[#292638]">
                            {{ itemForReceptionIncident.customer_nickname || itemForReceptionIncident.customer_name || 'Cliente' }}
                        </h3>
                        <p class="text-xs text-[#747181]">Esperados: {{ itemForReceptionIncident.expected_quantity }} fijos</p>
                    </div>
                    <button
                        @click="closeReceptionIncidentModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#747181] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="p-3 bg-[#EEF8EF] rounded-xl border border-[#BCE3C1] space-y-1">
                            <label class="font-bold text-[#358840] block">Aptos recibidos</label>
                            <input
                                v-model.number="receptionIncidentForm.received_quantity"
                                type="number"
                                min="0"
                                :max="itemForReceptionIncident.expected_quantity"
                                class="w-full text-base font-bold text-[#292638] tabular-nums rounded-xl border-[#BCE3C1] bg-white"
                            />
                        </div>

                        <div class="p-3 bg-[#FEF5E6] rounded-xl border border-[#F5DFB5] space-y-1">
                            <label class="font-bold text-[#9A670E] block">Dañados / rotos</label>
                            <input
                                v-model.number="receptionIncidentForm.damaged_quantity"
                                type="number"
                                min="0"
                                :max="itemForReceptionIncident.expected_quantity"
                                class="w-full text-base font-bold text-[#292638] tabular-nums rounded-xl border-[#F5DFB5] bg-white"
                            />
                        </div>
                    </div>

                    <div v-if="receptionIncidentForm.damaged_quantity > 0" class="p-3 bg-[#F4F3F8] rounded-xl border border-[#E9E7F0] space-y-2">
                        <label class="font-semibold text-[#292638] block">Tipo y descripción del daño</label>
                        <select v-model="receptionIncidentForm.damage_type" class="w-full text-xs rounded-xl border-[#E9E7F0]">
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
                            class="w-full text-xs rounded-xl border-[#E9E7F0]"
                        />
                    </div>

                    <div v-if="receptionShortage > 0" class="p-3 bg-[#FCECEF] rounded-xl border border-[#F6C8D2] space-y-1">
                        <label class="font-bold text-[#B91C3C] block">Faltan {{ receptionShortage }} envase(s). Motivo:</label>
                        <input
                            v-model="receptionIncidentForm.difference_reason"
                            type="text"
                            placeholder="Ej. Chofer entregó 1 menos..."
                            class="w-full text-xs rounded-xl border-[#F6C8D2] bg-white"
                        />
                    </div>
                </div>

                <div
                    v-if="Object.keys(receptionIncidentForm.errors || {}).length > 0"
                    role="alert"
                    class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                >
                    <p v-for="(err, key) in receptionIncidentForm.errors" :key="key">{{ err }}</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E9E7F0]">
                    <button
                        @click="closeReceptionIncidentModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#292638] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        @click="submitReceptionIncident"
                        :disabled="receptionIncidentForm.processing"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#D99A27] hover:bg-[#C0851B] text-white text-xs font-bold min-h-[40px] disabled:opacity-50 cursor-pointer"
                    >
                        {{ receptionIncidentForm.processing ? 'Guardando...' : 'Guardar incidencia' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: LLENADO PARCIAL (SOLO EXCEPCIÓN) -->
        <div
            v-if="showFillModal && itemToFill"
            @click.self="closeFillModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#1E1545]/50 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-sm w-full p-5 sm:p-6 shadow-2xl border border-[#E9E7F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E9E7F0] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#5F5DC4] uppercase tracking-wider block">Llenado parcial</span>
                        <h3 class="text-base font-bold text-[#292638]">
                            {{ itemToFill.customer_nickname || itemToFill.customer_name || 'Cliente' }}
                        </h3>
                    </div>
                    <button
                        @click="closeFillModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#747181] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 bg-[#F4F3F8] rounded-xl text-center space-y-2">
                    <span class="text-xs font-semibold text-[#747181] block">Unidades llenadas (de {{ itemToFill.pending_quantity }})</span>
                    <div class="flex items-center justify-center gap-4">
                        <button
                            @click="decrementFillQty"
                            :disabled="fillForm.quantity <= 1"
                            type="button"
                            class="h-11 w-11 rounded-xl bg-white border border-[#E9E7F0] text-[#292638] font-bold disabled:opacity-40 cursor-pointer"
                        >-</button>
                        <span class="text-3xl font-black text-[#1E1545] tabular-nums w-12 text-center">{{ fillForm.quantity }}</span>
                        <button
                            @click="incrementFillQty"
                            :disabled="fillForm.quantity >= itemToFill.pending_quantity"
                            type="button"
                            class="h-11 w-11 rounded-xl bg-white border border-[#E9E7F0] text-[#292638] font-bold disabled:opacity-40 cursor-pointer"
                        >+</button>
                    </div>
                </div>

                <div
                    v-if="Object.keys(fillForm.errors || {}).length > 0"
                    role="alert"
                    class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                >
                    <p v-for="(err, key) in fillForm.errors" :key="key">{{ err }}</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E9E7F0]">
                    <button
                        @click="closeFillModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#292638] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        @click="submitFill"
                        :disabled="fillForm.processing"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white text-xs font-bold min-h-[40px] disabled:opacity-50 cursor-pointer"
                    >
                        {{ fillForm.processing ? 'Guardando...' : `Confirmar (${fillForm.quantity})` }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: INCIDENCIA EN LLENADO -->
        <div
            v-if="showFillIncidentModal && itemForFillIncident"
            @click.self="closeFillIncidentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#1E1545]/50 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#E9E7F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E9E7F0] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#9A670E] uppercase tracking-wider block">Incidencia en llenado</span>
                        <h3 class="text-base font-bold text-[#292638]">
                            {{ itemForFillIncident.customer_nickname || itemForFillIncident.customer_name || 'Cliente' }}
                        </h3>
                    </div>
                    <button
                        @click="closeFillIncidentModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#747181] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="font-semibold text-[#292638] block mb-1">Cantidad dañada (máx. {{ itemForFillIncident.pending_quantity }})</label>
                        <input
                            v-model.number="fillIncidentForm.quantity"
                            type="number"
                            min="1"
                            :max="itemForFillIncident.pending_quantity"
                            class="w-28 text-center text-base font-bold tabular-nums rounded-xl border-[#E9E7F0]"
                        />
                    </div>
                    <div>
                        <label class="font-semibold text-[#292638] block mb-1">Tipo de daño</label>
                        <select v-model="fillIncidentForm.damage_type" class="w-full text-xs rounded-xl border-[#E9E7F0]">
                            <option value="rotura">Rotura</option>
                            <option value="fisura">Fisura / Fuga</option>
                            <option value="contaminacion">Contaminación</option>
                            <option value="deformacion">Deformación</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-semibold text-[#292638] block mb-1">Descripción (obligatorio)</label>
                        <textarea
                            v-model="fillIncidentForm.notes"
                            rows="2"
                            placeholder="Detalle del daño..."
                            class="w-full text-xs rounded-xl border-[#E9E7F0]"
                        ></textarea>
                    </div>
                </div>

                <div
                    v-if="Object.keys(fillIncidentForm.errors || {}).length > 0"
                    role="alert"
                    class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                >
                    <p v-for="(err, key) in fillIncidentForm.errors" :key="key">{{ err }}</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E9E7F0]">
                    <button
                        @click="closeFillIncidentModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#292638] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        @click="submitFillIncident"
                        :disabled="fillIncidentForm.processing"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#D99A27] hover:bg-[#C0851B] text-white text-xs font-bold min-h-[40px] disabled:opacity-50 cursor-pointer"
                    >
                        {{ fillIncidentForm.processing ? 'Registrando...' : 'Registrar daño' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- HOJA INFERIOR (BOTTOM SHEET): ACCIONES SECUNDARIAS DE FIJOS EN MÓVIL -->
        <div
            v-if="actionSheetState.open && actionSheetState.item"
            @click.self="closeRowSheet"
            class="fixed inset-0 z-50 flex items-end justify-center bg-[#1E1545]/50 backdrop-blur-[2px] sm:hidden"
        >
            <div class="bg-white rounded-t-3xl w-full p-5 space-y-3 shadow-2xl border-t border-[#E9E7F0] pb-[max(1.5rem,env(safe-area-inset-bottom))]">
                <div class="w-10 h-1 rounded-full bg-[#D8D4E3] mx-auto"></div>
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span class="text-[11px] font-mono font-bold text-[#747181] block">{{ actionSheetState.item.order_folio }}</span>
                        <h3 class="text-base font-extrabold text-[#1E1545] truncate">
                            {{ actionSheetState.item.customer_nickname || actionSheetState.item.customer_name || 'Cliente' }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="closeRowSheet"
                        class="h-8 w-8 rounded-xl bg-[#F4F3F8] text-[#747181] flex items-center justify-center cursor-pointer shrink-0"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-2 pt-1">
                    <template v-if="actionSheetState.tab === 'por-recibir'">
                        <button
                            type="button"
                            @click="() => { const it = actionSheetState.item; closeRowSheet(); handleReceiveOnlySingle(it); }"
                            class="w-full h-11 px-4 rounded-xl bg-[#DCF6F6] border border-[#76DCDC] text-[#077B79] text-xs font-bold flex items-center gap-2.5 cursor-pointer"
                        >
                            <Check class="w-4 h-4" />
                            <span>Solo recibir (lavar después)</span>
                        </button>
                        <button
                            type="button"
                            @click="() => { const it = actionSheetState.item; closeRowSheet(); openReceptionIncidentModal(it); }"
                            class="w-full h-11 px-4 rounded-xl bg-[#FEF5E6] border border-[#F5DFB5] text-[#9A670E] text-xs font-bold flex items-center gap-2.5 cursor-pointer"
                        >
                            <AlertTriangle class="w-4 h-4" />
                            <span>Reportar faltante o daño</span>
                        </button>
                    </template>

                    <template v-else>
                        <button
                            v-if="actionSheetState.item.pending_quantity > 1"
                            type="button"
                            @click="() => { const it = actionSheetState.item; closeRowSheet(); openFillModal(it); }"
                            class="w-full h-11 px-4 rounded-xl bg-[#F8F7FC] border border-[#E9E7F0] text-[#1E1545] text-xs font-bold flex items-center gap-2.5 cursor-pointer"
                        >
                            <SlidersHorizontal class="w-4 h-4 text-[#747181]" />
                            <span>Llenar cantidad parcial</span>
                        </button>
                        <button
                            type="button"
                            @click="() => { const it = actionSheetState.item; closeRowSheet(); openFillIncidentModal(it); }"
                            class="w-full h-11 px-4 rounded-xl bg-[#FEF5E6] border border-[#F5DFB5] text-[#9A670E] text-xs font-bold flex items-center gap-2.5 cursor-pointer"
                        >
                            <AlertTriangle class="w-4 h-4" />
                            <span>Reportar daño en lavado/llenado</span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
