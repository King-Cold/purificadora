<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { confirmAction } from '@/utils/swal';
import {
    Search,
    X,
    Mail,
    Calendar,
    Eye,
    Pencil,
    Ban,
    CheckCircle2,
    UserX,
    Loader2,
} from 'lucide-vue-next';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            role: 'all',
            status: 'all',
        }),
    },
    availableRoles: {
        type: Array,
        default: () => [],
    },
    totalUsersCount: {
        type: Number,
        default: 0,
    },
});

const search = ref(props.filters.search || '');
const role = ref(props.filters.role || 'all');
const status = ref(props.filters.status || 'all');
const isLoading = ref(false);

let searchTimeout = null;

const applyFilters = () => {
    isLoading.value = true;
    router.get(
        route('admin.users.index'),
        {
            search: search.value || undefined,
            role: role.value !== 'all' ? role.value : undefined,
            status: status.value !== 'all' ? status.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onFinish: () => {
                isLoading.value = false;
            },
        }
    );
};

// Debounce para búsqueda por texto
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 350);
});

// Filtro inmediato al cambiar rol o estado
watch([role, status], () => {
    applyFilters();
});

const resetFilters = () => {
    search.value = '';
    role.value = 'all';
    status.value = 'all';
    applyFilters();
};

const hasActiveFilters = () => {
    return Boolean(search.value || (role.value && role.value !== 'all') || (status.value && status.value !== 'all'));
};

const getRoleBadgeClass = (roleName) => {
    switch (roleName) {
        case 'Super Admin':
            return 'bg-[#F3E8FF] text-[#6B21A8] border-[#E9D5FF] font-semibold';
        case 'Administrador':
            return 'bg-[#EFF6FF] text-[#1D4ED8] border-[#DBEAFE] font-semibold';
        case 'Repartidor':
            return 'bg-[#FEF3C7] text-[#B45309] border-[#FDE68A] font-semibold';
        case 'Operador Planta':
            return 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0] font-semibold';
        case 'Cliente':
            return 'bg-[#EFF6FF] text-[#1D4ED8] border-[#DBEAFE] font-medium';
        default:
            return 'bg-[#F4F3F8] text-[#747181] border-[#E7E4ED] font-medium';
    }
};

const getRoleAvatarClasses = (roleName) => {
    switch (roleName) {
        case 'Super Admin':
            return 'bg-[#F3E8FF] text-[#6B21A8] border-[#E9D5FF]';
        case 'Administrador':
            return 'bg-[#EFF6FF] text-[#1D4ED8] border-[#DBEAFE]';
        case 'Repartidor':
            return 'bg-[#FEF3C7] text-[#B45309] border-[#FDE68A]';
        case 'Operador Planta':
            return 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]';
        default:
            return 'bg-[#F4F3F8] text-[#1E1545] border-[#E7E4ED]';
    }
};

const getInitials = (name) => {
    if (!name || typeof name !== 'string') return 'U';
    const clean = name.trim();
    if (!clean) return 'U';
    const parts = clean.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return clean.slice(0, 2).toUpperCase();
};

const handleToggleStatus = async (user) => {
    const isCurrentActive = user.is_active;
    const confirmed = await confirmAction({
        title: isCurrentActive ? '¿Desactivar cuenta?' : '¿Activar cuenta?',
        text: isCurrentActive
            ? `¿Confirmas que deseas desactivar la cuenta de ${user.name}? Se revocará su acceso al sistema inmediatamente.`
            : `¿Deseas activar nuevamente la cuenta de ${user.name}?`,
        confirmText: isCurrentActive ? 'Sí, desactivar' : 'Sí, activar',
        icon: 'warning',
        danger: isCurrentActive,
    });

    if (confirmed) {
        router.patch(route('admin.users.toggle-status', user.id), {}, {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Personal y Accesos" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Personal y Accesos"
                subtitle="Cuentas internas del equipo de Puritronic (Administración, Reparto y Planta)."
                icon="fa-solid fa-users"
                accent="purple"
                compact-mobile
                :badge-text="`${totalUsersCount} cuentas`"
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Personal' },
                ]"
            />
        </template>

        <div class="py-5 sm:py-7">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-4 sm:space-y-5">

                <!-- Barra de Búsqueda y Filtros -->
                <div class="bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_1px_2px_rgba(30,21,69,0.04)] p-4 sm:p-5">
                    <div class="flex flex-col md:flex-row md:items-center gap-3">
                        <!-- Buscador -->
                        <div class="flex-1 min-w-0 relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#8E8A9B]">
                                <Search class="w-4 h-4" />
                            </div>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Buscar por nombre o correo electrónico..."
                                class="block w-full pl-10 pr-9 py-2.5 text-sm bg-[#F8F7FB] focus:bg-white border border-[#E7E4ED] rounded-xl focus:ring-2 focus:ring-[#2563EB]/15 focus:border-[#2563EB] text-[#1E1545] placeholder-[#9B97A8] transition"
                            />
                            <button
                                v-if="search"
                                type="button"
                                @click="search = ''"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#9B97A8] hover:text-[#1E1545] transition"
                                aria-label="Borrar búsqueda"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <div class="grid grid-cols-2 md:flex items-center gap-2.5 sm:gap-3 shrink-0">
                            <!-- Filtro por Rol -->
                            <select
                                v-model="role"
                                class="w-full md:w-48 lg:w-52 py-2.5 px-3 text-xs sm:text-sm bg-[#F8F7FB] focus:bg-white border border-[#E7E4ED] rounded-xl focus:ring-2 focus:ring-[#2563EB]/15 focus:border-[#2563EB] text-[#1E1545] font-medium transition"
                            >
                                <option value="all">Todos los roles</option>
                                <option v-for="r in availableRoles" :key="r" :value="r">
                                    {{ r }}
                                </option>
                            </select>

                            <!-- Filtro por Estado -->
                            <select
                                v-model="status"
                                class="w-full md:w-48 lg:w-52 py-2.5 px-3 text-xs sm:text-sm bg-[#F8F7FB] focus:bg-white border border-[#E7E4ED] rounded-xl focus:ring-2 focus:ring-[#2563EB]/15 focus:border-[#2563EB] text-[#1E1545] font-medium transition"
                            >
                                <option value="all">Todos los estados</option>
                                <option value="active">Cuenta Activa</option>
                                <option value="inactive">Cuenta Inactiva</option>
                                <option value="verified">Correo Verificado</option>
                                <option value="unverified">Correo Pendiente</option>
                            </select>
                        </div>

                        <!-- Botón Limpiar Filtros -->
                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold text-[#BE123C] bg-[#FFF1F2] hover:bg-[#FFE4E6] border border-[#FECDD3] rounded-xl transition shrink-0 cursor-pointer"
                            title="Limpiar todos los filtros"
                        >
                            <X class="w-3.5 h-3.5" />
                            <span>Limpiar</span>
                        </button>
                    </div>

                    <!-- Resumen de resultados filtrados -->
                    <div class="mt-3 pt-3 border-t border-[#F4F3F8] flex items-center justify-between gap-2 text-xs text-[#747181]">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span>
                                Mostrando <strong class="text-[#1E1545] tabular-nums">{{ users.total }}</strong>
                                {{ users.total === 1 ? 'cuenta encontrada' : 'cuentas encontradas' }}
                            </span>
                            <span
                                v-if="hasActiveFilters()"
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#EFF6FF] text-[#1D4ED8] border border-[#DBEAFE]"
                            >
                                Filtros activos
                            </span>
                        </div>
                        <div v-if="isLoading" class="flex items-center gap-1.5 text-[#1D4ED8] font-medium">
                            <Loader2 class="w-3.5 h-3.5 animate-spin" />
                            <span>Actualizando...</span>
                        </div>
                    </div>
                </div>

                <!-- VISTA MÓVIL (< MD): TARJETAS AIRY INDEPENDIENTES -->
                <div class="md:hidden space-y-3">
                    <div
                        v-for="user in users.data"
                        :key="`m-${user.id}`"
                        class="bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_1px_2px_rgba(30,21,69,0.03)] p-4 space-y-3"
                    >
                        <!-- Cabecera tarjeta -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <div
                                    class="h-10 w-10 rounded-xl border flex items-center justify-center font-bold text-xs shrink-0"
                                    :class="getRoleAvatarClasses(user.primary_role)"
                                >
                                    {{ getInitials(user.name) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-[#1E1545] leading-snug truncate">
                                        {{ user.name }}
                                    </div>
                                    <div class="flex items-center gap-2 mt-1 text-[11px] text-[#8E8A9B] tabular-nums">
                                        <span class="font-medium">ID #{{ user.id }}</span>
                                        <span class="text-[#D4D0DE]">•</span>
                                        <span>{{ user.created_at }}</span>
                                    </div>
                                </div>
                            </div>

                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] border shrink-0"
                                :class="getRoleBadgeClass(user.primary_role)"
                            >
                                {{ user.primary_role }}
                            </span>
                        </div>

                        <!-- Correo y Estado sin caja gris pesada -->
                        <div class="flex items-center justify-between gap-3 pt-0.5 flex-wrap">
                            <div class="flex items-center gap-1.5 text-xs text-[#5B5868] min-w-0">
                                <Mail class="w-3.5 h-3.5 text-[#9B97A8] shrink-0" />
                                <span class="truncate max-w-[205px] font-medium text-[#1E1545]">{{ user.email }}</span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span
                                    v-if="user.is_active"
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#047857] bg-[#ECFDF5] px-2.5 py-0.5 rounded-full border border-[#A7F3D0]"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#059669]"></span>
                                    Activo
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#BE123C] bg-[#FFF1F2] px-2.5 py-0.5 rounded-full border border-[#FECDD3]"
                                >
                                    <span class="h-1.5 w-1.5 rounded-full bg-[#E11D48]"></span>
                                    Inactivo
                                </span>
                            </div>
                        </div>

                        <div class="text-[11px] font-medium" :class="user.is_verified ? 'text-[#047857]' : 'text-[#8E8A9B]'">
                            {{ user.is_verified ? 'Correo verificado' : 'Correo pendiente de verificación' }}
                        </div>

                        <!-- Acciones táctiles equilibradas -->
                        <div class="flex items-center gap-2 pt-2.5 border-t border-[#F4F3F8]">
                            <Link
                                :href="route('admin.users.show', user.id)"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-[#1D4ED8] bg-[#EFF6FF] hover:bg-[#DBEAFE] border border-[#DBEAFE] rounded-xl transition"
                            >
                                <Eye class="w-3.5 h-3.5" />
                                <span>Ver</span>
                            </Link>

                            <Link
                                :href="route('admin.users.edit', user.id)"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-[#1E1545] bg-[#F8F7FB] hover:bg-[#EFEDF5] border border-[#E7E4ED] rounded-xl transition"
                            >
                                <Pencil class="w-3.5 h-3.5" />
                                <span>Editar</span>
                            </Link>

                            <button
                                v-if="user.primary_role !== 'Cliente'"
                                type="button"
                                @click="handleToggleStatus(user)"
                                :disabled="$page.props.auth?.user?.id === user.id"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold border rounded-xl transition disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer"
                                :class="user.is_active
                                    ? 'text-[#BE123C] bg-[#FFF1F2] hover:bg-[#FFE4E6] border-[#FECDD3]'
                                    : 'text-[#047857] bg-[#ECFDF5] hover:bg-[#D1FAE5] border-[#A7F3D0]'"
                            >
                                <Ban v-if="user.is_active" class="w-3.5 h-3.5" />
                                <CheckCircle2 v-else class="w-3.5 h-3.5" />
                                <span>{{ user.is_active ? 'Desactivar' : 'Activar' }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Estado vacío móvil -->
                    <div
                        v-if="users.data.length === 0"
                        class="bg-white rounded-2xl border border-[#E7E4ED] p-10 text-center"
                    >
                        <div class="mx-auto h-12 w-12 text-[#747181] flex items-center justify-center rounded-2xl bg-[#F8F7FB] border border-[#E7E4ED] mb-3">
                            <UserX class="w-5 h-5" />
                        </div>
                        <h4 class="text-sm font-semibold text-[#1E1545]">No se encontraron cuentas</h4>
                        <p class="text-xs text-[#747181] mt-1">
                            No existen registros que coincidan con los filtros aplicados.
                        </p>
                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="mt-4 inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-[#1E1545] bg-[#F4F3F8] hover:bg-[#E7E4ED] transition cursor-pointer"
                        >
                            Restablecer filtros
                        </button>
                    </div>

                    <div
                        v-if="users.total > 0"
                        class="bg-white rounded-2xl border border-[#E7E4ED] px-4 py-3"
                    >
                        <PaginationBar :paginator="users" item-label="cuentas" />
                    </div>
                </div>

                <!-- VISTA ESCRITORIO (>= MD): TABLA LIMPIA -->
                <div class="hidden md:block bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_1px_2px_rgba(30,21,69,0.04)] overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#F0EEF5] text-left">
                            <thead class="bg-[#F8F7FB] text-[11px] uppercase tracking-wider text-[#747181] font-semibold border-b border-[#E7E4ED]">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-6 pr-4">Personal</th>
                                    <th scope="col" class="px-4 py-3.5">Correo Electrónico</th>
                                    <th scope="col" class="px-4 py-3.5">Rol de Acceso</th>
                                    <th scope="col" class="px-4 py-3.5">Estado</th>
                                    <th scope="col" class="px-4 py-3.5">Registro</th>
                                    <th scope="col" class="relative py-3.5 pl-4 pr-6 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F0EEF5] bg-white text-sm">
                                <tr
                                    v-for="user in users.data"
                                    :key="user.id"
                                    class="hover:bg-[#F8F7FB]/80 transition-colors duration-150"
                                >
                                    <!-- Nombre y Avatar suave por rol -->
                                    <td class="whitespace-nowrap py-3.5 pl-6 pr-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="h-10 w-10 rounded-xl border flex items-center justify-center font-bold text-xs tracking-wide shrink-0"
                                                :class="getRoleAvatarClasses(user.primary_role)"
                                            >
                                                {{ getInitials(user.name) }}
                                            </div>
                                            <div>
                                                <div class="font-semibold text-[#1E1545] leading-snug">
                                                    {{ user.name }}
                                                </div>
                                                <div class="text-[11px] text-[#8E8A9B] mt-0.5 tabular-nums">
                                                    ID #{{ user.id }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Correo -->
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                        <div class="inline-flex items-center gap-1.5 text-[#292638] font-medium">
                                            <Mail class="w-3.5 h-3.5 text-[#9B97A8] shrink-0" />
                                            <span>{{ user.email }}</span>
                                        </div>
                                    </td>

                                    <!-- Rol -->
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs border"
                                            :class="getRoleBadgeClass(user.primary_role)"
                                        >
                                            {{ user.primary_role }}
                                        </span>
                                    </td>

                                    <!-- Estado de Cuenta y Verificación -->
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <div class="flex flex-col gap-1">
                                            <span
                                                v-if="user.is_active"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] w-fit"
                                            >
                                                <span class="h-1.5 w-1.5 rounded-full bg-[#059669]"></span>
                                                Activo
                                            </span>
                                            <span
                                                v-else
                                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FFF1F2] text-[#BE123C] border border-[#FECDD3] w-fit"
                                            >
                                                <span class="h-1.5 w-1.5 rounded-full bg-[#E11D48]"></span>
                                                Inactivo
                                            </span>
                                            <span
                                                class="text-[11px]"
                                                :class="user.is_verified ? 'text-[#047857] font-medium' : 'text-[#8E8A9B]'"
                                            >
                                                {{ user.is_verified ? 'Email verificado' : 'Email pendiente' }}
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Fecha de Registro -->
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs text-[#5B5868] tabular-nums">
                                        <div class="inline-flex items-center gap-1.5">
                                            <Calendar class="w-3.5 h-3.5 text-[#9B97A8] shrink-0" />
                                            <span>{{ user.created_at }}</span>
                                        </div>
                                    </td>

                                    <!-- Columna Acciones -->
                                    <td class="whitespace-nowrap py-3.5 pl-4 pr-6 text-right text-xs">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <Link
                                                :href="route('admin.users.show', user.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#5B5868] hover:text-[#1D4ED8] bg-white hover:bg-[#EFF6FF] border border-[#E7E4ED] hover:border-[#DBEAFE] rounded-lg transition"
                                                title="Ver detalles"
                                                aria-label="Ver detalles"
                                            >
                                                <Eye class="w-4 h-4" />
                                            </Link>

                                            <Link
                                                :href="route('admin.users.edit', user.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#5B5868] hover:text-[#1E1545] bg-white hover:bg-[#F4F3F8] border border-[#E7E4ED] rounded-lg transition"
                                                title="Editar cuenta"
                                                aria-label="Editar cuenta"
                                            >
                                                <Pencil class="w-4 h-4" />
                                            </Link>

                                            <button
                                                v-if="user.primary_role !== 'Cliente'"
                                                type="button"
                                                @click="handleToggleStatus(user)"
                                                :disabled="$page.props.auth?.user?.id === user.id"
                                                :title="$page.props.auth?.user?.id === user.id ? 'No puedes desactivar tu propia cuenta' : (user.is_active ? 'Desactivar cuenta' : 'Activar cuenta')"
                                                :aria-label="user.is_active ? 'Desactivar cuenta' : 'Activar cuenta'"
                                                class="h-8 w-8 inline-flex items-center justify-center border rounded-lg transition disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer"
                                                :class="user.is_active
                                                    ? 'text-[#5B5868] hover:text-[#BE123C] bg-white hover:bg-[#FFF1F2] border-[#E7E4ED] hover:border-[#FECDD3]'
                                                    : 'text-[#047857] bg-[#ECFDF5] hover:bg-[#D1FAE5] border-[#A7F3D0]'"
                                            >
                                                <Ban v-if="user.is_active" class="w-4 h-4" />
                                                <CheckCircle2 v-else class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Estado Vacío Escritorio -->
                                <tr v-if="users.data.length === 0">
                                    <td colspan="6" class="px-6 py-14 text-center">
                                        <div class="max-w-xs mx-auto">
                                            <div class="mx-auto h-12 w-12 text-[#747181] flex items-center justify-center rounded-2xl bg-[#F8F7FB] border border-[#E7E4ED] mb-3">
                                                <UserX class="w-5 h-5" />
                                            </div>
                                            <h4 class="text-sm font-semibold text-[#1E1545]">No se encontraron cuentas</h4>
                                            <p class="text-xs text-[#747181] mt-1">
                                                No existen registros que coincidan con los filtros aplicados.
                                            </p>
                                            <button
                                                v-if="hasActiveFilters()"
                                                @click="resetFilters"
                                                type="button"
                                                class="mt-4 inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-[#1E1545] bg-[#F4F3F8] hover:bg-[#E7E4ED] transition cursor-pointer"
                                            >
                                                Restablecer filtros
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Paginación -->
                    <div
                        v-if="users.total > 0"
                        class="px-6 pb-4 bg-white border-t border-[#F0EEF5]"
                    >
                        <PaginationBar :paginator="users" item-label="cuentas" />
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
