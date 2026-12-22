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
            shortBadge: `${fixedQty} Fijos + ${exchangeQty} Cambio`,
            isFixed: false,
        };
    }
    if (fixedQty > 0) {
        return {
            type: 'fixed',
            badge: `${fixedQty} ${fixedQty === 1 ? 'botellón Fijo' : 'botellones Fijos'} (20 L)`,
            shortBadge: `${fixedQty} ${fixedQty === 1 ? 'Fijo' : 'Fijos'}`,
            isFixed: true,
        };
    }
    return {
        type: 'exchange',
        badge: `${exchangeQty || total} ${(exchangeQty || total) === 1 ? 'botellón de Cambio' : 'botellones de Cambio'} (20 L)`,
        shortBadge: `${exchangeQty || total} ${(exchangeQty || total) === 1 ? 'Cambio' : 'Cambios'}`,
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
            pill: 'bg-white text-[#C91F47]',
            dot: 'bg-[#C91F47]',
            trackingBadge: 'bg-[#FFF1F3] border-[#F3D2DA] text-[#C91F47]',
            label: props.order.operational_progress?.overall_stage_label || props.order.status_label,
        };
    }
    if (key === 'entregado') {
        return {
            pill: 'bg-white text-[#15803D]',
            dot: 'bg-[#16A34A]',
            trackingBadge: 'bg-[#E8F8F0] border-[#BCE3C1] text-[#15803D]',
            label: props.order.operational_progress?.overall_stage_label || props.order.status_label,
        };
    }
    if (key === 'en_reparticion' || key === 'asignado_a_ruta') {
        return {
            pill: 'bg-white text-[#087FC4]',
            dot: 'bg-[#087FC4]',
            trackingBadge: 'bg-[#E5F4FD] border-[#CFE6FA] text-[#087FC4]',
            label: props.order.operational_progress?.overall_stage_label || props.order.status_label,
        };
    }
    return {
        pill: 'bg-white text-[#0B3B78]',
        dot: 'bg-[#087FC4]',
        trackingBadge: 'bg-[#E5F4FD] border-[#CFE6FA] text-[#0B3B78]',
        label: props.order.operational_progress?.overall_stage_label || props.order.status_label,
    };
});

const shortStatusLabel = computed(() => {
    const key = props.order.operational_progress?.overall_stage_key || props.order.status;
    if (key === 'cancelado' || props.order.is_cancelled) return 'Cancelado';
    switch (key) {
        case 'entregado':
            return 'Entregado';
        case 'listo_para_entregar':
            return 'Listo en planta';
        case 'lavando':
            return 'En planta';
        case 'llevando_a_planta':
            return 'En recolección';
        case 'en_reparticion':
            return 'En camino';
        case 'asignado_a_ruta':
            return 'En ruta';
        case 'confirmado':
            return 'Confirmado';
        case 'pendiente':
            return 'Pendiente';
        default:
            return statusStyle.value.label;
    }
});

const shortTrackingMessage = computed(() => {
    const key = props.order.operational_progress?.overall_stage_key || props.order.status;
    if (key === 'cancelado' || props.order.is_cancelled) {
        return 'Este pedido fue cancelado.';
    }
    switch (key) {
        case 'entregado':
            return 'Tu pedido fue entregado con éxito.';
        case 'listo_para_entregar':
            return 'Tus botellones están listos en planta para salir a entrega.';
        case 'lavando':
            return 'Tus botellones se están lavando y llenando en planta.';
        case 'llevando_a_planta':
            return 'Botellones recolectados, en camino a planta.';
        case 'en_reparticion':
            return 'El repartidor va en camino a tu domicilio.';
        case 'asignado_a_ruta':
            return 'Tu pedido ya está asignado a una ruta de reparto.';
        case 'confirmado':
            return 'Pedido confirmado, listo para pasar a reparto.';
        case 'pendiente':
            return orderModality.value.isFixed
                ? 'Pedido registrado, pendiente de recolección.'
                : 'Pedido registrado, pronto pasará el repartidor.';
        default:
            return props.order.operational_progress?.explanation || 'Seguimiento activo de tu pedido.';
    }
});

const trackingIconClass = computed(() => {
    const key = props.order.operational_progress?.overall_stage_key || props.order.status;
    if (key === 'cancelado' || props.order.is_cancelled) return 'bg-[#C91F47] text-white';
    if (key === 'entregado') return 'bg-[#16A34A] text-white';
    return 'bg-[#087FC4] text-white';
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
        return 'bg-[#E8F8F0] border-[#BCE3C1] text-[#15803D]';
    }
    if (charge.status === 'paid') {
        return 'bg-[#E8F8F0] border-[#BCE3C1] text-[#15803D]';
    }
    if (charge.status === 'partially_paid') {
        return 'bg-[#E5F4FD] border-[#CFE6FA] text-[#087FC4]';
    }
    return 'bg-[#FFF1F3] border-[#F3D2DA] text-[#C91F47]';
};
</script>

<template>
    <Head :title="`Pedido ${order.folio}`" />

    <AuthenticatedLayout>
        <div class="client-show-page bg-[#F5FAFF] min-h-full pb-8 lg:pb-10">
            <!-- ========================================== -->
            <!-- 1. ENCABEZADO SÓLIDO Y LIMPIO DEL PEDIDO   -->
            <!-- ========================================== -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#07377B] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(6,46,104,0.38)]">
                <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-3.5 pb-5 sm:pt-5 sm:pb-6 space-y-3.5">
                    <div class="show-anim-up flex items-center justify-between gap-3">
                        <Link
                            :href="route('cliente.orders.index')"
                            class="client-display inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-semibold text-white/95 hover:text-white bg-white/15 hover:bg-white/25 border border-white/15 transition"
                        >
                            <ArrowLeft class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Mis pedidos</span>
                        </Link>

                        <div class="flex items-center gap-2">
                            <Link
                                v-if="order.tracking_key === 'entregado' || order.is_cancelled"
                                :href="route('cliente.orders.create')"
                                class="client-display inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[36px] rounded-full text-xs font-bold text-white bg-[#087FC4] hover:bg-[#0669A3] shadow-sm transition shrink-0"
                            >
                                <Droplets class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>Volver a pedir</span>
                            </Link>

                            <button
                                type="button"
                                @click="refreshOrder"
                                :disabled="isRefreshing"
                                aria-label="Actualizar estado del pedido"
                                title="Actualizar estado"
                                class="inline-flex items-center justify-center h-9 w-9 rounded-full text-white bg-white/15 hover:bg-white/25 border border-white/15 transition cursor-pointer disabled:opacity-60 shrink-0"
                            >
                                <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': isRefreshing }" aria-hidden="true" />
                            </button>
                        </div>
                    </div>

                    <div class="show-anim-up show-delay-1 flex items-end justify-between gap-3">
                        <div class="min-w-0">
                            <h1 class="client-display text-[26px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-none tabular-nums">
                                {{ order.folio }}
                            </h1>
                            <p class="text-xs font-medium text-[#B8D9F8] mt-1.5 tabular-nums">
                                {{ orderModality.shortBadge }} · {{ order.created_at }}
                            </p>
                        </div>

                        <span
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold shadow-sm shrink-0"
                            :class="statusStyle.pill"
                        >
                            <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="statusStyle.dot"></span>
                            {{ shortStatusLabel }}
                        </span>
                    </div>
                </div>
            </header>

            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 sm:pt-6 space-y-4 sm:space-y-5">
                <!-- Alertas Flash -->
                <div
                    v-if="flashSuccess"
                    role="status"
                    class="show-anim-up rounded-[20px] bg-white border border-[#BCE3C1] shadow-[0_8px_24px_-16px_rgba(21,128,61,0.16)] p-4 flex items-center gap-3 text-xs sm:text-sm font-semibold text-[#15803D]"
                >
                    <div class="h-8 w-8 rounded-full bg-[#E8F8F0] text-[#15803D] flex items-center justify-center shrink-0">
                        <CheckCircle2 class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <span>{{ flashSuccess }}</span>
                </div>

                <div
                    v-if="flashError"
                    role="alert"
                    class="show-anim-up rounded-[20px] bg-white border border-[#F3D2DA] shadow-[0_8px_24px_-16px_rgba(201,31,71,0.16)] p-4 flex items-center gap-3 text-xs sm:text-sm font-semibold text-[#C91F47]"
                >
                    <div class="h-8 w-8 rounded-full bg-[#FFF1F3] text-[#C91F47] flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <span>{{ flashError }}</span>
                </div>

                <!-- Motivo de cancelación -->
                <div
                    v-if="order.is_cancelled"
                    class="show-anim-up relative overflow-hidden rounded-[22px] bg-white border border-[#F3D2DA] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 sm:p-5 flex items-center gap-3.5"
                >
                    <XCircle
                        aria-hidden="true"
                        class="pointer-events-none select-none absolute -right-4 -bottom-4 w-24 h-24 -rotate-12 text-[#C91F47]/[0.08]"
                    />
                    <div class="relative z-10 h-10 w-10 rounded-full bg-[#FFF1F3] text-[#C91F47] flex items-center justify-center shrink-0">
                        <XCircle class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <div class="relative z-10 min-w-0">
                        <h2 class="client-display text-[15px] sm:text-base font-bold text-[#0B2559]">Pedido cancelado</h2>
                        <p class="text-xs sm:text-[13px] text-[#64748B] mt-0.5 break-words">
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
                    class="show-anim-up show-delay-1 rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 sm:p-5 space-y-4"
                >
                    <div class="flex items-center gap-3.5">
                        <div
                            class="h-11 w-11 rounded-2xl flex items-center justify-center shrink-0 shadow-sm"
                            :class="trackingIconClass"
                        >
                            <Truck class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 id="tracking-heading" class="client-display text-[15px] sm:text-base font-bold text-[#0B2559] leading-tight">
                                Seguimiento de entrega
                            </h2>
                            <p class="text-xs sm:text-[13px] text-[#52657A] mt-0.5 leading-snug">
                                {{ shortTrackingMessage }}
                            </p>
                        </div>
                    </div>

                    <!-- Stepper conectado limpio -->
                    <div
                        v-if="!order.is_cancelled"
                        class="rounded-[18px] bg-[#F7FBFF] border border-[#E6F1F8] px-2.5 sm:px-5 py-4"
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
                                    :class="step.done ? 'bg-[#16A34A]' : step.active ? 'bg-[#087FC4]' : 'bg-[#D6E6F2]'"
                                ></span>

                                <!-- Línea derecha conectora -->
                                <span
                                    v-if="idx < trackerSteps.length - 1"
                                    aria-hidden="true"
                                    class="absolute top-[15px] left-1/2 right-0 h-[3px] transition-colors"
                                    :class="step.done ? 'bg-[#16A34A]' : 'bg-[#D6E6F2]'"
                                ></span>

                                <!-- Nodo circular -->
                                <div
                                    class="relative z-10 h-8 w-8 rounded-full flex items-center justify-center text-xs font-bold border-2 transition-all ring-4 ring-[#F7FBFF]"
                                    :class="step.done
                                        ? 'bg-[#16A34A] text-white border-[#16A34A]'
                                        : step.active
                                            ? 'bg-[#087FC4] text-white border-[#087FC4]'
                                            : 'bg-white text-[#8FA8C2] border-[#CFE6FA]'"
                                >
                                    <Check v-if="step.done" class="w-4 h-4 stroke-[2.5]" aria-hidden="true" />
                                    <span v-else>{{ step.number }}</span>
                                </div>

                                <span
                                    class="text-[10px] sm:text-xs leading-tight px-1 break-words w-full"
                                    :class="step.active
                                        ? 'font-bold text-[#087FC4]'
                                        : step.done
                                            ? 'font-semibold text-[#0B2559]'
                                            : 'font-medium text-[#7B93AC]'"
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
                            class="rounded-2xl px-3.5 py-2.5 bg-[#F7FBFF] border border-[#E6F1F8] flex flex-wrap items-center justify-between gap-2 text-xs"
                        >
                            <span class="font-semibold text-[#3B4C62]">{{ hl.title }}</span>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span
                                    class="px-2.5 py-0.5 rounded-full font-semibold tabular-nums border"
                                    :class="hl.tone === 'green'
                                        ? 'bg-[#E8F8F0] border-[#BCE3C1] text-[#15803D]'
                                        : 'bg-[#E5F4FD] border-[#CFE6FA] text-[#087FC4]'"
                                >
                                    {{ hl.summary }}
                                </span>
                                <span
                                    v-if="hl.cancelled"
                                    class="px-2.5 py-0.5 rounded-full font-semibold bg-[#FFF1F3] border border-[#F3D2DA] text-[#C91F47]"
                                >
                                    {{ hl.cancelled }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Acordeón limpio para historial de movimientos -->
                    <div v-if="order.history && order.history.length > 0" class="pt-1 border-t border-[#EDF4FA]">
                        <button
                            type="button"
                            @click="showHistory = !showHistory"
                            :aria-expanded="showHistory"
                            class="w-full flex items-center justify-between px-4 py-2.5 min-h-[42px] rounded-full text-xs font-semibold text-[#0B2559] bg-[#F4FAFE] hover:bg-[#E5F4FD] border border-[#E6F1F8] transition cursor-pointer"
                        >
                            <span class="flex items-center gap-2">
                                <Clock class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                <span>Historial de movimientos ({{ order.history.length }})</span>
                            </span>
                            <ChevronDown
                                class="w-4 h-4 text-[#6B829C] transition-transform"
                                :class="{ 'rotate-180': showHistory }"
                                aria-hidden="true"
                            />
                        </button>

                        <ol v-show="showHistory" class="mt-3.5 relative border-l-2 border-[#DCEAF3] ml-3.5 space-y-4 pl-5 pb-1">
                            <li v-for="item in order.history" :key="item.id" class="relative">
                                <span
                                    class="absolute -left-[27px] top-1 h-3 w-3 rounded-full border-2 border-white shadow-sm"
                                    :class="item.new_status === 'cancelled'
                                        ? 'bg-[#C91F47]'
                                        : item.new_status === 'delivered'
                                            ? 'bg-[#16A34A] ring-4 ring-[#E8F8F0]'
                                            : 'bg-[#087FC4]'"
                                    aria-hidden="true"
                                ></span>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <span class="text-xs sm:text-sm font-bold text-[#0B2559]">
                                        {{ item.new_status_label }}
                                    </span>
                                    <span class="text-[11px] font-medium text-[#64748B] tabular-nums">
                                        {{ item.created_at }}
                                    </span>
                                </div>
                                <p v-if="item.reason" class="text-xs text-[#5E7187] mt-0.5 break-words">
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
                    class="show-anim-up show-delay-2 grid grid-cols-1 gap-4"
                    :class="{ 'md:grid-cols-2': hasLogistics && hasBilling }"
                >
                    <!-- Tarjeta A: Dirección e indicaciones -->
                    <section
                        v-if="hasLogistics"
                        class="rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 sm:p-5 flex flex-col justify-between gap-3.5"
                    >
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center shrink-0">
                                        <MapPin class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                    <h2 class="client-display text-[15px] font-bold text-[#0B2559] truncate">
                                        Dirección de entrega
                                    </h2>
                                </div>

                                <span
                                    v-if="order.address?.zone_label"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF7FE] text-[#087FC4] shrink-0"
                                >
                                    {{ order.address.zone_label }}
                                </span>
                            </div>

                            <div v-if="order.address" class="space-y-1.5 pt-0.5">
                                <p class="client-display text-[15px] font-bold text-[#0B2559] leading-snug break-words">
                                    {{ order.address.full_address }}
                                </p>
                                <p v-if="order.address.between_streets" class="text-xs text-[#64748B] break-words">
                                    {{ order.address.between_streets }}
                                </p>
                                <p v-if="order.address.reference" class="text-xs text-[#64748B] break-words">
                                    <span class="font-semibold text-[#087FC4]">Ref.:</span> {{ order.address.reference }}
                                </p>
                            </div>

                            <!-- Notas del pedido -->
                            <div
                                v-if="order.notes"
                                class="rounded-2xl bg-[#F4FAFE] border border-[#DCEAF3] px-3.5 py-2.5 space-y-0.5"
                            >
                                <div class="flex items-center gap-1.5 text-[11px] font-bold text-[#0B3B78]">
                                    <FileText class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                    <span>Indicaciones</span>
                                </div>
                                <p class="text-xs text-[#475569] leading-relaxed break-words">
                                    {{ order.notes }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="order.address?.recipient_name || order.address?.recipient_phone"
                            class="pt-3 border-t border-[#EDF4FA] flex flex-wrap items-center justify-between gap-2 text-xs text-[#64748B]"
                        >
                            <span v-if="order.address.recipient_name" class="inline-flex items-center gap-1.5 min-w-0">
                                <UserRound class="w-3.5 h-3.5 text-[#94A3B8] shrink-0" aria-hidden="true" />
                                <strong class="text-[#0B2559] truncate">{{ order.address.recipient_name }}</strong>
                            </span>
                            <span v-if="order.address.recipient_phone" class="inline-flex items-center gap-1 text-[#3B4C62] font-semibold tabular-nums">
                                <Phone class="w-3 h-3 text-[#087FC4] shrink-0" aria-hidden="true" />
                                <span>{{ order.address.recipient_phone }}</span>
                            </span>
                        </div>
                    </section>

                    <!-- Tarjeta B: Importes y pagos -->
                    <section
                        v-if="hasBilling"
                        class="rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 sm:p-5 space-y-3"
                    >
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-full bg-[#ECFDF5] text-[#15803D] flex items-center justify-center shrink-0">
                                <Receipt class="w-4 h-4" aria-hidden="true" />
                            </div>
                            <h2 class="client-display text-[15px] font-bold text-[#0B2559]">
                                Importes y pagos
                            </h2>
                        </div>

                        <div
                            v-if="order.charges && order.charges.length > 0"
                            class="rounded-2xl border border-[#E6F1F8] bg-[#F7FBFF] divide-y divide-[#EDF4FA]"
                        >
                            <div
                                v-for="charge in order.charges"
                                :key="charge.id"
                                class="px-3.5 py-2.5 flex items-center justify-between gap-3"
                            >
                                <div class="min-w-0 space-y-1">
                                    <span class="text-xs sm:text-sm font-bold text-[#0B2559] block">
                                        {{ charge.bottle_type_label }} × {{ charge.quantity_delivered }}
                                    </span>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span
                                            class="inline-flex px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                            :class="getChargeBadgeClass(charge)"
                                        >
                                            {{ charge.status_label }}
                                        </span>
                                        <span
                                            v-if="charge.status === 'partially_paid'"
                                            class="text-[11px] font-semibold text-[#087FC4] tabular-nums"
                                        >
                                            Abonado ${{ formatCurrency(charge.paid_amount) }} · Resta ${{ formatCurrency(Math.max(0, Number(charge.total_amount) - Number(charge.paid_amount))) }}
                                        </span>
                                    </div>
                                </div>
                                <span class="client-display text-base font-bold text-[#0B2559] tabular-nums shrink-0">
                                    {{ charge.is_waived_promotion ? '$0.00' : `$${formatCurrency(charge.total_amount)}` }}
                                </span>
                            </div>
                        </div>

                        <div v-if="order.payments && order.payments.length > 0" class="space-y-2">
                            <div
                                v-for="payment in order.payments"
                                :key="payment.id"
                                class="rounded-2xl bg-[#F4FBF6] border border-[#CDEBD6] px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2"
                            >
                                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                    <div class="w-8 h-8 rounded-full bg-white border border-[#CDEBD6] text-[#15803D] flex items-center justify-center shrink-0 mt-0.5">
                                        <Wallet class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0 space-y-0.5">
                                        <span class="text-xs sm:text-sm font-bold text-[#0B2559] block tabular-nums">
                                            {{ payment.other_orders_amount > 0 ? 'Abono aplicado:' : 'Pago' }} ${{ formatCurrency(payment.amount) }} ({{ payment.bottles_count }} u.)
                                        </span>
                                        <span
                                            v-if="payment.other_orders_amount > 0"
                                            class="text-[11px] font-semibold text-[#087FC4] block break-words tabular-nums"
                                        >
                                            Total del pago: ${{ formatCurrency(payment.total_payment_amount) }} (${{ formatCurrency(payment.other_orders_amount) }} aplicado en {{ payment.other_folios?.length ? payment.other_folios.join(', ') : 'otros pedidos' }})
                                        </span>
                                        <span class="text-[11px] text-[#15803D] font-medium block tabular-nums">{{ payment.date }}</span>
                                    </div>
                                </div>
                                <span v-if="payment.change_returned > 0" class="text-xs font-bold text-[#15803D] tabular-nums shrink-0">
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
                    class="show-anim-up show-delay-2 rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 sm:p-5 space-y-4 scroll-mt-20"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <div class="h-10 w-10 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center shrink-0">
                                <Star class="w-5 h-5 fill-[#F59E0B] text-[#F59E0B]" aria-hidden="true" />
                            </div>
                            <div>
                                <h2 id="review-heading" class="client-display text-[15px] sm:text-base font-bold text-[#0B2559]">
                                    {{ order.review ? 'Tu calificación del pedido' : 'Califica tu experiencia' }}
                                </h2>
                                <p class="text-xs sm:text-[13px] text-[#64748B] mt-0.5">
                                    {{ order.review
                                        ? 'Gracias por compartir tu opinión con Puritronic.'
                                        : '¿Qué te pareció nuestro servicio? Puntúa con estrellas y deja un comentario.' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Formulario cuando aún no se califica -->
                    <form v-if="order.can_review && !order.review" @submit.prevent="submitReview" class="space-y-3.5">
                        <div class="rounded-2xl bg-[#F7FBFF] border border-[#E6F1F8] px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-3">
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
                                    class="p-1.5 rounded-full transition active:scale-95 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                                >
                                    <Star
                                        class="w-7 h-7 transition-colors"
                                        :class="star <= displayedRating
                                            ? 'fill-[#F59E0B] text-[#F59E0B]'
                                            : 'text-[#CBD9E6] fill-transparent'"
                                    />
                                </button>
                            </div>

                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white border border-[#DCEAF3] text-[#0B3B78]">
                                <span class="tabular-nums">{{ displayedRating }}/5</span>
                                <span>· {{ ratingLabels[displayedRating] }}</span>
                            </span>
                        </div>

                        <p v-if="reviewForm.errors.rating" class="text-xs text-[#C91F47] font-semibold">
                            {{ reviewForm.errors.rating }}
                        </p>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="order-review-comment" class="text-xs font-bold text-[#0B2559]">
                                    Tu comentario *
                                </label>
                                <span class="text-[11px] font-semibold text-[#7B93AC] tabular-nums">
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
                                class="w-full rounded-2xl border border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white text-base sm:text-sm text-[#0B2559] placeholder:text-[#8FA8C2] focus:border-[#087FC4] focus:ring-2 focus:ring-[#087FC4]/20 transition"
                            ></textarea>
                            <p v-if="reviewForm.errors.comment" class="text-xs text-[#C91F47] mt-1 font-semibold">
                                {{ reviewForm.errors.comment }}
                            </p>
                        </div>

                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="reviewForm.processing || reviewForm.comment.trim().length < 3"
                                class="client-display w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 min-h-[46px] rounded-full text-xs sm:text-sm font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] disabled:opacity-50 transition cursor-pointer shadow-sm"
                            >
                                <Send class="w-4 h-4" aria-hidden="true" />
                                <span>{{ reviewForm.processing ? 'Enviando calificación...' : 'Enviar calificación' }}</span>
                            </button>
                        </div>
                    </form>

                    <!-- Reseña ya enviada -->
                    <div v-else-if="order.review" class="rounded-2xl bg-[#F7FBFF] border border-[#E6F1F8] p-4 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1">
                                <Star
                                    v-for="s in 5"
                                    :key="s"
                                    class="w-4 h-4"
                                    :class="s <= order.review.rating ? 'fill-[#F59E0B] text-[#F59E0B]' : 'text-[#C6D8E8]'"
                                />
                                <span class="ml-1.5 text-xs font-bold text-[#0B2559] tabular-nums">
                                    {{ order.review.rating }}/5
                                </span>
                            </div>

                            <span
                                class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                :class="order.review.show_on_landing
                                    ? 'bg-[#E8F8F0] border-[#BCE3C1] text-[#15803D]'
                                    : 'bg-white border-[#DCEAF3] text-[#5E7187]'"
                            >
                                {{ order.review.show_on_landing ? 'Destacado en portada' : 'Comentario registrado' }}
                            </span>
                        </div>

                        <p class="text-xs sm:text-sm text-[#0B2559] leading-relaxed break-words">
                            “{{ order.review.comment }}”
                        </p>

                        <p class="text-[11px] text-[#64748B] tabular-nums">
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
                        class="client-display w-full inline-flex items-center justify-center gap-2 px-4 py-3 min-h-[48px] rounded-full text-xs sm:text-sm font-semibold text-[#C91F47] bg-[#FFF1F3] hover:bg-[#FFE4E8] border border-[#F3D2DA] transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#C91F47]"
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
            class="fixed inset-0 z-50 overflow-y-auto bg-[#0B2559]/50 backdrop-blur-sm flex items-center justify-center p-4"
            @keydown.escape="closeCancelModal"
        >
            <div class="w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-[24px] bg-white border border-[#DCEAF3] shadow-xl p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="h-10 w-10 rounded-full bg-[#FFF1F3] text-[#C91F47] flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <div>
                        <h3 id="cancel-modal-title" class="client-display text-base font-bold text-[#0B2559]">
                            Cancelar pedido {{ order.folio }}
                        </h3>
                        <p class="text-xs text-[#64748B] mt-0.5">
                            Esta acción no se puede deshacer. Cuéntanos brevemente el motivo.
                        </p>
                    </div>
                </div>

                <form @submit.prevent="submitCancellation" class="space-y-4">
                    <div>
                        <label for="cancel-reason" class="text-xs font-bold text-[#0B2559] block mb-1.5">
                            Motivo de cancelación *
                        </label>
                        <textarea
                            id="cancel-reason"
                            v-model="cancelForm.reason"
                            rows="3"
                            maxlength="500"
                            required
                            placeholder="Ej. Ya no habrá nadie en casa hoy"
                            class="w-full rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white text-base sm:text-sm text-[#0B2559] focus:border-[#C91F47] focus:ring-[#C91F47]/20"
                        ></textarea>
                        <p v-if="cancelForm.errors.reason" class="text-xs text-[#C91F47] mt-1 font-medium">
                            {{ cancelForm.errors.reason }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
                        <button
                            type="button"
                            @click="closeCancelModal"
                            class="client-display px-4 py-2.5 min-h-[44px] rounded-full text-xs sm:text-sm font-semibold text-[#3B4C62] bg-[#F4FAFE] hover:bg-[#E5F4FD] transition cursor-pointer"
                        >
                            Volver
                        </button>
                        <button
                            type="submit"
                            :disabled="cancelForm.processing || !cancelForm.reason.trim()"
                            class="client-display px-5 py-2.5 min-h-[44px] rounded-full text-xs sm:text-sm font-semibold text-white bg-[#C91F47] hover:bg-[#A61B3A] disabled:opacity-50 transition cursor-pointer"
                        >
                            {{ cancelForm.processing ? 'Cancelando...' : 'Sí, cancelar pedido' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.client-show-page {
    font-family: 'Manrope', 'Inter', system-ui, -apple-system, sans-serif;
}

.client-display {
    font-family: 'Outfit', 'Manrope', system-ui, -apple-system, sans-serif;
}

@keyframes showFadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.show-anim-up {
    animation: showFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.show-delay-1 {
    animation-delay: 0.06s;
}

.show-delay-2 {
    animation-delay: 0.12s;
}

@media (prefers-reduced-motion: reduce) {
    .show-anim-up {
        animation: none !important;
    }
}
</style>
