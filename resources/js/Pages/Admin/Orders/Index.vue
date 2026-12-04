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
                badgeClass: 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]',
                icon: Clock,
                iconClass: 'text-[#E88300]',
            };
        case 'confirmed':
            return {
                badgeClass: 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC]',
                icon: CheckCircle2,
                iconClass: 'text-[#598FEF]',
            };
        case 'in_route':
            return {
                badgeClass: 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]',
                icon: Truck,
                iconClass: 'text-[#089D9B]',
            };
        case 'in_process':
            return {
                badgeClass: 'bg-[#ECECFB] text-[#5F5DC4] border-[#DCD9F4]',
                icon: RefreshCw,
                iconClass: 'text-[#5F5DC4]',
            };
        case 'delivered':
            return {
                badgeClass: 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]',
                icon: CheckCheck,
                iconClass: 'text-[#4BAF58]',
            };
        case 'incident':
            return {
                badgeClass: 'bg-[#FFEED1] text-[#C25E0A] border-[#F5CBA0]',
                icon: AlertTriangle,
                iconClass: 'text-[#E88300]',
            };
        case 'cancelled':
            return {
                badgeClass: 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]',
                icon: Ban,
                iconClass: 'text-[#F45288]',
            };
        default:
            return {
                badgeClass: 'bg-[#F4F3F8] text-[#6B677C] border-[#E4E1EE]',
                icon: Clock,
                iconClass: 'text-[#8A859D]',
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
                title="Gestión de Pedidos"
                subtitle="Consulta global y supervisión administrativa de pedidos."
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

        <div class="py-5 sm:py-7 bg-[#F8F7FC] min-h-[calc(100vh-8rem)]">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-5 font-sans antialiased text-[#1E1545]">

                <!-- 1. BARRA DE BÚSQUEDA Y FILTROS -->
                <section class="bg-white rounded-2xl p-4 sm:p-5 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] border border-[#E6E4F0] space-y-3.5">
                    <div class="flex flex-col lg:flex-row lg:items-end gap-3">
                        <!-- Buscador -->
                        <div class="flex-1 min-w-0">
                            <label class="text-[11px] font-bold text-[#7D7890] uppercase tracking-wider block mb-1.5">
                                Búsqueda rápida
                            </label>
                            <div class="flex items-center gap-2">
                                <div class="relative flex-1">
                                    <Search class="w-4 h-4 text-[#8A859D] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <input
                                        v-model="search"
                                        @input="onSearchInput"
                                        type="text"
                                        placeholder="Folio, cliente, apodo o código..."
                                        class="w-full h-10 pl-10 pr-9 rounded-xl border-[#E4E1EE] bg-[#F8F7FC] focus:bg-white text-xs sm:text-sm text-[#1E1545] placeholder-[#8A859D] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20 transition"
                                    />
                                    <button
                                        v-if="search"
                                        type="button"
                                        @click="clearSearch"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg text-[#8A859D] hover:text-[#1E1545] hover:bg-[#ECEAF3] flex items-center justify-center cursor-pointer transition"
                                        aria-label="Borrar búsqueda"
                                    >
                                        <X class="w-3.5 h-3.5" />
                                    </button>
                                </div>

                                <!-- Toggle fechas solo en móvil/tablet -->
                                <button
                                    type="button"
                                    @click="showDateFilters = !showDateFilters"
                                    class="lg:hidden h-10 px-3 rounded-xl border text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition cursor-pointer relative"
                                    :class="showDateFilters || hasDateFilter
                                        ? 'bg-[#EEF4FE] border-[#C5DAFC] text-[#3B76DF]'
                                        : 'bg-[#F8F7FC] border-[#E4E1EE] text-[#5B5670] hover:bg-[#F4F3F8]'"
                                >
                                    <Calendar class="w-4 h-4" />
                                    <span>Fechas</span>
                                    <span v-if="hasDateFilter" class="w-2 h-2 rounded-full bg-[#598FEF]" />
                                </button>
                            </div>
                        </div>

                        <!-- Rango de fechas (siempre visible en escritorio, desplegable en móvil) -->
                        <div
                            class="grid-cols-2 gap-3 lg:w-[340px] shrink-0"
                            :class="showDateFilters || hasDateFilter ? 'grid' : 'hidden lg:grid'"
                        >
                            <div>
                                <label class="text-[11px] font-bold text-[#7D7890] uppercase tracking-wider block mb-1.5">
                                    Desde
                                </label>
                                <input
                                    v-model="dateFrom"
                                    @change="applyFilters"
                                    type="date"
                                    class="w-full h-10 px-3 rounded-xl border-[#E4E1EE] bg-[#F8F7FC] focus:bg-white text-xs font-medium text-[#1E1545] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20 transition"
                                />
                            </div>

                            <div>
                                <label class="text-[11px] font-bold text-[#7D7890] uppercase tracking-wider block mb-1.5">
                                    Hasta
                                </label>
                                <input
                                    v-model="dateTo"
                                    @change="applyFilters"
                                    type="date"
                                    class="w-full h-10 px-3 rounded-xl border-[#E4E1EE] bg-[#F8F7FC] focus:bg-white text-xs font-medium text-[#1E1545] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20 transition"
                                />
                            </div>
                        </div>

                        <!-- Botón limpiar escritorio/móvil -->
                        <div v-if="hasActiveFilters()" class="shrink-0">
                            <button
                                @click="resetFilters"
                                type="button"
                                class="w-full lg:w-auto h-10 px-3.5 rounded-xl text-xs font-semibold text-[#C93266] bg-[#FDECF2] hover:bg-[#FCE0EA] border border-[#F9C4D6] inline-flex items-center justify-center gap-1.5 transition cursor-pointer"
                            >
                                <X class="w-3.5 h-3.5" />
                                <span>Limpiar</span>
                            </button>
                        </div>
                    </div>

                    <!-- Chips de estado + contador -->
                    <div class="pt-3 border-t border-[#F0EEF7] flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5 -mx-1 px-1">
                            <button
                                v-for="opt in statusOptions"
                                :key="opt.key"
                                type="button"
                                @click="selectStatus(opt.key)"
                                class="px-3 py-1.5 rounded-xl text-xs font-semibold border whitespace-nowrap transition cursor-pointer shrink-0"
                                :class="status === opt.key
                                    ? 'bg-[#5F5DC4] text-white border-[#5F5DC4] shadow-sm'
                                    : 'bg-[#F8F7FC] text-[#5B5670] border-[#E4E1EE] hover:bg-[#ECECFB]/70 hover:border-[#DCD9F4] hover:text-[#5F5DC4]'"
                            >
                                {{ opt.label }}
                            </button>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-2 text-xs text-[#7D7890] shrink-0 tabular-nums">
                            <span>
                                <strong class="text-[#1E1545] font-bold">{{ orders.total }}</strong>
                                {{ orders.total === 1 ? 'pedido encontrado' : 'pedidos encontrados' }}
                            </span>
                            <span
                                v-if="hasActiveFilters()"
                                class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF4FE] text-[#3B76DF] border border-[#C5DAFC]"
                            >
                                Filtrado
                            </span>
                        </div>
                    </div>
                </section>

                <!-- 2A. VISTA ESCRITORIO (TABLA LIMPIA) -->
                <section class="hidden lg:block bg-white rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] border border-[#E6E4F0] overflow-hidden">
                    <div v-if="orders.data.length > 0" class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-[#F8F7FC] border-b border-[#F0EEF7] text-[11px] font-bold text-[#7D7890] uppercase tracking-wider">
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
                                    class="hover:bg-[#F8F7FC]/85 transition-colors group"
                                >
                                    <!-- Folio -->
                                    <td class="py-3.5 px-6 whitespace-nowrap">
                                        <Link
                                            :href="route('admin.orders.show', order.id)"
                                            class="font-extrabold text-[#1E1545] group-hover:text-[#5F5DC4] text-sm tabular-nums transition"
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
                                                <span class="font-bold text-[#1E1545]">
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
                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                                                    :class="order.customer?.has_account
                                                        ? 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]'
                                                        : 'bg-[#F4F3F8] text-[#6B677C] border-[#E4E1EE]'"
                                                >
                                                    {{ order.customer?.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Fecha -->
                                    <td class="py-3.5 px-4 text-xs font-medium text-[#5B5670] whitespace-nowrap tabular-nums">
                                        {{ order.created_at }}
                                    </td>

                                    <!-- Envases (modalidad única y cantidad) -->
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap tabular-nums">
                                        <div class="inline-flex flex-wrap items-center justify-center gap-1.5">
                                            <span
                                                v-if="order.fixed_quantity > 0"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4]"
                                            >
                                                <Tag class="w-3.5 h-3.5 shrink-0" />
                                                <span>{{ order.fixed_quantity }} {{ order.fixed_quantity === 1 ? 'fijo' : 'fijos' }}</span>
                                            </span>

                                            <span
                                                v-if="order.exchange_quantity > 0"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-[#DCF6F6] text-[#077B79] border border-[#99E6E5]"
                                            >
                                                <RefreshCw class="w-3.5 h-3.5 shrink-0" />
                                                <span>{{ order.exchange_quantity }} cambio</span>
                                            </span>

                                            <span
                                                v-if="order.fixed_quantity <= 0 && order.exchange_quantity <= 0"
                                                class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-[#F4F3F8] text-[#6B677C] border border-[#E4E1EE]"
                                            >
                                                {{ order.total_bottles }} env.
                                            </span>
                                        </div>
                                    </td>

                                    <!-- Estado -->
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border"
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
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-[#3B76DF] bg-[#EEF4FE] hover:bg-[#598FEF] hover:text-white border border-[#C5DAFC] hover:border-[#598FEF] transition shadow-sm"
                                        >
                                            <Eye class="w-3.5 h-3.5" />
                                            <span>Ver detalle</span>
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="orders.total > 0" class="px-6 py-2.5 bg-[#F8F7FC] border-t border-[#F0EEF7]">
                        <PaginationBar :paginator="orders" item-label="pedidos" />
                    </div>
                </section>

                <!-- 2B. VISTA CELULAR (TARJETAS MODERNAS Y TÁCTILES) -->
                <div v-if="orders.data.length > 0" class="lg:hidden space-y-3">
                    <Link
                        v-for="order in orders.data"
                        :key="`mob-${order.id}`"
                        :href="route('admin.orders.show', order.id)"
                        class="block bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_2px_10px_-6px_rgba(30,21,69,0.08)] p-4 space-y-3 active:scale-[0.99] transition"
                    >
                        <!-- Cabecera tarjeta: Folio + Zona + Estado -->
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="text-sm font-extrabold text-[#1E1545] tabular-nums">
                                    {{ order.folio }}
                                </span>
                                <span
                                    v-if="order.delivery_zone_label"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold bg-[#F4F3F8] text-[#5B5670] border border-[#E4E1EE] truncate"
                                >
                                    <MapPin class="w-2.5 h-2.5 text-[#598FEF] shrink-0" />
                                    <span class="truncate">{{ order.delivery_zone_label }}</span>
                                </span>
                            </div>

                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border shrink-0"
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

                        <!-- Cliente + Fecha -->
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold shrink-0 border"
                                :class="order.customer?.has_account
                                    ? 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]'
                                    : 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]'"
                            >
                                {{ getCustomerInitials(order.customer) }}
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-[#1E1545] truncate">
                                    {{ getCustomerPrimaryName(order.customer) }}
                                    <span v-if="getCustomerSecondaryNickname(order.customer)" class="text-xs font-normal text-[#7D7890]">
                                        {{ getCustomerSecondaryNickname(order.customer) }}
                                    </span>
                                </p>
                                <p class="text-[11px] text-[#7D7890] flex items-center gap-1.5 mt-0.5 tabular-nums truncate">
                                    <span class="font-semibold" :class="order.customer?.has_account ? 'text-[#077B79]' : 'text-[#6B677C]'">
                                        {{ order.customer?.has_account ? 'Con cuenta' : 'Sin cuenta' }}
                                    </span>
                                    <span>·</span>
                                    <span class="truncate">{{ order.created_at }}</span>
                                </p>
                            </div>
                        </div>

                        <!-- Pie tarjeta: Envases (20L) + Acción -->
                        <div class="pt-3 border-t border-[#F0EEF7] flex items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    v-if="order.fixed_quantity > 0"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4] tabular-nums"
                                >
                                    <Tag class="w-3.5 h-3.5 shrink-0" />
                                    <span>{{ order.fixed_quantity }} {{ order.fixed_quantity === 1 ? 'fijo (20L)' : 'fijos (20L)' }}</span>
                                </span>

                                <span
                                    v-if="order.exchange_quantity > 0"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-[#DCF6F6] text-[#077B79] border border-[#99E6E5] tabular-nums"
                                >
                                    <RefreshCw class="w-3.5 h-3.5 shrink-0" />
                                    <span>{{ order.exchange_quantity }} cambio (20L)</span>
                                </span>

                                <span
                                    v-if="order.fixed_quantity <= 0 && order.exchange_quantity <= 0"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-[#F4F3F8] text-[#6B677C] border border-[#E4E1EE] tabular-nums"
                                >
                                    {{ order.total_bottles }} env.
                                </span>
                            </div>

                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl text-xs font-semibold text-[#3B76DF] bg-[#EEF4FE] border border-[#C5DAFC] shrink-0">
                                <span>Ver</span>
                                <ArrowUpRight class="w-3.5 h-3.5" />
                            </span>
                        </div>
                    </Link>

                    <div v-if="orders.total > 0" class="bg-white rounded-2xl border border-[#E6E4F0] px-4 py-2 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)]">
                        <PaginationBar :paginator="orders" item-label="pedidos" />
                    </div>
                </div>

                <!-- 3. ESTADO VACÍO -->
                <section
                    v-if="orders.data.length === 0"
                    class="bg-white rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] border border-[#E6E4F0] py-14 px-5 text-center"
                >
                    <div class="max-w-md mx-auto space-y-3">
                        <div class="h-14 w-14 rounded-2xl bg-[#EEF4FE] text-[#598FEF] border border-[#C5DAFC] flex items-center justify-center mx-auto">
                            <PackageOpen class="w-7 h-7" />
                        </div>
                        <h4 class="text-base font-bold text-[#1E1545]">
                            No se encontraron pedidos
                        </h4>
                        <p class="text-xs sm:text-sm text-[#7D7890] leading-relaxed">
                            No existen pedidos que coincidan con los filtros o parámetros de búsqueda aplicados.
                        </p>
                        <div v-if="hasActiveFilters()" class="pt-2 flex justify-center">
                            <button
                                type="button"
                                @click="resetFilters"
                                class="px-4 py-2 rounded-xl text-xs font-semibold text-[#C93266] bg-[#FDECF2] hover:bg-[#FCE0EA] border border-[#F9C4D6] transition cursor-pointer"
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
