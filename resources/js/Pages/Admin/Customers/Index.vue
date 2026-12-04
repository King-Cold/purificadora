<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { confirmAction } from '@/utils/swal';
import {
    Plus,
    Search,
    X,
    Phone,
    MapPin,
    SlidersHorizontal,
    Tag,
    RefreshCw,
    Eye,
    Pencil,
    Trash2,
    Users,
    Loader2,
} from 'lucide-vue-next';

const props = defineProps({
    customers: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            access: 'all',
            zone: 'all',
        }),
    },
    zones: {
        type: Object,
        default: () => ({}),
    },
    totalCustomersCount: {
        type: Number,
        default: 0,
    },
});

const search = ref(props.filters.search || '');
const access = ref(props.filters.access || 'all');
const zone = ref(props.filters.zone || 'all');
const isLoading = ref(false);

let searchTimeout = null;

const applyFilters = () => {
    isLoading.value = true;
    router.get(
        route('admin.customers.index'),
        {
            search: search.value || undefined,
            access: access.value !== 'all' ? access.value : undefined,
            zone: zone.value !== 'all' ? zone.value : undefined,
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

// Debounce para búsqueda
watch(search, () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 350);
});

// Filtros inmediatos
watch([access, zone], () => {
    applyFilters();
});

const resetFilters = () => {
    search.value = '';
    access.value = 'all';
    zone.value = 'all';
    applyFilters();
};

const hasActiveFilters = () => {
    return Boolean(
        search.value ||
        (access.value && access.value !== 'all') ||
        (zone.value && zone.value !== 'all')
    );
};

const getInitials = (customer) => {
    const text = (customer?.name && customer.name.trim()) || (customer?.nickname && customer.nickname.trim()) || 'C';
    const parts = text.split(' ').filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return text.substring(0, 2).toUpperCase();
};

const hasValidPhone = (customer) => {
    return Boolean(customer?.phone && customer.phone !== 'No registrado');
};

const getAvatarClasses = (customer) => {
    return customer?.has_account
        ? 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]'
        : 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]';
};

const getZoneBadgeClass = (zoneLabel) => {
    if (!zoneLabel || zoneLabel === 'Sin zona asignada') {
        return 'bg-[#F4F3F8] text-[#7D7890] border-[#E4E1EE] font-medium';
    }
    if (zoneLabel === 'Otro municipio') {
        return 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6] font-semibold';
    }
    if (zoneLabel.includes('Norte')) {
        return 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC] font-semibold';
    }
    if (zoneLabel.includes('Sur')) {
        return 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF] font-semibold';
    }
    if (zoneLabel.includes('Este')) {
        return 'bg-[#ECECFB] text-[#5F5DC4] border-[#DCD9F4] font-semibold';
    }
    if (zoneLabel.includes('Oeste')) {
        return 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2] font-semibold';
    }
    return 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC] font-semibold';
};

// Control de borrado de cliente con SweetAlert2
const confirmDelete = async (customer) => {
    const label = customer.nickname || customer.name || 'este cliente';
    const confirmed = await confirmAction({
        title: '¿Eliminar este cliente?',
        text: `Estás a punto de eliminar a "${label}". El cliente será dado de baja del catálogo.`,
        confirmText: 'Sí, borrar cliente',
        icon: 'warning',
        danger: true,
    });

    if (confirmed) {
        router.delete(route('admin.customers.destroy', customer.id), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Clientes" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Directorio de Clientes"
                subtitle="Control de clientes, envases registrados y zonas de reparto."
                icon="fa-solid fa-address-book"
                accent="green"
                compact-mobile
                :badge-text="`${totalCustomersCount} registrados`"
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Clientes' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('admin.customers.create')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white text-xs sm:text-sm font-semibold rounded-xl shadow-sm transition duration-150 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5F5DC4]/30"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Nuevo Cliente</span>
                    </Link>
                </template>
            </AdminPageHeader>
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
                                placeholder="Buscar por nombre, apodo o teléfono..."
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
                            <!-- Filtro por Zona de Reparto -->
                            <select
                                v-model="zone"
                                class="w-full md:w-48 lg:w-52 py-2.5 px-3 text-xs sm:text-sm bg-[#F8F7FC] focus:bg-white border border-[#E4E1EE] rounded-xl focus:ring-2 focus:ring-[#598FEF]/20 focus:border-[#598FEF] text-[#1E1545] font-semibold transition"
                            >
                                <option value="all">Todas las zonas</option>
                                <option v-for="(label, key) in zones" :key="key" :value="key">
                                    {{ String(label).toLowerCase().startsWith('zona') ? label : `Zona ${label}` }}
                                </option>
                                <option value="no_zone">Sin zona asignada</option>
                                <option value="other_municipality">Otros municipios</option>
                            </select>

                            <!-- Filtro por Tipo de Acceso -->
                            <select
                                v-model="access"
                                class="w-full md:w-44 lg:w-48 py-2.5 px-3 text-xs sm:text-sm bg-[#F8F7FC] focus:bg-white border border-[#E4E1EE] rounded-xl focus:ring-2 focus:ring-[#598FEF]/20 focus:border-[#598FEF] text-[#1E1545] font-semibold transition"
                            >
                                <option value="all">Todos los accesos</option>
                                <option value="with_account">Con cuenta</option>
                                <option value="without_account">Sin cuenta</option>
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
                                <strong class="text-[#1E1545] font-bold">{{ customers.total }}</strong>
                                {{ customers.total === 1 ? 'cliente' : 'clientes' }}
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

                <!-- VISTA MÓVIL (< MD): TARJETAS LIMPIAS Y COMPACTAS -->
                <div class="md:hidden space-y-3">
                    <div
                        v-for="customer in customers.data"
                        :key="`m-${customer.id}`"
                        class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.08)] p-4 space-y-3"
                    >
                        <!-- Cabecera tarjeta -->
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div
                                    class="h-10 w-10 rounded-xl border flex items-center justify-center font-bold text-xs shrink-0"
                                    :class="getAvatarClasses(customer)"
                                >
                                    {{ getInitials(customer) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="font-bold text-sm text-[#1E1545] truncate">
                                        {{ customer.name || (customer.nickname ? `"${customer.nickname}"` : 'Cliente Particular') }}
                                        <span v-if="customer.name && customer.nickname" class="text-xs font-normal text-[#7D7890]">
                                            "{{ customer.nickname }}"
                                        </span>
                                    </p>
                                    <p class="text-[11px] font-semibold mt-0.5" :class="customer.has_account ? 'text-[#077B79]' : 'text-[#9A5508]'">
                                        {{ customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                    </p>
                                </div>
                            </div>

                            <a
                                v-if="hasValidPhone(customer)"
                                :href="`tel:${customer.phone}`"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-[11px] font-bold text-[#3B76DF] bg-[#EEF4FE] border border-[#C5DAFC] tabular-nums shrink-0"
                            >
                                <Phone class="w-3 h-3" />
                                <span>{{ customer.phone }}</span>
                            </a>
                        </div>

                        <!-- Chips esenciales: Botellones + Zona -->
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                v-if="!customer.has_account"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-[#F4F3F8] text-[#5B5670] border border-[#E4E1EE]"
                            >
                                <SlidersHorizontal class="w-3 h-3 text-[#7D7890]" />
                                Modalidad libre
                            </span>
                            <span
                                v-else-if="customer.bottle_type === 'fixed'"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4] tabular-nums"
                            >
                                <Tag class="w-3 h-3" />
                                Fijos: {{ customer.fixed_bottles_count }}
                            </span>
                            <span
                                v-else-if="customer.bottle_type === 'exchange'"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#DCF6F6] text-[#077B79] border border-[#99E6E5] tabular-nums"
                            >
                                <RefreshCw class="w-3 h-3" />
                                Cambios: {{ customer.exchange_bottles_count }}
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-[#FFEED1] text-[#9A5508] border border-[#F3DFC2]"
                            >
                                Sin configurar
                            </span>

                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] border"
                                :class="getZoneBadgeClass(customer.zone_label)"
                            >
                                {{ customer.zone_label }}
                            </span>
                        </div>

                        <!-- Calle en 1 línea solo si existe -->
                        <div v-if="customer.has_address && customer.main_address" class="flex items-center gap-1.5 text-xs text-[#6B677C]">
                            <MapPin class="w-3.5 h-3.5 text-[#8A859D] shrink-0" />
                            <span class="truncate">{{ customer.main_address }}</span>
                        </div>

                        <!-- Acciones táctiles -->
                        <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-[#F0EEF7]">
                            <Link
                                :href="route('admin.customers.show', customer.id)"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-[#3B76DF] bg-[#EEF4FE] hover:bg-[#E1ECFD] border border-[#C5DAFC] transition"
                            >
                                <Eye class="w-3.5 h-3.5" />
                                <span>Ver</span>
                            </Link>
                            <Link
                                :href="route('admin.customers.edit', customer.id)"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-[#5F5DC4] bg-[#ECECFB] hover:bg-[#E1E0F9] border border-[#DCD9F4] transition"
                            >
                                <Pencil class="w-3.5 h-3.5" />
                                <span>Editar</span>
                            </Link>
                            <button
                                type="button"
                                @click="confirmDelete(customer)"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-[#C93266] bg-[#FDECF2] hover:bg-[#FCE0EA] border border-[#F9C4D6] transition cursor-pointer"
                            >
                                <Trash2 class="w-3.5 h-3.5" />
                                <span>Borrar</span>
                            </button>
                        </div>
                    </div>

                    <!-- Estado vacío en móvil -->
                    <div
                        v-if="customers.data.length === 0"
                        class="bg-white rounded-2xl border border-[#E6E4F0] p-10 text-center"
                    >
                        <div class="mx-auto h-12 w-12 text-[#598FEF] flex items-center justify-center rounded-2xl bg-[#EEF4FE] border border-[#C5DAFC] mb-3">
                            <Users class="w-5 h-5" />
                        </div>
                        <h4 class="text-sm font-bold text-[#1E1545]">No se encontraron clientes</h4>
                        <p class="text-xs text-[#7D7890] mt-1">No hay registros con los filtros seleccionados.</p>
                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="mt-4 inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-semibold text-[#C93266] bg-[#FDECF2] hover:bg-[#FCE0EA] border border-[#F9C4D6] transition cursor-pointer"
                        >
                            Restablecer filtros
                        </button>
                    </div>

                    <div
                        v-if="customers.total > 0"
                        class="bg-white rounded-2xl border border-[#E6E4F0] px-4 py-2.5 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)]"
                    >
                        <PaginationBar :paginator="customers" item-label="clientes" />
                    </div>
                </div>

                <!-- VISTA ESCRITORIO (>= MD): TABLA SIMPLIFICADA Y LIMPIA -->
                <div class="hidden md:block bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#F0EEF7] text-left">
                            <thead class="bg-[#F8F7FC] text-[11px] uppercase tracking-wider text-[#7D7890] font-bold border-b border-[#F0EEF7]">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-6 pr-4">Cliente</th>
                                    <th scope="col" class="px-4 py-3.5">Teléfono</th>
                                    <th scope="col" class="px-4 py-3.5">Envases (20L)</th>
                                    <th scope="col" class="px-4 py-3.5">Zona y domicilio</th>
                                    <th scope="col" class="relative py-3.5 pl-4 pr-6 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F0EEF7] bg-white text-sm">
                                <tr
                                    v-for="customer in customers.data"
                                    :key="customer.id"
                                    class="hover:bg-[#F8F7FC]/85 transition-colors duration-150 group"
                                >
                                    <!-- Cliente: Avatar, Nombre / Apodo y Acceso integrado -->
                                    <td class="py-3.5 pl-6 pr-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="h-10 w-10 rounded-xl border flex items-center justify-center font-bold text-xs tracking-wide shrink-0"
                                                :class="getAvatarClasses(customer)"
                                            >
                                                {{ getInitials(customer) }}
                                            </div>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <Link
                                                        :href="route('admin.customers.show', customer.id)"
                                                        class="font-bold text-[#1E1545] group-hover:text-[#5F5DC4] leading-snug transition"
                                                    >
                                                        {{ customer.name || (customer.nickname ? `"${customer.nickname}"` : 'Cliente Particular') }}
                                                    </Link>
                                                    <span
                                                        v-if="customer.name && customer.nickname"
                                                        class="text-xs text-[#7D7890] font-medium"
                                                    >
                                                        "{{ customer.nickname }}"
                                                    </span>
                                                </div>
                                                <div class="flex items-center gap-1.5 mt-0.5 text-[11px] font-semibold">
                                                    <span
                                                        class="h-1.5 w-1.5 rounded-full"
                                                        :class="customer.has_account ? 'bg-[#089D9B]' : 'bg-[#FA9B13]'"
                                                    ></span>
                                                    <span :class="customer.has_account ? 'text-[#077B79]' : 'text-[#9A5508]'">
                                                        {{ customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Teléfono (solo si existe; sin textos grises repetitivos) -->
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <a
                                            v-if="hasValidPhone(customer)"
                                            :href="`tel:${customer.phone}`"
                                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#1E1545] hover:text-[#3B76DF] tabular-nums transition"
                                        >
                                            <Phone class="w-3.5 h-3.5 text-[#598FEF] shrink-0" />
                                            <span>{{ customer.phone }}</span>
                                        </a>
                                        <span v-else class="text-xs font-medium text-[#B8B3C7]">—</span>
                                    </td>

                                    <!-- Envases (Modalidad única de 20L) -->
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                        <span
                                            v-if="!customer.has_account"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#F4F3F8] text-[#5B5670] border border-[#E4E1EE]"
                                        >
                                            <SlidersHorizontal class="w-3 h-3 text-[#7D7890]" />
                                            <span>Modalidad libre</span>
                                        </span>
                                        <span
                                            v-else-if="customer.bottle_type === 'fixed'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4] tabular-nums"
                                        >
                                            <Tag class="w-3 h-3" />
                                            <span>Fijos: {{ customer.fixed_bottles_count }}</span>
                                        </span>
                                        <span
                                            v-else-if="customer.bottle_type === 'exchange'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#DCF6F6] text-[#077B79] border border-[#99E6E5] tabular-nums"
                                        >
                                            <RefreshCw class="w-3 h-3" />
                                            <span>Cambios: {{ customer.exchange_bottles_count }}</span>
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FFEED1] text-[#9A5508] border border-[#F3DFC2]"
                                        >
                                            Sin configurar
                                        </span>
                                    </td>

                                    <!-- Zona y Domicilio resumido en 1 línea -->
                                    <td class="px-4 py-3.5 text-xs max-w-[260px]">
                                        <div v-if="customer.has_address" class="space-y-1">
                                            <span
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] border"
                                                :class="getZoneBadgeClass(customer.zone_label)"
                                            >
                                                {{ customer.zone_label }}
                                            </span>
                                            <p
                                                v-if="customer.main_address"
                                                class="text-[11px] text-[#7D7890] truncate pl-0.5"
                                                :title="customer.main_address"
                                            >
                                                {{ customer.main_address }}
                                            </p>
                                        </div>
                                        <span v-else class="text-xs font-medium text-[#B8B3C7]">—</span>
                                    </td>

                                    <!-- Acciones -->
                                    <td class="whitespace-nowrap py-3.5 pl-4 pr-6 text-right text-xs">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <Link
                                                :href="route('admin.customers.show', customer.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#3B76DF] bg-[#EEF4FE] hover:bg-[#598FEF] hover:text-white border border-[#C5DAFC] hover:border-[#598FEF] rounded-lg transition"
                                                title="Ver detalles del cliente"
                                                aria-label="Ver detalles del cliente"
                                            >
                                                <Eye class="w-4 h-4" />
                                            </Link>

                                            <Link
                                                :href="route('admin.customers.edit', customer.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#5F5DC4] bg-[#ECECFB] hover:bg-[#5F5DC4] hover:text-white border border-[#DCD9F4] hover:border-[#5F5DC4] rounded-lg transition"
                                                title="Editar datos del cliente"
                                                aria-label="Editar datos del cliente"
                                            >
                                                <Pencil class="w-4 h-4" />
                                            </Link>

                                            <button
                                                type="button"
                                                @click="confirmDelete(customer)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#C93266] bg-[#FDECF2] hover:bg-[#F45288] hover:text-white border border-[#F9C4D6] hover:border-[#F45288] rounded-lg transition cursor-pointer"
                                                title="Borrar cliente"
                                                aria-label="Borrar cliente"
                                            >
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Estado Vacío en tabla -->
                                <tr v-if="customers.data.length === 0">
                                    <td colspan="5" class="px-6 py-14 text-center">
                                        <div class="max-w-xs mx-auto">
                                            <div class="mx-auto h-12 w-12 text-[#598FEF] flex items-center justify-center rounded-2xl bg-[#EEF4FE] border border-[#C5DAFC] mb-3">
                                                <Users class="w-5 h-5" />
                                            </div>
                                            <h4 class="text-sm font-bold text-[#1E1545]">No se encontraron clientes</h4>
                                            <p class="text-xs text-[#7D7890] mt-1">
                                                No existen clientes que coincidan con los filtros aplicados.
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
                        v-if="customers.total > 0"
                        class="px-6 py-2.5 bg-[#F8F7FC] border-t border-[#F0EEF7]"
                    >
                        <PaginationBar :paginator="customers" item-label="clientes" />
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
