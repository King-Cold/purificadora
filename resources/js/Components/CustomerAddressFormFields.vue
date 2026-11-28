<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link } from '@inertiajs/vue3';
import { Home, MapPin, Save } from 'lucide-vue-next';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    zones: {
        type: Object,
        required: true,
    },
    cancelHref: {
        type: String,
        required: true,
    },
    submitLabel: {
        type: String,
        default: 'Guardar cambios',
    },
});
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- COLUMNA IZQUIERDA: Municipio y Zona (Azul pálido) -->
        <section class="lg:col-span-6 bg-white rounded-2xl border border-[#C8E3F6] overflow-hidden">
            <div class="bg-gradient-to-r from-[#E6F2FC] via-[#EFF6FD] to-[#F7FBFF] px-5 sm:px-6 py-3 border-b border-[#D2E6F7] flex items-center gap-2.5 text-[#0F4C81]">
                <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#C8E3F6] flex items-center justify-center shrink-0">
                    <MapPin class="w-3.5 h-3.5 text-[#0071BA]" />
                </div>
                <h2 class="text-xs font-semibold uppercase tracking-wider">Ubicación y zona</h2>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div class="space-y-2.5">
                    <InputLabel value="Municipio *" class="font-semibold text-[#211B35] text-xs" />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label
                            class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition"
                            :class="form.municipality_type === 'hocaba'
                                ? 'bg-[#EAF4FB]/70 border-[#0071BA] ring-2 ring-[#0071BA]/15'
                                : 'bg-white border-[#E7E4ED] hover:bg-[#F5F4F8]/60'"
                        >
                            <input
                                type="radio"
                                value="hocaba"
                                v-model="form.municipality_type"
                                class="h-4 w-4 text-[#0071BA] border-[#D8CEEE] focus:ring-[#0071BA]"
                            />
                            <div>
                                <span class="text-sm font-semibold text-[#211B35] block">Hocabá, Yucatán</span>
                                <span class="text-xs text-[#777386]">Municipio predeterminado</span>
                            </div>
                        </label>

                        <label
                            class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition"
                            :class="form.municipality_type === 'other'
                                ? 'bg-[#EAF4FB]/70 border-[#0071BA] ring-2 ring-[#0071BA]/15'
                                : 'bg-white border-[#E7E4ED] hover:bg-[#F5F4F8]/60'"
                        >
                            <input
                                type="radio"
                                value="other"
                                v-model="form.municipality_type"
                                class="h-4 w-4 text-[#0071BA] border-[#D8CEEE] focus:ring-[#0071BA]"
                            />
                            <div>
                                <span class="text-sm font-semibold text-[#211B35] block">Otro municipio</span>
                                <span class="text-xs text-[#777386]">Ubicación foránea</span>
                            </div>
                        </label>
                    </div>
                    <InputError class="mt-1" :message="form.errors.municipality_type" />

                    <div v-if="form.municipality_type === 'other'" class="pt-2">
                        <InputLabel for="other_municipality" value="Nombre del municipio *" class="font-semibold text-[#211B35] text-xs" />
                        <TextInput
                            id="other_municipality"
                            type="text"
                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                            v-model="form.other_municipality"
                            placeholder="Ej. Seyé, Tahmek, Sanahcat, Mérida"
                            required
                        />
                        <InputError class="mt-1.5" :message="form.errors.other_municipality" />
                    </div>
                </div>

                <div v-if="form.municipality_type === 'hocaba'" class="pt-5 border-t border-[#F1EFF6] space-y-2.5">
                    <InputLabel value="Zona de reparto en Hocabá *" class="font-semibold text-[#211B35] text-xs" />

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <button
                            type="button"
                            v-for="(label, key) in zones"
                            :key="key"
                            @click="form.delivery_zone = key"
                            class="py-2.5 px-3 text-center rounded-xl border text-sm font-semibold transition cursor-pointer"
                            :class="form.delivery_zone === key
                                ? 'bg-[#1E1545] text-white border-[#1E1545]'
                                : 'bg-white text-[#211B35] border-[#E7E4ED] hover:bg-[#F5F4F8]'"
                        >
                            {{ label }}
                        </button>
                    </div>
                    <InputError class="mt-1.5" :message="form.errors.delivery_zone" />
                </div>
            </div>
        </section>

        <!-- COLUMNA DERECHA: Dirección y Referencias (Verde pálido) -->
        <section class="lg:col-span-6 bg-white rounded-2xl border border-[#C3E5D3] overflow-hidden">
            <div class="bg-gradient-to-r from-[#E6F5ED] via-[#EFF9F4] to-[#F7FCFA] px-5 sm:px-6 py-3 border-b border-[#CBE8D9] flex items-center gap-2.5 text-[#1B5E42]">
                <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#BBE4CE] flex items-center justify-center shrink-0">
                    <Home class="w-3.5 h-3.5 text-[#26845B]" />
                </div>
                <h2 class="text-xs font-semibold uppercase tracking-wider">Dirección y referencias</h2>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div>
                    <InputLabel for="street_and_number" value="Calle y número *" class="font-semibold text-[#211B35] text-xs" />
                    <TextInput
                        id="street_and_number"
                        type="text"
                        class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                        v-model="form.street_and_number"
                        placeholder="Ej. Calle 20 #105 o Calle 22 entre 15 y 17 S/N"
                        required
                    />
                    <InputError class="mt-1.5" :message="form.errors.street_and_number" />
                </div>

                <div class="pt-4 border-t border-[#F1EFF6]">
                    <div class="flex items-center justify-between mb-1.5">
                        <InputLabel for="reference" value="Referencias para el repartidor" class="font-semibold text-[#211B35] text-xs" />
                        <span class="text-[11px] text-[#777386]">Opcional</span>
                    </div>
                    <textarea
                        id="reference"
                        rows="3"
                        v-model="form.reference"
                        class="block w-full rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA] text-sm text-[#211B35] placeholder-[#9B96AA]"
                        placeholder="Ej. Casa verde frente al parque, reja blanca..."
                    ></textarea>
                    <InputError class="mt-1.5" :message="form.errors.reference" />
                </div>
            </div>
        </section>
    </div>

    <!-- Barra flotante en celular -->
    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E7E4ED] px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(30,21,69,0.08)]">
        <div class="mx-auto max-w-md flex items-center gap-2.5">
            <Link
                :href="cancelHref"
                class="flex-1 text-center px-4 py-2.5 text-sm font-medium text-[#777386] hover:text-[#211B35] bg-[#F5F4F8] hover:bg-[#EEEAF7] border border-[#E7E4ED] rounded-xl transition"
            >
                Cancelar
            </Link>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex-[1.5] inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#26845B] hover:bg-[#1F6D4B] rounded-xl font-semibold text-sm text-white focus:outline-none focus:ring-2 focus:ring-[#26845B]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            >
                <Save v-if="!form.processing" class="w-4 h-4" />
                <span>{{ form.processing ? 'Guardando...' : submitLabel }}</span>
            </button>
        </div>
    </div>
</template>
