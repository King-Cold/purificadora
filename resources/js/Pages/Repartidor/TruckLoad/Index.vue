<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { Truck, Droplets, RefreshCw, CheckCircle2, Tag, AlertTriangle, ArrowUpFromLine, ArrowDownToLine, RotateCcw, History, Users, ChevronDown } from 'lucide-vue-next';

const props = defineProps({
    driver: {
        type: Object,
        required: true,
    },
    truckInventory: {
        type: Object,
        required: true,
    },
    fixedByCustomer: {
        type: Array,
        default: () => [],
    },
    pendingTransfers: {
        type: Array,
        default: () => [],
    },
    recentMovements: {
        type: Array,
        default: () => [],
    },
    canManage: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();
const formError = computed(() => page.props.errors?.transfer || null);

// Modal para aceptar transferencia
const selectedTransfer = ref(null);
const showAcceptModal = ref(false);
const acceptForm = useForm({
    confirmed_quantity: 0,
    difference_reason: '',
    retained_in_plant_quantity: 0,
    damaged_quantity: 0,
    damage_type: 'fuga_cuerpo',
    damage_notes: '',
    unlocated_quantity: 0,
});

const damageTypes = [
    { value: 'fuga_cuerpo', label: 'Fuga en cuerpo / fisura' },
    { value: 'golpe_fondo', label: 'Golpe severo en fondo' },
    { value: 'cuello_roto', label: 'Cuello / boquilla rota' },
    { value: 'contaminacion_quimica', label: 'Contaminación u olor penetrante' },
    { value: 'desgaste_extremo', label: 'Desgaste extremo no apto' },
];

const transferDifference = computed(() => {
    if (!selectedTransfer.value) return 0;
    const proposed = selectedTransfer.value.proposed_quantity || selectedTransfer.value.quantity || 0;
    return Math.max(0, proposed - (acceptForm.confirmed_quantity || 0));
});

const acceptBreakdownTotal = computed(() => {
    return (acceptForm.retained_in_plant_quantity || 0) +
        (acceptForm.damaged_quantity || 0) +
        (acceptForm.unlocated_quantity || 0);
});

const isAcceptBreakdownValid = computed(() => {
    if (transferDifference.value === 0) return true;
    return acceptBreakdownTotal.value === transferDifference.value;
});

const openAcceptModal = (transfer) => {
    selectedTransfer.value = transfer;
    const qty = transfer.proposed_quantity || transfer.quantity;
    acceptForm.confirmed_quantity = qty;
    acceptForm.difference_reason = '';
    acceptForm.retained_in_plant_quantity = 0;
    acceptForm.damaged_quantity = 0;
    acceptForm.damage_type = 'fuga_cuerpo';
    acceptForm.damage_notes = '';
    acceptForm.unlocated_quantity = 0;
    acceptForm.clearErrors();
    showAcceptModal.value = true;
};

const closeAcceptModal = () => {
    showAcceptModal.value = false;
    selectedTransfer.value = null;
};

const submitAcceptTransfer = () => {
    if (!selectedTransfer.value || !isAcceptBreakdownValid.value || acceptForm.processing) return;

    acceptForm.post(route('repartidor.truck-load.accept', selectedTransfer.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeAcceptModal();
        },
    });
};

// Modal para rechazar transferencia
const showRejectModal = ref(false);
const rejectForm = useForm({
    reason: '',
    retained_in_plant_quantity: 0,
    damaged_quantity: 0,
    damage_type: 'fuga_cuerpo',
    damage_notes: '',
    unlocated_quantity: 0,
});

const rejectBreakdownTotal = computed(() => {
    return (rejectForm.retained_in_plant_quantity || 0) +
        (rejectForm.damaged_quantity || 0) +
        (rejectForm.unlocated_quantity || 0);
});

const isRejectBreakdownValid = computed(() => {
    if (!selectedTransfer.value) return true;
    const proposed = selectedTransfer.value.proposed_quantity || selectedTransfer.value.quantity || 0;
    return rejectBreakdownTotal.value === proposed;
});

const openRejectModal = (transfer) => {
    selectedTransfer.value = transfer;
    const qty = transfer.proposed_quantity || transfer.quantity;
    rejectForm.reason = '';
    rejectForm.retained_in_plant_quantity = qty;
    rejectForm.damaged_quantity = 0;
    rejectForm.damage_type = 'fuga_cuerpo';
    rejectForm.damage_notes = '';
    rejectForm.unlocated_quantity = 0;
    rejectForm.clearErrors();
    showRejectModal.value = true;
};

const closeRejectModal = () => {
    showRejectModal.value = false;
    selectedTransfer.value = null;
};

const submitRejectTransfer = () => {
    if (!selectedTransfer.value || !isRejectBreakdownValid.value || rejectForm.processing) return;

    rejectForm.post(route('repartidor.truck-load.reject', selectedTransfer.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeRejectModal();
        },
    });
};

// Modal para reportar inconveniente (botón ámbar)
const showInconvenienceModal = ref(false);
const inconvenienceForm = useForm({
    quantity: 1,
    origin_stage: 'truck_full',
    reason: 'rotura',
    location_status: 'separado',
    notes: '',
});

const openInconvenienceModal = () => {
    inconvenienceForm.quantity = 1;
    inconvenienceForm.origin_stage = (props.truckInventory.exchange_full_available > 0) ? 'truck_full' : 'truck_empty';
    inconvenienceForm.reason = 'rotura';
    inconvenienceForm.location_status = 'separado';
    inconvenienceForm.notes = '';
    inconvenienceForm.clearErrors();
    showInconvenienceModal.value = true;
};

const submitInconvenience = () => {
    if (inconvenienceForm.processing) return;
    inconvenienceForm.post(route('repartidor.truck-load.report-inconvenience'), {
        preserveScroll: true,
        onSuccess: () => {
            showInconvenienceModal.value = false;
        },
    });
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleString('es-MX', {
        dateStyle: 'short',
        timeStyle: 'short',
    });
};

const formatCompactDateTime = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    const now = new Date();
    const isToday =
        d.getFullYear() === now.getFullYear() &&
        d.getMonth() === now.getMonth() &&
        d.getDate() === now.getDate();
    const time = d.toLocaleTimeString('es-MX', { hour: '2-digit', minute: '2-digit' });
    if (isToday) return `Hoy, ${time}`;
    const day = d.toLocaleDateString('es-MX', { day: '2-digit', month: 'short' }).replace('.', '');
    return `${day}, ${time}`;
};

const MOVEMENT_TONES = {
    blue: {
        iconClass: 'bg-[#EEF4FE] text-[#3B76DF] border-[#D5E3FC]',
        qtyClass: 'bg-[#F4F8FF] text-[#1E3F7A] border-[#D5E3FC]',
    },
    green: {
        iconClass: 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]',
        qtyClass: 'bg-[#F3FAF4] text-[#1E5625] border-[#CBE6CF]',
    },
    amber: {
        iconClass: 'bg-[#FFF8EB] text-[#B85C00] border-[#F3DFC2]',
        qtyClass: 'bg-[#FFF9F0] text-[#784205] border-[#F3DFC2]',
    },
    purple: {
        iconClass: 'bg-[#F3F2FC] text-[#5F5DC4] border-[#DCD9F4]',
        qtyClass: 'bg-[#F5F5FC] text-[#38367A] border-[#DCD9F4]',
    },
    rose: {
        iconClass: 'bg-[#FCECEF] text-[#C81E42] border-[#F6C8D2]',
        qtyClass: 'bg-[#FCECEF] text-[#9F1239] border-[#F6C8D2]',
    },
    neutral: {
        iconClass: 'bg-[#F4F3F8] text-[#5E5A70] border-[#E6E4F0]',
        qtyClass: 'bg-[#F8F7FC] text-[#1E1545] border-[#E6E4F0]',
    },
};

const MOVEMENT_META = {
    truck_load_exchange: { label: 'Carga de Planta', icon: ArrowUpFromLine, tone: 'blue' },
    truck_load_fixed: { label: 'Carga de Planta', icon: ArrowUpFromLine, tone: 'blue' },
    delivery_refill_to_customer: { label: 'Entrega a domicilio', icon: CheckCircle2, tone: 'green' },
    collection_exchange_empty: { label: 'Recolección en ruta', icon: RotateCcw, tone: 'amber' },
    collection_fixed_from_customer: { label: 'Recolección de cliente', icon: RotateCcw, tone: 'amber' },
    truck_unload_exchange: { label: 'Descarga en Planta', icon: ArrowDownToLine, tone: 'purple' },
    plant_reception_fixed: { label: 'Entrega a Planta', icon: ArrowDownToLine, tone: 'purple' },
    return_empty_fixed_to_customer: { label: 'Devolución a cliente', icon: AlertTriangle, tone: 'rose' },
    exchange_inconvenience_reported: { label: 'Incidencia reportada', icon: AlertTriangle, tone: 'rose' },
    bottle_incident: { label: 'Incidencia reportada', icon: AlertTriangle, tone: 'rose' },
};

const MOVEMENT_STATUS_META = {
    proposed: { label: 'Pendiente', cls: 'bg-[#FFF8EB] text-[#9A5508] border-[#F3DFC2]' },
    accepted_with_discrepancy: { label: 'Con diferencia', cls: 'bg-[#FFF8EB] text-[#9A5508] border-[#F3DFC2]' },
    rejected: { label: 'Rechazado', cls: 'bg-[#FCECEF] text-[#B91C3C] border-[#F6C8D2]' },
    cancelled: { label: 'Cancelado', cls: 'bg-[#F4F3F8] text-[#5E5A70] border-[#E6E4F0]' },
};

const formattedMovements = computed(() =>
    props.recentMovements.map((mov) => {
        const entry = MOVEMENT_META[mov.movement_type] || { label: mov.movement_type, icon: History, tone: 'neutral' };
        const tones = MOVEMENT_TONES[entry.tone] || MOVEMENT_TONES.neutral;
        const bottleLabel = mov.bottle_type === 'cambio' ? 'Cambio' : 'Fijo';
        const conditionLabel = mov.bottle_condition === 'full' ? 'lleno' : 'vacío';
        return {
            ...mov,
            meta: { ...entry, ...tones },
            bottleSpec: `${bottleLabel} ${conditionLabel}`,
            compactTime: formatCompactDateTime(mov.created_at),
            statusMeta: mov.status !== 'accepted'
                ? (MOVEMENT_STATUS_META[mov.status] || { label: mov.status, cls: 'bg-[#FFF8EB] text-[#9A5508] border-[#F3DFC2]' })
                : null,
        };
    })
);

const activeSectionTab = ref('camion'); // 'camion' | 'movimientos'
const showFixedCustomers = ref(false);

const getFixedCustomerDisplayName = (item) => {
    if (item?.customer_nickname) return item.customer_nickname;
    if (item?.customer_name && item.customer_name !== 'Cliente sin nombre') return item.customer_name;
    return 'Cliente';
};

const getFixedCustomerSubName = (item) => {
    if (!item?.customer_nickname) return '';
    if (!item?.customer_name || item.customer_name === 'Cliente sin nombre') return '';
    if (item.customer_name === item.customer_nickname) return '';
    return item.customer_name;
};

const getFixedCustomerInitials = (item) => {
    const clean = getFixedCustomerDisplayName(item).replace(/["']/g, '').trim();
    const parts = clean.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return (clean.slice(0, 2) || 'CL').toUpperCase();
};

const handleModalEscape = (e) => {
    if (e.key !== 'Escape') return;
    if (showAcceptModal.value) closeAcceptModal();
    else if (showRejectModal.value) closeRejectModal();
    else if (showInconvenienceModal.value) showInconvenienceModal.value = false;
};

onMounted(() => {
    window.addEventListener('keydown', handleModalEscape);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleModalEscape);
});

useAutoRefreshOnFocus(
    ['truckInventory', 'fixedByCustomer', 'pendingTransfers', 'recentMovements'],
    {
        shouldSkip: () =>
            showAcceptModal.value ||
            showRejectModal.value ||
            showInconvenienceModal.value,
    }
);
</script>

<template>
    <Head title="Mi carga" />

    <AuthenticatedLayout wide>
        <div class="rep-truck-page bg-[#F5F8FE] min-h-full pb-28 md:pb-16">
            <!-- Encabezado sólido verde ruta -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#141C5C] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(20,28,92,0.4)]">
                <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7">
                    <div class="min-w-0">
                        <p class="text-[11px] sm:text-xs font-medium uppercase tracking-[0.04em] text-[#5496F0]">
                            Existencias 20 L · {{ driver.name }}
                        </p>
                        <h1 class="rep-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                            Mi Carga
                        </h1>
                    </div>
                </div>
            </header>

            <div class="pt-5 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5">

            <div
                v-if="formError"
                class="px-4 py-3.5 rounded-[20px] bg-white border border-[#F3D2DA] text-[#C91F47] text-xs sm:text-sm flex items-center gap-3 shadow-[0_8px_24px_-16px_rgba(201,31,71,0.16)]"
            >
                <div class="h-8 w-8 rounded-full bg-[#FFF1F3] text-[#C91F47] flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                </div>
                <div class="flex-1 font-semibold leading-relaxed">{{ formError }}</div>
            </div>

            <!-- Pestañas en píldora -->
            <div class="bg-white rounded-full border border-[#D8E4F8] p-1 shadow-[0_6px_18px_-14px_rgba(20,28,92,0.16)] grid grid-cols-2 gap-1 sm:inline-grid sm:w-auto">
                <button
                    type="button"
                    @click="activeSectionTab = 'camion'"
                    class="rep-display px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-2"
                    :class="activeSectionTab === 'camion' ? 'bg-[#141C5C] text-white shadow-sm' : 'text-[#4B5563] hover:text-[#141C5C]'"
                >
                    <span>En camión</span>
                    <span
                        v-if="pendingTransfers.length > 0"
                        class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-[#E1014C] text-white tabular-nums"
                    >
                        {{ pendingTransfers.length }}
                    </span>
                </button>
                <button
                    type="button"
                    @click="activeSectionTab = 'movimientos'"
                    class="rep-display px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-2"
                    :class="activeSectionTab === 'movimientos' ? 'bg-[#141C5C] text-white shadow-sm' : 'text-[#4B5563] hover:text-[#141C5C]'"
                >
                    <span>Movimientos</span>
                    <span
                        class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                        :class="activeSectionTab === 'movimientos' ? 'bg-white/20 text-white' : 'bg-[#EAF1FC] text-[#134EB3]'"
                    >
                        {{ recentMovements.length }}
                    </span>
                </button>
            </div>

            <template v-if="activeSectionTab === 'camion'">

            <!-- ========================================================================= -->
            <!-- 1. CARGAS DE FIJOS POR CONFIRMAR (SOLO CUANDO EXISTAN)                    -->
            <!-- ========================================================================= -->
            <div
                v-if="pendingTransfers.length > 0"
                class="bg-white rounded-[22px] border border-[#F7C5D5] shadow-[0_8px_24px_-16px_rgba(19,78,179,0.18)] overflow-hidden"
            >
                <div class="px-4 sm:px-5 py-3.5 bg-[#FEF6F9] border-b border-[#F7C5D5] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="h-2 w-2 rounded-full bg-[#E1014C]"></span>
                        <h3 class="rep-display font-bold text-[#141C5C] text-sm">
                            Cargas por confirmar ({{ pendingTransfers.length }})
                        </h3>
                    </div>
                    <span class="text-xs font-semibold text-[#134EB3]">
                        Confirmación requerida
                    </span>
                </div>

                <div class="divide-y divide-[#EEF4FD]">
                    <div
                        v-for="transfer in pendingTransfers"
                        :key="transfer.id"
                        class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white"
                    >
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FDF0F4] text-[#134EB3]">
                                    {{ transfer.bottle_type === 'cambio' ? 'Cambio lleno' : 'Fijo de cliente' }}
                                </span>
                                <span class="text-xs text-[#64748B]">
                                    {{ formatDateTime(transfer.created_at) }}
                                </span>
                                <span v-if="transfer.user" class="text-xs text-[#64748B]">
                                    · Autorizó: {{ transfer.user.name }}
                                </span>
                            </div>

                            <div class="flex items-baseline gap-2">
                                <span class="rep-display text-xl font-bold text-[#141C5C] tabular-nums">
                                    {{ transfer.proposed_quantity || transfer.quantity }} u. de 20L
                                </span>
                                <span class="text-xs font-medium text-[#64748B]">
                                    enviadas por Planta
                                </span>
                            </div>

                            <div v-if="transfer.customer" class="text-xs text-[#141C5C] bg-[#F5F8FE] px-3 py-1.5 rounded-xl border border-[#D8E4F8] mt-1 inline-block">
                                <span class="font-semibold">Propietario:</span>
                                {{ transfer.customer.nickname ? `"${transfer.customer.nickname}"` : '' }}<template v-if="transfer.customer.nickname && transfer.customer.name"> · </template>{{ transfer.customer.name }}
                            </div>

                            <p v-if="transfer.notes" class="text-xs text-[#64748B] italic">
                                Nota: {{ transfer.notes }}
                            </p>
                        </div>

                        <div v-if="canManage" class="flex items-center gap-2 shrink-0 pt-2 sm:pt-0">
                            <button
                                @click="openAcceptModal(transfer)"
                                type="button"
                                class="rep-display flex-1 sm:flex-none inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full text-xs font-semibold bg-[#E1014C] text-white hover:bg-[#C20041] transition min-h-[42px] cursor-pointer"
                            >
                                <i class="fa-solid fa-boxes-stacked text-xs"></i>
                                <span>Revisar carga</span>
                            </button>
                            <button
                                @click="openRejectModal(transfer)"
                                type="button"
                                class="rep-display inline-flex items-center justify-center px-4 py-2.5 rounded-full text-xs font-semibold bg-[#FFF1F3] text-[#C91F47] hover:bg-[#FFE4E8] border border-[#F3D2DA] transition min-h-[42px] cursor-pointer"
                            >
                                Rechazar
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- 2. RESUMEN COMPACTO 2x2 EN CAMIÓN (LECTURA EN 2 SEGUNDOS)                 -->
            <!-- ========================================================================= -->
            <div class="bg-white rounded-[22px] border border-[#D8E4F8] shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-[#EAF1FC] text-[#134EB3] flex items-center justify-center shrink-0">
                            <Truck class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <h3 class="rep-display text-[15px] font-bold text-[#141C5C] truncate">
                            Existencias de 20L en camión
                        </h3>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-[#F5F8FE] border border-[#D8E4F8] text-xs font-bold text-[#141C5C] tabular-nums shrink-0">
                        {{ truckInventory.exchange_full_available + truckInventory.exchange_empty_collected + truckInventory.fixed_full_to_deliver_total + truckInventory.fixed_empty_collected_total }} u. totales
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 sm:gap-3">
                    <div class="bg-[#134EB3] p-3.5 sm:p-4 rounded-2xl text-white shadow-sm flex flex-col justify-between gap-2.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="text-xs font-bold text-white/95">Cambios llenos</span>
                            <span class="w-7 h-7 rounded-full bg-white/20 text-white flex items-center justify-center shrink-0">
                                <Droplets class="w-3.5 h-3.5" aria-hidden="true" />
                            </span>
                        </div>
                        <div>
                            <div class="rep-display text-2xl sm:text-[28px] font-bold text-white tabular-nums leading-none">
                                {{ truckInventory.exchange_full_available }}
                            </div>
                            <span class="text-[11px] font-medium text-white/85 block mt-1">Para entregar</span>
                        </div>
                    </div>

                    <div class="bg-[#134EB3] p-3.5 sm:p-4 rounded-2xl text-white shadow-sm flex flex-col justify-between gap-2.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="text-xs font-bold text-white/95">Cambios vacíos</span>
                            <span class="w-7 h-7 rounded-full bg-white/20 text-white flex items-center justify-center shrink-0">
                                <RefreshCw class="w-3.5 h-3.5" aria-hidden="true" />
                            </span>
                        </div>
                        <div>
                            <div class="rep-display text-2xl sm:text-[28px] font-bold text-white tabular-nums leading-none">
                                {{ truckInventory.exchange_empty_collected }}
                            </div>
                            <span class="text-[11px] font-medium text-white/85 block mt-1">Para Planta</span>
                        </div>
                    </div>

                    <div class="bg-[#141C5C] p-3.5 sm:p-4 rounded-2xl text-white shadow-sm flex flex-col justify-between gap-2.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="text-xs font-bold text-white/95">Fijos llenos</span>
                            <span class="w-7 h-7 rounded-full bg-white/20 text-white flex items-center justify-center shrink-0">
                                <CheckCircle2 class="w-3.5 h-3.5" aria-hidden="true" />
                            </span>
                        </div>
                        <div>
                            <div class="rep-display text-2xl sm:text-[28px] font-bold text-white tabular-nums leading-none">
                                {{ truckInventory.fixed_full_to_deliver_total }}
                            </div>
                            <span class="text-[11px] font-medium text-white/85 block mt-1">Para devolver</span>
                        </div>
                    </div>

                    <div class="bg-[#F5F8FE] border border-[#D8E4F8] p-3.5 sm:p-4 rounded-2xl text-[#141C5C] flex flex-col justify-between gap-2.5">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="text-xs font-bold text-[#141C5C]">Fijos vacíos</span>
                            <span class="w-7 h-7 rounded-full bg-[#EAF1FC] text-[#134EB3] flex items-center justify-center shrink-0">
                                <Tag class="w-3.5 h-3.5" aria-hidden="true" />
                            </span>
                        </div>
                        <div>
                            <div class="rep-display text-2xl sm:text-[28px] font-bold text-[#141C5C] tabular-nums leading-none">
                                {{ truckInventory.fixed_empty_collected_total }}
                            </div>
                            <span class="text-[11px] font-medium text-[#64748B] block mt-1">Para Planta</span>
                        </div>
                    </div>
                </div>

                <div v-if="canManage" class="pt-3 border-t border-[#EEF4FD] flex justify-end">
                    <button
                        @click="openInconvenienceModal"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#FEF6F9] hover:bg-[#FBE2EA] border border-[#F7C5D5] text-xs font-semibold text-[#134EB3] transition cursor-pointer"
                    >
                        <AlertTriangle class="w-3.5 h-3.5 text-[#134EB3] shrink-0" aria-hidden="true" />
                        <span>Reportar botellón dañado o perdido</span>
                    </button>
                </div>
            </div>

            <!-- ========================================================================= -->
            <!-- 3. FIJOS POR CLIENTE (COLAPSABLE PARA NO SATURAR)                         -->
            <!-- ========================================================================= -->
            <div class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                <button
                    type="button"
                    @click="showFixedCustomers = !showFixedCustomers"
                    class="w-full px-4 sm:px-5 py-3.5 flex items-center justify-between gap-2.5 text-left hover:bg-[#F8F7FC] transition cursor-pointer"
                >
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-xl bg-[#F1F0FA] text-[#5F5DC4] flex items-center justify-center shrink-0">
                            <Users class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <span class="font-extrabold text-[#1E1545] text-sm sm:text-[15px] truncate">
                            Fijos por cliente en camión
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-[#ECECFB] border border-[#DCD9F4] text-[#5F5DC4] tabular-nums shrink-0">
                            {{ fixedByCustomer.length }}
                        </span>
                    </div>
                    <ChevronDown
                        class="w-4 h-4 text-[#747181] transition-transform shrink-0"
                        :class="{ 'rotate-180': showFixedCustomers }"
                    />
                </button>

                <template v-if="showFixedCustomers">
                    <div v-if="fixedByCustomer.length === 0" class="px-5 py-6 border-t border-[#F0EEF7] text-center">
                        <p class="text-xs font-medium text-[#747181]">No hay envases fijos en el camión</p>
                    </div>

                    <div v-else class="p-3 sm:p-4 space-y-2 border-t border-[#F0EEF7]">
                        <div
                            v-for="item in fixedByCustomer"
                            :key="item.customer_id"
                            class="p-3 sm:p-3.5 rounded-xl border border-[#E6E4F0] bg-[#FCFBFD] flex items-center justify-between gap-3"
                        >
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <div class="w-9 h-9 rounded-xl bg-[#F1F0FA] border border-[#DCD9F4] text-[#5F5DC4] text-xs font-extrabold flex items-center justify-center shrink-0">
                                    {{ getFixedCustomerInitials(item) }}
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="font-bold text-[#1E1545] text-sm truncate leading-snug">
                                        {{ getFixedCustomerDisplayName(item) }}
                                    </p>
                                    <p v-if="getFixedCustomerSubName(item)" class="text-[11px] text-[#7A758E] truncate mt-0.5">
                                        {{ getFixedCustomerSubName(item) }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-col items-end sm:flex-row sm:items-center gap-1.5 shrink-0">
                                <span
                                    v-if="item.fixed_full_to_deliver > 0"
                                    class="px-2.5 py-1 rounded-xl bg-[#EEF8EF] border border-[#C3E5C7] text-[#236B2C] text-xs font-bold inline-flex items-center gap-1.5 tabular-nums whitespace-nowrap"
                                >
                                    <CheckCircle2 class="w-3.5 h-3.5 text-[#4BAF58] shrink-0" aria-hidden="true" />
                                    <span>Llenos: <strong class="font-extrabold">{{ item.fixed_full_to_deliver }}</strong></span>
                                </span>

                                <span
                                    v-if="item.fixed_empty_collected > 0"
                                    class="px-2.5 py-1 rounded-xl bg-[#F3F2FC] border border-[#DCD9F4] text-[#4947A6] text-xs font-bold inline-flex items-center gap-1.5 tabular-nums whitespace-nowrap"
                                >
                                    <ArrowDownToLine class="w-3.5 h-3.5 text-[#5F5DC4] shrink-0" aria-hidden="true" />
                                    <span>Vacíos: <strong class="font-extrabold">{{ item.fixed_empty_collected }}</strong></span>
                                </span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            </template>

            <!-- ========================================================================= -->
            <!-- 4. MOVIMIENTOS RECIENTES                                                  -->
            <!-- ========================================================================= -->
            <div v-else class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                <div class="px-4 sm:px-5 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-xl bg-[#F1F0FA] text-[#5F5DC4] flex items-center justify-center shrink-0">
                            <History class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <h3 class="font-extrabold text-[#1E1545] text-sm sm:text-[15px] truncate">
                            Movimientos recientes
                        </h3>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#F4F3F8] border border-[#E6E4F0] text-xs font-bold text-[#1E1545] tabular-nums shrink-0">
                        {{ formattedMovements.length }}
                    </span>
                </div>

                <div v-if="formattedMovements.length === 0" class="py-10 px-5 text-center space-y-2">
                    <div class="w-10 h-10 rounded-2xl bg-[#F4F3F8] text-[#8E8A9E] flex items-center justify-center mx-auto">
                        <History class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <p class="text-xs font-medium text-[#747181]">
                        No se registran movimientos recientes.
                    </p>
                </div>

                <div v-else class="p-3.5 sm:p-4 space-y-2.5">
                    <div
                        v-for="mov in formattedMovements"
                        :key="mov.id"
                        class="p-3.5 rounded-2xl border border-[#E6E4F0] bg-[#FCFBFD] flex items-start justify-between gap-3"
                    >
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <div
                                class="w-9 h-9 rounded-xl border flex items-center justify-center shrink-0 mt-0.5"
                                :class="mov.meta.iconClass"
                            >
                                <component :is="mov.meta.icon" class="w-4 h-4" aria-hidden="true" />
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <p class="text-[13px] sm:text-sm font-bold text-[#1E1545] leading-snug">
                                        {{ mov.meta.label }}
                                    </p>
                                    <span
                                        v-if="mov.statusMeta"
                                        class="px-1.5 py-0.5 rounded-md text-[10px] font-bold border"
                                        :class="mov.statusMeta.cls"
                                    >
                                        {{ mov.statusMeta.label }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-1.5 flex-wrap mt-1 text-[11px]">
                                    <span v-if="mov.customer" class="font-semibold text-[#4B475C] truncate">
                                        {{ mov.customer.nickname || mov.customer.name }}
                                    </span>
                                    <span v-if="mov.customer" class="text-[#C8C2D6]">·</span>
                                    <span class="font-medium text-[#747181]">
                                        {{ mov.bottleSpec }}
                                    </span>
                                </div>

                                <p
                                    v-if="mov.difference_reason"
                                    class="mt-2 text-[11px] text-[#9A5508] bg-[#FFF8EB] px-2.5 py-1.5 rounded-lg border border-[#F3DFC2] inline-flex items-center gap-1.5 font-medium"
                                >
                                    <AlertTriangle class="w-3.5 h-3.5 text-[#D98218] shrink-0" aria-hidden="true" />
                                    <span>{{ mov.difference_reason }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="text-right shrink-0 flex flex-col items-end gap-1">
                            <span
                                class="px-2.5 py-0.5 rounded-lg border text-xs font-extrabold tabular-nums"
                                :class="mov.meta.qtyClass"
                            >
                                {{ mov.quantity }} u.
                            </span>
                            <span class="text-[10px] font-medium text-[#8E8A9E] whitespace-nowrap">
                                {{ mov.compactTime }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- MODAL: ACEPTAR TRANSFERENCIA                                              -->
        <!-- ========================================================================= -->
        <div
            v-if="showAcceptModal && selectedTransfer"
            @click.self="closeAcceptModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-[2px]"
        >
            <div class="bg-white rounded-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-6 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-check text-emerald-600"></i> Confirmar Recepción Física
                    </h3>
                    <button @click="closeAcceptModal" type="button" class="text-slate-400 hover:text-slate-700">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="text-xs text-slate-600 bg-blue-50 p-3 rounded-xl border border-blue-100 space-y-1">
                    <p><span class="font-bold text-blue-900">Tipo:</span> {{ selectedTransfer.bottle_type === 'cambio' ? 'Botellones de Cambio Llenos' : 'Botellones Fijos de Cliente' }}</p>
                    <p><span class="font-bold text-blue-900">Cantidad propuesta por planta:</span> {{ selectedTransfer.proposed_quantity || selectedTransfer.quantity }} unidades</p>
                </div>

                <form @submit.prevent="submitAcceptTransfer" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Cantidad real recibida en el camión *
                        </label>
                        <input
                            v-model.number="acceptForm.confirmed_quantity"
                            type="number"
                            min="0"
                            :max="selectedTransfer.proposed_quantity || selectedTransfer.quantity"
                            class="w-full text-base font-bold text-slate-900 rounded-xl border-slate-300 focus:border-blue-900 focus:ring-blue-900"
                            required
                        />
                        <p v-if="acceptForm.errors.confirmed_quantity" class="text-xs text-rose-600 mt-1">
                            {{ acceptForm.errors.confirmed_quantity }}
                        </p>
                    </div>

                    <!-- Si la cantidad confirmada difiere de la propuesta, capturar desglose estructurado y motivo -->
                    <div v-if="transferDifference > 0" class="space-y-3 p-3.5 bg-amber-50/60 rounded-xl border border-amber-200">
                        <div class="flex items-center justify-between text-xs font-bold text-amber-900">
                            <span>Diferencia no cargada al camión:</span>
                            <span class="text-sm font-extrabold text-amber-800">{{ transferDifference }} unidades</span>
                        </div>
                        <p class="text-[11px] text-amber-800">
                            Indica qué ocurrió físicamente con las unidades no recibidas para actualizar existencias y custodia de forma transparente:
                        </p>

                        <!-- Controles estructurados de desglose -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                            <div class="bg-white p-2.5 rounded-lg border border-slate-200">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                    Retenidos en Planta
                                </label>
                                <input
                                    v-model.number="acceptForm.retained_in_plant_quantity"
                                    type="number"
                                    min="0"
                                    :max="transferDifference"
                                    class="w-full text-xs font-bold rounded-lg border-slate-300 focus:border-blue-700"
                                />
                                <span class="text-[10px] text-slate-400 mt-0.5 block">Quedan aptos en almacén</span>
                            </div>

                            <div class="bg-white p-2.5 rounded-lg border border-slate-200">
                                <label class="block text-[11px] font-bold text-rose-700 mb-1">
                                    Envases Dañados
                                </label>
                                <input
                                    v-model.number="acceptForm.damaged_quantity"
                                    type="number"
                                    min="0"
                                    :max="transferDifference"
                                    class="w-full text-xs font-bold rounded-lg border-slate-300 focus:border-rose-500"
                                />
                                <span class="text-[10px] text-rose-500 mt-0.5 block">Genera incidencia</span>
                            </div>

                            <div class="bg-white p-2.5 rounded-lg border border-slate-200">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                    Sin Localizar / Faltante
                                </label>
                                <input
                                    v-model.number="acceptForm.unlocated_quantity"
                                    type="number"
                                    min="0"
                                    :max="transferDifference"
                                    class="w-full text-xs font-bold rounded-lg border-slate-300 focus:border-amber-600"
                                />
                                <span class="text-[10px] text-slate-400 mt-0.5 block">Pendiente de aclaración</span>
                            </div>
                        </div>

                        <!-- Detalle de daño si aplica -->
                        <div v-if="acceptForm.damaged_quantity > 0" class="space-y-2 p-2.5 bg-rose-50 rounded-lg border border-rose-200">
                            <label class="block text-[11px] font-bold text-rose-800 uppercase">
                                Tipo de daño detectado
                            </label>
                            <select
                                v-model="acceptForm.damage_type"
                                class="w-full text-xs rounded-lg border-rose-300 focus:border-rose-500"
                            >
                                <option v-for="dt in damageTypes" :key="dt.value" :value="dt.value">
                                    {{ dt.label }}
                                </option>
                            </select>
                            <input
                                v-model="acceptForm.damage_notes"
                                type="text"
                                placeholder="Detalles de rotura / fuga..."
                                class="w-full text-xs rounded-lg border-rose-300 focus:border-rose-500 mt-1"
                            />
                        </div>

                        <!-- Indicador de cuadratura -->
                        <div
                            :class="[
                                'p-2 rounded-lg text-xs font-semibold flex items-center justify-between',
                                isAcceptBreakdownValid
                                    ? 'bg-emerald-50 text-emerald-800 border border-emerald-200'
                                    : 'bg-rose-50 text-rose-800 border border-rose-200'
                            ]"
                        >
                            <span>Total desglosado: {{ acceptBreakdownTotal }} de {{ transferDifference }}</span>
                            <span v-if="isAcceptBreakdownValid"><i class="fa-solid fa-circle-check text-emerald-600"></i> Cuadrado</span>
                            <span v-else><i class="fa-solid fa-triangle-exclamation text-rose-600"></i> Descuadre</span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-amber-800 mb-1">
                                Motivo de la diferencia * (Obligatorio)
                            </label>
                            <textarea
                                v-model="acceptForm.difference_reason"
                                rows="2"
                                class="w-full text-xs rounded-xl border-amber-300 focus:border-amber-500 focus:ring-amber-500"
                                placeholder="Ej. Faltaron 2 garrafones por envase fisurado y 1 retenido en planta"
                                required
                            ></textarea>
                            <p v-if="acceptForm.errors.difference_reason" class="text-xs text-rose-600 mt-1">
                                {{ acceptForm.errors.difference_reason }}
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button
                            @click="closeAcceptModal"
                            type="button"
                            class="px-4 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="acceptForm.processing || !isAcceptBreakdownValid"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold bg-blue-900 text-white hover:bg-blue-800 active:scale-95 disabled:opacity-50 transition cursor-pointer"
                        >
                            {{ acceptForm.processing ? 'Confirmando...' : 'Aceptar y Sumar a Carga' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- MODAL: RECHAZAR TRANSFERENCIA                                             -->
        <!-- ========================================================================= -->
        <div
            v-if="showRejectModal && selectedTransfer"
            @click.self="closeRejectModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-[2px]"
        >
            <div class="bg-white rounded-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-6 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-lg font-bold text-rose-900 flex items-center gap-2">
                        <i class="fa-solid fa-triangle-exclamation text-rose-600"></i> Rechazar Transferencia
                    </h3>
                    <button @click="closeRejectModal" type="button" class="text-slate-400 hover:text-slate-700">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="text-xs text-slate-600 bg-rose-50 p-3 rounded-xl border border-rose-100 space-y-1">
                    <p><span class="font-bold text-rose-900">Propuesta rechazada:</span> {{ selectedTransfer.proposed_quantity || selectedTransfer.quantity }} unidades</p>
                    <p class="text-[11px] text-rose-700">Por defecto, las unidades permanecen en Planta y sus reservas se liberan de forma segura.</p>
                </div>

                <form @submit.prevent="submitRejectTransfer" class="space-y-4">
                    <!-- Desglose físico de las unidades rechazadas -->
                    <div class="space-y-2 p-3 bg-slate-50 rounded-xl border border-slate-200">
                        <label class="block text-[11px] font-bold text-slate-700 uppercase">
                            Situación física de los envases (Total: {{ selectedTransfer.proposed_quantity || selectedTransfer.quantity }})
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                            <div class="bg-white p-2 rounded-lg border border-slate-200">
                                <span class="text-[10px] font-bold text-slate-600 block">En Planta (Aptos)</span>
                                <input
                                    v-model.number="rejectForm.retained_in_plant_quantity"
                                    type="number"
                                    min="0"
                                    class="w-full text-xs font-bold rounded border-slate-300 mt-1"
                                />
                            </div>
                            <div class="bg-white p-2 rounded-lg border border-slate-200">
                                <span class="text-[10px] font-bold text-rose-700 block">Dañados</span>
                                <input
                                    v-model.number="rejectForm.damaged_quantity"
                                    type="number"
                                    min="0"
                                    class="w-full text-xs font-bold rounded border-slate-300 mt-1"
                                />
                            </div>
                            <div class="bg-white p-2 rounded-lg border border-slate-200">
                                <span class="text-[10px] font-bold text-slate-600 block">Sin localizar</span>
                                <input
                                    v-model.number="rejectForm.unlocated_quantity"
                                    type="number"
                                    min="0"
                                    class="w-full text-xs font-bold rounded border-slate-300 mt-1"
                                />
                            </div>
                        </div>

                        <!-- Detalle de daño si aplica en rechazo -->
                        <div v-if="rejectForm.damaged_quantity > 0" class="space-y-2 pt-2 border-t border-slate-200">
                            <select
                                v-model="rejectForm.damage_type"
                                class="w-full text-xs rounded border-rose-300 focus:border-rose-500"
                            >
                                <option v-for="dt in damageTypes" :key="dt.value" :value="dt.value">
                                    {{ dt.label }}
                                </option>
                            </select>
                            <input
                                v-model="rejectForm.damage_notes"
                                type="text"
                                placeholder="Detalles de envase dañado..."
                                class="w-full text-xs rounded border-rose-300 focus:border-rose-500"
                            />
                        </div>

                        <div
                            :class="[
                                'p-1.5 rounded text-[11px] font-semibold flex justify-between',
                                isRejectBreakdownValid ? 'text-emerald-700 bg-emerald-50' : 'text-rose-700 bg-rose-50'
                            ]"
                        >
                            <span>Desglosado: {{ rejectBreakdownTotal }} u.</span>
                            <span v-if="!isRejectBreakdownValid">Debe sumar {{ selectedTransfer.proposed_quantity || selectedTransfer.quantity }} u.</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Motivo de rechazo * (Obligatorio)
                        </label>
                        <textarea
                            v-model="rejectForm.reason"
                            rows="2"
                            class="w-full text-xs rounded-xl border-slate-300 focus:border-rose-500 focus:ring-rose-500"
                            placeholder="Ej. Carga no solicitada, capacidad del camión llena o envases no listos"
                            required
                        ></textarea>
                        <p v-if="rejectForm.errors.reason" class="text-xs text-rose-600 mt-1">
                            {{ rejectForm.errors.reason }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button
                            @click="closeRejectModal"
                            type="button"
                            class="px-4 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="rejectForm.processing || !isRejectBreakdownValid"
                            class="px-5 py-2.5 rounded-xl text-xs font-bold bg-rose-600 text-white hover:bg-rose-700 active:scale-95 disabled:opacity-50 transition cursor-pointer"
                        >
                            {{ rejectForm.processing ? 'Rechazando...' : 'Confirmar Rechazo' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- MODAL: REPORTAR INCONVENIENTE EN CAMIÓN (BOTÓN ÁMBAR)                     -->
        <!-- ========================================================================= -->
        <div
            v-if="showInconvenienceModal"
            @click.self="showInconvenienceModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-[2px]"
        >
            <div class="bg-white rounded-2xl max-w-md w-full max-h-[90dvh] overflow-y-auto p-6 shadow-xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2.5">
                        <div class="h-10 w-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-black text-slate-900">Reportar inconveniente</h3>
                            <p class="text-xs text-slate-500">Botellón de cambio roto, dañado o sin localizar en camión</p>
                        </div>
                    </div>
                    <button @click="showInconvenienceModal = false" type="button" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form @submit.prevent="submitInconvenience" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Cantidad *</label>
                            <input
                                v-model.number="inconvenienceForm.quantity"
                                type="number"
                                min="1"
                                required
                                class="w-full h-11 text-base font-bold text-slate-900 rounded-xl border-slate-300"
                            />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Existencia afectada *</label>
                            <select
                                v-model="inconvenienceForm.origin_stage"
                                class="w-full h-11 text-xs font-semibold rounded-xl border-slate-300 text-slate-800"
                            >
                                <option value="truck_full">Llenos disponibles ({{ truckInventory.exchange_full_available }})</option>
                                <option value="truck_empty">Vacíos recogidos ({{ truckInventory.exchange_empty_collected }})</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Motivo *</label>
                        <select
                            v-model="inconvenienceForm.reason"
                            class="w-full h-11 text-xs font-semibold rounded-xl border-slate-300 text-slate-800"
                        >
                            <option value="rotura">Roto</option>
                            <option value="fisura">Fisurado</option>
                            <option value="tapa_cuello">Tapa o cuello dañado</option>
                            <option value="contaminacion">Contaminado</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Ubicación física *</label>
                        <select
                            v-model="inconvenienceForm.location_status"
                            class="w-full h-11 text-xs font-semibold rounded-xl border-slate-300 text-slate-800"
                        >
                            <option value="separado">Separado físicamente en el camión</option>
                            <option value="sin_localizar">Pendiente de aclarar / Sin localizar</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Notas *</label>
                        <input
                            v-model="inconvenienceForm.notes"
                            type="text"
                            required
                            placeholder="Ej: Se fisuró en traslado de ruta"
                            class="w-full h-11 text-xs rounded-xl border-slate-300"
                        />
                    </div>

                    <div v-if="Object.keys(inconvenienceForm.errors || {}).length > 0" role="alert" class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 space-y-1">
                        <p v-for="(err, key) in inconvenienceForm.errors" :key="key">{{ err }}</p>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button
                            @click="showInconvenienceModal = false"
                            type="button"
                            class="min-h-[44px] px-4 py-2 rounded-xl text-xs font-medium text-slate-600 hover:bg-slate-100 cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="inconvenienceForm.processing"
                            class="min-h-[44px] px-5 py-2.5 rounded-xl text-xs font-bold bg-amber-600 text-white hover:bg-amber-700 disabled:opacity-50 transition cursor-pointer"
                        >
                            {{ inconvenienceForm.processing ? 'Guardando...' : 'Guardar reporte' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Barra inferior de navegación móvil para Repartidor -->
        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>

