<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmAction } from '@/utils/swal';
import {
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
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold border"
                        :class="getRoleBadgeClass(user.primary_role)"
                    >
                        {{ user.primary_role }}
                    </span>

                    <span
                        v-if="user.is_active"
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-[#EEF8EF] text-[#2F7D39] border border-[#CBE6CF]"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-[#4BAF58]"></span>
                        Cuenta Activa
                    </span>
                    <span
                        v-else
                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold bg-[#FDECF2] text-[#C93266] border border-[#F9C4D6]"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-[#F45288]"></span>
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
                        class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl border transition duration-150 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        :class="user.is_active
                            ? 'text-[#C93266] bg-[#FDECF2] border-[#F9C4D6] hover:bg-[#FCE0EA]'
                            : 'text-[#2F7D39] bg-[#EEF8EF] border-[#CBE6CF] hover:bg-[#E1F3E3]'"
                    >
                        <Ban v-if="user.is_active" class="w-3.5 h-3.5" />
                        <CheckCircle2 v-else class="w-3.5 h-3.5" />
                        <span>{{ user.is_active ? 'Desactivar' : 'Activar' }}</span>
                    </button>

                    <Link
                        v-if="canEdit"
                        :href="route('admin.users.edit', user.id)"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2 text-xs sm:text-sm font-semibold text-white bg-[#5F5DC4] hover:bg-[#4E4CB0] rounded-xl shadow-sm transition duration-150"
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

                        <!-- 1. Cuenta y Acceso -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                        <ShieldCheck class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Cuenta y acceso</h2>
                                </div>

                                <span
                                    v-if="user.is_position_fixed"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4F3F8] text-[#6B677C] border border-[#E4E1EE]"
                                >
                                    <Lock class="w-3 h-3" />
                                    <span>Puesto fijo</span>
                                </span>
                            </div>

                            <div class="p-5 sm:p-6">
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">
                                            <Mail class="w-3.5 h-3.5 text-[#598FEF]" />
                                            <span>Correo de acceso</span>
                                        </dt>
                                        <dd class="mt-1.5 text-sm font-semibold text-[#1E1545] break-all">
                                            {{ user.email }}
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">Verificación de correo</dt>
                                        <dd class="mt-1.5">
                                            <div v-if="user.is_verified" class="space-y-1">
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#EEF8EF] text-[#2F7D39] border border-[#CBE6CF]">
                                                    <CheckCircle2 class="w-3.5 h-3.5 shrink-0" />
                                                    <span>Verificado</span>
                                                </span>
                                                <p v-if="user.email_verified_at" class="text-[11px] text-[#7D7890] tabular-nums">
                                                    {{ user.email_verified_at }}
                                                </p>
                                            </div>
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#FFEED1] text-[#9A5508] border border-[#F3DFC2]"
                                            >
                                                <Clock class="w-3.5 h-3.5 shrink-0" />
                                                <span>Pendiente de verificación</span>
                                            </span>
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">Rol asignado</dt>
                                        <dd class="mt-2">
                                            <span
                                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border"
                                                :class="getRoleBadgeClass(user.primary_role)"
                                            >
                                                {{ user.primary_role }}
                                            </span>
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">Acceso al sistema</dt>
                                        <dd class="mt-2">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold border"
                                                :class="user.is_active
                                                    ? 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]'
                                                    : 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]'"
                                            >
                                                <span
                                                    class="w-1.5 h-1.5 rounded-full"
                                                    :class="user.is_active ? 'bg-[#4BAF58]' : 'bg-[#F45288]'"
                                                ></span>
                                                <span>{{ user.is_active ? 'Habilitado' : 'Bloqueado' }}</span>
                                            </span>
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </section>

                        <!-- 2. Perfil de Cliente Vinculado -->
                        <section v-if="user.customer" class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-xl bg-[#DCF6F6] text-[#089D9B] flex items-center justify-center shrink-0">
                                        <UserRound class="w-4 h-4" />
                                    </div>
                                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Perfil de cliente</h2>
                                    <span class="text-[11px] font-bold tracking-wide px-2.5 py-0.5 rounded-lg bg-[#F4F3F8] text-[#1E1545] border border-[#E4E1EE]">
                                        {{ user.customer.code }}
                                    </span>
                                </div>

                                <Link
                                    :href="route('admin.customers.show', user.customer.id)"
                                    class="inline-flex items-center gap-1 px-3 py-1 text-xs font-semibold text-[#5F5DC4] bg-[#ECECFB]/70 hover:bg-[#ECECFB] border border-[#DCD9F4] rounded-lg transition"
                                >
                                    <span>Ver ficha</span>
                                    <ArrowUpRight class="w-3.5 h-3.5" />
                                </Link>
                            </div>

                            <div class="p-5 sm:p-6">
                                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">
                                            <Phone class="w-3.5 h-3.5 text-[#089D9B]" />
                                            <span>Teléfono</span>
                                        </dt>
                                        <dd class="mt-1.5 text-sm font-semibold text-[#1E1545] tabular-nums">
                                            {{ user.customer.phone || 'No registrado' }}
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">Apodo</dt>
                                        <dd class="mt-1.5 text-sm font-semibold text-[#1E1545]">
                                            {{ user.customer.nickname ? `"${user.customer.nickname}"` : 'Sin apodo' }}
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">
                                            <Droplets class="w-3.5 h-3.5 text-[#598FEF]" />
                                            <span>Envases de 20L</span>
                                        </dt>
                                        <dd class="mt-1.5 text-sm font-semibold text-[#1E1545]">
                                            {{ bottleSummary(user.customer) }}
                                        </dd>
                                    </div>

                                    <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                        <dt class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">
                                            <MapPin class="w-3.5 h-3.5 text-[#4BAF58]" />
                                            <span>Domicilio</span>
                                        </dt>
                                        <dd class="mt-1.5 text-sm font-semibold" :class="user.customer.has_address ? 'text-[#1E1545]' : 'text-[#9B96AA]'">
                                            {{ user.customer.address_summary || (user.customer.has_address ? 'Domicilio registrado' : 'Sin domicilio registrado') }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        </section>
                    </div>

                    <!-- COLUMNA LATERAL -->
                    <div class="lg:col-span-5 space-y-6">

                        <!-- 3. Actividad de Cliente -->
                        <section v-if="user.customer" class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#FFEED1] text-[#E88300] flex items-center justify-center shrink-0">
                                    <ShoppingBag class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Resumen del cliente</h2>
                            </div>

                            <div class="p-5 sm:p-6 grid grid-cols-2 gap-3.5">
                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-4">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#7D7890]">Pedidos realizados</p>
                                    <p class="mt-1.5 text-2xl font-extrabold text-[#1E1545] tabular-nums">
                                        {{ user.customer.orders_count ?? 0 }}
                                    </p>
                                </div>
                                <div class="rounded-xl bg-[#EEF4FE]/65 border border-[#D4E3FD] p-4">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#3B76DF]">Envases registrados</p>
                                    <p class="mt-1.5 text-2xl font-extrabold text-[#598FEF] tabular-nums">
                                        {{ user.customer.total_bottles }}
                                    </p>
                                </div>
                            </div>
                        </section>

                        <!-- 4. Datos del Registro -->
                        <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                            <div class="px-5 sm:px-6 py-3.5 border-b border-[#F0EEF7] flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#FDECF2] text-[#F45288] flex items-center justify-center shrink-0">
                                    <IdCard class="w-4 h-4" />
                                </div>
                                <h2 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Datos del registro</h2>
                            </div>

                            <dl class="p-5 sm:p-6 space-y-2.5 text-xs">
                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] px-3.5 py-2.5 flex items-center justify-between gap-4">
                                    <dt class="font-semibold text-[#6B677C]">Tipo de usuario</dt>
                                    <dd>
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                            :class="user.customer
                                                ? 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]'
                                                : 'bg-[#ECECFB] text-[#5F5DC4] border-[#DCD9F4]'"
                                        >
                                            {{ user.customer ? 'Cliente en plataforma' : 'Personal interno' }}
                                        </span>
                                    </dd>
                                </div>
                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] px-3.5 py-2.5 flex items-center justify-between gap-4">
                                    <dt class="flex items-center gap-1.5 font-semibold text-[#6B677C]">
                                        <CalendarDays class="w-3.5 h-3.5 text-[#8A859D]" />
                                        <span>Fecha de registro</span>
                                    </dt>
                                    <dd class="font-semibold text-[#1E1545] tabular-nums">{{ user.created_at }}</dd>
                                </div>
                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] px-3.5 py-2.5 flex items-center justify-between gap-4">
                                    <dt class="flex items-center gap-1.5 font-semibold text-[#6B677C]">
                                        <Clock class="w-3.5 h-3.5 text-[#8A859D]" />
                                        <span>Última actualización</span>
                                    </dt>
                                    <dd class="font-semibold text-[#1E1545] tabular-nums">{{ user.updated_at }}</dd>
                                </div>
                            </dl>
                        </section>

                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
