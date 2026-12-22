<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';

const props = defineProps({
    unitPrice: {
        type: Number,
        required: true,
    },
    capacity: {
        type: Number,
        default: 20,
    },
    todaySummary: {
        type: Object,
        default: () => ({
            bottles_refilled: 0,
            total_amount: 0,
            services_count: 0,
        }),
    },
    recentRefills: {
        type: Array,
        default: () => [],
    },
    isOperator: {
        type: Boolean,
        default: true,
    },
    isAdmin: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();

useAutoRefreshOnFocus(['unitPrice', 'todaySummary', 'recentRefills'], {
    shouldSkip: () => form.processing || isSubmitting.value,
});

// Formulario de un solo campo editable: cantidad
const form = useForm({
    quantity: 1,
    notes: '',
});

// Cálculo dinámico en tiempo real del importe
const currentTotalNumber = computed(() => {
    const qty = Number(form.quantity) || 0;
    return Math.round(qty * props.unitPrice * 100) / 100;
});

const currentTotal = computed(() => currentTotalNumber.value.toFixed(2));

// Calculadora opcional de cambio en mostrador (no bloquea el registro)
const cashReceived = ref(null);
const quickBills = [20, 50, 100, 200, 500];

const changeSummary = computed(() => {
    if (cashReceived.value === null || cashReceived.value === '') return null;
    const paid = Number(cashReceived.value);
    if (isNaN(paid) || paid <= 0) return null;
    const diff = Math.round((paid - currentTotalNumber.value) * 100) / 100;
    return {
        paid,
        diff,
        isShort: diff < 0,
        absFormatted: Math.abs(diff).toFixed(2),
    };
});

// Controles táctiles de incremento y decremento (mínimo 1)
const increment = (delta = 1) => {
    const current = Number(form.quantity) || 1;
    form.quantity = Math.max(1, Math.min(999, current + delta));
};

const decrement = (delta = 1) => {
    const current = Number(form.quantity) || 1;
    form.quantity = Math.max(1, current - delta);
};

const setQuantity = (val) => {
    form.quantity = Math.max(1, Math.min(999, val));
};

const isSubmitting = ref(false);

const submitRefill = () => {
    if (form.processing || isSubmitting.value) return;
    if (form.quantity < 1) {
        form.quantity = 1;
    }

    isSubmitting.value = true;
    form.post(route('planta.quick-refill.store'), {
        preserveScroll: true,
        onSuccess: () => {
            // Deja listo el formulario para la siguiente atención restableciendo a 1
            form.reset('quantity', 'notes');
            form.quantity = 1;
            cashReceived.value = null;
            isSubmitting.value = false;
        },
        onError: () => {
            isSubmitting.value = false;
        },
        onFinish: () => {
            isSubmitting.value = false;
        },
    });
};

// Control para eliminar registro por equivocación
const refillToDelete = ref(null);
const isDeleting = ref(false);
const mobileTab = ref('cobrar'); // 'cobrar' | 'historial'

const confirmDeleteRefill = (item) => {
    refillToDelete.value = item;
};

const cancelDeleteRefill = () => {
    refillToDelete.value = null;
};

const deleteRefill = () => {
    if (!refillToDelete.value) return;
    isDeleting.value = true;
    router.delete(route('planta.quick-refill.destroy', refillToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            refillToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="Llenado rápido" />

    <AuthenticatedLayout>
        <div class="planta-page bg-[#EBF3FA] min-h-full pb-28 md:pb-12">
            <!-- Encabezado sólido marino profundo -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0C2D48] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(12,45,72,0.45)]">
                <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.05em] text-[#7CC4F8]">
                            Planta · Venta en mostrador
                        </p>
                        <h1 class="planta-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                            Llenado rápido
                        </h1>
                    </div>

                    <div class="px-3.5 py-1.5 rounded-full bg-white/15 text-xs font-bold text-white tabular-nums shrink-0">
                        ${{ Number(unitPrice).toFixed(2) }} <span class="text-[#93CCF5] font-medium">/ {{ capacity }}L</span>
                    </div>
                </div>
            </header>

            <div class="pt-4 sm:pt-6 max-w-6xl mx-auto px-3.5 sm:px-6 lg:px-8 flex flex-col gap-4 sm:gap-5">

                <!-- Pestañas enfocadas en móvil: Cobrar | Turno hoy -->
                <div class="lg:hidden bg-white rounded-full border border-[#D4E4F4] p-1 shadow-sm grid grid-cols-2 gap-1">
                    <button
                        type="button"
                        @click="mobileTab = 'cobrar'"
                        class="planta-display py-2.5 px-3 rounded-full text-xs font-bold transition cursor-pointer"
                        :class="mobileTab === 'cobrar' ? 'bg-[#0891B2] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                    >
                        Cobrar llenado
                    </button>
                    <button
                        type="button"
                        @click="mobileTab = 'historial'"
                        class="planta-display py-2.5 px-3 rounded-full text-xs font-bold transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                        :class="mobileTab === 'historial' ? 'bg-[#0C2D48] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                    >
                        <span>Turno hoy</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                            :class="mobileTab === 'historial' ? 'bg-white/20 text-white' : 'bg-[#EBF4FC] text-[#0C2D48]'"
                        >
                            {{ recentRefills.length }}
                        </span>
                    </button>
                </div>

                <!-- 1. RESUMEN COMPACTO EN MÓVIL (SOLO EN TURNO HOY) + 3 CARDS EN DESKTOP -->
                <div
                    class="sm:hidden bg-[#0C2D48] text-white rounded-[22px] p-3.5 grid grid-cols-3 divide-x divide-white/15 text-center shadow-sm"
                    :class="mobileTab === 'historial' ? 'grid' : 'hidden'"
                >
                    <div class="px-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#7CC4F8] block">Total hoy</span>
                        <span class="planta-display text-lg font-bold text-[#6EE7B7] tabular-nums block mt-0.5">${{ Number(todaySummary.total_amount).toFixed(2) }}</span>
                    </div>
                    <div class="px-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#7CC4F8] block">Llenados</span>
                        <span class="planta-display text-lg font-bold text-white tabular-nums block mt-0.5">{{ todaySummary.bottles_refilled }}</span>
                    </div>
                    <div class="px-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#7CC4F8] block">Servicios</span>
                        <span class="planta-display text-lg font-bold text-white tabular-nums block mt-0.5">{{ todaySummary.services_count }}</span>
                    </div>
                </div>

                <div class="hidden sm:grid order-2 lg:order-1 grid-cols-3 gap-4">
                    <div class="bg-white rounded-[22px] border border-[#D4E4F4] px-5 py-4 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B] block truncate">Total mostrador hoy</span>
                            <div class="mt-1 flex items-baseline gap-1.5">
                                <span class="planta-display text-2xl font-bold text-[#0C2D48] tabular-nums">
                                    ${{ Number(todaySummary.total_amount).toFixed(2) }}
                                </span>
                                <span class="text-xs font-bold text-[#10B981]">MXN</span>
                            </div>
                        </div>
                        <div class="h-11 w-11 rounded-xl bg-[#10B981] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <i class="fa-solid fa-money-bill-wave text-base"></i>
                        </div>
                    </div>

                    <div class="bg-white rounded-[22px] border border-[#D4E4F4] px-5 py-4 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B] block truncate">Llenados hoy</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="planta-display text-2xl font-bold text-[#0C2D48] tabular-nums">
                                    {{ todaySummary.bottles_refilled }}
                                </span>
                                <span class="text-xs font-medium text-[#64748B]">botellones {{ capacity }}L</span>
                            </div>
                        </div>
                        <div class="h-11 w-11 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <i class="fa-solid fa-bottle-water text-base"></i>
                        </div>
                    </div>

                    <div class="bg-white rounded-[22px] border border-[#D4E4F4] px-5 py-4 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B] block truncate">Atenciones hoy</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="planta-display text-2xl font-bold text-[#0C2D48] tabular-nums">
                                    {{ todaySummary.services_count }}
                                </span>
                                <span class="text-xs font-medium text-[#64748B]">servicios</span>
                            </div>
                        </div>
                        <div class="h-11 w-11 rounded-xl bg-[#0C2D48] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <i class="fa-solid fa-users text-base"></i>
                        </div>
                    </div>
                </div>

                <!-- 2. ÁREA DE TRABAJO PRINCIPAL: FORMULARIO (5 COLS) + HISTORIAL (7 COLS) -->
                <div class="order-1 lg:order-2 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    <!-- COLUMNA IZQUIERDA: FORMULARIO DE LLENADO DE MOSTRADOR -->
                    <div
                        class="lg:col-span-5 bg-white rounded-[24px] border border-[#D4E4F4] shadow-[0_8px_24px_-12px_rgba(12,45,72,0.16)] overflow-hidden"
                        :class="mobileTab === 'cobrar' ? 'block' : 'hidden lg:block'"
                    >
                        <form @submit.prevent="submitRefill" class="p-4 sm:p-6 space-y-4">
                            <!-- Zona de selección de cantidad -->
                            <div class="rounded-2xl bg-[#EBF4FC] border border-[#C5DCF0] p-4 sm:p-5 space-y-4">
                                <label for="bottle-quantity" class="block text-center text-xs font-bold uppercase tracking-wider text-[#0C2D48]">
                                    Cantidad de botellones
                                </label>

                                <!-- Control numérico táctil -->
                                <div class="flex items-center justify-center gap-3.5 sm:gap-4">
                                    <button
                                        type="button"
                                        @click="decrement(1)"
                                        :disabled="form.quantity <= 1 || form.processing"
                                        class="h-14 w-14 rounded-full bg-[#0C2D48] hover:bg-[#144063] text-white shadow-sm active:scale-95 transition flex items-center justify-center text-lg disabled:opacity-35 disabled:pointer-events-none cursor-pointer shrink-0"
                                        aria-label="Restar un botellón"
                                    >
                                        <i class="fa-solid fa-minus"></i>
                                    </button>

                                    <div class="flex-1 max-w-[156px] rounded-2xl bg-white border-2 border-[#BFD6EC] focus-within:border-[#0891B2] focus-within:ring-2 focus-within:ring-[#0891B2]/20 px-3 py-3 transition">
                                        <input
                                            id="bottle-quantity"
                                            v-model.number="form.quantity"
                                            type="number"
                                            inputmode="numeric"
                                            min="1"
                                            max="999"
                                            step="1"
                                            required
                                            class="planta-display no-spinners w-full text-center text-4xl font-bold text-[#0C2D48] bg-transparent border-0 p-0 focus:ring-0 focus:outline-none tabular-nums leading-none"
                                        />
                                        <span class="block text-center text-[11px] font-bold uppercase tracking-wider text-[#64748B] mt-1.5">
                                            {{ form.quantity === 1 ? 'botellón' : 'botellones' }}
                                        </span>
                                    </div>

                                    <button
                                        type="button"
                                        @click="increment(1)"
                                        :disabled="form.processing"
                                        class="h-14 w-14 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white shadow-sm active:scale-95 transition flex items-center justify-center text-lg cursor-pointer disabled:opacity-35 shrink-0"
                                        aria-label="Sumar un botellón"
                                    >
                                        <i class="fa-solid fa-plus"></i>
                                    </button>
                                </div>

                                <!-- Accesos rápidos 1 toque -->
                                <div class="grid grid-cols-5 gap-1.5 pt-1">
                                    <button
                                        v-for="preset in [1, 2, 3, 5, 10]"
                                        :key="preset"
                                        type="button"
                                        @click="setQuantity(preset)"
                                        class="h-9 rounded-full text-xs font-bold border transition cursor-pointer tabular-nums"
                                        :class="Number(form.quantity) === preset
                                            ? 'bg-[#0C2D48] text-white border-[#0C2D48] shadow-sm'
                                            : 'bg-white text-[#0C2D48] border-[#BFD6EC] hover:border-[#0891B2]'"
                                    >
                                        {{ preset }}
                                    </button>
                                </div>
                            </div>

                            <!-- Importe Total -->
                            <div class="rounded-2xl bg-[#0C2D48] text-white px-4 py-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="block text-[11px] font-bold uppercase tracking-wider text-[#7CC4F8]">
                                        Total a cobrar
                                    </span>
                                    <span class="block text-xs font-medium text-[#C8E4FA] tabular-nums mt-0.5">
                                        {{ form.quantity || 0 }} {{ form.quantity === 1 ? 'botellón' : 'botellones' }}
                                    </span>
                                </div>

                                <div class="shrink-0 text-right">
                                    <span class="planta-display text-2xl sm:text-[28px] font-bold tracking-tight text-white tabular-nums leading-none">
                                        ${{ currentTotal }}
                                    </span>
                                    <span class="text-[11px] font-bold text-[#7CC4F8] ml-1">MXN</span>
                                </div>
                            </div>

                            <!-- Calculadora rápida de cambio (opcional) -->
                            <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-3.5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">
                                        Paga con (opcional)
                                    </span>
                                    <button
                                        v-if="cashReceived !== null && cashReceived !== ''"
                                        type="button"
                                        @click="cashReceived = null"
                                        class="text-[11px] font-bold text-[#0891B2] hover:underline cursor-pointer"
                                    >
                                        Limpiar
                                    </button>
                                </div>

                                <div class="grid grid-cols-5 gap-1.5">
                                    <button
                                        v-for="bill in quickBills"
                                        :key="bill"
                                        type="button"
                                        @click="cashReceived = Number(cashReceived) === bill ? null : bill"
                                        class="h-8 rounded-full text-[11px] font-bold border transition cursor-pointer tabular-nums"
                                        :class="Number(cashReceived) === bill
                                            ? 'bg-[#0891B2] text-white border-[#0891B2] shadow-sm'
                                            : 'bg-white text-[#0C2D48] border-[#BFD6EC] hover:border-[#0891B2]'"
                                    >
                                        ${{ bill }}
                                    </button>
                                </div>

                                <div
                                    v-if="changeSummary"
                                    class="rounded-xl px-3.5 py-2 flex items-center justify-between gap-2 text-xs font-bold tabular-nums text-white"
                                    :class="changeSummary.isShort ? 'bg-[#C91F47]' : 'bg-[#0891B2]'"
                                >
                                    <span>{{ changeSummary.isShort ? 'Falta por cobrar' : 'Cambio a devolver' }}</span>
                                    <span class="planta-display text-sm font-extrabold">
                                        ${{ changeSummary.absFormatted }}
                                    </span>
                                </div>
                            </div>

                            <!-- Botón Principal Turquesa -->
                            <button
                                type="submit"
                                :disabled="form.processing || isSubmitting"
                                :class="form.processing || isSubmitting
                                    ? 'bg-[#CBD5E1] text-[#64748B] cursor-not-allowed'
                                    : 'bg-[#0891B2] hover:bg-[#0E7490] active:scale-[0.99] text-white shadow-sm cursor-pointer'"
                                class="planta-display w-full min-h-[54px] px-5 rounded-full font-bold text-base flex items-center justify-center gap-2 transition"
                            >
                                <i v-if="form.processing || isSubmitting" class="fa-solid fa-circle-notch fa-spin text-sm"></i>
                                <i v-else class="fa-solid fa-check text-sm"></i>
                                <span>{{ form.processing || isSubmitting ? 'Registrando...' : 'Registrar llenado' }}</span>
                            </button>
                        </form>
                    </div>

                    <!-- COLUMNA DERECHA: HISTORIAL DE ATENCIONES REGISTRADAS HOY -->
                    <div
                        class="lg:col-span-7 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] overflow-hidden"
                        :class="mobileTab === 'historial' ? 'block' : 'hidden lg:block'"
                    >
                        <div class="px-4 sm:px-6 py-3.5 border-b border-[#EBF3FA] flex items-center justify-between gap-3">
                            <h2 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48]">
                                Atenciones de hoy
                            </h2>
                            <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#EBF4FC] text-[#0C2D48] border border-[#BFD6EC] tabular-nums">
                                {{ recentRefills.length }} {{ recentRefills.length === 1 ? 'registro' : 'registros' }}
                            </span>
                        </div>

                        <!-- Estado Vacío -->
                        <div v-if="recentRefills.length === 0" class="py-14 px-6 text-center bg-[#F4F9FD]">
                            <div class="h-12 w-12 rounded-2xl bg-[#0891B2] text-white flex items-center justify-center mx-auto mb-3 shadow-sm">
                                <i class="fa-solid fa-droplet text-lg"></i>
                            </div>
                            <h3 class="planta-display text-sm font-bold text-[#0C2D48]">
                                No se han registrado llenados hoy
                            </h3>
                            <p class="text-xs text-[#64748B] max-w-xs mx-auto mt-1 leading-relaxed">
                                Registra la primera atención en mostrador para ver aquí la hora, operador e importe.
                            </p>
                        </div>

                        <!-- Tabla Escritorio + Tarjetas Móvil -->
                        <template v-else>
                            <div class="hidden sm:block overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-[#F4F9FD] border-b border-[#EBF3FA] text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
                                            <th class="py-3 px-6">Hora</th>
                                            <th class="py-3 px-4">Cantidad</th>
                                            <th class="py-3 px-4">Operador</th>
                                            <th class="py-3 px-4 text-right">Unitario</th>
                                            <th class="py-3 px-4 text-right">Importe</th>
                                            <th class="py-3 px-5 text-right"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-[#EBF3FA] text-sm">
                                        <tr
                                            v-for="item in recentRefills"
                                            :key="item.id"
                                            class="hover:bg-[#F7FAFD] transition-colors"
                                        >
                                            <td class="py-3.5 px-6 whitespace-nowrap text-xs font-semibold text-[#64748B] tabular-nums">
                                                {{ item.time }}
                                            </td>
                                            <td class="py-3.5 px-4 whitespace-nowrap">
                                                <div class="flex items-center gap-2.5">
                                                    <span class="inline-flex items-center justify-center min-w-[28px] h-7 px-2 rounded-lg bg-[#0891B2] text-white text-xs font-bold tabular-nums">
                                                        {{ item.quantity }}
                                                    </span>
                                                    <span class="text-xs font-bold text-[#0C2D48]">
                                                        {{ item.quantity === 1 ? 'botellón' : 'botellones' }}
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#475569]">
                                                {{ item.operator_name }}
                                            </td>
                                            <td class="py-3.5 px-4 text-right whitespace-nowrap text-xs text-[#64748B] tabular-nums">
                                                ${{ Number(item.unit_price).toFixed(2) }}
                                            </td>
                                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#0C2D48] text-white text-xs font-bold tabular-nums">
                                                    ${{ Number(item.total_amount).toFixed(2) }}
                                                </span>
                                            </td>
                                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                                <button
                                                    type="button"
                                                    @click="confirmDeleteRefill(item)"
                                                    class="h-8 w-8 inline-flex items-center justify-center rounded-full text-[#94A3B8] hover:text-[#C91F47] hover:bg-[#FFF1F3] transition cursor-pointer"
                                                    title="Eliminar registro por equivocación"
                                                    aria-label="Eliminar registro"
                                                >
                                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Vista Móvil (< sm) -->
                            <div class="sm:hidden p-3.5 space-y-2.5 bg-[#F4F9FD]">
                                <div
                                    v-for="item in recentRefills"
                                    :key="item.id"
                                    class="p-3.5 rounded-2xl bg-white border border-[#D4E4F4] shadow-[0_2px_8px_rgba(12,45,72,0.04)] flex items-center justify-between gap-3"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="planta-display inline-flex items-center justify-center h-9 w-9 rounded-xl bg-[#0891B2] text-white text-sm font-bold tabular-nums shrink-0 shadow-sm">
                                            {{ item.quantity }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="planta-display text-sm font-bold text-[#0C2D48] truncate leading-tight">
                                                {{ item.quantity }} {{ item.quantity === 1 ? 'botellón' : 'botellones' }}
                                            </p>
                                            <p class="text-[11px] text-[#64748B] truncate mt-0.5 tabular-nums">
                                                {{ item.time }} · {{ item.operator_name }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="planta-display text-sm font-bold text-[#047857] tabular-nums">
                                            ${{ Number(item.total_amount).toFixed(2) }}
                                        </span>
                                        <button
                                            type="button"
                                            @click="confirmDeleteRefill(item)"
                                            class="h-8 w-8 rounded-full flex items-center justify-center bg-[#F4F9FD] border border-[#BFD6EC] text-[#C91F47] hover:bg-[#C91F47] hover:text-white hover:border-[#C91F47] transition cursor-pointer"
                                            title="Eliminar registro por equivocación"
                                            aria-label="Eliminar registro"
                                        >
                                            <i class="fa-solid fa-trash-can text-xs"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de confirmación para eliminar registro de llenado -->
        <div
            v-if="refillToDelete"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0C2D48]/55 backdrop-blur-[2px]"
            @click.self="cancelDeleteRefill"
        >
            <div class="planta-page bg-[#EDF4FB] rounded-[26px] max-w-sm w-full overflow-hidden shadow-2xl">
                <div class="bg-white px-5 pt-5 pb-4 shadow-[0_1px_0_rgba(12,45,72,0.06)] flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-[#C91F47] text-white flex items-center justify-center shrink-0 shadow-sm">
                        <i class="fa-solid fa-trash-can text-sm"></i>
                    </div>
                    <div class="min-w-0">
                        <h3 class="planta-display text-base font-bold text-[#0C2D48]">¿Eliminar registro?</h3>
                        <p class="text-xs text-[#64748B] mt-0.5 tabular-nums">
                            Hora {{ refillToDelete.time }} · {{ refillToDelete.quantity }} bot. (${{ Number(refillToDelete.total_amount).toFixed(2) }})
                        </p>
                    </div>
                </div>

                <div class="p-4 sm:p-5 space-y-4">
                    <p class="text-xs text-[#475569] bg-white p-3.5 rounded-2xl border border-[#D4E4F4] leading-relaxed">
                        Se eliminará este registro por equivocación y se descontará del resumen del día.
                    </p>

                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            @click="cancelDeleteRefill"
                            :disabled="isDeleting"
                            class="h-11 px-4 rounded-full text-xs font-bold text-[#0C2D48] bg-white hover:bg-[#E2EFFB] border border-[#BFD6EC] shadow-sm transition cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="button"
                            @click="deleteRefill"
                            :disabled="isDeleting"
                            class="planta-display h-11 px-4 rounded-full text-xs font-bold text-white bg-[#C91F47] hover:bg-[#A61739] shadow-sm transition inline-flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50"
                        >
                            <i class="fa-solid fa-trash-can text-xs"></i>
                            <span>{{ isDeleting ? 'Eliminando...' : 'Sí, eliminar' }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.planta-page {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.planta-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
.no-spinners::-webkit-outer-spin-button,
.no-spinners::-webkit-inner-spin-button {
    -webkit-appearance: none;
    appearance: none;
    margin: 0;
}

.no-spinners {
    -moz-appearance: textfield;
    appearance: textfield;
}
</style>
