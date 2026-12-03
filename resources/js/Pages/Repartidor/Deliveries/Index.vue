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
    CheckCircle2,
    ExternalLink,
    HandHelping,
    PackageCheck,
    Phone,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    deliveries: {
        type: Array,
        default: () => [],
    },
    zoneCounts: {
        type: Object,
        default: () => ({ all: 0, north: 0, south: 0, east: 0, west: 0, none: 0 }),
    },
    totalOrders: {
        type: Number,
        default: 0,
    },
    totalBottles: {
        type: Number,
        default: 0,
    },
});

const page = usePage();
const formError = computed(() => page.props.errors?.deliver || null);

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

const filteredDeliveries = computed(() => {
    let list = props.deliveries;
    if (selectedZone.value !== 'all') {
        list = list.filter((d) => d.delivery_zone_key === selectedZone.value);
    }
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter((d) =>
        [
            d.folio,
            d.customer?.nickname,
            d.customer?.name,
            d.address_summary,
            d.address_reference,
            d.zone_label || d.delivery_zone,
        ]
            .filter(Boolean)
            .join(' ')
            .toLowerCase()
            .includes(q)
    );
});

// Menú de tres puntos + detalle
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

// Modal: Confirmar Entrega
const showDeliveryModal = ref(false);
const itemToDeliver = ref(null);

const deliveryForm = useForm({
    quantity_delivered: 1,
    payment_action: 'already_paid', // 'already_paid', 'full_cash', 'partial_cash', 'defer'
    cash_tendered: 0,
    units_paid_cash: 0,
    notes: '',
});

const openDeliveryModal = (item) => {
    itemToDeliver.value = item;
    const initialQty = item.fixed_in_truck || item.quantity_to_deliver || 1;
    deliveryForm.quantity_delivered = initialQty;

    // Determinar si está pagado por adelantado
    const advanceCovered = item.advance_paid_bottles || 0;
    if (advanceCovered >= initialQty) {
        deliveryForm.payment_action = 'already_paid';
        deliveryForm.units_paid_cash = 0;
        deliveryForm.cash_tendered = 0;
    } else {
        deliveryForm.payment_action = 'full_cash';
        const unpaid = initialQty - advanceCovered;
        deliveryForm.units_paid_cash = unpaid;
        deliveryForm.cash_tendered = unpaid * (item.unit_price || 15);
    }

    deliveryForm.notes = '';
    deliveryForm.clearErrors();
    showDeliveryModal.value = true;
};

const closeDeliveryModal = () => {
    showDeliveryModal.value = false;
    itemToDeliver.value = null;
};

// Cálculos dinámicos dentro del modal de entrega
const maxAvailableInTruck = computed(() => itemToDeliver.value?.fixed_in_truck || 1);
const unitPrice = computed(() => itemToDeliver.value?.unit_price || 15);

// Cuántas de las unidades seleccionadas a entregar ya estaban cubiertas por anticipado
const coveredByAdvance = computed(() => {
    if (!itemToDeliver.value) return 0;
    return Math.min(deliveryForm.quantity_delivered, itemToDeliver.value.advance_paid_bottles || 0);
});

// Cuántas unidades seleccionadas quedan pendientes de pago en esta entrega
const unpaidUnitsToDeliver = computed(() => {
    return Math.max(0, deliveryForm.quantity_delivered - coveredByAdvance.value);
});

// Importe pendiente total por las unidades no pagadas por anticipado
const pendingAmountTotal = computed(() => {
    return unpaidUnitsToDeliver.value * unitPrice.value;
});

// Si se cambia la cantidad a entregar
const onQuantityDeliveredChange = (delta) => {
    const newQty = deliveryForm.quantity_delivered + delta;
    if (newQty >= 1 && newQty <= maxAvailableInTruck.value) {
        deliveryForm.quantity_delivered = newQty;
        // Reajustar pago
        if (unpaidUnitsToDeliver.value === 0) {
            deliveryForm.payment_action = 'already_paid';
            deliveryForm.units_paid_cash = 0;
            deliveryForm.cash_tendered = 0;
        } else {
            if (deliveryForm.payment_action === 'already_paid') {
                deliveryForm.payment_action = 'full_cash';
            }
            if (deliveryForm.payment_action === 'full_cash') {
                deliveryForm.units_paid_cash = unpaidUnitsToDeliver.value;
                deliveryForm.cash_tendered = pendingAmountTotal.value;
            }
        }
    }
};

const selectPaymentAction = (action) => {
    deliveryForm.payment_action = action;
    if (action === 'full_cash') {
        deliveryForm.units_paid_cash = unpaidUnitsToDeliver.value;
        deliveryForm.cash_tendered = pendingAmountTotal.value;
    } else if (action === 'partial_cash') {
        deliveryForm.units_paid_cash = Math.max(1, unpaidUnitsToDeliver.value - 1);
        deliveryForm.cash_tendered = deliveryForm.units_paid_cash * unitPrice.value;
    } else if (action === 'defer') {
        deliveryForm.units_paid_cash = 0;
        deliveryForm.cash_tendered = 0;
    }
};

const incrementPartialPaid = () => {
    if (deliveryForm.units_paid_cash < unpaidUnitsToDeliver.value) {
        deliveryForm.units_paid_cash++;
        deliveryForm.cash_tendered = deliveryForm.units_paid_cash * unitPrice.value;
    }
};

const decrementPartialPaid = () => {
    if (deliveryForm.units_paid_cash > 1) {
        deliveryForm.units_paid_cash--;
        deliveryForm.cash_tendered = deliveryForm.units_paid_cash * unitPrice.value;
    }
};

const deferredUnits = computed(() => {
    if (deliveryForm.payment_action === 'defer') return unpaidUnitsToDeliver.value;
    if (deliveryForm.payment_action === 'partial_cash') {
        return Math.max(0, unpaidUnitsToDeliver.value - deliveryForm.units_paid_cash);
    }
    return 0;
});

const submitDelivery = () => {
    if (!itemToDeliver.value || deliveryForm.processing) return;

    deliveryForm.post(route('repartidor.orders.deliver-fixed', itemToDeliver.value.order_id || itemToDeliver.value.id), {
        preserveScroll: true,
        onSuccess: () => closeDeliveryModal(),
    });
};
</script>

<template>
    <Head title="Por entregar" />

    <AuthenticatedLayout wide>
        <template #header>
            <AdminPageHeader
                title="Por Entregar"
                subtitle="Devolución de botellones fijos llenados a sus propietarios con liquidación o registro de cobro."
                icon="fa-solid fa-dolly"
                accent="green"
                :badge-text="`${filteredDeliveries.length} pedido(s)`"
                :breadcrumbs="[
                    { label: 'Reparto', href: route('repartidor.reparto') },
                    { label: 'Entregas de fijos' },
                ]"
            />
        </template>

        <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8 py-3.5 sm:py-5 space-y-3 pb-24 md:pb-12">

            <div
                v-if="formError"
                class="p-3.5 rounded-2xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs sm:text-sm flex items-start gap-2.5"
            >
                <i class="fa-solid fa-triangle-exclamation text-base mt-0.5 shrink-0"></i>
                <div class="flex-1 font-semibold leading-relaxed">{{ formError }}</div>
            </div>

            <!-- Barra unificada: navegación Reparto con colores distintos + buscador + zona -->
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
                        <Link
                            :href="route('repartidor.collections.index')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 text-[#334155] hover:bg-[#E6F7F5] hover:text-[#0F766E]"
                        >
                            <HandHelping class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span class="truncate max-w-full leading-tight">Por recoger</span>
                        </Link>

                        <Link
                            :href="route('repartidor.ready-to-load.index')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 text-[#334155] hover:bg-[#EEF0FE] hover:text-[#4F46E5]"
                        >
                            <ArrowUpFromLine class="w-4 h-4 shrink-0" aria-hidden="true" />
                            <span class="truncate max-w-full leading-tight">Por subir</span>
                        </Link>

                        <!-- Por entregar (activo): Azul Puritronic -->
                        <Link
                            :href="route('repartidor.deliveries.index')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 bg-[#0071BA] text-white shadow-[0_2px_8px_rgba(0,113,186,0.28)]"
                        >
                            <div class="inline-flex items-center gap-1">
                                <PackageCheck class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span class="sm:hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums leading-none bg-white/25 text-white">
                                    {{ deliveries.length }}
                                </span>
                            </div>
                            <span class="truncate max-w-full leading-tight">Por entregar</span>
                            <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums shrink-0 leading-none bg-white/25 text-white">
                                {{ deliveries.length }}
                            </span>
                        </Link>
                    </div>
                </template>
            </RepartoToolbar>

            <!-- Lista de tarjetas compactas -->
            <div
                v-if="filteredDeliveries.length === 0"
                class="bg-white rounded-2xl border border-[#DCE6F0] shadow-[0_1px_3px_rgba(15,36,66,0.05)] p-8 sm:p-10 text-center space-y-2"
            >
                <div class="w-11 h-11 rounded-2xl bg-[#EAF4FB] text-[#0071BA] border border-[#C8E3F6] mx-auto flex items-center justify-center">
                    <PackageCheck class="w-5 h-5" aria-hidden="true" />
                </div>
                <p class="text-sm font-extrabold text-[#0F2442]">
                    {{ searchQuery ? `No hay coincidencias para "${searchQuery}"` : 'No hay entregas pendientes en esta zona' }}
                </p>
                <p class="text-xs text-[#64748B]">
                    {{ searchQuery ? 'Limpia el filtro de búsqueda para ver todos los pedidos.' : 'Todos los fijos cargados en el camión han sido devueltos a sus clientes.' }}
                </p>
            </div>

            <div v-else class="space-y-2.5">
                <RepartoOrderCard
                    v-for="item in filteredDeliveries"
                    :key="item.id"
                    :customer-name="item.customer.nickname || item.customer.name || 'Cliente'"
                    :quantity-label="`${item.fixed_in_truck || item.quantity_to_deliver} ${(item.fixed_in_truck || item.quantity_to_deliver) === 1 ? 'fijo' : 'fijos'}`"
                    :show-payment-state="true"
                    :amount-due="Number(item.unpaid_amount || 0)"
                    :is-advance-paid="Boolean(item.is_advance_paid)"
                    :address="item.address_summary || 'Sin ubicación registrada'"
                    :zone="item.zone_label || item.delivery_zone || 'Sin zona'"
                    :reference="item.address_reference || ''"
                    :maps-url="item.maps_url || null"
                    :maps-is-exact="Boolean(item.maps_is_exact)"
                    :has-real-street="Boolean(item.has_real_street)"
                    action-label="Entregar"
                    :action-icon="CheckCircle2"
                    @action="openDeliveryModal(item)"
                    @menu="openActionSheet(item)"
                />
            </div>

        </div>

        <!-- MENÚ DE TRES PUNTOS -->
        <RepartoActionSheet
            :show="showActionSheet && Boolean(actionSheetItem)"
            :folio="actionSheetItem?.folio || ''"
            :customer-name="actionSheetItem?.customer?.nickname || actionSheetItem?.customer?.name || 'Cliente'"
            :zone="actionSheetItem?.zone_label || actionSheetItem?.delivery_zone || ''"
            :address="actionSheetItem?.address_summary || 'Sin ubicación registrada'"
            :reference="actionSheetItem?.address_reference || ''"
            :phone="actionSheetItem?.customer?.phone || ''"
            :maps-url="actionSheetItem?.maps_url || null"
            :maps-is-exact="Boolean(actionSheetItem?.maps_is_exact)"
            :has-real-street="Boolean(actionSheetItem?.has_real_street)"
            :show-incident="false"
            :show-cancel="false"
            @close="closeActionSheet"
            @view-details="() => { const it = actionSheetItem; closeActionSheet(); openDetailModal(it); }"
        />

        <!-- MODAL DE DETALLE -->
        <div
            v-if="showDetailModal && selectedDetailItem"
            @click.self="closeDetailModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#0071BA] uppercase tracking-wider block">Detalle de entrega</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ selectedDetailItem.customer.nickname || selectedDetailItem.customer.name }}
                        </h3>
                        <p v-if="selectedDetailItem.customer.nickname && selectedDetailItem.customer.name" class="text-xs text-[#64748B]">
                            {{ selectedDetailItem.customer.name }}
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
                        <span class="font-mono font-bold text-[#0F2442]">{{ selectedDetailItem.folio }}</span>
                    </div>

                    <div class="p-3 bg-[#F8FAFC] rounded-xl border border-[#E6EEF5] space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-[#64748B] font-semibold block">Domicilio completo</span>
                                <p class="text-xs font-bold text-[#0F2442] leading-relaxed">{{ selectedDetailItem.address_summary }}</p>
                                <p v-if="selectedDetailItem.address_reference" class="text-[11px] text-[#475569] italic mt-0.5">Ref: {{ selectedDetailItem.address_reference }}</p>
                            </div>
                            <span
                                v-if="(selectedDetailItem.zone_label || selectedDetailItem.delivery_zone) && (selectedDetailItem.zone_label || selectedDetailItem.delivery_zone) !== 'Sin zona'"
                                class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white border border-[#DCE6F0] text-[#0071BA] shrink-0"
                            >
                                {{ selectedDetailItem.zone_label || selectedDetailItem.delivery_zone }}
                            </span>
                        </div>

                        <a
                            v-if="selectedDetailItem.maps_url"
                            :href="selectedDetailItem.maps_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="w-full py-2 px-3 rounded-xl font-bold inline-flex items-center justify-center gap-1.5 text-xs transition"
                            :class="selectedDetailItem.maps_is_exact
                                ? 'bg-[#0071BA] hover:bg-[#005B96] text-white shadow-sm'
                                : 'bg-white border border-[#C8E3F6] text-[#0071BA] hover:bg-[#EAF4FB]'"
                        >
                            <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            <span>{{ selectedDetailItem.maps_is_exact ? 'Abrir pin GPS en Google Maps' : 'Buscar dirección en Google Maps' }}</span>
                        </a>
                    </div>

                    <div v-if="selectedDetailItem.customer.phone" class="p-3 bg-[#EAF4FB]/70 rounded-xl border border-[#C8E3F6] flex items-center justify-between">
                        <div>
                            <span class="text-[#64748B] font-semibold block">Teléfono</span>
                            <span class="font-mono font-bold text-[#0F2442]">{{ selectedDetailItem.customer.phone }}</span>
                        </div>
                        <a
                            :href="`tel:${selectedDetailItem.customer.phone}`"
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

        <!-- MODAL: CONFIRMAR ENTREGA Y ESTADO DEL PAGO -->
        <div
            v-if="showDeliveryModal && itemToDeliver"
            @click.self="closeDeliveryModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#0071BA] uppercase tracking-wider block">Entrega física de fijos 20L</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ itemToDeliver.customer.nickname || itemToDeliver.customer.name }}
                        </h3>
                        <p class="text-xs text-[#64748B]">Folio: {{ itemToDeliver.folio }} · En camión: {{ maxAvailableInTruck }} fijos</p>
                    </div>
                    <button
                        @click="closeDeliveryModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-4 text-xs">
                    <div class="p-3.5 bg-[#F8FAFC] rounded-xl border border-[#E6EEF5] text-center space-y-2">
                        <span class="text-xs font-semibold text-[#64748B] block">Botellones llenos que se entregan físicamente</span>
                        <div class="flex items-center justify-center gap-4">
                            <button
                                @click="onQuantityDeliveredChange(-1)"
                                :disabled="deliveryForm.quantity_delivered <= 1"
                                type="button"
                                class="h-11 w-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                            >-</button>
                            <span class="text-3xl font-black text-[#0F2442] font-mono w-14 text-center">
                                {{ deliveryForm.quantity_delivered }}
                            </span>
                            <button
                                @click="onQuantityDeliveredChange(1)"
                                :disabled="deliveryForm.quantity_delivered >= maxAvailableInTruck"
                                type="button"
                                class="h-11 w-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                            >+</button>
                        </div>
                        <p v-if="deliveryForm.quantity_delivered < maxAvailableInTruck" class="text-[11px] text-[#9A6008] font-bold bg-[#FEF6E6] p-1.5 rounded-lg border border-[#F5DDA8]">
                            Se registrará la entrega de {{ deliveryForm.quantity_delivered }} y el pedido permanecerá abierto mientras queden unidades por devolver.
                        </p>
                    </div>

                    <div
                        v-if="unpaidUnitsToDeliver === 0"
                        class="p-4 bg-[#E8F5EE] rounded-xl border border-[#BFE6D0] space-y-1 text-[#26845B]"
                    >
                        <div class="flex items-center gap-2 font-extrabold text-sm">
                            <CheckCircle2 class="w-4 h-4" />
                            <span>Pagado anticipadamente · Saldo $0</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">
                            Estas {{ deliveryForm.quantity_delivered }} unidades fueron liquidadas en efectivo al momento de la recogida en domicilio. No se requiere cobro adicional.
                        </p>
                    </div>

                    <div v-else class="space-y-3">
                        <div class="p-3 bg-[#EAF4FB] rounded-xl border border-[#BCE0F7] flex items-center justify-between">
                            <div>
                                <span class="text-[11px] text-[#0071BA] font-bold block">Importe pendiente de cobro:</span>
                                <span class="text-xs text-[#475569]">
                                    {{ unpaidUnitsToDeliver }} botellones × ${{ unitPrice }} MXN
                                </span>
                            </div>
                            <span class="text-xl font-black text-[#0071BA] font-mono">${{ pendingAmountTotal }} MXN</span>
                        </div>

                        <div class="space-y-1.5">
                            <label class="font-bold text-[#0F2442] block text-xs">Forma de liquidación:</label>
                            <div class="grid grid-cols-3 gap-1.5 p-1 bg-[#F1F6FA] rounded-xl border border-[#DCE6F0]">
                                <button
                                    type="button"
                                    @click="selectPaymentAction('full_cash')"
                                    class="py-2 px-1 rounded-lg text-xs font-extrabold transition min-h-[44px] flex flex-col items-center justify-center leading-tight cursor-pointer"
                                    :class="deliveryForm.payment_action === 'full_cash' ? 'bg-white text-[#0071BA] shadow-sm' : 'text-[#475569] hover:text-[#0F2442]'"
                                >
                                    <span>Pagó completo</span>
                                    <span class="text-[10px] font-mono text-[#26845B] font-bold">${{ pendingAmountTotal }}</span>
                                </button>

                                <button
                                    type="button"
                                    @click="selectPaymentAction('partial_cash')"
                                    class="py-2 px-1 rounded-lg text-xs font-extrabold transition min-h-[44px] flex flex-col items-center justify-center leading-tight cursor-pointer"
                                    :class="deliveryForm.payment_action === 'partial_cash' ? 'bg-white text-[#0071BA] shadow-sm' : 'text-[#475569] hover:text-[#0F2442]'"
                                >
                                    <span>Pagó parcial</span>
                                    <span class="text-[10px] text-[#9A6008] font-bold">Dividir</span>
                                </button>

                                <button
                                    type="button"
                                    @click="selectPaymentAction('defer')"
                                    class="py-2 px-1 rounded-lg text-xs font-extrabold transition min-h-[44px] flex flex-col items-center justify-center leading-tight cursor-pointer"
                                    :class="deliveryForm.payment_action === 'defer' ? 'bg-white text-[#0071BA] shadow-sm' : 'text-[#475569] hover:text-[#0F2442]'"
                                >
                                    <span>Dejar fiado</span>
                                    <span class="text-[10px] text-rose-700 font-bold">Sin cobro</span>
                                </button>
                            </div>
                        </div>

                        <div v-if="deliveryForm.payment_action === 'partial_cash'" class="p-3 bg-[#FEF6E6] rounded-xl border border-[#F5DDA8] space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-[#92400E]">Botellones pagados en efectivo:</span>
                                <div class="flex items-center gap-2">
                                    <button
                                        @click="decrementPartialPaid"
                                        :disabled="deliveryForm.units_paid_cash <= 1"
                                        type="button"
                                        class="h-8 w-8 rounded-lg bg-white border border-[#F5DDA8] text-[#92400E] flex items-center justify-center disabled:opacity-40 cursor-pointer"
                                    >-</button>
                                    <span class="text-lg font-black font-mono text-[#92400E] w-8 text-center">
                                        {{ deliveryForm.units_paid_cash }}
                                    </span>
                                    <button
                                        @click="incrementPartialPaid"
                                        :disabled="deliveryForm.units_paid_cash >= unpaidUnitsToDeliver"
                                        type="button"
                                        class="h-8 w-8 rounded-lg bg-white border border-[#F5DDA8] text-[#92400E] flex items-center justify-center disabled:opacity-40 cursor-pointer"
                                    >+</button>
                                </div>
                            </div>

                            <div class="flex items-center justify-between pt-1 border-t border-[#F5DDA8] text-xs">
                                <span class="text-[#92400E] font-semibold">Efectivo a recibir:</span>
                                <span class="font-black text-[#26845B] font-mono text-sm">${{ deliveryForm.cash_tendered }} MXN</span>
                            </div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-[#92400E] font-semibold">Unidades que quedan fiadas:</span>
                                <span class="font-black text-rose-700 font-mono text-sm">{{ deferredUnits }} botellones (${{ deferredUnits * unitPrice }} MXN)</span>
                            </div>
                        </div>

                        <div v-if="deferredUnits > 0" class="p-2.5 bg-[#F8FAFC] rounded-xl border border-[#E6EEF5] text-[11px] text-[#475569]">
                            <i class="fa-solid fa-circle-info text-[#0071BA] mr-1"></i>
                            El límite de fiado del cliente se validará al confirmar la entrega.
                        </div>
                    </div>

                    <div>
                        <label class="text-[11px] font-bold text-[#334155] block mb-1">Notas de entrega (opcional):</label>
                        <input
                            v-model="deliveryForm.notes"
                            type="text"
                            placeholder="Ej. Recibió encargado en puerta..."
                            class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-[#0071BA] focus:ring-[#0071BA]"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        @click="closeDeliveryModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Volver
                    </button>
                    <button
                        @click="submitDelivery"
                        :disabled="deliveryForm.processing"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#0071BA] hover:bg-[#005B96] text-white text-xs font-bold min-h-[40px] shadow-sm transition cursor-pointer"
                    >
                        {{ deliveryForm.processing ? 'Guardando...' : (unpaidUnitsToDeliver === 0 ? 'Finalizar entrega' : 'Confirmar entrega y cobro') }}
                    </button>
                </div>
            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>
