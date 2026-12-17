<script setup>
import { buildWhatsappUrl } from '@/utils/whatsapp';
import {
    AlertTriangle,
    ChevronRight,
    Eye,
    MapPin,
    MessageCircle,
    Phone,
    Trash2,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    folio: {
        type: String,
        default: '',
    },
    customerName: {
        type: String,
        default: 'Cliente',
    },
    zone: {
        type: String,
        default: '',
    },
    address: {
        type: String,
        default: '',
    },
    reference: {
        type: String,
        default: '',
    },
    phone: {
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
    showIncident: {
        type: Boolean,
        default: true,
    },
    showCancel: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'view-details', 'report-incident', 'cancel-order']);
</script>

<template>
    <div
        v-if="show"
        @click.self="$emit('close')"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-[#0F2942]/55 backdrop-blur-[2px] sm:p-4"
    >
        <div class="bg-[#EDF4FB] rounded-t-[28px] sm:rounded-[26px] w-full sm:max-w-md max-h-[88dvh] overflow-hidden shadow-2xl">
            <!-- Cabecera limpia en blanco con contacto directo -->
            <div class="bg-white px-5 pt-3 pb-4 shadow-[0_1px_0_rgba(15,41,66,0.06)] space-y-4">
                <div>
                    <div class="w-10 h-1 rounded-full bg-[#CBD5E1] mx-auto mb-3 sm:hidden"></div>

                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span
                                    v-if="folio"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-[#0F2942] text-white"
                                >
                                    {{ folio }}
                                </span>
                                <span
                                    v-if="zone && zone !== 'Sin zona'"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#DCEEFB] text-[#0F2942]"
                                >
                                    <MapPin class="w-3 h-3 text-[#2B95E0]" aria-hidden="true" />
                                    <span>{{ zone }}</span>
                                </span>
                            </div>
                            <h3 class="rep-display text-lg font-bold text-[#0F2942] truncate mt-1.5 leading-tight">
                                {{ customerName }}
                            </h3>
                            <p class="text-xs font-medium text-[#475569] leading-snug break-words mt-0.5">
                                {{ address || 'Sin ubicación registrada' }}
                                <template v-if="reference"> · Ref: {{ reference }}</template>
                            </p>
                        </div>

                        <button
                            @click="$emit('close')"
                            type="button"
                            aria-label="Cerrar menú"
                            class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0F2942] flex items-center justify-center cursor-pointer shrink-0 transition"
                        >
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- Contacto rápido en botones sólidos -->
                <div v-if="phone" class="grid grid-cols-2 gap-2.5">
                    <a
                        :href="`tel:${phone}`"
                        class="h-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white font-bold text-xs inline-flex items-center justify-center gap-2 shadow-sm transition"
                    >
                        <Phone class="w-4 h-4 text-[#7CC4F8]" />
                        <span>Llamar</span>
                    </a>
                    <a
                        v-if="buildWhatsappUrl(phone)"
                        :href="buildWhatsappUrl(phone)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="h-11 rounded-full bg-[#10B981] hover:bg-[#059669] text-white font-bold text-xs inline-flex items-center justify-center gap-2 shadow-sm transition"
                    >
                        <MessageCircle class="w-4 h-4" />
                        <span>WhatsApp</span>
                    </a>
                </div>
            </div>

            <!-- Listado de opciones sobre lienzo frío con tarjetas blancas elevadas -->
            <div class="p-4 space-y-2.5 overflow-y-auto max-h-[60dvh] pb-[max(1.25rem,env(safe-area-inset-bottom))]">
                <button
                    type="button"
                    @click="$emit('view-details')"
                    class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#F8FBFE] border border-[#D4E4F4] shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <Eye class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-sm font-bold text-[#0F2942] leading-tight">Ver detalles del pedido</span>
                            <span class="block text-xs text-[#64748B] truncate mt-0.5">Domicilio, referencias y cobro</span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#2B95E0] shrink-0" aria-hidden="true" />
                </button>

                <slot name="extra-actions" />

                <button
                    v-if="showIncident"
                    type="button"
                    @click="$emit('report-incident')"
                    class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#FFFBF2] border border-[#F3D59B] shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <AlertTriangle class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-sm font-bold text-[#0F2942] leading-tight">Reportar incidencia</span>
                            <span class="block text-xs text-[#B45309] truncate mt-0.5">Ausente, envase roto o diferencia</span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#D97706] shrink-0" aria-hidden="true" />
                </button>

                <button
                    v-if="showCancel"
                    type="button"
                    @click="$emit('cancel-order')"
                    class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#FFF5F7] border border-[#F0BAC7] shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-[#C91F47] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <Trash2 class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-sm font-bold text-[#9F1239] leading-tight">Cancelar pedido</span>
                            <span class="block text-xs text-[#C91F47] truncate mt-0.5">Anular pedido pendiente</span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#C91F47] shrink-0" aria-hidden="true" />
                </button>
            </div>
        </div>
    </div>
</template>

