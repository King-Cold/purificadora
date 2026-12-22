<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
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
    MapPin,
    Minus,
    Phone,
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
        <div class="rep-debt-page bg-[#EBF3FA] min-h-full pb-24 md:pb-16">
            <!-- Encabezado sólido marino profundo -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0F2942] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(15,41,66,0.45)]">
                <div class="relative z-10 max-w-xl mx-auto px-4 sm:px-6 pt-4 pb-6 sm:pt-6 sm:pb-7">
                    <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.05em] text-[#7CC4F8]">
                        Reparto · Finanzas en ruta
                    </p>
                    <h1 class="rep-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                        Cobros pendientes
                    </h1>
                </div>
            </header>

            <div class="max-w-xl mx-auto px-3.5 sm:px-6 pt-5 space-y-4">

                <!-- Alerta de error -->
                <div
                    v-if="formError"
                    role="alert"
                    class="p-3.5 rounded-[20px] bg-white border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold flex items-center gap-2.5 shadow-sm"
                >
                    <AlertTriangle class="w-4 h-4 shrink-0" />
                    <span>{{ formError }}</span>
                </div>

                <!-- ============================================================= -->
                <!-- VISTA 1: RESUMEN + LISTA DE CLIENTES CON ADEUDO               -->
                <!-- ============================================================= -->
                <div v-if="!activeCustomer" class="space-y-4">
                    <!-- Resumen compacto con contraste real -->
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-[22px] border border-[#D4E4F4] bg-white p-4 shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] flex items-center justify-between gap-2.5">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Clientes</p>
                                <p class="rep-display text-2xl font-bold text-[#0F2942] tabular-nums leading-tight mt-0.5">
                                    {{ totalDebtors }}
                                </p>
                                <p class="text-[11px] font-semibold truncate mt-0.5" :class="visibleSummary.redCount > 0 ? 'text-[#C91F47]' : 'text-[#64748B]'">
                                    {{ visibleSummary.redCount > 0 ? `${visibleSummary.redCount} en límite` : 'Con saldo activo' }}
                                </p>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <Users class="w-5 h-5" aria-hidden="true" />
                            </div>
                        </div>

                        <div
                            class="rounded-[22px] p-4 shadow-[0_6px_20px_-12px_rgba(15,41,66,0.25)] flex items-center justify-between gap-2.5 transition"
                            :class="visibleSummary.amount > 0
                                ? 'bg-[#0F2942] text-white'
                                : 'bg-white border border-[#D4E4F4] text-[#0F2942]'"
                        >
                            <div class="min-w-0">
                                <p
                                    class="text-[11px] font-bold uppercase tracking-wider truncate"
                                    :class="visibleSummary.amount > 0 ? 'text-[#7CC4F8]' : 'text-[#64748B]'"
                                >
                                    {{ isPaginatedList ? 'En esta vista' : 'Por cobrar' }}
                                </p>
                                <p
                                    class="rep-display text-xl sm:text-2xl font-bold tabular-nums leading-tight mt-0.5 truncate"
                                    :class="visibleSummary.amount > 0 ? 'text-white' : 'text-[#0F2942]'"
                                >
                                    ${{ formatMoney(visibleSummary.amount) }}
                                </p>
                                <p
                                    class="text-[11px] font-medium tabular-nums truncate mt-0.5"
                                    :class="visibleSummary.amount > 0 ? 'text-[#C8E4FA]' : 'text-[#64748B]'"
                                >
                                    {{ visibleSummary.bottles }} {{ visibleSummary.bottles === 1 ? 'botellón' : 'botellones' }}
                                </p>
                            </div>
                            <div
                                class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                                :class="visibleSummary.amount > 0 ? 'bg-[#10B981] text-white shadow-sm' : 'bg-[#EBF4FC] text-[#2B95E0]'"
                            >
                                <HandCoins class="w-5 h-5" aria-hidden="true" />
                            </div>
                        </div>
                    </div>

                    <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] overflow-hidden">
                        <div class="p-4 sm:p-5 space-y-3.5 border-b border-[#EBF3FA]">
                            <!-- Buscador moderno -->
                            <form @submit.prevent="onSearchSubmit" class="flex items-center gap-2">
                                <div class="flex-1 flex items-center gap-2.5 h-11 px-2.5 rounded-2xl bg-[#EBF4FC] border border-[#C5DCF0] focus-within:bg-white focus-within:border-[#2B95E0] focus-within:ring-2 focus-within:ring-[#2B95E0]/20 transition">
                                    <span class="w-7 h-7 rounded-xl bg-white text-[#2B95E0] shadow-sm flex items-center justify-center shrink-0">
                                        <Search class="w-3.5 h-3.5" aria-hidden="true" />
                                    </span>
                                    <input
                                        v-model="searchQuery"
                                        type="text"
                                        aria-label="Buscar cliente por apodo o nombre"
                                        placeholder="Apodo o nombre..."
                                        class="w-full bg-transparent border-0 p-0 text-sm font-semibold text-[#0F2942] placeholder:text-xs placeholder:font-medium placeholder:text-[#7C93AA] focus:ring-0"
                                    />
                                    <button
                                        v-if="searchQuery"
                                        type="button"
                                        @click="clearSearch"
                                        aria-label="Limpiar búsqueda"
                                        class="w-7 h-7 rounded-full bg-white text-[#64748B] hover:text-[#0F2942] shadow-sm flex items-center justify-center shrink-0 cursor-pointer transition"
                                    >
                                        <X class="w-3.5 h-3.5" />
                                    </button>
                                </div>
                                <button
                                    type="submit"
                                    class="rep-display hidden sm:inline-flex h-11 px-5 rounded-full text-xs font-bold bg-[#0F2942] hover:bg-[#173A5C] text-white transition shrink-0 cursor-pointer items-center shadow-sm"
                                >
                                    Buscar
                                </button>
                            </form>

                            <!-- Encabezado de lista -->
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#0F2942]">
                                        Clientes con saldo
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#0F2942] text-white tabular-nums">
                                        {{ totalDebtors }}
                                    </span>
                                </div>
                                <span v-if="customerRows.length > 0" class="text-[11px] font-semibold text-[#2B95E0]">
                                    Toca para cobrar
                                </span>
                            </div>
                        </div>

                        <!-- Estado vacío -->
                        <div
                            v-if="customerRows.length === 0"
                            class="py-10 px-4 text-center bg-[#F4F9FD] space-y-2"
                        >
                            <div class="w-11 h-11 rounded-2xl bg-[#10B981] text-white flex items-center justify-center mx-auto shadow-sm">
                                <CheckCircle2 class="w-6 h-6" />
                            </div>
                            <p class="rep-display text-sm font-bold text-[#0F2942]">Sin cobros pendientes</p>
                            <p class="text-xs text-[#64748B]">
                                {{ searchQuery ? 'No hay coincidencias con tu búsqueda.' : 'Todos tus clientes están al corriente.' }}
                            </p>
                        </div>

                        <!-- Lista en tarjetas limpias y de alto contraste -->
                        <div v-else class="p-3.5 sm:p-4 space-y-2.5 bg-[#F4F9FD]">
                            <button
                                v-for="c in customerRows"
                                :key="c.id"
                                type="button"
                                @click="selectCustomer(c)"
                                class="w-full text-left p-3.5 rounded-2xl border bg-white hover:bg-[#FCFDFE] shadow-[0_2px_8px_rgba(15,41,66,0.05)] transition flex items-center justify-between gap-3 cursor-pointer group active:scale-[0.99]"
                                :class="c.traffic_light?.color === 'red'
                                    ? 'border-[#F0BAC7] hover:border-[#C91F47]'
                                    : 'border-[#D4E4F4] hover:border-[#2B95E0]'"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <p class="rep-display text-[15px] font-bold text-[#0F2942] leading-snug break-words">
                                            {{ c.nickname || c.name || 'Cliente' }}
                                        </p>
                                        <span
                                            v-if="c.traffic_light?.color === 'red'"
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#C91F47] text-white shrink-0"
                                        >
                                            Límite
                                        </span>
                                    </div>

                                    <p v-if="c.name && c.nickname" class="text-xs text-[#64748B] leading-snug break-words mt-0.5">
                                        {{ c.name }}
                                    </p>

                                    <div class="flex items-center gap-1.5 flex-wrap mt-2 text-[11px] font-semibold text-[#475569] tabular-nums">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#EBF4FC] text-[#0F2942]">
                                            <Droplets class="w-3 h-3 text-[#2B95E0] shrink-0" aria-hidden="true" />
                                            <span>{{ c.pending_bottles }} {{ c.pending_bottles === 1 ? 'botellón' : 'botellones' }}</span>
                                        </span>
                                        <span v-if="c.charges?.length" class="text-[#94A3B8]">·</span>
                                        <span v-if="c.charges?.length" class="inline-flex items-center gap-1 text-[#64748B]">
                                            <ReceiptText class="w-3 h-3 shrink-0" aria-hidden="true" />
                                            <span>{{ c.charges.length }} {{ c.charges.length === 1 ? 'nota' : 'notas' }}</span>
                                        </span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <div class="text-right">
                                        <span
                                            class="rep-display block text-base font-bold tabular-nums leading-tight"
                                            :class="c.traffic_light?.color === 'red' ? 'text-[#C91F47]' : 'text-[#0F2942]'"
                                        >
                                            ${{ formatMoney(c.pending_amount) }}
                                        </span>
                                        <span class="text-[10px] font-bold text-[#10B981] uppercase tracking-wider block mt-0.5">
                                            Cobrar
                                        </span>
                                    </div>
                                    <ChevronRight class="w-4 h-4 text-[#2B95E0] group-hover:translate-x-0.5 transition shrink-0" />
                                </div>
                            </button>
                        </div>

                        <div v-if="!Array.isArray(customersWithDebt)" class="px-4 py-3.5 bg-white border-t border-[#EBF3FA]">
                            <PaginationBar
                                :paginator="customersWithDebt"
                                item-label="clientes"
                                theme="repartidor"
                            />
                        </div>
                    </section>
                </div>

                <!-- ============================================================= -->
                <!-- VISTA 2: LIQUIDACIÓN ENFOCADA DEL CLIENTE                     -->
                <!-- ============================================================= -->
                <div v-else class="space-y-3.5">
                    <!-- Ficha compacta del cliente -->
                    <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] p-4 sm:p-5 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#2B95E0] block">
                                    Cliente seleccionado
                                </span>
                                <h2 class="rep-display text-lg font-bold text-[#0F2942] leading-tight break-words mt-0.5">
                                    {{ activeCustomer.nickname || activeCustomer.name || activeCustomer.code }}
                                </h2>
                                <p v-if="activeCustomer.name && activeCustomer.nickname" class="text-xs text-[#64748B] leading-snug break-words mt-0.5">
                                    {{ activeCustomer.name }}
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="clearCustomer"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold text-[#0F2942] bg-[#EBF4FC] hover:bg-[#DCEAF7] border border-[#BFD6EC] transition shrink-0 cursor-pointer"
                            >
                                Cambiar
                            </button>
                        </div>

                        <div
                            v-if="activeCustomer.phone || (activeCustomer.maps_is_exact && activeCustomer.maps_url)"
                            class="flex items-center gap-2 flex-wrap"
                        >
                            <a
                                v-if="activeCustomer.phone"
                                :href="`tel:${activeCustomer.phone}`"
                                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full bg-[#2B95E0] hover:bg-[#1E7CC2] text-white text-xs font-bold shadow-sm transition"
                            >
                                <Phone class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>Llamar</span>
                            </a>
                            <a
                                v-if="activeCustomer.maps_is_exact && activeCustomer.maps_url"
                                :href="activeCustomer.maps_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white text-xs font-bold shadow-sm transition"
                            >
                                <MapPin class="w-3.5 h-3.5 text-[#7CC4F8]" aria-hidden="true" />
                                <span>Ver en Maps</span>
                            </a>
                        </div>

                        <div class="flex items-center justify-between pt-3 border-t border-[#EBF3FA] text-xs">
                            <span class="font-bold text-[#475569]">
                                Saldo pendiente ({{ activeCustomer.pending_bottles }} u.)
                            </span>
                            <span class="rep-display text-lg font-bold text-[#C91F47] tabular-nums">
                                ${{ formatMoney(activeCustomer.pending_amount) }}
                            </span>
                        </div>

                        <!-- Desglose discreto colapsable -->
                        <div v-if="activeCustomer.charges?.length" class="pt-1">
                            <button
                                type="button"
                                @click="showBreakdown = !showBreakdown"
                                class="w-full flex items-center justify-between text-xs font-bold text-[#2B95E0] hover:text-[#0F2942] py-1 cursor-pointer transition"
                            >
                                <span>
                                    {{ activeCustomer.charges.length }} pedido(s) en detalle
                                </span>
                                <ChevronDown
                                    class="w-4 h-4 transition-transform"
                                    :class="{ 'rotate-180': showBreakdown }"
                                />
                            </button>

                            <div
                                v-if="showBreakdown"
                                class="mt-2 rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-3 divide-y divide-[#E6F1FA] text-xs"
                            >
                                <div
                                    v-for="ch in activeCustomer.charges"
                                    :key="ch.id"
                                    class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2"
                                >
                                    <div>
                                        <span class="font-bold font-mono text-[#0F2942]">{{ ch.order_folio }}</span>
                                        <span class="text-[11px] text-[#64748B] block">{{ ch.date }}</span>
                                    </div>
                                    <div class="text-right tabular-nums">
                                        <span class="font-bold text-[#0F2942]">{{ ch.unpaid_units }} u. × ${{ formatMoney(ch.unit_price) }}</span>
                                        <span class="text-[11px] text-[#64748B] block">Saldo ${{ formatMoney(ch.remaining_amount) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Formulario limpio de cobro -->
                    <form
                        @submit.prevent="submitSettle"
                        class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] p-4 sm:p-5 space-y-4"
                    >
                        <!-- Paso 1: Cantidad de botellones -->
                        <div class="p-4 rounded-2xl bg-[#EBF4FC] border border-[#C5DCF0] space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-[#0F2942]">
                                    Botellones a cobrar
                                </span>
                                <button
                                    v-if="activeCustomer.pending_bottles > 1 && bottlesToSettle !== activeCustomer.pending_bottles"
                                    type="button"
                                    @click="bottlesToSettle = activeCustomer.pending_bottles"
                                    class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#2B95E0] hover:bg-[#1E7EC4] text-white cursor-pointer transition"
                                >
                                    Cobrar todos ({{ activeCustomer.pending_bottles }})
                                </button>
                            </div>

                            <div class="flex items-center justify-center gap-5">
                                <button
                                    type="button"
                                    @click="stepBottles(-1)"
                                    :disabled="bottlesToSettle <= 1"
                                    aria-label="Restar botellón"
                                    class="h-11 w-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white flex items-center justify-center disabled:opacity-35 transition cursor-pointer shadow-sm"
                                >
                                    <Minus class="w-4 h-4" />
                                </button>

                                <div class="text-center min-w-[76px]">
                                    <span class="rep-display text-4xl font-bold text-[#0F2942] tabular-nums block leading-none">
                                        {{ bottlesToSettle }}
                                    </span>
                                    <span class="text-[11px] font-semibold text-[#475569] mt-1 block">
                                        de {{ activeCustomer.pending_bottles }}
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    @click="stepBottles(1)"
                                    :disabled="bottlesToSettle >= activeCustomer.pending_bottles"
                                    aria-label="Sumar botellón"
                                    class="h-11 w-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white flex items-center justify-center disabled:opacity-35 transition cursor-pointer shadow-sm"
                                >
                                    <Plus class="w-4 h-4" />
                                </button>
                            </div>
                        </div>

                        <!-- Paso 2: Total + Efectivo -->
                        <CashTenderControl
                            v-model="cashTendered"
                            :amount-due="exactAmountToLiquidate"
                            label="Efectivo recibido"
                            theme="repartidor"
                        />

                        <div
                            v-if="Object.keys(settleForm.errors || {}).length > 0"
                            role="alert"
                            class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                        >
                            <p v-for="(err, key) in settleForm.errors" :key="key">{{ err }}</p>
                        </div>

                        <!-- Nota opcional colapsable -->
                        <div>
                            <button
                                v-if="!showNoteInput"
                                type="button"
                                @click="showNoteInput = true"
                                class="text-xs font-bold text-[#2B95E0] hover:text-[#0F2942] cursor-pointer transition"
                            >
                                + Agregar nota opcional
                            </button>
                            <div v-else class="space-y-1.5">
                                <label class="block text-xs font-bold text-[#0F2942]">
                                    Nota (opcional)
                                </label>
                                <input
                                    v-model="settleForm.notes"
                                    type="text"
                                    placeholder="Ej. Pagado en efectivo en domicilio"
                                    class="w-full h-11 px-3.5 text-sm text-[#0F2942] bg-[#F4F9FD] focus:bg-white rounded-2xl border border-[#BFD6EC] focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20 placeholder:text-xs placeholder:text-[#7C93AA]"
                                />
                            </div>
                        </div>

                        <!-- Acción principal -->
                        <div class="flex items-center gap-2.5 pt-2 border-t border-[#EBF3FA]">
                            <button
                                type="button"
                                @click="clearCustomer"
                                class="h-12 px-5 rounded-full text-xs sm:text-sm font-bold text-[#0F2942] bg-white hover:bg-[#EBF4FC] border border-[#BFD6EC] shadow-sm transition cursor-pointer"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                :disabled="settleForm.processing || isInsufficientCash"
                                class="rep-display flex-1 h-12 px-5 rounded-full font-bold text-sm bg-[#10B981] hover:bg-[#059669] text-white active:scale-[0.99] transition disabled:opacity-50 shadow-sm inline-flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <Check class="w-4 h-4" />
                                <span>
                                    {{ settleForm.processing ? 'Procesando...' : `Confirmar · $${formatMoney(exactAmountToLiquidate)}` }}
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

<style scoped>
.rep-debt-page {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.rep-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
</style>
