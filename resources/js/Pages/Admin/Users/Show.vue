<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmAction } from '@/utils/swal';
import {
    ArrowLeft,
    ArrowUpRight,
    Ban,
    CalendarDays,
    CheckCircle2,
    Clock,
    Droplets,
    IdCard,
    Lock,
    Mail,
    MapPin,
    Pencil,
    Phone,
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
            return 'bg-[#4F46E5] text-white';
        case 'Administrador':
            return 'bg-[#0B1F3A] text-white';
        case 'Repartidor':
            return 'bg-[#10B981] text-white';
        case 'Operador Planta':
            return 'bg-[#0891B2] text-white';
        case 'Cliente':
            return 'bg-[#2B95E0] text-white';
        default:
            return 'bg-[#475569] text-white';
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
                accent="indigo"
                compact-mobile
                stack-actions-on-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Personal', href: route('admin.users.index') },
                    { label: user.name },
                ]"
            >
                <template #badges>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold"
                        :class="getRoleBadgeClass(user.primary_role)"
                    >
                        {{ user.primary_role }}
                    </span>

                    <span
                        v-if="user.is_active"
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold bg-[#10B981] text-white"
                    >
                        Activa
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold bg-[#C91F47] text-white"
                    >
                        Inactiva
                    </span>
                </template>

                <template #actions>
                    <button
                        v-if="canEdit && user.primary_role !== 'Cliente'"
                        @click="handleToggleStatus"
                        type="button"
                        :disabled="isSelf"
                        :title="isSelf ? 'No puedes desactivar tu propia cuenta' : (user.is_active ? 'Desactivar cuenta de usuario' : 'Activar cuenta de usuario')"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs sm:text-sm font-bold text-white rounded-full shadow-sm transition duration-150 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="user.is_active
                            ? 'bg-[#C91F47] hover:bg-[#A8163A]'
                            : 'bg-[#10B981] hover:bg-[#059669]'"
                    >
                        <Ban v-if="user.is_active" class="w-3.5 h-3.5" />
                        <CheckCircle2 v-else class="w-3.5 h-3.5" />
                        <span>{{ user.is_active ? 'Desactivar' : 'Activar' }}</span>
                    </button>

                    <Link
                        v-if="canEdit"
                        :href="route('admin.users.edit', user.id)"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs sm:text-sm font-bold text-white bg-[#4F46E5] hover:bg-[#4338CA] rounded-full shadow-sm transition duration-150"
                    >
                        <Pencil class="w-3.5 h-3.5" />
                        <span>Editar</span>
                    </Link>

                    <Link
                        :href="route('admin.users.index')"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs sm:text-sm font-bold text-[#0B1F3A] bg-white hover:bg-[#F4F9FD] border border-[#BFD6EC] rounded-full transition duration-150"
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

                        <!-- 1. Datos de cuenta (compacto, sin duplicar badges del header) -->
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-4 sm:px-5 py-3.5 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-[#0B1F3A] text-white flex items-center justify-center shrink-0">
                                        <ShieldCheck class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A] truncate">Datos generales</h2>
                                </div>

                                <span
                                    v-if="user.is_position_fixed"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#0B1F3A] text-white shrink-0"
                                >
                                    <Lock class="w-3 h-3" />
                                    <span>Puesto fijo</span>
                                </span>
                            </div>

                            <dl class="px-4 sm:px-5 divide-y divide-[#E2EEF9] text-xs sm:text-sm">
                                <div class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Correo</dt>
                                    <dd class="font-bold text-[#0B1F3A] break-all text-right">{{ user.email }}</dd>
                                </div>

                                <div class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Verificación</dt>
                                    <dd class="text-right">
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold text-white"
                                            :class="user.is_verified ? 'bg-[#10B981]' : 'bg-[#D97706]'"
                                        >
                                            <CheckCircle2 v-if="user.is_verified" class="w-3 h-3" />
                                            <Clock v-else class="w-3 h-3" />
                                            <span>{{ user.is_verified ? 'Verificado' : 'Pendiente' }}</span>
                                        </span>
                                    </dd>
                                </div>

                                <div class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Tipo</dt>
                                    <dd class="font-bold text-[#0B1F3A]">
                                        {{ user.customer ? 'Cliente en plataforma' : 'Personal interno' }}
                                    </dd>
                                </div>

                                <div class="py-2.5 flex items-center justify-between gap-4 text-[11px] text-[#5A7490]">
                                    <span class="font-semibold">Alta · Actualizado</span>
                                    <span class="font-bold text-[#3A5470] tabular-nums text-right">{{ user.created_at }}</span>
                                </div>
                            </dl>
                        </section>

                        <!-- 2. Perfil de Cliente Vinculado (compacto) -->
                        <section v-if="user.customer" class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-4 sm:px-5 py-3.5 border-b border-[#E2EEF9] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                                        <UserRound class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A] truncate">Ficha de cliente</h2>
                                    <span class="text-[10.5px] font-bold px-2 py-0.5 rounded-full bg-[#0B1F3A] text-white tabular-nums shrink-0">
                                        {{ user.customer.code }}
                                    </span>
                                </div>

                                <Link
                                    :href="route('admin.customers.show', user.customer.id)"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold text-white bg-[#4F46E5] hover:bg-[#4338CA] rounded-full shadow-sm transition shrink-0"
                                >
                                    <span>Ver ficha</span>
                                    <ArrowUpRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <dl class="px-4 sm:px-5 divide-y divide-[#E2EEF9] text-xs sm:text-sm">
                                <div class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Teléfono</dt>
                                    <dd class="font-bold text-[#0B1F3A] tabular-nums text-right">{{ user.customer.phone || 'No registrado' }}</dd>
                                </div>
                                <div v-if="user.customer.nickname" class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Apodo</dt>
                                    <dd class="font-bold text-[#0B1F3A] text-right">"{{ user.customer.nickname }}"</dd>
                                </div>
                                <div class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Envases 20 L</dt>
                                    <dd class="font-bold text-[#0B1F3A] text-right">{{ bottleSummary(user.customer) }}</dd>
                                </div>
                                <div class="py-3 flex items-center justify-between gap-4">
                                    <dt class="text-[#5A7490] font-semibold shrink-0">Domicilio</dt>
                                    <dd class="font-semibold text-right" :class="user.customer.has_address ? 'text-[#0B1F3A]' : 'text-[#5A7490]'">
                                        {{ user.customer.address_summary || (user.customer.has_address ? 'Registrado' : 'Sin domicilio') }}
                                    </dd>
                                </div>
                            </dl>
                        </section>
                    </div>

                    <!-- COLUMNA LATERAL (solo si tiene perfil de cliente) -->
                    <div v-if="user.customer" class="lg:col-span-5 space-y-4 sm:space-y-5">
                        <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                            <div class="px-4 sm:px-5 py-3.5 border-b border-[#E2EEF9] flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0">
                                    <ShoppingBag class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">Actividad</h2>
                            </div>

                            <div class="p-4 sm:p-5 grid grid-cols-2 gap-3">
                                <div class="rounded-2xl bg-[#0B1F3A] text-white p-4">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-white/75">Pedidos</p>
                                    <p class="mt-1.5 text-2xl font-extrabold text-white tabular-nums" style="font-family: 'Outfit', sans-serif;">
                                        {{ user.customer.orders_count ?? 0 }}
                                    </p>
                                </div>
                                <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-4">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#2B95E0]">Envases</p>
                                    <p class="mt-1.5 text-2xl font-extrabold text-[#0B1F3A] tabular-nums" style="font-family: 'Outfit', sans-serif;">
                                        {{ user.customer.total_bottles }}
                                    </p>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
