<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const form = useForm({
    name: '',
    nickname: '',
    notes: '',
});

const submit = () => {
    form.post(route('admin.customers.store'));
};
</script>

<template>
    <Head title="Nuevo cliente" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Registrar Cliente"
                icon="fa-solid fa-user-plus"
                accent="indigo"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Clientes', href: route('admin.customers.index') },
                    { label: 'Nuevo Cliente' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('admin.customers.index')"
                        class="inline-flex items-center gap-2 px-4 py-2 text-xs sm:text-sm font-bold text-[#0B1F3A] bg-white hover:bg-[#F4F9FD] border border-[#BFD6EC] rounded-full transition duration-150 shadow-sm"
                    >
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                        <span>Volver</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-6 sm:py-8">
            <div class="mx-auto w-full max-w-4xl px-4 sm:px-6 lg:px-8 font-sans antialiased text-[#0B1F3A]">
                <!-- Tarjeta Principal de Registro -->
                <div class="bg-white rounded-[22px] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] border border-[#D4E4F4] overflow-hidden">
                    <!-- Encabezado sólido -->
                    <div class="bg-[#0B1F3A] text-white px-6 sm:px-8 py-4 flex items-center justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-sm text-white">
                                Alta de Cliente Sin Cuenta
                            </h3>
                            <p class="text-xs text-white/75 mt-0.5">
                                Se asignará un código único (<span class="font-mono font-bold text-[#7DD3FC]">CLI-XXXX</span>). Ingresa al menos el nombre o apodo.
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="submit" class="p-6 sm:p-8 space-y-6">
                        <!-- SECCIÓN 1: IDENTIFICACIÓN -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2.5 pb-2.5 border-b border-[#E2EEF9]">
                                <div class="w-8 h-8 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center text-xs font-bold shrink-0 shadow-sm">
                                    <i class="fa-solid fa-user"></i>
                                </div>
                                <h4 class="text-xs sm:text-sm font-extrabold text-[#0B1F3A] uppercase tracking-wider">
                                    Identificación
                                </h4>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                                <!-- Nombre -->
                                <div class="sm:col-span-7">
                                    <div class="flex items-center justify-between">
                                        <InputLabel for="name" class="font-bold text-[#0B1F3A] text-xs">
                                            Nombre
                                        </InputLabel>
                                        <span class="text-[11px] text-[#5A7490] font-semibold">Opcional</span>
                                    </div>
                                    <TextInput
                                        id="name"
                                        type="text"
                                        class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20"
                                        v-model="form.name"
                                        autofocus
                                        placeholder="Ej. Juan Carlos Pérez Morales"
                                        autocomplete="name"
                                    />
                                    <InputError class="mt-1.5" :message="form.errors.name" />
                                </div>

                                <!-- Apodo -->
                                <div class="sm:col-span-5">
                                    <div class="flex items-center justify-between">
                                        <InputLabel for="nickname" class="font-bold text-[#0B1F3A] text-xs">
                                            Apodo
                                        </InputLabel>
                                        <span class="text-[11px] text-[#5A7490] font-semibold">Opcional</span>
                                    </div>
                                    <TextInput
                                        id="nickname"
                                        type="text"
                                        class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20"
                                        v-model="form.nickname"
                                        placeholder="Ej. Don Beto, Doña Mary..."
                                    />
                                    <InputError class="mt-1.5" :message="form.errors.nickname" />
                                </div>
                            </div>
                        </div>

                        <!-- SECCIÓN 2: MODALIDAD LIBRE -->
                        <div class="p-4 rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] flex items-start gap-3 text-xs text-[#3A5470]">
                            <div class="w-8 h-8 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-arrows-rotate"></i>
                            </div>
                            <div>
                                <span class="font-bold text-[#0B1F3A] block">Sin límite ni modalidad fija en ficha</span>
                                <p class="mt-0.5 leading-relaxed">
                                    En cada servicio al paso el repartidor podrá elegir libremente Fijos o Cambios según lo que pida.
                                </p>
                            </div>
                        </div>

                        <!-- SECCIÓN 3: OBSERVACIONES O NOTAS DE REPARTO -->
                        <div class="space-y-3">
                            <div class="flex items-center justify-between pb-2.5 border-b border-[#E2EEF9]">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center text-xs font-bold shrink-0 shadow-sm">
                                        <i class="fa-solid fa-note-sticky"></i>
                                    </div>
                                    <h4 class="text-xs sm:text-sm font-extrabold text-[#0B1F3A] uppercase tracking-wider">
                                        Notas de Reparto
                                    </h4>
                                </div>
                                <span class="text-[11px] font-semibold text-[#5A7490]">
                                    Opcional
                                </span>
                            </div>

                            <div>
                                <textarea
                                    id="notes"
                                    rows="3"
                                    v-model="form.notes"
                                    class="block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 placeholder-[#6B829C]"
                                    placeholder="Ej. Casa de rejas blancas, tocar portón; acostumbra pedir los lunes..."
                                ></textarea>
                                <InputError class="mt-1.5" :message="form.errors.notes" />
                            </div>
                        </div>

                        <!-- BOTONES DE ACCIÓN -->
                        <div class="flex flex-col-reverse sm:flex-row items-center justify-end gap-3 pt-4 border-t border-[#E2EEF9]">
                            <Link
                                :href="route('admin.customers.index')"
                                class="w-full sm:w-auto text-center px-5 py-2.5 text-sm font-bold text-[#0B1F3A] bg-[#F4F9FD] border border-[#BFD6EC] rounded-full hover:bg-[#E2EEF9] transition"
                            >
                                Cancelar
                            </Link>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-[#10B981] hover:bg-[#059669] rounded-full font-bold text-sm text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                            >
                                <i v-if="!form.processing" class="fa-solid fa-floppy-disk text-xs"></i>
                                <span>{{ form.processing ? 'Guardando...' : 'Guardar cliente' }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
