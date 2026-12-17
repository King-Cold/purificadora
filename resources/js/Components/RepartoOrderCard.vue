<script setup>
import { computed } from 'vue';
import {
    CheckCircle2,
    MapPin,
    MoreHorizontal,
    Navigation,
} from 'lucide-vue-next';

const props = defineProps({
    customerName: {
        type: String,
        required: true,
    },
    customerFullName: {
        type: String,
        default: '',
    },
    folio: {
        type: String,
        default: '',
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

const actionButtonClass = computed(() => {
    switch (props.tone) {
        case 'turquesa':
            return 'bg-[#0F2942] hover:bg-[#173A5C] text-white';
        case 'morado':
            return 'bg-[#2B95E0] hover:bg-[#1E7CC2] text-white';
        case 'azul':
            return 'bg-[#10B981] hover:bg-[#059669] text-white';
        default:
            return 'bg-[#10B981] hover:bg-[#059669] text-white';
    }
});

const quantityTileClass = computed(() => {
    switch (props.tone) {
        case 'turquesa':
            return 'bg-[#0F2942] text-white';
        case 'morado':
            return 'bg-[#2B95E0] text-white';
        case 'azul':
            return 'bg-[#10B981] text-white';
        default:
            return 'bg-[#10B981] text-white';
    }
});

const parsedQuantity = computed(() => {
    const raw = String(props.quantityLabel || '').trim();
    const match = raw.match(/^(\d+)\s*(.*)$/);
    if (match) {
        return {
            number: match[1],
            unit: (match[2] || 'bot.').trim(),
        };
    }
    return {
        number: raw,
        unit: '',
    };
});

const showFullName = computed(() => {
    const full = String(props.customerFullName || '').trim();
    const primary = String(props.customerName || '').trim();
    return Boolean(full) && full.toLowerCase() !== primary.toLowerCase();
});

const showPaymentAmount = computed(() =>
    !props.compactLoadMode && props.showPaymentState && !props.isAdvancePaid && Number(props.amountDue) > 0
);

const cardHoverClass = computed(() => {
    switch (props.tone) {
        case 'turquesa':
        case 'morado':
            return 'hover:border-[#2B95E0]/50';
        default:
            return 'hover:border-[#10B981]/50';
    }
});

const showQuickMapsButton = computed(() =>
    Boolean(props.mapsUrl) && props.mapsIsExact
);

const hasAddressText = computed(() => {
    const clean = String(props.address || '').trim();
    return clean.length > 0 && clean !== 'Sin ubicación registrada';
});
</script>

<template>
    <article
        class="reparto-card bg-white rounded-[22px] border border-[#D5E6F5] shadow-[0_8px_24px_-16px_rgba(15,41,66,0.16)] transition p-4 sm:p-5 space-y-3.5"
        :class="cardHoverClass"
    >
        <!-- Fila 1: Bloque sólido de cantidad + identidad agrupada + precio/folio -->
        <div class="flex items-start gap-3.5">
            <!-- Bloque sólido de cantidad a la izquierda -->
            <div
                class="w-[52px] h-[52px] rounded-2xl flex flex-col items-center justify-center shrink-0 shadow-sm"
                :class="quantityTileClass"
            >
                <span class="card-display text-xl font-extrabold tabular-nums leading-none">
                    {{ parsedQuantity.number }}
                </span>
                <span
                    v-if="parsedQuantity.unit"
                    class="text-[9px] font-bold uppercase tracking-wider text-white/85 mt-0.5 leading-none"
                >
                    {{ parsedQuantity.unit }}
                </span>
            </div>

            <!-- Identidad del cliente + zona -->
            <div class="min-w-0 flex-1">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0 flex-1">
                        <h3 class="card-display text-base font-bold text-[#0F2942] leading-tight break-words">
                            {{ customerName }}
                        </h3>
                        <p
                            v-if="showFullName"
                            class="text-xs font-medium text-[#52657A] leading-snug break-words mt-0.5"
                        >
                            {{ customerFullName }}
                        </p>
                    </div>

                    <!-- Lado derecho: Precio / Pagado / Folio discreto -->
                    <div
                        v-if="showPaymentAmount"
                        class="text-right shrink-0 pl-1"
                    >
                        <span class="card-display block text-[18px] sm:text-[19px] font-bold text-[#0F2942] tabular-nums leading-none">
                            {{ formattedAmount }}
                        </span>
                        <span class="block text-[9px] font-bold uppercase tracking-wider text-[#64748B] mt-1">
                            Por cobrar
                        </span>
                    </div>

                    <span
                        v-else-if="!compactLoadMode && isAdvancePaid"
                        class="shrink-0 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#ECFDF5] border border-[#A7F3D0] text-[#059669] text-[10px] font-bold"
                    >
                        <CheckCircle2 class="w-3 h-3 text-[#10B981] shrink-0" aria-hidden="true" />
                        <span>Pagado</span>
                    </span>

                    <span
                        v-else-if="folio"
                        class="font-mono text-[10px] font-bold text-[#52657A] bg-[#F1F6FB] border border-[#DCE8F4] px-2 py-0.5 rounded-full shrink-0"
                    >
                        {{ folio }}
                    </span>
                </div>

                <!-- Zona + folio secundario (cuando hay precio o Pagado arriba) -->
                <div
                    v-if="(zone && (compactLoadMode || zone !== 'Sin zona')) || (folio && (showPaymentAmount || (!compactLoadMode && isAdvancePaid)))"
                    class="flex items-center gap-2 flex-wrap mt-1"
                >
                    <span
                        v-if="zone && (compactLoadMode || zone !== 'Sin zona')"
                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#475569]"
                    >
                        <MapPin
                            class="w-3 h-3 shrink-0"
                            :class="zone === 'Sin zona' ? 'text-[#94A3B8]' : 'text-[#2B95E0]'"
                            aria-hidden="true"
                        />
                        <span>{{ zone }}</span>
                    </span>

                    <span
                        v-if="folio && (showPaymentAmount || (!compactLoadMode && isAdvancePaid))"
                        class="font-mono text-[10px] font-bold text-[#64748B] bg-[#F1F6FB] border border-[#DCE8F4] px-1.5 py-0.5 rounded-full leading-none"
                    >
                        {{ folio }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Fila 2: Dirección + botón Maps integrado -->
        <template v-if="!compactLoadMode">
            <div
                v-if="hasAddressText || reference || showQuickMapsButton"
                class="rounded-2xl bg-[#F4F8FC] border border-[#E2EEF9] px-3.5 flex items-center justify-between gap-3"
                :class="reference ? 'py-2.5' : 'py-2'"
            >
                <div class="min-w-0 flex-1 space-y-0.5">
                    <p class="text-xs sm:text-[13px] text-[#0F2942] font-semibold leading-snug break-words">
                        {{ address || 'Sin ubicación registrada' }}
                    </p>
                    <p v-if="reference" class="text-[11px] text-[#64748B] leading-snug break-words">
                        <span class="font-semibold text-[#0F2942]">Ref:</span> {{ reference }}
                    </p>
                </div>

                <a
                    v-if="showQuickMapsButton"
                    :href="mapsUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="h-9 px-3 rounded-full inline-flex items-center justify-center gap-1.5 text-xs font-semibold text-[#0F2942] bg-white hover:bg-[#E8F4FC] border border-[#C5DCF0] shadow-sm transition shrink-0"
                    :title="mapsIsExact ? 'Abrir ubicación exacta en Google Maps' : 'Buscar dirección en Google Maps'"
                >
                    <Navigation class="w-3.5 h-3.5 text-[#2B95E0] shrink-0" aria-hidden="true" />
                    <span>Maps</span>
                </a>
            </div>

            <p v-else class="text-xs text-[#64748B] flex items-center gap-1.5 px-0.5">
                <MapPin class="w-3.5 h-3.5 text-[#94A3B8] shrink-0" aria-hidden="true" />
                <span>Sin ubicación registrada</span>
            </p>
        </template>

        <!-- Fila 3: Botón principal amplio + menú (...) -->
        <div class="flex items-center gap-2 pt-2.5 border-t border-[#EBF3FA]">
            <button
                type="button"
                @click="$emit('action')"
                :disabled="actionDisabled || actionLoading"
                class="card-display flex-1 h-11 px-5 rounded-full inline-flex items-center justify-center gap-2 text-[13px] sm:text-sm font-semibold active:scale-[0.99] shadow-sm transition cursor-pointer disabled:opacity-55"
                :class="actionButtonClass"
            >
                <component :is="actionIcon" v-if="actionIcon" class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>{{ actionLabel }}</span>
            </button>

            <button
                v-if="showMenuButton"
                type="button"
                @click="$emit('menu')"
                class="h-11 w-11 rounded-full inline-flex items-center justify-center bg-[#F4F8FC] hover:bg-[#E8F4FC] text-[#0F2942] border border-[#D5E6F5] transition shrink-0 cursor-pointer"
                title="Más opciones"
                aria-label="Más opciones del pedido"
            >
                <MoreHorizontal class="w-4 h-4" aria-hidden="true" />
            </button>
        </div>
    </article>
</template>

<style scoped>
.card-display {
    font-family: 'Outfit', 'Manrope', system-ui, -apple-system, sans-serif;
}
</style>

