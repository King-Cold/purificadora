<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    AlertTriangle,
    ArrowRight,
    ArrowUpRight,
    Award,
    BarChart3,
    Boxes,
    Calendar,
    CheckCircle2,
    ChevronRight,
    ClipboardCheck,
    ClipboardList,
    Clock,
    Droplets,
    HandCoins,
    MapPin,
    PackageOpen,
    RefreshCw,
    SlidersHorizontal,
    Store,
    Tag,
    TrendingDown,
    TrendingUp,
    Truck,
    Users,
    Wallet,
    XCircle,
} from 'lucide-vue-next';

const props = defineProps({
    meta: {
        type: Object,
        required: true,
    },
    kpis: {
        type: Object,
        required: true,
    },
    weeklyChart: {
        type: Object,
        required: true,
    },
    recentOrders: {
        type: Array,
        default: () => [],
    },
    channels: {
        type: Object,
        required: true,
    },
    monthlyFinance: {
        type: Object,
        required: true,
    },
    operations: {
        type: Object,
        required: true,
    },
    topCustomersMonth: {
        type: Array,
        default: () => [],
    },
});

const chartPeriod = ref('this_week'); // 'this_week' | 'last_7_days'
const chartMetric = ref('revenue');   // 'revenue' | 'bottles'
const hoveredIndex = ref(null);

useAutoRefreshOnFocus(['meta', 'kpis', 'weeklyChart', 'recentOrders', 'channels', 'monthlyFinance', 'operations', 'topCustomersMonth']);

const timeGreeting = computed(() => {
    const hourStr = String(props.meta?.updated_at || '').split(':')[0];
    const hour = Number.parseInt(hourStr, 10);
    if (!Number.isNaN(hour)) {
        if (hour < 12) return 'Buenos días,';
        if (hour < 19) return 'Buenas tardes,';
        return 'Buenas noches,';
    }
    return 'Bienvenido,';
});

const formatCurrency = (val) => {
    const num = Number(val || 0);
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(num);
};

const formatCompactCurrency = (val) => {
    const num = Number(val || 0);
    if (num >= 1000) {
        return '$' + (num / 1000).toFixed(num % 1000 === 0 ? 0 : 1) + 'k';
    }
    return '$' + Math.round(num);
};

// Genera ruta SVG suave (curvas Bézier cúbicas) para los mini sparklines de las KPI cards
const buildSparklinePaths = (values = []) => {
    const width = 220;
    const height = 46;
    const padX = 6;
    const padTop = 8;
    const padBottom = 6;

    const data = Array.isArray(values) && values.length > 1
        ? values.map((v) => Number(v || 0))
        : [0, 0, 0, 0, 0, 0, 0];

    const minVal = Math.min(...data);
    const maxVal = Math.max(...data);
    const range = maxVal - minVal;

    const points = data.map((val, idx) => {
        const x = padX + (idx * (width - padX * 2)) / (data.length - 1);
        let y;
        if (range === 0) {
            y = val === 0 ? height - padBottom - 2 : height / 2;
        } else {
            const normalized = (val - minVal) / range;
            y = height - padBottom - normalized * (height - padTop - padBottom);
        }
        return { x: Number(x.toFixed(2)), y: Number(y.toFixed(2)) };
    });

    let line = `M ${points[0].x} ${points[0].y}`;
    for (let i = 0; i < points.length - 1; i++) {
        const p0 = points[i];
        const p1 = points[i + 1];
        const cx = ((p0.x + p1.x) / 2).toFixed(2);
        line += ` C ${cx} ${p0.y}, ${cx} ${p1.y}, ${p1.x} ${p1.y}`;
    }

    const last = points[points.length - 1];
    const first = points[0];
    const area = `${line} L ${last.x} ${height} L ${first.x} ${height} Z`;

    return { line, area, lastPoint: last };
};

const revenueSpark = computed(() => buildSparklinePaths(props.kpis.revenue_sparkline));
const ordersSpark = computed(() => buildSparklinePaths(props.kpis.orders_sparkline));
const bottlesSpark = computed(() => buildSparklinePaths(props.kpis.bottles_sparkline));
const customersSpark = computed(() => buildSparklinePaths(props.kpis.customers_sparkline));

const kpiCards = computed(() => {
    const revGrowth = props.kpis.revenue_growth_pct;
    const ordersDiff = Number(props.kpis.orders_diff || 0);
    const activeOrdersCount =
        Number(props.operations.pipeline?.confirmed || 0) +
        Number(props.operations.pipeline?.in_route || 0) +
        Number(props.operations.pipeline?.in_process || 0);

    return [
        {
            key: 'revenue',
            label: 'Ingresos de hoy',
            value: formatCurrency(props.kpis.revenue_today),
            unit: null,
            href: null,
            icon: Wallet,
            color: '#059669',
            gradientId: 'kpiSparkEmerald',
            spark: revenueSpark.value,
            cardClass: 'bg-gradient-to-br from-[#ECFDF5] via-white to-[#D1FAE5]/70 border-[#A7F3D0] hover:border-[#10B981]',
            iconWrap: 'bg-gradient-to-br from-[#10B981] to-[#047857] text-white shadow-md shadow-[#10B981]/25',
            labelColor: 'text-[#047857]',
            badge: revGrowth !== null
                ? {
                    text: `${revGrowth >= 0 ? '+' : ''}${revGrowth}% vs ayer`,
                    className: revGrowth >= 0 ? 'bg-[#D1FAE5] text-[#065F46]' : 'bg-[#FFE4E6] text-[#BE123C]',
                    trend: revGrowth >= 0 ? 'up' : 'down',
                }
                : null,
            subtext: `Mostrador ${formatCurrency(props.kpis.counter_revenue_today)}`,
        },
        {
            key: 'orders',
            label: 'Pedidos de hoy',
            value: props.kpis.orders_today,
            unit: null,
            href: route('admin.orders.index'),
            icon: ClipboardCheck,
            color: '#2563EB',
            gradientId: 'kpiSparkBlue',
            spark: ordersSpark.value,
            cardClass: 'bg-gradient-to-br from-[#EFF6FF] via-white to-[#DBEAFE]/75 border-[#BFDBFE] hover:border-[#3B82F6]',
            iconWrap: 'bg-gradient-to-br from-[#3B82F6] to-[#1D4ED8] text-white shadow-md shadow-[#3B82F6]/25',
            labelColor: 'text-[#1D4ED8]',
            badge: {
                text: `${ordersDiff >= 0 ? '+' : ''}${ordersDiff} vs ayer`,
                className: ordersDiff >= 0 ? 'bg-[#DBEAFE] text-[#1E40AF]' : 'bg-[#FEF3C7] text-[#B45309]',
                trend: ordersDiff > 0 ? 'up' : (ordersDiff < 0 ? 'down' : null),
            },
            subtext: activeOrdersCount > 0
                ? `${activeOrdersCount} activos`
                : `${Number(props.operations.pipeline?.delivered_today || 0)} entregados`,
        },
        {
            key: 'bottles',
            label: 'Garrafones 20L hoy',
            value: props.kpis.bottles_today,
            unit: 'uds.',
            href: route('admin.exchange-inventory.index'),
            icon: Droplets,
            color: '#EA580C',
            gradientId: 'kpiSparkOrange',
            spark: bottlesSpark.value,
            cardClass: 'bg-gradient-to-br from-[#FFF7ED] via-white to-[#FFEDD5]/80 border-[#FED7AA] hover:border-[#F97316]',
            iconWrap: 'bg-gradient-to-br from-[#FB923C] to-[#EA580C] text-white shadow-md shadow-[#F97316]/25',
            labelColor: 'text-[#C2410C]',
            badge: {
                text: `${props.kpis.route_bottles_today} reparto`,
                className: 'bg-[#FFEDD5] text-[#9A3412]',
                trend: null,
            },
            subtext: `${props.kpis.counter_bottles_today} mostrador`,
        },
        {
            key: 'customers',
            label: 'Clientes registrados',
            value: props.kpis.total_customers,
            unit: null,
            href: route('admin.customers.index'),
            icon: Users,
            color: '#7C3AED',
            gradientId: 'kpiSparkViolet',
            spark: customersSpark.value,
            cardClass: 'bg-gradient-to-br from-[#F5F3FF] via-white to-[#EDE9FE]/80 border-[#DDD6FE] hover:border-[#8B5CF6]',
            iconWrap: 'bg-gradient-to-br from-[#A78BFA] to-[#6D28D9] text-white shadow-md shadow-[#8B5CF6]/25',
            labelColor: 'text-[#6D28D9]',
            badge: {
                text: `+${props.kpis.customers_this_month} este mes`,
                className: 'bg-[#EDE9FE] text-[#5B21B6]',
                trend: null,
            },
            subtext: `${props.kpis.customers_with_account} con cuenta`,
        },
    ];
});

// Datos activos de la gráfica principal
const activeSeries = computed(() => {
    return props.weeklyChart[chartPeriod.value] || [];
});

const hasWeeklyActivity = computed(() => {
    return activeSeries.value.some((d) =>
        chartMetric.value === 'revenue'
            ? Number(d.total_revenue || 0) > 0
            : Number(d.total_bottles || 0) > 0
    );
});

const seriesMaxValue = computed(() => {
    const vals = activeSeries.value.map((d) =>
        chartMetric.value === 'revenue' ? Number(d.total_revenue || 0) : Number(d.total_bottles || 0)
    );
    const rawMax = Math.max(...vals, 0);
    if (rawMax <= 0) return chartMetric.value === 'revenue' ? 200 : 8;
    if (chartMetric.value === 'revenue') {
        const step = rawMax > 4000 ? 1000 : rawMax > 1000 ? 500 : rawMax > 400 ? 200 : rawMax > 100 ? 100 : 20;
        return Math.max(40, Math.ceil((rawMax * 1.15) / step) * step);
    }
    const step = rawMax > 100 ? 40 : rawMax > 20 ? 20 : 4;
    return Math.max(8, Math.ceil((rawMax * 1.15) / step) * step);
});

const yAxisTicks = computed(() => {
    const max = seriesMaxValue.value;
    return [max, max * 0.75, max * 0.5, max * 0.25, 0].map((v) => Math.round(v));
});

const defaultFocusIndex = computed(() => {
    const arr = activeSeries.value;
    if (!arr.length) return 0;
    const valOf = (d) => (chartMetric.value === 'revenue' ? Number(d.total_revenue || 0) : Number(d.total_bottles || 0));
    const todayIdx = arr.findIndex((d) => d.is_today);
    if (todayIdx !== -1 && valOf(arr[todayIdx]) > 0) return todayIdx;
    for (let i = arr.length - 1; i >= 0; i--) {
        if (valOf(arr[i]) > 0) return i;
    }
    return todayIdx !== -1 ? todayIdx : arr.length - 1;
});

const selectedBarIndex = computed(() => {
    return hoveredIndex.value !== null ? hoveredIndex.value : defaultFocusIndex.value;
});

const selectedBarData = computed(() => {
    return activeSeries.value[selectedBarIndex.value] || null;
});

const periodTotalRevenue = computed(() => {
    return activeSeries.value.reduce((acc, item) => acc + Number(item.total_revenue || 0), 0);
});

const periodTotalBottles = computed(() => {
    return activeSeries.value.reduce((acc, item) => acc + Number(item.total_bottles || 0), 0);
});

const getBarBreakdown = (item) => {
    const isRev = chartMetric.value === 'revenue';
    const routeVal = isRev ? Number(item.route_revenue || 0) : Number(item.route_bottles || 0);
    const counterVal = isRev ? Number(item.counter_revenue || 0) : Number(item.counter_bottles || 0);
    const total = isRev ? Number(item.total_revenue || 0) : Number(item.total_bottles || 0);

    if (total <= 0 || seriesMaxValue.value <= 0) {
        return { total: 0, heightPct: 0, routePct: 0, counterPct: 0 };
    }

    const heightPct = Math.max(10, Math.min(100, Math.round((total / seriesMaxValue.value) * 100)));
    const routePct = routeVal > 0 ? Math.round((routeVal / total) * 100) : 0;
    const counterPct = counterVal > 0 ? Math.max(0, 100 - routePct) : 0;

    return { total, heightPct, routePct, counterPct };
};

// Canales de venta Garrafón 20L (único formato)
const totalChannelBottles = computed(() => {
    return (
        Number(props.channels.counter_bottles || 0) +
        Number(props.channels.exchange_bottles || 0) +
        Number(props.channels.fixed_bottles || 0)
    );
});

const channelItems = computed(() => {
    const denom = Math.max(totalChannelBottles.value, 1);
    return [
        {
            key: 'counter',
            label: 'Mostrador en Planta',
            bottles: Number(props.channels.counter_bottles || 0),
            revenue: Number(props.channels.counter_revenue || 0),
            pct: totalChannelBottles.value > 0 ? Math.round((Number(props.channels.counter_bottles || 0) / denom) * 100) : 0,
            barColor: 'bg-gradient-to-r from-[#10B981] to-[#34D399]',
            badgeClass: 'bg-gradient-to-br from-[#10B981] to-[#059669] text-white shadow-sm shadow-[#10B981]/20',
            icon: Store,
        },
        {
            key: 'exchange',
            label: 'Reparto — Cambios',
            bottles: Number(props.channels.exchange_bottles || 0),
            revenue: Number(props.channels.exchange_revenue || 0),
            pct: totalChannelBottles.value > 0 ? Math.round((Number(props.channels.exchange_bottles || 0) / denom) * 100) : 0,
            barColor: 'bg-gradient-to-r from-[#4F46E5] to-[#818CF8]',
            badgeClass: 'bg-gradient-to-br from-[#6366F1] to-[#4338CA] text-white shadow-sm shadow-[#4F46E5]/20',
            icon: RefreshCw,
        },
        {
            key: 'fixed',
            label: 'Reparto — Fijos',
            bottles: Number(props.channels.fixed_bottles || 0),
            revenue: Number(props.channels.fixed_revenue || 0),
            pct: totalChannelBottles.value > 0 ? Math.round((Number(props.channels.fixed_bottles || 0) / denom) * 100) : 0,
            barColor: 'bg-gradient-to-r from-[#F97316] to-[#FB923C]',
            badgeClass: 'bg-gradient-to-br from-[#FB923C] to-[#EA580C] text-white shadow-sm shadow-[#F97316]/20',
            icon: Tag,
        },
    ];
});

// Donut Balance Financiero del Mes (SVG r=42)
const donutMetrics = computed(() => {
    const route = Number(props.monthlyFinance.route_revenue || 0);
    const counter = Number(props.monthlyFinance.counter_revenue || 0);
    const pending = Number(props.monthlyFinance.pending_receivable || 0);
    const grand = route + counter + pending;
    const circumference = 2 * Math.PI * 42;

    if (grand <= 0) {
        return {
            hasData: false,
            collectedPct: 0,
            routeDash: 0,
            counterDash: 0,
            pendingDash: 0,
            counterOffset: 0,
            pendingOffset: 0,
            circumference,
        };
    }

    const collectedPct = Math.round(((route + counter) / grand) * 100);
    const routeLen = (route / grand) * circumference;
    const counterLen = (counter / grand) * circumference;
    const pendingLen = (pending / grand) * circumference;

    return {
        hasData: true,
        collectedPct,
        routeDash: routeLen,
        counterDash: counterLen,
        pendingDash: pendingLen,
        counterOffset: -routeLen,
        pendingOffset: -(routeLen + counterLen),
        circumference,
    };
});

// Meta inventario 20L
const targetCoveragePct = computed(() => {
    const active = Number(props.operations.inventory?.active_total || 0);
    const target = Number(props.operations.inventory?.target_quantity || 0);
    if (target <= 0) return 0;
    return Math.min(100, Math.round((active / target) * 100));
});

const getOrderStatusMeta = (status) => {
    switch (status) {
        case 'delivered':
            return {
                badge: 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]',
                iconWrap: 'bg-gradient-to-br from-[#10B981] to-[#059669] text-white shadow-sm shadow-[#10B981]/20',
                icon: CheckCircle2,
            };
        case 'in_route':
            return {
                badge: 'bg-[#EFF6FF] text-[#1D4ED8] border-[#BFDBFE]',
                iconWrap: 'bg-gradient-to-br from-[#3B82F6] to-[#2563EB] text-white shadow-sm shadow-[#3B82F6]/20',
                icon: Truck,
            };
        case 'confirmed':
            return {
                badge: 'bg-[#EEF2FF] text-[#4338CA] border-[#C7D2FE]',
                iconWrap: 'bg-gradient-to-br from-[#6366F1] to-[#4338CA] text-white shadow-sm shadow-[#6366F1]/20',
                icon: ClipboardCheck,
            };
        case 'in_process':
            return {
                badge: 'bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]',
                iconWrap: 'bg-gradient-to-br from-[#FB923C] to-[#EA580C] text-white shadow-sm shadow-[#F97316]/20',
                icon: Droplets,
            };
        case 'cancelled':
        case 'incident':
            return {
                badge: 'bg-[#FFF1F2] text-[#BE123C] border-[#FECDD3]',
                iconWrap: 'bg-gradient-to-br from-[#F43F5E] to-[#E11D48] text-white shadow-sm shadow-[#F43F5E]/20',
                icon: XCircle,
            };
        default:
            return {
                badge: 'bg-[#FFFBEB] text-[#B45309] border-[#FDE68A]',
                iconWrap: 'bg-gradient-to-br from-[#F59E0B] to-[#D97706] text-white shadow-sm shadow-[#F59E0B]/20',
                icon: Clock,
            };
    }
};

const pipelineStages = computed(() => [
    {
        key: 'confirmed',
        statusParam: 'confirmed',
        label: 'Confirmados',
        value: props.operations.pipeline.confirmed,
        bg: 'bg-gradient-to-br from-[#EEF2FF] to-white border-[#C7D2FE] hover:border-[#6366F1]',
        text: 'text-[#4338CA]',
        chipBg: 'bg-gradient-to-br from-[#6366F1] to-[#4338CA] text-white shadow-sm shadow-[#6366F1]/20',
        icon: ClipboardCheck,
    },
    {
        key: 'in_route',
        statusParam: 'in_route',
        label: 'En ruta',
        value: props.operations.pipeline.in_route,
        bg: 'bg-gradient-to-br from-[#EFF6FF] to-white border-[#BFDBFE] hover:border-[#3B82F6]',
        text: 'text-[#1D4ED8]',
        chipBg: 'bg-gradient-to-br from-[#3B82F6] to-[#2563EB] text-white shadow-sm shadow-[#3B82F6]/20',
        icon: Truck,
    },
    {
        key: 'in_process',
        statusParam: 'in_process',
        label: 'En proceso',
        value: props.operations.pipeline.in_process,
        bg: 'bg-gradient-to-br from-[#FFF7ED] to-white border-[#FED7AA] hover:border-[#F97316]',
        text: 'text-[#C2410C]',
        chipBg: 'bg-gradient-to-br from-[#FB923C] to-[#EA580C] text-white shadow-sm shadow-[#F97316]/20',
        icon: Droplets,
    },
    {
        key: 'delivered_today',
        statusParam: 'delivered',
        label: 'Entregados hoy',
        value: props.operations.pipeline.delivered_today,
        bg: 'bg-gradient-to-br from-[#ECFDF5] to-white border-[#A7F3D0] hover:border-[#10B981]',
        text: 'text-[#047857]',
        chipBg: 'bg-gradient-to-br from-[#10B981] to-[#059669] text-white shadow-sm shadow-[#10B981]/20',
        icon: CheckCircle2,
    },
]);

const quickActions = [
    {
        label: 'Pedidos',
        sub: 'Supervisión global',
        href: route('admin.orders.index'),
        icon: ClipboardList,
        iconClass: 'bg-gradient-to-br from-[#3B82F6] to-[#1D4ED8] text-white shadow-sm shadow-[#3B82F6]/25',
        hoverBorder: 'hover:border-[#93C5FD] hover:bg-[#EFF6FF]/40',
    },
    {
        label: 'Inventario 20L',
        sub: 'Cambios e incidencias',
        href: route('admin.exchange-inventory.index'),
        icon: Boxes,
        iconClass: 'bg-gradient-to-br from-[#10B981] to-[#047857] text-white shadow-sm shadow-[#10B981]/25',
        hoverBorder: 'hover:border-[#6EE7B7] hover:bg-[#ECFDF5]/40',
    },
    {
        label: 'Adeudos',
        sub: 'Cartera y cobros',
        href: route('admin.debt.index'),
        icon: HandCoins,
        iconClass: 'bg-gradient-to-br from-[#F59E0B] to-[#D97706] text-white shadow-sm shadow-[#F59E0B]/25',
        hoverBorder: 'hover:border-[#FCD34D] hover:bg-[#FFFBEB]/45',
    },
    {
        label: 'Clientes',
        sub: 'Directorio y zonas',
        href: route('admin.customers.index'),
        icon: MapPin,
        iconClass: 'bg-gradient-to-br from-[#8B5CF6] to-[#6D28D9] text-white shadow-sm shadow-[#8B5CF6]/25',
        hoverBorder: 'hover:border-[#C4B5FD] hover:bg-[#F5F3FF]/45',
    },
    {
        label: 'Personal',
        sub: 'Cuentas y accesos',
        href: route('admin.users.index'),
        icon: Users,
        iconClass: 'bg-gradient-to-br from-[#F43F5E] to-[#E11D48] text-white shadow-sm shadow-[#F43F5E]/25',
        hoverBorder: 'hover:border-[#FDA4AF] hover:bg-[#FFF1F2]/45',
    },
    {
        label: 'Configuración',
        sub: 'Horarios y precios',
        href: route('admin.settings.index'),
        icon: SlidersHorizontal,
        iconClass: 'bg-gradient-to-br from-[#6366F1] to-[#312E81] text-white shadow-sm shadow-[#6366F1]/25',
        hoverBorder: 'hover:border-[#A5B4FC] hover:bg-[#EEF2FF]/45',
    },
];
</script>

<template>
    <Head title="Panel Ejecutivo - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="bg-[#F5F4F8] min-h-full py-5 sm:py-7">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 space-y-5 sm:space-y-6">

                <!-- 1. HERO BANNER DE BIENVENIDA CON ILUSTRACIÓN DE PURIFICADORA -->
                <section
                    aria-label="Bienvenida"
                    class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-[#035C96] via-[#0275B8] to-[#0275B8] shadow-[0_6px_24px_rgba(2,117,184,0.16)] min-h-[196px] lg:min-h-[214px] flex items-stretch"
                >
                    <!-- Formas planas sutiles de agua en azul más claro/oscuro -->
                    <svg
                        viewBox="0 0 1200 220"
                        preserveAspectRatio="none"
                        class="absolute inset-0 w-full h-full pointer-events-none select-none"
                        aria-hidden="true"
                    >
                        <path
                            d="M0,170 C240,130 460,205 720,160 C920,125 1060,175 1200,135 L1200,220 L0,220 Z"
                            fill="#00558A"
                            fill-opacity="0.4"
                        />
                        <circle cx="560" cy="36" r="64" fill="#FFFFFF" fill-opacity="0.06" />
                    </svg>

                    <!-- Contenedor principal en 2 zonas equilibradas -->
                    <div class="relative z-10 w-full grid grid-cols-1 md:grid-cols-12 items-center">
                        <!-- Zona izquierda -->
                        <div class="md:col-span-7 lg:col-span-6 p-6 sm:p-8 lg:px-9 space-y-4">
                            <!-- Estado de sucursal y horario diferenciados -->
                            <div class="flex items-center gap-2 flex-wrap">
                                <span
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] font-bold shadow-sm"
                                    :class="meta.is_store_open
                                        ? 'bg-[#ECFDF5] text-[#047857]'
                                        : 'bg-[#FFFBEB] text-[#B45309]'"
                                >
                                    <span
                                        class="h-2 w-2 rounded-full shrink-0"
                                        :class="meta.is_store_open ? 'bg-[#10B981]' : 'bg-[#F59E0B]'"
                                    ></span>
                                    <span>{{ meta.is_store_open ? 'Sucursal abierta' : 'Fuera de horario' }}</span>
                                </span>

                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] font-semibold bg-[#1E1545]/90 text-white tabular-nums shadow-sm backdrop-blur-xs">
                                    <Clock class="w-3.5 h-3.5 text-[#7DD3FC]" :stroke-width="2" />
                                    <span>{{ meta.schedule_hours }}</span>
                                </span>
                            </div>

                            <!-- Saludo con barra lateral de acento -->
                            <div class="pl-3.5 border-l-4 border-[#7DD3FC]">
                                <p class="text-xs sm:text-sm font-semibold uppercase tracking-wider text-[#BAE6FD]">
                                    {{ timeGreeting }}
                                </p>
                                <h1 class="text-2xl sm:text-[30px] font-bold tracking-tight text-white leading-tight mt-0.5">
                                    {{ $page.props.auth.user.name }}
                                </h1>
                            </div>

                            <!-- Fecha destacada -->
                            <div class="flex items-center">
                                <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-semibold bg-white/95 text-[#1E1545] shadow-sm">
                                    <Calendar class="w-3.5 h-3.5 text-[#2563EB]" :stroke-width="2" />
                                    <span>{{ meta.date_label }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- Zona derecha: Ilustración ampliada y sin cortes -->
                        <div class="hidden md:block md:col-span-5 lg:col-span-6 relative self-stretch min-h-[196px] lg:min-h-[214px]">
                            <img
                                src="/images/dashboard-hero-puritronic.jpg"
                                alt="Equipo de purificadora de agua y garrafones Puritronic"
                                class="absolute right-0 bottom-0 h-[142%] w-auto max-w-none object-contain object-right-bottom pointer-events-none select-none"
                                style="-webkit-mask-image: linear-gradient(to right, transparent 0%, rgba(0,0,0,0.85) 18%, black 32%); mask-image: linear-gradient(to right, transparent 0%, rgba(0,0,0,0.85) 18%, black 32%);"
                            />
                        </div>
                    </div>
                </section>

                <!-- FRANJA COMPACTA DE ATENCIÓN OPERATIVA (SOLO SI HAY INCIDENCIAS) -->
                <section
                    v-if="operations.inventory.pending_incidents_count > 0"
                    aria-label="Alertas operativas"
                    class="flex flex-wrap items-center gap-2.5"
                >
                    <Link
                        :href="route('admin.exchange-inventory.index', { tab: 'incidencias' })"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[#FFF1F2] hover:bg-[#FFE4E6] border border-[#FECDD3] text-xs font-semibold text-[#BE123C] shadow-2xs transition-colors"
                    >
                        <AlertTriangle class="w-3.5 h-3.5 text-[#E11D48]" />
                        <span>{{ operations.inventory.pending_incidents_count }} incidencia(s) por resolver</span>
                        <ArrowRight class="w-3 h-3" />
                    </Link>
                </section>

                <!-- 2. INDICADORES PRINCIPALES (4 KPI CARDS COLORIDAS CON SPARKLINES) -->
                <section aria-label="Indicadores principales" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 sm:gap-5">
                    <component
                        v-for="card in kpiCards"
                        :key="card.key"
                        :is="card.href ? Link : 'article'"
                        :href="card.href || undefined"
                        class="group relative overflow-hidden rounded-2xl border shadow-[0_2px_8px_rgba(30,21,69,0.04)] hover:shadow-[0_12px_28px_rgba(30,21,69,0.09)] hover:-translate-y-0.5 transition-all duration-200 pt-5 px-5 pb-3.5 flex flex-col justify-between"
                        :class="card.cardClass"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-[0.06em]" :class="card.labelColor">
                                    {{ card.label }}
                                </p>

                                <div class="flex items-baseline gap-1.5 mt-2">
                                    <p class="text-[26px] sm:text-[28px] font-bold tracking-tight text-[#1E1545] tabular-nums leading-none truncate">
                                        {{ card.value }}
                                    </p>
                                    <span v-if="card.unit" class="text-xs font-medium text-[#777386]">
                                        {{ card.unit }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-2 mt-2.5 min-h-[22px] flex-wrap">
                                    <span
                                        v-if="card.badge"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold tabular-nums"
                                        :class="card.badge.className"
                                    >
                                        <TrendingUp v-if="card.badge.trend === 'up'" class="w-3 h-3" :stroke-width="2.2" />
                                        <TrendingDown v-else-if="card.badge.trend === 'down'" class="w-3 h-3" :stroke-width="2.2" />
                                        {{ card.badge.text }}
                                    </span>
                                    <span class="text-[11px] font-medium text-[#5B566B] tabular-nums truncate">
                                        {{ card.subtext }}
                                    </span>
                                </div>
                            </div>

                            <div
                                class="h-11 w-11 rounded-xl flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-105"
                                :class="card.iconWrap"
                            >
                                <component :is="card.icon" class="w-5 h-5" :stroke-width="2" />
                            </div>
                        </div>

                        <div class="mt-3.5 -mx-1">
                            <svg viewBox="0 0 220 46" class="w-full h-11 overflow-visible" aria-hidden="true">
                                <defs>
                                    <linearGradient :id="card.gradientId" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" :stop-color="card.color" stop-opacity="0.30" />
                                        <stop offset="100%" :stop-color="card.color" stop-opacity="0.02" />
                                    </linearGradient>
                                </defs>
                                <line x1="6" y1="40" x2="214" y2="40" stroke="#1E1545" stroke-opacity="0.07" stroke-width="1" />
                                <path :d="card.spark.area" :fill="`url(#${card.gradientId})`" />
                                <path
                                    :d="card.spark.line"
                                    fill="none"
                                    :stroke="card.color"
                                    stroke-width="2.4"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                                <circle
                                    :cx="card.spark.lastPoint.x"
                                    :cy="card.spark.lastPoint.y"
                                    r="4.5"
                                    :fill="card.color"
                                    fill-opacity="0.22"
                                />
                                <circle
                                    :cx="card.spark.lastPoint.x"
                                    :cy="card.spark.lastPoint.y"
                                    r="2.5"
                                    :fill="card.color"
                                    stroke="#FFFFFF"
                                    stroke-width="1.3"
                                />
                            </svg>
                        </div>
                    </component>
                </section>

                <!-- 3. INGRESOS DE LA SEMANA + PEDIDOS RECIENTES -->
                <section class="grid grid-cols-1 xl:grid-cols-12 gap-5">

                    <!-- Gráfica semanal -->
                    <div class="xl:col-span-7 bg-white rounded-2xl border border-[#E7E4ED] shadow-sm p-5 sm:p-6 flex flex-col justify-between">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <h2 class="text-base font-bold text-[#211B35] tracking-tight">
                                        {{ chartMetric === 'revenue' ? 'Ingresos de la semana' : 'Garrafones 20L entregados' }}
                                    </h2>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#ECFDF5] text-[#047857] border border-[#A7F3D0] tabular-nums">
                                        {{ chartMetric === 'revenue' ? formatCurrency(periodTotalRevenue) : `${periodTotalBottles} u.` }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-3 mt-1 text-xs text-[#777386] flex-wrap">
                                    <span>Comparativa diaria</span>
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#4F46E5]">
                                        <span class="h-2 w-2 rounded-full bg-[#4F46E5]"></span>
                                        Reparto
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-[#10B981]">
                                        <span class="h-2 w-2 rounded-full bg-[#10B981]"></span>
                                        Mostrador
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 flex-wrap">
                                <div class="inline-flex p-1 rounded-xl bg-[#F5F4F8] border border-[#E7E4ED]">
                                    <button
                                        type="button"
                                        @click="chartMetric = 'revenue'"
                                        class="px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer"
                                        :class="chartMetric === 'revenue' ? 'bg-[#1E1545] text-white shadow-sm' : 'text-[#777386] hover:text-[#211B35]'"
                                    >
                                        Ingresos
                                    </button>
                                    <button
                                        type="button"
                                        @click="chartMetric = 'bottles'"
                                        class="px-3 py-1 rounded-lg text-xs font-semibold transition cursor-pointer"
                                        :class="chartMetric === 'bottles' ? 'bg-[#1E1545] text-white shadow-sm' : 'text-[#777386] hover:text-[#211B35]'"
                                    >
                                        20L
                                    </button>
                                </div>

                                <select
                                    v-model="chartPeriod"
                                    aria-label="Seleccionar periodo"
                                    class="py-1.5 pl-3 pr-8 text-xs font-semibold text-[#211B35] bg-[#F5F4F8] border border-[#E7E4ED] rounded-xl focus:border-[#0071BA] focus:ring-2 focus:ring-[#0071BA]/15 transition cursor-pointer"
                                >
                                    <option value="this_week">Esta semana</option>
                                    <option value="last_7_days">Últimos 7 días</option>
                                </select>
                            </div>
                        </div>

                        <!-- Resumen interactivo del día seleccionado -->
                        <div
                            v-if="hasWeeklyActivity && selectedBarData"
                            class="mt-4 px-4 py-2.5 rounded-xl bg-[#F7F6FB] border border-[#E7E4ED] flex flex-wrap items-center justify-between gap-3 text-xs"
                        >
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full bg-[#4F46E5]"></span>
                                <span class="font-bold text-[#1E1545]">{{ selectedBarData.full_label }}</span>
                                <span v-if="selectedBarData.is_today" class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#DBEAFE] text-[#1D4ED8]">Hoy</span>
                            </div>
                            <div class="flex items-center gap-4 tabular-nums flex-wrap">
                                <span class="text-[#777386]">
                                    Reparto: <strong class="text-[#4F46E5]">{{ chartMetric === 'revenue' ? formatCurrency(selectedBarData.route_revenue) : `${selectedBarData.route_bottles} u.` }}</strong>
                                </span>
                                <span class="text-[#777386]">
                                    Mostrador: <strong class="text-[#059669]">{{ chartMetric === 'revenue' ? formatCurrency(selectedBarData.counter_revenue) : `${selectedBarData.counter_bottles} u.` }}</strong>
                                </span>
                                <span class="font-bold text-[#1E1545] sm:pl-3 sm:border-l sm:border-[#DFDCE8]">
                                    Total: {{ chartMetric === 'revenue' ? formatCurrency(selectedBarData.total_revenue) : `${selectedBarData.total_bottles} garrafones` }}
                                </span>
                            </div>
                        </div>

                        <!-- Gráfica de barras apiladas con datos -->
                        <div v-if="hasWeeklyActivity" class="mt-5 relative flex gap-3 items-stretch h-60 select-none">
                            <div class="flex flex-col justify-between text-[11px] font-medium text-[#8C879B] tabular-nums pt-6 pb-8 pr-1 text-right min-w-[46px]">
                                <span v-for="(tick, idx) in yAxisTicks" :key="idx" class="leading-none -translate-y-1/2 first:translate-y-0 last:translate-y-0">
                                    {{ chartMetric === 'revenue' ? formatCompactCurrency(tick) : tick }}
                                </span>
                            </div>

                            <div class="flex-1 relative flex flex-col min-w-0">
                                <div class="flex-1 relative pt-6 flex items-end justify-between gap-2 sm:gap-4 px-1 sm:px-3">
                                    <div class="absolute inset-x-0 top-6 bottom-0 flex flex-col justify-between pointer-events-none">
                                        <div v-for="n in 5" :key="n" class="border-t border-dashed border-[#ECEAF3] w-full"></div>
                                    </div>

                                    <div
                                        v-for="(day, idx) in activeSeries"
                                        :key="day.date"
                                        @mouseenter="hoveredIndex = idx"
                                        @mouseleave="hoveredIndex = null"
                                        @click="hoveredIndex = idx"
                                        class="relative z-10 flex-1 h-full flex items-end justify-center group cursor-pointer rounded-t-xl px-1 transition-colors"
                                        :class="selectedBarIndex === idx ? 'bg-[#F5F4FB]/85' : 'hover:bg-[#F9F8FC]'"
                                    >
                                        <div class="w-full max-w-[38px] h-full flex items-end">
                                            <div
                                                v-if="getBarBreakdown(day).total > 0"
                                                class="relative w-full flex flex-col-reverse rounded-t-xl transition-all duration-300 shadow-sm"
                                                :class="selectedBarIndex === idx ? 'ring-2 ring-[#4F46E5]/30' : ''"
                                                :style="{ height: `${getBarBreakdown(day).heightPct}%` }"
                                            >
                                                <div
                                                    v-if="selectedBarIndex === idx"
                                                    class="absolute bottom-full mb-1.5 left-1/2 -translate-x-1/2 px-2.5 py-0.5 rounded-lg bg-[#1E1545] text-white text-[10px] font-bold whitespace-nowrap shadow-sm tabular-nums pointer-events-none z-20"
                                                >
                                                    {{ chartMetric === 'revenue' ? formatCurrency(day.total_revenue) : `${day.total_bottles} u.` }}
                                                </div>

                                                <div class="w-full h-full rounded-t-xl overflow-hidden flex flex-col-reverse">
                                                    <div
                                                        v-if="getBarBreakdown(day).routePct > 0"
                                                        class="w-full bg-gradient-to-t from-[#4338CA] to-[#6366F1] transition-all duration-300"
                                                        :style="{ height: `${getBarBreakdown(day).routePct}%` }"
                                                    ></div>
                                                    <div
                                                        v-if="getBarBreakdown(day).counterPct > 0"
                                                        class="w-full bg-gradient-to-t from-[#059669] to-[#34D399] transition-all duration-300"
                                                        :style="{ height: `${getBarBreakdown(day).counterPct}%` }"
                                                    ></div>
                                                </div>
                                            </div>

                                            <div
                                                v-else
                                                class="relative w-full h-1 rounded-full bg-[#E5E2EE]"
                                            >
                                                <div
                                                    v-if="selectedBarIndex === idx"
                                                    class="absolute bottom-full mb-2 left-1/2 -translate-x-1/2 px-2.5 py-0.5 rounded-lg bg-[#1E1545] text-white text-[10px] font-bold whitespace-nowrap shadow-sm tabular-nums pointer-events-none z-20"
                                                >
                                                    {{ chartMetric === 'revenue' ? formatCurrency(day.total_revenue) : `${day.total_bottles} u.` }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="h-8 flex items-center justify-between gap-2 sm:gap-4 px-1 sm:px-3 border-t border-[#E7E4ED]">
                                    <div
                                        v-for="(day, idx) in activeSeries"
                                        :key="`lbl-${day.date}`"
                                        class="flex-1 text-center text-[11px] transition-colors flex flex-col items-center gap-0.5"
                                        :class="selectedBarIndex === idx ? 'text-[#1E1545] font-bold' : 'text-[#777386] font-medium'"
                                    >
                                        <span>{{ day.short_label }}</span>
                                        <span
                                            v-if="day.is_today"
                                            class="h-1 w-1 rounded-full bg-[#2563EB]"
                                        ></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Estado vacío elegante -->
                        <div
                            v-else
                            class="mt-6 flex-1 min-h-[220px] rounded-2xl bg-[#EEEAF7]/45 border border-dashed border-[#1E1545]/20 flex flex-col items-center justify-center p-6 text-center"
                        >
                            <div class="h-11 w-11 rounded-xl bg-[#0071BA] text-white flex items-center justify-center mb-3 shadow-sm">
                                <BarChart3 class="w-5 h-5" :stroke-width="1.9" />
                            </div>
                            <p class="text-sm font-semibold text-[#211B35]">Sin movimientos registrados en este periodo</p>
                            <p class="text-xs text-[#777386] mt-1 max-w-xs">
                                Cuando se registren cobros en ruta o llenados en mostrador, la gráfica se actualizará automáticamente.
                            </p>
                        </div>
                    </div>

                    <!-- Pedidos recientes -->
                    <div class="xl:col-span-5 bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_2px_10px_rgba(30,21,69,0.04)] p-5 sm:p-6 flex flex-col">
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <div>
                                <h2 class="text-base font-bold text-[#1E1545] tracking-tight">Pedidos recientes</h2>
                                <p class="text-xs text-[#777386] mt-0.5">Últimas solicitudes recibidas en el sistema</p>
                            </div>
                            <Link
                                :href="route('admin.orders.index')"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#EFF6FF] hover:bg-[#DBEAFE] text-xs font-semibold text-[#2563EB] transition shrink-0"
                            >
                                <span>Ver todos</span>
                                <ArrowRight class="w-3.5 h-3.5" :stroke-width="2" />
                            </Link>
                        </div>

                        <div v-if="recentOrders.length > 0" class="divide-y divide-[#EFEDF5] flex-1">
                            <Link
                                v-for="order in recentOrders"
                                :key="order.id"
                                :href="route('admin.orders.show', order.id)"
                                class="py-3 first:pt-1 last:pb-1 flex items-center justify-between gap-3 hover:bg-[#F7F6FB] -mx-2.5 px-2.5 rounded-xl transition-colors"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <div
                                        class="h-9 w-9 rounded-xl flex items-center justify-center shrink-0"
                                        :class="getOrderStatusMeta(order.status).iconWrap"
                                    >
                                        <component :is="getOrderStatusMeta(order.status).icon" class="w-4 h-4" :stroke-width="2" />
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-xs font-bold text-[#1E1545] tabular-nums shrink-0">{{ order.folio }}</span>
                                            <span class="text-xs font-semibold text-[#211B35] truncate">{{ order.customer_name }}</span>
                                        </div>
                                        <div class="flex items-center gap-2 text-[11px] text-[#777386] mt-0.5 tabular-nums">
                                            <span>{{ order.time_label }}</span>
                                            <span>&bull;</span>
                                            <span>{{ order.total_bottles }} garrafones 20L</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2.5 shrink-0">
                                    <span
                                        class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                        :class="getOrderStatusMeta(order.status).badge"
                                    >
                                        {{ order.status_label }}
                                    </span>
                                    <span class="text-xs font-bold text-[#1E1545] tabular-nums min-w-[66px] text-right">
                                        {{ formatCurrency(order.total_amount) }}
                                    </span>
                                </div>
                            </Link>
                        </div>

                        <div v-else class="flex-1 flex flex-col items-center justify-center py-10 px-4 text-center rounded-2xl bg-[#EFF6FF]/60 border border-dashed border-[#BFDBFE]">
                            <div class="h-11 w-11 rounded-xl bg-gradient-to-br from-[#3B82F6] to-[#2563EB] text-white flex items-center justify-center mb-3 shadow-sm">
                                <PackageOpen class="w-5 h-5" :stroke-width="1.9" />
                            </div>
                            <p class="text-sm font-semibold text-[#1E1545]">Sin pedidos registrados</p>
                            <p class="text-xs text-[#777386] mt-1 max-w-xs">Los nuevos pedidos realizados por clientes aparecerán aquí automáticamente.</p>
                        </div>
                    </div>
                </section>

                <!-- 4. CANALES DE GARRAFÓN 20L + INGRESOS DEL MES + PLANTA E INVENTARIO 20L -->
                <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                    <!-- Canales de Garrafón 20L -->
                    <div class="lg:col-span-4 bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_2px_10px_rgba(30,21,69,0.04)] p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-5">
                                <div>
                                    <h2 class="text-base font-bold text-[#1E1545] tracking-tight">Canales de Garrafón 20L</h2>
                                    <p class="text-xs text-[#777386] mt-0.5">{{ meta.month_label }}</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#EEF2FF] text-[#4338CA] border border-[#C7D2FE]">
                                    Único 20L
                                </span>
                            </div>

                            <div class="space-y-4">
                                <div v-for="ch in channelItems" :key="ch.key" class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span
                                                class="h-7 w-7 rounded-lg flex items-center justify-center shrink-0"
                                                :class="ch.badgeClass"
                                            >
                                                <component :is="ch.icon" class="w-3.5 h-3.5" :stroke-width="2" />
                                            </span>
                                            <span class="font-semibold text-[#1E1545] truncate">{{ ch.label }}</span>
                                        </div>
                                        <div class="text-right tabular-nums shrink-0">
                                            <span class="font-bold text-[#1E1545]">{{ ch.bottles }}</span>
                                            <span class="text-[#777386] text-[11px] ml-1">({{ formatCurrency(ch.revenue) }})</span>
                                        </div>
                                    </div>
                                    <div class="h-2.5 w-full rounded-full bg-[#F3F2F7] overflow-hidden">
                                        <div
                                            class="h-full rounded-full transition-all duration-500"
                                            :class="ch.barColor"
                                            :style="{ width: `${ch.bottles > 0 ? Math.max(6, ch.pct) : 0}%` }"
                                        ></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Cobertura por Zonas -->
                        <div class="mt-6 pt-4 border-t border-[#E7E4ED]">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-[#777386]">Cobertura por zona</span>
                                <Link :href="route('admin.customers.index')" class="text-[11px] font-semibold text-[#2563EB] hover:text-[#1E1545] transition">
                                    Ver clientes →
                                </Link>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <div
                                    v-for="z in channels.zones"
                                    :key="z.key"
                                    class="p-2.5 rounded-xl bg-[#F8F7FB] hover:bg-white border border-[#E7E4ED] text-center transition-colors"
                                >
                                    <div class="flex items-center justify-center gap-1.5 text-[11px] font-semibold text-[#777386]">
                                        <span class="h-2 w-2 rounded-full shrink-0" :style="{ backgroundColor: z.color }"></span>
                                        <span class="truncate">{{ z.label }}</span>
                                    </div>
                                    <p class="text-base font-bold text-[#1E1545] mt-0.5 tabular-nums">{{ z.count }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ingresos del mes (Donut + Balance financiero) -->
                    <div class="lg:col-span-4 bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_2px_10px_rgba(30,21,69,0.04)] p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-2 flex-wrap">
                                <div>
                                    <h2 class="text-base font-bold text-[#1E1545] tracking-tight">Ingresos del mes</h2>
                                    <p class="text-2xl font-bold text-[#1E1545] mt-1 tabular-nums">
                                        {{ formatCurrency(monthlyFinance.total_revenue) }}
                                    </p>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <span
                                        v-if="monthlyFinance.growth_pct !== null"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold border tabular-nums"
                                        :class="monthlyFinance.growth_pct >= 0
                                            ? 'bg-[#ECFDF5] text-[#047857] border-[#A7F3D0]'
                                            : 'bg-[#FFF1F2] text-[#BE123C] border-[#FECDD3]'"
                                    >
                                        <TrendingUp v-if="monthlyFinance.growth_pct >= 0" class="w-3 h-3" :stroke-width="2.2" />
                                        <TrendingDown v-else class="w-3 h-3" :stroke-width="2.2" />
                                        {{ monthlyFinance.growth_pct >= 0 ? '+' : '' }}{{ monthlyFinance.growth_pct }}% vs mes ant.
                                    </span>
                                    <span class="text-[11px] font-medium text-[#777386] tabular-nums">
                                        Mes anterior: <strong class="text-[#1E1545]">{{ formatCurrency(monthlyFinance.previous_month_revenue) }}</strong>
                                    </span>
                                </div>
                            </div>

                            <div class="mt-5 flex flex-col sm:flex-row items-center gap-5">
                                <div class="relative h-28 w-28 shrink-0">
                                    <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90" aria-hidden="true">
                                        <circle
                                            cx="50"
                                            cy="50"
                                            r="42"
                                            fill="none"
                                            stroke="#F1EFF8"
                                            stroke-width="12"
                                        />
                                        <circle
                                            v-if="donutMetrics.routeDash > 0"
                                            cx="50"
                                            cy="50"
                                            r="42"
                                            fill="none"
                                            stroke="#4F46E5"
                                            stroke-width="12"
                                            stroke-linecap="butt"
                                            :stroke-dasharray="`${donutMetrics.routeDash} ${donutMetrics.circumference}`"
                                        />
                                        <circle
                                            v-if="donutMetrics.counterDash > 0"
                                            cx="50"
                                            cy="50"
                                            r="42"
                                            fill="none"
                                            stroke="#10B981"
                                            stroke-width="12"
                                            stroke-linecap="butt"
                                            :stroke-dasharray="`${donutMetrics.counterDash} ${donutMetrics.circumference}`"
                                            :stroke-dashoffset="donutMetrics.counterOffset"
                                        />
                                        <circle
                                            v-if="donutMetrics.pendingDash > 0"
                                            cx="50"
                                            cy="50"
                                            r="42"
                                            fill="none"
                                            stroke="#F59E0B"
                                            stroke-width="12"
                                            stroke-linecap="butt"
                                            :stroke-dasharray="`${donutMetrics.pendingDash} ${donutMetrics.circumference}`"
                                            :stroke-dashoffset="donutMetrics.pendingOffset"
                                        />
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                        <span class="text-lg font-bold text-[#1E1545] tabular-nums leading-none">
                                            {{ donutMetrics.hasData ? `${donutMetrics.collectedPct}%` : '0%' }}
                                        </span>
                                        <span class="text-[10px] font-medium text-[#777386] mt-0.5">
                                            {{ donutMetrics.hasData ? 'Cobrado' : 'Sin cobros' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="w-full flex-1 space-y-2.5 text-xs">
                                    <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-[#EEF2FF]/60">
                                        <span class="flex items-center gap-2 text-[#4338CA] font-semibold">
                                            <span class="h-2.5 w-2.5 rounded-full bg-[#4F46E5] shrink-0"></span>
                                            Reparto
                                        </span>
                                        <span class="font-bold text-[#1E1545] tabular-nums">{{ formatCurrency(monthlyFinance.route_revenue) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-[#ECFDF5]/70">
                                        <span class="flex items-center gap-2 text-[#047857] font-semibold">
                                            <span class="h-2.5 w-2.5 rounded-full bg-[#10B981] shrink-0"></span>
                                            Mostrador
                                        </span>
                                        <span class="font-bold text-[#1E1545] tabular-nums">{{ formatCurrency(monthlyFinance.counter_revenue) }}</span>
                                    </div>
                                    <Link
                                        :href="route('admin.debt.index')"
                                        class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-[#FFFBEB] hover:bg-[#FEF3C7] transition"
                                    >
                                        <span class="flex items-center gap-2 text-[#B45309] font-semibold">
                                            <span class="h-2.5 w-2.5 rounded-full bg-[#F59E0B] shrink-0"></span>
                                            Por cobrar
                                        </span>
                                        <span class="font-bold text-[#B45309] tabular-nums">{{ formatCurrency(monthlyFinance.pending_receivable) }}</span>
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <Link
                            :href="route('admin.debt.index')"
                            class="mt-6 p-3 rounded-xl bg-gradient-to-r from-[#FFFBEB] to-[#FEF3C7]/75 hover:from-[#FEF3C7] hover:to-[#FDE68A]/70 border border-[#FDE68A] flex items-center justify-between gap-3 text-xs transition-colors group"
                        >
                            <span class="flex items-center gap-2 text-[#92400E] min-w-0">
                                <HandCoins class="w-4 h-4 text-[#D97706] shrink-0" :stroke-width="2" />
                                <span class="truncate font-semibold">
                                    <strong class="tabular-nums">{{ monthlyFinance.debtors_count }}</strong>
                                    {{ monthlyFinance.debtors_count === 1 ? 'cliente con saldo' : 'clientes con saldo' }}
                                </span>
                            </span>
                            <span class="text-[11px] font-bold text-[#B45309] group-hover:translate-x-0.5 transition-transform shrink-0">
                                Ver cartera →
                            </span>
                        </Link>
                    </div>

                    <!-- Planta e Inventario 20L -->
                    <div class="lg:col-span-4 bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_2px_10px_rgba(30,21,69,0.04)] p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-4">
                                <div>
                                    <h2 class="text-base font-bold text-[#1E1545] tracking-tight">Planta e Inventario 20L</h2>
                                    <p class="text-xs text-[#777386] mt-0.5">Estado físico de botellones en circuito</p>
                                </div>
                                <Link
                                    :href="route('admin.exchange-inventory.index')"
                                    class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#ECFDF5] hover:bg-[#D1FAE5] text-xs font-semibold text-[#047857] transition shrink-0"
                                >
                                    <span>Supervisar</span>
                                    <ArrowRight class="w-3.5 h-3.5" :stroke-width="2" />
                                </Link>
                            </div>

                            <!-- Diferenciación visual clara: Llenos / Lavado / Vacíos -->
                            <div class="grid grid-cols-3 gap-2.5">
                                <div class="p-3 rounded-xl bg-gradient-to-br from-[#ECFDF5] via-white to-[#D1FAE5]/70 border border-[#A7F3D0]">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-[#047857] uppercase tracking-wide">Llenos</span>
                                        <span class="h-6 w-6 rounded-lg bg-gradient-to-br from-[#10B981] to-[#047857] text-white flex items-center justify-center shadow-sm">
                                            <CheckCircle2 class="w-3.5 h-3.5" :stroke-width="2.2" />
                                        </span>
                                    </div>
                                    <p class="text-xl font-bold text-[#1E1545] mt-1.5 tabular-nums">
                                        {{ operations.inventory.available_full_total }}
                                    </p>
                                    <span class="text-[10px] font-semibold text-[#059669] tabular-nums block mt-0.5">
                                        {{ operations.inventory.plant_full_available }}P / {{ operations.inventory.truck_full_available }}C
                                    </span>
                                </div>

                                <div class="p-3 rounded-xl bg-gradient-to-br from-[#EFF6FF] via-white to-[#DBEAFE]/70 border border-[#BFDBFE]">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-[#1D4ED8] uppercase tracking-wide">Lavado</span>
                                        <span class="h-6 w-6 rounded-lg bg-gradient-to-br from-[#3B82F6] to-[#1D4ED8] text-white flex items-center justify-center shadow-sm">
                                            <Droplets class="w-3.5 h-3.5" :stroke-width="2.2" />
                                        </span>
                                    </div>
                                    <p class="text-xl font-bold text-[#1E1545] mt-1.5 tabular-nums">
                                        {{ operations.inventory.plant_in_preparation }}
                                    </p>
                                    <span class="text-[10px] font-semibold text-[#2563EB] block mt-0.5">En planta</span>
                                </div>

                                <div class="p-3 rounded-xl bg-gradient-to-br from-[#FFF7ED] via-white to-[#FFEDD5]/75 border border-[#FED7AA]">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-[#C2410C] uppercase tracking-wide">Vacíos</span>
                                        <span class="h-6 w-6 rounded-lg bg-gradient-to-br from-[#FB923C] to-[#EA580C] text-white flex items-center justify-center shadow-sm">
                                            <RefreshCw class="w-3.5 h-3.5" :stroke-width="2.2" />
                                        </span>
                                    </div>
                                    <p class="text-xl font-bold text-[#1E1545] mt-1.5 tabular-nums">
                                        {{ operations.inventory.plant_empty_available }}
                                    </p>
                                    <span class="text-[10px] font-semibold text-[#EA580C] block mt-0.5">Disponibles</span>
                                </div>
                            </div>

                            <!-- Barra de meta -->
                            <div class="mt-4 space-y-1.5">
                                <div class="flex items-center justify-between text-xs gap-2">
                                    <span class="text-[#777386]">
                                        Meta circuito: <strong class="text-[#1E1545] tabular-nums">{{ operations.inventory.active_total }} / {{ operations.inventory.target_quantity }}</strong>
                                    </span>
                                    <Link
                                        v-if="operations.inventory.pending_incidents_count > 0"
                                        :href="route('admin.exchange-inventory.index', { tab: 'incidencias' })"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#FFF1F2] text-[#BE123C] border border-[#FECDD3] tabular-nums hover:bg-[#FFE4E6] transition"
                                    >
                                        <AlertTriangle class="w-3 h-3" :stroke-width="2" />
                                        {{ operations.inventory.pending_incidents_count }} incidencias
                                    </Link>
                                    <span v-else class="text-[11px] font-bold text-[#059669] tabular-nums">
                                        {{ targetCoveragePct }}%
                                    </span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-[#F3F2F7] overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :class="operations.inventory.diff_status === 'below' ? 'bg-gradient-to-r from-[#F59E0B] to-[#F97316]' : 'bg-gradient-to-r from-[#4F46E5] via-[#2563EB] to-[#10B981]'"
                                        :style="{ width: `${targetCoveragePct}%` }"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <!-- Resumen complementario del circuito -->
                        <div class="mt-5 pt-4 border-t border-[#E7E4ED] grid grid-cols-2 gap-2.5">
                            <div class="p-3 rounded-xl bg-[#F8F7FB] border border-[#E7E4ED] flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="h-7 w-7 rounded-lg bg-gradient-to-br from-[#6366F1] to-[#4338CA] text-white flex items-center justify-center shrink-0 shadow-sm">
                                        <Truck class="w-3.5 h-3.5" :stroke-width="2" />
                                    </span>
                                    <span class="text-xs font-medium text-[#5B566B] truncate">Vacíos camión</span>
                                </div>
                                <span class="text-sm font-bold text-[#1E1545] tabular-nums shrink-0">{{ operations.inventory.truck_empty_collected }}</span>
                            </div>

                            <Link
                                :href="route('admin.exchange-inventory.index', { tab: 'incidencias' })"
                                class="p-3 rounded-xl border flex items-center justify-between gap-2 transition-colors"
                                :class="operations.inventory.in_review_total > 0
                                    ? 'bg-[#FFF1F2] border-[#FECDD3] hover:border-[#F43F5E]'
                                    : 'bg-[#F8F7FB] border-[#E7E4ED] hover:border-[#CBC5D6]'"
                            >
                                <div class="flex items-center gap-2 min-w-0">
                                    <span
                                        class="h-7 w-7 rounded-lg text-white flex items-center justify-center shrink-0 shadow-sm"
                                        :class="operations.inventory.in_review_total > 0 ? 'bg-gradient-to-br from-[#F43F5E] to-[#E11D48]' : 'bg-[#64748B]'"
                                    >
                                        <AlertTriangle class="w-3.5 h-3.5" :stroke-width="2" />
                                    </span>
                                    <span
                                        class="text-xs font-medium truncate"
                                        :class="operations.inventory.in_review_total > 0 ? 'text-[#BE123C]' : 'text-[#5B566B]'"
                                    >En revisión</span>
                                </div>
                                <span
                                    class="text-sm font-bold tabular-nums shrink-0"
                                    :class="operations.inventory.in_review_total > 0 ? 'text-[#BE123C]' : 'text-[#1E1545]'"
                                >{{ operations.inventory.in_review_total }}</span>
                            </Link>
                        </div>
                    </div>
                </section>

                <!-- 5. TOP CLIENTES DEL MES + FLUJO OPERATIVO ACTUAL + ACCESOS DIRECTOS DE GESTIÓN -->
                <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                    <!-- Top clientes del mes -->
                    <div class="lg:col-span-5 bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_2px_10px_rgba(30,21,69,0.04)] p-5 sm:p-6 flex flex-col">
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <div class="flex items-center gap-2.5">
                                <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-[#F59E0B] to-[#D97706] text-white flex items-center justify-center shrink-0 shadow-sm shadow-[#F59E0B]/25">
                                    <Award class="w-4 h-4" :stroke-width="2" />
                                </div>
                                <div>
                                    <h2 class="text-base font-bold text-[#1E1545] tracking-tight">Top clientes del mes</h2>
                                    <p class="text-xs text-[#777386]">Mayor volumen entregado (20L)</p>
                                </div>
                            </div>
                            <Link
                                :href="route('admin.customers.index')"
                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-[#F5F3FF] hover:bg-[#EDE9FE] text-xs font-semibold text-[#6D28D9] transition shrink-0"
                            >
                                <span>Directorio</span>
                                <ArrowRight class="w-3.5 h-3.5" :stroke-width="2" />
                            </Link>
                        </div>

                        <div v-if="topCustomersMonth.length > 0" class="divide-y divide-[#EFEDF5] flex-1">
                            <Link
                                v-for="(cust, idx) in topCustomersMonth"
                                :key="cust.id"
                                :href="route('admin.customers.show', cust.id)"
                                class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3 hover:bg-[#F7F6FB] -mx-2.5 px-2.5 rounded-xl transition-colors"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span
                                        class="h-7 w-7 rounded-lg text-xs font-bold flex items-center justify-center shrink-0 tabular-nums"
                                        :class="idx === 0
                                            ? 'bg-gradient-to-br from-[#F59E0B] to-[#D97706] text-white shadow-sm'
                                            : idx === 1
                                                ? 'bg-gradient-to-br from-[#6366F1] to-[#4338CA] text-white shadow-sm'
                                                : idx === 2
                                                    ? 'bg-gradient-to-br from-[#3B82F6] to-[#2563EB] text-white shadow-sm'
                                                    : 'bg-[#EEF2FF] text-[#4338CA]'"
                                    >
                                        {{ idx + 1 }}
                                    </span>
                                    <p class="text-xs font-semibold text-[#1E1545] truncate">
                                        {{ cust.name }}
                                        <span v-if="cust.nickname" class="text-[#777386] font-normal"> "{{ cust.nickname }}"</span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-2.5 shrink-0 tabular-nums">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#ECFEFF] text-[#0E7490]">
                                        {{ cust.total_bottles }} u.
                                    </span>
                                    <span class="text-xs font-bold text-[#1E1545] min-w-[66px] text-right">
                                        {{ formatCurrency(cust.total_amount) }}
                                    </span>
                                </div>
                            </Link>
                        </div>

                        <div v-else class="flex-1 flex flex-col items-center justify-center py-8 px-4 text-center rounded-2xl bg-[#F5F3FF]/60 border border-dashed border-[#DDD6FE]">
                            <p class="text-xs font-semibold text-[#1E1545]">Sin consumo registrado este mes</p>
                            <p class="text-[11px] text-[#777386] mt-1">Los clientes destacados aparecerán cuando se completen entregas.</p>
                        </div>
                    </div>

                    <!-- Flujo operativo actual + Accesos directos -->
                    <div class="lg:col-span-7 bg-white rounded-2xl border border-[#E7E4ED] shadow-[0_2px_10px_rgba(30,21,69,0.04)] p-5 sm:p-6 flex flex-col justify-between gap-6">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3.5">
                                <div>
                                    <h2 class="text-base font-bold text-[#1E1545] tracking-tight">Flujo operativo actual</h2>
                                    <p class="text-xs text-[#777386]">Distribución de pedidos activos y entregas del día</p>
                                </div>
                                <span
                                    v-if="operations.pipeline.cancelled_today > 0"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF1F2] text-[#BE123C] border border-[#FECDD3] tabular-nums"
                                >
                                    {{ operations.pipeline.cancelled_today }} cancelados hoy
                                </span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <Link
                                    v-for="stage in pipelineStages"
                                    :key="stage.key"
                                    :href="route('admin.orders.index', { status: stage.statusParam })"
                                    class="p-3 rounded-xl border transition-all hover:-translate-y-0.5 hover:shadow-md"
                                    :class="stage.bg"
                                >
                                    <div class="flex items-center justify-between gap-1.5">
                                        <span class="text-[11px] font-bold truncate" :class="stage.text">{{ stage.label }}</span>
                                        <span class="h-6 w-6 rounded-lg flex items-center justify-center shrink-0" :class="stage.chipBg">
                                            <component :is="stage.icon" class="w-3.5 h-3.5" :stroke-width="2.2" />
                                        </span>
                                    </div>
                                    <p class="text-xl font-bold text-[#1E1545] mt-1.5 tabular-nums">{{ stage.value }}</p>
                                </Link>
                            </div>
                        </div>

                        <!-- Accesos directos de gestión -->
                        <div class="pt-5 border-t border-[#E7E4ED]">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#777386]">
                                    Accesos directos de gestión
                                </h3>
                                <ArrowUpRight class="w-3.5 h-3.5 text-[#4F46E5]" :stroke-width="2" />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                                <Link
                                    v-for="act in quickActions"
                                    :key="act.label"
                                    :href="act.href"
                                    class="group flex items-center justify-between gap-2.5 p-3 rounded-xl bg-[#F8F7FB] border border-[#E7E4ED] hover:shadow-sm transition-all"
                                    :class="act.hoverBorder"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div
                                            class="h-9 w-9 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                                            :class="act.iconClass"
                                        >
                                            <component :is="act.icon" class="w-4 h-4" :stroke-width="2" />
                                        </div>
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-[#1E1545] truncate">{{ act.label }}</p>
                                            <p class="text-[11px] text-[#777386] truncate">{{ act.sub }}</p>
                                        </div>
                                    </div>
                                    <ChevronRight class="w-4 h-4 text-[#8C879B] group-hover:text-[#1E1545] group-hover:translate-x-0.5 transition-all shrink-0" :stroke-width="2" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
