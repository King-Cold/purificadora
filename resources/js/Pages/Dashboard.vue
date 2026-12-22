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
    FileDown,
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
    X,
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
        if (hour < 12) return 'Buenos días';
        if (hour < 19) return 'Buenas tardes';
        return 'Buenas noches';
    }
    return 'Bienvenido';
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
    const padX = 0;
    const padTop = 8;
    const padBottom = 4;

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
            label: 'Ingresos hoy',
            value: formatCurrency(props.kpis.revenue_today),
            unit: null,
            href: null,
            icon: Wallet,
            color: '#34D399',
            gradientId: 'kpiSparkEmerald',
            spark: revenueSpark.value,
            isHero: true,
            cardClass: 'bg-[#0B1F3A] border-[#0B1F3A] text-white shadow-[0_14px_30px_-14px_rgba(11,31,58,0.48)]',
            iconWrap: 'bg-[#10B981] text-white shadow-sm',
            labelColor: 'text-[#9BC9EC]',
            badge: revGrowth !== null
                ? {
                    text: `${revGrowth >= 0 ? '+' : ''}${revGrowth}%`,
                    className: revGrowth >= 0 ? 'text-[#34D399]' : 'text-[#FB7185]',
                    trend: revGrowth >= 0 ? 'up' : 'down',
                }
                : null,
            subtext: `Mostrador ${formatCurrency(props.kpis.counter_revenue_today)}`,
        },
        {
            key: 'orders',
            label: 'Pedidos hoy',
            value: props.kpis.orders_today,
            unit: null,
            href: route('admin.orders.index'),
            icon: ClipboardCheck,
            color: '#2B95E0',
            gradientId: 'kpiSparkBlue',
            spark: ordersSpark.value,
            isHero: false,
            cardClass: 'bg-white border-[#DCEAF6] hover:border-[#2B95E0]',
            iconWrap: 'bg-[#2B95E0] text-white shadow-sm',
            labelColor: 'text-[#475569]',
            badge: {
                text: `${ordersDiff >= 0 ? '+' : ''}${ordersDiff} vs ayer`,
                className: ordersDiff >= 0 ? 'text-[#2B95E0]' : 'text-[#D97706]',
                trend: ordersDiff > 0 ? 'up' : (ordersDiff < 0 ? 'down' : null),
            },
            subtext: activeOrdersCount > 0
                ? `${activeOrdersCount} activos`
                : `${Number(props.operations.pipeline?.delivered_today || 0)} entregados`,
        },
        {
            key: 'bottles',
            label: 'Garrafones 20L',
            value: props.kpis.bottles_today,
            unit: 'uds.',
            href: route('admin.exchange-inventory.index'),
            icon: Droplets,
            color: '#2B95E0',
            gradientId: 'kpiSparkOrange',
            spark: bottlesSpark.value,
            isHero: false,
            cardClass: 'bg-white border-[#DCEAF6] hover:border-[#2B95E0]',
            iconWrap: 'bg-[#2B95E0] text-white shadow-sm',
            labelColor: 'text-[#475569]',
            badge: {
                text: `${props.kpis.route_bottles_today} ruta`,
                className: 'text-[#2B95E0]',
                trend: null,
            },
            subtext: `${props.kpis.counter_bottles_today} mostrador`,
        },
        {
            key: 'customers',
            label: 'Clientes',
            value: props.kpis.total_customers,
            unit: null,
            href: route('admin.customers.index'),
            icon: Users,
            color: '#4F46E5',
            gradientId: 'kpiSparkViolet',
            spark: customersSpark.value,
            isHero: false,
            cardClass: 'bg-white border-[#DCEAF6] hover:border-[#4F46E5]',
            iconWrap: 'bg-[#4F46E5] text-white shadow-sm',
            labelColor: 'text-[#475569]',
            badge: {
                text: `+${props.kpis.customers_this_month} mes`,
                className: 'text-[#4F46E5]',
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
            barColor: 'bg-[#10B981]',
            badgeClass: 'bg-[#10B981] text-white',
            icon: Store,
        },
        {
            key: 'exchange',
            label: 'Reparto — Cambios',
            bottles: Number(props.channels.exchange_bottles || 0),
            revenue: Number(props.channels.exchange_revenue || 0),
            pct: totalChannelBottles.value > 0 ? Math.round((Number(props.channels.exchange_bottles || 0) / denom) * 100) : 0,
            barColor: 'bg-[#2B95E0]',
            badgeClass: 'bg-[#2B95E0] text-white',
            icon: RefreshCw,
        },
        {
            key: 'fixed',
            label: 'Reparto — Fijos',
            bottles: Number(props.channels.fixed_bottles || 0),
            revenue: Number(props.channels.fixed_revenue || 0),
            pct: totalChannelBottles.value > 0 ? Math.round((Number(props.channels.fixed_bottles || 0) / denom) * 100) : 0,
            barColor: 'bg-[#4F46E5]',
            badgeClass: 'bg-[#4F46E5] text-white',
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
                badge: 'bg-[#10B981] text-white',
                iconWrap: 'bg-[#10B981] text-white',
                icon: CheckCircle2,
            };
        case 'in_route':
            return {
                badge: 'bg-[#2B95E0] text-white',
                iconWrap: 'bg-[#2B95E0] text-white',
                icon: Truck,
            };
        case 'confirmed':
            return {
                badge: 'bg-[#4F46E5] text-white',
                iconWrap: 'bg-[#4F46E5] text-white',
                icon: ClipboardCheck,
            };
        case 'in_process':
            return {
                badge: 'bg-[#2B95E0] text-white',
                iconWrap: 'bg-[#2B95E0] text-white',
                icon: Droplets,
            };
        case 'cancelled':
        case 'incident':
            return {
                badge: 'bg-[#C91F47] text-white',
                iconWrap: 'bg-[#C91F47] text-white',
                icon: XCircle,
            };
        default:
            return {
                badge: 'bg-[#D97706] text-white',
                iconWrap: 'bg-[#D97706] text-white',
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
        bg: 'bg-[#F4F9FD] border-[#DCEAF7] hover:border-[#4F46E5]/50 hover:bg-white',
        text: 'text-[#4F46E5]',
        chipBg: 'bg-[#4F46E5] text-white',
        icon: ClipboardCheck,
    },
    {
        key: 'in_route',
        statusParam: 'in_route',
        label: 'En ruta',
        value: props.operations.pipeline.in_route,
        bg: 'bg-[#F4F9FD] border-[#DCEAF7] hover:border-[#2B95E0]/50 hover:bg-white',
        text: 'text-[#2B95E0]',
        chipBg: 'bg-[#2B95E0] text-white',
        icon: Truck,
    },
    {
        key: 'in_process',
        statusParam: 'in_process',
        label: 'En proceso',
        value: props.operations.pipeline.in_process,
        bg: 'bg-[#F4F9FD] border-[#DCEAF7] hover:border-[#2B95E0]/50 hover:bg-white',
        text: 'text-[#2B95E0]',
        chipBg: 'bg-[#2B95E0] text-white',
        icon: Droplets,
    },
    {
        key: 'delivered_today',
        statusParam: 'delivered',
        label: 'Entregados',
        value: props.operations.pipeline.delivered_today,
        bg: 'bg-[#F4F9FD] border-[#DCEAF7] hover:border-[#10B981]/50 hover:bg-white',
        text: 'text-[#059669]',
        chipBg: 'bg-[#10B981] text-white',
        icon: CheckCircle2,
    },
]);

const quickActions = [
    {
        label: 'Pedidos',
        sub: 'Supervisión global',
        href: route('admin.orders.index'),
        icon: ClipboardList,
        iconClass: 'bg-[#2B95E0] text-white shadow-sm',
        hoverBorder: 'hover:border-[#2B95E0]/50 hover:bg-white',
    },
    {
        label: 'Inventario 20L',
        sub: 'Cambios e incidencias',
        href: route('admin.exchange-inventory.index'),
        icon: Boxes,
        iconClass: 'bg-[#2B95E0] text-white shadow-sm',
        hoverBorder: 'hover:border-[#2B95E0]/50 hover:bg-white',
    },
    {
        label: 'Adeudos',
        sub: 'Cartera y cobros',
        href: route('admin.debt.index'),
        icon: HandCoins,
        iconClass: 'bg-[#D97706] text-white shadow-sm',
        hoverBorder: 'hover:border-[#D97706]/50 hover:bg-white',
    },
    {
        label: 'Clientes',
        sub: 'Directorio y zonas',
        href: route('admin.customers.index'),
        icon: MapPin,
        iconClass: 'bg-[#4F46E5] text-white shadow-sm',
        hoverBorder: 'hover:border-[#4F46E5]/50 hover:bg-white',
    },
    {
        label: 'Personal',
        sub: 'Cuentas y accesos',
        href: route('admin.users.index'),
        icon: Users,
        iconClass: 'bg-[#0B1F3A] text-white shadow-sm',
        hoverBorder: 'hover:border-[#0B1F3A]/40 hover:bg-white',
    },
    {
        label: 'Configuración',
        sub: 'Horarios y precios',
        href: route('admin.settings.index'),
        icon: SlidersHorizontal,
        iconClass: 'bg-[#10B981] text-white shadow-sm',
        hoverBorder: 'hover:border-[#10B981]/50 hover:bg-white',
    },
];

// Selector rápido para Reporte Ejecutivo Mensual PDF
const nowDate = new Date();
const showMonthlyPdfModal = ref(false);
const pdfMonth = ref(nowDate.getMonth() + 1);
const pdfYear = ref(nowDate.getFullYear());
const pdfMonths = [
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
const pdfYears = [nowDate.getFullYear() - 1, nowDate.getFullYear(), nowDate.getFullYear() + 1];
const monthlyPdfUrl = computed(() =>
    route('admin.dashboard.monthly-pdf', { year: pdfYear.value, month: pdfMonth.value })
);
</script>

<template>
    <Head title="Panel Ejecutivo - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <div class="admin-page bg-[#EBF3FA] min-h-full pb-10">
            <!-- 1. ENCABEZADO EJECUTIVO DE ANCHO COMPLETO CON PATRÓN GEOMÉTRICO SUTIL -->
            <header
                aria-label="Bienvenida"
                class="relative -mt-px w-full overflow-hidden bg-[#0B1F3A] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_34px_-16px_rgba(11,31,58,0.5)]"
            >
                <!-- Patrón geométrico ejecutivo sutil (malla + arcos concéntricos) -->
                <svg
                    class="pointer-events-none select-none absolute inset-0 w-full h-full"
                    aria-hidden="true"
                >
                    <defs>
                        <pattern id="adminHeroGrid" width="32" height="32" patternUnits="userSpaceOnUse">
                            <path d="M 32 0 L 0 0 0 32" fill="none" stroke="#FFFFFF" stroke-opacity="0.045" stroke-width="1" />
                            <circle cx="0" cy="0" r="1.2" fill="#7CC4F8" fill-opacity="0.16" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#adminHeroGrid)" />
                    <circle cx="92%" cy="18%" r="150" fill="none" stroke="#4F46E5" stroke-opacity="0.22" stroke-width="1.2" />
                    <circle cx="92%" cy="18%" r="105" fill="none" stroke="#2B95E0" stroke-opacity="0.18" stroke-width="1" />
                    <circle cx="92%" cy="18%" r="62" fill="#4F46E5" fill-opacity="0.12" />
                    <circle cx="6%" cy="98%" r="110" fill="none" stroke="#38BDF8" stroke-opacity="0.1" stroke-width="1" />
                </svg>

                <div class="relative z-10 mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7">
                    <div class="admin-anim-up flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <!-- Identidad limpia -->
                        <div class="min-w-0 space-y-1">
                            <p class="text-xs font-semibold text-[#7CC4F8] flex items-center gap-2 flex-wrap">
                                <span>{{ timeGreeting }}</span>
                                <span class="text-white/30">·</span>
                                <span class="text-[#B8D9F8] font-medium">{{ meta.date_label }}</span>
                            </p>
                            <h1 class="admin-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight break-words">
                                {{ $page.props.auth.user.name }}
                            </h1>
                        </div>

                        <!-- Estado + reporte mensual + alerta integrada -->
                        <div class="flex items-center gap-2.5 flex-wrap shrink-0">
                            <button
                                type="button"
                                @click="showMonthlyPdfModal = true"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold shadow-sm transition cursor-pointer"
                            >
                                <FileDown class="w-3.5 h-3.5 shrink-0" />
                                <span>Reporte PDF del mes</span>
                            </button>

                            <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-white tabular-nums backdrop-blur-sm">
                                <span
                                    class="h-2 w-2 rounded-full shrink-0"
                                    :class="meta.is_store_open ? 'bg-[#34D399]' : 'bg-[#FBBF24]'"
                                ></span>
                                <span>{{ meta.is_store_open ? 'Abierta' : 'Cerrada' }}</span>
                                <span class="text-white/30">·</span>
                                <span class="text-[#C8E4FA]">{{ meta.schedule_hours }}</span>
                            </div>

                            <Link
                                v-if="operations.inventory.pending_incidents_count > 0"
                                :href="route('admin.exchange-inventory.index', { tab: 'incidencias' })"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#C91F47] hover:bg-[#A61739] text-white text-xs font-bold shadow-sm transition"
                            >
                                <AlertTriangle class="w-3.5 h-3.5 shrink-0" />
                                <span>{{ operations.inventory.pending_incidents_count }} {{ operations.inventory.pending_incidents_count === 1 ? 'incidencia' : 'incidencias' }}</span>
                                <ArrowRight class="w-3.5 h-3.5 shrink-0" />
                            </Link>
                        </div>
                    </div>
                </div>
            </header>

            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8 pt-5 sm:pt-6 space-y-5 sm:space-y-6">

                <!-- 2. INDICADORES PRINCIPALES (1 TARJETA HERO MARINO + 3 TARJETAS BLANCAS FLOTANTES · SIN BORDES DE COLOR ARRIBA) -->
                <section aria-label="Indicadores principales" class="admin-anim-up admin-delay-1 grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-5">
                    <component
                        v-for="card in kpiCards"
                        :key="card.key"
                        :is="card.href ? Link : 'article'"
                        :href="card.href || undefined"
                        class="group relative overflow-hidden rounded-[24px] border shadow-[0_8px_24px_-14px_rgba(11,31,58,0.14)] hover:shadow-[0_16px_32px_-14px_rgba(11,31,58,0.22)] hover:-translate-y-0.5 transition-all duration-200 flex flex-col justify-between"
                        :class="card.cardClass"
                    >
                        <div class="p-4 pb-2 sm:p-5 sm:pb-2.5 flex flex-col justify-between flex-1">
                            <!-- Cabecera limpia: Ícono a la izquierda + Título + Flecha -->
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div
                                        class="h-8 w-8 sm:h-9 sm:w-9 rounded-xl flex items-center justify-center shrink-0 transition-transform duration-200 group-hover:scale-105"
                                        :class="card.iconWrap"
                                    >
                                        <component :is="card.icon" class="w-4 h-4" :stroke-width="2.2" />
                                    </div>
                                    <p class="text-[11px] sm:text-xs font-bold tracking-tight truncate" :class="card.labelColor">
                                        {{ card.label }}
                                    </p>
                                </div>

                                <ArrowUpRight
                                    v-if="card.href"
                                    class="w-4 h-4 shrink-0 transition-all group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                    :class="card.isHero ? 'text-white/50 group-hover:text-white' : 'text-[#94A3B8] group-hover:text-[#0B1F3A]'"
                                />
                            </div>

                            <!-- Cifra principal grande + tendencia directa -->
                            <div class="mt-3.5 sm:mt-4">
                                <div class="flex items-baseline gap-1.5">
                                    <p
                                        class="admin-display text-[24px] sm:text-[32px] font-extrabold tracking-[-0.03em] tabular-nums leading-none truncate"
                                        :class="card.isHero ? 'text-white' : 'text-[#0B1F3A]'"
                                    >
                                        {{ card.value }}
                                    </p>
                                    <span
                                        v-if="card.unit"
                                        class="text-[11px] sm:text-xs font-bold"
                                        :class="card.isHero ? 'text-[#9BC9EC]' : 'text-[#64748B]'"
                                    >
                                        {{ card.unit }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                                    <span
                                        v-if="card.badge"
                                        class="inline-flex items-center gap-0.5 text-[11px] font-bold tabular-nums shrink-0"
                                        :class="card.badge.className"
                                    >
                                        <TrendingUp v-if="card.badge.trend === 'up'" class="w-3 h-3 shrink-0" :stroke-width="2.4" />
                                        <TrendingDown v-else-if="card.badge.trend === 'down'" class="w-3 h-3 shrink-0" :stroke-width="2.4" />
                                        {{ card.badge.text }}
                                    </span>
                                    <span
                                        class="hidden sm:inline text-[11px] font-medium tabular-nums truncate"
                                        :class="card.isHero ? 'text-[#9BC9EC]' : 'text-[#64748B]'"
                                    >
                                        · {{ card.subtext }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Sparkline integrado de lado a lado al pie -->
                        <div class="w-full pt-1.5 leading-none">
                            <svg viewBox="0 0 220 46" preserveAspectRatio="none" class="w-full h-9 sm:h-11 block" aria-hidden="true">
                                <defs>
                                    <linearGradient :id="card.gradientId" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" :stop-color="card.color" :stop-opacity="card.isHero ? '0.35' : '0.26'" />
                                        <stop offset="100%" :stop-color="card.color" stop-opacity="0.01" />
                                    </linearGradient>
                                </defs>
                                <path :d="card.spark.area" :fill="`url(#${card.gradientId})`" />
                                <path
                                    :d="card.spark.line"
                                    fill="none"
                                    :stroke="card.color"
                                    stroke-width="2.2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    vector-effect="non-scaling-stroke"
                                />
                            </svg>
                        </div>
                    </component>
                </section>

                <!-- 3. INGRESOS DE LA SEMANA + PEDIDOS RECIENTES -->
                <section class="admin-anim-up admin-delay-2 grid grid-cols-1 xl:grid-cols-12 gap-5">

                    <!-- Gráfica semanal -->
                    <div class="xl:col-span-7 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-5 sm:p-6 flex flex-col justify-between">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <h2 class="admin-display text-base font-bold text-[#0B1F3A] tracking-tight">
                                        {{ chartMetric === 'revenue' ? 'Ingresos de la semana' : 'Garrafones 20L entregados' }}
                                    </h2>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#0B1F3A] text-white tabular-nums">
                                        {{ chartMetric === 'revenue' ? formatCurrency(periodTotalRevenue) : `${periodTotalBottles} u.` }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-3 mt-1.5 text-xs flex-wrap">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#4F46E5]">
                                        <span class="h-2 w-2 rounded-full bg-[#4F46E5]"></span>
                                        Reparto
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#10B981]">
                                        <span class="h-2 w-2 rounded-full bg-[#10B981]"></span>
                                        Mostrador
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 flex-wrap">
                                <div class="inline-flex p-1 rounded-full bg-[#F4F9FD] border border-[#D4E4F4]">
                                    <button
                                        type="button"
                                        @click="chartMetric = 'revenue'"
                                        class="px-3.5 py-1 rounded-full text-xs font-bold transition cursor-pointer"
                                        :class="chartMetric === 'revenue' ? 'bg-[#0B1F3A] text-white shadow-sm' : 'text-[#64748B] hover:text-[#0B1F3A]'"
                                    >
                                        Ingresos
                                    </button>
                                    <button
                                        type="button"
                                        @click="chartMetric = 'bottles'"
                                        class="px-3.5 py-1 rounded-full text-xs font-bold transition cursor-pointer"
                                        :class="chartMetric === 'bottles' ? 'bg-[#0B1F3A] text-white shadow-sm' : 'text-[#64748B] hover:text-[#0B1F3A]'"
                                    >
                                        20L
                                    </button>
                                </div>

                                <select
                                    v-model="chartPeriod"
                                    aria-label="Seleccionar periodo"
                                    class="py-1.5 pl-3.5 pr-8 text-xs font-bold text-[#0B1F3A] bg-[#F4F9FD] border border-[#D4E4F4] rounded-full focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/20 transition cursor-pointer"
                                >
                                    <option value="this_week">Esta semana</option>
                                    <option value="last_7_days">Últimos 7 días</option>
                                </select>
                            </div>
                        </div>

                        <!-- Resumen compacto en 1 línea del día seleccionado (sin repetir Total) -->
                        <div
                            v-if="hasWeeklyActivity && selectedBarData"
                            class="mt-3.5 px-3.5 py-2.5 rounded-2xl bg-[#F4F9FD] border border-[#DCEAF7] flex flex-wrap items-center justify-between gap-2 text-xs"
                        >
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 rounded-full bg-[#4F46E5] shrink-0"></span>
                                <span class="font-bold text-[#0B1F3A]">{{ selectedBarData.full_label }}</span>
                                <span v-if="selectedBarData.is_today" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#2B95E0] text-white">Hoy</span>
                            </div>
                            <div class="flex items-center gap-3 tabular-nums">
                                <span class="text-[#64748B]">
                                    Reparto <strong class="text-[#4F46E5]">{{ chartMetric === 'revenue' ? formatCurrency(selectedBarData.route_revenue) : `${selectedBarData.route_bottles} u.` }}</strong>
                                </span>
                                <span class="text-[#64748B]">
                                    Mostrador <strong class="text-[#059669]">{{ chartMetric === 'revenue' ? formatCurrency(selectedBarData.counter_revenue) : `${selectedBarData.counter_bottles} u.` }}</strong>
                                </span>
                            </div>
                        </div>

                        <!-- Gráfica de barras apiladas con datos -->
                        <div v-if="hasWeeklyActivity" class="mt-4 sm:mt-5 relative flex gap-2 sm:gap-3 items-stretch h-48 sm:h-60 select-none">
                            <div class="flex flex-col justify-between text-[11px] font-medium text-[#64748B] tabular-nums pt-6 pb-8 pr-1 text-right min-w-[46px]">
                                <span v-for="(tick, idx) in yAxisTicks" :key="idx" class="leading-none -translate-y-1/2 first:translate-y-0 last:translate-y-0">
                                    {{ chartMetric === 'revenue' ? formatCompactCurrency(tick) : tick }}
                                </span>
                            </div>

                            <div class="flex-1 relative flex flex-col min-w-0">
                                <div class="flex-1 relative pt-6 flex items-end justify-between gap-2 sm:gap-4 px-1 sm:px-3">
                                    <div class="absolute inset-x-0 top-6 bottom-0 flex flex-col justify-between pointer-events-none">
                                        <div v-for="n in 5" :key="n" class="border-t border-dashed border-[#E2EEF9] w-full"></div>
                                    </div>

                                    <div
                                        v-for="(day, idx) in activeSeries"
                                        :key="day.date"
                                        @mouseenter="hoveredIndex = idx"
                                        @mouseleave="hoveredIndex = null"
                                        @click="hoveredIndex = idx"
                                        class="relative z-10 flex-1 h-full flex items-end justify-center group cursor-pointer rounded-t-xl px-1 transition-colors"
                                        :class="selectedBarIndex === idx ? 'bg-[#EEF2FF]/70' : 'hover:bg-[#F4F9FD]'"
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
                                                    class="absolute bottom-full mb-1.5 left-1/2 -translate-x-1/2 px-2.5 py-0.5 rounded-lg bg-[#0B1F3A] text-white text-[10px] font-bold whitespace-nowrap shadow-sm tabular-nums pointer-events-none z-20"
                                                >
                                                    {{ chartMetric === 'revenue' ? formatCurrency(day.total_revenue) : `${day.total_bottles} u.` }}
                                                </div>

                                                <div class="w-full h-full rounded-t-xl overflow-hidden flex flex-col-reverse">
                                                    <div
                                                        v-if="getBarBreakdown(day).routePct > 0"
                                                        class="w-full bg-[#4F46E5] transition-all duration-300"
                                                        :style="{ height: `${getBarBreakdown(day).routePct}%` }"
                                                    ></div>
                                                    <div
                                                        v-if="getBarBreakdown(day).counterPct > 0"
                                                        class="w-full bg-[#10B981] transition-all duration-300"
                                                        :style="{ height: `${getBarBreakdown(day).counterPct}%` }"
                                                    ></div>
                                                </div>
                                            </div>

                                            <div
                                                v-else
                                                class="relative w-full h-1 rounded-full bg-[#DCE8F4]"
                                            >
                                                <div
                                                    v-if="selectedBarIndex === idx"
                                                    class="absolute bottom-full mb-2 left-1/2 -translate-x-1/2 px-2.5 py-0.5 rounded-lg bg-[#0B1F3A] text-white text-[10px] font-bold whitespace-nowrap shadow-sm tabular-nums pointer-events-none z-20"
                                                >
                                                    {{ chartMetric === 'revenue' ? formatCurrency(day.total_revenue) : `${day.total_bottles} u.` }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="h-8 flex items-center justify-between gap-2 sm:gap-4 px-1 sm:px-3 border-t border-[#E2EEF9]">
                                    <div
                                        v-for="(day, idx) in activeSeries"
                                        :key="`lbl-${day.date}`"
                                        class="flex-1 text-center text-[11px] transition-colors flex flex-col items-center gap-0.5"
                                        :class="selectedBarIndex === idx ? 'text-[#0B1F3A] font-bold' : 'text-[#64748B] font-medium'"
                                    >
                                        <span>{{ day.short_label }}</span>
                                        <span
                                            v-if="day.is_today"
                                            class="h-1 w-1 rounded-full bg-[#4F46E5]"
                                        ></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Estado vacío elegante -->
                        <div
                            v-else
                            class="mt-6 flex-1 min-h-[220px] rounded-2xl bg-[#F4F9FD] border border-dashed border-[#BFD6EC] flex flex-col items-center justify-center p-6 text-center"
                        >
                            <div class="h-11 w-11 rounded-2xl bg-[#4F46E5] text-white flex items-center justify-center mb-3 shadow-sm">
                                <BarChart3 class="w-5 h-5" :stroke-width="1.9" />
                            </div>
                            <p class="admin-display text-sm font-bold text-[#0B1F3A]">Sin movimientos registrados en este periodo</p>
                            <p class="text-xs text-[#64748B] mt-1 max-w-xs">
                                Cuando se registren cobros en ruta o llenados en mostrador, la gráfica se actualizará automáticamente.
                            </p>
                        </div>
                    </div>

                    <!-- Pedidos recientes -->
                    <div class="xl:col-span-5 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-5 sm:p-6 flex flex-col">
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <h2 class="admin-display text-base font-bold text-[#0B1F3A] tracking-tight">Pedidos recientes</h2>
                            <Link
                                :href="route('admin.orders.index')"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#0B1F3A] hover:bg-[#143056] text-xs font-bold text-white transition shrink-0"
                            >
                                <span>Ver todos</span>
                                <ArrowRight class="w-3.5 h-3.5" :stroke-width="2" />
                            </Link>
                        </div>

                        <div v-if="recentOrders.length > 0" class="divide-y divide-[#EBF3FA] flex-1">
                            <Link
                                v-for="order in recentOrders"
                                :key="order.id"
                                :href="route('admin.orders.show', order.id)"
                                class="py-3 first:pt-1 last:pb-1 flex items-center justify-between gap-3 hover:bg-[#F4F9FD] -mx-2.5 px-2.5 rounded-xl transition-colors"
                            >
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <div
                                        class="h-9 w-9 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
                                        :class="getOrderStatusMeta(order.status).iconWrap"
                                    >
                                        <component :is="getOrderStatusMeta(order.status).icon" class="w-4 h-4" :stroke-width="2" />
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs sm:text-[13px] font-bold text-[#0B1F3A] leading-snug break-words">
                                            {{ order.customer_name }}
                                        </p>
                                        <div class="flex items-center gap-1.5 text-[11px] text-[#64748B] mt-0.5 tabular-nums flex-wrap">
                                            <span class="font-mono font-bold text-[#4F46E5]">{{ order.folio }}</span>
                                            <span>·</span>
                                            <span>{{ order.time_label }}</span>
                                            <span>·</span>
                                            <span>{{ order.total_bottles }} u.</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <span
                                        class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                        :class="getOrderStatusMeta(order.status).badge"
                                    >
                                        {{ order.status_label }}
                                    </span>
                                    <span class="admin-display text-xs sm:text-sm font-bold text-[#0B1F3A] tabular-nums text-right">
                                        {{ formatCurrency(order.total_amount) }}
                                    </span>
                                </div>
                            </Link>
                        </div>

                        <div v-else class="flex-1 flex flex-col items-center justify-center py-10 px-4 text-center rounded-2xl bg-[#F4F9FD] border border-dashed border-[#BFD6EC]">
                            <div class="h-11 w-11 rounded-2xl bg-[#2B95E0] text-white flex items-center justify-center mb-3 shadow-sm">
                                <PackageOpen class="w-5 h-5" :stroke-width="1.9" />
                            </div>
                            <p class="admin-display text-sm font-bold text-[#0B1F3A]">Sin pedidos registrados</p>
                            <p class="text-xs text-[#64748B] mt-1 max-w-xs">Los nuevos pedidos realizados por clientes aparecerán aquí automáticamente.</p>
                        </div>
                    </div>
                </section>

                <!-- 4. CANALES DE GARRAFÓN 20L + INGRESOS DEL MES + PLANTA E INVENTARIO 20L -->
                <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                    <!-- Canales de venta -->
                    <div class="lg:col-span-4 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-5">
                                <div>
                                    <h2 class="admin-display text-base font-bold text-[#0B1F3A] tracking-tight">Canales de venta</h2>
                                    <p class="text-xs text-[#64748B] mt-0.5">{{ meta.month_label }} · 20L</p>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div v-for="ch in channelItems" :key="ch.key" class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span
                                                class="h-7 w-7 rounded-lg flex items-center justify-center shrink-0 shadow-sm"
                                                :class="ch.badgeClass"
                                            >
                                                <component :is="ch.icon" class="w-3.5 h-3.5" :stroke-width="2" />
                                            </span>
                                            <span class="font-bold text-[#0B1F3A] truncate">{{ ch.label }}</span>
                                        </div>
                                        <div class="text-right tabular-nums shrink-0">
                                            <span class="admin-display font-bold text-[#0B1F3A]">{{ ch.bottles }}</span>
                                            <span class="text-[#64748B] text-[11px] ml-1">({{ formatCurrency(ch.revenue) }})</span>
                                        </div>
                                    </div>
                                    <div class="h-2.5 w-full rounded-full bg-[#EBF3FA] overflow-hidden">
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
                        <div class="mt-6 pt-4 border-t border-[#EBF3FA]">
                            <div class="flex items-center justify-between mb-2.5">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-[#64748B]">Cobertura por zona</span>
                                <Link :href="route('admin.customers.index')" class="text-[11px] font-bold text-[#4F46E5] hover:text-[#0B1F3A] transition">
                                    Ver clientes →
                                </Link>
                            </div>
                            <div class="grid grid-cols-4 gap-2">
                                <div
                                    v-for="z in channels.zones"
                                    :key="z.key"
                                    class="py-2.5 px-1.5 rounded-xl bg-[#F4F9FD] hover:bg-white border border-[#DCEAF7] text-center transition-colors"
                                >
                                    <div class="flex items-center justify-center gap-1 text-[10px] sm:text-[11px] font-semibold text-[#64748B]">
                                        <span class="h-1.5 w-1.5 rounded-full shrink-0" :style="{ backgroundColor: z.color }"></span>
                                        <span class="truncate">{{ z.label }}</span>
                                    </div>
                                    <p class="admin-display text-base font-bold text-[#0B1F3A] mt-0.5 tabular-nums">{{ z.count }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ingresos del mes (Donut + Balance financiero) -->
                    <div class="lg:col-span-4 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-2 flex-wrap">
                                <div>
                                    <h2 class="admin-display text-base font-bold text-[#0B1F3A] tracking-tight">Ingresos del mes</h2>
                                    <p class="admin-display text-2xl font-bold text-[#0B1F3A] mt-1 tabular-nums">
                                        {{ formatCurrency(monthlyFinance.total_revenue) }}
                                    </p>
                                </div>
                                <div class="flex flex-col items-end gap-1">
                                    <span
                                        v-if="monthlyFinance.growth_pct !== null"
                                        class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold tabular-nums"
                                        :class="monthlyFinance.growth_pct >= 0
                                            ? 'bg-[#10B981] text-white'
                                            : 'bg-[#C91F47] text-white'"
                                    >
                                        <TrendingUp v-if="monthlyFinance.growth_pct >= 0" class="w-3 h-3" :stroke-width="2.4" />
                                        <TrendingDown v-else class="w-3 h-3" :stroke-width="2.4" />
                                        {{ monthlyFinance.growth_pct >= 0 ? '+' : '' }}{{ monthlyFinance.growth_pct }}%
                                    </span>
                                    <span class="text-[11px] font-medium text-[#64748B] tabular-nums">
                                        Ant: <strong class="text-[#0B1F3A]">{{ formatCurrency(monthlyFinance.previous_month_revenue) }}</strong>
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
                                            stroke="#EBF3FA"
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
                                            stroke="#D97706"
                                            stroke-width="12"
                                            stroke-linecap="butt"
                                            :stroke-dasharray="`${donutMetrics.pendingDash} ${donutMetrics.circumference}`"
                                            :stroke-dashoffset="donutMetrics.pendingOffset"
                                        />
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                        <span class="admin-display text-lg font-bold text-[#0B1F3A] tabular-nums leading-none">
                                            {{ donutMetrics.hasData ? `${donutMetrics.collectedPct}%` : '0%' }}
                                        </span>
                                        <span class="text-[10px] font-semibold text-[#64748B] mt-0.5">
                                            {{ donutMetrics.hasData ? 'Cobrado' : 'Sin cobros' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="w-full flex-1 space-y-2 text-xs">
                                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-[#F4F9FD] border border-[#DCEAF7]">
                                        <span class="flex items-center gap-2 text-[#0B1F3A] font-semibold">
                                            <span class="h-2.5 w-2.5 rounded-full bg-[#4F46E5] shrink-0"></span>
                                            Reparto
                                        </span>
                                        <span class="admin-display font-bold text-[#0B1F3A] tabular-nums">{{ formatCurrency(monthlyFinance.route_revenue) }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-[#F4F9FD] border border-[#DCEAF7]">
                                        <span class="flex items-center gap-2 text-[#0B1F3A] font-semibold">
                                            <span class="h-2.5 w-2.5 rounded-full bg-[#10B981] shrink-0"></span>
                                            Mostrador
                                        </span>
                                        <span class="admin-display font-bold text-[#0B1F3A] tabular-nums">{{ formatCurrency(monthlyFinance.counter_revenue) }}</span>
                                    </div>
                                    <Link
                                        :href="route('admin.debt.index')"
                                        class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-[#F4F9FD] hover:bg-[#EBF3FA] border border-[#DCEAF7] transition"
                                    >
                                        <span class="flex items-center gap-2 text-[#0B1F3A] font-semibold">
                                            <span class="h-2.5 w-2.5 rounded-full bg-[#D97706] shrink-0"></span>
                                            Por cobrar
                                        </span>
                                        <span class="admin-display font-bold text-[#D97706] tabular-nums">{{ formatCurrency(monthlyFinance.pending_receivable) }}</span>
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <Link
                            :href="route('admin.debt.index')"
                            class="mt-5 px-4 py-3 rounded-2xl bg-[#0B1F3A] hover:bg-[#143056] text-white flex items-center justify-between gap-3 text-xs transition-colors group shadow-sm"
                        >
                            <span class="flex items-center gap-2 min-w-0">
                                <HandCoins class="w-4 h-4 text-[#FBBF24] shrink-0" :stroke-width="2" />
                                <span class="truncate font-bold">
                                    <strong class="tabular-nums">{{ monthlyFinance.debtors_count }}</strong>
                                    {{ monthlyFinance.debtors_count === 1 ? 'cliente con saldo' : 'clientes con saldo' }}
                                </span>
                            </span>
                            <span class="text-[11px] font-bold text-[#7CC4F8] group-hover:translate-x-0.5 transition-transform shrink-0">
                                Ver cartera →
                            </span>
                        </Link>
                    </div>

                    <!-- Planta e Inventario 20L -->
                    <div class="lg:col-span-4 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-5 sm:p-6 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-4">
                                <h2 class="admin-display text-base font-bold text-[#0B1F3A] tracking-tight">Inventario 20L</h2>
                                <Link
                                    :href="route('admin.exchange-inventory.index')"
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#2B95E0] hover:bg-[#1E7CC2] text-xs font-bold text-white transition shrink-0 shadow-sm"
                                >
                                    <span>Supervisar</span>
                                    <ArrowRight class="w-3.5 h-3.5" :stroke-width="2" />
                                </Link>
                            </div>

                            <!-- Llenos / Lavado / Vacíos centrados sin colisión en móvil -->
                            <div class="grid grid-cols-3 gap-2.5 text-center">
                                <div class="p-3 rounded-2xl bg-[#F4F9FD] border border-[#DCEAF7] flex flex-col items-center">
                                    <span class="h-8 w-8 rounded-xl bg-[#10B981] text-white flex items-center justify-center shadow-sm">
                                        <CheckCircle2 class="w-4 h-4" :stroke-width="2.2" />
                                    </span>
                                    <p class="admin-display text-xl font-bold text-[#0B1F3A] mt-2 tabular-nums leading-none">
                                        {{ operations.inventory.available_full_total }}
                                    </p>
                                    <span class="text-[10px] font-bold text-[#059669] uppercase tracking-wide mt-1">Llenos</span>
                                    <span class="text-[10px] font-semibold text-[#64748B] tabular-nums mt-0.5">
                                        {{ operations.inventory.plant_full_available }}P · {{ operations.inventory.truck_full_available }}C
                                    </span>
                                </div>

                                <div class="p-3 rounded-2xl bg-[#F4F9FD] border border-[#DCEAF7] flex flex-col items-center">
                                    <span class="h-8 w-8 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shadow-sm">
                                        <Droplets class="w-4 h-4" :stroke-width="2.2" />
                                    </span>
                                    <p class="admin-display text-xl font-bold text-[#0B1F3A] mt-2 tabular-nums leading-none">
                                        {{ operations.inventory.plant_in_preparation }}
                                    </p>
                                    <span class="text-[10px] font-bold text-[#2B95E0] uppercase tracking-wide mt-1">Lavado</span>
                                    <span class="text-[10px] font-semibold text-[#64748B] mt-0.5">En planta</span>
                                </div>

                                <div class="p-3 rounded-2xl bg-[#F4F9FD] border border-[#DCEAF7] flex flex-col items-center">
                                    <span class="h-8 w-8 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shadow-sm">
                                        <RefreshCw class="w-4 h-4" :stroke-width="2.2" />
                                    </span>
                                    <p class="admin-display text-xl font-bold text-[#0B1F3A] mt-2 tabular-nums leading-none">
                                        {{ operations.inventory.plant_empty_available }}
                                    </p>
                                    <span class="text-[10px] font-bold text-[#2B95E0] uppercase tracking-wide mt-1">Vacíos</span>
                                    <span class="text-[10px] font-semibold text-[#64748B] mt-0.5">Disponibles</span>
                                </div>
                            </div>

                            <!-- Barra de meta -->
                            <div class="mt-4 space-y-1.5">
                                <div class="flex items-center justify-between text-xs gap-2">
                                    <span class="text-[#64748B]">
                                        Meta circuito: <strong class="text-[#0B1F3A] tabular-nums">{{ operations.inventory.active_total }} / {{ operations.inventory.target_quantity }}</strong>
                                    </span>
                                    <span class="text-[11px] font-bold text-[#2B95E0] tabular-nums">
                                        {{ targetCoveragePct }}%
                                    </span>
                                </div>
                                <div class="h-2.5 w-full rounded-full bg-[#EBF3FA] overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :class="operations.inventory.diff_status === 'below' ? 'bg-[#D97706]' : 'bg-[#2B95E0]'"
                                        :style="{ width: `${targetCoveragePct}%` }"
                                    ></div>
                                </div>
                            </div>
                        </div>

                        <!-- Resumen complementario del circuito sin truncado -->
                        <div class="mt-4 pt-4 border-t border-[#EBF3FA] grid grid-cols-2 gap-2.5">
                            <div class="px-3 py-2.5 rounded-2xl bg-[#F4F9FD] border border-[#DCEAF7] flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#64748B] block">Vacíos camión</span>
                                    <span class="admin-display text-base font-bold text-[#0B1F3A] tabular-nums">{{ operations.inventory.truck_empty_collected }}</span>
                                </div>
                                <span class="h-8 w-8 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <Truck class="w-4 h-4" :stroke-width="2" />
                                </span>
                            </div>

                            <Link
                                :href="route('admin.exchange-inventory.index', { tab: 'incidencias' })"
                                class="px-3 py-2.5 rounded-2xl border flex items-center justify-between gap-2 transition-colors"
                                :class="operations.inventory.in_review_total > 0
                                    ? 'bg-[#FFF1F3] border-[#F0BAC7] hover:border-[#C91F47]'
                                    : 'bg-[#F4F9FD] border-[#DCEAF7] hover:border-[#BFD6EC]'"
                            >
                                <div class="min-w-0">
                                    <span
                                        class="text-[10px] font-bold uppercase tracking-wider block"
                                        :class="operations.inventory.in_review_total > 0 ? 'text-[#C91F47]' : 'text-[#64748B]'"
                                    >En revisión</span>
                                    <span
                                        class="admin-display text-base font-bold tabular-nums"
                                        :class="operations.inventory.in_review_total > 0 ? 'text-[#C91F47]' : 'text-[#0B1F3A]'"
                                    >{{ operations.inventory.in_review_total }}</span>
                                </div>
                                <span
                                    class="h-8 w-8 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
                                    :class="operations.inventory.in_review_total > 0 ? 'bg-[#C91F47] text-white' : 'bg-[#64748B] text-white'"
                                >
                                    <AlertTriangle class="w-4 h-4" :stroke-width="2" />
                                </span>
                            </Link>
                        </div>
                    </div>
                </section>

                <!-- 5. TOP CLIENTES DEL MES + FLUJO OPERATIVO ACTUAL + ACCESOS DIRECTOS DE GESTIÓN -->
                <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                    <!-- Top clientes del mes -->
                    <div class="lg:col-span-5 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-5 sm:p-6 flex flex-col">
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <h2 class="admin-display text-base font-bold text-[#0B1F3A] tracking-tight">Top clientes del mes</h2>
                            <Link
                                :href="route('admin.customers.index')"
                                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-xs font-bold text-white transition shrink-0 shadow-sm"
                            >
                                <span>Directorio</span>
                                <ArrowRight class="w-3.5 h-3.5" :stroke-width="2" />
                            </Link>
                        </div>

                        <div v-if="topCustomersMonth.length > 0" class="divide-y divide-[#EBF3FA] flex-1">
                            <Link
                                v-for="(cust, idx) in topCustomersMonth"
                                :key="cust.id"
                                :href="route('admin.customers.show', cust.id)"
                                class="py-2.5 first:pt-0 last:pb-0 flex items-center justify-between gap-3 hover:bg-[#F4F9FD] -mx-2.5 px-2.5 rounded-xl transition-colors"
                            >
                                <div class="flex items-center gap-3 min-w-0 flex-1">
                                    <span
                                        class="admin-display h-8 w-8 rounded-xl text-xs font-bold flex items-center justify-center shrink-0 tabular-nums shadow-sm"
                                        :class="idx === 0
                                            ? 'bg-[#D97706] text-white'
                                            : idx === 1
                                                ? 'bg-[#4F46E5] text-white'
                                                : idx === 2
                                                    ? 'bg-[#2B95E0] text-white'
                                                    : 'bg-[#F4F9FD] border border-[#D4E4F4] text-[#0B1F3A]'"
                                    >
                                        {{ idx + 1 }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-xs sm:text-[13px] font-bold text-[#0B1F3A] leading-snug break-words">
                                            {{ cust.name }}
                                        </p>
                                        <p class="text-[11px] font-medium text-[#64748B] mt-0.5 tabular-nums">
                                            {{ cust.total_bottles }} {{ cust.total_bottles === 1 ? 'garrafón' : 'garrafones' }}
                                            <span v-if="cust.nickname"> · {{ cust.nickname }}</span>
                                        </p>
                                    </div>
                                </div>
                                <span class="admin-display text-xs sm:text-sm font-bold text-[#0B1F3A] tabular-nums shrink-0 text-right">
                                    {{ formatCurrency(cust.total_amount) }}
                                </span>
                            </Link>
                        </div>

                        <div v-else class="flex-1 flex flex-col items-center justify-center py-8 px-4 text-center rounded-2xl bg-[#F4F9FD] border border-dashed border-[#BFD6EC]">
                            <p class="admin-display text-xs font-bold text-[#0B1F3A]">Sin consumo registrado este mes</p>
                            <p class="text-[11px] text-[#64748B] mt-1">Los clientes destacados aparecerán cuando se completen entregas.</p>
                        </div>
                    </div>

                    <!-- Flujo operativo actual + Accesos directos -->
                    <div class="lg:col-span-7 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-5 sm:p-6 flex flex-col justify-between gap-6">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3.5">
                                <h2 class="admin-display text-base font-bold text-[#0B1F3A] tracking-tight">Flujo operativo</h2>
                                <span
                                    v-if="operations.pipeline.cancelled_today > 0"
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#C91F47] text-white tabular-nums"
                                >
                                    {{ operations.pipeline.cancelled_today }} cancelados
                                </span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                                <Link
                                    v-for="stage in pipelineStages"
                                    :key="stage.key"
                                    :href="route('admin.orders.index', { status: stage.statusParam })"
                                    class="p-3.5 rounded-2xl border transition-all hover:-translate-y-0.5 hover:shadow-sm"
                                    :class="stage.bg"
                                >
                                    <div class="flex items-center justify-between gap-1.5">
                                        <span class="text-[11px] font-bold truncate" :class="stage.text">{{ stage.label }}</span>
                                        <span class="h-7 w-7 rounded-lg flex items-center justify-center shrink-0 shadow-sm" :class="stage.chipBg">
                                            <component :is="stage.icon" class="w-3.5 h-3.5" :stroke-width="2.2" />
                                        </span>
                                    </div>
                                    <p class="admin-display text-2xl font-bold text-[#0B1F3A] mt-2 tabular-nums leading-none">{{ stage.value }}</p>
                                </Link>
                            </div>
                        </div>

                        <!-- Accesos directos de gestión -->
                        <div class="pt-5 border-t border-[#EBF3FA]">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[#64748B]">
                                    Accesos directos de gestión
                                </h3>
                                <ArrowUpRight class="w-3.5 h-3.5 text-[#4F46E5]" :stroke-width="2" />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                                <Link
                                    v-for="act in quickActions"
                                    :key="act.label"
                                    :href="act.href"
                                    class="group flex items-center justify-between gap-2.5 p-3 rounded-2xl bg-[#F4F9FD] border border-[#DCEAF7] transition-all hover:shadow-sm"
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
                                            <p class="admin-display text-xs font-bold text-[#0B1F3A] truncate">{{ act.label }}</p>
                                            <p class="text-[11px] text-[#64748B] truncate">{{ act.sub }}</p>
                                        </div>
                                    </div>
                                    <ChevronRight class="w-4 h-4 text-[#94A3B8] group-hover:text-[#0B1F3A] group-hover:translate-x-0.5 transition-all shrink-0" :stroke-width="2" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </div>

        <!-- Modal: Descargar Reporte Ejecutivo Mensual en PDF -->
        <div
            v-if="showMonthlyPdfModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#0B1F3A]/55 backdrop-blur-[2px]"
            @click.self="showMonthlyPdfModal = false"
        >
            <div class="bg-white rounded-[24px] max-w-md w-full p-5 sm:p-6 shadow-xl border border-[#D4E4F4] space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-[#4F46E5] text-white flex items-center justify-center shrink-0 shadow-sm">
                            <FileDown class="w-5 h-5" />
                        </div>
                        <div>
                            <h3 class="admin-display text-base font-bold text-[#0B1F3A]">Reporte Ejecutivo Mensual</h3>
                            <p class="text-xs text-[#5A7490] mt-0.5">Ingresos, 20L, pedidos, clientes y bitácoras en un PDF.</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showMonthlyPdfModal = false"
                        class="w-8 h-8 rounded-xl bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0B1F3A] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Mes</label>
                        <select
                            v-model.number="pdfMonth"
                            class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0B1F3A] focus:border-[#4F46E5]"
                        >
                            <option v-for="m in pdfMonths" :key="m.value" :value="m.value">{{ m.label }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-[#5A7490] mb-1">Año</label>
                        <select
                            v-model.number="pdfYear"
                            class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-bold text-[#0B1F3A] focus:border-[#4F46E5]"
                        >
                            <option v-for="y in pdfYears" :key="y" :value="y">{{ y }}</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#E2EEF9]">
                    <button
                        type="button"
                        @click="showMonthlyPdfModal = false"
                        class="h-10 px-4 rounded-full bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0B1F3A] text-xs font-bold cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <a
                        :href="monthlyPdfUrl"
                        @click="showMonthlyPdfModal = false"
                        class="inline-flex items-center gap-1.5 h-10 px-5 rounded-full bg-[#4F46E5] hover:bg-[#4338CA] text-white text-xs font-bold shadow-sm transition"
                    >
                        <FileDown class="w-4 h-4" />
                        <span>Descargar PDF</span>
                    </a>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.admin-page {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.admin-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
@keyframes adminFadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.admin-anim-up {
    animation: adminFadeUp 0.42s cubic-bezier(0.22, 1, 0.36, 1) both;
}
.admin-delay-1 {
    animation-delay: 0.06s;
}
.admin-delay-2 {
    animation-delay: 0.12s;
}
</style>
