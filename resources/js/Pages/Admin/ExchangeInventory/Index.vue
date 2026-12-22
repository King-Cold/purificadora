<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { Head, Link, useForm, usePage, router } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import {
    AlertTriangle,
    ArrowLeftRight,
    Camera,
    CheckCircle2,
    Clock,
    Droplets,
    Factory,
    PackageCheck,
    Pencil,
    Plus,
    RefreshCw,
    RotateCcw,
    Search,
    Target,
    Truck,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    summary: { type: Object, required: true },
    breakdown: { type: Object, required: true },
    pendingIncidents: { type: Array, default: () => [] },
    resolvedIncidents: { type: Array, default: () => [] },
    pendingFixedIncidents: { type: Array, default: () => [] },
    resolvedFixedIncidents: { type: Array, default: () => [] },
    movements: { type: Object, required: true },
    filters: {
        type: Object,
        default: () => ({ movement_type: 'all', date_from: '', date_to: '' }),
    },
    initialTab: { type: String, default: null },
});

const handleExchangeEscape = (e) => {
    if (e.key !== 'Escape') return;
    if (previewPhotoUrl.value) previewPhotoUrl.value = null;
    else if (showResolveUnlocatedModal.value) showResolveUnlocatedModal.value = false;
    else if (showResolveIncidentModal.value) showResolveIncidentModal.value = false;
    else if (showInconvenienceModal.value) showInconvenienceModal.value = false;
    else if (showRecountModal.value) showRecountModal.value = false;
    else if (showNewBottlesModal.value) showNewBottlesModal.value = false;
    else if (showTargetModal.value) showTargetModal.value = false;
};

onMounted(() => window.addEventListener('keydown', handleExchangeEscape));
onUnmounted(() => window.removeEventListener('keydown', handleExchangeEscape));

useAutoRefreshOnFocus(['summary', 'breakdown', 'pendingIncidents', 'resolvedIncidents', 'pendingFixedIncidents', 'resolvedFixedIncidents', 'movements'], {
    shouldSkip: () =>
        showTargetModal.value ||
        showNewBottlesModal.value ||
        showRecountModal.value ||
        showInconvenienceModal.value ||
        showResolveIncidentModal.value ||
        showResolveUnlocatedModal.value ||
        Boolean(previewPhotoUrl.value),
});

const page = usePage();
const movementRows = computed(() => props.movements?.data || []);

// Pestaña activa (Incidencias vía menú lateral, Movimientos por filtro/página, o Resumen)
const hasActiveFilters = Boolean(
    (props.filters?.movement_type && props.filters.movement_type !== 'all') ||
    props.filters?.date_from ||
    props.filters?.date_to ||
    (props.movements?.current_page || 1) > 1
);
const resolveInitialTab = () => {
    if (props.initialTab === 'incidencias') return 'incidencias';
    if (props.initialTab === 'movimientos' || hasActiveFilters) return 'movimientos';
    return 'resumen';
};
const activeTab = ref(resolveInitialTab());
const incidentSubTab = ref('pendientes');
const isIncidentsView = computed(() => activeTab.value === 'incidencias');

watch(() => props.initialTab, (tab) => {
    if (tab === 'incidencias') {
        activeTab.value = 'incidencias';
    } else if (tab === 'movimientos') {
        activeTab.value = 'movimientos';
    } else if (tab === null && !hasActiveFilters && !(page.url || '').includes('page=')) {
        activeTab.value = 'resumen';
    }
});

const pendingIssuesCount = computed(() => {
    return (
        (props.pendingIncidents?.length || 0) +
        (props.pendingFixedIncidents?.length || 0) +
        (props.summary?.unlocated_in_review > 0 ? 1 : 0)
    );
});

const allResolvedIncidents = computed(() => {
    return [
        ...(props.resolvedIncidents || []).map((i) => ({ ...i, bottle_type: 'cambio' })),
        ...(props.resolvedFixedIncidents || []),
    ];
});

const targetPct = computed(() => {
    const target = Number(props.summary?.target_quantity || 0);
    const active = Number(props.summary?.active_total || 0);
    if (target <= 0) return 0;
    return Math.min(100, Math.round((active / target) * 100));
});

// =========================================================================
// 1. EDITAR META
// =========================================================================
const showTargetModal = ref(false);
const targetForm = useForm({
    target_quantity: props.summary.target_quantity || 40,
    notes: '',
});

const openTargetModal = () => {
    targetForm.target_quantity = props.summary.target_quantity || 40;
    targetForm.notes = '';
    targetForm.clearErrors();
    showTargetModal.value = true;
};

const submitTarget = () => {
    if (targetForm.processing) return;
    targetForm.put(route('admin.exchange-inventory.target.update'), {
        preserveScroll: true,
        onSuccess: () => {
            showTargetModal.value = false;
        },
    });
};

// =========================================================================
// 2. REGISTRAR BOTELLONES NUEVOS
// =========================================================================
const showNewBottlesModal = ref(false);
const newBottlesForm = useForm({
    quantity: 1,
    bottle_condition: 'empty',
    reason: 'Compra de lote nuevo',
    notes: '',
    sync_target: true,
});

const openNewBottlesModal = () => {
    newBottlesForm.quantity = 1;
    newBottlesForm.bottle_condition = 'empty';
    newBottlesForm.reason = 'Compra de lote nuevo';
    newBottlesForm.notes = '';
    newBottlesForm.sync_target = true;
    newBottlesForm.clearErrors();
    showNewBottlesModal.value = true;
};

const submitNewBottles = () => {
    if (newBottlesForm.processing) return;
    newBottlesForm.post(route('admin.exchange-inventory.new-bottles.store'), {
        preserveScroll: true,
        onSuccess: () => {
            showNewBottlesModal.value = false;
        },
    });
};

// =========================================================================
// 3. AJUSTAR / REINICIAR CONTEO COMPLETO (PLANTA + CAMIÓN)
// =========================================================================
const showRecountModal = ref(false);
const recountForm = useForm({
    empty_count: props.breakdown?.plant?.empty_available ?? 0,
    washing_count: 0,
    full_count: props.breakdown?.plant?.full_available ?? 0,
    truck_full_count: props.breakdown?.truck?.full_available ?? 0,
    truck_empty_count: props.breakdown?.truck?.empty_collected ?? 0,
    reason: 'Ajuste de inventario físico',
    notes: '',
    sync_target: false,
});

const openRecountModal = () => {
    recountForm.empty_count = Number(props.breakdown?.plant?.empty_available ?? 0);
    recountForm.washing_count = 0;
    recountForm.full_count = Number(props.breakdown?.plant?.full_available ?? 0);
    recountForm.truck_full_count = Number(props.breakdown?.truck?.full_available ?? 0);
    recountForm.truck_empty_count = Number(props.breakdown?.truck?.empty_collected ?? 0);
    recountForm.reason = 'Ajuste de inventario físico';
    recountForm.notes = '';
    recountForm.sync_target = false;
    recountForm.clearErrors();
    showRecountModal.value = true;
};

const resetRecountToZero = () => {
    recountForm.empty_count = 0;
    recountForm.washing_count = 0;
    recountForm.full_count = 0;
    recountForm.truck_full_count = 0;
    recountForm.truck_empty_count = 0;
    recountForm.reason = 'Reinicio total de conteo';
};

const recountPlantTotal = computed(() => {
    return (
        Math.max(0, Number(recountForm.empty_count || 0)) +
        Math.max(0, Number(recountForm.washing_count || 0)) +
        Math.max(0, Number(recountForm.full_count || 0)) +
        Number(props.breakdown?.plant?.full_reserved ?? 0)
    );
});

const recountTruckTotal = computed(() => {
    return (
        Math.max(0, Number(recountForm.truck_full_count || 0)) +
        Math.max(0, Number(recountForm.truck_empty_count || 0))
    );
});

const recountActiveTotal = computed(() => {
    return recountPlantTotal.value + recountTruckTotal.value;
});

const submitRecount = () => {
    if (recountForm.processing) return;
    recountForm.post(route('admin.exchange-inventory.reconcile'), {
        preserveScroll: true,
        onSuccess: () => {
            showRecountModal.value = false;
        },
    });
};

// =========================================================================
// 4. REPORTAR INCONVENIENTE
// =========================================================================
const showInconvenienceModal = ref(false);
const inconveniencePhotoPreview = ref(null);
const previewPhotoUrl = ref(null);
const inconvenienceForm = useForm({
    quantity: 1,
    origin_stage: 'plant_empty',
    reason: 'rotura',
    location_status: 'separado',
    notes: '',
    photo: null,
});

const clearInconveniencePhoto = () => {
    inconvenienceForm.photo = null;
    if (inconveniencePhotoPreview.value) {
        URL.revokeObjectURL(inconveniencePhotoPreview.value);
        inconveniencePhotoPreview.value = null;
    }
};

const onInconveniencePhotoChange = (event) => {
    const file = event.target?.files?.[0] || null;
    clearInconveniencePhoto();
    if (file) {
        inconvenienceForm.photo = file;
        inconveniencePhotoPreview.value = URL.createObjectURL(file);
    }
};

const openInconvenienceModal = () => {
    inconvenienceForm.quantity = 1;
    inconvenienceForm.origin_stage = 'plant_empty';
    inconvenienceForm.reason = 'rotura';
    inconvenienceForm.location_status = 'separado';
    inconvenienceForm.notes = '';
    clearInconveniencePhoto();
    inconvenienceForm.clearErrors();
    showInconvenienceModal.value = true;
};

const submitInconvenience = () => {
    if (inconvenienceForm.processing) return;
    inconvenienceForm.post(route('admin.exchange-inventory.inconveniences.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            clearInconveniencePhoto();
            showInconvenienceModal.value = false;
        },
    });
};

// =========================================================================
// 5. RESOLVER INCIDENCIA O UNIDADES SIN LOCALIZAR
// =========================================================================
const selectedIncident = ref(null);
const showResolveIncidentModal = ref(false);
const resolveIncidentForm = useForm({
    resolution_type: 'baja',
    recovery_location: 'plant_empty',
    notes: '',
});

const openResolveIncidentModal = (incident, defaultType = 'baja') => {
    selectedIncident.value = incident;
    resolveIncidentForm.resolution_type = defaultType;
    resolveIncidentForm.recovery_location = incident.bottle_condition === 'full' ? 'plant_full' : 'plant_empty';
    resolveIncidentForm.notes = '';
    resolveIncidentForm.clearErrors();
    showResolveIncidentModal.value = true;
};

const submitResolveIncident = () => {
    if (!selectedIncident.value || resolveIncidentForm.processing) return;
    resolveIncidentForm.post(route('admin.exchange-inventory.incidents.resolve', selectedIncident.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showResolveIncidentModal.value = false;
            selectedIncident.value = null;
        },
    });
};

const showResolveUnlocatedModal = ref(false);
const resolveUnlocatedForm = useForm({
    quantity: 1,
    resolution_type: 'recuperacion',
    recovery_location: 'plant_empty',
    damage_type: 'rotura',
    notes: '',
});

const openResolveUnlocatedModal = (defaultType = 'recuperacion') => {
    resolveUnlocatedForm.quantity = Math.max(1, props.summary.unlocated_in_review || 1);
    resolveUnlocatedForm.resolution_type = defaultType;
    resolveUnlocatedForm.recovery_location = 'plant_empty';
    resolveUnlocatedForm.damage_type = 'rotura';
    resolveUnlocatedForm.notes = '';
    resolveUnlocatedForm.clearErrors();
    showResolveUnlocatedModal.value = true;
};

const submitResolveUnlocated = () => {
    if (resolveUnlocatedForm.processing) return;
    resolveUnlocatedForm.post(route('admin.exchange-inventory.unlocated.resolve'), {
        preserveScroll: true,
        onSuccess: () => {
            showResolveUnlocatedModal.value = false;
        },
    });
};

// =========================================================================
// 6. FILTROS Y ETIQUETAS
// =========================================================================
const filterType = ref(props.filters.movement_type || 'all');
const filterDateFrom = ref(props.filters.date_from || '');
const filterDateTo = ref(props.filters.date_to || '');

const applyFilters = () => {
    activeTab.value = 'movimientos';
    router.get(route('admin.exchange-inventory.index'), {
        movement_type: filterType.value,
        date_from: filterDateFrom.value || undefined,
        date_to: filterDateTo.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearFilters = () => {
    filterType.value = 'all';
    filterDateFrom.value = '';
    filterDateTo.value = '';
    applyFilters();
};

const getStageLabel = (stage) => {
    const map = {
        recepcion: 'Recepción',
        almacen_vacios: 'Almacén vacíos',
        lavado: 'Lavado',
        llenado: 'Llenado',
        almacen: 'Almacén llenos',
        almacen_planta: 'Planta',
        preparado: 'Preparados',
        carga: 'Carga a camión',
        carga_camion: 'Carga a camión',
        en_camion: 'En camión',
        camion: 'En camión',
        ruta: 'En ruta',
    };
    return map[stage] || stage;
};

const getDamageLabel = (damage) => {
    const map = {
        rotura: 'Roto / quebrado',
        fisura: 'Fisurado / fuga',
        fuga_cuerpo: 'Fisurado / fuga',
        cuello_roto: 'Tapa o cuello dañado',
        golpe_fondo: 'Golpe en fondo',
        contaminacion: 'Contaminado',
        contaminacion_quimica: 'Contaminado',
        deformacion: 'Deformado',
        desgaste_extremo: 'Desgaste extremo',
        otro: 'Otro',
    };
    return map[damage] || damage;
};

const getMovementMeta = (type) => {
    const map = {
        exchange_new_entry: {
            label: 'Alta de nuevos',
            badge: 'bg-[#10B981] text-white',
        },
        exchange_write_off: {
            label: 'Baja confirmada',
            badge: 'bg-[#C91F47] text-white',
        },
        exchange_recovery: {
            label: 'Recuperación',
            badge: 'bg-[#10B981] text-white',
        },
        exchange_target_updated: {
            label: 'Meta editada',
            badge: 'bg-[#4F46E5] text-white',
        },
        bottle_incident: {
            label: 'Daño en revisión',
            badge: 'bg-[#D97706] text-white',
        },
        exchange_inconvenience_reported: {
            label: 'Sin localizar',
            badge: 'bg-[#D97706] text-white',
        },
        plant_initial_count: {
            label: 'Conteo inicial',
            badge: 'bg-[#0B1F3A] text-white',
        },
        plant_physical_recount: {
            label: 'Reconteo físico',
            badge: 'bg-[#2B95E0] text-white',
        },
        plant_washing_started: {
            label: 'Inicio de lavado',
            badge: 'bg-[#2B95E0] text-white',
        },
        plant_washing_finished: {
            label: 'Llenos terminados',
            badge: 'bg-[#10B981] text-white',
        },
        truck_load_exchange: {
            label: 'Planta → Camión',
            badge: 'bg-[#2B95E0] text-white',
        },
        truck_unload_exchange: {
            label: 'Camión → Planta',
            badge: 'bg-[#4F46E5] text-white',
        },
        delivery_refill_to_customer: {
            label: 'Entrega en ruta',
            badge: 'bg-[#10B981] text-white',
        },
        collection_exchange_empty: {
            label: 'Vacío recogido',
            badge: 'bg-[#0B1F3A] text-white',
        },
    };
    return map[type] || {
        label: type,
        badge: 'bg-[#0B1F3A] text-white',
    };
};
</script>

<template>
    <Head :title="activeTab === 'incidencias' ? 'Incidencias - Puritronic' : 'Cambios - Puritronic'" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                :title="isIncidentsView ? 'Incidencias' : 'Inventario de Cambios'"
                :icon-component="isIncidentsView ? AlertTriangle : RefreshCw"
                :accent="isIncidentsView ? 'indigo' : 'blue'"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: isIncidentsView ? 'Incidencias' : 'Cambios' },
                ]"
            >
                <template #actions>
                    <!-- Acciones exclusivas de INCIDENCIAS -->
                    <template v-if="isIncidentsView">
                        <button
                            type="button"
                            @click="openInconvenienceModal"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white font-bold text-xs sm:text-sm shadow-sm transition-colors cursor-pointer"
                        >
                            <Plus class="w-4 h-4" />
                            <span>Reportar</span>
                        </button>
                    </template>

                    <!-- Acciones exclusivas de CAMBIOS -->
                    <template v-else>
                        <Link
                            v-if="pendingIssuesCount > 0"
                            :href="route('admin.exchange-inventory.index', { tab: 'incidencias' })"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-full bg-[#D97706] hover:bg-[#B45309] text-white font-bold text-xs shadow-sm transition-colors"
                        >
                            <AlertTriangle class="w-3.5 h-3.5" />
                            <span class="hidden sm:inline">Incidencias ({{ pendingIssuesCount }})</span>
                            <span class="sm:hidden">{{ pendingIssuesCount }}</span>
                        </Link>

                        <button
                            type="button"
                            @click="openRecountModal"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-[#F4F9FD] text-[#0B1F3A] border border-[#BFD6EC] font-bold text-xs sm:text-sm transition-colors cursor-pointer"
                        >
                            <Pencil class="w-3.5 h-3.5 text-[#2B95E0]" />
                            <span class="hidden sm:inline">Ajustar conteo</span>
                            <span class="sm:hidden">Ajustar</span>
                        </button>

                        <button
                            type="button"
                            @click="openNewBottlesModal"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white font-bold text-xs sm:text-sm shadow-sm transition-colors cursor-pointer"
                        >
                            <Plus class="w-4 h-4" />
                            <span class="hidden sm:inline">Sumar nuevos</span>
                            <span class="sm:hidden">Sumar</span>
                        </button>
                    </template>
                </template>
            </AdminPageHeader>
        </template>

        <div class="min-h-full py-5 sm:py-7">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-5 font-sans antialiased text-[#0B1F3A]">

                <!-- Alertas de error globales -->
                <div
                    v-if="Object.keys(page.props.errors || {}).length > 0"
                    class="p-4 rounded-[20px] bg-white border-2 border-[#C91F47] text-[#0B1F3A] flex items-center gap-3 shadow-sm"
                    role="alert"
                >
                    <span class="w-9 h-9 rounded-xl bg-[#C91F47] text-white flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-4 h-4" />
                    </span>
                    <div class="text-xs sm:text-sm font-bold text-[#C91F47]">
                        <p v-for="(err, key) in page.props.errors" :key="key">{{ err }}</p>
                    </div>
                </div>

                <!-- ========================================================= -->
                <!-- MODO A: INVENTARIO DE CAMBIOS (STOCK Y MOVIMIENTOS)       -->
                <!-- ========================================================= -->
                <template v-if="!isIncidentsView">
                    <!-- FRANJA DE 3 KPIS EJECUTIVOS (1 DARK HERO + 2 BLANCOS) -->
                    <section aria-label="Resumen de cambios" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <!-- KPI 1: Hero oscuro Total en circuito vs Meta -->
                        <div class="rounded-[22px] bg-[#0B1F3A] text-white shadow-[0_12px_28px_-14px_rgba(11,31,58,0.55)] p-5 flex flex-col justify-between gap-3.5">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                                        <Droplets class="w-4 h-4" />
                                    </span>
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-white/75">Total en circuito</span>
                                </div>
                                <button
                                    type="button"
                                    @click="openTargetModal"
                                    title="Editar meta"
                                    class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-white/15 hover:bg-white/25 text-[11px] font-bold text-white transition-colors cursor-pointer"
                                >
                                    <Target class="w-3 h-3" />
                                    <span>Meta</span>
                                </button>
                            </div>

                            <div class="space-y-2.5">
                                <div class="flex items-baseline gap-1.5 tabular-nums">
                                    <span class="text-3xl font-extrabold text-white leading-none" style="font-family: 'Outfit', sans-serif;">{{ summary.active_total }}</span>
                                    <span class="text-sm font-semibold text-white/70">/ {{ summary.target_quantity }}</span>
                                </div>
                                <div class="space-y-1.5">
                                    <div class="h-2 rounded-full bg-white/15 overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all"
                                            :class="summary.diff_status === 'below' ? 'bg-[#D97706]' : 'bg-[#10B981]'"
                                            :style="{ width: `${targetPct}%` }"
                                        ></div>
                                    </div>
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span
                                            class="font-bold"
                                            :class="summary.diff_status === 'below' ? 'text-[#FBBF24]' : (summary.diff_status === 'above' ? 'text-[#7DD3FC]' : 'text-[#34D399]')"
                                        >
                                            {{ summary.diff_label }}
                                        </span>
                                        <span class="text-white/75 font-bold tabular-nums">{{ targetPct }}%</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- KPI 2: Listos para vender -->
                        <div class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] p-5 flex flex-col justify-between gap-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">Listos para vender</span>
                                <span class="w-9 h-9 rounded-xl bg-[#10B981] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <PackageCheck class="w-4 h-4" />
                                </span>
                            </div>

                            <div>
                                <div class="flex items-baseline gap-1.5 tabular-nums">
                                    <span class="text-3xl font-extrabold text-[#0B1F3A] leading-none" style="font-family: 'Outfit', sans-serif;">{{ summary.available_full_total }}</span>
                                    <span class="text-xs font-bold text-[#059669]">llenos</span>
                                </div>
                                <p class="text-xs text-[#5A7490] mt-3 pt-2.5 border-t border-[#E2EEF9] tabular-nums">
                                    Planta: <strong class="text-[#0B1F3A]">{{ summary.plant_full_available }}</strong> ·
                                    Camión: <strong class="text-[#0B1F3A]">{{ summary.truck_full_available }}</strong>
                                </p>
                            </div>
                        </div>

                        <!-- KPI 3: Planta vs Camión -->
                        <div class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] p-5 flex flex-col justify-between gap-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">Planta / Camión</span>
                                <span class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <ArrowLeftRight class="w-4 h-4" />
                                </span>
                            </div>

                            <div>
                                <div class="flex items-baseline gap-2 tabular-nums">
                                    <span class="text-3xl font-extrabold text-[#0B1F3A] leading-none" style="font-family: 'Outfit', sans-serif;">{{ breakdown.plant.subtotal }}</span>
                                    <span class="text-sm font-bold text-[#5A7490]">/ {{ breakdown.truck.subtotal }}</span>
                                </div>
                                <p class="text-xs text-[#5A7490] mt-3 pt-2.5 border-t border-[#E2EEF9] tabular-nums">
                                    Vacíos: <strong class="text-[#0B1F3A]">{{ breakdown.plant.empty_available + breakdown.truck.empty_collected }}</strong> ·
                                    Llenos: <strong class="text-[#059669]">{{ summary.available_full_total }}</strong>
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- PESTAÑAS DE CAMBIOS (RESUMEN | MOVIMIENTOS) -->
                    <div class="inline-flex items-center gap-1 p-1 rounded-full bg-white border border-[#D4E4F4] shadow-sm">
                        <button
                            type="button"
                            @click="activeTab = 'resumen'"
                            class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold transition-colors cursor-pointer shrink-0"
                            :class="activeTab === 'resumen'
                                ? 'bg-[#0B1F3A] text-white shadow-sm'
                                : 'text-[#5A7490] hover:text-[#0B1F3A]'"
                        >
                            Resumen
                        </button>
                        <button
                            type="button"
                            @click="activeTab = 'movimientos'"
                            class="px-4 py-2 rounded-full text-xs sm:text-sm font-bold transition-colors cursor-pointer shrink-0 inline-flex items-center gap-2"
                            :class="activeTab === 'movimientos'
                                ? 'bg-[#0B1F3A] text-white shadow-sm'
                                : 'text-[#5A7490] hover:text-[#0B1F3A]'"
                        >
                            <span>Movimientos</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                                :class="activeTab === 'movimientos' ? 'bg-white/20 text-white' : 'bg-[#E2EEF9] text-[#0B1F3A]'"
                            >
                                {{ movements.total || 0 }}
                            </span>
                        </button>
                    </div>

                    <!-- PESTAÑA 1: RESUMEN -->
                    <div v-if="activeTab === 'resumen'" class="space-y-5">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                            <!-- Tarjeta Planta -->
                            <section class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                                <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                            <Factory class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <h2 class="text-sm font-bold text-[#0B1F3A]">En Planta</h2>
                                            <p class="text-[11.5px] text-[#5A7490] tabular-nums">{{ breakdown.plant.subtotal }} activos en almacén</p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        @click="openRecountModal"
                                        class="px-3.5 py-1.5 rounded-full bg-[#F4F9FD] hover:bg-[#E2EEF9] border border-[#BFD6EC] text-xs font-bold text-[#0B1F3A] inline-flex items-center gap-1.5 cursor-pointer transition"
                                    >
                                        <Pencil class="w-3.5 h-3.5 text-[#2B95E0]" />
                                        <span>Ajustar</span>
                                    </button>
                                </div>

                                <div class="p-5 sm:p-6 space-y-3.5">
                                    <div class="grid grid-cols-2 gap-3 text-center">
                                        <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-4">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">Vacíos aptos</p>
                                            <p class="text-2xl font-extrabold text-[#0B1F3A] tabular-nums mt-1.5" style="font-family: 'Outfit', sans-serif;">{{ breakdown.plant.empty_available }}</p>
                                        </div>
                                        <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-4">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#059669]">Llenos libres</p>
                                            <p class="text-2xl font-extrabold text-[#059669] tabular-nums mt-1.5" style="font-family: 'Outfit', sans-serif;">{{ breakdown.plant.full_available }}</p>
                                        </div>
                                    </div>

                                    <div
                                        v-if="breakdown.plant.full_reserved > 0"
                                        class="px-4 py-2.5 rounded-xl bg-[#0B1F3A] text-white text-xs font-semibold flex items-center justify-between"
                                    >
                                        <span>Llenos reservados para carga</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#D97706] text-white tabular-nums font-bold">{{ breakdown.plant.full_reserved }} u.</span>
                                    </div>
                                </div>
                            </section>

                            <!-- Tarjeta Camión -->
                            <section class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                                <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                                            <Truck class="w-4 h-4" />
                                        </div>
                                        <div>
                                            <h2 class="text-sm font-bold text-[#0B1F3A]">En Camión</h2>
                                            <p class="text-[11.5px] text-[#5A7490] tabular-nums">{{ breakdown.truck.subtotal }} activos a bordo</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-5 sm:p-6 space-y-3.5">
                                    <div class="grid grid-cols-2 gap-3 text-center">
                                        <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-4">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#2B95E0]">Llenos disponibles</p>
                                            <p class="text-2xl font-extrabold text-[#0B1F3A] tabular-nums mt-1.5" style="font-family: 'Outfit', sans-serif;">{{ breakdown.truck.full_available }}</p>
                                        </div>
                                        <div class="rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] p-4">
                                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">Vacíos recogidos</p>
                                            <p class="text-2xl font-extrabold text-[#0B1F3A] tabular-nums mt-1.5" style="font-family: 'Outfit', sans-serif;">{{ breakdown.truck.empty_collected }}</p>
                                        </div>
                                    </div>

                                    <div
                                        v-if="breakdown.truck.empty_committed_in_unload > 0"
                                        class="px-4 py-2.5 rounded-xl bg-[#0B1F3A] text-white text-xs font-semibold flex items-center justify-between"
                                    >
                                        <span>Vacíos en entrega pendiente a Planta</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#D97706] text-white tabular-nums font-bold">{{ breakdown.truck.empty_committed_in_unload }} u.</span>
                                    </div>
                                </div>
                            </section>
                        </div>

                        <!-- Franja de conciliación -->
                        <div
                            v-if="pendingIssuesCount === 0"
                            class="rounded-[20px] bg-[#0B1F3A] text-white px-5 py-3.5 flex items-center justify-between gap-3 shadow-sm"
                        >
                            <div class="flex items-center gap-3 text-xs sm:text-sm font-semibold">
                                <span class="w-8 h-8 rounded-xl bg-[#10B981] text-white flex items-center justify-center shrink-0">
                                    <CheckCircle2 class="w-4 h-4" />
                                </span>
                                <span>Todo conciliado · Sin incidencias ni unidades sin localizar.</span>
                            </div>
                            <button
                                v-if="(movements.total || 0) > 0"
                                type="button"
                                @click="activeTab = 'movimientos'"
                                class="px-3.5 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-xs font-bold text-white cursor-pointer shrink-0 transition"
                            >
                                Ver historial &rarr;
                            </button>
                        </div>

                        <div
                            v-else
                            class="rounded-[20px] bg-[#0B1F3A] text-white px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 shadow-sm"
                        >
                            <div class="flex items-center gap-3 text-xs sm:text-sm font-semibold">
                                <span class="w-8 h-8 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0">
                                    <AlertTriangle class="w-4 h-4" />
                                </span>
                                <span>Hay {{ pendingIssuesCount }} incidencia(s) pendiente(s) de revisión.</span>
                            </div>
                            <Link
                                :href="route('admin.exchange-inventory.index', { tab: 'incidencias' })"
                                class="px-4 py-2 rounded-full bg-[#D97706] hover:bg-[#B45309] text-white text-xs font-bold shadow-sm transition-colors shrink-0"
                            >
                                Resolver en Incidencias &rarr;
                            </Link>
                        </div>
                    </div>

                    <!-- PESTAÑA 2: MOVIMIENTOS -->
                    <section v-else class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <Clock class="w-4 h-4" />
                                </div>
                                <div>
                                    <h2 class="text-sm font-bold text-[#0B1F3A]">Movimientos</h2>
                                    <p class="text-xs text-[#5A7490]">Altas, reconteos, bajas, cargas y descargas</p>
                                </div>
                            </div>

                            <form @submit.prevent="applyFilters" class="flex flex-wrap items-center gap-2">
                                <select
                                    v-model="filterType"
                                    @change="applyFilters"
                                    class="h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/20 transition"
                                >
                                    <option value="all">Todos los movimientos</option>
                                    <option value="alta">Altas de nuevos</option>
                                    <option value="reconteo">Reconteos físicos</option>
                                    <option value="baja">Bajas confirmadas</option>
                                    <option value="recuperacion">Recuperaciones</option>
                                    <option value="incidencia">Incidencias / En revisión</option>
                                    <option value="preparacion">Preparación en Planta</option>
                                    <option value="carga">Cargas Planta → Camión</option>
                                    <option value="descarga">Descargas Camión → Planta</option>
                                    <option value="domicilio">Entregas en ruta</option>
                                    <option value="meta">Meta actualizada</option>
                                </select>

                                <input
                                    v-model="filterDateFrom"
                                    type="date"
                                    @change="applyFilters"
                                    class="h-10 text-xs font-semibold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/20 transition"
                                />

                                <input
                                    v-model="filterDateTo"
                                    type="date"
                                    @change="applyFilters"
                                    class="h-10 text-xs font-semibold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/20 transition"
                                />

                                <button
                                    v-if="filterType !== 'all' || filterDateFrom || filterDateTo"
                                    type="button"
                                    @click="clearFilters"
                                    class="h-10 px-3.5 rounded-full bg-[#C91F47] hover:bg-[#A8163A] text-white text-xs font-bold cursor-pointer transition"
                                >
                                    Limpiar
                                </button>
                            </form>
                        </div>

                        <div v-if="movementRows.length === 0" class="py-12 text-center text-xs font-semibold text-[#5A7490]">
                            No se encontraron movimientos con los filtros actuales.
                        </div>

                        <div v-else class="divide-y divide-[#E2EEF9] px-5 sm:px-6">
                            <div
                                v-for="mov in movementRows"
                                :key="mov.id"
                                class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs"
                            >
                                <div class="space-y-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span
                                            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                            :class="getMovementMeta(mov.movement_type).badge"
                                        >
                                            {{ getMovementMeta(mov.movement_type).label }}
                                        </span>
                                        <span class="font-extrabold text-[#0B1F3A] tabular-nums">
                                            {{ mov.quantity }} u.
                                        </span>
                                        <span
                                            v-if="mov.status === 'proposed'"
                                            class="px-2.5 py-0.5 rounded-full bg-[#D97706] text-white text-[10px] font-bold"
                                        >
                                            Por confirmar
                                        </span>
                                    </div>

                                    <p v-if="mov.notes" class="text-[#3A5470] leading-relaxed">
                                        {{ mov.notes }}
                                    </p>
                                </div>

                                <div class="text-[11px] text-[#5A7490] sm:text-right shrink-0 tabular-nums">
                                    <div class="font-bold text-[#0B1F3A]">{{ mov.created_at }}</div>
                                    <div>{{ mov.user_name }}</div>
                                </div>
                            </div>
                        </div>

                        <div v-if="movements.total > 0" class="px-5 sm:px-6 py-2.5 bg-[#F4F9FD] border-t border-[#E2EEF9]">
                            <PaginationBar :paginator="movements" item-label="movimientos" />
                        </div>
                    </section>
                </template>

                <!-- ========================================================= -->
                <!-- MODO B: BANDEJA DEDICADA DE INCIDENCIAS                   -->
                <!-- ========================================================= -->
                <template v-else>
                    <!-- 4 KPIs EJECUTIVOS DE INCIDENCIAS (PALETA UNIFICADA) -->
                    <section aria-label="Resumen de incidencias" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
                        <div class="rounded-[22px] bg-[#0B1F3A] text-white shadow-[0_10px_24px_-14px_rgba(11,31,58,0.5)] px-4 sm:px-5 py-4 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-white/75">Por resolver</p>
                                <p class="mt-1.5 text-2xl sm:text-3xl font-extrabold tabular-nums leading-none text-white" style="font-family: 'Outfit', sans-serif;">
                                    {{ pendingIssuesCount }}
                                </p>
                            </div>
                            <span class="w-10 h-10 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0">
                                <AlertTriangle class="w-5 h-5" />
                            </span>
                        </div>

                        <div class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] px-4 sm:px-5 py-4 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">Dañados</p>
                                <p class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-[#0B1F3A] tabular-nums leading-none" style="font-family: 'Outfit', sans-serif;">
                                    {{ (pendingIncidents?.length || 0) + (pendingFixedIncidents?.length || 0) }}
                                </p>
                            </div>
                            <span class="w-10 h-10 rounded-xl bg-[#0B1F3A] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <Droplets class="w-5 h-5" />
                            </span>
                        </div>

                        <div class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] px-4 sm:px-5 py-4 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">Sin localizar</p>
                                <p class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-[#0B1F3A] tabular-nums leading-none" style="font-family: 'Outfit', sans-serif;">
                                    {{ summary.unlocated_in_review }}
                                </p>
                            </div>
                            <span class="w-10 h-10 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <Search class="w-5 h-5" />
                            </span>
                        </div>

                        <div class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] px-4 sm:px-5 py-4 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#5A7490]">Resueltas</p>
                                <p class="mt-1.5 text-2xl sm:text-3xl font-extrabold text-[#0B1F3A] tabular-nums leading-none" style="font-family: 'Outfit', sans-serif;">
                                    {{ allResolvedIncidents.length }}
                                </p>
                            </div>
                            <span class="w-10 h-10 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                                <CheckCircle2 class="w-5 h-5" />
                            </span>
                        </div>
                    </section>

                    <!-- BANDEJA DE CASOS (PENDIENTES | RESUELTAS) -->
                    <section class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-[#E2EEF9] flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-[#0B1F3A] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <AlertTriangle class="w-4 h-4" />
                                </div>
                                <h2 class="text-sm font-bold text-[#0B1F3A]">Bandeja de casos</h2>
                            </div>

                            <div class="inline-flex items-center gap-1 bg-[#F4F9FD] p-1 rounded-full border border-[#D4E4F4]">
                                <button
                                    type="button"
                                    @click="incidentSubTab = 'pendientes'"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors cursor-pointer"
                                    :class="incidentSubTab === 'pendientes' ? 'bg-[#0B1F3A] text-white shadow-sm' : 'text-[#5A7490] hover:text-[#0B1F3A]'"
                                >
                                    Pendientes ({{ pendingIssuesCount }})
                                </button>
                                <button
                                    type="button"
                                    @click="incidentSubTab = 'resueltas'"
                                    class="px-3.5 py-1.5 rounded-full text-xs font-bold transition-colors cursor-pointer"
                                    :class="incidentSubTab === 'resueltas' ? 'bg-[#0B1F3A] text-white shadow-sm' : 'text-[#5A7490] hover:text-[#0B1F3A]'"
                                >
                                    Resueltas ({{ allResolvedIncidents.length }})
                                </button>
                            </div>
                        </div>

                        <!-- Subpestaña Pendientes -->
                        <div v-if="incidentSubTab === 'pendientes'" class="p-4 sm:p-6">
                            <div v-if="pendingIssuesCount === 0" class="py-12 text-center space-y-2.5">
                                <div class="w-12 h-12 rounded-2xl bg-[#0B1F3A] text-white flex items-center justify-center mx-auto shadow-sm">
                                    <CheckCircle2 class="w-6 h-6 text-[#34D399]" />
                                </div>
                                <p class="text-sm font-bold text-[#0B1F3A]">Sin incidencias pendientes</p>
                                <p class="text-xs text-[#5A7490]">Todas las unidades del circuito están conciliadas.</p>
                            </div>

                            <div v-else class="space-y-3">
                                <div
                                    v-if="summary.unlocated_in_review > 0"
                                    class="p-4 rounded-2xl bg-[#0B1F3A] text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3.5"
                                >
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-12 h-12 rounded-2xl bg-[#2B95E0] text-white flex flex-col items-center justify-center shrink-0">
                                            <span class="text-lg font-extrabold leading-none tabular-nums" style="font-family: 'Outfit', sans-serif;">{{ summary.unlocated_in_review }}</span>
                                            <span class="text-[9px] font-bold uppercase mt-0.5">u.</span>
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-white">
                                                Unidades sin localizar
                                            </p>
                                            <p class="text-xs text-white/75 mt-0.5">
                                                Pendientes de confirmar recuperación o baja definitiva.
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            @click="openResolveUnlocatedModal('recuperacion')"
                                            class="h-9 px-4 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-sm cursor-pointer transition"
                                        >
                                            <RotateCcw class="w-3.5 h-3.5" />
                                            <span>Recuperar</span>
                                        </button>
                                        <button
                                            type="button"
                                            @click="openResolveUnlocatedModal('baja')"
                                            class="h-9 px-4 rounded-full bg-white/15 hover:bg-[#C91F47] text-white text-xs font-bold cursor-pointer transition"
                                        >
                                            Confirmar baja
                                        </button>
                                    </div>
                                </div>

                                <div
                                    v-for="inc in pendingIncidents"
                                    :key="inc.id"
                                    class="p-4 rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] flex flex-col sm:flex-row sm:items-center justify-between gap-3.5"
                                >
                                    <div class="flex items-start gap-3.5 min-w-0">
                                        <div class="w-12 h-12 rounded-2xl bg-[#2B95E0] text-white flex flex-col items-center justify-center shrink-0 shadow-sm">
                                            <span class="text-lg font-extrabold leading-none tabular-nums" style="font-family: 'Outfit', sans-serif;">{{ inc.quantity }}</span>
                                            <span class="text-[9px] font-bold uppercase mt-0.5">u.</span>
                                        </div>
                                        <div class="space-y-1 text-xs min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="px-2.5 py-0.5 rounded-full bg-[#2B95E0] text-white text-[10px] font-bold uppercase">
                                                    Cambio · #{{ inc.id }}
                                                </span>
                                                <span class="font-bold text-[#0B1F3A]">{{ getDamageLabel(inc.damage_type) }}</span>
                                                <span class="text-[#5A7490]">· {{ getStageLabel(inc.stage) }}</span>
                                            </div>
                                            <p class="text-[#0B1F3A] break-words">{{ inc.notes }}</p>
                                            <p class="text-[#5A7490] tabular-nums">{{ inc.reported_by_name }} · {{ inc.created_at }}</p>
                                            <button
                                                v-if="inc.photo_url"
                                                type="button"
                                                @click="previewPhotoUrl = inc.photo_url"
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#0B1F3A] hover:bg-[#16365E] text-white text-[11px] font-bold cursor-pointer mt-1 transition"
                                            >
                                                <Camera class="w-3.5 h-3.5" />
                                                <span>Ver evidencia</span>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            @click="openResolveIncidentModal(inc, 'recuperacion')"
                                            class="h-9 px-4 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold shadow-sm cursor-pointer transition"
                                        >
                                            Recuperar
                                        </button>
                                        <button
                                            type="button"
                                            @click="openResolveIncidentModal(inc, 'baja')"
                                            class="h-9 px-4 rounded-full bg-white hover:bg-[#C91F47] text-[#C91F47] hover:text-white border border-[#BFD6EC] hover:border-[#C91F47] text-xs font-bold cursor-pointer transition"
                                        >
                                            Confirmar baja
                                        </button>
                                    </div>
                                </div>

                                <div
                                    v-for="fInc in pendingFixedIncidents"
                                    :key="`fixed-${fInc.id}`"
                                    class="p-4 rounded-2xl bg-[#F4F9FD] border border-[#D4E4F4] flex flex-col sm:flex-row sm:items-center justify-between gap-3.5"
                                >
                                    <div class="flex items-start gap-3.5 min-w-0">
                                        <div class="w-12 h-12 rounded-2xl bg-[#4F46E5] text-white flex flex-col items-center justify-center shrink-0 shadow-sm">
                                            <span class="text-lg font-extrabold leading-none tabular-nums" style="font-family: 'Outfit', sans-serif;">{{ fInc.quantity }}</span>
                                            <span class="text-[9px] font-bold uppercase mt-0.5">u.</span>
                                        </div>
                                        <div class="space-y-1 text-xs min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="px-2.5 py-0.5 rounded-full bg-[#4F46E5] text-white text-[10px] font-bold uppercase">
                                                    Fijo · #{{ fInc.id }}
                                                </span>
                                                <span class="font-bold text-[#0B1F3A] break-words">{{ fInc.customer_name }}</span>
                                                <span v-if="fInc.order_folio" class="font-bold text-[#2B95E0] tabular-nums">{{ fInc.order_folio }}</span>
                                                <span class="text-[#5A7490]">· {{ getDamageLabel(fInc.damage_type) }}</span>
                                            </div>
                                            <p class="text-[#0B1F3A] break-words">{{ fInc.notes }}</p>
                                            <p class="text-[#5A7490] tabular-nums">{{ fInc.reported_by_name }} · {{ fInc.created_at }}</p>
                                            <button
                                                v-if="fInc.photo_url"
                                                type="button"
                                                @click="previewPhotoUrl = fInc.photo_url"
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#0B1F3A] hover:bg-[#16365E] text-white text-[11px] font-bold cursor-pointer mt-1 transition"
                                            >
                                                <Camera class="w-3.5 h-3.5" />
                                                <span>Ver evidencia</span>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            @click="openResolveIncidentModal(fInc, 'aclarado')"
                                            class="h-9 px-4 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold shadow-sm cursor-pointer transition"
                                        >
                                            Aclarado / Repuesto
                                        </button>
                                        <button
                                            type="button"
                                            @click="openResolveIncidentModal(fInc, 'cierre')"
                                            class="h-9 px-4 rounded-full bg-white hover:bg-[#0B1F3A] text-[#0B1F3A] hover:text-white border border-[#BFD6EC] hover:border-[#0B1F3A] text-xs font-bold cursor-pointer transition"
                                        >
                                            Cerrar daño
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Subpestaña Resueltas -->
                        <div v-else class="p-5 sm:p-6">
                            <p v-if="allResolvedIncidents.length === 0" class="py-10 text-center text-xs font-semibold text-[#5A7490]">
                                Aún no hay incidencias resueltas.
                            </p>
                            <div v-else class="divide-y divide-[#E2EEF9]">
                                <div
                                    v-for="rInc in allResolvedIncidents"
                                    :key="`${rInc.bottle_type}-${rInc.id}`"
                                    class="py-3.5 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs"
                                >
                                    <div class="space-y-1">
                                        <span class="font-bold text-[#0B1F3A]">
                                            <span
                                                class="uppercase text-[10px] px-2.5 py-0.5 rounded-full text-white mr-1.5"
                                                :class="rInc.bottle_type === 'fijo' ? 'bg-[#4F46E5]' : 'bg-[#2B95E0]'"
                                            >
                                                {{ rInc.bottle_type === 'fijo' ? 'Fijo' : 'Cambio' }}
                                            </span>
                                            #{{ rInc.id }} · {{ rInc.quantity }} u. ({{ getDamageLabel(rInc.damage_type) }})
                                        </span>
                                        <p class="text-[#3A5470]">{{ rInc.resolution_notes }}</p>
                                        <button
                                            v-if="rInc.photo_url"
                                            type="button"
                                            @click="previewPhotoUrl = rInc.photo_url"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-[#2B95E0] hover:underline cursor-pointer mt-0.5"
                                        >
                                            <Camera class="w-3 h-3" />
                                            <span>Ver foto</span>
                                        </button>
                                    </div>
                                    <span class="text-[11px] font-semibold text-[#5A7490] shrink-0 tabular-nums">{{ rInc.resolved_by_name }} · {{ rInc.resolved_at }}</span>
                                </div>
                            </div>
                        </div>
                    </section>
                </template>
            </div>
        </div>

        <!-- MODAL 1: EDITAR META (TWO-TONE) -->
        <div v-if="showTargetModal" @click.self="showTargetModal = false" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#0B1F3A]/60 backdrop-blur-[2px]">
            <div class="bg-[#EDF4FB] rounded-t-[26px] sm:rounded-[26px] max-w-md w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="bg-white px-5 py-4 border-b border-[#D4E4F4] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                            <Target class="w-4 h-4" />
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-[#0B1F3A] truncate">Editar meta</h3>
                            <p class="text-[11px] text-[#5A7490] tabular-nums">Activos actuales: {{ summary.active_total }} u.</p>
                        </div>
                    </div>
                    <button @click="showTargetModal = false" type="button" class="w-8 h-8 rounded-full bg-[#F4F9FD] hover:bg-[#E2EEF9] text-[#0B1F3A] flex items-center justify-center cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <form @submit.prevent="submitTarget" class="flex flex-col min-h-0 flex-1">
                    <div class="p-5 space-y-4 overflow-y-auto">
                        <div class="bg-white rounded-2xl border border-[#D4E4F4] p-4 space-y-3.5">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1.5">Meta de botellones (20 L) *</label>
                                <input
                                    v-model.number="targetForm.target_quantity"
                                    type="number"
                                    min="1"
                                    max="10000"
                                    required
                                    class="no-spinners w-full h-11 text-lg font-extrabold text-[#0B1F3A] tabular-nums rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20"
                                />
                                <p v-if="targetForm.errors.target_quantity" class="text-xs font-bold text-[#C91F47] mt-1">{{ targetForm.errors.target_quantity }}</p>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1.5">Nota (opcional)</label>
                                <input v-model="targetForm.notes" type="text" placeholder="Ej: Ajuste de temporada" class="w-full h-10 text-xs font-medium rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20" />
                            </div>
                        </div>
                        <div v-if="targetForm.errors.target || targetForm.errors.notes" role="alert" class="p-3 rounded-xl bg-white border-2 border-[#C91F47] text-xs font-bold text-[#C91F47] space-y-1">
                            <p v-if="targetForm.errors.target">{{ targetForm.errors.target }}</p>
                            <p v-if="targetForm.errors.notes">{{ targetForm.errors.notes }}</p>
                        </div>
                    </div>
                    <div class="bg-white px-5 py-3.5 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button type="button" @click="showTargetModal = false" class="h-11 rounded-full text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] border border-[#BFD6EC] hover:bg-[#E2EEF9] cursor-pointer transition">Cancelar</button>
                        <button type="submit" :disabled="targetForm.processing" class="h-11 rounded-full bg-[#10B981] hover:bg-[#059669] text-white text-xs font-bold shadow-sm disabled:opacity-50 cursor-pointer transition">
                            {{ targetForm.processing ? 'Guardando...' : 'Guardar meta' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: SUMAR BOTELLONES NUEVOS (TWO-TONE) -->
        <div v-if="showNewBottlesModal" @click.self="showNewBottlesModal = false" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#0B1F3A]/60 backdrop-blur-[2px]">
            <div class="bg-[#EDF4FB] rounded-t-[26px] sm:rounded-[26px] max-w-md w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="bg-white px-5 py-4 border-b border-[#D4E4F4] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0">
                            <Plus class="w-4 h-4" />
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-[#0B1F3A] truncate">Sumar botellones nuevos</h3>
                            <p class="text-[11px] text-[#5A7490]">Ingreso físico de cambios de 20 L en Planta</p>
                        </div>
                    </div>
                    <button @click="showNewBottlesModal = false" type="button" class="w-8 h-8 rounded-full bg-[#F4F9FD] hover:bg-[#E2EEF9] text-[#0B1F3A] flex items-center justify-center cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <form @submit.prevent="submitNewBottles" class="flex flex-col min-h-0 flex-1">
                    <div class="p-5 space-y-3.5 overflow-y-auto">
                        <div class="bg-white rounded-2xl border border-[#D4E4F4] p-4 space-y-3.5">
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470]">Cantidad *</label>
                                    <div class="flex items-center gap-1">
                                        <button
                                            v-for="q in [1, 2, 5, 10]"
                                            :key="q"
                                            type="button"
                                            @click="newBottlesForm.quantity = q"
                                            class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border transition cursor-pointer"
                                            :class="Number(newBottlesForm.quantity) === q
                                                ? 'bg-[#4F46E5] text-white border-[#4F46E5]'
                                                : 'bg-[#F4F9FD] text-[#0B1F3A] border-[#BFD6EC] hover:border-[#4F46E5]'"
                                        >
                                            +{{ q }}
                                        </button>
                                    </div>
                                </div>
                                <input
                                    v-model.number="newBottlesForm.quantity"
                                    type="number"
                                    min="1"
                                    max="5000"
                                    required
                                    class="no-spinners w-full h-11 text-lg font-extrabold text-[#0B1F3A] tabular-nums rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/20"
                                />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1.5">Condición de ingreso *</label>
                                <div class="grid grid-cols-2 gap-2.5">
                                    <button
                                        type="button"
                                        @click="newBottlesForm.bottle_condition = 'empty'"
                                        class="p-3 rounded-xl border text-center text-xs font-bold transition cursor-pointer"
                                        :class="newBottlesForm.bottle_condition === 'empty' ? 'bg-[#2B95E0] border-[#2B95E0] text-white shadow-sm' : 'border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]'"
                                    >
                                        Vacío apto
                                    </button>
                                    <button
                                        type="button"
                                        @click="newBottlesForm.bottle_condition = 'full'"
                                        class="p-3 rounded-xl border text-center text-xs font-bold transition cursor-pointer"
                                        :class="newBottlesForm.bottle_condition === 'full' ? 'bg-[#10B981] border-[#10B981] text-white shadow-sm' : 'border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]'"
                                    >
                                        Lleno listo
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1.5">Motivo *</label>
                                <select v-model="newBottlesForm.reason" class="w-full h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]">
                                    <option value="Compra de lote nuevo">Compra de lote nuevo</option>
                                    <option value="Reposición de envase">Reposición de envase</option>
                                    <option value="Incorporación al inventario">Incorporación al inventario</option>
                                </select>
                            </div>
                        </div>

                        <label class="flex items-start gap-2.5 p-3.5 rounded-2xl bg-white border border-[#D4E4F4] cursor-pointer">
                            <input v-model="newBottlesForm.sync_target" type="checkbox" class="mt-0.5 rounded border-[#BFD6EC] text-[#4F46E5] focus:ring-[#4F46E5]" />
                            <span class="text-xs text-[#3A5470]">
                                <strong class="block text-[#0B1F3A]">Sumar también a la Meta</strong>
                                Subirá de {{ summary.target_quantity }} a {{ summary.target_quantity + (Number(newBottlesForm.quantity) || 0) }} u.
                            </span>
                        </label>

                        <div v-if="Object.keys(newBottlesForm.errors || {}).length > 0" role="alert" class="p-3 rounded-xl bg-white border-2 border-[#C91F47] text-xs font-bold text-[#C91F47] space-y-1">
                            <p v-for="(err, key) in newBottlesForm.errors" :key="key">{{ err }}</p>
                        </div>
                    </div>
                    <div class="bg-white px-5 py-3.5 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button type="button" @click="showNewBottlesModal = false" class="h-11 rounded-full text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] border border-[#BFD6EC] hover:bg-[#E2EEF9] cursor-pointer transition">Cancelar</button>
                        <button type="submit" :disabled="newBottlesForm.processing" class="h-11 rounded-full bg-[#10B981] hover:bg-[#059669] text-white text-xs font-bold shadow-sm disabled:opacity-50 cursor-pointer transition">
                            {{ newBottlesForm.processing ? 'Guardando...' : 'Confirmar alta' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 3: AJUSTAR / REINICIAR CONTEO COMPLETO (TWO-TONE) -->
        <div v-if="showRecountModal" @click.self="showRecountModal = false" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#0B1F3A]/60 backdrop-blur-[2px]">
            <div class="bg-[#EDF4FB] rounded-t-[26px] sm:rounded-[26px] max-w-lg w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="bg-white px-5 py-4 border-b border-[#D4E4F4] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0">
                            <Pencil class="w-4 h-4" />
                        </span>
                        <h3 class="text-sm font-bold text-[#0B1F3A] truncate">Ajustar o reiniciar conteo</h3>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button
                            type="button"
                            @click="resetRecountToZero"
                            class="px-3 py-1 rounded-full bg-[#C91F47] hover:bg-[#A8163A] text-white text-[11px] font-bold cursor-pointer transition"
                        >
                            Poner en 0
                        </button>
                        <button @click="showRecountModal = false" type="button" class="w-8 h-8 rounded-full bg-[#F4F9FD] hover:bg-[#E2EEF9] text-[#0B1F3A] flex items-center justify-center cursor-pointer">
                            <X class="w-4 h-4" />
                        </button>
                    </div>
                </div>
                <form @submit.prevent="submitRecount" class="flex flex-col min-h-0 flex-1">
                    <div class="p-5 space-y-3.5 overflow-y-auto">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="p-4 rounded-2xl bg-white border border-[#D4E4F4] space-y-2.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#2B95E0]">En Planta</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#5A7490] mb-1">Vacíos *</label>
                                        <input v-model.number="recountForm.empty_count" type="number" min="0" max="10000" required class="no-spinners w-full h-10 text-base font-extrabold text-[#0B1F3A] tabular-nums bg-[#F4F9FD] focus:bg-white rounded-xl border-[#BFD6EC] focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20" />
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#5A7490] mb-1">Llenos *</label>
                                        <input v-model.number="recountForm.full_count" type="number" min="0" max="10000" required class="no-spinners w-full h-10 text-base font-extrabold text-[#0B1F3A] tabular-nums bg-[#F4F9FD] focus:bg-white rounded-xl border-[#BFD6EC] focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20" />
                                    </div>
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-white border border-[#D4E4F4] space-y-2.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-[#2B95E0]">En Camión</p>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#5A7490] mb-1">Llenos *</label>
                                        <input v-model.number="recountForm.truck_full_count" type="number" min="0" max="10000" required class="no-spinners w-full h-10 text-base font-extrabold text-[#0B1F3A] tabular-nums bg-[#F4F9FD] focus:bg-white rounded-xl border-[#BFD6EC] focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20" />
                                    </div>
                                    <div>
                                        <label class="block text-[10px] font-bold uppercase text-[#5A7490] mb-1">Vacíos *</label>
                                        <input v-model.number="recountForm.truck_empty_count" type="number" min="0" max="10000" required class="no-spinners w-full h-10 text-base font-extrabold text-[#0B1F3A] tabular-nums bg-[#F4F9FD] focus:bg-white rounded-xl border-[#BFD6EC] focus:border-[#2B95E0] focus:ring-2 focus:ring-[#2B95E0]/20" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-[#0B1F3A] text-white px-4 py-3 text-xs flex flex-wrap items-center justify-between gap-2 tabular-nums">
                            <span class="text-white/75">Planta <strong class="text-white">{{ breakdown.plant.subtotal }} → {{ recountPlantTotal }}</strong> · Camión <strong class="text-white">{{ breakdown.truck.subtotal }} → {{ recountTruckTotal }}</strong></span>
                            <span class="font-extrabold text-sm text-[#34D399]">Total {{ summary.active_total }} → {{ recountActiveTotal }} u.</span>
                        </div>

                        <div class="bg-white rounded-2xl border border-[#D4E4F4] p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1.5">Motivo *</label>
                                <select v-model="recountForm.reason" class="w-full h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]">
                                    <option value="Ajuste de inventario físico">Ajuste de inventario físico</option>
                                    <option value="Reinicio total de conteo">Reinicio total de conteo</option>
                                    <option value="Corrección de inventario">Corrección de inventario</option>
                                    <option value="Otro ajuste">Otro ajuste</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1.5">Notas (opcional)</label>
                                <input v-model="recountForm.notes" type="text" placeholder="Ej: Conteo al iniciar turno" class="w-full h-10 text-xs rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white" />
                            </div>
                        </div>

                        <label v-if="recountActiveTotal > 0" class="flex items-start gap-2.5 p-3.5 rounded-2xl bg-white border border-[#D4E4F4] cursor-pointer">
                            <input v-model="recountForm.sync_target" type="checkbox" class="mt-0.5 rounded border-[#BFD6EC] text-[#2B95E0] focus:ring-[#2B95E0]" />
                            <span class="text-xs text-[#3A5470]">
                                <strong class="block text-[#0B1F3A]">Actualizar la Meta al nuevo total</strong>
                                Meta pasará de {{ summary.target_quantity }} a {{ recountActiveTotal }} u.
                            </span>
                        </label>

                        <div v-if="Object.keys(recountForm.errors || {}).length > 0" role="alert" class="p-3 rounded-xl bg-white border-2 border-[#C91F47] text-xs font-bold text-[#C91F47] space-y-1">
                            <p v-for="(err, key) in recountForm.errors" :key="key">{{ err }}</p>
                        </div>
                    </div>
                    <div class="bg-white px-5 py-3.5 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button type="button" @click="showRecountModal = false" class="h-11 rounded-full text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] border border-[#BFD6EC] hover:bg-[#E2EEF9] cursor-pointer transition">Cancelar</button>
                        <button type="submit" :disabled="recountForm.processing" class="h-11 rounded-full bg-[#10B981] hover:bg-[#059669] text-white text-xs font-bold shadow-sm disabled:opacity-50 cursor-pointer transition">
                            {{ recountForm.processing ? 'Guardando...' : 'Guardar ajuste' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 4: REPORTAR INCONVENIENTE (TWO-TONE) -->
        <div v-if="showInconvenienceModal" @click.self="showInconvenienceModal = false" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#0B1F3A]/60 backdrop-blur-[2px]">
            <div class="bg-[#EDF4FB] rounded-t-[26px] sm:rounded-[26px] max-w-md w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="bg-white px-5 py-4 border-b border-[#D4E4F4] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0">
                            <AlertTriangle class="w-4 h-4" />
                        </span>
                        <h3 class="text-sm font-bold text-[#0B1F3A] truncate">Reportar inconveniente</h3>
                    </div>
                    <button @click="showInconvenienceModal = false" type="button" class="w-8 h-8 rounded-full bg-[#F4F9FD] hover:bg-[#E2EEF9] text-[#0B1F3A] flex items-center justify-center cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <form @submit.prevent="submitInconvenience" class="flex flex-col min-h-0 flex-1">
                    <div class="p-5 space-y-3.5 overflow-y-auto">
                        <div class="bg-white rounded-2xl border border-[#D4E4F4] p-4 space-y-3.5">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Cantidad *</label>
                                    <input v-model.number="inconvenienceForm.quantity" type="number" min="1" required class="no-spinners w-full h-10 text-base font-extrabold text-[#0B1F3A] tabular-nums rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Origen *</label>
                                    <select v-model="inconvenienceForm.origin_stage" class="w-full h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]">
                                        <option value="plant_empty">Vacíos Planta ({{ breakdown.plant.empty_available }})</option>
                                        <option value="plant_full">Llenos Planta ({{ breakdown.plant.full_available }})</option>
                                        <option value="truck_full">Llenos Camión ({{ breakdown.truck.full_available }})</option>
                                        <option value="truck_empty">Vacíos Camión ({{ breakdown.truck.empty_collected }})</option>
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Motivo *</label>
                                    <select v-model="inconvenienceForm.reason" class="w-full h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]">
                                        <option value="rotura">Roto</option>
                                        <option value="fisura">Fisurado</option>
                                        <option value="tapa_cuello">Tapa o cuello dañado</option>
                                        <option value="contaminacion">Contaminado</option>
                                        <option value="otro">Otro</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Estado *</label>
                                    <select v-model="inconvenienceForm.location_status" class="w-full h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]">
                                        <option value="separado">Separado</option>
                                        <option value="sin_localizar">Sin localizar</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Descripción *</label>
                                <input v-model="inconvenienceForm.notes" type="text" required placeholder="Ej: Golpe en carga" class="w-full h-10 text-xs rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white" />
                            </div>
                            <div v-if="inconvenienceForm.location_status === 'separado'">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Evidencia fotográfica (opcional)</label>
                                <input
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    @change="onInconveniencePhotoChange"
                                    class="block w-full text-xs text-[#5A7490] file:mr-3 file:py-2 file:px-3.5 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-[#0B1F3A] file:text-white hover:file:bg-[#16365E] cursor-pointer"
                                />
                                <p v-if="inconvenienceForm.errors.photo" class="text-xs font-bold text-[#C91F47] mt-1">{{ inconvenienceForm.errors.photo }}</p>
                                <div v-if="inconveniencePhotoPreview" class="mt-2 flex items-center gap-3">
                                    <img :src="inconveniencePhotoPreview" alt="Vista previa" class="h-14 w-14 object-cover rounded-xl border border-[#BFD6EC]" />
                                    <button type="button" @click="clearInconveniencePhoto" class="text-xs font-bold text-[#C91F47] hover:underline cursor-pointer">
                                        Quitar foto
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div v-if="Object.keys(inconvenienceForm.errors || {}).length > 0" role="alert" class="p-3 rounded-xl bg-white border-2 border-[#C91F47] text-xs font-bold text-[#C91F47] space-y-1">
                            <p v-for="(err, key) in inconvenienceForm.errors" :key="key">{{ err }}</p>
                        </div>
                    </div>
                    <div class="bg-white px-5 py-3.5 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button type="button" @click="showInconvenienceModal = false" class="h-11 rounded-full text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] border border-[#BFD6EC] hover:bg-[#E2EEF9] cursor-pointer transition">Cancelar</button>
                        <button type="submit" :disabled="inconvenienceForm.processing" class="h-11 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold shadow-sm disabled:opacity-50 cursor-pointer transition">
                            {{ inconvenienceForm.processing ? 'Guardando...' : 'Guardar reporte' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 5: RESOLVER INCIDENCIA (TWO-TONE) -->
        <div v-if="showResolveIncidentModal && selectedIncident" @click.self="showResolveIncidentModal = false" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#0B1F3A]/60 backdrop-blur-[2px]">
            <div class="bg-[#EDF4FB] rounded-t-[26px] sm:rounded-[26px] max-w-md w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="bg-white px-5 py-4 border-b border-[#D4E4F4] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <span
                            class="w-9 h-9 rounded-xl text-white flex items-center justify-center shrink-0"
                            :class="resolveIncidentForm.resolution_type === 'baja' ? 'bg-[#C91F47]' : 'bg-[#10B981]'"
                        >
                            <CheckCircle2 class="w-4 h-4" />
                        </span>
                        <h3 class="text-sm font-bold text-[#0B1F3A] truncate">
                            <template v-if="selectedIncident.bottle_type === 'fijo'">
                                {{ resolveIncidentForm.resolution_type === 'aclarado' ? 'Aclarar / reponer fijo' : 'Cerrar incidencia de fijo' }}
                            </template>
                            <template v-else>
                                {{ resolveIncidentForm.resolution_type === 'baja' ? 'Confirmar baja' : 'Registrar recuperación' }}
                            </template>
                        </h3>
                    </div>
                    <button @click="showResolveIncidentModal = false" type="button" class="w-8 h-8 rounded-full bg-[#F4F9FD] hover:bg-[#E2EEF9] text-[#0B1F3A] flex items-center justify-center cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <form @submit.prevent="submitResolveIncident" class="flex flex-col min-h-0 flex-1">
                    <div class="p-5 space-y-3.5 overflow-y-auto">
                        <div class="p-4 rounded-2xl bg-[#0B1F3A] text-white text-xs space-y-1">
                            <strong class="text-white">#{{ selectedIncident.id }} · {{ selectedIncident.quantity }} u. ({{ getDamageLabel(selectedIncident.damage_type) }})</strong>
                            <p v-if="selectedIncident.customer_name" class="text-[#7DD3FC] font-bold">{{ selectedIncident.customer_name }}</p>
                            <p class="text-white/75">{{ selectedIncident.notes }}</p>
                        </div>

                        <div class="bg-white rounded-2xl border border-[#D4E4F4] p-4 space-y-3.5">
                            <div v-if="selectedIncident.bottle_type !== 'fijo' && resolveIncidentForm.resolution_type === 'recuperacion'">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1.5">Reingresar a *</label>
                                <select v-model="resolveIncidentForm.recovery_location" class="w-full h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]">
                                    <option value="plant_empty">Vacíos en Planta</option>
                                    <option value="plant_full">Llenos en Planta</option>
                                    <option value="truck_full">Llenos en Camión</option>
                                    <option value="truck_empty">Vacíos en Camión</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1.5">Notas</label>
                                <input v-model="resolveIncidentForm.notes" type="text" placeholder="Observación de cierre (opcional)" class="w-full h-10 text-xs rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white" />
                            </div>
                        </div>

                        <div v-if="Object.keys(resolveIncidentForm.errors || {}).length > 0" role="alert" class="p-3 rounded-xl bg-white border-2 border-[#C91F47] text-xs font-bold text-[#C91F47] space-y-1">
                            <p v-for="(err, key) in resolveIncidentForm.errors" :key="key">{{ err }}</p>
                        </div>
                    </div>
                    <div class="bg-white px-5 py-3.5 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button type="button" @click="showResolveIncidentModal = false" class="h-11 rounded-full text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] border border-[#BFD6EC] hover:bg-[#E2EEF9] cursor-pointer transition">Cancelar</button>
                        <button
                            type="submit"
                            :disabled="resolveIncidentForm.processing"
                            class="h-11 rounded-full text-white text-xs font-bold shadow-sm disabled:opacity-50 cursor-pointer transition"
                            :class="resolveIncidentForm.resolution_type === 'baja' ? 'bg-[#C91F47] hover:bg-[#A8163A]' : 'bg-[#10B981] hover:bg-[#059669]'"
                        >
                            {{ resolveIncidentForm.processing ? 'Guardando...' : 'Confirmar' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 6: RESOLVER SIN LOCALIZAR (TWO-TONE) -->
        <div v-if="showResolveUnlocatedModal" @click.self="showResolveUnlocatedModal = false" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-[#0B1F3A]/60 backdrop-blur-[2px]">
            <div class="bg-[#EDF4FB] rounded-t-[26px] sm:rounded-[26px] max-w-md w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
                <div class="bg-white px-5 py-4 border-b border-[#D4E4F4] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                            <Search class="w-4 h-4" />
                        </span>
                        <h3 class="text-sm font-bold text-[#0B1F3A] truncate">Sin localizar ({{ summary.unlocated_in_review }} u.)</h3>
                    </div>
                    <button @click="showResolveUnlocatedModal = false" type="button" class="w-8 h-8 rounded-full bg-[#F4F9FD] hover:bg-[#E2EEF9] text-[#0B1F3A] flex items-center justify-center cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <form @submit.prevent="submitResolveUnlocated" class="flex flex-col min-h-0 flex-1">
                    <div class="p-5 space-y-3.5 overflow-y-auto">
                        <div class="bg-white rounded-2xl border border-[#D4E4F4] p-4 space-y-3.5">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Cantidad *</label>
                                <input v-model.number="resolveUnlocatedForm.quantity" type="number" min="1" :max="summary.unlocated_in_review" required class="no-spinners w-full h-10 text-base font-extrabold text-[#0B1F3A] tabular-nums rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Resultado *</label>
                                <select v-model="resolveUnlocatedForm.resolution_type" class="w-full h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]">
                                    <option value="recuperacion">Localizado apto (Recuperar)</option>
                                    <option value="danado">Localizado dañado</option>
                                    <option value="baja">Confirmar baja</option>
                                </select>
                            </div>
                            <div v-if="resolveUnlocatedForm.resolution_type === 'recuperacion'">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Ubicación *</label>
                                <select v-model="resolveUnlocatedForm.recovery_location" class="w-full h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]">
                                    <option value="plant_empty">Vacíos en Planta</option>
                                    <option value="plant_full">Llenos en Planta</option>
                                    <option value="truck_full">Llenos en Camión</option>
                                    <option value="truck_empty">Vacíos en Camión</option>
                                </select>
                            </div>
                            <div v-if="resolveUnlocatedForm.resolution_type === 'danado'">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Daño *</label>
                                <select v-model="resolveUnlocatedForm.damage_type" class="w-full h-10 text-xs font-bold rounded-xl border-[#BFD6EC] bg-[#F4F9FD] text-[#0B1F3A]">
                                    <option value="rotura">Roto</option>
                                    <option value="fisura">Fisurado</option>
                                    <option value="contaminacion">Contaminado</option>
                                    <option value="deformacion">Deformado</option>
                                    <option value="otro">Otro</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#3A5470] mb-1">Notas</label>
                                <input v-model="resolveUnlocatedForm.notes" type="text" placeholder="Detalle opcional" class="w-full h-10 text-xs rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white" />
                            </div>
                        </div>

                        <div v-if="Object.keys(resolveUnlocatedForm.errors || {}).length > 0" role="alert" class="p-3 rounded-xl bg-white border-2 border-[#C91F47] text-xs font-bold text-[#C91F47] space-y-1">
                            <p v-for="(err, key) in resolveUnlocatedForm.errors" :key="key">{{ err }}</p>
                        </div>
                    </div>
                    <div class="bg-white px-5 py-3.5 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button type="button" @click="showResolveUnlocatedModal = false" class="h-11 rounded-full text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] border border-[#BFD6EC] hover:bg-[#E2EEF9] cursor-pointer transition">Cancelar</button>
                        <button type="submit" :disabled="resolveUnlocatedForm.processing" class="h-11 rounded-full bg-[#10B981] hover:bg-[#059669] text-white text-xs font-bold shadow-sm disabled:opacity-50 cursor-pointer transition">
                            {{ resolveUnlocatedForm.processing ? 'Guardando...' : 'Guardar' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- LIGHTBOX: EVIDENCIA FOTOGRÁFICA -->
        <div
            v-if="previewPhotoUrl"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0B1F3A]/80 backdrop-blur-[2px]"
            @click.self="previewPhotoUrl = null"
        >
            <div class="bg-white rounded-[24px] max-w-2xl w-full p-4 shadow-2xl border border-[#D4E4F4] space-y-3">
                <div class="flex items-center justify-between px-1">
                    <h3 class="text-sm font-bold text-[#0B1F3A]">Evidencia fotográfica</h3>
                    <button type="button" @click="previewPhotoUrl = null" class="w-8 h-8 rounded-full bg-[#F4F9FD] hover:bg-[#E2EEF9] text-[#0B1F3A] flex items-center justify-center cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <img :src="previewPhotoUrl" alt="Evidencia fotográfica" class="w-full max-h-[72vh] object-contain rounded-2xl bg-[#0B1F3A]" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.no-spinners::-webkit-outer-spin-button,
.no-spinners::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.no-spinners {
    -moz-appearance: textfield;
}
</style>
