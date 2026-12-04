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
            return 'bg-[#ECECFB] text-[#5F5DC4] border-[#DCD9F4] font-semibold';
        case 'Administrador':
            return 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC] font-semibold';
        case 'Repartidor':
            return 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2] font-semibold';
        case 'Operador Planta':
            return 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5] font-semibold';
        case 'Cliente':
            return 'bg-[#F4F3F8] text-[#5B5670] border-[#E4E1EE] font-medium';
        default:
            return 'bg-[#F4F3F8] text-[#7D7890] border-[#E4E1EE] font-medium';
    }
};

const getRoleAvatarClasses = (roleName) => {
    switch (roleName) {
        case 'Super Admin':
            return 'bg-[#ECECFB] text-[#5F5DC4] border-[#DCD9F4]';
        case 'Administrador':
            return 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC]';
        case 'Repartidor':
            return 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]';
        case 'Operador Planta':
            return 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]';
        default:
            return 'bg-[#F4F3F8] text-[#1E1545] border-[#E4E1EE]';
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

        <div class="py-5 sm:py-7 bg-[#F8F7FC] min-h-[calc(100vh-8rem)]">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-4 sm:space-y-5 font-sans antialiased text-[#1E1545]">

                <!-- Barra de Búsqueda y Filtros -->
                <div class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] p-4 sm:p-5">
                    <div class="flex flex-col md:flex-row md:items-center gap-3">
                        <!-- Buscador -->
                        <div class="flex-1 min-w-0 relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#8A859D]">
                                <Search class="w-4 h-4" />
                            </div>
                            <input
                                v-model="search"
                                type="text"
                                placeholder="Buscar por nombre o correo electrónico..."
                                class="block w-full pl-10 pr-9 py-2.5 text-sm bg-[#F8F7FC] focus:bg-white border border-[#E4E1EE] rounded-xl focus:ring-2 focus:ring-[#598FEF]/20 focus:border-[#598FEF] text-[#1E1545] placeholder-[#8A859D] transition"
                            />
                            <button
                                v-if="search"
                                type="button"
                                @click="search = ''"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-[#8A859D] hover:text-[#1E1545] transition cursor-pointer"
                                aria-label="Borrar búsqueda"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <div class="grid grid-cols-2 md:flex items-center gap-2.5 sm:gap-3 shrink-0">
                            <!-- Filtro por Rol -->
                            <select
                                v-model="role"
                                class="w-full md:w-48 lg:w-52 py-2.5 px-3 text-xs sm:text-sm bg-[#F8F7FC] focus:bg-white border border-[#E4E1EE] rounded-xl focus:ring-2 focus:ring-[#598FEF]/20 focus:border-[#598FEF] text-[#1E1545] font-semibold transition"
                            >
                                <option value="all">Todos los roles</option>
                                <option v-for="r in availableRoles" :key="r" :value="r">
                                    {{ r }}
                                </option>
                            </select>

                            <!-- Filtro por Estado -->
                            <select
                                v-model="status"
                                class="w-full md:w-44 lg:w-48 py-2.5 px-3 text-xs sm:text-sm bg-[#F8F7FC] focus:bg-white border border-[#E4E1EE] rounded-xl focus:ring-2 focus:ring-[#598FEF]/20 focus:border-[#598FEF] text-[#1E1545] font-semibold transition"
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
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 text-xs font-semibold text-[#C93266] bg-[#FDECF2] hover:bg-[#FCE0EA] border border-[#F9C4D6] rounded-xl transition shrink-0 cursor-pointer"
                            title="Limpiar todos los filtros"
                        >
                            <X class="w-3.5 h-3.5" />
                            <span>Limpiar</span>
                        </button>
                    </div>

                    <!-- Resumen de resultados filtrados -->
                    <div class="mt-3 pt-3 border-t border-[#F0EEF7] flex items-center justify-between gap-2 text-xs text-[#7D7890]">
                        <div class="flex items-center gap-2 flex-wrap tabular-nums">
                            <span>
                                <strong class="text-[#1E1545] font-bold">{{ users.total }}</strong>
                                {{ users.total === 1 ? 'cuenta' : 'cuentas' }}
                            </span>
                            <span
                                v-if="hasActiveFilters()"
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF4FE] text-[#3B76DF] border border-[#C5DAFC]"
                            >
                                Filtrado
                            </span>
                        </div>
                        <div v-if="isLoading" class="flex items-center gap-1.5 text-[#598FEF] font-semibold">
                            <Loader2 class="w-3.5 h-3.5 animate-spin" />
                            <span>Actualizando...</span>
                        </div>
                    </div>
                </div>

                <!-- VISTA MÓVIL (< MD): TARJETAS LIMPIAS -->
                <div class="md:hidden space-y-3">
                    <div
                        v-for="user in users.data"
                        :key="`m-${user.id}`"
                        class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.08)] p-4 space-y-3"
                    >
                        <!-- Cabecera tarjeta -->
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div
                                    class="h-10 w-10 rounded-xl border flex items-center justify-center font-bold text-xs shrink-0"
                                    :class="getRoleAvatarClasses(user.primary_role)"
                                >
                                    {{ getInitials(user.name) }}
                                </div>
                                <div class="min-w-0">
                                    <Link
                                        :href="route('admin.users.show', user.id)"
                                        class="font-bold text-sm text-[#1E1545] hover:text-[#5F5DC4] leading-snug truncate block transition"
                                    >
                                        {{ user.name }}
                                    </Link>
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 mt-1 rounded-full text-[10px] border"
                                        :class="getRoleBadgeClass(user.primary_role)"
                                    >
                                        {{ user.primary_role }}
                                    </span>
                                </div>
                            </div>

                            <span
                                v-if="user.is_active"
                                class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#2F7D39] bg-[#EEF8EF] px-2.5 py-0.5 rounded-full border border-[#CBE6CF] shrink-0"
                            >
                                <span class="h-1.5 w-1.5 rounded-full bg-[#4BAF58]"></span>
                                Activo
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#C93266] bg-[#FDECF2] px-2.5 py-0.5 rounded-full border border-[#F9C4D6] shrink-0"
                            >
                                <span class="h-1.5 w-1.5 rounded-full bg-[#F45288]"></span>
                                Inactivo
                            </span>
                        </div>

                        <!-- Correo -->
                        <div class="flex items-center gap-1.5 text-xs text-[#6B677C] min-w-0">
                            <Mail class="w-3.5 h-3.5 text-[#598FEF] shrink-0" />
                            <span class="truncate font-medium text-[#1E1545]">{{ user.email }}</span>
                        </div>

                        <!-- Acciones táctiles -->
                        <div class="flex items-center gap-2 pt-2.5 border-t border-[#F0EEF7]">
                            <Link
                                :href="route('admin.users.show', user.id)"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-[#3B76DF] bg-[#EEF4FE] hover:bg-[#E1ECFD] border border-[#C5DAFC] rounded-xl transition"
                            >
                                <Eye class="w-3.5 h-3.5" />
                                <span>Ver</span>
                            </Link>

                            <Link
                                :href="route('admin.users.edit', user.id)"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-[#5F5DC4] bg-[#ECECFB] hover:bg-[#E1E0F9] border border-[#DCD9F4] rounded-xl transition"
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
                                    ? 'text-[#C93266] bg-[#FDECF2] hover:bg-[#FCE0EA] border-[#F9C4D6]'
                                    : 'text-[#2F7D39] bg-[#EEF8EF] hover:bg-[#E1F3E3] border-[#CBE6CF]'"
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
                        class="bg-white rounded-2xl border border-[#E6E4F0] p-10 text-center"
                    >
                        <div class="mx-auto h-12 w-12 text-[#5F5DC4] flex items-center justify-center rounded-2xl bg-[#ECECFB] border border-[#DCD9F4] mb-3">
                            <UserX class="w-5 h-5" />
                        </div>
                        <h4 class="text-sm font-bold text-[#1E1545]">No se encontraron cuentas</h4>
                        <p class="text-xs text-[#7D7890] mt-1">
                            No existen registros que coincidan con los filtros aplicados.
                        </p>
                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="mt-4 inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-[#C93266] bg-[#FDECF2] hover:bg-[#FCE0EA] border border-[#F9C4D6] transition cursor-pointer"
                        >
                            Restablecer filtros
                        </button>
                    </div>

                    <div
                        v-if="users.total > 0"
                        class="bg-white rounded-2xl border border-[#E6E4F0] px-4 py-2.5 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)]"
                    >
                        <PaginationBar :paginator="users" item-label="cuentas" />
                    </div>
                </div>

                <!-- VISTA ESCRITORIO (>= MD): TABLA LIMPIA Y SIN RELLENO -->
                <div class="hidden md:block bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#F0EEF7] text-left">
                            <thead class="bg-[#F8F7FC] text-[11px] uppercase tracking-wider text-[#7D7890] font-bold border-b border-[#F0EEF7]">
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
                                    class="hover:bg-[#F8F7FC]/85 transition-colors duration-150 group"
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
                                                class="font-bold text-[#1E1545] group-hover:text-[#5F5DC4] leading-snug transition"
                                            >
                                                {{ user.name }}
                                            </Link>
                                        </div>
                                    </td>

                                    <!-- Correo -->
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                        <div class="inline-flex items-center gap-1.5 text-[#5B5670] font-medium">
                                            <Mail class="w-3.5 h-3.5 text-[#598FEF] shrink-0" />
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
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#EEF8EF] text-[#2F7D39] border border-[#CBE6CF]"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#4BAF58]"></span>
                                            Activo
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FDECF2] text-[#C93266] border border-[#F9C4D6]"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#F45288]"></span>
                                            Inactivo
                                        </span>
                                    </td>

                                    <!-- Acciones -->
                                    <td class="whitespace-nowrap py-3.5 pl-4 pr-6 text-right text-xs">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <Link
                                                :href="route('admin.users.show', user.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#3B76DF] bg-[#EEF4FE] hover:bg-[#598FEF] hover:text-white border border-[#C5DAFC] hover:border-[#598FEF] rounded-lg transition"
                                                title="Ver detalles"
                                                aria-label="Ver detalles"
                                            >
                                                <Eye class="w-4 h-4" />
                                            </Link>

                                            <Link
                                                :href="route('admin.users.edit', user.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#5F5DC4] bg-[#ECECFB] hover:bg-[#5F5DC4] hover:text-white border border-[#DCD9F4] hover:border-[#5F5DC4] rounded-lg transition"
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
                                                    ? 'text-[#C93266] bg-[#FDECF2] hover:bg-[#F45288] hover:text-white border-[#F9C4D6] hover:border-[#F45288]'
                                                    : 'text-[#2F7D39] bg-[#EEF8EF] hover:bg-[#4BAF58] hover:text-white border-[#CBE6CF] hover:border-[#4BAF58]'"
                                            >
                                                <Ban v-if="user.is_active" class="w-4 h-4" />
                                                <CheckCircle2 v-else class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Estado Vacío Escritorio -->
                                <tr v-if="users.data.length === 0">
                                    <td colspan="5" class="px-6 py-14 text-center">
                                        <div class="max-w-xs mx-auto">
                                            <div class="mx-auto h-12 w-12 text-[#5F5DC4] flex items-center justify-center rounded-2xl bg-[#ECECFB] border border-[#DCD9F4] mb-3">
                                                <UserX class="w-5 h-5" />
                                            </div>
                                            <h4 class="text-sm font-bold text-[#1E1545]">No se encontraron cuentas</h4>
                                            <p class="text-xs text-[#7D7890] mt-1">
                                                No existen registros que coincidan con los filtros aplicados.
                                            </p>
                                            <button
                                                v-if="hasActiveFilters()"
                                                @click="resetFilters"
                                                type="button"
                                                class="mt-4 inline-flex items-center px-3.5 py-2 text-xs font-semibold rounded-xl text-[#C93266] bg-[#FDECF2] hover:bg-[#FCE0EA] border border-[#F9C4D6] transition cursor-pointer"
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
                        class="px-6 py-2.5 bg-[#F8F7FC] border-t border-[#F0EEF7]"
                    >
                        <PaginationBar :paginator="users" item-label="cuentas" />
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
