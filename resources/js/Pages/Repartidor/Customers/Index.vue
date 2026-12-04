<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { buildWhatsappUrl } from '@/utils/whatsapp';
import {
    CheckCircle2,
    ChevronRight,
    ExternalLink,
    HandCoins,
    MapPin,
    MessageCircle,
    Navigation,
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
    if (color === 'green') return 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]';
    if (color === 'yellow') return 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]';
    if (color === 'red') return 'bg-[#FCECEF] text-[#B91C3C] border-[#F6C8D2]';
    return 'bg-[#F4F3F8] text-[#747181] border-[#E6E4F0]';
};

const trafficDotClass = (color) => {
    if (color === 'green') return 'bg-[#4BAF58]';
    if (color === 'yellow') return 'bg-[#E88300]';
    if (color === 'red') return 'bg-[#E82147]';
    return 'bg-[#A6A3B2]';
};

const getCustomerInitials = (customer) => {
    const label = (customer?.nickname || customer?.name || customer?.code || 'CL').replace(/["']/g, '').trim();
    const parts = label.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return (label.slice(0, 2) || 'CL').toUpperCase();
};

const getCardBorderClass = (color) => {
    if (color === 'red') return 'border-[#F5CDD6] hover:border-[#E8859A]';
    if (color === 'yellow') return 'border-[#F3DFC2] hover:border-[#E5B869]';
    return 'border-[#E6E4F0] hover:border-[#B9CFF9]';
};

const getAvatarClass = (color) => {
    if (color === 'red') return 'bg-[#FCECEF] text-[#C81E42] border-[#F6C8D2]';
    if (color === 'yellow') return 'bg-[#FFF8EB] text-[#B85C00] border-[#F3DFC2]';
    return 'bg-[#EEF4FE] text-[#3B76DF] border-[#D5E3FC]';
};

const hasVisibleStreetAddress = (customer) => {
    const summary = customer?.address_summary;
    if (!summary) return false;
    if (summary === 'Sin dirección registrada') return false;
    if (customer?.maps_is_exact && summary.startsWith('Ubicación guardada')) return false;
    return true;
};

const selectedZoneLabel = computed(() => {
    const found = zoneOptions.value.find((z) => z.key === selectedZone.value);
    return found ? found.label : 'Zonas';
});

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
                        class="inline-flex items-center justify-center gap-1.5 px-3.5 sm:px-4 py-2 rounded-xl text-xs sm:text-sm font-bold sm:font-semibold bg-white text-[#1E1545] hover:bg-violet-50 sm:bg-[#1E1545] sm:text-white sm:hover:bg-[#2B1F60] shadow-sm transition min-h-[40px]"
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

                <!-- Buscador + filtros rápidos -->
                <section class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-3.5 sm:p-4 space-y-3">
                    <form @submit.prevent="handleSearch" class="flex items-center gap-2">
                        <div class="relative flex-1 min-w-0">
                            <Search class="w-4 h-4 text-[#8E8A9E] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchTerm"
                                type="text"
                                placeholder="Buscar apodo, nombre o teléfono..."
                                class="w-full h-11 pl-10 pr-9 rounded-xl border-[#E6E4F0] bg-[#F8F7FC] focus:bg-white text-sm text-[#1E1545] placeholder:text-[#8E8A9E] focus:border-[#598FEF] focus:ring-[#598FEF]/20"
                            />
                            <button
                                v-if="searchTerm"
                                @click="clearSearch"
                                type="button"
                                aria-label="Limpiar búsqueda"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#8E8A9E] hover:text-[#1E1545] p-1 cursor-pointer"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <button
                            type="button"
                            @click="showFiltersDrawer = !showFiltersDrawer"
                            class="h-11 px-3.5 rounded-xl text-xs font-bold border transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                            :class="(selectedZone !== 'all' || showFiltersDrawer)
                                ? 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC]'
                                : 'bg-[#F8F7FC] text-[#4B475C] border-[#E6E4F0] hover:bg-[#F4F3F8]'"
                            aria-label="Filtrar por zona"
                        >
                            <SlidersHorizontal class="w-4 h-4" />
                            <span>{{ selectedZone !== 'all' ? selectedZoneLabel : 'Zonas' }}</span>
                        </button>
                    </form>

                    <!-- Barra rápida estado + contador -->
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="debtOnly && toggleDebtOnly()"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer"
                                :class="!debtOnly
                                    ? 'bg-[#598FEF] text-white border-[#598FEF] shadow-sm'
                                    : 'bg-[#F8F7FC] text-[#5E5A70] border-[#E6E4F0] hover:bg-[#F4F3F8]'"
                            >
                                Todos
                            </button>
                            <button
                                type="button"
                                @click="!debtOnly && toggleDebtOnly()"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold border transition inline-flex items-center gap-1.5 cursor-pointer"
                                :class="debtOnly
                                    ? 'bg-[#FFEED1] text-[#9A5508] border-[#F5C77E]'
                                    : 'bg-[#F8F7FC] text-[#5E5A70] border-[#E6E4F0] hover:bg-[#F4F3F8]'"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-[#E88300]"></span>
                                <span>Con adeudo</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#6E6A80]">
                                {{ searchTerm || selectedZone !== 'all' || debtOnly ? 'Resultados' : 'Clientes' }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-[#EEF4FE] text-[#3B76DF] tabular-nums">
                                {{ customers.total ?? customers.data.length }}
                            </span>
                        </div>
                    </div>

                    <!-- Chips desplegables por zona -->
                    <div v-if="showFiltersDrawer" class="flex items-center gap-1.5 overflow-x-auto pt-2 border-t border-[#F2F0F7]">
                        <button
                            v-for="z in zoneOptions"
                            :key="z.key"
                            type="button"
                            @click="selectZone(z.key)"
                            class="px-3 py-1.5 rounded-xl text-xs font-semibold border transition shrink-0 cursor-pointer"
                            :class="selectedZone === z.key
                                ? 'bg-[#5F5DC4] text-white border-[#5F5DC4]'
                                : 'bg-[#F8F7FC] text-[#4B475C] border-[#E6E4F0] hover:bg-white'"
                        >
                            {{ z.label }}
                        </button>
                    </div>
                </section>

                <!-- Estado vacío -->
                <div
                    v-if="customers.data.length === 0"
                    class="bg-white rounded-2xl border border-[#E6E4F0] p-10 text-center space-y-2.5"
                >
                    <div class="w-11 h-11 rounded-2xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center mx-auto">
                        <Users class="w-6 h-6" />
                    </div>
                    <p class="text-sm font-bold text-[#1E1545]">Sin clientes encontrados</p>
                    <p class="text-xs text-[#747181]">
                        {{ searchTerm || selectedZone !== 'all' || debtOnly ? 'No hay coincidencias con los filtros actuales.' : 'Aún no hay clientes registrados.' }}
                    </p>
                    <div class="pt-1">
                        <Link
                            :href="route('repartidor.customers.create')"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-white bg-[#598FEF] hover:bg-[#4178DC] shadow-sm transition"
                        >
                            <UserPlus class="w-3.5 h-3.5" />
                            <span>Agregar cliente</span>
                        </Link>
                    </div>
                </div>

                <!-- Directorio en tarjetas compactas (tocar abre Bottom Sheet) -->
                <section v-else class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-3.5 sm:p-4 space-y-3">
                    <div class="space-y-2.5">
                        <button
                            v-for="customer in customers.data"
                            :key="customer.id"
                            type="button"
                            @click="openCustomerSheet(customer)"
                            class="w-full text-left p-3.5 rounded-2xl border bg-[#FCFBFD] hover:bg-white active:scale-[0.99] transition-all flex items-center justify-between gap-3 cursor-pointer group"
                            :class="getCardBorderClass(customer.traffic_light?.color)"
                        >
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div
                                    class="w-10 h-10 rounded-xl border flex items-center justify-center text-xs font-extrabold shrink-0"
                                    :class="getAvatarClass(customer.traffic_light?.color)"
                                >
                                    {{ getCustomerInitials(customer) }}
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-extrabold text-[#1E1545] truncate leading-snug">
                                        {{ customer.nickname || customer.name || customer.code }}
                                    </p>

                                    <p
                                        v-if="customer.nickname && customer.name && customer.name !== customer.nickname"
                                        class="text-[11px] text-[#7A758E] truncate mt-0.5"
                                    >
                                        {{ customer.name }}
                                    </p>

                                    <p
                                        v-if="hasVisibleStreetAddress(customer)"
                                        class="text-xs text-[#5E5A70] truncate mt-0.5"
                                    >
                                        {{ customer.address_summary }}
                                    </p>

                                    <div class="flex items-center gap-1.5 flex-wrap mt-1.5">
                                        <span
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-semibold border"
                                            :class="customer.zone && customer.zone !== 'Sin zona'
                                                ? 'bg-[#F4F8FF] text-[#3B6EC9] border-[#D5E3FC]'
                                                : 'bg-[#F4F3F8] text-[#747181] border-[#E6E4F0]'"
                                        >
                                            <MapPin class="w-3 h-3 shrink-0" aria-hidden="true" />
                                            <span>{{ customer.zone || 'Sin zona' }}</span>
                                        </span>

                                        <span
                                            v-if="customer.maps_is_exact"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-[#E7F8F7] text-[#089D9B] border border-[#BBE9E8]"
                                        >
                                            <Navigation class="w-3 h-3 shrink-0" aria-hidden="true" />
                                            <span>GPS</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <div
                                    v-if="customer.pending_debt_amount > 0"
                                    class="px-2.5 py-1 rounded-xl border text-right tabular-nums"
                                    :class="customer.traffic_light?.color === 'red'
                                        ? 'bg-[#FCECEF] border-[#F6C8D2] text-[#B91C3C]'
                                        : 'bg-[#FFEED1] border-[#F5C77E] text-[#9A5508]'"
                                >
                                    <span class="block text-xs font-extrabold leading-tight">
                                        ${{ formatMoney(customer.pending_debt_amount) }}
                                    </span>
                                    <span
                                        v-if="customer.pending_debt_bottles > 0"
                                        class="block text-[10px] font-bold opacity-80 leading-tight"
                                    >
                                        {{ customer.pending_debt_bottles }} u.
                                    </span>
                                </div>

                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg text-[11px] font-bold bg-[#EEF8EF] text-[#2F7D39] border border-[#CBE6CF]"
                                >
                                    <CheckCircle2 class="w-3 h-3 text-[#4BAF58] shrink-0" aria-hidden="true" />
                                    <span>Al día</span>
                                </span>

                                <ChevronRight class="w-4 h-4 text-[#B8B4C8] group-hover:text-[#598FEF] transition-colors shrink-0" />
                            </div>
                        </button>
                    </div>

                    <PaginationBar :paginator="customers" item-label="clientes" />
                </section>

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

                <div class="p-3.5 rounded-xl bg-[#F8F7FC] border border-[#E6E4F0] text-xs space-y-2">
                    <div class="space-y-1">
                        <div class="flex items-center gap-1.5 font-bold text-[#1E1545]">
                            <MapPin class="w-3.5 h-3.5 text-[#598FEF] shrink-0" />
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
                            ? 'bg-[#598FEF] hover:bg-[#4178DC] text-white shadow-sm'
                            : 'bg-white border border-[#C5DAFC] text-[#3B76DF] hover:bg-[#EEF4FE]'"
                    >
                        <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                        <span>{{ activeCustomerSheet.maps_is_exact ? 'Abrir en Google Maps (Pin GPS)' : 'Abrir Google Maps' }}</span>
                    </a>
                </div>

                <div v-if="activeCustomerSheet.phone" class="grid grid-cols-2 gap-2">
                    <a
                        :href="`tel:${activeCustomerSheet.phone}`"
                        class="h-11 rounded-xl bg-[#EEF4FE] hover:bg-[#DCE9FD] border border-[#C5DAFC] text-[#3B76DF] font-bold text-xs inline-flex items-center justify-center gap-2 transition"
                    >
                        <Phone class="w-4 h-4" />
                        <span>Llamar</span>
                    </a>
                    <a
                        v-if="buildWhatsappUrl(activeCustomerSheet.phone)"
                        :href="buildWhatsappUrl(activeCustomerSheet.phone)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="h-11 rounded-xl bg-[#EEF8EF] hover:bg-[#DFF2E1] border border-[#CBE6CF] text-[#2F7D39] font-bold text-xs inline-flex items-center justify-center gap-2 transition"
                    >
                        <MessageCircle class="w-4 h-4" />
                        <span>WhatsApp</span>
                    </a>
                </div>

                <div class="space-y-2 pt-1">
                    <Link
                        :href="route('repartidor.direct-service.create', { customer_id: activeCustomerSheet.id })"
                        class="w-full h-12 px-4 rounded-xl text-sm font-extrabold bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white transition flex items-center justify-center gap-2 shadow-sm"
                    >
                        <Plus class="w-4 h-4" />
                        <span>Registrar servicio al paso</span>
                    </Link>

                    <Link
                        v-if="activeCustomerSheet.pending_debt_amount > 0"
                        :href="route('repartidor.debt.index', { customer_id: activeCustomerSheet.id, q: activeCustomerSheet.nickname || activeCustomerSheet.name || activeCustomerSheet.code })"
                        class="w-full h-11 px-4 rounded-xl text-xs font-bold bg-[#FFEED1] hover:bg-[#FCE1B2] text-[#9A5508] border border-[#F5C77E] transition flex items-center justify-center gap-2"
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
