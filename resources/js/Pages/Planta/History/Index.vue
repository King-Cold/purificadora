<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { Activity, Clock, Search, SlidersHorizontal, User, X } from 'lucide-vue-next';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';

useAutoRefreshOnFocus(['movements']);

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
const searchQuery = ref('');
const showDateFilters = ref(Boolean(props.filters.date_from || props.filters.date_to));

const filteredMovementRows = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return movementRows.value;
    return movementRows.value.filter((mov) => {
        const label = translateMovement(mov.movement_type).label.toLowerCase();
        const notes = (mov.notes || '').toLowerCase();
        const customer = `${mov.customer?.nickname || ''} ${mov.customer?.name || ''}`.toLowerCase();
        const actor = (mov.confirmed_by_user?.name || mov.user?.name || 'sistema').toLowerCase();
        return label.includes(q) || notes.includes(q) || customer.includes(q) || actor.includes(q);
    });
});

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
    searchQuery.value = '';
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
        plant_initial_count: { label: 'Conteo inicial', tile: 'bg-[#0C2D48]', dot: 'bg-[#0C2D48]' },
        plant_physical_recount: { label: 'Ajuste / reinicio', tile: 'bg-[#0C2D48]', dot: 'bg-[#0C2D48]' },
        plant_washing_started: { label: 'Lavado iniciado', tile: 'bg-[#2B95E0]', dot: 'bg-[#2B95E0]' },
        plant_washing_finished: { label: 'Llenado en Planta', tile: 'bg-[#0891B2]', dot: 'bg-[#0891B2]' },
        truck_load_exchange: { label: 'Planta → Camión (Cambios)', tile: 'bg-[#0C2D48]', dot: 'bg-[#0C2D48]' },
        truck_unload_exchange: { label: 'Camión → Planta (Cambios)', tile: 'bg-[#0891B2]', dot: 'bg-[#0891B2]' },
        truck_load_fixed: { label: 'Planta → Camión (Fijos)', tile: 'bg-[#0C2D48]', dot: 'bg-[#0C2D48]' },
        plant_reception_fixed: { label: 'Recepción de Fijos', tile: 'bg-[#2B95E0]', dot: 'bg-[#2B95E0]' },
        plant_prepared_fixed: { label: 'Fijos listos', tile: 'bg-[#0891B2]', dot: 'bg-[#0891B2]' },
        exchange_new_entry: { label: 'Alta de nuevos', tile: 'bg-[#0891B2]', dot: 'bg-[#0891B2]' },
        exchange_write_off: { label: 'Baja confirmada', tile: 'bg-[#C91F47]', dot: 'bg-[#C91F47]' },
        exchange_recovery: { label: 'Recuperación', tile: 'bg-[#0891B2]', dot: 'bg-[#0891B2]' },
        exchange_inconvenience_reported: { label: 'Sin localizar', tile: 'bg-[#D97706]', dot: 'bg-[#D97706]' },
        bottle_incident: { label: 'Incidencia', tile: 'bg-[#D97706]', dot: 'bg-[#D97706]' },
    };
    return map[type] || { label: type.replace(/_/g, ' '), tile: 'bg-[#0C2D48]', dot: 'bg-[#0C2D48]' };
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
                            <div class="relative flex-1 sm:flex-initial sm:w-52">
                                <Search class="w-3.5 h-3.5 text-[#5A7490] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Buscar cliente, nota o usuario..."
                                    class="w-full h-10 pl-9 pr-8 text-xs font-medium rounded-full border-[#BFD6EC] bg-[#F4F9FD] text-[#0C2D48] placeholder:text-[#64748B] focus:bg-white focus:border-[#0891B2] focus:ring-[#0891B2]/20"
                                />
                                <button
                                    v-if="searchQuery"
                                    type="button"
                                    @click="searchQuery = ''"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 p-1 rounded-full text-[#5A7490] hover:text-[#0C2D48] cursor-pointer"
                                    aria-label="Limpiar búsqueda"
                                >
                                    <X class="w-3.5 h-3.5" />
                                </button>
                            </div>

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
                                v-if="filterType !== 'all' || filterDateFrom || filterDateTo || searchQuery"
                                type="button"
                                @click="clearFilters"
                                class="h-10 px-4 rounded-full bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0C2D48] text-xs font-bold cursor-pointer self-start sm:self-auto"
                            >
                                Limpiar
                            </button>
                        </form>
                    </div>

                    <div v-if="filteredMovementRows.length === 0" class="py-10 px-4 text-center text-xs text-[#64748B] bg-[#F4F9FD]">
                        No se encontraron movimientos con los filtros seleccionados.
                    </div>

                    <div v-else class="p-3.5 sm:p-5 grid grid-cols-1 lg:grid-cols-2 gap-3 bg-[#EBF3FA]/65">
                        <article
                            v-for="mov in filteredMovementRows"
                            :key="mov.id"
                            class="rounded-[20px] bg-white border border-[#D4E4F4] shadow-[0_6px_18px_-14px_rgba(12,45,72,0.22)] p-3.5 sm:p-4 flex flex-col justify-between gap-3 transition hover:border-[#2B95E0]/60"
                        >
                            <!-- Fila superior: Bloque sólido de cantidad + tipo y cliente -->
                            <div class="flex items-start gap-3">
                                <div
                                    class="w-12 h-12 rounded-2xl text-white flex flex-col items-center justify-center shrink-0 shadow-sm"
                                    :class="translateMovement(mov.movement_type).tile"
                                >
                                    <span class="planta-display text-lg font-extrabold leading-none tabular-nums">
                                        {{ mov.quantity }}
                                    </span>
                                    <span class="text-[9px] font-bold uppercase tracking-wider text-white/85 mt-0.5 leading-none">
                                        u.
                                    </span>
                                </div>

                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 class="planta-display text-[13.5px] sm:text-sm font-bold text-[#0C2D48] leading-snug break-words">
                                            {{ translateMovement(mov.movement_type).label }}
                                        </h3>
                                        <span
                                            v-if="mov.customer"
                                            class="px-2.5 py-0.5 rounded-full bg-[#F4F9FD] border border-[#BFD6EC] text-[11px] font-bold text-[#0C2D48] shrink-0"
                                        >
                                            {{ mov.customer.nickname || mov.customer.name }}
                                        </span>
                                    </div>
                                    <p v-if="mov.notes" class="text-xs text-[#475569] leading-relaxed break-words">
                                        {{ mov.notes }}
                                    </p>
                                </div>
                            </div>

                            <!-- Pie compacto: responsable + fecha -->
                            <div class="pt-2.5 border-t border-[#EBF3FA] flex items-center justify-between gap-2 text-[11px] text-[#5A7490]">
                                <span class="inline-flex items-center gap-1.5 font-bold text-[#0C2D48] min-w-0 truncate">
                                    <User class="w-3.5 h-3.5 text-[#0891B2] shrink-0" />
                                    <span class="truncate">{{ mov.confirmed_by_user?.name || mov.user?.name || 'Sistema' }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1 font-semibold tabular-nums shrink-0">
                                    <Clock class="w-3 h-3 text-[#2B95E0] shrink-0" />
                                    <span>{{ formatDate(mov.created_at) }}</span>
                                </span>
                            </div>
                        </article>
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
