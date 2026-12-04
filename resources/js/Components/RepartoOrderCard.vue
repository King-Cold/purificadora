<script setup>
import { computed } from 'vue';
import {
    CheckCircle2,
    Droplets,
    MapPin,
    MoreHorizontal,
    Navigation,
} from 'lucide-vue-next';

const props = defineProps({
    customerName: {
        type: String,
        required: true,
    },
    quantityLabel: {
        type: String,
        required: true,
    },
    amountDue: {
        type: Number,
        default: 0,
    },
    isAdvancePaid: {
        type: Boolean,
        default: false,
    },
    showPaymentState: {
        type: Boolean,
        default: false,
    },
    address: {
        type: String,
        default: 'Sin ubicación registrada',
    },
    zone: {
        type: String,
        default: 'Sin zona',
    },
    reference: {
        type: String,
        default: '',
    },
    mapsUrl: {
        type: String,
        default: null,
    },
    mapsIsExact: {
        type: Boolean,
        default: false,
    },
    hasRealStreet: {
        type: Boolean,
        default: false,
    },
    actionLabel: {
        type: String,
        required: true,
    },
    actionIcon: {
        type: [Object, Function],
        default: null,
    },
    actionDisabled: {
        type: Boolean,
        default: false,
    },
    actionLoading: {
        type: Boolean,
        default: false,
    },
    showMenuButton: {
        type: Boolean,
        default: true,
    },
    compactLoadMode: {
        type: Boolean,
        default: false,
    },
    tone: {
        type: String,
        default: 'verde', // 'turquesa' | 'morado' | 'azul' | 'verde'
    },
});

defineEmits(['action', 'menu']);

const formattedAmount = computed(() =>
    new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(props.amountDue || 0))
);

const locationDotClass = computed(() => {
    if (props.mapsIsExact) return 'bg-[#4BAF58]';
    if (props.hasRealStreet) return 'bg-[#598FEF]';
    return 'bg-[#94A3B8]';
});

const locationBadgeLabel = computed(() => {
    if (props.mapsIsExact) return 'Pin GPS';
    if (props.hasRealStreet) return 'Dirección';
    return 'Sin GPS';
});

const locationBadgeClass = computed(() => {
    if (props.mapsIsExact) return 'bg-[#EEF8EF] text-[#358840] border-[#BCE3C1]';
    if (props.hasRealStreet) return 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC]';
    return 'bg-[#F4F3F8] text-[#64748B] border-[#E2DFEC]';
});

const actionButtonClass = computed(() => {
    switch (props.tone) {
        case 'turquesa':
            return 'bg-[#089D9B] hover:bg-[#078583] text-white';
        case 'morado':
            return 'bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white';
        case 'azul':
            return 'bg-[#598FEF] hover:bg-[#447AE0] text-white';
        default:
            return 'bg-[#4BAF58] hover:bg-[#3D9B4A] text-white';
    }
});

const cardHoverClass = computed(() => {
    switch (props.tone) {
        case 'turquesa':
            return 'hover:border-[#76DCDC]';
        case 'morado':
            return 'hover:border-[#B6B5EA]';
        case 'azul':
            return 'hover:border-[#A8C6FA]';
        default:
            return 'hover:border-[#9AD8A2]';
    }
});

const showQuickMapsButton = computed(() =>
    Boolean(props.mapsUrl) && (props.mapsIsExact || props.hasRealStreet)
);
</script>

<template>
    <article
        class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_1px_2px_rgba(30,21,69,0.03)] transition-colors p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        :class="cardHoverClass"
    >
        <!-- Bloque izquierdo: Identidad, cantidad, cobro, domicilio y ubicación -->
        <div class="min-w-0 flex-1" :class="{ 'space-y-2.5': !compactLoadMode }">
            <!-- Fila 1: Cliente + importe a cobrar -->
            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0 flex-1">
                    <h3 class="text-[15px] sm:text-base font-extrabold text-[#1E1545] leading-snug">
                        {{ customerName }}
                    </h3>

                    <div class="flex items-center gap-1.5 flex-wrap mt-1.5">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-[#FDECF2] text-[#C93266] border border-[#F9C4D6] tabular-nums">
                            <Droplets class="w-3 h-3 text-[#F45288] shrink-0" aria-hidden="true" />
                            <span>{{ quantityLabel }}</span>
                        </span>

                        <span
                            v-if="zone && (compactLoadMode || zone !== 'Sin zona')"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-[#F6F6FA] border border-[#E6E4F0]"
                            :class="zone === 'Sin zona' ? 'text-[#7A758E]' : 'text-[#4B475C]'"
                        >
                            <MapPin
                                class="w-3 h-3 shrink-0"
                                :class="zone === 'Sin zona' ? 'text-[#9A96AB]' : 'text-[#598FEF]'"
                                aria-hidden="true"
                            />
                            <span>{{ zone }}</span>
                        </span>

                        <span
                            v-if="!compactLoadMode"
                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold border"
                            :class="locationBadgeClass"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="locationDotClass"></span>
                            <span>{{ locationBadgeLabel }}</span>
                        </span>
                    </div>
                </div>

                <!-- Importe a cobrar / Pagado -->
                <span
                    v-if="!compactLoadMode && showPaymentState && !isAdvancePaid && Number(amountDue) > 0"
                    class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-xl bg-[#FFEED1] border border-[#F5B84E] text-[#B85C00] text-xs font-extrabold tabular-nums"
                >
                    Cobrar {{ formattedAmount }}
                </span>
                <span
                    v-else-if="!compactLoadMode && isAdvancePaid"
                    class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-[#EEF8EF] border border-[#BCE3C1] text-[#358840] text-[11px] font-extrabold"
                >
                    <CheckCircle2 class="w-3.5 h-3.5 text-[#4BAF58] shrink-0" aria-hidden="true" />
                    <span>Pagado</span>
                </span>
            </div>

            <!-- Fila 2: Dirección y referencias compactas -->
            <div v-if="!compactLoadMode" class="rounded-xl bg-[#F8F8FC] border border-[#EAE8F2] px-3 py-2 space-y-0.5">
                <p class="text-xs text-[#1E1545] font-medium leading-snug break-words">
                    {{ address || 'Sin ubicación registrada' }}
                </p>
                <p v-if="reference" class="text-[11px] text-[#5E5A70] leading-snug break-words">
                    <span class="font-bold text-[#5F5DC4]">Ref:</span> {{ reference }}
                </p>
            </div>
        </div>

        <!-- Bloque derecho: Google Maps (si disponible) + Acción de color + Menú (...) -->
        <div class="flex items-center gap-2 shrink-0 sm:pt-0">
            <a
                v-if="!compactLoadMode && showQuickMapsButton"
                :href="mapsUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="h-10 px-3 rounded-xl inline-flex items-center justify-center gap-1.5 text-xs font-bold text-[#3B76DF] bg-[#EEF4FE] hover:bg-[#DCE9FD] border border-[#C5DAFC] transition-colors shrink-0"
                :title="mapsIsExact ? 'Abrir ubicación exacta en Google Maps' : 'Buscar dirección en Google Maps'"
            >
                <Navigation class="w-3.5 h-3.5 text-[#598FEF] shrink-0" aria-hidden="true" />
                <span>{{ mapsIsExact ? 'Maps' : 'Buscar' }}</span>
            </a>

            <button
                type="button"
                @click="$emit('action')"
                :disabled="actionDisabled || actionLoading"
                class="flex-1 sm:flex-initial h-10 px-4 sm:px-5 rounded-xl inline-flex items-center justify-center gap-1.5 text-xs sm:text-[13px] font-bold active:scale-[0.98] shadow-sm transition cursor-pointer disabled:opacity-55"
                :class="actionButtonClass"
            >
                <component :is="actionIcon" v-if="actionIcon" class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>{{ actionLabel }}</span>
            </button>

            <button
                v-if="showMenuButton"
                type="button"
                @click="$emit('menu')"
                class="h-10 w-10 rounded-xl inline-flex items-center justify-center bg-[#F6F6FA] hover:bg-[#ECECFB] text-[#4B475C] hover:text-[#5F5DC4] border border-[#E6E4F0] transition-colors shrink-0 cursor-pointer"
                title="Más opciones"
                aria-label="Más opciones del pedido"
            >
                <MoreHorizontal class="w-4 h-4" aria-hidden="true" />
            </button>
        </div>
    </article>
</template>

