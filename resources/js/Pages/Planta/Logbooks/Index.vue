<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import { confirmAction } from '@/utils/swal';
import {
    AlertTriangle,
    Calendar,
    Check,
    CheckCircle2,
    ClipboardCheck,
    Clock,
    Droplets,
    FileDown,
    FlaskConical,
    MessageSquare,
    Pencil,
    Plus,
    Sparkles,
    Trash2,
    Wrench,
    X,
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
    monthMeta: { type: Object, default: () => ({}) },
    summary: { type: Object, default: () => ({}) },
    activeTab: { type: String, default: 'maintenance' },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);
const formError = computed(() => page.props.errors?.logbook || page.props.errors?.chlorination || null);

const currentTab = ref(props.activeTab || 'maintenance');
const showPdfMenu = ref(false);
const togglingItemId = ref(null);

// Modal para nota de actividad
const noteModalItem = ref(null);
const noteForm = useForm({
    item_id: null,
    log_date: props.selectedDate,
    is_completed: true,
    performed_at: '',
    notes: '',
});

// Formulario de Cloración
const nowTime = () => {
    const d = new Date();
    return `${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
};

const editingChlorinationId = ref(null);
const chlorinationForm = useForm({
    log_date: props.todayDate,
    log_time: nowTime(),
    initial_liters: '',
    final_liters: '',
    hypochlorite_ml: '',
    chlorine_ppm: '',
    notes: '',
});

useAutoRefreshOnFocus(
    ['maintenanceItems', 'cleaningItems', 'chlorinationDayLogs', 'chlorinationMonthLogs', 'summary'],
    { shouldSkip: () => Boolean(noteModalItem.value) || chlorinationForm.processing }
);

const isTodaySelected = computed(() => props.selectedDate === props.todayDate);

const currentChecklistItems = computed(() =>
    currentTab.value === 'cleaning' ? props.cleaningItems : props.maintenanceItems
);

const toggleActivity = (item) => {
    if (togglingItemId.value) return;
    togglingItemId.value = item.id;

    router.post(
        route('planta.logbooks.entries.toggle'),
        {
            item_id: item.id,
            log_date: props.selectedDate,
            is_completed: !item.is_completed_today,
            performed_at: !item.is_completed_today ? nowTime() : null,
            notes: item.notes || null,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => {
                togglingItemId.value = null;
            },
        }
    );
};

const openNoteModal = (item) => {
    noteModalItem.value = item;
    noteForm.item_id = item.id;
    noteForm.log_date = props.selectedDate;
    noteForm.is_completed = true;
    noteForm.performed_at = item.performed_at || nowTime();
    noteForm.notes = item.notes || '';
};

const submitNote = () => {
    noteForm.post(route('planta.logbooks.entries.toggle'), {
        preserveScroll: true,
        onSuccess: () => {
            noteModalItem.value = null;
        },
    });
};

const submitChlorination = () => {
    if (editingChlorinationId.value) {
        chlorinationForm.put(route('planta.logbooks.chlorination.update', editingChlorinationId.value), {
            preserveScroll: true,
            onSuccess: () => {
                resetChlorinationForm();
            },
        });
    } else {
        chlorinationForm.post(route('planta.logbooks.chlorination.store'), {
            preserveScroll: true,
            onSuccess: () => {
                resetChlorinationForm();
            },
        });
    }
};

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
    chlorinationForm.log_date = props.todayDate;
    chlorinationForm.log_time = nowTime();
    chlorinationForm.clearErrors();
};

const deleteChlorination = async (log) => {
    const ok = await confirmAction({
        title: '¿Eliminar lectura de cloración?',
        text: `Se eliminará la lectura de las ${log.log_time} (${log.chlorine_ppm} ppm).`,
        confirmText: 'Sí, eliminar',
        icon: 'warning',
        danger: true,
    });
    if (!ok) return;
    router.delete(route('planta.logbooks.chlorination.destroy', log.id), {
        preserveScroll: true,
    });
};

const pdfUrl = (type) =>
    route('planta.logbooks.pdf', {
        type,
        year: props.selectedYear,
        month: props.selectedMonth,
    });

const dueBadgeClass = (status) => {
    if (status === 'done_today') return 'bg-[#10B981] text-white';
    if (status === 'overdue') return 'bg-[#C91F47] text-white';
    if (status === 'due_today') return 'bg-[#D97706] text-white';
    return 'bg-[#EBF4FC] text-[#0C2D48] border border-[#BFD6EC]';
};

const formatDateLong = (iso) => {
    if (!iso) return '';
    const [y, m, d] = iso.split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('es-MX', {
        weekday: 'long',
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    });
};
</script>

<template>
    <Head title="Bitácoras de Planta - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="planta-page bg-[#EBF3FA] min-h-full pb-28 md:pb-12">
            <!-- Encabezado sólido marino profundo -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0C2D48] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(12,45,72,0.45)]">
                <div class="relative z-10 mx-auto w-full max-w-6xl px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-[11px] sm:text-xs font-semibold uppercase tracking-[0.06em] text-[#7CC4F8]">
                            Planta · Control Sanitario y Operativo
                        </p>
                        <h1 class="planta-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                            Bitácoras de Planta
                        </h1>
                        <p class="text-xs text-[#BFD9EE] mt-1 capitalize">
                            {{ formatDateLong(selectedDate) }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            :href="pdfUrl(currentTab)"
                            class="inline-flex items-center gap-1.5 h-10 px-4 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-xs font-bold shadow-sm transition"
                        >
                            <FileDown class="w-4 h-4" />
                            <span>PDF {{ currentTab === 'maintenance' ? 'Mantenimiento' : (currentTab === 'cleaning' ? 'Limpieza' : 'Cloración') }}</span>
                        </a>
                        <a
                            :href="pdfUrl('complete')"
                            class="inline-flex items-center gap-1.5 h-10 px-4 rounded-full bg-white/15 hover:bg-white/25 border border-white/20 text-white text-xs font-bold transition"
                            title="Descargar las 3 bitácoras del mes en un solo PDF"
                        >
                            <FileDown class="w-4 h-4 text-[#7CC4F8]" />
                            <span class="hidden sm:inline">PDF Completo</span>
                            <span class="sm:hidden">Todo</span>
                        </a>
                    </div>
                </div>
            </header>

            <div class="mx-auto w-full max-w-6xl px-3.5 sm:px-6 lg:px-8 pt-5 space-y-4">
                <!-- Alertas -->
                <div
                    v-if="flashSuccess"
                    class="rounded-2xl bg-[#10B981] text-white px-4 py-3 text-xs sm:text-sm font-bold flex items-center gap-2 shadow-sm"
                >
                    <CheckCircle2 class="w-4 h-4 shrink-0" />
                    <span>{{ flashSuccess }}</span>
                </div>

                <div
                    v-if="formError"
                    class="rounded-2xl bg-[#C91F47] text-white px-4 py-3 text-xs sm:text-sm font-bold flex items-center gap-2 shadow-sm"
                >
                    <AlertTriangle class="w-4 h-4 shrink-0" />
                    <span>{{ formError }}</span>
                </div>

                <!-- 3 Pestañas principales -->
                <div class="bg-white rounded-[22px] border border-[#D4E4F4] p-2 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] grid grid-cols-3 gap-1.5">
                    <button
                        type="button"
                        @click="currentTab = 'maintenance'"
                        class="h-12 px-2 sm:px-4 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-1.5 cursor-pointer"
                        :class="currentTab === 'maintenance'
                            ? 'bg-[#0C2D48] text-white shadow-sm'
                            : 'text-[#475569] hover:bg-[#F4F9FD]'"
                    >
                        <Wrench class="w-4 h-4 shrink-0" />
                        <span class="truncate">Mantenimiento</span>
                        <span
                            class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums shrink-0"
                            :class="currentTab === 'maintenance' ? 'bg-[#0891B2] text-white' : 'bg-[#EBF4FC] text-[#0C2D48]'"
                        >
                            {{ summary.maintenance_done_today }}/{{ summary.maintenance_total }}
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="currentTab = 'cleaning'"
                        class="h-12 px-2 sm:px-4 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-1.5 cursor-pointer"
                        :class="currentTab === 'cleaning'
                            ? 'bg-[#0891B2] text-white shadow-sm'
                            : 'text-[#475569] hover:bg-[#F4F9FD]'"
                    >
                        <Sparkles class="w-4 h-4 shrink-0" />
                        <span class="truncate">Limpieza</span>
                        <span
                            class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums shrink-0"
                            :class="currentTab === 'cleaning' ? 'bg-white/20 text-white' : 'bg-[#EBF4FC] text-[#0C2D48]'"
                        >
                            {{ summary.cleaning_done_today }}/{{ summary.cleaning_total }}
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="currentTab = 'chlorination'"
                        class="h-12 px-2 sm:px-4 rounded-2xl text-xs sm:text-sm font-bold transition flex items-center justify-center gap-1.5 cursor-pointer"
                        :class="currentTab === 'chlorination'
                            ? 'bg-[#2B95E0] text-white shadow-sm'
                            : 'text-[#475569] hover:bg-[#F4F9FD]'"
                    >
                        <FlaskConical class="w-4 h-4 shrink-0" />
                        <span class="truncate">Cloración</span>
                        <span
                            class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold tabular-nums shrink-0"
                            :class="currentTab === 'chlorination' ? 'bg-white/20 text-white' : 'bg-[#EBF4FC] text-[#0C2D48]'"
                        >
                            {{ summary.chlorination_today_count }}
                        </span>
                    </button>
                </div>

                <!-- ========================================================= -->
                <!-- PESTAÑA 1 y 2: CHECKLIST DE MANTENIMIENTO / LIMPIEZA      -->
                <!-- ========================================================= -->
                <section v-if="currentTab === 'maintenance' || currentTab === 'cleaning'" class="space-y-3">
                    <div class="rounded-[22px] bg-white border border-[#D4E4F4] px-4 py-3.5 shadow-[0_6px_20px_-12px_rgba(12,45,72,0.12)] flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="w-9 h-9 rounded-xl text-white flex items-center justify-center shrink-0"
                                :class="currentTab === 'maintenance' ? 'bg-[#0C2D48]' : 'bg-[#0891B2]'"
                            >
                                <ClipboardCheck class="w-4 h-4" />
                            </div>
                            <div>
                                <h2 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48]">
                                    {{ currentTab === 'maintenance' ? 'Actividades de Mantenimiento' : 'Actividades de Limpieza' }}
                                </h2>
                                <p class="text-[11px] sm:text-xs text-[#64748B]">
                                    Toca cada actividad para marcarla como realizada hoy.
                                </p>
                            </div>
                        </div>

                        <span class="px-3 py-1 rounded-full bg-[#F4F9FD] border border-[#BFD6EC] text-xs font-bold text-[#0C2D48] tabular-nums">
                            Mes: {{ monthLabel }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <article
                            v-for="item in currentChecklistItems"
                            :key="item.id"
                            class="rounded-[20px] bg-white border shadow-[0_6px_18px_-14px_rgba(12,45,72,0.22)] p-4 flex items-start gap-3.5 transition"
                            :class="item.is_completed_today ? 'border-[#10B981]' : 'border-[#D4E4F4] hover:border-[#2B95E0]'"
                        >
                            <!-- Botón Check 1 toque -->
                            <button
                                type="button"
                                @click="toggleActivity(item)"
                                :disabled="togglingItemId === item.id"
                                :aria-label="`Marcar ${item.name}`"
                                class="w-11 h-11 rounded-2xl flex items-center justify-center shrink-0 transition cursor-pointer shadow-sm disabled:opacity-50"
                                :class="item.is_completed_today
                                    ? 'bg-[#10B981] text-white hover:bg-[#059669]'
                                    : 'bg-[#F4F9FD] border-2 border-[#BFD6EC] text-[#94A3B8] hover:border-[#0891B2] hover:text-[#0891B2]'"
                            >
                                <Check class="w-5 h-5" :stroke-width="2.75" />
                            </button>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="planta-display text-sm font-bold text-[#0C2D48] leading-snug break-words">
                                        {{ item.name }}
                                    </h3>
                                    <span class="px-2 py-0.5 rounded-full bg-[#0C2D48] text-white text-[10px] font-bold tracking-wider shrink-0">
                                        {{ item.frequency_label }}
                                    </span>
                                </div>

                                <div class="flex items-center flex-wrap gap-1.5">
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                                        :class="dueBadgeClass(item.due_status)"
                                    >
                                        <span>{{ item.due_label }}</span>
                                        <span v-if="item.is_completed_today && item.performed_at" class="opacity-90">· {{ item.performed_at }}</span>
                                    </span>

                                    <span v-if="item.last_completed_date && !item.is_completed_today" class="text-[11px] text-[#64748B] font-medium">
                                        Último: {{ item.last_completed_date }}
                                    </span>
                                </div>

                                <p v-if="item.notes" class="text-xs text-[#475569] bg-[#F4F9FD] border border-[#D4E4F4] rounded-xl px-2.5 py-1.5 break-words">
                                    {{ item.notes }}
                                </p>

                                <div class="pt-1 flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-[#5A7490] tabular-nums">
                                        {{ item.month_count }} registro(s) este mes
                                    </span>
                                    <button
                                        type="button"
                                        @click="openNoteModal(item)"
                                        class="inline-flex items-center gap-1 text-[11px] font-bold text-[#0891B2] hover:text-[#0C2D48] cursor-pointer"
                                    >
                                        <MessageSquare class="w-3.5 h-3.5" />
                                        <span>{{ item.notes ? 'Editar nota' : 'Agregar nota' }}</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <!-- ========================================================= -->
                <!-- PESTAÑA 3: BITÁCORA DE CLORACIÓN DIARIA                   -->
                <!-- ========================================================= -->
                <section v-else class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                    <!-- Formulario de captura rápida -->
                    <form
                        @submit.prevent="submitChlorination"
                        class="lg:col-span-5 rounded-[22px] bg-white border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] p-4 sm:p-5 space-y-4"
                    >
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#EBF3FA]">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0">
                                    <FlaskConical class="w-4 h-4" />
                                </div>
                                <div>
                                    <h2 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48]">
                                        {{ editingChlorinationId ? 'Editar lectura' : 'Nueva lectura de cloración' }}
                                    </h2>
                                    <p class="text-[11px] text-[#64748B]">Cisterna, hipoclorito y prueba de cloro</p>
                                </div>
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
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Fecha</label>
                                <input
                                    v-model="chlorinationForm.log_date"
                                    type="date"
                                    readonly
                                    class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#EBF4FC] text-xs sm:text-sm font-bold text-[#0C2D48]"
                                />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Hora *</label>
                                <input
                                    v-model="chlorinationForm.log_time"
                                    type="time"
                                    required
                                    class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs sm:text-sm font-bold text-[#0C2D48] focus:border-[#0891B2] focus:ring-[#0891B2]/20"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Cisterna inicio (L) *</label>
                                <input
                                    v-model.number="chlorinationForm.initial_liters"
                                    type="number"
                                    min="0"
                                    required
                                    placeholder="Ej. 1000"
                                    class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0C2D48] focus:border-[#0891B2] focus:ring-[#0891B2]/20 tabular-nums"
                                />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Cisterna final (L) *</label>
                                <input
                                    v-model.number="chlorinationForm.final_liters"
                                    type="number"
                                    min="0"
                                    required
                                    placeholder="Ej. 3000"
                                    class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0C2D48] focus:border-[#0891B2] focus:ring-[#0891B2]/20 tabular-nums"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Hipoclorito (ml) *</label>
                                <input
                                    v-model.number="chlorinationForm.hypochlorite_ml"
                                    type="number"
                                    step="0.1"
                                    min="0"
                                    required
                                    placeholder="Ej. 20"
                                    class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0C2D48] focus:border-[#0891B2] focus:ring-[#0891B2]/20 tabular-nums"
                                />
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Prueba cloro (ppm) *</label>
                                <input
                                    v-model.number="chlorinationForm.chlorine_ppm"
                                    type="number"
                                    step="0.1"
                                    min="0"
                                    max="20"
                                    required
                                    placeholder="Ej. 2.0"
                                    class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0C2D48] focus:border-[#0891B2] focus:ring-[#0891B2]/20 tabular-nums"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Observaciones (opcional)</label>
                            <textarea
                                v-model="chlorinationForm.notes"
                                rows="2"
                                placeholder="Ej. Llenado vespertino normal..."
                                class="w-full rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs sm:text-sm text-[#0C2D48] focus:border-[#0891B2] focus:ring-[#0891B2]/20"
                            ></textarea>
                        </div>

                        <div v-if="Object.keys(chlorinationForm.errors || {}).length > 0" class="p-3 rounded-xl bg-[#C91F47] text-white text-xs font-semibold space-y-0.5">
                            <p v-for="(err, k) in chlorinationForm.errors" :key="k">{{ err }}</p>
                        </div>

                        <button
                            type="submit"
                            :disabled="chlorinationForm.processing"
                            class="w-full h-12 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-sm font-bold shadow-sm transition inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                        >
                            <Plus class="w-4 h-4" />
                            <span>{{ chlorinationForm.processing ? 'Guardando...' : (editingChlorinationId ? 'Actualizar lectura' : 'Registrar cloración') }}</span>
                        </button>
                    </form>

                    <!-- Lecturas de hoy y del mes -->
                    <div class="lg:col-span-7 space-y-4">
                        <div class="rounded-[22px] bg-white border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] overflow-hidden">
                            <div class="px-4 sm:px-5 py-3.5 border-b border-[#EBF3FA] flex items-center justify-between gap-2">
                                <h3 class="planta-display text-sm sm:text-base font-bold text-[#0C2D48]">
                                    Lecturas de hoy ({{ chlorinationDayLogs.length }})
                                </h3>
                                <span class="text-xs font-bold text-[#0891B2]">{{ monthLabel }}</span>
                            </div>

                            <div v-if="chlorinationDayLogs.length === 0" class="p-6 text-center text-xs text-[#64748B] bg-[#F4F9FD]">
                                Aún no hay lecturas de cloración registradas hoy.
                            </div>

                            <div v-else class="p-3.5 sm:p-4 space-y-2.5 bg-[#EBF3FA]/60">
                                <article
                                    v-for="log in chlorinationDayLogs"
                                    :key="log.id"
                                    class="rounded-2xl bg-white border border-[#D4E4F4] p-3.5 flex items-start justify-between gap-3"
                                >
                                    <div class="flex items-start gap-3 min-w-0">
                                        <div class="w-12 h-12 rounded-2xl bg-[#0C2D48] text-white flex flex-col items-center justify-center shrink-0">
                                            <span class="planta-display text-base font-extrabold leading-none tabular-nums">{{ log.chlorine_ppm }}</span>
                                            <span class="text-[9px] font-bold uppercase text-[#7CC4F8] mt-0.5">ppm</span>
                                        </div>
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="inline-flex items-center gap-1 text-xs font-bold text-[#0C2D48] tabular-nums">
                                                    <Clock class="w-3.5 h-3.5 text-[#0891B2]" />
                                                    {{ log.log_time }}
                                                </span>
                                                <span class="px-2 py-0.5 rounded-full bg-[#2B95E0] text-white text-[11px] font-bold tabular-nums">
                                                    {{ log.hypochlorite_ml }} ml hipoclorito
                                                </span>
                                            </div>
                                            <p class="text-xs font-semibold text-[#475569] tabular-nums">
                                                Cisterna: <strong class="text-[#0C2D48]">{{ log.initial_liters.toLocaleString('es-MX') }} L</strong> → <strong class="text-[#0891B2]">{{ log.final_liters.toLocaleString('es-MX') }} L</strong>
                                            </p>
                                            <p v-if="log.notes" class="text-xs text-[#64748B] break-words">{{ log.notes }}</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        <button
                                            type="button"
                                            @click="startEditChlorination(log)"
                                            class="w-8 h-8 rounded-xl bg-[#EBF4FC] hover:bg-[#2B95E0] text-[#0C2D48] hover:text-white flex items-center justify-center transition cursor-pointer"
                                            title="Editar lectura"
                                        >
                                            <Pencil class="w-3.5 h-3.5" />
                                        </button>
                                        <button
                                            type="button"
                                            @click="deleteChlorination(log)"
                                            class="w-8 h-8 rounded-xl bg-[#EBF4FC] hover:bg-[#C91F47] text-[#C91F47] hover:text-white flex items-center justify-center transition cursor-pointer"
                                            title="Eliminar lectura"
                                        >
                                            <Trash2 class="w-3.5 h-3.5" />
                                        </button>
                                    </div>
                                </article>
                            </div>
                        </div>

                        <!-- Historial reciente del mes -->
                        <div class="rounded-[22px] bg-white border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] overflow-hidden">
                            <div class="px-4 sm:px-5 py-3 border-b border-[#EBF3FA] flex items-center justify-between">
                                <h3 class="planta-display text-xs sm:text-sm font-bold uppercase tracking-wider text-[#5A7490]">
                                    Historial del mes ({{ chlorinationMonthLogs.length }})
                                </h3>
                            </div>
                            <div v-if="chlorinationMonthLogs.length === 0" class="p-5 text-center text-xs text-[#64748B]">
                                Sin lecturas registradas en {{ monthLabel }}.
                            </div>
                            <div v-else class="divide-y divide-[#EBF3FA] max-h-72 overflow-y-auto">
                                <div
                                    v-for="row in chlorinationMonthLogs"
                                    :key="row.id"
                                    class="px-4 py-2.5 flex items-center justify-between gap-3 text-xs"
                                >
                                    <div class="min-w-0">
                                        <span class="font-bold text-[#0C2D48] tabular-nums">{{ row.log_date_display }} · {{ row.log_time }}</span>
                                        <span class="text-[#64748B] block tabular-nums">
                                            {{ row.initial_liters.toLocaleString('es-MX') }} L → {{ row.final_liters.toLocaleString('es-MX') }} L · {{ row.hypochlorite_ml }} ml
                                        </span>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full bg-[#0C2D48] text-white font-bold tabular-nums shrink-0">
                                        {{ row.chlorine_ppm }} ppm
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Modal de nota de actividad -->
        <div
            v-if="noteModalItem"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0C2D48]/50 backdrop-blur-[2px]"
            @click.self="noteModalItem = null"
        >
            <div class="bg-white rounded-[24px] max-w-md w-full p-5 sm:p-6 shadow-xl border border-[#D4E4F4] space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#0891B2]">Observación de actividad</p>
                        <h3 class="planta-display text-base font-bold text-[#0C2D48] mt-0.5">{{ noteModalItem.name }}</h3>
                    </div>
                    <button
                        type="button"
                        @click="noteModalItem = null"
                        class="w-8 h-8 rounded-xl bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form @submit.prevent="submitNote" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-[#475569] mb-1">Hora realizada</label>
                        <input
                            v-model="noteForm.performed_at"
                            type="time"
                            class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0C2D48] focus:border-[#0891B2]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#475569] mb-1">Observación</label>
                        <textarea
                            v-model="noteForm.notes"
                            rows="3"
                            placeholder="Ej. Se cambió agua del contenedor de lavado, próximo lavado el sábado..."
                            class="w-full rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-xs sm:text-sm text-[#0C2D48] focus:border-[#0891B2]"
                        ></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-[#EBF3FA]">
                        <button
                            type="button"
                            @click="noteModalItem = null"
                            class="h-10 px-4 rounded-full bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0C2D48] text-xs font-bold cursor-pointer"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="noteForm.processing"
                            class="h-10 px-5 rounded-full bg-[#0891B2] hover:bg-[#0E7490] text-white text-xs font-bold cursor-pointer shadow-sm disabled:opacity-50"
                        >
                            {{ noteForm.processing ? 'Guardando...' : 'Guardar y marcar' }}
                        </button>
                    </div>
                </form>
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
