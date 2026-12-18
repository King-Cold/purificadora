<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import {
    AlertTriangle,
    Camera,
    CheckCircle2,
    Factory,
    Minus,
    Plus,
    Search,
    Trash2,
    Truck,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    inventoryState: { type: Object, required: true },
    customersWithFixed: { type: Array, default: () => [] },
    canReportIncident: { type: Boolean, default: false },
});

const page = usePage();
const incidentFilter = ref('pendientes'); // 'pendientes' | 'resueltas' | 'todas'
const originFilter = ref('todos'); // 'todos' | 'planta' | 'reparto'
const searchQuery = ref('');

const handleIncidentsEscape = (e) => {
    if (e.key !== 'Escape') return;
    if (previewModalUrl.value) previewModalUrl.value = null;
    else if (showIncidentModal.value) showIncidentModal.value = false;
};

onMounted(() => window.addEventListener('keydown', handleIncidentsEscape));
onUnmounted(() => window.removeEventListener('keydown', handleIncidentsEscape));

useAutoRefreshOnFocus(['inventoryState', 'customersWithFixed'], {
    shouldSkip: () => showIncidentModal.value || Boolean(previewModalUrl.value) || incidentForm.processing,
});

const isRepartoStage = (stage) => ['en_camion', 'carga', 'carga_camion', 'ruta'].includes(stage);

const allIncidents = computed(() => props.inventoryState?.incidents || []);
const pendingIncidents = computed(() =>
    allIncidents.value.filter((i) => i.status === 'pendiente_resolucion')
);
const resolvedIncidents = computed(() =>
    allIncidents.value.filter((i) => i.status !== 'pendiente_resolucion')
);

const filteredIncidents = computed(() => {
    let list = allIncidents.value;
    if (incidentFilter.value === 'pendientes') list = pendingIncidents.value;
    else if (incidentFilter.value === 'resueltas') list = resolvedIncidents.value;

    if (originFilter.value === 'planta') {
        list = list.filter((i) => !isRepartoStage(i.stage));
    } else if (originFilter.value === 'reparto') {
        list = list.filter((i) => isRepartoStage(i.stage));
    }

    const q = searchQuery.value.trim().toLowerCase();
    if (q) {
        list = list.filter((i) => {
            const haystack = [
                translateDamageType(i.damage_type),
                translateStage(i.stage),
                i.notes || '',
                i.customer?.nickname || '',
                i.customer?.name || '',
                i.order?.folio || '',
                i.reported_by_user?.name || '',
                i.bottle_type || '',
            ]
                .join(' ')
                .toLowerCase();
            return haystack.includes(q);
        });
    }

    return list;
});

const totalUnlocated = computed(() => Number(props.inventoryState?.balances?.exchange_unlocated || 0));

// =========================================================================
// REPORTE UNIFICADO DE INCIDENCIA
// =========================================================================
const showIncidentModal = ref(false);
const incidentPlace = ref('plant_empty');
const photoPreviewUrl = ref(null);
const previewModalUrl = ref(null);

const incidentForm = useForm({
    bottle_type: 'cambio',
    customer_id: '',
    order_item_id: '',
    quantity: 1,
    stage: 'almacen_vacio',
    bottle_condition: 'empty',
    location_status: 'separado',
    damage_type: 'rotura',
    notes: '',
    photo: null,
});

const damageTypeOptions = [
    { value: 'rotura', label: 'Roto' },
    { value: 'fisura', label: 'Fisura' },
    { value: 'contaminacion', label: 'Contaminado' },
    { value: 'deformacion', label: 'Deformado' },
    { value: 'otro', label: 'Otro' },
];

const quickNotePresets = computed(() => {
    if (incidentForm.location_status === 'sin_localizar') {
        return ['Faltante en conteo', 'No aparece en almacén', 'Faltante al descargar'];
    }
    return ['Golpe al descargar', 'Fisura en la base', 'Cuello fracturado', 'Mal olor / sucio'];
});

const exchangePlaceOptions = computed(() => {
    const b = props.inventoryState?.balances || {};
    return [
        { value: 'plant_empty', label: 'Vacíos Planta', stock: Number(b.exchange_empty_available || 0) },
        { value: 'plant_full', label: 'Llenos Planta', stock: Number(b.exchange_full_available || 0) },
        { value: 'truck_full', label: 'Llenos Camión', stock: Number(b.truck_full_available || 0) },
        { value: 'truck_empty', label: 'Vacíos Camión', stock: Number(b.truck_empty_collected || 0) },
    ];
});

const selectedPlaceStock = computed(() => {
    if (incidentForm.bottle_type !== 'cambio') return null;
    const found = exchangePlaceOptions.value.find((o) => o.value === incidentPlace.value);
    return found ? found.stock : 0;
});

const maxQuantityAllowed = computed(() => {
    if (incidentForm.bottle_type === 'cambio') {
        return Math.max(1, Number(selectedPlaceStock.value || 0));
    }
    return 99;
});

const isSelectedPlaceEmpty = computed(() =>
    incidentForm.bottle_type === 'cambio' && Number(selectedPlaceStock.value || 0) <= 0
);

const clearPhoto = () => {
    incidentForm.photo = null;
    if (photoPreviewUrl.value) {
        URL.revokeObjectURL(photoPreviewUrl.value);
        photoPreviewUrl.value = null;
    }
};

const onPhotoChange = (event) => {
    const file = event.target?.files?.[0] || null;
    clearPhoto();
    if (file) {
        incidentForm.photo = file;
        photoPreviewUrl.value = URL.createObjectURL(file);
    }
};

const openIncidentModal = () => {
    incidentForm.clearErrors();
    incidentForm.bottle_type = 'cambio';
    incidentForm.customer_id = '';
    incidentForm.order_item_id = '';
    const firstWithStock = exchangePlaceOptions.value.find((o) => o.stock > 0);
    incidentPlace.value = firstWithStock ? firstWithStock.value : 'plant_empty';
    syncExchangePlace();
    incidentForm.location_status = 'separado';
    incidentForm.quantity = 1;
    incidentForm.damage_type = 'rotura';
    incidentForm.notes = '';
    clearPhoto();
    showIncidentModal.value = true;
};

const syncExchangePlace = () => {
    if (incidentForm.bottle_type !== 'cambio') return;
    if (incidentPlace.value === 'plant_empty') {
        incidentForm.stage = 'almacen_vacio';
        incidentForm.bottle_condition = 'empty';
    } else if (incidentPlace.value === 'plant_full') {
        incidentForm.stage = 'almacen';
        incidentForm.bottle_condition = 'full';
    } else if (incidentPlace.value === 'truck_full') {
        incidentForm.stage = 'en_camion';
        incidentForm.bottle_condition = 'full';
    } else {
        incidentForm.stage = 'en_camion';
        incidentForm.bottle_condition = 'empty';
    }
    if (incidentForm.quantity > maxQuantityAllowed.value) {
        incidentForm.quantity = maxQuantityAllowed.value;
    }
};

watch(incidentPlace, syncExchangePlace);
watch(
    () => incidentForm.bottle_type,
    (type) => {
        if (type === 'cambio') {
            incidentForm.customer_id = '';
            incidentForm.order_item_id = '';
            syncExchangePlace();
        } else {
            incidentForm.location_status = 'separado';
            incidentForm.stage = 'recepcion';
        }
    }
);

const adjustQty = (delta) => {
    const next = (Number(incidentForm.quantity) || 1) + delta;
    incidentForm.quantity = Math.min(maxQuantityAllowed.value, Math.max(1, next));
};

const submitIncident = () => {
    if (incidentForm.processing || isSelectedPlaceEmpty.value) return;
    syncExchangePlace();
    incidentForm.post(route('planta.inventory.incidents.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showIncidentModal.value = false;
            incidentFilter.value = 'pendientes';
            clearPhoto();
            incidentForm.reset();
        },
    });
};

const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('es-MX', {
        day: '2-digit',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    });
};

const translateDamageType = (type) => {
    const map = {
        rotura: 'Roto / quebrado',
        fisura: 'Fisura o fuga',
        contaminacion: 'Contaminado',
        deformacion: 'Deformado',
        falta_no_localizado: 'Sin localizar',
        otro: 'Otro',
    };
    return map[type] || type;
};

const translateStage = (stage) => {
    const map = {
        recepcion: 'Planta · Vacíos',
        almacen_vacio: 'Planta · Vacíos',
        lavado: 'Planta · Lavado',
        llenado: 'Planta · Llenado',
        almacen: 'Planta · Llenos',
        almacen_planta: 'Planta · Llenos',
        preparado: 'Planta · Listos',
        carga: 'Carga a camión',
        carga_camion: 'Carga a camión',
        en_camion: 'En camión',
        ruta: 'En ruta',
    };
    return map[stage] || stage;
};

const getIncidentTileClass = (inc) => {
    if (inc.status !== 'pendiente_resolucion') return 'bg-[#10B981] text-white';
    if (inc.location_status === 'sin_localizar' || inc.damage_type === 'falta_no_localizado') {
        return 'bg-[#D97706] text-white';
    }
    return 'bg-[#C91F47] text-white';
};
</script>

<template>
    <Head title="Incidencias - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="planta-page bg-[#EBF3FA] min-h-full pb-28 md:pb-12">
            <!-- Encabezado sólido marino profundo -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0C2D48] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(12,45,72,0.45)]">
                <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.05em] text-[#7CC4F8]">
                            Planta y Reparto · Control de envases
                        </p>
                        <h1 class="planta-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                            Incidencias
                        </h1>
                    </div>

                    <button
                        v-if="canReportIncident"
                        type="button"
                        @click="openIncidentModal"
                        class="planta-display inline-flex items-center gap-1.5 px-4 h-10 rounded-full bg-[#C91F47] hover:bg-[#A61739] text-white font-bold text-xs shadow-sm transition cursor-pointer shrink-0"
                    >
                        <Plus class="w-4 h-4" />
                        <span class="sm:hidden">Reportar</span>
                        <span class="hidden sm:inline">Reportar incidencia</span>
                    </button>
                </div>
            </header>

            <div class="max-w-5xl mx-auto px-3.5 sm:px-6 lg:px-8 pt-5 space-y-4">

                <!-- Errores globales -->
                <div
                    v-if="Object.keys(page.props.errors || {}).length > 0"
                    class="p-3.5 rounded-[20px] bg-white border border-[#F0BAC7] text-[#C91F47] flex items-center gap-3 shadow-sm"
                    role="alert"
                >
                    <div class="h-9 w-9 rounded-xl bg-[#C91F47] text-white flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-4 h-4" />
                    </div>
                    <div class="text-xs sm:text-sm font-semibold">
                        <p v-for="(err, key) in page.props.errors" :key="key">{{ err }}</p>
                    </div>
                </div>

                <!-- 1. RESUMEN SÓLIDO MARINO (SIN SATURAR) -->
                <section class="bg-[#0C2D48] text-white rounded-[22px] p-4 grid grid-cols-3 divide-x divide-white/15 text-center shadow-sm">
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Pendientes</span>
                        <span
                            class="planta-display text-2xl sm:text-3xl font-bold tabular-nums mt-0.5 block leading-none"
                            :class="pendingIncidents.length > 0 ? 'text-[#FBBF24]' : 'text-[#34D399]'"
                        >
                            {{ pendingIncidents.length }}
                        </span>
                    </div>
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Sin localizar</span>
                        <span
                            class="planta-display text-2xl sm:text-3xl font-bold tabular-nums mt-0.5 block leading-none"
                            :class="totalUnlocated > 0 ? 'text-[#FB7185]' : 'text-white'"
                        >
                            {{ totalUnlocated }}
                        </span>
                    </div>
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Resueltas</span>
                        <span class="planta-display text-2xl sm:text-3xl font-bold text-[#34D399] tabular-nums mt-0.5 block leading-none">
                            {{ resolvedIncidents.length }}
                        </span>
                    </div>
                </section>

                <!-- 2. PESTAÑAS DE ESTADO + FILTRO POR ORIGEN Y BUSCADOR -->
                <div class="space-y-2.5">
                    <div class="bg-white rounded-full border border-[#D4E4F4] shadow-sm p-1 grid grid-cols-3 gap-1">
                        <button
                            type="button"
                            @click="incidentFilter = 'pendientes'"
                            class="planta-display py-2 px-2.5 rounded-full text-xs font-bold transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                            :class="incidentFilter === 'pendientes' ? 'bg-[#0C2D48] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                        >
                            <span>Pendientes</span>
                            <span
                                class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                                :class="incidentFilter === 'pendientes' ? 'bg-white/20 text-white' : 'bg-[#FFFBEB] text-[#B45309]'"
                            >
                                {{ pendingIncidents.length }}
                            </span>
                        </button>
                        <button
                            type="button"
                            @click="incidentFilter = 'resueltas'"
                            class="planta-display py-2 px-2.5 rounded-full text-xs font-bold transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                            :class="incidentFilter === 'resueltas' ? 'bg-[#10B981] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                        >
                            <span>Resueltas</span>
                            <span
                                class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                                :class="incidentFilter === 'resueltas' ? 'bg-white/20 text-white' : 'bg-[#ECFDF5] text-[#059669]'"
                            >
                                {{ resolvedIncidents.length }}
                            </span>
                        </button>
                        <button
                            type="button"
                            @click="incidentFilter = 'todas'"
                            class="planta-display py-2 px-2.5 rounded-full text-xs font-bold transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                            :class="incidentFilter === 'todas' ? 'bg-[#0891B2] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                        >
                            <span>Todas</span>
                        </button>
                    </div>

                    <!-- Buscador + filtro rápido de origen (solo si hay registros) -->
                    <div v-if="allIncidents.length > 0" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <div class="relative flex-1">
                            <Search class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Buscar cliente, folio o problema..."
                                class="w-full h-10 pl-10 pr-9 rounded-full bg-white border border-[#D4E4F4] text-xs font-medium text-[#0C2D48] placeholder:text-[#94A3B8] focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/15 shadow-sm"
                            />
                            <button
                                v-if="searchQuery"
                                type="button"
                                @click="searchQuery = ''"
                                aria-label="Limpiar búsqueda"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 h-6 w-6 rounded-full bg-[#EBF3FA] text-[#475569] flex items-center justify-center cursor-pointer"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="originFilter = 'todos'"
                                class="h-9 px-3.5 rounded-full text-xs font-bold border transition cursor-pointer"
                                :class="originFilter === 'todos' ? 'bg-[#0C2D48] text-white border-[#0C2D48]' : 'bg-white text-[#475569] border-[#D4E4F4] hover:border-[#0C2D48]/40'"
                            >
                                Todos
                            </button>
                            <button
                                type="button"
                                @click="originFilter = 'planta'"
                                class="h-9 px-3.5 rounded-full text-xs font-bold border transition cursor-pointer inline-flex items-center gap-1.5"
                                :class="originFilter === 'planta' ? 'bg-[#0891B2] text-white border-[#0891B2]' : 'bg-white text-[#0891B2] border-[#D4E4F4] hover:border-[#0891B2]/50'"
                            >
                                <Factory class="w-3.5 h-3.5" />
                                <span>Planta</span>
                            </button>
                            <button
                                type="button"
                                @click="originFilter = 'reparto'"
                                class="h-9 px-3.5 rounded-full text-xs font-bold border transition cursor-pointer inline-flex items-center gap-1.5"
                                :class="originFilter === 'reparto' ? 'bg-[#2B95E0] text-white border-[#2B95E0]' : 'bg-white text-[#2B95E0] border-[#D4E4F4] hover:border-[#2B95E0]/50'"
                            >
                                <Truck class="w-3.5 h-3.5" />
                                <span>Reparto</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Alerta sutil de envases sin localizar -->
                <div
                    v-if="totalUnlocated > 0 && incidentFilter !== 'resueltas'"
                    class="px-4 py-3 rounded-[20px] bg-[#FFFBEB] border border-[#F59E0B] flex items-center gap-2.5 text-xs text-[#92400E] font-semibold shadow-sm"
                >
                    <AlertTriangle class="w-4 h-4 text-[#D97706] shrink-0" />
                    <span>Hay {{ totalUnlocated }} {{ totalUnlocated === 1 ? 'botellón de cambio sin localizar pendiente' : 'botellones de cambio sin localizar pendientes' }} de revisión por Administración.</span>
                </div>

                <!-- 3. LISTA DE INCIDENCIAS -->
                <div
                    v-if="filteredIncidents.length === 0"
                    class="bg-white rounded-[22px] border border-[#D4E4F4] p-10 text-center space-y-2 shadow-sm"
                >
                    <div class="w-12 h-12 rounded-2xl bg-[#ECFDF5] text-[#10B981] mx-auto flex items-center justify-center">
                        <CheckCircle2 class="w-6 h-6" />
                    </div>
                    <p class="planta-display text-sm font-bold text-[#0C2D48]">
                        {{ searchQuery || originFilter !== 'todos'
                            ? 'Sin resultados para este filtro'
                            : (incidentFilter === 'pendientes' ? 'Sin incidencias pendientes' : 'No hay incidencias registradas') }}
                    </p>
                    <p class="text-xs text-[#64748B]">
                        {{ searchQuery || originFilter !== 'todos'
                            ? 'Prueba limpiando la búsqueda o cambiando el origen.'
                            : 'Aquí aparecerán los reportes de Planta y los enviados por el Repartidor.' }}
                    </p>
                </div>

                <div v-else class="space-y-3">
                    <article
                        v-for="inc in filteredIncidents"
                        :key="inc.id"
                        class="bg-white rounded-[22px] border border-[#D4E4F4] p-4 sm:px-5 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] space-y-3"
                    >
                        <div class="flex items-start gap-3.5">
                            <!-- Bloque sólido de cantidad + severidad -->
                            <div
                                class="w-[50px] h-[50px] rounded-2xl flex flex-col items-center justify-center shrink-0 shadow-sm"
                                :class="getIncidentTileClass(inc)"
                            >
                                <span class="planta-display text-xl font-extrabold tabular-nums leading-none">
                                    {{ inc.quantity }}
                                </span>
                                <span class="text-[9px] font-bold uppercase tracking-wider text-white/85 mt-0.5 leading-none">
                                    {{ inc.quantity === 1 ? 'envase' : 'envases' }}
                                </span>
                            </div>

                            <!-- Contenido principal -->
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48] leading-tight">
                                        {{ translateDamageType(inc.damage_type) }}
                                    </h3>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 border"
                                        :class="inc.status === 'pendiente_resolucion'
                                            ? 'bg-[#FFFBEB] border-[#F59E0B]/50 text-[#B45309]'
                                            : 'bg-[#ECFDF5] border-[#A7F3D0] text-[#059669]'"
                                    >
                                        {{ inc.status === 'pendiente_resolucion' ? 'Pendiente Admin' : 'Resuelta' }}
                                    </span>
                                </div>

                                <!-- Origen + tipo + etapa -->
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold"
                                        :class="isRepartoStage(inc.stage)
                                            ? 'bg-[#EBF4FC] text-[#2B95E0]'
                                            : 'bg-[#E6F7FA] text-[#0891B2]'"
                                    >
                                        <Truck v-if="isRepartoStage(inc.stage)" class="w-3 h-3 shrink-0" />
                                        <Factory v-else class="w-3 h-3 shrink-0" />
                                        <span>{{ isRepartoStage(inc.stage) ? 'Reparto' : 'Planta' }}</span>
                                    </span>

                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F1F6FB] text-[#0C2D48]">
                                        {{ inc.bottle_type === 'fijo' ? 'Fijo' : 'Cambio' }}
                                    </span>

                                    <span class="text-[11px] font-medium text-[#64748B]">
                                        · {{ translateStage(inc.stage) }}
                                    </span>
                                </div>

                                <!-- Cliente / folio si es Fijo -->
                                <p v-if="inc.customer" class="text-xs font-semibold text-[#0C2D48] break-words">
                                    {{ inc.customer.nickname || inc.customer.name }}
                                    <span v-if="inc.order?.folio" class="font-mono text-[11px] text-[#2B95E0] ml-1">{{ inc.order.folio }}</span>
                                </p>

                                <!-- Nota + miniatura de evidencia -->
                                <div v-if="inc.notes || inc.photo_url" class="flex items-center justify-between gap-3 pt-0.5">
                                    <p v-if="inc.notes" class="text-xs text-[#475569] leading-relaxed break-words flex-1">
                                        {{ inc.notes }}
                                    </p>

                                    <button
                                        v-if="inc.photo_url"
                                        type="button"
                                        @click="previewModalUrl = inc.photo_url"
                                        class="relative group shrink-0 rounded-xl overflow-hidden border-2 border-[#D4E4F4] hover:border-[#0891B2] transition cursor-pointer"
                                        title="Ver evidencia fotográfica"
                                    >
                                        <img
                                            :src="inc.photo_url"
                                            alt="Evidencia"
                                            class="h-12 w-12 object-cover block"
                                        />
                                        <span class="absolute inset-0 bg-[#0C2D48]/30 opacity-0 group-hover:opacity-100 transition flex items-center justify-center text-white">
                                            <Camera class="w-4 h-4" />
                                        </span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Nota de resolución (solo si ya fue cerrada) -->
                        <div
                            v-if="inc.status !== 'pendiente_resolucion' && inc.resolution_notes"
                            class="px-3.5 py-2 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-xs text-[#047857] font-medium"
                        >
                            <strong>Resolución:</strong> {{ inc.resolution_notes }}
                            <span v-if="inc.resolved_by_user?.name" class="text-[#059669]/80"> · {{ inc.resolved_by_user.name }}</span>
                        </div>

                        <!-- Pie limpio con autor y fecha -->
                        <div class="pt-2 border-t border-[#EBF3FA] flex items-center justify-between text-[11px] text-[#64748B] tabular-nums">
                            <span>Reportó: <strong class="text-[#475569]">{{ inc.reported_by_user?.name || 'Operador' }}</strong></span>
                            <span>{{ formatDate(inc.created_at) }}</span>
                        </div>
                    </article>
                </div>
            </div>
        </div>

        <!-- MODAL COMPACTO: REPORTAR INCIDENCIA -->
        <div
            v-if="showIncidentModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-3.5 sm:p-4 bg-[#0C2D48]/55 backdrop-blur-[2px]"
            @click.self="showIncidentModal = false"
        >
            <div class="planta-page bg-[#EDF4FB] rounded-[26px] max-w-md w-full max-h-[90dvh] overflow-hidden shadow-2xl flex flex-col">
                <!-- Cabecera limpia en 1 línea -->
                <div class="bg-white px-4 sm:px-5 py-3.5 shadow-[0_1px_0_rgba(12,45,72,0.06)] flex items-center justify-between gap-3 shrink-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#C91F47] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <AlertTriangle class="w-4 h-4" />
                        </div>
                        <h3 class="planta-display text-base font-bold text-[#0C2D48] leading-tight truncate">
                            Reportar incidencia
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="showIncidentModal = false"
                        aria-label="Cerrar"
                        class="h-8 w-8 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer shrink-0 transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitIncident" class="flex-1 min-h-0 flex flex-col">
                    <div class="p-3.5 sm:p-4 space-y-3 overflow-y-auto flex-1">
                        <!-- Selector de tipo: Cambio vs Fijo -->
                        <div class="bg-white rounded-full border border-[#D4E4F4] p-1 grid grid-cols-2 gap-1">
                            <button
                                type="button"
                                @click="incidentForm.bottle_type = 'cambio'"
                                class="planta-display py-2 rounded-full text-xs font-bold transition cursor-pointer"
                                :class="incidentForm.bottle_type === 'cambio' ? 'bg-[#0891B2] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                            >
                                Botellón de Cambio
                            </button>
                            <button
                                type="button"
                                @click="incidentForm.bottle_type = 'fijo'"
                                class="planta-display py-2 rounded-full text-xs font-bold transition cursor-pointer"
                                :class="incidentForm.bottle_type === 'fijo' ? 'bg-[#0C2D48] text-white shadow-sm' : 'text-[#475569] hover:text-[#0C2D48]'"
                            >
                                Botellón Fijo
                            </button>
                        </div>

                        <!-- Tarjeta 1: Ubicación + Cantidad -->
                        <div class="p-3.5 rounded-2xl bg-white border border-[#D4E4F4] shadow-[0_2px_8px_rgba(12,45,72,0.04)] space-y-3">
                            <div v-if="incidentForm.bottle_type === 'fijo'">
                                <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Cliente propietario *</label>
                                <select
                                    v-model="incidentForm.customer_id"
                                    required
                                    class="w-full h-10 px-3 text-xs font-bold rounded-xl bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20"
                                >
                                    <option value="">Selecciona cliente...</option>
                                    <option v-for="cust in customersWithFixed" :key="cust.id" :value="cust.id">
                                        {{ cust.nickname || cust.name }}
                                    </option>
                                </select>
                                <p v-if="incidentForm.errors.customer_id" class="text-xs text-[#C91F47] mt-1">{{ incidentForm.errors.customer_id }}</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                                <div v-if="incidentForm.bottle_type === 'cambio'">
                                    <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Dónde ocurrió *</label>
                                    <select
                                        v-model="incidentPlace"
                                        class="w-full h-10 px-3 text-xs font-bold rounded-xl bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20"
                                    >
                                        <option v-for="opt in exchangePlaceOptions" :key="opt.value" :value="opt.value">
                                            {{ opt.label }} ({{ opt.stock }})
                                        </option>
                                    </select>
                                </div>
                                <div v-else>
                                    <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1">Etapa *</label>
                                    <select
                                        v-model="incidentForm.stage"
                                        class="w-full h-10 px-3 text-xs font-bold rounded-xl bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20"
                                    >
                                        <option value="recepcion">Planta · Vacíos</option>
                                        <option value="almacen">Planta · Llenos</option>
                                        <option value="en_camion">En Camión</option>
                                    </select>
                                </div>

                                <!-- Contador táctil limitado al stock real -->
                                <div>
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block text-[10px] font-bold uppercase text-[#64748B]">Cantidad *</label>
                                        <span
                                            v-if="incidentForm.bottle_type === 'cambio'"
                                            class="text-[10px] font-bold tabular-nums"
                                            :class="isSelectedPlaceEmpty ? 'text-[#C91F47]' : 'text-[#0891B2]'"
                                        >
                                            Disp: {{ selectedPlaceStock }}
                                        </span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 h-10 px-1.5 rounded-xl bg-[#F4F9FD] border border-[#BFD6EC]">
                                        <button
                                            type="button"
                                            @click="adjustQty(-1)"
                                            :disabled="incidentForm.quantity <= 1 || isSelectedPlaceEmpty"
                                            class="h-7 w-7 rounded-full bg-[#0C2D48] text-white flex items-center justify-center disabled:opacity-30 cursor-pointer"
                                        >
                                            <Minus class="w-3.5 h-3.5" />
                                        </button>
                                        <span class="planta-display text-base font-bold text-[#0C2D48] tabular-nums">
                                            {{ incidentForm.quantity }}
                                        </span>
                                        <button
                                            type="button"
                                            @click="adjustQty(1)"
                                            :disabled="incidentForm.quantity >= maxQuantityAllowed || isSelectedPlaceEmpty"
                                            class="h-7 w-7 rounded-full bg-[#C91F47] text-white flex items-center justify-center disabled:opacity-30 cursor-pointer"
                                        >
                                            <Plus class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <p v-if="isSelectedPlaceEmpty" class="text-[11px] font-semibold text-[#C91F47]">
                                No hay envases disponibles en esta ubicación. Elige otra.
                            </p>
                        </div>

                        <!-- Tarjeta 2: Tipo de problema + Estado + Descripción rápida -->
                        <div class="p-3.5 rounded-2xl bg-white border border-[#D4E4F4] shadow-[0_2px_8px_rgba(12,45,72,0.04)] space-y-3">
                            <!-- Estado (solo Cambio) -->
                            <div v-if="incidentForm.bottle_type === 'cambio'" class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    @click="incidentForm.location_status = 'separado'"
                                    class="py-2 px-3 rounded-xl border text-xs font-bold transition cursor-pointer"
                                    :class="incidentForm.location_status === 'separado'
                                        ? 'bg-[#FFF1F3] border-[#C91F47] text-[#C91F47]'
                                        : 'bg-[#F4F9FD] border-[#D4E4F4] text-[#64748B]'"
                                >
                                    Dañado separado
                                </button>
                                <button
                                    type="button"
                                    @click="incidentForm.location_status = 'sin_localizar'"
                                    class="py-2 px-3 rounded-xl border text-xs font-bold transition cursor-pointer"
                                    :class="incidentForm.location_status === 'sin_localizar'
                                        ? 'bg-[#FFFBEB] border-[#D97706] text-[#B45309]'
                                        : 'bg-[#F4F9FD] border-[#D4E4F4] text-[#64748B]'"
                                >
                                    Sin localizar
                                </button>
                            </div>

                            <!-- Chips rápidos de problema -->
                            <div>
                                <label class="block text-[10px] font-bold uppercase text-[#64748B] mb-1.5">Tipo de problema *</label>
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="opt in damageTypeOptions"
                                        :key="opt.value"
                                        type="button"
                                        @click="incidentForm.damage_type = opt.value"
                                        class="px-3 py-1.5 rounded-full text-xs font-bold border transition cursor-pointer"
                                        :class="incidentForm.damage_type === opt.value
                                            ? 'bg-[#0C2D48] text-white border-[#0C2D48]'
                                            : 'bg-[#F4F9FD] text-[#475569] border-[#D4E4F4] hover:border-[#0C2D48]/40'"
                                    >
                                        {{ opt.label }}
                                    </button>
                                </div>
                            </div>

                            <!-- Descripción + sugerencias en 1 toque -->
                            <div class="space-y-1.5">
                                <label class="block text-[10px] font-bold uppercase text-[#64748B]">Descripción *</label>
                                <div class="flex flex-wrap gap-1">
                                    <button
                                        v-for="preset in quickNotePresets"
                                        :key="preset"
                                        type="button"
                                        @click="incidentForm.notes = preset"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0C2D48] transition cursor-pointer"
                                    >
                                        + {{ preset }}
                                    </button>
                                </div>
                                <input
                                    v-model="incidentForm.notes"
                                    type="text"
                                    required
                                    placeholder="Ej: Se fracturó al descargar..."
                                    class="w-full h-10 px-3 text-xs font-medium rounded-xl bg-[#F4F9FD] border border-[#BFD6EC] text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-2 focus:ring-[#0891B2]/20 placeholder:text-[#94A3B8]"
                                />
                                <p v-if="incidentForm.errors.notes" class="text-xs text-[#C91F47]">{{ incidentForm.errors.notes }}</p>
                            </div>
                        </div>

                        <!-- Evidencia fotográfica con cámara móvil -->
                        <div v-if="incidentForm.location_status !== 'sin_localizar'" class="p-3.5 rounded-2xl bg-white border border-[#D4E4F4]">
                            <div v-if="!photoPreviewUrl">
                                <label class="flex items-center justify-center gap-2.5 py-3 px-4 rounded-xl border-2 border-dashed border-[#BFD6EC] bg-[#F4F9FD] hover:bg-[#EBF4FC] text-xs font-bold text-[#0C2D48] cursor-pointer transition">
                                    <Camera class="w-4 h-4 text-[#0891B2]" />
                                    <span>Tomar foto o adjuntar evidencia (opcional)</span>
                                    <input
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp"
                                        capture="environment"
                                        @change="onPhotoChange"
                                        class="hidden"
                                    />
                                </label>
                            </div>
                            <div v-else class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img :src="photoPreviewUrl" alt="Vista previa" class="h-14 w-14 object-cover rounded-xl border border-[#D4E4F4] shrink-0" />
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-[#0C2D48] truncate">Foto adjunta</p>
                                        <p class="text-[11px] text-[#64748B]">Lista para enviar</p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="clearPhoto"
                                    class="h-9 px-3 rounded-full bg-[#FFF1F3] text-[#C91F47] text-xs font-bold inline-flex items-center gap-1 cursor-pointer shrink-0"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                    <span>Quitar</span>
                                </button>
                            </div>
                            <p v-if="incidentForm.errors.photo" class="text-xs text-[#C91F47] mt-1.5">{{ incidentForm.errors.photo }}</p>
                        </div>

                        <div
                            v-if="incidentForm.errors.incident || incidentForm.errors.stage || incidentForm.errors.location_status || incidentForm.errors.quantity"
                            role="alert"
                            class="p-3 rounded-2xl bg-[#FFF1F3] border border-[#F0BAC7] text-xs font-semibold text-[#C91F47] space-y-1"
                        >
                            <p v-if="incidentForm.errors.incident">{{ incidentForm.errors.incident }}</p>
                            <p v-if="incidentForm.errors.stage">{{ incidentForm.errors.stage }}</p>
                            <p v-if="incidentForm.errors.location_status">{{ incidentForm.errors.location_status }}</p>
                            <p v-if="incidentForm.errors.quantity">{{ incidentForm.errors.quantity }}</p>
                        </div>
                    </div>

                    <!-- Pie fijo -->
                    <div class="bg-white px-4 py-3 border-t border-[#D4E4F4] grid grid-cols-2 gap-2.5 shrink-0">
                        <button
                            type="button"
                            @click="showIncidentModal = false"
                            class="h-11 px-4 rounded-full bg-[#F4F9FD] hover:bg-[#E2EFFB] text-[#0C2D48] border border-[#BFD6EC] text-xs sm:text-sm font-bold cursor-pointer transition"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="incidentForm.processing || isSelectedPlaceEmpty"
                            class="planta-display h-11 px-4 rounded-full bg-[#C91F47] hover:bg-[#A61739] text-white text-xs sm:text-sm font-bold disabled:opacity-50 cursor-pointer shadow-sm transition"
                        >
                            {{ incidentForm.processing ? 'Guardando...' : 'Registrar' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- LIGHTBOX: EVIDENCIA FOTOGRÁFICA -->
        <div
            v-if="previewModalUrl"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0C2D48]/80 backdrop-blur-[3px]"
            @click.self="previewModalUrl = null"
        >
            <div class="bg-white rounded-[24px] max-w-2xl w-full p-4 shadow-2xl space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="planta-display text-sm font-bold text-[#0C2D48]">Evidencia fotográfica</h3>
                    <button
                        type="button"
                        @click="previewModalUrl = null"
                        aria-label="Cerrar"
                        class="h-8 w-8 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer transition"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <img :src="previewModalUrl" alt="Evidencia fotográfica" class="w-full max-h-[72vh] object-contain rounded-2xl bg-[#EBF3FA]" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.planta-page {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.planta-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
</style>
