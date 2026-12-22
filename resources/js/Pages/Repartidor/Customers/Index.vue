<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { buildWhatsappUrl } from '@/utils/whatsapp';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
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

useAutoRefreshOnFocus(['customers']);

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
    if (color === 'green') return 'bg-[#10B981] text-white border-transparent';
    if (color === 'yellow') return 'bg-[#D97706] text-white border-transparent';
    if (color === 'red') return 'bg-[#C91F47] text-white border-transparent';
    return 'bg-[#0F2942] text-white border-transparent';
};

const trafficDotClass = (color) => {
    if (color === 'green') return 'bg-white';
    if (color === 'yellow') return 'bg-white';
    if (color === 'red') return 'bg-white';
    return 'bg-white/80';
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
    if (color === 'red') return 'border-[#F3D2DA] hover:border-[#C91F47]/50';
    if (color === 'yellow') return 'border-[#A7F3D0] hover:border-[#10B981]/50';
    return 'border-[#D5E8F7] hover:border-[#2B95E0]/50';
};

const getAvatarClass = (color) => {
    if (color === 'red') return 'bg-[#FFF1F3] text-[#C91F47] border-[#F3D2DA]';
    if (color === 'yellow') return 'bg-[#ECFDF5] text-[#2B95E0] border-[#A7F3D0]';
    return 'bg-[#E8F4FC] text-[#0F2942] border-[#C4E0F5]';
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
        <div class="rep-customers-page bg-[#EBF3FA] min-h-full pb-24 md:pb-14">
            <!-- Encabezado sólido marino profundo -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0F2942] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(15,41,66,0.45)]">
                <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7">
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.05em] text-[#7CC4F8]">
                                Reparto · Directorio
                            </p>
                            <h1 class="rep-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                                Clientes
                            </h1>
                        </div>

                        <Link
                            :href="route('repartidor.customers.create')"
                            class="rep-display inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full text-xs sm:text-sm font-bold bg-[#10B981] hover:bg-[#059669] text-white shadow-sm transition min-h-[40px] shrink-0"
                        >
                            <UserPlus class="w-4 h-4" />
                            <span class="sm:hidden">Agregar</span>
                            <span class="hidden sm:inline">Agregar cliente</span>
                        </Link>
                    </div>
                </div>
            </header>

            <div class="max-w-5xl mx-auto px-3.5 sm:px-6 lg:px-8 pt-5 space-y-3.5">

                <!-- Buscador + filtros rápidos -->
                <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] p-3.5 sm:p-4 space-y-3">
                    <form @submit.prevent="handleSearch" class="flex items-center gap-2">
                        <div class="flex-1 min-w-0 flex items-center gap-2.5 h-11 px-2.5 rounded-2xl bg-[#EBF4FC] border border-[#C5DCF0] focus-within:bg-white focus-within:border-[#2B95E0] focus-within:ring-2 focus-within:ring-[#2B95E0]/20 transition">
                            <span class="w-7 h-7 rounded-xl bg-white text-[#2B95E0] shadow-sm flex items-center justify-center shrink-0">
                                <Search class="w-3.5 h-3.5" aria-hidden="true" />
                            </span>
                            <input
                                v-model="searchTerm"
                                type="text"
                                aria-label="Buscar cliente por apodo, nombre o teléfono"
                                placeholder="Apodo, nombre o tel..."
                                class="w-full bg-transparent border-0 p-0 text-sm font-semibold text-[#0F2942] placeholder:text-xs placeholder:font-medium placeholder:text-[#7C93AA] focus:ring-0"
                            />
                            <button
                                v-if="searchTerm"
                                @click="clearSearch"
                                type="button"
                                aria-label="Limpiar búsqueda"
                                class="w-7 h-7 rounded-full bg-white text-[#64748B] hover:text-[#0F2942] shadow-sm flex items-center justify-center shrink-0 cursor-pointer transition"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <button
                            type="button"
                            @click="showFiltersDrawer = !showFiltersDrawer"
                            class="h-11 px-3.5 rounded-2xl text-xs font-bold border transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                            :class="(selectedZone !== 'all' || showFiltersDrawer)
                                ? 'bg-[#2B95E0] text-white border-[#2B95E0] shadow-sm'
                                : 'bg-[#EBF4FC] text-[#0F2942] border-[#C5DCF0] hover:bg-[#DCEAF7]'"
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
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer"
                                :class="!debtOnly
                                    ? 'bg-[#0F2942] text-white border-[#0F2942] shadow-sm'
                                    : 'bg-[#F4F9FD] text-[#475569] border-[#C5DCF0] hover:bg-[#EBF4FC]'"
                            >
                                Todos
                            </button>
                            <button
                                type="button"
                                @click="!debtOnly && toggleDebtOnly()"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition inline-flex items-center gap-1.5 cursor-pointer"
                                :class="debtOnly
                                    ? 'bg-[#C91F47] text-white border-[#C91F47] shadow-sm'
                                    : 'bg-[#F4F9FD] text-[#475569] border-[#C5DCF0] hover:bg-[#FFF1F3] hover:text-[#C91F47] hover:border-[#F0BAC7]'"
                            >
                                <span
                                    class="w-1.5 h-1.5 rounded-full"
                                    :class="debtOnly ? 'bg-white' : 'bg-[#C91F47]'"
                                ></span>
                                <span>Con adeudo</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">
                                {{ searchTerm || selectedZone !== 'all' || debtOnly ? 'Resultados' : 'Clientes' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#0F2942] text-white tabular-nums">
                                {{ customers.total ?? customers.data.length }}
                            </span>
                        </div>
                    </div>

                    <!-- Chips desplegables por zona -->
                    <div v-if="showFiltersDrawer" class="flex items-center gap-1.5 overflow-x-auto pt-2.5 border-t border-[#EBF3FA]">
                        <button
                            v-for="z in zoneOptions"
                            :key="z.key"
                            type="button"
                            @click="selectZone(z.key)"
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold border transition shrink-0 cursor-pointer"
                            :class="selectedZone === z.key
                                ? 'bg-[#2B95E0] text-white border-[#2B95E0] shadow-sm'
                                : 'bg-[#F4F9FD] text-[#0F2942] border-[#C5DCF0] hover:bg-[#EBF4FC]'"
                        >
                            {{ z.label }}
                        </button>
                    </div>
                </section>

                <!-- Estado vacío -->
                <div
                    v-if="customers.data.length === 0"
                    class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] p-10 text-center space-y-2.5"
                >
                    <div class="w-12 h-12 rounded-2xl bg-[#EBF4FC] text-[#2B95E0] flex items-center justify-center mx-auto">
                        <Users class="w-6 h-6" />
                    </div>
                    <p class="rep-display text-sm font-bold text-[#0F2942]">Sin clientes encontrados</p>
                    <p class="text-xs text-[#64748B]">
                        {{ searchTerm || selectedZone !== 'all' || debtOnly ? 'No hay coincidencias con los filtros actuales.' : 'Aún no hay clientes registrados.' }}
                    </p>
                    <div class="pt-1">
                        <Link
                            :href="route('repartidor.customers.create')"
                            class="rep-display inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full text-xs font-bold text-white bg-[#10B981] hover:bg-[#059669] shadow-sm transition"
                        >
                            <UserPlus class="w-3.5 h-3.5" />
                            <span>Agregar cliente</span>
                        </Link>
                    </div>
                </div>

                <!-- Directorio en tarjetas limpias y de alto contraste -->
                <section v-else class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(15,41,66,0.14)] overflow-hidden">
                    <div class="p-3.5 sm:p-4 space-y-2.5 bg-[#F4F9FD]">
                        <button
                            v-for="customer in customers.data"
                            :key="customer.id"
                            type="button"
                            @click="openCustomerSheet(customer)"
                            class="w-full text-left p-3.5 rounded-2xl border bg-white hover:bg-[#FCFDFE] shadow-[0_2px_8px_rgba(15,41,66,0.05)] active:scale-[0.99] transition flex items-center justify-between gap-3 cursor-pointer group"
                            :class="customer.traffic_light?.color === 'red'
                                ? 'border-[#F0BAC7] hover:border-[#C91F47]'
                                : 'border-[#D4E4F4] hover:border-[#2B95E0]'"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="rep-display text-[15px] font-bold text-[#0F2942] leading-snug break-words">
                                    {{ customer.nickname || customer.name || customer.code }}
                                </p>

                                <p
                                    v-if="customer.nickname && customer.name && customer.name !== customer.nickname"
                                    class="text-xs text-[#64748B] leading-snug break-words mt-0.5"
                                >
                                    {{ customer.name }}
                                </p>

                                <p
                                    v-if="hasVisibleStreetAddress(customer)"
                                    class="text-xs font-medium text-[#475569] leading-snug break-words mt-0.5"
                                >
                                    {{ customer.address_summary }}
                                </p>

                                <div class="flex items-center gap-1.5 flex-wrap mt-2 text-[11px] font-semibold">
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full"
                                        :class="customer.zone && customer.zone !== 'Sin zona'
                                            ? 'bg-[#EBF4FC] text-[#0F2942]'
                                            : 'bg-[#F1F5F9] text-[#64748B]'"
                                    >
                                        <MapPin class="w-3 h-3 text-[#2B95E0] shrink-0" aria-hidden="true" />
                                        <span>{{ customer.zone || 'Sin zona' }}</span>
                                    </span>

                                    <span
                                        v-if="customer.maps_is_exact"
                                        class="inline-flex items-center gap-1 text-[#10B981] font-bold"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>
                                        <span>GPS</span>
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <div
                                    v-if="customer.pending_debt_amount > 0"
                                    class="px-2.5 py-1 rounded-xl border text-right tabular-nums"
                                    :class="customer.traffic_light?.color === 'red'
                                        ? 'bg-[#FFF1F3] border-[#F0BAC7] text-[#C91F47]'
                                        : 'bg-[#FFFBEB] border-[#FCD34D] text-[#92400E]'"
                                >
                                    <span class="rep-display block text-xs font-bold leading-tight">
                                        ${{ formatMoney(customer.pending_debt_amount) }}
                                    </span>
                                    <span
                                        v-if="customer.pending_debt_bottles > 0"
                                        class="block text-[10px] font-semibold opacity-85 leading-tight"
                                    >
                                        {{ customer.pending_debt_bottles }} u.
                                    </span>
                                </div>

                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0]"
                                >
                                    <CheckCircle2 class="w-3 h-3 text-[#10B981] shrink-0" aria-hidden="true" />
                                    <span>Al día</span>
                                </span>

                                <ChevronRight class="w-4 h-4 text-[#2B95E0] group-hover:translate-x-0.5 transition shrink-0" />
                            </div>
                        </button>
                    </div>

                    <div class="px-4 py-3.5 bg-white border-t border-[#EBF3FA]">
                        <PaginationBar :paginator="customers" item-label="clientes" theme="repartidor" />
                    </div>
                </section>

            </div>
        </div>

        <!-- HOJA INFERIOR (BOTTOM SHEET): ACCIONES RÁPIDAS DE CLIENTE -->
        <div
            v-if="activeCustomerSheet"
            @click.self="closeCustomerSheet"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-[#0F2942]/55 backdrop-blur-[2px] sm:p-4"
        >
            <div class="bg-[#EDF4FB] rounded-t-[28px] sm:rounded-[26px] w-full sm:max-w-md max-h-[88dvh] overflow-hidden shadow-2xl">
                <!-- Cabecera limpia en blanco con contacto directo -->
                <div class="bg-white px-5 pt-3 pb-4 shadow-[0_1px_0_rgba(15,41,66,0.06)] space-y-4">
                    <div>
                        <div class="w-10 h-1 rounded-full bg-[#CBD5E1] mx-auto mb-3 sm:hidden"></div>

                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span
                                        v-if="activeCustomerSheet.zone && activeCustomerSheet.zone !== 'Sin zona'"
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#DCEEFB] text-[#0F2942]"
                                    >
                                        <MapPin class="w-3 h-3 text-[#2B95E0]" aria-hidden="true" />
                                        <span>{{ activeCustomerSheet.zone }}</span>
                                    </span>
                                    <span
                                        v-if="activeCustomerSheet.pending_debt_amount <= 0"
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#ECFDF5] text-[#047857]"
                                    >
                                        <CheckCircle2 class="w-3 h-3 text-[#10B981]" aria-hidden="true" />
                                        <span>Al día</span>
                                    </span>
                                </div>
                                <h3 class="rep-display text-lg font-bold text-[#0F2942] leading-tight break-words mt-1.5">
                                    {{ activeCustomerSheet.nickname || activeCustomerSheet.name || activeCustomerSheet.code }}
                                </h3>
                                <p v-if="activeCustomerSheet.name && activeCustomerSheet.nickname" class="text-xs font-medium text-[#64748B] break-words mt-0.5">
                                    {{ activeCustomerSheet.name }}
                                </p>
                                <p v-if="activeCustomerSheet.address_summary" class="text-xs font-medium text-[#475569] leading-snug break-words mt-1">
                                    {{ activeCustomerSheet.address_summary }}
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="closeCustomerSheet"
                                aria-label="Cerrar"
                                class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0F2942] flex items-center justify-center cursor-pointer shrink-0 transition"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>
                    </div>

                    <!-- Contacto rápido en botones sólidos -->
                    <div v-if="activeCustomerSheet.phone" class="grid grid-cols-2 gap-2.5">
                        <a
                            :href="`tel:${activeCustomerSheet.phone}`"
                            class="h-11 rounded-full bg-[#0F2942] hover:bg-[#173A5C] text-white font-bold text-xs inline-flex items-center justify-center gap-2 shadow-sm transition"
                        >
                            <Phone class="w-4 h-4 text-[#7CC4F8]" />
                            <span>Llamar</span>
                        </a>
                        <a
                            v-if="buildWhatsappUrl(activeCustomerSheet.phone)"
                            :href="buildWhatsappUrl(activeCustomerSheet.phone)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="h-11 rounded-full bg-[#10B981] hover:bg-[#059669] text-white font-bold text-xs inline-flex items-center justify-center gap-2 shadow-sm transition"
                        >
                            <MessageCircle class="w-4 h-4" />
                            <span>WhatsApp</span>
                        </a>
                    </div>
                </div>

                <!-- Listado de opciones en tarjetas blancas elevadas -->
                <div class="p-4 space-y-2.5 overflow-y-auto max-h-[60dvh] pb-[max(1.25rem,env(safe-area-inset-bottom))]">
                    <Link
                        :href="route('repartidor.direct-service.create', { customer_id: activeCustomerSheet.id })"
                        class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#F5FDF9] border border-[#D4E4F4] shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-left flex items-center justify-between gap-3 transition"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#10B981] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <Plus class="w-4 h-4" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0F2942] leading-tight">Registrar servicio al paso</span>
                                <span class="block text-xs text-[#64748B] truncate mt-0.5">Venta directa o recogida de fijos</span>
                            </div>
                        </div>
                        <ChevronRight class="w-4 h-4 text-[#10B981] shrink-0" aria-hidden="true" />
                    </Link>

                    <Link
                        v-if="activeCustomerSheet.pending_debt_amount > 0"
                        :href="route('repartidor.debt.index', { customer_id: activeCustomerSheet.id, q: activeCustomerSheet.nickname || activeCustomerSheet.name || activeCustomerSheet.code })"
                        class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#FFFBF2] border border-[#F3D59B] shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-left flex items-center justify-between gap-3 transition"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <HandCoins class="w-4 h-4" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0F2942] leading-tight">Cobrar ${{ formatMoney(activeCustomerSheet.pending_debt_amount) }}</span>
                                <span class="block text-xs text-[#B45309] truncate mt-0.5">Liquidar saldo pendiente</span>
                            </div>
                        </div>
                        <ChevronRight class="w-4 h-4 text-[#D97706] shrink-0" aria-hidden="true" />
                    </Link>

                    <a
                        v-if="activeCustomerSheet.maps_url && activeCustomerSheet.maps_is_exact"
                        :href="activeCustomerSheet.maps_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#F8FBFE] border border-[#D4E4F4] shadow-[0_2px_8px_rgba(15,41,66,0.05)] text-left flex items-center justify-between gap-3 transition"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <ExternalLink class="w-4 h-4" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <span class="block text-sm font-bold text-[#0F2942] leading-tight">Abrir en Google Maps</span>
                                <span class="block text-xs text-[#64748B] truncate mt-0.5">Ubicación GPS exacta</span>
                            </div>
                        </div>
                        <ChevronRight class="w-4 h-4 text-[#2B95E0] shrink-0" aria-hidden="true" />
                    </a>
                </div>
            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>

<style scoped>
.rep-customers-page {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.rep-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
</style>
