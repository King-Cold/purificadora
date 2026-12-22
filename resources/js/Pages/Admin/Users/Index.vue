<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { confirmAction } from '@/utils/swal';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';

useAutoRefreshOnFocus(['users', 'totalUsersCount']);
import {
    Search,
    X,
    Mail,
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
            return 'bg-[#4F46E5] text-white border-transparent font-bold';
        case 'Administrador':
            return 'bg-[#0B1F3A] text-white border-transparent font-bold';
        case 'Repartidor':
            return 'bg-[#10B981] text-white border-transparent font-bold';
        case 'Operador Planta':
            return 'bg-[#2B95E0] text-white border-transparent font-bold';
        case 'Cliente':
            return 'bg-[#2B95E0] text-white border-transparent font-bold';
        default:
            return 'bg-[#64748B] text-white border-transparent font-bold';
    }
};

const getRoleAvatarClasses = (roleName) => {
    switch (roleName) {
        case 'Super Admin':
            return 'bg-[#4F46E5] text-white border-transparent shadow-sm';
        case 'Administrador':
            return 'bg-[#0B1F3A] text-white border-transparent shadow-sm';
        case 'Repartidor':
            return 'bg-[#10B981] text-white border-transparent shadow-sm';
        case 'Operador Planta':
            return 'bg-[#2B95E0] text-white border-transparent shadow-sm';
        default:
            return 'bg-[#2B95E0] text-white border-transparent shadow-sm';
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
                icon="fa-solid fa-users"
                accent="indigo"
                compact-mobile
                :badge-text="`${totalUsersCount} cuentas`"
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Personal' },
                ]"
            />
        </template>

        <div class="py-5 bg-[#EBF3FA] min-h-[calc(100vh-8rem)]">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-3.5 sm:px-6 lg:px-8 space-y-4 font-sans antialiased text-[#0B1F3A]">

                <!-- Barra de Búsqueda y Filtros -->
                <div class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-3.5 sm:p-4">
                    <div class="flex flex-col md:flex-row md:items-center gap-2.5">
                        <!-- Buscador -->
                        <div class="flex-1 min-w-0 relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#64748B]">
                                <Search class="w-4 h-4" />
                            </div>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Buscar por nombre o correo..."
                                class="block w-full h-10 pl-10 pr-9 text-xs sm:text-sm bg-[#F4F9FD] focus:bg-white border border-[#D4E4F4] rounded-full focus:ring-2 focus:ring-[#4F46E5]/15 focus:border-[#4F46E5] text-[#0B1F3A] placeholder-[#94A3B8] font-medium transition"
                            />
                            <button
                                v-if="search"
                                type="button"
                                @click="search = ''"
                                class="absolute inset-y-0 right-2 flex items-center text-[#64748B] hover:text-[#0B1F3A] transition cursor-pointer"
                                aria-label="Borrar búsqueda"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <div class="grid grid-cols-2 md:flex items-center gap-2 shrink-0">
                            <!-- Filtro por Rol -->
                            <select
                                v-model="role"
                                class="w-full md:w-44 lg:w-48 h-10 px-3.5 text-xs sm:text-sm bg-[#F4F9FD] focus:bg-white border border-[#D4E4F4] rounded-full focus:ring-2 focus:ring-[#4F46E5]/15 focus:border-[#4F46E5] text-[#0B1F3A] font-bold transition"
                            >
                                <option value="all">Todos los roles</option>
                                <option v-for="r in availableRoles" :key="r" :value="r">
                                    {{ r }}
                                </option>
                            </select>

                            <!-- Filtro por Estado -->
                            <select
                                v-model="status"
                                class="w-full md:w-40 lg:w-44 h-10 px-3.5 text-xs sm:text-sm bg-[#F4F9FD] focus:bg-white border border-[#D4E4F4] rounded-full focus:ring-2 focus:ring-[#4F46E5]/15 focus:border-[#4F46E5] text-[#0B1F3A] font-bold transition"
                            >
                                <option value="all">Todos los estados</option>
                                <option value="active">Cuenta Activa</option>
                                <option value="inactive">Cuenta Inactiva</option>
                            </select>
                        </div>

                        <!-- Botón Limpiar Filtros -->
                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 h-10 text-xs font-bold text-white bg-[#C91F47] hover:bg-[#A61739] rounded-full transition shrink-0 cursor-pointer shadow-sm"
                            title="Limpiar todos los filtros"
                        >
                            <X class="w-3.5 h-3.5" />
                            <span>Limpiar</span>
                        </button>
                    </div>

                    <!-- Resumen solo cuando hay filtro activo o cargando -->
                    <div
                        v-if="hasActiveFilters() || isLoading"
                        class="mt-3 pt-2.5 border-t border-[#EBF3FA] flex items-center justify-between gap-2 text-xs text-[#64748B]"
                    >
                        <div class="flex items-center gap-2 tabular-nums">
                            <span>
                                <strong class="text-[#0B1F3A] font-bold">{{ users.total }}</strong>
                                {{ users.total === 1 ? 'cuenta' : 'cuentas' }}
                            </span>
                            <span
                                v-if="hasActiveFilters()"
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#4F46E5] text-white"
                            >
                                Filtrado
                            </span>
                        </div>
                        <div v-if="isLoading" class="flex items-center gap-1.5 text-[#2B95E0] font-semibold">
                            <Loader2 class="w-3.5 h-3.5 animate-spin" />
                            <span>Actualizando...</span>
                        </div>
                    </div>
                </div>

                <!-- VISTA MÓVIL (< MD): TARJETAS LIMPIAS CON IDENTIDAD SÓLIDA POR ROL -->
                <div class="md:hidden space-y-3">
                    <div
                        v-for="user in users.data"
                        :key="`m-${user.id}`"
                        class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-4 space-y-3"
                    >
                        <!-- Cabecera tarjeta: Avatar sólido por rol + nombre completo + estado sólido -->
                        <div class="flex items-start gap-3">
                            <div
                                class="h-11 w-11 rounded-2xl border flex items-center justify-center font-bold text-xs shrink-0"
                                :class="getRoleAvatarClasses(user.primary_role)"
                            >
                                {{ getInitials(user.name) }}
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between gap-2">
                                    <Link
                                        :href="route('admin.users.show', user.id)"
                                        class="font-bold text-[15px] text-[#0B1F3A] hover:text-[#4F46E5] leading-tight break-words transition"
                                        style="font-family: 'Outfit', sans-serif;"
                                    >
                                        {{ user.name }}
                                    </Link>

                                    <span
                                        v-if="user.is_active"
                                        class="inline-flex items-center gap-1 text-[10px] font-bold text-white bg-[#10B981] px-2.5 py-0.5 rounded-full shrink-0"
                                    >
                                        Activo
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 text-[10px] font-bold text-white bg-[#C91F47] px-2.5 py-0.5 rounded-full shrink-0"
                                    >
                                        Inactivo
                                    </span>
                                </div>

                                <div class="flex items-center gap-2 flex-wrap mt-1">
                                    <span class="text-xs font-bold text-[#4F46E5]">
                                        {{ user.primary_role }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Correo en bloque limpio -->
                        <div class="rounded-2xl bg-[#F4F9FD] border border-[#E2EEF9] px-3 py-2 flex items-center gap-2 text-xs min-w-0">
                            <Mail class="w-3.5 h-3.5 text-[#2B95E0] shrink-0" />
                            <span class="truncate font-medium text-[#0B1F3A]">{{ user.email }}</span>
                        </div>

                        <!-- Acciones táctiles limpias en píldora -->
                        <div class="flex items-center gap-2 pt-2 border-t border-[#EBF3FA]">
                            <Link
                                :href="route('admin.users.show', user.id)"
                                class="flex-1 h-9 inline-flex items-center justify-center gap-1.5 px-3 text-xs font-bold text-white bg-[#0B1F3A] hover:bg-[#143056] rounded-full transition shadow-sm"
                            >
                                <Eye class="w-3.5 h-3.5" />
                                <span>Ver</span>
                            </Link>

                            <Link
                                :href="route('admin.users.edit', user.id)"
                                class="flex-1 h-9 inline-flex items-center justify-center gap-1.5 px-3 text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] hover:bg-[#E2EFFB] border border-[#BFD6EC] rounded-full transition"
                            >
                                <Pencil class="w-3.5 h-3.5 text-[#4F46E5]" />
                                <span>Editar</span>
                            </Link>

                            <button
                                v-if="user.primary_role !== 'Cliente'"
                                type="button"
                                @click="handleToggleStatus(user)"
                                :disabled="$page.props.auth?.user?.id === user.id"
                                class="h-9 px-3 inline-flex items-center justify-center gap-1.5 text-xs font-bold border rounded-full transition disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer shrink-0"
                                :class="user.is_active
                                    ? 'text-[#C91F47] bg-[#F4F9FD] hover:bg-[#C91F47] hover:text-white border-[#D4E4F4] hover:border-[#C91F47]'
                                    : 'text-white bg-[#10B981] hover:bg-[#059669] border-transparent'"
                                :title="user.is_active ? 'Desactivar cuenta' : 'Activar cuenta'"
                            >
                                <Ban v-if="user.is_active" class="w-3.5 h-3.5" />
                                <CheckCircle2 v-else class="w-3.5 h-3.5" />
                                <span class="sr-only sm:not-sr-only">{{ user.is_active ? 'Desactivar' : 'Activar' }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Estado vacío móvil -->
                    <div
                        v-if="users.data.length === 0"
                        class="bg-white rounded-[22px] border border-[#D4E4F4] p-10 text-center"
                    >
                        <div class="mx-auto h-12 w-12 text-white flex items-center justify-center rounded-2xl bg-[#4F46E5] mb-3 shadow-sm">
                            <UserX class="w-5 h-5" />
                        </div>
                        <h4 class="text-sm font-bold text-[#0B1F3A]">No se encontraron cuentas</h4>
                        <p class="text-xs text-[#5A7490] mt-1">
                            No existen registros que coincidan con los filtros aplicados.
                        </p>
                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="mt-4 inline-flex items-center px-4 py-2 text-xs font-bold rounded-full text-white bg-[#C91F47] hover:bg-[#A8163A] transition cursor-pointer shadow-sm"
                        >
                            Restablecer filtros
                        </button>
                    </div>

                    <div
                        v-if="users.total > 0"
                        class="bg-white rounded-2xl border border-[#D4E4F4] px-4 py-2.5 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)]"
                    >
                        <PaginationBar :paginator="users" item-label="cuentas" />
                    </div>
                </div>

                <!-- VISTA ESCRITORIO (>= MD): TABLA LIMPIA Y SIN RELLENO -->
                <div class="hidden md:block bg-white rounded-2xl border border-[#D4E4F4] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#F0EEF7] text-left">
                            <thead class="bg-[#F4F9FD] text-[11px] uppercase tracking-wider text-[#7D7890] font-bold border-b border-[#F0EEF7]">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-6 pr-4">Personal</th>
                                    <th scope="col" class="px-4 py-3.5">Correo electrónico</th>
                                    <th scope="col" class="px-4 py-3.5">Rol</th>
                                    <th scope="col" class="px-4 py-3.5">Estado</th>
                                    <th scope="col" class="relative py-3.5 pl-4 pr-6 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F0EEF7] bg-white text-sm">
                                <tr
                                    v-for="user in users.data"
                                    :key="user.id"
                                    class="hover:bg-[#F4F9FD]/85 transition-colors duration-150 group"
                                >
                                    <!-- Nombre y Avatar por rol -->
                                    <td class="whitespace-nowrap py-3.5 pl-6 pr-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="h-10 w-10 rounded-xl border flex items-center justify-center font-bold text-xs tracking-wide shrink-0"
                                                :class="getRoleAvatarClasses(user.primary_role)"
                                            >
                                                {{ getInitials(user.name) }}
                                            </div>
                                            <Link
                                                :href="route('admin.users.show', user.id)"
                                                class="font-bold text-[#0B1F3A] group-hover:text-[#4F46E5] leading-snug transition"
                                            >
                                                {{ user.name }}
                                            </Link>
                                        </div>
                                    </td>

                                    <!-- Correo -->
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                        <div class="inline-flex items-center gap-1.5 text-[#5B5670] font-medium">
                                            <Mail class="w-3.5 h-3.5 text-[#2B95E0] shrink-0" />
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

                                    <!-- Estado de Cuenta -->
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <span
                                            v-if="user.is_active"
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#10B981] text-white"
                                        >
                                            Activo
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#C91F47] text-white"
                                        >
                                            Inactivo
                                        </span>
                                    </td>

                                    <!-- Acciones -->
                                    <td class="whitespace-nowrap py-3.5 pl-4 pr-6 text-right text-xs">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <Link
                                                :href="route('admin.users.show', user.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#0B1F3A] bg-[#F4F9FD] hover:bg-[#0B1F3A] hover:text-white border border-[#BFD6EC] hover:border-[#0B1F3A] rounded-full transition"
                                                title="Ver detalles"
                                                aria-label="Ver detalles"
                                            >
                                                <Eye class="w-4 h-4" />
                                            </Link>

                                            <Link
                                                :href="route('admin.users.edit', user.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-white bg-[#4F46E5] hover:bg-[#4338CA] rounded-full transition shadow-sm"
                                                title="Editar cuenta"
                                                aria-label="Editar cuenta"
                                            >
                                                <Pencil class="w-3.5 h-3.5" />
                                            </Link>

                                            <button
                                                v-if="user.primary_role !== 'Cliente'"
                                                type="button"
                                                @click="handleToggleStatus(user)"
                                                :disabled="$page.props.auth?.user?.id === user.id"
                                                :title="$page.props.auth?.user?.id === user.id ? 'No puedes desactivar tu propia cuenta' : (user.is_active ? 'Desactivar cuenta' : 'Activar cuenta')"
                                                :aria-label="user.is_active ? 'Desactivar cuenta' : 'Activar cuenta'"
                                                class="h-8 w-8 inline-flex items-center justify-center text-white rounded-full transition disabled:opacity-35 disabled:cursor-not-allowed cursor-pointer shadow-sm"
                                                :class="user.is_active
                                                    ? 'bg-[#C91F47] hover:bg-[#A8163A]'
                                                    : 'bg-[#10B981] hover:bg-[#059669]'"
                                            >
                                                <Ban v-if="user.is_active" class="w-3.5 h-3.5" />
                                                <CheckCircle2 v-else class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Estado Vacío Escritorio -->
                                <tr v-if="users.data.length === 0">
                                    <td colspan="5" class="px-6 py-14 text-center">
                                        <div class="max-w-xs mx-auto">
                                            <div class="mx-auto h-12 w-12 text-white flex items-center justify-center rounded-2xl bg-[#4F46E5] mb-3 shadow-sm">
                                                <UserX class="w-5 h-5" />
                                            </div>
                                            <h4 class="text-sm font-bold text-[#0B1F3A]">No se encontraron cuentas</h4>
                                            <p class="text-xs text-[#5A7490] mt-1">
                                                No existen registros que coincidan con los filtros aplicados.
                                            </p>
                                            <button
                                                v-if="hasActiveFilters()"
                                                @click="resetFilters"
                                                type="button"
                                                class="mt-4 inline-flex items-center px-4 py-2 text-xs font-bold rounded-full text-white bg-[#C91F47] hover:bg-[#A8163A] transition cursor-pointer shadow-sm"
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
                        class="px-6 py-2.5 bg-[#F4F9FD] border-t border-[#F0EEF7]"
                    >
                        <PaginationBar :paginator="users" item-label="cuentas" />
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
