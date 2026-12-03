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
    CheckCheck,
    ExternalLink,
    HandHelping,
    PackageCheck,
    Phone,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    readyItems: {
        type: Array,
        default: () => [],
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
const formError = computed(() => page.props.errors?.load || null);

// Buscador y zonas
const searchQuery = ref('');
const showZoneFilters = ref(false);
const selectedZone = ref('all');

const zoneTabs = computed(() => {
    const names = Array.from(new Set(props.readyItems.map((i) => i.zone_label || i.delivery_zone || 'Sin zona')));
    return [
        { key: 'all', label: 'Todas' },
        ...names.map((name) => ({ key: name, label: name })),
    ];
});

const zoneCounts = computed(() => {
    const counts = { all: props.readyItems.length };
    props.readyItems.forEach((item) => {
        const key = item.zone_label || item.delivery_zone || 'Sin zona';
        counts[key] = (counts[key] || 0) + 1;
    });
    return counts;
});

const filteredReadyItems = computed(() => {
    let list = props.readyItems;
    if (selectedZone.value !== 'all') {
        list = list.filter((item) => (item.zone_label || item.delivery_zone || 'Sin zona') === selectedZone.value);
    }
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return list;
    return list.filter((item) =>
        [
            item.order_folio,
            item.customer?.nickname,
            item.customer?.name,
            item.address_summary,
            item.address_reference,
            item.zone_label || item.delivery_zone,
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

// Modal 1: Aceptar Carga Individual (Total o Parcial)
const showLoadModal = ref(false);
const itemToLoad = ref(null);
const loadForm = useForm({
    order_id: null,
    quantity: 1,
    difference_reason: '',
    notes: '',
});

const openLoadModal = (item) => {
    itemToLoad.value = item;
    loadForm.order_id = item.order_id;
    loadForm.quantity = item.ready_quantity;
    loadForm.difference_reason = '';
    loadForm.notes = '';
    loadForm.clearErrors();
    showLoadModal.value = true;
};

const closeLoadModal = () => {
    showLoadModal.value = false;
    itemToLoad.value = null;
};

const incrementLoadQty = () => {
    if (itemToLoad.value && loadForm.quantity < itemToLoad.value.ready_quantity) {
        loadForm.quantity++;
    }
};

const decrementLoadQty = () => {
    if (loadForm.quantity > 1) {
        loadForm.quantity--;
    }
};

const submitSingleLoad = () => {
    if (!itemToLoad.value || loadForm.processing) return;

    loadForm.post(route('repartidor.ready-to-load.accept'), {
        preserveScroll: true,
        onSuccess: () => closeLoadModal(),
    });
};

// Modal 2: Aceptar Todos los Listos
const showAcceptAllModal = ref(false);
const acceptAllForm = useForm({});

const openAcceptAllModal = () => {
    showAcceptAllModal.value = true;
};

const closeAcceptAllModal = () => {
    showAcceptAllModal.value = false;
};

const submitAcceptAll = () => {
    acceptAllForm.post(route('repartidor.ready-to-load.accept-all'), {
        preserveScroll: true,
        onSuccess: () => closeAcceptAllModal(),
    });
};
</script>

<template>
    <Head title="Por cargar" />

    <AuthenticatedLayout wide>
        <template #header>
            <AdminPageHeader
                title="Listos para Cargar"
                subtitle="Botellones fijos preparados en Planta listos para cotejar y subir físicamente al camión de reparto."
                icon="fa-solid fa-truck-ramp-box"
                accent="purple"
                :badge-text="`${totalBottles} botellones`"
                :breadcrumbs="[
                    { label: 'Reparto', href: route('repartidor.reparto') },
                    { label: 'Carga física' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('repartidor.deliveries.index')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-white hover:bg-[#F5F4F8] text-[#211B35] border border-[#E7E4ED] transition shadow-sm"
                    >
                        <i class="fa-solid fa-dolly text-xs text-[#26845B]"></i>
                        <span>Ir a Por entregar →</span>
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

            <!-- Barra unificada: navegación Reparto con colores distintos + buscador + zona -->
            <RepartoToolbar
                v-model:search-query="searchQuery"
                v-model:show-zones="showZoneFilters"
                :active-zone="selectedZone"
                :active-zone-label="selectedZone === 'all' ? 'Todas' : selectedZone"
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

                        <!-- Por subir (activo): Índigo vibrante -->
                        <Link
                            :href="route('repartidor.ready-to-load.index')"
                            class="px-2 sm:px-3 py-1.5 sm:py-2 rounded-lg text-[11px] sm:text-xs font-bold transition min-h-[44px] sm:min-h-[40px] flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-2 bg-[#5B4CE6] text-white shadow-[0_2px_8px_rgba(91,76,230,0.28)]"
                        >
                            <div class="inline-flex items-center gap-1">
                                <ArrowUpFromLine class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span class="sm:hidden px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums leading-none bg-white/25 text-white">
                                    {{ readyItems.length }}
                                </span>
                            </div>
                            <span class="truncate max-w-full leading-tight">Por subir</span>
                            <span class="hidden sm:inline-block px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums shrink-0 leading-none bg-white/25 text-white">
                                {{ readyItems.length }}
                            </span>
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

            <!-- Banner rápido de subida masiva -->
            <div
                v-if="readyItems.length > 0"
                class="p-3 sm:p-4 bg-[#EEF0FE] border border-[#C7D2FE] rounded-2xl flex flex-wrap items-center justify-between gap-3"
            >
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-9 h-9 rounded-xl bg-[#5B4CE6] text-white flex items-center justify-center shrink-0">
                        <ArrowUpFromLine class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-xs sm:text-sm font-extrabold text-[#0F2442]">
                            {{ totalBottles }} botellón(es) fijos listos en Planta ({{ totalOrders }} pedidos)
                        </p>
                        <p class="text-[11px] text-[#475569]">
                            Súbelos todos al camión para iniciar las entregas en ruta.
                        </p>
                    </div>
                </div>

                <button
                    @click="openAcceptAllModal"
                    type="button"
                    class="w-full sm:w-auto px-4 py-2 rounded-xl text-xs font-bold bg-[#26845B] hover:bg-[#1E6C4A] text-white shadow-sm transition inline-flex items-center justify-center gap-1.5 cursor-pointer min-h-[40px] shrink-0"
                >
                    <CheckCheck class="w-4 h-4" aria-hidden="true" />
                    <span>Aceptar todos ({{ totalBottles }} u.)</span>
                </button>
            </div>

            <!-- Lista de tarjetas compactas -->
            <div
                v-if="filteredReadyItems.length === 0"
                class="bg-white rounded-2xl border border-[#DCE6F0] shadow-[0_1px_3px_rgba(15,36,66,0.05)] p-8 sm:p-10 text-center space-y-2"
            >
                <div class="w-11 h-11 rounded-2xl bg-[#EEF0FE] text-[#5B4CE6] border border-[#E0E7FF] mx-auto flex items-center justify-center">
                    <ArrowUpFromLine class="w-5 h-5" aria-hidden="true" />
                </div>
                <p class="text-sm font-extrabold text-[#0F2442]">
                    {{ searchQuery ? `No hay coincidencias para "${searchQuery}"` : 'No hay fijos listos para cargar en este momento' }}
                </p>
                <p class="text-xs text-[#64748B]">
                    {{ searchQuery ? 'Limpia el filtro de búsqueda para ver todos los pedidos.' : 'Cuando Planta termine de llenar tus botellones fijos, aparecerán aquí.' }}
                </p>
            </div>

            <div v-else class="space-y-2.5">
                <RepartoOrderCard
                    v-for="item in filteredReadyItems"
                    :key="item.item_id"
                    :customer-name="item.customer.nickname || item.customer.name || 'Cliente'"
                    :quantity-label="`${item.ready_quantity} ${item.ready_quantity === 1 ? 'fijo' : 'fijos'}`"
                    :address="item.address_summary || 'Sin ubicación registrada'"
                    :zone="item.zone_label || item.delivery_zone || 'Sin zona'"
                    :reference="item.address_reference || ''"
                    :maps-url="item.maps_url || null"
                    :maps-is-exact="Boolean(item.maps_is_exact)"
                    :has-real-street="Boolean(item.has_real_street)"
                    :action-label="`Subir (${item.ready_quantity})`"
                    :action-icon="ArrowUpFromLine"
                    @action="openLoadModal(item)"
                    @menu="openActionSheet(item)"
                />
            </div>

        </div>

        <!-- MENÚ DE TRES PUNTOS -->
        <RepartoActionSheet
            :show="showActionSheet && Boolean(actionSheetItem)"
            :folio="actionSheetItem?.order_folio || ''"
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
                        <span class="text-[11px] font-bold text-[#0071BA] uppercase tracking-wider block">Detalle de carga</span>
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
                        <span class="font-mono font-bold text-[#0F2442]">{{ selectedDetailItem.order_folio }}</span>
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

        <!-- MODAL 1: ACEPTAR CARGA INDIVIDUAL (TOTAL O PARCIAL) -->
        <div
            v-if="showLoadModal && itemToLoad"
            @click.self="closeLoadModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-[#E6EEF5] pb-3">
                    <div>
                        <span class="text-[11px] font-bold text-[#5B4CE6] uppercase tracking-wider block">Carga física al camión</span>
                        <h3 class="text-base font-extrabold text-[#0F2442]">
                            {{ itemToLoad.customer.nickname || itemToLoad.customer.name }}
                        </h3>
                        <p class="text-xs text-[#64748B]">Folio: {{ itemToLoad.order_folio }} · Listos en Planta: {{ itemToLoad.ready_quantity }} fijos</p>
                    </div>
                    <button
                        @click="closeLoadModal"
                        type="button"
                        class="h-9 w-9 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#475569] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="space-y-4">
                    <div class="p-4 bg-[#F8FAFC] rounded-xl border border-[#E6EEF5] text-center space-y-2">
                        <span class="text-xs font-semibold text-[#64748B] block">Cantidad subida físicamente al camión</span>
                        <div class="flex items-center justify-center gap-4">
                            <button
                                @click="decrementLoadQty"
                                :disabled="loadForm.quantity <= 1"
                                type="button"
                                class="h-11 w-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                            >-</button>
                            <span class="text-3xl font-black text-[#0F2442] font-mono w-14 text-center">
                                {{ loadForm.quantity }}
                            </span>
                            <button
                                @click="incrementLoadQty"
                                :disabled="loadForm.quantity >= itemToLoad.ready_quantity"
                                type="button"
                                class="h-11 w-11 rounded-xl bg-white border border-[#DCE6F0] text-[#0F2442] font-bold disabled:opacity-40 cursor-pointer"
                            >+</button>
                        </div>
                        <p v-if="loadForm.quantity < itemToLoad.ready_quantity" class="text-[11px] text-[#9A6008] font-bold bg-[#FEF6E6] p-1.5 rounded-lg border border-[#F5DDA8]">
                            Se cargará {{ loadForm.quantity }} y {{ itemToLoad.ready_quantity - loadForm.quantity }} botellón(es) permanecerán en Planta bajo custodia.
                        </p>
                    </div>

                    <div v-if="loadForm.quantity < itemToLoad.ready_quantity" class="space-y-1">
                        <label class="text-[11px] font-bold text-[#0F2442] block">Motivo de diferencia (opcional):</label>
                        <input
                            v-model="loadForm.difference_reason"
                            type="text"
                            placeholder="Ej. Espacio insuficiente en camión, se lleva en la tarde..."
                            class="w-full text-xs rounded-xl border-[#DCE6F0] focus:border-[#5B4CE6] focus:ring-[#5B4CE6]"
                        />
                    </div>
                </div>

                <p class="text-[11px] text-[#64748B]">
                    * Únicamente las unidades aceptadas pasarán a <strong>Por entregar</strong> asociadas a este cliente.
                </p>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        @click="closeLoadModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Volver
                    </button>
                    <button
                        @click="submitSingleLoad"
                        :disabled="loadForm.processing"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#26845B] hover:bg-[#1E6C4A] text-white text-xs font-bold min-h-[40px] cursor-pointer disabled:opacity-50"
                    >
                        {{ loadForm.processing ? 'Cargando...' : `Confirmar carga de ${loadForm.quantity} fijos` }}
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL 2: ACEPTAR TODOS EN CARGA -->
        <div
            v-if="showAcceptAllModal"
            @click.self="closeAcceptAllModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-[#0F2442]/45 backdrop-blur-[2px] p-4"
        >
            <div class="bg-white rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-[#DCE6F0] space-y-4">
                <div class="flex items-center gap-3 text-[#5B4CE6] border-b border-[#E6EEF5] pb-3">
                    <div class="h-10 w-10 rounded-xl bg-[#EEF0FE] text-[#5B4CE6] flex items-center justify-center shrink-0">
                        <CheckCheck class="w-5 h-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-[#0F2442]">Aceptar toda la carga lista</h3>
                        <p class="text-xs text-[#64748B]">Confirmación masiva de carga al camión</p>
                    </div>
                </div>

                <div class="p-4 bg-[#F8FAFC] rounded-xl border border-[#E6EEF5] space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-[#64748B]">Pedidos listos:</span>
                        <span class="font-extrabold text-[#0F2442] font-mono text-sm">{{ totalOrders }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-[#64748B]">Total de botellones fijos:</span>
                        <span class="font-extrabold text-[#5B4CE6] font-mono text-base">{{ totalBottles }} unidades (20 L)</span>
                    </div>
                </div>

                <p class="text-[11px] text-[#64748B]">
                    * Confirma que todas las unidades han sido cotejadas físicamente y subidas al camión.
                </p>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E6EEF5]">
                    <button
                        @click="closeAcceptAllModal"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#F1F5F9] hover:bg-[#E2E8F0] text-[#0F2442] text-xs font-semibold min-h-[40px] cursor-pointer"
                    >
                        Volver
                    </button>
                    <button
                        @click="submitAcceptAll"
                        :disabled="acceptAllForm.processing || totalOrders === 0"
                        type="button"
                        class="px-4 py-2 rounded-xl bg-[#26845B] hover:bg-[#1E6C4A] text-white text-xs font-bold min-h-[40px] cursor-pointer disabled:opacity-50"
                    >
                        {{ acceptAllForm.processing ? 'Cargando...' : 'Confirmar carga masiva' }}
                    </button>
                </div>
            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>

