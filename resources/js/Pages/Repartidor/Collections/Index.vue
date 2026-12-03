<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import RepartoToolbar from '@/Components/RepartoToolbar.vue';
import RepartoOrderCard from '@/Components/RepartoOrderCard.vue';
import RepartoActionSheet from '@/Components/RepartoActionSheet.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowUpFromLine,
    Banknote,
    Check,
    ChevronRight,
    ExternalLink,
    HandHelping,
    PackageCheck,
    Phone,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    orders: {
        type: Array,
        default: () => [],
    },
    zoneCounts: {
        type: Object,
        default: () => ({ all: 0, north: 0, south: 0, east: 0, west: 0, none: 0 }),
    },
    activeRoute: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const formError = computed(() => page.props.errors?.collect || page.props.errors?.cancel || page.props.errors?.quantity || null);

// Buscador y filtro de zona
const searchQuery = ref('');
const showZoneFilters = ref(false);
const selectedZone = ref('all');

const zoneTabs = computed(() => {
    const source = (page.props.deliveryZones && page.props.deliveryZones.length > 0)
        ? page.props.deliveryZones
        : [
            { key: 'north', name: 'Norte' },
            { key: 'south', name: 'Sur' },
            { key: 'east', name: 'Este' },
            { key: 'west', name: 'Oeste' },
        ];
    return [
        { key: 'all', label: 'Todas' },
        ...source.map((z) => ({ key: z.key, label: z.name })),
        { key: 'none', label: 'Sin zona' },
    ];
});

const activeZoneLabel = computed(() => {
    const found = zoneTabs.value.find((z) => z.key === selectedZone.value);
    return found ? found.label : 'Todas';
});

const filteredOrders = computed(() => {
    let list = props.orders;
    if (selectedZone.value !== 'all') {
        list = list.filter((o) => o.delivery_zone_key === selectedZone.value);
    }
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter((o) =>
        [
            o.folio,
            o.customer?.nickname,
            o.customer?.name,
            o.address_summary,
            o.address_reference,
            o.zone_label || o.delivery_zone,
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase()
            .includes(q)
    );
});

// Menú de tres puntos (Action Sheet)
const showActionSheet = ref(false);
const actionSheetOrder = ref(null);

const openActionSheet = (order) => {
    actionSheetOrder.value = order;
    showActionSheet.value = true;
};

const closeActionSheet = () => {
    showActionSheet.value = false;
    actionSheetOrder.value = null;
};

// Modal 1: Detalle del Cliente/Pedido
const showDetailModal = ref(false);
const selectedOrder = ref(null);

const openDetailModal = (order) => {
    selectedOrder.value = order;
    showDetailModal.value = true;
};

const closeDetailModal = () => {
    showDetailModal.value = false;
    selectedOrder.value = null;
};

// Modal 2: Confirmar Recogida (Modo Normal o Modo Pago Anticipado)
const showCollectModal = ref(false);
const isAdvancePaymentMode = ref(false);
const orderToCollect = ref(null);
const unitPrice = ref(15);

const collectForm = useForm({
    quantity: 1,
    is_advance_payment: false,
    cash_tendered: 0,
    notes: '',
});

const openCollectModal = (order, advance = false) => {
    orderToCollect.value = order;
    isAdvancePaymentMode.value = advance;
    const initialQty = order.fixed_quantity_pending || 1;
    collectForm.quantity = initialQty;
    collectForm.is_advance_payment = advance;
    collectForm.cash_tendered = initialQty * unitPrice.value;
    collectForm.notes = '';
    collectForm.clearErrors();
    showCollectModal.value = true;
};

const incrementQuantity = () => {
    const max = orderToCollect.value?.fixed_quantity_pending || 99;
    if (collectForm.quantity < max) {
        collectForm.quantity++;
        collectForm.cash_tendered = collectForm.quantity * unitPrice.value;
    }
};

const decrementQuantity = () => {
    if (collectForm.quantity > 1) {
        collectForm.quantity--;
        collectForm.cash_tendered = collectForm.quantity * unitPrice.value;
    }
};

const closeCollectModal = () => {
    showCollectModal.value = false;
    orderToCollect.value = null;
};

const submitCollection = () => {
    if (!orderToCollect.value || collectForm.processing) return;

    collectForm.post(route('repartidor.orders.collect-fixed', orderToCollect.value.id), {
        preserveScroll: true,
        onSuccess: () => closeCollectModal(),
    });
};

// Modal 3: Cancelar Pedido
const showCancelModal = ref(false);
const orderToCancel = ref(null);
const cancelForm = useForm({
    reason: '',
});

const openCancelModal = (order) => {
    orderToCancel.value = order;
    cancelForm.reason = '';
    cancelForm.clearErrors();
    showCancelModal.value = true;
};

const closeCancelModal = () => {
    showCancelModal.value = false;
    orderToCancel.value = null;
};

const submitCancelOrder = () => {
    if (!orderToCancel.value || cancelForm.processing) return;

    cancelForm.post(route('repartidor.orders.cancel', orderToCancel.value.id), {
        preserveScroll: true,
        onSuccess: () => closeCancelModal(),
    });
};
</script>

<template>
    <Head title="Por recoger" />

    <AuthenticatedLayout wide>
        <template #header>
            <AdminPageHeader
                title="Por Recoger"
                subtitle="Botellones fijos vacíos en domicilio de clientes listos para recolección física y traslado a Planta."
                icon="fa-solid fa-hand-holding-hand"
                accent="blue"
                :badge-text="`${filteredOrders.length} pedido(s)`"
                :breadcrumbs="[
                    { label: 'Reparto', href: route('repartidor.reparto') },
                    { label: 'Fijos 20 L' },
                    { label: 'Por recoger' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('repartidor.ready-to-load.index')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-white hover:bg-[#F5F4F8] text-[#211B35] border border-[#E7E4ED] transition shadow-sm"
                    >
                        <i class="fa-solid fa-dolly text-xs text-[#0071BA]"></i>
                        <span>Listos para cargar →</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8 py-3.5 sm:py-5 space-y-3 pb-24 md:pb-12">

            <div
                v-if="formError"
                class="p-3.5 rounded-2xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs sm:text-sm flex items-start gap-2.5"
            >
                <i class="fa-solid fa-triangle-exclamation text-base mt-0.5 shrink-0"></i>
                <div class="flex-1 font-semibold leading-relaxed">{{ formError }}</div>
            </div>

            <!-- Barra unificada: navegación Reparto con colores distintos + buscador + filtro por zona -->
            <RepartoToolbar
                v-model:search-query="searchQuery"
                v-model:show-zones="showZoneFilters"
                :active-zone="selectedZone"
                :active-zone-label="activeZoneLabel"
                :zone-tabs="zoneTabs"
                :zone-counts="zoneCounts"
                @select-zone="selectedZone = $event"
            >
                <template #tabs>
                    <div class="grid grid-cols-3 gap-1.5 bg-[#F1F6FA] p-1 rounded-xl border border-[#DCE6F0]">
                        <!-- Por recoger (activo): Turquesa / Esmeralda -->
                        <Link
                            :href="route('repartidor.collections.index')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 bg-[#0D9488] text-white shadow-[0_2px_8px_rgba(13,148,136,0.28)]"
                        >
                            <div class="inline-flex items-center gap-1">
                                <HandHelping class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span class="sm:hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums leading-none bg-white/25 text-white">
                                    {{ orders.length }}
                                </span>
                            </div>
                            <span class="truncate max-w-full leading-tight">Por recoger</span>
                            <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums shrink-0 leading-none bg-white/25 text-white">
                                {{ orders.length }}
                            </span>
                        </Link>

                        <Link
                            :href="route('repartidor.ready-to-load.index')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 text-[#334155] hover:bg-[#EEF0FE] hover:text-[#4F46E5]"
                        >
                            <ArrowUpFromLine class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span class="truncate max-w-full leading-tight">Por subir</span>
                        </Link>

                        <Link
                            :href="route('repartidor.deliveries.index')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 text-[#334155] hover:bg-[#EAF4FB] hover:text-[#0071BA]"
                        >
                            <PackageCheck class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span class="truncate max-w-full leading-tight">Por entregar</span>
                        </Link>
                    </div>
                </template>
            </RepartoToolbar>

            <!-- Lista de tarjetas compactas -->
            <div
                v-if="filteredOrders.length === 0"
                class="bg-white rounded-2xl border border-[#DCE6F0] shadow-[0_1px_3px_rgba(15,36,66,0.05)] p-8 sm:p-10 text-center space-y-2"
            >
                <div class="w-11 h-11 rounded-2xl bg-[#E6F7F5] text-[#0D9488] border border-[#CCFBF1] mx-auto flex items-center justify-center">
                    <HandHelping class="w-5 h-5" aria-hidden="true" />
                </div>
                <p class="text-sm font-extrabold text-[#0F2442]">
                    {{ searchQuery ? `No hay coincidencias para "${searchQuery}"` : 'No hay fijos pendientes por recoger en esta zona' }}
                </p>
                <p class="text-xs text-[#64748B]">
                    {{ searchQuery ? 'Limpia el filtro de búsqueda para ver todas las paradas.' : 'Los nuevos pedidos de botellones fijos aparecerán aquí automáticamente.' }}
                </p>
            </div>

            <div v-else class="space-y-2.5">
                <RepartoOrderCard
                    v-for="order in filteredOrders"
                    :key="order.id"
                    :customer-name="order.customer.nickname || order.customer.name || 'Cliente sin nombre'"
                    :quantity-label="`${order.fixed_quantity_pending} ${order.fixed_quantity_pending === 1 ? 'fijo' : 'fijos'}`"
                    :address="order.address_summary || 'Sin ubicación registrada'"
                    :zone="order.zone_label || order.delivery_zone || 'Sin zona'"
                    :reference="order.address_reference || ''"
                    :maps-url="order.maps_url || null"
                    :maps-is-exact="Boolean(order.maps_is_exact)"
                    :has-real-street="Boolean(order.has_real_street)"
                    :action-label="`Recoger (${order.fixed_quantity_pending})`"
                    :action-icon="Check"
                    @action="openCollectModal(order, false)"
                    @menu="openActionSheet(order)"
                />
            </div>

        </div>

        <!-- MENÚ DE TRES PUNTOS -->
        <RepartoActionSheet
            :show="showActionSheet && Boolean(actionSheetOrder)"
            :folio="actionSheetOrder?.folio || ''"
            :customer-name="actionSheetOrder?.customer?.nickname || actionSheetOrder?.customer?.name || 'Cliente'"
            :zone="actionSheetOrder?.zone_label || actionSheetOrder?.delivery_zone || ''"
            :address="actionSheetOrder?.address_summary || 'Sin ubicación registrada'"
            :reference="actionSheetOrder?.address_reference || ''"
            :phone="actionSheetOrder?.customer?.phone || ''"
            :maps-url="actionSheetOrder?.maps_url || null"
            :maps-is-exact="Boolean(actionSheetOrder?.maps_is_exact)"
            :has-real-street="Boolean(actionSheetOrder?.has_real_street)"
            :show-incident="false"
            :show-cancel="true"
            @close="closeActionSheet"
            @view-details="() => { const ord = actionSheetOrder; closeActionSheet(); openDetailModal(ord); }"
            @cancel-order="() => { const ord = actionSheetOrder; closeActionSheet(); openCancelModal(ord); }"
        >
            <template #extra-actions>
                <button
                    v-if="actionSheetOrder"
                    type="button"
                    @click="() => { const ord = actionSheetOrder; closeActionSheet(); openCollectModal(ord, true); }"
                    class="w-full p-2.5 rounded-xl bg-[#FFFBEB] hover:bg-[#FEF3C7] border border-[#FDE68A] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <Banknote class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-extrabold text-[#92400E]">Recoger con pago anticipado</span>
                            <span class="block text-[11px] text-[#B45309] truncate">Registrar recogida y cobro inmediato</span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-amber-500 shrink-0" aria-hidden="true" />
                </button>
            </template>
        </RepartoActionSheet>

        <!-- MODAL 1: DETALLE DEL PEDIDO Y CLIENTE -->
        <div
            v-if="showDetailModal && selectedOrder"
            @click.self="closeDetailModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#0071BA] uppercase tracking-wider block">Detalle de recogida</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ selectedOrder.customer.nickname || selectedOrder.customer.name }}
                        </h3>
                        <p v-if="selectedOrder.customer.nickname && selectedOrder.customer.name" class="text-xs text-[#64748B]">
                            {{ selectedOrder.customer.name }}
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

                <div class="space-y-3 text-xs text-[#334155]">
                    <div class="p-3 bg-[#F8FAFC] rounded-xl border border-[#E6EEF5] flex items-center justify-between">
                        <span class="text-[#64748B] font-semibold">Folio</span>
                        <span class="font-mono font-bold text-[#0F2442]">{{ selectedOrder.folio }}</span>
                    </div>

                    <div class="p-3 bg-[#F8FAFC] rounded-xl border border-[#E6EEF5] space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[#64748B] font-semibold block">Domicilio completo</span>
                                <p class="text-xs font-bold text-[#0F2442] leading-relaxed">{{ selectedOrder.address_summary }}</p>
                                <p v-if="selectedOrder.address_reference" class="text-[11px] text-[#475569] italic mt-0.5">Ref: {{ selectedOrder.address_reference }}</p>
                            </div>
                            <span
                                v-if="selectedOrder.delivery_zone && selectedOrder.delivery_zone !== 'Sin zona'"
                                class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white border border-[#DCE6F0] text-[#0071BA] shrink-0"
                            >
                                {{ selectedOrder.delivery_zone }}
                            </span>
                        </div>

                        <a
                            v-if="selectedOrder.maps_url"
                            :href="selectedOrder.maps_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full py-2 px-3 rounded-xl font-bold inline-flex items-center justify-center gap-1.5 text-xs transition"
                            :class="selectedOrder.maps_is_exact
                                ? 'bg-[#0071BA] hover:bg-[#005B96] text-white shadow-sm'
                                : 'bg-white border border-[#C8E3F6] text-[#0071BA] hover:bg-[#EAF4FB]'"
                        >
                            <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ selectedOrder.maps_is_exact ? 'Abrir pin GPS en Google Maps' : 'Buscar dirección en Google Maps' }}</span>
                        </a>
                    </div>

                    <div v-if="selectedOrder.customer.phone" class="p-3 bg-[#EAF4FB]/70 rounded-xl border border-[#C8E3F6] flex items-center justify-between">
                        <div>
                            <span class="text-[#64748B] font-semibold block">Teléfono</span>
                            <span class="font-mono font-bold text-[#0F2442]">{{ selectedOrder.customer.phone }}</span>
                        </div>
                        <a
                            :href="`tel:${selectedOrder.customer.phone}`"
                            class="h-9 px-3 rounded-xl bg-[#0071BA] hover:bg-[#005B96] text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm"
                        >
                            <Phone class="w-3.5 h-3.5" />
                            <span>Llamar</span>
                        </a>
                    </div>
                </div>

                <div class="pt-2 border-t border-[#E6EEF5] flex justify-end">
                    <button
                        @click="closeDetailModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-bold min-h-[40px] cursor-pointer"
                    >
                        Cerrar
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL 2: CONFIRMAR RECOGIDA / PAGO ANTICIPADO -->
        <div
            v-if="showCollectModal && orderToCollect"
            @click.self="closeCollectModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider block" :class="isAdvancePaymentMode ? 'text-[#9A6008]' : 'text-[#0D9488]'">
                            {{ isAdvancePaymentMode ? 'Recogida con pago anticipado' : 'Confirmar recogida de fijos' }}
                        </span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ orderToCollect.customer.nickname || orderToCollect.customer.name }}
                        </h3>
                        <p class="text-xs text-[#64748B]">Folio: {{ orderToCollect.folio }} · Botellón 20 L</p>
                    </div>
                    <button
                        @click="closeCollectModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="p-4 bg-[#F8FAFC] rounded-xl border border-[#E6EEF5] text-center space-y-2">
                        <span class="text-xs font-semibold text-[#64748B] block">Botellones vacíos recibidos físicamente</span>
                        <div class="flex items-center justify-center gap-4">
                            <button
                                @click="decrementQuantity"
                                :disabled="collectForm.quantity <= 1"
                                type="button"
                                class="h-11 w-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                            >-</button>
                            <span class="text-3xl font-black text-[#0F2442] tabular-nums w-12 text-center">
                                {{ collectForm.quantity }}
                            </span>
                            <button
                                @click="incrementQuantity"
                                :disabled="collectForm.quantity >= orderToCollect.fixed_quantity_pending"
                                type="button"
                                class="h-11 w-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                            >+</button>
                        </div>
                        <p v-if="collectForm.quantity < orderToCollect.fixed_quantity_pending" class="text-[11px] text-[#9A6008] font-bold bg-[#FEF6E6] p-1.5 rounded-lg border border-[#F5DDA8]">
                            Se registrará {{ collectForm.quantity }} y quedarán {{ orderToCollect.fixed_quantity_pending - collectForm.quantity }} unidad(es) pendientes.
                        </p>
                    </div>

                    <div v-if="isAdvancePaymentMode" class="p-4 bg-[#FEF6E6] rounded-xl border border-[#F5DDA8] space-y-2">
                        <div class="flex items-center justify-between text-xs text-[#92400E]">
                            <span>Precio unitario a domicilio:</span>
                            <span class="font-bold">${{ unitPrice }} MXN</span>
                        </div>
                        <div class="flex items-center justify-between text-sm font-extrabold text-[#92400E] border-t border-[#F5DDA8] pt-2">
                            <span>Total a cobrar por anticipado:</span>
                            <span class="text-xl font-mono">${{ collectForm.quantity * unitPrice }} MXN</span>
                        </div>
                        <p class="text-[11px] text-[#B45309] leading-tight">
                            * El cobro en efectivo se vinculará únicamente a las unidades recibidas. No marcará el pedido como entregado.
                        </p>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[11px] font-bold text-[#334155] block">Notas de recolección (opcional):</label>
                        <input
                            v-model="collectForm.notes"
                            type="text"
                            placeholder="Ej. Envase rotulado en buen estado..."
                            class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-[#0071BA] focus:ring-[#0071BA]"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        @click="closeCollectModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Volver
                    </button>
                    <button
                        @click="submitCollection"
                        :disabled="collectForm.processing"
                        type="button"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-white transition shadow-sm min-h-[40px] inline-flex items-center gap-1.5 cursor-pointer"
                        :class="isAdvancePaymentMode ? 'bg-amber-600 hover:bg-amber-700' : 'bg-[#26845B] hover:bg-[#1E6C4A]'"
                    >
                        <Check class="w-4 h-4" />
                        <span>{{ collectForm.processing ? 'Guardando...' : (isAdvancePaymentMode ? 'Guardar recogida y cobro' : `Confirmar (${collectForm.quantity})`) }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL 3: CANCELAR PEDIDO -->
        <div
            v-if="showCancelModal && orderToCancel"
            @click.self="closeCancelModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#F6C8D2] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#E82147] uppercase tracking-wider block">Cancelar pedido</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">¿Seguro que quieres cancelar?</h3>
                        <p class="text-xs text-[#64748B]">Folio: {{ orderToCancel.folio }} · {{ orderToCancel.customer.nickname || orderToCancel.customer.name }}</p>
                    </div>
                    <button
                        @click="closeCancelModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-2">
                    <label class="text-xs font-bold text-[#0F2442] block">
                        Motivo obligatorio de cancelación:
                    </label>
                    <textarea
                        v-model="cancelForm.reason"
                        rows="3"
                        placeholder="Ej. El cliente indicó que no requiere el servicio el día de hoy..."
                        class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-rose-500 focus:ring-rose-500"
                    ></textarea>
                    <p class="text-[11px] text-[#64748B]">
                        * Si ya se recolectaron envases fijos, su custodia física y devolución se mantendrán registradas.
                    </p>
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
                        :disabled="cancelForm.processing || cancelForm.reason.trim().length < 5"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition disabled:opacity-40 min-h-[40px] cursor-pointer"
                    >
                        {{ cancelForm.processing ? 'Cancelando...' : 'Confirmar cancelación' }}
                    </button>
                </div>
            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>
