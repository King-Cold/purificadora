<script setup>
import { computed, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowUpRight,
    Ban,
    Calendar,
    CheckCheck,
    CheckCircle2,
    ClipboardList,
    Clock,
    Eye,
    MapPin,
    PackageOpen,
    RefreshCw,
    Search,
    Tag,
    Truck,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    orders: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', status: 'all', date_from: '', date_to: '' }),
    },
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'all');
const dateFrom = ref(props.filters.date_from || '');
const dateTo = ref(props.filters.date_to || '');
const showDateFilters = ref(Boolean(dateFrom.value || dateTo.value));

useAutoRefreshOnFocus(['orders']);

let searchDebounceTimer = null;

const applyFilters = () => {
    router.get(
        route('admin.orders.index'),
        {
            search: search.value || undefined,
            status: status.value !== 'all' ? status.value : undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const onSearchInput = () => {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
        applyFilters();
    }, 350);
};

const clearSearch = () => {
    search.value = '';
    applyFilters();
};

const selectStatus = (statusKey) => {
    status.value = statusKey;
    applyFilters();
};

const resetFilters = () => {
    search.value = '';
    status.value = 'all';
    dateFrom.value = '';
    dateTo.value = '';
    showDateFilters.value = false;
    applyFilters();
};

const hasActiveFilters = () => {
    return Boolean(search.value || (status.value && status.value !== 'all') || dateFrom.value || dateTo.value);
};

const hasDateFilter = computed(() => Boolean(dateFrom.value || dateTo.value));

const statusOptions = [
    { key: 'all', label: 'Todos' },
    { key: 'in_process', label: 'En proceso' },
    { key: 'in_route', label: 'En ruta' },
    { key: 'delivered', label: 'Entregados' },
    { key: 'confirmed', label: 'Confirmados' },
    { key: 'incident', label: 'Con incidencia' },
    { key: 'cancelled', label: 'Cancelados' },
];

const getStatusMeta = (statusKey) => {
    switch (statusKey) {
        case 'pending':
            return {
                badgeClass: 'bg-[#D97706] text-white',
                icon: Clock,
                iconClass: 'text-white',
            };
        case 'confirmed':
            return {
                badgeClass: 'bg-[#2B95E0] text-white',
                icon: CheckCircle2,
                iconClass: 'text-white',
            };
        case 'in_route':
            return {
                badgeClass: 'bg-[#0891B2] text-white',
                icon: Truck,
                iconClass: 'text-white',
            };
        case 'in_process':
            return {
                badgeClass: 'bg-[#4F46E5] text-white',
                icon: RefreshCw,
                iconClass: 'text-white',
            };
        case 'delivered':
            return {
                badgeClass: 'bg-[#10B981] text-white',
                icon: CheckCheck,
                iconClass: 'text-white',
            };
        case 'incident':
            return {
                badgeClass: 'bg-[#D97706] text-white',
                icon: AlertTriangle,
                iconClass: 'text-white',
            };
        case 'cancelled':
            return {
                badgeClass: 'bg-[#C91F47] text-white',
                icon: Ban,
                iconClass: 'text-white',
            };
        default:
            return {
                badgeClass: 'bg-[#475569] text-white',
                icon: Clock,
                iconClass: 'text-white',
            };
    }
};

const getCustomerPrimaryName = (customer) => {
    if (!customer) return 'Cliente particular';
    if (customer.name) return customer.name;
    if (customer.nickname) return `"${customer.nickname}"`;
    return 'Cliente particular';
};

const getCustomerSecondaryNickname = (customer) => {
    if (customer?.name && customer?.nickname) {
        return `"${customer.nickname}"`;
    }
    return '';
};

const getCustomerInitials = (customer) => {
    const text = (customer?.nickname && customer.nickname.trim()) || (customer?.name && customer.name.trim()) || 'C';
    const parts = text.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return text.slice(0, 2).toUpperCase();
};
</script>

<template>
    <Head title="Pedidos" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Pedidos"
                :icon-component="ClipboardList"
                accent="blue"
                compact-mobile
                :badge-text="`${orders.total} pedidos`"
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Pedidos' },
                ]"
            />
        </template>

        <div class="py-4 sm:py-6 min-h-[calc(100vh-8rem)]">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-4 sm:space-y-5 font-sans antialiased text-[#0B1F3A]">

                <!-- 1. BARRA DE BÚSQUEDA Y FILTROS -->
                <section class="bg-white rounded-[22px] p-4 sm:p-5 shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] border border-[#D4E4F4] space-y-3">
                    <div class="flex flex-col lg:flex-row lg:items-end gap-3">
                        <!-- Buscador -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2">
                                <div class="relative flex-1">
                                    <Search class="w-4 h-4 text-[#5A7490] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <input
                                        v-model="search"
                                        @input="onSearchInput"
                                        type="text"
                                        placeholder="Buscar por folio, cliente o apodo..."
                                        class="w-full h-10 pl-10 pr-9 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs sm:text-sm text-[#0B1F3A] placeholder-[#6B829C] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/20 transition"
                                    />
                                    <button
                                        v-if="search"
                                        type="button"
                                        @click="clearSearch"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full text-[#5A7490] hover:text-[#0B1F3A] hover:bg-[#E2EEF9] flex items-center justify-center cursor-pointer transition"
                                        aria-label="Borrar búsqueda"
                                    >
                                        <X class="w-3.5 h-3.5" />
                                    </button>
                                </div>

                                <!-- Toggle fechas solo en móvil/tablet -->
                                <button
                                    type="button"
                                    @click="showDateFilters = !showDateFilters"
                                    class="lg:hidden h-10 px-3.5 rounded-full border text-xs font-bold inline-flex items-center gap-1.5 shrink-0 transition cursor-pointer relative"
                                    :class="showDateFilters || hasDateFilter
                                        ? 'bg-[#0B1F3A] border-[#0B1F3A] text-white'
                                        : 'bg-[#F4F9FD] border-[#BFD6EC] text-[#0B1F3A]'"
                                >
                                    <Calendar class="w-3.5 h-3.5" />
                                    <span>Fechas</span>
                                </button>
                            </div>
                        </div>

                        <!-- Rango de fechas (siempre visible en escritorio, desplegable en móvil) -->
                        <div
                            class="grid-cols-2 gap-2.5 lg:w-[330px] shrink-0"
                            :class="showDateFilters || hasDateFilter ? 'grid' : 'hidden lg:grid'"
                        >
                            <div>
                                <label class="text-[10.5px] font-bold text-[#5A7490] uppercase tracking-wider block mb-1">
                                    Desde
                                </label>
                                <input
                                    v-model="dateFrom"
                                    @change="applyFilters"
                                    type="date"
                                    class="w-full h-10 px-3 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs font-semibold text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/20 transition"
                                />
                            </div>

                            <div>
                                <label class="text-[10.5px] font-bold text-[#5A7490] uppercase tracking-wider block mb-1">
                                    Hasta
                                </label>
                                <input
                                    v-model="dateTo"
                                    @change="applyFilters"
                                    type="date"
                                    class="w-full h-10 px-3 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs font-semibold text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/20 transition"
                                />
                            </div>
                        </div>

                        <!-- Botón limpiar escritorio/móvil -->
                        <div v-if="hasActiveFilters()" class="shrink-0">
                            <button
                                @click="resetFilters"
                                type="button"
                                class="w-full lg:w-auto h-10 px-4 rounded-full text-xs font-bold text-white bg-[#C91F47] hover:bg-[#A8163A] inline-flex items-center justify-center gap-1.5 transition cursor-pointer shadow-sm"
                            >
                                <X class="w-3.5 h-3.5" />
                                <span>Limpiar</span>
                            </button>
                        </div>
                    </div>

                    <!-- Chips de estado -->
                    <div class="pt-3 border-t border-[#E2EEF9] flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5 -mx-1 px-1">
                            <button
                                v-for="opt in statusOptions"
                                :key="opt.key"
                                type="button"
                                @click="selectStatus(opt.key)"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold border whitespace-nowrap transition cursor-pointer shrink-0"
                                :class="status === opt.key
                                    ? 'bg-[#0B1F3A] text-white border-[#0B1F3A] shadow-sm'
                                    : 'bg-[#F4F9FD] text-[#3A5470] border-[#D4E4F4] hover:border-[#4F46E5] hover:text-[#0B1F3A]'"
                            >
                                {{ opt.label }}
                            </button>
                        </div>

                        <div v-if="hasActiveFilters()" class="flex items-center gap-2 text-xs text-[#5A7490] shrink-0 tabular-nums">
                            <span>
                                <strong class="text-[#0B1F3A] font-bold">{{ orders.total }}</strong>
                                {{ orders.total === 1 ? 'resultado' : 'resultados' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10.5px] font-bold bg-[#2B95E0] text-white">
                                Filtrado
                            </span>
                        </div>
                    </div>
                </section>

                <!-- 2A. VISTA ESCRITORIO (TABLA LIMPIA) -->
                <section class="hidden lg:block bg-white rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] border border-[#D4E4F4] overflow-hidden">
                    <div v-if="orders.data.length > 0" class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-[#F4F9FD] border-b border-[#F0EEF7] text-[11px] font-bold text-[#7D7890] uppercase tracking-wider">
                                <tr>
                                    <th scope="col" class="py-3.5 px-6">Folio</th>
                                    <th scope="col" class="py-3.5 px-4">Cliente</th>
                                    <th scope="col" class="py-3.5 px-4">Fecha</th>
                                    <th scope="col" class="py-3.5 px-4 text-center">Envases (20L)</th>
                                    <th scope="col" class="py-3.5 px-4">Estado</th>
                                    <th scope="col" class="py-3.5 px-6 text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#F0EEF7]">
                                <tr
                                    v-for="order in orders.data"
                                    :key="order.id"
                                    class="hover:bg-[#F4F9FD]/85 transition-colors group"
                                >
                                    <!-- Folio -->
                                    <td class="py-3.5 px-6 whitespace-nowrap">
                                        <Link
                                            :href="route('admin.orders.show', order.id)"
                                            class="font-extrabold text-[#0B1F3A] group-hover:text-[#4F46E5] text-sm tabular-nums transition"
                                        >
                                            {{ order.folio }}
                                        </Link>
                                        <span
                                            v-if="order.delivery_zone_label"
                                            class="block text-[11px] text-[#7D7890] font-medium mt-0.5"
                                        >
                                            {{ order.delivery_zone_label }}
                                        </span>
                                    </td>

                                    <!-- Cliente -->
                                    <td class="py-3.5 px-4">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-bold text-[#0B1F3A]">
                                                    {{ getCustomerPrimaryName(order.customer) }}
                                                </span>
                                                <span
                                                    v-if="getCustomerSecondaryNickname(order.customer)"
                                                    class="text-xs text-[#7D7890] font-medium"
                                                >
                                                    {{ getCustomerSecondaryNickname(order.customer) }}
                                                </span>
                                            </div>
                                            <div>
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold text-white"
                                                    :class="order.customer?.has_account
                                                        ? 'bg-[#10B981]'
                                                        : 'bg-[#475569]'"
                                                >
                                                    {{ order.customer?.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Fecha -->
                                    <td class="py-3.5 px-4 text-xs font-medium text-[#5A7490] whitespace-nowrap tabular-nums">
                                        {{ order.created_at }}
                                    </td>

                                    <!-- Envases (modalidad única y cantidad) -->
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap tabular-nums">
                                        <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                            <span
                                                v-if="order.fixed_quantity > 0"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#4F46E5] text-white"
                                            >
                                                <Tag class="w-3 h-3 shrink-0" />
                                                <span>{{ order.fixed_quantity }} {{ order.fixed_quantity === 1 ? 'fijo' : 'fijos' }}</span>
                                            </span>

                                            <span
                                                v-if="order.exchange_quantity > 0"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#2B95E0] text-white"
                                            >
                                                <RefreshCw class="w-3 h-3 shrink-0" />
                                                <span>{{ order.exchange_quantity }} cambio</span>
                                            </span>

                                            <span
                                                v-if="order.fixed_quantity <= 0 && order.exchange_quantity <= 0"
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-[#0B1F3A] text-white"
                                            >
                                                {{ order.total_bottles }} env.
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Estado -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold"
                                            :class="getStatusMeta(order.status).badgeClass"
                                        >
                                            <component
                                                :is="getStatusMeta(order.status).icon"
                                                class="w-3.5 h-3.5 shrink-0"
                                                :class="getStatusMeta(order.status).iconClass"
                                            />
                                            <span>{{ order.status_label }}</span>
                                        </span>
                                    </td>

                                    <!-- Acciones -->
                                    <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                        <Link
                                            :href="route('admin.orders.show', order.id)"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] hover:bg-[#0B1F3A] hover:text-white border border-[#BFD6EC] hover:border-[#0B1F3A] transition"
                                        >
                                            <Eye class="w-3.5 h-3.5" />
                                            <span>Ver detalle</span>
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="orders.total > 0" class="px-6 py-2.5 bg-[#F4F9FD] border-t border-[#F0EEF7]">
                        <PaginationBar :paginator="orders" item-label="pedidos" />
                    </div>
                </section>

                <!-- 2B. VISTA CELULAR (TARJETAS EJECUTIVAS CON BLOQUE SÓLIDO DE CANTIDAD) -->
                <div v-if="orders.data.length > 0" class="lg:hidden space-y-3">
                    <Link
                        v-for="order in orders.data"
                        :key="`mob-${order.id}`"
                        :href="route('admin.orders.show', order.id)"
                        class="block bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.16)] p-4 space-y-3 active:scale-[0.99] transition"
                    >
                        <!-- Fila principal: Bloque sólido de cantidad + identidad + estado -->
                        <div class="flex items-start gap-3.5">
                            <!-- Bloque sólido de cantidad coloreado por estado -->
                            <div
                                class="w-[52px] h-[52px] rounded-2xl flex flex-col items-center justify-center shrink-0 shadow-sm text-white"
                                :class="order.status === 'delivered'
                                    ? 'bg-[#10B981]'
                                    : order.status === 'in_route'
                                        ? 'bg-[#2B95E0]'
                                        : order.status === 'confirmed'
                                            ? 'bg-[#4F46E5]'
                                            : order.status === 'in_process'
                                                ? 'bg-[#0891B2]'
                                                : (order.status === 'cancelled' || order.status === 'incident')
                                                    ? 'bg-[#C91F47]'
                                                    : 'bg-[#D97706]'"
                            >
                                <span class="text-xl font-extrabold tabular-nums leading-none" style="font-family: 'Outfit', sans-serif;">
                                    {{ order.fixed_quantity > 0 && order.exchange_quantity <= 0
                                        ? order.fixed_quantity
                                        : (order.exchange_quantity > 0 && order.fixed_quantity <= 0 ? order.exchange_quantity : order.total_bottles) }}
                                </span>
                                <span class="text-[9px] font-bold uppercase tracking-wider text-white/90 mt-0.5 leading-none">
                                    {{ order.fixed_quantity > 0 && order.exchange_quantity <= 0
                                        ? (order.fixed_quantity === 1 ? 'fijo' : 'fijos')
                                        : (order.exchange_quantity > 0 && order.fixed_quantity <= 0 ? 'cambio' : '20L') }}
                                </span>
                            </div>

                            <!-- Identidad del cliente + estado -->
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[15px] font-bold text-[#0B1F3A] leading-tight break-words" style="font-family: 'Outfit', sans-serif;">
                                            {{ order.customer?.nickname || getCustomerPrimaryName(order.customer) }}
                                        </p>
                                        <p
                                            v-if="order.customer?.nickname && order.customer?.name"
                                            class="text-xs font-medium text-[#52657A] leading-snug break-words mt-0.5"
                                        >
                                            {{ order.customer.name }}
                                        </p>
                                    </div>

                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold border shrink-0"
                                        :class="getStatusMeta(order.status).badgeClass"
                                    >
                                        <component
                                            :is="getStatusMeta(order.status).icon"
                                            class="w-3 h-3 shrink-0"
                                            :class="getStatusMeta(order.status).iconClass"
                                        />
                                        <span>{{ order.status_label }}</span>
                                    </span>
                                </div>

                                <!-- Folio + Zona en línea limpia -->
                                <div class="flex items-center gap-2 flex-wrap pt-0.5">
                                    <span class="font-mono text-[11px] font-bold text-white bg-[#0B1F3A] px-2.5 py-0.5 rounded-full tabular-nums">
                                        {{ order.folio }}
                                    </span>
                                    <span
                                        v-if="order.delivery_zone_label"
                                        class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#475569]"
                                    >
                                        <MapPin class="w-3 h-3 text-[#2B95E0] shrink-0" />
                                        <span>{{ order.delivery_zone_label }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Pie compacto: fecha + ver detalle -->
                        <div class="pt-2.5 border-t border-[#E2EEF9] flex items-center justify-between gap-2">
                            <span class="text-[11px] font-medium text-[#5A7490] tabular-nums">
                                {{ order.created_at }}
                            </span>

                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold text-white bg-[#4F46E5] shrink-0">
                                <span>Ver detalle</span>
                                <ArrowUpRight class="w-3.5 h-3.5" />
                            </span>
                        </div>
                    </Link>

                    <div v-if="orders.total > 0" class="bg-white rounded-[22px] border border-[#D4E4F4] px-4 py-2.5 shadow-sm">
                        <PaginationBar :paginator="orders" item-label="pedidos" />
                    </div>
                </div>

                <!-- 3. ESTADO VACÍO -->
                <section
                    v-if="orders.data.length === 0"
                    class="bg-white rounded-[22px] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] border border-[#D4E4F4] py-14 px-5 text-center"
                >
                    <div class="max-w-md mx-auto space-y-3">
                        <div class="h-14 w-14 rounded-2xl bg-[#2B95E0] text-white flex items-center justify-center mx-auto shadow-sm">
                            <PackageOpen class="w-7 h-7" />
                        </div>
                        <h4 class="text-base font-bold text-[#0B1F3A]">
                            No se encontraron pedidos
                        </h4>
                        <p class="text-xs sm:text-sm text-[#5A7490] leading-relaxed">
                            No existen pedidos que coincidan con los filtros aplicados.
                        </p>
                        <div v-if="hasActiveFilters()" class="pt-2 flex justify-center">
                            <button
                                type="button"
                                @click="resetFilters"
                                class="px-4 py-2 rounded-full text-xs font-bold text-white bg-[#C91F47] hover:bg-[#A8163A] transition cursor-pointer shadow-sm"
                            >
                                Limpiar filtros
                            </button>
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}

.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
