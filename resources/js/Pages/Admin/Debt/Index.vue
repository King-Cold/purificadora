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
    if (color === 'red') return 'bg-[#C91F47] text-white border-transparent';
    return 'bg-[#F4F9FD] text-[#0B1F3A] border-[#BFD6EC]';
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
    if (color === 'red') return 'bg-[#C91F47] text-white shadow-sm';
    return 'bg-[#0B1F3A] text-white shadow-sm';
};
</script>

<template>
    <Head title="Adeudos - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Cartera de Adeudos"
                :icon-component="HandCoins"
                accent="indigo"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Adeudos' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('admin.customers.index')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white/15 sm:bg-white hover:bg-white/25 sm:hover:bg-[#F4F9FD] text-white sm:text-[#0B1F3A] border border-white/20 sm:border-[#D4E4F4] text-xs sm:text-sm font-bold shadow-sm transition"
                    >
                        <Users class="w-4 h-4 text-[#7CC4F8] sm:text-[#4F46E5]" />
                        <span>Directorio</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="bg-[#EBF3FA] min-h-full py-5">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-3.5 sm:px-6 lg:px-8 space-y-4">

                <div
                    v-if="formError"
                    class="p-3.5 rounded-[20px] bg-white border border-[#F0BAC7] text-[#C91F47] flex items-center gap-3 text-xs sm:text-sm font-semibold shadow-sm"
                    role="alert"
                >
                    <div class="h-9 w-9 rounded-xl bg-[#C91F47] text-white flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-4 h-4" />
                    </div>
                    <span>{{ formError }}</span>
                </div>

                <!-- RESUMEN SÓLIDO MARINO DE CARTERA -->
                <section class="bg-[#0B1F3A] text-white rounded-[22px] p-4 sm:p-5 grid grid-cols-3 divide-x divide-white/15 text-center shadow-sm">
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Por cobrar</span>
                        <span class="text-xl sm:text-3xl font-extrabold text-white tabular-nums mt-0.5 block leading-none" style="font-family: 'Outfit', sans-serif;">
                            ${{ formatCurrency(summary.total_receivable) }}
                        </span>
                    </div>
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Clientes</span>
                        <span class="text-xl sm:text-3xl font-extrabold text-white tabular-nums mt-0.5 block leading-none" style="font-family: 'Outfit', sans-serif;">
                            {{ summary.debtors_count }}
                        </span>
                    </div>
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Límite rojo</span>
                        <span
                            class="text-xl sm:text-3xl font-extrabold tabular-nums mt-0.5 block leading-none"
                            :class="summary.red_limit_count > 0 ? 'text-[#FB7185]' : 'text-[#7DD3FC]'"
                            style="font-family: 'Outfit', sans-serif;"
                        >
                            {{ summary.red_limit_count }}
                        </span>
                    </div>
                </section>

                <!-- LISTADO LIMPIO DE DEUDORES -->
                <section class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] overflow-hidden">
                    <div class="px-4 sm:px-6 py-4 border-b border-[#EBF3FA] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-[#0B1F3A] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <HandCoins class="w-4 h-4" />
                            </div>
                            <h2 class="text-sm sm:text-base font-bold text-[#0B1F3A]" style="font-family: 'Outfit', sans-serif;">Clientes con adeudo</h2>
                        </div>

                        <form @submit.prevent="applyFilters" class="flex flex-wrap items-center gap-2">
                            <div class="relative flex-1 sm:flex-initial">
                                <Search class="w-3.5 h-3.5 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Nombre, apodo o tel..."
                                    class="h-10 pl-9 pr-3 text-xs rounded-full border-[#D4E4F4] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] placeholder-[#94A3B8] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/15 w-full sm:w-60 transition"
                                />
                            </div>

                            <select
                                v-model="statusFilter"
                                @change="applyFilters"
                                class="h-10 px-3.5 text-xs font-bold rounded-full border-[#D4E4F4] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/15 transition"
                            >
                                <option value="all">Todos</option>
                                <option value="red">Límite rojo</option>
                                <option value="yellow">Con adeudo</option>
                            </select>

                            <button
                                type="submit"
                                class="h-10 px-4 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold shadow-sm transition cursor-pointer"
                            >
                                Buscar
                            </button>

                            <button
                                v-if="searchQuery || statusFilter !== 'all'"
                                type="button"
                                @click="clearFilters"
                                class="h-10 px-3.5 rounded-full bg-[#C91F47] hover:bg-[#A61739] text-white text-xs font-bold transition cursor-pointer shadow-sm"
                            >
                                Limpiar
                            </button>
                        </form>
                    </div>

                    <div v-if="debtorRows.length === 0" class="py-12 px-6 text-center space-y-2">
                        <div class="h-12 w-12 rounded-2xl bg-[#10B981] text-white flex items-center justify-center mx-auto shadow-sm">
                            <CheckCircle2 class="w-6 h-6" />
                        </div>
                        <p class="text-sm font-bold text-[#0B1F3A]" style="font-family: 'Outfit', sans-serif;">Sin adeudos pendientes</p>
                        <p class="text-xs text-[#64748B]">Todos los clientes mostrados están al corriente con sus pagos.</p>
                    </div>

                    <div v-else class="divide-y divide-[#EBF3FA]">
                        <article
                            v-for="c in debtorRows"
                            :key="c.id"
                            class="px-4 sm:px-6 py-4 hover:bg-[#F7FBFF] transition-colors"
                        >
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                                <div class="flex items-start gap-3 min-w-0 flex-1">
                                    <div
                                        class="h-11 w-11 rounded-2xl flex flex-col items-center justify-center font-extrabold text-xs shrink-0"
                                        :class="getAvatarClasses(c.traffic_light?.color)"
                                    >
                                        <span class="text-base leading-none" style="font-family: 'Outfit', sans-serif;">{{ c.pending_bottles }}</span>
                                        <span class="text-[8px] uppercase tracking-wider text-white/90 mt-0.5 leading-none">u.</span>
                                    </div>

                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <Link
                                                :href="route('admin.customers.show', c.id)"
                                                class="text-[15px] font-bold text-[#0B1F3A] hover:text-[#4F46E5] transition leading-tight break-words"
                                                style="font-family: 'Outfit', sans-serif;"
                                            >
                                                {{ c.nickname || c.name || 'Cliente particular' }}
                                            </Link>
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold border tabular-nums shrink-0"
                                                :class="trafficBadge(c.traffic_light?.color)"
                                            >
                                                {{ shortTrafficLabel(c) }}
                                            </span>
                                        </div>

                                        <p v-if="c.name && c.nickname" class="text-xs font-medium text-[#52657A] break-words">
                                            {{ c.name }}
                                        </p>

                                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-[#64748B] tabular-nums">
                                            <span class="font-mono font-bold text-[#4F46E5]">{{ c.code }}</span>
                                            <span v-if="c.phone" class="inline-flex items-center gap-1">
                                                <span>·</span>
                                                <Phone class="w-3 h-3 text-[#2B95E0]" />
                                                <span>{{ c.phone }}</span>
                                            </span>
                                            <template v-if="(c.charges || []).length > 0">
                                                <span>·</span>
                                                <button
                                                    type="button"
                                                    @click="toggleDetails(c.id)"
                                                    class="inline-flex items-center gap-1 font-bold text-[#2B95E0] hover:text-[#0B1F3A] transition cursor-pointer"
                                                >
                                                    <span>
                                                        {{ c.charges.length }} {{ c.charges.length === 1 ? 'pedido' : 'pedidos' }}
                                                    </span>
                                                    <ChevronUp v-if="expandedDetails[c.id]" class="w-3.5 h-3.5" />
                                                    <ChevronDown v-else class="w-3.5 h-3.5" />
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between md:justify-end gap-2.5 shrink-0 pt-2 md:pt-0 border-t md:border-t-0 border-[#EBF3FA]">
                                    <p
                                        class="text-lg font-extrabold tabular-nums leading-none"
                                        :class="c.traffic_light?.color === 'red' ? 'text-[#C91F47]' : 'text-[#0B1F3A]'"
                                        style="font-family: 'Outfit', sans-serif;"
                                    >
                                        ${{ formatCurrency(c.pending_amount) }}
                                    </p>

                                    <div class="flex items-center gap-2">
                                        <Link
                                            :href="route('admin.customers.show', c.id)"
                                            class="h-9 px-3 rounded-full bg-[#F4F9FD] hover:bg-[#E2EFFB] border border-[#BFD6EC] text-[#0B1F3A] text-xs font-bold inline-flex items-center gap-1 transition"
                                        >
                                            <span>Ficha</span>
                                            <ArrowUpRight class="w-3.5 h-3.5 text-[#4F46E5]" />
                                        </Link>

                                        <button
                                            type="button"
                                            @click="openSettleModal(c)"
                                            class="h-9 px-4 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-sm transition cursor-pointer"
                                        >
                                            <HandCoins class="w-3.5 h-3.5" />
                                            <span>Cobrar</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Desglose compacto bajo demanda -->
                            <div
                                v-if="expandedDetails[c.id] && (c.charges || []).length > 0"
                                class="mt-3 md:ml-[56px] rounded-2xl bg-[#F4F9FD] border border-[#DCEAF7] px-3.5 py-2.5 flex flex-wrap items-center gap-2 text-xs"
                            >
                                <span
                                    v-for="ch in c.charges"
                                    :key="ch.id"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white border border-[#D4E4F4] text-[#0B1F3A] font-bold tabular-nums"
                                >
                                    <Receipt class="w-3.5 h-3.5 text-[#2B95E0]" />
                                    <span class="font-mono">{{ ch.order_folio }}</span>
                                    <span class="text-[#64748B] font-medium">· {{ ch.unpaid_units }} u.</span>
                                    <span class="text-[#C91F47]">${{ formatCurrency(ch.remaining_amount) }}</span>
                                </span>
                            </div>
                        </article>
                    </div>

                    <div v-if="debtors.total > 0" class="px-4 py-2.5 sm:px-6 bg-[#F4F9FD] border-t border-[#EBF3FA]">
                        <PaginationBar :paginator="debtors" item-label="clientes con adeudo" />
                    </div>
                </section>
            </div>
        </div>

        <!-- MODAL COMPACTO DOS TONOS: LIQUIDAR ADEUDO EN OFICINA -->
        <div
            v-if="activeCustomer"
            class="fixed inset-0 z-50 flex items-center justify-center p-3.5 sm:p-4 bg-[#0B1F3A]/55 backdrop-blur-[2px]"
            @click.self="closeSettleModal"
        >
            <div class="bg-[#EDF4FB] rounded-[26px] max-w-md w-full shadow-2xl max-h-[90dvh] overflow-hidden flex flex-col">
                <div class="bg-white px-5 py-4 shadow-[0_1px_0_rgba(11,31,58,0.06)] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="h-10 w-10 rounded-2xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <HandCoins class="w-5 h-5" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base font-bold text-[#0B1F3A] leading-tight break-words" style="font-family: 'Outfit', sans-serif;">
                                {{ activeCustomer.nickname || activeCustomer.name || activeCustomer.code }}
                            </h3>
                            <p class="text-xs text-[#64748B] tabular-nums mt-0.5">
                                Adeudo: {{ activeCustomer.pending_bottles }} {{ activeCustomer.pending_bottles === 1 ? 'botellón' : 'botellones' }} (${{ formatCurrency(activeCustomer.pending_amount) }})
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="closeSettleModal" aria-label="Cerrar" class="h-8 w-8 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0B1F3A] flex items-center justify-center transition cursor-pointer shrink-0">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div v-if="activeCustomer.pending_bottles <= 0" class="p-6 text-center space-y-3">
                    <CheckCircle2 class="w-9 h-9 text-[#10B981] mx-auto" />
                    <p class="text-sm font-bold text-[#0B1F3A]">Este cliente ya está al corriente</p>
                    <button
                        type="button"
                        @click="closeSettleModal"
                        class="h-10 px-5 rounded-full bg-[#0B1F3A] text-white text-xs font-bold cursor-pointer transition"
                    >
                        Cerrar
                    </button>
                </div>

                <form v-else @submit.prevent="submitSettle" class="flex-1 min-h-0 flex flex-col">
                    <div class="p-4 space-y-3 overflow-y-auto flex-1 text-xs">
                        <!-- Pedidos pendientes -->
                        <div class="bg-white rounded-2xl p-3.5 border border-[#D4E4F4] divide-y divide-[#EBF3FA]">
                            <div
                                v-for="ch in activeCustomer.charges"
                                :key="ch.id"
                                class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2"
                            >
                                <div>
                                    <span class="font-mono font-bold text-[#4F46E5]">{{ ch.order_folio }}</span>
                                    <span class="text-[11px] text-[#64748B] block">{{ ch.date }}</span>
                                </div>
                                <div class="text-right tabular-nums">
                                    <span class="font-bold text-[#0B1F3A]">{{ ch.unpaid_units }} u. × ${{ formatCurrency(ch.unit_price) }}</span>
                                    <span class="text-[11px] text-[#C91F47] font-bold block">Saldo: ${{ formatCurrency(ch.remaining_amount) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Selector de cantidad + total marino -->
                        <div class="bg-white rounded-2xl p-3.5 border border-[#D4E4F4] space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <label class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Botellones a liquidar</label>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="stepBottlesToSettle(-1)"
                                        :disabled="bottlesToSettle <= 1"
                                        class="w-9 h-9 rounded-full bg-[#0B1F3A] text-white flex items-center justify-center disabled:opacity-30 cursor-pointer shrink-0 transition"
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
                                        class="no-spinners w-14 h-9 text-lg font-extrabold text-center text-[#0B1F3A] tabular-nums rounded-xl border border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5]"
                                        style="font-family: 'Outfit', sans-serif;"
                                    />
                                    <button
                                        type="button"
                                        @click="stepBottlesToSettle(1)"
                                        :disabled="bottlesToSettle >= activeCustomer.pending_bottles"
                                        class="w-9 h-9 rounded-full bg-[#4F46E5] text-white flex items-center justify-center disabled:opacity-30 cursor-pointer shrink-0 transition"
                                        aria-label="Aumentar"
                                    >
                                        <Plus class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>

                            <div class="rounded-xl bg-[#0B1F3A] text-white px-3.5 py-2.5 flex items-center justify-between">
                                <span class="text-[11px] font-semibold text-[#9BC9EC]">Importe exacto</span>
                                <span class="text-lg font-extrabold text-white tabular-nums" style="font-family: 'Outfit', sans-serif;">
                                    ${{ formatCurrency(exactAmountToLiquidate) }}
                                </span>
                            </div>
                        </div>

                        <CashTenderControl
                            v-model="cashTendered"
                            :amount-due="exactAmountToLiquidate"
                            label="Efectivo recibido ($)"
                            theme="repartidor"
                            compact
                        />

                        <div class="bg-white rounded-2xl p-3.5 border border-[#D4E4F4]">
                            <label class="block text-[10px] font-bold uppercase tracking-wider text-[#64748B] mb-1">Observación (opcional)</label>
                            <input
                                v-model="settleForm.notes"
                                type="text"
                                placeholder="Ej: Pago en oficina..."
                                class="w-full h-10 px-3 text-xs rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/15"
                            />
                        </div>

                        <div
                            v-if="Object.keys(settleForm.errors || {}).length > 0"
                            role="alert"
                            class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-[#C91F47] text-xs font-semibold space-y-1"
                        >
                            <p v-for="(err, key) in settleForm.errors" :key="key">{{ err }}</p>
                        </div>
                    </div>

                    <div class="bg-white px-4 py-3 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button
                            type="button"
                            @click="closeSettleModal"
                            class="h-11 px-4 rounded-full text-xs sm:text-sm font-bold text-[#0B1F3A] bg-[#F4F9FD] hover:bg-[#E2EFFB] border border-[#BFD6EC] transition cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="settleForm.processing || isInsufficientCash"
                            class="h-11 px-5 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs sm:text-sm font-bold shadow-sm transition cursor-pointer disabled:opacity-50"
                            style="font-family: 'Outfit', sans-serif;"
                        >
                            {{ settleForm.processing ? 'Registrando...' : 'Confirmar cobro' }}
                        </button>
                    </div>
                </form>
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
