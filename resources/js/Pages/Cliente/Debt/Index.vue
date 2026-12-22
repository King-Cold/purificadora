<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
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

useAutoRefreshOnFocus(['statement', 'payments', 'freeDeliveries', 'weeklyPromo']);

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
        <div class="client-debt-page bg-[#F5FAFF] min-h-full pb-8 lg:pb-12">
            <!-- ========================================================= -->
            <!-- 1. ENCABEZADO SÓLIDO DE ESTADO DE CUENTA                  -->
            <!-- ========================================================= -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#07377B] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(6,46,104,0.38)]">
                <div class="relative z-10 max-w-3xl mx-auto px-4 sm:px-6 pt-4 pb-6 sm:pt-6 sm:pb-7 space-y-4">
                    <div class="debt-anim-up flex items-center justify-between gap-3">
                        <Link
                            :href="backLink.href"
                            class="client-display inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[36px] rounded-full text-xs font-semibold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition shrink-0"
                        >
                            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>{{ backLink.label }}</span>
                        </Link>

                        <Link
                            v-if="!fromAccount"
                            :href="route('profile.edit')"
                            class="client-display inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[36px] rounded-full text-xs font-semibold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition shrink-0"
                        >
                            <Wallet class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Mi cuenta</span>
                        </Link>
                    </div>

                    <div class="debt-anim-up debt-delay-1 space-y-3">
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium uppercase tracking-[0.04em] text-[#9BC7EC]">
                                Mi cuenta · Estado de cuenta
                            </p>
                            <h1 class="client-display text-[32px] sm:text-[40px] font-bold tracking-[-0.025em] text-white tabular-nums leading-tight mt-0.5">
                                ${{ formatCurrency(statement.pending_amount) }}
                            </h1>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2.5 pt-3 border-t border-white/15">
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold whitespace-nowrap shadow-sm bg-white"
                                :class="hasDebt ? 'text-[#C91F47]' : 'text-[#15803D]'"
                            >
                                <AlertCircle v-if="hasDebt" class="w-3.5 h-3.5 shrink-0" />
                                <CheckCircle2 v-else class="w-3.5 h-3.5 shrink-0" />
                                <span>
                                    {{ hasDebt
                                        ? `${pendingBottles} ${pluralize(pendingBottles, 'botellón fiado', 'botellones fiados')}`
                                        : 'Al corriente · Sin adeudos' }}
                                </span>
                            </span>

                            <p v-if="clarificationNote" class="text-[11px] text-[#CFE6FA] leading-snug">
                                {{ clarificationNote }}
                            </p>
                        </div>
                    </div>
                </div>
            </header>

            <div class="max-w-3xl mx-auto px-4 sm:px-6 pt-5 sm:pt-6 space-y-4 sm:space-y-5">
                <!-- ========================================================= -->
                <!-- 2. ENTREGAS PENDIENTES DE PAGO                            -->
                <!-- ========================================================= -->
                <section class="debt-anim-up debt-delay-1 rounded-[22px] bg-white border border-[#DCEAF3] p-4 sm:p-5 shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="client-display text-[15px] sm:text-base font-bold text-[#0B2559] flex items-center gap-2.5">
                            <span
                                class="h-9 w-9 rounded-full flex items-center justify-center shrink-0"
                                :class="hasDebt ? 'bg-[#FFF1F3] text-[#C91F47]' : 'bg-[#ECFDF5] text-[#15803D]'"
                            >
                                <Receipt class="w-4 h-4" />
                            </span>
                            <span>Entregas pendientes de pago</span>
                        </h2>

                        <span
                            v-if="pendingCharges.length > 0"
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF1F3] text-[#C91F47] tabular-nums whitespace-nowrap"
                        >
                            {{ pendingCharges.length }} {{ pluralize(pendingCharges.length, 'pedido', 'pedidos') }}
                        </span>
                    </div>

                    <div
                        v-if="pendingCharges.length === 0"
                        class="py-6 px-4 text-center rounded-2xl bg-[#F4FBF6] border border-[#CDEBD6] flex flex-col items-center gap-1.5"
                    >
                        <div class="h-10 w-10 rounded-full bg-[#E8F8F0] text-[#15803D] flex items-center justify-center">
                            <CheckCircle2 class="w-5 h-5" />
                        </div>
                        <p class="client-display text-sm font-bold text-[#0B2559]">Estás al corriente</p>
                        <p class="text-xs text-[#64748B]">No tienes entregas pendientes de pago.</p>
                    </div>

                    <div v-else class="divide-y divide-[#EDF4FA] -mx-1">
                        <component
                            :is="ch.order_id ? Link : 'div'"
                            v-for="ch in pendingCharges"
                            :key="ch.id"
                            :href="ch.order_id ? route('cliente.orders.show', ch.order_id) : undefined"
                            class="px-2.5 py-3 rounded-2xl flex items-center justify-between gap-3 transition"
                            :class="ch.order_id ? 'hover:bg-[#F7FBFF]' : ''"
                        >
                            <div class="min-w-0 space-y-0.5">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="client-display text-xs sm:text-sm font-bold text-[#087FC4] tabular-nums">
                                        {{ ch.order_folio }}
                                    </span>
                                    <span class="text-[11px] text-[#64748B]">
                                        {{ ch.date }}
                                    </span>
                                </div>
                                <p class="text-xs text-[#3B4C62]">
                                    {{ ch.unpaid_units }} {{ pluralize(ch.unpaid_units, 'pendiente', 'pendientes') }}
                                    de {{ ch.quantity_delivered }} {{ pluralize(ch.quantity_delivered, 'entregado', 'entregados') }}
                                    · ${{ formatCurrency(ch.unit_price) }} c/u
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="client-display text-sm sm:text-base font-bold text-[#C91F47] tabular-nums">
                                    ${{ formatCurrency(ch.remaining_amount) }}
                                </span>
                                <ChevronRight v-if="ch.order_id" class="w-4 h-4 text-[#087FC4]" />
                            </div>
                        </component>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- 3. HISTORIAL COMPLETO DE PAGOS Y ABONOS                   -->
                <!-- ========================================================= -->
                <section class="debt-anim-up debt-delay-2 rounded-[22px] bg-white border border-[#DCEAF3] p-4 sm:p-5 shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] space-y-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="client-display text-[15px] sm:text-base font-bold text-[#0B2559] flex items-center gap-2.5">
                            <span class="h-9 w-9 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center shrink-0">
                                <Wallet class="w-4 h-4" />
                            </span>
                            <span>Historial de pagos y abonos</span>
                        </h2>

                        <span class="text-xs font-semibold text-[#64748B] tabular-nums whitespace-nowrap">
                            {{ totalPayments }} {{ pluralize(totalPayments, 'registro', 'registros') }}
                        </span>
                    </div>

                    <div
                        v-if="paymentRows.length === 0"
                        class="py-7 text-center text-xs text-[#64748B] bg-[#F7FBFF] rounded-2xl border border-dashed border-[#CFE6FA]"
                    >
                        Aún no tienes pagos ni abonos registrados.
                    </div>

                    <div v-else class="divide-y divide-[#EDF4FA]">
                        <div
                            v-for="p in paymentRows"
                            :key="p.id"
                            class="py-3.5 first:pt-1 last:pb-1 space-y-1.5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap min-w-0">
                                    <span class="client-display text-base font-bold text-[#0B2559] tabular-nums">
                                        ${{ formatCurrency(p.amount) }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#E8F8F0] text-[#15803D] tabular-nums whitespace-nowrap">
                                        {{ p.bottles_count }} {{ pluralize(p.bottles_count, 'botellón', 'botellones') }}
                                    </span>
                                </div>

                                <span
                                    v-if="p.covered_folios?.length"
                                    class="text-[11px] font-semibold text-[#087FC4] bg-[#EEF7FE] px-2.5 py-0.5 rounded-full shrink-0 tabular-nums"
                                >
                                    {{ p.covered_folios.join(', ') }}
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-1 text-[11px] text-[#64748B]">
                                <span>{{ p.date }} · Cobrado por {{ p.received_by }}</span>
                                <span v-if="p.cash_tendered > p.amount" class="font-semibold text-[#0B2559] tabular-nums">
                                    Efectivo ${{ formatCurrency(p.cash_tendered) }} · Cambio ${{ formatCurrency(p.change_returned) }}
                                </span>
                            </div>

                            <p v-if="p.notes" class="text-[11px] text-[#5E7187] bg-[#F7FBFF] px-3 py-1.5 rounded-xl">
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
                    class="debt-anim-up debt-delay-2 rounded-[22px] bg-white border border-[#DCEAF3] p-4 sm:p-5 shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] space-y-3.5"
                >
                    <h2 class="client-display text-[15px] sm:text-base font-bold text-[#0B2559] flex items-center gap-2.5">
                        <span class="h-9 w-9 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center shrink-0">
                            <Gift class="w-4 h-4" />
                        </span>
                        <span>Promoción 9+1 · Botellones gratis</span>
                    </h2>

                    <div class="space-y-2">
                        <div
                            v-for="item in freeDeliveries"
                            :key="item.id"
                            class="flex items-center justify-between gap-2 text-xs py-2.5 px-3.5 rounded-2xl bg-[#F7FBFF] border border-[#E6F1F8]"
                        >
                            <span class="font-semibold text-[#0B2559] truncate">
                                {{ item.order_folio || 'Promoción semanal' }}
                                <span class="text-[#64748B] font-normal">· {{ item.date }}</span>
                            </span>
                            <span class="font-semibold text-[#15803D] bg-[#E8F8F0] px-2.5 py-0.5 rounded-full tabular-nums shrink-0 whitespace-nowrap">
                                {{ item.bottles_count }} gratis
                            </span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.client-debt-page {
    font-family: 'Manrope', 'Inter', system-ui, -apple-system, sans-serif;
}

.client-display {
    font-family: 'Outfit', 'Manrope', system-ui, -apple-system, sans-serif;
}

@keyframes debtFadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.debt-anim-up {
    animation: debtFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.debt-delay-1 {
    animation-delay: 0.06s;
}

.debt-delay-2 {
    animation-delay: 0.12s;
}

@media (prefers-reduced-motion: reduce) {
    .debt-anim-up {
        animation: none !important;
    }
}
</style>
