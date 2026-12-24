<script setup>
import { computed, onMounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    Droplets,
    Package,
    MapPin,
    Clock,
    AlertTriangle,
    CheckCircle2,
    Minus,
    Plus,
    Truck,
    UserCog,
    MessageSquareQuote,
} from 'lucide-vue-next';

const props = defineProps({
    customer: {
        type: Object,
        default: null,
    },
    address: {
        type: Object,
        default: null,
    },
    activeOrder: {
        type: Object,
        default: null,
    },
    scheduleStatus: {
        type: Object,
        required: true,
    },
    scheduleSummary: {
        type: [Object, String],
        default: '',
    },
    blocks: {
        type: Object,
        required: true,
    },
    canOrder: {
        type: Boolean,
        default: false,
    },
    pricing: {
        type: Object,
        default: () => ({
            unit_price: 15,
            has_free_bottle_promo: false,
        }),
    },
});

const registeredFixed = computed(() => props.customer?.fixed_bottles_count ?? 0);
const registeredExchange = computed(() => props.customer?.exchange_bottles_count ?? 0);

useAutoRefreshOnFocus(['scheduleStatus', 'activeOrder', 'blocks', 'canOrder', 'pricing']);

const activeModality = computed(() => {
    if (registeredFixed.value > 0) return 'fixed';
    if (registeredExchange.value > 0) return 'exchange';
    return null;
});

const maxQuantity = computed(() => {
    if (activeModality.value === 'fixed') return registeredFixed.value;
    if (activeModality.value === 'exchange') return registeredExchange.value;
    return 0;
});

const quickQuantities = computed(() => {
    const max = maxQuantity.value;
    if (max <= 0) return [];
    const presets = [1, 2, 3, 5].filter((n) => n < max);
    if (!presets.includes(max)) {
        presets.push(max);
    }
    return presets;
});

const formattedSchedule = computed(() => {
    const raw = props.scheduleSummary;
    if (!raw) return null;

    if (typeof raw === 'string') {
        return {
            days: 'Horario de recepción',
            intervals: raw,
            breakLabel: null,
        };
    }

    const days = raw.days_applied || 'Lunes a Domingo';
    const intervalsList = Array.isArray(raw.order_intervals) && raw.order_intervals.length > 0
        ? raw.order_intervals
        : [raw.morning_attention, raw.afternoon_attention].filter(Boolean);

    return {
        days,
        intervals: intervalsList.join(' y '),
        breakLabel: raw.break_period
            ? `Descanso presencial: ${raw.break_period} (puedes pedir en línea)`
            : null,
    };
});

const formattedScheduleInline = computed(() => {
    if (!formattedSchedule.value) return '';
    return [formattedSchedule.value.days, formattedSchedule.value.intervals].filter(Boolean).join(' • ');
});

const form = useForm({
    fixed_quantity: registeredFixed.value > 0 ? 1 : 0,
    exchange_quantity: registeredFixed.value === 0 && registeredExchange.value > 0 ? 1 : 0,
    notes: '',
});

const currentQuantity = computed(() => {
    return activeModality.value === 'fixed' ? form.fixed_quantity : form.exchange_quantity;
});

const totalSelectedBottles = computed(() => {
    return (Number(form.fixed_quantity) || 0) + (Number(form.exchange_quantity) || 0);
});

const unitPrice = computed(() => Number(props.pricing?.unit_price ?? 15));
const freePromoBottles = computed(() => {
    return props.pricing?.has_free_bottle_promo && totalSelectedBottles.value >= 1 ? 1 : 0;
});
const subtotalAmount = computed(() => totalSelectedBottles.value * unitPrice.value);
const discountAmount = computed(() => freePromoBottles.value * unitPrice.value);
const totalAmountToPay = computed(() => Math.max(0, subtotalAmount.value - discountAmount.value));

const formatCurrency = (val) => {
    const num = Number(val) || 0;
    return num.toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const isSubmitDisabled = computed(() => {
    return !props.canOrder || form.processing || totalSelectedBottles.value <= 0;
});

const setQuantity = (qty) => {
    if (activeModality.value === 'fixed') {
        form.fixed_quantity = Math.min(Math.max(1, qty), registeredFixed.value);
        form.exchange_quantity = 0;
    } else if (activeModality.value === 'exchange') {
        form.exchange_quantity = Math.min(Math.max(1, qty), registeredExchange.value);
        form.fixed_quantity = 0;
    }
};

onMounted(() => {
    let initialQty = null;
    try {
        const params = new URLSearchParams(window.location.search);
        const queryQty = parseInt(params.get('qty') || '', 10);
        if (Number.isInteger(queryQty) && queryQty >= 1) {
            initialQty = queryQty;
        }
        const storedQty = parseInt(sessionStorage.getItem('puritronic_pending_qty') || '', 10);
        sessionStorage.removeItem('puritronic_pending_qty');
        if (!initialQty && Number.isInteger(storedQty) && storedQty >= 1) {
            initialQty = storedQty;
        }
    } catch {}

    if (initialQty && maxQuantity.value > 0) {
        setQuantity(initialQty);
    }
});

const incrementFixed = () => {
    if (form.fixed_quantity < registeredFixed.value) form.fixed_quantity++;
};

const decrementFixed = () => {
    if (form.fixed_quantity > 1) form.fixed_quantity--;
};

const incrementExchange = () => {
    if (form.exchange_quantity < registeredExchange.value) form.exchange_quantity++;
};

const decrementExchange = () => {
    if (form.exchange_quantity > 1) form.exchange_quantity--;
};

const clampFixed = () => {
    let val = parseInt(form.fixed_quantity, 10);
    if (isNaN(val) || val < 1) val = 1;
    if (val > registeredFixed.value) val = registeredFixed.value;
    form.fixed_quantity = val;
};

const clampExchange = () => {
    let val = parseInt(form.exchange_quantity, 10);
    if (isNaN(val) || val < 1) val = 1;
    if (val > registeredExchange.value) val = registeredExchange.value;
    form.exchange_quantity = val;
};

const submitOrder = () => {
    if (isSubmitDisabled.value) return;
    form.post(route('cliente.orders.store'), {
        preserveScroll: true,
    });
};

const activeErrorList = computed(() => {
    return Object.entries(form.errors).map(([key, msg]) => ({ key, msg }));
});
</script>

<template>
    <Head title="Pedir botellones" />

    <AuthenticatedLayout>
        <div class="client-order-page bg-[#F5FAFF] min-h-full" :class="(activeModality === 'fixed' || activeModality === 'exchange') ? 'pb-28 lg:pb-10' : 'pb-8 lg:pb-10'">
            <!-- ========================================== -->
            <!-- 1. ENCABEZADO MINIMALISTA Y LIMPIO         -->
            <!-- ========================================== -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#07377B] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(6,46,104,0.38)]">
                <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7">
                    <div class="order-anim-up">
                        <p class="text-[11px] sm:text-xs font-medium tracking-[0.04em] uppercase text-[#9BC7EC]">
                            Nuevo pedido · 20 L
                        </p>
                        <h1 class="client-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                            Pedir botellones
                        </h1>
                    </div>
                </div>
            </header>

            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 sm:pt-6 space-y-5">
                <!-- ========================================== -->
                <!-- 2. BLOQUEOS COMERCIALES                    -->
                <!-- ========================================== -->
                <section v-if="!canOrder" aria-label="Requisitos para realizar pedido" class="order-anim-up order-delay-1 space-y-3">
                    <div
                        v-if="blocks.has_active_order && activeOrder"
                        class="rounded-[22px] bg-white border border-[#DCEAF3] p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)]"
                    >
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-full bg-[#E5F4FD] text-[#087FC4] flex items-center justify-center shrink-0">
                                <Truck class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 class="client-display text-sm sm:text-base font-bold text-[#0B2559]">
                                    Ya tienes un pedido activo ({{ activeOrder.folio }})
                                </h2>
                                <p class="text-xs sm:text-sm text-[#5E7187] mt-0.5">
                                    Estado actual: <strong class="text-[#0B2559]">{{ activeOrder.status_label }}</strong>.
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="route('cliente.orders.show', activeOrder.id)"
                            class="client-display inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-full text-xs sm:text-sm font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] transition shrink-0"
                        >
                            <span>Seguir pedido</span>
                        </Link>
                    </div>

                    <div
                        v-if="blocks.outside_schedule"
                        class="relative overflow-hidden rounded-[22px] bg-white border border-[#F3D2DA] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 sm:p-5"
                    >
                        <Clock
                            aria-hidden="true"
                            class="pointer-events-none select-none absolute -right-4 -bottom-4 w-24 h-24 -rotate-12 text-[#C91F47]/[0.08]"
                        />

                        <div class="relative z-10 flex items-center gap-3.5">
                            <div class="h-10 w-10 rounded-full bg-[#FFF1F3] text-[#C91F47] flex items-center justify-center shrink-0">
                                <Clock class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <h2 class="client-display text-[15px] sm:text-base font-bold text-[#0B2559] leading-snug">
                                    Horario cerrado
                                </h2>
                                <p class="text-xs sm:text-[13px] text-[#64748B] mt-0.5">
                                    {{ scheduleStatus.message }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="formattedScheduleInline"
                            class="relative z-10 mt-3.5 pt-3 border-t border-[#F1F5F9] flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs"
                        >
                            <span class="inline-flex items-center gap-1.5 font-semibold text-[#C91F47]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#C91F47]"></span>
                                Recepción
                            </span>
                            <span class="font-semibold text-[#0B2559]">{{ formattedScheduleInline }}</span>
                        </div>
                    </div>

                    <div
                        v-if="blocks.no_address"
                        class="rounded-2xl bg-white border border-rose-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-sm"
                    >
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                                <MapPin class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 class="text-sm font-extrabold text-[#0B2559]">Registra tu domicilio</h2>
                                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                                    Necesitamos tu dirección para enviar tus botellones.
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="route('cliente.addresses.create')"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl text-xs sm:text-sm font-bold text-white bg-rose-600 hover:bg-rose-700 transition shrink-0"
                        >
                            <MapPin class="w-4 h-4" aria-hidden="true" />
                            <span>Registrar domicilio</span>
                        </Link>
                    </div>

                    <div
                        v-if="blocks.no_nickname"
                        class="rounded-2xl bg-white border border-amber-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-sm"
                    >
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                                <UserCog class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 class="text-sm font-extrabold text-[#0B2559]">Agrega tu apodo</h2>
                                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                                    Necesitamos un apodo o referencia para identificarte al entregar tus botellones.
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="`${route('profile.edit')}#nickname`"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl text-xs sm:text-sm font-bold text-white bg-[#0B3B78] hover:bg-[#082E5E] transition shrink-0"
                        >
                            <UserCog class="w-4 h-4" aria-hidden="true" />
                            <span>Agregar apodo</span>
                        </Link>
                    </div>

                    <div
                        v-if="blocks.no_bottles"
                        class="rounded-2xl bg-white border border-[#CFE6FA] p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-sm"
                    >
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-xl bg-[#E5F4FD] text-[#087FC4] flex items-center justify-center shrink-0">
                                <Droplets class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 class="text-sm font-extrabold text-[#0B2559]">Configura tus botellones</h2>
                                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                                    Indica en tu cuenta cuántos botellones Fijos o de Cambio manejas.
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="route('profile.edit')"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl text-xs sm:text-sm font-bold text-white bg-[#0B3B78] hover:bg-[#082E5E] transition shrink-0"
                        >
                            <UserCog class="w-4 h-4" aria-hidden="true" />
                            <span>Configurar envases</span>
                        </Link>
                    </div>

                    <div
                        v-if="blocks.no_customer"
                        class="rounded-2xl bg-rose-50 border border-rose-200 p-5 flex items-start gap-3"
                    >
                        <AlertTriangle class="w-5 h-5 text-rose-700 shrink-0 mt-0.5" aria-hidden="true" />
                        <p class="text-sm font-semibold text-rose-900">
                            No encontramos un perfil de cliente activo vinculado a tu usuario.
                        </p>
                    </div>
                </section>

                <!-- Errores de validación -->
                <div
                    v-if="activeErrorList.length > 0"
                    role="alert"
                    class="rounded-2xl bg-rose-50 border border-rose-200 p-4 space-y-1"
                >
                    <p class="text-xs font-extrabold text-rose-900 uppercase tracking-wide flex items-center gap-1.5">
                        <AlertTriangle class="w-4 h-4" aria-hidden="true" />
                        <span>Revisa tu pedido</span>
                    </p>
                    <ul class="list-disc list-inside text-xs sm:text-sm text-rose-800 space-y-0.5">
                        <li v-for="err in activeErrorList" :key="err.key">{{ err.msg }}</li>
                    </ul>
                </div>

                <!-- ========================================== -->
                <!-- 3. SELECTOR PROTAGONISTA Y RESUMEN         -->
                <!-- ========================================== -->
                <form id="client-order-form" @submit.prevent="submitOrder" class="order-anim-up order-delay-2 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <!-- Columna principal -->
                    <div class="lg:col-span-7 space-y-3.5">
                        <!-- Título visible arriba de la tarjeta: Botellones Fijos / Máx. X -->
                        <div class="flex items-center justify-between gap-2 px-0.5">
                            <h2 class="client-display text-base sm:text-lg font-bold text-[#0B2559] tracking-[-0.01em] flex items-center gap-2">
                                <span class="h-4 w-[3px] rounded-full bg-[#087FC4]" aria-hidden="true"></span>
                                <span>{{ activeModality === 'fixed' ? 'Botellones Fijos' : activeModality === 'exchange' ? 'Botellones de Cambio' : 'Elige tu cantidad' }}</span>
                            </h2>
                            <span
                                v-if="maxQuantity > 0"
                                class="px-3 py-1 rounded-full text-xs font-bold bg-[#E5F4FD] text-[#087FC4] tabular-nums shrink-0"
                            >
                                Máx. {{ maxQuantity }}
                            </span>
                        </div>

                        <!-- Tarjeta única de cantidad -->
                        <section class="rounded-[26px] bg-white border border-[#E4F0FA] shadow-[0_12px_30px_-16px_rgba(11,59,120,0.16)] overflow-hidden">
                            <div class="p-4 sm:p-6 space-y-5">
                                <!-- BLOQUE PROTAGONISTA: SELECTOR DE CANTIDAD EN AZUL MARINO -->
                                <div
                                    v-if="activeModality === 'fixed' || activeModality === 'exchange'"
                                    class="relative overflow-hidden rounded-[22px] bg-[#0B3B78] text-white p-5 sm:p-6 shadow-[0_14px_30px_-14px_rgba(7,43,97,0.48)] space-y-5"
                                >
                                    <div
                                        aria-hidden="true"
                                        class="pointer-events-none absolute -right-10 -top-10 w-36 h-36 rounded-full bg-white/10"
                                    ></div>

                                    <!-- Pregunta centrada arriba del selector -->
                                    <div class="relative z-10 text-center space-y-2">
                                        <label
                                            :for="activeModality === 'fixed' ? 'fixed-qty-input' : 'exchange-qty-input'"
                                            class="client-display block text-base sm:text-lg font-bold text-white tracking-[-0.01em]"
                                        >
                                            ¿Cuántos botellones necesitas?
                                        </label>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-white/15 border border-white/20 text-[#E5F4FD] tabular-nums">
                                            <Package v-if="activeModality === 'fixed'" class="w-3.5 h-3.5 text-sky-300 shrink-0" aria-hidden="true" />
                                            <Droplets v-else class="w-3.5 h-3.5 text-sky-300 shrink-0" aria-hidden="true" />
                                            <span>${{ formatCurrency(unitPrice) }} c/u · 20 L</span>
                                        </span>
                                    </div>

                                    <!-- Controles grandes y táctiles -->
                                    <div class="relative z-10 flex items-center justify-center gap-4 sm:gap-5 py-1">
                                        <button
                                            type="button"
                                            @click="activeModality === 'fixed' ? decrementFixed() : decrementExchange()"
                                            :disabled="!canOrder || currentQuantity <= 1"
                                            :aria-label="activeModality === 'fixed' ? 'Disminuir botellones fijos' : 'Disminuir botellones de cambio'"
                                            class="h-14 w-14 rounded-full bg-white text-[#0B3B78] hover:bg-[#E5F4FD] shadow-[0_8px_18px_-6px_rgba(4,28,68,0.45)] disabled:opacity-35 disabled:cursor-not-allowed flex items-center justify-center transition active:scale-95 cursor-pointer"
                                        >
                                            <Minus class="w-6 h-6 stroke-[2.5]" aria-hidden="true" />
                                        </button>

                                        <input
                                            v-if="activeModality === 'fixed'"
                                            id="fixed-qty-input"
                                            type="number"
                                            min="1"
                                            :max="registeredFixed"
                                            v-model.number="form.fixed_quantity"
                                            @blur="clampFixed"
                                            :disabled="!canOrder"
                                            class="client-display w-28 h-16 text-center font-bold text-4xl sm:text-5xl rounded-2xl border-2 border-white/30 focus:border-white focus:ring-0 bg-white/15 text-white tabular-nums [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                        />
                                        <input
                                            v-else
                                            id="exchange-qty-input"
                                            type="number"
                                            min="1"
                                            :max="registeredExchange"
                                            v-model.number="form.exchange_quantity"
                                            @blur="clampExchange"
                                            :disabled="!canOrder"
                                            class="client-display w-28 h-16 text-center font-bold text-4xl sm:text-5xl rounded-2xl border-2 border-white/30 focus:border-white focus:ring-0 bg-white/15 text-white tabular-nums [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                        />

                                        <button
                                            type="button"
                                            @click="activeModality === 'fixed' ? incrementFixed() : incrementExchange()"
                                            :disabled="!canOrder || currentQuantity >= maxQuantity"
                                            :aria-label="activeModality === 'fixed' ? 'Aumentar botellones fijos' : 'Aumentar botellones de cambio'"
                                            class="h-14 w-14 rounded-full bg-white text-[#0B3B78] hover:bg-[#E5F4FD] shadow-[0_8px_18px_-6px_rgba(4,28,68,0.45)] disabled:opacity-35 disabled:cursor-not-allowed flex items-center justify-center transition active:scale-95 cursor-pointer"
                                        >
                                            <Plus class="w-6 h-6 stroke-[2.5]" aria-hidden="true" />
                                        </button>
                                    </div>

                                    <!-- Chips de selección rápida -->
                                    <div v-if="quickQuantities.length > 0 && canOrder" class="relative z-10 flex flex-wrap justify-center gap-2" role="group" aria-label="Cantidades rápidas">
                                        <button
                                            v-for="qty in quickQuantities"
                                            :key="qty"
                                            type="button"
                                            @click="setQuantity(qty)"
                                            class="client-display px-4 py-2 min-h-[38px] rounded-full text-xs font-bold border transition cursor-pointer tabular-nums focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                                            :class="currentQuantity === qty
                                                ? 'bg-white text-[#0B3B78] border-white shadow-sm'
                                                : 'bg-white/15 text-white border-white/25 hover:bg-white/25'"
                                        >
                                            {{ qty === maxQuantity ? `Todos (${qty})` : `${qty}` }}
                                        </button>
                                    </div>

                                    <!-- Total estimado en vivo dentro del bloque protagonista -->
                                    <div class="relative z-10 pt-3 border-t border-white/15 flex items-center justify-between gap-2 text-xs sm:text-sm">
                                        <span class="text-[#CFE8FC] font-medium">
                                            {{ totalSelectedBottles }} {{ totalSelectedBottles === 1 ? 'botellón' : 'botellones' }}
                                            <template v-if="freePromoBottles > 0"> · 1 gratis (9+1)</template>
                                        </span>
                                        <span class="client-display text-lg sm:text-xl font-bold text-white tabular-nums">
                                            ${{ formatCurrency(totalAmountToPay) }}
                                        </span>
                                    </div>
                                </div>

                                <div v-else class="rounded-2xl bg-[#F4FAFE] border border-dashed border-[#B7DDF7] p-6 text-center text-xs text-slate-600">
                                    No hay botellones configurados en tu cuenta todavía.
                                </div>

                                <!-- Indicaciones dentro de la misma tarjeta -->
                                <div class="pt-3 border-t border-[#EAF3FA] space-y-2">
                                    <div class="flex items-center justify-between gap-3">
                                        <label for="order-notes" class="client-display text-sm font-bold text-[#0B2559] inline-flex items-center gap-1.5">
                                            <MessageSquareQuote class="w-4 h-4 text-[#087FC4]" aria-hidden="true" />
                                            <span>Indicaciones (opcional)</span>
                                        </label>
                                        <span class="text-xs font-medium text-[#7B93AC] tabular-nums shrink-0">
                                            {{ form.notes.length }} / 500
                                        </span>
                                    </div>

                                    <textarea
                                        id="order-notes"
                                        v-model="form.notes"
                                        rows="2"
                                        maxlength="500"
                                        :disabled="!canOrder"
                                        placeholder="Ej. Tocar el portón azul o dejar junto a la puerta"
                                        class="w-full rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white text-base sm:text-sm text-[#0B2559] placeholder:text-[#94A3B8] focus:border-[#087FC4] focus:ring-[#087FC4]/20 transition disabled:opacity-60"
                                    ></textarea>
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- Columna derecha: Dirección + Confirmación escritorio -->
                    <aside class="lg:col-span-5 lg:sticky lg:top-20 space-y-4">
                        <div class="rounded-2xl bg-white border border-[#DCEAF3] shadow-[0_2px_10px_rgba(11,59,120,0.06)] overflow-hidden">
                            <div class="px-5 py-3.5 bg-[#F0FDF4] border-b border-[#DCFCE7] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="h-8 w-8 rounded-xl bg-[#DCFCE7] text-[#15803D] flex items-center justify-center shrink-0">
                                        <MapPin class="w-4 h-4" aria-hidden="true" />
                                    </span>
                                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#14532D]">
                                        Datos de entrega
                                    </h2>
                                </div>
                                <span
                                    v-if="address?.zone_label"
                                    class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-white text-[#15803D] border border-[#BBF7D0]"
                                >
                                    {{ address.zone_label }}
                                </span>
                            </div>

                            <div class="p-5 space-y-4">
                                <div v-if="address" class="rounded-xl bg-[#F4FAFE] border border-[#DCEAF3] p-3.5 space-y-1">
                                    <p class="text-sm font-extrabold text-[#0B2559] break-words">
                                        {{ address.full_address }}
                                    </p>
                                    <p v-if="address.between_streets" class="text-xs text-slate-600 break-words">
                                        {{ address.between_streets }}
                                    </p>
                                    <p v-if="address.reference" class="text-xs text-slate-500 break-words">
                                        Ref.: {{ address.reference }}
                                    </p>
                                </div>

                                <!-- Total y botón solo visibles en escritorio (en móvil vive en la barra inferior) -->
                                <div class="hidden lg:block border-t border-[#DCEAF3] pt-3.5 space-y-3.5 text-sm">
                                    <div v-if="freePromoBottles > 0" class="flex items-center justify-between text-xs text-emerald-700 font-semibold">
                                        <span>Promoción semanal 9+1 (1 gratis)</span>
                                        <span class="tabular-nums">-${{ formatCurrency(discountAmount) }}</span>
                                    </div>

                                    <div class="flex items-baseline justify-between">
                                        <span class="font-extrabold text-[#0B2559]">Total a pagar</span>
                                        <span class="text-2xl font-black text-[#0B2559] tabular-nums">
                                            ${{ formatCurrency(totalAmountToPay) }}
                                        </span>
                                    </div>

                                    <button
                                        type="submit"
                                        :disabled="isSubmitDisabled"
                                        class="inline-flex w-full items-center justify-center gap-2 px-5 py-3.5 min-h-[48px] rounded-xl text-sm font-extrabold text-white bg-[#0B3B78] hover:bg-[#082E5E] shadow-sm transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                                    >
                                        <CheckCircle2 class="w-5 h-5 text-emerald-400" aria-hidden="true" />
                                        <span>{{ form.processing ? 'Registrando pedido...' : 'Confirmar pedido' }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </aside>

                </form>
            </div>

            <!-- Barra fija móvil de confirmación (fuera de contenedores con transform para flotar siempre encima del bottom nav) -->
            <div
                v-if="activeModality === 'fixed' || activeModality === 'exchange'"
                class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-30 lg:hidden bg-white/95 backdrop-blur-md border-t border-[#DCEAF3] px-4 py-3 shadow-[0_-8px_24px_-8px_rgba(11,59,120,0.14)]"
            >
                <div class="max-w-lg mx-auto flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="text-[11px] font-semibold text-[#64748B] block truncate">
                            {{ totalSelectedBottles }} {{ totalSelectedBottles === 1 ? 'botellón' : 'botellones' }}
                            <template v-if="freePromoBottles > 0"> • 1 gratis (9+1)</template>
                        </span>
                        <span class="client-display text-xl font-bold text-[#0B2559] tabular-nums block leading-tight">
                            ${{ formatCurrency(totalAmountToPay) }}
                        </span>
                    </div>

                    <button
                        type="submit"
                        form="client-order-form"
                        :disabled="isSubmitDisabled"
                        class="client-display inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[48px] rounded-full text-sm font-bold text-white bg-[#0B3B78] hover:bg-[#082E5E] shadow-sm transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed shrink-0"
                    >
                        <CheckCircle2 class="w-[18px] h-[18px] text-emerald-400 shrink-0" aria-hidden="true" />
                        <span>{{ form.processing ? 'Enviando...' : 'Confirmar pedido' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.client-order-page {
    font-family: 'Manrope', 'Inter', ui-sans-serif, system-ui, sans-serif;
}

.client-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}

@keyframes orderFadeUp {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.order-anim-up {
    animation: orderFadeUp 0.42s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.order-delay-1 {
    animation-delay: 0.07s;
}

.order-delay-2 {
    animation-delay: 0.14s;
}

@media (prefers-reduced-motion: reduce) {
    .order-anim-up {
        animation: none;
    }
}
</style>
