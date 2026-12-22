<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { confirmAction } from '@/utils/swal';
import {
    AlertTriangle,
    Calendar,
    Check,
    CheckCircle2,
    ClipboardList,
    Clock,
    FileDown,
    FlaskConical,
    Pencil,
    Plus,
    Save,
    Sparkles,
    Trash2,
    UserCheck,
    Wrench,
} from 'lucide-vue-next';

const props = defineProps({
    selectedDate: { type: String, required: true },
    todayDate: { type: String, required: true },
    selectedYear: { type: Number, required: true },
    selectedMonth: { type: Number, required: true },
    daysInMonth: { type: Number, required: true },
    monthLabel: { type: String, required: true },
    maintenanceItems: { type: Array, default: () => [] },
    cleaningItems: { type: Array, default: () => [] },
    chlorinationDayLogs: { type: Array, default: () => [] },
    chlorinationMonthLogs: { type: Array, default: () => [] },
    monthNotes: { type: Object, default: () => ({ maintenance: [], cleaning: [] }) },
    monthMeta: { type: Object, default: () => ({}) },
    summary: { type: Object, default: () => ({}) },
    activeTab: { type: String, default: 'maintenance' },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);

const currentTab = ref(props.activeTab || 'maintenance');
const filterYear = ref(props.selectedYear);
const filterMonth = ref(props.selectedMonth);
const filterDate = ref(props.selectedDate);
const busyCellKey = ref(null);

const monthsList = [
    { value: 1, label: 'Enero' },
    { value: 2, label: 'Febrero' },
    { value: 3, label: 'Marzo' },
    { value: 4, label: 'Abril' },
    { value: 5, label: 'Mayo' },
    { value: 6, label: 'Junio' },
    { value: 7, label: 'Julio' },
    { value: 8, label: 'Agosto' },
    { value: 9, label: 'Septiembre' },
    { value: 10, label: 'Octubre' },
    { value: 11, label: 'Noviembre' },
    { value: 12, label: 'Diciembre' },
];

const yearsList = computed(() => {
    const base = new Date().getFullYear();
    return [base - 1, base, base + 1];
});

const reloadPeriod = () => {
    router.get(
        route('admin.logbooks.index'),
        {
            year: filterYear.value,
            month: filterMonth.value,
            date: filterDate.value,
            tab: currentTab.value,
        },
        { preserveState: true, preserveScroll: true }
    );
};

// Metadatos del PDF por pestaña
const metaForm = useForm({
    year: props.selectedYear,
    month: props.selectedMonth,
    logbook_type: currentTab.value,
    performer_name: props.monthMeta?.[currentTab.value]?.performer_name || '',
    supervisor_name: props.monthMeta?.[currentTab.value]?.supervisor_name || '',
    general_notes: props.monthMeta?.[currentTab.value]?.general_notes || '',
});

const syncMetaForm = () => {
    const m = props.monthMeta?.[currentTab.value] || {};
    metaForm.year = props.selectedYear;
    metaForm.month = props.selectedMonth;
    metaForm.logbook_type = currentTab.value;
    metaForm.performer_name = m.performer_name || '';
    metaForm.supervisor_name = m.supervisor_name || '';
    metaForm.general_notes = m.general_notes || '';
};

watch([currentTab, () => props.monthMeta, () => props.selectedYear, () => props.selectedMonth], syncMetaForm);

const saveMeta = () => {
    metaForm.put(route('admin.logbooks.meta.update'), {
        preserveScroll: true,
    });
};

// Toggle directo en la matriz mensual (Admin puede corregir cualquier día)
const toggleMatrixCell = (item, dayNum) => {
    const key = `${item.id}-${dayNum}`;
    if (busyCellKey.value) return;
    busyCellKey.value = key;

    const monthPad = String(props.selectedMonth).padStart(2, '0');
    const dayPad = String(dayNum).padStart(2, '0');
    const isoDate = `${props.selectedYear}-${monthPad}-${dayPad}`;
    const alreadyDone = item.month_days.includes(dayNum);

    router.post(
        route('admin.logbooks.entries.toggle'),
        {
            item_id: item.id,
            log_date: isoDate,
            is_completed: !alreadyDone,
            performed_at: !alreadyDone ? '09:00' : null,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                busyCellKey.value = null;
            },
        }
    );
};

// CRUD de Cloración
const editingChlorinationId = ref(null);
const chlorinationForm = useForm({
    log_date: props.selectedDate,
    log_time: '09:00',
    initial_liters: '',
    final_liters: '',
    hypochlorite_ml: '',
    chlorine_ppm: '',
    notes: '',
});

const startEditChlorination = (log) => {
    editingChlorinationId.value = log.id;
    chlorinationForm.log_date = log.log_date;
    chlorinationForm.log_time = log.log_time;
    chlorinationForm.initial_liters = log.initial_liters;
    chlorinationForm.final_liters = log.final_liters;
    chlorinationForm.hypochlorite_ml = log.hypochlorite_ml;
    chlorinationForm.chlorine_ppm = log.chlorine_ppm;
    chlorinationForm.notes = log.notes || '';
};

const resetChlorinationForm = () => {
    editingChlorinationId.value = null;
    chlorinationForm.reset();
    chlorinationForm.log_date = props.selectedDate;
    chlorinationForm.log_time = '09:00';
    chlorinationForm.clearErrors();
};

const submitChlorination = () => {
    if (editingChlorinationId.value) {
        chlorinationForm.put(route('admin.logbooks.chlorination.update', editingChlorinationId.value), {
            preserveScroll: true,
            onSuccess: () => resetChlorinationForm(),
        });
    } else {
        chlorinationForm.post(route('admin.logbooks.chlorination.store'), {
            preserveScroll: true,
            onSuccess: () => resetChlorinationForm(),
        });
    }
};

const deleteChlorination = async (log) => {
    const ok = await confirmAction({
        title: '¿Eliminar lectura de cloración?',
        text: `Se eliminará la lectura del ${log.log_date_display} a las ${log.log_time}.`,
        confirmText: 'Sí, eliminar',
        icon: 'warning',
        danger: true,
    });
    if (!ok) return;
    router.delete(route('admin.logbooks.chlorination.destroy', log.id), {
        preserveScroll: true,
    });
};

useAutoRefreshOnFocus(
    ['maintenanceItems', 'cleaningItems', 'chlorinationMonthLogs', 'monthNotes', 'summary'],
    { shouldSkip: () => metaForm.processing || chlorinationForm.processing || Boolean(busyCellKey.value) }
);

const currentItems = computed(() =>
    currentTab.value === 'cleaning' ? props.cleaningItems : props.maintenanceItems
);

const currentNotes = computed(() =>
    currentTab.value === 'cleaning' ? (props.monthNotes?.cleaning || []) : (props.monthNotes?.maintenance || [])
);

const daysArray = computed(() => Array.from({ length: props.daysInMonth }, (_, i) => i + 1));

const pdfUrl = (type) =>
    route('admin.logbooks.pdf', {
        type,
        year: props.selectedYear,
        month: props.selectedMonth,
    });
</script>

<template>
    <Head title="Bitácoras de Planta - Administración" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Bitácoras de Planta"
                subtitle="Supervisión mensual, edición de registros y exportación PDF oficial"
                :icon-component="ClipboardList"
                accent="indigo"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Inicio', href: route('dashboard') },
                    { label: 'Bitácoras de Planta' },
                ]"
            >
                <template #actions>
                    <a
                        :href="pdfUrl(currentTab)"
                        class="inline-flex items-center gap-1.5 h-9 sm:h-10 px-3.5 sm:px-4 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold shadow-sm transition"
                    >
                        <FileDown class="w-4 h-4" />
                        <span>PDF {{ currentTab === 'maintenance' ? 'Mantenimiento' : (currentTab === 'cleaning' ? 'Limpieza' : 'Cloración') }}</span>
                    </a>
                    <a
                        :href="pdfUrl('complete')"
                        class="inline-flex items-center gap-1.5 h-9 sm:h-10 px-3.5 sm:px-4 rounded-full bg-white/15 hover:bg-white/25 border border-white/20 text-white text-xs font-bold transition"
                    >
                        <FileDown class="w-4 h-4 text-[#7CC4F8]" />
                        <span>PDF Completo</span>
                    </a>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-5 sm:py-6">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1600px] px-3.5 sm:px-6 lg:px-8 space-y-5 font-sans antialiased text-[#0B1F3A]">
                <!-- Flash -->
                <div
                    v-if="flashSuccess"
                    class="rounded-2xl bg-[#10B981] text-white px-4 py-3 text-xs sm:text-sm font-bold flex items-center gap-2 shadow-sm"
                >
                    <CheckCircle2 class="w-4 h-4 shrink-0" />
                    <span>{{ flashSuccess }}</span>
                </div>

                <!-- Barra de control: Periodo + 3 Pestañas -->
                <section class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.14)] p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                    <div class="grid grid-cols-3 gap-1.5 w-full lg:w-auto">
                        <button
                            type="button"
                            @click="currentTab = 'maintenance'"
                            class="h-10 px-3 sm:px-4 rounded-full text-xs font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer"
                            :class="currentTab === 'maintenance'
                                ? 'bg-[#0B1F3A] text-white shadow-sm'
                                : 'bg-[#F4F9FD] text-[#475569] border border-[#D4E4F4] hover:border-[#2B95E0]'"
                        >
                            <Wrench class="w-3.5 h-3.5 shrink-0" />
                            <span class="truncate">Mantenimiento</span>
                        </button>
                        <button
                            type="button"
                            @click="currentTab = 'cleaning'"
                            class="h-10 px-3 sm:px-4 rounded-full text-xs font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer"
                            :class="currentTab === 'cleaning'
                                ? 'bg-[#4F46E5] text-white shadow-sm'
                                : 'bg-[#F4F9FD] text-[#475569] border border-[#D4E4F4] hover:border-[#4F46E5]'"
                        >
                            <Sparkles class="w-3.5 h-3.5 shrink-0" />
                            <span class="truncate">Limpieza</span>
                        </button>
                        <button
                            type="button"
                            @click="currentTab = 'chlorination'"
                            class="h-10 px-3 sm:px-4 rounded-full text-xs font-bold transition inline-flex items-center justify-center gap-1.5 cursor-pointer"
                            :class="currentTab === 'chlorination'
                                ? 'bg-[#2B95E0] text-white shadow-sm'
                                : 'bg-[#F4F9FD] text-[#475569] border border-[#D4E4F4] hover:border-[#2B95E0]'"
                        >
                            <FlaskConical class="w-3.5 h-3.5 shrink-0" />
                            <span class="truncate">Cloración ({{ summary.chlorination_month_count }})</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <Calendar class="w-4 h-4 text-[#2B95E0] shrink-0 hidden sm:block" />
                        <select
                            v-model.number="filterMonth"
                            @change="reloadPeriod"
                            class="h-10 rounded-full border-[#BFD6EC] bg-[#F4F9FD] text-xs font-bold text-[#0B1F3A] focus:bg-white focus:border-[#4F46E5]"
                        >
                            <option v-for="m in monthsList" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>
                        <select
                            v-model.number="filterYear"
                            @change="reloadPeriod"
                            class="h-10 rounded-full border-[#BFD6EC] bg-[#F4F9FD] text-xs font-bold text-[#0B1F3A] focus:bg-white focus:border-[#4F46E5]"
                        >
                            <option v-for="y in yearsList" :key="y" :value="y">{{ y }}</option>
                        </select>
                    </div>
                </section>

                <!-- Encabezados / Responsables del PDF -->
                <form
                    @submit.prevent="saveMeta"
                    class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.14)] p-4 sm:p-5"
                >
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0">
                                <UserCheck class="w-4 h-4" />
                            </div>
                            <div>
                                <h2 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                                    Responsables y firmas del PDF ({{ monthLabel }})
                                </h2>
                                <p class="text-[11px] text-[#5A7490]">Aparecen en el encabezado y pie de firmas al descargar el formato oficial.</p>
                            </div>
                        </div>
                        <button
                            type="submit"
                            :disabled="metaForm.processing"
                            class="inline-flex items-center gap-1.5 h-9 px-4 rounded-full bg-[#10B981] hover:bg-[#059669] text-white text-xs font-bold shadow-sm transition cursor-pointer disabled:opacity-50 shrink-0"
                        >
                            <Save class="w-3.5 h-3.5" />
                            <span>{{ metaForm.processing ? 'Guardando...' : 'Guardar firmas' }}</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Nombre de quien realiza</label>
                            <input
                                v-model="metaForm.performer_name"
                                type="text"
                                placeholder="Ej. Juan Pérez (Operador Planta)"
                                class="w-full h-10 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs sm:text-sm font-semibold text-[#0B1F3A] focus:border-[#4F46E5]"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Nombre del supervisor</label>
                            <input
                                v-model="metaForm.supervisor_name"
                                type="text"
                                placeholder="Ej. Ing. María López"
                                class="w-full h-10 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs sm:text-sm font-semibold text-[#0B1F3A] focus:border-[#4F46E5]"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Nota general del mes (opcional)</label>
                            <input
                                v-model="metaForm.general_notes"
                                type="text"
                                placeholder="Ej. Inspección sanitaria sin observaciones"
                                class="w-full h-10 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs sm:text-sm text-[#0B1F3A] focus:border-[#4F46E5]"
                            />
                        </div>
                    </div>
                </form>

                <!-- ========================================================= -->
                <!-- MATRIZ MENSUAL INTERACTIVA: MANTENIMIENTO / LIMPIEZA      -->
                <!-- ========================================================= -->
                <section
                    v-if="currentTab === 'maintenance' || currentTab === 'cleaning'"
                    class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.14)] overflow-hidden"
                >
                    <div class="px-4 sm:px-5 py-3.5 border-b border-[#E2EEF9] flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm sm:text-base font-extrabold text-[#0B1F3A]">
                                Matriz Mensual de {{ currentTab === 'maintenance' ? 'Mantenimiento' : 'Limpieza' }} — {{ monthLabel }}
                            </h2>
                            <p class="text-xs text-[#5A7490]">
                                Haz clic en cualquier día (1 al {{ daysInMonth }}) para marcar o corregir una actividad.
                            </p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-[#10B981] text-white text-[11px] font-bold">
                            ✓ = Realizado
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-xs">
                            <thead>
                                <tr class="bg-[#0B1F3A] text-white">
                                    <th class="sticky left-0 z-10 bg-[#0B1F3A] text-left px-3.5 py-2.5 font-bold min-w-[200px] border-r border-white/15">
                                        Área o Equipo
                                    </th>
                                    <th class="px-2 py-2.5 font-bold text-center whitespace-nowrap border-r border-white/15">
                                        Tiempo
                                    </th>
                                    <th
                                        v-for="d in daysArray"
                                        :key="d"
                                        class="px-1 py-2.5 font-bold text-center min-w-[30px] tabular-nums"
                                    >
                                        {{ d }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E2EEF9]">
                                <tr v-for="item in currentItems" :key="item.id" class="hover:bg-[#F4F9FD]/70">
                                    <td class="sticky left-0 z-10 bg-white px-3.5 py-2.5 font-bold text-[#0B1F3A] border-r border-[#E2EEF9]">
                                        {{ item.name }}
                                    </td>
                                    <td class="px-2 py-2.5 text-center border-r border-[#E2EEF9]">
                                        <span class="px-2 py-0.5 rounded-full bg-[#EBF4FC] text-[#0B1F3A] text-[10px] font-extrabold whitespace-nowrap">
                                            {{ item.frequency_label }}
                                        </span>
                                    </td>
                                    <td v-for="d in daysArray" :key="d" class="p-1 text-center">
                                        <button
                                            type="button"
                                            @click="toggleMatrixCell(item, d)"
                                            :disabled="busyCellKey === `${item.id}-${d}`"
                                            :title="`${item.name} — Día ${d}`"
                                            class="w-7 h-7 rounded-lg inline-flex items-center justify-center transition cursor-pointer disabled:opacity-50"
                                            :class="item.month_days.includes(d)
                                                ? 'bg-[#10B981] hover:bg-[#059669] text-white shadow-sm'
                                                : 'bg-[#F4F9FD] hover:bg-[#DCEAF7] text-transparent hover:text-[#5A7490] border border-[#D4E4F4]'"
                                        >
                                            <Check class="w-3.5 h-3.5" :stroke-width="3" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Notas registradas en el mes -->
                    <div v-if="currentNotes.length > 0" class="p-4 sm:p-5 border-t border-[#E2EEF9] bg-[#F4F9FD] space-y-2">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0B1F3A]">
                            Observaciones registradas en {{ monthLabel }}
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            <div
                                v-for="n in currentNotes"
                                :key="n.id"
                                class="rounded-xl bg-white border border-[#D4E4F4] px-3 py-2 text-xs"
                            >
                                <span class="font-bold text-[#4F46E5] tabular-nums">{{ n.log_date }}</span>
                                <span class="font-bold text-[#0B1F3A]"> · {{ n.item_name }}:</span>
                                <span class="text-[#475569]"> {{ n.notes }}</span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- BITÁCORA DE CLORACIÓN DIARIA (CRUD COMPLETO ADMIN)        -->
                <!-- ========================================================= -->
                <section v-else class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    <form
                        @submit.prevent="submitChlorination"
                        class="lg:col-span-4 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.14)] p-4 sm:p-5 space-y-3.5"
                    >
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E2EEF9]">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                                    <FlaskConical class="w-4 h-4" />
                                </div>
                                <h2 class="text-sm sm:text-base font-extrabold text-[#0B1F3A]">
                                    {{ editingChlorinationId ? 'Editar lectura' : 'Agregar lectura' }}
                                </h2>
                            </div>
                            <button
                                v-if="editingChlorinationId"
                                type="button"
                                @click="resetChlorinationForm"
                                class="text-xs font-bold text-[#C91F47] hover:underline cursor-pointer"
                            >
                                Cancelar
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#5A7490] mb-1">Fecha *</label>
                                <input v-model="chlorinationForm.log_date" type="date" required class="w-full h-10 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs font-bold text-[#0B1F3A]" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#5A7490] mb-1">Hora *</label>
                                <input v-model="chlorinationForm.log_time" type="time" required class="w-full h-10 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs font-bold text-[#0B1F3A]" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#5A7490] mb-1">Cisterna inicio (L) *</label>
                                <input v-model.number="chlorinationForm.initial_liters" type="number" min="0" required placeholder="1000" class="w-full h-10 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0B1F3A] tabular-nums" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#5A7490] mb-1">Cisterna final (L) *</label>
                                <input v-model.number="chlorinationForm.final_liters" type="number" min="0" required placeholder="3000" class="w-full h-10 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0B1F3A] tabular-nums" />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#5A7490] mb-1">Hipoclorito (ml) *</label>
                                <input v-model.number="chlorinationForm.hypochlorite_ml" type="number" step="0.1" min="0" required placeholder="20" class="w-full h-10 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0B1F3A] tabular-nums" />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase text-[#5A7490] mb-1">Cloro (ppm) *</label>
                                <input v-model.number="chlorinationForm.chlorine_ppm" type="number" step="0.1" min="0" max="20" required placeholder="2.0" class="w-full h-10 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0B1F3A] tabular-nums" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase text-[#5A7490] mb-1">Observaciones</label>
                            <textarea v-model="chlorinationForm.notes" rows="2" class="w-full rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs text-[#0B1F3A]"></textarea>
                        </div>

                        <div v-if="Object.keys(chlorinationForm.errors || {}).length > 0" class="p-2.5 rounded-xl bg-[#C91F47] text-white text-xs font-semibold">
                            <p v-for="(err, k) in chlorinationForm.errors" :key="k">{{ err }}</p>
                        </div>

                        <button
                            type="submit"
                            :disabled="chlorinationForm.processing"
                            class="w-full h-11 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs sm:text-sm font-bold shadow-sm transition inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                        >
                            <Plus class="w-4 h-4" />
                            <span>{{ chlorinationForm.processing ? 'Guardando...' : (editingChlorinationId ? 'Actualizar lectura' : 'Guardar lectura') }}</span>
                        </button>
                    </form>

                    <div class="lg:col-span-8 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.14)] overflow-hidden">
                        <div class="px-4 sm:px-5 py-3.5 border-b border-[#E2EEF9] flex items-center justify-between">
                            <h3 class="text-sm sm:text-base font-extrabold text-[#0B1F3A]">
                                Registros de Cloración — {{ monthLabel }}
                            </h3>
                            <span class="px-3 py-1 rounded-full bg-[#0B1F3A] text-white text-xs font-bold tabular-nums">
                                {{ chlorinationMonthLogs.length }} lectura(s)
                            </span>
                        </div>

                        <div v-if="chlorinationMonthLogs.length === 0" class="p-8 text-center text-xs text-[#5A7490] bg-[#F4F9FD]">
                            No hay lecturas de cloración registradas en {{ monthLabel }}.
                        </div>

                        <div v-else class="overflow-x-auto">
                            <table class="w-full border-collapse text-xs">
                                <thead>
                                    <tr class="bg-[#F4F9FD] border-b border-[#D4E4F4] text-[#5A7490] uppercase text-[10px] font-extrabold">
                                        <th class="text-left px-4 py-3">Fecha / Hora</th>
                                        <th class="text-right px-3 py-3">Cisterna (L)</th>
                                        <th class="text-right px-3 py-3">Hipoclorito</th>
                                        <th class="text-center px-3 py-3">Cloro</th>
                                        <th class="text-left px-3 py-3">Observaciones</th>
                                        <th class="text-right px-4 py-3">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#E2EEF9]">
                                    <tr v-for="log in chlorinationMonthLogs" :key="log.id" class="hover:bg-[#F4F9FD]/60">
                                        <td class="px-4 py-3 font-bold text-[#0B1F3A] whitespace-nowrap tabular-nums">
                                            {{ log.log_date_display }}
                                            <span class="block text-[11px] font-semibold text-[#2B95E0]">{{ log.log_time }} · {{ log.recorded_by }}</span>
                                        </td>
                                        <td class="px-3 py-3 text-right font-bold text-[#0B1F3A] whitespace-nowrap tabular-nums">
                                            {{ log.initial_liters.toLocaleString('es-MX') }} → {{ log.final_liters.toLocaleString('es-MX') }} L
                                        </td>
                                        <td class="px-3 py-3 text-right font-bold text-[#4F46E5] whitespace-nowrap tabular-nums">
                                            {{ log.hypochlorite_ml }} ml
                                        </td>
                                        <td class="px-3 py-3 text-center">
                                            <span class="px-2.5 py-1 rounded-full bg-[#0B1F3A] text-white font-bold tabular-nums">
                                                {{ log.chlorine_ppm }} ppm
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-[#475569] max-w-[200px] break-words">
                                            {{ log.notes || '—' }}
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1">
                                                <button
                                                    type="button"
                                                    @click="startEditChlorination(log)"
                                                    class="w-8 h-8 rounded-xl bg-[#EBF4FC] hover:bg-[#4F46E5] text-[#0B1F3A] hover:text-white inline-flex items-center justify-center transition cursor-pointer"
                                                    title="Editar"
                                                >
                                                    <Pencil class="w-3.5 h-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="deleteChlorination(log)"
                                                    class="w-8 h-8 rounded-xl bg-[#EBF4FC] hover:bg-[#C91F47] text-[#C91F47] hover:text-white inline-flex items-center justify-center transition cursor-pointer"
                                                    title="Eliminar"
                                                >
                                                    <Trash2 class="w-3.5 h-3.5" />
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
