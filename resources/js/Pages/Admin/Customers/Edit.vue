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
                        class="text-[11px] sm:text-xs font-mono font-semibold px-2 py-0.5 rounded-lg bg-[#F5F4F8] text-[#211B35] border border-[#E7E4ED]"
                    >
                        {{ customer.code }}
                    </span>
                    <span
                        v-if="customer.has_account"
                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-[#EAF4FB] text-[#0071BA] border border-[#C8E3F6]"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0071BA]"></span>
                        Con cuenta
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-[#F5F4F8] text-[#777386] border border-[#E7E4ED]"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-[#A6A3B2]"></span>
                        Sin cuenta
                    </span>
                </template>

                <template #actions>
                    <div class="hidden md:flex items-center gap-2.5">
                        <Link
                            :href="route('admin.customers.show', customer.id)"
                            class="inline-flex items-center justify-center px-4 py-2 text-xs sm:text-sm font-medium text-[#777386] hover:text-[#211B35] bg-[#F5F4F8] hover:bg-[#EEEAF7] border border-[#E7E4ED] rounded-xl transition"
                        >
                            Cancelar
                        </Link>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#26845B] hover:bg-[#1F6D4B] rounded-xl font-semibold text-xs sm:text-sm text-white focus:outline-none focus:ring-2 focus:ring-[#26845B]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            <Save v-if="!form.processing" class="w-4 h-4" />
                            <span>{{ form.processing ? 'Guardando...' : 'Guardar cambios' }}</span>
                        </button>
                    </div>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-6 sm:py-8 pb-24 md:pb-8">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8">

                <!-- Error general de cambio de modalidad -->
                <div
                    v-if="form.errors.bottle_type"
                    class="mb-6 p-4 rounded-2xl bg-[#FDECF3] border border-[#F6C8DB] text-[#B91C3C] flex items-start gap-3 text-xs sm:text-sm"
                >
                    <i class="fa-solid fa-circle-xmark text-base mt-0.5 shrink-0"></i>
                    <div class="font-medium leading-relaxed">{{ form.errors.bottle_type }}</div>
                </div>

                <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    <!-- COLUMNA IZQUIERDA: Identidad, Contacto y Notas -->
                    <div class="lg:col-span-7 space-y-6">

                        <!-- 1. Identificación y Contacto (Azul pálido) -->
                        <section class="bg-white rounded-2xl border border-[#C8E3F6] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#E6F2FC] via-[#EFF6FD] to-[#F7FBFF] px-5 sm:px-6 py-3 border-b border-[#D2E6F7] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 text-[#0F4C81]">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#C8E3F6] flex items-center justify-center shrink-0">
                                        <User class="w-3.5 h-3.5 text-[#0071BA]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">
                                        {{ customer.has_account ? 'Identificación y contacto' : 'Identificación del cliente' }}
                                    </h2>
                                </div>
                            </div>

                            <div class="p-5 sm:p-6 space-y-5">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-5">
                                    <div class="sm:col-span-7">
                                        <div class="flex items-center justify-between">
                                            <InputLabel for="name" class="font-semibold text-[#211B35] text-xs">
                                                Nombre
                                            </InputLabel>
                                            <span class="text-[11px] text-[#777386]">Opcional</span>
                                        </div>
                                        <TextInput
                                            id="name"
                                            type="text"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model="form.name"
                                            placeholder="Ej. Juan Carlos Pérez Morales"
                                            autocomplete="name"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.name" />
                                    </div>

                                    <div class="sm:col-span-5">
                                        <div class="flex items-center justify-between">
                                            <InputLabel for="nickname" class="font-semibold text-[#211B35] text-xs">
                                                Apodo
                                            </InputLabel>
                                            <span class="text-[11px] text-[#777386]">Opcional</span>
                                        </div>
                                        <TextInput
                                            id="nickname"
                                            type="text"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model="form.nickname"
                                            placeholder="Ej. Don Beto, Doña Mary..."
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.nickname" />
                                    </div>
                                </div>

                                <div v-if="customer.has_account" class="pt-5 border-t border-[#F1EFF6] grid grid-cols-1 sm:grid-cols-2 gap-5">
                                    <div>
                                        <InputLabel for="phone" class="font-semibold text-[#211B35] text-xs">
                                            Teléfono
                                        </InputLabel>
                                        <TextInput
                                            id="phone"
                                            type="tel"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model="form.phone"
                                            placeholder="Ej. 9991234567"
                                            autocomplete="tel"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.phone" />
                                    </div>

                                    <div>
                                        <InputLabel for="email" class="font-semibold text-[#211B35] text-xs">
                                            Correo electrónico de acceso
                                        </InputLabel>
                                        <TextInput
                                            id="email"
                                            type="email"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model="form.email"
                                            placeholder="cliente@ejemplo.com"
                                            autocomplete="email"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.email" />
                                    </div>

                                    <div class="sm:col-span-2 pt-3 border-t border-[#F1EFF6]">
                                        <div class="flex items-center justify-between mb-3">
                                            <div class="flex items-center gap-2 text-xs font-semibold text-[#211B35]">
                                                <KeyRound class="w-3.5 h-3.5 text-[#0071BA]" />
                                                <span>Cambiar contraseña de acceso</span>
                                            </div>
                                            <span class="text-[11px] text-[#777386]">Opcional · Dejar vacío para conservar actual</span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div>
                                                <InputLabel for="password" class="font-medium text-[#777386] text-xs">
                                                    Nueva contraseña
                                                </InputLabel>
                                                <TextInput
                                                    id="password"
                                                    type="password"
                                                    class="mt-1 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                                    v-model="form.password"
                                                    placeholder="Solo si desea cambiarla"
                                                    autocomplete="new-password"
                                                />
                                                <InputError class="mt-1.5" :message="form.errors.password" />
                                            </div>
                                            <div>
                                                <InputLabel for="password_confirmation" class="font-medium text-[#777386] text-xs">
                                                    Confirmar contraseña
                                                </InputLabel>
                                                <TextInput
                                                    id="password_confirmation"
                                                    type="password"
                                                    class="mt-1 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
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

                        <!-- 2. Observaciones / Notas de Reparto (Rosa pálido) -->
                        <section class="bg-white rounded-2xl border border-[#F5CEDD] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#FDE9F1] via-[#FEF1F6] to-[#FFF8FB] px-5 sm:px-6 py-3 border-b border-[#F6D3E1] flex items-center justify-between gap-2 text-[#8F1D47]">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#F3C5D7] flex items-center justify-center shrink-0">
                                        <StickyNote class="w-3.5 h-3.5 text-[#C8235D]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Notas de reparto</h2>
                                </div>
                                <span class="text-[11px] font-medium text-[#A3486B]">Opcional</span>
                            </div>

                            <div class="p-5 sm:p-6">
                                <textarea
                                    id="notes"
                                    rows="3"
                                    v-model="form.notes"
                                    class="block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA] text-[#211B35] placeholder-[#9B96AA]"
                                    placeholder="Ej. Casa de rejas blancas, tocar portón..."
                                ></textarea>
                                <InputError class="mt-1.5" :message="form.errors.notes" />
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA DERECHA: Modalidad de Botellones + Acciones -->
                    <div class="lg:col-span-5 space-y-6">

                        <!-- 3. Modalidad de Botellones (Naranja pálido) -->
                        <section class="bg-white rounded-2xl border border-[#F5D9BA] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#FFF0DF] via-[#FFF6EB] to-[#FFFAF4] px-5 sm:px-6 py-3 border-b border-[#F6DEC3] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 text-[#8A460D]">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#F3D1AD] flex items-center justify-center shrink-0">
                                        <Droplets class="w-3.5 h-3.5 text-[#C25E0A]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Botellones (20L)</h2>
                                </div>

                                <span
                                    v-if="customer.has_account"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white text-[#8A460D] border border-[#F3D1AD]"
                                >
                                    Total: <span class="font-mono font-bold">{{ totalBottles }}</span>
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white text-[#8A460D] border border-[#F3D1AD]"
                                >
                                    Modalidad libre
                                </span>
                            </div>

                            <div v-if="customer.has_account" class="p-5 sm:p-6 space-y-5">
                                <div class="grid grid-cols-1 gap-2.5">
                                    <!-- Cambios -->
                                    <button
                                        type="button"
                                        @click="selectType('exchange')"
                                        :class="[
                                            'p-3.5 rounded-xl border text-left transition flex items-center justify-between gap-3 cursor-pointer',
                                            bottleType === 'exchange'
                                                ? 'bg-[#EAF4FB]/70 border-[#0071BA] ring-2 ring-[#0071BA]/15'
                                                : 'bg-white border-[#E7E4ED] hover:bg-[#F5F4F8]/60'
                                        ]"
                                    >
                                        <div class="flex items-start gap-3">
                                            <RefreshCw class="w-4 h-4 mt-0.5 shrink-0" :class="bottleType === 'exchange' ? 'text-[#0071BA]' : 'text-[#777386]'" />
                                            <div>
                                                <div class="text-sm font-semibold text-[#211B35]">Cambios</div>
                                                <p class="text-xs text-[#777386] mt-0.5">Intercambia garrafones vacíos por llenos en cada entrega.</p>
                                            </div>
                                        </div>
                                        <span class="text-[10px] uppercase font-semibold tracking-wider px-2 py-0.5 rounded-full bg-[#EAF4FB] text-[#0071BA] shrink-0">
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
                                                ? 'bg-[#EAF4FB]/70 border-[#0071BA] ring-2 ring-[#0071BA]/15'
                                                : 'bg-white border-[#E7E4ED] hover:bg-[#F5F4F8]/60'
                                        ]"
                                    >
                                        <div class="flex items-start gap-3">
                                            <Tag class="w-4 h-4 mt-0.5 shrink-0" :class="bottleType === 'fixed' ? 'text-[#0071BA]' : 'text-[#777386]'" />
                                            <div>
                                                <div class="text-sm font-semibold text-[#211B35]">Fijos</div>
                                                <p class="text-xs text-[#777386] mt-0.5">El cliente conserva sus propios garrafones rotulados.</p>
                                            </div>
                                        </div>
                                        <span class="text-[10px] uppercase font-semibold tracking-wider px-2 py-0.5 rounded-full bg-[#EEEAF7] text-[#1E1545] shrink-0">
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
                                                ? 'bg-[#F5F4F8] border-[#777386] ring-2 ring-[#777386]/15'
                                                : 'bg-white border-[#E7E4ED] hover:bg-[#F5F4F8]/60'
                                        ]"
                                    >
                                        <MinusCircle class="w-4 h-4 shrink-0 text-[#777386]" />
                                        <div>
                                            <div class="text-sm font-semibold text-[#211B35]">Sin botellones</div>
                                            <p class="text-xs text-[#777386] mt-0.5">Sin garrafones asignados en ficha.</p>
                                        </div>
                                    </button>
                                </div>

                                <!-- Cantidad de botellones -->
                                <div v-if="bottleType !== 'none'" class="pt-4 border-t border-[#F1EFF6] flex items-center justify-between gap-4">
                                    <div>
                                        <InputLabel for="bottles_count" class="font-semibold text-[#211B35] text-xs">
                                            Cantidad asignada
                                        </InputLabel>
                                        <p class="text-[11px] text-[#777386] mt-0.5">
                                            Botellones {{ bottleType === 'fixed' ? 'fijos rotulados' : 'de cambio' }}
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            @click="decrementCount"
                                            :disabled="bottlesCount <= 1"
                                            class="w-10 h-10 rounded-xl bg-[#F5F4F8] border border-[#E7E4ED] text-[#211B35] flex items-center justify-center hover:bg-[#EEEAF7] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition"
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
                                            class="w-16 text-center font-mono font-bold text-base rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model.number="bottlesCount"
                                            @input="syncCounts"
                                            required
                                            aria-label="Cantidad de botellones"
                                        />

                                        <button
                                            type="button"
                                            @click="incrementCount"
                                            class="w-10 h-10 rounded-xl bg-[#F5F4F8] border border-[#E7E4ED] text-[#211B35] flex items-center justify-center hover:bg-[#EEEAF7] cursor-pointer transition"
                                            title="Aumentar"
                                            aria-label="Aumentar cantidad"
                                        >
                                            <Plus class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>

                                <InputError class="mt-1" :message="form.errors.bottles_count || form.errors.fixed_bottles_count || form.errors.exchange_bottles_count" />
                            </div>

                            <div v-else class="p-5 sm:p-6 text-sm text-[#777386]">
                                Sin límite previo de envases; acepta Fijos o Cambio en cada pedido al paso.
                            </div>
                        </section>

                    </div>

                    <!-- Barra flotante en celular -->
                    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E7E4ED] px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(30,21,69,0.08)]">
                        <div class="mx-auto max-w-md flex items-center gap-2.5">
                            <Link
                                :href="route('admin.customers.show', customer.id)"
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
                                <span>{{ form.processing ? 'Guardando...' : 'Guardar cambios' }}</span>
                            </button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
