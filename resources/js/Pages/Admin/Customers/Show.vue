<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmAction } from '@/utils/swal';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    ArrowLeft,
    Coins,
    Droplets,
    ExternalLink,
    IdCard,
    MapPin,
    Pencil,
    Phone,
    Plus,
    Trash2,
    UserCheck,
    Wallet,
} from 'lucide-vue-next';

useAutoRefreshOnFocus(['customer', 'debtSummary']);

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
                accent="indigo"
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
                        class="text-[11px] sm:text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#4F46E5] text-white"
                    >
                        "{{ customer.nickname }}"
                    </span>
                    <span class="text-[11px] sm:text-xs font-bold px-2.5 py-0.5 rounded-full bg-white/15 sm:bg-[#0B1F3A] text-white tabular-nums">
                        {{ customer.code }}
                    </span>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold text-white"
                        :class="customer.has_account ? 'bg-[#10B981]' : 'bg-white/15 sm:bg-[#475569]'"
                    >
                        {{ customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                    </span>
                </template>

                <template #actions>
                    <Link
                        v-if="canEdit"
                        :href="route('admin.customers.edit', customer.id)"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-bold text-white bg-[#4F46E5] hover:bg-[#4338CA] rounded-full shadow-sm transition"
                    >
                        <Pencil class="w-3.5 h-3.5" />
                        <span>Editar</span>
                    </Link>

                    <button
                        type="button"
                        @click="deleteCustomer"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs sm:text-sm font-bold text-white bg-[#C91F47] hover:bg-[#A8163A] rounded-full shadow-sm transition cursor-pointer"
                        title="Borrar este cliente"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                        <span>Borrar</span>
                    </button>

                    <Link
                        :href="route('admin.customers.index')"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs sm:text-sm font-bold text-[#0B1F3A] bg-white hover:bg-[#F4F9FD] border border-[#BFD6EC] rounded-full transition"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>Volver</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-4 sm:py-6">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 font-sans antialiased text-[#0B1F3A]">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">

                    <!-- COLUMNA PRINCIPAL -->
                    <div class="lg:col-span-7 space-y-4 sm:space-y-5">

                        <!-- 1. Datos generales (compacto, sin cajas redundantes) -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-4 sm:px-5 py-3.5 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-[#0B1F3A] text-white flex items-center justify-center shrink-0">
                                        <UserCheck v-if="customer.has_account" class="w-4 h-4" />
                                        <Droplets v-else class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A] truncate">
                                        Datos generales
                                    </h2>
                                </div>

                                <span
                                    v-if="customer.has_account && customer.bottle_type === 'fixed'"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#4F46E5] text-white shrink-0"
                                >
                                    Fijos · {{ customer.fixed_bottles_count }}
                                </span>
                                <span
                                    v-else-if="customer.has_account && customer.bottle_type === 'exchange'"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#2B95E0] text-white shrink-0"
                                >
                                    Cambio · {{ customer.exchange_bottles_count }}
                                </span>
                                <span
                                    v-else-if="customer.has_account"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#0B1F3A] text-white shrink-0"
                                >
                                    Sin envases
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#2B95E0] text-white shrink-0"
                                >
                                    Modalidad libre
                                </span>
                            </div>

                            <dl class="px-4 sm:px-5 divide-y divide-[#E2EEF9] text-xs sm:text-sm">
                                <div v-if="hasValue(customer.phone)" class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Teléfono</dt>
                                    <dd class="font-bold text-[#0B1F3A] tabular-nums text-right">
                                        <div class="inline-flex items-center gap-2 justify-end flex-wrap">
                                            <span>{{ customer.phone }}</span>
                                            <a
                                                :href="`tel:${customer.phone}`"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#2B95E0] hover:bg-[#1E7CC2] text-white text-[11px] font-bold shadow-sm transition"
                                            >
                                                <Phone class="w-3 h-3" />
                                                <span>Llamar</span>
                                            </a>
                                        </div>
                                        <span v-if="hasValue(customer.secondary_phone)" class="block text-[11px] font-medium text-[#5A7490] mt-0.5">
                                            Alt: {{ customer.secondary_phone }}
                                        </span>
                                    </dd>
                                </div>

                                <div v-if="customer.has_account || hasValue(customer.email)" class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Correo</dt>
                                    <dd class="font-bold text-[#0B1F3A] break-all text-right">
                                        {{ customer.user?.email || customer.email }}
                                    </dd>
                                </div>

                                <div v-if="customer.has_account" class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Envases 20 L</dt>
                                    <dd class="font-bold text-[#0B1F3A] text-right">
                                        <template v-if="customer.bottle_type === 'fixed'">
                                            {{ customer.fixed_bottles_count }} rotulados (Fijos)
                                        </template>
                                        <template v-else-if="customer.bottle_type === 'exchange'">
                                            {{ customer.exchange_bottles_count }} intercambiables (Cambio)
                                        </template>
                                        <template v-else>
                                            <span class="text-[#5A7490] font-medium">Sin asignar</span>
                                        </template>
                                    </dd>
                                </div>

                                <div v-if="customer.has_account && customer.user" class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Acceso</dt>
                                    <dd class="flex items-center gap-1.5 flex-wrap justify-end">
                                        <span class="font-bold text-[#0B1F3A]">{{ customer.user.is_active ? 'Activo' : 'Inactivo' }}</span>
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold text-white"
                                            :class="customer.user.is_verified ? 'bg-[#10B981]' : 'bg-[#D97706]'"
                                        >
                                            {{ customer.user.is_verified ? 'Verificado' : 'Sin verificar' }}
                                        </span>
                                    </dd>
                                </div>

                                <div v-if="customer.notes" class="py-3 space-y-1">
                                    <dt class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">Notas de reparto</dt>
                                    <dd class="text-xs sm:text-sm font-medium text-[#0B1F3A] leading-relaxed">
                                        {{ customer.notes }}
                                    </dd>
                                </div>

                                <div class="py-2.5 flex items-center justify-between gap-4 text-[11px] text-[#5A7490]">
                                    <span class="font-semibold">Alta en sistema</span>
                                    <span class="font-bold text-[#3A5470] tabular-nums">{{ customer.created_at }}</span>
                                </div>
                            </dl>
                        </section>

                        <!-- 2. Domicilio de Entrega (sin corte en móvil y paleta unificada) -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-4 sm:px-5 py-3.5 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                                        <MapPin class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                                        Domicilio
                                    </h2>
                                </div>

                                <span v-if="customer.has_account" class="text-[11px] font-bold text-[#5A7490] shrink-0">
                                    Del cliente
                                </span>

                                <div v-else-if="canEdit && customer.address" class="flex items-center gap-1.5 shrink-0">
                                    <Link
                                        :href="route('admin.customers.addresses.edit', [customer.id, customer.address.id])"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] hover:bg-[#E2EEF9] border border-[#BFD6EC] rounded-full transition"
                                    >
                                        <Pencil class="w-3 h-3 text-[#4F46E5]" />
                                        <span>Editar</span>
                                    </Link>
                                    <button
                                        type="button"
                                        @click="deleteAddress(customer.address)"
                                        class="w-8 h-8 rounded-full flex items-center justify-center text-[#C91F47] bg-[#F4F9FD] hover:bg-[#C91F47] hover:text-white border border-[#BFD6EC] hover:border-[#C91F47] transition cursor-pointer"
                                        title="Eliminar domicilio"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" />
                                    </button>
                                </div>

                                <Link
                                    v-else-if="canEdit && !customer.address"
                                    :href="route('admin.customers.addresses.create', customer.id)"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-white bg-[#4F46E5] hover:bg-[#4338CA] rounded-full shadow-sm transition shrink-0"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    <span>Registrar</span>
                                </Link>
                            </div>

                            <div v-if="customer.address" class="p-4 sm:p-5">
                                <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-3.5 sm:p-4 space-y-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-sm sm:text-[15px] font-extrabold text-[#0B1F3A] leading-snug">
                                                {{ customer.address.street_and_number }}
                                            </p>
                                            <p class="text-xs font-semibold text-[#5A7490] mt-0.5">
                                                {{ customer.address.municipality }}
                                            </p>
                                        </div>
                                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-[#2B95E0] text-white shrink-0">
                                            {{ customer.address.zone_label }}
                                        </span>
                                    </div>
                                    <p
                                        v-if="customer.address.reference"
                                        class="pt-2 border-t border-[#D4E4F4] text-xs sm:text-sm text-[#3A5470] leading-relaxed"
                                    >
                                        <span class="font-bold text-[#0B1F3A]">Ref:</span> {{ customer.address.reference }}
                                    </p>
                                    <div v-if="customer.address.maps_is_exact && customer.address.maps_url" class="pt-2">
                                        <a
                                            :href="customer.address.maps_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#0B1F3A] hover:bg-[#16345C] text-white text-xs font-bold shadow-sm transition"
                                        >
                                            <ExternalLink class="w-3.5 h-3.5 text-[#7CC4F8]" />
                                            <span>Ver en Google Maps</span>
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div v-else class="p-4 sm:p-5 text-xs text-[#5A7490]">
                                Sin domicilio registrado.
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA LATERAL: Estado de Cuenta -->
                    <div class="lg:col-span-5 space-y-4 sm:space-y-5">
                        <section v-if="debtSummary" class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-4 sm:px-5 py-3.5 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0">
                                        <Wallet class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A] truncate">
                                        Estado de cuenta
                                    </h2>
                                </div>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold text-white shrink-0"
                                    :class="debtSummary.pending_bottles > 0
                                        ? (debtSummary.traffic_light?.color === 'red' ? 'bg-[#C91F47]' : 'bg-[#D97706]')
                                        : 'bg-[#10B981]'"
                                >
                                    {{ debtSummary.pending_bottles > 0 ? 'Con adeudo' : 'Al día' }}
                                </span>
                            </div>

                            <div class="p-4 sm:p-5 space-y-4">
                                <!-- Hero saldo oscuro con padding correcto en móvil -->
                                <div class="rounded-2xl bg-[#0B1F3A] text-white p-4 sm:p-5 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-[10.5px] font-bold uppercase tracking-wider text-white/70">
                                            Saldo pendiente
                                        </p>
                                        <p class="mt-1 text-2xl sm:text-[28px] font-extrabold text-white tabular-nums leading-none" style="font-family: 'Outfit', sans-serif;">
                                            ${{ Number(debtSummary.pending_amount || 0).toFixed(2) }}
                                        </p>
                                        <p class="mt-1.5 text-xs font-medium text-white/75">
                                            {{ debtSummary.pending_bottles }} {{ debtSummary.pending_bottles === 1 ? 'botellón' : 'botellones' }} por liquidar
                                        </p>
                                    </div>

                                    <Link
                                        v-if="debtSummary.pending_bottles > 0"
                                        :href="route('admin.debt.index', { customer_id: customer.id, q: customer.nickname || customer.name || customer.code })"
                                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full text-xs font-bold bg-[#10B981] hover:bg-[#059669] text-white shadow-sm transition shrink-0"
                                    >
                                        <Coins class="w-3.5 h-3.5" />
                                        <span>Cobrar</span>
                                    </Link>
                                </div>

                                <!-- Cargos pendientes -->
                                <div v-if="debtSummary.charges && debtSummary.charges.length > 0" class="space-y-2">
                                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">
                                        Cargos pendientes ({{ debtSummary.charges.length }})
                                    </h3>
                                    <div class="space-y-1.5 text-xs">
                                        <div
                                            v-for="ch in debtSummary.charges"
                                            :key="ch.id"
                                            class="px-3.5 py-2.5 rounded-xl bg-[#F4F9FD] border border-[#D4E4F4] flex items-center justify-between gap-2"
                                        >
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="px-2 py-0.5 rounded-full bg-[#2B95E0] text-white font-bold tabular-nums text-[10.5px] shrink-0">
                                                    {{ ch.order_folio }}
                                                </span>
                                                <span class="text-[#5A7490] truncate text-[11px]">{{ ch.date }}</span>
                                            </div>
                                            <span class="font-extrabold text-[#C91F47] tabular-nums shrink-0">
                                                {{ ch.unpaid_units }} u. · ${{ Number(ch.remaining_amount || 0).toFixed(2) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Últimos abonos -->
                                <div v-if="debtSummary.recent_payments && debtSummary.recent_payments.length > 0" class="pt-3 border-t border-[#E2EEF9] space-y-2">
                                    <h3 class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">
                                        Últimos abonos
                                    </h3>
                                    <div class="space-y-1.5 text-xs">
                                        <div
                                            v-for="pay in debtSummary.recent_payments"
                                            :key="pay.id"
                                            class="px-3.5 py-2.5 rounded-xl bg-[#F4F9FD] border border-[#D4E4F4] space-y-1"
                                        >
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-extrabold text-[#0B1F3A] tabular-nums">${{ Number(pay.amount || 0).toFixed(2) }}</span>
                                                    <span class="px-2 py-0.5 rounded-full bg-[#0B1F3A] text-white text-[10px] font-bold">
                                                        {{ pay.bottles_count }} u.
                                                    </span>
                                                    <span v-if="pay.covered_folios?.length" class="font-bold text-[#4F46E5] tabular-nums">
                                                        {{ pay.covered_folios.join(', ') }}
                                                    </span>
                                                </div>
                                                <span class="text-[11px] font-semibold text-[#5A7490] shrink-0">{{ pay.received_by }}</span>
                                            </div>
                                            <p class="text-[11px] text-[#5A7490] tabular-nums">{{ pay.date }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
