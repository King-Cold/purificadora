<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    Droplets,
    KeyRound,
    Minus,
    MinusCircle,
    Plus,
    RefreshCw,
    Save,
    StickyNote,
    Tag,
    User,
} from 'lucide-vue-next';

const props = defineProps({
    customer: {
        type: Object,
        required: true,
    },
});

const initialType = computed(() => {
    if (Number(props.customer.fixed_bottles_count) > 0) return 'fixed';
    if (Number(props.customer.exchange_bottles_count) > 0) return 'exchange';
    return 'none';
});

const bottleType = ref(initialType.value);

const initialCount = computed(() => {
    if (bottleType.value === 'fixed') return Number(props.customer.fixed_bottles_count) || 1;
    if (bottleType.value === 'exchange') return Number(props.customer.exchange_bottles_count) || 1;
    return 0;
});

const bottlesCount = ref(initialCount.value);

const form = useForm({
    name: props.customer.name || '',
    nickname: props.customer.nickname || '',
    phone: props.customer.phone || '',
    secondary_phone: props.customer.secondary_phone || '',
    email: props.customer.email || '',
    bottle_type: bottleType.value,
    bottles_count: bottlesCount.value,
    fixed_bottles_count: props.customer.fixed_bottles_count ?? 0,
    exchange_bottles_count: props.customer.exchange_bottles_count ?? 0,
    notes: props.customer.notes || '',
    password: '',
    password_confirmation: '',
});

const selectType = (type) => {
    bottleType.value = type;
    form.bottle_type = type;
    if (type === 'none') {
        bottlesCount.value = 0;
    } else if (bottlesCount.value === 0) {
        bottlesCount.value = 1;
    }
    syncCounts();
};

const syncCounts = () => {
    const qty = Math.max(0, parseInt(bottlesCount.value, 10) || 0);
    if (bottleType.value === 'fixed') {
        form.fixed_bottles_count = qty;
        form.exchange_bottles_count = 0;
    } else if (bottleType.value === 'exchange') {
        form.fixed_bottles_count = 0;
        form.exchange_bottles_count = qty;
    } else {
        form.fixed_bottles_count = 0;
        form.exchange_bottles_count = 0;
    }
    form.bottles_count = qty;
};

const incrementCount = () => {
    bottlesCount.value = (parseInt(bottlesCount.value, 10) || 0) + 1;
    syncCounts();
};

const decrementCount = () => {
    if (bottlesCount.value > 1) {
        bottlesCount.value = parseInt(bottlesCount.value, 10) - 1;
        syncCounts();
    }
};

const totalBottles = computed(() => {
    if (bottleType.value === 'none') return 0;
    return Math.max(0, parseInt(bottlesCount.value, 10) || 0);
});

const submit = () => {
    syncCounts();
    form.put(route('admin.customers.update', props.customer.id), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head :title="`Editar ${customer.name || customer.nickname || 'Cliente'}`" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Editar Cliente"
                icon="fa-solid fa-user-pen"
                accent="indigo"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Clientes', href: route('admin.customers.index') },
                    { label: customer.code || customer.name || customer.nickname || 'Detalle', href: route('admin.customers.show', customer.id) },
                    { label: 'Editar' },
                ]"
            >
                <template #badges>
                    <span
                        v-if="customer.code"
                        class="text-[11px] sm:text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#0B1F3A] text-white tabular-nums"
                    >
                        {{ customer.code }}
                    </span>
                    <span
                        v-if="customer.has_account"
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold bg-[#10B981] text-white"
                    >
                        Con cuenta
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold bg-[#475569] text-white"
                    >
                        Sin cuenta
                    </span>
                </template>

                <template #actions>
                    <div class="hidden md:flex items-center gap-2.5">
                        <Link
                            :href="route('admin.customers.show', customer.id)"
                            class="inline-flex items-center justify-center px-4 py-2 text-xs sm:text-sm font-bold text-[#0B1F3A] bg-white hover:bg-[#F4F9FD] border border-[#BFD6EC] rounded-full transition"
                        >
                            Cancelar
                        </Link>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2 bg-[#10B981] hover:bg-[#059669] rounded-full font-bold text-xs sm:text-sm text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            <Save v-if="!form.processing" class="w-4 h-4" />
                            <span>{{ form.processing ? 'Guardando...' : 'Guardar cambios' }}</span>
                        </button>
                    </div>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-5 sm:py-7 pb-24 md:pb-8">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 font-sans antialiased text-[#0B1F3A]">

                <!-- Error general de cambio de modalidad -->
                <div
                    v-if="form.errors.bottle_type"
                    class="mb-5 p-4 rounded-[20px] bg-white border-2 border-[#C91F47] text-[#C91F47] flex items-start gap-3 text-xs sm:text-sm shadow-sm"
                >
                    <i class="fa-solid fa-circle-xmark text-base mt-0.5 shrink-0"></i>
                    <div class="font-bold leading-relaxed">{{ form.errors.bottle_type }}</div>
                </div>

                <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    <!-- COLUMNA IZQUIERDA: Identidad, Contacto y Notas -->
                    <div class="lg:col-span-7 space-y-5">

                        <!-- 1. Identificación y Contacto -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-5 py-4 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <User class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                                        {{ customer.has_account ? 'Identificación y contacto' : 'Identificación del cliente' }}
                                    </h2>
                                </div>
                            </div>

                            <div class="p-5 space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                                    <div class="sm:col-span-7">
                                        <div class="flex items-center justify-between">
                                            <InputLabel for="name" class="font-bold text-[#0B1F3A] text-xs">
                                                Nombre
                                            </InputLabel>
                                            <span class="text-[11px] font-semibold text-[#5A7490]">Opcional</span>
                                        </div>
                                        <TextInput
                                            id="name"
                                            type="text"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20"
                                            v-model="form.name"
                                            placeholder="Ej. Juan Carlos Pérez Morales"
                                            autocomplete="name"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.name" />
                                    </div>

                                    <div class="sm:col-span-5">
                                        <div class="flex items-center justify-between">
                                            <InputLabel for="nickname" class="font-bold text-[#0B1F3A] text-xs">
                                                Apodo
                                            </InputLabel>
                                            <span class="text-[11px] font-semibold text-[#5A7490]">Opcional</span>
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

                                <div v-if="customer.has_account" class="pt-4 border-t border-[#E2EEF9] space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <InputLabel for="phone" class="font-bold text-[#0B1F3A] text-xs">
                                                Teléfono
                                            </InputLabel>
                                            <TextInput
                                                id="phone"
                                                type="tel"
                                                class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 tabular-nums"
                                                v-model="form.phone"
                                                placeholder="Ej. 9991234567"
                                                autocomplete="tel"
                                            />
                                            <InputError class="mt-1.5" :message="form.errors.phone" />
                                        </div>

                                        <div>
                                            <InputLabel for="email" class="font-bold text-[#0B1F3A] text-xs">
                                                Correo electrónico de acceso
                                            </InputLabel>
                                            <TextInput
                                                id="email"
                                                type="email"
                                                class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20"
                                                v-model="form.email"
                                                placeholder="cliente@ejemplo.com"
                                                autocomplete="email"
                                            />
                                            <InputError class="mt-1.5" :message="form.errors.email" />
                                        </div>
                                    </div>

                                    <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 text-xs font-bold text-[#0B1F3A]">
                                                <span class="w-7 h-7 rounded-lg bg-[#4F46E5] text-white flex items-center justify-center shrink-0">
                                                    <KeyRound class="w-3.5 h-3.5" />
                                                </span>
                                                <span>Cambiar contraseña de acceso</span>
                                            </div>
                                            <span class="text-[11px] font-semibold text-[#5A7490]">Opcional</span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                            <div>
                                                <InputLabel for="password" class="font-bold text-[#3A5470] text-xs">
                                                    Nueva contraseña
                                                </InputLabel>
                                                <TextInput
                                                    id="password"
                                                    type="password"
                                                    class="mt-1 block w-full text-sm rounded-xl border-[#BFD6EC] bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20"
                                                    v-model="form.password"
                                                    placeholder="Solo si desea cambiarla"
                                                    autocomplete="new-password"
                                                />
                                                <InputError class="mt-1.5" :message="form.errors.password" />
                                            </div>
                                            <div>
                                                <InputLabel for="password_confirmation" class="font-bold text-[#3A5470] text-xs">
                                                    Confirmar contraseña
                                                </InputLabel>
                                                <TextInput
                                                    id="password_confirmation"
                                                    type="password"
                                                    class="mt-1 block w-full text-sm rounded-xl border-[#BFD6EC] bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20"
                                                    v-model="form.password_confirmation"
                                                    placeholder="Repetir contraseña"
                                                    autocomplete="new-password"
                                                />
                                                <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 2. Observaciones / Notas de Reparto -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-5 py-4 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <StickyNote class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                                        Notas de reparto
                                    </h2>
                                </div>
                                <span class="text-[11px] font-semibold text-[#5A7490]">Opcional</span>
                            </div>

                            <div class="p-5">
                                <textarea
                                    id="notes"
                                    rows="3"
                                    v-model="form.notes"
                                    class="block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 text-[#0B1F3A] placeholder-[#6B829C]"
                                    placeholder="Ej. Casa de rejas blancas, tocar portón..."
                                ></textarea>
                                <InputError class="mt-1.5" :message="form.errors.notes" />
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA DERECHA: Modalidad de Botellones -->
                    <div class="lg:col-span-5 space-y-5">

                        <!-- 3. Modalidad de Botellones -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-5 py-4 border-b border-[#E2EEF9] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <Droplets class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                                        Botellones (20L)
                                    </h2>
                                </div>

                                <span
                                    v-if="customer.has_account"
                                    class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full text-xs font-bold bg-[#0B1F3A] text-white tabular-nums"
                                >
                                    Total: <span class="font-extrabold">{{ totalBottles }}</span>
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-[#4F46E5] text-white"
                                >
                                    Modalidad libre
                                </span>
                            </div>

                            <div v-if="customer.has_account" class="p-5 space-y-4">
                                <div class="grid grid-cols-1 gap-2.5">
                                    <!-- Cambios -->
                                    <button
                                        type="button"
                                        @click="selectType('exchange')"
                                        :class="[
                                            'p-3.5 rounded-2xl border text-left transition flex items-center justify-between gap-3 cursor-pointer',
                                            bottleType === 'exchange'
                                                ? 'bg-[#0B1F3A] border-[#0B1F3A] text-white shadow-sm'
                                                : 'bg-[#F4F9FD] border-[#D4E4F4] text-[#0B1F3A] hover:border-[#2B95E0]'
                                        ]"
                                    >
                                        <div class="flex items-start gap-3">
                                            <span class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                                                <RefreshCw class="w-4 h-4" />
                                            </span>
                                            <div>
                                                <div class="text-sm font-bold" :class="bottleType === 'exchange' ? 'text-white' : 'text-[#0B1F3A]'">Cambios</div>
                                                <p class="text-xs mt-0.5" :class="bottleType === 'exchange' ? 'text-white/75' : 'text-[#5A7490]'">Intercambia vacíos por llenos en cada entrega.</p>
                                            </div>
                                        </div>
                                        <span class="text-[10px] uppercase font-bold tracking-wider px-2.5 py-0.5 rounded-full bg-[#2B95E0] text-white shrink-0">
                                            Común
                                        </span>
                                    </button>

                                    <!-- Fijos -->
                                    <button
                                        type="button"
                                        @click="selectType('fixed')"
                                        :class="[
                                            'p-3.5 rounded-2xl border text-left transition flex items-center justify-between gap-3 cursor-pointer',
                                            bottleType === 'fixed'
                                                ? 'bg-[#0B1F3A] border-[#0B1F3A] text-white shadow-sm'
                                                : 'bg-[#F4F9FD] border-[#D4E4F4] text-[#0B1F3A] hover:border-[#4F46E5]'
                                        ]"
                                    >
                                        <div class="flex items-start gap-3">
                                            <span class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0">
                                                <Tag class="w-4 h-4" />
                                            </span>
                                            <div>
                                                <div class="text-sm font-bold" :class="bottleType === 'fixed' ? 'text-white' : 'text-[#0B1F3A]'">Fijos</div>
                                                <p class="text-xs mt-0.5" :class="bottleType === 'fixed' ? 'text-white/75' : 'text-[#5A7490]'">Conserva sus propios garrafones rotulados.</p>
                                            </div>
                                        </div>
                                        <span class="text-[10px] uppercase font-bold tracking-wider px-2.5 py-0.5 rounded-full bg-[#4F46E5] text-white shrink-0">
                                            Rotulados
                                        </span>
                                    </button>

                                    <!-- Sin botellones -->
                                    <button
                                        type="button"
                                        @click="selectType('none')"
                                        :class="[
                                            'p-3.5 rounded-2xl border text-left transition flex items-center gap-3 cursor-pointer',
                                            bottleType === 'none'
                                                ? 'bg-[#0B1F3A] border-[#0B1F3A] text-white shadow-sm'
                                                : 'bg-[#F4F9FD] border-[#D4E4F4] text-[#0B1F3A] hover:border-[#5A7490]'
                                        ]"
                                    >
                                        <span class="w-9 h-9 rounded-xl bg-[#475569] text-white flex items-center justify-center shrink-0">
                                            <MinusCircle class="w-4 h-4" />
                                        </span>
                                        <div>
                                            <div class="text-sm font-bold" :class="bottleType === 'none' ? 'text-white' : 'text-[#0B1F3A]'">Sin botellones</div>
                                            <p class="text-xs mt-0.5" :class="bottleType === 'none' ? 'text-white/75' : 'text-[#5A7490]'">Sin garrafones asignados en ficha.</p>
                                        </div>
                                    </button>
                                </div>

                                <!-- Cantidad de botellones -->
                                <div
                                    v-if="bottleType !== 'none'"
                                    class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-4 flex items-center justify-between gap-4"
                                >
                                    <div>
                                        <InputLabel for="bottles_count" class="font-bold text-[#0B1F3A] text-xs">
                                            Cantidad asignada
                                        </InputLabel>
                                        <p class="text-[11px] font-semibold text-[#5A7490] mt-0.5">
                                            Botellones {{ bottleType === 'fixed' ? 'fijos rotulados' : 'de cambio' }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="decrementCount"
                                            :disabled="bottlesCount <= 1"
                                            class="w-10 h-10 rounded-full bg-[#0B1F3A] text-white flex items-center justify-center hover:bg-[#16365E] disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer transition"
                                            title="Disminuir"
                                            aria-label="Disminuir cantidad"
                                        >
                                            <Minus class="w-4 h-4" />
                                        </button>

                                        <TextInput
                                            id="bottles_count"
                                            type="number"
                                            min="1"
                                            step="1"
                                            class="no-spinners w-16 h-10 text-center font-extrabold tabular-nums text-base rounded-xl border-[#BFD6EC] bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20"
                                            v-model.number="bottlesCount"
                                            @input="syncCounts"
                                            required
                                            aria-label="Cantidad de botellones"
                                        />

                                        <button
                                            type="button"
                                            @click="incrementCount"
                                            class="w-10 h-10 rounded-full bg-[#4F46E5] text-white flex items-center justify-center hover:bg-[#4338CA] cursor-pointer transition"
                                            title="Aumentar"
                                            aria-label="Aumentar cantidad"
                                        >
                                            <Plus class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>

                                <InputError class="mt-1" :message="form.errors.bottles_count || form.errors.fixed_bottles_count || form.errors.exchange_bottles_count" />
                            </div>

                            <div v-else class="p-5">
                                <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] px-4 py-3.5 flex items-start gap-2.5 text-xs sm:text-sm text-[#3A5470] font-medium leading-relaxed">
                                    <Droplets class="w-4 h-4 text-[#2B95E0] shrink-0 mt-0.5" />
                                    <span>Sin límite previo de envases; acepta Fijos o Cambio en cada pedido al paso.</span>
                                </div>
                            </div>
                        </section>

                    </div>

                    <!-- Barra flotante en celular -->
                    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#D4E4F4] px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(11,31,58,0.1)]">
                        <div class="mx-auto max-w-md flex items-center gap-2.5">
                            <Link
                                :href="route('admin.customers.show', customer.id)"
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
                                <span>{{ form.processing ? 'Guardando...' : 'Guardar cambios' }}</span>
                            </button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.no-spinners::-webkit-outer-spin-button,
.no-spinners::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.no-spinners[type='number'] {
    -moz-appearance: textfield;
}
</style>
