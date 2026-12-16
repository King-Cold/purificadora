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
        <div class="bg-[#F5F8FE] min-h-full pb-28 sm:pb-12">
            <!-- Encabezado sólido verde ruta -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#141C5C] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(20,28,92,0.4)]">
                <div class="relative z-10 max-w-2xl mx-auto px-4 sm:px-6 pt-4 pb-6 sm:pt-6 sm:pb-7 space-y-3">
                    <div>
                        <Link
                            :href="route('repartidor.reparto')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold bg-white/15 text-white hover:bg-white/25 border border-white/20 transition min-h-[36px]"
                        >
                            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Reparto</span>
                        </Link>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium uppercase tracking-[0.04em] text-[#5496F0]">
                            Reparto · Venta directa
                        </p>
                        <h1 class="text-[22px] sm:text-[28px] font-bold tracking-[-0.02em] text-white leading-tight mt-0.5">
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
                    class="p-3.5 rounded-[20px] bg-white border border-[#F3D2DA] text-[#C91F47] text-xs font-bold flex items-center gap-2.5 shadow-[0_8px_24px_-16px_rgba(201,31,71,0.16)]"
                >
                    <AlertTriangle class="w-4 h-4 text-[#C91F47] shrink-0" aria-hidden="true" />
                    <span>{{ flashError }}</span>
                </div>

                <!-- Indicador compacto de carga disponible en camión -->
                <div class="bg-white rounded-[22px] px-4 py-3 border border-[#D8E4F8] shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div
                            class="w-9 h-9 rounded-full flex items-center justify-center shrink-0"
                            :class="truck.exchange_full_available > 0 ? 'bg-[#EAF1FC] text-[#134EB3]' : 'bg-[#FDF0F4] text-[#134EB3]'"
                        >
                            <Truck class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-[#141C5C] block truncate">Stock en camión</span>
                            <span class="text-[11px] text-[#7A758E] block truncate">Cambios llenos listos para entregar</span>
                        </div>
                    </div>

                    <span
                        class="px-2.5 py-1 rounded-xl text-xs font-extrabold tabular-nums border shrink-0"
                        :class="truck.exchange_full_available > 0
                            ? 'bg-[#EEF8EF] border-[#BCE3C1] text-[#358840]'
                            : 'bg-[#FFEED1] border-[#F5B84E] text-[#B85C00]'"
                    >
                        {{ truck.exchange_full_available }} u.
                    </span>
                </div>

                <!-- ========================================================================= -->
                <!-- 1. SELECCIÓN DE CLIENTE (BUSCAR O ALTA RÁPIDA)                            -->
                <!-- ========================================================================= -->
                <section class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E6E4F0] shadow-[0_1px_2px_rgba(30,21,69,0.03)] space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-6 h-6 rounded-lg bg-[#5F5DC4] text-white text-xs font-black flex items-center justify-center shrink-0 tabular-nums">
                                1
                            </span>
                            <div class="min-w-0">
                                <h2 class="text-sm sm:text-base font-extrabold text-[#1E1545] leading-tight">Cliente</h2>
                                <p class="text-[11px] sm:text-xs text-[#7A758E] leading-snug">Elige uno existente o da de alta al paso</p>
                            </div>
                        </div>

                        <!-- Selector segmented 100% ancho en móvil -->
                        <div class="grid grid-cols-2 sm:inline-flex w-full sm:w-auto p-1 bg-[#F4F3FA] rounded-xl border border-[#E6E4F0] gap-1 shrink-0">
                            <button
                                type="button"
                                @click="setClientMode('search')"
                                class="px-3 py-2 sm:py-1.5 min-h-[40px] sm:min-h-[36px] text-xs font-bold rounded-lg transition-all inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                :class="clientMode === 'search'
                                    ? 'bg-[#5F5DC4] text-white shadow-sm'
                                    : 'text-[#5E5A70] hover:text-[#1E1545] hover:bg-white/60'"
                            >
                                <Search class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span>Buscar</span>
                            </button>
                            <button
                                type="button"
                                @click="setClientMode('new')"
                                class="px-3 py-2 sm:py-1.5 min-h-[40px] sm:min-h-[36px] text-xs font-bold rounded-lg transition-all inline-flex items-center justify-center gap-1.5 cursor-pointer"
                                :class="clientMode === 'new'
                                    ? 'bg-[#5F5DC4] text-white shadow-sm'
                                    : 'text-[#5E5A70] hover:text-[#1E1545] hover:bg-white/60'"
                            >
                                <UserPlus class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                <span>Nuevo rápido</span>
                            </button>
                        </div>
                    </div>

                    <!-- MODO A: BUSCADOR -->
                    <div v-if="clientMode === 'search'" class="space-y-3 pt-1 border-t border-[#F1F0F7]">
                        <div v-if="!selectedCustomer" class="space-y-2.5 pt-1">
                            <label for="direct-customer-search" class="block text-xs font-bold text-[#292638]">
                                Buscar por apodo, nombre o teléfono
                            </label>
                            <div class="relative">
                                <Search class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-[#7A758E] pointer-events-none" aria-hidden="true" />
                                <input
                                    id="direct-customer-search"
                                    v-model="searchQuery"
                                    @input="onSearchInput"
                                    type="text"
                                    placeholder="Ej. Don Pancho, Doña Mary..."
                                    class="w-full h-11 text-base sm:text-sm pl-10 pr-10 rounded-xl border border-[#E6E4F0] bg-[#F8F8FC] focus:bg-white text-[#1E1545] placeholder:text-[#9A96AB] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20 transition"
                                />
                                <button
                                    v-if="searchQuery"
                                    type="button"
                                    @click="clearSearchQuery"
                                    aria-label="Limpiar búsqueda"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 rounded-lg text-[#7A758E] hover:text-[#1E1545] hover:bg-[#ECECFB] flex items-center justify-center transition cursor-pointer"
                                >
                                    <X class="w-4 h-4" aria-hidden="true" />
                                </button>
                            </div>

                            <div v-if="isSearching" class="text-xs font-medium text-[#7A758E] py-3 text-center">
                                Buscando clientes...
                            </div>

                            <div
                                v-else-if="searchResults.length > 0"
                                class="divide-y divide-[#F1F0F7] border border-[#E6E4F0] rounded-2xl max-h-60 overflow-y-auto bg-white shadow-sm"
                            >
                                <button
                                    v-for="c in searchResults"
                                    :key="c.id"
                                    @click="selectCustomer(c)"
                                    type="button"
                                    class="w-full p-3 text-left hover:bg-[#F6F6FA] active:bg-[#EEF4FE]/60 flex items-center justify-between gap-2.5 transition cursor-pointer"
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-9 h-9 rounded-xl bg-[#EEF4FE] text-[#3B76DF] text-xs font-extrabold flex items-center justify-center shrink-0">
                                            {{ getInitials(c.nickname || c.name) }}
                                        </div>
                                        <div class="min-w-0">
                                            <span class="font-extrabold text-[#1E1545] text-sm block truncate">{{ c.nickname }}</span>
                                            <span v-if="c.name" class="text-[#7A758E] text-[11px] block truncate">{{ c.name }}</span>
                                            <div class="flex flex-wrap items-center gap-1 mt-1">
                                                <span
                                                    v-if="c.bottle_type === 'fixed'"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-[#ECECFB] text-[#5F5DC4]"
                                                >
                                                    Fijos ({{ c.assigned_bottles_count }})
                                                </span>
                                                <span
                                                    v-else-if="c.bottle_type === 'exchange'"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-[#DCF6F6] text-[#077B79]"
                                                >
                                                    Cambios ({{ c.assigned_bottles_count }})
                                                </span>
                                                <span
                                                    v-else-if="c.bottle_type_label"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-semibold bg-[#F4F3FA] text-[#5E5A70]"
                                                >
                                                    {{ c.bottle_type_label }}
                                                </span>
                                                <span
                                                    v-if="c.active_order"
                                                    class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-[#FFEED1] text-[#9A5508]"
                                                >
                                                    Pedido activo
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <ChevronRight class="w-4 h-4 text-[#A6A3B2] shrink-0" aria-hidden="true" />
                                </button>
                            </div>

                            <!-- Estado vacío con acceso directo a alta rápida prellenada -->
                            <div
                                v-else-if="hasSearched && searchQuery.trim().length >= 2"
                                class="p-3.5 rounded-2xl bg-[#F8F8FC] border border-dashed border-[#DAD6E8] text-center space-y-2"
                            >
                                <p class="text-xs text-[#5E5A70]">
                                    No encontramos a <strong class="text-[#1E1545]">"{{ searchQuery.trim() }}"</strong>.
                                </p>
                                <button
                                    type="button"
                                    @click="switchToNewFromSearch"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-[#ECECFB] hover:bg-[#DFDDF8] text-[#5F5DC4] transition cursor-pointer"
                                >
                                    <UserPlus class="w-3.5 h-3.5" aria-hidden="true" />
                                    <span>Registrar "{{ searchQuery.trim() }}" como nuevo</span>
                                </button>
                            </div>
                        </div>

                        <!-- Cliente seleccionado -->
                        <div v-else class="space-y-3 pt-1">
                            <div class="p-3.5 rounded-2xl bg-[#F8F8FC] border border-[#E6E4F0] flex items-start justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-[#ECECFB] border border-[#D7D5F4] text-[#5F5DC4] font-black text-xs flex items-center justify-center shrink-0">
                                        {{ getInitials(selectedCustomer.nickname || selectedCustomer.name) }}
                                    </div>
                                    <div class="space-y-1 min-w-0">
                                        <span class="text-base font-extrabold text-[#1E1545] block leading-snug break-words">
                                            {{ selectedCustomer.nickname }}
                                        </span>
                                        <span v-if="selectedCustomer.name" class="text-[#7A758E] text-xs block truncate">
                                            {{ selectedCustomer.name }}
                                        </span>

                                        <div v-if="selectedCustomer.phone" class="flex items-center gap-1.5 pt-1">
                                            <a
                                                :href="`tel:${selectedCustomer.phone}`"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E6E4F0] text-xs font-bold text-[#3B76DF] hover:border-[#598FEF] transition"
                                            >
                                                <Phone class="w-3.5 h-3.5 text-[#598FEF]" aria-hidden="true" />
                                                <span>{{ selectedCustomer.phone }}</span>
                                            </a>
                                            <a
                                                v-if="buildWhatsappUrl(selectedCustomer.phone)"
                                                :href="buildWhatsappUrl(selectedCustomer.phone)"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                aria-label="Enviar WhatsApp"
                                                title="WhatsApp"
                                                class="h-7 w-7 rounded-lg bg-[#EEF8EF] border border-[#BCE3C1] text-[#358840] hover:bg-[#DCF2DF] inline-flex items-center justify-center transition"
                                            >
                                                <MessageCircle class="w-3.5 h-3.5" aria-hidden="true" />
                                            </a>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                            <span
                                                v-if="selectedCustomer.address?.zone_label"
                                                class="inline-flex items-center gap-1 text-[11px] font-bold text-[#3B76DF] bg-[#EEF4FE] border border-[#C5DAFC] px-2.5 py-0.5 rounded-lg"
                                            >
                                                <MapPin class="w-3 h-3 text-[#598FEF]" aria-hidden="true" />
                                                {{ selectedCustomer.address.zone_label }}
                                            </span>

                                            <span
                                                v-if="selectedCustomer.bottle_type === 'fixed'"
                                                class="inline-flex items-center gap-1 text-[11px] font-bold text-[#5F5DC4] bg-[#ECECFB] border border-[#D7D5F4] px-2.5 py-0.5 rounded-lg"
                                            >
                                                <Package class="w-3 h-3" aria-hidden="true" />
                                                Fijos ({{ selectedCustomer.assigned_bottles_count }})
                                            </span>
                                            <span
                                                v-else-if="selectedCustomer.bottle_type === 'exchange'"
                                                class="inline-flex items-center gap-1 text-[11px] font-bold text-[#077B79] bg-[#DCF6F6] border border-[#AEEAEA] px-2.5 py-0.5 rounded-lg"
                                            >
                                                <RefreshCw class="w-3 h-3" aria-hidden="true" />
                                                Cambios ({{ selectedCustomer.assigned_bottles_count }})
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#5E5A70] bg-white border border-[#E6E4F0] px-2.5 py-0.5 rounded-lg"
                                            >
                                                Sin botellones asignados
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <button
                                    @click="clearSelectedCustomer"
                                    type="button"
                                    class="px-3 py-1.5 min-h-[36px] rounded-xl text-xs font-bold text-[#4B475C] hover:text-[#5F5DC4] bg-white border border-[#E6E4F0] hover:border-[#5F5DC4] active:scale-95 transition shrink-0 cursor-pointer"
                                >
                                    Cambiar
                                </button>
                            </div>

                            <!-- ALERTA SI TIENE PEDIDO ACTIVO -->
                            <div
                                v-if="hasActiveOrder"
                                class="p-3.5 rounded-2xl bg-[#FFF8EB] border border-[#F5B84E] text-[#9A5508] text-xs space-y-1"
                            >
                                <div class="flex items-center gap-2 font-extrabold">
                                    <AlertTriangle class="w-4 h-4 text-[#E88300] shrink-0" aria-hidden="true" />
                                    <span>El cliente ya cuenta con un pedido activo</span>
                                </div>
                                <p class="leading-relaxed">
                                    Pedido <strong>{{ selectedCustomer.active_order.folio }}</strong> ({{ selectedCustomer.active_order.status_label }}).
                                    Debe concluir antes de registrar otro servicio.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- MODO B: ALTA RÁPIDA (PRIORIZA LO ESENCIAL PARA CAMPO) -->
                    <div v-else class="space-y-3.5 pt-2 border-t border-[#F1F0F7]">
                        <!-- Apodo obligatorio -->
                        <div>
                            <label for="quick-nickname" class="block text-xs font-bold text-[#292638] mb-1.5">
                                Apodo o referencia <span class="text-[#F45288]">*</span>
                            </label>
                            <div class="relative">
                                <UserRound class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 text-[#5F5DC4] pointer-events-none" aria-hidden="true" />
                                <input
                                    id="quick-nickname"
                                    v-model="newCustomer.nickname"
                                    type="text"
                                    placeholder="Ej. Tienda Doña Mary, Don Beto..."
                                    class="w-full h-11 text-base sm:text-sm pl-10 pr-3.5 rounded-xl border bg-[#F8F8FC] focus:bg-white text-[#1E1545] placeholder:text-[#9A96AB] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20 transition"
                                    :class="form.errors.nickname ? 'border-[#F45288]' : 'border-[#E6E4F0]'"
                                />
                            </div>
                            <p v-if="form.errors.nickname" class="mt-1 text-xs font-semibold text-[#C93266]">
                                {{ form.errors.nickname }}
                            </p>
                        </div>

                        <!-- Zona de reparto obligatoria (grid 2x2 táctil en móvil) -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-[#292638]">
                                    Zona de reparto <span class="text-[#F45288]">*</span>
                                </label>
                                <span
                                    v-if="newCustomer.delivery_zone"
                                    class="text-[11px] font-bold text-[#3B76DF]"
                                >
                                    Seleccionada
                                </span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <button
                                    v-for="zone in availableZones"
                                    :key="zone.id"
                                    type="button"
                                    @click="newCustomer.delivery_zone = zone.id"
                                    class="px-3 rounded-xl text-xs font-bold border transition-all flex items-center justify-center gap-1.5 min-h-[44px] select-none cursor-pointer active:scale-[0.98]"
                                    :class="newCustomer.delivery_zone === zone.id
                                        ? 'bg-[#598FEF] text-white border-[#598FEF] shadow-sm'
                                        : 'bg-[#F8F8FC] text-[#292638] border-[#E6E4F0] hover:border-[#A8C6FA] hover:bg-[#EEF4FE]/50'"
                                >
                                    <Check v-if="newCustomer.delivery_zone === zone.id" class="w-3.5 h-3.5 text-white shrink-0" aria-hidden="true" />
                                    <MapPin v-else class="w-3.5 h-3.5 text-[#598FEF] shrink-0" aria-hidden="true" />
                                    <span>{{ zone.label }}</span>
                                </button>
                            </div>
                            <p v-if="form.errors.delivery_zone" class="mt-1 text-xs font-semibold text-[#C93266]">
                                {{ form.errors.delivery_zone }}
                            </p>
                        </div>

                        <!-- Ubicación GPS opcional compacta -->
                        <LocationCaptureField
                            v-model:latitude="newCustomer.latitude"
                            v-model:longitude="newCustomer.longitude"
                            v-model:google-maps-url="newCustomer.google_maps_url"
                            compact
                            title="Ubicación en Google Maps (opcional)"
                            subtitle="Captura el punto GPS si quieres ubicarlo fácil en futuras entregas."
                            :error="form.errors.latitude || form.errors.longitude || form.errors.google_maps_url"
                        />

                        <!-- Datos adicionales opcionales desplegables para no saturar móvil -->
                        <div class="rounded-2xl border border-[#EAE8F2] bg-[#F8F8FC] overflow-hidden">
                            <button
                                type="button"
                                @click="showOptionalFields = !showOptionalFields"
                                class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs font-bold text-[#4B475C] hover:text-[#1E1545] transition cursor-pointer"
                            >
                                <span class="flex items-center gap-2 min-w-0">
                                    <Phone class="w-3.5 h-3.5 text-[#5F5DC4] shrink-0" aria-hidden="true" />
                                    <span class="truncate">Agregar nombre o teléfono (opcional)</span>
                                </span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    <span
                                        v-if="hasOptionalDetails && !showOptionalFields"
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#ECECFB] text-[#5F5DC4]"
                                    >
                                        Capturado
                                    </span>
                                    <ChevronDown
                                        class="w-4 h-4 text-[#7A758E] transition-transform"
                                        :class="{ 'rotate-180': showOptionalFields }"
                                        aria-hidden="true"
                                    />
                                </span>
                            </button>

                            <div
                                v-if="showOptionalFields || hasOptionalDetails"
                                class="px-3.5 pb-3.5 pt-1 border-t border-[#EAE8F2] grid grid-cols-1 sm:grid-cols-2 gap-2.5 bg-white/70"
                            >
                                <div>
                                    <label for="quick-name" class="block text-[11px] font-bold text-[#4B475C] mb-1">Nombre completo</label>
                                    <input
                                        id="quick-name"
                                        v-model="newCustomer.name"
                                        type="text"
                                        placeholder="Ej. María López"
                                        class="w-full h-10 text-base sm:text-xs px-3 rounded-xl border bg-white text-[#1E1545] placeholder:text-[#9A96AB] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20"
                                        :class="form.errors.name ? 'border-[#F45288]' : 'border-[#E6E4F0]'"
                                    />
                                    <p v-if="form.errors.name" class="mt-1 text-[11px] font-semibold text-[#C93266]">{{ form.errors.name }}</p>
                                </div>
                                <div>
                                    <label for="quick-phone" class="block text-[11px] font-bold text-[#4B475C] mb-1">Teléfono</label>
                                    <input
                                        id="quick-phone"
                                        v-model="newCustomer.phone"
                                        type="tel"
                                        inputmode="tel"
                                        placeholder="10 dígitos"
                                        class="w-full h-10 text-base sm:text-xs px-3 rounded-xl border bg-white text-[#1E1545] placeholder:text-[#9A96AB] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20"
                                        :class="form.errors.phone ? 'border-[#F45288]' : 'border-[#E6E4F0]'"
                                    />
                                    <p v-if="form.errors.phone" class="mt-1 text-[11px] font-semibold text-[#C93266]">{{ form.errors.phone }}</p>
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
                    class="bg-white/80 rounded-2xl p-5 border border-dashed border-[#D6D2E6] text-center space-y-2"
                >
                    <div class="w-10 h-10 rounded-xl bg-[#ECECFB] text-[#5F5DC4] mx-auto flex items-center justify-center">
                        <UserRound class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <p class="text-xs font-bold text-[#5E5A70]">
                        Selecciona un cliente o cambia a <span class="text-[#5F5DC4]">Nuevo rápido</span> para elegir el servicio.
                    </p>
                </div>

                <div v-else class="space-y-3.5">

                    <!-- Selector de servicio (cliente nuevo o modalidad libre) -->
                    <section
                        v-if="isCustomerUnassigned"
                        class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E6E4F0] shadow-[0_1px_2px_rgba(30,21,69,0.03)] space-y-3.5"
                    >
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-lg bg-[#089D9B] text-white text-xs font-black flex items-center justify-center shrink-0 tabular-nums">
                                2
                            </span>
                            <div>
                                <h2 class="text-sm sm:text-base font-extrabold text-[#1E1545] leading-tight">Tipo de servicio</h2>
                                <p class="text-[11px] sm:text-xs text-[#7A758E]">¿Qué modalidad estás atendiendo?</p>
                            </div>
                        </div>

                        <!-- Cards lado a lado también en móvil para comparar rápido -->
                        <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                            <button
                                type="button"
                                @click="selectService('fijos')"
                                class="p-3 sm:p-3.5 rounded-2xl border-2 text-left transition-all flex flex-col sm:flex-row sm:items-center gap-2.5 relative cursor-pointer active:scale-[0.99]"
                                :class="selectedService === 'fijos'
                                    ? 'border-[#5F5DC4] bg-[#ECECFB]/65 shadow-sm'
                                    : 'border-[#E6E4F0] bg-[#F8F8FC]/60 hover:bg-white hover:border-[#C9C7EE]'"
                            >
                                <div
                                    class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                                    :class="selectedService === 'fijos' ? 'bg-[#5F5DC4] text-white' : 'bg-[#ECECFB] text-[#5F5DC4]'"
                                >
                                    <Package class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0">
                                    <div class="text-sm font-extrabold text-[#1E1545]">Fijos</div>
                                    <p class="text-[11px] text-[#5E5A70] leading-snug mt-0.5">Recoger vacíos a Planta</p>
                                </div>
                                <span
                                    v-if="selectedService === 'fijos'"
                                    class="absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-[#5F5DC4] text-white flex items-center justify-center"
                                >
                                    <Check class="w-3 h-3" />
                                </span>
                            </button>

                            <button
                                type="button"
                                @click="selectService('cambios')"
                                class="p-3 sm:p-3.5 rounded-2xl border-2 text-left transition-all flex flex-col sm:flex-row sm:items-center gap-2.5 relative cursor-pointer active:scale-[0.99]"
                                :class="selectedService === 'cambios'
                                    ? 'border-[#598FEF] bg-[#EEF4FE]/80 shadow-sm'
                                    : 'border-[#E6E4F0] bg-[#F8F8FC]/60 hover:bg-white hover:border-[#C5DAFC]'"
                            >
                                <div
                                    class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                                    :class="selectedService === 'cambios' ? 'bg-[#598FEF] text-white' : 'bg-[#EEF4FE] text-[#3B76DF]'"
                                >
                                    <RefreshCw class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="text-sm font-extrabold text-[#1E1545]">Cambios</span>
                                        <span
                                            v-if="truck.exchange_full_available <= 0"
                                            class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-[#FFEED1] text-[#9A5508]"
                                        >
                                            0 u.
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-[#5E5A70] leading-snug mt-0.5">Lleno por vacío al instante</p>
                                </div>
                                <span
                                    v-if="selectedService === 'cambios'"
                                    class="absolute top-2.5 right-2.5 w-5 h-5 rounded-full bg-[#598FEF] text-white flex items-center justify-center"
                                >
                                    <Check class="w-3 h-3" />
                                </span>
                            </button>
                        </div>
                    </section>

                    <!-- Banner de modalidad exclusiva cuando el cliente con cuenta ya tiene asignación -->
                    <section
                        v-else-if="isCustomerLocked"
                        class="bg-white rounded-2xl p-4 border border-[#E6E4F0] shadow-[0_1px_2px_rgba(30,21,69,0.03)] flex items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                :class="selectedService === 'fijos' ? 'bg-[#ECECFB] text-[#5F5DC4]' : 'bg-[#DCF6F6] text-[#089D9B]'"
                            >
                                <Package v-if="selectedService === 'fijos'" class="w-5 h-5" aria-hidden="true" />
                                <RefreshCw v-else class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[#7A758E] block">
                                    Modalidad asignada
                                </span>
                                <span class="text-sm font-extrabold text-[#1E1545] block truncate">
                                    {{ selectedService === 'fijos' ? 'Botellones Fijos (20 L)' : 'Botellones de Cambio (20 L)' }}
                                </span>
                            </div>
                        </div>
                        <span
                            class="text-xs font-extrabold px-2.5 py-1 rounded-xl border tabular-nums shrink-0"
                            :class="selectedService === 'fijos'
                                ? 'bg-[#ECECFB] text-[#5F5DC4] border-[#D7D5F4]'
                                : 'bg-[#DCF6F6] text-[#077B79] border-[#AEEAEA]'"
                        >
                            {{ selectedCustomer.assigned_bottles_count }} reg.
                        </span>
                    </section>

                    <!-- CASO A: FIJOS -->
                    <section
                        v-if="selectedService === 'fijos'"
                        class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E6E4F0] shadow-[0_1px_2px_rgba(30,21,69,0.03)] space-y-4"
                    >
                        <div class="flex items-center justify-between gap-2.5 border-b border-[#F1F0F7] pb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#ECECFB] text-[#5F5DC4] flex items-center justify-center shrink-0">
                                    <Package class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div>
                                    <h2 class="text-sm sm:text-base font-extrabold text-[#1E1545]">Botellones Fijos (20 L)</h2>
                                    <p class="text-[11px] text-[#7A758E]">¿Cuántos vacíos recogiste para llenar?</p>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-[#F8F8FC] border border-[#EAE8F2] space-y-3">
                            <div class="flex items-center justify-center gap-4">
                                <button
                                    type="button"
                                    @click="decrementQty"
                                    :disabled="quantity <= 1"
                                    class="w-12 h-12 rounded-2xl bg-white hover:bg-[#ECECFB] border border-[#E6E4F0] text-[#1E1545] font-black disabled:opacity-35 transition flex items-center justify-center cursor-pointer active:scale-95"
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
                                        class="no-spinners w-24 text-center text-2xl font-black text-[#1E1545] bg-white border border-[#E6E4F0] rounded-2xl py-2 tabular-nums focus:border-[#5F5DC4] focus:ring-2 focus:ring-[#5F5DC4]/20"
                                    />
                                    <span class="block text-[11px] font-bold text-[#7A758E] mt-1">
                                        {{ quantity === 1 ? 'Botellón fijo' : 'Botellones fijos' }}
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    @click="incrementQty"
                                    class="w-12 h-12 rounded-2xl bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white font-black transition flex items-center justify-center cursor-pointer shadow-sm active:scale-95"
                                    aria-label="Sumar botellón fijo"
                                >
                                    <Plus class="w-5 h-5" />
                                </button>
                            </div>

                            <p class="text-[11px] text-center text-[#5E5A70]">
                                Pasa directo a <strong class="text-[#1E1545]">Planta → Por recibir</strong> sin consumir cambios del camión.
                            </p>
                        </div>

                        <div class="p-3 rounded-xl bg-[#ECECFB]/70 border border-[#D7D5F4] text-center font-bold text-[#4F4DB2] text-xs sm:text-sm">
                            Recoges {{ quantity }} {{ quantity === 1 ? 'fijo' : 'fijos' }} para llevar a Planta
                        </div>

                        <div
                            v-if="formValidationErrors.length > 0"
                            role="alert"
                            class="p-3 rounded-xl bg-[#FDECF2] border border-[#F9C4D6] text-[#C93266] text-xs font-semibold space-y-1"
                        >
                            <p v-for="(err, idx) in formValidationErrors" :key="idx">{{ err }}</p>
                        </div>

                        <div class="sticky bottom-3 z-30 pt-1 pb-[env(safe-area-inset-bottom)]">
                            <button
                                type="button"
                                @click="submitDirectOrder"
                                :disabled="!canSubmitOrder"
                                class="w-full py-4 min-h-[54px] rounded-2xl text-base font-extrabold bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white active:scale-[0.99] transition shadow-lg shadow-[#5F5DC4]/25 flex items-center justify-center gap-2 disabled:opacity-45 disabled:shadow-none cursor-pointer"
                            >
                                <Check class="w-5 h-5" aria-hidden="true" />
                                <span>{{ form.processing ? 'Guardando...' : `Registrar recogida de ${quantity} ${quantity === 1 ? 'fijo' : 'fijos'}` }}</span>
                            </button>
                        </div>
                    </section>

                    <!-- CASO B: CAMBIOS -->
                    <section
                        v-if="selectedService === 'cambios'"
                        class="bg-white rounded-2xl p-4 sm:p-5 border border-[#E6E4F0] shadow-[0_1px_2px_rgba(30,21,69,0.03)] space-y-4"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-[#F1F0F7] pb-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                    <RefreshCw class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div>
                                    <h2 class="font-extrabold text-[#1E1545] text-sm sm:text-base">
                                        Botellones de Cambio (20 L)
                                    </h2>
                                    <p class="text-[11px] text-[#7A758E]">
                                        Intercambio lleno por vacío al momento
                                    </p>
                                </div>
                            </div>

                            <span
                                class="px-2.5 py-1 rounded-xl text-[11px] font-bold inline-flex items-center gap-1.5 tabular-nums border"
                                :class="truck.exchange_full_available > 0
                                    ? 'bg-[#DCF6F6] border-[#AEEAEA] text-[#077B79]'
                                    : 'bg-[#FFEED1] border-[#F5B84E] text-[#9A5508]'"
                            >
                                <Truck class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>{{ truck.exchange_full_available }} disponibles</span>
                            </span>
                        </div>

                        <!-- Aviso si camión tiene 0 cambios llenos -->
                        <div
                            v-if="truck.exchange_full_available <= 0"
                            class="p-4 rounded-2xl bg-[#FFF8EB] border border-[#F5B84E] text-[#9A5508] text-xs space-y-1.5"
                        >
                            <div class="flex items-center gap-2 font-extrabold text-sm">
                                <AlertTriangle class="w-4 h-4 text-[#E88300] shrink-0" aria-hidden="true" />
                                <span>Sin cambios llenos en tu camión</span>
                            </div>
                            <p class="leading-relaxed">
                                No cuentas con botellones de cambio llenos para entregar ahorita. Puedes recoger fijos o cargar más en Planta.
                            </p>
                        </div>

                        <!-- Stepper táctil y resumen unificado -->
                        <div v-else class="space-y-3.5">
                            <div class="p-4 rounded-2xl bg-[#F8F8FC] border border-[#EAE8F2] space-y-2.5">
                                <label class="block text-center text-xs font-bold text-[#4B475C]">
                                    Cantidad de cambios a entregar
                                </label>

                                <div class="flex items-center justify-center gap-4">
                                    <button
                                        type="button"
                                        @click="decrementQty"
                                        :disabled="quantity <= 1"
                                        class="w-12 h-12 rounded-2xl bg-white hover:bg-[#EEF4FE] border border-[#E6E4F0] text-[#1E1545] font-black disabled:opacity-35 transition flex items-center justify-center cursor-pointer active:scale-95"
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
                                            class="no-spinners w-24 text-center text-2xl font-black text-[#1E1545] bg-white border border-[#E6E4F0] rounded-2xl py-2 tabular-nums focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20"
                                        />
                                        <span class="block text-[11px] font-bold text-[#7A758E] mt-1">
                                            {{ quantity === 1 ? 'Cambio' : 'Cambios' }}
                                        </span>
                                    </div>

                                    <button
                                        type="button"
                                        @click="incrementQty"
                                        :disabled="quantity >= truck.exchange_full_available"
                                        class="w-12 h-12 rounded-2xl bg-[#598FEF] hover:bg-[#447AE0] text-white font-black disabled:opacity-35 transition flex items-center justify-center cursor-pointer shadow-sm active:scale-95"
                                        aria-label="Sumar cambio"
                                    >
                                        <Plus class="w-5 h-5" />
                                    </button>
                                </div>

                                <p class="text-[11px] text-center text-[#7A758E]">
                                    Máximo en camión: {{ truck.exchange_full_available }} unidades
                                </p>
                            </div>

                            <!-- Resumen de entrega y cobro -->
                            <div class="p-3.5 rounded-2xl bg-[#EEF4FE]/80 border border-[#C5DAFC] space-y-2 text-xs">
                                <div class="font-bold text-[#1E1545] text-center sm:text-left">
                                    Entregas {{ quantity }} {{ quantity === 1 ? 'lleno' : 'llenos' }} · Recibes {{ quantity }} {{ quantity === 1 ? 'vacío' : 'vacíos' }}
                                </div>
                                <div class="flex items-center justify-between pt-2 border-t border-[#C5DAFC] text-sm font-extrabold text-[#1E1545]">
                                    <span>Total ({{ quantity }} × {{ formatCurrency(unit_price) }})</span>
                                    <span class="text-base font-black text-[#3B76DF] tabular-nums">{{ formatCurrency(exchangeTotalAmount) }} MXN</span>
                                </div>
                            </div>

                            <!-- Calculadora de cambio en efectivo opcional y compacta -->
                            <div>
                                <button
                                    type="button"
                                    @click="showExchangeCashCalculator = !showExchangeCashCalculator"
                                    class="w-full py-2 px-3 rounded-xl text-xs font-bold text-[#5E5A70] hover:text-[#1E1545] hover:bg-[#F4F3FA] transition flex items-center justify-center gap-1.5 cursor-pointer"
                                >
                                    <Wallet class="w-3.5 h-3.5 text-[#4BAF58]" aria-hidden="true" />
                                    <span>{{ showExchangeCashCalculator ? 'Ocultar calculadora de cambio' : 'Calcular cambio en efectivo ($)' }}</span>
                                    <ChevronDown
                                        class="w-3.5 h-3.5 transition-transform"
                                        :class="{ 'rotate-180': showExchangeCashCalculator }"
                                        aria-hidden="true"
                                    />
                                </button>

                                <div v-if="showExchangeCashCalculator" class="mt-2">
                                    <CashTenderControl
                                        v-model="exchangeCashTendered"
                                        :amount-due="exchangeTotalAmount"
                                        compact
                                    />
                                </div>
                            </div>

                            <div
                                v-if="formValidationErrors.length > 0"
                                role="alert"
                                class="p-3 rounded-xl bg-[#FDECF2] border border-[#F9C4D6] text-[#C93266] text-xs font-semibold space-y-1"
                            >
                                <p v-for="(err, idx) in formValidationErrors" :key="idx">{{ err }}</p>
                            </div>

                            <!-- Botón de confirmación sticky al alcance del pulgar -->
                            <div class="sticky bottom-3 z-30 pt-1 pb-[env(safe-area-inset-bottom)]">
                                <button
                                    type="button"
                                    @click="submitDirectOrder"
                                    :disabled="!canSubmitOrder || isExchangeCashInsufficient"
                                    class="w-full py-4 min-h-[54px] rounded-2xl text-base font-extrabold bg-[#4BAF58] hover:bg-[#3D9B4A] text-white active:scale-[0.99] transition shadow-lg shadow-[#4BAF58]/25 flex items-center justify-center gap-2 disabled:opacity-45 disabled:shadow-none cursor-pointer"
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
.no-spinners::-webkit-outer-spin-button,
.no-spinners::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
.no-spinners {
    -moz-appearance: textfield;
}
</style>
