<script setup>
import Modal from '@/Components/Modal.vue';
import { CheckCircle2, FileText, ShieldCheck, X } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    activeTab: {
        type: String,
        default: 'terms', // 'terms' | 'privacy'
    },
    allowAccept: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'update:activeTab', 'accept']);

const selectTab = (tab) => {
    emit('update:activeTab', tab);
};

const termsClauses = [
    {
        num: '1',
        title: 'Alcance del servicio',
        segments: [
            { text: 'Al crear una cuenta en Puritronic aceptas utilizar la plataforma exclusivamente para solicitar pedidos de agua purificada en presentación de 20 litros, consultar el estado de tus entregas y administrar tu historial y domicilio dentro de nuestras zonas activas de cobertura en Hocabá, Yucatán.' },
        ],
    },
    {
        num: '2',
        title: 'Horarios, pedidos y cancelaciones',
        segments: [
            { text: 'Cada cliente puede mantener un pedido activo a la vez dentro del horario operativo vigente de sucursal. Puedes cancelar un pedido antes de que haya sido recolectado o salido a entrega. Las entregas se realizan conforme a la programación operativa y disponibilidad del reparto.' },
        ],
    },
    {
        num: '3',
        title: 'Cuidado de botellones (Fijos y de Cambio)',
        segments: [
            { text: 'Los botellones de cambio deben entregarse completos y en condiciones adecuadas de higiene, libres de sustancias químicas o daños estructurales. En la modalidad de botellones fijos rotulados, la planta recibe, lava y devuelve exactamente los envases propiedad del cliente; si un envase presenta fisura o daño previo que impida su llenado seguro, será reportado como incidencia.' },
        ],
    },
    {
        num: '4',
        title: 'Precios, pagos y promociones',
        segments: [
            { text: 'Los precios aplicables son los publicados al momento de confirmar tu pedido. Los pagos se registran en efectivo al entregar (o de forma anticipada/fiado únicamente dentro del límite autorizado por la administración). Las promociones vigentes, como la recarga semanal 9+1, aplican automáticamente según las reglas activas del sistema.' },
        ],
    },
    {
        num: '5',
        title: 'Veracidad de la cuenta',
        segments: [
            { text: 'Es responsabilidad del usuario proporcionar un correo electrónico real y verificarlo para recibir enlaces de seguridad y recuperación de contraseña, así como mantener actualizada su dirección y número de contacto.' },
        ],
    },
];

const privacyClauses = [
    {
        num: '1',
        title: 'Datos personales que recopilamos',
        segments: [
            { text: 'Para prestarte el servicio de entrega a domicilio recopilamos tu nombre, apodo opcional, correo electrónico, teléfono de contacto, domicilio de entrega, zona de reparto y el historial de pedidos, envases y pagos realizados en Puritronic.' },
        ],
    },
    {
        num: '2',
        title: 'Uso de tu información',
        segments: [
            { text: 'Tus datos se utilizan únicamente para: (a) verificar tu cuenta y enviarte enlaces de recuperación de contraseña; (b) confirmar, preparar y entregar tus pedidos en el domicilio indicado; (c) llevar el control de tus botellones y adeudos o promociones; y (d) contactarte por teléfono o WhatsApp ante cualquier duda sobre una entrega.' },
        ],
    },
    {
        num: '3',
        title: 'Resguardo y confidencialidad',
        segments: [
            { text: 'Puritronic no vende, alquila ni comparte tus datos personales con terceros ajenos a la operación de entrega. Las contraseñas se almacenan cifradas y los enlaces de verificación y recuperación cuentan con firma de seguridad y vigencia limitada.' },
        ],
    },
    {
        num: '4',
        title: 'Actualización o eliminación de datos',
        segments: [
            { text: 'Puedes consultar, actualizar o eliminar tu cuenta y domicilio en cualquier momento desde el apartado ' },
            { text: 'Mi perfil', bold: true },
            { text: ' o comunicándote directamente en sucursal (Calle 20 #102, Centro, Hocabá, Yucatán) o al teléfono ' },
            { text: '9991 40 43 97', bold: true },
            { text: '.' },
        ],
    },
];

const currentClauses = computed(() => (props.activeTab === 'terms' ? termsClauses : privacyClauses));
</script>

<template>
    <Modal :show="show" @close="emit('close')" max-width="lg">
        <div class="legal-modal text-[#0B2559]">
            <!-- Cabecera azul suave -->
            <div class="bg-gradient-to-b from-[#EFF7FE] to-[#F7FBFF] border-b border-[#DCEAF3] p-5 sm:p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div
                            class="w-11 h-11 rounded-2xl bg-white border border-[#CFE6FA] shadow-[0_4px_14px_rgba(11,59,120,0.07)] flex items-center justify-center shrink-0"
                            :class="activeTab === 'terms' ? 'text-[#087FC4]' : 'text-[#089D9B]'"
                        >
                            <FileText v-if="activeTab === 'terms'" class="w-5 h-5" aria-hidden="true" />
                            <ShieldCheck v-else class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base sm:text-lg font-bold text-[#0B2559] leading-tight">
                                {{ activeTab === 'terms' ? 'Términos y Condiciones de Uso' : 'Política de Privacidad' }}
                            </h3>
                            <p class="text-xs text-[#526071] mt-0.5">
                                Puritronic Agua Purificada · Hocabá, Yucatán
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="emit('close')"
                        class="w-8 h-8 rounded-full bg-white border border-[#DCEAF3] text-[#5E7187] hover:text-[#0B2559] hover:border-[#087FC4]/45 shadow-sm flex items-center justify-center transition cursor-pointer shrink-0"
                        aria-label="Cerrar ventana"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <!-- Pestañas tipo píldora -->
                <div class="grid grid-cols-2 gap-1.5 p-1 rounded-full bg-white border border-[#CFE6FA] shadow-[0_2px_8px_rgba(11,59,120,0.04)]">
                    <button
                        type="button"
                        @click="selectTab('terms')"
                        class="py-2 px-3 rounded-full text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                        :class="activeTab === 'terms'
                            ? 'bg-[#0B3B78] text-white shadow-[0_4px_12px_rgba(11,59,120,0.2)]'
                            : 'text-[#526071] hover:text-[#0B2559] hover:bg-[#F3FAFE]'"
                    >
                        <FileText class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span class="truncate">Términos</span>
                    </button>
                    <button
                        type="button"
                        @click="selectTab('privacy')"
                        class="py-2 px-3 rounded-full text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                        :class="activeTab === 'privacy'
                            ? 'bg-[#0B3B78] text-white shadow-[0_4px_12px_rgba(11,59,120,0.2)]'
                            : 'text-[#526071] hover:text-[#0B2559] hover:bg-[#F3FAFE]'"
                    >
                        <ShieldCheck class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span class="truncate">Privacidad</span>
                    </button>
                </div>
            </div>

            <!-- Contenido estructurado en tarjetas limpias -->
            <div class="p-5 sm:p-6 space-y-4 bg-white">
                <div class="max-h-[52vh] overflow-y-auto pr-1 space-y-2.5 legal-scroll">
                    <div
                        v-for="clause in currentClauses"
                        :key="`${activeTab}-${clause.num}`"
                        class="rounded-2xl bg-[#F8FCFF] border border-[#DCEAF3] p-3.5 sm:p-4 flex items-start gap-3"
                    >
                        <span class="w-6 h-6 rounded-full bg-[#E5F4FD] border border-[#CFE6FA] text-[#087FC4] font-bold text-[11px] flex items-center justify-center shrink-0 mt-0.5 tabular-nums">
                            {{ clause.num }}
                        </span>

                        <div class="min-w-0 space-y-1">
                            <h4 class="text-xs sm:text-[13px] font-bold text-[#0B2559]">
                                {{ clause.title }}
                            </h4>
                            <p class="text-xs text-[#526071] leading-relaxed">
                                <template v-for="(seg, idx) in clause.segments" :key="idx">
                                    <strong v-if="seg.bold" class="font-semibold text-[#0B2559]">{{ seg.text }}</strong>
                                    <template v-else>{{ seg.text }}</template>
                                </template>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Acciones -->
                <div class="pt-3 border-t border-[#E6F0F8] flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2.5">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-full bg-[#F2F9FE] hover:bg-[#E5F4FD] border border-[#CFE6FA] text-[#0B2559] font-semibold text-xs transition cursor-pointer"
                    >
                        Cerrar
                    </button>
                    <button
                        v-if="allowAccept"
                        type="button"
                        @click="emit('accept'); emit('close');"
                        class="w-full sm:w-auto px-6 py-2.5 rounded-full bg-[#0B3B78] hover:bg-[#082E5E] text-white font-semibold text-xs shadow-[0_6px_16px_rgba(11,59,120,0.2)] inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                    >
                        <CheckCircle2 class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span>Aceptar términos y continuar</span>
                    </button>
                </div>
            </div>
        </div>
    </Modal>
</template>

<style scoped>
.legal-modal {
    font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
}

.legal-scroll::-webkit-scrollbar {
    width: 6px;
}

.legal-scroll::-webkit-scrollbar-track {
    background: #f2f9fe;
    border-radius: 9999px;
}

.legal-scroll::-webkit-scrollbar-thumb {
    background: #cfe6fa;
    border-radius: 9999px;
}

.legal-scroll::-webkit-scrollbar-thumb:hover {
    background: #9acceb;
}
</style>
