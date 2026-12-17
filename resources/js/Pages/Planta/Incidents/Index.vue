<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import {
    AlertTriangle,
    Camera,
    CheckCircle2,
    Plus,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    inventoryState: { type: Object, required: true },
    customersWithFixed: { type: Array, default: () => [] },
    canReportIncident: { type: Boolean, default: false },
});

const page = usePage();
const incidentFilter = ref('pendientes'); // 'pendientes' | 'resueltas' | 'todas'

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

const allIncidents = computed(() => props.inventoryState?.incidents || []);
const pendingIncidents = computed(() =>
    allIncidents.value.filter((i) => i.status === 'pendiente_resolucion')
);
const resolvedIncidents = computed(() =>
    allIncidents.value.filter((i) => i.status !== 'pendiente_resolucion')
);
const filteredIncidents = computed(() => {
    if (incidentFilter.value === 'pendientes') return pendingIncidents.value;
    if (incidentFilter.value === 'resueltas') return resolvedIncidents.value;
    return allIncidents.value;
});

const totalUnlocated = computed(() => Number(props.inventoryState?.balances?.exchange_unlocated || 0));
const totalOpenIssues = computed(() => pendingIncidents.value.length + (totalUnlocated.value > 0 ? 1 : 0));

// Reporte unificado de incidencia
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
    const b = props.inventoryState?.balances || {};
    incidentPlace.value = Number(b.exchange_empty_available || 0) > 0 ? 'plant_empty' : 'plant_full';
    incidentForm.stage = 'almacen_vacio';
    incidentForm.bottle_condition = 'empty';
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
};

watch(incidentPlace, syncExchangePlace);
watch(() => incidentForm.bottle_type, (type) => {
    if (type === 'cambio') {
        incidentForm.customer_id = '';
        incidentForm.order_item_id = '';
        syncExchangePlace();
    } else {
        incidentForm.location_status = 'separado';
        incidentForm.stage = 'recepcion';
    }
});

const submitIncident = () => {
    if (incidentForm.processing) return;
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
        otro: 'Otro',
    };
    return map[type] || type;
};

const translateStage = (stage) => {
    const map = {
        recepcion: 'Planta (Vacíos)',
        almacen_vacio: 'Planta (Vacíos)',
        lavado: 'Planta',
        llenado: 'Planta',
        almacen: 'Planta (Llenos)',
        almacen_planta: 'Planta (Llenos)',
        preparado: 'Planta (Listos)',
        carga: 'Carga a camión',
        carga_camion: 'Carga a camión',
        en_camion: 'En camión',
        ruta: 'En ruta',
    };
    return map[stage] || stage;
};
</script>

<template>
    <Head title="Incidencias - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="planta-page bg-[#EBF3FA] min-h-full pb-28 md:pb-12">
            <!-- Encabezado sólido marino profundo -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0C2D48] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(12,45,72,0.45)]">
                <div class="relative z-10 mx-auto w-full max-w-[98%] 2xl:max-w-[1600px] px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 flex items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.05em] text-[#7CC4F8]">
                            Planta · Control y Almacén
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

            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1600px] px-3.5 sm:px-6 lg:px-8 pt-5 space-y-4">

                <!-- Errores globales -->
                <div
                    v-if="Object.keys(page.props.errors || {}).length > 0"
                    class="p-4 rounded-2xl bg-[#FCECEF] border border-[#C91F47]/25 text-[#9F1239] flex items-center gap-3"
                    role="alert"
                >
                    <AlertTriangle class="w-5 h-5 text-[#C91F47] shrink-0" />
                    <div class="text-xs sm:text-sm font-semibold">
                        <p v-for="(err, key) in page.props.errors" :key="key">{{ err }}</p>
                    </div>
                </div>

                <!-- MÓVIL: TIRA COMPACTA DE 3 CIFRAS -->
                <section class="sm:hidden bg-white rounded-2xl border border-[#D4E4F4] p-3 grid grid-cols-3 divide-x divide-[#F4F9FD] text-center shadow-sm">
                    <div class="px-1">
                        <span class="text-[11px] font-semibold text-[#64748B] block">Pendientes</span>
                        <span class="text-xl font-black tabular-nums" :class="totalOpenIssues > 0 ? 'text-[#D99A27]' : 'text-[#26845B]'">{{ totalOpenIssues }}</span>
                    </div>
                    <div class="px-1">
                        <span class="text-[11px] font-semibold text-[#64748B] block">Sin localizar</span>
                        <span class="text-xl font-black text-[#0C2D48] tabular-nums">{{ totalUnlocated }}</span>
                    </div>
                    <div class="px-1">
                        <span class="text-[11px] font-semibold text-[#64748B] block">Resueltas</span>
                        <span class="text-xl font-black text-[#26845B] tabular-nums">{{ resolvedIncidents.length }}</span>
                    </div>
                </section>

                <!-- 3 KPIS COMPACTOS EN ESCRITORIO CON ENCABEZADOS PÁLIDOS -->
                <section class="hidden sm:grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-2xl border border-[#F5D9BA] bg-white overflow-hidden">
                        <div class="bg-gradient-to-r from-[#FFF0DF] via-[#FFF6EB] to-[#FFFAF4] px-5 py-2.5 border-b border-[#F6DEC3] flex items-center justify-between">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#8A460D]">Pendientes Admin</p>
                            <AlertTriangle v-if="totalOpenIssues > 0" class="w-4 h-4 text-[#C25E0A]" />
                            <CheckCircle2 v-else class="w-4 h-4 text-[#26845B]" />
                        </div>
                        <div class="p-5 flex items-baseline justify-between gap-2">
                            <p class="text-2xl sm:text-3xl font-bold tabular-nums" :class="totalOpenIssues > 0 ? 'text-[#C25E0A]' : 'text-[#26845B]'">
                                {{ totalOpenIssues }}
                            </p>
                            <span class="text-xs text-[#64748B]">Por autorizar</span>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#F5CEDD] bg-white overflow-hidden">
                        <div class="bg-gradient-to-r from-[#FDE9F1] via-[#FEF1F6] to-[#FFF8FB] px-5 py-2.5 border-b border-[#F6D3E1] flex items-center justify-between">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#8F1D47]">Sin localizar</p>
                            <span class="px-2 py-0.5 rounded-md bg-white/85 border border-[#F3C5D7] text-[10px] font-bold text-[#C8235D]">En revisión</span>
                        </div>
                        <div class="p-5 flex items-baseline justify-between gap-2">
                            <p class="text-2xl sm:text-3xl font-bold text-[#0C2D48] tabular-nums">{{ totalUnlocated }}</p>
                            <span class="text-xs text-[#64748B]">Unidades</span>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-[#C3E5D3] bg-white overflow-hidden">
                        <div class="bg-gradient-to-r from-[#E6F5ED] via-[#EFF9F4] to-[#F7FCFA] px-5 py-2.5 border-b border-[#CBE8D9] flex items-center justify-between">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#1B5E42]">Resueltas</p>
                            <CheckCircle2 class="w-4 h-4 text-[#26845B]" />
                        </div>
                        <div class="p-5 flex items-baseline justify-between gap-2">
                            <p class="text-2xl sm:text-3xl font-bold text-[#26845B] tabular-nums">{{ resolvedIncidents.length }}</p>
                            <span class="text-xs text-[#64748B]">Cerradas</span>
                        </div>
                    </div>
                </section>

                <!-- LISTA DE INCIDENCIAS -->
                <section class="rounded-2xl border border-[#D4E4F4] bg-white overflow-hidden">
                    <div class="bg-[#F4F9FD] px-5 sm:px-6 py-3.5 border-b border-[#ECEAF3] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <h2 class="text-sm font-bold text-[#0C2D48]">Bitácora de incidencias</h2>

                        <div class="flex items-center gap-1 bg-white p-1 rounded-xl border border-[#E7E4ED] self-start sm:self-auto">
                            <button
                                type="button"
                                @click="incidentFilter = 'pendientes'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                                :class="incidentFilter === 'pendientes' ? 'bg-[#0C2D48] text-white' : 'text-[#64748B] hover:text-[#0C2D48]'"
                            >
                                Pendientes ({{ pendingIncidents.length }})
                            </button>
                            <button
                                type="button"
                                @click="incidentFilter = 'resueltas'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                                :class="incidentFilter === 'resueltas' ? 'bg-[#0C2D48] text-white' : 'text-[#64748B] hover:text-[#0C2D48]'"
                            >
                                Resueltas ({{ resolvedIncidents.length }})
                            </button>
                            <button
                                type="button"
                                @click="incidentFilter = 'todas'"
                                class="px-3 py-1 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                                :class="incidentFilter === 'todas' ? 'bg-[#0C2D48] text-white' : 'text-[#64748B] hover:text-[#0C2D48]'"
                            >
                                Todas
                            </button>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6 space-y-4">

                    <div
                        v-if="totalUnlocated > 0 && incidentFilter !== 'resueltas'"
                        class="p-3.5 rounded-xl bg-[#FEF3C7]/60 border border-[#D99A27]/30 flex items-center gap-2 text-xs text-[#92400E] font-semibold"
                    >
                        <AlertTriangle class="w-4 h-4 shrink-0" />
                        <span>Hay {{ totalUnlocated }} botellón(es) de cambio sin localizar pendientes de resolución por Administración.</span>
                    </div>

                    <div v-if="filteredIncidents.length === 0" class="py-10 text-center space-y-1.5">
                        <CheckCircle2 class="w-7 h-7 text-[#26845B] mx-auto" />
                        <p class="text-sm font-bold text-[#0C2D48]">
                            {{ incidentFilter === 'pendientes' ? 'Sin incidencias pendientes' : 'No hay incidencias en esta vista' }}
                        </p>
                        <p class="text-xs text-[#64748B]">Usa "Reportar incidencia" si detectas algún botellón dañado o faltante.</p>
                    </div>

                    <div v-else class="divide-y divide-[#F4F9FD]">
                        <article
                            v-for="inc in filteredIncidents"
                            :key="inc.id"
                            class="py-4 flex flex-col sm:flex-row sm:items-start justify-between gap-3"
                        >
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span
                                        class="px-2 py-0.5 rounded-md text-[11px] font-bold uppercase"
                                        :class="inc.bottle_type === 'fijo' ? 'bg-[#EBF4FC] text-[#0C2D48]' : 'bg-[#E5F4FD] text-[#2B95E0]'"
                                    >
                                        {{ inc.bottle_type === 'fijo' ? 'Fijo' : 'Cambio' }}
                                    </span>
                                    <span class="text-xs sm:text-sm font-bold text-[#0C2D48] tabular-nums">
                                        {{ inc.quantity }} u. · {{ translateDamageType(inc.damage_type) }}
                                    </span>
                                    <span class="text-xs text-[#64748B]">· {{ translateStage(inc.stage) }}</span>
                                </div>

                                <p v-if="inc.customer" class="text-xs font-semibold text-[#0C2D48]">
                                    Cliente: {{ inc.customer.nickname || inc.customer.name }}
                                    <span v-if="inc.order?.folio" class="font-mono text-[#2B95E0] ml-1">{{ inc.order.folio }}</span>
                                </p>

                                <p v-if="inc.notes" class="text-xs text-[#0C2D48] leading-relaxed">{{ inc.notes }}</p>

                                <div v-if="inc.photo_url" class="pt-1">
                                    <button
                                        type="button"
                                        @click="previewModalUrl = inc.photo_url"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#E5F4FD] hover:bg-[#D1EBFC] text-[#2B95E0] text-[11px] font-bold cursor-pointer transition"
                                    >
                                        <Camera class="w-3.5 h-3.5" />
                                        <span>Ver evidencia fotográfica</span>
                                    </button>
                                </div>

                                <p v-if="inc.status !== 'pendiente_resolucion' && inc.resolution_notes" class="text-xs text-[#26845B] font-medium">
                                    Resolución: {{ inc.resolution_notes }}
                                    <span v-if="inc.resolved_by_user?.name" class="text-[#64748B]">({{ inc.resolved_by_user.name }})</span>
                                </p>
                            </div>

                            <div class="flex sm:flex-col items-center sm:items-end justify-between gap-1.5 shrink-0">
                                <span
                                    class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold"
                                    :class="inc.status === 'pendiente_resolucion'
                                        ? 'bg-[#FEF3C7] text-[#B45309]'
                                        : 'bg-[#E6F7EE] text-[#26845B]'"
                                >
                                    {{ inc.status === 'pendiente_resolucion' ? 'Pendiente Admin' : 'Resuelta' }}
                                </span>
                                <span class="text-[11px] text-[#64748B] tabular-nums">
                                    {{ inc.reported_by_user?.name || 'Operador' }} · {{ formatDate(inc.created_at) }}
                                </span>
                            </div>
                        </article>
                    </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- MODAL: REPORTAR INCIDENCIA -->
        <div v-if="showIncidentModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0C2D48]/45 backdrop-blur-[2px]" @click.self="showIncidentModal = false">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-[#D4E4F4] space-y-4">
                <div class="flex items-center justify-between border-b border-[#F4F9FD] pb-3">
                    <div>
                        <h3 class="text-base font-bold text-[#0C2D48]">Reportar incidencia</h3>
                        <p class="text-xs text-[#64748B]">Separa botellones dañados o sin localizar</p>
                    </div>
                    <button type="button" @click="showIncidentModal = false" class="text-[#64748B] hover:text-[#0C2D48] cursor-pointer"><X class="w-4 h-4" /></button>
                </div>

                <form @submit.prevent="submitIncident" class="space-y-3.5">
                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            type="button"
                            @click="incidentForm.bottle_type = 'cambio'"
                            class="p-2.5 rounded-xl border text-xs font-bold transition cursor-pointer"
                            :class="incidentForm.bottle_type === 'cambio' ? 'bg-[#E5F4FD] border-[#2B95E0] text-[#0C2D48]' : 'border-[#D4E4F4] text-[#64748B]'"
                        >
                            Botellón de Cambio
                        </button>
                        <button
                            type="button"
                            @click="incidentForm.bottle_type = 'fijo'"
                            class="p-2.5 rounded-xl border text-xs font-bold transition cursor-pointer"
                            :class="incidentForm.bottle_type === 'fijo' ? 'bg-[#EBF4FC] border-[#0C2D48] text-[#0C2D48]' : 'border-[#D4E4F4] text-[#64748B]'"
                        >
                            Botellón Fijo
                        </button>
                    </div>

                    <div v-if="incidentForm.bottle_type === 'fijo'">
                        <label class="block text-xs font-bold uppercase text-[#64748B] mb-1">Cliente propietario *</label>
                        <select v-model="incidentForm.customer_id" required class="w-full h-10 text-xs font-semibold rounded-xl border-[#D4E4F4] text-[#0C2D48]">
                            <option value="">Selecciona cliente...</option>
                            <option v-for="cust in customersWithFixed" :key="cust.id" :value="cust.id">
                                {{ cust.nickname || cust.name }}
                            </option>
                        </select>
                        <p v-if="incidentForm.errors.customer_id" class="text-xs text-[#C91F47] mt-1">{{ incidentForm.errors.customer_id }}</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div v-if="incidentForm.bottle_type === 'cambio'">
                            <label class="block text-xs font-bold uppercase text-[#64748B] mb-1">Dónde ocurrió *</label>
                            <select v-model="incidentPlace" class="w-full h-10 text-xs font-semibold rounded-xl border-[#D4E4F4] text-[#0C2D48]">
                                <option value="plant_empty">Vacíos en Planta</option>
                                <option value="plant_full">Llenos en Planta</option>
                                <option value="truck_full">Llenos en Camión</option>
                                <option value="truck_empty">Vacíos en Camión</option>
                            </select>
                        </div>
                        <div v-else>
                            <label class="block text-xs font-bold uppercase text-[#64748B] mb-1">Etapa *</label>
                            <select v-model="incidentForm.stage" class="w-full h-10 text-xs font-semibold rounded-xl border-[#D4E4F4] text-[#0C2D48]">
                                <option value="recepcion">Planta (Vacíos)</option>
                                <option value="almacen">Planta (Llenos)</option>
                                <option value="en_camion">En Camión</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase text-[#64748B] mb-1">Cantidad *</label>
                            <input v-model.number="incidentForm.quantity" type="number" min="1" required class="w-full h-10 text-sm font-bold text-[#0C2D48] rounded-xl border-[#D4E4F4]" />
                            <p v-if="incidentForm.errors.quantity" class="text-xs text-[#C91F47] mt-1">{{ incidentForm.errors.quantity }}</p>
                        </div>
                    </div>

                    <div class="grid gap-3" :class="incidentForm.bottle_type === 'cambio' ? 'grid-cols-2' : 'grid-cols-1'">
                        <div>
                            <label class="block text-xs font-bold uppercase text-[#64748B] mb-1">Tipo de problema *</label>
                            <select v-model="incidentForm.damage_type" class="w-full h-10 text-xs font-semibold rounded-xl border-[#D4E4F4] text-[#0C2D48]">
                                <option value="rotura">Roto / quebrado</option>
                                <option value="fisura">Fisura o fuga</option>
                                <option value="contaminacion">Contaminado</option>
                                <option value="deformacion">Deformado</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>

                        <div v-if="incidentForm.bottle_type === 'cambio'">
                            <label class="block text-xs font-bold uppercase text-[#64748B] mb-1">Estado *</label>
                            <select v-model="incidentForm.location_status" class="w-full h-10 text-xs font-semibold rounded-xl border-[#D4E4F4] text-[#0C2D48]">
                                <option value="separado">Dañado separado</option>
                                <option value="sin_localizar">Sin localizar</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-[#64748B] mb-1">Descripción *</label>
                        <input v-model="incidentForm.notes" type="text" required placeholder="Ej: Se fracturó el cuello al descargar" class="w-full h-10 text-xs rounded-xl border-[#D4E4F4]" />
                        <p v-if="incidentForm.errors.notes" class="text-xs text-[#C91F47] mt-1">{{ incidentForm.errors.notes }}</p>
                    </div>

                    <div v-if="incidentForm.location_status !== 'sin_localizar'">
                        <label class="block text-xs font-bold uppercase text-[#64748B] mb-1">Evidencia fotográfica (opcional)</label>
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            @change="onPhotoChange"
                            class="block w-full text-xs text-[#64748B] file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-[#F4F9FD] file:text-[#0C2D48] hover:file:bg-[#D4E4F4] cursor-pointer"
                        />
                        <p v-if="incidentForm.errors.photo" class="text-xs text-[#C91F47] mt-1">{{ incidentForm.errors.photo }}</p>
                        <div v-if="photoPreviewUrl" class="mt-2 flex items-center gap-3">
                            <img :src="photoPreviewUrl" alt="Vista previa de evidencia" class="h-16 w-16 object-cover rounded-xl border border-[#D4E4F4]" />
                            <button type="button" @click="clearPhoto" class="text-xs font-bold text-[#C91F47] hover:underline cursor-pointer">
                                Quitar foto
                            </button>
                        </div>
                    </div>

                    <div v-if="incidentForm.errors.incident || incidentForm.errors.stage || incidentForm.errors.location_status" role="alert" class="p-2.5 rounded-xl bg-[#FCECEF] border border-[#F6C8D2] text-xs font-semibold text-[#B91C3C] space-y-1">
                        <p v-if="incidentForm.errors.incident">{{ incidentForm.errors.incident }}</p>
                        <p v-if="incidentForm.errors.stage">{{ incidentForm.errors.stage }}</p>
                        <p v-if="incidentForm.errors.location_status">{{ incidentForm.errors.location_status }}</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showIncidentModal = false" class="h-10 px-4 rounded-xl text-xs font-bold text-[#64748B] hover:bg-[#F4F9FD] cursor-pointer">Cancelar</button>
                        <button type="submit" :disabled="incidentForm.processing" class="h-10 px-5 rounded-xl bg-[#C91F47] hover:bg-[#C91A3C] text-white text-xs font-bold disabled:opacity-50 cursor-pointer">
                            {{ incidentForm.processing ? 'Guardando...' : 'Registrar incidencia' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- LIGHTBOX: EVIDENCIA FOTOGRÁFICA -->
        <div
            v-if="previewModalUrl"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0C2D48]/70 backdrop-blur-[2px]"
            @click.self="previewModalUrl = null"
        >
            <div class="bg-white rounded-2xl max-w-2xl w-full p-4 shadow-xl border border-[#D4E4F4] space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[#0C2D48]">Evidencia fotográfica de incidencia</h3>
                    <button type="button" @click="previewModalUrl = null" class="text-[#64748B] hover:text-[#0C2D48] cursor-pointer">
                        <X class="w-4 h-4" />
                    </button>
                </div>
                <img :src="previewModalUrl" alt="Evidencia fotográfica" class="w-full max-h-[70vh] object-contain rounded-xl bg-[#EBF3FA]" />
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
