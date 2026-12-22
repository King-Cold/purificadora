<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RepartoToolbar from '@/Components/RepartoToolbar.vue';
import RepartoOrderCard from '@/Components/RepartoOrderCard.vue';
import RepartoActionSheet from '@/Components/RepartoActionSheet.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import CashTenderControl from '@/Components/CashTenderControl.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { alertWarning, confirmAction } from '@/utils/swal';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    applyOutboxToSnapshot,
    enqueueOutboxOperation,
    generateOperationUuid,
    getOfflineUpdatedEventName,
    getOutboxOperations,
    getRepartoSnapshot,
    removeOutboxOperation,
    saveRepartoSnapshot,
    syncPendingOperations,
    updateOutboxOperation,
} from '@/utils/repartoOffline';
import {
    AlertTriangle,
    ArrowUpFromLine,
    Check,
    CheckCheck,
    CheckCircle2,
    ChevronRight,
    ExternalLink,
    HandHelping,
    MapPin,
    PackageCheck,
    Phone,
    Plus,
    RefreshCw,
    RotateCcw,
    SlidersHorizontal,
    Trash2,
    Truck,
    WifiOff,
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
    offlineSnapshot: {
        type: Object,
        default: () => null,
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
const driverId = computed(() => props.driver?.id || page.props.auth?.user?.id || null);
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true);
const cachedSnapshot = ref(props.offlineSnapshot || null);
const outboxOps = ref([]);
const isSyncingOffline = ref(false);
const offlineNotice = ref('');
const offlineAuthExpired = ref(false);
const showOutboxDetails = ref(false);
const localTab = ref(props.activeTab || 'por_recoger');
const localZone = ref(props.activeZone || 'all');

let offlineNoticeTimer = null;
let pendingNetworkRescueOp = null;
let removeInertiaExceptionListener = null;

const setTimedOfflineNotice = (message, durationMs = 4500) => {
    offlineNotice.value = message;
    if (offlineNoticeTimer) {
        clearTimeout(offlineNoticeTimer);
        offlineNoticeTimer = null;
    }
    if (message && durationMs > 0) {
        offlineNoticeTimer = setTimeout(() => {
            offlineNotice.value = '';
        }, durationMs);
    }
};

const refreshLocalOutbox = async () => {
    if (!driverId.value) return;
    outboxOps.value = await getOutboxOperations(driverId.value);
};

const pendingOutboxOps = computed(() =>
    outboxOps.value.filter((op) => op.status === 'pending' || op.status === 'syncing')
);
const conflictOutboxOps = computed(() =>
    outboxOps.value.filter((op) => op.status === 'conflict')
);
const hasPendingOutbox = computed(() => pendingOutboxOps.value.length > 0);
const useLocalBoardState = computed(() =>
    Boolean(cachedSnapshot.value) && (!isOnline.value || hasPendingOutbox.value)
);

const appliedLocalBoard = computed(() => {
    if (!cachedSnapshot.value) return null;
    return applyOutboxToSnapshot(cachedSnapshot.value, outboxOps.value);
});

const effectiveTruckState = computed(() =>
    (useLocalBoardState.value && appliedLocalBoard.value)
        ? appliedLocalBoard.value.truck_state
        : props.truckState
);

const effectiveTabCounts = computed(() => {
    if (useLocalBoardState.value && appliedLocalBoard.value) {
        return {
            ...props.tabCounts,
            por_recoger: appliedLocalBoard.value.por_recoger.length,
            por_entregar: appliedLocalBoard.value.por_entregar.length,
        };
    }
    return props.tabCounts;
});

const formatActionTypeLabel = (actionType) => {
    if (actionType === 'collect_fixed') return 'Recoger fijos';
    if (actionType === 'deliver_fixed') return 'Entregar fijos';
    if (actionType === 'deliver_exchange') return 'Entregar cambios';
    return actionType;
};

const flushOfflineQueue = async ({ silent = false } = {}) => {
    if (!driverId.value || isSyncingOffline.value || !isOnline.value) return;

    isSyncingOffline.value = true;
    offlineAuthExpired.value = false;

    try {
        const result = await syncPendingOperations(driverId.value);
        await refreshLocalOutbox();

        if (result.offlineSnapshot) {
            cachedSnapshot.value = result.offlineSnapshot;
        }

        if (result.authExpired) {
            offlineAuthExpired.value = true;
            return;
        }

        if (result.syncedCount > 0) {
            setTimedOfflineNotice(
                `${result.syncedCount} ${result.syncedCount === 1 ? 'operación sincronizada' : 'operaciones sincronizadas'}.`
            );
            router.reload({
                only: ['items', 'tabCounts', 'zoneCounts', 'truckState', 'lastUpdatedAt', 'offlineSnapshot'],
                preserveScroll: true,
                preserveState: true,
            });
        } else if (!silent && result.conflictCount > 0) {
            showOutboxDetails.value = true;
        }
    } finally {
        isSyncingOffline.value = false;
    }
};

const retryConflictOp = async (op) => {
    if (!driverId.value) return;
    await updateOutboxOperation(driverId.value, op.operation_uuid, {
        status: 'pending',
        error_message: null,
    });
    await refreshLocalOutbox();
    if (isOnline.value) {
        await flushOfflineQueue();
    }
};

const discardConflictOp = async (op) => {
    if (!driverId.value) return;
    await removeOutboxOperation(driverId.value, op.operation_uuid);
    await refreshLocalOutbox();
};

const reloadForExpiredAuth = () => {
    if (typeof window !== 'undefined') {
        window.location.reload();
    }
};

const formattedLocalSavedTime = computed(() => {
    const raw = cachedSnapshot.value?.saved_at_local || cachedSnapshot.value?.synced_at;
    if (!raw) return props.lastUpdatedAt || '';
    try {
        return new Date(raw).toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
    } catch {
        return props.lastUpdatedAt || '';
    }
});

watch(() => props.activeTab, (val) => {
    if (val && isOnline.value) localTab.value = val;
});

watch(() => props.activeZone, (val) => {
    if (val && isOnline.value) localZone.value = val;
});

watch(() => props.offlineSnapshot, async (val) => {
    if (val && driverId.value && (typeof navigator === 'undefined' || navigator.onLine !== false)) {
        cachedSnapshot.value = val;
        await saveRepartoSnapshot(driverId.value, val);
    }
});

const currentTab = computed(() => {
    const raw = isOnline.value ? props.activeTab : localTab.value;
    if (raw === 'por_recoger_planta') {
        return 'por_recoger_planta';
    }
    if (raw === 'por_entregar') {
        return 'por_entregar';
    }
    return 'por_recoger';
});

const currentZone = computed(() => (isOnline.value ? (props.activeZone || 'all') : (localZone.value || 'all')));

const changeTab = (tabKey) => {
    localTab.value = tabKey;
    if (!isOnline.value || (typeof navigator !== 'undefined' && navigator.onLine === false)) {
        isOnline.value = false;
        return;
    }
    router.get(
        route('repartidor.reparto'),
        { tab: tabKey, zone: currentZone.value },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

const zoneTabs = computed(() => {
    const source = (props.zones && props.zones.length > 0)
        ? props.zones
        : (cachedSnapshot.value?.zones || page.props.deliveryZones || [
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
    localZone.value = zoneKey;
    if (!isOnline.value || (typeof navigator !== 'undefined' && navigator.onLine === false)) {
        isOnline.value = false;
        return;
    }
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
const collectOpUuid = ref('');

const unitPrice = computed(() => itemToCollect.value?.unit_price || 15);

const collectForm = useForm({
    quantity: 1,
    is_advance_payment: false,
    cash_tendered: 0,
    notes: '',
});

const openCollectModal = (item) => {
    itemToCollect.value = item;
    collectOpUuid.value = generateOperationUuid();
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

const submitCollection = async () => {
    if (!itemToCollect.value || collectForm.processing) return;

    const payload = {
        quantity: Number(collectForm.quantity),
        is_advance_payment: Boolean(collectForm.is_advance_payment),
        cash_tendered: Number(collectForm.cash_tendered || 0),
        notes: collectForm.notes || '',
    };

    const opDescriptor = {
        operation_uuid: collectOpUuid.value || generateOperationUuid(),
        driver_id: driverId.value,
        action_type: 'collect_fixed',
        order_id: itemToCollect.value.id,
        folio: itemToCollect.value.folio || '',
        customer_label: itemToCollect.value.customer_nickname || itemToCollect.value.customer_name || 'Cliente',
        payload,
    };

    if (!isOnline.value || (typeof navigator !== 'undefined' && navigator.onLine === false)) {
        isOnline.value = false;
        if (!cachedSnapshot.value && props.offlineSnapshot && driverId.value) {
            cachedSnapshot.value = props.offlineSnapshot;
            await saveRepartoSnapshot(driverId.value, props.offlineSnapshot);
        }
        await enqueueOutboxOperation(opDescriptor);
        await refreshLocalOutbox();
        setTimedOfflineNotice('Recolección guardada sin conexión. Se sincronizará al volver la señal.');
        closeCollectModal();
        return;
    }

    pendingNetworkRescueOp = {
        ...opDescriptor,
        closeModal: () => closeCollectModal(),
        notice: 'Sin señal al guardar: recolección guardada offline para sincronizar luego.',
    };

    collectForm
        .transform((data) => ({ ...data, client_operation_id: opDescriptor.operation_uuid }))
        .post(route('repartidor.orders.collect-fixed', itemToCollect.value.id), {
            preserveScroll: true,
            onSuccess: () => closeCollectModal(),
            onFinish: () => {
                pendingNetworkRescueOp = null;
            },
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
    if (!isOnline.value || (typeof navigator !== 'undefined' && navigator.onLine === false)) {
        alertWarning('Subir carga desde Planta requiere conexión a internet.');
        return;
    }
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
    if (!isOnline.value || (typeof navigator !== 'undefined' && navigator.onLine === false)) {
        alertWarning('Subir carga desde Planta requiere conexión a internet.');
        return;
    }
    const bottles = effectiveTabCounts.value.ready_in_plant_bottles || effectiveTabCounts.value.por_recoger_planta || 0;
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
const deliverOpUuid = ref('');

const deliverForm = useForm({
    quantity_delivered: 1,
    payment_action: 'already_paid',
    cash_tendered: 0,
    units_paid_cash: 0,
    notes: '',
});

const isDeliverExchange = computed(() => itemToDeliver.value?.operation_type === 'intercambio' && (itemToDeliver.value?.fixed_in_truck || 0) === 0);

const exchangeTruckStock = computed(() => Number(effectiveTruckState.value?.exchange_full_available || 0));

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
    deliverOpUuid.value = generateOperationUuid();
    const isEx = item.operation_type === 'intercambio' && (item.fixed_in_truck || 0) === 0;
    const initialQty = isEx
        ? Math.max(1, Math.min(item.exchange_pending || item.exchange_quantity || 1, Number(effectiveTruckState.value?.exchange_full_available || item.exchange_pending || 1)))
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

const submitDeliver = async () => {
    if (!itemToDeliver.value || deliverForm.processing || isExchangeOutOfStock.value) return;

    const actionType = isDeliverExchange.value ? 'deliver_exchange' : 'deliver_fixed';
    const payload = {
        quantity_delivered: Number(deliverForm.quantity_delivered),
        payment_action: deliverForm.payment_action,
        cash_tendered: Number(deliverForm.cash_tendered || 0),
        units_paid_cash: Number(deliverForm.units_paid_cash || 0),
        notes: deliverForm.notes || '',
    };

    const opDescriptor = {
        operation_uuid: deliverOpUuid.value || generateOperationUuid(),
        driver_id: driverId.value,
        action_type: actionType,
        order_id: itemToDeliver.value.id,
        folio: itemToDeliver.value.folio || '',
        customer_label: itemToDeliver.value.customer_nickname || itemToDeliver.value.customer_name || 'Cliente',
        payload,
    };

    if (!isOnline.value || (typeof navigator !== 'undefined' && navigator.onLine === false)) {
        isOnline.value = false;
        if (!cachedSnapshot.value && props.offlineSnapshot && driverId.value) {
            cachedSnapshot.value = props.offlineSnapshot;
            await saveRepartoSnapshot(driverId.value, props.offlineSnapshot);
        }
        await enqueueOutboxOperation(opDescriptor);
        await refreshLocalOutbox();
        setTimedOfflineNotice('Entrega guardada sin conexión. Se sincronizará al volver la señal.');
        closeDeliverModal(true);
        return;
    }

    const targetRoute = isDeliverExchange.value
        ? route('repartidor.orders.deliver-exchange', itemToDeliver.value.id)
        : route('repartidor.orders.deliver-fixed', itemToDeliver.value.id);

    pendingNetworkRescueOp = {
        ...opDescriptor,
        closeModal: () => closeDeliverModal(true),
        notice: 'Sin señal al guardar: entrega guardada offline para sincronizar luego.',
    };

    deliverForm
        .transform((data) => ({ ...data, client_operation_id: opDescriptor.operation_uuid }))
        .post(targetRoute, {
            preserveScroll: true,
            onSuccess: () => closeDeliverModal(true),
            onFinish: () => {
                pendingNetworkRescueOp = null;
            },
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

const activeBaseItems = computed(() => {
    if (currentTab.value === 'por_recoger_planta') {
        return props.items;
    }
    if (useLocalBoardState.value && appliedLocalBoard.value) {
        return currentTab.value === 'por_entregar'
            ? appliedLocalBoard.value.por_entregar
            : appliedLocalBoard.value.por_recoger;
    }
    return props.items;
});

const effectiveZoneCounts = computed(() => {
    if (!useLocalBoardState.value || currentTab.value === 'por_recoger_planta') {
        return props.zoneCounts;
    }
    const list = activeBaseItems.value;
    const counts = {
        all: list.length,
        none: list.filter((it) => (it.zone_key || 'none') === 'none').length,
    };
    for (const z of zoneTabs.value) {
        if (z.key !== 'all' && z.key !== 'none') {
            counts[z.key] = list.filter((it) => it.zone_key === z.key).length;
        }
    }
    return counts;
});

const routeSearchQuery = ref('');
const filteredItems = computed(() => {
    let list = activeBaseItems.value;
    if (useLocalBoardState.value && currentTab.value !== 'por_recoger_planta' && currentZone.value !== 'all') {
        list = list.filter((it) => (it.zone_key || 'none') === currentZone.value);
    }
    const q = routeSearchQuery.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter((item) => {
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
    const found = zoneTabs.value.find((z) => z.key === currentZone.value);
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

const handleBrowserOffline = () => {
    isOnline.value = false;
};

const handleBrowserOnline = async () => {
    isOnline.value = true;
    if (hasPendingOutbox.value) {
        await flushOfflineQueue({ silent: true });
    } else if (driverId.value) {
        router.reload({
            only: ['items', 'tabCounts', 'zoneCounts', 'truckState', 'lastUpdatedAt', 'offlineSnapshot'],
            preserveScroll: true,
            preserveState: true,
        });
    }
};

const warmRepartoOfflineCaches = () => {
    if (typeof window === 'undefined' || !import.meta.env.PROD || !navigator.onLine) return;
    try {
        if (window.sessionStorage.getItem('puritronic_reparto_pwa_warmed')) return;
        window.sessionStorage.setItem('puritronic_reparto_pwa_warmed', '1');
        const repartoUrl = route('repartidor.reparto');
        fetch(repartoUrl, { headers: { Accept: 'text/html' }, credentials: 'same-origin' }).catch(() => {});
        const inertiaHeaders = {
            'X-Inertia': 'true',
            'X-Requested-With': 'XMLHttpRequest',
        };
        if (page.version) {
            inertiaHeaders['X-Inertia-Version'] = page.version;
        }
        fetch(repartoUrl, { headers: inertiaHeaders, credentials: 'same-origin' }).catch(() => {});
    } catch {
        // Ignorar si sessionStorage no está disponible
    }
};

onMounted(async () => {
    window.addEventListener('keydown', handleModalEscape);
    window.addEventListener('offline', handleBrowserOffline);
    window.addEventListener('online', handleBrowserOnline);
    window.addEventListener(getOfflineUpdatedEventName(), refreshLocalOutbox);

    removeInertiaExceptionListener = router.on('exception', async (event) => {
        const err = event?.detail?.exception;
        if (!pendingNetworkRescueOp || err?.response) return;
        event.preventDefault();
        const opToRescue = pendingNetworkRescueOp;
        pendingNetworkRescueOp = null;
        isOnline.value = false;
        if (!cachedSnapshot.value && props.offlineSnapshot && driverId.value) {
            cachedSnapshot.value = props.offlineSnapshot;
            await saveRepartoSnapshot(driverId.value, props.offlineSnapshot);
        }
        await enqueueOutboxOperation({
            operation_uuid: opToRescue.operation_uuid,
            driver_id: opToRescue.driver_id,
            action_type: opToRescue.action_type,
            order_id: opToRescue.order_id,
            folio: opToRescue.folio,
            customer_label: opToRescue.customer_label,
            payload: opToRescue.payload,
        });
        await refreshLocalOutbox();
        opToRescue.closeModal?.();
        setTimedOfflineNotice(opToRescue.notice);
    });

    isOnline.value = typeof navigator !== 'undefined' ? navigator.onLine : true;

    if (!isOnline.value && typeof window !== 'undefined') {
        const params = new URLSearchParams(window.location.search);
        const queryTab = params.get('tab');
        const queryZone = params.get('zone');
        if (['por_recoger', 'por_recoger_planta', 'por_entregar'].includes(queryTab)) {
            localTab.value = queryTab;
        }
        if (queryZone) {
            localZone.value = queryZone;
        }
    }

    if (driverId.value) {
        const existingSnapshot = await getRepartoSnapshot(driverId.value);
        if (isOnline.value && props.offlineSnapshot) {
            cachedSnapshot.value = props.offlineSnapshot;
            await saveRepartoSnapshot(driverId.value, props.offlineSnapshot);
        } else if (existingSnapshot) {
            cachedSnapshot.value = existingSnapshot;
        } else if (props.offlineSnapshot) {
            cachedSnapshot.value = props.offlineSnapshot;
            await saveRepartoSnapshot(driverId.value, props.offlineSnapshot);
        }

        await refreshLocalOutbox();

        if (isOnline.value && hasPendingOutbox.value) {
            await flushOfflineQueue({ silent: true });
        }
    }

    warmRepartoOfflineCaches();
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleModalEscape);
    window.removeEventListener('offline', handleBrowserOffline);
    window.removeEventListener('online', handleBrowserOnline);
    window.removeEventListener(getOfflineUpdatedEventName(), refreshLocalOutbox);
    if (typeof removeInertiaExceptionListener === 'function') {
        removeInertiaExceptionListener();
    }
    if (offlineNoticeTimer) {
        clearTimeout(offlineNoticeTimer);
    }
});

useAutoRefreshOnFocus(['items', 'tabCounts', 'zoneCounts', 'truckState', 'lastUpdatedAt', 'offlineSnapshot'], {
    shouldSkip: () =>
        !isOnline.value ||
        isSyncingOffline.value ||
        hasPendingOutbox.value ||
        hasOpenModal.value ||
        batchUploading.value ||
        Object.values(uploadingSingle.value).some(Boolean) ||
        Object.values(deliveringSingle.value).some(Boolean),
});
</script>

<template>
    <Head title="Reparto" />

    <AuthenticatedLayout wide>
        <div class="reparto-page bg-[#EBF3FA] min-h-full pb-24 md:pb-12">
            <!-- Encabezado sólido verde ruta -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0F2942] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(15,41,66,0.4)]">
                <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7">
                    <div class="rep-anim-up flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] sm:text-xs font-medium uppercase tracking-[0.04em] text-[#7CC4F8]">
                                Operación diaria · En ruta
                            </p>
                            <h1 class="rep-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                                Reparto
                            </h1>
                        </div>

                        <Link
                            :href="route('repartidor.direct-service.create')"
                            @click="(e) => { if (!isOnline) { e.preventDefault(); alertWarning('Pedido al paso requiere conexión a internet.'); } }"
                            class="rep-display inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full text-xs sm:text-sm font-semibold bg-[#10B981] hover:bg-[#059669] text-white shadow-sm transition min-h-[40px] shrink-0"
                            :class="{ 'opacity-60': !isOnline }"
                        >
                            <Plus class="w-4 h-4" />
                            <span class="sm:hidden">Al paso</span>
                            <span class="hidden sm:inline">Pedido al paso</span>
                        </Link>
                    </div>
                </div>
            </header>

            <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8 pt-4 sm:pt-5 space-y-3.5">

            <div
                v-if="formError"
                class="p-3.5 rounded-[20px] bg-white border border-[#F3D2DA] text-[#C91F47] text-xs sm:text-sm flex items-start gap-2.5 shadow-[0_8px_24px_-16px_rgba(201,31,71,0.16)]"
            >
                <AlertTriangle class="w-4 h-4 shrink-0 mt-0.5" />
                <div class="font-semibold">{{ formError }}</div>
            </div>

            <!-- Barra compacta unificada: 3 pestañas + buscador + zona -->
            <RepartoToolbar
                v-model:search-query="routeSearchQuery"
                v-model:show-zones="showZoneFilters"
                :active-zone="currentZone"
                :active-zone-label="activeZoneLabel"
                :zone-tabs="zoneTabs"
                :zone-counts="effectiveZoneCounts"
                :tone="currentTab === 'por_recoger' ? 'turquesa' : (currentTab === 'por_recoger_planta' ? 'morado' : 'azul')"
                @select-zone="changeZone"
            >
                <template #tabs>
                    <div class="grid grid-cols-3 gap-1.5 bg-[#E6F1FA] p-1 rounded-2xl border border-[#C5DCF0]">
                        <!-- Por recoger: Azul fuerte -->
                        <button
                            type="button"
                            @click="changeTab('por_recoger')"
                            class="rep-display px-2 sm:px-3 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 cursor-pointer"
                            :class="currentTab === 'por_recoger'
                                ? 'bg-[#0F2942] text-white shadow-sm'
                                : 'text-[#334155] hover:bg-white/70 hover:text-[#0F2942]'"
                        >
                            <div class="inline-flex items-center gap-1">
                                <HandHelping class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span
                                    class="sm:hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums leading-none"
                                    :class="currentTab === 'por_recoger' ? 'bg-white/25 text-white' : 'bg-white text-[#0F2942]'"
                                >
                                    {{ effectiveTabCounts.por_recoger || 0 }}
                                </span>
                            </div>
                            <span class="truncate max-w-full leading-tight">Por recoger</span>
                            <span
                                class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums shrink-0 leading-none"
                                :class="currentTab === 'por_recoger' ? 'bg-white/25 text-white' : 'bg-white text-[#0F2942]'"
                            >
                                {{ effectiveTabCounts.por_recoger || 0 }}
                            </span>
                        </button>

                        <!-- Por subir: Azul cielo -->
                        <button
                            type="button"
                            @click="changeTab('por_recoger_planta')"
                            class="rep-display px-2 sm:px-3 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 cursor-pointer"
                            :class="currentTab === 'por_recoger_planta'
                                ? 'bg-[#2B95E0] text-white shadow-sm'
                                : 'text-[#334155] hover:bg-white/70 hover:text-[#0F2942]'"
                        >
                            <div class="inline-flex items-center gap-1">
                                <ArrowUpFromLine class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span
                                    class="sm:hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums leading-none"
                                    :class="currentTab === 'por_recoger_planta' ? 'bg-white/25 text-white' : 'bg-white text-[#2B95E0]'"
                                >
                                    {{ effectiveTabCounts.por_recoger_planta || 0 }}
                                </span>
                            </div>
                            <span class="truncate max-w-full leading-tight">Por subir</span>
                            <span
                                class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums shrink-0 leading-none"
                                :class="currentTab === 'por_recoger_planta' ? 'bg-white/25 text-white' : 'bg-white text-[#2B95E0]'"
                            >
                                {{ effectiveTabCounts.por_recoger_planta || 0 }}
                            </span>
                        </button>

                        <!-- Por entregar: Verde esmeralda -->
                        <button
                            type="button"
                            @click="changeTab('por_entregar')"
                            class="rep-display px-2 sm:px-3 py-1.5 sm:py-2 rounded-xl text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 cursor-pointer"
                            :class="currentTab === 'por_entregar'
                                ? 'bg-[#10B981] text-white shadow-sm'
                                : 'text-[#334155] hover:bg-white/70 hover:text-[#059669]'"
                        >
                            <div class="inline-flex items-center gap-1">
                                <PackageCheck class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span
                                    class="sm:hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums leading-none"
                                    :class="currentTab === 'por_entregar' ? 'bg-white/25 text-white' : 'bg-[#ECFDF5] text-[#059669]'"
                                >
                                    {{ effectiveTabCounts.por_entregar || 0 }}
                                </span>
                            </div>
                            <span class="truncate max-w-full leading-tight">Por entregar</span>
                            <span
                                class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums shrink-0 leading-none"
                                :class="currentTab === 'por_entregar' ? 'bg-white/25 text-white' : 'bg-[#ECFDF5] text-[#059669]'"
                            >
                                {{ effectiveTabCounts.por_entregar || 0 }}
                            </span>
                        </button>
                    </div>
                </template>
            </RepartoToolbar>

            <!-- Estado offline / sincronización pendiente / conflictos -->
            <div
                v-if="!isOnline || hasPendingOutbox || conflictOutboxOps.length > 0 || offlineNotice || offlineAuthExpired"
                class="space-y-2"
            >
                <div
                    v-if="!isOnline || hasPendingOutbox"
                    class="px-3.5 py-2.5 rounded-2xl border flex items-center justify-between gap-2.5 flex-wrap text-xs"
                    :class="!isOnline
                        ? 'bg-[#EEF4FE] border-[#C5DAFC] text-[#1E3F7A]'
                        : 'bg-[#FFF8EB] border-[#F3DFC2] text-[#784205]'"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <WifiOff v-if="!isOnline" class="w-4 h-4 text-[#3B76DF] shrink-0" aria-hidden="true" />
                        <RefreshCw v-else class="w-4 h-4 text-[#D98218] shrink-0" :class="{ 'animate-spin': isSyncingOffline }" aria-hidden="true" />
                        <div class="min-w-0">
                            <p class="font-bold truncate">
                                <template v-if="!isOnline">
                                    Modo offline · Por recoger y Por entregar activos
                                </template>
                                <template v-else>
                                    {{ pendingOutboxOps.length }} {{ pendingOutboxOps.length === 1 ? 'operación pendiente' : 'operaciones pendientes' }} de sincronizar
                                </template>
                            </p>
                            <p v-if="!isOnline" class="text-[11px] opacity-85 truncate">
                                Copia guardada{{ formattedLocalSavedTime ? ` (${formattedLocalSavedTime})` : '' }}
                                <template v-if="hasPendingOutbox"> · {{ pendingOutboxOps.length }} por sincronizar</template>
                            </p>
                        </div>
                    </div>

                    <button
                        v-if="isOnline && hasPendingOutbox"
                        type="button"
                        @click="flushOfflineQueue()"
                        :disabled="isSyncingOffline"
                        class="px-3.5 py-1.5 rounded-full bg-[#10B981] hover:bg-[#059669] text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm cursor-pointer disabled:opacity-50 shrink-0"
                    >
                        <RefreshCw class="w-3.5 h-3.5" :class="{ 'animate-spin': isSyncingOffline }" aria-hidden="true" />
                        <span>{{ isSyncingOffline ? 'Sincronizando...' : 'Sincronizar ahora' }}</span>
                    </button>
                </div>

                <div
                    v-if="offlineAuthExpired"
                    class="px-3.5 py-2.5 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs flex items-center justify-between gap-2.5 flex-wrap"
                >
                    <span class="font-semibold">
                        Tu sesión expiró mientras estabas sin señal. Recarga e inicia sesión para enviar tus operaciones guardadas.
                    </span>
                    <button
                        type="button"
                        @click="reloadForExpiredAuth"
                        class="px-3.5 py-1.5 rounded-full bg-[#C91F47] hover:bg-[#A61739] text-white font-bold text-xs cursor-pointer shrink-0 shadow-sm"
                    >
                        Recargar sesión
                    </button>
                </div>

                <div
                    v-if="offlineNotice"
                    class="px-3.5 py-2.5 rounded-2xl bg-[#10B981] text-white text-xs font-bold flex items-center gap-2 shadow-sm"
                >
                    <CheckCircle2 class="w-4 h-4 text-white shrink-0" aria-hidden="true" />
                    <span>{{ offlineNotice }}</span>
                </div>

                <div
                    v-if="conflictOutboxOps.length > 0"
                    class="p-3.5 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] space-y-2.5"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-xs font-extrabold text-[#C91F47]">
                            <AlertTriangle class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span>{{ conflictOutboxOps.length }} {{ conflictOutboxOps.length === 1 ? 'operación requiere revisión' : 'operaciones requieren revisión' }}</span>
                        </div>
                        <button
                            type="button"
                            @click="showOutboxDetails = !showOutboxDetails"
                            class="text-[11px] font-bold text-[#C91F47] underline cursor-pointer"
                        >
                            {{ showOutboxDetails ? 'Ocultar' : 'Ver detalle' }}
                        </button>
                    </div>

                    <div v-if="showOutboxDetails || conflictOutboxOps.length > 0" class="space-y-2">
                        <div
                            v-for="op in conflictOutboxOps"
                            :key="op.operation_uuid"
                            class="p-3 rounded-xl bg-white border border-[#F0BAC7] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs"
                        >
                            <div class="min-w-0">
                                <p class="font-bold text-[#0F2942] break-words">
                                    {{ op.customer_label }} <span v-if="op.folio" class="font-mono text-[11px] text-[#5A7490]">· {{ op.folio }}</span>
                                </p>
                                <p class="text-[11px] font-bold text-[#2B95E0]">
                                    {{ formatActionTypeLabel(op.action_type) }}
                                </p>
                                <p class="text-[11px] text-[#C91F47] mt-0.5">
                                    {{ op.error_message }}
                                </p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button
                                    v-if="isOnline"
                                    type="button"
                                    @click="retryConflictOp(op)"
                                    class="px-3 py-1.5 rounded-full bg-[#2B95E0] hover:bg-[#1E7CC2] text-white font-bold text-[11px] inline-flex items-center gap-1 cursor-pointer shadow-sm"
                                >
                                    <RotateCcw class="w-3 h-3" aria-hidden="true" />
                                    <span>Reintentar</span>
                                </button>
                                <button
                                    type="button"
                                    @click="discardConflictOp(op)"
                                    class="px-3 py-1.5 rounded-full bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0F2942] border border-[#BFD6EC] font-bold text-[11px] cursor-pointer"
                                >
                                    Descartar
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Aviso en Por subir cuando no hay internet -->
            <div
                v-if="currentTab === 'por_recoger_planta' && !isOnline"
                class="px-3.5 py-3 bg-[#FFF8EB] border border-[#F3DFC2] rounded-2xl text-xs font-semibold text-[#9A5508] flex items-center gap-2"
            >
                <WifiOff class="w-4 h-4 text-[#D98218] shrink-0" aria-hidden="true" />
                <span>Subir carga desde Planta requiere conexión a internet. Cambia a Por recoger o Por entregar para seguir trabajando offline.</span>
            </div>

            <!-- Banner rápido en Por subir: subir todos los fijos listos desde Planta -->
            <div
                v-if="currentTab === 'por_recoger_planta' && (effectiveTabCounts.ready_in_plant_bottles || 0) > 0"
                class="px-4 py-3 bg-white border border-[#D5E8F7] rounded-[22px] shadow-[0_8px_24px_-16px_rgba(15,41,66,0.14)] flex items-center justify-between gap-3 flex-wrap"
            >
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-full bg-[#E8F4FC] text-[#2B95E0] flex items-center justify-center shrink-0">
                        <ArrowUpFromLine class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <p class="rep-display text-xs sm:text-sm font-bold text-[#0F2942] truncate">
                        {{ effectiveTabCounts.ready_in_plant_bottles }} {{ effectiveTabCounts.ready_in_plant_bottles === 1 ? 'fijo listo en Planta' : 'fijos listos en Planta' }}
                    </p>
                </div>

                <button
                    type="button"
                    @click="handleDirectLoadAll"
                    :disabled="batchUploading || !isOnline"
                    class="rep-display px-4 py-2 rounded-full text-xs font-semibold bg-[#10B981] hover:bg-[#059669] text-white shadow-sm transition inline-flex items-center justify-center gap-1.5 cursor-pointer min-h-[38px] disabled:opacity-50 shrink-0"
                >
                    <CheckCheck class="w-4 h-4" aria-hidden="true" />
                    <span>{{ batchUploading ? 'Subiendo...' : 'Subir todos' }}</span>
                </button>
            </div>

            <!-- Lista operativa de tarjetas compactas -->
            <div
                v-if="filteredItems.length === 0"
                class="bg-white rounded-[22px] border border-[#D5E8F7] shadow-[0_8px_24px_-16px_rgba(15,41,66,0.14)] p-8 sm:p-10 text-center space-y-2.5"
            >
                <div
                    class="w-12 h-12 rounded-full mx-auto flex items-center justify-center"
                    :class="currentTab === 'por_entregar'
                        ? 'bg-[#ECFDF5] text-[#2B95E0]'
                        : 'bg-[#E8F4FC] text-[#2B95E0]'"
                >
                    <Truck class="w-5 h-5" aria-hidden="true" />
                </div>
                <p class="rep-display text-sm sm:text-base font-bold text-[#0F2942]">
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
                    :customer-full-name="item.customer_name || ''"
                    :folio="item.folio || ''"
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
                    :compact-load-mode="currentTab === 'por_recoger_planta'"
                    :tone="currentTab === 'por_recoger' ? 'turquesa' : (currentTab === 'por_recoger_planta' ? 'morado' : 'verde')"
                    :action-label="currentTab === 'por_recoger'
                        ? `Recoger (${item.fixed_to_collect || item.fixed_quantity})`
                        : (currentTab === 'por_recoger_planta'
                            ? (uploadingSingle[item.id] ? 'Subiendo...' : `Subir (${item.fixed_ready_to_load || item.fixed_quantity})`)
                            : (deliveringSingle[item.id] ? 'Abriendo...' : 'Entregar'))"
                    :action-icon="currentTab === 'por_recoger' ? Check : (currentTab === 'por_recoger_planta' ? ArrowUpFromLine : CheckCircle2)"
                    :action-disabled="currentTab === 'por_recoger_planta' && !isOnline"
                    :action-loading="currentTab === 'por_recoger_planta' ? Boolean(uploadingSingle[item.id]) : (currentTab === 'por_entregar' ? Boolean(deliveringSingle[item.id]) : false)"
                    @action="currentTab === 'por_recoger' ? openCollectModal(item) : (currentTab === 'por_recoger_planta' ? handleDirectLoadSingle(item) : handleDeliverAction(item))"
                    @menu="openActionSheet(item)"
                />
            </div>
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
            :show-incident="isOnline"
            :show-cancel="currentTab === 'por_recoger' && isOnline"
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
                    class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#F8FBFE] border border-[#D4E4F4] shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#0F2942] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <SlidersHorizontal class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-sm font-bold text-[#0F2942] leading-tight">Subir cantidad parcial</span>
                            <span class="block text-xs text-[#64748B] truncate mt-0.5">Elegir cuántos envases subir</span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#2B95E0] shrink-0" aria-hidden="true" />
                </button>
            </template>
        </RepartoActionSheet>

        <!-- MODAL: DETALLE DEL CLIENTE -->
        <div
            v-if="showDetailModal && selectedDetailItem"
            @click.self="closeDetailModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2942]/55 backdrop-blur-[2px] p-4"
        >
            <div class="bg-[#EDF4FB] rounded-[26px] max-w-md w-full max-h-[90dvh] overflow-hidden shadow-2xl">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(15,41,66,0.06)] flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                            <MapPin class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span
                                    v-if="selectedDetailItem.folio"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-[#0F2942] text-white"
                                >
                                    {{ selectedDetailItem.folio }}
                                </span>
                                <span
                                    v-if="selectedDetailItem.zone_label && selectedDetailItem.zone_label !== 'Sin zona'"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#DCEEFB] text-[#0F2942]"
                                >
                                    {{ selectedDetailItem.zone_label }}
                                </span>
                            </div>
                            <h3 class="rep-display text-lg font-bold text-[#0F2942] leading-tight truncate mt-1.5">
                                {{ selectedDetailItem.customer_nickname || selectedDetailItem.customer_name || 'Cliente' }}
                            </h3>
                            <p v-if="selectedDetailItem.customer_nickname && selectedDetailItem.customer_name" class="text-xs font-medium text-[#64748B] truncate mt-0.5">
                                {{ selectedDetailItem.customer_name }}
                            </p>
                        </div>
                    </div>
                    <button
                        @click="closeDetailModal"
                        type="button"
                        aria-label="Cerrar detalle"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0F2942] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-3 overflow-y-auto max-h-[70dvh]">
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-[0_2px_8px_rgba(15,41,66,0.05)] space-y-3">
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B95E0] block">Domicilio</span>
                            <span class="text-sm font-bold text-[#0F2942] leading-snug block mt-0.5">
                                {{ selectedDetailItem.address_summary || 'Sin ubicación registrada' }}
                            </span>
                            <span v-if="selectedDetailItem.address_reference" class="text-xs text-[#475569] block mt-1">
                                <span class="font-bold text-[#0F2942]">Ref:</span> {{ selectedDetailItem.address_reference }}
                            </span>
                        </div>

                        <div v-if="selectedDetailItem.maps_url && selectedDetailItem.maps_is_exact">
                            <a
                                :href="selectedDetailItem.maps_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="w-full h-11 px-4 rounded-full bg-[#2B95E0] hover:bg-[#1E7EC4] text-white font-bold inline-flex items-center justify-center gap-2 text-xs shadow-sm transition"
                            >
                                <ExternalLink class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span>Cómo llegar en Google Maps (GPS)</span>
                            </a>
                        </div>
                    </div>

                    <div
                        v-if="selectedDetailItem.customer_phone"
                        class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-[0_2px_8px_rgba(15,41,66,0.05)] flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B95E0] block">Teléfono</span>
                            <span class="font-mono text-sm text-[#0F2942] font-bold block mt-0.5">{{ selectedDetailItem.customer_phone }}</span>
                        </div>
                        <a
                            :href="`tel:${selectedDetailItem.customer_phone}`"
                            class="h-10 px-4 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white font-bold inline-flex items-center gap-1.5 text-xs shadow-sm shrink-0 transition"
                        >
                            <Phone class="w-3.5 h-3.5 text-[#7CC4F8]" />
                            <span>Llamar</span>
                        </a>
                    </div>

                    <div class="pt-1">
                        <button
                            @click="closeDetailModal"
                            type="button"
                            class="w-full h-11 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0F2942] border border-[#BFD6EC] text-sm font-bold shadow-sm cursor-pointer transition"
                        >
                            Cerrar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: CONFIRMAR RECOGIDA -->
        <div
            v-if="showCollectModal && itemToCollect"
            @click.self="closeCollectModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2942]/55 backdrop-blur-[2px] p-4"
        >
            <div class="bg-[#EDF4FB] rounded-[26px] max-w-md w-full max-h-[90dvh] overflow-hidden shadow-2xl flex flex-col">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(15,41,66,0.06)] flex items-start justify-between gap-3 shrink-0">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-[#0F2942] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                            <HandHelping class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-[#2B95E0] uppercase tracking-wider block">
                                Recogida de fijos
                            </span>
                            <h3 class="rep-display text-lg font-bold text-[#0F2942] leading-tight break-words mt-0.5">
                                {{ itemToCollect.customer_nickname || itemToCollect.customer_name || 'Cliente' }}
                            </h3>
                            <p class="text-xs text-[#64748B] mt-0.5">
                                Pendientes: {{ itemToCollect.fixed_to_collect || itemToCollect.fixed_quantity }} envases
                            </p>
                        </div>
                    </div>
                    <button
                        @click="closeCollectModal"
                        type="button"
                        aria-label="Cerrar"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0F2942] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-3.5 overflow-y-auto">
                    <!-- Selector de cantidad con contraste firme -->
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-center space-y-3">
                        <span class="text-xs font-bold text-[#0F2942] block">Botellones vacíos recogidos</span>
                        <div class="flex items-center justify-center gap-5">
                            <button
                                @click="decrementCollectQty"
                                :disabled="collectForm.quantity <= 1"
                                type="button"
                                class="h-11 w-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white text-lg font-bold disabled:opacity-30 cursor-pointer transition flex items-center justify-center shadow-sm"
                            >-</button>
                            <span class="rep-display text-4xl font-bold text-[#0F2942] tabular-nums w-14 text-center leading-none">
                                {{ collectForm.quantity }}
                            </span>
                            <button
                                @click="incrementCollectQty"
                                :disabled="collectForm.quantity >= (itemToCollect.fixed_to_collect || itemToCollect.fixed_quantity)"
                                type="button"
                                class="h-11 w-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white text-lg font-bold disabled:opacity-30 cursor-pointer transition flex items-center justify-center shadow-sm"
                            >+</button>
                        </div>
                    </div>

                    <!-- Pago anticipado opcional -->
                    <div
                        class="p-3.5 rounded-2xl border flex items-center justify-between gap-3 transition shadow-[0_2px_8px_rgba(15,41,66,0.04)]"
                        :class="isAdvancePaymentMode
                            ? 'bg-white border-2 border-[#2B95E0]'
                            : 'bg-white border-[#D4E4F4]'"
                    >
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-[#0F2942] block">¿Pagó por adelantado?</span>
                            <span class="text-[11px] font-medium" :class="isAdvancePaymentMode ? 'text-[#2B95E0]' : 'text-[#64748B]'">
                                {{ isAdvancePaymentMode ? `Cobra ${formatCurrency(collectForm.quantity * unitPrice)} ahora` : 'Se cobrará al entregar' }}
                            </span>
                        </div>
                        <button
                            @click="toggleAdvanceMode"
                            type="button"
                            class="px-3.5 py-2 rounded-full text-xs font-bold border transition cursor-pointer min-h-[38px] shrink-0"
                            :class="isAdvancePaymentMode
                                ? 'bg-[#2B95E0] text-white border-[#2B95E0] shadow-sm'
                                : 'bg-[#F4F8FC] text-[#0F2942] border-[#BFD6EC] hover:bg-[#E8F4FC]'"
                        >
                            {{ isAdvancePaymentMode ? 'Sí, pagado' : 'Al entregar' }}
                        </button>
                    </div>

                    <CashTenderControl
                        v-if="isAdvancePaymentMode"
                        v-model="collectForm.cash_tendered"
                        :amount-due="collectForm.quantity * unitPrice"
                        label="Efectivo recibido (pago adelantado)"
                        theme="repartidor"
                        compact
                    />

                    <div
                        v-if="Object.keys(collectForm.errors || {}).length > 0"
                        role="alert"
                        class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                    >
                        <p v-for="(err, key) in collectForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button
                            @click="closeCollectModal"
                            type="button"
                            class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0F2942] border border-[#BFD6EC] text-xs sm:text-sm font-bold shadow-sm cursor-pointer transition"
                        >
                            Cancelar
                        </button>
                        <button
                            @click="submitCollection"
                            :disabled="collectForm.processing || (isAdvancePaymentMode && Number(collectForm.cash_tendered || 0) < (collectForm.quantity * unitPrice))"
                            type="button"
                            class="rep-display h-11 px-4 rounded-full bg-[#10B981] hover:bg-[#059669] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer transition shadow-sm"
                        >
                            {{ collectForm.processing ? 'Guardando...' : `Confirmar (${collectForm.quantity})` }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: CANCELAR PEDIDO (POR RECOGER) -->
        <div
            v-if="showCancelModal && itemToCancel"
            @click.self="closeCancelModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2942]/55 backdrop-blur-[2px] p-4"
        >
            <div class="bg-[#EDF4FB] rounded-[26px] max-w-md w-full max-h-[90dvh] overflow-hidden shadow-2xl">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(15,41,66,0.06)] flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-[#C91F47] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                            <Trash2 class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-[#C91F47] uppercase tracking-wider block">Cancelar pedido</span>
                            <h3 class="rep-display text-lg font-bold text-[#0F2942] leading-tight truncate mt-0.5">
                                {{ itemToCancel.customer_nickname || itemToCancel.customer_name || 'Cliente' }}
                            </h3>
                            <p class="text-xs text-[#64748B] font-mono mt-0.5">{{ itemToCancel.folio }}</p>
                        </div>
                    </div>
                    <button
                        @click="closeCancelModal"
                        type="button"
                        aria-label="Cerrar"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0F2942] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4 overflow-y-auto max-h-[70dvh]">
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-[0_2px_8px_rgba(15,41,66,0.05)] space-y-2">
                        <label class="text-xs font-bold text-[#0F2942] block">Motivo obligatorio</label>
                        <textarea
                            v-model="cancelForm.reason"
                            rows="3"
                            placeholder="Ej. Cliente canceló por teléfono..."
                            class="w-full p-3 text-sm text-[#0F2942] bg-[#F7FAFD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#C91F47] focus:ring-2 focus:ring-[#C91F47]/20 placeholder:text-[#94A3B8]"
                        ></textarea>
                    </div>

                    <div
                        v-if="Object.keys(cancelForm.errors || {}).length > 0"
                        role="alert"
                        class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                    >
                        <p v-for="(err, key) in cancelForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            @click="closeCancelModal"
                            type="button"
                            class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0F2942] border border-[#BFD6EC] text-xs sm:text-sm font-bold shadow-sm cursor-pointer transition"
                        >
                            Volver
                        </button>
                        <button
                            @click="submitCancelOrder"
                            :disabled="cancelForm.processing"
                            type="button"
                            class="rep-display h-11 px-4 rounded-full bg-[#C91F47] hover:bg-[#A61739] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer shadow-sm transition"
                        >
                            {{ cancelForm.processing ? 'Cancelando...' : 'Confirmar' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: INCIDENCIA DE RECOGIDA O ENTREGA (PERSISTIDO EN BD) -->
        <div
            v-if="showIncidentModal && itemForIncident"
            @click.self="closeIncidentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2942]/55 backdrop-blur-[2px] p-4"
        >
            <div class="bg-[#EDF4FB] rounded-[26px] max-w-md w-full max-h-[90dvh] overflow-hidden shadow-2xl">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(15,41,66,0.06)] flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-[#D97706] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                            <AlertTriangle class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-[#B45309] uppercase tracking-wider block">
                                {{ incidentTabType === 'por_recoger' ? 'Incidencia en recogida' : 'Incidencia en entrega' }}
                            </span>
                            <h3 class="rep-display text-lg font-bold text-[#0F2942] leading-tight truncate mt-0.5">
                                {{ itemForIncident.customer_nickname || itemForIncident.customer_name || 'Cliente' }}
                            </h3>
                            <p class="text-xs text-[#64748B] font-mono mt-0.5">{{ itemForIncident.folio }}</p>
                        </div>
                    </div>
                    <button
                        @click="closeIncidentModal"
                        type="button"
                        aria-label="Cerrar"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0F2942] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4 overflow-y-auto max-h-[70dvh]">
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-[0_2px_8px_rgba(15,41,66,0.05)] space-y-3.5">
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-[#0F2942] block">Motivo</label>
                            <select
                                v-model="incidentForm.reason"
                                class="w-full h-11 px-3.5 text-sm font-medium text-[#0F2942] bg-[#F7FAFD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/20"
                            >
                                <option value="Cliente ausente en domicilio">Cliente ausente en domicilio</option>
                                <option value="Cliente no entregó envases completos">Cliente no entregó envases completos</option>
                                <option value="Envase con daño visible">Envase con daño visible</option>
                                <option value="Dirección inaccesible">Dirección inaccesible</option>
                                <option value="Otro motivo">Otro motivo</option>
                            </select>
                        </div>
                        <div class="space-y-1.5">
                            <label class="text-xs font-bold text-[#0F2942] block">Observaciones (opcional)</label>
                            <textarea
                                v-model="incidentForm.notes"
                                rows="3"
                                placeholder="Detalles adicionales..."
                                class="w-full p-3 text-sm text-[#0F2942] bg-[#F7FAFD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/20 placeholder:text-[#94A3B8]"
                            ></textarea>
                        </div>
                    </div>

                    <div
                        v-if="Object.keys(incidentForm.errors || {}).length > 0"
                        role="alert"
                        class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                    >
                        <p v-for="(err, key) in incidentForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            @click="closeIncidentModal"
                            type="button"
                            class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0F2942] border border-[#BFD6EC] text-xs sm:text-sm font-bold shadow-sm cursor-pointer transition"
                        >
                            Cancelar
                        </button>
                        <button
                            @click="submitIncident"
                            :disabled="incidentForm.processing"
                            type="button"
                            class="rep-display h-11 px-4 rounded-full bg-[#D97706] hover:bg-[#B45309] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer shadow-sm transition"
                        >
                            {{ incidentForm.processing ? 'Guardando...' : 'Guardar incidencia' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: ENTREGA Y COBRO -->
        <div
            v-if="showDeliverModal && itemToDeliver"
            @click.self="closeDeliverModal()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2942]/55 backdrop-blur-[2px] p-4"
        >
            <div class="bg-[#EDF4FB] rounded-[26px] max-w-md w-full max-h-[90dvh] overflow-hidden shadow-2xl flex flex-col">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(15,41,66,0.06)] flex items-start justify-between gap-3 shrink-0">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-[#10B981] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                            <PackageCheck class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-[#059669] uppercase tracking-wider block">Entrega y cobro</span>
                            <h3 class="rep-display text-lg font-bold text-[#0F2942] leading-tight break-words mt-0.5">
                                {{ itemToDeliver.customer_nickname || itemToDeliver.customer_name || 'Cliente' }}
                            </h3>
                            <p v-if="isDeliverExchange" class="text-xs text-[#64748B] mt-0.5">
                                En camión: {{ exchangeTruckStock }} cambios · Pedido: {{ itemToDeliver.exchange_pending || itemToDeliver.exchange_quantity }}
                            </p>
                            <p v-else class="text-xs text-[#64748B] mt-0.5">
                                En camión: {{ itemToDeliver.fixed_in_truck || itemToDeliver.fixed_to_deliver }} fijos
                            </p>
                        </div>
                    </div>
                    <button
                        @click="closeDeliverModal()"
                        :disabled="deliverForm.processing"
                        type="button"
                        aria-label="Cerrar"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0F2942] flex items-center justify-center disabled:opacity-40 cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-3.5 overflow-y-auto">
                    <div
                        v-if="isExchangeOutOfStock"
                        class="p-3.5 rounded-2xl bg-[#FFFBEB] border border-[#F59E0B] text-[#92400E] text-xs font-semibold flex items-center gap-2"
                    >
                        <AlertTriangle class="w-4 h-4 text-[#D97706] shrink-0" />
                        <span>No tienes botellones de cambio llenos disponibles en el camión para entregar este pedido.</span>
                    </div>

                    <!-- Unidades entregadas -->
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-center space-y-2.5">
                        <span class="text-xs font-bold text-[#0F2942] block">Unidades entregadas</span>
                        <div class="flex items-center justify-center gap-5">
                            <button
                                @click="onQuantityDeliveredChange(-1)"
                                :disabled="deliverForm.quantity_delivered <= 1"
                                type="button"
                                class="h-11 w-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white text-lg font-bold disabled:opacity-30 cursor-pointer transition flex items-center justify-center shadow-sm"
                            >-</button>
                            <span class="rep-display text-4xl font-bold text-[#0F2942] tabular-nums w-14 text-center leading-none">
                                {{ deliverForm.quantity_delivered }}
                            </span>
                            <button
                                @click="onQuantityDeliveredChange(1)"
                                :disabled="deliverForm.quantity_delivered >= maxAvailableInTruck"
                                type="button"
                                class="h-11 w-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white text-lg font-bold disabled:opacity-30 cursor-pointer transition flex items-center justify-center shadow-sm"
                            >+</button>
                        </div>
                        <p v-if="isDeliverExchange" class="text-[11px] font-semibold text-[#2B95E0]">
                            Política 1:1 · Recibes {{ deliverForm.quantity_delivered }} {{ deliverForm.quantity_delivered === 1 ? 'botellón vacío' : 'botellones vacíos' }}
                        </p>
                    </div>

                    <div v-if="unpaidUnitsToDeliver === 0" class="p-3.5 bg-[#ECFDF5] rounded-2xl border border-[#A7F3D0] text-center text-xs text-[#059669] font-bold flex items-center justify-center gap-1.5">
                        <CheckCircle2 class="w-4 h-4 text-[#10B981] shrink-0" />
                        <span>Pagado por adelantado · Saldo $0.00</span>
                    </div>

                    <div v-else class="space-y-3 text-xs">
                        <!-- Total en franja marino sólido -->
                        <div class="px-4 py-3 bg-[#0F2942] text-white rounded-2xl flex items-center justify-between shadow-sm">
                            <span class="font-semibold text-[#C8E4FA]">Total ({{ unpaidUnitsToDeliver }} × ${{ deliverUnitPrice }})</span>
                            <span class="rep-display text-lg font-bold text-white tabular-nums">{{ formatCurrency(pendingAmountTotal) }}</span>
                        </div>

                        <!-- Opciones de cobro -->
                        <div class="space-y-2">
                            <button
                                type="button"
                                @click="selectPaymentAction('full_cash')"
                                class="w-full px-4 py-3 rounded-2xl border text-left flex items-center justify-between cursor-pointer transition"
                                :class="deliverForm.payment_action === 'full_cash'
                                    ? 'bg-white border-2 border-[#10B981] font-bold text-[#0F2942] shadow-sm'
                                    : 'bg-white/85 border-[#D4E4F4] text-[#475569] hover:bg-white'"
                            >
                                <span>Efectivo completo ({{ formatCurrency(pendingAmountTotal) }})</span>
                                <CheckCircle2 v-if="deliverForm.payment_action === 'full_cash'" class="w-4 h-4 text-[#10B981] shrink-0" />
                            </button>

                            <button
                                v-if="unpaidUnitsToDeliver > 1"
                                type="button"
                                @click="selectPaymentAction('partial_cash')"
                                class="w-full px-4 py-3 rounded-2xl border text-left flex items-center justify-between cursor-pointer transition"
                                :class="deliverForm.payment_action === 'partial_cash'
                                    ? 'bg-white border-2 border-[#2B95E0] font-bold text-[#0F2942] shadow-sm'
                                    : 'bg-white/85 border-[#D4E4F4] text-[#475569] hover:bg-white'"
                            >
                                <span>Pago parcial + fiado</span>
                                <CheckCircle2 v-if="deliverForm.payment_action === 'partial_cash'" class="w-4 h-4 text-[#2B95E0] shrink-0" />
                            </button>

                            <div v-if="deliverForm.payment_action === 'partial_cash'" class="p-3 bg-[#FFFBEB] rounded-2xl border border-[#F59E0B] flex items-center justify-between">
                                <span class="font-bold text-[#92400E]">Paga hoy:</span>
                                <div class="flex items-center gap-2.5">
                                    <button
                                        type="button"
                                        @click="deliverForm.units_paid_cash = Math.max(1, deliverForm.units_paid_cash - 1); deliverForm.cash_tendered = deliverForm.units_paid_cash * deliverUnitPrice"
                                        class="h-8 w-8 rounded-full bg-white border border-[#F59E0B] text-[#0F2942] font-bold cursor-pointer"
                                    >-</button>
                                    <span class="font-bold text-[#0F2942] tabular-nums">{{ deliverForm.units_paid_cash }} ({{ formatCurrency(deliverForm.units_paid_cash * deliverUnitPrice) }})</span>
                                    <button
                                        type="button"
                                        @click="deliverForm.units_paid_cash = Math.min(unpaidUnitsToDeliver - 1, deliverForm.units_paid_cash + 1); deliverForm.cash_tendered = deliverForm.units_paid_cash * deliverUnitPrice"
                                        class="h-8 w-8 rounded-full bg-white border border-[#F59E0B] text-[#0F2942] font-bold cursor-pointer"
                                    >+</button>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="selectPaymentAction('defer')"
                                class="w-full px-4 py-3 rounded-2xl border text-left flex items-center justify-between cursor-pointer transition"
                                :class="deliverForm.payment_action === 'defer'
                                    ? 'bg-white border-2 border-[#D97706] font-bold text-[#0F2942] shadow-sm'
                                    : 'bg-white/85 border-[#D4E4F4] text-[#475569] hover:bg-white'"
                            >
                                <span>Dejar fiado</span>
                                <CheckCircle2 v-if="deliverForm.payment_action === 'defer'" class="w-4 h-4 text-[#D97706] shrink-0" />
                            </button>
                        </div>

                        <CashTenderControl
                            v-if="deliverForm.payment_action === 'full_cash' || deliverForm.payment_action === 'partial_cash'"
                            v-model="deliverForm.cash_tendered"
                            :amount-due="deliverForm.units_paid_cash * deliverUnitPrice"
                            label="Efectivo recibido"
                            theme="repartidor"
                            compact
                        />
                    </div>

                    <div
                        v-if="Object.keys(deliverForm.errors || {}).length > 0"
                        role="alert"
                        class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                    >
                        <p v-for="(err, key) in deliverForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button
                            @click="closeDeliverModal()"
                            :disabled="deliverForm.processing"
                            type="button"
                            class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0F2942] border border-[#BFD6EC] text-xs sm:text-sm font-bold shadow-sm disabled:opacity-40 cursor-pointer transition"
                        >
                            Cancelar
                        </button>
                        <button
                            @click="submitDeliver"
                            :disabled="deliverForm.processing || isExchangeOutOfStock || ((deliverForm.payment_action === 'full_cash' || deliverForm.payment_action === 'partial_cash') && Number(deliverForm.cash_tendered || 0) < (deliverForm.units_paid_cash * deliverUnitPrice))"
                            type="button"
                            class="rep-display h-11 px-4 rounded-full bg-[#10B981] hover:bg-[#059669] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer shadow-sm transition"
                        >
                            {{ deliverForm.processing ? 'Guardando...' : 'Confirmar entrega' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: SUBIDA PARCIAL DESDE PLANTA -->
        <div
            v-if="showPlantLoadModal && itemToPlantLoad"
            @click.self="closePlantLoadModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2942]/55 backdrop-blur-[2px] p-4"
        >
            <div class="bg-[#EDF4FB] rounded-[26px] max-w-sm w-full max-h-[90dvh] overflow-hidden shadow-2xl flex flex-col">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(15,41,66,0.06)] flex items-start justify-between gap-3 shrink-0">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                            <ArrowUpFromLine class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-[#2B95E0] uppercase tracking-wider block">Subir al camión</span>
                            <h3 class="rep-display text-lg font-bold text-[#0F2942] leading-tight break-words mt-0.5">
                                {{ itemToPlantLoad.customer_nickname || itemToPlantLoad.customer_name || 'Cliente' }}
                            </h3>
                        </div>
                    </div>
                    <button
                        @click="closePlantLoadModal"
                        type="button"
                        aria-label="Cerrar"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0F2942] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-3.5 overflow-y-auto">
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-center space-y-3">
                        <span class="text-xs font-bold text-[#0F2942] block">Listos en Planta: {{ maxPlantReady }}</span>
                        <div class="flex items-center justify-center gap-5">
                            <button
                                type="button"
                                @click="decrementPlantLoadQty"
                                :disabled="plantLoadForm.quantity <= 1"
                                class="w-11 h-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white text-lg font-bold disabled:opacity-30 cursor-pointer transition flex items-center justify-center shadow-sm"
                            >-</button>
                            <span class="rep-display text-4xl font-bold text-[#0F2942] tabular-nums w-14 text-center leading-none">{{ plantLoadForm.quantity }}</span>
                            <button
                                type="button"
                                @click="incrementPlantLoadQty"
                                :disabled="plantLoadForm.quantity >= maxPlantReady"
                                class="w-11 h-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white text-lg font-bold disabled:opacity-30 cursor-pointer transition flex items-center justify-center shadow-sm"
                            >+</button>
                        </div>
                    </div>

                    <div v-if="plantLoadForm.quantity < maxPlantReady" class="p-3.5 bg-white border border-[#D4E4F4] rounded-2xl text-xs space-y-1.5">
                        <label class="block font-bold text-[#0F2942]">Motivo de diferencia (opcional)</label>
                        <input
                            v-model="plantLoadForm.difference_reason"
                            type="text"
                            placeholder="Ej. Espacio en camión..."
                            class="w-full h-10 px-3 text-sm text-[#0F2942] bg-[#F7FAFD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20"
                        />
                    </div>

                    <div
                        v-if="Object.keys(plantLoadForm.errors || {}).length > 0"
                        role="alert"
                        class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                    >
                        <p v-for="(err, key) in plantLoadForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button
                            type="button"
                            @click="closePlantLoadModal"
                            class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0F2942] border border-[#BFD6EC] text-xs sm:text-sm font-bold shadow-sm cursor-pointer transition"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            @click="submitPlantLoad"
                            :disabled="plantLoadForm.processing"
                            class="rep-display h-11 px-4 rounded-full bg-[#2B95E0] hover:bg-[#1E7EC4] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer shadow-sm transition"
                        >
                            {{ plantLoadForm.processing ? 'Guardando...' : `Subir (${plantLoadForm.quantity})` }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: INCIDENCIA DE CARGA EN PLANTA -->
        <div
            v-if="showPlantIncidentModal && itemForPlantIncident"
            @click.self="closePlantLoadIncidentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2942]/55 backdrop-blur-[2px] p-4"
        >
            <div class="bg-[#EDF4FB] rounded-[26px] max-w-md w-full max-h-[90dvh] overflow-hidden shadow-2xl flex flex-col">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(15,41,66,0.06)] flex items-start justify-between gap-3 shrink-0">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-[#D97706] text-white flex items-center justify-center shrink-0 mt-0.5 shadow-sm">
                            <AlertTriangle class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold text-[#B45309] uppercase tracking-wider block">Incidencia en Planta</span>
                            <h3 class="rep-display text-lg font-bold text-[#0F2942] leading-tight break-words mt-0.5">
                                {{ itemForPlantIncident.customer_nickname || itemForPlantIncident.customer_name || 'Cliente' }}
                            </h3>
                        </div>
                    </div>
                    <button
                        @click="closePlantLoadIncidentModal"
                        type="button"
                        aria-label="Cerrar"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0F2942] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-3.5 overflow-y-auto">
                    <div class="p-4 bg-white border border-[#D4E4F4] rounded-2xl shadow-[0_2px_8px_rgba(15,41,66,0.05)] space-y-3.5 text-xs">
                        <div>
                            <label class="block font-bold text-[#0F2942] mb-1.5">Cantidad (máx. {{ maxPlantIncidentQty }})</label>
                            <input
                                v-model.number="plantIncidentForm.quantity"
                                type="number"
                                min="1"
                                :max="maxPlantIncidentQty"
                                class="w-24 h-10 text-center font-bold text-sm text-[#0F2942] bg-[#F7FAFD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/20"
                            />
                        </div>
                        <div>
                            <label class="block font-bold text-[#0F2942] mb-1.5">Tipo</label>
                            <select v-model="plantIncidentForm.damage_type" class="w-full h-11 px-3.5 text-sm font-medium text-[#0F2942] bg-[#F7FAFD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/20">
                                <option value="rotura">Rotura / Roto</option>
                                <option value="fisura">Fisura / Gotea</option>
                                <option value="contaminacion">Contaminación</option>
                                <option value="falta_no_localizado">No localizado en Planta</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-[#0F2942] mb-1.5">Observaciones</label>
                            <textarea
                                v-model="plantIncidentForm.notes"
                                rows="2"
                                placeholder="Detalla lo sucedido..."
                                class="w-full p-3 text-sm text-[#0F2942] bg-[#F7FAFD] rounded-xl border border-[#BFD6EC] focus:bg-white focus:border-[#D97706] focus:ring-2 focus:ring-[#D97706]/20 placeholder:text-[#94A3B8]"
                            ></textarea>
                        </div>
                    </div>

                    <div
                        v-if="Object.keys(plantIncidentForm.errors || {}).length > 0"
                        role="alert"
                        class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                    >
                        <p v-for="(err, key) in plantIncidentForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button
                            type="button"
                            @click="closePlantLoadIncidentModal"
                            class="h-11 px-4 rounded-full bg-white hover:bg-[#E2EFFB] text-[#0F2942] border border-[#BFD6EC] text-xs sm:text-sm font-bold shadow-sm cursor-pointer transition"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            @click="submitPlantIncident"
                            :disabled="plantIncidentForm.processing"
                            class="rep-display h-11 px-4 rounded-full bg-[#D97706] hover:bg-[#B45309] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer shadow-sm transition"
                        >
                            {{ plantIncidentForm.processing ? 'Guardando...' : 'Registrar incidencia' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>

<style scoped>
.reparto-page {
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

@media (prefers-reduced-motion: reduce) {
    .rep-anim-up {
        animation: none !important;
    }
}
</style>
