<script setup>
import { ref, computed, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CashTenderControl from '@/Components/CashTenderControl.vue';
import LocationCaptureField from '@/Components/LocationCaptureField.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { alertWarning } from '@/utils/swal';
import { buildWhatsappUrl } from '@/utils/whatsapp';
import {
    AlertTriangle,
    ArrowLeft,
    Check,
    ChevronDown,
    ChevronRight,
    MapPin,
    MessageCircle,
    Minus,
    Package,
    Phone,
    Plus,
    RefreshCw,
    Search,
    Truck,
    UserPlus,
    UserRound,
    Wallet,
    X,
    Zap,
} from 'lucide-vue-next';

const props = defineProps({
    activeRoute: {
        type: Object,
        nullable: true,
    },
    truck: {
        type: Object,
        required: true,
    },
    unit_price: {
        type: Number,
        default: 15.00,
    },
    max_pending_payment_bottles: {
        type: Number,
        default: 0,
    },
    initialCustomer: {
        type: Object,
        default: null,
    },
});

const form = useForm({
    customer_id: null,
    nickname: '',
    name: '',
    phone: '',
    delivery_zone: '',
    latitude: null,
    longitude: null,
    google_maps_url: '',
    service_type: '',
    exchange_quantity: 0,
    exchange_empty_received: 0,
    fixed_quantity: 0,
    units_paid_cash: 0,
    cash_tendered: 0,
});

useAutoRefreshOnFocus(['truck', 'unit_price'], {
    shouldSkip: () => form.processing,
});

const page = usePage();
const flashError = computed(() => page.props.errors?.direct || null);

const formatCurrency = (val) => {
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(val || 0));
};

const getInitials = (text) => {
    const clean = String(text || '').trim();
    if (!clean) return 'CL';
    const parts = clean.split(/\s+/).filter(Boolean);
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0] || ''}${parts[1][0] || ''}`.toUpperCase();
};

// -------------------------------------------------------------------------
// 1. CLIENTE: BÚSQUEDA O NUEVO RÁPIDO
// -------------------------------------------------------------------------
const clientMode = ref('search'); // 'search' | 'new'

const searchQuery = ref(props.initialCustomer?.nickname || '');
const searchResults = ref([]);
const hasSearched = ref(false);
const isSearching = ref(false);
const selectedCustomer = ref(props.initialCustomer || null);
const showOptionalFields = ref(false);
const showLocationField = ref(false);

const selectedService = ref(
    props.initialCustomer?.has_account && props.initialCustomer?.bottle_type === 'fixed'
        ? 'fijos'
        : props.initialCustomer?.has_account && props.initialCustomer?.bottle_type === 'exchange'
        ? 'cambios'
        : null
);

const quantity = ref(1);

const isCustomerLocked = computed(() => {
    return clientMode.value === 'search' &&
        selectedCustomer.value &&
        selectedCustomer.value.has_account &&
        (selectedCustomer.value.bottle_type === 'fixed' || selectedCustomer.value.bottle_type === 'exchange');
});

const isCustomerUnassigned = computed(() => {
    return (clientMode.value === 'search' && selectedCustomer.value && !isCustomerLocked.value) || clientMode.value === 'new';
});

const selectService = (service) => {
    selectedService.value = service;
    quantity.value = 1;
};

const maxCustomerLimit = computed(() => {
    if (!isCustomerLocked.value) return Infinity;
    return Math.max(1, Number(selectedCustomer.value?.assigned_bottles_count || 1));
});

const incrementQty = () => {
    if (selectedService.value === 'fijos') {
        if (quantity.value < maxCustomerLimit.value) {
            quantity.value++;
        }
    } else if (selectedService.value === 'cambios') {
        const maxAvailable = Math.min(Number(props.truck?.exchange_full_available || 0), maxCustomerLimit.value);
        if (quantity.value < maxAvailable) {
            quantity.value++;
        }
    }
};

const decrementQty = () => {
    if (quantity.value > 1) {
        quantity.value--;
    }
};

const setQuantityValue = (val) => {
    const num = parseInt(val, 10);
    if (isNaN(num) || num < 1) {
        quantity.value = 1;
        return;
    }
    if (selectedService.value === 'cambios') {
        const maxAvailable = Math.min(Number(props.truck?.exchange_full_available || 0), maxCustomerLimit.value);
        quantity.value = Math.min(num, Math.max(1, maxAvailable));
    } else {
        quantity.value = Math.min(num, maxCustomerLimit.value);
    }
};

let searchTimeout = null;
const onSearchInput = () => {
    clearTimeout(searchTimeout);
    if (!searchQuery.value || searchQuery.value.trim().length < 2) {
        searchResults.value = [];
        hasSearched.value = false;
        return;
    }

    isSearching.value = true;
    searchTimeout = setTimeout(async () => {
        try {
            const res = await fetch(route('repartidor.customers.search', { q: searchQuery.value.trim() }));
            if (res.ok) {
                searchResults.value = await res.json();
                hasSearched.value = true;
            }
        } catch (e) {
            console.error('Error buscando clientes:', e);
        } finally {
            isSearching.value = false;
        }
    }, 280);
};

const clearSearchQuery = () => {
    clearTimeout(searchTimeout);
    searchQuery.value = '';
    searchResults.value = [];
    hasSearched.value = false;
};

const selectCustomer = (cust) => {
    selectedCustomer.value = cust;
    searchQuery.value = cust.nickname;
    searchResults.value = [];
    hasSearched.value = false;
    if (cust.has_account && cust.bottle_type === 'fixed') {
        selectedService.value = 'fijos';
    } else if (cust.has_account && cust.bottle_type === 'exchange') {
        selectedService.value = 'cambios';
    } else {
        selectedService.value = null;
    }
    quantity.value = 1;
};

const clearSelectedCustomer = () => {
    selectedCustomer.value = null;
    searchQuery.value = '';
    searchResults.value = [];
    hasSearched.value = false;
    selectedService.value = null;
    quantity.value = 1;
};

const setClientMode = (mode) => {
    clientMode.value = mode;
    if (mode === 'new') {
        selectedService.value = null;
        quantity.value = 1;
    } else {
        if (selectedCustomer.value && selectedCustomer.value.has_account) {
            if (selectedCustomer.value.bottle_type === 'fixed') {
                selectedService.value = 'fijos';
            } else if (selectedCustomer.value.bottle_type === 'exchange') {
                selectedService.value = 'cambios';
            } else {
                selectedService.value = null;
            }
        } else {
            selectedService.value = null;
        }
        quantity.value = 1;
    }
};

const switchToNewFromSearch = () => {
    const prefill = searchQuery.value.trim();
    setClientMode('new');
    if (prefill && !newCustomer.value.nickname.trim()) {
        newCustomer.value.nickname = prefill;
    }
};

const availableZones = computed(() => {
    const shared = page.props.deliveryZones;
    if (Array.isArray(shared) && shared.length > 0) {
        return shared.map((z) => ({ id: z.key, label: z.name }));
    }
    return [
        { id: 'north', label: 'Norte' },
        { id: 'south', label: 'Sur' },
        { id: 'east', label: 'Este' },
        { id: 'west', label: 'Oeste' },
    ];
});

const newCustomer = ref({
    nickname: '',
    name: '',
    phone: '',
    delivery_zone: '',
    latitude: null,
    longitude: null,
    google_maps_url: '',
});

const hasOptionalDetails = computed(() => {
    return Boolean(
        newCustomer.value.name.trim() ||
        newCustomer.value.phone.trim() ||
        form.errors.name ||
        form.errors.phone
    );
});

const hasLocationCaptured = computed(() => {
    return Boolean(
        (newCustomer.value.latitude !== null && newCustomer.value.longitude !== null) ||
        String(newCustomer.value.google_maps_url || '').trim() ||
        form.errors.latitude ||
        form.errors.longitude ||
        form.errors.google_maps_url
    );
});

const hasActiveOrder = computed(() => {
    return clientMode.value === 'search' && !!selectedCustomer.value?.active_order;
});

const exchangeTotalAmount = computed(() => {
    return Math.round(quantity.value * Number(props.unit_price || 15) * 100) / 100;
});

const exchangeCashTendered = ref(exchangeTotalAmount.value);
const showExchangeCashCalculator = ref(false);

watch(exchangeTotalAmount, (newTotal) => {
    exchangeCashTendered.value = newTotal;
});

watch(
    () => [form.errors.name, form.errors.phone],
    ([nameErr, phoneErr]) => {
        if (nameErr || phoneErr) {
            showOptionalFields.value = true;
        }
    }
);

const isExchangeCashInsufficient = computed(() => {
    return selectedService.value === 'cambios' && Number(exchangeCashTendered.value || 0) < exchangeTotalAmount.value;
});

const formValidationErrors = computed(() => Object.values(form.errors || {}).filter(Boolean));

const canSubmitOrder = computed(() => {
    if (form.processing || hasActiveOrder.value || !selectedService.value) return false;
    if (clientMode.value === 'search' && !selectedCustomer.value) return false;
    if (clientMode.value === 'new' && (!newCustomer.value.nickname.trim() || !newCustomer.value.delivery_zone)) return false;
    if (selectedService.value === 'cambios' && Number(props.truck?.exchange_full_available || 0) <= 0) return false;
    return true;
});

// -------------------------------------------------------------------------
// 2. ENVÍO DEL PEDIDO AL PASO
// -------------------------------------------------------------------------
const submitDirectOrder = () => {
    if (form.processing) return;

    if (!selectedService.value) {
        alertWarning('Por favor elige primero el servicio: Fijos o Cambios.');
        return;
    }

    if (clientMode.value === 'search' && !selectedCustomer.value) {
        alertWarning('Debes buscar y seleccionar un cliente o registrar un Nuevo Cliente Rápido.');
        return;
    }

    if (hasActiveOrder.value) {
        alertWarning('Este cliente ya cuenta con un pedido activo. No se puede registrar otro pedido hasta que concluya el actual.');
        return;
    }

    if (clientMode.value === 'new') {
        if (!newCustomer.value.nickname.trim()) {
            alertWarning('El apodo es obligatorio para registrar un nuevo cliente.');
            return;
        }
        if (!newCustomer.value.delivery_zone) {
            alertWarning('Por favor selecciona la zona de reparto del nuevo cliente.');
            return;
        }
    }

    if (selectedService.value === 'cambios') {
        const fulls = Number(props.truck?.exchange_full_available || 0);
        if (fulls <= 0) {
            alertWarning('No tienes cambios llenos disponibles en tu camión.');
            return;
        }
        if (quantity.value > fulls) {
            alertWarning(`Solo tienes ${fulls} botellones llenos disponibles.`);
            return;
        }
        if (Number(exchangeCashTendered.value || 0) < exchangeTotalAmount.value) {
            showExchangeCashCalculator.value = true;
            alertWarning(`El efectivo recibido (${formatCurrency(exchangeCashTendered.value)}) es insuficiente para cubrir ${formatCurrency(exchangeTotalAmount.value)}.`);
            return;
        }
    }

    if (clientMode.value === 'search') {
        form.customer_id = selectedCustomer.value.id;
        form.nickname = '';
        form.name = null;
        form.phone = null;
        form.delivery_zone = null;
        form.latitude = null;
        form.longitude = null;
        form.google_maps_url = '';
    } else {
        form.customer_id = null;
        form.nickname = newCustomer.value.nickname.trim();
        form.name = newCustomer.value.name ? newCustomer.value.name.trim() : null;
        form.phone = newCustomer.value.phone ? newCustomer.value.phone.trim() : null;
        form.delivery_zone = newCustomer.value.delivery_zone || null;
        form.latitude = newCustomer.value.latitude ?? null;
        form.longitude = newCustomer.value.longitude ?? null;
        form.google_maps_url = newCustomer.value.google_maps_url || '';
    }

    if (selectedService.value === 'fijos') {
        form.service_type = 'fijos';
        form.fixed_quantity = quantity.value;
        form.exchange_quantity = 0;
        form.exchange_empty_received = 0;
        form.units_paid_cash = 0;
        form.cash_tendered = 0;
    } else {
        form.service_type = 'cambios';
        form.fixed_quantity = 0;
        form.exchange_quantity = quantity.value;
        form.exchange_empty_received = quantity.value;
        form.units_paid_cash = quantity.value;
        form.cash_tendered = Number(exchangeCashTendered.value || exchangeTotalAmount.value);
    }

    form.post(route('repartidor.direct-service.store'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Pedido al paso" />

    <AuthenticatedLayout>
        <div class="rep-page bg-[#EBF3FA] min-h-full pb-28 sm:pb-12">
            <!-- Encabezado sólido marino profundo con stock integrado -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0F2942] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(15,41,66,0.45)]">
                <div class="relative z-10 max-w-2xl mx-auto px-4 sm:px-6 pt-4 pb-6 sm:pt-6 sm:pb-7 space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <Link
                            :href="route('repartidor.reparto')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/15 text-white hover:bg-white/25 transition min-h-[36px]"
                        >
                            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Reparto</span>
                        </Link>

                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold tabular-nums"
                            :class="truck.exchange_full_available > 0
                                ? 'bg-[#10B981] text-white'
                                : 'bg-[#D97706] text-white'"
                        >
                            <Truck class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>{{ truck.exchange_full_available }} cambios</span>
                        </span>
                    </div>

                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.05em] text-[#7CC4F8]">
                            Reparto · Venta directa
                        </p>
                        <h1 class="rep-display text-[22px] sm:text-[28px] font-bold tracking-[-0.02em] text-white leading-tight mt-0.5">
                            Pedido al paso
                        </h1>
                    </div>
                </div>
            </header>

            <div class="max-w-2xl mx-auto px-3.5 sm:px-6 pt-4 sm:pt-5 space-y-3.5">

                <!-- Alerta flash de error -->
                <div
                    v-if="flashError"
                    role="alert"
                    class="p-3.5 rounded-[20px] bg-white border border-[#F0BAC7] text-[#C91F47] text-xs font-bold flex items-center gap-2.5 shadow-sm"
                >
                    <AlertTriangle class="w-4 h-4 text-[#C91F47] shrink-0" aria-hidden="true" />
                    <span>{{ flashError }}</span>
                </div>

                <!-- ========================================================================= -->
                <!-- 1. SELECCIÓN DE CLIENTE (BUSCAR O ALTA RÁPIDA)                            -->
                <!-- ========================================================================= -->
                <section class="bg-white rounded-[22px] p-4 sm:p-5 border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-7 h-7 rounded-xl bg-[#0F2942] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums shadow-sm">
                                1
                            </span>
                            <div class="min-w-0">
                                <h2 class="rep-display text-base font-bold text-[#0F2942] leading-tight">Cliente</h2>
                                <p class="text-xs text-[#64748B] leading-snug">Elige uno existente o da de alta al paso</p>
                            </div>
                        </div>

                        <!-- Selector segmented en píldora -->
                        <div class="grid grid-cols-2 sm:inline-flex w-full sm:w-auto p-1 bg-[#E6F1FA] rounded-full border border-[#CBE0F4] gap-1 shrink-0">
                            <button
                                type="button"
                                @click="setClientMode('search')"
                                class="px-3.5 py-2 sm:py-1.5 min-h-[40px] sm:min-h-[36px] text-xs font-bold rounded-full transition-all inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                :class="clientMode === 'search'
                                    ? 'bg-[#0F2942] text-white shadow-sm'
                                    : 'text-[#475569] hover:text-[#0F2942] hover:bg-white/70'"
                            >
                                <Search class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span>Buscar</span>
                            </button>
                            <button
                                type="button"
                                @click="setClientMode('new')"
                                class="px-3.5 py-2 sm:py-1.5 min-h-[40px] sm:min-h-[36px] text-xs font-bold rounded-full transition-all inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                :class="clientMode === 'new'
                                    ? 'bg-[#2B95E0] text-white shadow-sm'
                                    : 'text-[#475569] hover:text-[#0F2942] hover:bg-white/70'"
                            >
                                <UserPlus class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span>Nuevo rápido</span>
                            </button>
                        </div>
                    </div>

                    <!-- MODO A: BUSCADOR -->
                    <div v-if="clientMode === 'search'" class="space-y-3 pt-2 border-t border-[#EBF3FA]">
                        <div v-if="!selectedCustomer" class="space-y-2.5">
                            <div class="flex items-center gap-2.5 h-12 px-2.5 rounded-2xl bg-[#EBF4FC] border border-[#C5DCF0] focus-within:bg-white focus-within:border-[#2B95E0] focus-within:ring-2 focus-within:ring-[#2B95E0]/20 transition">
                                <span class="w-8 h-8 rounded-xl bg-white text-[#2B95E0] shadow-sm flex items-center justify-center shrink-0">
                                    <Search class="w-4 h-4" aria-hidden="true" />
                                </span>
                                <input
                                    id="direct-customer-search"
                                    v-model="searchQuery"
                                    @input="onSearchInput"
                                    type="text"
                                    aria-label="Buscar cliente por apodo, nombre o teléfono"
                                    placeholder="Apodo, nombre o teléfono..."
                                    class="w-full bg-transparent border-0 p-0 text-sm font-semibold text-[#0F2942] placeholder:text-xs placeholder:font-medium placeholder:text-[#7C93AA] focus:ring-0"
                                />
                                <button
                                    v-if="searchQuery"
                                    type="button"
                                    @click="clearSearchQuery"
                                    aria-label="Limpiar búsqueda"
                                    class="w-7 h-7 rounded-full bg-white text-[#64748B] hover:text-[#0F2942] shadow-sm flex items-center justify-center shrink-0 transition cursor-pointer"
                                >
                                    <X class="w-3.5 h-3.5" aria-hidden="true" />
                                </button>
                            </div>

                            <div v-if="isSearching" class="text-xs font-semibold text-[#64748B] py-3 text-center">
                                Buscando clientes...
                            </div>

                            <div
                                v-else-if="searchResults.length > 0"
                                class="divide-y divide-[#EBF3FA] border border-[#C5DCF0] rounded-2xl max-h-60 overflow-y-auto bg-white shadow-sm"
                            >
                                <button
                                    v-for="c in searchResults"
                                    :key="c.id"
                                    @click="selectCustomer(c)"
                                    type="button"
                                    class="w-full p-3 text-left hover:bg-[#F4F9FD] active:bg-[#E6F1FA] flex items-center justify-between gap-2.5 transition cursor-pointer"
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-9 h-9 rounded-xl bg-[#0F2942] text-white text-xs font-bold flex items-center justify-center shrink-0">
                                            {{ getInitials(c.nickname || c.name) }}
                                        </div>
                                        <div class="min-w-0">
                                            <span class="font-bold text-[#0F2942] text-sm block truncate">{{ c.nickname }}</span>
                                            <span v-if="c.name" class="text-[#64748B] text-[11px] block truncate">{{ c.name }}</span>
                                            <div class="flex flex-wrap items-center gap-1 mt-1">
                                                <span
                                                    v-if="c.bottle_type === 'fixed'"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EBF4FC] text-[#0F2942]"
                                                >
                                                    Fijos ({{ c.assigned_bottles_count }})
                                                </span>
                                                <span
                                                    v-else-if="c.bottle_type === 'exchange'"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E0F2FE] text-[#0369A1]"
                                                >
                                                    Cambios ({{ c.assigned_bottles_count }})
                                                </span>
                                                <span
                                                    v-else-if="c.bottle_type_label"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#F1F5F9] text-[#475569]"
                                                >
                                                    {{ c.bottle_type_label }}
                                                </span>
                                                <span
                                                    v-if="c.active_order"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#FEF3C7] text-[#92400E]"
                                                >
                                                    Pedido activo
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <ChevronRight class="w-4 h-4 text-[#2B95E0] shrink-0" aria-hidden="true" />
                                </button>
                            </div>

                            <!-- Estado vacío con acceso directo a alta rápida prellenada -->
                            <div
                                v-else-if="hasSearched && searchQuery.trim().length >= 2"
                                class="p-4 rounded-2xl bg-[#F4F9FD] border border-dashed border-[#BFD6EC] text-center space-y-2.5"
                            >
                                <p class="text-xs text-[#475569]">
                                    No encontramos a <strong class="text-[#0F2942]">"{{ searchQuery.trim() }}"</strong>.
                                </p>
                                <button
                                    type="button"
                                    @click="switchToNewFromSearch"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold bg-[#2B95E0] hover:bg-[#1E7EC4] text-white shadow-sm transition cursor-pointer"
                                >
                                    <UserPlus class="w-3.5 h-3.5" aria-hidden="true" />
                                    <span>Registrar "{{ searchQuery.trim() }}" como nuevo</span>
                                </button>
                            </div>
                        </div>

                        <!-- Cliente seleccionado (compacto y con nombre completo visible) -->
                        <div v-else class="space-y-2.5">
                            <div class="p-3.5 rounded-2xl bg-[#EBF4FC] border border-[#C5DCF0] space-y-2.5">
                                <!-- Fila superior: apodo + nombre completo + botón cambiar -->
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <span class="rep-display text-base font-bold text-[#0F2942] block leading-tight break-words">
                                            {{ selectedCustomer.nickname }}
                                        </span>
                                        <span
                                            v-if="selectedCustomer.name"
                                            class="text-[#475569] text-xs font-medium block leading-snug break-words mt-0.5"
                                        >
                                            {{ selectedCustomer.name }}
                                        </span>
                                    </div>

                                    <button
                                        @click="clearSelectedCustomer"
                                        type="button"
                                        class="px-3 py-1 rounded-full text-[11px] font-bold text-[#0F2942] bg-white border border-[#BFD6EC] hover:border-[#2B95E0] hover:bg-[#F4F9FD] active:scale-95 transition shrink-0 cursor-pointer"
                                    >
                                        Cambiar
                                    </button>
                                </div>

                                <!-- Fila inferior única: zona + modalidad a la izquierda, llamar/WA compactos a la derecha -->
                                <div class="flex items-center justify-between gap-2 flex-wrap pt-2 border-t border-[#D4E4F4]">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span
                                            v-if="selectedCustomer.address?.zone_label"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-[#0F2942] bg-white border border-[#BFD6EC] px-2.5 py-0.5 rounded-full"
                                        >
                                            <MapPin class="w-3 h-3 text-[#2B95E0]" aria-hidden="true" />
                                            {{ selectedCustomer.address.zone_label }}
                                        </span>

                                        <span
                                            v-if="selectedCustomer.bottle_type === 'fixed'"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-white bg-[#0F2942] px-2.5 py-0.5 rounded-full"
                                        >
                                            <Package class="w-3 h-3 text-[#7CC4F8]" aria-hidden="true" />
                                            Fijos ({{ selectedCustomer.assigned_bottles_count }})
                                        </span>
                                        <span
                                            v-else-if="selectedCustomer.bottle_type === 'exchange'"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-white bg-[#2B95E0] px-2.5 py-0.5 rounded-full"
                                        >
                                            <RefreshCw class="w-3 h-3" aria-hidden="true" />
                                            Cambios ({{ selectedCustomer.assigned_bottles_count }})
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#475569] bg-white border border-[#BFD6EC] px-2.5 py-0.5 rounded-full"
                                        >
                                            Sin asignación
                                        </span>
                                    </div>

                                    <div v-if="selectedCustomer.phone" class="flex items-center gap-1.5 shrink-0">
                                        <a
                                            :href="`tel:${selectedCustomer.phone}`"
                                            :title="`Llamar ${selectedCustomer.phone}`"
                                            aria-label="Llamar al cliente"
                                            class="h-8 w-8 rounded-full bg-white hover:bg-[#F7FAFD] border border-[#BFD6EC] text-[#2B95E0] inline-flex items-center justify-center shadow-sm transition"
                                        >
                                            <Phone class="w-3.5 h-3.5" aria-hidden="true" />
                                        </a>
                                        <a
                                            v-if="buildWhatsappUrl(selectedCustomer.phone)"
                                            :href="buildWhatsappUrl(selectedCustomer.phone)"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            title="Enviar WhatsApp"
                                            aria-label="Enviar WhatsApp"
                                            class="h-8 w-8 rounded-full bg-[#10B981] hover:bg-[#059669] text-white inline-flex items-center justify-center shadow-sm transition"
                                        >
                                            <MessageCircle class="w-3.5 h-3.5" aria-hidden="true" />
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- ALERTA SI TIENE PEDIDO ACTIVO -->
                            <div
                                v-if="hasActiveOrder"
                                class="p-3 rounded-2xl bg-[#FFFBEB] border border-[#F59E0B] flex items-start gap-2.5"
                            >
                                <div class="w-7 h-7 rounded-lg bg-[#D97706] text-white flex items-center justify-center shrink-0 mt-0.5">
                                    <AlertTriangle class="w-3.5 h-3.5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0 text-xs">
                                    <span class="font-bold text-[#92400E] block leading-tight">Cliente con pedido activo</span>
                                    <p class="text-[#B45309] leading-snug mt-0.5">
                                        <strong>{{ selectedCustomer.active_order.folio }}</strong> ({{ selectedCustomer.active_order.status_label }}). Debe concluir antes de registrar otro servicio.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- MODO B: ALTA RÁPIDA (COMPACTA Y ENFOCADA EN LO ESENCIAL) -->
                    <div v-else class="space-y-3.5 pt-2 border-t border-[#EBF3FA]">
                        <!-- Apodo obligatorio -->
                        <div>
                            <label for="quick-nickname" class="block text-xs font-bold text-[#0F2942] mb-1.5">
                                Apodo o referencia <span class="text-[#C91F47]">*</span>
                            </label>
                            <div
                                class="flex items-center gap-2.5 h-12 px-2.5 rounded-2xl bg-[#EBF4FC] border focus-within:bg-white focus-within:border-[#2B95E0] focus-within:ring-2 focus-within:ring-[#2B95E0]/20 transition"
                                :class="form.errors.nickname ? 'border-[#C91F47]' : 'border-[#C5DCF0]'"
                            >
                                <span class="w-8 h-8 rounded-xl bg-white text-[#2B95E0] shadow-sm flex items-center justify-center shrink-0">
                                    <UserRound class="w-4 h-4" aria-hidden="true" />
                                </span>
                                <input
                                    id="quick-nickname"
                                    v-model="newCustomer.nickname"
                                    type="text"
                                    placeholder="Ej. Tienda Doña Mary, Don Beto..."
                                    class="w-full bg-transparent border-0 p-0 text-sm font-semibold text-[#0F2942] placeholder:text-xs placeholder:font-medium placeholder:text-[#7C93AA] focus:ring-0"
                                />
                            </div>
                            <p v-if="form.errors.nickname" class="mt-1 text-xs font-semibold text-[#C91F47]">
                                {{ form.errors.nickname }}
                            </p>
                        </div>

                        <!-- Zona de reparto obligatoria en barra compacta de 4 columnas -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-[#0F2942]">
                                    Zona de reparto <span class="text-[#C91F47]">*</span>
                                </label>
                                <span
                                    v-if="newCustomer.delivery_zone"
                                    class="text-[11px] font-bold text-[#10B981]"
                                >
                                    Seleccionada
                                </span>
                            </div>
                            <div class="grid grid-cols-4 gap-1.5 p-1 rounded-2xl bg-[#EBF4FC] border border-[#C5DCF0]">
                                <button
                                    v-for="zone in availableZones"
                                    :key="zone.id"
                                    type="button"
                                    @click="newCustomer.delivery_zone = zone.id"
                                    class="py-2.5 px-1.5 rounded-xl text-xs font-bold transition-all flex items-center justify-center gap-1 select-none cursor-pointer active:scale-[0.98]"
                                    :class="newCustomer.delivery_zone === zone.id
                                        ? 'bg-[#2B95E0] text-white shadow-sm'
                                        : 'text-[#0F2942] hover:bg-white/80'"
                                >
                                    <Check v-if="newCustomer.delivery_zone === zone.id" class="w-3 h-3 text-white shrink-0" aria-hidden="true" />
                                    <span class="truncate">{{ zone.label }}</span>
                                </button>
                            </div>
                            <p v-if="form.errors.delivery_zone" class="mt-1 text-xs font-semibold text-[#C91F47]">
                                {{ form.errors.delivery_zone }}
                            </p>
                        </div>

                        <!-- Opcionales agrupados y compactos (GPS + Nombre/Teléfono) -->
                        <div class="rounded-2xl border border-[#C5DCF0] bg-[#F4F9FD] divide-y divide-[#D4E4F4] overflow-hidden">
                            <!-- 1) Ubicación GPS opcional -->
                            <div>
                                <button
                                    type="button"
                                    @click="showLocationField = !showLocationField"
                                    class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs font-bold text-[#0F2942] hover:bg-[#EBF4FC] transition cursor-pointer"
                                >
                                    <span class="flex items-center gap-2 min-w-0">
                                        <span class="w-7 h-7 rounded-lg bg-white text-[#2B95E0] shadow-sm flex items-center justify-center shrink-0">
                                            <MapPin class="w-3.5 h-3.5" aria-hidden="true" />
                                        </span>
                                        <span class="truncate">Ubicación GPS (opcional)</span>
                                    </span>
                                    <span class="flex items-center gap-1.5 shrink-0">
                                        <span
                                            v-if="hasLocationCaptured"
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#10B981] text-white"
                                        >
                                            Lista
                                        </span>
                                        <ChevronDown
                                            class="w-4 h-4 text-[#2B95E0] transition-transform"
                                            :class="{ 'rotate-180': showLocationField || hasLocationCaptured }"
                                            aria-hidden="true"
                                        />
                                    </span>
                                </button>

                                <div v-if="showLocationField || hasLocationCaptured" class="p-3 bg-white border-t border-[#E6F1FA]">
                                    <LocationCaptureField
                                        v-model:latitude="newCustomer.latitude"
                                        v-model:longitude="newCustomer.longitude"
                                        v-model:google-maps-url="newCustomer.google_maps_url"
                                        variant="client"
                                        compact
                                        title="Ubicación en Google Maps"
                                        subtitle="Captura el punto GPS para ubicarlo en futuras entregas."
                                        :error="form.errors.latitude || form.errors.longitude || form.errors.google_maps_url"
                                    />
                                </div>
                            </div>

                            <!-- 2) Nombre o teléfono opcional -->
                            <div>
                                <button
                                    type="button"
                                    @click="showOptionalFields = !showOptionalFields"
                                    class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs font-bold text-[#0F2942] hover:bg-[#EBF4FC] transition cursor-pointer"
                                >
                                    <span class="flex items-center gap-2 min-w-0">
                                        <span class="w-7 h-7 rounded-lg bg-white text-[#2B95E0] shadow-sm flex items-center justify-center shrink-0">
                                            <Phone class="w-3.5 h-3.5" aria-hidden="true" />
                                        </span>
                                        <span class="truncate">Nombre o teléfono (opcional)</span>
                                    </span>
                                    <span class="flex items-center gap-1.5 shrink-0">
                                        <span
                                            v-if="hasOptionalDetails && !showOptionalFields"
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#2B95E0] text-white"
                                        >
                                            Capturado
                                        </span>
                                        <ChevronDown
                                            class="w-4 h-4 text-[#2B95E0] transition-transform"
                                            :class="{ 'rotate-180': showOptionalFields || hasOptionalDetails }"
                                            aria-hidden="true"
                                        />
                                    </span>
                                </button>

                                <div
                                    v-if="showOptionalFields || hasOptionalDetails"
                                    class="p-3 border-t border-[#E6F1FA] grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-white"
                                >
                                    <div>
                                        <label for="quick-name" class="block text-[11px] font-bold text-[#0F2942] mb-1">Nombre completo</label>
                                        <input
                                            id="quick-name"
                                            v-model="newCustomer.name"
                                            type="text"
                                            placeholder="Ej. María López"
                                            class="w-full h-10 text-sm px-3 rounded-xl border bg-[#F4F9FD] focus:bg-white text-[#0F2942] placeholder:text-xs placeholder:text-[#7C93AA] focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20"
                                            :class="form.errors.name ? 'border-[#C91F47]' : 'border-[#BFD6EC]'"
                                        />
                                        <p v-if="form.errors.name" class="mt-1 text-[11px] font-semibold text-[#C91F47]">{{ form.errors.name }}</p>
                                    </div>
                                    <div>
                                        <label for="quick-phone" class="block text-[11px] font-bold text-[#0F2942] mb-1">Teléfono</label>
                                        <input
                                            id="quick-phone"
                                            v-model="newCustomer.phone"
                                            type="tel"
                                            inputmode="tel"
                                            placeholder="10 dígitos"
                                            class="w-full h-10 text-sm px-3 rounded-xl border bg-[#F4F9FD] focus:bg-white text-[#0F2942] placeholder:text-xs placeholder:text-[#7C93AA] focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20"
                                            :class="form.errors.phone ? 'border-[#C91F47]' : 'border-[#BFD6EC]'"
                                        />
                                        <p v-if="form.errors.phone" class="mt-1 text-[11px] font-semibold text-[#C91F47]">{{ form.errors.phone }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ========================================================================= -->
                <!-- 2. SERVICIO Y CANTIDAD                                                    -->
                <!-- ========================================================================= -->
                <div
                    v-if="clientMode === 'search' && !selectedCustomer"
                    class="bg-white rounded-[22px] p-5 border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.1)] text-center space-y-2.5"
                >
                    <div class="w-11 h-11 rounded-2xl bg-[#EBF4FC] text-[#2B95E0] mx-auto flex items-center justify-center">
                        <UserRound class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <p class="text-xs font-semibold text-[#475569] leading-relaxed">
                        Selecciona un cliente o cambia a
                        <button
                            type="button"
                            @click="setClientMode('new')"
                            class="font-bold text-[#2B95E0] hover:underline cursor-pointer"
                        >
                            Nuevo rápido
                        </button>
                        para elegir el servicio.
                    </p>
                </div>

                <div v-else class="space-y-3.5">

                    <!-- Selector de servicio (cliente nuevo o modalidad libre) -->
                    <section
                        v-if="isCustomerUnassigned"
                        class="bg-white rounded-[22px] p-4 sm:p-5 border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] space-y-3.5"
                    >
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-xl bg-[#2B95E0] text-white text-xs font-bold flex items-center justify-center shrink-0 tabular-nums shadow-sm">
                                2
                            </span>
                            <div>
                                <h2 class="rep-display text-base font-bold text-[#0F2942] leading-tight">Tipo de servicio</h2>
                                <p class="text-xs text-[#64748B]">¿Qué modalidad estás atendiendo?</p>
                            </div>
                        </div>

                        <!-- Cards lado a lado también en móvil para comparar rápido -->
                        <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                            <button
                                type="button"
                                @click="selectService('fijos')"
                                class="p-3.5 rounded-2xl border-2 text-left transition-all flex flex-col sm:flex-row sm:items-center gap-2.5 relative cursor-pointer active:scale-[0.99]"
                                :class="selectedService === 'fijos'
                                    ? 'border-[#0F2942] bg-[#EBF4FC] shadow-sm'
                                    : 'border-[#D4E4F4] bg-[#F7FAFD] hover:bg-white hover:border-[#2B95E0]'"
                            >
                                <div
                                    class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                                    :class="selectedService === 'fijos' ? 'bg-[#0F2942] text-white' : 'bg-[#DCEEFB] text-[#0F2942]'"
                                >
                                    <Package class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0">
                                    <div class="rep-display text-sm font-bold text-[#0F2942]">Fijos</div>
                                    <p class="text-[11px] text-[#475569] leading-snug mt-0.5">Recoger vacíos a Planta</p>
                                </div>
                                <span
                                    v-if="selectedService === 'fijos'"
                                    class="absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-[#0F2942] text-white flex items-center justify-center"
                                >
                                    <Check class="w-3 h-3" />
                                </span>
                            </button>

                            <button
                                type="button"
                                @click="selectService('cambios')"
                                class="p-3.5 rounded-2xl border-2 text-left transition-all flex flex-col sm:flex-row sm:items-center gap-2.5 relative cursor-pointer active:scale-[0.99]"
                                :class="selectedService === 'cambios'
                                    ? 'border-[#2B95E0] bg-[#E6F4FD] shadow-sm'
                                    : 'border-[#D4E4F4] bg-[#F7FAFD] hover:bg-white hover:border-[#2B95E0]'"
                            >
                                <div
                                    class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                                    :class="selectedService === 'cambios' ? 'bg-[#2B95E0] text-white' : 'bg-[#DCEEFB] text-[#2B95E0]'"
                                >
                                    <RefreshCw class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="rep-display text-sm font-bold text-[#0F2942]">Cambios</span>
                                        <span
                                            v-if="truck.exchange_full_available <= 0"
                                            class="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-[#FEF3C7] text-[#92400E]"
                                        >
                                            0 u.
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-[#475569] leading-snug mt-0.5">Lleno por vacío al instante</p>
                                </div>
                                <span
                                    v-if="selectedService === 'cambios'"
                                    class="absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-[#2B95E0] text-white flex items-center justify-center"
                                >
                                    <Check class="w-3 h-3" />
                                </span>
                            </button>
                        </div>
                    </section>

                    <!-- Banner de modalidad exclusiva cuando el cliente con cuenta ya tiene asignación -->
                    <section
                        v-else-if="isCustomerLocked"
                        class="bg-white rounded-[22px] p-4 border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] flex items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
                                :class="selectedService === 'fijos' ? 'bg-[#0F2942] text-white' : 'bg-[#2B95E0] text-white'"
                            >
                                <Package v-if="selectedService === 'fijos'" class="w-5 h-5" aria-hidden="true" />
                                <RefreshCw v-else class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#2B95E0] block">
                                    Modalidad asignada
                                </span>
                                <span class="rep-display text-sm font-bold text-[#0F2942] block truncate">
                                    {{ selectedService === 'fijos' ? 'Botellones Fijos (20 L)' : 'Botellones de Cambio (20 L)' }}
                                </span>
                            </div>
                        </div>
                        <span
                            class="text-xs font-bold px-3 py-1 rounded-full tabular-nums shrink-0"
                            :class="selectedService === 'fijos'
                                ? 'bg-[#0F2942] text-white'
                                : 'bg-[#E6F4FD] text-[#0369A1] border border-[#BAE6FD]'"
                        >
                            {{ selectedCustomer.assigned_bottles_count }} reg.
                        </span>
                    </section>

                    <!-- CASO A: FIJOS -->
                    <section
                        v-if="selectedService === 'fijos'"
                        class="bg-white rounded-[22px] p-4 sm:p-5 border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] space-y-4"
                    >
                        <div class="flex items-center justify-between gap-2.5 border-b border-[#EBF3FA] pb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#0F2942] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <Package class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div>
                                    <h2 class="rep-display text-base font-bold text-[#0F2942]">Botellones Fijos (20 L)</h2>
                                    <p class="text-xs text-[#64748B]">¿Cuántos vacíos recogiste para llenar?</p>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-[#EBF4FC] border border-[#C5DCF0] space-y-3">
                            <div class="flex items-center justify-center gap-4">
                                <button
                                    type="button"
                                    @click="decrementQty"
                                    :disabled="quantity <= 1"
                                    class="w-12 h-12 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white font-bold disabled:opacity-35 transition flex items-center justify-center cursor-pointer shadow-sm active:scale-95"
                                    aria-label="Restar botellón fijo"
                                >
                                    <Minus class="w-5 h-5" />
                                </button>

                                <div class="text-center">
                                    <input
                                        :value="quantity"
                                        @input="setQuantityValue($event.target.value)"
                                        type="number"
                                        min="1"
                                        inputmode="numeric"
                                        class="rep-display no-spinners w-24 text-center text-3xl font-bold text-[#0F2942] bg-white border border-[#BFD6EC] rounded-2xl py-2 tabular-nums focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20"
                                    />
                                    <span class="block text-[11px] font-bold text-[#475569] mt-1">
                                        {{ quantity === 1 ? 'Botellón fijo' : 'Botellones fijos' }}
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    @click="incrementQty"
                                    class="w-12 h-12 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white font-bold transition flex items-center justify-center cursor-pointer shadow-sm active:scale-95"
                                    aria-label="Sumar botellón fijo"
                                >
                                    <Plus class="w-5 h-5" />
                                </button>
                            </div>

                            <p class="text-[11px] text-center text-[#475569]">
                                Pasa directo a <strong class="text-[#0F2942]">Planta → Por recibir</strong> sin consumir cambios del camión.
                            </p>
                        </div>

                        <div class="p-3 rounded-2xl bg-[#F4F9FD] border border-[#C5DCF0] text-center font-bold text-[#0F2942] text-xs sm:text-sm">
                            Recoges {{ quantity }} {{ quantity === 1 ? 'fijo' : 'fijos' }} para llevar a Planta
                        </div>

                        <div
                            v-if="formValidationErrors.length > 0"
                            role="alert"
                            class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                        >
                            <p v-for="(err, idx) in formValidationErrors" :key="idx">{{ err }}</p>
                        </div>

                        <div class="sticky bottom-3 z-30 pt-1 pb-[env(safe-area-inset-bottom)]">
                            <button
                                type="button"
                                @click="submitDirectOrder"
                                :disabled="!canSubmitOrder"
                                class="rep-display w-full py-4 min-h-[54px] rounded-full text-base font-bold bg-[#10B981] hover:bg-[#059669] text-white active:scale-[0.99] transition shadow-sm flex items-center justify-center gap-2 disabled:opacity-45 cursor-pointer"
                            >
                                <Check class="w-5 h-5" aria-hidden="true" />
                                <span>{{ form.processing ? 'Guardando...' : `Registrar recogida de ${quantity} ${quantity === 1 ? 'fijo' : 'fijos'}` }}</span>
                            </button>
                        </div>
                    </section>

                    <!-- CASO B: CAMBIOS -->
                    <section
                        v-if="selectedService === 'cambios'"
                        class="bg-white rounded-[22px] p-4 sm:p-5 border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] space-y-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-[#EBF3FA] pb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <RefreshCw class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div>
                                    <h2 class="rep-display font-bold text-[#0F2942] text-base">
                                        Botellones de Cambio (20 L)
                                    </h2>
                                    <p class="text-xs text-[#64748B]">
                                        Intercambio lleno por vacío al momento
                                    </p>
                                </div>
                            </div>

                            <span
                                class="px-3 py-1 rounded-full text-[11px] font-bold inline-flex items-center gap-1.5 tabular-nums"
                                :class="truck.exchange_full_available > 0
                                    ? 'bg-[#E6F4FD] text-[#0369A1] border border-[#BAE6FD]'
                                    : 'bg-[#FEF3C7] text-[#92400E] border border-[#FCD34D]'"
                            >
                                <Truck class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>{{ truck.exchange_full_available }} disponibles</span>
                            </span>
                        </div>

                        <!-- Aviso si camión tiene 0 cambios llenos -->
                        <div
                            v-if="truck.exchange_full_available <= 0"
                            class="p-4 rounded-2xl bg-[#FFFBEB] border border-[#F59E0B] text-[#92400E] text-xs space-y-1.5"
                        >
                            <div class="flex items-center gap-2 font-bold text-sm">
                                <AlertTriangle class="w-4 h-4 text-[#D97706] shrink-0" aria-hidden="true" />
                                <span>Sin cambios llenos en tu camión</span>
                            </div>
                            <p class="leading-relaxed">
                                No cuentas con botellones de cambio llenos para entregar ahorita. Puedes recoger fijos o cargar más en Planta.
                            </p>
                        </div>

                        <!-- Stepper táctil y resumen unificado -->
                        <div v-else class="space-y-3.5">
                            <div class="p-4 rounded-2xl bg-[#EBF4FC] border border-[#C5DCF0] space-y-2.5">
                                <label class="block text-center text-xs font-bold text-[#0F2942]">
                                    Cantidad de cambios a entregar
                                </label>

                                <div class="flex items-center justify-center gap-4">
                                    <button
                                        type="button"
                                        @click="decrementQty"
                                        :disabled="quantity <= 1"
                                        class="w-12 h-12 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white font-bold disabled:opacity-35 transition flex items-center justify-center cursor-pointer shadow-sm active:scale-95"
                                        aria-label="Restar cambio"
                                    >
                                        <Minus class="w-5 h-5" />
                                    </button>

                                    <div class="text-center">
                                        <input
                                            :value="quantity"
                                            @input="setQuantityValue($event.target.value)"
                                            type="number"
                                            min="1"
                                            :max="truck.exchange_full_available"
                                            inputmode="numeric"
                                            class="rep-display no-spinners w-24 text-center text-3xl font-bold text-[#0F2942] bg-white border border-[#BFD6EC] rounded-2xl py-2 tabular-nums focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20"
                                        />
                                        <span class="block text-[11px] font-bold text-[#475569] mt-1">
                                            {{ quantity === 1 ? 'Cambio' : 'Cambios' }}
                                        </span>
                                    </div>

                                    <button
                                        type="button"
                                        @click="incrementQty"
                                        :disabled="quantity >= truck.exchange_full_available"
                                        class="w-12 h-12 rounded-full bg-[#2B95E0] hover:bg-[#1E7EC4] text-white font-bold disabled:opacity-35 transition flex items-center justify-center cursor-pointer shadow-sm active:scale-95"
                                        aria-label="Sumar cambio"
                                    >
                                        <Plus class="w-5 h-5" />
                                    </button>
                                </div>

                                <p class="text-[11px] text-center text-[#475569]">
                                    Máximo en camión: {{ truck.exchange_full_available }} unidades
                                </p>
                            </div>

                            <!-- Resumen de entrega y cobro -->
                            <div class="p-4 rounded-2xl bg-[#0F2942] text-white space-y-2 text-xs">
                                <div class="font-semibold text-[#C8E4FA] text-center sm:text-left">
                                    Entregas {{ quantity }} {{ quantity === 1 ? 'lleno' : 'llenos' }} · Recibes {{ quantity }} {{ quantity === 1 ? 'vacío' : 'vacíos' }}
                                </div>
                                <div class="flex items-center justify-between pt-2 border-t border-white/15 text-sm font-bold">
                                    <span class="text-[#C8E4FA]">Total ({{ quantity }} × {{ formatCurrency(unit_price) }})</span>
                                    <span class="rep-display text-lg font-bold text-white tabular-nums">{{ formatCurrency(exchangeTotalAmount) }} MXN</span>
                                </div>
                            </div>

                            <!-- Calculadora de cambio en efectivo opcional y compacta -->
                            <div>
                                <button
                                    type="button"
                                    @click="showExchangeCashCalculator = !showExchangeCashCalculator"
                                    class="w-full py-2.5 px-3 rounded-full text-xs font-bold text-[#0F2942] bg-[#F4F9FD] hover:bg-[#E6F1FA] border border-[#C5DCF0] transition flex items-center justify-center gap-1.5 cursor-pointer"
                                >
                                    <Wallet class="w-3.5 h-3.5 text-[#10B981]" aria-hidden="true" />
                                    <span>{{ showExchangeCashCalculator ? 'Ocultar calculadora de cambio' : 'Calcular cambio en efectivo ($)' }}</span>
                                    <ChevronDown
                                        class="w-3.5 h-3.5 text-[#2B95E0] transition-transform"
                                        :class="{ 'rotate-180': showExchangeCashCalculator }"
                                        aria-hidden="true"
                                    />
                                </button>

                                <div v-if="showExchangeCashCalculator" class="mt-2.5">
                                    <CashTenderControl
                                        v-model="exchangeCashTendered"
                                        :amount-due="exchangeTotalAmount"
                                        theme="repartidor"
                                        compact
                                    />
                                </div>
                            </div>

                            <div
                                v-if="formValidationErrors.length > 0"
                                role="alert"
                                class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                            >
                                <p v-for="(err, idx) in formValidationErrors" :key="idx">{{ err }}</p>
                            </div>

                            <!-- Botón de confirmación sticky al alcance del pulgar -->
                            <div class="sticky bottom-3 z-30 pt-1 pb-[env(safe-area-inset-bottom)]">
                                <button
                                    type="button"
                                    @click="submitDirectOrder"
                                    :disabled="!canSubmitOrder || isExchangeCashInsufficient"
                                    class="rep-display w-full py-4 min-h-[54px] rounded-full text-base font-bold bg-[#10B981] hover:bg-[#059669] text-white active:scale-[0.99] transition shadow-sm flex items-center justify-center gap-2 disabled:opacity-45 cursor-pointer"
                                >
                                    <Check class="w-5 h-5" aria-hidden="true" />
                                    <span>{{ form.processing ? 'Guardando...' : `Confirmar ${quantity} ${quantity === 1 ? 'cambio' : 'cambios'} · ${formatCurrency(exchangeTotalAmount)}` }}</span>
                                </button>
                            </div>
                        </div>
                    </section>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.rep-page {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.rep-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
.no-spinners::-webkit-outer-spin-button,
.no-spinners::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
.no-spinners {
    -moz-appearance: textfield;
}
</style>
