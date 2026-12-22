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
    Minus,
    Plus,
    RefreshCw,
    Save,
    ShieldCheck,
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

const stepBottleQty = (delta) => {
    const current = Math.max(0, parseInt(selectedBottleQty.value, 10) || 0);
    selectedBottleQty.value = Math.min(500, Math.max(0, current + delta));
    syncBottleFields();
};

const getRoleBadgeClass = (role) => {
    switch (role) {
        case 'Super Admin':
            return 'bg-[#4F46E5] text-white';
        case 'Administrador':
            return 'bg-[#0B1F3A] text-white';
        case 'Repartidor':
            return 'bg-[#10B981] text-white';
        case 'Operador Planta':
            return 'bg-[#2B95E0] text-white';
        case 'Cliente':
            return 'bg-[#2B95E0] text-white';
        default:
            return 'bg-[#475569] text-white';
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
                accent="indigo"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Personal', href: route('admin.users.index') },
                    { label: user.name, href: route('admin.users.show', user.id) },
                    { label: 'Editar' },
                ]"
            >
                <template #badges>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold"
                        :class="getRoleBadgeClass(user.role)"
                    >
                        {{ user.role }}
                    </span>
                </template>

                <template #actions>
                    <div class="hidden md:flex items-center gap-2.5">
                        <Link
                            :href="route('admin.users.show', user.id)"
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
                <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    <!-- 1. Datos de Acceso -->
                    <section
                        class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden"
                        :class="user.has_customer ? 'lg:col-span-7' : 'lg:col-span-6'"
                    >
                        <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <User class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3A]">Datos de acceso</h2>
                            </div>
                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                :class="getRoleBadgeClass(user.role)"
                            >
                                {{ user.role }}
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <InputLabel for="name" class="font-bold text-[#0B1F3A] text-xs">
                                    {{ user.is_position_fixed ? 'Puesto de trabajo' : 'Nombre completo' }}
                                </InputLabel>

                                <div v-if="user.is_position_fixed" class="mt-1.5">
                                    <div class="relative">
                                        <input
                                            type="text"
                                            :value="user.name"
                                            disabled
                                            class="block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#3A5470] font-bold cursor-not-allowed py-2.5 pl-3.5 pr-10"
                                        />
                                        <Lock class="w-4 h-4 text-[#5A7490] absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    </div>
                                    <p class="text-[11px] text-[#5A7490] mt-1.5">
                                        Nombre fijo según puesto operativo.
                                    </p>
                                </div>

                                <div v-else>
                                    <TextInput
                                        id="name"
                                        type="text"
                                        class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 transition"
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
                                <InputLabel for="email" class="font-bold text-[#0B1F3A] text-xs">
                                    Correo de inicio de sesión <span class="text-[#C91F47]">*</span>
                                </InputLabel>
                                <TextInput
                                    id="email"
                                    type="email"
                                    class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 transition"
                                    v-model="form.email"
                                    required
                                    placeholder="usuario@puritronic.com"
                                    autocomplete="username"
                                />
                                <InputError class="mt-1.5" :message="form.errors.email" />
                            </div>
                        </div>
                    </section>

                    <!-- 2. Cambiar Contraseña -->
                    <section
                        class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden"
                        :class="user.has_customer ? 'lg:col-span-7 lg:col-start-1' : 'lg:col-span-6'"
                    >
                        <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <KeyRound class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3A]">Cambiar contraseña</h2>
                            </div>
                            <span class="text-[11px] font-bold text-[#5A7490]">
                                Opcional
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="rounded-xl bg-[#F4F9FD] border border-[#D4E4F4] px-3.5 py-2.5 flex items-center gap-2 text-xs text-[#3A5470]">
                                <ShieldCheck class="w-4 h-4 text-[#4F46E5] shrink-0" />
                                <span>Deja los campos vacíos para mantener la contraseña actual.</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <InputLabel for="password" class="font-bold text-[#0B1F3A] text-xs">
                                        Nueva contraseña
                                    </InputLabel>
                                    <TextInput
                                        id="password"
                                        type="password"
                                        class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 transition"
                                        v-model="form.password"
                                        placeholder="Solo si deseas cambiarla"
                                        autocomplete="new-password"
                                    />
                                    <InputError class="mt-1.5" :message="form.errors.password" />
                                </div>

                                <div>
                                    <InputLabel for="password_confirmation" class="font-bold text-[#0B1F3A] text-xs">
                                        Confirmar contraseña
                                    </InputLabel>
                                    <TextInput
                                        id="password_confirmation"
                                        type="password"
                                        class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 transition"
                                        v-model="form.password_confirmation"
                                        placeholder="Repetir contraseña"
                                        autocomplete="new-password"
                                    />
                                    <InputError class="mt-1.5" :message="form.errors.password_confirmation" />
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- 3. Botellones del Cliente -->
                    <section
                        v-if="user.has_customer"
                        class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden lg:col-span-5 lg:col-start-8 lg:row-start-1 lg:row-span-2"
                    >
                        <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <Droplets class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3A]">Botellones (20L)</h2>
                            </div>
                            <span class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full text-xs font-bold bg-[#0B1F3A] text-white tabular-nums">
                                Total: {{ totalBottles }}
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    @click="selectedBottleType = 'exchange'; syncBottleFields()"
                                    class="p-3.5 rounded-2xl border text-left transition cursor-pointer"
                                    :class="selectedBottleType === 'exchange'
                                        ? 'bg-[#0B1F3A] border-[#0B1F3A] text-white shadow-sm'
                                        : 'bg-[#F4F9FD] border-[#D4E4F4] text-[#0B1F3A] hover:border-[#2B95E0]'"
                                >
                                    <span class="flex items-center gap-1.5 text-xs font-bold" :class="selectedBottleType === 'exchange' ? 'text-white' : 'text-[#0B1F3A]'">
                                        <RefreshCw class="w-3.5 h-3.5" :class="selectedBottleType === 'exchange' ? 'text-[#22D3EE]' : 'text-[#2B95E0]'" />
                                        <span>De cambio</span>
                                    </span>
                                    <span class="block text-[11px] mt-0.5" :class="selectedBottleType === 'exchange' ? 'text-white/75' : 'text-[#5A7490]'">Intercambiables</span>
                                </button>
                                <button
                                    type="button"
                                    @click="selectedBottleType = 'fixed'; syncBottleFields()"
                                    class="p-3.5 rounded-2xl border text-left transition cursor-pointer"
                                    :class="selectedBottleType === 'fixed'
                                        ? 'bg-[#0B1F3A] border-[#0B1F3A] text-white shadow-sm'
                                        : 'bg-[#F4F9FD] border-[#D4E4F4] text-[#0B1F3A] hover:border-[#4F46E5]'"
                                >
                                    <span class="flex items-center gap-1.5 text-xs font-bold" :class="selectedBottleType === 'fixed' ? 'text-white' : 'text-[#0B1F3A]'">
                                        <Tag class="w-3.5 h-3.5" :class="selectedBottleType === 'fixed' ? 'text-[#A5B4FC]' : 'text-[#4F46E5]'" />
                                        <span>Fijos</span>
                                    </span>
                                    <span class="block text-[11px] mt-0.5" :class="selectedBottleType === 'fixed' ? 'text-white/75' : 'text-[#5A7490]'">Rotulados</span>
                                </button>
                            </div>
                            <InputError class="mt-1" :message="form.errors.bottle_type" />

                            <div class="pt-1">
                                <InputLabel for="bottles_count" class="font-bold text-[#0B1F3A] text-xs mb-2">
                                    Cantidad máxima ({{ selectedBottleType === 'fixed' ? 'Fijos' : 'De cambio' }})
                                </InputLabel>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="stepBottleQty(-1)"
                                        :disabled="totalBottles <= 0"
                                        class="w-10 h-10 rounded-full bg-[#0B1F3A] hover:bg-[#16365E] text-white flex items-center justify-center transition disabled:opacity-35 cursor-pointer shrink-0"
                                        aria-label="Disminuir envases"
                                    >
                                        <Minus class="w-4 h-4" />
                                    </button>
                                    <TextInput
                                        id="bottles_count"
                                        type="number"
                                        min="0"
                                        max="500"
                                        step="1"
                                        class="no-spinners block w-full text-center text-base rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 font-extrabold tabular-nums text-[#0B1F3A] transition"
                                        v-model.number="selectedBottleQty"
                                        @input="syncBottleFields"
                                        required
                                    />
                                    <button
                                        type="button"
                                        @click="stepBottleQty(1)"
                                        :disabled="totalBottles >= 500"
                                        class="w-10 h-10 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white flex items-center justify-center transition disabled:opacity-35 cursor-pointer shrink-0"
                                        aria-label="Aumentar envases"
                                    >
                                        <Plus class="w-4 h-4" />
                                    </button>
                                </div>
                                <InputError class="mt-1.5" :message="form.errors.bottles_count || form.errors.fixed_bottles_count || form.errors.exchange_bottles_count" />
                            </div>
                        </div>
                    </section>

                    <!-- Barra flotante en celular -->
                    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#D4E4F4] px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(11,31,58,0.1)]">
                        <div class="mx-auto max-w-md flex items-center gap-2.5">
                            <Link
                                :href="route('admin.users.show', user.id)"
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

.no-spinners {
    -moz-appearance: textfield;
}
</style>
