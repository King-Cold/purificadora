<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import TextInput from '@/Components/TextInput.vue';
import InputError from '@/Components/InputError.vue';
import { toastError } from '@/utils/swal';
import {
    AlertTriangle,
    CheckCircle2,
    Clock,
    Coffee,
    Image as ImageIcon,
    MapPin,
    Minus,
    Moon,
    PackagePlus,
    Plus,
    RotateCcw,
    Save,
    Settings,
    ShieldCheck,
    ShoppingBag,
    Store,
    Sunrise,
    Tag,
    Trash2,
    Truck,
    Upload,
} from 'lucide-vue-next';

const props = defineProps({
    schedule: {
        type: Object,
        required: true,
    },
    bottlePresentation: {
        type: Object,
        default: null,
    },
    bottlePresentations: {
        type: Array,
        default: () => [],
    },
    max_pending_payment_bottles: {
        type: Number,
        default: 5,
    },
    deliveryZones: {
        type: Array,
        default: () => [],
    },
});

const breadcrumbs = [
    { label: 'Administración', href: route('dashboard') },
    { label: 'Configuración general' },
];

const getInitialTab = () => {
    if (typeof window !== 'undefined') {
        const tab = new URLSearchParams(window.location.search).get('tab');
        if (['prices', 'schedule', 'debt', 'zones'].includes(tab)) return tab;
    }
    return 'prices';
};

const activeTab = ref(getInitialTab());

const selectTab = (tab) => {
    activeTab.value = tab;
    if (typeof window !== 'undefined') {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url);
    }
};

/* =========================================================================
   1. PRECIOS E IMAGEN DEL BOTELLÓN DE 20 L
   ========================================================================= */
const currentBottle = computed(() => {
    return props.bottlePresentation || props.bottlePresentations?.[0] || {
        id: 1,
        name: 'Botellón 20 Litros',
        capacity: 20.00,
        unit: 'Litros',
        formatted_capacity: '20 Litros',
        refill_price: 15.00,
        store_price: 10.00,
        new_bottle_price: 95.00,
        image_path: '/images/garrafon-20l.png',
        image_url: '/images/garrafon-20l.png',
        is_available_for_delivery: true,
        is_active: true,
    };
});

const bottleForm = useForm({
    name: currentBottle.value.name || 'Botellón 20 Litros',
    refill_price: currentBottle.value.refill_price ?? '',
    store_price: currentBottle.value.store_price ?? '',
    new_bottle_price: currentBottle.value.new_bottle_price ?? '',
    image_path: currentBottle.value.image_path || '/images/garrafon-20l.png',
    image: null,
    is_available_for_delivery: Boolean(currentBottle.value.is_available_for_delivery),
});

const imagePreview = ref(currentBottle.value.image_url || currentBottle.value.image_path || '/images/garrafon-20l.png');
const fileInputRef = ref(null);

const useStandardImage = () => {
    bottleForm.image_path = '/images/garrafon-20l.png';
    bottleForm.image = null;
    imagePreview.value = '/images/garrafon-20l.png';
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
};

const triggerImageUpload = () => {
    fileInputRef.value?.click();
};

const handleImageUpload = (event) => {
    const file = event.target.files?.[0];
    if (file) {
        bottleForm.image = file;
        bottleForm.image_path = '';
        imagePreview.value = URL.createObjectURL(file);
    }
};

const resetBottleForm = () => {
    bottleForm.name = currentBottle.value.name || 'Botellón 20 Litros';
    bottleForm.refill_price = currentBottle.value.refill_price ?? '';
    bottleForm.store_price = currentBottle.value.store_price ?? '';
    bottleForm.new_bottle_price = currentBottle.value.new_bottle_price ?? '';
    bottleForm.image_path = currentBottle.value.image_path || '/images/garrafon-20l.png';
    bottleForm.image = null;
    bottleForm.is_available_for_delivery = Boolean(currentBottle.value.is_available_for_delivery);
    bottleForm.clearErrors();
    imagePreview.value = currentBottle.value.image_url || currentBottle.value.image_path || '/images/garrafon-20l.png';
    if (fileInputRef.value) {
        fileInputRef.value.value = '';
    }
};

const submitBottleForm = () => {
    if (bottleForm.processing) return;
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            bottleForm.image = null;
            bottleForm.image_path = currentBottle.value.image_path || '/images/garrafon-20l.png';
            imagePreview.value = currentBottle.value.image_url || currentBottle.value.image_path || '/images/garrafon-20l.png';
            if (fileInputRef.value) {
                fileInputRef.value.value = '';
            }
        },
        onError: () => {
            toastError('Revisa los precios o la imagen antes de guardar.');
        },
    };

    if (bottleForm.image) {
        bottleForm
            .transform((data) => ({ ...data, _method: 'PUT' }))
            .post(route('admin.settings.bottle-presentations.update', currentBottle.value.id), options);
    } else {
        bottleForm.put(route('admin.settings.bottle-presentations.update', currentBottle.value.id), options);
    }
};

const isPriceFormDirty = computed(() => {
    const origRefill = currentBottle.value.refill_price !== null && currentBottle.value.refill_price !== undefined ? String(currentBottle.value.refill_price) : '';
    const origStore = currentBottle.value.store_price !== null && currentBottle.value.store_price !== undefined ? String(currentBottle.value.store_price) : '';
    const origNew = currentBottle.value.new_bottle_price !== null && currentBottle.value.new_bottle_price !== undefined ? String(currentBottle.value.new_bottle_price) : '';
    const origDelivery = Boolean(currentBottle.value.is_available_for_delivery);
    const origImg = currentBottle.value.image_path || '/images/garrafon-20l.png';

    return (
        String(bottleForm.refill_price ?? '') !== origRefill ||
        String(bottleForm.store_price ?? '') !== origStore ||
        String(bottleForm.new_bottle_price ?? '') !== origNew ||
        Boolean(bottleForm.is_available_for_delivery) !== origDelivery ||
        Boolean(bottleForm.image) ||
        (Boolean(bottleForm.image_path) && bottleForm.image_path !== origImg)
    );
});

/* =========================================================================
   2. HORARIO DE LA SUCURSAL
   ========================================================================= */
const scheduleForm = useForm({
    opening_time: props.schedule.opening_time || '08:00',
    break_start_time: props.schedule.break_start_time || '13:00',
    break_end_time: props.schedule.break_end_time || '15:00',
    closing_time: props.schedule.closing_time || '19:00',
    order_cutoff_advance_minutes: props.schedule.order_cutoff_advance_minutes ?? 60,
});

const cutoffQuickOptions = [30, 45, 60, 90];

const timeToMinutes = (timeStr) => {
    if (!timeStr || typeof timeStr !== 'string' || !timeStr.includes(':')) return null;
    const [h, m] = timeStr.split(':').map((v) => parseInt(v, 10));
    if (isNaN(h) || isNaN(m)) return null;
    return h * 60 + m;
};

const minutesToTime = (totalMinutes) => {
    if (totalMinutes === null || isNaN(totalMinutes)) return '--:--';
    const normalized = Math.max(0, totalMinutes);
    const h = Math.floor(normalized / 60);
    const m = normalized % 60;
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
};

const formatDuration = (minutes) => {
    if (!minutes || minutes <= 0) return '0 min';
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;
    if (h > 0 && m > 0) return `${h} h ${m} min`;
    if (h > 0) return `${h} h`;
    return `${m} min`;
};

const scheduleAnalysis = computed(() => {
    const openMin = timeToMinutes(scheduleForm.opening_time);
    const breakStartMin = timeToMinutes(scheduleForm.break_start_time);
    const breakEndMin = timeToMinutes(scheduleForm.break_end_time);
    const closeMin = timeToMinutes(scheduleForm.closing_time);
    const advance = parseInt(scheduleForm.order_cutoff_advance_minutes, 10);

    const errors = {};

    if (openMin === null) errors.opening_time = 'La hora de apertura es requerida.';
    if (breakStartMin === null) errors.break_start_time = 'El inicio del descanso es requerido.';
    if (breakEndMin === null) errors.break_end_time = 'El fin del descanso es requerido.';
    if (closeMin === null) errors.closing_time = 'La hora de cierre es requerida.';
    if (isNaN(advance) || advance < 0) errors.order_cutoff_advance_minutes = 'La anticipación debe ser mayor o igual a 0.';

    if (Object.keys(errors).length > 0) {
        return { isValid: false, errors, cutoffTime: '--:--', segments: [] };
    }

    if (openMin >= breakStartMin) {
        errors.break_start_time = 'El descanso debe iniciar después de la apertura.';
    }
    if (breakStartMin >= breakEndMin) {
        errors.break_end_time = 'El fin del descanso debe ser posterior a su inicio.';
    }
    if (breakEndMin >= closeMin) {
        errors.closing_time = 'El cierre debe ser posterior al fin del descanso.';
    }

    const cutoffMin = closeMin - advance;
    const cutoffTime = minutesToTime(cutoffMin);

    if (cutoffMin <= breakEndMin) {
        errors.order_cutoff_advance_minutes = `La hora límite (${cutoffTime}) debe ser posterior al fin del descanso (${scheduleForm.break_end_time}).`;
    }

    const isValid = Object.keys(errors).length === 0;
    const totalSpan = Math.max(1, closeMin - openMin);
    const morningDuration = Math.max(0, breakStartMin - openMin);
    const breakDuration = Math.max(0, breakEndMin - breakStartMin);
    const afternoonOrderDuration = Math.max(0, cutoffMin - breakEndMin);
    const prepTailDuration = Math.max(0, closeMin - cutoffMin);

    return {
        isValid,
        errors,
        cutoffTime,
        breakDurationText: formatDuration(breakDuration),
        segments: isValid
            ? [
                  {
                      key: 'morning',
                      label: 'Mañana',
                      pct: (morningDuration / totalSpan) * 100,
                      colorClass: 'bg-[#598FEF]',
                  },
                  {
                      key: 'break',
                      label: 'Descanso',
                      pct: (breakDuration / totalSpan) * 100,
                      colorClass: 'bg-[#FA9B13]',
                  },
                  {
                      key: 'afternoon',
                      label: 'Pedidos tarde',
                      pct: (afternoonOrderDuration / totalSpan) * 100,
                      colorClass: 'bg-[#4BAF58]',
                  },
                  {
                      key: 'prep',
                      label: 'Solo entregas',
                      pct: (prepTailDuration / totalSpan) * 100,
                      colorClass: 'bg-[#5F5DC4]',
                  },
              ].filter((s) => s.pct > 0)
            : [],
    };
});

const isScheduleFormDirty = computed(() => {
    return (
        scheduleForm.opening_time !== (props.schedule.opening_time || '08:00') ||
        scheduleForm.break_start_time !== (props.schedule.break_start_time || '13:00') ||
        scheduleForm.break_end_time !== (props.schedule.break_end_time || '15:00') ||
        scheduleForm.closing_time !== (props.schedule.closing_time || '19:00') ||
        Number(scheduleForm.order_cutoff_advance_minutes) !== Number(props.schedule.order_cutoff_advance_minutes ?? 60)
    );
});

const resetScheduleForm = () => {
    scheduleForm.opening_time = props.schedule.opening_time || '08:00';
    scheduleForm.break_start_time = props.schedule.break_start_time || '13:00';
    scheduleForm.break_end_time = props.schedule.break_end_time || '15:00';
    scheduleForm.closing_time = props.schedule.closing_time || '19:00';
    scheduleForm.order_cutoff_advance_minutes = props.schedule.order_cutoff_advance_minutes ?? 60;
    scheduleForm.clearErrors();
};

const submitSchedule = () => {
    if (scheduleForm.processing) return;
    scheduleForm.put(route('admin.settings.schedule.update'), {
        preserveScroll: true,
        onError: () => {
            toastError('Verifica las horas ingresadas antes de guardar.');
        },
    });
};

/* =========================================================================
   3. LÍMITE DE FIADO
   ========================================================================= */
const debtLimitForm = useForm({
    max_pending_payment_bottles: props.max_pending_payment_bottles ?? 5,
});

const debtQuickOptions = [0, 3, 5, 8, 10];

const adjustDebtLimit = (delta) => {
    const current = parseInt(debtLimitForm.max_pending_payment_bottles, 10) || 0;
    debtLimitForm.max_pending_payment_bottles = Math.max(0, current + delta);
};

const isDebtFormDirty = computed(() => {
    return Number(debtLimitForm.max_pending_payment_bottles) !== Number(props.max_pending_payment_bottles ?? 5);
});

const debtPolicyMeta = computed(() => {
    const val = parseInt(debtLimitForm.max_pending_payment_bottles, 10);
    if (isNaN(val) || val <= 0) {
        return {
            label: 'Contado estricto',
            badgeClass: 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]',
            boxClass: 'bg-[#FDECF2]/55 border-[#F9C4D6]',
            description: 'Todo pedido se cobra al entregar; sin adeudos permitidos.',
        };
    }
    if (val <= 3) {
        return {
            label: 'Conservador',
            badgeClass: 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]',
            boxClass: 'bg-[#FFEED1]/60 border-[#F3DFC2]',
            description: `Hasta ${val} ${val === 1 ? 'botellón fiado' : 'botellones fiados'} por domicilio.`,
        };
    }
    if (val <= 6) {
        return {
            label: 'Estándar',
            badgeClass: 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]',
            boxClass: 'bg-[#EEF8EF]/65 border-[#CBE6CF]',
            description: `Hasta ${val} botellones pendientes por cliente sin frenar entregas.`,
        };
    }
    return {
        label: 'Amplio',
        badgeClass: 'bg-[#EEF4FE] text-[#3B76DF] border-[#C5DAFC]',
        boxClass: 'bg-[#EEF4FE]/70 border-[#C5DAFC]',
        description: `Tope extendido de ${val} botellones pendientes para alto consumo.`,
    };
});

const resetDebtLimitForm = () => {
    debtLimitForm.max_pending_payment_bottles = props.max_pending_payment_bottles ?? 5;
    debtLimitForm.clearErrors();
};

const submitDebtLimit = () => {
    if (debtLimitForm.processing) return;
    debtLimitForm.put(route('admin.settings.debt-limit.update'), {
        preserveScroll: true,
        onError: () => {
            toastError('Ingresa un número válido igual o mayor a 0.');
        },
    });
};

/* =========================================================================
   4. ZONAS DISPONIBLES DE ENTREGA (4 BASE EDITABLES + PERSONALIZADAS)
   ========================================================================= */
const zoneColorSwatches = ['#598FEF', '#4BAF58', '#5F5DC4', '#FA9B13', '#F45288', '#089D9B'];

const cloneZones = (list) => (list || []).map((z) => ({
    key: z.key,
    name: z.name,
    color: z.color || '#598FEF',
    is_active: Boolean(z.is_active),
    is_base: Boolean(z.is_base),
    usage_count: Number(z.usage_count || 0),
}));

const zonesForm = useForm({
    zones: cloneZones(props.deliveryZones),
});

const newZoneName = ref('');
const newZoneColor = ref('#598FEF');

const addZone = () => {
    const cleanName = newZoneName.value.trim();
    if (cleanName.length < 2) {
        toastError('Escribe un nombre de al menos 2 caracteres para la nueva zona.');
        return;
    }
    const exists = zonesForm.zones.some((z) => z.name.trim().toLowerCase() === cleanName.toLowerCase());
    if (exists) {
        toastError('Ya existe una zona con ese nombre.');
        return;
    }

    zonesForm.zones.push({
        key: '',
        name: cleanName.slice(0, 60),
        color: newZoneColor.value || '#598FEF',
        is_active: true,
        is_base: false,
        usage_count: 0,
    });
    newZoneName.value = '';
};

const cycleZoneColor = (zoneItem) => {
    const idx = zoneColorSwatches.indexOf(zoneItem.color);
    zoneItem.color = zoneColorSwatches[(idx + 1) % zoneColorSwatches.length];
};

const removeZone = (index) => {
    const z = zonesForm.zones[index];
    if (!z || z.is_base) return;
    if ((z.usage_count || 0) > 0) {
        toastError(`"${z.name}" tiene ${z.usage_count} domicilio(s) asignados. Paúsala en lugar de eliminarla.`);
        return;
    }
    zonesForm.zones.splice(index, 1);
};

const resetZonesForm = () => {
    zonesForm.zones = cloneZones(props.deliveryZones);
    zonesForm.clearErrors();
};

const activeZonesCount = computed(() => zonesForm.zones.filter((z) => z.is_active).length);

const isZonesFormDirty = computed(() => {
    const orig = props.deliveryZones || [];
    if (zonesForm.zones.length !== orig.length) return true;
    return zonesForm.zones.some((z, i) => {
        const o = orig[i];
        return !o || z.name !== o.name || z.color !== o.color || Boolean(z.is_active) !== Boolean(o.is_active);
    });
});

const submitZones = () => {
    if (zonesForm.processing) return;
    zonesForm.put(route('admin.settings.zones.update'), {
        preserveScroll: true,
        onError: () => {
            toastError('Revisa los nombres de las zonas antes de guardar.');
        },
    });
};

watch(
    () => props.deliveryZones,
    (next) => {
        if (Array.isArray(next)) {
            zonesForm.zones = cloneZones(next);
        }
    },
    { deep: true }
);

watch(
    () => props.schedule,
    (next) => {
        if (!next) return;
        scheduleForm.opening_time = next.opening_time || '08:00';
        scheduleForm.break_start_time = next.break_start_time || '13:00';
        scheduleForm.break_end_time = next.break_end_time || '15:00';
        scheduleForm.closing_time = next.closing_time || '19:00';
        scheduleForm.order_cutoff_advance_minutes = next.order_cutoff_advance_minutes ?? 60;
    },
    { deep: true }
);

watch(
    () => props.max_pending_payment_bottles,
    (next) => {
        debtLimitForm.max_pending_payment_bottles = next ?? 5;
    }
);

const formatCurrency = (val) => {
    if (val === null || val === undefined || val === '') return null;
    const num = parseFloat(val);
    if (isNaN(num)) return null;
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(num);
};
</script>

<template>
    <Head title="Configuración" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Configuración general"
                subtitle="Administra tarifas de 20 L, horario operativo, límite de fiado y zonas de entrega."
                :icon-component="Settings"
                accent="magenta"
                compact-mobile
                :breadcrumbs="breadcrumbs"
            />
        </template>

        <div class="py-6 sm:py-8">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-6 font-sans antialiased text-[#1E1545]">
                <!-- Selector de secciones limpio -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5" role="tablist" aria-label="Secciones de configuración">
                    <!-- Tab 1: Precios (Azul) -->
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'prices'"
                        @click="selectTab('prices')"
                        class="group text-left p-4 rounded-2xl bg-white border transition-all duration-150 cursor-pointer flex items-center gap-3.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#598FEF]/40"
                        :class="activeTab === 'prices'
                            ? 'border-[#598FEF] ring-2 ring-[#598FEF]/15 shadow-[0_6px_18px_-8px_rgba(89,143,239,0.28)]'
                            : 'border-[#E6E4F0] hover:border-[#BFD5FB] shadow-[0_2px_8px_-6px_rgba(30,21,69,0.06)]'"
                    >
                        <div
                            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors duration-150"
                            :class="activeTab === 'prices' ? 'bg-[#598FEF] text-white' : 'bg-[#EEF4FE] text-[#598FEF] group-hover:bg-[#E1ECFD]'"
                        >
                            <Tag class="w-4 h-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-[13.5px] font-bold text-[#1E1545] truncate">
                                    Tarifas y 20 L
                                </h2>
                                <span v-if="isPriceFormDirty" class="w-2 h-2 rounded-full bg-[#FA9B13] shrink-0" title="Cambios sin guardar" />
                            </div>
                            <p class="text-xs text-[#7D7890] tabular-nums truncate mt-0.5">
                                {{ formatCurrency(bottleForm.store_price) || '—' }} planta · {{ formatCurrency(bottleForm.refill_price) || '—' }} ruta
                            </p>
                        </div>
                    </button>

                    <!-- Tab 2: Horarios (Índigo) -->
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'schedule'"
                        @click="selectTab('schedule')"
                        class="group text-left p-4 rounded-2xl bg-white border transition-all duration-150 cursor-pointer flex items-center gap-3.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#5F5DC4]/40"
                        :class="activeTab === 'schedule'
                            ? 'border-[#5F5DC4] ring-2 ring-[#5F5DC4]/15 shadow-[0_6px_18px_-8px_rgba(95,93,196,0.28)]'
                            : 'border-[#E6E4F0] hover:border-[#CCCBF0] shadow-[0_2px_8px_-6px_rgba(30,21,69,0.06)]'"
                    >
                        <div
                            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors duration-150"
                            :class="activeTab === 'schedule' ? 'bg-[#5F5DC4] text-white' : 'bg-[#ECECFB] text-[#5F5DC4] group-hover:bg-[#E2E0F9]'"
                        >
                            <Clock class="w-4 h-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-[13.5px] font-bold text-[#1E1545] truncate">
                                    Horario
                                </h2>
                                <span v-if="isScheduleFormDirty" class="w-2 h-2 rounded-full bg-[#FA9B13] shrink-0" title="Cambios sin guardar" />
                            </div>
                            <p class="text-xs text-[#7D7890] tabular-nums truncate mt-0.5">
                                {{ scheduleForm.opening_time }} – {{ scheduleForm.closing_time }} · Corte {{ scheduleAnalysis.cutoffTime }}
                            </p>
                        </div>
                    </button>

                    <!-- Tab 3: Fiado (Turquesa) -->
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'debt'"
                        @click="selectTab('debt')"
                        class="group text-left p-4 rounded-2xl bg-white border transition-all duration-150 cursor-pointer flex items-center gap-3.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#089D9B]/40"
                        :class="activeTab === 'debt'
                            ? 'border-[#089D9B] ring-2 ring-[#089D9B]/15 shadow-[0_6px_18px_-8px_rgba(8,157,155,0.28)]'
                            : 'border-[#E6E4F0] hover:border-[#A9E3E2] shadow-[0_2px_8px_-6px_rgba(30,21,69,0.06)]'"
                    >
                        <div
                            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors duration-150"
                            :class="activeTab === 'debt' ? 'bg-[#089D9B] text-white' : 'bg-[#DCF6F6] text-[#089D9B] group-hover:bg-[#CCF0F0]'"
                        >
                            <ShieldCheck class="w-4 h-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-[13.5px] font-bold text-[#1E1545] truncate">
                                    Límite de fiado
                                </h2>
                                <span v-if="isDebtFormDirty" class="w-2 h-2 rounded-full bg-[#FA9B13] shrink-0" title="Cambios sin guardar" />
                            </div>
                            <p class="text-xs text-[#7D7890] tabular-nums truncate mt-0.5">
                                Máximo {{ debtLimitForm.max_pending_payment_bottles }} {{ Number(debtLimitForm.max_pending_payment_bottles) === 1 ? 'botellón' : 'botellones' }}
                            </p>
                        </div>
                    </button>

                    <!-- Tab 4: Zonas (Rosa) -->
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'zones'"
                        @click="selectTab('zones')"
                        class="group text-left p-4 rounded-2xl bg-white border transition-all duration-150 cursor-pointer flex items-center gap-3.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#F45288]/40"
                        :class="activeTab === 'zones'
                            ? 'border-[#F45288] ring-2 ring-[#F45288]/15 shadow-[0_6px_18px_-8px_rgba(244,82,136,0.28)]'
                            : 'border-[#E6E4F0] hover:border-[#F8BED2] shadow-[0_2px_8px_-6px_rgba(30,21,69,0.06)]'"
                    >
                        <div
                            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 transition-colors duration-150"
                            :class="activeTab === 'zones' ? 'bg-[#F45288] text-white' : 'bg-[#FDECF2] text-[#F45288] group-hover:bg-[#FADBE7]'"
                        >
                            <MapPin class="w-4 h-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-[13.5px] font-bold text-[#1E1545] truncate">
                                    Zonas
                                </h2>
                                <span v-if="isZonesFormDirty" class="w-2 h-2 rounded-full bg-[#FA9B13] shrink-0" title="Cambios sin guardar" />
                            </div>
                            <p class="text-xs text-[#7D7890] tabular-nums truncate mt-0.5">
                                {{ activeZonesCount }} de {{ zonesForm.zones.length }} activas
                            </p>
                        </div>
                    </button>
                </div>

                <!-- ========================================================================= -->
                <!-- 1. TARIFAS Y PRODUCTO 20 L                                                -->
                <!-- ========================================================================= -->
                <div v-if="activeTab === 'prices'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Formulario principal -->
                    <form
                        @submit.prevent="submitBottleForm"
                        class="lg:col-span-8 bg-white border border-[#E6E4F0] rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden"
                    >
                        <div class="px-5 sm:px-6 py-4 border-b border-[#F0EEF7] flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                <Tag class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-[#1E1545]">
                                    Tarifas y presentación
                                </h3>
                                <p class="text-xs text-[#7D7890] mt-0.5">
                                    Define los precios del garrafón de 20 L, modalidad de entrega e imagen pública.
                                </p>
                            </div>
                        </div>

                        <div class="p-5 sm:p-6 space-y-5">
                            <!-- Precios -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                    <label for="store_price" class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#6B677C] mb-2">
                                        <Store class="w-3.5 h-3.5 text-[#4BAF58]" />
                                        <span>En planta</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#4BAF58] text-sm font-bold">$</span>
                                        <TextInput
                                            id="store_price"
                                            v-model="bottleForm.store_price"
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            class="no-spinners w-full pl-7 pr-12 text-sm font-bold text-[#1E1545] tabular-nums bg-white border-[#E4E1EE] focus:border-[#4BAF58] focus:ring-2 focus:ring-[#4BAF58]/20 rounded-xl min-h-[42px] transition duration-150"
                                            placeholder="10.00"
                                            required
                                        />
                                        <span class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#8A859D] text-[11px] font-semibold">MXN</span>
                                    </div>
                                    <InputError :message="bottleForm.errors.store_price" class="mt-1.5" />
                                </div>

                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                    <label for="refill_price" class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#6B677C] mb-2">
                                        <Truck class="w-3.5 h-3.5 text-[#598FEF]" />
                                        <span>A domicilio</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#598FEF] text-sm font-bold">$</span>
                                        <TextInput
                                            id="refill_price"
                                            v-model="bottleForm.refill_price"
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            class="no-spinners w-full pl-7 pr-12 text-sm font-bold text-[#1E1545] tabular-nums bg-white border-[#E4E1EE] focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20 rounded-xl min-h-[42px] transition duration-150"
                                            placeholder="15.00"
                                            required
                                        />
                                        <span class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#8A859D] text-[11px] font-semibold">MXN</span>
                                    </div>
                                    <InputError :message="bottleForm.errors.refill_price" class="mt-1.5" />
                                </div>

                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                    <label for="new_bottle_price" class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#6B677C] mb-2">
                                        <PackagePlus class="w-3.5 h-3.5 text-[#F45288]" />
                                        <span>Envase nuevo</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#F45288] text-sm font-bold">$</span>
                                        <TextInput
                                            id="new_bottle_price"
                                            v-model="bottleForm.new_bottle_price"
                                            type="number"
                                            step="0.01"
                                            min="0.01"
                                            class="no-spinners w-full pl-7 pr-12 text-sm font-bold text-[#1E1545] tabular-nums bg-white border-[#E4E1EE] focus:border-[#F45288] focus:ring-2 focus:ring-[#F45288]/20 rounded-xl min-h-[42px] transition duration-150"
                                            placeholder="95.00"
                                        />
                                        <span class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-[#8A859D] text-[11px] font-semibold">MXN</span>
                                    </div>
                                    <InputError :message="bottleForm.errors.new_bottle_price" class="mt-1.5" />
                                </div>
                            </div>

                            <!-- Entrega a domicilio -->
                            <div
                                class="px-4 py-3.5 rounded-xl border transition-colors duration-150 flex items-center justify-between gap-4"
                                :class="bottleForm.is_available_for_delivery ? 'bg-[#EEF8EF]/70 border-[#CBE6CF]' : 'bg-[#FDECF2]/60 border-[#F9C4D6]'"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div
                                        class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                                        :class="bottleForm.is_available_for_delivery ? 'bg-white text-[#4BAF58] border border-[#CBE6CF]' : 'bg-white text-[#F45288] border border-[#F9C4D6]'"
                                    >
                                        <Truck class="w-4 h-4" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-[#1E1545]">
                                            Entrega a domicilio
                                        </p>
                                        <p class="text-xs text-[#6B677C] mt-0.5">
                                            {{ bottleForm.is_available_for_delivery ? 'Disponible para pedidos en ruta y planta.' : 'Pausada — solo recargas en sucursal.' }}
                                        </p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    role="switch"
                                    :aria-checked="bottleForm.is_available_for_delivery"
                                    @click="bottleForm.is_available_for_delivery = !bottleForm.is_available_for_delivery"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#4BAF58]/40"
                                    :class="bottleForm.is_available_for_delivery ? 'bg-[#4BAF58]' : 'bg-[#D3CFE2]'"
                                    title="Alternar disponibilidad a domicilio"
                                >
                                    <span
                                        class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition duration-200"
                                        :class="bottleForm.is_available_for_delivery ? 'translate-x-5' : 'translate-x-0'"
                                    />
                                </button>
                            </div>

                            <!-- Imagen pública -->
                            <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-4 flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <p class="text-xs font-bold text-[#1E1545]">Imagen pública</p>
                                    <p class="text-xs text-[#7D7890] mt-0.5">Mostrada en catálogo y pedidos de clientes.</p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        @click="useStandardImage"
                                        class="px-3.5 py-2 rounded-xl text-xs font-semibold border transition duration-150 cursor-pointer inline-flex items-center gap-1.5 min-h-[38px]"
                                        :class="bottleForm.image_path === '/images/garrafon-20l.png' && !bottleForm.image
                                            ? 'bg-[#ECECFB] text-[#5F5DC4] border-[#DCD9F4]'
                                            : 'bg-white text-[#6B677C] border-[#E4E1EE] hover:bg-[#F4F3F8] hover:text-[#1E1545]'"
                                    >
                                        <ImageIcon class="w-3.5 h-3.5" />
                                        Estándar
                                    </button>

                                    <button
                                        type="button"
                                        @click="triggerImageUpload"
                                        class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-[#E4E1EE] bg-white hover:bg-[#FDECF2] hover:border-[#F9C4D6] hover:text-[#C93266] text-[#1E1545] cursor-pointer min-h-[38px] transition duration-150 inline-flex items-center gap-1.5"
                                    >
                                        <Upload class="w-3.5 h-3.5 text-[#F45288]" />
                                        Subir imagen
                                    </button>

                                    <input
                                        ref="fileInputRef"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp,image/svg+xml"
                                        @change="handleImageUpload"
                                        class="hidden"
                                    />
                                </div>
                                <InputError :message="bottleForm.errors.image || bottleForm.errors.image_path" class="w-full" />
                            </div>
                        </div>

                        <!-- Pie -->
                        <div class="px-5 sm:px-6 py-3.5 bg-[#F8F7FC] border-t border-[#F0EEF7] flex flex-wrap items-center justify-between gap-3">
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border"
                                :class="isPriceFormDirty
                                    ? 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]'
                                    : 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]'"
                            >
                                <span v-if="isPriceFormDirty" class="w-1.5 h-1.5 rounded-full bg-[#FA9B13]" />
                                <CheckCircle2 v-else class="w-3.5 h-3.5" />
                                {{ isPriceFormDirty ? 'Cambios sin guardar' : 'Tarifas al día' }}
                            </span>

                            <div class="flex items-center gap-2">
                                <button
                                    v-if="isPriceFormDirty"
                                    type="button"
                                    @click="resetBottleForm"
                                    class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-[#E4E1EE] bg-white text-[#6B677C] hover:text-[#1E1545] hover:bg-[#ECEAF3] transition duration-150 cursor-pointer inline-flex items-center gap-1.5 min-h-[38px]"
                                >
                                    <RotateCcw class="w-3.5 h-3.5" />
                                    Restablecer
                                </button>

                                <button
                                    type="submit"
                                    :disabled="bottleForm.processing"
                                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-white bg-[#4BAF58] hover:bg-[#3D9B4A] disabled:opacity-60 transition duration-150 cursor-pointer inline-flex items-center gap-2 min-h-[38px] shadow-sm"
                                >
                                    <Save class="w-3.5 h-3.5" />
                                    {{ bottleForm.processing ? 'Guardando...' : 'Guardar tarifas' }}
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Ficha compacta 20 L -->
                    <div class="lg:col-span-4 bg-white border border-[#E6E4F0] rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#ECECFB] text-[#5F5DC4] flex items-center justify-center shrink-0">
                                    <ImageIcon class="w-4 h-4" />
                                </div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Vista previa</h3>
                            </div>
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                :class="bottleForm.is_available_for_delivery
                                    ? 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]'
                                    : 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]'"
                            >
                                <span
                                    class="w-1.5 h-1.5 rounded-full"
                                    :class="bottleForm.is_available_for_delivery ? 'bg-[#4BAF58]' : 'bg-[#F45288]'"
                                />
                                {{ bottleForm.is_available_for_delivery ? 'Planta y domicilio' : 'Solo planta' }}
                            </span>
                        </div>

                        <div class="bg-[#F8F7FC] border-b border-[#F0EEF7] px-6 py-6 flex flex-col items-center text-center">
                            <div class="w-28 h-28 rounded-full bg-white border border-[#E4E1EE] flex items-center justify-center p-3 shadow-sm">
                                <img :src="imagePreview" alt="Botellón 20 L" class="max-h-full max-w-full object-contain" />
                            </div>

                            <h4 class="mt-3.5 text-base font-bold text-[#1E1545] tracking-tight">
                                Botellón de 20 L
                            </h4>
                            <p class="text-[11px] text-[#7D7890] mt-0.5">
                                Presentación activa en catálogo
                            </p>
                        </div>

                        <div class="p-4 space-y-2.5">
                            <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] px-3.5 py-2.5 flex items-center justify-between text-xs">
                                <span class="inline-flex items-center gap-2 font-semibold text-[#6B677C]">
                                    <span class="w-2 h-2 rounded-full bg-[#4BAF58]" />
                                    En planta
                                </span>
                                <span class="text-sm font-bold text-[#2F7D39] tabular-nums">{{ formatCurrency(bottleForm.store_price) || '—' }}</span>
                            </div>
                            <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] px-3.5 py-2.5 flex items-center justify-between text-xs">
                                <span class="inline-flex items-center gap-2 font-semibold text-[#6B677C]">
                                    <span class="w-2 h-2 rounded-full bg-[#598FEF]" />
                                    A domicilio
                                </span>
                                <span class="text-sm font-bold text-[#3B76DF] tabular-nums">{{ formatCurrency(bottleForm.refill_price) || '—' }}</span>
                            </div>
                            <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] px-3.5 py-2.5 flex items-center justify-between text-xs">
                                <span class="inline-flex items-center gap-2 font-semibold text-[#6B677C]">
                                    <span class="w-2 h-2 rounded-full bg-[#F45288]" />
                                    Envase nuevo
                                </span>
                                <span class="text-sm font-bold text-[#C93266] tabular-nums">{{ formatCurrency(bottleForm.new_bottle_price) || '—' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- 2. HORARIO DE LA SUCURSAL                                                 -->
                <!-- ========================================================================= -->
                <div v-if="activeTab === 'schedule'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Editor -->
                    <form
                        @submit.prevent="submitSchedule"
                        class="lg:col-span-7 bg-white border border-[#E6E4F0] rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden"
                    >
                        <div class="px-5 sm:px-6 py-4 border-b border-[#F0EEF7] flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#ECECFB] text-[#5F5DC4] flex items-center justify-center shrink-0">
                                <Clock class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-[#1E1545]">
                                    Horario operativo
                                </h3>
                                <p class="text-xs text-[#7D7890] mt-0.5">
                                    Configura la jornada de atención, horario de descanso y corte para pedidos.
                                </p>
                            </div>
                        </div>

                        <div class="p-5 sm:p-6 space-y-5">
                            <!-- Apertura y cierre -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                    <label for="opening_time" class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#6B677C] mb-2">
                                        <Sunrise class="w-3.5 h-3.5 text-[#FA9B13]" />
                                        <span>Apertura</span>
                                    </label>
                                    <TextInput
                                        id="opening_time"
                                        v-model="scheduleForm.opening_time"
                                        type="time"
                                        class="w-full text-sm font-bold text-[#1E1545] tabular-nums bg-white border-[#E4E1EE] focus:border-[#5F5DC4] focus:ring-2 focus:ring-[#5F5DC4]/20 rounded-xl min-h-[42px] transition duration-150"
                                        required
                                    />
                                    <InputError :message="scheduleForm.errors.opening_time || scheduleAnalysis.errors.opening_time" class="mt-1.5" />
                                </div>

                                <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                    <label for="closing_time" class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-[#6B677C] mb-2">
                                        <Moon class="w-3.5 h-3.5 text-[#5F5DC4]" />
                                        <span>Cierre</span>
                                    </label>
                                    <TextInput
                                        id="closing_time"
                                        v-model="scheduleForm.closing_time"
                                        type="time"
                                        class="w-full text-sm font-bold text-[#1E1545] tabular-nums bg-white border-[#E4E1EE] focus:border-[#5F5DC4] focus:ring-2 focus:ring-[#5F5DC4]/20 rounded-xl min-h-[42px] transition duration-150"
                                        required
                                    />
                                    <InputError :message="scheduleForm.errors.closing_time || scheduleAnalysis.errors.closing_time" class="mt-1.5" />
                                </div>
                            </div>

                            <!-- Descanso -->
                            <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-4 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#1E1545]">
                                        <Coffee class="w-3.5 h-3.5 text-[#F45288]" />
                                        <span>Descanso</span>
                                    </span>
                                    <span v-if="scheduleAnalysis.isValid" class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-[#FDECF2] border border-[#F9C4D6] text-[#C93266] tabular-nums">
                                        {{ scheduleAnalysis.breakDurationText }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="break_start_time" class="block text-xs font-semibold text-[#6B677C] mb-1.5">Inicio</label>
                                        <TextInput
                                            id="break_start_time"
                                            v-model="scheduleForm.break_start_time"
                                            type="time"
                                            class="w-full text-sm font-bold text-[#1E1545] tabular-nums bg-white border-[#E4E1EE] focus:border-[#F45288] focus:ring-2 focus:ring-[#F45288]/20 rounded-xl min-h-[42px] transition duration-150"
                                            required
                                        />
                                        <InputError :message="scheduleForm.errors.break_start_time || scheduleAnalysis.errors.break_start_time" class="mt-1" />
                                    </div>

                                    <div>
                                        <label for="break_end_time" class="block text-xs font-semibold text-[#6B677C] mb-1.5">Fin</label>
                                        <TextInput
                                            id="break_end_time"
                                            v-model="scheduleForm.break_end_time"
                                            type="time"
                                            class="w-full text-sm font-bold text-[#1E1545] tabular-nums bg-white border-[#E4E1EE] focus:border-[#F45288] focus:ring-2 focus:ring-[#F45288]/20 rounded-xl min-h-[42px] transition duration-150"
                                            required
                                        />
                                        <InputError :message="scheduleForm.errors.break_end_time || scheduleAnalysis.errors.break_end_time" class="mt-1" />
                                    </div>
                                </div>
                            </div>

                            <!-- Corte de pedidos -->
                            <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-4 space-y-3">
                                <label for="order_cutoff_advance_minutes" class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#1E1545]">
                                    <ShoppingBag class="w-3.5 h-3.5 text-[#4BAF58]" />
                                    <span>Corte antes del cierre</span>
                                </label>

                                <div class="flex flex-wrap items-center gap-2.5">
                                    <div class="relative w-32">
                                        <TextInput
                                            id="order_cutoff_advance_minutes"
                                            v-model="scheduleForm.order_cutoff_advance_minutes"
                                            type="number"
                                            min="0"
                                            max="1440"
                                            class="no-spinners w-full pl-3.5 pr-11 text-sm font-bold text-[#1E1545] tabular-nums bg-white border-[#E4E1EE] focus:border-[#5F5DC4] focus:ring-2 focus:ring-[#5F5DC4]/20 rounded-xl min-h-[42px] transition duration-150"
                                            required
                                        />
                                        <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-[#7D7890] text-xs font-semibold">min</span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button
                                            v-for="mins in cutoffQuickOptions"
                                            :key="mins"
                                            type="button"
                                            @click="scheduleForm.order_cutoff_advance_minutes = mins"
                                            class="px-3 py-2 rounded-xl text-xs font-semibold border transition duration-150 cursor-pointer"
                                            :class="Number(scheduleForm.order_cutoff_advance_minutes) === mins
                                                ? 'bg-[#5F5DC4] text-white border-[#5F5DC4] shadow-sm'
                                                : 'bg-white text-[#6B677C] border-[#E4E1EE] hover:bg-[#ECECFB]/60 hover:border-[#DCD9F4] hover:text-[#5F5DC4]'"
                                        >
                                            {{ mins }} min
                                        </button>
                                    </div>
                                </div>
                                <InputError :message="scheduleForm.errors.order_cutoff_advance_minutes || scheduleAnalysis.errors.order_cutoff_advance_minutes" />
                            </div>
                        </div>

                        <!-- Pie -->
                        <div class="px-5 sm:px-6 py-3.5 bg-[#F8F7FC] border-t border-[#F0EEF7] flex flex-wrap items-center justify-between gap-3">
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border"
                                :class="!scheduleAnalysis.isValid
                                    ? 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]'
                                    : (isScheduleFormDirty
                                        ? 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]'
                                        : 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]')"
                            >
                                <AlertTriangle v-if="!scheduleAnalysis.isValid" class="w-3.5 h-3.5" />
                                <span v-else-if="isScheduleFormDirty" class="w-1.5 h-1.5 rounded-full bg-[#FA9B13]" />
                                <CheckCircle2 v-else class="w-3.5 h-3.5" />
                                {{ !scheduleAnalysis.isValid ? 'Horario inválido' : (isScheduleFormDirty ? 'Cambios sin guardar' : 'Horario vigente') }}
                            </span>

                            <div class="flex items-center gap-2">
                                <button
                                    v-if="isScheduleFormDirty"
                                    type="button"
                                    @click="resetScheduleForm"
                                    class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-[#E4E1EE] bg-white text-[#6B677C] hover:text-[#1E1545] hover:bg-[#ECEAF3] transition duration-150 cursor-pointer inline-flex items-center gap-1.5 min-h-[38px]"
                                >
                                    <RotateCcw class="w-3.5 h-3.5" />
                                    Restablecer
                                </button>

                                <button
                                    type="submit"
                                    :disabled="scheduleForm.processing || !scheduleAnalysis.isValid"
                                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-white bg-[#4BAF58] hover:bg-[#3D9B4A] disabled:opacity-50 transition duration-150 cursor-pointer inline-flex items-center gap-2 min-h-[38px] shadow-sm"
                                >
                                    <Save class="w-3.5 h-3.5" />
                                    {{ scheduleForm.processing ? 'Guardando...' : 'Guardar horario' }}
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Línea de tiempo compacta -->
                    <div class="lg:col-span-5 bg-white border border-[#E6E4F0] rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-xl bg-[#EEF4FE] text-[#598FEF] flex items-center justify-center shrink-0">
                                    <ShoppingBag class="w-4 h-4" />
                                </div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Resumen de jornada</h3>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF8EF] text-[#2F7D39] border border-[#CBE6CF]">
                                Lunes a domingo
                            </span>
                        </div>

                        <div class="p-5 sm:p-6 space-y-5">
                            <div
                                v-if="!scheduleAnalysis.isValid"
                                class="bg-[#FDECF2] border border-[#F9C4D6] rounded-xl p-4 text-[#C93266] space-y-1.5 text-xs"
                            >
                                <p class="font-bold flex items-center gap-1.5">
                                    <AlertTriangle class="w-4 h-4 shrink-0" />
                                    Ajusta las franjas horarias
                                </p>
                                <ul class="list-disc list-inside space-y-0.5">
                                    <li v-for="(err, key) in scheduleAnalysis.errors" :key="key">{{ err }}</li>
                                </ul>
                            </div>

                            <template v-else>
                                <div class="p-4 rounded-xl bg-[#EEF4FE] border border-[#D4E3FD] flex items-center gap-3.5">
                                    <div class="w-10 h-10 rounded-xl bg-[#598FEF] text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <ShoppingBag class="w-4 h-4" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-[#1E1545] tabular-nums">
                                            Pedidos hasta las {{ scheduleAnalysis.cutoffTime }}
                                        </p>
                                        <p class="text-xs text-[#3B76DF] font-semibold mt-0.5">
                                            Corte {{ scheduleForm.order_cutoff_advance_minutes }} min antes del cierre
                                        </p>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <div class="flex justify-between text-[11px] font-bold text-[#6B677C] tabular-nums">
                                        <span>{{ scheduleForm.opening_time }}</span>
                                        <span>{{ scheduleForm.break_start_time }} – {{ scheduleForm.break_end_time }}</span>
                                        <span>{{ scheduleForm.closing_time }}</span>
                                    </div>

                                    <div class="h-3.5 w-full rounded-full overflow-hidden flex bg-[#F8F7FC] gap-0.5 p-0.5 border border-[#E4E1EE]">
                                        <div
                                            v-for="seg in scheduleAnalysis.segments"
                                            :key="seg.key"
                                            :style="{ width: `${seg.pct}%` }"
                                            :title="seg.label"
                                            class="h-full rounded-full transition-all duration-300"
                                            :class="seg.colorClass"
                                        />
                                    </div>

                                    <div class="grid grid-cols-2 gap-2.5 pt-1 text-xs">
                                        <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3">
                                            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-[#6B677C]">
                                                <span class="w-2 h-2 rounded-full bg-[#598FEF]" />
                                                Mañana
                                            </span>
                                            <p class="mt-1 font-bold text-[#1E1545] tabular-nums">{{ scheduleForm.opening_time }} – {{ scheduleForm.break_start_time }}</p>
                                        </div>
                                        <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3">
                                            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-[#6B677C]">
                                                <span class="w-2 h-2 rounded-full bg-[#FA9B13]" />
                                                Descanso
                                            </span>
                                            <p class="mt-1 font-bold text-[#1E1545] tabular-nums">{{ scheduleForm.break_start_time }} – {{ scheduleForm.break_end_time }}</p>
                                        </div>
                                        <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3">
                                            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-[#6B677C]">
                                                <span class="w-2 h-2 rounded-full bg-[#4BAF58]" />
                                                Pedidos tarde
                                            </span>
                                            <p class="mt-1 font-bold text-[#1E1545] tabular-nums">{{ scheduleForm.break_end_time }} – {{ scheduleAnalysis.cutoffTime }}</p>
                                        </div>
                                        <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3">
                                            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-[#6B677C]">
                                                <span class="w-2 h-2 rounded-full bg-[#5F5DC4]" />
                                                Solo entregas
                                            </span>
                                            <p class="mt-1 font-bold text-[#1E1545] tabular-nums">{{ scheduleAnalysis.cutoffTime }} – {{ scheduleForm.closing_time }}</p>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- 3. LÍMITE DE FIADO                                                        -->
                <!-- ========================================================================= -->
                <div v-if="activeTab === 'debt'" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Editor -->
                    <form
                        @submit.prevent="submitDebtLimit"
                        class="lg:col-span-7 bg-white border border-[#E6E4F0] rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden"
                    >
                        <div class="px-5 sm:px-6 py-4 border-b border-[#F0EEF7] flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#DCF6F6] text-[#089D9B] flex items-center justify-center shrink-0">
                                <ShieldCheck class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-[#1E1545]">
                                    Política de fiado
                                </h3>
                                <p class="text-xs text-[#7D7890] mt-0.5">
                                    Establece el límite máximo de botellones pendientes de pago por cliente.
                                </p>
                            </div>
                        </div>

                        <div class="p-5 sm:p-6 space-y-5">
                            <div class="space-y-3.5">
                                <label for="debt_limit" class="block text-xs font-bold uppercase tracking-wider text-[#6B677C]">
                                    Máximo de botellones pendientes por cliente
                                </label>

                                <div class="flex flex-wrap items-center gap-3">
                                    <div class="inline-flex items-center rounded-xl border border-[#EAE8F2] bg-[#F8F7FC] p-1 gap-1.5">
                                        <button
                                            type="button"
                                            @click="adjustDebtLimit(-1)"
                                            :disabled="Number(debtLimitForm.max_pending_payment_bottles) <= 0"
                                            class="w-10 h-10 rounded-lg bg-white text-[#1E1545] border border-[#E4E1EE] hover:bg-[#FDECF2] hover:text-[#C93266] hover:border-[#F9C4D6] disabled:opacity-40 transition duration-150 cursor-pointer inline-flex items-center justify-center"
                                            title="Disminuir en 1"
                                        >
                                            <Minus class="w-4 h-4" />
                                        </button>

                                        <TextInput
                                            id="debt_limit"
                                            v-model="debtLimitForm.max_pending_payment_bottles"
                                            type="number"
                                            min="0"
                                            class="no-spinners w-24 text-center text-lg font-extrabold text-[#1E1545] tabular-nums bg-white border-[#E4E1EE] focus:border-[#089D9B] focus:ring-2 focus:ring-[#089D9B]/20 rounded-lg min-h-[40px] transition duration-150"
                                            required
                                        />

                                        <button
                                            type="button"
                                            @click="adjustDebtLimit(1)"
                                            class="w-10 h-10 rounded-lg bg-white text-[#1E1545] border border-[#E4E1EE] hover:bg-[#DCF6F6] hover:text-[#077B79] hover:border-[#99E6E5] transition duration-150 cursor-pointer inline-flex items-center justify-center"
                                            title="Aumentar en 1"
                                        >
                                            <Plus class="w-4 h-4" />
                                        </button>
                                    </div>

                                    <span class="text-xs font-semibold text-[#6B677C]">
                                        {{ Number(debtLimitForm.max_pending_payment_bottles) === 1 ? 'botellón de 20 L' : 'botellones de 20 L' }}
                                    </span>
                                </div>

                                <!-- Valores rápidos -->
                                <div class="flex flex-wrap items-center gap-1.5 pt-1">
                                    <button
                                        v-for="preset in debtQuickOptions"
                                        :key="preset"
                                        type="button"
                                        @click="debtLimitForm.max_pending_payment_bottles = preset"
                                        class="px-3 py-2 rounded-xl text-xs font-semibold border transition duration-150 cursor-pointer"
                                        :class="Number(debtLimitForm.max_pending_payment_bottles) === preset
                                            ? 'bg-[#089D9B] text-white border-[#089D9B] shadow-sm'
                                            : 'bg-white text-[#6B677C] border-[#E4E1EE] hover:bg-[#DCF6F6]/60 hover:border-[#99E6E5] hover:text-[#077B79]'"
                                    >
                                        {{ preset === 0 ? 'Sin fiado (0)' : preset }}
                                    </button>
                                </div>

                                <InputError :message="debtLimitForm.errors.max_pending_payment_bottles" />
                            </div>

                            <p class="text-xs text-[#6B677C] bg-[#F8F7FC] border border-[#EAE8F2] rounded-xl px-4 py-3 leading-relaxed">
                                Al llegar a este límite, el cliente podrá seguir recibiendo pedidos si paga al momento de la entrega.
                            </p>
                        </div>

                        <!-- Pie -->
                        <div class="px-5 sm:px-6 py-3.5 bg-[#F8F7FC] border-t border-[#F0EEF7] flex flex-wrap items-center justify-between gap-3">
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border"
                                :class="isDebtFormDirty
                                    ? 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]'
                                    : 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]'"
                            >
                                <span v-if="isDebtFormDirty" class="w-1.5 h-1.5 rounded-full bg-[#FA9B13]" />
                                <CheckCircle2 v-else class="w-3.5 h-3.5" />
                                {{ isDebtFormDirty ? 'Cambios sin guardar' : 'Política vigente' }}
                            </span>

                            <div class="flex items-center gap-2">
                                <button
                                    v-if="isDebtFormDirty"
                                    type="button"
                                    @click="resetDebtLimitForm"
                                    class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-[#E4E1EE] bg-white text-[#6B677C] hover:text-[#1E1545] hover:bg-[#ECEAF3] transition duration-150 cursor-pointer inline-flex items-center gap-1.5 min-h-[38px]"
                                >
                                    <RotateCcw class="w-3.5 h-3.5" />
                                    Restablecer
                                </button>

                                <button
                                    type="submit"
                                    :disabled="debtLimitForm.processing"
                                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-white bg-[#4BAF58] hover:bg-[#3D9B4A] disabled:opacity-60 transition duration-150 cursor-pointer inline-flex items-center gap-2 min-h-[38px] shadow-sm"
                                >
                                    <Save class="w-3.5 h-3.5" />
                                    {{ debtLimitForm.processing ? 'Guardando...' : 'Guardar límite' }}
                                </button>
                            </div>
                        </div>
                    </form>

                    <!-- Resumen compacto dinámico -->
                    <div class="lg:col-span-5 bg-white border border-[#E6E4F0] rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden">
                        <div class="px-5 py-3.5 border-b border-[#F0EEF7] flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-[#DCF6F6] text-[#089D9B] flex items-center justify-center shrink-0">
                                <ShieldCheck class="w-4 h-4" />
                            </div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-[#1E1545]">Política activa</h3>
                        </div>

                        <div class="p-5 sm:p-6 space-y-4">
                            <div class="p-4 rounded-xl border flex items-center justify-between gap-3 transition-colors duration-200" :class="debtPolicyMeta.boxClass">
                                <div>
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B677C] block">Tope actual</span>
                                    <div class="flex items-baseline gap-1.5 mt-1">
                                        <span class="text-3xl font-extrabold text-[#1E1545] tabular-nums">
                                            {{ debtLimitForm.max_pending_payment_bottles || 0 }}
                                        </span>
                                        <span class="text-xs font-semibold text-[#6B677C]">
                                            {{ Number(debtLimitForm.max_pending_payment_bottles) === 1 ? 'botellón' : 'botellones' }}
                                        </span>
                                    </div>
                                </div>

                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border shrink-0" :class="debtPolicyMeta.badgeClass">
                                    {{ debtPolicyMeta.label }}
                                </span>
                            </div>

                            <div class="rounded-xl bg-[#F8F7FC] border border-[#EAE8F2] p-3.5">
                                <p class="text-xs text-[#6B677C] leading-relaxed">
                                    {{ debtPolicyMeta.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========================================================================= -->
                <!-- 4. ZONAS DISPONIBLES DE ENTREGA                                           -->
                <!-- ========================================================================= -->
                <form
                    v-if="activeTab === 'zones'"
                    @submit.prevent="submitZones"
                    class="bg-white border border-[#E6E4F0] rounded-2xl shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] overflow-hidden"
                >
                    <div class="px-5 sm:px-6 py-4 border-b border-[#F0EEF7] flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#FDECF2] text-[#F45288] flex items-center justify-center shrink-0">
                                <MapPin class="w-4 h-4" />
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-[#1E1545]">
                                    Zonas de entrega
                                </h3>
                                <p class="text-xs text-[#7D7890] mt-0.5">
                                    Edita los nombres de las zonas base o agrega nuevas áreas disponibles para pedidos y rutas.
                                </p>
                            </div>
                        </div>

                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#F8F7FC] text-[#6B677C] border border-[#E4E1EE] tabular-nums">
                            {{ activeZonesCount }} de {{ zonesForm.zones.length }} activas
                        </span>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5">
                        <!-- Barra rápida para agregar nueva zona -->
                        <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-3.5 rounded-xl bg-[#F8F7FC] border border-[#EAE8F2]">
                            <input
                                v-model="newZoneName"
                                type="text"
                                maxlength="60"
                                placeholder="Nueva zona (ej. Centro, Sahcabá, San Román)..."
                                @keydown.enter.prevent="addZone"
                                class="flex-1 text-sm bg-white border border-[#E4E1EE] focus:border-[#F45288] focus:ring-2 focus:ring-[#F45288]/20 rounded-xl min-h-[42px] px-3.5 text-[#1E1545] placeholder-[#8A859D] transition duration-150"
                            />

                            <div class="flex items-center justify-between sm:justify-end gap-3">
                                <div class="flex items-center gap-1.5" title="Color identificador">
                                    <button
                                        v-for="swatch in zoneColorSwatches"
                                        :key="swatch"
                                        type="button"
                                        @click="newZoneColor = swatch"
                                        class="w-6 h-6 rounded-full transition-transform duration-150 cursor-pointer border-2"
                                        :style="{ backgroundColor: swatch }"
                                        :class="newZoneColor === swatch ? 'border-[#1E1545] scale-110 shadow-sm' : 'border-white opacity-80 hover:opacity-100'"
                                    />
                                </div>

                                <button
                                    type="button"
                                    @click="addZone"
                                    class="px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white inline-flex items-center gap-1.5 cursor-pointer min-h-[40px] shrink-0 transition duration-150 shadow-sm"
                                >
                                    <Plus class="w-3.5 h-3.5" />
                                    Agregar
                                </button>
                            </div>
                        </div>

                        <InputError :message="zonesForm.errors.zones" />

                        <!-- Lista editable de zonas -->
                        <div class="divide-y divide-[#F0EEF7] border border-[#EAE8F2] rounded-xl overflow-hidden">
                            <div
                                v-for="(zoneItem, idx) in zonesForm.zones"
                                :key="zoneItem.key || `new-${idx}`"
                                class="px-4 py-3 flex flex-wrap sm:flex-nowrap items-center justify-between gap-3 bg-white hover:bg-[#F8F7FC]/75 transition duration-150"
                            >
                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    <button
                                        type="button"
                                        @click="cycleZoneColor(zoneItem)"
                                        class="w-7 h-7 rounded-lg shrink-0 border border-black/10 cursor-pointer transition-transform duration-150 hover:scale-105 shadow-xs"
                                        :style="{ backgroundColor: zoneItem.color }"
                                        title="Cambiar color"
                                    />

                                    <input
                                        v-model="zoneItem.name"
                                        type="text"
                                        maxlength="60"
                                        required
                                        class="flex-1 min-w-[140px] text-sm font-semibold text-[#1E1545] bg-transparent border border-transparent hover:border-[#E4E1EE] focus:bg-white focus:border-[#5F5DC4] focus:ring-2 focus:ring-[#5F5DC4]/15 rounded-lg px-2.5 py-1.5 transition duration-150"
                                    />

                                    <span
                                        v-if="zoneItem.is_base"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#ECECFB] text-[#5F5DC4] border border-[#DCD9F4] shrink-0"
                                    >
                                        Base
                                    </span>
                                    <span
                                        v-if="(zoneItem.usage_count || 0) > 0"
                                        class="px-2 py-0.5 rounded-full text-[11px] font-medium bg-[#F4F3F8] text-[#6B677C] border border-[#E4E1EE] tabular-nums shrink-0 hidden sm:inline-flex"
                                    >
                                        {{ zoneItem.usage_count }} {{ zoneItem.usage_count === 1 ? 'cliente' : 'clientes' }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-3 shrink-0 ml-auto">
                                    <span
                                        class="text-xs font-semibold"
                                        :class="zoneItem.is_active ? 'text-[#2F7D39]' : 'text-[#8A859D]'"
                                    >
                                        {{ zoneItem.is_active ? 'Activa' : 'Pausada' }}
                                    </span>

                                    <button
                                        type="button"
                                        role="switch"
                                        :aria-checked="zoneItem.is_active"
                                        @click="zoneItem.is_active = !zoneItem.is_active"
                                        class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#4BAF58]/40"
                                        :class="zoneItem.is_active ? 'bg-[#4BAF58]' : 'bg-[#D3CFE2]'"
                                    >
                                        <span
                                            class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition duration-200"
                                            :class="zoneItem.is_active ? 'translate-x-5' : 'translate-x-0'"
                                        />
                                    </button>

                                    <button
                                        v-if="!zoneItem.is_base"
                                        type="button"
                                        @click="removeZone(idx)"
                                        class="w-8 h-8 rounded-lg flex items-center justify-center text-[#C93266] bg-[#FDECF2]/60 hover:bg-[#FDECF2] border border-[#F9C4D6]/60 transition duration-150 cursor-pointer"
                                        title="Eliminar zona"
                                    >
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                    <span v-else class="w-8" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pie -->
                    <div class="px-5 sm:px-6 py-3.5 bg-[#F8F7FC] border-t border-[#F0EEF7] flex flex-wrap items-center justify-between gap-3">
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border"
                            :class="isZonesFormDirty
                                ? 'bg-[#FFEED1] text-[#9A5508] border-[#F3DFC2]'
                                : 'bg-[#EEF8EF] text-[#2F7D39] border-[#CBE6CF]'"
                        >
                            <span v-if="isZonesFormDirty" class="w-1.5 h-1.5 rounded-full bg-[#FA9B13]" />
                            <CheckCircle2 v-else class="w-3.5 h-3.5" />
                            {{ isZonesFormDirty ? 'Cambios sin guardar' : `${activeZonesCount} zonas activas` }}
                        </span>

                        <div class="flex items-center gap-2">
                            <button
                                v-if="isZonesFormDirty"
                                type="button"
                                @click="resetZonesForm"
                                class="px-3.5 py-2 rounded-xl text-xs font-semibold border border-[#E4E1EE] bg-white text-[#6B677C] hover:text-[#1E1545] hover:bg-[#ECEAF3] transition duration-150 cursor-pointer inline-flex items-center gap-1.5 min-h-[38px]"
                            >
                                <RotateCcw class="w-3.5 h-3.5" />
                                Restablecer
                            </button>

                            <button
                                type="submit"
                                :disabled="zonesForm.processing"
                                class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold text-white bg-[#4BAF58] hover:bg-[#3D9B4A] disabled:opacity-60 transition duration-150 cursor-pointer inline-flex items-center gap-2 min-h-[38px] shadow-sm"
                            >
                                <Save class="w-3.5 h-3.5" />
                                {{ zonesForm.processing ? 'Guardando...' : 'Guardar zonas' }}
                            </button>
                        </div>
                    </div>
                </form>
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
