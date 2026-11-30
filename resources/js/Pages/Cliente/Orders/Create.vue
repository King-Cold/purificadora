<script setup>
import { computed } from 'vue';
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
        <div class="bg-[#ECEFF5] min-h-screen py-4 sm:py-7" :class="canOrder ? 'pb-24 lg:pb-8' : 'pb-6 lg:pb-8'">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4 sm:space-y-5">
                <!-- ========================================== -->
                <!-- 1. HERO MORADO (GOTA GRANDE LATERAL)       -->
                <!-- ========================================== -->
                <header class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#1E1545] via-[#2A1E5E] to-[#3B297D] text-white shadow-md px-5 py-5 sm:px-7 sm:py-6 border border-[#34266E]">
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute -right-10 -top-10 w-44 h-44 rounded-full bg-violet-400/15 blur-2xl"
                    ></div>

                    <Droplets
                        aria-hidden="true"
                        class="pointer-events-none absolute -right-5 -bottom-6 sm:-right-4 sm:-bottom-7 w-32 h-32 sm:w-40 sm:h-40 text-sky-300/15 -rotate-12"
                    />

                    <div class="relative z-10 pr-16 sm:pr-24 space-y-1.5">
                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white">
                            Pedir botellones
                        </h1>

                        <div
                            class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold"
                            :class="scheduleStatus.can_receive ? 'text-emerald-300' : 'text-rose-300'"
                        >
                            <span
                                class="h-2 w-2 rounded-full shrink-0"
                                :class="scheduleStatus.can_receive ? 'bg-emerald-400' : 'bg-rose-400'"
                            ></span>
                            <span>{{ scheduleStatus.can_receive ? 'Recepción abierta' : 'Fuera de horario' }}</span>
                        </div>
                    </div>
                </header>

                <!-- ========================================== -->
                <!-- 2. BLOQUEOS COMERCIALES                    -->
                <!-- ========================================== -->
                <section v-if="!canOrder" aria-label="Requisitos para realizar pedido" class="space-y-3">
                    <div
                        v-if="blocks.has_active_order && activeOrder"
                        class="rounded-2xl bg-white border border-violet-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-sm"
                    >
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-xl bg-violet-100 text-[#6D28D9] flex items-center justify-center shrink-0">
                                <Truck class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 class="text-sm font-extrabold text-[#1E1545]">
                                    Ya tienes un pedido activo ({{ activeOrder.folio }})
                                </h2>
                                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                                    Estado actual: <strong>{{ activeOrder.status_label }}</strong>.
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="route('cliente.orders.show', activeOrder.id)"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl text-xs sm:text-sm font-bold text-white bg-[#1E1545] hover:bg-[#2E2363] transition shrink-0"
                        >
                            <span>Seguir pedido</span>
                        </Link>
                    </div>

                    <div
                        v-if="blocks.outside_schedule"
                        class="rounded-2xl bg-amber-50 border border-amber-200 p-5 flex items-start gap-3"
                    >
                        <div class="h-10 w-10 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                            <Clock class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div>
                            <h2 class="text-sm font-extrabold text-amber-950">Horario cerrado</h2>
                            <p class="text-xs sm:text-sm text-amber-900 mt-0.5">{{ scheduleStatus.message }}</p>
                            <p v-if="formattedScheduleInline" class="text-xs text-amber-800 mt-1 font-semibold">
                                Recepción: {{ formattedScheduleInline }}
                            </p>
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
                                <h2 class="text-sm font-extrabold text-[#1E1545]">Registra tu domicilio</h2>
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
                                <h2 class="text-sm font-extrabold text-[#1E1545]">Agrega tu apodo</h2>
                                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                                    Necesitamos un apodo o referencia para identificarte al entregar tus botellones.
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="`${route('profile.edit')}#nickname`"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl text-xs sm:text-sm font-bold text-white bg-[#1E1545] hover:bg-[#2E2363] transition shrink-0"
                        >
                            <UserCog class="w-4 h-4" aria-hidden="true" />
                            <span>Agregar apodo</span>
                        </Link>
                    </div>

                    <div
                        v-if="blocks.no_bottles"
                        class="rounded-2xl bg-white border border-indigo-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-sm"
                    >
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-xl bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                                <Droplets class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 class="text-sm font-extrabold text-[#1E1545]">Configura tus botellones</h2>
                                <p class="text-xs sm:text-sm text-slate-600 mt-0.5">
                                    Indica en tu cuenta cuántos botellones Fijos o de Cambio manejas.
                                </p>
                            </div>
                        </div>

                        <Link
                            :href="route('profile.edit')"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-xl text-xs sm:text-sm font-bold text-white bg-[#1E1545] hover:bg-[#2E2363] transition shrink-0"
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
                <!-- 3. SELECTOR LIMPIO Y RESUMEN               -->
                <!-- ========================================== -->
                <form @submit.prevent="submitOrder" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <!-- Columna principal -->
                    <div class="lg:col-span-7 space-y-5">
                        <!-- Tarjeta única de cantidad -->
                        <section class="rounded-2xl bg-white border border-[#DCE3EE] shadow-[0_2px_10px_rgba(30,21,69,0.05)] overflow-hidden">
                            <!-- Cabecera con tinte suave -->
                            <div
                                class="px-5 py-4 border-b flex items-start justify-between gap-3"
                                :class="activeModality === 'fixed'
                                    ? 'bg-[#F5F7FF] border-[#E4E9FF]'
                                    : activeModality === 'exchange'
                                        ? 'bg-[#F0F9FF] border-[#DCEFFB]'
                                        : 'bg-[#F8FAFC] border-[#E2E8F0]'"
                            >
                                <div class="flex items-start gap-3 min-w-0">
                                    <span
                                        v-if="activeModality === 'fixed'"
                                        class="h-11 w-11 rounded-2xl bg-white text-[#4338CA] border border-[#DCE4FE] shadow-xs flex items-center justify-center shrink-0"
                                    >
                                        <Package class="w-5 h-5" aria-hidden="true" />
                                    </span>
                                    <span
                                        v-else
                                        class="h-11 w-11 rounded-2xl bg-white text-[#0071BA] border border-[#BAE6FD] shadow-xs flex items-center justify-center shrink-0"
                                    >
                                        <Droplets class="w-5 h-5" aria-hidden="true" />
                                    </span>

                                    <div class="min-w-0">
                                        <h2 class="text-base sm:text-lg font-extrabold text-[#1E1545] leading-snug">
                                            {{ activeModality === 'fixed' ? 'Botellones Fijos' : activeModality === 'exchange' ? 'Botellones de Cambio' : 'Elige tu cantidad' }}
                                        </h2>
                                        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">
                                            {{ activeModality === 'fixed'
                                                ? 'Se lavan, llenan y regresan tus propios envases'
                                                : activeModality === 'exchange'
                                                    ? 'Entregas envase vacío y recibes lleno al instante'
                                                    : 'Configura tus botellones en Mi cuenta' }}
                                        </p>
                                    </div>
                                </div>

                                <span
                                    v-if="maxQuantity > 0"
                                    class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white border tabular-nums shrink-0"
                                    :class="activeModality === 'fixed'
                                        ? 'text-[#4338CA] border-[#DCE4FE]'
                                        : 'text-[#0369A1] border-[#BAE6FD]'"
                                >
                                    Máx. {{ maxQuantity }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-5">

                            <!-- Selector protagonista -->
                            <div
                                v-if="activeModality === 'fixed' || activeModality === 'exchange'"
                                class="rounded-2xl p-4 sm:p-5 border flex flex-col items-center gap-4"
                                :class="activeModality === 'fixed'
                                    ? 'bg-[#F5F7FF] border-[#DCE4FE]'
                                    : 'bg-[#F0F9FF] border-[#CFE8FA]'"
                            >
                                <div class="flex items-center justify-center gap-2 flex-wrap text-center">
                                    <label
                                        :for="activeModality === 'fixed' ? 'fixed-qty-input' : 'exchange-qty-input'"
                                        class="text-[11px] font-bold uppercase tracking-wider text-slate-600"
                                    >
                                        Cantidad a solicitar (20 L)
                                    </label>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-white border border-slate-200 text-[#1E1545] tabular-nums">
                                        ${{ formatCurrency(unitPrice) }} c/u
                                    </span>
                                </div>

                                <div class="flex items-center justify-center gap-3">
                                    <button
                                        type="button"
                                        @click="activeModality === 'fixed' ? decrementFixed() : decrementExchange()"
                                        :disabled="!canOrder || currentQuantity <= 1"
                                        :aria-label="activeModality === 'fixed' ? 'Disminuir botellones fijos' : 'Disminuir botellones de cambio'"
                                        class="h-12 w-12 rounded-2xl bg-white border border-slate-200 text-[#1E1545] shadow-sm disabled:opacity-40 flex items-center justify-center transition cursor-pointer"
                                        :class="activeModality === 'fixed'
                                            ? 'hover:bg-[#EEF2FF] hover:border-[#6366F1]/40 hover:text-[#4338CA]'
                                            : 'hover:bg-[#E0F2FE] hover:border-[#0284C7]/40 hover:text-[#0071BA]'"
                                    >
                                        <Minus class="w-5 h-5" aria-hidden="true" />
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
                                        class="w-24 h-12 text-center font-mono font-black text-2xl rounded-2xl border-2 border-[#C7D2FE] focus:border-[#4338CA] focus:ring-2 focus:ring-[#4338CA]/15 bg-white text-[#1E1545] tabular-nums shadow-sm [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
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
                                        class="w-24 h-12 text-center font-mono font-black text-2xl rounded-2xl border-2 border-[#BAE6FD] focus:border-[#0071BA] focus:ring-2 focus:ring-[#0071BA]/15 bg-white text-[#1E1545] tabular-nums shadow-sm [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                    />

                                    <button
                                        type="button"
                                        @click="activeModality === 'fixed' ? incrementFixed() : incrementExchange()"
                                        :disabled="!canOrder || currentQuantity >= maxQuantity"
                                        :aria-label="activeModality === 'fixed' ? 'Aumentar botellones fijos' : 'Aumentar botellones de cambio'"
                                        class="h-12 w-12 rounded-2xl bg-white border border-slate-200 text-[#1E1545] shadow-sm disabled:opacity-40 flex items-center justify-center transition cursor-pointer"
                                        :class="activeModality === 'fixed'
                                            ? 'hover:bg-[#EEF2FF] hover:border-[#6366F1]/40 hover:text-[#4338CA]'
                                            : 'hover:bg-[#E0F2FE] hover:border-[#0284C7]/40 hover:text-[#0071BA]'"
                                    >
                                        <Plus class="w-5 h-5" aria-hidden="true" />
                                    </button>
                                </div>

                                <!-- Chips de selección rápida -->
                                <div v-if="quickQuantities.length > 0 && canOrder" class="flex flex-wrap justify-center gap-2" role="group" aria-label="Cantidades rápidas">
                                    <button
                                        v-for="qty in quickQuantities"
                                        :key="qty"
                                        type="button"
                                        @click="setQuantity(qty)"
                                        class="px-4 py-2 min-h-[40px] rounded-xl text-xs font-extrabold border transition cursor-pointer tabular-nums focus-visible:outline-none focus-visible:ring-2"
                                        :class="currentQuantity === qty
                                            ? (activeModality === 'fixed'
                                                ? 'bg-[#4338CA] text-white border-[#4338CA] shadow-sm focus-visible:ring-[#4338CA]/40'
                                                : 'bg-[#0071BA] text-white border-[#0071BA] shadow-sm focus-visible:ring-[#0071BA]/40')
                                            : 'bg-white text-[#1E1545] border-slate-200 hover:bg-white/80 hover:border-slate-300'"
                                    >
                                        {{ qty === maxQuantity ? `Todos (${qty})` : `${qty}` }}
                                    </button>
                                </div>
                            </div>

                            <div v-else class="rounded-2xl bg-slate-50 border border-dashed border-slate-300 p-6 text-center text-xs text-slate-600">
                                No hay botellones configurados en tu cuenta todavía.
                            </div>

                            <!-- Indicaciones dentro de la misma tarjeta -->
                            <div class="pt-3 border-t border-[#E9E7F0] space-y-2">
                                <div class="flex items-center justify-between gap-3">
                                    <label for="order-notes" class="text-sm font-extrabold text-[#1E1545] inline-flex items-center gap-1.5">
                                        <MessageSquareQuote class="w-4 h-4 text-slate-400" aria-hidden="true" />
                                        <span>Indicaciones (opcional)</span>
                                    </label>
                                    <span class="text-xs font-semibold text-slate-400 tabular-nums shrink-0">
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
                                    class="w-full rounded-xl border-slate-200 bg-[#F8FAFC] focus:bg-white text-base sm:text-sm text-[#1E1545] placeholder:text-slate-400 transition disabled:opacity-60"
                                    :class="activeModality === 'fixed'
                                        ? 'focus:border-[#4338CA] focus:ring-[#4338CA]/20'
                                        : 'focus:border-[#0071BA] focus:ring-[#0071BA]/20'"
                                ></textarea>
                            </div>
                            </div>
                        </section>
                    </div>

                    <!-- Columna derecha: Dirección + Confirmación escritorio -->
                    <aside class="lg:col-span-5 lg:sticky lg:top-20 space-y-4">
                        <div class="rounded-2xl bg-white border border-[#DCE3EE] shadow-[0_2px_10px_rgba(30,21,69,0.05)] overflow-hidden">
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
                                <div v-if="address" class="rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] p-3.5 space-y-1">
                                    <p class="text-sm font-extrabold text-[#1E1545] break-words">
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
                                <div class="hidden lg:block border-t border-[#F1EFF6] pt-3.5 space-y-3.5 text-sm">
                                    <div v-if="freePromoBottles > 0" class="flex items-center justify-between text-xs text-emerald-700 font-semibold">
                                        <span>Promoción semanal 9+1 (1 gratis)</span>
                                        <span class="tabular-nums">-${{ formatCurrency(discountAmount) }}</span>
                                    </div>

                                    <div class="flex items-baseline justify-between">
                                        <span class="font-extrabold text-[#1E1545]">Total a pagar</span>
                                        <span class="text-2xl font-black text-[#1E1545] tabular-nums">
                                            ${{ formatCurrency(totalAmountToPay) }}
                                        </span>
                                    </div>

                                    <button
                                        type="submit"
                                        :disabled="isSubmitDisabled"
                                        class="inline-flex w-full items-center justify-center gap-2 px-5 py-3.5 min-h-[48px] rounded-xl text-sm font-extrabold text-white bg-[#1E1545] hover:bg-[#2E2363] shadow-sm transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6D28D9]"
                                    >
                                        <CheckCircle2 class="w-5 h-5 text-emerald-400" aria-hidden="true" />
                                        <span>{{ form.processing ? 'Registrando pedido...' : 'Confirmar pedido' }}</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </aside>

                    <!-- Barra fija móvil de confirmación (encima del bottom nav) -->
                    <div
                        v-if="canOrder"
                        class="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-30 lg:hidden bg-[#F8FAFC]/95 backdrop-blur-md border-t border-[#DCE3EE] px-4 py-3 shadow-[0_-6px_20px_rgba(30,21,69,0.08)]"
                    >
                        <div class="max-w-lg mx-auto flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="text-[11px] font-semibold text-slate-500 block truncate">
                                    {{ totalSelectedBottles }} {{ totalSelectedBottles === 1 ? 'botellón' : 'botellones' }}
                                    <template v-if="freePromoBottles > 0"> • 1 gratis (9+1)</template>
                                </span>
                                <span class="text-lg font-black text-[#1E1545] tabular-nums block leading-tight">
                                    ${{ formatCurrency(totalAmountToPay) }}
                                </span>
                            </div>

                            <button
                                type="submit"
                                :disabled="isSubmitDisabled"
                                class="inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[48px] rounded-xl text-sm font-extrabold text-white bg-[#1E1545] hover:bg-[#2E2363] shadow-sm transition cursor-pointer disabled:opacity-50 shrink-0"
                            >
                                <CheckCircle2 class="w-[18px] h-[18px] text-emerald-400 shrink-0" aria-hidden="true" />
                                <span>{{ form.processing ? 'Enviando...' : 'Confirmar pedido' }}</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
