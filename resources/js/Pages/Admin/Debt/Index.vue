<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { computed, ref, watch } from 'vue';
import {
    AlertTriangle,
    CheckCircle2,
    Coins,
    HandCoins,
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

const changeReturned = computed(() => {
    const tendered = Number(cashTendered.value || 0);
    return Math.max(0, Math.round((tendered - exactAmountToLiquidate.value + Number.EPSILON) * 100) / 100);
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
    if (color === 'red') return 'bg-[#FCECEF] text-[#B91C3C] border-[#F6C8DB]';
    if (color === 'yellow') return 'bg-[#FEF3C7] text-[#92400E] border-[#D99A27]/30';
    return 'bg-[#E6F7EE] text-[#26845B] border-[#26845B]/25';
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
                    <div class="rounded-2xl border border-[#E9E7F0] bg-white p-5 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#747181]">Total por cobrar</p>
                            <p class="mt-1 text-2xl sm:text-3xl font-bold text-[#1E1545] tabular-nums">
                                ${{ formatCurrency(summary.total_receivable) }}
                            </p>
                        </div>
                        <div class="h-10 w-10 rounded-xl bg-[#FEF3C7] text-[#B45309] flex items-center justify-center">
                            <Coins class="w-5 h-5" />
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#E9E7F0] bg-white p-5 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#747181]">Clientes con saldo</p>
                            <p class="mt-1 text-2xl sm:text-3xl font-bold text-[#0071BA] tabular-nums">
                                {{ summary.debtors_count }}
                            </p>
                        </div>
                        <div class="h-10 w-10 rounded-xl bg-[#E5F4FD] text-[#0071BA] flex items-center justify-center">
                            <Users class="w-5 h-5" />
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#E9E7F0] bg-white p-5 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#747181]">En límite rojo (≥ {{ summary.debt_limit_bottles }} u.)</p>
                            <p
                                class="mt-1 text-2xl sm:text-3xl font-bold tabular-nums"
                                :class="summary.red_limit_count > 0 ? 'text-[#E82147]' : 'text-[#26845B]'"
                            >
                                {{ summary.red_limit_count }}
                            </p>
                        </div>
                        <div
                            class="h-10 w-10 rounded-xl flex items-center justify-center"
                            :class="summary.red_limit_count > 0 ? 'bg-[#FCECEF] text-[#E82147]' : 'bg-[#E6F7EE] text-[#26845B]'"
                        >
                            <AlertTriangle v-if="summary.red_limit_count > 0" class="w-5 h-5" />
                            <CheckCircle2 v-else class="w-5 h-5" />
                        </div>
                    </div>
                </section>

                <!-- LISTADO PAGINADO DE DEUDORES -->
                <section class="rounded-2xl border border-[#E9E7F0] bg-white p-5 sm:p-6 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-[#F4F3F8]">
                        <div>
                            <h2 class="text-base font-bold text-[#1E1545]">Clientes con adeudo</h2>
                            <p class="text-xs text-[#747181]">Liquidación por botellones completos con precios históricos</p>
                        </div>

                        <form @submit.prevent="applyFilters" class="flex flex-wrap items-center gap-2">
                            <div class="relative">
                                <Search class="w-3.5 h-3.5 text-[#747181] absolute left-3 top-1/2 -translate-y-1/2" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Nombre, apodo, código o tel..."
                                    class="h-10 pl-8 pr-3 text-xs rounded-xl border-[#E9E7F0] text-[#1E1545] focus:border-[#0071BA] focus:ring-[#0071BA] w-56 sm:w-64"
                                />
                            </div>

                            <select
                                v-model="statusFilter"
                                @change="applyFilters"
                                class="h-10 text-xs font-semibold rounded-xl border-[#E9E7F0] text-[#1E1545] focus:border-[#0071BA] focus:ring-[#0071BA]"
                            >
                                <option value="all">Todos los estados</option>
                                <option value="red">Límite alcanzado (Rojo)</option>
                                <option value="yellow">Con adeudo (Amarillo)</option>
                            </select>

                            <button
                                type="submit"
                                class="h-10 px-4 rounded-xl bg-[#1E1545] hover:bg-[#292059] text-white text-xs font-bold cursor-pointer"
                            >
                                Buscar
                            </button>

                            <button
                                v-if="searchQuery || statusFilter !== 'all'"
                                type="button"
                                @click="clearFilters"
                                class="h-10 px-3 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#1E1545] text-xs font-bold cursor-pointer"
                            >
                                Limpiar
                            </button>
                        </form>
                    </div>

                    <div v-if="debtorRows.length === 0" class="py-10 text-center space-y-1.5">
                        <CheckCircle2 class="w-7 h-7 text-[#26845B] mx-auto" />
                        <p class="text-sm font-bold text-[#1E1545]">Sin adeudos pendientes con los filtros seleccionados</p>
                        <p class="text-xs text-[#747181]">Todos los clientes mostrados están al día con sus pagos.</p>
                    </div>

                    <div v-else class="divide-y divide-[#F4F3F8]">
                        <article
                            v-for="c in debtorRows"
                            :key="c.id"
                            class="py-4 flex flex-col md:flex-row md:items-center justify-between gap-3"
                        >
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <Link
                                        :href="route('admin.customers.show', c.id)"
                                        class="text-sm font-bold text-[#1E1545] hover:text-[#0071BA] hover:underline"
                                    >
                                        {{ c.nickname ? `"${c.nickname}"` : (c.name || 'Cliente particular') }}
                                    </Link>
                                    <span v-if="c.name && c.nickname" class="text-xs text-[#747181]">· {{ c.name }}</span>
                                    <span class="px-2 py-0.5 rounded-md bg-[#F4F3F8] text-[#1E1545] font-mono text-[11px] font-bold">
                                        {{ c.code }}
                                    </span>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                        :class="trafficBadge(c.traffic_light?.color)"
                                    >
                                        {{ c.traffic_light?.label || `${c.pending_bottles} pendiente(s)` }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-3 text-xs text-[#747181]">
                                    <span v-if="c.phone" class="font-mono">{{ c.phone }}</span>
                                    <span v-if="c.charges?.length">
                                        Pedidos: {{ c.charges.map((ch) => `${ch.order_folio} (${ch.unpaid_units} u.)`).join(', ') }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center justify-between md:justify-end gap-3 shrink-0">
                                <div class="text-left md:text-right tabular-nums">
                                    <p class="text-sm font-black text-[#E82147]">${{ formatCurrency(c.pending_amount) }}</p>
                                    <p class="text-[11px] font-semibold text-[#747181]">{{ c.pending_bottles }} botellón(es)</p>
                                </div>

                                <Link
                                    :href="route('admin.customers.show', c.id)"
                                    class="h-9 px-3 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#1E1545] text-xs font-bold inline-flex items-center"
                                >
                                    Ver ficha
                                </Link>

                                <button
                                    type="button"
                                    @click="openSettleModal(c)"
                                    class="h-9 px-4 rounded-xl bg-[#26845B] hover:bg-[#1E6B49] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-sm cursor-pointer"
                                >
                                    <HandCoins class="w-3.5 h-3.5" />
                                    <span>Cobrar</span>
                                </button>
                            </div>
                        </article>
                    </div>

                    <PaginationBar :paginator="debtors" item-label="clientes con adeudo" />
                </section>
            </div>
        </div>

        <!-- MODAL: LIQUIDAR ADEUDO EN OFICINA -->
        <div
            v-if="activeCustomer"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1E1545]/45 backdrop-blur-[2px]"
            @click.self="closeSettleModal"
        >
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-[#E9E7F0] space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-[#F4F3F8] pb-3">
                    <div class="min-w-0">
                        <h3 class="text-base font-bold text-[#1E1545] truncate">
                            Cobrar adeudo · {{ activeCustomer.nickname || activeCustomer.name || activeCustomer.code }}
                        </h3>
                        <p class="text-xs text-[#747181]">
                            Adeudo total: {{ activeCustomer.pending_bottles }} botellón(es) (${{ formatCurrency(activeCustomer.pending_amount) }})
                        </p>
                    </div>
                    <button type="button" @click="closeSettleModal" class="text-[#747181] hover:text-[#1E1545] cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div v-if="activeCustomer.pending_bottles <= 0" class="py-6 text-center space-y-2">
                    <CheckCircle2 class="w-8 h-8 text-[#26845B] mx-auto" />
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
                    <div class="bg-[#F8F7FC] rounded-xl p-3 border border-[#E9E7F0] divide-y divide-[#E9E7F0] text-xs">
                        <div
                            v-for="ch in activeCustomer.charges"
                            :key="ch.id"
                            class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2"
                        >
                            <div>
                                <span class="font-bold text-[#1E1545] font-mono">{{ ch.order_folio }}</span>
                                <span class="text-[11px] text-[#747181] block">{{ ch.date }}</span>
                            </div>
                            <div class="text-right tabular-nums">
                                <span class="font-bold text-[#1E1545]">{{ ch.unpaid_units }} u. × ${{ formatCurrency(ch.unit_price) }}</span>
                                <span class="text-[11px] text-[#747181] block">Saldo: ${{ formatCurrency(ch.remaining_amount) }}</span>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="submitSettle" class="space-y-3.5 text-xs">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold uppercase text-[#747181] mb-1">Botellones a liquidar *</label>
                                <input
                                    v-model.number="bottlesToSettle"
                                    type="number"
                                    min="1"
                                    :max="activeCustomer.pending_bottles"
                                    required
                                    class="w-full h-11 text-base font-bold text-center text-[#1E1545] rounded-xl border-[#E9E7F0]"
                                />
                            </div>
                            <div class="rounded-xl bg-[#E5F4FD]/60 border border-[#0071BA]/20 p-2.5 flex flex-col justify-center">
                                <span class="text-[11px] font-semibold text-[#0071BA]">Importe exacto</span>
                                <span class="text-lg font-black text-[#1E1545] tabular-nums">${{ formatCurrency(exactAmountToLiquidate) }}</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-[#747181] mb-1">Efectivo recibido ($) *</label>
                            <input
                                v-model.number="cashTendered"
                                type="number"
                                min="0.01"
                                step="any"
                                required
                                class="w-full h-11 text-base font-bold text-[#1E1545] rounded-xl border-[#E9E7F0]"
                            />
                        </div>

                        <div
                            class="p-3 rounded-xl border flex items-center justify-between"
                            :class="isInsufficientCash ? 'bg-[#FCECEF] border-[#E82147]/30 text-[#9F1239]' : 'bg-[#E6F7EE] border-[#26845B]/30 text-[#26845B]'"
                        >
                            <span class="font-bold">
                                {{ isInsufficientCash ? 'Efectivo insuficiente' : 'Cambio a devolver:' }}
                            </span>
                            <span class="text-sm font-black tabular-nums">
                                ${{ isInsufficientCash ? '0.00' : formatCurrency(changeReturned) }}
                            </span>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-[#747181] mb-1">Observación</label>
                            <input
                                v-model="settleForm.notes"
                                type="text"
                                class="w-full h-10 text-xs rounded-xl border-[#E9E7F0]"
                            />
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button
                                type="button"
                                @click="closeSettleModal"
                                class="h-10 px-4 rounded-xl text-xs font-bold text-[#747181] hover:bg-[#F4F3F8] cursor-pointer"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                :disabled="settleForm.processing || isInsufficientCash"
                                class="h-10 px-5 rounded-xl bg-[#26845B] hover:bg-[#1E6B49] text-white text-xs font-bold cursor-pointer disabled:opacity-50"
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
