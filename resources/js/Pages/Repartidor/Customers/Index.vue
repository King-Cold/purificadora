<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { buildWhatsappUrl } from '@/utils/whatsapp';
import {
    ChevronDown,
    ChevronRight,
    ExternalLink,
    HandCoins,
    MapPin,
    MessageCircle,
    Phone,
    Plus,
    Search,
    SlidersHorizontal,
    UserPlus,
    Users,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    customers: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: '', zone: 'all', debt_only: false }),
    },
});

const page = usePage();
const searchTerm = ref(props.filters.search || '');
const selectedZone = ref(props.filters.zone || 'all');
const debtOnly = ref(Boolean(props.filters.debt_only));
const showFiltersDrawer = ref(Boolean(props.filters.debt_only) || (props.filters.zone && props.filters.zone !== 'all'));
const activeCustomerSheet = ref(null);

const openCustomerSheet = (customer) => {
    activeCustomerSheet.value = customer;
};

const closeCustomerSheet = () => {
    activeCustomerSheet.value = null;
};

const handleSheetEscape = (e) => {
    if (e.key === 'Escape' && activeCustomerSheet.value) {
        closeCustomerSheet();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleSheetEscape);
});

const zoneOptions = computed(() => {
    const shared = page.props.deliveryZones;
    const base = Array.isArray(shared) && shared.length > 0
        ? shared.map((z) => ({ key: z.key, label: z.name }))
        : [
            { key: 'north', label: 'Norte' },
            { key: 'south', label: 'Sur' },
            { key: 'east', label: 'Este' },
            { key: 'west', label: 'Oeste' },
        ];
    return [
        { key: 'all', label: 'Todas' },
        ...base,
        { key: 'none', label: 'Sin zona' },
    ];
});

let searchDebounceTimer = null;

const applyFilters = () => {
    router.get(
        route('repartidor.customers.index'),
        {
            search: searchTerm.value?.trim() || undefined,
            zone: selectedZone.value !== 'all' ? selectedZone.value : undefined,
            debt_only: debtOnly.value ? 1 : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true }
    );
};

watch(searchTerm, (newVal) => {
    clearTimeout(searchDebounceTimer);
    searchDebounceTimer = setTimeout(() => {
        if ((newVal || '').trim() !== (props.filters.search || '').trim()) {
            applyFilters();
        }
    }, 300);
});

const selectZone = (zoneKey) => {
    clearTimeout(searchDebounceTimer);
    selectedZone.value = zoneKey;
    applyFilters();
};

const toggleDebtOnly = () => {
    clearTimeout(searchDebounceTimer);
    debtOnly.value = !debtOnly.value;
    applyFilters();
};

const handleSearch = () => {
    clearTimeout(searchDebounceTimer);
    applyFilters();
};

const clearSearch = () => {
    clearTimeout(searchDebounceTimer);
    searchTerm.value = '';
    applyFilters();
};

onUnmounted(() => {
    clearTimeout(searchDebounceTimer);
    window.removeEventListener('keydown', handleSheetEscape);
});

const formatMoney = (val) => {
    return Number(val || 0).toLocaleString('es-MX', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    });
};

const trafficPillClass = (color) => {
    if (color === 'green') return 'bg-[#E6F7EE] text-[#26845B] border-[#BBE4CE]';
    if (color === 'yellow') return 'bg-[#FEF6E7] text-[#9A630C] border-[#F5DFB5]';
    if (color === 'red') return 'bg-[#FCECEF] text-[#B91C3C] border-[#F6C8D2]';
    return 'bg-[#F4F3F8] text-[#747181] border-[#E9E7F0]';
};

const trafficDotClass = (color) => {
    if (color === 'green') return 'bg-[#26845B]';
    if (color === 'yellow') return 'bg-[#D99A27]';
    if (color === 'red') return 'bg-[#E82147]';
    return 'bg-[#A6A3B2]';
};

const trafficShortLabel = (customer) => {
    const color = customer.traffic_light?.color;
    if (color === 'green') return 'Al día';
    if (color === 'yellow') return `Debe $${formatMoney(customer.pending_debt_amount)}`;
    if (color === 'red') return `Límite · $${formatMoney(customer.pending_debt_amount)}`;
    return 'Sin fiado';
};
</script>

<template>
    <Head title="Clientes" />

    <AuthenticatedLayout wide>
        <template #header>
            <AdminPageHeader
                title="Clientes"
                subtitle="Consulta clientes, su estado de saldo y registra entregas o cobros."
                icon="fa-solid fa-users"
                accent="blue"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Reparto', href: route('repartidor.dashboard') },
                    { label: 'Clientes' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('repartidor.customers.create')"
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-[#1E1545] text-white hover:bg-[#2B1F60] shadow-sm transition min-h-[40px]"
                    >
                        <UserPlus class="w-4 h-4" />
                        <span class="sm:hidden">Agregar</span>
                        <span class="hidden sm:inline">Agregar cliente</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="bg-[#F4F3F8] min-h-full py-4 sm:py-6 pb-24 md:pb-14">
            <div class="max-w-5xl mx-auto px-3.5 sm:px-6 lg:px-8 space-y-3.5">

                <!-- Buscador minimalista + filtro desplegable -->
                <section class="bg-white rounded-2xl border border-[#E9E7F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-3.5 sm:p-4 space-y-2.5">
                    <form @submit.prevent="handleSearch" class="flex items-center gap-2">
                        <div class="relative flex-1 min-w-0">
                            <Search class="w-4 h-4 text-[#A6A3B2] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchTerm"
                                type="text"
                                placeholder="Buscar apodo, nombre o teléfono..."
                                class="w-full h-11 pl-10 pr-9 rounded-xl border-[#E9E7F0] bg-[#F8F7FC] focus:bg-white text-sm text-[#1E1545] placeholder:text-[#747181] focus:border-[#0071BA] focus:ring-[#0071BA]"
                            />
                            <button
                                v-if="searchTerm"
                                @click="clearSearch"
                                type="button"
                                aria-label="Limpiar búsqueda"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#A6A3B2] hover:text-[#1E1545] p-1 cursor-pointer"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <button
                            type="button"
                            @click="showFiltersDrawer = !showFiltersDrawer"
                            class="h-11 px-3 rounded-xl text-xs font-bold border transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                            :class="(selectedZone !== 'all' || debtOnly || showFiltersDrawer)
                                ? 'bg-[#1E1545] text-white border-[#1E1545]'
                                : 'bg-[#F8F7FC] text-[#292638] border-[#E9E7F0] hover:bg-[#F4F3F8]'"
                            aria-label="Filtrar clientes"
                        >
                            <SlidersHorizontal class="w-4 h-4" />
                            <span class="hidden xs:inline">Filtros</span>
                        </button>
                    </form>

                    <div v-if="showFiltersDrawer" class="flex items-center gap-1.5 overflow-x-auto pt-1 pb-0.5 border-t border-[#F4F3F8]">
                        <button
                            type="button"
                            @click="toggleDebtOnly"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold border transition shrink-0 cursor-pointer"
                            :class="debtOnly
                                ? 'bg-[#FEF6E7] text-[#9A630C] border-[#F5DFB5]'
                                : 'bg-[#F8F7FC] text-[#4B475C] border-[#E9E7F0] hover:bg-[#F4F3F8]'"
                        >
                            Con adeudo
                        </button>

                        <button
                            v-for="z in zoneOptions"
                            :key="z.key"
                            type="button"
                            @click="selectZone(z.key)"
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition shrink-0 cursor-pointer"
                            :class="selectedZone === z.key
                                ? 'bg-[#1E1545] text-white border-[#1E1545]'
                                : 'bg-white text-[#292638] border-[#E9E7F0] hover:bg-[#F4F3F8]'"
                        >
                            {{ z.label }}
                        </button>
                    </div>

                    <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-[#747181] px-0.5">
                        <span>{{ searchTerm || selectedZone !== 'all' || debtOnly ? 'Resultados filtrados' : 'Clientes registrados' }}</span>
                        <span class="tabular-nums">{{ customers.total ?? customers.data.length }}</span>
                    </div>
                </section>

                <!-- Estado vacío -->
                <div
                    v-if="customers.data.length === 0"
                    class="bg-white rounded-2xl border border-[#E9E7F0] p-10 text-center space-y-2.5"
                >
                    <Users class="w-8 h-8 text-[#A6A3B2] mx-auto" />
                    <p class="text-sm font-bold text-[#1E1545]">Sin clientes encontrados</p>
                    <p class="text-xs text-[#747181]">
                        {{ searchTerm ? 'No hay coincidencias con tu búsqueda.' : 'Aún no hay clientes registrados.' }}
                    </p>
                    <div class="pt-1">
                        <Link
                            :href="route('repartidor.customers.create')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-[#1E1545] bg-[#EEEAF7] hover:bg-[#E2DCF3] transition"
                        >
                            <UserPlus class="w-3.5 h-3.5" />
                            <span>Agregar cliente</span>
                        </Link>
                    </div>
                </div>

                <!-- Lista limpia tipo agenda (tocar fila abre Bottom Sheet) -->
                <div v-else class="space-y-3.5">
                    <div class="bg-white rounded-2xl border border-[#E9E7F0] shadow-[0_1px_2px_rgba(30,21,69,0.03)] divide-y divide-[#F4F3F8] overflow-hidden">
                        <button
                            v-for="customer in customers.data"
                            :key="customer.id"
                            type="button"
                            @click="openCustomerSheet(customer)"
                            class="w-full text-left px-4 py-3.5 hover:bg-[#F8F7FC] active:bg-[#F4F3F8] transition flex items-center justify-between gap-3 cursor-pointer group"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span
                                    class="h-2.5 w-2.5 rounded-full shrink-0"
                                    :class="trafficDotClass(customer.traffic_light?.color)"
                                    :title="customer.traffic_light?.label || ''"
                                ></span>

                                <div class="min-w-0">
                                    <p class="text-sm font-extrabold text-[#1E1545] truncate">
                                        {{ customer.nickname || customer.name || customer.code }}
                                    </p>
                                    <p class="text-xs text-[#4B475C] truncate mt-0.5">
                                        <span>{{ customer.zone }}</span><template v-if="customer.address_summary && customer.address_summary !== 'Sin dirección registrada'"> · {{ customer.address_summary }}</template>
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <span
                                    v-if="customer.pending_debt_amount > 0"
                                    class="text-xs font-extrabold tabular-nums px-2 py-0.5 rounded-full"
                                    :class="customer.traffic_light?.color === 'red' ? 'bg-[#FCECEF] text-[#B91C3C]' : 'bg-[#FEF6E7] text-[#9A630C]'"
                                >
                                    ${{ formatMoney(customer.pending_debt_amount) }}
                                </span>
                                <span v-else class="text-[11px] font-semibold text-[#747181] hidden xs:inline">
                                    Al día
                                </span>
                                <ChevronRight class="w-4 h-4 text-[#C8C2D6] group-hover:text-[#1E1545] transition" />
                            </div>
                        </button>
                    </div>

                    <div class="bg-white rounded-2xl border border-[#E9E7F0] px-4 pb-4">
                        <PaginationBar :paginator="customers" item-label="clientes" />
                    </div>
                </div>

            </div>
        </div>

        <!-- HOJA INFERIOR (BOTTOM SHEET): ACCIONES RÁPIDAS DE CLIENTE -->
        <div
            v-if="activeCustomerSheet"
            @click.self="closeCustomerSheet"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-[#1E1545]/50 backdrop-blur-[2px] sm:p-4"
        >
            <div class="bg-white rounded-t-3xl sm:rounded-2xl w-full sm:max-w-md max-h-[85dvh] overflow-y-auto p-5 space-y-4 shadow-2xl border-t sm:border border-[#E9E7F0] pb-[max(1.25rem,env(safe-area-inset-bottom))]">
                <div class="w-10 h-1 rounded-full bg-[#D8D4E3] mx-auto sm:hidden"></div>

                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold border mb-1.5"
                            :class="trafficPillClass(activeCustomerSheet.traffic_light?.color)"
                        >
                            <span class="h-1.5 w-1.5 rounded-full" :class="trafficDotClass(activeCustomerSheet.traffic_light?.color)"></span>
                            <span>{{ trafficShortLabel(activeCustomerSheet) }}</span>
                        </span>
                        <h3 class="text-lg font-extrabold text-[#1E1545] break-words">
                            {{ activeCustomerSheet.nickname || activeCustomerSheet.name || activeCustomerSheet.code }}
                        </h3>
                        <p v-if="activeCustomerSheet.name && activeCustomerSheet.nickname" class="text-xs text-[#747181]">
                            {{ activeCustomerSheet.name }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="closeCustomerSheet"
                        class="h-9 w-9 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#747181] flex items-center justify-center cursor-pointer shrink-0"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F8F7FC] border border-[#E9E7F0] text-xs space-y-2">
                    <div class="space-y-1">
                        <div class="flex items-center gap-1.5 font-bold text-[#1E1545]">
                            <MapPin class="w-3.5 h-3.5 text-[#0071BA] shrink-0" />
                            <span>{{ activeCustomerSheet.zone }}</span>
                        </div>
                        <p class="text-[#4B475C] leading-relaxed">
                            {{ activeCustomerSheet.address_summary }}
                        </p>
                    </div>
                    <a
                        v-if="activeCustomerSheet.maps_url"
                        :href="activeCustomerSheet.maps_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-full py-2 px-3 rounded-xl font-bold inline-flex items-center justify-center gap-1.5 text-xs transition"
                        :class="activeCustomerSheet.maps_is_exact
                            ? 'bg-[#0071BA] hover:bg-[#005B96] text-white shadow-sm'
                            : 'bg-white border border-[#C8E3F6] text-[#0071BA] hover:bg-[#E9F3F8]'"
                    >
                        <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ activeCustomerSheet.maps_is_exact ? 'Abrir en Google Maps (Pin GPS)' : 'Abrir Google Maps' }}</span>
                    </a>
                </div>

                <div v-if="activeCustomerSheet.phone" class="grid grid-cols-2 gap-2">
                    <a
                        :href="`tel:${activeCustomerSheet.phone}`"
                        class="h-11 rounded-xl bg-[#E9F3F8] text-[#0071BA] font-bold text-xs inline-flex items-center justify-center gap-2"
                    >
                        <Phone class="w-4 h-4" />
                        <span>Llamar</span>
                    </a>
                    <a
                        v-if="buildWhatsappUrl(activeCustomerSheet.phone)"
                        :href="buildWhatsappUrl(activeCustomerSheet.phone)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="h-11 rounded-xl bg-[#E8F2EC] text-[#26845B] font-bold text-xs inline-flex items-center justify-center gap-2"
                    >
                        <MessageCircle class="w-4 h-4" />
                        <span>WhatsApp</span>
                    </a>
                </div>

                <div class="space-y-2 pt-1">
                    <Link
                        :href="route('repartidor.direct-service.create', { customer_id: activeCustomerSheet.id })"
                        class="w-full h-12 px-4 rounded-xl text-sm font-extrabold bg-[#1E1545] hover:bg-[#2B1F60] text-white transition flex items-center justify-center gap-2 shadow-sm"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Registrar servicio al paso</span>
                    </Link>

                    <Link
                        v-if="activeCustomerSheet.pending_debt_amount > 0"
                        :href="route('repartidor.debt.index', { customer_id: activeCustomerSheet.id, q: activeCustomerSheet.nickname || activeCustomerSheet.name || activeCustomerSheet.code })"
                        class="w-full h-11 px-4 rounded-xl text-xs font-bold bg-[#FEF6E7] hover:bg-[#F8E9C8] text-[#9A630C] border border-[#F5DFB5] transition flex items-center justify-center gap-2"
                    >
                        <HandCoins class="w-4 h-4" />
                        <span>Cobrar ${{ formatMoney(activeCustomerSheet.pending_debt_amount) }}</span>
                    </Link>
                </div>
            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>
