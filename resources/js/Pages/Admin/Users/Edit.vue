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
            return 'bg-[#ECECFB] text-[#5F5DC4] border-[#DCD9F4]';
        case 'Administrador':
            return 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC]';
        case 'Repartidor':
            return 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]';
        case 'Operador Planta':
            return 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]';
        case 'Cliente':
            return 'bg-[#EAF6F6] text-[#089D9B] border-[#BCEAEA]';
        default:
            return 'bg-[#F5F4F8] text-[#777386] border-[#E4E1EE]';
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
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold border"
                        :class="getRoleBadgeClass(user.role)"
                    >
                        {{ user.role }}
                    </span>
                </template>

                <template #actions>
                    <div class="hidden md:flex items-center gap-2.5">
                        <Link
                            :href="route('admin.users.show', user.id)"
                            class="inline-flex items-center justify-center px-4 py-2 text-xs sm:text-sm font-semibold text-[#6B677C] hover:text-[#1E1545] bg-[#F4F3F8] hover:bg-[#ECEAF3] border border-[#E4E1EE] rounded-xl transition"
                        >
                            Cancelar
                        </Link>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#4BAF58] hover:bg-[#3D9B4A] rounded-xl font-semibold text-xs sm:text-sm text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#4BAF58]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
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

                    <!-- 1. Datos de Acceso -->
                    <section
                        class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden"
                        :class="user.has_customer ? 'lg:col-span-7' : 'lg:col-span-6'"
                    >
                        <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                    <User class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Datos de acceso</h2>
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
                                <InputLabel for="name" class="font-bold text-[#1E1545] text-xs">
                                    {{ user.is_position_fixed ? 'Puesto de trabajo' : 'Nombre completo' }}
                                </InputLabel>

                                <div v-if="user.is_position_fixed" class="mt-1.5">
                                    <div class="relative">
                                        <input
                                            type="text"
                                            :value="user.name"
                                            disabled
                                            class="block w-full text-sm rounded-xl border-[#E4E1EE] bg-[#F8F7FC] text-[#5B5670] font-semibold cursor-not-allowed py-2.5 pl-3.5 pr-10"
                                        />
                                        <Lock class="w-4 h-4 text-[#9B96AA] absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    </div>
                                    <p class="text-[11px] text-[#7D7890] mt-1.5">
                                        Nombre fijo según puesto operativo.
                                    </p>
                                </div>

                                <div v-else>
                                    <TextInput
                                        id="name"
                                        type="text"
                                        class="mt-1.5 block w-full text-sm rounded-xl border-[#E4E1EE] bg-[#F8F7FC]/40 focus:bg-white focus:border-[#598FEF] focus:ring-[#598FEF]/25 transition"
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
                                <InputLabel for="email" class="font-bold text-[#1E1545] text-xs">
                                    Correo de inicio de sesión <span class="text-[#F45288]">*</span>
                                </InputLabel>
                                <TextInput
                                    id="email"
                                    type="email"
                                    class="mt-1.5 block w-full text-sm rounded-xl border-[#E4E1EE] bg-[#F8F7FC]/40 focus:bg-white focus:border-[#598FEF] focus:ring-[#598FEF]/25 transition"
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
                        class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden"
                        :class="user.has_customer ? 'lg:col-span-7 lg:col-start-1' : 'lg:col-span-6'"
                    >
                        <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#FDECF2] text-[#F45288] flex items-center justify-center shrink-0">
                                    <KeyRound class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Cambiar contraseña</h2>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FDECF2] text-[#C93266] border border-[#F9C4D6]">
                                Opcional
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] px-3.5 py-2.5 flex items-center gap-2 text-xs text-[#6B677C]">
                                <ShieldCheck class="w-4 h-4 text-[#F45288] shrink-0" />
                                <span>Deja los campos vacíos para mantener la contraseña actual.</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <div>
                                    <InputLabel for="password" class="font-bold text-[#1E1545] text-xs">
                                        Nueva contraseña
                                    </InputLabel>
                                    <TextInput
                                        id="password"
                                        type="password"
                                        class="mt-1.5 block w-full text-sm rounded-xl border-[#E4E1EE] bg-[#F8F7FC]/40 focus:bg-white focus:border-[#F45288] focus:ring-[#F45288]/25 transition"
                                        v-model="form.password"
                                        placeholder="Solo si deseas cambiarla"
                                        autocomplete="new-password"
                                    />
                                    <InputError class="mt-1.5" :message="form.errors.password" />
                                </div>

                                <div>
                                    <InputLabel for="password_confirmation" class="font-bold text-[#1E1545] text-xs">
                                        Confirmar contraseña
                                    </InputLabel>
                                    <TextInput
                                        id="password_confirmation"
                                        type="password"
                                        class="mt-1.5 block w-full text-sm rounded-xl border-[#E4E1EE] bg-[#F8F7FC]/40 focus:bg-white focus:border-[#F45288] focus:ring-[#F45288]/25 transition"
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
                        class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden lg:col-span-5 lg:col-start-8 lg:row-start-1 lg:row-span-2"
                    >
                        <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#FFEED1] text-[#E88300] flex items-center justify-center shrink-0">
                                    <Droplets class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Botellones (20L)</h2>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#FFEED1] text-[#9A5508] border border-[#F3DFC2] tabular-nums">
                                Total: {{ totalBottles }}
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="grid grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    @click="selectedBottleType = 'exchange'; syncBottleFields()"
                                    class="p-3.5 rounded-xl border text-left transition cursor-pointer"
                                    :class="selectedBottleType === 'exchange'
                                        ? 'bg-[#DCF6F6]/45 border-[#089D9B] ring-2 ring-[#089D9B]/15 text-[#1E1545]'
                                        : 'bg-[#F8F7FC]/60 border-[#E4E1EE] text-[#6B677C] hover:bg-[#F4F3F8]'"
                                >
                                    <span class="flex items-center gap-1.5 text-xs font-bold text-[#1E1545]">
                                        <RefreshCw class="w-3.5 h-3.5 text-[#089D9B]" />
                                        <span>De cambio</span>
                                    </span>
                                    <span class="block text-[11px] text-[#7D7890] mt-0.5">Intercambiables</span>
                                </button>
                                <button
                                    type="button"
                                    @click="selectedBottleType = 'fixed'; syncBottleFields()"
                                    class="p-3.5 rounded-xl border text-left transition cursor-pointer"
                                    :class="selectedBottleType === 'fixed'
                                        ? 'bg-[#ECECFB]/50 border-[#5F5DC4] ring-2 ring-[#5F5DC4]/15 text-[#1E1545]'
                                        : 'bg-[#F8F7FC]/60 border-[#E4E1EE] text-[#6B677C] hover:bg-[#F4F3F8]'"
                                >
                                    <span class="flex items-center gap-1.5 text-xs font-bold text-[#1E1545]">
                                        <Tag class="w-3.5 h-3.5 text-[#5F5DC4]" />
                                        <span>Fijos</span>
                                    </span>
                                    <span class="block text-[11px] text-[#7D7890] mt-0.5">Rotulados</span>
                                </button>
                            </div>
                            <InputError class="mt-1" :message="form.errors.bottle_type" />

                            <div class="pt-1">
                                <InputLabel for="bottles_count" class="font-bold text-[#1E1545] text-xs mb-2">
                                    Cantidad máxima ({{ selectedBottleType === 'fixed' ? 'Fijos' : 'De cambio' }})
                                </InputLabel>
                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="stepBottleQty(-1)"
                                        :disabled="totalBottles <= 0"
                                        class="w-10 h-10 rounded-xl border border-[#E4E1EE] bg-[#F8F7FC] hover:bg-[#ECEAF3] text-[#1E1545] flex items-center justify-center transition disabled:opacity-40 cursor-pointer shrink-0"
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
                                        class="no-spinners block w-full text-center text-base rounded-xl border-[#E4E1EE] bg-[#F8F7FC]/40 focus:bg-white focus:border-[#598FEF] focus:ring-[#598FEF]/25 font-bold tabular-nums text-[#1E1545] transition"
                                        v-model.number="selectedBottleQty"
                                        @input="syncBottleFields"
                                        required
                                    />
                                    <button
                                        type="button"
                                        @click="stepBottleQty(1)"
                                        :disabled="totalBottles >= 500"
                                        class="w-10 h-10 rounded-xl border border-[#E4E1EE] bg-[#F8F7FC] hover:bg-[#ECEAF3] text-[#1E1545] flex items-center justify-center transition disabled:opacity-40 cursor-pointer shrink-0"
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
                    <div class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E6E4F0] px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-[0_-4px_20px_rgba(30,21,69,0.08)]">
                        <div class="mx-auto max-w-md flex items-center gap-2.5">
                            <Link
                                :href="route('admin.users.show', user.id)"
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
