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
                        v-if="customer.nickname"
                        class="text-[11px] sm:text-xs font-semibold px-2 sm:px-2.5 py-0.5 rounded-full bg-[#EAF4FB] text-[#0071BA] border border-[#C8E3F6]"
                    >
                        "{{ customer.nickname }}"
                    </span>
                    <span class="text-[11px] sm:text-xs font-mono font-semibold px-2 sm:px-2.5 py-0.5 rounded-lg bg-[#F5F4F8] text-[#211B35] border border-[#E7E4ED]">
                        {{ customer.code }}
                    </span>
                    <span
                        v-if="customer.has_account"
                        class="inline-flex items-center gap-1.5 px-2 sm:px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-[#EAF4FB] text-[#0071BA] border border-[#C8E3F6]"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-[#0071BA]"></span>
                        Con cuenta
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center gap-1.5 px-2 sm:px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-[#F5F4F8] text-[#777386] border border-[#E7E4ED]"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-[#A6A3B2]"></span>
                        Sin cuenta
                    </span>
                </template>

                <template #actions>
                    <button
                        type="button"
                        @click="deleteCustomer"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 text-xs sm:text-sm font-medium text-[#B91C3C] bg-[#FDECF3] border border-[#F6C8DB] rounded-xl hover:bg-[#FADCE8] transition duration-150 cursor-pointer"
                        title="Borrar este cliente"
                    >
                        <Trash2 class="w-3.5 h-3.5" />
                        <span>Borrar</span>
                    </button>

                    <Link
                        v-if="canEdit"
                        :href="route('admin.customers.edit', customer.id)"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-[#1E1545] hover:bg-[#2B1F60] rounded-xl transition duration-150"
                    >
                        <Pencil class="w-3.5 h-3.5" />
                        <span class="sm:hidden">Editar</span>
                        <span class="hidden sm:inline">Editar cliente</span>
                    </Link>

                    <Link
                        :href="route('admin.customers.index')"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 text-xs sm:text-sm font-medium text-[#777386] hover:text-[#211B35] bg-white hover:bg-[#F5F4F8] border border-[#E7E4ED] rounded-xl transition duration-150"
                    >
                        <ArrowLeft class="w-3.5 h-3.5" />
                        <span>Volver</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-6 sm:py-8">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    <!-- COLUMNA PRINCIPAL -->
                    <div class="lg:col-span-7 space-y-6">

                        <!-- 1. Contacto y Envases / Operación y Notas (Azul pálido) -->
                        <section class="bg-white rounded-2xl border border-[#C8E3F6] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#E6F2FC] via-[#EFF6FD] to-[#F7FBFF] border-b border-[#D2E6F7] px-5 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 text-[#0F4C81]">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#C8E3F6] flex items-center justify-center shrink-0">
                                        <UserCheck v-if="customer.has_account" class="w-3.5 h-3.5 text-[#0071BA]" />
                                        <Droplets v-else class="w-3.5 h-3.5 text-[#0071BA]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">
                                        {{ customer.has_account ? 'Contacto y envases' : 'Operación y notas' }}
                                    </h2>
                                </div>

                                <span
                                    v-if="customer.has_account && customer.bottle_type === 'fixed'"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white text-[#0071BA] border border-[#C8E3F6]"
                                >
                                    Fijos · {{ customer.fixed_bottles_count }} envase(s)
                                </span>
                                <span
                                    v-else-if="customer.has_account && customer.bottle_type === 'exchange'"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white text-[#0071BA] border border-[#C8E3F6]"
                                >
                                    Cambio · {{ customer.exchange_bottles_count }} envase(s)
                                </span>
                                <span
                                    v-else-if="customer.has_account"
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-white/80 text-[#777386] border border-[#D2E6F7]"
                                >
                                    Sin envases asignados
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-white text-[#0071BA] border border-[#C8E3F6]"
                                >
                                    Modalidad libre
                                </span>
                            </div>

                            <!-- Cliente CON cuenta -->
                            <div v-if="customer.has_account" class="p-5 sm:p-6 space-y-5">
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Teléfono</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35]">
                                            {{ customer.phone }}
                                            <span v-if="hasValue(customer.secondary_phone)" class="block text-xs text-[#777386] mt-0.5">
                                                Alt: {{ customer.secondary_phone }}
                                            </span>
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Correo electrónico</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35] break-all">
                                            {{ customer.user?.email || customer.email }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Envases de 20L</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35]">
                                            <template v-if="customer.bottle_type === 'fixed'">
                                                {{ customer.fixed_bottles_count }} rotulados (Fijos)
                                            </template>
                                            <template v-else-if="customer.bottle_type === 'exchange'">
                                                {{ customer.exchange_bottles_count }} intercambiables (Cambio)
                                            </template>
                                            <template v-else>
                                                <span class="text-[#777386] font-normal">Sin asignar</span>
                                            </template>
                                        </dd>
                                    </div>

                                    <div v-if="customer.user">
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Acceso a plataforma</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35] flex items-center gap-2">
                                            <span>{{ customer.user.is_active ? 'Activo' : 'Inactivo' }}</span>
                                            <span class="text-[#C8C2D6]">·</span>
                                            <span class="text-xs font-semibold" :class="customer.user.is_verified ? 'text-[#26845B]' : 'text-[#B87A14]'">
                                                {{ customer.user.is_verified ? 'Correo verificado' : 'Sin verificar' }}
                                            </span>
                                        </dd>
                                    </div>
                                </dl>

                                <div v-if="customer.notes" class="pt-4 border-t border-[#F1EFF6]">
                                    <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Notas</dt>
                                    <dd class="mt-1 text-sm text-[#4B475C] leading-relaxed">{{ customer.notes }}</dd>
                                </div>
                            </div>

                            <!-- Cliente SIN cuenta -->
                            <div v-else class="p-5 sm:p-6 space-y-5">
                                <div v-if="hasValue(customer.phone) || hasValue(customer.email)" class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 pb-4 border-b border-[#F1EFF6]">
                                    <div v-if="hasValue(customer.phone)">
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Teléfono</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35]">{{ customer.phone }}</dd>
                                    </div>
                                    <div v-if="hasValue(customer.email)">
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Correo</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35] break-all">{{ customer.email }}</dd>
                                    </div>
                                </div>

                                <div>
                                    <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Notas de reparto</dt>
                                    <dd v-if="customer.notes" class="mt-1.5 text-sm text-[#211B35] leading-relaxed">
                                        {{ customer.notes }}
                                    </dd>
                                    <dd v-else class="mt-1.5 text-sm text-[#9B96AA]">
                                        Sin notas registradas.
                                    </dd>
                                </div>

                                <p class="text-xs text-[#777386] pt-1">
                                    Sin límite previo de envases; acepta Fijos o Cambio en pedidos al paso.
                                </p>
                            </div>
                        </section>

                        <!-- 2. Domicilio de Entrega (Verde pálido) -->
                        <section class="bg-white rounded-2xl border border-[#C3E5D3] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#E6F5ED] via-[#EFF9F4] to-[#F7FCFA] border-b border-[#CBE8D9] px-5 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 text-[#1B5E42]">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#BBE4CE] flex items-center justify-center shrink-0">
                                        <MapPin class="w-3.5 h-3.5 text-[#26845B]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Domicilio de entrega</h2>
                                    <span
                                        v-if="customer.address"
                                        class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full border"
                                        :class="customer.address.is_hocaba ? 'bg-white text-[#26845B] border-[#BBE4CE]' : 'bg-[#FEF6E7] text-[#B87A14] border-[#F5DFB5]'"
                                    >
                                        {{ customer.address.zone_label }}
                                    </span>
                                </div>

                                <span v-if="customer.has_account" class="text-xs text-[#2E6B52] font-medium">
                                    Gestionado por el cliente
                                </span>

                                <div v-else-if="canEdit && customer.address" class="flex items-center gap-2">
                                    <Link
                                        :href="route('admin.customers.addresses.edit', [customer.id, customer.address.id])"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-[#1B5E42] bg-white hover:bg-[#F5F4F8] border border-[#BBE4CE] rounded-lg transition"
                                    >
                                        <Pencil class="w-3 h-3 text-[#26845B]" />
                                        <span>Editar</span>
                                    </Link>
                                    <button
                                        type="button"
                                        @click="deleteAddress(customer.address)"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-[#B91C3C] bg-[#FDECF3] hover:bg-[#FADCE8] border border-[#F6C8DB] rounded-lg transition cursor-pointer"
                                    >
                                        <Trash2 class="w-3 h-3" />
                                        <span>Eliminar</span>
                                    </button>
                                </div>

                                <Link
                                    v-else-if="canEdit && !customer.address"
                                    :href="route('admin.customers.addresses.create', customer.id)"
                                    class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold text-white bg-[#26845B] hover:bg-[#1F6D4B] rounded-lg transition"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    <span>Registrar domicilio</span>
                                </Link>
                            </div>

                            <div v-if="customer.address" class="p-5 sm:p-6 space-y-4">
                                <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-6 gap-y-4">
                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Calle y número</dt>
                                        <dd class="mt-1 text-sm font-semibold text-[#211B35]">
                                            {{ customer.address.street_and_number }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Municipio</dt>
                                        <dd class="mt-1 text-sm text-[#211B35]">
                                            {{ customer.address.municipality }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Zona</dt>
                                        <dd class="mt-1 text-sm text-[#211B35]">
                                            {{ customer.address.zone_label }}
                                        </dd>
                                    </div>
                                </dl>

                                <div class="pt-4 border-t border-[#F1EFF6]">
                                    <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Referencias</dt>
                                    <dd class="mt-1 text-sm text-[#4B475C] leading-relaxed">
                                        {{ customer.address.reference || 'Sin referencias registradas.' }}
                                    </dd>
                                </div>
                            </div>

                            <div v-else class="p-5 sm:p-6 text-sm text-[#9B96AA]">
                                Sin domicilio registrado.
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA LATERAL -->
                    <div class="lg:col-span-5 space-y-6">

                        <!-- 3. Estado de Cuenta y Adeudos (Naranja pálido) -->
                        <section v-if="debtSummary" class="bg-white rounded-2xl border border-[#F5D9BA] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#FFF0DF] via-[#FFF6EB] to-[#FFFAF4] border-b border-[#F6DEC3] px-5 sm:px-6 py-3 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 text-[#8A460D]">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#F3D1AD] flex items-center justify-center shrink-0">
                                        <Wallet class="w-3.5 h-3.5 text-[#C25E0A]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Estado de cuenta</h2>
                                </div>
                                <span
                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                    :class="debtSummary.pending_bottles > 0
                                        ? (debtSummary.traffic_light?.color === 'red' ? 'bg-[#FDECF3] text-[#B91C3C] border-[#F6C8DB]' : 'bg-white text-[#B87A14] border-[#F3D1AD]')
                                        : 'bg-[#E8F5EE] text-[#26845B] border-[#BBE4CE]'"
                                >
                                    {{ debtSummary.traffic_light?.label || 'Al día' }}
                                </span>
                            </div>

                            <div class="p-5 sm:p-6">
                                <div class="flex flex-wrap items-center justify-between gap-4">
                                    <div>
                                        <p class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Saldo pendiente</p>
                                        <p class="mt-1 text-2xl font-bold text-[#211B35] tabular-nums tracking-tight">
                                            ${{ Number(debtSummary.pending_amount || 0).toFixed(2) }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-[#777386]">
                                            {{ debtSummary.pending_bottles }} botellón(es) por liquidar
                                        </p>
                                    </div>

                                    <Link
                                        v-if="debtSummary.pending_bottles > 0"
                                        :href="route('admin.debt.index', { customer_id: customer.id, q: customer.nickname || customer.name || customer.code })"
                                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#26845B] hover:bg-[#1F6D4B] text-white transition"
                                    >
                                        <Coins class="w-3.5 h-3.5" />
                                        <span>Cobrar adeudo</span>
                                    </Link>
                                </div>

                                <!-- Cargos pendientes -->
                                <div v-if="debtSummary.charges && debtSummary.charges.length > 0" class="mt-5 pt-4 border-t border-[#F1EFF6]">
                                    <h3 class="text-[11px] font-medium uppercase tracking-wider text-[#777386] mb-2.5">
                                        Cargos pendientes
                                    </h3>
                                    <div class="divide-y divide-[#F5F4F8] text-xs">
                                        <div
                                            v-for="ch in debtSummary.charges"
                                            :key="ch.id"
                                            class="py-2 first:pt-0 last:pb-0 flex items-center justify-between gap-2"
                                        >
                                            <div>
                                                <span class="font-mono font-semibold text-[#211B35]">{{ ch.order_folio }}</span>
                                                <span class="text-[#777386] ml-2">{{ ch.date }}</span>
                                            </div>
                                            <span class="font-semibold text-[#B91C3C] tabular-nums">
                                                {{ ch.unpaid_units }} u. · ${{ Number(ch.remaining_amount || 0).toFixed(2) }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Últimos abonos -->
                                <div v-if="debtSummary.recent_payments && debtSummary.recent_payments.length > 0" class="mt-5 pt-4 border-t border-[#F1EFF6]">
                                    <h3 class="text-[11px] font-medium uppercase tracking-wider text-[#777386] mb-2.5">
                                        Últimos abonos
                                    </h3>
                                    <div class="divide-y divide-[#F5F4F8] text-xs">
                                        <div
                                            v-for="pay in debtSummary.recent_payments"
                                            :key="pay.id"
                                            class="py-2 first:pt-0 last:pb-0 flex items-start justify-between gap-2"
                                        >
                                            <div>
                                                <span class="font-semibold text-[#211B35]">${{ Number(pay.amount || 0).toFixed(2) }}</span>
                                                <span class="text-[#26845B] font-medium ml-1">({{ pay.bottles_count }} u.)</span>
                                                <span v-if="pay.covered_folios?.length" class="font-mono text-[#0071BA] ml-1.5">{{ pay.covered_folios.join(', ') }}</span>
                                                <span class="block text-[11px] text-[#777386] mt-0.5">{{ pay.date }} · {{ pay.received_by }}</span>
                                            </div>
                                            <span v-if="pay.notes" class="text-[11px] text-[#777386] truncate max-w-[140px]">{{ pay.notes }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <!-- 4. Metadatos compactos (Rosa pálido) -->
                        <section class="bg-white rounded-2xl border border-[#F5CEDD] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#FDE9F1] via-[#FEF1F6] to-[#FFF8FB] px-5 sm:px-6 py-3 border-b border-[#F6D3E1] flex items-center gap-2.5 text-[#8F1D47]">
                                <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#F3C5D7] flex items-center justify-center shrink-0">
                                    <IdCard class="w-3.5 h-3.5 text-[#C8235D]" />
                                </div>
                                <h2 class="text-xs font-semibold uppercase tracking-wider">Datos del registro</h2>
                            </div>
                            <dl class="px-5 py-4 sm:px-6 divide-y divide-[#F5F4F8] text-xs">
                                <div class="py-2.5 first:pt-0 flex items-center justify-between gap-4">
                                    <dt class="text-[#777386]">Código de cliente</dt>
                                    <dd class="font-mono font-semibold text-[#211B35]">{{ customer.code }}</dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-4">
                                    <dt class="text-[#777386]">Tipo de ficha</dt>
                                    <dd class="font-medium text-[#211B35]">{{ customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}</dd>
                                </div>
                                <div class="py-2.5 last:pb-0 flex items-center justify-between gap-4">
                                    <dt class="text-[#777386]">Fecha de alta</dt>
                                    <dd class="text-[#211B35]">{{ customer.created_at }}</dd>
                                </div>
                            </dl>
                        </section>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
