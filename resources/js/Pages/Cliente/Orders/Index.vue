<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    RefreshCw,
    Truck,
    Droplets,
    Package,
    MapPin,
    ChevronRight,
    Clock,
    Star,
} from 'lucide-vue-next';

const props = defineProps({
    orders: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ status: 'all' }),
    },
    activeOrder: {
        type: Object,
        default: null,
    },
    customer: {
        type: Object,
        default: null,
    },
    last_updated_at: {
        type: String,
        default: '',
    },
});

const normalizeFilterStatus = (status) => {
    if (['active', 'pending', 'confirmed', 'in_process', 'in_route', 'incident'].includes(status)) {
        return 'active';
    }
    if (['finished', 'delivered', 'cancelled'].includes(status)) {
        return 'finished';
    }
    return 'all';
};

const selectedStatus = ref(normalizeFilterStatus(props.filters.status || 'all'));
const isRefreshing = ref(false);

useAutoRefreshOnFocus(['orders', 'activeOrder', 'last_updated_at']);

const filterTabs = [
    { key: 'all', label: 'Todos', activeClass: 'bg-[#0B3B78] text-white shadow-sm' },
    { key: 'active', label: 'En curso', activeClass: 'bg-[#087FC4] text-white shadow-sm' },
    { key: 'finished', label: 'Finalizados', activeClass: 'bg-[#15803D] text-white shadow-sm' },
];

const applyStatusFilter = (status) => {
    selectedStatus.value = status;
    router.get(
        route('cliente.orders.index'),
        { status },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const refreshList = () => {
    isRefreshing.value = true;
    router.reload({
        preserveScroll: true,
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
};

const getStageBadge = (order) => {
    const key = order.operational_progress?.overall_stage_key || order.status;
    if (key === 'cancelado' || order.status === 'cancelled') {
        return {
            label: order.operational_progress?.overall_stage_label || order.status_label,
            classes: 'bg-[#FFF1F3] text-[#C91F47]',
            dot: 'bg-[#C91F47]',
            orb: 'bg-[#FFF1F3]',
        };
    }
    if (key === 'entregado') {
        return {
            label: order.operational_progress?.overall_stage_label || order.status_label,
            classes: 'bg-[#E8F8F0] text-[#15803D]',
            dot: 'bg-[#16A34A]',
            orb: 'bg-[#ECFDF5]',
        };
    }
    if (key === 'en_reparticion' || key === 'asignado_a_ruta') {
        return {
            label: order.operational_progress?.overall_stage_label || order.status_label,
            classes: 'bg-[#E5F4FD] text-[#087FC4]',
            dot: 'bg-[#087FC4]',
            orb: 'bg-[#EEF7FE]',
        };
    }
    if (
        key === 'confirmado' ||
        key === 'listo_para_entregar' ||
        key === 'lavando' ||
        key === 'llevando_a_planta' ||
        order.status === 'confirmed'
    ) {
        return {
            label: order.operational_progress?.overall_stage_label || order.status_label,
            classes: 'bg-[#E5F4FD] text-[#087FC4]',
            dot: 'bg-[#087FC4]',
            orb: 'bg-[#EEF7FE]',
        };
    }
    return {
        label: order.operational_progress?.overall_stage_label || order.status_label,
        classes: 'bg-[#E8F1FA] text-[#0B3B78]',
        dot: 'bg-[#0B3B78]',
        orb: 'bg-[#EEF7FE]',
    };
};

const getBottleSummary = (order) => {
    const fixed = Number(order.fixed_quantity || 0);
    const exchange = Number(order.exchange_quantity || 0);
    const total = Number(order.total_bottles || 0);

    if (fixed > 0 && exchange > 0) {
        return { isFixed: false, text: `${fixed} Fijos + ${exchange} de Cambio` };
    }
    if (fixed > 0) {
        return { isFixed: true, text: `${fixed} ${fixed === 1 ? 'botellón Fijo' : 'botellones Fijos'}` };
    }
    const qty = exchange || total;
    return { isFixed: false, text: `${qty} ${qty === 1 ? 'botellón de Cambio' : 'botellones de Cambio'}` };
};

const ordersList = computed(() => props.orders?.data ?? []);
const totalOrdersCount = computed(() => props.orders?.total ?? ordersList.value.length);
</script>

<template>
    <Head title="Mis pedidos" />

    <AuthenticatedLayout>
        <div class="client-orders-page bg-[#F5FAFF] min-h-full pb-8 lg:pb-10">
            <!-- ========================================== -->
            <!-- 1. ENCABEZADO SÓLIDO Y LIMPIO              -->
            <!-- ========================================== -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#07377B] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(6,46,104,0.38)]">
                <div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7">
                    <div class="orders-anim-up flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-[11px] sm:text-xs font-medium tracking-[0.04em] uppercase text-[#9BC7EC]">
                                Historial · 20 L
                            </p>
                            <h1 class="client-display text-[24px] sm:text-[32px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                                Mis pedidos
                            </h1>
                            <p class="text-xs sm:text-[13px] text-[#CFE6FA] mt-1 tabular-nums">
                                {{ totalOrdersCount === 1 ? '1 pedido registrado' : `${totalOrdersCount} pedidos registrados` }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2.5 shrink-0">
                            <Link
                                v-if="!activeOrder"
                                :href="route('cliente.orders.create')"
                                class="client-display hidden sm:inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-full text-sm font-semibold text-[#0B3B78] bg-white hover:bg-[#E5F4FD] shadow-sm transition"
                            >
                                <Droplets class="w-4 h-4 text-[#087FC4]" aria-hidden="true" />
                                <span>Pedir agua</span>
                            </Link>

                            <Link
                                v-else
                                :href="route('cliente.orders.show', activeOrder.id)"
                                class="client-display hidden sm:inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-full text-sm font-semibold text-[#0B3B78] bg-white hover:bg-[#E5F4FD] shadow-sm transition"
                            >
                                <Truck class="w-4 h-4 text-[#087FC4]" aria-hidden="true" />
                                <span>Seguir pedido</span>
                            </Link>

                            <button
                                type="button"
                                @click="refreshList"
                                :disabled="isRefreshing"
                                aria-label="Actualizar listado de pedidos"
                                title="Actualizar"
                                class="inline-flex items-center justify-center h-11 w-11 rounded-full text-white bg-white/15 hover:bg-white/25 border border-white/20 transition cursor-pointer disabled:opacity-60"
                            >
                                <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': isRefreshing }" aria-hidden="true" />
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 sm:pt-6 space-y-5">
                <!-- ========================================== -->
                <!-- 2. FILTROS SEGMENTADOS EN PÍLDORA          -->
                <!-- ========================================== -->
                <div
                    class="orders-anim-up orders-delay-1 rounded-full bg-white border border-[#DCEAF3] p-1 shadow-[0_6px_18px_-14px_rgba(11,59,120,0.16)] grid grid-cols-3 gap-1 w-full sm:w-auto sm:inline-grid"
                    role="group"
                    aria-label="Filtrar pedidos por estado"
                >
                    <button
                        v-for="tab in filterTabs"
                        :key="tab.key"
                        type="button"
                        @click="applyStatusFilter(tab.key)"
                        :aria-pressed="selectedStatus === tab.key"
                        class="client-display min-w-0 px-3 sm:px-5 py-2 min-h-[40px] rounded-full text-xs sm:text-[13px] font-semibold text-center truncate transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                        :class="selectedStatus === tab.key
                            ? tab.activeClass
                            : 'text-[#5E7187] hover:bg-[#F4FAFE] hover:text-[#0B2559]'"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <!-- ========================================== -->
                <!-- 3. LISTADO MINIMALISTA Y LIMPIO            -->
                <!-- ========================================== -->
                <section v-if="ordersList.length > 0" aria-label="Listado de pedidos" class="orders-anim-up orders-delay-2 space-y-3">
                    <div class="flex items-center justify-between px-0.5">
                        <div class="flex items-center gap-2">
                            <span class="h-4 w-[3px] rounded-full bg-[#087FC4]" aria-hidden="true"></span>
                            <h2 class="client-display text-[15px] sm:text-base font-bold text-[#0B2559]">
                                {{ selectedStatus === 'active' ? 'Pedidos en curso' : selectedStatus === 'finished' ? 'Pedidos finalizados' : 'Todos tus pedidos' }}
                            </h2>
                        </div>
                        <span class="text-xs font-medium text-[#64748B] tabular-nums">
                            {{ ordersList.length }} {{ ordersList.length === 1 ? 'resultado' : 'resultados' }}
                        </span>
                    </div>

                    <!-- Escritorio -->
                    <div class="hidden md:block rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-[#F7FBFF] border-b border-[#E6F1F8] text-[11px] font-semibold uppercase tracking-[0.06em] text-[#64748B]">
                                    <th class="py-3.5 px-5">Folio y fecha</th>
                                    <th class="py-3.5 px-5">Estado</th>
                                    <th class="py-3.5 px-5">Botellones</th>
                                    <th class="py-3.5 px-5">Entrega</th>
                                    <th class="py-3.5 px-5 text-right">Detalle</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#EDF4FA]">
                                <tr v-for="order in ordersList" :key="order.id" class="hover:bg-[#F7FBFF] transition">
                                    <td class="py-4 px-5">
                                        <div class="flex items-center gap-2">
                                            <span class="client-display text-sm font-bold text-[#0B2559] tabular-nums">
                                                {{ order.folio }}
                                            </span>
                                            <span v-if="order.is_active" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#E5F4FD] text-[#087FC4]">
                                                En curso
                                            </span>
                                        </div>
                                        <span class="text-xs text-[#64748B] flex items-center gap-1 mt-1 tabular-nums">
                                            <Clock class="w-3.5 h-3.5 text-[#94A3B8]" aria-hidden="true" />
                                            {{ order.created_at }}
                                        </span>
                                    </td>

                                    <td class="py-4 px-5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold"
                                                :class="getStageBadge(order).classes"
                                            >
                                                <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="getStageBadge(order).dot"></span>
                                                {{ getStageBadge(order).label }}
                                            </span>
                                            <span
                                                v-if="order.has_review"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4FAFE] text-[#0B2559] border border-[#DCEAF3]"
                                            >
                                                <Star class="w-3 h-3 fill-[#F59E0B] text-[#F59E0B]" aria-hidden="true" />
                                                {{ order.review_rating }}
                                            </span>
                                        </div>
                                    </td>

                                    <td class="py-4 px-5 text-xs font-semibold text-[#0B2559]">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="h-7 w-7 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center shrink-0">
                                                <Package v-if="getBottleSummary(order).isFixed" class="w-3.5 h-3.5 text-[#0B3B78]" aria-hidden="true" />
                                                <Droplets v-else class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                            </span>
                                            <span>{{ getBottleSummary(order).text }}</span>
                                        </span>
                                    </td>

                                    <td class="py-4 px-5 text-xs text-[#5E7187]">
                                        <div class="flex items-start gap-1.5">
                                            <MapPin class="w-3.5 h-3.5 text-[#15803D] mt-0.5 shrink-0" aria-hidden="true" />
                                            <div>
                                                <span class="font-semibold text-[#0B2559] block">{{ order.delivery_street }}</span>
                                                <span v-if="order.delivery_zone_label" class="text-[11px] text-[#64748B]">
                                                    {{ order.delivery_zone_label }}
                                                </span>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="py-4 px-5 text-right">
                                        <Link
                                            :href="route('cliente.orders.show', order.id)"
                                            class="client-display inline-flex items-center justify-center gap-1 px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold text-[#0B3B78] bg-[#EEF7FE] hover:bg-[#E0F2FE] transition"
                                        >
                                            <span>Ver</span>
                                            <ChevronRight class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Móvil: tarjetas minimalistas a juego con el Inicio -->
                    <div class="grid grid-cols-1 gap-3 md:hidden">
                        <Link
                            v-for="order in ordersList"
                            :key="order.id"
                            :href="route('cliente.orders.show', order.id)"
                            class="relative overflow-hidden block rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 active:scale-[0.99] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                        >
                            <!-- Círculo decorativo sutil superior derecho -->
                            <div
                                aria-hidden="true"
                                class="pointer-events-none absolute -right-7 -top-7 w-24 h-24 rounded-full"
                                :class="getStageBadge(order).orb"
                            ></div>

                            <div class="relative z-10 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="h-10 w-10 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center shrink-0">
                                        <Package v-if="getBottleSummary(order).isFixed" class="w-4 h-4 text-[#0B3B78]" aria-hidden="true" />
                                        <Droplets v-else class="w-4 h-4 text-[#087FC4]" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="client-display text-[15px] font-bold text-[#0B2559] tabular-nums">
                                                {{ order.folio }}
                                            </span>
                                            <span v-if="order.is_active" class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#E5F4FD] text-[#087FC4]">
                                                Activo
                                            </span>
                                        </div>
                                        <p class="text-xs font-medium text-[#5E7187] truncate mt-0.5">
                                            {{ getBottleSummary(order).text }}
                                        </p>
                                    </div>
                                </div>

                                <span class="h-8 w-8 rounded-full bg-[#F4FAFE] text-[#087FC4] flex items-center justify-center shrink-0">
                                    <ChevronRight class="w-4 h-4" aria-hidden="true" />
                                </span>
                            </div>

                            <div class="relative z-10 mt-3 pt-2.5 border-t border-[#EDF4FA] flex items-center justify-between gap-2">
                                <span class="text-[11px] text-[#64748B] flex items-center gap-1 tabular-nums">
                                    <Clock class="w-3 h-3 text-[#94A3B8]" aria-hidden="true" />
                                    {{ order.created_at }}
                                </span>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span
                                        v-if="order.has_review"
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#F4FAFE] text-[#0B2559] border border-[#DCEAF3]"
                                    >
                                        <Star class="w-3 h-3 fill-[#F59E0B] text-[#F59E0B]" aria-hidden="true" />
                                        {{ order.review_rating }}
                                    </span>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold"
                                        :class="getStageBadge(order).classes"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full shrink-0" :class="getStageBadge(order).dot"></span>
                                        {{ getStageBadge(order).label }}
                                    </span>
                                </div>
                            </div>
                        </Link>
                    </div>

                    <!-- Paginación -->
                    <div
                        v-if="orders.links && orders.links.length > 3"
                        class="mt-4 rounded-[22px] bg-white border border-[#DCEAF3] px-4 pb-4 shadow-[0_8px_24px_-16px_rgba(11,59,120,0.12)]"
                    >
                        <PaginationBar :paginator="orders" item-label="pedidos" :preserve-state="false" />
                    </div>
                </section>

                <!-- Estado vacío limpio -->
                <section v-else class="orders-anim-up orders-delay-2 rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-8 sm:p-10 text-center space-y-4">
                    <div class="mx-auto h-14 w-14 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center">
                        <Droplets class="w-7 h-7" aria-hidden="true" />
                    </div>
                    <div class="space-y-1 max-w-sm mx-auto">
                        <h2 class="client-display text-base sm:text-lg font-bold text-[#0B2559]">
                            {{ selectedStatus === 'all' ? 'Aún no tienes pedidos' : 'Sin pedidos en esta categoría' }}
                        </h2>
                        <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed">
                            {{ selectedStatus === 'all'
                                ? 'Cuando solicites tus botellones de agua purificada podrás seguir cada etapa desde aquí.'
                                : 'Prueba seleccionando otra pestaña arriba o ver todos tus pedidos.' }}
                        </p>
                    </div>
                    <div class="pt-1 flex flex-wrap justify-center gap-3">
                        <button
                            v-if="selectedStatus !== 'all'"
                            type="button"
                            @click="applyStatusFilter('all')"
                            class="client-display px-5 py-2.5 min-h-[44px] rounded-full text-xs sm:text-sm font-semibold text-[#0B3B78] bg-[#EEF7FE] hover:bg-[#E0F2FE] transition cursor-pointer"
                        >
                            Ver todos
                        </button>
                        <Link
                            v-else-if="!activeOrder"
                            :href="route('cliente.orders.create')"
                            class="client-display inline-flex items-center gap-2 px-6 py-2.5 min-h-[44px] rounded-full text-xs sm:text-sm font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] shadow-sm transition"
                        >
                            <Droplets class="w-4 h-4 text-[#7DD3FC]" aria-hidden="true" />
                            <span>Hacer mi primer pedido</span>
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.client-orders-page {
    font-family: 'Manrope', 'Inter', system-ui, -apple-system, sans-serif;
}

.client-display {
    font-family: 'Outfit', 'Manrope', system-ui, -apple-system, sans-serif;
}

@keyframes ordersFadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.orders-anim-up {
    animation: ordersFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.orders-delay-1 {
    animation-delay: 0.06s;
}

.orders-delay-2 {
    animation-delay: 0.12s;
}

@media (prefers-reduced-motion: reduce) {
    .orders-anim-up {
        animation: none !important;
    }
}
</style>
