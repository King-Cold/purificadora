<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Activity, Clock, SlidersHorizontal } from 'lucide-vue-next';

const props = defineProps({
    movements: { type: Object, required: true },
    filters: {
        type: Object,
        default: () => ({ type: 'all', date_from: '', date_to: '' }),
    },
});

const movementRows = computed(() => props.movements?.data || []);

const filterType = ref(props.filters.type || 'all');
const filterDateFrom = ref(props.filters.date_from || '');
const filterDateTo = ref(props.filters.date_to || '');
const showDateFilters = ref(Boolean(props.filters.date_from || props.filters.date_to));

const applyFilters = () => {
    router.get(route('planta.history.index'), {
        type: filterType.value,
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

const formatDate = (dateString) => {
    if (!dateString) return '—';
    return new Date(dateString).toLocaleDateString('es-MX', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
};

const translateMovement = (type) => {
    const map = {
        plant_initial_count: { label: 'Conteo inicial', badge: 'bg-[#EBF4FC] text-[#0C2D48]' },
        plant_physical_recount: { label: 'Ajuste / reinicio', badge: 'bg-[#E6F7FA] text-[#0E7490]' },
        plant_washing_started: { label: 'Lavado iniciado', badge: 'bg-[#E0F2FE] text-[#0369A1]' },
        plant_washing_finished: { label: 'Llenado en Planta', badge: 'bg-[#ECFDF5] text-[#047857]' },
        truck_load_exchange: { label: 'Planta → Camión (Cambios)', badge: 'bg-[#EBF4FC] text-[#0369A1]' },
        truck_unload_exchange: { label: 'Camión → Planta (Cambios)', badge: 'bg-[#E6F7FA] text-[#0E7490]' },
        truck_load_fixed: { label: 'Planta → Camión (Fijos)', badge: 'bg-[#EBF4FC] text-[#0C2D48]' },
        plant_reception_fixed: { label: 'Recepción de Fijos', badge: 'bg-[#E6F7FA] text-[#0891B2]' },
        plant_prepared_fixed: { label: 'Fijos listos', badge: 'bg-[#ECFDF5] text-[#047857]' },
        exchange_new_entry: { label: 'Alta de nuevos', badge: 'bg-[#ECFDF5] text-[#047857]' },
        exchange_write_off: { label: 'Baja confirmada', badge: 'bg-[#FFF1F3] text-[#C91F47]' },
        exchange_recovery: { label: 'Recuperación', badge: 'bg-[#ECFDF5] text-[#047857]' },
        exchange_inconvenience_reported: { label: 'Sin localizar', badge: 'bg-[#FFFBEB] text-[#B45309]' },
        bottle_incident: { label: 'Incidencia', badge: 'bg-[#FFFBEB] text-[#B45309]' },
    };
    return map[type] || { label: type.replace(/_/g, ' '), badge: 'bg-[#EBF4FC] text-[#0C2D48]' };
};
</script>

<template>
    <Head title="Historial - Puritronic" />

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
                            Historial de Planta
                        </h1>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-white/15 text-xs font-bold text-white tabular-nums shrink-0">
                        {{ movements.total || 0 }} registros
                    </span>
                </div>
            </header>

            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1600px] px-3.5 sm:px-6 lg:px-8 pt-5 space-y-4">
                <!-- FILTROS Y MOVIMIENTOS -->
                <section class="rounded-[22px] border border-[#D4E4F4] bg-white shadow-[0_6px_20px_-12px_rgba(12,45,72,0.14)] overflow-hidden">
                    <div class="p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-[#EBF3FA]">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-[#0C2D48] text-white flex items-center justify-center shrink-0">
                                <Activity class="w-4 h-4" />
                            </div>
                            <h2 class="planta-display text-base font-bold text-[#0C2D48]">Bitácora cronológica</h2>
                        </div>

                        <form @submit.prevent="applyFilters" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2">
                            <div class="flex items-center gap-2">
                                <select
                                    v-model="filterType"
                                    @change="applyFilters"
                                    class="flex-1 sm:flex-initial h-10 text-xs font-bold rounded-full border-[#BFD6EC] bg-[#F4F9FD] text-[#0C2D48] focus:bg-white focus:border-[#0891B2] focus:ring-[#0891B2]/20"
                                >
                                    <option value="all">Todos los movimientos</option>
                                    <option value="ajustes">Ajustes, reinicios y altas</option>
                                    <option value="cargas">Subidas a Camión</option>
                                    <option value="descargas">Recepciones en Planta</option>
                                    <option value="llenado">Llenado en Planta</option>
                                    <option value="incidencias">Incidencias y resoluciones</option>
                                </select>

                                <button
                                    type="button"
                                    @click="showDateFilters = !showDateFilters"
                                    class="sm:hidden h-10 px-3.5 rounded-full text-xs font-bold border transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                                    :class="(showDateFilters || filterDateFrom || filterDateTo)
                                        ? 'bg-[#0891B2] text-white border-[#0891B2]'
                                        : 'bg-[#EBF4FC] text-[#0C2D48] border-[#BFD6EC]'"
                                >
                                    <SlidersHorizontal class="w-3.5 h-3.5" />
                                    <span>Fechas</span>
                                </button>
                            </div>

                            <div class="grid-cols-2 sm:flex items-center gap-2" :class="showDateFilters ? 'grid' : 'hidden sm:flex'">
                                <input v-model="filterDateFrom" type="date" @change="applyFilters" class="h-10 text-xs rounded-full border-[#BFD6EC] bg-[#F4F9FD] text-[#0C2D48] w-full sm:w-auto" />
                                <input v-model="filterDateTo" type="date" @change="applyFilters" class="h-10 text-xs rounded-full border-[#BFD6EC] bg-[#F4F9FD] text-[#0C2D48] w-full sm:w-auto" />
                            </div>

                            <button
                                v-if="filterType !== 'all' || filterDateFrom || filterDateTo"
                                type="button"
                                @click="clearFilters"
                                class="h-10 px-4 rounded-full bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0C2D48] text-xs font-bold cursor-pointer self-start sm:self-auto"
                            >
                                Limpiar
                            </button>
                        </form>
                    </div>

                    <div v-if="movementRows.length === 0" class="py-10 px-4 text-center text-xs text-[#64748B] bg-[#F4F9FD]">
                        No se encontraron movimientos con los filtros seleccionados.
                    </div>

                    <div v-else class="p-3.5 sm:p-4 space-y-2.5 bg-[#F4F9FD]">
                        <div
                            v-for="mov in movementRows"
                            :key="mov.id"
                            class="p-3.5 rounded-2xl bg-white border border-[#D4E4F4] shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs"
                        >
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold" :class="translateMovement(mov.movement_type).badge">
                                        {{ translateMovement(mov.movement_type).label }}
                                    </span>
                                    <span class="planta-display font-bold text-[#0C2D48] tabular-nums">{{ mov.quantity }} u.</span>
                                    <span v-if="mov.customer" class="text-[#2B95E0] font-semibold">
                                        · {{ mov.customer.nickname || mov.customer.name }}
                                    </span>
                                </div>
                                <p v-if="mov.notes" class="text-[#475569] leading-relaxed">{{ mov.notes }}</p>
                            </div>

                            <div class="text-[11px] text-[#64748B] sm:text-right shrink-0 tabular-nums">
                                <div class="font-bold text-[#0C2D48]">{{ formatDate(mov.created_at) }}</div>
                                <div>{{ mov.confirmed_by_user?.name || mov.user?.name || 'Sistema' }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="px-4 py-3.5 bg-white border-t border-[#EBF3FA]">
                        <PaginationBar :paginator="movements" item-label="registros" theme="repartidor" />
                    </div>
                </section>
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
