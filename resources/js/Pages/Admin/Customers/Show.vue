<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmAction } from '@/utils/swal';
import {
    ArrowLeft,
    Coins,
    Droplets,
    IdCard,
    MapPin,
    Pencil,
    Plus,
    Trash2,
    UserCheck,
    Wallet,
} from 'lucide-vue-next';

const props = defineProps({
    customer: {
        type: Object,
        required: true,
    },
    canEdit: {
        type: Boolean,
        default: false,
    },
    debtSummary: {
        type: Object,
        default: null,
    },
});

const hasValue = (val) => val && val !== 'No registrado';

const deleteAddress = async (address) => {
    const confirmed = await confirmAction({
        title: '¿Eliminar domicilio?',
        text: '¿Está seguro de eliminar el domicilio de este cliente?',
        confirmText: 'Sí, eliminar',
        icon: 'warning',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('admin.customers.addresses.destroy', [props.customer.id, address.id]), {
            preserveScroll: true,
        });
    }
};

const deleteCustomer = async () => {
    const displayName = props.customer.name || props.customer.nickname || props.customer.code;
    const confirmed = await confirmAction({
        title: '¿Eliminar cliente?',
        text: `¿Estás seguro de que deseas eliminar al cliente "${displayName}"? Esta acción dará de baja al cliente del sistema.`,
        confirmText: 'Sí, borrar cliente',
        icon: 'warning',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('admin.customers.destroy', props.customer.id));
    }
};
</script>

<template>
    <Head :title="`Cliente ${customer.code}`" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                :title="customer.name || (customer.nickname || 'Cliente Particular')"
                icon="fa-solid fa-address-card"
                accent="green"
                compact-mobile
                stack-actions-on-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Clientes', href: route('admin.customers.index') },
                    { label: customer.code },
                ]"
            >
                <template #badges>
                    <span
                        v-if="customer.nickname && customer.name && customer.nickname !== customer.name"
                        class="text-[11px] sm:text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4]"
                    >
                        "{{ customer.nickname }}"
                    </span>
                    <span class="text-[11px] sm:text-xs font-bold px-2.5 py-0.5 rounded-lg bg-[#F4F3F8] text-[#1E1545] border border-[#E6E4F0] tabular-nums">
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
                    <button
                        type="button"
                        @click="deleteCustomer"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#C93266] bg-[#FDECF2] border border-[#F9C4D6] rounded-xl hover:bg-[#FADBE6] transition cursor-pointer"
                        title="Borrar este cliente"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                        <span>Borrar</span>
                    </button>

                    <Link
                        v-if="canEdit"
                        :href="route('admin.customers.edit', customer.id)"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2 text-xs sm:text-sm font-bold text-white bg-[#5F5DC4] hover:bg-[#4E4CB0] rounded-xl shadow-sm transition"
                    >
                        <Pencil class="w-3.5 h-3.5" />
                        <span class="sm:hidden">Editar</span>
                        <span class="hidden sm:inline">Editar cliente</span>
                    </Link>

                    <Link
                        :href="route('admin.customers.index')"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 text-xs sm:text-sm font-semibold text-[#5E5A70] hover:text-[#1E1545] bg-white hover:bg-[#F6F6FA] border border-[#E6E4F0] rounded-xl transition"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>Volver</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-5 sm:py-6">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

                    <!-- COLUMNA PRINCIPAL -->
                    <div class="lg:col-span-7 space-y-5">

                        <!-- 1. Contacto y Envases / Operación y Notas -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                        <UserCheck v-if="customer.has_account" class="w-4 h-4" />
                                        <Droplets v-else class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        {{ customer.has_account ? 'Contacto y envases' : 'Operación y notas' }}
                                    </h2>
                                </div>

                                <span
                                    v-if="customer.has_account && customer.bottle_type === 'fixed'"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#EEF4FE] text-[#3B76DF] border border-[#C5DAFC]"
                                >
                                    Fijos · {{ customer.fixed_bottles_count }} envase(s)
                                </span>
                                <span
                                    v-else-if="customer.has_account && customer.bottle_type === 'exchange'"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#DCF6F6] text-[#077B79] border border-[#99E6E5]"
                                >
                                    Cambio · {{ customer.exchange_bottles_count }} envase(s)
                                </span>
                                <span
                                    v-else-if="customer.has_account"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#F4F3F8] text-[#6E6A80] border border-[#E6E4F0]"
                                >
                                    Sin envases asignados
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4]"
                                >
                                    Modalidad libre
                                </span>
                            </div>

                            <!-- Cliente CON cuenta -->
                            <div v-if="customer.has_account" class="p-5 space-y-4">
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">Teléfono</dt>
                                        <dd class="mt-1 text-sm font-bold text-[#1E1545] tabular-nums">
                                            {{ customer.phone }}
                                            <span v-if="hasValue(customer.secondary_phone)" class="block text-xs font-medium text-[#7A758E] mt-0.5">
                                                Alt: {{ customer.secondary_phone }}
                                            </span>
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">Correo electrónico</dt>
                                        <dd class="mt-1 text-sm font-bold text-[#1E1545] break-all">
                                            {{ customer.user?.email || customer.email }}
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-[#F4F8FF] border border-[#D5E3FC] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#3B76DF]">Envases de 20L</dt>
                                        <dd class="mt-1 text-sm font-extrabold text-[#1E3F7A]">
                                            <template v-if="customer.bottle_type === 'fixed'">
                                                {{ customer.fixed_bottles_count }} rotulados (Fijos)
                                            </template>
                                            <template v-else-if="customer.bottle_type === 'exchange'">
                                                {{ customer.exchange_bottles_count }} intercambiables (Cambio)
                                            </template>
                                            <template v-else>
                                                <span class="text-[#7A758E] font-medium">Sin asignar</span>
                                            </template>
                                        </dd>
                                    </div>

                                    <div v-if="customer.user" class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">Acceso a plataforma</dt>
                                        <dd class="mt-1 text-sm font-bold text-[#1E1545] flex items-center gap-2 flex-wrap">
                                            <span>{{ customer.user.is_active ? 'Activo' : 'Inactivo' }}</span>
                                            <span class="text-[#C8C2D6]">·</span>
                                            <span
                                                class="px-2 py-0.5 rounded-md text-[11px] font-bold"
                                                :class="customer.user.is_verified ? 'bg-[#EEF8EF] text-[#2F7D39]' : 'bg-[#FFEED1] text-[#9A5508]'"
                                            >
                                                {{ customer.user.is_verified ? 'Correo verificado' : 'Sin verificar' }}
                                            </span>
                                        </dd>
                                    </div>
                                </dl>

                                <div v-if="customer.notes" class="rounded-xl bg-[#FFFDF7] border border-[#F3DFC2] p-3.5">
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-[#B85C00]">Notas</dt>
                                    <dd class="mt-1 text-sm text-[#1E1545] font-medium leading-relaxed">{{ customer.notes }}</dd>
                                </div>
                            </div>

                            <!-- Cliente SIN cuenta -->
                            <div v-else class="p-5 space-y-3.5">
                                <div v-if="hasValue(customer.phone) || hasValue(customer.email)" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div v-if="hasValue(customer.phone)" class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">Teléfono</dt>
                                        <dd class="mt-1 text-sm font-bold text-[#1E1545] tabular-nums">{{ customer.phone }}</dd>
                                    </div>
                                    <div v-if="hasValue(customer.email)" class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">Correo</dt>
                                        <dd class="mt-1 text-sm font-bold text-[#1E1545] break-all">{{ customer.email }}</dd>
                                    </div>
                                </div>

                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] border-l-4 border-l-[#598FEF] p-3.5">
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-[#5F5DC4]">Notas de reparto</dt>
                                    <dd v-if="customer.notes" class="mt-1 text-sm font-medium text-[#1E1545] leading-relaxed">
                                        {{ customer.notes }}
                                    </dd>
                                    <dd v-else class="mt-1 text-xs font-medium text-[#8E8A9E]">
                                        Sin notas registradas.
                                    </dd>
                                </div>

                                <div class="rounded-xl bg-[#F4F8FF] border border-[#D5E3FC] px-3.5 py-2.5 text-xs font-semibold text-[#3B6EC9]">
                                    Sin límite previo de envases; acepta Fijos o Cambio en pedidos al paso.
                                </div>
                            </div>
                        </section>

                        <!-- 2. Domicilio de Entrega -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#EEF8EF] text-[#4BAF58] flex items-center justify-center shrink-0">
                                        <MapPin class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        Domicilio de entrega
                                    </h2>
                                    <span
                                        v-if="customer.address"
                                        class="text-[11px] font-bold px-2.5 py-0.5 rounded-full border"
                                        :class="customer.address.is_hocaba
                                            ? 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]'
                                            : 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]'"
                                    >
                                        {{ customer.address.zone_label }}
                                    </span>
                                </div>

                                <span v-if="customer.has_account" class="text-xs font-semibold text-[#6E6A80]">
                                    Gestionado por el cliente
                                </span>

                                <div v-else-if="canEdit && customer.address" class="flex items-center gap-2">
                                    <Link
                                        :href="route('admin.customers.addresses.edit', [customer.id, customer.address.id])"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-[#1E1545] bg-[#F8F7FC] hover:bg-[#ECECFB] border border-[#E6E4F0] rounded-lg transition"
                                    >
                                        <Pencil class="w-3 h-3 text-[#5F5DC4]" />
                                        <span>Editar</span>
                                    </Link>
                                    <button
                                        type="button"
                                        @click="deleteAddress(customer.address)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-[#C93266] bg-[#FDECF2] hover:bg-[#FADBE6] border border-[#F9C4D6] rounded-lg transition cursor-pointer"
                                    >
                                        <Trash2 class="w-3 h-3" />
                                        <span>Eliminar</span>
                                    </button>
                                </div>

                                <Link
                                    v-else-if="canEdit && !customer.address"
                                    :href="route('admin.customers.addresses.create', customer.id)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-white bg-[#4BAF58] hover:bg-[#3D9B4A] rounded-lg shadow-sm transition"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    <span>Registrar domicilio</span>
                                </Link>
                            </div>

                            <div v-if="customer.address" class="p-5 space-y-3.5">
                                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">Calle y número</dt>
                                        <dd class="mt-1 text-sm font-bold text-[#1E1545]">
                                            {{ customer.address.street_and_number }}
                                        </dd>
                                    </div>
                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">Municipio</dt>
                                        <dd class="mt-1 text-sm font-semibold text-[#1E1545]">
                                            {{ customer.address.municipality }}
                                        </dd>
                                    </div>
                                    <div class="rounded-xl bg-[#F3FAF4] border border-[#CBE6CF] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#2F7D39]">Zona</dt>
                                        <dd class="mt-1 text-sm font-bold text-[#1E5625]">
                                            {{ customer.address.zone_label }}
                                        </dd>
                                    </div>
                                </dl>

                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] border-l-4 border-l-[#4BAF58] p-3.5">
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-[#2F7D39]">Referencias</dt>
                                    <dd
                                        class="mt-1 text-xs sm:text-sm leading-relaxed"
                                        :class="customer.address.reference ? 'text-[#1E1545] font-medium' : 'text-[#8E8A9E]'"
                                    >
                                        {{ customer.address.reference || 'Sin referencias registradas.' }}
                                    </dd>
                                </div>
                            </div>

                            <div v-else class="p-5 text-xs sm:text-sm text-[#8E8A9E]">
                                Sin domicilio registrado.
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA LATERAL -->
                    <div class="lg:col-span-5 space-y-5">

                        <!-- 3. Estado de Cuenta y Adeudos -->
                        <section v-if="debtSummary" class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#FFEED1] text-[#E88300] flex items-center justify-center shrink-0">
                                        <Wallet class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                        Estado de cuenta
                                    </h2>
                                </div>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                    :class="debtSummary.pending_bottles > 0
                                        ? (debtSummary.traffic_light?.color === 'red'
                                            ? 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]'
                                            : 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]')
                                        : 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]'"
                                >
                                    {{ debtSummary.traffic_light?.label || 'Al día' }}
                                </span>
                            </div>

                            <div class="p-5 space-y-4">
                                <div
                                    class="rounded-2xl border p-4 flex flex-wrap items-center justify-between gap-3"
                                    :class="debtSummary.pending_bottles > 0
                                        ? (debtSummary.traffic_light?.color === 'red'
                                            ? 'bg-[#FFF5F8] border-[#F9C4D6]'
                                            : 'bg-[#FFFDF7] border-[#F3DFC2]')
                                        : 'bg-[#F3FAF4] border-[#CBE6CF]'"
                                >
                                    <div>
                                        <p
                                            class="text-[11px] font-bold uppercase tracking-wider"
                                            :class="debtSummary.pending_bottles > 0
                                                ? (debtSummary.traffic_light?.color === 'red' ? 'text-[#C93266]' : 'text-[#B85C00]')
                                                : 'text-[#2F7D39]'"
                                        >
                                            Saldo pendiente
                                        </p>
                                        <p class="mt-1 text-2xl sm:text-[26px] font-extrabold text-[#1E1545] tabular-nums leading-none">
                                            ${{ Number(debtSummary.pending_amount || 0).toFixed(2) }}
                                        </p>
                                        <p class="mt-1 text-xs font-medium text-[#6E6A80]">
                                            {{ debtSummary.pending_bottles }} botellón(es) por liquidar
                                        </p>
                                    </div>

                                    <Link
                                        v-if="debtSummary.pending_bottles > 0"
                                        :href="route('admin.debt.index', { customer_id: customer.id, q: customer.nickname || customer.name || customer.code })"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-[#4BAF58] hover:bg-[#3D9B4A] text-white shadow-sm transition"
                                    >
                                        <Coins class="w-3.5 h-3.5" />
                                        <span>Cobrar adeudo</span>
                                    </Link>
                                </div>

                                <!-- Cargos pendientes -->
                                <div v-if="debtSummary.charges && debtSummary.charges.length > 0" class="pt-1 space-y-2">
                                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">
                                        Cargos pendientes ({{ debtSummary.charges.length }})
                                    </h3>
                                    <div class="space-y-1.5 text-xs">
                                        <div
                                            v-for="ch in debtSummary.charges"
                                            :key="ch.id"
                                            class="px-3 py-2 rounded-xl bg-[#FCFBFD] border border-[#EAE8F2] flex items-center justify-between gap-2"
                                        >
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="px-2 py-0.5 rounded-md bg-[#EEF4FE] border border-[#D5E3FC] font-bold text-[#3B76DF] tabular-nums">
                                                    {{ ch.order_folio }}
                                                </span>
                                                <span class="text-[#7A758E] truncate">{{ ch.date }}</span>
                                            </div>
                                            <span class="font-extrabold text-[#C93266] tabular-nums shrink-0">
                                                {{ ch.unpaid_units }} u. · ${{ Number(ch.remaining_amount || 0).toFixed(2) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Últimos abonos -->
                                <div v-if="debtSummary.recent_payments && debtSummary.recent_payments.length > 0" class="pt-3 border-t border-[#F0EEF7] space-y-2">
                                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">
                                        Últimos abonos
                                    </h3>
                                    <div class="space-y-1.5 text-xs">
                                        <div
                                            v-for="pay in debtSummary.recent_payments"
                                            :key="pay.id"
                                            class="px-3 py-2 rounded-xl bg-[#FCFBFD] border border-[#EAE8F2] flex items-start justify-between gap-2"
                                        >
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-extrabold text-[#2F7D39] tabular-nums">${{ Number(pay.amount || 0).toFixed(2) }}</span>
                                                    <span class="px-1.5 py-0.5 rounded bg-[#EEF8EF] text-[#2F7D39] text-[10px] font-bold">
                                                        {{ pay.bottles_count }} u.
                                                    </span>
                                                    <span v-if="pay.covered_folios?.length" class="font-bold text-[#5F5DC4] tabular-nums">
                                                        {{ pay.covered_folios.join(', ') }}
                                                    </span>
                                                </div>
                                                <span class="block text-[11px] text-[#7A758E] mt-0.5">{{ pay.date }} · {{ pay.received_by }}</span>
                                            </div>
                                            <span v-if="pay.notes" class="text-[11px] text-[#7A758E] truncate max-w-[140px]">{{ pay.notes }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 4. Metadatos compactos -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#FDECF2] text-[#F45288] flex items-center justify-center shrink-0">
                                    <IdCard class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#1E1545]">
                                    Datos del registro
                                </h2>
                            </div>
                            <dl class="px-5 py-4 divide-y divide-[#F2F0F7] text-xs">
                                <div class="py-2.5 first:pt-0 flex items-center justify-between gap-4">
                                    <dt class="text-[#6E6A80] font-medium">Código de cliente</dt>
                                    <dd class="px-2.5 py-0.5 rounded-md bg-[#F4F3FC] border border-[#DCD9F4] font-bold text-[#5F5DC4] tabular-nums">
                                        {{ customer.code }}
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-4">
                                    <dt class="text-[#6E6A80] font-medium">Tipo de ficha</dt>
                                    <dd
                                        class="px-2.5 py-0.5 rounded-md font-bold border"
                                        :class="customer.has_account
                                            ? 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]'
                                            : 'bg-[#F4F3F8] text-[#5E5A70] border-[#E6E4F0]'"
                                    >
                                        {{ customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                    </dd>
                                </div>
                                <div class="py-2.5 last:pb-0 flex items-center justify-between gap-4">
                                    <dt class="text-[#6E6A80] font-medium">Fecha de alta</dt>
                                    <dd class="font-semibold text-[#1E1545] tabular-nums">{{ customer.created_at }}</dd>
                                </div>
                            </dl>
                        </section>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
