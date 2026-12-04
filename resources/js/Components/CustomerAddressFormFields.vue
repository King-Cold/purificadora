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
        <!-- COLUMNA IZQUIERDA: Municipio y Zona -->
        <section class="lg:col-span-6 bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                        <MapPin class="w-4 h-4" />
                    </div>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Ubicación y zona</h2>
                </div>

                <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                    :class="form.municipality_type === 'hocaba'
                        ? 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC]'
                        : 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]'"
                >
                    {{ form.municipality_type === 'hocaba' ? 'Hocabá, Yuc.' : 'Foráneo' }}
                </span>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div class="space-y-2.5">
                    <InputLabel class="font-bold text-[#1E1545] text-xs">
                        Municipio <span class="text-[#F45288]">*</span>
                    </InputLabel>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label
                            class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition"
                            :class="form.municipality_type === 'hocaba'
                                ? 'bg-[#EEF4FE]/65 border-[#598FEF] ring-2 ring-[#598FEF]/15'
                                : 'bg-[#F8F7FC]/60 border-[#E4E1EE] hover:bg-[#F4F3F8]'"
                        >
                            <input
                                type="radio"
                                value="hocaba"
                                v-model="form.municipality_type"
                                class="h-4 w-4 text-[#598FEF] border-[#D5D1E3] focus:ring-[#598FEF]/30"
                            />
                            <div>
                                <span class="text-sm font-bold text-[#1E1545] block">Hocabá, Yucatán</span>
                                <span class="text-xs text-[#7D7890]">Municipio predeterminado</span>
                            </div>
                        </label>

                        <label
                            class="flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer transition"
                            :class="form.municipality_type === 'other'
                                ? 'bg-[#EEF4FE]/65 border-[#598FEF] ring-2 ring-[#598FEF]/15'
                                : 'bg-[#F8F7FC]/60 border-[#E4E1EE] hover:bg-[#F4F3F8]'"
                        >
                            <input
                                type="radio"
                                value="other"
                                v-model="form.municipality_type"
                                class="h-4 w-4 text-[#598FEF] border-[#D5D1E3] focus:ring-[#598FEF]/30"
                            />
                            <div>
                                <span class="text-sm font-bold text-[#1E1545] block">Otro municipio</span>
                                <span class="text-xs text-[#7D7890]">Ubicación foránea</span>
                            </div>
                        </label>
                    </div>
                    <InputError class="mt-1" :message="form.errors.municipality_type" />

                    <div v-if="form.municipality_type === 'other'" class="pt-2">
                        <InputLabel for="other_municipality" class="font-bold text-[#1E1545] text-xs">
                            Nombre del municipio <span class="text-[#F45288]">*</span>
                        </InputLabel>
                        <TextInput
                            id="other_municipality"
                            type="text"
                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E4E1EE] bg-[#F8F7FC]/40 focus:bg-white focus:border-[#598FEF] focus:ring-[#598FEF]/25 transition"
                            v-model="form.other_municipality"
                            placeholder="Ej. Seyé, Tahmek, Sanahcat, Mérida"
                            required
                        />
                        <InputError class="mt-1.5" :message="form.errors.other_municipality" />
                    </div>
                </div>

                <div v-if="form.municipality_type === 'hocaba'" class="pt-5 border-t border-[#F0EEF7] space-y-2.5">
                    <InputLabel class="font-bold text-[#1E1545] text-xs">
                        Zona de reparto en Hocabá <span class="text-[#F45288]">*</span>
                    </InputLabel>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        <button
                            type="button"
                            v-for="(label, key) in zones"
                            :key="key"
                            @click="form.delivery_zone = key"
                            class="py-2.5 px-3 text-center rounded-xl border text-sm font-semibold transition cursor-pointer"
                            :class="form.delivery_zone === key
                                ? 'bg-[#5F5DC4] text-white border-[#5F5DC4] shadow-sm'
                                : 'bg-[#F8F7FC]/60 text-[#5B5670] border-[#E4E1EE] hover:bg-[#ECECFB]/60 hover:border-[#DCD9F4] hover:text-[#5F5DC4]'"
                        >
                            {{ label }}
                        </button>
                    </div>
                    <InputError class="mt-1.5" :message="form.errors.delivery_zone" />
                </div>
            </div>
        </section>

        <!-- COLUMNA DERECHA: Dirección y Referencias -->
        <section class="lg:col-span-6 bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-[#DCF6F6] text-[#089D9B] flex items-center justify-center shrink-0">
                    <Home class="w-4 h-4" />
                </div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Dirección y referencias</h2>
            </div>

            <div class="p-5 sm:p-6 space-y-5">
                <div>
                    <InputLabel for="street_and_number" class="font-bold text-[#1E1545] text-xs">
                        Calle y número <span class="text-[#F45288]">*</span>
                    </InputLabel>
                    <TextInput
                        id="street_and_number"
                        type="text"
                        class="mt-1.5 block w-full text-sm rounded-xl border-[#E4E1EE] bg-[#F8F7FC]/40 focus:bg-white focus:border-[#089D9B] focus:ring-[#089D9B]/25 transition"
                        v-model="form.street_and_number"
                        placeholder="Ej. Calle 20 #105 o Calle 22 entre 15 y 17 S/N"
                        required
                    />
                    <InputError class="mt-1.5" :message="form.errors.street_and_number" />
                </div>

                <div class="pt-4 border-t border-[#F0EEF7]">
                    <div class="flex items-center justify-between mb-1.5">
                        <InputLabel for="reference" value="Referencias para el repartidor" class="font-bold text-[#1E1545] text-xs" />
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4F3F8] text-[#7D7890] border border-[#E4E1EE]">
                            Opcional
                        </span>
                    </div>
                    <textarea
                        id="reference"
                        rows="3"
                        v-model="form.reference"
                        class="block w-full rounded-xl border-[#E4E1EE] bg-[#F8F7FC]/40 focus:bg-white focus:border-[#089D9B] focus:ring-[#089D9B]/25 text-sm text-[#1E1545] placeholder-[#9B96AA] transition"
                        placeholder="Ej. Casa verde frente al parque, reja blanca..."
                    ></textarea>
                    <InputError class="mt-1.5" :message="form.errors.reference" />
                </div>
            </div>
        </section>
    </div>

    <!-- Barra flotante en celular -->
    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E6E4F0] px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(30,21,69,0.08)]">
        <div class="mx-auto max-w-md flex items-center gap-2.5">
            <Link
                :href="cancelHref"
                class="flex-1 text-center px-4 py-2.5 text-sm font-semibold text-[#6B677C] hover:text-[#1E1545] bg-[#F4F3F8] hover:bg-[#ECEAF3] border border-[#E4E1EE] rounded-xl transition"
            >
                Cancelar
            </Link>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex-[1.5] inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#4BAF58] hover:bg-[#3D9B4A] rounded-xl font-semibold text-sm text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#4BAF58]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            >
                <Save v-if="!form.processing" class="w-4 h-4" />
                <span>{{ form.processing ? 'Guardando...' : submitLabel }}</span>
            </button>
        </div>
    </div>
</template>
