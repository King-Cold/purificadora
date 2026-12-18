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
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start font-sans antialiased text-[#0B1F3A]">
        <!-- COLUMNA IZQUIERDA: Municipio y Zona -->
        <section class="lg:col-span-6 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                        <MapPin class="w-4 h-4" />
                    </div>
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3A]">Ubicación y zona</h2>
                </div>

                <span
                    class="inline-flex items-center px-3 py-0.5 rounded-full text-[11px] font-bold text-white"
                    :class="form.municipality_type === 'hocaba' ? 'bg-[#10B981]' : 'bg-[#D97706]'"
                >
                    {{ form.municipality_type === 'hocaba' ? 'Hocabá, Yuc.' : 'Foráneo' }}
                </span>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div class="space-y-2.5">
                    <InputLabel class="font-bold text-[#0B1F3A] text-xs">
                        Municipio <span class="text-[#C91F47]">*</span>
                    </InputLabel>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label
                            class="flex items-center gap-3 p-3.5 rounded-2xl border cursor-pointer transition"
                            :class="form.municipality_type === 'hocaba'
                                ? 'bg-[#0B1F3A] border-[#0B1F3A] text-white shadow-sm'
                                : 'bg-[#F4F9FD] border-[#D4E4F4] text-[#0B1F3A] hover:border-[#2B95E0]'"
                        >
                            <input
                                type="radio"
                                value="hocaba"
                                v-model="form.municipality_type"
                                class="h-4 w-4 text-[#2B95E0] border-[#BFD6EC] focus:ring-[#2B95E0]/30"
                            />
                            <div>
                                <span class="text-sm font-bold block" :class="form.municipality_type === 'hocaba' ? 'text-white' : 'text-[#0B1F3A]'">Hocabá, Yucatán</span>
                                <span class="text-xs" :class="form.municipality_type === 'hocaba' ? 'text-white/75' : 'text-[#5A7490]'">Municipio predeterminado</span>
                            </div>
                        </label>

                        <label
                            class="flex items-center gap-3 p-3.5 rounded-2xl border cursor-pointer transition"
                            :class="form.municipality_type === 'other'
                                ? 'bg-[#0B1F3A] border-[#0B1F3A] text-white shadow-sm'
                                : 'bg-[#F4F9FD] border-[#D4E4F4] text-[#0B1F3A] hover:border-[#2B95E0]'"
                        >
                            <input
                                type="radio"
                                value="other"
                                v-model="form.municipality_type"
                                class="h-4 w-4 text-[#2B95E0] border-[#BFD6EC] focus:ring-[#2B95E0]/30"
                            />
                            <div>
                                <span class="text-sm font-bold block" :class="form.municipality_type === 'other' ? 'text-white' : 'text-[#0B1F3A]'">Otro municipio</span>
                                <span class="text-xs" :class="form.municipality_type === 'other' ? 'text-white/75' : 'text-[#5A7490]'">Ubicación foránea</span>
                            </div>
                        </label>
                    </div>
                    <InputError class="mt-1" :message="form.errors.municipality_type" />

                    <div v-if="form.municipality_type === 'other'" class="pt-2">
                        <InputLabel for="other_municipality" class="font-bold text-[#0B1F3A] text-xs">
                            Nombre del municipio <span class="text-[#C91F47]">*</span>
                        </InputLabel>
                        <TextInput
                            id="other_municipality"
                            type="text"
                            class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 transition"
                            v-model="form.other_municipality"
                            placeholder="Ej. Seyé, Tahmek, Sanahcat, Mérida"
                            required
                        />
                        <InputError class="mt-1.5" :message="form.errors.other_municipality" />
                    </div>
                </div>

                <div v-if="form.municipality_type === 'hocaba'" class="pt-5 border-t border-[#E2EEF9] space-y-2.5">
                    <InputLabel class="font-bold text-[#0B1F3A] text-xs">
                        Zona de reparto en Hocabá <span class="text-[#C91F47]">*</span>
                    </InputLabel>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <button
                            type="button"
                            v-for="(label, key) in zones"
                            :key="key"
                            @click="form.delivery_zone = key"
                            class="py-2.5 px-3 text-center rounded-full border text-sm font-bold transition cursor-pointer"
                            :class="form.delivery_zone === key
                                ? 'bg-[#4F46E5] text-white border-[#4F46E5] shadow-sm'
                                : 'bg-[#F4F9FD] text-[#0B1F3A] border-[#BFD6EC] hover:border-[#4F46E5]'"
                        >
                            {{ label }}
                        </button>
                    </div>
                    <InputError class="mt-1.5" :message="form.errors.delivery_zone" />
                </div>
            </div>
        </section>

        <!-- COLUMNA DERECHA: Dirección y Referencias -->
        <section class="lg:col-span-6 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                    <Home class="w-4 h-4" />
                </div>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3A]">Dirección y referencias</h2>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div>
                    <InputLabel for="street_and_number" class="font-bold text-[#0B1F3A] text-xs">
                        Calle y número <span class="text-[#C91F47]">*</span>
                    </InputLabel>
                    <TextInput
                        id="street_and_number"
                        type="text"
                        class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 transition"
                        v-model="form.street_and_number"
                        placeholder="Ej. Calle 20 #105 o Calle 22 entre 15 y 17 S/N"
                        required
                    />
                    <InputError class="mt-1.5" :message="form.errors.street_and_number" />
                </div>

                <div class="pt-4 border-t border-[#E2EEF9]">
                    <div class="flex items-center justify-between mb-1.5">
                        <InputLabel for="reference" value="Referencias para el repartidor" class="font-bold text-[#0B1F3A] text-xs" />
                        <span class="text-[11px] font-semibold text-[#5A7490]">
                            Opcional
                        </span>
                    </div>
                    <textarea
                        id="reference"
                        rows="3"
                        v-model="form.reference"
                        class="block w-full rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 text-sm text-[#0B1F3A] placeholder-[#6B829C] transition"
                        placeholder="Ej. Casa verde frente al parque, reja blanca..."
                    ></textarea>
                    <InputError class="mt-1.5" :message="form.errors.reference" />
                </div>
            </div>
        </section>
    </div>

    <!-- Barra flotante en celular -->
    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#D4E4F4] px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(11,31,58,0.1)]">
        <div class="mx-auto max-w-md flex items-center gap-2.5">
            <Link
                :href="cancelHref"
                class="flex-1 text-center px-4 py-2.5 text-sm font-bold text-[#0B1F3A] bg-[#F4F9FD] hover:bg-[#E2EEF9] border border-[#BFD6EC] rounded-full transition"
            >
                Cancelar
            </Link>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex-[1.5] inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#10B981] hover:bg-[#059669] rounded-full font-bold text-sm text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            >
                <Save v-if="!form.processing" class="w-4 h-4" />
                <span>{{ form.processing ? 'Guardando...' : submitLabel }}</span>
            </button>
        </div>
    </div>
</template>
