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
    Mail,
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

const hasValidEmail = (customer) => {
    return Boolean(customer?.email && customer.email !== 'Sin correo registrado');
};

const getAvatarClasses = (customer) => {
    return customer?.has_account
        ? 'bg-[#EFF6FF] text-[#1D4ED8] border-[#DBEAFE]'
        : 'bg-[#FEF3C7] text-[#B45309] border-[#FDE68A]';
};

const getZoneBadgeClass = (zoneLabel) => {
    if (!zoneLabel || zoneLabel === 'Sin zona asignada') {
        return 'bg-[#F4F3F8] text-[#747181] border-[#E7E4ED] font-medium';
    }
    if (zoneLabel === 'Otro municipio') {
        return 'bg-[#FFF1F2] text-[#BE123C] border-[#FECDD3] font-semibold';
    }
    if (zoneLabel.includes('Norte')) {
        return 'bg-[#EFF6FF] text-[#1D4ED8] border-[#DBEAFE] font-semibold';
    }
    if (zoneLabel.includes('Sur')) {
        return 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0] font-semibold';
    }
    if (zoneLabel.includes('Este')) {
        return 'bg-[#F3E8FF] text-[#6B21A8] border-[#E9D5FF] font-semibold';
    }
    if (zoneLabel.includes('Oeste')) {
        return 'bg-[#FEF3C7] text-[#B45309] border-[#FDE68A] font-semibold';
    }
    return 'bg-[#EFF6FF] text-[#1D4ED8] border-[#DBEAFE] font-semibold';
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
                :badge-text="`${totalCustomersCount} registrados`"
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Clientes' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('admin.customers.create')"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-[#1E1545] hover:bg-violet-50 sm:bg-[#1E1545] sm:hover:bg-[#2B1F60] sm:text-white text-xs sm:text-sm font-bold sm:font-semibold rounded-xl shadow-[0_1px_2px_rgba(30,21,69,0.12)] transition duration-150 active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1E1545]/30"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Nuevo Cliente</span>
                    </Link>
                </template>
            </AdminPageHeader>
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
                                placeholder="Buscar por nombre, apodo, teléfono..."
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
                            <!-- Filtro por Zona de Reparto -->
                            <select
                                v-model="zone"
                                class="w-full md:w-48 lg:w-52 py-2.5 px-3 text-xs sm:text-sm bg-[#F8F7FB] focus:bg-white border border-[#E7E4ED] rounded-xl focus:ring-2 focus:ring-[#2563EB]/15 focus:border-[#2563EB] text-[#1E1545] font-medium transition"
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
                                class="w-full md:w-44 lg:w-48 py-2.5 px-3 text-xs sm:text-sm bg-[#F8F7FB] focus:bg-white border border-[#E7E4ED] rounded-xl focus:ring-2 focus:ring-[#2563EB]/15 focus:border-[#2563EB] text-[#1E1545] font-medium transition"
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
                                Mostrando <strong class="text-[#1E1545] tabular-nums">{{ customers.total }}</strong>
                                {{ customers.total === 1 ? 'cliente encontrado' : 'clientes encontrados' }}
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
                        v-for="customer in customers.data"
                        :key="`m-${customer.id}`"
                        class="bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_1px_2px_rgba(30,21,69,0.03)] p-4 space-y-3"
                    >
                        <!-- Cabecera tarjeta -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3 min-w-0">
                                <div
                                    class="h-10 w-10 rounded-xl border flex items-center justify-center font-bold text-xs shrink-0"
                                    :class="getAvatarClasses(customer)"
                                >
                                    {{ getInitials(customer) }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-bold text-sm text-[#1E1545] leading-snug">
                                            {{ customer.name || (customer.nickname ? `"${customer.nickname}"` : 'Cliente Particular') }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1.5 flex-wrap mt-1">
                                        <span
                                            v-if="customer.name && customer.nickname"
                                            class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold text-[#1E1545] bg-[#F4F3F8] border border-[#E7E4ED]"
                                        >
                                            "{{ customer.nickname }}"
                                        </span>
                                        <span
                                            v-if="customer.code"
                                            class="text-[11px] font-medium text-[#8E8A9B] tabular-nums"
                                        >
                                            {{ customer.code }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border shrink-0"
                                :class="customer.has_account ? 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]' : 'bg-[#FEF3C7] text-[#B45309] border-[#FDE68A]'"
                            >
                                <span class="h-1.5 w-1.5 rounded-full" :class="customer.has_account ? 'bg-[#059669]' : 'bg-[#D97706]'"></span>
                                {{ customer.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                            </span>
                        </div>

                        <!-- Metadatos en chips limpios sin cajas pesadas -->
                        <div class="flex flex-wrap items-center gap-2 pt-0.5">
                            <!-- Botellones -->
                            <span
                                v-if="!customer.has_account"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-[#F8F7FB] text-[#5B5868] border border-[#E7E4ED]"
                            >
                                <SlidersHorizontal class="w-3 h-3 text-[#8E8A9B]" />
                                Modalidad libre
                            </span>
                            <span
                                v-else-if="customer.bottle_type === 'fixed'"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-[#F4F3F8] text-[#1E1545] border border-[#E7E4ED] tabular-nums"
                            >
                                <Tag class="w-3 h-3 text-[#6E6A7C]" />
                                Fijos: {{ customer.fixed_bottles_count }}
                            </span>
                            <span
                                v-else-if="customer.bottle_type === 'exchange'"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-[#EFF6FF] text-[#1D4ED8] border border-[#DBEAFE] tabular-nums"
                            >
                                <RefreshCw class="w-3 h-3" />
                                Cambios: {{ customer.exchange_bottles_count }}
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-[#FEF3C7] text-[#B45309] border border-[#FDE68A]"
                            >
                                Sin configurar
                            </span>

                            <!-- Zona -->
                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] border"
                                :class="getZoneBadgeClass(customer.zone_label)"
                            >
                                {{ customer.zone_label }}
                            </span>
                        </div>

                        <!-- Contacto y Domicilio -->
                        <div class="space-y-1.5 text-xs pt-1">
                            <div class="flex items-center justify-between gap-3 flex-wrap">
                                <a
                                    v-if="hasValidPhone(customer)"
                                    :href="`tel:${customer.phone}`"
                                    class="inline-flex items-center gap-1.5 font-semibold text-[#1D4ED8] hover:underline tabular-nums"
                                >
                                    <Phone class="w-3.5 h-3.5 shrink-0" />
                                    <span>{{ customer.phone }}</span>
                                </a>
                                <span v-else class="inline-flex items-center gap-1.5 text-[#A6A3B2] italic">
                                    <Phone class="w-3.5 h-3.5 shrink-0" />
                                    <span>Sin teléfono</span>
                                </span>

                                <span
                                    v-if="hasValidEmail(customer)"
                                    class="inline-flex items-center gap-1.5 text-[#747181] truncate max-w-[200px]"
                                >
                                    <Mail class="w-3.5 h-3.5 text-[#9B97A8] shrink-0" />
                                    <span class="truncate">{{ customer.email }}</span>
                                </span>
                            </div>

                            <div class="flex items-start gap-1.5 text-[#5B5868]">
                                <MapPin class="w-3.5 h-3.5 text-[#9B97A8] mt-0.5 shrink-0" />
                                <span v-if="customer.has_address" class="line-clamp-2 leading-relaxed text-[#292638]">
                                    {{ customer.main_address }}
                                </span>
                                <span v-else class="text-[#A6A3B2] italic">Sin domicilio registrado</span>
                            </div>
                        </div>

                        <!-- Acciones táctiles equilibradas -->
                        <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-[#F4F3F8]">
                            <Link
                                :href="route('admin.customers.show', customer.id)"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-[#1D4ED8] bg-[#EFF6FF] hover:bg-[#DBEAFE] border border-[#DBEAFE] transition"
                            >
                                <Eye class="w-3.5 h-3.5" />
                                <span>Ver</span>
                            </Link>
                            <Link
                                :href="route('admin.customers.edit', customer.id)"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-[#1E1545] bg-[#F8F7FB] hover:bg-[#EFEDF5] border border-[#E7E4ED] transition"
                            >
                                <Pencil class="w-3.5 h-3.5" />
                                <span>Editar</span>
                            </Link>
                            <button
                                type="button"
                                @click="confirmDelete(customer)"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-[#BE123C] bg-[#FFF1F2] hover:bg-[#FFE4E6] border border-[#FECDD3] transition cursor-pointer"
                            >
                                <Trash2 class="w-3.5 h-3.5" />
                                <span>Borrar</span>
                            </button>
                        </div>
                    </div>

                    <!-- Estado vacío en móvil -->
                    <div
                        v-if="customers.data.length === 0"
                        class="bg-white rounded-2xl border border-[#E7E4ED] p-10 text-center"
                    >
                        <div class="mx-auto h-12 w-12 text-[#747181] flex items-center justify-center rounded-2xl bg-[#F8F7FB] border border-[#E7E4ED] mb-3">
                            <Users class="w-5 h-5" />
                        </div>
                        <h4 class="text-sm font-semibold text-[#1E1545]">No se encontraron clientes</h4>
                        <p class="text-xs text-[#747181] mt-1">No hay registros con los filtros seleccionados.</p>
                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="mt-4 inline-flex items-center px-3.5 py-2 rounded-xl text-xs font-semibold text-[#1E1545] bg-[#F4F3F8] hover:bg-[#E7E4ED] transition cursor-pointer"
                        >
                            Restablecer filtros
                        </button>
                    </div>

                    <div
                        v-if="customers.total > 0"
                        class="bg-white rounded-2xl border border-[#E7E4ED] px-4 py-3"
                    >
                        <PaginationBar :paginator="customers" item-label="clientes" />
                    </div>
                </div>

                <!-- VISTA ESCRITORIO (>= MD): TABLA LIMPIA -->
                <div class="hidden md:block bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_1px_2px_rgba(30,21,69,0.04)] overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#F0EEF5] text-left">
                            <thead class="bg-[#F8F7FB] text-[11px] uppercase tracking-wider text-[#747181] font-semibold border-b border-[#E7E4ED]">
                                <tr>
                                    <th scope="col" class="py-3.5 pl-6 pr-4">Cliente</th>
                                    <th scope="col" class="px-4 py-3.5">Contacto</th>
                                    <th scope="col" class="px-4 py-3.5">Botellones (20L)</th>
                                    <th scope="col" class="px-4 py-3.5">Domicilio y Zona</th>
                                    <th scope="col" class="px-4 py-3.5">Acceso</th>
                                    <th scope="col" class="relative py-3.5 pl-4 pr-6 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F0EEF5] bg-white text-sm">
                                <tr
                                    v-for="customer in customers.data"
                                    :key="customer.id"
                                    class="hover:bg-[#F8F7FB]/80 transition-colors duration-150"
                                >
                                    <!-- Cliente: Avatar suave, Nombre, Apodo y Código -->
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
                                                    <span class="font-semibold text-[#1E1545] leading-snug">
                                                        {{ customer.name || (customer.nickname ? `"${customer.nickname}"` : 'Cliente Particular') }}
                                                    </span>
                                                    <span
                                                        v-if="customer.name && customer.nickname"
                                                        class="text-[#1E1545] bg-[#F4F3F8] border border-[#E7E4ED] px-1.5 py-0.5 rounded-md text-[10px] font-semibold"
                                                    >
                                                        "{{ customer.nickname }}"
                                                    </span>
                                                </div>
                                                <div v-if="customer.code" class="text-[11px] text-[#8E8A9B] mt-0.5 tabular-nums">
                                                    {{ customer.code }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Contacto: Teléfono y Correo -->
                                    <td class="px-4 py-3.5">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-1.5 text-xs">
                                                <Phone class="w-3.5 h-3.5 text-[#9B97A8] shrink-0" />
                                                <a
                                                    v-if="hasValidPhone(customer)"
                                                    :href="`tel:${customer.phone}`"
                                                    class="font-semibold text-[#1E1545] hover:text-[#1D4ED8] tabular-nums transition"
                                                >
                                                    {{ customer.phone }}
                                                </a>
                                                <span v-else class="text-[#A6A3B2] italic">Sin teléfono</span>
                                            </div>
                                            <div class="flex items-center gap-1.5 text-[11px]">
                                                <Mail class="w-3 h-3 text-[#A6A3B2] shrink-0" />
                                                <span
                                                    v-if="hasValidEmail(customer)"
                                                    class="text-[#747181] truncate max-w-[220px]"
                                                    :title="customer.email"
                                                >
                                                    {{ customer.email }}
                                                </span>
                                                <span v-else class="text-[#A6A3B2] italic">Sin correo</span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Botellones (Modalidad exclusiva de 20L) -->
                                    <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                        <span
                                            v-if="!customer.has_account"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#F8F7FB] text-[#5B5868] border border-[#E7E4ED]"
                                        >
                                            <SlidersHorizontal class="w-3 h-3 text-[#8E8A9B]" />
                                            <span>Modalidad libre</span>
                                        </span>
                                        <span
                                            v-else-if="customer.bottle_type === 'fixed'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#F4F3F8] text-[#1E1545] border border-[#E7E4ED] tabular-nums"
                                        >
                                            <Tag class="w-3 h-3 text-[#6E6A7C]" />
                                            <span>Fijos: {{ customer.fixed_bottles_count }}</span>
                                        </span>
                                        <span
                                            v-else-if="customer.bottle_type === 'exchange'"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#EFF6FF] text-[#1D4ED8] border border-[#DBEAFE] tabular-nums"
                                        >
                                            <RefreshCw class="w-3 h-3" />
                                            <span>Cambios: {{ customer.exchange_bottles_count }}</span>
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#B45309] border border-[#FDE68A]"
                                        >
                                            Sin configurar
                                        </span>
                                    </td>

                                    <!-- Domicilio y Zona -->
                                    <td class="px-4 py-3.5 text-xs text-[#747181] max-w-xs md:max-w-sm lg:max-w-md xl:max-w-xl">
                                        <div v-if="customer.has_address" class="space-y-1.5">
                                            <div class="flex items-start gap-1.5">
                                                <MapPin class="w-3.5 h-3.5 text-[#9B97A8] mt-0.5 shrink-0" />
                                                <span class="line-clamp-2 text-xs text-[#292638] leading-snug" :title="customer.main_address">
                                                    {{ customer.main_address }}
                                                </span>
                                            </div>
                                            <div class="pl-5">
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] border"
                                                    :class="getZoneBadgeClass(customer.zone_label)"
                                                >
                                                    {{ customer.zone_label }}
                                                </span>
                                            </div>
                                        </div>
                                        <div v-else class="text-xs text-[#A6A3B2] italic">
                                            Sin domicilio registrado
                                        </div>
                                    </td>

                                    <!-- Tipo de Acceso (Con cuenta / Sin cuenta) -->
                                    <td class="whitespace-nowrap px-4 py-3.5">
                                        <span
                                            v-if="customer.has_account"
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#059669]"></span>
                                            <span>Con cuenta</span>
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FEF3C7] text-[#B45309] border border-[#FDE68A]"
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#D97706]"></span>
                                            <span>Sin cuenta</span>
                                        </span>
                                    </td>

                                    <!-- Columna Acciones -->
                                    <td class="whitespace-nowrap py-3.5 pl-4 pr-6 text-right text-xs">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <Link
                                                :href="route('admin.customers.show', customer.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#5B5868] hover:text-[#1D4ED8] bg-white hover:bg-[#EFF6FF] border border-[#E7E4ED] hover:border-[#DBEAFE] rounded-lg transition"
                                                title="Ver detalles del cliente"
                                                aria-label="Ver detalles del cliente"
                                            >
                                                <Eye class="w-4 h-4" />
                                            </Link>

                                            <Link
                                                :href="route('admin.customers.edit', customer.id)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#5B5868] hover:text-[#1E1545] bg-white hover:bg-[#F4F3F8] border border-[#E7E4ED] rounded-lg transition"
                                                title="Editar datos del cliente"
                                                aria-label="Editar datos del cliente"
                                            >
                                                <Pencil class="w-4 h-4" />
                                            </Link>

                                            <button
                                                type="button"
                                                @click="confirmDelete(customer)"
                                                class="h-8 w-8 inline-flex items-center justify-center text-[#5B5868] hover:text-[#BE123C] bg-white hover:bg-[#FFF1F2] border border-[#E7E4ED] hover:border-[#FECDD3] rounded-lg transition cursor-pointer"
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
                                    <td colspan="6" class="px-6 py-14 text-center">
                                        <div class="max-w-xs mx-auto">
                                            <div class="mx-auto h-12 w-12 text-[#747181] flex items-center justify-center rounded-2xl bg-[#F8F7FB] border border-[#E7E4ED] mb-3">
                                                <Users class="w-5 h-5" />
                                            </div>
                                            <h4 class="text-sm font-semibold text-[#1E1545]">No se encontraron clientes</h4>
                                            <p class="text-xs text-[#747181] mt-1">
                                                No existen clientes particulares que coincidan con los filtros aplicados.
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
                        v-if="customers.total > 0"
                        class="px-6 pb-4 bg-white border-t border-[#F0EEF5]"
                    >
                        <PaginationBar :paginator="customers" item-label="clientes" />
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
