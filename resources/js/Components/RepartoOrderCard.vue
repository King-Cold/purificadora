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
    if (props.mapsIsExact) return 'bg-[#26845B]';
    if (props.hasRealStreet) return 'bg-[#0071BA]';
    return 'bg-[#94A3B8]';
});

const locationBadgeLabel = computed(() => {
    if (props.mapsIsExact) return 'Pin GPS';
    if (props.hasRealStreet) return 'Dirección';
    return 'Sin GPS';
});

const locationBadgeClass = computed(() => {
    if (props.mapsIsExact) return 'bg-[#E8F5EE] text-[#26845B] border-[#BFE6D0]';
    if (props.hasRealStreet) return 'bg-[#EAF4FB] text-[#0071BA] border-[#C8E3F6]';
    return 'bg-[#F1F5F9] text-[#64748B] border-[#E2E8F0]';
});

const showQuickMapsButton = computed(() =>
    Boolean(props.mapsUrl) && (props.mapsIsExact || props.hasRealStreet)
);
</script>

<template>
    <article
        class="bg-white rounded-2xl border border-[#DCE6F0] shadow-[0_1px_3px_rgba(15,36,66,0.05)] hover:border-[#B6CFE6] transition p-3.5 sm:px-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-4"
    >
        <!-- Bloque izquierdo: Identidad, cantidad, cobro, domicilio y ubicación -->
        <div class="min-w-0 flex-1 space-y-2">
            <!-- Fila 1: Cliente + importe a cobrar -->
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <h3 class="text-[15px] sm:text-base font-extrabold text-[#0F2442] leading-snug truncate">
                        {{ customerName }}
                    </h3>

                    <div class="flex items-center gap-1.5 flex-wrap mt-1">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-[#EAF4FB] text-[#0071BA] border border-[#C8E3F6] tabular-nums">
                            <Droplets class="w-3 h-3 shrink-0" aria-hidden="true" />
                            <span>{{ quantityLabel }}</span>
                        </span>

                        <span
                            v-if="zone && zone !== 'Sin zona'"
                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-[#F1F5F9] text-[#334155] border border-[#E2E8F0]"
                        >
                            <MapPin class="w-3 h-3 text-[#0071BA] shrink-0" aria-hidden="true" />
                            <span>{{ zone }}</span>
                        </span>

                        <span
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
                    v-if="showPaymentState && !isAdvancePaid && Number(amountDue) > 0"
                    class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-xl bg-[#FEF6E6] border border-[#F5DDA8] text-[#9A6008] text-xs font-extrabold tabular-nums"
                >
                    Cobrar {{ formattedAmount }}
                </span>
                <span
                    v-else-if="isAdvancePaid"
                    class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-[#E8F5EE] border border-[#BFE6D0] text-[#26845B] text-[11px] font-extrabold"
                >
                    <CheckCircle2 class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                    <span>Pagado</span>
                </span>
            </div>

            <!-- Fila 2: Dirección y referencias compactas -->
            <div class="rounded-xl bg-[#F8FAFC] border border-[#E6EEF5] px-2.5 py-1.5 space-y-0.5">
                <p class="text-xs text-[#1E293B] font-medium leading-snug break-words">
                    {{ address || 'Sin ubicación registrada' }}
                </p>
                <p v-if="reference" class="text-[11px] text-[#475569] leading-snug break-words">
                    <span class="font-bold text-[#0F2442]">Ref:</span> {{ reference }}
                </p>
            </div>
        </div>

        <!-- Bloque derecho: Google Maps (si disponible) + Acción verde + Menú (...) -->
        <div class="flex items-center gap-2 shrink-0 sm:pt-0">
            <a
                v-if="showQuickMapsButton"
                :href="mapsUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="h-10 px-3 rounded-xl inline-flex items-center justify-center gap-1.5 text-xs font-bold text-[#0071BA] bg-[#EAF4FB] hover:bg-[#D8ECFA] border border-[#BCE0F7] transition shrink-0"
                :title="mapsIsExact ? 'Abrir ubicación exacta en Google Maps' : 'Buscar dirección en Google Maps'"
            >
                <Navigation class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span>{{ mapsIsExact ? 'Maps' : 'Buscar' }}</span>
            </a>

            <button
                type="button"
                @click="$emit('action')"
                :disabled="actionDisabled || actionLoading"
                class="flex-1 sm:flex-initial h-10 px-4 sm:px-5 rounded-xl inline-flex items-center justify-center gap-1.5 text-xs sm:text-[13px] font-bold text-white bg-[#26845B] hover:bg-[#1E6C4A] active:scale-[0.98] shadow-sm transition cursor-pointer disabled:opacity-55"
            >
                <component :is="actionIcon" v-if="actionIcon" class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>{{ actionLabel }}</span>
            </button>

            <button
                v-if="showMenuButton"
                type="button"
                @click="$emit('menu')"
                class="h-10 w-10 rounded-xl inline-flex items-center justify-center bg-[#F1F5F9] hover:bg-[#EAF4FB] text-[#334155] hover:text-[#0071BA] border border-[#DCE6F0] transition shrink-0 cursor-pointer"
                title="Más opciones"
                aria-label="Más opciones del pedido"
            >
                <MoreHorizontal class="w-4 h-4" aria-hidden="true" />
            </button>
        </div>
    </article>
</template>

