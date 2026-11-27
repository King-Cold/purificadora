<script setup>
import Modal from '@/Components/Modal.vue';
import { FileText, ShieldCheck, X } from 'lucide-vue-next';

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
</script>

<template>
    <Modal :show="show" @close="emit('close')" max-width="lg">
        <div class="p-5 sm:p-6 space-y-4">
            <div class="flex items-start justify-between gap-3 border-b border-[#E7E4ED] pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-[#EEEAF7] text-[#1E1545] flex items-center justify-center shrink-0">
                        <FileText v-if="activeTab === 'terms'" class="w-5 h-5" />
                        <ShieldCheck v-else class="w-5 h-5 text-[#0071BA]" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-[#211B35] leading-tight">
                            {{ activeTab === 'terms' ? 'Términos y Condiciones de Uso' : 'Política de Privacidad' }}
                        </h3>
                        <p class="text-xs text-[#777386]">
                            Puritronic Agua Purificada · Hocabá, Yucatán
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="w-8 h-8 rounded-lg text-[#777386] hover:text-[#211B35] hover:bg-[#F5F4F8] flex items-center justify-center transition cursor-pointer"
                    aria-label="Cerrar ventana"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <!-- Pestañas Términos / Privacidad -->
            <div class="grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-[#F5F4F8] border border-[#E7E4ED]">
                <button
                    type="button"
                    @click="selectTab('terms')"
                    class="py-2 px-3 rounded-lg text-xs font-bold transition cursor-pointer"
                    :class="activeTab === 'terms' ? 'bg-white text-[#1E1545] shadow-sm' : 'text-[#777386] hover:text-[#211B35]'"
                >
                    Términos y Condiciones
                </button>
                <button
                    type="button"
                    @click="selectTab('privacy')"
                    class="py-2 px-3 rounded-lg text-xs font-bold transition cursor-pointer"
                    :class="activeTab === 'privacy' ? 'bg-white text-[#1E1545] shadow-sm' : 'text-[#777386] hover:text-[#211B35]'"
                >
                    Política de Privacidad
                </button>
            </div>

            <!-- Contenido -->
            <div v-if="activeTab === 'terms'" class="max-h-[52vh] overflow-y-auto pr-1 space-y-3 text-xs text-[#4B475C] leading-relaxed">
                <div>
                    <h4 class="font-bold text-[#211B35] mb-1">1. Alcance del servicio</h4>
                    <p>
                        Al crear una cuenta en Puritronic aceptas utilizar la plataforma exclusivamente para solicitar pedidos de agua purificada en presentación de 20 litros, consultar el estado de tus entregas y administrar tu historial y domicilio dentro de nuestras zonas activas de cobertura en Hocabá, Yucatán.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-[#211B35] mb-1">2. Horarios, pedidos y cancelaciones</h4>
                    <p>
                        Cada cliente puede mantener un pedido activo a la vez dentro del horario operativo vigente de sucursal. Puedes cancelar un pedido antes de que haya sido recolectado o salido a entrega. Las entregas se realizan conforme a la programación operativa y disponibilidad del reparto.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-[#211B35] mb-1">3. Cuidado de botellones (Fijos y de Cambio)</h4>
                    <p>
                        Los botellones de cambio deben entregarse completos y en condiciones adecuadas de higiene, libres de sustancias químicas o daños estructurales. En la modalidad de botellones fijos rotulados, la planta recibe, lava y devuelve exactamente los envases propiedad del cliente; si un envase presenta fisura o daño previo que impida su llenado seguro, será reportado como incidencia.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-[#211B35] mb-1">4. Precios, pagos y promociones</h4>
                    <p>
                        Los precios aplicables son los publicados al momento de confirmar tu pedido. Los pagos se registran en efectivo al entregar (o de forma anticipada/fiado únicamente dentro del límite autorizado por la administración). Las promociones vigentes, como la recarga semanal 9+1, aplican automáticamente según las reglas activas del sistema.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-[#211B35] mb-1">5. Veracidad de la cuenta</h4>
                    <p>
                        Es responsabilidad del usuario proporcionar un correo electrónico real y verificarlo para recibir enlaces de seguridad y recuperación de contraseña, así como mantener actualizada su dirección y número de contacto.
                    </p>
                </div>
            </div>

            <div v-else class="max-h-[52vh] overflow-y-auto pr-1 space-y-3 text-xs text-[#4B475C] leading-relaxed">
                <div>
                    <h4 class="font-bold text-[#211B35] mb-1">1. Datos personales que recopilamos</h4>
                    <p>
                        Para prestarte el servicio de entrega a domicilio recopilamos tu nombre, apodo opcional, correo electrónico, teléfono de contacto, domicilio de entrega, zona de reparto y el historial de pedidos, envases y pagos realizados en Puritronic.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-[#211B35] mb-1">2. Uso de tu información</h4>
                    <p>
                        Tus datos se utilizan únicamente para: (a) verificar tu cuenta y enviarte enlaces de recuperación de contraseña; (b) confirmar, preparar y entregar tus pedidos en el domicilio indicado; (c) llevar el control de tus botellones y adeudos o promociones; y (d) contactarte por teléfono o WhatsApp ante cualquier duda sobre una entrega.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-[#211B35] mb-1">3. Resguardo y confidencialidad</h4>
                    <p>
                        Puritronic no vende, alquila ni comparte tus datos personales con terceros ajenos a la operación de entrega. Las contraseñas se almacenan cifradas y los enlaces de verificación y recuperación cuentan con firma de seguridad y vigencia limitada.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-[#211B35] mb-1">4. Actualización o eliminación de datos</h4>
                    <p>
                        Puedes consultar, actualizar o eliminar tu cuenta y domicilio en cualquier momento desde el apartado <strong>Mi perfil</strong> o comunicándote directamente en sucursal (Calle 20 #102, Centro, Hocabá, Yucatán) o al teléfono <strong>9991 40 43 97</strong>.
                    </p>
                </div>
            </div>

            <div class="pt-2 border-t border-[#E7E4ED] flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                <button
                    type="button"
                    @click="emit('close')"
                    class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-[#F5F4F8] hover:bg-[#E7E4ED] text-[#211B35] font-semibold text-xs transition cursor-pointer"
                >
                    Cerrar
                </button>
                <button
                    v-if="allowAccept"
                    type="button"
                    @click="emit('accept'); emit('close');"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-[#1E1545] hover:bg-[#2B1F60] text-white font-semibold text-xs transition cursor-pointer"
                >
                    Aceptar términos y continuar
                </button>
            </div>
        </div>
    </Modal>
</template>
