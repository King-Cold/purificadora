<script setup>
import { buildWhatsappUrl } from '@/utils/whatsapp';
import {
    AlertTriangle,
    ChevronRight,
    Eye,
    MapPin,
    MessageCircle,
    Navigation,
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
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-[#141C5C]/45 backdrop-blur-[2px] sm:p-4"
    >
        <div class="bg-white rounded-t-[28px] sm:rounded-[24px] w-full sm:max-w-md max-h-[88dvh] overflow-y-auto p-5 space-y-4 shadow-2xl border-t sm:border border-[#D8E4F8] pb-[max(1.25rem,env(safe-area-inset-bottom))]">
            <div class="w-10 h-1 rounded-full bg-[#CBD5E1] mx-auto sm:hidden"></div>

            <!-- Cabecera ordenada -->
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 space-y-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span v-if="folio" class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-bold bg-[#EAF1FC] text-[#141C5C]">
                            {{ folio }}
                        </span>
                        <span
                            v-if="zone && zone !== 'Sin zona'"
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F5F8FE] text-[#134EB3]"
                        >
                            <MapPin class="w-3 h-3 text-[#134EB3]" aria-hidden="true" />
                            <span>{{ zone }}</span>
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-[#141C5C] truncate">
                        {{ customerName }}
                    </h3>
                    <p class="text-xs text-[#4B5563] leading-snug break-words">
                        {{ address || 'Sin ubicación registrada' }}
                        <template v-if="reference"> · Ref: {{ reference }}</template>
                    </p>
                </div>

                <button
                    @click="$emit('close')"
                    type="button"
                    aria-label="Cerrar menú"
                    class="h-9 w-9 rounded-full bg-[#F5F8FE] hover:bg-[#EAF1FC] text-[#4B5563] flex items-center justify-center cursor-pointer shrink-0 transition"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Contacto rápido -->
            <div v-if="phone" class="grid grid-cols-2 gap-2">
                <a
                    :href="`tel:${phone}`"
                    class="h-10 rounded-full bg-[#F5F8FE] hover:bg-[#EAF1FC] text-[#141C5C] border border-[#D8E4F8] font-semibold text-xs inline-flex items-center justify-center gap-2 transition"
                >
                    <Phone class="w-4 h-4 text-[#134EB3]" />
                    <span>Llamar</span>
                </a>
                <a
                    v-if="buildWhatsappUrl(phone)"
                    :href="buildWhatsappUrl(phone)"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="h-10 rounded-full bg-[#134EB3] hover:bg-[#141C5C] text-white font-semibold text-xs inline-flex items-center justify-center gap-2 transition"
                >
                    <MessageCircle class="w-4 h-4" />
                    <span>WhatsApp</span>
                </a>
            </div>

            <!-- Bloque 1: Consulta y ubicación -->
            <div class="space-y-2">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#64748B] px-1">
                    Consulta y navegación
                </p>

                <button
                    type="button"
                    @click="$emit('view-details')"
                    class="w-full p-3 rounded-2xl bg-[#F8FAFF] hover:bg-[#EAF1FC] border border-[#D8E4F8] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-[#EAF1FC] text-[#134EB3] flex items-center justify-center shrink-0">
                            <Eye class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-[#141C5C]">Ver detalles del pedido</span>
                            <span class="block text-[11px] text-[#64748B] truncate">Domicilio completo, referencias, folio y cobro</span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#94A3B8] shrink-0" aria-hidden="true" />
                </button>

                <a
                    v-if="mapsUrl"
                    :href="mapsUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="w-full p-3 rounded-2xl bg-[#F8FAFF] hover:bg-[#EAF1FC] border border-[#D8E4F8] text-left flex items-center justify-between gap-3 transition"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-[#EAF1FC] text-[#134EB3] flex items-center justify-center shrink-0">
                            <Navigation class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-[#141C5C]">Abrir en Google Maps</span>
                            <span class="block text-[11px] text-[#64748B] truncate">
                                {{ mapsIsExact ? 'Ubicación GPS exacta del cliente' : (hasRealStreet ? 'Buscar dirección escrita en mapa' : 'Abrir mapa de la localidad') }}
                            </span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#94A3B8] shrink-0" aria-hidden="true" />
                </a>

                <slot name="extra-actions" />
            </div>

            <!-- Bloque 2: Incidencias y cancelación -->
            <div v-if="showIncident || showCancel" class="pt-2 border-t border-[#EEF4FD] space-y-2">
                <p class="text-[10px] font-bold uppercase tracking-wider text-[#64748B] px-1">
                    Incidencias y gestión
                </p>

                <button
                    v-if="showIncident"
                    type="button"
                    @click="$emit('report-incident')"
                    class="w-full p-3 rounded-2xl bg-[#FEF6F9] hover:bg-[#FBE2EA] border border-[#F7C5D5] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-[#FDF0F4] text-[#134EB3] flex items-center justify-center shrink-0">
                            <AlertTriangle class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-[#141C5C]">Reportar incidencia</span>
                            <span class="block text-[11px] text-[#134EB3] truncate">Cliente ausente, envase roto o diferencia</span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#134EB3] shrink-0" aria-hidden="true" />
                </button>

                <button
                    v-if="showCancel"
                    type="button"
                    @click="$emit('cancel-order')"
                    class="w-full p-3 rounded-2xl bg-[#FFF1F3] hover:bg-[#FFE4E8] border border-[#F3D2DA] text-left flex items-center justify-between gap-3 transition cursor-pointer"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-white text-[#C91F47] flex items-center justify-center shrink-0">
                            <Trash2 class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-bold text-[#9F1239]">Cancelar pedido</span>
                            <span class="block text-[11px] text-[#C91F47] truncate">Anular pedido pendiente de recoger</span>
                        </div>
                    </div>
                    <ChevronRight class="w-4 h-4 text-[#C91F47] shrink-0" aria-hidden="true" />
                </button>
            </div>
        </div>
    </div>
</template>

