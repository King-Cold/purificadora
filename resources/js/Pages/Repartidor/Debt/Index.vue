<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import CashTenderControl from '@/Components/CashTenderControl.vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { alertWarning } from '@/utils/swal';
import {
    AlertTriangle,
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronRight,
    Droplets,
    HandCoins,
    Minus,
    Plus,
    ReceiptText,
    Search,
    Users,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    customersWithDebt: {
        type: [Object, Array],
        default: () => ({ data: [], total: 0, links: [] }),
    },
    selectedCustomer: {
        type: Object,
        default: null,
    },
    searchTerm: {
        type: String,
        default: '',
    },
});

useAutoRefreshOnFocus(['customersWithDebt', 'selectedCustomer']);

const customerRows = computed(() =>
    Array.isArray(props.customersWithDebt) ? props.customersWithDebt : (props.customersWithDebt?.data || [])
);
const totalDebtors = computed(() =>
    Array.isArray(props.customersWithDebt) ? props.customersWithDebt.length : (props.customersWithDebt?.total ?? customerRows.value.length)
);

const visibleSummary = computed(() =>
    customerRows.value.reduce(
        (acc, c) => {
            acc.amount += Number(c.pending_amount || 0);
            acc.bottles += Number(c.pending_bottles || 0);
            if (c.traffic_light?.color === 'red') acc.redCount += 1;
            return acc;
        },
        { amount: 0, bottles: 0, redCount: 0 }
    )
);

const isPaginatedList = computed(() => totalDebtors.value > customerRows.value.length);

const getCustomerInitials = (customer) => {
    const label = (customer?.nickname || customer?.name || 'C').replace(/["']/g, '').trim();
    const parts = label.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return (label.slice(0, 2) || 'CL').toUpperCase();
};

const page = usePage();
const formError = computed(() => page.props.errors?.debt || null);

// Búsqueda con debounce en vivo + envío inmediato
const searchQuery = ref(props.searchTerm || '');
let searchDebounceTimer = null;

const runDebtSearch = (value) => {
    router.get(
        route('repartidor.debt.index'),
        { q: value?.trim() || undefined },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

watch(searchQuery, (newVal) => {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
        if ((newVal || '').trim() !== (props.searchTerm || '').trim()) {
            runDebtSearch(newVal);
        }
    }, 300);
});

const onSearchSubmit = () => {
    clearTimeout(searchDebounceTimer);
    runDebtSearch(searchQuery.value);
};

const clearSearch = () => {
    clearTimeout(searchDebounceTimer);
    searchQuery.value = '';
    runDebtSearch('');
};

onUnmounted(() => {
    clearTimeout(searchDebounceTimer);
});

// Cliente seleccionado y controles compactos
const activeCustomer = ref(props.selectedCustomer || null);
const showBreakdown = ref(false);
const showNoteInput = ref(false);
const bottlesToSettle = ref(1);
const cashTendered = ref(0);

function roundTwo(num) {
    return Math.round((num + Number.EPSILON) * 100) / 100;
}

const formatMoney = (val) => {
    return Number(val || 0).toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const calculateAmountFor = (bottles) => {
    if (!activeCustomer.value || !activeCustomer.value.charges) return roundTwo(bottles * 15);
    let needed = bottles;
    let sum = 0;
    for (const c of activeCustomer.value.charges) {
        if (needed <= 0) break;
        const availableInCharge = c.unpaid_units || 0;
        const take = Math.min(needed, availableInCharge);
        sum += take * (c.unit_price || 15);
        needed -= take;
    }
    return roundTwo(sum);
};

const selectCustomer = (cust) => {
    activeCustomer.value = cust;
    showBreakdown.value = false;
    showNoteInput.value = false;
    settleForm.notes = '';
    bottlesToSettle.value = Math.min(1, cust.pending_bottles || 1);
    cashTendered.value = calculateAmountFor(bottlesToSettle.value);
};

const clearCustomer = () => {
    activeCustomer.value = null;
    showBreakdown.value = false;
    showNoteInput.value = false;
    bottlesToSettle.value = 1;
    cashTendered.value = 0;
};

if (props.selectedCustomer && props.selectedCustomer.pending_bottles > 0) {
    bottlesToSettle.value = Math.min(1, props.selectedCustomer.pending_bottles || 1);
    cashTendered.value = calculateAmountFor(bottlesToSettle.value);
}

watch(bottlesToSettle, (val) => {
    if (!activeCustomer.value) return;
    const max = Math.max(1, Number(activeCustomer.value.pending_bottles || 1));
    const clamped = Math.max(1, Math.min(max, Number(val || 1)));
    if (clamped !== val) {
        bottlesToSettle.value = clamped;
    }
    cashTendered.value = calculateAmountFor(clamped);
});

const stepBottles = (delta) => {
    if (!activeCustomer.value) return;
    const max = Math.max(1, Number(activeCustomer.value.pending_bottles || 1));
    bottlesToSettle.value = Math.max(1, Math.min(max, Number(bottlesToSettle.value || 1) + delta));
};

const exactAmountToLiquidate = computed(() => calculateAmountFor(bottlesToSettle.value));

const isInsufficientCash = computed(() => {
    return Number(cashTendered.value || 0) < exactAmountToLiquidate.value;
});

const settleForm = useForm({
    bottles_count: 1,
    cash_tendered: 0,
    notes: '',
});

const submitSettle = () => {
    if (!activeCustomer.value) return;
    if (isInsufficientCash.value) {
        alertWarning(`El efectivo recibido ($${formatMoney(cashTendered.value)}) es insuficiente para cubrir los $${formatMoney(exactAmountToLiquidate.value)} requeridos.`);
        return;
    }

    settleForm.bottles_count = bottlesToSettle.value;
    settleForm.cash_tendered = cashTendered.value;

    settleForm.post(route('repartidor.customers.settle-debt', activeCustomer.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            clearCustomer();
        },
    });
};
</script>

<template>
    <Head title="Cobros" />

    <AuthenticatedLayout>
        <template #header>
            <AdminPageHeader
                title="Cobros Pendientes"
                subtitle="Liquida botellones adeudados con sus precios históricos sin generar otro pedido."
                icon="fa-solid fa-hand-holding-dollar"
                accent="amber"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Reparto', href: route('repartidor.dashboard') },
                    { label: 'Cobros' },
                ]"
            />
        </template>

        <div class="bg-[#F4F3F8] min-h-full py-5 sm:py-6 pb-24 md:pb-16">
            <div class="max-w-xl mx-auto px-3.5 sm:px-6 space-y-4">

                <!-- Alerta de error -->
                <div
                    v-if="formError"
                    role="alert"
                    class="p-3.5 rounded-2xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold flex items-center gap-2.5"
                >
                    <AlertTriangle class="w-4 h-4 shrink-0" />
                    <span>{{ formError }}</span>
                </div>

                <!-- ============================================================= -->
                <!-- VISTA 1: RESUMEN + LISTA DE CLIENTES CON ADEUDO               -->
                <!-- ============================================================= -->
                <div v-if="!activeCustomer" class="space-y-3.5">
                    <!-- Resumen compacto (sin recargar) -->
                    <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                        <div class="rounded-2xl border border-[#DCE0F5] bg-white p-3.5 sm:p-4 shadow-[0_1px_2px_rgba(30,21,69,0.03)] flex items-center justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">Clientes</p>
                                <p class="text-xl sm:text-2xl font-extrabold text-[#1E1545] tabular-nums leading-tight mt-0.5">
                                    {{ totalDebtors }}
                                </p>
                                <p class="text-[11px] font-medium text-[#747181] truncate mt-0.5">
                                    {{ visibleSummary.redCount > 0 ? `${visibleSummary.redCount} en límite` : 'Con saldo activo' }}
                                </p>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-[#ECECFB] text-[#5F5DC4] flex items-center justify-center shrink-0">
                                <Users class="w-4 h-4 sm:w-5 sm:h-5" aria-hidden="true" />
                            </div>
                        </div>

                        <div class="rounded-2xl border border-[#F3DFC2] bg-[#FFFDF9] p-3.5 sm:p-4 shadow-[0_1px_2px_rgba(30,21,69,0.03)] flex items-center justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#A65E09] truncate">
                                    {{ isPaginatedList ? 'En esta vista' : 'Por cobrar' }}
                                </p>
                                <p class="text-xl sm:text-2xl font-extrabold text-[#784205] tabular-nums leading-tight mt-0.5 truncate">
                                    ${{ formatMoney(visibleSummary.amount) }}
                                </p>
                                <p class="text-[11px] font-medium text-[#7D6D58] tabular-nums truncate mt-0.5">
                                    {{ visibleSummary.bottles }} {{ visibleSummary.bottles === 1 ? 'botellón' : 'botellones' }}
                                </p>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-[#FFEED1] text-[#B85C00] flex items-center justify-center shrink-0">
                                <HandCoins class="w-4 h-4 sm:w-5 sm:h-5" aria-hidden="true" />
                            </div>
                        </div>
                    </div>

                    <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-4 sm:p-5 space-y-4">
                        <!-- Buscador -->
                        <form @submit.prevent="onSearchSubmit" class="flex items-center gap-2">
                            <div class="relative flex-1">
                                <Search class="w-4 h-4 text-[#8E8A9E] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Buscar por apodo o nombre..."
                                    class="w-full h-11 pl-10 pr-9 text-sm rounded-xl border-[#E6E4F0] bg-[#F8F7FC] focus:bg-white text-[#1E1545] placeholder:text-[#9A96AB] focus:border-[#5F5DC4] focus:ring-[#5F5DC4]/20"
                                />
                                <button
                                    v-if="searchQuery"
                                    type="button"
                                    @click="clearSearch"
                                    aria-label="Limpiar búsqueda"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#9A96AB] hover:text-[#1E1545] p-1 cursor-pointer"
                                >
                                    <X class="w-4 h-4" />
                                </button>
                            </div>
                            <button
                                type="submit"
                                class="hidden sm:inline-flex h-11 px-4 rounded-xl text-xs font-bold bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white transition shrink-0 cursor-pointer items-center"
                            >
                                Buscar
                            </button>
                        </form>

                        <!-- Encabezado de lista -->
                        <div class="flex items-center justify-between gap-2 pt-0.5">
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">
                                    Clientes con saldo
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-[#ECECFB] text-[#5F5DC4] tabular-nums">
                                    {{ totalDebtors }}
                                </span>
                            </div>
                            <span v-if="customerRows.length > 0" class="text-[11px] font-medium text-[#8E8A9E]">
                                Toca para cobrar
                            </span>
                        </div>

                        <!-- Estado vacío -->
                        <div
                            v-if="customerRows.length === 0"
                            class="py-10 px-4 text-center rounded-2xl bg-[#F8F7FC] border border-dashed border-[#E6E4F0] space-y-2"
                        >
                            <div class="w-11 h-11 rounded-2xl bg-[#EEF8EF] text-[#4BAF58] flex items-center justify-center mx-auto">
                                <CheckCircle2 class="w-6 h-6" />
                            </div>
                            <p class="text-sm font-bold text-[#1E1545]">Sin cobros pendientes</p>
                            <p class="text-xs text-[#747181]">
                                {{ searchQuery ? 'No hay coincidencias con tu búsqueda.' : 'Todos tus clientes están al corriente.' }}
                            </p>
                        </div>

                        <!-- Lista en tarjetas compactas -->
                        <div v-else class="space-y-2.5">
                            <button
                                v-for="c in customerRows"
                                :key="c.id"
                                type="button"
                                @click="selectCustomer(c)"
                                class="w-full text-left p-3.5 rounded-2xl border bg-[#FCFBFD] hover:bg-white transition-all flex items-center justify-between gap-3 cursor-pointer group active:scale-[0.99]"
                                :class="c.traffic_light?.color === 'red'
                                    ? 'border-[#F5CDD6] hover:border-[#E8859A]'
                                    : 'border-[#E6E4F0] hover:border-[#C5C3EC]'"
                            >
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div
                                        class="w-10 h-10 rounded-xl flex items-center justify-center text-xs font-extrabold shrink-0 border"
                                        :class="c.traffic_light?.color === 'red'
                                            ? 'bg-[#FCECEF] text-[#C81E42] border-[#F6C8D2]'
                                            : 'bg-[#F4F3FC] text-[#5F5DC4] border-[#DCD9F4]'"
                                    >
                                        {{ getCustomerInitials(c) }}
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <p class="text-sm font-extrabold text-[#1E1545] truncate leading-snug">
                                                {{ c.nickname ? `"${c.nickname}"` : (c.name || 'Cliente') }}
                                            </p>
                                            <span
                                                v-if="c.traffic_light?.color === 'red'"
                                                class="px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-[#FCECEF] text-[#C81E42] border border-[#F6C8D2] shrink-0"
                                            >
                                                Límite
                                            </span>
                                        </div>

                                        <p v-if="c.name && c.nickname" class="text-[11px] text-[#6E6A80] truncate mt-0.5">
                                            {{ c.name }}
                                        </p>

                                        <div class="flex items-center gap-1.5 flex-wrap mt-1.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-[#FDECF2] text-[#C93266] border border-[#F9C4D6] tabular-nums">
                                                <Droplets class="w-3 h-3 text-[#F45288] shrink-0" aria-hidden="true" />
                                                <span>{{ c.pending_bottles }} {{ c.pending_bottles === 1 ? 'botellón' : 'botellones' }}</span>
                                            </span>

                                            <span
                                                v-if="c.charges?.length"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-[#F4F3F8] text-[#5E5A70] border border-[#E6E4F0] tabular-nums"
                                            >
                                                <ReceiptText class="w-3 h-3 text-[#8E8A9E] shrink-0" aria-hidden="true" />
                                                <span>{{ c.charges.length }} {{ c.charges.length === 1 ? 'nota' : 'notas' }}</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <span
                                        class="px-2.5 py-1.5 rounded-xl text-xs sm:text-sm font-extrabold tabular-nums border"
                                        :class="c.traffic_light?.color === 'red'
                                            ? 'bg-[#FCECEF] border-[#F6C8D2] text-[#B91C3C]'
                                            : 'bg-[#FFEED1] border-[#F5C77E] text-[#9A5508]'"
                                    >
                                        ${{ formatMoney(c.pending_amount) }}
                                    </span>
                                    <ChevronRight class="w-4 h-4 text-[#B8B4C8] group-hover:text-[#5F5DC4] transition-colors shrink-0" />
                                </div>
                            </button>
                        </div>

                        <PaginationBar
                            v-if="!Array.isArray(customersWithDebt)"
                            :paginator="customersWithDebt"
                            item-label="clientes"
                        />
                    </section>
                </div>

                <!-- ============================================================= -->
                <!-- VISTA 2: LIQUIDACIÓN ENFOCADA DEL CLIENTE                     -->
                <!-- ============================================================= -->
                <div v-else class="space-y-3.5">
                    <!-- Ficha compacta del cliente -->
                    <section class="bg-white rounded-2xl border border-[#E9E7F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-4 sm:p-5 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#747181] block">
                                    Cliente seleccionado
                                </span>
                                <h2 class="text-lg font-extrabold text-[#1E1545] truncate mt-0.5">
                                    {{ activeCustomer.nickname || activeCustomer.name || activeCustomer.code }}
                                </h2>
                                <p v-if="activeCustomer.name && activeCustomer.nickname" class="text-xs text-[#747181] truncate">
                                    {{ activeCustomer.name }}
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="clearCustomer"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold text-[#747181] hover:text-[#1E1545] bg-[#F4F3F8] hover:bg-[#E9E7F0] transition shrink-0 cursor-pointer"
                            >
                                Cambiar
                            </button>
                        </div>

                        <div class="flex items-center justify-between pt-2.5 border-t border-[#F4F3F8] text-xs">
                            <span class="font-semibold text-[#747181]">
                                Saldo pendiente ({{ activeCustomer.pending_bottles }} u.)
                            </span>
                            <span class="text-base font-black text-[#E82147] tabular-nums">
                                ${{ formatMoney(activeCustomer.pending_amount) }}
                            </span>
                        </div>

                        <!-- Desglose discreto colapsable -->
                        <div v-if="activeCustomer.charges?.length" class="pt-1">
                            <button
                                type="button"
                                @click="showBreakdown = !showBreakdown"
                                class="w-full flex items-center justify-between text-[11px] font-bold text-[#5F5DC4] hover:text-[#1E1545] py-1 cursor-pointer"
                            >
                                <span>
                                    {{ activeCustomer.charges.length }} pedido(s) en detalle
                                </span>
                                <ChevronDown
                                    class="w-3.5 h-3.5 transition-transform"
                                    :class="{ 'rotate-180': showBreakdown }"
                                />
                            </button>

                            <div
                                v-if="showBreakdown"
                                class="mt-2 rounded-xl bg-[#F8F7FC] border border-[#E9E7F0] p-3 divide-y divide-[#E9E7F0] text-xs"
                            >
                                <div
                                    v-for="ch in activeCustomer.charges"
                                    :key="ch.id"
                                    class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2"
                                >
                                    <div>
                                        <span class="font-bold font-mono text-[#1E1545]">{{ ch.order_folio }}</span>
                                        <span class="text-[11px] text-[#747181] block">{{ ch.date }}</span>
                                    </div>
                                    <div class="text-right tabular-nums">
                                        <span class="font-bold text-[#1E1545]">{{ ch.unpaid_units }} u. × ${{ formatMoney(ch.unit_price) }}</span>
                                        <span class="text-[11px] text-[#747181] block">Saldo ${{ formatMoney(ch.remaining_amount) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Formulario minimalista de cobro -->
                    <form
                        @submit.prevent="submitSettle"
                        class="bg-white rounded-2xl border border-[#E9E7F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-4 sm:p-5 space-y-5"
                    >
                        <!-- Paso 1: Cantidad de botellones -->
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-[#747181]">
                                    Botellones a cobrar
                                </span>
                                <button
                                    v-if="activeCustomer.pending_bottles > 1 && bottlesToSettle !== activeCustomer.pending_bottles"
                                    type="button"
                                    @click="bottlesToSettle = activeCustomer.pending_bottles"
                                    class="text-xs font-bold text-[#5F5DC4] hover:underline cursor-pointer"
                                >
                                    Cobrar todos ({{ activeCustomer.pending_bottles }})
                                </button>
                            </div>

                            <div class="flex items-center justify-center gap-4 py-1">
                                <button
                                    type="button"
                                    @click="stepBottles(-1)"
                                    :disabled="bottlesToSettle <= 1"
                                    aria-label="Restar botellón"
                                    class="h-12 w-12 rounded-2xl border border-[#E9E7F0] bg-[#F8F7FC] hover:bg-[#EEEAF7] text-[#1E1545] flex items-center justify-center disabled:opacity-40 transition cursor-pointer"
                                >
                                    <Minus class="w-4 h-4" />
                                </button>

                                <div class="text-center min-w-[76px]">
                                    <span class="text-3xl font-black text-[#1E1545] tabular-nums block leading-none">
                                        {{ bottlesToSettle }}
                                    </span>
                                    <span class="text-[11px] font-medium text-[#747181]">
                                        de {{ activeCustomer.pending_bottles }}
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    @click="stepBottles(1)"
                                    :disabled="bottlesToSettle >= activeCustomer.pending_bottles"
                                    aria-label="Sumar botellón"
                                    class="h-12 w-12 rounded-2xl border border-[#E9E7F0] bg-[#F8F7FC] hover:bg-[#EEEAF7] text-[#1E1545] flex items-center justify-center disabled:opacity-40 transition cursor-pointer"
                                >
                                    <Plus class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <!-- Paso 2: Total + Efectivo -->
                        <div class="pt-4 border-t border-[#F4F3F8] space-y-3.5">
                            <CashTenderControl
                                v-model="cashTendered"
                                :amount-due="exactAmountToLiquidate"
                                label="Efectivo recibido"
                            />
                        </div>

                        <div
                            v-if="Object.keys(settleForm.errors || {}).length > 0"
                            role="alert"
                            class="p-3 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-semibold space-y-1"
                        >
                            <p v-for="(err, key) in settleForm.errors" :key="key">{{ err }}</p>
                        </div>

                        <!-- Nota opcional colapsable -->
                        <div>
                            <button
                                v-if="!showNoteInput"
                                type="button"
                                @click="showNoteInput = true"
                                class="text-xs font-semibold text-[#747181] hover:text-[#1E1545] cursor-pointer"
                            >
                                + Agregar nota opcional
                            </button>
                            <div v-else class="space-y-1">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#747181]">
                                    Nota (opcional)
                                </label>
                                <input
                                    v-model="settleForm.notes"
                                    type="text"
                                    placeholder="Ej. Pagado en efectivo en domicilio"
                                    class="w-full h-10 text-xs rounded-xl border-[#E9E7F0]"
                                />
                            </div>
                        </div>

                        <!-- Acción principal -->
                        <div class="flex items-center gap-2.5 pt-2">
                            <button
                                type="button"
                                @click="clearCustomer"
                                class="h-12 px-4 rounded-xl text-xs font-bold text-[#747181] bg-[#F4F3F8] hover:bg-[#E9E7F0] transition cursor-pointer"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                :disabled="settleForm.processing || isInsufficientCash"
                                class="flex-1 h-12 px-5 rounded-xl font-bold text-sm bg-[#4BAF58] hover:bg-[#3D9B4A] text-white active:scale-[0.99] transition disabled:opacity-50 shadow-sm inline-flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <Check class="w-4 h-4" />
                                <span>
                                    {{ settleForm.processing ? 'Procesando...' : `Confirmar cobro · $${formatMoney(exactAmountToLiquidate)}` }}
                                </span>
                            </button>
                        </div>
                    </form>
                </div>

            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>
