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
    Lock,
    RefreshCw,
    Save,
    Tag,
    User,
} from 'lucide-vue-next';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
    isSelf: {
        type: Boolean,
        default: false,
    },
});

const initialBottleType = Number(props.user.customer?.fixed_bottles_count || 0) > 0 ? 'fixed' : 'exchange';
const selectedBottleType = ref(initialBottleType);
const selectedBottleQty = ref(
    initialBottleType === 'fixed'
        ? Number(props.user.customer?.fixed_bottles_count || 0)
        : Number(props.user.customer?.exchange_bottles_count || 0)
);

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    password: '',
    password_confirmation: '',
    bottle_type: selectedBottleType.value,
    bottles_count: selectedBottleQty.value,
    fixed_bottles_count: props.user.customer?.fixed_bottles_count ?? 0,
    exchange_bottles_count: props.user.customer?.exchange_bottles_count ?? 0,
});

const syncBottleFields = () => {
    const qty = Math.min(500, Math.max(0, parseInt(selectedBottleQty.value, 10) || 0));
    selectedBottleQty.value = qty;
    form.bottle_type = selectedBottleType.value;
    form.bottles_count = qty;
    if (selectedBottleType.value === 'fixed') {
        form.fixed_bottles_count = qty;
        form.exchange_bottles_count = 0;
    } else {
        form.fixed_bottles_count = 0;
        form.exchange_bottles_count = qty;
    }
};

const totalBottles = computed(() => {
    return Math.max(0, parseInt(selectedBottleQty.value, 10) || 0);
});

const getRoleBadgeClass = (role) => {
    switch (role) {
        case 'Super Admin':
            return 'bg-[#EEEAF7] text-[#1E1545] border-[#D8CEEE]';
        case 'Administrador':
            return 'bg-[#EAF4FB] text-[#0071BA] border-[#C8E3F6]';
        case 'Repartidor':
            return 'bg-[#FEF6E7] text-[#B87A14] border-[#F5DFB5]';
        case 'Operador Planta':
            return 'bg-[#E8F5EE] text-[#26845B] border-[#BBE4CE]';
        case 'Cliente':
            return 'bg-[#EAF4FB] text-[#0071BA] border-[#C8E3F6]';
        default:
            return 'bg-[#F5F4F8] text-[#777386] border-[#E7E4ED]';
    }
};

const submit = () => {
    form.put(route('admin.users.update', props.user.id), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head :title="`Editar · ${user.name}`" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                :title="`Editar: ${user.name}`"
                icon="fa-solid fa-user-pen"
                accent="purple"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Usuarios', href: route('admin.users.index') },
                    { label: user.name, href: route('admin.users.show', user.id) },
                    { label: 'Editar' },
                ]"
            >
                <template #badges>
                    <span
                        class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold border"
                        :class="getRoleBadgeClass(user.role)"
                    >
                        {{ user.role }}
                    </span>
                </template>

                <template #actions>
                    <div class="hidden md:flex items-center gap-2.5">
                        <Link
                            :href="route('admin.users.show', user.id)"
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
                <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    <!-- COLUMNA IZQUIERDA -->
                    <div :class="user.has_customer ? 'lg:col-span-7 space-y-6' : 'lg:col-span-6'">

                        <!-- 1. Datos de Acceso (Azul pálido) -->
                        <section class="bg-white rounded-2xl border border-[#C8E3F6] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#E6F2FC] via-[#EFF6FD] to-[#F7FBFF] px-5 sm:px-6 py-3 border-b border-[#D2E6F7] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 text-[#0F4C81]">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#C8E3F6] flex items-center justify-center shrink-0">
                                        <User class="w-3.5 h-3.5 text-[#0071BA]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Datos de acceso</h2>
                                </div>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                    :class="getRoleBadgeClass(user.role)"
                                >
                                    {{ user.role }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div>
                                    <InputLabel for="name" class="font-semibold text-[#211B35] text-xs">
                                        {{ user.is_position_fixed ? 'Puesto de trabajo' : 'Nombre completo' }}
                                    </InputLabel>

                                    <div v-if="user.is_position_fixed" class="mt-1.5">
                                        <input
                                            type="text"
                                            :value="user.name"
                                            disabled
                                            class="block w-full text-sm rounded-xl border-[#E7E4ED] bg-[#F5F4F8] text-[#777386] font-semibold cursor-not-allowed py-2 px-3"
                                        />
                                        <p class="text-[11px] text-[#777386] mt-1.5 flex items-center gap-1">
                                            <Lock class="w-3 h-3" />
                                            <span>Nombre fijo según puesto operativo.</span>
                                        </p>
                                    </div>

                                    <div v-else>
                                        <TextInput
                                            id="name"
                                            type="text"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model="form.name"
                                            required
                                            autofocus
                                            placeholder="Nombre del usuario"
                                            autocomplete="name"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.name" />
                                    </div>
                                </div>

                                <div>
                                    <InputLabel for="email" class="font-semibold text-[#211B35] text-xs">
                                        Correo de inicio de sesión <span class="text-[#D9266F]">*</span>
                                    </InputLabel>
                                    <TextInput
                                        id="email"
                                        type="email"
                                        class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                        v-model="form.email"
                                        required
                                        placeholder="usuario@puritronic.com"
                                        autocomplete="username"
                                    />
                                    <InputError class="mt-1.5" :message="form.errors.email" />
                                </div>
                            </div>
                        </section>

                        <!-- 2. Cambiar Contraseña (cuando hay cliente, queda en columna izquierda) -->
                        <section v-if="user.has_customer" class="bg-white rounded-2xl border border-[#F5CEDD] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#FDE9F1] via-[#FEF1F6] to-[#FFF8FB] px-5 sm:px-6 py-3 border-b border-[#F6D3E1] flex items-center justify-between gap-2 text-[#8F1D47]">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#F3C5D7] flex items-center justify-center shrink-0">
                                        <KeyRound class="w-3.5 h-3.5 text-[#C8235D]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Cambiar contraseña</h2>
                                </div>
                                <span class="text-[11px] font-medium text-[#A3486B]">Opcional</span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <p class="text-xs text-[#777386]">
                                    Deja los campos vacíos para mantener la contraseña actual.
                                </p>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                    <div>
                                        <InputLabel for="password" class="font-semibold text-[#211B35] text-xs">
                                            Nueva contraseña
                                        </InputLabel>
                                        <TextInput
                                            id="password"
                                            type="password"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model="form.password"
                                            placeholder="Solo si deseas cambiarla"
                                            autocomplete="new-password"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.password" />
                                    </div>

                                    <div>
                                        <InputLabel for="password_confirmation" class="font-semibold text-[#211B35] text-xs">
                                            Confirmar contraseña
                                        </InputLabel>
                                        <TextInput
                                            id="password_confirmation"
                                            type="password"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model="form.password_confirmation"
                                            placeholder="Repetir contraseña"
                                            autocomplete="new-password"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA DERECHA -->
                    <div :class="user.has_customer ? 'lg:col-span-5 space-y-6' : 'lg:col-span-6'">

                        <!-- 2b. Cambiar Contraseña (para cuentas de personal sin perfil de cliente) -->
                        <section v-if="!user.has_customer" class="bg-white rounded-2xl border border-[#F5CEDD] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#FDE9F1] via-[#FEF1F6] to-[#FFF8FB] px-5 sm:px-6 py-3 border-b border-[#F6D3E1] flex items-center justify-between gap-2 text-[#8F1D47]">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#F3C5D7] flex items-center justify-center shrink-0">
                                        <KeyRound class="w-3.5 h-3.5 text-[#C8235D]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Cambiar contraseña</h2>
                                </div>
                                <span class="text-[11px] font-medium text-[#A3486B]">Opcional</span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <p class="text-xs text-[#777386]">
                                    Deja los campos vacíos para mantener la contraseña actual.
                                </p>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                    <div>
                                        <InputLabel for="password" class="font-semibold text-[#211B35] text-xs">
                                            Nueva contraseña
                                        </InputLabel>
                                        <TextInput
                                            id="password"
                                            type="password"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model="form.password"
                                            placeholder="Solo si deseas cambiarla"
                                            autocomplete="new-password"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.password" />
                                    </div>

                                    <div>
                                        <InputLabel for="password_confirmation" class="font-semibold text-[#211B35] text-xs">
                                            Confirmar contraseña
                                        </InputLabel>
                                        <TextInput
                                            id="password_confirmation"
                                            type="password"
                                            class="mt-1.5 block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA]"
                                            v-model="form.password_confirmation"
                                            placeholder="Repetir contraseña"
                                            autocomplete="new-password"
                                        />
                                        <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 3. Botellones del Cliente (Naranja pálido) -->
                        <section v-if="user.has_customer" class="bg-white rounded-2xl border border-[#F5D9BA] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#FFF0DF] via-[#FFF6EB] to-[#FFFAF4] px-5 sm:px-6 py-3 border-b border-[#F6DEC3] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 text-[#8A460D]">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#F3D1AD] flex items-center justify-center shrink-0">
                                        <Droplets class="w-3.5 h-3.5 text-[#C25E0A]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Botellones (20L)</h2>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white text-[#8A460D] border border-[#F3D1AD]">
                                    Total: <span class="font-mono font-bold">{{ totalBottles }}</span>
                                </span>
                            </div>

                            <div class="p-5 sm:p-6 space-y-4">
                                <div class="grid grid-cols-2 gap-3">
                                    <button
                                        type="button"
                                        @click="selectedBottleType = 'exchange'; syncBottleFields()"
                                        class="p-3.5 rounded-xl border text-left transition cursor-pointer"
                                        :class="selectedBottleType === 'exchange'
                                            ? 'bg-[#EAF4FB]/70 border-[#0071BA] ring-2 ring-[#0071BA]/15 text-[#211B35]'
                                            : 'bg-white border-[#E7E4ED] text-[#777386] hover:bg-[#F5F4F8]/60'"
                                    >
                                        <span class="flex items-center gap-1.5 text-xs font-semibold text-[#211B35]">
                                            <RefreshCw class="w-3.5 h-3.5 text-[#0071BA]" />
                                            <span>De cambio</span>
                                        </span>
                                        <span class="block text-[11px] text-[#777386] mt-0.5">Intercambiables</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="selectedBottleType = 'fixed'; syncBottleFields()"
                                        class="p-3.5 rounded-xl border text-left transition cursor-pointer"
                                        :class="selectedBottleType === 'fixed'
                                            ? 'bg-[#EAF4FB]/70 border-[#0071BA] ring-2 ring-[#0071BA]/15 text-[#211B35]'
                                            : 'bg-white border-[#E7E4ED] text-[#777386] hover:bg-[#F5F4F8]/60'"
                                    >
                                        <span class="flex items-center gap-1.5 text-xs font-semibold text-[#211B35]">
                                            <Tag class="w-3.5 h-3.5 text-[#0071BA]" />
                                            <span>Fijos</span>
                                        </span>
                                        <span class="block text-[11px] text-[#777386] mt-0.5">Rotulados</span>
                                    </button>
                                </div>
                                <InputError class="mt-1" :message="form.errors.bottle_type" />

                                <div class="pt-2">
                                    <InputLabel for="bottles_count" class="font-semibold text-[#211B35] text-xs mb-1.5">
                                        Cantidad máxima ({{ selectedBottleType === 'fixed' ? 'Fijos' : 'De cambio' }})
                                    </InputLabel>
                                    <TextInput
                                        id="bottles_count"
                                        type="number"
                                        min="0"
                                        max="500"
                                        step="1"
                                        class="block w-full text-sm rounded-xl border-[#E7E4ED] focus:border-[#0071BA] focus:ring-[#0071BA] font-mono font-semibold"
                                        v-model.number="selectedBottleQty"
                                        @input="syncBottleFields"
                                        required
                                    />
                                    <InputError class="mt-1.5" :message="form.errors.bottles_count || form.errors.fixed_bottles_count || form.errors.exchange_bottles_count" />
                                </div>
                            </div>
                        </section>

                    </div>

                    <!-- Barra flotante en celular -->
                    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E7E4ED] px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(30,21,69,0.08)]">
                        <div class="mx-auto max-w-md flex items-center gap-2.5">
                            <Link
                                :href="route('admin.users.show', user.id)"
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
