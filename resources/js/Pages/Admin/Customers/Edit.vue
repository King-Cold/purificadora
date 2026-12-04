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
                accent="green"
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
                        class="text-[11px] sm:text-xs font-bold px-2.5 py-0.5 rounded-lg bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4] tabular-nums"
                    >
                        {{ customer.code }}
                    </span>
                    <span
                        v-if="customer.has_account"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold bg-[#DCF6F6] text-[#077B79] border border-[#99E6E5]"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-[#089D9B]"></span>
                        Con cuenta
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold bg-[#F4F3F8] text-[#6E6A80] border border-[#E6E4F0]"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-[#9A96AB]"></span>
                        Sin cuenta
                    </span>
                </template>

                <template #actions>
                    <div class="hidden md:flex items-center gap-2.5">
                        <Link
                            :href="route('admin.customers.show', customer.id)"
                            class="inline-flex items-center justify-center px-4 py-2 text-xs sm:text-sm font-semibold text-[#5E5A70] hover:text-[#1E1545] bg-white hover:bg-[#F6F6FA] border border-[#E6E4F0] rounded-xl transition"
                        >
                            Cancelar
                        </Link>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#4BAF58] hover:bg-[#3D9B4A] rounded-xl font-bold text-xs sm:text-sm text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#4BAF58]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            <Save v-if="!form.processing" class="w-4 h-4" />
                            <span>{{ form.processing ? 'Guardando...' : 'Guardar cambios' }}</span>
                        </button>
                    </div>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-5 sm:py-6 pb-24 md:pb-8">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8">

                <!-- Error general de cambio de modalidad -->
                <div
                    v-if="form.errors.bottle_type"
                    class="mb-5 p-4 rounded-2xl bg-[#FDECF2] border border-[#F9C4D6] text-[#C93266] flex items-start gap-3 text-xs sm:text-sm"
                >
                    <i class="fa-solid fa-circle-xmark text-base mt-0.5 shrink-0"></i>
                    <div class="font-semibold leading-relaxed">{{ form.errors.bottle_type }}</div>
                </div>

                <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    <!-- COLUMNA IZQUIERDA: Identidad, Contacto y Notas -->
                    <div class="lg:col-span-7 space-y-5">

                        <!-- 1. Identificación y Contacto -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                        <User class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        {{ customer.has_account ? 'Identificación y contacto' : 'Identificación del cliente' }}
                                    </h2>
                                </div>
                            </div>

                            <div class="p-5 space-y-4">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                                    <div class="sm:col-span-7">
                                        <div class="flex items-center justify-between">
                                            <InputLabel for="name" class="font-bold text-[#1E1545] text-xs">
                                                Nombre
                                            </InputLabel>
                                            <span class="text-[11px] font-medium text-[#8E8A9E]">Opcional</span>
                                        </div>
                                        <TextInput
                                            id="name"
                                            type="text"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E6E4F0] bg-[#F8F7FC] focus:bg-white text-[#1E1545] focus:border-[#598FEF] focus:ring-[#598FEF]/20"
                                            v-model="form.name"
                                            placeholder="Ej. Juan Carlos Pérez Morales"
                                            autocomplete="name"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.name" />
                                    </div>

                                    <div class="sm:col-span-5">
                                        <div class="flex items-center justify-between">
                                            <InputLabel for="nickname" class="font-bold text-[#1E1545] text-xs">
                                                Apodo
                                            </InputLabel>
                                            <span class="text-[11px] font-medium text-[#8E8A9E]">Opcional</span>
                                        </div>
                                        <TextInput
                                            id="nickname"
                                            type="text"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E6E4F0] bg-[#F8F7FC] focus:bg-white text-[#1E1545] focus:border-[#598FEF] focus:ring-[#598FEF]/20"
                                            v-model="form.nickname"
                                            placeholder="Ej. Don Beto, Doña Mary..."
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.nickname" />
                                    </div>
                                </div>

                                <div v-if="customer.has_account" class="pt-4 border-t border-[#F0EEF7] space-y-4">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <div>
                                            <InputLabel for="phone" class="font-bold text-[#1E1545] text-xs">
                                                Teléfono
                                            </InputLabel>
                                            <TextInput
                                                id="phone"
                                                type="tel"
                                                class="mt-1.5 block w-full text-sm rounded-xl border-[#E6E4F0] bg-[#F8F7FC] focus:bg-white text-[#1E1545] focus:border-[#598FEF] focus:ring-[#598FEF]/20 tabular-nums"
                                                v-model="form.phone"
                                                placeholder="Ej. 9991234567"
                                                autocomplete="tel"
                                            />
                                            <InputError class="mt-1.5" :message="form.errors.phone" />
                                        </div>

                                        <div>
                                            <InputLabel for="email" class="font-bold text-[#1E1545] text-xs">
                                                Correo electrónico de acceso
                                            </InputLabel>
                                            <TextInput
                                                id="email"
                                                type="email"
                                                class="mt-1.5 block w-full text-sm rounded-xl border-[#E6E4F0] bg-[#F8F7FC] focus:bg-white text-[#1E1545] focus:border-[#598FEF] focus:ring-[#598FEF]/20"
                                                v-model="form.email"
                                                placeholder="cliente@ejemplo.com"
                                                autocomplete="email"
                                            />
                                            <InputError class="mt-1.5" :message="form.errors.email" />
                                        </div>
                                    </div>

                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-4 space-y-3">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 text-xs font-bold text-[#1E1545]">
                                                <span class="w-6 h-6 rounded-lg bg-[#ECECFB] text-[#5F5DC4] flex items-center justify-center shrink-0">
                                                    <KeyRound class="w-3.5 h-3.5" />
                                                </span>
                                                <span>Cambiar contraseña de acceso</span>
                                            </div>
                                            <span class="text-[11px] font-medium text-[#7A758E]">Opcional · Dejar vacío para conservar actual</span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                            <div>
                                                <InputLabel for="password" class="font-semibold text-[#5E5A70] text-xs">
                                                    Nueva contraseña
                                                </InputLabel>
                                                <TextInput
                                                    id="password"
                                                    type="password"
                                                    class="mt-1 block w-full text-sm rounded-xl border-[#E6E4F0] bg-white text-[#1E1545] focus:border-[#5F5DC4] focus:ring-[#5F5DC4]/20"
                                                    v-model="form.password"
                                                    placeholder="Solo si desea cambiarla"
                                                    autocomplete="new-password"
                                                />
                                                <InputError class="mt-1.5" :message="form.errors.password" />
                                            </div>
                                            <div>
                                                <InputLabel for="password_confirmation" class="font-semibold text-[#5E5A70] text-xs">
                                                    Confirmar contraseña
                                                </InputLabel>
                                                <TextInput
                                                    id="password_confirmation"
                                                    type="password"
                                                    class="mt-1 block w-full text-sm rounded-xl border-[#E6E4F0] bg-white text-[#1E1545] focus:border-[#5F5DC4] focus:ring-[#5F5DC4]/20"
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
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#FDECF2] text-[#F45288] flex items-center justify-center shrink-0">
                                        <StickyNote class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        Notas de reparto
                                    </h2>
                                </div>
                                <span class="px-2 py-0.5 rounded-md bg-[#F4F3F8] text-[11px] font-semibold text-[#7A758E]">Opcional</span>
                            </div>

                            <div class="p-5">
                                <textarea
                                    id="notes"
                                    rows="3"
                                    v-model="form.notes"
                                    class="block w-full text-sm rounded-xl border-[#E6E4F0] bg-[#F8F7FC] focus:bg-white focus:border-[#F45288] focus:ring-[#F45288]/20 text-[#1E1545] placeholder-[#8E8A9E]"
                                    placeholder="Ej. Casa de rejas blancas, tocar portón..."
                                ></textarea>
                                <InputError class="mt-1.5" :message="form.errors.notes" />
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA DERECHA: Modalidad de Botellones -->
                    <div class="lg:col-span-5 space-y-5">

                        <!-- 3. Modalidad de Botellones -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#FFEED1] text-[#E88300] flex items-center justify-center shrink-0">
                                        <Droplets class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        Botellones (20L)
                                    </h2>
                                </div>

                                <span
                                    v-if="customer.has_account"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FFEED1] text-[#9A5508] border border-[#F3DFC2] tabular-nums"
                                >
                                    Total: <span class="font-extrabold">{{ totalBottles }}</span>
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4]"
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
                                            'p-3.5 rounded-xl border text-left transition flex items-center justify-between gap-3 cursor-pointer',
                                            bottleType === 'exchange'
                                                ? 'bg-[#F3FBFB] border-[#089D9B] ring-2 ring-[#089D9B]/15'
                                                : 'bg-[#FCFBFD] border-[#E6E4F0] hover:bg-white hover:border-[#C5E9E8]'
                                        ]"
                                    >
                                        <div class="flex items-start gap-3">
                                            <span
                                                class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                                                :class="bottleType === 'exchange' ? 'bg-[#089D9B] text-white' : 'bg-[#F4F3F8] text-[#7A758E]'"
                                            >
                                                <RefreshCw class="w-4 h-4" />
                                            </span>
                                            <div>
                                                <div class="text-sm font-bold text-[#1E1545]">Cambios</div>
                                                <p class="text-xs text-[#6E6A80] mt-0.5">Intercambia garrafones vacíos por llenos en cada entrega.</p>
                                            </div>
                                        </div>
                                        <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-full bg-[#DCF6F6] text-[#077B79] border border-[#99E6E5] shrink-0">
                                            Común
                                        </span>
                                    </button>

                                    <!-- Fijos -->
                                    <button
                                        type="button"
                                        @click="selectType('fixed')"
                                        :class="[
                                            'p-3.5 rounded-xl border text-left transition flex items-center justify-between gap-3 cursor-pointer',
                                            bottleType === 'fixed'
                                                ? 'bg-[#F6F6FD] border-[#5F5DC4] ring-2 ring-[#5F5DC4]/15'
                                                : 'bg-[#FCFBFD] border-[#E6E4F0] hover:bg-white hover:border-[#DCD9F4]'
                                        ]"
                                    >
                                        <div class="flex items-start gap-3">
                                            <span
                                                class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                                                :class="bottleType === 'fixed' ? 'bg-[#5F5DC4] text-white' : 'bg-[#F4F3F8] text-[#7A758E]'"
                                            >
                                                <Tag class="w-4 h-4" />
                                            </span>
                                            <div>
                                                <div class="text-sm font-bold text-[#1E1545]">Fijos</div>
                                                <p class="text-xs text-[#6E6A80] mt-0.5">El cliente conserva sus propios garrafones rotulados.</p>
                                            </div>
                                        </div>
                                        <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-full bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4] shrink-0">
                                            Rotulados
                                        </span>
                                    </button>

                                    <!-- Sin botellones -->
                                    <button
                                        type="button"
                                        @click="selectType('none')"
                                        :class="[
                                            'p-3.5 rounded-xl border text-left transition flex items-center gap-3 cursor-pointer',
                                            bottleType === 'none'
                                                ? 'bg-[#F4F3F8] border-[#8E8A9E] ring-2 ring-[#8E8A9E]/15'
                                                : 'bg-[#FCFBFD] border-[#E6E4F0] hover:bg-white'
                                        ]"
                                    >
                                        <span
                                            class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                                            :class="bottleType === 'none' ? 'bg-[#5E5A70] text-white' : 'bg-[#F4F3F8] text-[#7A758E]'"
                                        >
                                            <MinusCircle class="w-4 h-4" />
                                        </span>
                                        <div>
                                            <div class="text-sm font-bold text-[#1E1545]">Sin botellones</div>
                                            <p class="text-xs text-[#6E6A80] mt-0.5">Sin garrafones asignados en ficha.</p>
                                        </div>
                                    </button>
                                </div>

                                <!-- Cantidad de botellones -->
                                <div
                                    v-if="bottleType !== 'none'"
                                    class="rounded-xl bg-[#FFFDF7] border border-[#F3DFC2] p-4 flex items-center justify-between gap-4"
                                >
                                    <div>
                                        <InputLabel for="bottles_count" class="font-bold text-[#1E1545] text-xs">
                                            Cantidad asignada
                                        </InputLabel>
                                        <p class="text-[11px] font-medium text-[#9A5508] mt-0.5">
                                            Botellones {{ bottleType === 'fixed' ? 'fijos rotulados' : 'de cambio' }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="decrementCount"
                                            :disabled="bottlesCount <= 1"
                                            class="w-10 h-10 rounded-xl bg-white border border-[#E6E4F0] text-[#1E1545] flex items-center justify-center hover:bg-[#ECECFB] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition"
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
                                            class="no-spinners w-16 h-10 text-center font-extrabold tabular-nums text-base rounded-xl border-[#E6E4F0] bg-white focus:border-[#FA9B13] focus:ring-[#FA9B13]/20"
                                            v-model.number="bottlesCount"
                                            @input="syncCounts"
                                            required
                                            aria-label="Cantidad de botellones"
                                        />

                                        <button
                                            type="button"
                                            @click="incrementCount"
                                            class="w-10 h-10 rounded-xl bg-white border border-[#E6E4F0] text-[#1E1545] flex items-center justify-center hover:bg-[#ECECFB] cursor-pointer transition"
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
                                <div class="rounded-xl bg-[#F4F8FF] border border-[#D5E3FC] px-4 py-3.5 flex items-start gap-2.5 text-xs sm:text-sm text-[#3B6EC9] font-medium leading-relaxed">
                                    <Droplets class="w-4 h-4 text-[#598FEF] shrink-0 mt-0.5" />
                                    <span>Sin límite previo de envases; acepta Fijos o Cambio en cada pedido al paso.</span>
                                </div>
                            </div>
                        </section>

                    </div>

                    <!-- Barra flotante en celular -->
                    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E6E4F0] px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(30,21,69,0.08)]">
                        <div class="mx-auto max-w-md flex items-center gap-2.5">
                            <Link
                                :href="route('admin.customers.show', customer.id)"
                                class="flex-1 text-center px-4 py-2.5 text-sm font-semibold text-[#5E5A70] hover:text-[#1E1545] bg-[#F4F3F8] hover:bg-[#EAE8F2] border border-[#E6E4F0] rounded-xl transition"
                            >
                                Cancelar
                            </Link>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="flex-[1.5] inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-[#4BAF58] hover:bg-[#3D9B4A] rounded-xl font-bold text-sm text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#4BAF58]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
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
