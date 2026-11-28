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
    Coins,
    HandCoins,
    Phone,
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

const trafficBadge = (color) => {
    if (color === 'red') return 'bg-[#FFF1F2] text-[#BE123C] border-[#FECDD3]';
    if (color === 'yellow') return 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A]';
    return 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]';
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
    if (color === 'red') return 'bg-[#FCECEF] text-[#B91C3C] border border-[#F6C8DB]';
    return 'bg-[#FEF3C7]/85 text-[#92400E] border border-[#FDE68A]';
};
</script>

<template>
    <Head title="Adeudos - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Cartera de Adeudos"
                subtitle="Clientes con botellones fiados pendientes de pago y cobro directo en oficina."
                :icon-component="HandCoins"
                accent="amber"
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Adeudos' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('admin.customers.index')"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white hover:bg-[#F5F4F8] text-[#1E1545] border border-[#E7E4ED] text-xs sm:text-sm font-semibold shadow-sm transition"
                    >
                        <Users class="w-4 h-4 text-[#0071BA]" />
                        <span>Directorio de clientes</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="bg-[#F5F4F8] min-h-full py-5 sm:py-7">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1600px] px-4 sm:px-6 lg:px-8 space-y-5">

                <div
                    v-if="formError"
                    class="p-4 rounded-2xl bg-[#FCECEF] border border-[#E82147]/25 text-[#9F1239] flex items-center gap-3 text-xs sm:text-sm font-semibold"
                    role="alert"
                >
                    <AlertTriangle class="w-5 h-5 text-[#E82147] shrink-0" />
                    <span>{{ formError }}</span>
                </div>

                <!-- KPIs DE CARTERA -->
                <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-2xl border border-[#E7E4ED] bg-white p-5 shadow-[0_1px_3px_rgba(30,21,69,0.03)] hover:border-[#D5D0E2] transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="h-8 w-8 rounded-lg bg-[#FEF3C7]/75 text-[#B45309] flex items-center justify-center shrink-0">
                                    <Coins class="w-4 h-4" :stroke-width="2" />
                                </span>
                                <span class="text-xs font-semibold text-[#5B566B] truncate">Total por cobrar</span>
                            </div>
                            <span class="text-[11px] font-semibold text-[#9B96AA] uppercase tracking-wider shrink-0">MXN</span>
                        </div>
                        <div class="mt-4 flex items-baseline justify-between gap-3">
                            <p class="text-2xl sm:text-[28px] font-bold tracking-tight text-[#1E1545] tabular-nums leading-none">
                                ${{ formatCurrency(summary.total_receivable) }}
                            </p>
                            <span class="text-xs text-[#777386] truncate">Saldo vigente</span>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#E7E4ED] bg-white p-5 shadow-[0_1px_3px_rgba(30,21,69,0.03)] hover:border-[#D5D0E2] transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="h-8 w-8 rounded-lg bg-[#EFF6FF] text-[#2563EB] flex items-center justify-center shrink-0">
                                    <Users class="w-4 h-4" :stroke-width="2" />
                                </span>
                                <span class="text-xs font-semibold text-[#5B566B] truncate">Clientes con saldo</span>
                            </div>
                            <span class="text-[11px] font-semibold text-[#9B96AA] uppercase tracking-wider shrink-0">Cartera</span>
                        </div>
                        <div class="mt-4 flex items-baseline justify-between gap-3">
                            <p class="text-2xl sm:text-[28px] font-bold tracking-tight text-[#1E1545] tabular-nums leading-none">
                                {{ summary.debtors_count }}
                            </p>
                            <span class="text-xs text-[#777386] truncate">
                                {{ summary.debtors_count === 1 ? 'Cuenta por liquidar' : 'Cuentas por liquidar' }}
                            </span>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#E7E4ED] bg-white p-5 shadow-[0_1px_3px_rgba(30,21,69,0.03)] hover:border-[#D5D0E2] transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span
                                    class="h-8 w-8 rounded-lg flex items-center justify-center shrink-0"
                                    :class="summary.red_limit_count > 0 ? 'bg-[#FFF1F2] text-[#E11D48]' : 'bg-[#ECFDF5] text-[#059669]'"
                                >
                                    <AlertTriangle v-if="summary.red_limit_count > 0" class="w-4 h-4" :stroke-width="2" />
                                    <CheckCircle2 v-else class="w-4 h-4" :stroke-width="2" />
                                </span>
                                <span class="text-xs font-semibold text-[#5B566B] truncate">En límite rojo</span>
                            </div>
                            <span class="text-[11px] font-semibold text-[#9B96AA] tabular-nums shrink-0">
                                ≥ {{ summary.debt_limit_bottles }} u.
                            </span>
                        </div>
                        <div class="mt-4 flex items-baseline justify-between gap-3">
                            <p
                                class="text-2xl sm:text-[28px] font-bold tracking-tight tabular-nums leading-none"
                                :class="summary.red_limit_count > 0 ? 'text-[#E11D48]' : 'text-[#1E1545]'"
                            >
                                {{ summary.red_limit_count }}
                            </p>
                            <span class="text-xs truncate" :class="summary.red_limit_count > 0 ? 'text-[#BE123C] font-medium' : 'text-[#777386]'">
                                {{ summary.red_limit_count > 0 ? 'Cobro prioritario' : 'Sin cuentas bloqueadas' }}
                            </span>
                        </div>
                    </div>
                </section>

                <!-- LISTADO PAGINADO DE DEUDORES -->
                <section class="rounded-2xl border border-[#E7E4ED] bg-white shadow-[0_2px_10px_rgba(30,21,69,0.04)] overflow-hidden">
                    <div class="p-5 sm:px-6 border-b border-[#F1EFF6] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-[#1E1545] tracking-tight">Clientes con adeudo</h2>
                            <p class="text-xs text-[#777386] mt-0.5">Liquidación por botellones completos con precios históricos</p>
                        </div>

                        <form @submit.prevent="applyFilters" class="flex flex-wrap items-center gap-2">
                            <div class="relative">
                                <Search class="w-3.5 h-3.5 text-[#9B96AA] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Nombre, apodo, código o tel..."
                                    class="h-10 pl-8 pr-3 text-xs rounded-xl border-[#E7E4ED] bg-[#F8F7FB] focus:bg-white text-[#1E1545] focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 w-56 sm:w-64 transition"
                                />
                            </div>

                            <select
                                v-model="statusFilter"
                                @change="applyFilters"
                                class="h-10 text-xs font-semibold rounded-xl border-[#E7E4ED] bg-[#F8F7FB] focus:bg-white text-[#1E1545] focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15 transition"
                            >
                                <option value="all">Todos los estados</option>
                                <option value="red">Límite alcanzado (Rojo)</option>
                                <option value="yellow">Con adeudo (Amarillo)</option>
                            </select>

                            <button
                                type="submit"
                                class="h-10 px-4 rounded-xl bg-[#1E1545] hover:bg-[#2B1F60] text-white text-xs font-bold shadow-sm transition cursor-pointer"
                            >
                                Buscar
                            </button>

                            <button
                                v-if="searchQuery || statusFilter !== 'all'"
                                type="button"
                                @click="clearFilters"
                                class="h-10 px-3 rounded-xl bg-[#FFF1F2] hover:bg-[#FFE4E6] text-[#BE123C] border border-[#FECDD3] text-xs font-bold transition cursor-pointer"
                            >
                                Limpiar
                            </button>
                        </form>
                    </div>

                    <div v-if="debtorRows.length === 0" class="py-14 px-6 text-center space-y-2.5">
                        <div class="h-12 w-12 rounded-2xl bg-[#ECFDF5] text-[#059669] flex items-center justify-center mx-auto border border-[#A7F3D0]">
                            <CheckCircle2 class="w-6 h-6" />
                        </div>
                        <p class="text-sm font-bold text-[#1E1545]">Sin adeudos pendientes con los filtros seleccionados</p>
                        <p class="text-xs text-[#777386]">Todos los clientes mostrados están al día con sus pagos.</p>
                    </div>

                    <div v-else class="divide-y divide-[#F1EFF6]">
                        <article
                            v-for="c in debtorRows"
                            :key="c.id"
                            class="p-4 sm:px-6 hover:bg-[#F8F7FB]/80 transition-colors flex flex-col md:flex-row md:items-center justify-between gap-4"
                        >
                            <div class="flex items-start gap-3.5 min-w-0">
                                <div
                                    class="h-11 w-11 rounded-xl flex items-center justify-center font-bold text-xs shrink-0 tracking-wide"
                                    :class="getAvatarClasses(c.traffic_light?.color)"
                                >
                                    {{ getCustomerInitials(c) }}
                                </div>

                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <Link
                                            :href="route('admin.customers.show', c.id)"
                                            class="text-sm font-bold text-[#1E1545] hover:text-[#2563EB] hover:underline"
                                        >
                                            {{ c.nickname ? `"${c.nickname}"` : (c.name || 'Cliente particular') }}
                                        </Link>
                                        <span v-if="c.name && c.nickname" class="text-xs text-[#777386]">· {{ c.name }}</span>
                                        <span class="px-2 py-0.5 rounded-md bg-[#F5F4F8] border border-[#E7E4ED] text-[#1E1545] font-mono text-[11px] font-bold">
                                            {{ c.code }}
                                        </span>
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                            :class="trafficBadge(c.traffic_light?.color)"
                                        >
                                            {{ c.traffic_light?.label || `${c.pending_bottles} pendiente(s)` }}
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 text-xs text-[#5B566B]">
                                        <span
                                            v-if="c.phone"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#F8F7FB] border border-[#ECEAF3] font-mono text-[11px]"
                                        >
                                            <Phone class="w-3 h-3 text-[#2563EB]" />
                                            {{ c.phone }}
                                        </span>
                                        <span
                                            v-for="ch in (c.charges || [])"
                                            :key="ch.id"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-[#EFF6FF]/70 border border-[#DBEAFE] text-[11px] font-medium text-[#1E40AF] tabular-nums"
                                        >
                                            <Receipt class="w-3 h-3 text-[#3B82F6]" />
                                            <span class="font-mono font-bold">{{ ch.order_folio }}</span>
                                            <span>· {{ ch.unpaid_units }} u.</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between md:justify-end gap-3 shrink-0 pl-14 md:pl-0">
                                <div class="text-left md:text-right tabular-nums pr-1">
                                    <p class="text-base font-extrabold text-[#E11D48] leading-tight">
                                        ${{ formatCurrency(c.pending_amount) }}
                                    </p>
                                    <p class="text-[11px] font-semibold text-[#777386]">
                                        {{ c.pending_bottles }} {{ c.pending_bottles === 1 ? 'botellón' : 'botellones' }}
                                    </p>
                                </div>

                                <Link
                                    :href="route('admin.customers.show', c.id)"
                                    class="h-9 px-3 rounded-xl bg-[#F5F4F8] hover:bg-[#EAE7F2] border border-[#E7E4ED] text-[#1E1545] text-xs font-semibold inline-flex items-center gap-1 transition"
                                >
                                    <span>Ver ficha</span>
                                    <ArrowUpRight class="w-3.5 h-3.5 text-[#777386]" />
                                </Link>

                                <button
                                    type="button"
                                    @click="openSettleModal(c)"
                                    class="h-9 px-4 rounded-xl bg-[#26845B] hover:bg-[#1E6B49] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-sm transition cursor-pointer"
                                >
                                    <HandCoins class="w-3.5 h-3.5" />
                                    <span>Cobrar</span>
                                </button>
                            </div>
                        </article>
                    </div>

                    <div v-if="debtors.total > 0" class="px-4 py-2 sm:px-6 bg-[#F8F7FB] border-t border-[#F1EFF6]">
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
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-[#E7E4ED] space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-[#F1EFF6] pb-3.5">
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
                            <p class="text-xs text-[#777386]">
                                Adeudo total: {{ activeCustomer.pending_bottles }} {{ activeCustomer.pending_bottles === 1 ? 'botellón' : 'botellones' }} (${{ formatCurrency(activeCustomer.pending_amount) }})
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="closeSettleModal" class="h-8 w-8 rounded-lg flex items-center justify-center text-[#777386] hover:text-[#1E1545] hover:bg-[#F5F4F8] transition cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div v-if="activeCustomer.pending_bottles <= 0" class="py-6 text-center space-y-2">
                    <CheckCircle2 class="w-8 h-8 text-[#059669] mx-auto" />
                    <p class="text-sm font-bold text-[#1E1545]">Este cliente ya está al corriente</p>
                    <button
                        type="button"
                        @click="closeSettleModal"
                        class="h-9 px-4 rounded-xl bg-[#1E1545] text-white text-xs font-bold cursor-pointer"
                    >
                        Cerrar
                    </button>
                </div>

                <template v-else>
                    <div class="bg-[#F8F7FB] rounded-xl p-3.5 border border-[#E7E4ED] divide-y divide-[#ECEAF3] text-xs">
                        <div
                            v-for="ch in activeCustomer.charges"
                            :key="ch.id"
                            class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2"
                        >
                            <div>
                                <span class="font-bold text-[#1E1545] font-mono">{{ ch.order_folio }}</span>
                                <span class="text-[11px] text-[#777386] block">{{ ch.date }}</span>
                            </div>
                            <div class="text-right tabular-nums">
                                <span class="font-bold text-[#1E1545]">{{ ch.unpaid_units }} u. × ${{ formatCurrency(ch.unit_price) }}</span>
                                <span class="text-[11px] text-[#777386] block">Saldo: ${{ formatCurrency(ch.remaining_amount) }}</span>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="submitSettle" class="space-y-3.5 text-xs">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#777386] mb-1">Botellones a liquidar *</label>
                                <input
                                    v-model.number="bottlesToSettle"
                                    type="number"
                                    min="1"
                                    :max="activeCustomer.pending_bottles"
                                    required
                                    class="w-full h-11 text-base font-bold text-center text-[#1E1545] rounded-xl border-[#E7E4ED] bg-[#F8F7FB] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15"
                                />
                            </div>
                            <div class="rounded-xl bg-[#E6F7EE]/80 border border-[#26845B]/25 p-2.5 flex flex-col justify-center">
                                <span class="text-[11px] font-semibold text-[#047857]">Importe exacto</span>
                                <span class="text-lg font-extrabold text-[#1E1545] tabular-nums">${{ formatCurrency(exactAmountToLiquidate) }}</span>
                            </div>
                        </div>

                        <CashTenderControl
                            v-model="cashTendered"
                            :amount-due="exactAmountToLiquidate"
                            label="Efectivo recibido ($) *"
                            compact
                        />

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-[#777386] mb-1">Observación</label>
                            <input
                                v-model="settleForm.notes"
                                type="text"
                                class="w-full h-10 text-xs rounded-xl border-[#E7E4ED] bg-[#F8F7FB] focus:bg-white focus:border-[#2563EB] focus:ring-2 focus:ring-[#2563EB]/15"
                            />
                        </div>

                        <div
                            v-if="Object.keys(settleForm.errors || {}).length > 0"
                            role="alert"
                            class="p-3 rounded-xl bg-[#FFF1F2] border border-[#FECDD3] text-[#BE123C] text-xs font-semibold space-y-1"
                        >
                            <p v-for="(err, key) in settleForm.errors" :key="key">{{ err }}</p>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-[#F1EFF6]">
                            <button
                                type="button"
                                @click="closeSettleModal"
                                class="h-10 px-4 rounded-xl text-xs font-bold text-[#5B566B] bg-[#F5F4F8] hover:bg-[#EAE7F2] transition cursor-pointer"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                :disabled="settleForm.processing || isInsufficientCash"
                                class="h-10 px-5 rounded-xl bg-[#26845B] hover:bg-[#1E6B49] text-white text-xs font-bold shadow-sm transition cursor-pointer disabled:opacity-50"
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
