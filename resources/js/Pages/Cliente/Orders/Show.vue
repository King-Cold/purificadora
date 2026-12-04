<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    AlertTriangle,
    ArrowLeft,
    Check,
    CheckCircle2,
    ChevronDown,
    Clock,
    Droplets,
    FileText,
    MapPin,
    Package,
    Phone,
    Receipt,
    RefreshCw,
    Send,
    Star,
    Truck,
    UserRound,
    Wallet,
    XCircle,
} from 'lucide-vue-next';

const props = defineProps({
    order: {
        type: Object,
        required: true,
    },
    last_updated_at: {
        type: String,
        default: '',
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const isRefreshing = ref(false);
const showCancelModal = ref(false);
const showHistory = ref(false);

const cancelForm = useForm({
    reason: '',
});

const hoverRating = ref(0);
const reviewForm = useForm({
    rating: 5,
    comment: '',
});

const ratingLabels = ['', 'Malo', 'Regular', 'Bueno', 'Muy bueno', 'Excelente'];
const displayedRating = computed(() => hoverRating.value || reviewForm.rating);

const submitReview = () => {
    if (reviewForm.processing) return;
    reviewForm.post(route('cliente.orders.review.store', props.order.id), {
        preserveScroll: true,
    });
};

const refreshOrder = () => {
    isRefreshing.value = true;
    router.reload({
        preserveScroll: true,
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

useAutoRefreshOnFocus(['order', 'last_updated_at'], {
    shouldSkip: () => isRefreshing.value || showCancelModal.value || reviewForm.processing,
});

const openCancelModal = () => {
    cancelForm.reset();
    cancelForm.clearErrors();
    showCancelModal.value = true;
};

const closeCancelModal = () => {
    showCancelModal.value = false;
};

const submitCancellation = () => {
    if (cancelForm.processing) return;
    cancelForm.post(route('cliente.orders.cancel', props.order.id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
        },
    });
};

const formatCurrency = (val) => {
    const num = Number(val) || 0;
    return num.toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const exchangeProgress = computed(() => props.order.operational_progress?.exchange || null);
const fixedProgress = computed(() => props.order.operational_progress?.fixed || null);

// Modalidad exclusiva actual (con soporte limpio si un pedido histórico tuviera ambos)
const orderModality = computed(() => {
    const fixedQty = Number(props.order.fixed_quantity || 0);
    const exchangeQty = Number(props.order.exchange_quantity || 0);
    const total = Number(props.order.total_bottles || 0);

    if (fixedQty > 0 && exchangeQty > 0) {
        return {
            type: 'mixed',
            badge: `${fixedQty} Fijos + ${exchangeQty} Cambio (20 L)`,
            isFixed: false,
        };
    }
    if (fixedQty > 0) {
        return {
            type: 'fixed',
            badge: `${fixedQty} ${fixedQty === 1 ? 'botellón Fijo' : 'botellones Fijos'} (20 L)`,
            isFixed: true,
        };
    }
    return {
        type: 'exchange',
        badge: `${exchangeQty || total} ${(exchangeQty || total) === 1 ? 'botellón de Cambio' : 'botellones de Cambio'} (20 L)`,
        isFixed: false,
    };
});

// Solo mostrar métricas operativas parciales cuando hay avance real o incidencia/custodia (no ceros innecesarios)
const activeStageHighlights = computed(() => {
    const list = [];

    if (exchangeProgress.value) {
        const e = exchangeProgress.value;
        const hasPartialOrDone = e.delivered_quantity > 0 || e.cancelled_quantity > 0;
        if (hasPartialOrDone && !props.order.is_cancelled) {
            const isComplete = e.delivered_quantity >= e.quantity_requested && e.cancelled_quantity === 0;
            list.push({
                id: 'exchange',
                title: e.label,
                summary: `${e.delivered_quantity} de ${e.quantity_requested} entregados`,
                cancelled: e.cancelled_quantity > 0 ? `${e.cancelled_quantity} cancelado(s)` : null,
                tone: isComplete ? 'green' : 'blue',
            });
        }
    }

    if (fixedProgress.value) {
        const f = fixedProgress.value;
        const hasCustodyOrDelivery =
            f.collected_quantity > 0 || f.delivered_quantity > 0 || f.cancelled_quantity > 0;
        if (hasCustodyOrDelivery && !props.order.is_cancelled) {
            const isComplete = f.delivered_quantity >= f.quantity_requested && f.cancelled_quantity === 0;
            list.push({
                id: 'fixed',
                title: f.label,
                summary:
                    f.delivered_quantity > 0
                        ? `${f.delivered_quantity} de ${f.quantity_requested} devueltos`
                        : `${f.collected_quantity} de ${f.quantity_requested} recolectados`,
                cancelled: f.cancelled_quantity > 0 ? `${f.cancelled_quantity} cancelado(s)` : null,
                tone: isComplete ? 'green' : 'teal',
            });
        }
    }

    return list;
});

const statusStyle = computed(() => {
    const key = props.order.operational_progress?.overall_stage_key || props.order.status;
    if (key === 'cancelado' || props.order.is_cancelled) {
        return {
            pill: 'bg-[#FDECF2] text-[#C93266]',
            trackingBadge: 'bg-[#FDECF2] border-[#F9C4D6] text-[#C93266]',
            label: props.order.operational_progress?.overall_stage_label || props.order.status_label,
        };
    }
    if (key === 'entregado') {
        return {
            pill: 'bg-[#EEF8EF] text-[#2F7D39]',
            trackingBadge: 'bg-[#EEF8EF] border-[#BCE3C1] text-[#2F7D39]',
            label: props.order.operational_progress?.overall_stage_label || props.order.status_label,
        };
    }
    if (key === 'en_reparticion' || key === 'asignado_a_ruta') {
        return {
            pill: 'bg-[#EEF4FE] text-[#3B76DF]',
            trackingBadge: 'bg-[#EEF4FE] border-[#C5DAFC] text-[#3B76DF]',
            label: props.order.operational_progress?.overall_stage_label || props.order.status_label,
        };
    }
    return {
        pill: 'bg-[#DCF6F6] text-[#077B79]',
        trackingBadge: 'bg-[#DCF6F6] border-[#AEEAEA] text-[#077B79]',
        label: props.order.operational_progress?.overall_stage_label || props.order.status_label,
    };
});

const trackerSteps = computed(() => {
    const isFixedFlow = orderModality.value.isFixed;
    const key = props.order.operational_progress?.overall_stage_key || props.order.status;

    if (!isFixedFlow) {
        const isDelivered = key === 'entregado';
        const labels = ['Pendiente', 'Entregado'];
        return labels.map((label, idx) => ({
            number: idx + 1,
            label,
            done: isDelivered || idx < 0,
            active: !isDelivered && idx === 0,
        }));
    }

    let currentStep = 1;
    if (key === 'entregado') {
        currentStep = 4;
    } else if (key === 'lavando' || key === 'listo_para_entregar' || key === 'en_reparticion') {
        currentStep = 3;
    } else if (key === 'llevando_a_planta') {
        currentStep = 2;
    }

    const labels = ['Pendiente', 'Recolección', 'En planta', 'Devuelto'];

    return labels.map((label, idx) => ({
        number: idx + 1,
        label,
        done: currentStep > idx + 1 || key === 'entregado',
        active: currentStep === idx + 1 && key !== 'entregado',
    }));
});

const hasBilling = computed(() => {
    return (props.order.charges && props.order.charges.length > 0) ||
           (props.order.payments && props.order.payments.length > 0);
});

const hasLogistics = computed(() => {
    return Boolean(props.order.address || props.order.notes);
});

const getChargeBadgeClass = (charge) => {
    if (charge.is_waived_promotion) {
        return 'bg-[#FFEED1] border-[#F5DFB5] text-[#9A5508]';
    }
    if (charge.status === 'paid') {
        return 'bg-[#EEF8EF] border-[#BCE3C1] text-[#2F7D39]';
    }
    if (charge.status === 'partially_paid') {
        return 'bg-[#FFEED1] border-[#F5DFB5] text-[#9A5508]';
    }
    return 'bg-[#FDECF2] border-[#F9C4D6] text-[#C93266]';
};
</script>

<template>
    <Head :title="`Pedido ${order.folio}`" />

    <AuthenticatedLayout>
        <div class="bg-[#F6F6FA] min-h-full py-4 sm:py-7 pb-8 lg:pb-10">
            <div class="max-w-4xl mx-auto px-3.5 sm:px-6 lg:px-8 space-y-4 sm:space-y-5">

                <!-- ========================================== -->
                <!-- 1. HERO COMPACTO DEL PEDIDO                -->
                <!-- ========================================== -->
                <header
                    class="relative overflow-hidden rounded-3xl bg-[#1E1545] text-white shadow-sm p-5 sm:p-6 border border-[#2C2061]"
                >
                    <svg
                        viewBox="0 0 900 180"
                        preserveAspectRatio="none"
                        class="absolute inset-0 w-full h-full pointer-events-none select-none"
                        aria-hidden="true"
                    >
                        <path
                            d="M0,130 C220,95 430,165 690,120 C790,104 850,125 900,110 L900,180 L0,180 Z"
                            fill="#2C2061"
                            fill-opacity="0.65"
                        />
                        <path
                            d="M0,155 C260,135 510,175 900,140 L900,180 L0,180 Z"
                            fill="#089D9B"
                            fill-opacity="0.16"
                        />
                    </svg>

                    <div class="relative z-10 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <Link
                                :href="route('cliente.orders.index')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-white/90 hover:text-white bg-white/10 hover:bg-white/20 border border-white/15 transition"
                            >
                                <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>Mis pedidos</span>
                            </Link>

                            <button
                                type="button"
                                @click="refreshOrder"
                                :disabled="isRefreshing"
                                aria-label="Actualizar estado del pedido"
                                title="Actualizar estado"
                                class="inline-flex items-center justify-center h-9 w-9 rounded-xl text-white bg-white/15 hover:bg-white/25 border border-white/20 transition cursor-pointer disabled:opacity-60 shrink-0"
                            >
                                <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': isRefreshing }" aria-hidden="true" />
                            </button>
                        </div>

                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="px-2.5 py-0.5 rounded-lg text-xs font-extrabold" :class="statusStyle.pill">
                                    {{ statusStyle.label }}
                                </span>
                                <span class="text-xs font-medium text-white/75 tabular-nums">
                                    {{ order.created_at }}
                                </span>
                            </div>

                            <h1 class="text-2xl sm:text-3xl font-black tracking-tight font-mono tabular-nums break-all">
                                {{ order.folio }}
                            </h1>

                            <div class="pt-0.5">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-white/90">
                                    <Package v-if="orderModality.isFixed" class="w-3.5 h-3.5 shrink-0 text-[#86E5E3]" aria-hidden="true" />
                                    <Droplets v-else class="w-3.5 h-3.5 shrink-0 text-[#8CB4F8]" aria-hidden="true" />
                                    <span>{{ orderModality.badge }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- Alertas Flash -->
                <div
                    v-if="flashSuccess"
                    role="status"
                    class="rounded-2xl bg-[#EEF8EF] border border-[#BCE3C1] p-4 flex items-center gap-3 text-sm font-semibold text-[#235F2C]"
                >
                    <CheckCircle2 class="w-5 h-5 text-[#4BAF58] shrink-0" aria-hidden="true" />
                    <span>{{ flashSuccess }}</span>
                </div>

                <div
                    v-if="flashError"
                    role="alert"
                    class="rounded-2xl bg-[#FDECF2] border border-[#F9C4D6] p-4 flex items-center gap-3 text-sm font-semibold text-[#C93266]"
                >
                    <AlertTriangle class="w-5 h-5 text-[#F45288] shrink-0" aria-hidden="true" />
                    <span>{{ flashError }}</span>
                </div>

                <!-- Motivo de cancelación -->
                <div
                    v-if="order.is_cancelled"
                    class="rounded-2xl bg-[#FDECF2] border border-[#F9C4D6] p-4 sm:p-5 flex items-start gap-3"
                >
                    <div class="h-9 w-9 rounded-xl bg-white border border-[#F9C4D6] text-[#F45288] flex items-center justify-center shrink-0">
                        <XCircle class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-sm font-extrabold text-[#1E1545]">Pedido cancelado</h2>
                        <p class="text-xs sm:text-sm text-[#9D234D] mt-0.5 break-words">
                            {{ order.cancellation_reason || 'El pedido fue cancelado.' }}
                        </p>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- 2. SEGUIMIENTO EN VIVO + HISTORIAL         -->
                <!-- ========================================== -->
                <section
                    v-if="order.operational_progress"
                    aria-labelledby="tracking-heading"
                    class="rounded-2xl bg-white border border-[#E6E4F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-4 sm:p-5 space-y-4"
                >
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <div class="h-10 w-10 rounded-xl bg-[#DCF6F6] border border-[#AEEAEA] text-[#089D9B] flex items-center justify-center shrink-0">
                                <Truck class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <h2 id="tracking-heading" class="text-sm sm:text-base font-extrabold text-[#1E1545]">
                                    Seguimiento de entrega
                                </h2>
                                <p class="text-xs sm:text-sm text-[#5E5A70] mt-0.5 leading-relaxed">
                                    {{ order.operational_progress.explanation }}
                                </p>
                            </div>
                        </div>

                        <span
                            class="inline-flex items-center px-2.5 py-1 rounded-xl text-[11px] font-extrabold border shrink-0"
                            :class="statusStyle.trackingBadge"
                        >
                            {{ statusStyle.label }}
                        </span>
                    </div>

                    <!-- Stepper conectado con verde fresco #4BAF58 para completados y azul #598FEF para activo -->
                    <div
                        v-if="!order.is_cancelled"
                        class="rounded-2xl bg-[#F8F8FC] border border-[#EAE8F2] px-2.5 sm:px-5 py-4"
                    >
                        <ol
                            class="flex items-start justify-between w-full"
                            :class="trackerSteps.length === 2 ? 'max-w-xs mx-auto' : ''"
                            aria-label="Etapas del pedido"
                        >
                            <li
                                v-for="(step, idx) in trackerSteps"
                                :key="step.number"
                                class="relative flex-1 min-w-0 flex flex-col items-center text-center gap-2"
                            >
                                <!-- Línea izquierda conectora -->
                                <span
                                    v-if="idx > 0"
                                    aria-hidden="true"
                                    class="absolute top-[15px] left-0 right-1/2 h-[3px] transition-colors"
                                    :class="step.done ? 'bg-[#4BAF58]' : step.active ? 'bg-[#598FEF]' : 'bg-[#E2DFEC]'"
                                ></span>

                                <!-- Línea derecha conectora -->
                                <span
                                    v-if="idx < trackerSteps.length - 1"
                                    aria-hidden="true"
                                    class="absolute top-[15px] left-1/2 right-0 h-[3px] transition-colors"
                                    :class="step.done ? 'bg-[#4BAF58]' : 'bg-[#E2DFEC]'"
                                ></span>

                                <!-- Nodo circular -->
                                <div
                                    class="relative z-10 h-8 w-8 rounded-full flex items-center justify-center text-xs font-extrabold border-2 transition-all ring-4 ring-[#F8F8FC]"
                                    :class="step.done
                                        ? 'bg-[#4BAF58] text-white border-[#4BAF58] shadow-sm shadow-[#4BAF58]/25'
                                        : step.active
                                            ? 'bg-[#598FEF] text-white border-[#598FEF] shadow-sm shadow-[#598FEF]/25'
                                            : 'bg-white text-[#9A96AB] border-[#D9D5E8]'"
                                >
                                    <Check v-if="step.done" class="w-4 h-4 stroke-[2.5]" aria-hidden="true" />
                                    <span v-else>{{ step.number }}</span>
                                </div>

                                <span
                                    class="text-[10px] sm:text-xs leading-tight px-1 break-words w-full"
                                    :class="step.active
                                        ? 'font-extrabold text-[#3B76DF]'
                                        : step.done
                                            ? 'font-bold text-[#1E1545]'
                                            : 'font-medium text-[#8C879E]'"
                                >
                                    {{ step.label }}
                                </span>
                            </li>
                        </ol>
                    </div>

                    <!-- Resumen compacto por modalidad -->
                    <div v-if="activeStageHighlights.length > 0" class="space-y-2">
                        <div
                            v-for="hl in activeStageHighlights"
                            :key="hl.id"
                            class="rounded-xl px-3.5 py-2.5 bg-[#FAFAFD] border border-[#E6E4F0] flex flex-wrap items-center justify-between gap-2 text-xs"
                        >
                            <span class="font-bold text-[#4B475C]">{{ hl.title }}</span>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span
                                    class="px-2.5 py-0.5 rounded-lg font-extrabold tabular-nums border"
                                    :class="hl.tone === 'green'
                                        ? 'bg-[#EEF8EF] border-[#BCE3C1] text-[#2F7D39]'
                                        : hl.tone === 'teal'
                                            ? 'bg-[#DCF6F6] border-[#AEEAEA] text-[#077B79]'
                                            : 'bg-[#EEF4FE] border-[#C5DAFC] text-[#3B76DF]'"
                                >
                                    {{ hl.summary }}
                                </span>
                                <span
                                    v-if="hl.cancelled"
                                    class="px-2 py-0.5 rounded-lg font-bold bg-[#FDECF2] border border-[#F9C4D6] text-[#C93266]"
                                >
                                    {{ hl.cancelled }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Acordeón limpio para historial de movimientos -->
                    <div v-if="order.history && order.history.length > 0" class="pt-1 border-t border-[#F1F0F7]">
                        <button
                            type="button"
                            @click="showHistory = !showHistory"
                            :aria-expanded="showHistory"
                            class="w-full flex items-center justify-between px-3.5 py-2.5 min-h-[42px] rounded-xl text-xs font-bold text-[#1E1545] bg-[#F8F8FC] hover:bg-[#F1F0F7] border border-[#EAE8F2] transition cursor-pointer"
                        >
                            <span class="flex items-center gap-2">
                                <Clock class="w-3.5 h-3.5 text-[#089D9B]" aria-hidden="true" />
                                <span>Historial de movimientos ({{ order.history.length }})</span>
                            </span>
                            <ChevronDown
                                class="w-4 h-4 text-[#7A758E] transition-transform"
                                :class="{ 'rotate-180': showHistory }"
                                aria-hidden="true"
                            />
                        </button>

                        <ol v-show="showHistory" class="mt-3.5 relative border-l-2 border-[#E6E4F0] ml-3.5 space-y-4 pl-5 pb-1">
                            <li v-for="item in order.history" :key="item.id" class="relative">
                                <span
                                    class="absolute -left-[27px] top-1 h-3 w-3 rounded-full border-2 border-white shadow-sm"
                                    :class="item.new_status === 'cancelled'
                                        ? 'bg-[#F45288]'
                                        : item.new_status === 'delivered'
                                            ? 'bg-[#4BAF58] ring-4 ring-[#EEF8EF]'
                                            : item.new_status === 'in_route'
                                                ? 'bg-[#598FEF]'
                                                : 'bg-[#089D9B]'"
                                    aria-hidden="true"
                                ></span>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <span class="text-xs sm:text-sm font-extrabold text-[#1E1545]">
                                        {{ item.new_status_label }}
                                    </span>
                                    <span class="text-[11px] font-medium text-[#7A758E] tabular-nums">
                                        {{ item.created_at }}
                                    </span>
                                </div>
                                <p v-if="item.reason" class="text-xs text-[#5E5A70] mt-0.5 break-words">
                                    {{ item.reason }}
                                </p>
                            </li>
                        </ol>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- 3. ENTREGA Y PAGOS EN TARJETAS SEPARADAS   -->
                <!-- ========================================== -->
                <div
                    v-if="hasLogistics || hasBilling"
                    class="grid grid-cols-1 gap-4"
                    :class="{ 'md:grid-cols-2': hasLogistics && hasBilling }"
                >
                    <!-- Tarjeta A: Dirección e indicaciones -->
                    <section
                        v-if="hasLogistics"
                        class="rounded-2xl bg-white border border-[#E6E4F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-4 sm:p-5 flex flex-col justify-between gap-3.5"
                    >
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-[#EEF4FE] border border-[#C5DAFC] text-[#598FEF] flex items-center justify-center shrink-0">
                                        <MapPin class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                    <h2 class="text-sm font-extrabold text-[#1E1545] truncate">
                                        Dirección de entrega
                                    </h2>
                                </div>

                                <span
                                    v-if="order.address?.zone_label"
                                    class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-[#EEF4FE] border border-[#C5DAFC] text-[#3B76DF] shrink-0"
                                >
                                    {{ order.address.zone_label }}
                                </span>
                            </div>

                            <div v-if="order.address" class="space-y-2 pt-0.5">
                                <p class="text-[15px] font-extrabold text-[#1E1545] leading-snug break-words">
                                    {{ order.address.full_address }}
                                </p>
                                <p v-if="order.address.between_streets" class="text-xs text-[#5E5A70] break-words">
                                    {{ order.address.between_streets }}
                                </p>
                                <p v-if="order.address.reference" class="text-xs text-[#5E5A70] break-words">
                                    <span class="font-bold text-[#3B76DF]">Ref.:</span> {{ order.address.reference }}
                                </p>
                            </div>

                            <!-- Notas del pedido -->
                            <div
                                v-if="order.notes"
                                class="rounded-xl bg-[#FFF9EE] border border-[#F5DFB5] px-3 py-2.5 space-y-0.5"
                            >
                                <div class="flex items-center gap-1.5 text-[11px] font-extrabold text-[#9A5508]">
                                    <FileText class="w-3.5 h-3.5 text-[#E88300]" aria-hidden="true" />
                                    <span>Indicaciones</span>
                                </div>
                                <p class="text-xs text-[#6B430C] leading-relaxed break-words">
                                    {{ order.notes }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="order.address?.recipient_name || order.address?.recipient_phone"
                            class="pt-3 border-t border-[#F1F0F7] flex flex-wrap items-center justify-between gap-2 text-xs text-[#5E5A70]"
                        >
                            <span v-if="order.address.recipient_name" class="inline-flex items-center gap-1.5 min-w-0">
                                <UserRound class="w-3.5 h-3.5 text-[#9A96AB] shrink-0" aria-hidden="true" />
                                <strong class="text-[#1E1545] truncate">{{ order.address.recipient_name }}</strong>
                            </span>
                            <span v-if="order.address.recipient_phone" class="inline-flex items-center gap-1 text-[#4B475C] font-semibold tabular-nums">
                                <Phone class="w-3 h-3 text-[#598FEF] shrink-0" aria-hidden="true" />
                                <span>{{ order.address.recipient_phone }}</span>
                            </span>
                        </div>
                    </section>

                    <!-- Tarjeta B: Importes y pagos -->
                    <section
                        v-if="hasBilling"
                        class="rounded-2xl bg-white border border-[#E6E4F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-4 sm:p-5 space-y-3"
                    >
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-[#EEF8EF] border border-[#BCE3C1] text-[#4BAF58] flex items-center justify-center shrink-0">
                                <Receipt class="w-4 h-4" aria-hidden="true" />
                            </div>
                            <h2 class="text-sm font-extrabold text-[#1E1545]">
                                Importes y pagos
                            </h2>
                        </div>

                        <div
                            v-if="order.charges && order.charges.length > 0"
                            class="rounded-xl border border-[#EAE8F2] bg-[#FAFAFD] divide-y divide-[#EFEFF6]"
                        >
                            <div
                                v-for="charge in order.charges"
                                :key="charge.id"
                                class="px-3.5 py-2.5 flex items-center justify-between gap-3"
                            >
                                <div class="min-w-0 space-y-1">
                                    <span class="text-xs sm:text-sm font-bold text-[#1E1545] block">
                                        {{ charge.bottle_type_label }} × {{ charge.quantity_delivered }}
                                    </span>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex px-2 py-0.5 rounded-md text-[11px] font-bold border"
                                            :class="getChargeBadgeClass(charge)"
                                        >
                                            {{ charge.status_label }}
                                        </span>
                                        <span
                                            v-if="charge.status === 'partially_paid'"
                                            class="text-[11px] font-semibold text-[#9A5508] tabular-nums"
                                        >
                                            Abonado ${{ formatCurrency(charge.paid_amount) }} · Resta ${{ formatCurrency(Math.max(0, Number(charge.total_amount) - Number(charge.paid_amount))) }}
                                        </span>
                                    </div>
                                </div>
                                <span class="text-base font-black text-[#1E1545] tabular-nums shrink-0">
                                    {{ charge.is_waived_promotion ? '$0.00' : `$${formatCurrency(charge.total_amount)}` }}
                                </span>
                            </div>
                        </div>

                        <div v-if="order.payments && order.payments.length > 0" class="space-y-2">
                            <div
                                v-for="payment in order.payments"
                                :key="payment.id"
                                class="rounded-xl bg-[#EEF8EF]/75 border border-[#BCE3C1] px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2"
                            >
                                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                    <div class="w-8 h-8 rounded-lg bg-white border border-[#BCE3C1] text-[#4BAF58] flex items-center justify-center shrink-0 mt-0.5">
                                        <Wallet class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0 space-y-0.5">
                                        <span class="text-xs sm:text-sm font-extrabold text-[#1E1545] block tabular-nums">
                                            {{ payment.other_orders_amount > 0 ? 'Abono aplicado:' : 'Pago' }} ${{ formatCurrency(payment.amount) }} ({{ payment.bottles_count }} u.)
                                        </span>
                                        <span
                                            v-if="payment.other_orders_amount > 0"
                                            class="text-[11px] font-semibold text-[#9A5508] block break-words tabular-nums"
                                        >
                                            Total del pago: ${{ formatCurrency(payment.total_payment_amount) }} (${{ formatCurrency(payment.other_orders_amount) }} aplicado en {{ payment.other_folios?.length ? payment.other_folios.join(', ') : 'otros pedidos' }})
                                        </span>
                                        <span class="text-[11px] text-[#2F7D39] font-semibold block tabular-nums">{{ payment.date }}</span>
                                    </div>
                                </div>
                                <span v-if="payment.change_returned > 0" class="text-xs font-bold text-[#2F7D39] tabular-nums shrink-0">
                                    Cambio: ${{ formatCurrency(payment.change_returned) }}
                                </span>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- ========================================== -->
                <!-- 4. CALIFICACIÓN Y COMENTARIO (5 ESTRELLAS) -->
                <!-- ========================================== -->
                <section
                    v-if="order.can_review || order.review"
                    id="calificar"
                    aria-labelledby="review-heading"
                    class="rounded-2xl bg-white border border-[#E6E4F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-4 sm:p-5 space-y-4 scroll-mt-20"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-xl bg-[#FFEED1] border border-[#F5DFB5] text-[#E88300] flex items-center justify-center shrink-0">
                                <Star class="w-5 h-5 fill-[#FA9B13] text-[#E88300]" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 id="review-heading" class="text-sm sm:text-base font-extrabold text-[#1E1545]">
                                    {{ order.review ? 'Tu calificación del pedido' : 'Califica tu experiencia' }}
                                </h2>
                                <p class="text-xs sm:text-sm text-[#5E5A70] mt-0.5">
                                    {{ order.review
                                        ? 'Gracias por compartir tu opinión con Puritronic.'
                                        : '¿Qué te pareció nuestro servicio? Puntúa con estrellas y deja un comentario.' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Formulario cuando aún no se califica -->
                    <form v-if="order.can_review && !order.review" @submit.prevent="submitReview" class="space-y-3.5">
                        <div class="rounded-xl bg-[#FFFDF7] border border-[#F5E8CE] px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-1" role="radiogroup" aria-label="Calificación de 1 a 5 estrellas">
                                <button
                                    v-for="star in 5"
                                    :key="star"
                                    type="button"
                                    @click="reviewForm.rating = star"
                                    @mouseenter="hoverRating = star"
                                    @mouseleave="hoverRating = 0"
                                    :aria-label="`${star} ${star === 1 ? 'estrella' : 'estrellas'}`"
                                    :aria-pressed="reviewForm.rating === star"
                                    class="p-1.5 rounded-xl transition active:scale-95 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#FA9B13]"
                                >
                                    <Star
                                        class="w-7 h-7 transition-colors"
                                        :class="star <= displayedRating
                                            ? 'fill-[#FA9B13] text-[#FA9B13]'
                                            : 'text-[#D6D2E4] fill-transparent'"
                                    />
                                </button>
                            </div>

                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-white border border-[#F5DFB5] text-[#9A5508]">
                                <span class="tabular-nums">{{ displayedRating }}/5</span>
                                <span>· {{ ratingLabels[displayedRating] }}</span>
                            </span>
                        </div>

                        <p v-if="reviewForm.errors.rating" class="text-xs text-[#C93266] font-semibold">
                            {{ reviewForm.errors.rating }}
                        </p>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="order-review-comment" class="text-xs font-bold text-[#1E1545]">
                                    Tu comentario *
                                </label>
                                <span class="text-[11px] font-semibold text-[#9A96AB] tabular-nums">
                                    {{ reviewForm.comment.length }}/500
                                </span>
                            </div>
                            <textarea
                                id="order-review-comment"
                                v-model="reviewForm.comment"
                                rows="3"
                                maxlength="500"
                                required
                                placeholder="Cuéntanos sobre la calidad del agua, puntualidad o atención del repartidor..."
                                class="w-full rounded-xl border border-[#E6E4F0] bg-[#F8F8FC] focus:bg-white text-base sm:text-sm text-[#1E1545] placeholder:text-[#9A96AB] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20 transition"
                            ></textarea>
                            <p v-if="reviewForm.errors.comment" class="text-xs text-[#C93266] mt-1 font-semibold">
                                {{ reviewForm.errors.comment }}
                            </p>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="reviewForm.processing || reviewForm.comment.trim().length < 3"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[46px] rounded-xl text-xs sm:text-sm font-extrabold text-white bg-[#1E1545] hover:bg-[#2B1F60] disabled:opacity-50 transition cursor-pointer shadow-sm"
                            >
                                <Send class="w-4 h-4" aria-hidden="true" />
                                <span>{{ reviewForm.processing ? 'Enviando calificación...' : 'Enviar calificación' }}</span>
                            </button>
                        </div>
                    </form>

                    <!-- Reseña ya enviada -->
                    <div v-else-if="order.review" class="rounded-xl bg-[#F8F8FC] border border-[#EAE8F2] p-4 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1">
                                <Star
                                    v-for="s in 5"
                                    :key="s"
                                    class="w-4 h-4"
                                    :class="s <= order.review.rating ? 'fill-[#FA9B13] text-[#FA9B13]' : 'text-[#CFCBDF]'"
                                />
                                <span class="ml-1.5 text-xs font-extrabold text-[#1E1545] tabular-nums">
                                    {{ order.review.rating }}/5
                                </span>
                            </div>

                            <span
                                class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                :class="order.review.show_on_landing
                                    ? 'bg-[#EEF8EF] border-[#BCE3C1] text-[#2F7D39]'
                                    : 'bg-white border-[#E6E4F0] text-[#5E5A70]'"
                            >
                                {{ order.review.show_on_landing ? 'Destacado en portada' : 'Comentario registrado' }}
                            </span>
                        </div>

                        <p class="text-xs sm:text-sm text-[#1E1545] leading-relaxed break-words">
                            “{{ order.review.comment }}”
                        </p>

                        <p class="text-[11px] text-[#7A758E] tabular-nums">
                            Enviado el {{ order.review.created_at }}
                        </p>
                    </div>
                </section>

                <!-- ========================================== -->
                <!-- 5. ACCIÓN DISCRETA DE CANCELACIÓN          -->
                <!-- ========================================== -->
                <div v-if="order.can_cancel" class="pt-1">
                    <button
                        type="button"
                        @click="openCancelModal"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-3 min-h-[48px] rounded-2xl text-xs sm:text-sm font-extrabold text-[#C93266] bg-[#FDECF2] hover:bg-[#FADBE6] border border-[#F9C4D6] transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F45288]"
                    >
                        <XCircle class="w-4 h-4 shrink-0" aria-hidden="true" />
                        <span>Cancelar este pedido</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal accesible de cancelación -->
        <div
            v-if="showCancelModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="cancel-modal-title"
            class="fixed inset-0 z-50 overflow-y-auto bg-[#1E1545]/50 backdrop-blur-sm flex items-center justify-center p-4"
            @keydown.escape="closeCancelModal"
        >
            <div class="w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-2xl bg-white border border-[#E6E4F0] shadow-xl p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="h-10 w-10 rounded-xl bg-[#FDECF2] text-[#F45288] flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <div>
                        <h3 id="cancel-modal-title" class="text-base font-extrabold text-[#1E1545]">
                            Cancelar pedido {{ order.folio }}
                        </h3>
                        <p class="text-xs text-[#5E5A70] mt-0.5">
                            Esta acción no se puede deshacer. Cuéntanos brevemente el motivo.
                        </p>
                    </div>
                </div>

                <form @submit.prevent="submitCancellation" class="space-y-4">
                    <div>
                        <label for="cancel-reason" class="text-xs font-bold text-[#1E1545] block mb-1.5">
                            Motivo de cancelación *
                        </label>
                        <textarea
                            id="cancel-reason"
                            v-model="cancelForm.reason"
                            rows="3"
                            maxlength="500"
                            required
                            placeholder="Ej. Ya no habrá nadie en casa hoy"
                            class="w-full rounded-xl border-[#E6E4F0] bg-[#F8F8FC] focus:bg-white text-base sm:text-sm text-[#1E1545] focus:border-[#F45288] focus:ring-[#F45288]/20"
                        ></textarea>
                        <p v-if="cancelForm.errors.reason" class="text-xs text-[#C93266] mt-1 font-medium">
                            {{ cancelForm.errors.reason }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="closeCancelModal"
                            class="px-4 py-2.5 min-h-[44px] rounded-xl text-xs sm:text-sm font-bold text-[#4B475C] bg-[#F6F6FA] hover:bg-[#ECECFB] transition cursor-pointer"
                        >
                            Volver
                        </button>
                        <button
                            type="submit"
                            :disabled="cancelForm.processing || !cancelForm.reason.trim()"
                            class="px-4 py-2.5 min-h-[44px] rounded-xl text-xs sm:text-sm font-bold text-white bg-[#F45288] hover:bg-[#DC3A70] disabled:opacity-50 transition cursor-pointer"
                        >
                            {{ cancelForm.processing ? 'Cancelando...' : 'Sí, cancelar pedido' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
