<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import CashTenderControl from '@/Components/CashTenderControl.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { computed, ref, watch } from 'vue';
import {
    AlertTriangle,
    ArrowUpRight,
    CheckCircle2,
    ChevronDown,
    ChevronUp,
    Coins,
    HandCoins,
    Minus,
    Phone,
    Plus,
    Receipt,
    Search,
    Users,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    debtors: {
        type: Object,
        required: true,
    },
    selectedCustomer: {
        type: Object,
        default: null,
    },
    summary: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ q: '', status: 'all' }),
    },
});

useAutoRefreshOnFocus(['debtors', 'selectedCustomer', 'summary']);

const page = usePage();
const formError = computed(() => page.props.errors?.debt || null);
const debtorRows = computed(() => props.debtors?.data || []);

const searchQuery = ref(props.filters?.q || '');
const statusFilter = ref(props.filters?.status || 'all');

const applyFilters = () => {
    router.get(
        route('admin.debt.index'),
        {
            q: searchQuery.value || undefined,
            status: statusFilter.value !== 'all' ? statusFilter.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const clearFilters = () => {
    searchQuery.value = '';
    statusFilter.value = 'all';
    applyFilters();
};

const formatCurrency = (val) => {
    return Number(val || 0).toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

// Modal de cobro / liquidación
const activeCustomer = ref(props.selectedCustomer || null);
const bottlesToSettle = ref(1);
const cashTendered = ref(0);

const calculateAmountFor = (cust, bottles) => {
    if (!cust || !cust.charges || cust.charges.length === 0) return Number(bottles || 0) * 15;
    let needed = Number(bottles || 0);
    let sum = 0;
    for (const c of cust.charges) {
        if (needed <= 0) break;
        const availableInCharge = Number(c.unpaid_units || 0);
        const take = Math.min(needed, availableInCharge);
        sum += take * Number(c.unit_price || 15);
        needed -= take;
    }
    return Math.round((sum + Number.EPSILON) * 100) / 100;
};

const openSettleModal = (cust) => {
    activeCustomer.value = cust;
    bottlesToSettle.value = Math.min(1, Number(cust.pending_bottles || 1)) || 1;
    cashTendered.value = calculateAmountFor(cust, bottlesToSettle.value);
    settleForm.notes = 'Pago de adeudo en oficina / planta';
    settleForm.clearErrors();
};

if (props.selectedCustomer && props.selectedCustomer.pending_bottles > 0) {
    bottlesToSettle.value = Math.min(1, Number(props.selectedCustomer.pending_bottles || 1)) || 1;
    cashTendered.value = calculateAmountFor(props.selectedCustomer, bottlesToSettle.value);
}

watch(bottlesToSettle, (val) => {
    if (!activeCustomer.value) return;
    const maxB = Number(activeCustomer.value.pending_bottles || 1);
    const clamped = Math.max(1, Math.min(maxB, Number(val || 1)));
    if (clamped !== val) {
        bottlesToSettle.value = clamped;
    }
    cashTendered.value = calculateAmountFor(activeCustomer.value, clamped);
});

const exactAmountToLiquidate = computed(() => {
    return calculateAmountFor(activeCustomer.value, bottlesToSettle.value);
});

const isInsufficientCash = computed(() => {
    return Number(cashTendered.value || 0) < exactAmountToLiquidate.value;
});

const settleForm = useForm({
    bottles_count: 1,
    cash_tendered: 0,
    notes: 'Pago de adeudo en oficina / planta',
});

const closeSettleModal = () => {
    activeCustomer.value = null;
    settleForm.clearErrors();
};

const submitSettle = () => {
    if (!activeCustomer.value || settleForm.processing || isInsufficientCash.value) return;
    settleForm.bottles_count = Number(bottlesToSettle.value || 1);
    settleForm.cash_tendered = Number(cashTendered.value || 0);

    settleForm.post(route('admin.debt.settle', activeCustomer.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            closeSettleModal();
        },
    });
};

const expandedDetails = ref({});

const toggleDetails = (customerId) => {
    expandedDetails.value = {
        ...expandedDetails.value,
        [customerId]: !expandedDetails.value[customerId],
    };
};

const shortTrafficLabel = (cust) => {
    const pending = Number(cust?.pending_bottles || 0);
    const limit = Number(props.summary?.debt_limit_bottles || 0);
    if (limit > 0) {
        return cust?.traffic_light?.color === 'red'
            ? `Límite · ${pending}/${limit} u.`
            : `${pending}/${limit} u.`;
    }
    return `${pending} ${pending === 1 ? 'botellón' : 'botellones'}`;
};

const stepBottlesToSettle = (delta) => {
    if (!activeCustomer.value) return;
    const maxB = Number(activeCustomer.value.pending_bottles || 1);
    const current = Number(bottlesToSettle.value || 1);
    bottlesToSettle.value = Math.max(1, Math.min(maxB, current + delta));
};

const trafficBadge = (color) => {
    if (color === 'red') return 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]';
    if (color === 'yellow') return 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]';
    return 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]';
};

const getCustomerInitials = (cust) => {
    const text = (cust?.nickname && cust.nickname.trim()) || (cust?.name && cust.name.trim()) || 'C';
    const parts = text.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return text.slice(0, 2).toUpperCase();
};

const getAvatarClasses = (color) => {
    if (color === 'red') return 'bg-[#FDECF2] text-[#C93266] border border-[#F9C4D6]';
    return 'bg-[#FFEED1] text-[#9A5508] border border-[#F3DFC2]';
};
</script>

<template>
    <Head title="Adeudos - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Cartera de Adeudos"
                subtitle="Seguimiento claro de saldos pendientes y liquidación en oficina."
                :icon-component="HandCoins"
                accent="amber"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Adeudos' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('admin.customers.index')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-[#F8F7FC] text-[#1E1545] border border-[#E6E4F0] text-xs sm:text-sm font-semibold shadow-sm transition"
                    >
                        <Users class="w-4 h-4 text-[#598FEF]" />
                        <span>Directorio de clientes</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="bg-[#F8F7FC] min-h-full py-5 sm:py-7">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-5">

                <div
                    v-if="formError"
                    class="p-4 rounded-2xl bg-[#FDECF2] border border-[#F9C4D6] text-[#C93266] flex items-center gap-3 text-xs sm:text-sm font-semibold"
                    role="alert"
                >
                    <AlertTriangle class="w-5 h-5 text-[#F45288] shrink-0" />
                    <span>{{ formError }}</span>
                </div>

                <!-- KPIs LIMPIOS DE CARTERA -->
                <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-2xl border border-[#E6E4F0] bg-white px-5 py-4 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">Total por cobrar</p>
                            <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold tracking-tight text-[#1E1545] tabular-nums leading-none">
                                ${{ formatCurrency(summary.total_receivable) }}
                            </p>
                        </div>
                        <span class="h-11 w-11 rounded-xl bg-[#FFEED1] text-[#E88300] flex items-center justify-center shrink-0">
                            <Coins class="w-5 h-5" />
                        </span>
                    </div>

                    <div class="rounded-2xl border border-[#E6E4F0] bg-white px-5 py-4 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">Clientes con saldo</p>
                            <p class="mt-1.5 text-2xl sm:text-[28px] font-extrabold tracking-tight text-[#1E1545] tabular-nums leading-none">
                                {{ summary.debtors_count }}
                            </p>
                        </div>
                        <span class="h-11 w-11 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                            <Users class="w-5 h-5" />
                        </span>
                    </div>

                    <div class="rounded-2xl border border-[#E6E4F0] bg-white px-5 py-4 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">En límite rojo</p>
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-[#F4F3F8] text-[#6B677C] tabular-nums">
                                    ≥ {{ summary.debt_limit_bottles }} u.
                                </span>
                            </div>
                            <p
                                class="mt-1.5 text-2xl sm:text-[28px] font-extrabold tracking-tight tabular-nums leading-none"
                                :class="summary.red_limit_count > 0 ? 'text-[#C93266]' : 'text-[#1E1545]'"
                            >
                                {{ summary.red_limit_count }}
                            </p>
                        </div>
                        <span
                            class="h-11 w-11 rounded-xl flex items-center justify-center shrink-0"
                            :class="summary.red_limit_count > 0 ? 'bg-[#FDECF2] text-[#F45288]' : 'bg-[#EEF8EF] text-[#4BAF58]'"
                        >
                            <AlertTriangle v-if="summary.red_limit_count > 0" class="w-5 h-5" />
                            <CheckCircle2 v-else class="w-5 h-5" />
                        </span>
                    </div>
                </section>

                <!-- LISTADO LIMPIO DE DEUDORES -->
                <section class="rounded-2xl border border-[#E6E4F0] bg-white shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-[#F0EEF7] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-[#FFEED1] text-[#E88300] flex items-center justify-center shrink-0">
                                <HandCoins class="w-4 h-4" />
                            </div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-[#1E1545]">Clientes con adeudo</h2>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#F4F3F8] text-[#5B5670] border border-[#E4E1EE] tabular-nums">
                                    {{ debtors.total ?? debtorRows.length }}
                                </span>
                            </div>
                        </div>

                        <form @submit.prevent="applyFilters" class="flex flex-wrap items-center gap-2">
                            <div class="relative flex-1 sm:flex-initial">
                                <Search class="w-3.5 h-3.5 text-[#8A859D] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Nombre, apodo, código o tel..."
                                    class="h-10 pl-8 pr-3 text-xs rounded-xl border-[#E4E1EE] bg-[#F8F7FC] focus:bg-white text-[#1E1545] placeholder-[#8A859D] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20 w-full sm:w-64 transition"
                                />
                            </div>

                            <select
                                v-model="statusFilter"
                                @change="applyFilters"
                                class="h-10 text-xs font-semibold rounded-xl border-[#E4E1EE] bg-[#F8F7FC] focus:bg-white text-[#1E1545] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20 transition"
                            >
                                <option value="all">Todos los estados</option>
                                <option value="red">Límite alcanzado (Rojo)</option>
                                <option value="yellow">Con adeudo (Amarillo)</option>
                            </select>

                            <button
                                type="submit"
                                class="h-10 px-4 rounded-xl bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white text-xs font-semibold shadow-sm transition cursor-pointer"
                            >
                                Buscar
                            </button>

                            <button
                                v-if="searchQuery || statusFilter !== 'all'"
                                type="button"
                                @click="clearFilters"
                                class="h-10 px-3 rounded-xl bg-[#FDECF2] hover:bg-[#FCE0EA] text-[#C93266] border border-[#F9C4D6] text-xs font-semibold transition cursor-pointer"
                            >
                                Limpiar
                            </button>
                        </form>
                    </div>

                    <div v-if="debtorRows.length === 0" class="py-14 px-6 text-center space-y-2.5">
                        <div class="h-12 w-12 rounded-2xl bg-[#EEF8EF] text-[#4BAF58] flex items-center justify-center mx-auto border border-[#CBE6CF]">
                            <CheckCircle2 class="w-6 h-6" />
                        </div>
                        <p class="text-sm font-bold text-[#1E1545]">Sin adeudos pendientes con los filtros seleccionados</p>
                        <p class="text-xs text-[#7D7890]">Todos los clientes mostrados están al día con sus pagos.</p>
                    </div>

                    <div v-else class="divide-y divide-[#F0EEF7]">
                        <article
                            v-for="c in debtorRows"
                            :key="c.id"
                            class="px-5 sm:px-6 py-4 hover:bg-[#F8F7FC]/75 transition-colors"
                        >
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3.5">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div
                                        class="h-10 w-10 rounded-xl flex items-center justify-center font-bold text-xs shrink-0 tracking-wide"
                                        :class="getAvatarClasses(c.traffic_light?.color)"
                                    >
                                        {{ getCustomerInitials(c) }}
                                    </div>

                                    <div class="min-w-0 space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <Link
                                                :href="route('admin.customers.show', c.id)"
                                                class="text-sm font-bold text-[#1E1545] hover:text-[#5F5DC4] transition truncate"
                                            >
                                                {{ c.nickname ? `"${c.nickname}"` : (c.name || 'Cliente particular') }}
                                            </Link>
                                            <span v-if="c.name && c.nickname" class="text-xs text-[#7D7890] truncate">
                                                · {{ c.name }}
                                            </span>
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[11px] font-semibold border tabular-nums shrink-0"
                                                :class="trafficBadge(c.traffic_light?.color)"
                                            >
                                                {{ shortTrafficLabel(c) }}
                                            </span>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-[#7D7890] tabular-nums">
                                            <span class="font-medium text-[#5B5670]">{{ c.code }}</span>
                                            <span v-if="c.phone" class="inline-flex items-center gap-1">
                                                <span>·</span>
                                                <Phone class="w-3 h-3 text-[#8A859D]" />
                                                <span>{{ c.phone }}</span>
                                            </span>
                                            <template v-if="(c.charges || []).length > 0">
                                                <span>·</span>
                                                <button
                                                    type="button"
                                                    @click="toggleDetails(c.id)"
                                                    class="inline-flex items-center gap-1 font-semibold text-[#598FEF] hover:text-[#3B76DF] transition cursor-pointer"
                                                >
                                                    <span>
                                                        {{ c.charges.length }} {{ c.charges.length === 1 ? 'pedido pendiente' : 'pedidos pendientes' }}
                                                    </span>
                                                    <ChevronUp v-if="expandedDetails[c.id]" class="w-3.5 h-3.5" />
                                                    <ChevronDown v-else class="w-3.5 h-3.5" />
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between md:justify-end gap-3 shrink-0 pl-13 sm:pl-14 md:pl-0">
                                    <div class="text-left md:text-right tabular-nums pr-1">
                                        <p class="text-base font-extrabold text-[#C93266] leading-tight">
                                            ${{ formatCurrency(c.pending_amount) }}
                                        </p>
                                    </div>

                                    <Link
                                        :href="route('admin.customers.show', c.id)"
                                        class="h-9 px-3 rounded-xl bg-[#F4F3F8] hover:bg-[#ECECFB] border border-[#E4E1EE] hover:border-[#DCD9F4] text-[#5B5670] hover:text-[#5F5DC4] text-xs font-semibold inline-flex items-center gap-1 transition"
                                    >
                                        <span>Ver ficha</span>
                                        <ArrowUpRight class="w-3.5 h-3.5" />
                                    </Link>

                                    <button
                                        type="button"
                                        @click="openSettleModal(c)"
                                        class="h-9 px-4 rounded-xl bg-[#4BAF58] hover:bg-[#3D9B4A] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-sm transition cursor-pointer"
                                    >
                                        <HandCoins class="w-3.5 h-3.5" />
                                        <span>Cobrar</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Desglose compacto bajo demanda -->
                            <div
                                v-if="expandedDetails[c.id] && (c.charges || []).length > 0"
                                class="mt-3 md:ml-13 rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] px-3.5 py-2.5 flex flex-wrap items-center gap-2 text-xs"
                            >
                                <span
                                    v-for="ch in c.charges"
                                    :key="ch.id"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E4E1EE] text-[#1E1545] font-semibold tabular-nums"
                                >
                                    <Receipt class="w-3.5 h-3.5 text-[#598FEF]" />
                                    <span>{{ ch.order_folio }}</span>
                                    <span class="text-[#7D7890] font-normal">· {{ ch.unpaid_units }} u.</span>
                                    <span class="text-[#C93266]">(${{ formatCurrency(ch.remaining_amount) }})</span>
                                </span>
                            </div>
                        </article>
                    </div>

                    <div v-if="debtors.total > 0" class="px-4 py-2 sm:px-6 bg-[#F8F7FC] border-t border-[#F0EEF7]">
                        <PaginationBar :paginator="debtors" item-label="clientes con adeudo" />
                    </div>
                </section>
            </div>
        </div>

        <!-- MODAL: LIQUIDAR ADEUDO EN OFICINA -->
        <div
            v-if="activeCustomer"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1E1545]/45 backdrop-blur-[2px]"
            @click.self="closeSettleModal"
        >
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-[#E6E4F0] space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-[#F0EEF7] pb-3.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <div
                            class="h-10 w-10 rounded-xl flex items-center justify-center font-bold text-xs shrink-0"
                            :class="getAvatarClasses(activeCustomer.traffic_light?.color)"
                        >
                            {{ getCustomerInitials(activeCustomer) }}
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-[#1E1545] truncate">
                                Cobrar adeudo · {{ activeCustomer.nickname || activeCustomer.name || activeCustomer.code }}
                            </h3>
                            <p class="text-xs text-[#7D7890] tabular-nums">
                                Adeudo total: {{ activeCustomer.pending_bottles }} {{ activeCustomer.pending_bottles === 1 ? 'botellón' : 'botellones' }} (${{ formatCurrency(activeCustomer.pending_amount) }})
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="closeSettleModal" class="h-8 w-8 rounded-lg flex items-center justify-center text-[#7D7890] hover:text-[#1E1545] hover:bg-[#F4F3F8] transition cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div v-if="activeCustomer.pending_bottles <= 0" class="py-6 text-center space-y-2">
                    <CheckCircle2 class="w-8 h-8 text-[#4BAF58] mx-auto" />
                    <p class="text-sm font-bold text-[#1E1545]">Este cliente ya está al corriente</p>
                    <button
                        type="button"
                        @click="closeSettleModal"
                        class="h-9 px-4 rounded-xl bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white text-xs font-bold cursor-pointer transition"
                    >
                        Cerrar
                    </button>
                </div>

                <template v-else>
                    <div class="bg-[#F8F7FC] rounded-xl p-3.5 border border-[#EAE8F2] divide-y divide-[#ECEAF3] text-xs">
                        <div
                            v-for="ch in activeCustomer.charges"
                            :key="ch.id"
                            class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2"
                        >
                            <div>
                                <span class="font-bold text-[#1E1545]">{{ ch.order_folio }}</span>
                                <span class="text-[11px] text-[#7D7890] block">{{ ch.date }}</span>
                            </div>
                            <div class="text-right tabular-nums">
                                <span class="font-bold text-[#1E1545]">{{ ch.unpaid_units }} u. × ${{ formatCurrency(ch.unit_price) }}</span>
                                <span class="text-[11px] text-[#7D7890] block">Saldo: ${{ formatCurrency(ch.remaining_amount) }}</span>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="submitSettle" class="space-y-3.5 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#6B677C] mb-1.5">Botellones a liquidar *</label>
                                <div class="flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="stepBottlesToSettle(-1)"
                                        :disabled="bottlesToSettle <= 1"
                                        class="w-10 h-11 rounded-xl border border-[#E4E1EE] bg-[#F8F7FC] hover:bg-[#ECEAF3] text-[#1E1545] flex items-center justify-center disabled:opacity-40 cursor-pointer shrink-0 transition"
                                        aria-label="Disminuir"
                                    >
                                        <Minus class="w-4 h-4" />
                                    </button>
                                    <input
                                        v-model.number="bottlesToSettle"
                                        type="number"
                                        min="1"
                                        :max="activeCustomer.pending_bottles"
                                        required
                                        class="no-spinners w-full h-11 text-base font-extrabold text-center text-[#1E1545] tabular-nums rounded-xl border-[#E4E1EE] bg-[#F8F7FC] focus:bg-white focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20"
                                    />
                                    <button
                                        type="button"
                                        @click="stepBottlesToSettle(1)"
                                        :disabled="bottlesToSettle >= activeCustomer.pending_bottles"
                                        class="w-10 h-11 rounded-xl border border-[#E4E1EE] bg-[#F8F7FC] hover:bg-[#ECEAF3] text-[#1E1545] flex items-center justify-center disabled:opacity-40 cursor-pointer shrink-0 transition"
                                        aria-label="Aumentar"
                                    >
                                        <Plus class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                            <div class="rounded-xl bg-[#EEF8EF] border border-[#CBE6CF] p-3 flex flex-col justify-center">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#2F7D39]">Importe exacto</span>
                                <span class="text-xl font-extrabold text-[#1E1545] tabular-nums mt-0.5">${{ formatCurrency(exactAmountToLiquidate) }}</span>
                            </div>
                        </div>

                        <CashTenderControl
                            v-model="cashTendered"
                            :amount-due="exactAmountToLiquidate"
                            label="Efectivo recibido ($) *"
                            compact
                        />

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-[#6B677C] mb-1">Observación</label>
                            <input
                                v-model="settleForm.notes"
                                type="text"
                                class="w-full h-10 text-xs rounded-xl border-[#E4E1EE] bg-[#F8F7FC] focus:bg-white focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20"
                            />
                        </div>

                        <div
                            v-if="Object.keys(settleForm.errors || {}).length > 0"
                            role="alert"
                            class="p-3 rounded-xl bg-[#FDECF2] border border-[#F9C4D6] text-[#C93266] text-xs font-semibold space-y-1"
                        >
                            <p v-for="(err, key) in settleForm.errors" :key="key">{{ err }}</p>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-[#F0EEF7]">
                            <button
                                type="button"
                                @click="closeSettleModal"
                                class="h-10 px-4 rounded-xl text-xs font-semibold text-[#6B677C] bg-[#F4F3F8] hover:bg-[#ECEAF3] border border-[#E4E1EE] transition cursor-pointer"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                :disabled="settleForm.processing || isInsufficientCash"
                                class="h-10 px-5 rounded-xl bg-[#4BAF58] hover:bg-[#3D9B4A] text-white text-xs font-bold shadow-sm transition cursor-pointer disabled:opacity-50"
                            >
                                {{ settleForm.processing ? 'Registrando...' : 'Confirmar cobro' }}
                            </button>
                        </div>
                    </form>
                </template>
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
