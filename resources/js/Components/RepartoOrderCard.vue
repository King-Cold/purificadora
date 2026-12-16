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
    if (props.mapsIsExact) return 'bg-[#134EB3]';
    if (props.hasRealStreet) return 'bg-[#134EB3]';
    return 'bg-[#94A3B8]';
});

const locationBadgeLabel = computed(() => {
    if (props.mapsIsExact) return 'Pin GPS';
    if (props.hasRealStreet) return 'Dirección';
    return 'Sin GPS';
});

const locationBadgeClass = computed(() => {
    if (props.mapsIsExact) return 'bg-[#EAF1FC] text-[#134EB3] border-[#C5D8F5]';
    if (props.hasRealStreet) return 'bg-[#F5F8FE] text-[#141C5C] border-[#D8E4F8]';
    return 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]';
});

const actionButtonClass = computed(() => {
    switch (props.tone) {
        case 'turquesa':
            return 'bg-[#134EB3] hover:bg-[#141C5C] text-white';
        case 'morado':
            return 'bg-[#141C5C] hover:bg-[#0E1445] text-white';
        case 'azul':
            return 'bg-[#E1014C] hover:bg-[#C20041] text-white';
        default:
            return 'bg-[#E1014C] hover:bg-[#C20041] text-white';
    }
});

const cardHoverClass = computed(() => {
    switch (props.tone) {
        case 'azul':
            return 'hover:border-[#5496F0]';
        default:
            return 'hover:border-[#5496F0]';
    }
});

const showQuickMapsButton = computed(() =>
    Boolean(props.mapsUrl) && (props.mapsIsExact || props.hasRealStreet)
);
</script>

<template>
    <article
        class="bg-white rounded-[22px] border border-[#D8E4F8] shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] transition p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        :class="cardHoverClass"
    >
        <!-- Bloque izquierdo: Identidad, cantidad, cobro, domicilio y ubicación -->
        <div class="min-w-0 flex-1" :class="{ 'space-y-2.5': !compactLoadMode }">
            <!-- Fila 1: Cliente + importe a cobrar -->
            <div class="flex items-start justify-between gap-2.5">
                <div class="min-w-0 flex-1">
                    <h3 class="text-[15px] sm:text-base font-bold text-[#141C5C] leading-snug">
                        {{ customerName }}
                    </h3>

                    <div class="flex items-center gap-1.5 flex-wrap mt-1.5">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EAF1FC] text-[#141C5C] border border-[#C5D8F5] tabular-nums">
                            <Droplets class="w-3 h-3 text-[#134EB3] shrink-0" aria-hidden="true" />
                            <span>{{ quantityLabel }}</span>
                        </span>

                        <span
                            v-if="zone && (compactLoadMode || zone !== 'Sin zona')"
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F5F8FE] border border-[#D8E4F8]"
                            :class="zone === 'Sin zona' ? 'text-[#64748B]' : 'text-[#141C5C]'"
                        >
                            <MapPin
                                class="w-3 h-3 shrink-0"
                                :class="zone === 'Sin zona' ? 'text-[#94A3B8]' : 'text-[#134EB3]'"
                                aria-hidden="true"
                            />
                            <span>{{ zone }}</span>
                        </span>

                        <span
                            v-if="!compactLoadMode"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border"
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
                    class="shrink-0 inline-flex items-center px-3 py-1 rounded-full bg-[#FDF0F4] border border-[#F7C5D5] text-[#134EB3] text-xs font-bold tabular-nums"
                >
                    Cobrar {{ formattedAmount }}
                </span>
                <span
                    v-else-if="!compactLoadMode && isAdvancePaid"
                    class="shrink-0 inline-flex items-center gap-1 px-3 py-1 rounded-full bg-[#EAF1FC] border border-[#C5D8F5] text-[#134EB3] text-[11px] font-bold"
                >
                    <CheckCircle2 class="w-3.5 h-3.5 text-[#134EB3] shrink-0" aria-hidden="true" />
                    <span>Pagado</span>
                </span>
            </div>

            <!-- Fila 2: Dirección y referencias compactas -->
            <div v-if="!compactLoadMode" class="rounded-2xl bg-[#F8FAFF] border border-[#EAF1FC] px-3.5 py-2.5 space-y-0.5">
                <p class="text-xs text-[#141C5C] font-medium leading-snug break-words">
                    {{ address || 'Sin ubicación registrada' }}
                </p>
                <p v-if="reference" class="text-[11px] text-[#4B5563] leading-snug break-words">
                    <span class="font-bold text-[#134EB3]">Ref:</span> {{ reference }}
                </p>
            </div>
        </div>

        <!-- Bloque derecho: Google Maps (si disponible) + Acción principal + Menú (...) -->
        <div class="flex items-center gap-2 shrink-0 sm:pt-0">
            <a
                v-if="!compactLoadMode && showQuickMapsButton"
                :href="mapsUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="h-10 px-3.5 rounded-full inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-[#134EB3] bg-[#EAF1FC] hover:bg-[#DCE7FA] border border-[#C5D8F5] transition shrink-0"
                :title="mapsIsExact ? 'Abrir ubicación exacta en Google Maps' : 'Buscar dirección en Google Maps'"
            >
                <Navigation class="w-3.5 h-3.5 text-[#134EB3] shrink-0" aria-hidden="true" />
                <span>{{ mapsIsExact ? 'Maps' : 'Buscar' }}</span>
            </a>

            <button
                type="button"
                @click="$emit('action')"
                :disabled="actionDisabled || actionLoading"
                class="flex-1 sm:flex-initial h-10 px-4 sm:px-5 rounded-full inline-flex items-center justify-center gap-1.5 text-xs sm:text-[13px] font-semibold active:scale-[0.98] shadow-sm transition cursor-pointer disabled:opacity-55"
                :class="actionButtonClass"
            >
                <component :is="actionIcon" v-if="actionIcon" class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>{{ actionLabel }}</span>
            </button>

            <button
                v-if="showMenuButton"
                type="button"
                @click="$emit('menu')"
                class="h-10 w-10 rounded-full inline-flex items-center justify-center bg-[#F5F8FE] hover:bg-[#EAF1FC] text-[#4B5563] hover:text-[#141C5C] border border-[#D8E4F8] transition shrink-0 cursor-pointer"
                title="Más opciones"
                aria-label="Más opciones del pedido"
            >
                <MoreHorizontal class="w-4 h-4" aria-hidden="true" />
            </button>
        </div>
    </article>
</template>

