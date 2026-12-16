<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import InputLabel from '@/Components/InputLabel.vue';
import LocationCaptureField from '@/Components/LocationCaptureField.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import {
    Navigation,
    CheckCircle2,
    Save,
    AlertTriangle,
} from 'lucide-vue-next';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    zones: {
        type: Object,
        default: () => ({}),
    },
    submitLabel: {
        type: String,
        default: 'Guardar domicilio',
    },
    submittingLabel: {
        type: String,
        default: 'Guardando...',
    },
    cancelHref: {
        type: String,
        required: true,
    },
});

const emit = defineEmits(['submit']);

const zoneEntries = computed(() => Object.entries(props.zones || {}));

const selectHocaba = () => {
    props.form.municipality_type = 'hocaba';
    props.form.other_municipality = '';
};

const selectOtherMunicipality = () => {
    props.form.municipality_type = 'other';
};
</script>

<template>
    <form @submit.prevent="emit('submit')" class="space-y-6">
        <!-- Errores generales si los hay -->
        <div
            v-if="Object.keys(form.errors).length > 0"
            role="alert"
            class="rounded-2xl bg-[#FFF1F3] border border-[#F3D2DA] p-4 flex items-center gap-3 text-xs sm:text-sm text-[#C91F47]"
        >
            <AlertTriangle class="w-5 h-5 text-[#C91F47] shrink-0" aria-hidden="true" />
            <p class="font-semibold">Por favor revisa los campos marcados antes de guardar.</p>
        </div>

        <!-- 1. Municipio -->
        <div class="space-y-2.5">
            <InputLabel value="Municipio o localidad *" class="text-[#0B2559] font-bold" />

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" role="radiogroup" aria-label="Selecciona tu municipio">
                <button
                    type="button"
                    role="radio"
                    :aria-checked="form.municipality_type === 'hocaba'"
                    @click="selectHocaba"
                    class="p-4 min-h-[56px] rounded-2xl border text-left transition flex items-center justify-between gap-3 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                    :class="form.municipality_type === 'hocaba'
                        ? 'bg-[#EEF7FE] border-[#087FC4] ring-1 ring-[#087FC4]/30 text-[#0B2559]'
                        : 'bg-white border-[#DCEAF3] text-[#64748B] hover:bg-[#F7FBFF]'"
                >
                    <div>
                        <span class="text-sm font-bold block">Hocabá</span>
                        <span class="text-xs text-[#64748B]">Cabecera municipal</span>
                    </div>
                    <CheckCircle2
                        class="w-5 h-5 shrink-0"
                        :class="form.municipality_type === 'hocaba' ? 'text-[#087FC4]' : 'text-[#CBD5E1]'"
                        aria-hidden="true"
                    />
                </button>

                <button
                    type="button"
                    role="radio"
                    :aria-checked="form.municipality_type === 'other'"
                    @click="selectOtherMunicipality"
                    class="p-4 min-h-[56px] rounded-2xl border text-left transition flex items-center justify-between gap-3 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                    :class="form.municipality_type === 'other'
                        ? 'bg-[#EEF7FE] border-[#087FC4] ring-1 ring-[#087FC4]/30 text-[#0B2559]'
                        : 'bg-white border-[#DCEAF3] text-[#64748B] hover:bg-[#F7FBFF]'"
                >
                    <div>
                        <span class="text-sm font-bold block">Otra comunidad</span>
                        <span class="text-xs text-[#64748B]">Comisaría o localidad cercana</span>
                    </div>
                    <CheckCircle2
                        class="w-5 h-5 shrink-0"
                        :class="form.municipality_type === 'other' ? 'text-[#087FC4]' : 'text-[#CBD5E1]'"
                        aria-hidden="true"
                    />
                </button>
            </div>
            <InputError :message="form.errors.municipality_type" />

            <div v-if="form.municipality_type === 'other'" class="pt-1">
                <InputLabel for="other_municipality" value="Nombre de la localidad o municipio *" />
                <TextInput
                    id="other_municipality"
                    type="text"
                    v-model="form.other_municipality"
                    required
                    placeholder="Ej. Sahcabá, Xocchel, Sanahcat..."
                    class="mt-1.5 block w-full min-h-[44px] rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white text-sm focus:border-[#087FC4] focus:ring-[#087FC4]"
                />
                <InputError class="mt-1" :message="form.errors.other_municipality" />
            </div>
        </div>

        <!-- 2. Zona de reparto -->
        <div class="space-y-2.5">
            <InputLabel for="delivery_zone" value="Zona de reparto *" class="text-[#0B2559] font-bold" />

            <div
                v-if="zoneEntries.length > 0"
                class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5"
                role="radiogroup"
                aria-label="Selecciona tu zona de entrega"
            >
                <button
                    v-for="[key, label] in zoneEntries"
                    :key="key"
                    type="button"
                    role="radio"
                    :aria-checked="form.delivery_zone === key"
                    @click="form.delivery_zone = key"
                    class="min-w-0 px-4 py-2.5 min-h-[44px] rounded-full border text-xs sm:text-sm font-semibold text-left transition flex items-center gap-2 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                    :class="form.delivery_zone === key
                        ? 'bg-[#ECFDF5] border-[#15803D] text-[#15803D] ring-1 ring-[#15803D]/25'
                        : 'bg-white border-[#DCEAF3] text-[#475569] hover:bg-[#F7FBFF]'"
                >
                    <Navigation
                        class="w-3.5 h-3.5 shrink-0"
                        :class="form.delivery_zone === key ? 'text-[#15803D]' : 'text-[#94A3B8]'"
                        aria-hidden="true"
                    />
                    <span class="truncate">{{ label }}</span>
                </button>
            </div>

            <select
                v-else
                id="delivery_zone"
                v-model="form.delivery_zone"
                class="mt-1 block w-full min-h-[44px] rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white text-sm text-[#0B2559] focus:border-[#087FC4] focus:ring-[#087FC4]"
            >
                <option value="">Selecciona una zona...</option>
            </select>
            <InputError :message="form.errors.delivery_zone" />
        </div>

        <!-- 2b. Ubicación exacta en Google Maps -->
        <LocationCaptureField
            v-model:latitude="form.latitude"
            v-model:longitude="form.longitude"
            v-model:google-maps-url="form.google_maps_url"
            variant="client"
            title="Ubicación rápida con GPS"
            subtitle="Toca el botón para guardar tu ubicación exacta y que el repartidor llegue directo a tu puerta."
            :error="form.errors.latitude || form.errors.longitude || form.errors.google_maps_url"
        />

        <!-- 3. Calle y número -->
        <div>
            <InputLabel for="street_and_number" value="Calle, número y cruzamientos *" class="text-[#0B2559] font-bold" />
            <TextInput
                id="street_and_number"
                type="text"
                v-model="form.street_and_number"
                required
                placeholder="Ej. Calle 20 #105 x 19 y 21"
                class="mt-1.5 block w-full min-h-[44px] rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white text-sm focus:border-[#087FC4] focus:ring-[#087FC4]"
            />
            <p class="text-xs text-[#64748B] mt-1">
                Incluye calle principal, número de casa y entre qué calles se ubica.
            </p>
            <InputError class="mt-1" :message="form.errors.street_and_number" />
        </div>

        <!-- 4. Referencias -->
        <div>
            <InputLabel for="reference" value="Referencias para el repartidor (opcional)" class="text-[#0B2559] font-bold" />
            <textarea
                id="reference"
                v-model="form.reference"
                rows="3"
                maxlength="300"
                placeholder="Ej. Casa color blanco con reja negra frente al parque"
                class="mt-1.5 block w-full rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white text-base sm:text-sm text-[#0B2559] placeholder:text-[#94A3B8] focus:border-[#087FC4] focus:ring-[#087FC4]"
            ></textarea>
            <InputError class="mt-1" :message="form.errors.reference" />
        </div>

        <!-- Botones -->
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 pt-4 border-t border-[#EDF4FA]">
            <Link
                :href="cancelHref"
                class="inline-flex items-center justify-center px-5 py-2.5 min-h-[46px] rounded-full text-sm font-semibold text-[#5E7187] bg-[#F4FAFE] hover:bg-[#E5F4FD] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
            >
                Cancelar
            </Link>

            <button
                type="submit"
                :disabled="form.processing"
                class="inline-flex items-center justify-center gap-2 px-6 py-2.5 min-h-[46px] rounded-full text-sm font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] shadow-sm transition cursor-pointer disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4] focus-visible:ring-offset-2"
            >
                <Save class="w-4 h-4" aria-hidden="true" />
                <span>{{ form.processing ? submittingLabel : submitLabel }}</span>
            </button>
        </div>
    </form>
</template>
