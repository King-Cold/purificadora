<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle2,
    ChevronRight,
    Gift,
    Receipt,
    Wallet,
} from 'lucide-vue-next';

const props = defineProps({
    statement: { type: Object, required: true },
    payments: { type: Object, required: true },
    freeDeliveries: { type: Array, default: () => [] },
    weeklyPromo: { type: Object, default: null },
    clarificationNote: { type: String, default: '' },
});

const paymentRows = computed(() => props.payments?.data || []);
const pendingCharges = computed(() => props.statement?.charges || []);
const pendingBottles = computed(() => Number(props.statement?.pending_bottles || 0));
const hasDebt = computed(() => pendingBottles.value > 0);
const totalPayments = computed(() => Number(props.payments?.total || 0));

const formatCurrency = (val) => {
    return Number(val || 0).toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const page = usePage();
const fromAccount = computed(() => String(page.url || '').includes('from=account'));

const backLink = computed(() =>
    fromAccount.value
        ? { href: route('profile.edit'), label: 'Mi cuenta' }
        : { href: route('cliente.dashboard'), label: 'Inicio' }
);

const pluralize = (count, singular, plural) => {
    return Number(count) === 1 ? singular : plural;
};
</script>

<template>
    <Head title="Estado de cuenta - Puritronic" />

    <AuthenticatedLayout>
        <div class="bg-[#F5F4F8] min-h-full py-4 sm:py-7 pb-28 lg:pb-12">
            <div class="max-w-3xl mx-auto px-4 sm:px-6 space-y-4 sm:space-y-5">

                <!-- ========================================================= -->
                <!-- 1. ENCABEZADO HERO PURITRONIC (IGUAL QUE MIS PEDIDOS)     -->
                <!-- ========================================================= -->
                <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#1E1545] via-[#2A1E5E] to-[#3B297D] text-white shadow-md p-5 sm:p-6 border border-[#34266E]">
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute -right-10 -top-10 w-44 h-44 rounded-full bg-violet-400/15 blur-2xl"
                    ></div>

                    <div class="relative z-10 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <Link
                                :href="backLink.href"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 min-h-[36px] rounded-xl text-xs font-bold bg-white/12 hover:bg-white/20 text-white border border-white/15 transition shrink-0"
                            >
                                <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>{{ backLink.label }}</span>
                            </Link>

                            <Link
                                v-if="!fromAccount"
                                :href="route('profile.edit')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 min-h-[36px] rounded-xl text-xs font-bold bg-white/12 hover:bg-white/20 text-white border border-white/15 transition shrink-0"
                            >
                                <Wallet class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>Mi cuenta</span>
                            </Link>
                        </div>

                        <div class="flex items-end justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-violet-200/90">
                                    Mi cuenta · Estado de cuenta
                                </p>
                                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white tabular-nums mt-0.5">
                                    ${{ formatCurrency(statement.pending_amount) }}
                                </h1>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-white/12">
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold whitespace-nowrap"
                                :class="hasDebt
                                    ? 'bg-rose-500/20 text-rose-100 border border-rose-300/30'
                                    : 'bg-emerald-500/20 text-emerald-100 border border-emerald-300/30'"
                            >
                                <AlertCircle v-if="hasDebt" class="w-3.5 h-3.5 shrink-0" />
                                <CheckCircle2 v-else class="w-3.5 h-3.5 shrink-0" />
                                <span>
                                    {{ hasDebt
                                        ? `${pendingBottles} ${pluralize(pendingBottles, 'botellón fiado', 'botellones fiados')}`
                                        : 'Al corriente · Sin adeudos' }}
                                </span>
                            </span>

                            <p v-if="clarificationNote" class="text-[11px] text-violet-200/85 leading-snug">
                                {{ clarificationNote }}
                            </p>
                        </div>
                    </div>
                </header>

                <!-- ========================================================= -->
                <!-- 2. ENTREGAS PENDIENTES DE PAGO                            -->
                <!-- ========================================================= -->
                <section class="rounded-2xl bg-white border border-[#E9E7F0] p-4 sm:p-5 shadow-[0_1px_3px_rgba(30,21,69,0.04)] space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm sm:text-base font-extrabold text-[#1E1545] flex items-center gap-2">
                            <span class="h-8 w-8 rounded-xl bg-[#FEF6E7] text-[#B87A14] flex items-center justify-center shrink-0">
                                <Receipt class="w-4 h-4" />
                            </span>
                            <span>Entregas pendientes de pago</span>
                        </h2>

                        <span
                            v-if="pendingCharges.length > 0"
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FCECEF] text-[#B91C3C] tabular-nums whitespace-nowrap"
                        >
                            {{ pendingCharges.length }} {{ pluralize(pendingCharges.length, 'pedido', 'pedidos') }}
                        </span>
                    </div>

                    <div
                        v-if="pendingCharges.length === 0"
                        class="py-5 px-4 text-center rounded-xl bg-[#E6F7EE]/55 border border-[#BBE4CE]/70 flex flex-col items-center gap-1"
                    >
                        <CheckCircle2 class="w-6 h-6 text-[#26845B]" />
                        <p class="text-xs font-bold text-[#1E1545]">Estás al corriente</p>
                        <p class="text-[11px] text-[#747181]">No tienes entregas pendientes de pago.</p>
                    </div>

                    <div v-else class="divide-y divide-[#F4F3F8] -mx-1">
                        <component
                            :is="ch.order_id ? Link : 'div'"
                            v-for="ch in pendingCharges"
                            :key="ch.id"
                            :href="ch.order_id ? route('cliente.orders.show', ch.order_id) : undefined"
                            class="px-2 py-3 rounded-xl flex items-center justify-between gap-3 transition"
                            :class="ch.order_id ? 'hover:bg-[#F8F7FC]' : ''"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-mono text-xs font-extrabold text-[#0071BA]">
                                        {{ ch.order_folio }}
                                    </span>
                                    <span class="text-[11px] text-[#747181]">
                                        {{ ch.date }}
                                    </span>
                                </div>
                                <p class="text-xs text-[#292638]">
                                    {{ ch.unpaid_units }} {{ pluralize(ch.unpaid_units, 'pendiente', 'pendientes') }}
                                    de {{ ch.quantity_delivered }} {{ pluralize(ch.quantity_delivered, 'entregado', 'entregados') }}
                                    · ${{ formatCurrency(ch.unit_price) }} c/u
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="text-sm font-black text-[#E82147] tabular-nums">
                                    ${{ formatCurrency(ch.remaining_amount) }}
                                </span>
                                <ChevronRight v-if="ch.order_id" class="w-4 h-4 text-[#C8C2D6]" />
                            </div>
                        </component>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- 3. HISTORIAL COMPLETO DE PAGOS Y ABONOS                   -->
                <!-- ========================================================= -->
                <section class="rounded-2xl bg-white border border-[#E9E7F0] p-4 sm:p-5 shadow-[0_1px_3px_rgba(30,21,69,0.04)] space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm sm:text-base font-extrabold text-[#1E1545] flex items-center gap-2">
                            <span class="h-8 w-8 rounded-xl bg-[#EEEAF7] text-[#6D28D9] flex items-center justify-center shrink-0">
                                <Wallet class="w-4 h-4" />
                            </span>
                            <span>Historial de pagos y abonos</span>
                        </h2>

                        <span class="text-xs font-bold text-[#747181] tabular-nums whitespace-nowrap">
                            {{ totalPayments }} {{ pluralize(totalPayments, 'registro', 'registros') }}
                        </span>
                    </div>

                    <div
                        v-if="paymentRows.length === 0"
                        class="py-7 text-center text-xs text-[#747181] bg-[#F8F7FC] rounded-xl border border-dashed border-[#E9E7F0]"
                    >
                        Aún no tienes pagos ni abonos registrados.
                    </div>

                    <div v-else class="divide-y divide-[#F4F3F8]">
                        <div
                            v-for="p in paymentRows"
                            :key="p.id"
                            class="py-3.5 first:pt-1 last:pb-1 space-y-1.5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap min-w-0">
                                    <span class="text-base font-black text-[#1E1545] tabular-nums">
                                        ${{ formatCurrency(p.amount) }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#E6F7EE] text-[#26845B] tabular-nums whitespace-nowrap">
                                        {{ p.bottles_count }} {{ pluralize(p.bottles_count, 'botellón', 'botellones') }}
                                    </span>
                                </div>

                                <span
                                    v-if="p.covered_folios?.length"
                                    class="font-mono text-[11px] font-bold text-[#0071BA] bg-[#E5F4FD] px-2 py-0.5 rounded-md shrink-0"
                                >
                                    {{ p.covered_folios.join(', ') }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-1 text-[11px] text-[#747181]">
                                <span>{{ p.date }} · Cobrado por {{ p.received_by }}</span>
                                <span v-if="p.cash_tendered > p.amount" class="font-semibold text-[#292638] tabular-nums">
                                    Efectivo ${{ formatCurrency(p.cash_tendered) }} · Cambio ${{ formatCurrency(p.change_returned) }}
                                </span>
                            </div>

                            <p v-if="p.notes" class="text-[11px] text-[#747181] bg-[#F8F7FC] px-2.5 py-1.5 rounded-lg">
                                {{ p.notes }}
                            </p>
                        </div>
                    </div>

                    <PaginationBar :paginator="payments" item-label="abonos" />
                </section>

                <!-- ========================================================= -->
                <!-- 4. CANJES PROMOCIONALES 9+1                               -->
                <!-- ========================================================= -->
                <section
                    v-if="freeDeliveries.length > 0"
                    class="rounded-2xl bg-white border border-[#E9E7F0] p-4 sm:p-5 shadow-[0_1px_3px_rgba(30,21,69,0.04)] space-y-3"
                >
                    <h2 class="text-sm sm:text-base font-extrabold text-[#1E1545] flex items-center gap-2">
                        <span class="h-8 w-8 rounded-xl bg-[#FEF6E7] text-[#D99A27] flex items-center justify-center shrink-0">
                            <Gift class="w-4 h-4" />
                        </span>
                        <span>Promoción 9+1 · Botellones gratis</span>
                    </h2>

                    <div class="space-y-2">
                        <div
                            v-for="item in freeDeliveries"
                            :key="item.id"
                            class="flex items-center justify-between gap-2 text-xs py-2.5 px-3 rounded-xl bg-[#FEF6E7]/70 border border-[#F5DFB5]"
                        >
                            <span class="font-semibold text-[#9A630C] truncate">
                                {{ item.order_folio || 'Promoción semanal' }} · {{ item.date }}
                            </span>
                            <span class="font-extrabold text-[#9A630C] tabular-nums shrink-0 whitespace-nowrap">
                                {{ item.bottles_count }} gratis
                            </span>
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
