<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { confirmAction } from '@/utils/swal';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';

useAutoRefreshOnFocus(['customers']);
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
        ? 'bg-[#2B95E0] text-white border-transparent shadow-sm'
        : 'bg-[#0B1F3A] text-white border-transparent shadow-sm';
};

const getZoneBadgeClass = (zoneLabel) => {
    if (!zoneLabel || zoneLabel === 'Sin zona asignada') {
        return 'bg-[#F4F9FD] text-[#64748B] border-[#D4E4F4] font-semibold';
    }
    if (zoneLabel === 'Otro municipio') {
        return 'bg-[#C91F47] text-white border-transparent font-bold';
    }
    if (zoneLabel.includes('Norte')) {
        return 'bg-[#2B95E0] text-white border-transparent font-bold';
    }
    if (zoneLabel.includes('Sur')) {
        return 'bg-[#10B981] text-white border-transparent font-bold';
    }
    if (zoneLabel.includes('Este')) {
        return 'bg-[#4F46E5] text-white border-transparent font-bold';
    }
    if (zoneLabel.includes('Oeste')) {
        return 'bg-[#D97706] text-white border-transparent font-bold';
    }
    return 'bg-[#2B95E0] text-white border-transparent font-bold';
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
                icon="fa-solid fa-address-book"
                accent="indigo"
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
                        class="inline-flex items-center gap-1.5 px-4 py-2 bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs sm:text-sm font-bold rounded-full shadow-sm transition duration-150 active:scale-[0.98]"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Nuevo Cliente</span>
                    </Link>
                </template>
            </AdminPageHeader>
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
                                placeholder="Buscar por nombre, apodo o teléfono..."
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
                            <!-- Filtro por Zona de Reparto -->
                            <select
                                v-model="zone"
                                class="w-full md:w-44 lg:w-48 h-10 px-3.5 text-xs sm:text-sm bg-[#F4F9FD] focus:bg-white border border-[#D4E4F4] rounded-full focus:ring-2 focus:ring-[#4F46E5]/15 focus:border-[#4F46E5] text-[#0B1F3A] font-bold transition"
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
                                class="w-full md:w-40 lg:w-44 h-10 px-3.5 text-xs sm:text-sm bg-[#F4F9FD] focus:bg-white border border-[#D4E4F4] rounded-full focus:ring-2 focus:ring-[#4F46E5]/15 focus:border-[#4F46E5] text-[#0B1F3A] font-bold transition"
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
                            class="inline-flex items-center justify-center gap-1.5 px-3.5 h-10 text-xs font-bold text-white bg-[#C91F47] hover:bg-[#A61739] rounded-full transition shrink-0 cursor-pointer shadow-sm"
                            title="Limpiar todos los filtros"
                        >
                            <X class="w-3.5 h-3.5" />
                            <span>Limpiar</span>
                        </button>
                    </div>

                    <!-- Resumen solo cuando hay filtro activo o cargando (evita repetir el total del encabezado) -->
                    <div
                        v-if="hasActiveFilters() || isLoading"
                        class="mt-3 pt-2.5 border-t border-[#EBF3FA] flex items-center justify-between gap-2 text-xs text-[#64748B]"
                    >
                        <div class="flex items-center gap-2 tabular-nums">
                            <span>
                                <strong class="text-[#0B1F3A] font-bold">{{ customers.total }}</strong>
                                {{ customers.total === 1 ? 'resultado' : 'resultados' }}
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

                <!-- VISTA MÓVIL (< MD): TARJETAS LIMPIAS SIN PASTELES -->
                <div class="md:hidden space-y-3">
                    <div
                        v-for="customer in customers.data"
                        :key="`m-${customer.id}`"
                        class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-4 space-y-3"
                    >
                        <!-- Cabecera tarjeta: Identidad completa + Zona sólida -->
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold text-[15px] text-[#0B1F3A] leading-tight break-words" style="font-family: 'Outfit', sans-serif;">
                                    {{ customer.nickname || customer.name || 'Cliente Particular' }}
                                </p>
                                <p v-if="customer.nickname && customer.name" class="text-xs font-medium text-[#52657A] leading-snug break-words mt-0.5">
                                    {{ customer.name }}
                                </p>

                                <div class="flex items-center gap-2 flex-wrap mt-1.5 text-[11px]">
                                    <span class="inline-flex items-center gap-1 font-bold" :class="customer.has_account ? 'text-[#2B95E0]' : 'text-[#64748B]'">
                                        <span class="h-1.5 w-1.5 rounded-full" :class="customer.has_account ? 'bg-[#2B95E0]' : 'bg-[#94A3B8]'"></span>
                                        {{ customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                    </span>
                                    <span class="text-[#CBD5E1]">·</span>
                                    <span v-if="!customer.has_account" class="font-semibold text-[#475569]">Modalidad libre</span>
                                    <span v-else-if="customer.bottle_type === 'fixed'" class="font-bold text-[#4F46E5] tabular-nums">
                                        {{ customer.fixed_bottles_count }} {{ customer.fixed_bottles_count === 1 ? 'fijo' : 'fijos' }}
                                    </span>
                                    <span v-else-if="customer.bottle_type === 'exchange'" class="font-bold text-[#2B95E0] tabular-nums">
                                        {{ customer.exchange_bottles_count }} cambio
                                    </span>
                                    <span v-else class="font-semibold text-[#D97706]">Sin configurar</span>
                                </div>
                            </div>

                            <span
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] border shrink-0"
                                :class="getZoneBadgeClass(customer.zone_label)"
                            >
                                {{ customer.zone_label }}
                            </span>
                        </div>

                        <!-- Domicilio + Teléfono -->
                        <div
                            v-if="(customer.has_address && customer.main_address) || hasValidPhone(customer)"
                            class="rounded-2xl bg-[#F4F9FD] border border-[#E2EEF9] px-3 py-2 flex items-center justify-between gap-2.5"
                        >
                            <div v-if="customer.has_address && customer.main_address" class="flex items-center gap-1.5 text-xs text-[#475569] min-w-0 flex-1">
                                <MapPin class="w-3.5 h-3.5 text-[#2B95E0] shrink-0" />
                                <span class="truncate font-medium">{{ customer.main_address }}</span>
                            </div>
                            <a
                                v-if="hasValidPhone(customer)"
                                :href="`tel:${customer.phone}`"
                                class="inline-flex items-center gap-1 text-xs font-bold text-[#2B95E0] tabular-nums shrink-0"
                            >
                                <Phone class="w-3 h-3" />
                                <span>{{ customer.phone }}</span>
                            </a>
                        </div>

                        <!-- Acciones táctiles limpias en píldora -->
                        <div class="flex items-center gap-2 pt-2 border-t border-[#EBF3FA]">
                            <Link
                                :href="route('admin.customers.show', customer.id)"
                                class="flex-1 h-9 inline-flex items-center justify-center gap-1.5 px-3 rounded-full text-xs font-bold text-white bg-[#0B1F3A] hover:bg-[#143056] transition shadow-sm"
                            >
                                <Eye class="w-3.5 h-3.5" />
                                <span>Ver</span>
                            </Link>
                            <Link
                                :href="route('admin.customers.edit', customer.id)"
                                class="flex-1 h-9 inline-flex items-center justify-center gap-1.5 px-3 rounded-full text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] hover:bg-[#E2EFFB] border border-[#BFD6EC] transition"
                            >
                                <Pencil class="w-3.5 h-3.5 text-[#4F46E5]" />
                                <span>Editar</span>
                            </Link>
                            <button
                                type="button"
                                @click="confirmDelete(customer)"
                                class="h-9 w-9 inline-flex items-center justify-center rounded-full text-[#C91F47] bg-[#F4F9FD] hover:bg-[#C91F47] hover:text-white border border-[#D4E4F4] hover:border-[#C91F47] transition cursor-pointer shrink-0"
                                title="Borrar cliente"
                                aria-label="Borrar cliente"
                            >
                                <Trash2 class="w-3.5 h-3.5" />
                            </button>
                        </div>
                    </div>

                    <!-- Estado vacío en móvil -->
                    <div
                        v-if="customers.data.length === 0"
                        class="bg-white rounded-[22px] border border-[#D4E4F4] p-10 text-center"
                    >
                        <div class="mx-auto h-12 w-12 text-white flex items-center justify-center rounded-2xl bg-[#2B95E0] mb-3 shadow-sm">
                            <Users class="w-5 h-5" />
                        </div>
                        <h4 class="text-sm font-bold text-[#0B1F3A]">No se encontraron clientes</h4>
                        <p class="text-xs text-[#5A7490] mt-1">No hay registros con los filtros seleccionados.</p>
                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="mt-4 inline-flex items-center px-4 py-2 rounded-full text-xs font-bold text-white bg-[#C91F47] hover:bg-[#A8163A] transition cursor-pointer shadow-sm"
                        >
                            Restablecer filtros
                        </button>
                    </div>

                    <div
                        v-if="customers.total > 0"
                        class="bg-white rounded-2xl border border-[#D4E4F4] px-4 py-2.5 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)]"
                    >
                        <PaginationBar :paginator="customers" item-label="clientes" />
                    </div>
                </div>

                <!-- VISTA ESCRITORIO (>= MD): TABLA SIMPLIFICADA Y LIMPIA -->
                <div class="hidden md:block bg-white rounded-2xl border border-[#D4E4F4] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#F0EEF7] text-left">
                            <thead class="bg-[#F4F9FD] text-[11px] uppercase tracking-wider text-[#7D7890] font-bold border-b border-[#F0EEF7]">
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
                                    class="hover:bg-[#F4F9FD]/85 transition-colors duration-150 group"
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
                                                        class="font-bold text-[#0B1F3A] group-hover:text-[#4F46E5] leading-snug transition"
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
                                                        :class="customer.has_account ? 'bg-[#089D9B]' : 'bg-[#D97706]'"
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
                                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0B1F3A] hover:text-[#2B95E0] tabular-nums transition"
                                        >
                                            <Phone class="w-3.5 h-3.5 text-[#2B95E0] shrink-0" />
                                            <span>{{ customer.phone }}</span>
                                        </a>
                                        <span v-else class="text-xs font-medium text-[#B8B3C7]">—</span>
                                    </td>

                                    <!-- Envases (Modalidad única de 20L) -->
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                        <span
                                            v-if="!customer.has_account"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#F4F9FD] text-[#5B5670] border border-[#E4E1EE]"
                                        >
                                            <SlidersHorizontal class="w-3 h-3 text-[#7D7890]" />
                                            <span>Modalidad libre</span>
                                        </span>
                                        <span
                                            v-else-if="customer.bottle_type === 'fixed'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#4F46E5] text-white tabular-nums"
                                        >
                                            <Tag class="w-3 h-3" />
                                            <span>Fijos: {{ customer.fixed_bottles_count }}</span>
                                        </span>
                                        <span
                                            v-else-if="customer.bottle_type === 'exchange'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#2B95E0] text-white tabular-nums"
                                        >
                                            <RefreshCw class="w-3 h-3" />
                                            <span>Cambios: {{ customer.exchange_bottles_count }}</span>
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#0B1F3A] text-white"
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
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#0B1F3A] bg-[#F4F9FD] hover:bg-[#0B1F3A] hover:text-white border border-[#BFD6EC] hover:border-[#0B1F3A] rounded-full transition"
                                                title="Ver detalles del cliente"
                                                aria-label="Ver detalles del cliente"
                                            >
                                                <Eye class="w-4 h-4" />
                                            </Link>

                                            <Link
                                                :href="route('admin.customers.edit', customer.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-white bg-[#4F46E5] hover:bg-[#4338CA] rounded-full transition shadow-sm"
                                                title="Editar datos del cliente"
                                                aria-label="Editar datos del cliente"
                                            >
                                                <Pencil class="w-3.5 h-3.5" />
                                            </Link>

                                            <button
                                                type="button"
                                                @click="confirmDelete(customer)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-white bg-[#C91F47] hover:bg-[#A8163A] rounded-full transition cursor-pointer shadow-sm"
                                                title="Borrar cliente"
                                                aria-label="Borrar cliente"
                                            >
                                                <Trash2 class="w-3.5 h-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Estado Vacío en tabla -->
                                <tr v-if="customers.data.length === 0">
                                    <td colspan="5" class="px-6 py-14 text-center">
                                        <div class="max-w-xs mx-auto">
                                            <div class="mx-auto h-12 w-12 text-white flex items-center justify-center rounded-2xl bg-[#2B95E0] mb-3 shadow-sm">
                                                <Users class="w-5 h-5" />
                                            </div>
                                            <h4 class="text-sm font-bold text-[#0B1F3A]">No se encontraron clientes</h4>
                                            <p class="text-xs text-[#5A7490] mt-1">
                                                No existen clientes que coincidan con los filtros aplicados.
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
                        v-if="customers.total > 0"
                        class="px-6 py-2.5 bg-[#F4F9FD] border-t border-[#F0EEF7]"
                    >
                        <PaginationBar :paginator="customers" item-label="clientes" />
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
