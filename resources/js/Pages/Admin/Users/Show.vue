<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmAction } from '@/utils/swal';
import {
    ArrowLeft,
    ArrowUpRight,
    Ban,
    CheckCircle2,
    Clock,
    IdCard,
    Pencil,
    ShieldCheck,
    ShoppingBag,
    UserRound,
} from 'lucide-vue-next';

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
    canEdit: {
        type: Boolean,
        default: true,
    },
    isSelf: {
        type: Boolean,
        default: false,
    },
});

const getRoleBadgeClass = (roleName) => {
    switch (roleName) {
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

const bottleSummary = (customer) => {
    if (customer.fixed_bottles_count > 0) {
        return `${customer.fixed_bottles_count} Fijos (rotulados)`;
    }
    if (customer.exchange_bottles_count > 0) {
        return `${customer.exchange_bottles_count} de Cambio`;
    }
    return 'Sin envases asignados';
};

const handleToggleStatus = async () => {
    const isActive = props.user.is_active;
    const confirmed = await confirmAction({
        title: isActive ? '¿Desactivar cuenta?' : '¿Activar cuenta?',
        text: isActive
            ? `¿Confirmas que deseas desactivar la cuenta de ${props.user.name}? El usuario perderá el acceso inmediato al sistema.`
            : `¿Deseas activar nuevamente la cuenta de ${props.user.name}?`,
        confirmText: isActive ? 'Sí, desactivar' : 'Sí, activar',
        icon: 'warning',
        danger: isActive,
    });

    if (confirmed) {
        router.patch(route('admin.users.toggle-status', props.user.id), {}, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head :title="`Usuario · ${user.name}`" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                :title="user.name"
                icon="fa-solid fa-user"
                accent="purple"
                compact-mobile
                stack-actions-on-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Usuarios', href: route('admin.users.index') },
                    { label: user.name },
                ]"
            >
                <template #badges>
                    <span
                        class="inline-flex items-center px-2 sm:px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold border"
                        :class="getRoleBadgeClass(user.primary_role)"
                    >
                        {{ user.primary_role }}
                    </span>

                    <span
                        v-if="user.is_active"
                        class="inline-flex items-center gap-1.5 px-2 sm:px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-[#E8F5EE] text-[#26845B] border border-[#BBE4CE]"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-[#26845B]"></span>
                        Cuenta Activa
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center gap-1.5 px-2 sm:px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-[#FDECF3] text-[#B91C3C] border border-[#F6C8DB]"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-[#D9266F]"></span>
                        Cuenta Inactiva
                    </span>
                </template>

                <template #actions>
                    <button
                        v-if="canEdit && user.primary_role !== 'Cliente'"
                        @click="handleToggleStatus"
                        type="button"
                        :disabled="isSelf"
                        :title="isSelf ? 'No puedes desactivar tu propia cuenta' : (user.is_active ? 'Desactivar cuenta de usuario' : 'Activar cuenta de usuario')"
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 text-xs sm:text-sm font-medium rounded-xl border transition duration-150 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="user.is_active ? 'text-[#B91C3C] bg-[#FDECF3] border-[#F6C8DB] hover:bg-[#FADCE8]' : 'text-[#26845B] bg-[#E8F5EE] border-[#BBE4CE] hover:bg-[#D9EFE2]'"
                    >
                        <Ban v-if="user.is_active" class="w-3.5 h-3.5" />
                        <CheckCircle2 v-else class="w-3.5 h-3.5" />
                        <span>{{ user.is_active ? 'Desactivar' : 'Activar' }}</span>
                    </button>

                    <Link
                        v-if="canEdit"
                        :href="route('admin.users.edit', user.id)"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-[#1E1545] hover:bg-[#2B1F60] rounded-xl transition duration-150"
                    >
                        <Pencil class="w-3.5 h-3.5" />
                        <span>Editar</span>
                    </Link>

                    <Link
                        :href="route('admin.users.index')"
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

                        <!-- 1. Cuenta y Acceso (Azul pálido) -->
                        <section class="bg-white rounded-2xl border border-[#C8E3F6] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#E6F2FC] via-[#EFF6FD] to-[#F7FBFF] border-b border-[#D2E6F7] px-5 sm:px-6 py-3 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 text-[#0F4C81]">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#C8E3F6] flex items-center justify-center shrink-0">
                                        <ShieldCheck class="w-3.5 h-3.5 text-[#0071BA]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Cuenta y acceso</h2>
                                </div>
                            </div>

                            <div class="p-5 sm:p-6">
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5">
                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Correo de acceso</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35] break-all">
                                            {{ user.email }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Verificación de correo</dt>
                                        <dd class="mt-1">
                                            <span
                                                v-if="user.is_verified"
                                                class="inline-flex items-center gap-1.5 text-sm font-medium text-[#26845B]"
                                            >
                                                <CheckCircle2 class="w-4 h-4 shrink-0" />
                                                <span>Verificado ({{ user.email_verified_at }})</span>
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1.5 text-sm font-medium text-[#B87A14]"
                                            >
                                                <Clock class="w-4 h-4 shrink-0" />
                                                <span>Pendiente de verificación</span>
                                            </span>
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Rol asignado</dt>
                                        <dd class="mt-1.5">
                                            <span
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                                :class="getRoleBadgeClass(user.primary_role)"
                                            >
                                                {{ user.primary_role }}
                                            </span>
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Acceso al sistema</dt>
                                        <dd class="mt-1 text-sm font-medium" :class="user.is_active ? 'text-[#26845B]' : 'text-[#B91C3C]'">
                                            {{ user.is_active ? 'Habilitado' : 'Bloqueado' }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </section>

                        <!-- 2. Perfil de Cliente Vinculado (Verde pálido) -->
                        <section v-if="user.customer" class="bg-white rounded-2xl border border-[#C3E5D3] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#E6F5ED] via-[#EFF9F4] to-[#F7FCFA] border-b border-[#CBE8D9] px-5 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 text-[#1B5E42]">
                                    <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#BBE4CE] flex items-center justify-center shrink-0">
                                        <UserRound class="w-3.5 h-3.5 text-[#26845B]" />
                                    </div>
                                    <h2 class="text-xs font-semibold uppercase tracking-wider">Perfil de cliente</h2>
                                    <span class="text-[11px] font-mono font-semibold px-2 py-0.5 rounded-md bg-white text-[#1B5E42] border border-[#BBE4CE]">
                                        {{ user.customer.code }}
                                    </span>
                                </div>

                                <Link
                                    :href="route('admin.customers.show', user.customer.id)"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold text-[#1B5E42] bg-white hover:bg-[#F5F4F8] border border-[#BBE4CE] rounded-lg transition"
                                >
                                    <span>Ver ficha</span>
                                    <ArrowUpRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div class="p-5 sm:p-6">
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5">
                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Teléfono</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35]">
                                            {{ user.customer.phone || 'No registrado' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Apodo</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35]">
                                            {{ user.customer.nickname ? `"${user.customer.nickname}"` : 'Sin apodo' }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Envases de 20L</dt>
                                        <dd class="mt-1 text-sm font-medium text-[#211B35]">
                                            {{ bottleSummary(user.customer) }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Domicilio</dt>
                                        <dd class="mt-1 text-sm font-medium" :class="user.customer.has_address ? 'text-[#211B35]' : 'text-[#9B96AA]'">
                                            {{ user.customer.address_summary || (user.customer.has_address ? 'Domicilio registrado' : 'Sin domicilio registrado') }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA LATERAL -->
                    <div class="lg:col-span-5 space-y-6">

                        <!-- 3. Actividad de Cliente (Naranja pálido) -->
                        <section v-if="user.customer" class="bg-white rounded-2xl border border-[#F5D9BA] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#FFF0DF] via-[#FFF6EB] to-[#FFFAF4] border-b border-[#F6DEC3] px-5 sm:px-6 py-3 flex items-center gap-2.5 text-[#8A460D]">
                                <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#F3D1AD] flex items-center justify-center shrink-0">
                                    <ShoppingBag class="w-3.5 h-3.5 text-[#C25E0A]" />
                                </div>
                                <h2 class="text-xs font-semibold uppercase tracking-wider">Resumen del cliente</h2>
                            </div>

                            <div class="p-5 sm:p-6 flex items-center justify-between gap-4">
                                <div>
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Pedidos realizados</p>
                                    <p class="mt-1 text-2xl font-bold text-[#211B35] tabular-nums">
                                        {{ user.customer.orders_count ?? 0 }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-[11px] font-medium uppercase tracking-wider text-[#777386]">Envases registrados</p>
                                    <p class="mt-1 text-2xl font-bold text-[#0071BA] tabular-nums">
                                        {{ user.customer.total_bottles }}
                                    </p>
                                </div>
                            </div>
                        </section>

                        <!-- 4. Datos del Registro (Rosa pálido) -->
                        <section class="bg-white rounded-2xl border border-[#F5CEDD] overflow-hidden">
                            <div class="bg-gradient-to-r from-[#FDE9F1] via-[#FEF1F6] to-[#FFF8FB] px-5 sm:px-6 py-3 border-b border-[#F6D3E1] flex items-center gap-2.5 text-[#8F1D47]">
                                <div class="w-7 h-7 rounded-lg bg-white/85 border border-[#F3C5D7] flex items-center justify-center shrink-0">
                                    <IdCard class="w-3.5 h-3.5 text-[#C8235D]" />
                                </div>
                                <h2 class="text-xs font-semibold uppercase tracking-wider">Datos del registro</h2>
                            </div>

                            <dl class="px-5 py-4 sm:px-6 divide-y divide-[#F5F4F8] text-xs">
                                <div class="py-2.5 first:pt-0 flex items-center justify-between gap-4">
                                    <dt class="text-[#777386]">Tipo de usuario</dt>
                                    <dd class="font-medium text-[#211B35]">
                                        {{ user.customer ? 'Cliente en plataforma' : 'Personal interno' }}
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-4">
                                    <dt class="text-[#777386]">Fecha de registro</dt>
                                    <dd class="text-[#211B35]">{{ user.created_at }}</dd>
                                </div>
                                <div class="py-2.5 last:pb-0 flex items-center justify-between gap-4">
                                    <dt class="text-[#777386]">Última actualización</dt>
                                    <dd class="text-[#211B35]">{{ user.updated_at }}</dd>
                                </div>
                            </dl>
                        </section>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
