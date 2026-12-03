<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import RepartoToolbar from '@/Components/RepartoToolbar.vue';
import RepartoOrderCard from '@/Components/RepartoOrderCard.vue';
import RepartoActionSheet from '@/Components/RepartoActionSheet.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import CashTenderControl from '@/Components/CashTenderControl.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { alertWarning, confirmAction } from '@/utils/swal';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    AlertTriangle,
    ArrowUpFromLine,
    Check,
    CheckCheck,
    CheckCircle2,
    ChevronRight,
    ExternalLink,
    HandHelping,
    PackageCheck,
    Phone,
    Plus,
    SlidersHorizontal,
    Truck,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    driver: {
        type: Object,
        required: true,
    },
    activeRoute: {
        type: Object,
        nullable: true,
    },
    journeyStatus: {
        type: String,
        default: 'sin_iniciar',
    },
    journeyStatusLabel: {
        type: String,
        default: 'Sin iniciar',
    },
    truckState: {
        type: Object,
        default: () => ({ exchange_full_available: 0 }),
    },
    activeTab: {
        type: String,
        default: 'por_recoger',
    },
    activeZone: {
        type: String,
        default: 'all',
    },
    tabCounts: {
        type: Object,
        default: () => ({ por_recoger: 0, por_entregar: 0, ready_in_plant_orders: 0, ready_in_plant_bottles: 0 }),
    },
    zoneCounts: {
        type: Object,
        default: () => ({ all: 0, none: 0 }),
    },
    zones: {
        type: Array,
        default: () => [],
    },
    items: {
        type: Array,
        default: () => [],
    },
    lastUpdatedAt: {
        type: String,
        default: '',
    },
});

const page = usePage();
const formError = computed(() =>
    page.props.errors?.route ||
    page.props.errors?.stop ||
    page.props.errors?.quantity ||
    page.props.errors?.collect ||
    page.props.errors?.deliver ||
    page.props.errors?.cancel ||
    page.props.errors?.load ||
    page.props.errors?.incident ||
    null
);

// 3 pestañas claras: 'por_recoger' | 'por_recoger_planta' (Por subir) | 'por_entregar'
const currentTab = computed(() => {
    if (props.activeTab === 'por_recoger_planta') {
        return 'por_recoger_planta';
    }
    if (props.activeTab === 'por_entregar') {
        return 'por_entregar';
    }
    return 'por_recoger';
});

const changeTab = (tabKey) => {
    router.get(
        route('repartidor.reparto'),
        { tab: tabKey, zone: props.activeZone },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const zoneTabs = computed(() => {
    const source = (props.zones && props.zones.length > 0)
        ? props.zones
        : (page.props.deliveryZones || [
            { key: 'north', name: 'Norte' },
            { key: 'south', name: 'Sur' },
            { key: 'east', name: 'Este' },
            { key: 'west', name: 'Oeste' },
        ]);
    return [
        { key: 'all', label: 'Todas' },
        ...source.map((z) => ({ key: z.key, label: z.name })),
        { key: 'none', label: 'Sin zona' },
    ];
});

const changeZone = (zoneKey) => {
    router.get(
        route('repartidor.reparto'),
        { tab: currentTab.value, zone: zoneKey },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

/* =========================================================================
   DETALLE DE PEDIDO Y DOMICILIO
   ========================================================================= */
const showDetailModal = ref(false);
const selectedDetailItem = ref(null);

const openDetailModal = (item) => {
    selectedDetailItem.value = item;
    showDetailModal.value = true;
};

const closeDetailModal = () => {
    showDetailModal.value = false;
    selectedDetailItem.value = null;
};

/* =========================================================================
   RECOGIDA DE FIJOS (POR RECOGER)
   ========================================================================= */
const showCollectModal = ref(false);
const itemToCollect = ref(null);
const isAdvancePaymentMode = ref(false);

const unitPrice = computed(() => itemToCollect.value?.unit_price || 15);

const collectForm = useForm({
    quantity: 1,
    is_advance_payment: false,
    cash_tendered: 0,
    notes: '',
});

const openCollectModal = (item) => {
    itemToCollect.value = item;
    const initialQty = item.fixed_to_collect || item.fixed_quantity || 1;
    isAdvancePaymentMode.value = false;
    collectForm.quantity = initialQty;
    collectForm.is_advance_payment = false;
    collectForm.cash_tendered = initialQty * unitPrice.value;
    collectForm.notes = '';
    collectForm.clearErrors();
    showCollectModal.value = true;
};

const toggleAdvanceMode = () => {
    isAdvancePaymentMode.value = !isAdvancePaymentMode.value;
    collectForm.is_advance_payment = isAdvancePaymentMode.value;
    if (isAdvancePaymentMode.value) {
        collectForm.cash_tendered = collectForm.quantity * unitPrice.value;
    }
};

const incrementCollectQty = () => {
    const max = itemToCollect.value?.fixed_to_collect || itemToCollect.value?.fixed_quantity || 99;
    if (collectForm.quantity < max) {
        collectForm.quantity++;
        if (isAdvancePaymentMode.value) {
            collectForm.cash_tendered = collectForm.quantity * unitPrice.value;
        }
    }
};

const decrementCollectQty = () => {
    if (collectForm.quantity > 1) {
        collectForm.quantity--;
        if (isAdvancePaymentMode.value) {
            collectForm.cash_tendered = collectForm.quantity * unitPrice.value;
        }
    }
};

const closeCollectModal = () => {
    showCollectModal.value = false;
    itemToCollect.value = null;
};

const submitCollection = () => {
    if (!itemToCollect.value || collectForm.processing) return;

    collectForm.post(route('repartidor.orders.collect-fixed', itemToCollect.value.id), {
        preserveScroll: true,
        onSuccess: () => closeCollectModal(),
    });
};

/* =========================================================================
   CANCELAR PEDIDO (SOLO EN POR RECOGER)
   ========================================================================= */
const showCancelModal = ref(false);
const itemToCancel = ref(null);
const cancelForm = useForm({ reason: '' });

const openCancelModal = (item) => {
    itemToCancel.value = item;
    cancelForm.reason = '';
    cancelForm.clearErrors();
    showCancelModal.value = true;
};

const closeCancelModal = () => {
    showCancelModal.value = false;
    itemToCancel.value = null;
};

const submitCancelOrder = () => {
    if (!itemToCancel.value || cancelForm.processing) return;

    if (cancelForm.reason.trim().length < 5) {
        alertWarning('Indica un motivo válido de cancelación (mínimo 5 caracteres).');
        return;
    }

    cancelForm.post(route('repartidor.orders.cancel', itemToCancel.value.id), {
        preserveScroll: true,
        onSuccess: () => closeCancelModal(),
    });
};

/* =========================================================================
   INCIDENCIA EN RECOGIDA O ENTREGA (SIEMPRE PERSISTE EN BD)
   ========================================================================= */
const showIncidentModal = ref(false);
const itemForIncident = ref(null);
const incidentTabType = ref('por_recoger');
const incidentForm = useForm({
    reason: 'Cliente no entregó envases completos',
    notes: '',
    stage: 'por_recoger',
});

const openIncidentModal = (item, tab) => {
    itemForIncident.value = item;
    incidentTabType.value = tab;
    incidentForm.stage = tab;
    incidentForm.reason = tab === 'por_recoger' ? 'Cliente no entregó envases completos' : 'Cliente ausente en domicilio';
    incidentForm.notes = '';
    incidentForm.clearErrors();
    showIncidentModal.value = true;
};

const closeIncidentModal = () => {
    showIncidentModal.value = false;
    itemForIncident.value = null;
};

const submitIncident = () => {
    if (!itemForIncident.value || incidentForm.processing) return;

    incidentForm.post(route('repartidor.orders.incident', itemForIncident.value.id), {
        preserveScroll: true,
        onSuccess: () => closeIncidentModal(),
    });
};

/* =========================================================================
   SUBIR FIJOS LISTOS DE PLANTA AL CAMIÓN (DENTRO DE POR ENTREGAR)
   ========================================================================= */
const uploadingSingle = ref({});
const batchUploading = ref(false);

const handleDirectLoadSingle = (item) => {
    const qty = item.fixed_ready_to_load || item.fixed_quantity || 1;
    uploadingSingle.value[item.id] = true;
    router.post(
        route('repartidor.ready-to-load.accept'),
        { order_id: item.id, quantity: qty },
        {
            preserveScroll: true,
            onFinish: () => {
                uploadingSingle.value[item.id] = false;
            },
        }
    );
};

const handleDirectLoadAll = async () => {
    const bottles = props.tabCounts.ready_in_plant_bottles || props.tabCounts.por_recoger_planta || 0;
    if (bottles <= 0 || batchUploading.value) return;

    const res = await confirmAction({
        title: '¿Subir todos los fijos listos al camión?',
        text: `Se cargarán ${bottles} botellón(es) listos en Planta para salir a entregar.`,
        confirmText: 'Sí, subir al camión',
        tone: 'primary',
    });

    if (!res) return;

    batchUploading.value = true;
    router.post(
        route('repartidor.ready-to-load.accept-all'),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                batchUploading.value = false;
            },
        }
    );
};

// Modal parcial opcional si sube menos fijos
const showPlantLoadModal = ref(false);
const itemToPlantLoad = ref(null);
const plantLoadForm = useForm({
    order_id: null,
    quantity: 1,
    difference_reason: '',
    notes: '',
});

const maxPlantReady = computed(() => itemToPlantLoad.value?.fixed_ready_to_load || itemToPlantLoad.value?.fixed_quantity || 1);

const openPlantLoadModal = (item) => {
    itemToPlantLoad.value = item;
    const initialQty = item.fixed_ready_to_load || item.fixed_quantity || 1;
    plantLoadForm.order_id = item.id;
    plantLoadForm.quantity = initialQty;
    plantLoadForm.difference_reason = '';
    plantLoadForm.notes = '';
    plantLoadForm.clearErrors();
    showPlantLoadModal.value = true;
};

const closePlantLoadModal = () => {
    showPlantLoadModal.value = false;
    itemToPlantLoad.value = null;
};

const incrementPlantLoadQty = () => {
    if (plantLoadForm.quantity < maxPlantReady.value) {
        plantLoadForm.quantity++;
    }
};

const decrementPlantLoadQty = () => {
    if (plantLoadForm.quantity > 1) {
        plantLoadForm.quantity--;
    }
};

const submitPlantLoad = () => {
    if (!itemToPlantLoad.value || plantLoadForm.processing) return;

    plantLoadForm.post(route('repartidor.ready-to-load.accept'), {
        preserveScroll: true,
        onSuccess: () => closePlantLoadModal(),
    });
};

// Incidencia en carga desde Planta
const showPlantIncidentModal = ref(false);
const itemForPlantIncident = ref(null);
const plantIncidentForm = useForm({
    order_id: null,
    quantity: 1,
    damage_type: 'rotura',
    notes: '',
});

const maxPlantIncidentQty = computed(() => itemForPlantIncident.value?.fixed_ready_to_load || itemForPlantIncident.value?.fixed_quantity || 1);

const openPlantLoadIncidentModal = (item) => {
    itemForPlantIncident.value = item;
    plantIncidentForm.order_id = item.id;
    plantIncidentForm.quantity = 1;
    plantIncidentForm.damage_type = 'rotura';
    plantIncidentForm.notes = '';
    plantIncidentForm.clearErrors();
    showPlantIncidentModal.value = true;
};

const closePlantLoadIncidentModal = () => {
    showPlantIncidentModal.value = false;
    itemForPlantIncident.value = null;
};

const submitPlantIncident = () => {
    if (!itemForPlantIncident.value || plantIncidentForm.processing) return;

    plantIncidentForm.post(route('repartidor.ready-to-load.incident'), {
        preserveScroll: true,
        onSuccess: () => closePlantLoadIncidentModal(),
    });
};

/* =========================================================================
   CONFIRMAR ENTREGA Y COBRO (POR ENTREGAR)
   ========================================================================= */
const showDeliverModal = ref(false);
const itemToDeliver = ref(null);

const deliverForm = useForm({
    quantity_delivered: 1,
    payment_action: 'already_paid',
    cash_tendered: 0,
    units_paid_cash: 0,
    notes: '',
});

const isDeliverExchange = computed(() => itemToDeliver.value?.operation_type === 'intercambio' && (itemToDeliver.value?.fixed_in_truck || 0) === 0);

const exchangeTruckStock = computed(() => Number(props.truckState?.exchange_full_available || 0));

const maxAvailableInTruck = computed(() => {
    if (!itemToDeliver.value) return 1;
    if (isDeliverExchange.value) {
        const pending = itemToDeliver.value.exchange_pending || itemToDeliver.value.exchange_quantity || 1;
        return Math.max(1, Math.min(pending, exchangeTruckStock.value || pending));
    }
    return itemToDeliver.value.fixed_in_truck || 1;
});

const isExchangeOutOfStock = computed(() => isDeliverExchange.value && exchangeTruckStock.value <= 0);

const openDeliverModal = (item) => {
    itemToDeliver.value = item;
    const isEx = item.operation_type === 'intercambio' && (item.fixed_in_truck || 0) === 0;
    const initialQty = isEx
        ? Math.max(1, Math.min(item.exchange_pending || item.exchange_quantity || 1, Number(props.truckState?.exchange_full_available || item.exchange_pending || 1)))
        : (item.fixed_in_truck || item.fixed_to_deliver || 1);
    deliverForm.quantity_delivered = initialQty;

    const advanceCovered = item.advance_paid_bottles || 0;
    if (item.is_advance_paid || advanceCovered >= initialQty) {
        deliverForm.payment_action = 'already_paid';
        deliverForm.units_paid_cash = 0;
        deliverForm.cash_tendered = 0;
    } else {
        deliverForm.payment_action = 'full_cash';
        const unpaid = Math.max(0, initialQty - advanceCovered);
        deliverForm.units_paid_cash = unpaid;
        deliverForm.cash_tendered = unpaid * (item.unit_price || 15);
    }

    deliverForm.notes = '';
    deliverForm.clearErrors();
    showDeliverModal.value = true;
};

const closeDeliverModal = (force = false) => {
    if (force !== true && deliverForm.processing) return;
    showDeliverModal.value = false;
    itemToDeliver.value = null;
};

const deliverUnitPrice = computed(() => itemToDeliver.value?.unit_price || 15);

const coveredByAdvance = computed(() => {
    if (!itemToDeliver.value) return 0;
    return Math.min(deliverForm.quantity_delivered, itemToDeliver.value.advance_paid_bottles || 0);
});

const unpaidUnitsToDeliver = computed(() => {
    return Math.max(0, deliverForm.quantity_delivered - coveredByAdvance.value);
});

const pendingAmountTotal = computed(() => {
    return unpaidUnitsToDeliver.value * deliverUnitPrice.value;
});

const onQuantityDeliveredChange = (delta) => {
    const newQty = deliverForm.quantity_delivered + delta;
    if (newQty >= 1 && newQty <= maxAvailableInTruck.value) {
        deliverForm.quantity_delivered = newQty;
        if (unpaidUnitsToDeliver.value === 0) {
            deliverForm.payment_action = 'already_paid';
            deliverForm.units_paid_cash = 0;
            deliverForm.cash_tendered = 0;
        } else {
            if (deliverForm.payment_action === 'already_paid') {
                deliverForm.payment_action = 'full_cash';
            }
            if (deliverForm.payment_action === 'full_cash') {
                deliverForm.units_paid_cash = unpaidUnitsToDeliver.value;
                deliverForm.cash_tendered = pendingAmountTotal.value;
            }
        }
    }
};

const selectPaymentAction = (action) => {
    deliverForm.payment_action = action;
    if (action === 'full_cash') {
        deliverForm.units_paid_cash = unpaidUnitsToDeliver.value;
        deliverForm.cash_tendered = pendingAmountTotal.value;
    } else if (action === 'partial_cash') {
        deliverForm.units_paid_cash = Math.max(1, unpaidUnitsToDeliver.value - 1);
        deliverForm.cash_tendered = deliverForm.units_paid_cash * deliverUnitPrice.value;
    } else if (action === 'defer') {
        deliverForm.units_paid_cash = 0;
        deliverForm.cash_tendered = 0;
    }
};

const changeReturnAmount = computed(() => {
    const required = deliverForm.units_paid_cash * deliverUnitPrice.value;
    return Math.max(0, Number(deliverForm.cash_tendered || 0) - required);
});

const submitDeliver = () => {
    if (!itemToDeliver.value || deliverForm.processing || isExchangeOutOfStock.value) return;

    const targetRoute = isDeliverExchange.value
        ? route('repartidor.orders.deliver-exchange', itemToDeliver.value.id)
        : route('repartidor.orders.deliver-fixed', itemToDeliver.value.id);

    deliverForm.post(targetRoute, {
        preserveScroll: true,
        onSuccess: () => closeDeliverModal(true),
    });
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(val || 0));
};

const routeSearchQuery = ref('');
const filteredItems = computed(() => {
    const q = routeSearchQuery.value.trim().toLowerCase();
    if (!q) return props.items;
    return props.items.filter((item) => {
        const haystack = [
            item.customer_nickname,
            item.customer_name,
            item.address_short,
            item.address_reference,
            item.folio,
            item.customer_phone,
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase();
        return haystack.includes(q);
    });
});

const deliveringSingle = ref({});

const handleDeliverAction = (item) => {
    openDeliverModal(item);
};

const showZoneFilters = ref(props.activeZone !== 'all');
const activeZoneLabel = computed(() => {
    const found = zoneTabs.value.find((z) => z.key === props.activeZone);
    return found ? found.label : 'Todas';
});

const showActionSheet = ref(false);
const actionSheetItem = ref(null);

const openActionSheet = (item) => {
    actionSheetItem.value = item;
    showActionSheet.value = true;
};

const closeActionSheet = () => {
    showActionSheet.value = false;
    actionSheetItem.value = null;
};

const hasOpenModal = computed(() =>
    showActionSheet.value ||
    showDetailModal.value ||
    showCollectModal.value ||
    showCancelModal.value ||
    showIncidentModal.value ||
    showDeliverModal.value ||
    showPlantLoadModal.value ||
    showPlantIncidentModal.value
);

const handleModalEscape = (e) => {
    if (e.key !== 'Escape') return;
    if (showActionSheet.value) closeActionSheet();
    else if (showDetailModal.value) closeDetailModal();
    else if (showCollectModal.value) closeCollectModal();
    else if (showCancelModal.value) closeCancelModal();
    else if (showIncidentModal.value) closeIncidentModal();
    else if (showDeliverModal.value) closeDeliverModal();
    else if (showPlantLoadModal.value) closePlantLoadModal();
    else if (showPlantIncidentModal.value) closePlantLoadIncidentModal();
};

onMounted(() => {
    window.addEventListener('keydown', handleModalEscape);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleModalEscape);
});

useAutoRefreshOnFocus(['items', 'tabCounts', 'zoneCounts', 'truckState', 'lastUpdatedAt'], {
    shouldSkip: () =>
        hasOpenModal.value ||
        batchUploading.value ||
        Object.values(uploadingSingle.value).some(Boolean) ||
        Object.values(deliveringSingle.value).some(Boolean),
});
</script>

<template>
    <Head title="Reparto" />

    <AuthenticatedLayout wide>
        <template #header>
            <AdminPageHeader
                title="Reparto"
                subtitle="Recoge envases vacíos, sube pedidos preparados y entrega en ruta."
                :icon-component="Truck"
                accent="blue"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Reparto', href: route('repartidor.dashboard') },
                    { label: 'Operación diaria' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('repartidor.direct-service.create')"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-[#1E1545] text-white hover:bg-[#2B1F60] shadow-sm transition min-h-[40px] shrink-0"
                    >
                        <Plus class="w-4 h-4" />
                        <span class="sm:hidden">Al paso</span>
                        <span class="hidden sm:inline">Pedido al paso</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8 py-3.5 sm:py-5 space-y-3 pb-24 md:pb-12">

            <div
                v-if="formError"
                class="p-3.5 rounded-2xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs sm:text-sm flex items-start gap-2.5"
            >
                <AlertTriangle class="w-4 h-4 shrink-0 mt-0.5" />
                <div class="font-semibold">{{ formError }}</div>
            </div>

            <!-- Barra compacta unificada: 3 pestañas con colores diferenciados + buscador + zona -->
            <RepartoToolbar
                v-model:search-query="routeSearchQuery"
                v-model:show-zones="showZoneFilters"
                :active-zone="activeZone"
                :active-zone-label="activeZoneLabel"
                :zone-tabs="zoneTabs"
                :zone-counts="zoneCounts"
                @select-zone="changeZone"
            >
                <template #tabs>
                    <div class="grid grid-cols-3 gap-1.5 bg-[#F1F6FA] p-1 rounded-xl border border-[#DCE6F0]">
                        <!-- Por recoger: Turquesa / Esmeralda -->
                        <button
                            type="button"
                            @click="changeTab('por_recoger')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 cursor-pointer"
                            :class="currentTab === 'por_recoger'
                                ? 'bg-[#0D9488] text-white shadow-[0_2px_8px_rgba(13,148,136,0.28)]'
                                : 'text-[#334155] hover:bg-[#E6F7F5] hover:text-[#0F766E]'"
                        >
                            <div class="inline-flex items-center gap-1">
                                <HandHelping class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span
                                    class="sm:hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums leading-none"
                                    :class="currentTab === 'por_recoger' ? 'bg-white/25 text-white' : 'bg-white text-[#0D9488] border border-[#CCFBF1]'"
                                >
                                    {{ tabCounts.por_recoger || 0 }}
                                </span>
                            </div>
                            <span class="truncate max-w-full leading-tight">Por recoger</span>
                            <span
                                class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums shrink-0 leading-none"
                                :class="currentTab === 'por_recoger' ? 'bg-white/25 text-white' : 'bg-white text-[#0D9488] border border-[#CCFBF1]'"
                            >
                                {{ tabCounts.por_recoger || 0 }}
                            </span>
                        </button>

                        <!-- Por subir: Índigo vibrante -->
                        <button
                            type="button"
                            @click="changeTab('por_recoger_planta')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 cursor-pointer"
                            :class="currentTab === 'por_recoger_planta'
                                ? 'bg-[#5B4CE6] text-white shadow-[0_2px_8px_rgba(91,76,230,0.28)]'
                                : 'text-[#334155] hover:bg-[#EEF0FE] hover:text-[#4F46E5]'"
                        >
                            <div class="inline-flex items-center gap-1">
                                <ArrowUpFromLine class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span
                                    class="sm:hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums leading-none"
                                    :class="currentTab === 'por_recoger_planta' ? 'bg-white/25 text-white' : 'bg-white text-[#5B4CE6] border border-[#E0E7FF]'"
                                >
                                    {{ tabCounts.por_recoger_planta || 0 }}
                                </span>
                            </div>
                            <span class="truncate max-w-full leading-tight">Por subir</span>
                            <span
                                class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums shrink-0 leading-none"
                                :class="currentTab === 'por_recoger_planta' ? 'bg-white/25 text-white' : 'bg-white text-[#5B4CE6] border border-[#E0E7FF]'"
                            >
                                {{ tabCounts.por_recoger_planta || 0 }}
                            </span>
                        </button>

                        <!-- Por entregar: Azul Puritronic -->
                        <button
                            type="button"
                            @click="changeTab('por_entregar')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 cursor-pointer"
                            :class="currentTab === 'por_entregar'
                                ? 'bg-[#0071BA] text-white shadow-[0_2px_8px_rgba(0,113,186,0.28)]'
                                : 'text-[#334155] hover:bg-[#EAF4FB] hover:text-[#0071BA]'"
                        >
                            <div class="inline-flex items-center gap-1">
                                <PackageCheck class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span
                                    class="sm:hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums leading-none"
                                    :class="currentTab === 'por_entregar' ? 'bg-white/25 text-white' : 'bg-white text-[#0071BA] border border-[#C8E3F6]'"
                                >
                                    {{ tabCounts.por_entregar || 0 }}
                                </span>
                            </div>
                            <span class="truncate max-w-full leading-tight">Por entregar</span>
                            <span
                                class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums shrink-0 leading-none"
                                :class="currentTab === 'por_entregar' ? 'bg-white/25 text-white' : 'bg-white text-[#0071BA] border border-[#C8E3F6]'"
                            >
                                {{ tabCounts.por_entregar || 0 }}
                            </span>
                        </button>
                    </div>
                </template>
            </RepartoToolbar>

            <!-- Banner rápido en Por subir: subir todos los fijos listos desde Planta -->
            <div
                v-if="currentTab === 'por_recoger_planta' && (tabCounts.ready_in_plant_bottles || 0) > 0"
                class="p-3 sm:p-4 bg-[#EEF0FE] border border-[#C7D2FE] rounded-2xl flex flex-wrap items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-[#5B4CE6] text-white flex items-center justify-center shrink-0">
                        <ArrowUpFromLine class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs sm:text-sm font-extrabold text-[#0F2442]">
                            {{ tabCounts.ready_in_plant_bottles }} botellón(es) fijos listos en Planta
                        </p>
                        <p class="text-[11px] text-[#475569]">
                            Súbelos al camión en un toque para entregarlos en ruta.
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="handleDirectLoadAll"
                    :disabled="batchUploading"
                    class="w-full sm:w-auto px-4 py-2 rounded-xl text-xs font-bold bg-[#26845B] hover:bg-[#1E6C4A] text-white shadow-sm transition inline-flex items-center justify-center gap-1.5 cursor-pointer min-h-[40px] disabled:opacity-50 shrink-0"
                >
                    <CheckCheck class="w-4 h-4" aria-hidden="true" />
                    <span>{{ batchUploading ? 'Subiendo...' : 'Subir todos al camión' }}</span>
                </button>
            </div>

            <!-- Lista operativa de tarjetas compactas -->
            <div
                v-if="filteredItems.length === 0"
                class="bg-white rounded-2xl border border-[#DCE6F0] shadow-[0_1px_3px_rgba(15,36,66,0.05)] p-8 sm:p-10 text-center space-y-2"
            >
                <div class="w-11 h-11 rounded-2xl bg-[#EAF4FB] text-[#0071BA] border border-[#C8E3F6] mx-auto flex items-center justify-center">
                    <Truck class="w-5 h-5" aria-hidden="true" />
                </div>
                <p class="text-sm font-extrabold text-[#0F2442]">
                    <template v-if="routeSearchQuery">
                        No hay coincidencias para "{{ routeSearchQuery }}"
                    </template>
                    <template v-else>
                        {{ currentTab === 'por_recoger'
                            ? 'No hay fijos pendientes por recoger'
                            : (currentTab === 'por_recoger_planta' ? 'No hay fijos listos por subir en Planta' : 'No hay pedidos pendientes por entregar') }}
                    </template>
                </p>
                <p class="text-xs text-[#64748B]">
                    <template v-if="routeSearchQuery">
                        Limpia el filtro de búsqueda para ver todas las paradas.
                    </template>
                    <template v-else>
                        {{ currentTab === 'por_recoger'
                            ? 'Los nuevos pedidos de botellones fijos aparecerán aquí.'
                            : (currentTab === 'por_recoger_planta'
                                ? 'Cuando Planta termine de llenar tus botellones fijos, aparecerán aquí para subirlos al camión.'
                                : 'Cuando subas fijos al camión o tengas pedidos de cambio, aparecerán aquí.') }}
                    </template>
                </p>
            </div>

            <div v-else class="space-y-2.5">
                <RepartoOrderCard
                    v-for="item in filteredItems"
                    :key="item.id"
                    :customer-name="item.customer_nickname || item.customer_name || 'Cliente'"
                    :quantity-label="currentTab === 'por_recoger'
                        ? `${item.fixed_to_collect || item.fixed_quantity} ${(item.fixed_to_collect || item.fixed_quantity) === 1 ? 'fijo' : 'fijos'}`
                        : (currentTab === 'por_recoger_planta'
                            ? `${item.fixed_ready_to_load || item.fixed_quantity} ${(item.fixed_ready_to_load || item.fixed_quantity) === 1 ? 'fijo' : 'fijos'}`
                            : (item.operation_type === 'intercambio' && (item.fixed_in_truck || 0) === 0
                                ? `${item.exchange_pending || item.exchange_quantity || item.total_bottles} cambio`
                                : `${item.fixed_in_truck || item.fixed_to_deliver || item.total_bottles} ${(item.fixed_in_truck || item.fixed_to_deliver || item.total_bottles) === 1 ? 'fijo' : 'fijos'}`))"
                    :show-payment-state="currentTab === 'por_entregar'"
                    :amount-due="Number(item.unpaid_amount || 0)"
                    :is-advance-paid="currentTab === 'por_entregar' && Boolean(item.is_advance_paid)"
                    :address="item.address_short || 'Sin ubicación registrada'"
                    :zone="item.zone_label || 'Sin zona'"
                    :reference="item.address_reference || ''"
                    :maps-url="item.maps_url || null"
                    :maps-is-exact="Boolean(item.maps_is_exact)"
                    :has-real-street="Boolean(item.has_real_street)"
                    :action-label="currentTab === 'por_recoger'
                        ? `Recoger (${item.fixed_to_collect || item.fixed_quantity})`
                        : (currentTab === 'por_recoger_planta'
                            ? (uploadingSingle[item.id] ? 'Subiendo...' : `Subir (${item.fixed_ready_to_load || item.fixed_quantity})`)
                            : (deliveringSingle[item.id] ? 'Abriendo...' : 'Entregar'))"
                    :action-icon="currentTab === 'por_recoger' ? Check : (currentTab === 'por_recoger_planta' ? ArrowUpFromLine : CheckCircle2)"
                    :action-loading="currentTab === 'por_recoger_planta' ? Boolean(uploadingSingle[item.id]) : (currentTab === 'por_entregar' ? Boolean(deliveringSingle[item.id]) : false)"
                    @action="currentTab === 'por_recoger' ? openCollectModal(item) : (currentTab === 'por_recoger_planta' ? handleDirectLoadSingle(item) : handleDeliverAction(item))"
                    @menu="openActionSheet(item)"
                />
            </div>
        </div>

        <!-- HOJA INFERIOR (MENÚ DE TRES PUNTOS): ACCIONES SECUNDARIAS -->
        <RepartoActionSheet
            :show="showActionSheet && Boolean(actionSheetItem)"
            :folio="actionSheetItem?.folio || ''"
            :customer-name="actionSheetItem?.customer_nickname || actionSheetItem?.customer_name || 'Cliente'"
            :zone="actionSheetItem?.zone_label || ''"
            :address="actionSheetItem?.address_short || 'Sin ubicación registrada'"
            :reference="actionSheetItem?.address_reference || ''"
            :phone="actionSheetItem?.customer_phone || ''"
            :maps-url="actionSheetItem?.maps_url || null"
            :maps-is-exact="Boolean(actionSheetItem?.maps_is_exact)"
            :has-real-street="Boolean(actionSheetItem?.has_real_street)"
            :show-incident="true"
            :show-cancel="currentTab === 'por_recoger'"
            @close="closeActionSheet"
            @view-details="() => { const it = actionSheetItem; closeActionSheet(); openDetailModal(it); }"
            @report-incident="() => { const it = actionSheetItem; closeActionSheet(); currentTab === 'por_recoger_planta' ? openPlantLoadIncidentModal(it) : openIncidentModal(it, currentTab); }"
            @cancel-order="() => { const it = actionSheetItem; closeActionSheet(); openCancelModal(it); }"
        >
            <template #extra-actions>
                <button
                    v-if="currentTab === 'por_recoger_planta' && actionSheetItem && (actionSheetItem.fixed_ready_to_load || actionSheetItem.fixed_quantity) > 1"
                    type="button"
                    @click="() => { const it = actionSheetItem; closeActionSheet(); openPlantLoadModal(it); }"
                    class="w-full p-2.5 rounded-xl bg-[#F8FAFC] hover:bg-[#EAF4FB]/60 border border-[#E2E8F0] hover:border-[#BCE0F7] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#EEF0FE] text-[#5B4CE6] flex items-center justify-center shrink-0">
                            <SlidersHorizontal class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-extrabold text-[#0F2442]">Subir cantidad parcial</span>
                            <span class="block text-[11px] text-[#64748B] truncate">Elegir cuántos envases subir al camión</span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#94A3B8] shrink-0" aria-hidden="true" />
                </button>
            </template>
        </RepartoActionSheet>

        <!-- MODAL: DETALLE DEL CLIENTE -->
        <div
            v-if="showDetailModal && selectedDetailItem"
            @click.self="closeDetailModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#0071BA] uppercase tracking-wider block">Detalle de entrega</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ selectedDetailItem.customer_nickname || selectedDetailItem.customer_name || 'Cliente' }}
                        </h3>
                        <p v-if="selectedDetailItem.customer_nickname && selectedDetailItem.customer_name" class="text-xs text-[#64748B]">
                            {{ selectedDetailItem.customer_name }}
                        </p>
                    </div>
                    <button
                        @click="closeDetailModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div class="p-3 bg-[#F8FAFC] border border-[#E6EEF5] rounded-xl flex items-center justify-between">
                        <span class="text-[#64748B] font-semibold">Folio</span>
                        <span class="font-mono font-bold text-[#0F2442]">{{ selectedDetailItem.folio }}</span>
                    </div>

                    <div class="p-3 bg-[#F8FAFC] border border-[#E6EEF5] rounded-xl space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[#64748B] font-semibold block">Domicilio completo</span>
                                <span class="text-[#0F2442] leading-relaxed block">{{ selectedDetailItem.address_summary || 'Sin ubicación registrada' }}</span>
                                <span v-if="selectedDetailItem.address_reference" class="text-[#475569] italic block mt-0.5">Ref: {{ selectedDetailItem.address_reference }}</span>
                            </div>
                            <span
                                v-if="selectedDetailItem.zone_label && selectedDetailItem.zone_label !== 'Sin zona'"
                                class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white border border-[#DCE6F0] text-[#0071BA] shrink-0"
                            >
                                {{ selectedDetailItem.zone_label }}
                            </span>
                        </div>

                        <div v-if="selectedDetailItem.maps_url" class="space-y-1">
                            <a
                                :href="selectedDetailItem.maps_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full py-2.5 px-3 rounded-xl font-bold inline-flex items-center justify-center gap-1.5 text-xs transition"
                                :class="selectedDetailItem.maps_is_exact
                                    ? 'bg-[#0071BA] hover:bg-[#005B96] text-white shadow-sm'
                                    : 'bg-white border border-[#C8E3F6] text-[#0071BA] hover:bg-[#EAF4FB]'"
                            >
                                <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span>
                                    {{ selectedDetailItem.maps_is_exact
                                        ? 'Cómo llegar en Google Maps (Pin GPS)'
                                        : (selectedDetailItem.has_real_street ? 'Buscar dirección en Google Maps' : 'Abrir Google Maps') }}
                                </span>
                            </a>
                            <p v-if="!selectedDetailItem.maps_is_exact" class="text-[11px] text-[#64748B] leading-snug">
                                {{ selectedDetailItem.has_real_street
                                    ? 'Sin coordenadas GPS exactas: Google Maps buscará la calle escrita.'
                                    : 'Este pedido no tiene pin GPS ni calle registrada; se abrirá Google Maps en la localidad.' }}
                            </p>
                        </div>
                    </div>

                    <div v-if="selectedDetailItem.customer_phone" class="p-3 bg-[#EAF4FB]/70 border border-[#C8E3F6] rounded-xl flex items-center justify-between">
                        <div>
                            <span class="text-[#64748B] font-semibold block">Teléfono</span>
                            <span class="font-mono text-[#0F2442] font-bold">{{ selectedDetailItem.customer_phone }}</span>
                        </div>
                        <a
                            :href="`tel:${selectedDetailItem.customer_phone}`"
                            class="px-3.5 py-2 rounded-xl bg-[#0071BA] hover:bg-[#005B96] text-white font-bold inline-flex items-center gap-1.5 text-xs"
                        >
                            <Phone class="w-3.5 h-3.5" />
                            <span>Llamar</span>
                        </a>
                    </div>
                </div>

                <div class="flex justify-end pt-2 border-t border-[#E6EEF5]">
                    <button
                        @click="closeDetailModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Cerrar
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: CONFIRMAR RECOGIDA -->
        <div
            v-if="showCollectModal && itemToCollect"
            @click.self="closeCollectModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#0D9488] uppercase tracking-wider block">Recogida de fijos</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ itemToCollect.customer_nickname || itemToCollect.customer_name || 'Cliente' }}
                        </h3>
                        <p class="text-xs text-[#64748B]">Pendientes: {{ itemToCollect.fixed_to_collect || itemToCollect.fixed_quantity }} envases</p>
                    </div>
                    <button
                        @click="closeCollectModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 bg-[#F8FAFC] border border-[#E6EEF5] rounded-xl text-center space-y-2.5">
                    <span class="text-xs font-semibold text-[#64748B] block">Botellones vacíos recogidos</span>
                    <div class="flex items-center justify-center gap-4">
                        <button
                            @click="decrementCollectQty"
                            :disabled="collectForm.quantity <= 1"
                            type="button"
                            class="h-11 w-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                        >-</button>
                        <span class="text-3xl font-black text-[#0F2442] tabular-nums w-12 text-center">{{ collectForm.quantity }}</span>
                        <button
                            @click="incrementCollectQty"
                            :disabled="collectForm.quantity >= (itemToCollect.fixed_to_collect || itemToCollect.fixed_quantity)"
                            type="button"
                            class="h-11 w-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                        >+</button>
                    </div>
                </div>

                <!-- Pago anticipado opcional -->
                <div class="p-3 bg-[#EAF4FB]/70 rounded-xl border border-[#C8E3F6] flex items-center justify-between gap-3">
                    <div>
                        <span class="text-xs font-bold text-[#0F2442] block">¿Pagó por adelantado?</span>
                        <span class="text-[11px] text-[#64748B]">
                            {{ isAdvancePaymentMode ? `Cobra ${formatCurrency(collectForm.quantity * unitPrice)} ahora` : 'Se cobrará al entregar' }}
                        </span>
                    </div>
                    <button
                        @click="toggleAdvanceMode"
                        type="button"
                        class="px-3 py-2 rounded-xl text-xs font-bold border transition cursor-pointer min-h-[38px]"
                        :class="isAdvancePaymentMode ? 'bg-[#0071BA] text-white border-[#0071BA]' : 'bg-white text-[#0F2442] border-[#DCE6F0]'"
                    >
                        {{ isAdvancePaymentMode ? 'Sí, pagado' : 'Al entregar' }}
                    </button>
                </div>

                <CashTenderControl
                    v-if="isAdvancePaymentMode"
                    v-model="collectForm.cash_tendered"
                    :amount-due="collectForm.quantity * unitPrice"
                    label="Efectivo recibido (pago adelantado)"
                    compact
                />

                <div
                    v-if="Object.keys(collectForm.errors || {}).length > 0"
                    role="alert"
                    class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                >
                    <p v-for="(err, key) in collectForm.errors" :key="key">{{ err }}</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        @click="closeCollectModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        @click="submitCollection"
                        :disabled="collectForm.processing || (isAdvancePaymentMode && Number(collectForm.cash_tendered || 0) < (collectForm.quantity * unitPrice))"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#26845B] hover:bg-[#1E6C4A] text-white text-xs font-bold min-h-[40px] disabled:opacity-50 cursor-pointer"
                    >
                        {{ collectForm.processing ? 'Guardando...' : `Confirmar (${collectForm.quantity})` }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: CANCELAR PEDIDO (POR RECOGER) -->
        <div
            v-if="showCancelModal && itemToCancel"
            @click.self="closeCancelModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-[#F6C8D2] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#E82147] uppercase tracking-wider block">Cancelar pedido</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ itemToCancel.customer_nickname || itemToCancel.customer_name || 'Cliente' }}
                        </h3>
                        <p class="text-xs text-[#64748B] font-mono">{{ itemToCancel.folio }}</p>
                    </div>
                    <button
                        @click="closeCancelModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-2 text-xs">
                    <label class="font-semibold text-[#0F2442] block">Motivo obligatorio:</label>
                    <textarea
                        v-model="cancelForm.reason"
                        rows="3"
                        placeholder="Ej. Cliente canceló por teléfono..."
                        class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-[#E82147] focus:ring-[#E82147]/20"
                    ></textarea>
                </div>

                <div
                    v-if="Object.keys(cancelForm.errors || {}).length > 0"
                    role="alert"
                    class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                >
                    <p v-for="(err, key) in cancelForm.errors" :key="key">{{ err }}</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        @click="closeCancelModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Volver
                    </button>
                    <button
                        @click="submitCancelOrder"
                        :disabled="cancelForm.processing"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#E82147] hover:bg-[#C91A3B] text-white text-xs font-bold min-h-[40px] disabled:opacity-50 cursor-pointer"
                    >
                        {{ cancelForm.processing ? 'Cancelando...' : 'Confirmar cancelación' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: INCIDENCIA DE RECOGIDA O ENTREGA (PERSISTIDO EN BD) -->
        <div
            v-if="showIncidentModal && itemForIncident"
            @click.self="closeIncidentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-[#F5DFB5] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#9A670E] uppercase tracking-wider block">
                            {{ incidentTabType === 'por_recoger' ? 'Incidencia en recogida' : 'Incidencia en entrega' }}
                        </span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ itemForIncident.customer_nickname || itemForIncident.customer_name || 'Cliente' }}
                        </h3>
                        <p class="text-xs text-[#64748B] font-mono">{{ itemForIncident.folio }}</p>
                    </div>
                    <button
                        @click="closeIncidentModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="font-semibold text-[#0F2442] block mb-1">Motivo</label>
                        <select v-model="incidentForm.reason" class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-[#0071BA] focus:ring-[#0071BA]">
                            <option value="Cliente ausente en domicilio">Cliente ausente en domicilio</option>
                            <option value="Cliente no entregó envases completos">Cliente no entregó envases completos</option>
                            <option value="Envase con daño visible">Envase con daño visible</option>
                            <option value="Dirección inaccesible">Dirección inaccesible</option>
                            <option value="Otro motivo">Otro motivo</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-semibold text-[#0F2442] block mb-1">Observaciones (opcional)</label>
                        <textarea
                            v-model="incidentForm.notes"
                            rows="2"
                            placeholder="Detalles adicionales..."
                            class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-[#0071BA] focus:ring-[#0071BA]"
                        ></textarea>
                    </div>
                </div>

                <div
                    v-if="Object.keys(incidentForm.errors || {}).length > 0"
                    role="alert"
                    class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                >
                    <p v-for="(err, key) in incidentForm.errors" :key="key">{{ err }}</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        @click="closeIncidentModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        @click="submitIncident"
                        :disabled="incidentForm.processing"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#D99A27] hover:bg-[#C0851B] text-white text-xs font-bold min-h-[40px] disabled:opacity-50 cursor-pointer"
                    >
                        {{ incidentForm.processing ? 'Guardando...' : 'Guardar incidencia' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: ENTREGA Y COBRO -->
        <div
            v-if="showDeliverModal && itemToDeliver"
            @click.self="closeDeliverModal()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4 max-h-[90dvh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#0071BA] uppercase tracking-wider block">Entrega y cobro</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ itemToDeliver.customer_nickname || itemToDeliver.customer_name || 'Cliente' }}
                        </h3>
                        <p v-if="isDeliverExchange" class="text-xs text-[#64748B]">
                            En camión: {{ exchangeTruckStock }} cambios · Pedido: {{ itemToDeliver.exchange_pending || itemToDeliver.exchange_quantity }}
                        </p>
                        <p v-else class="text-xs text-[#64748B]">
                            En camión: {{ itemToDeliver.fixed_in_truck || itemToDeliver.fixed_to_deliver }} fijos
                        </p>
                    </div>
                    <button
                        @click="closeDeliverModal()"
                        :disabled="deliverForm.processing"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center disabled:opacity-40 cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div
                    v-if="isExchangeOutOfStock"
                    class="p-3.5 rounded-xl bg-[#FEF5E6] border border-[#F5DFB5] text-[#9A670E] text-xs font-semibold flex items-center gap-2"
                >
                    <AlertTriangle class="w-4 h-4 shrink-0" />
                    <span>No tienes botellones de cambio llenos disponibles en el camión para entregar este pedido.</span>
                </div>

                <div class="p-3 bg-[#F8FAFC] border border-[#E6EEF5] rounded-xl text-center space-y-2">
                    <span class="text-xs font-semibold text-[#64748B] block">Unidades entregadas</span>
                    <div class="flex items-center justify-center gap-4">
                        <button
                            @click="onQuantityDeliveredChange(-1)"
                            :disabled="deliverForm.quantity_delivered <= 1"
                            type="button"
                            class="h-10 w-10 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                        >-</button>
                        <span class="text-2xl font-black text-[#0F2442] tabular-nums w-12 text-center">{{ deliverForm.quantity_delivered }}</span>
                        <button
                            @click="onQuantityDeliveredChange(1)"
                            :disabled="deliverForm.quantity_delivered >= maxAvailableInTruck"
                            type="button"
                            class="h-10 w-10 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                        >+</button>
                    </div>
                    <p v-if="isDeliverExchange" class="text-[11px] font-medium text-[#0071BA]">
                        Política 1:1 · Recibes {{ deliverForm.quantity_delivered }} {{ deliverForm.quantity_delivered === 1 ? 'botellón vacío' : 'botellones vacíos' }}
                    </p>
                </div>

                <div v-if="unpaidUnitsToDeliver === 0" class="p-3.5 bg-[#E8F5EE] rounded-xl border border-[#BFE6D0] text-center text-xs text-[#26845B] font-semibold">
                    Pagado por adelantado · Saldo $0.00
                </div>

                <div v-else class="space-y-3 text-xs">
                    <div class="p-3 bg-[#EAF4FB] rounded-xl flex items-center justify-between">
                        <span class="font-semibold text-[#0F2442]">Total ({{ unpaidUnitsToDeliver }} × ${{ deliverUnitPrice }})</span>
                        <span class="text-base font-black text-[#0071BA] tabular-nums">{{ formatCurrency(pendingAmountTotal) }}</span>
                    </div>

                    <div class="space-y-2">
                        <button
                            type="button"
                            @click="selectPaymentAction('full_cash')"
                            class="w-full p-3 rounded-xl border text-left flex items-center justify-between cursor-pointer"
                            :class="deliverForm.payment_action === 'full_cash' ? 'bg-[#EAF4FB] border-[#0071BA] font-bold text-[#0F2442]' : 'bg-white border-[#DCE6F0] text-[#334155]'"
                        >
                            <span>Efectivo completo ({{ formatCurrency(pendingAmountTotal) }})</span>
                            <CheckCircle2 v-if="deliverForm.payment_action === 'full_cash'" class="w-4 h-4 text-[#0071BA]" />
                        </button>

                        <button
                            v-if="unpaidUnitsToDeliver > 1"
                            type="button"
                            @click="selectPaymentAction('partial_cash')"
                            class="w-full p-3 rounded-xl border text-left flex items-center justify-between cursor-pointer"
                            :class="deliverForm.payment_action === 'partial_cash' ? 'bg-[#EAF4FB] border-[#0071BA] font-bold text-[#0F2442]' : 'bg-white border-[#DCE6F0] text-[#334155]'"
                        >
                            <span>Pago parcial + fiado</span>
                            <CheckCircle2 v-if="deliverForm.payment_action === 'partial_cash'" class="w-4 h-4 text-[#0071BA]" />
                        </button>

                        <div v-if="deliverForm.payment_action === 'partial_cash'" class="p-3 bg-[#FEF5E6] rounded-xl border border-[#F5DFB5] flex items-center justify-between">
                            <span class="font-semibold text-[#9A670E]">Paga hoy:</span>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="deliverForm.units_paid_cash = Math.max(1, deliverForm.units_paid_cash - 1); deliverForm.cash_tendered = deliverForm.units_paid_cash * deliverUnitPrice"
                                    class="h-8 w-8 rounded-lg bg-white border border-[#DCE6F0] font-bold cursor-pointer"
                                >-</button>
                                <span class="font-bold tabular-nums">{{ deliverForm.units_paid_cash }} ({{ formatCurrency(deliverForm.units_paid_cash * deliverUnitPrice) }})</span>
                                <button
                                    type="button"
                                    @click="deliverForm.units_paid_cash = Math.min(unpaidUnitsToDeliver - 1, deliverForm.units_paid_cash + 1); deliverForm.cash_tendered = deliverForm.units_paid_cash * deliverUnitPrice"
                                    class="h-8 w-8 rounded-lg bg-white border border-[#DCE6F0] font-bold cursor-pointer"
                                >+</button>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="selectPaymentAction('defer')"
                            class="w-full p-3 rounded-xl border text-left flex items-center justify-between cursor-pointer"
                            :class="deliverForm.payment_action === 'defer' ? 'bg-[#EAF4FB] border-[#0071BA] font-bold text-[#0F2442]' : 'bg-white border-[#DCE6F0] text-[#334155]'"
                        >
                            <span>Dejar fiado</span>
                            <CheckCircle2 v-if="deliverForm.payment_action === 'defer'" class="w-4 h-4 text-[#0071BA]" />
                        </button>
                    </div>

                    <CashTenderControl
                        v-if="deliverForm.payment_action === 'full_cash' || deliverForm.payment_action === 'partial_cash'"
                        v-model="deliverForm.cash_tendered"
                        :amount-due="deliverForm.units_paid_cash * deliverUnitPrice"
                        label="Efectivo recibido:"
                        compact
                    />
                </div>

                <div
                    v-if="Object.keys(deliverForm.errors || {}).length > 0"
                    role="alert"
                    class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                >
                    <p v-for="(err, key) in deliverForm.errors" :key="key">{{ err }}</p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        @click="closeDeliverModal()"
                        :disabled="deliverForm.processing"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] disabled:opacity-40 cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        @click="submitDeliver"
                        :disabled="deliverForm.processing || isExchangeOutOfStock || ((deliverForm.payment_action === 'full_cash' || deliverForm.payment_action === 'partial_cash') && Number(deliverForm.cash_tendered || 0) < (deliverForm.units_paid_cash * deliverUnitPrice))"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#0071BA] hover:bg-[#005B96] text-white text-xs font-bold min-h-[40px] disabled:opacity-50 cursor-pointer"
                    >
                        {{ deliverForm.processing ? 'Guardando...' : 'Confirmar entrega' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: SUBIDA PARCIAL DESDE PLANTA -->
        <div
            v-if="showPlantLoadModal && itemToPlantLoad"
            @click.self="closePlantLoadModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-sm w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#5B4CE6] uppercase tracking-wider block">Subir al camión</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ itemToPlantLoad.customer_nickname || itemToPlantLoad.customer_name || 'Cliente' }}
                        </h3>
                    </div>
                    <button
                        @click="closePlantLoadModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 bg-[#F8FAFC] border border-[#E6EEF5] rounded-xl text-center space-y-2">
                    <span class="text-xs font-semibold text-[#64748B] block">Listos en Planta: {{ maxPlantReady }}</span>
                    <div class="flex items-center justify-center gap-4">
                        <button
                            type="button"
                            @click="decrementPlantLoadQty"
                            :disabled="plantLoadForm.quantity <= 1"
                            class="w-11 h-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                        >-</button>
                        <span class="text-3xl font-black text-[#0F2442] tabular-nums w-12 text-center">{{ plantLoadForm.quantity }}</span>
                        <button
                            type="button"
                            @click="incrementPlantLoadQty"
                            :disabled="plantLoadForm.quantity >= maxPlantReady"
                            class="w-11 h-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                        >+</button>
                    </div>
                </div>

                <div v-if="plantLoadForm.quantity < maxPlantReady" class="text-xs">
                    <label class="block font-semibold text-[#0F2442] mb-1">Motivo de diferencia (opcional)</label>
                    <input
                        v-model="plantLoadForm.difference_reason"
                        type="text"
                        placeholder="Ej. Espacio en camión..."
                        class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-[#5B4CE6] focus:ring-[#5B4CE6]"
                    />
                </div>

                <div
                    v-if="Object.keys(plantLoadForm.errors || {}).length > 0"
                    role="alert"
                    class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                >
                    <p v-for="(err, key) in plantLoadForm.errors" :key="key">{{ err }}</p>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        type="button"
                        @click="closePlantLoadModal"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        @click="submitPlantLoad"
                        :disabled="plantLoadForm.processing"
                        class="px-4 py-2 rounded-xl bg-[#26845B] hover:bg-[#1E6C4A] text-white text-xs font-bold min-h-[40px] disabled:opacity-50 cursor-pointer"
                    >
                        {{ plantLoadForm.processing ? 'Guardando...' : `Subir (${plantLoadForm.quantity})` }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: INCIDENCIA DE CARGA EN PLANTA -->
        <div
            v-if="showPlantIncidentModal && itemForPlantIncident"
            @click.self="closePlantLoadIncidentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-[#F5DFB5] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#9A670E] uppercase tracking-wider block">Incidencia en Planta</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ itemForPlantIncident.customer_nickname || itemForPlantIncident.customer_name || 'Cliente' }}
                        </h3>
                    </div>
                    <button
                        @click="closePlantLoadIncidentModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-[#0F2442] mb-1">Cantidad (máx. {{ maxPlantIncidentQty }})</label>
                        <input
                            v-model.number="plantIncidentForm.quantity"
                            type="number"
                            min="1"
                            :max="maxPlantIncidentQty"
                            class="w-24 text-center font-bold rounded-xl border-[#DCE6F0] focus:border-[#0071BA] focus:ring-[#0071BA]"
                        />
                    </div>
                    <div>
                        <label class="block font-semibold text-[#0F2442] mb-1">Tipo</label>
                        <select v-model="plantIncidentForm.damage_type" class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-[#0071BA] focus:ring-[#0071BA]">
                            <option value="rotura">Rotura / Roto</option>
                            <option value="fisura">Fisura / Gotea</option>
                            <option value="contaminacion">Contaminación</option>
                            <option value="falta_no_localizado">No localizado en Planta</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-[#0F2442] mb-1">Observaciones</label>
                        <textarea
                            v-model="plantIncidentForm.notes"
                            rows="2"
                            placeholder="Detalla lo sucedido..."
                            class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-[#0071BA] focus:ring-[#0071BA]"
                        ></textarea>
                    </div>
                </div>

                <div
                    v-if="Object.keys(plantIncidentForm.errors || {}).length > 0"
                    role="alert"
                    class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                >
                    <p v-for="(err, key) in plantIncidentForm.errors" :key="key">{{ err }}</p>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        type="button"
                        @click="closePlantLoadIncidentModal"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        @click="submitPlantIncident"
                        :disabled="plantIncidentForm.processing"
                        class="px-4 py-2 rounded-xl bg-[#D99A27] hover:bg-[#C0851B] text-white text-xs font-bold min-h-[40px] disabled:opacity-50 cursor-pointer"
                    >
                        {{ plantIncidentForm.processing ? 'Guardando...' : 'Registrar incidencia' }}
                    </button>
                </div>
            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>
