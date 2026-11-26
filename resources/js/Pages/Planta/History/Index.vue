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
        plant_initial_count: { label: 'Conteo inicial', badge: 'bg-[#F4F3F8] text-[#1E1545]' },
        plant_physical_recount: { label: 'Ajuste / reinicio', badge: 'bg-[#E5F4FD] text-[#0071BA]' },
        plant_washing_started: { label: 'Lavado iniciado', badge: 'bg-[#E0F2FE] text-[#0284C7]' },
        plant_washing_finished: { label: 'Llenado en Planta', badge: 'bg-[#E6F7EE] text-[#26845B]' },
        truck_load_exchange: { label: 'Planta → Camión (Cambios)', badge: 'bg-[#E5F4FD] text-[#0071BA]' },
        truck_unload_exchange: { label: 'Camión → Planta (Cambios)', badge: 'bg-[#EEEAF7] text-[#1E1545]' },
        truck_load_fixed: { label: 'Planta → Camión (Fijos)', badge: 'bg-[#E5F4FD] text-[#0071BA]' },
        plant_reception_fixed: { label: 'Recepción de Fijos', badge: 'bg-[#EEEAF7] text-[#1E1545]' },
        plant_prepared_fixed: { label: 'Fijos listos', badge: 'bg-[#E6F7EE] text-[#26845B]' },
        exchange_new_entry: { label: 'Alta de nuevos', badge: 'bg-[#E6F7EE] text-[#26845B]' },
        exchange_write_off: { label: 'Baja confirmada', badge: 'bg-[#FCECEF] text-[#E82147]' },
        exchange_recovery: { label: 'Recuperación', badge: 'bg-[#E6F7EE] text-[#26845B]' },
        exchange_inconvenience_reported: { label: 'Sin localizar', badge: 'bg-[#FEF3C7] text-[#B45309]' },
        bottle_incident: { label: 'Incidencia', badge: 'bg-[#FEF3C7] text-[#B45309]' },
    };
    return map[type] || { label: type.replace(/_/g, ' '), badge: 'bg-[#F4F3F8] text-[#1E1545]' };
};
</script>

<template>
    <Head title="Historial - Puritronic" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Historial de Planta"
                :icon-component="Clock"
                accent="blue"
                compact-mobile
                :badge-text="`${movements.total || 0} registros`"
                :breadcrumbs="[
                    { label: 'Planta', href: route('planta.dashboard') },
                    { label: 'Historial' },
                ]"
            />
        </template>

        <div class="bg-[#F5F4F8] min-h-full py-4 sm:py-7">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1600px] px-4 sm:px-6 lg:px-8 space-y-4 sm:space-y-5">

                <!-- FILTROS Y MOVIMIENTOS -->
                <section class="rounded-2xl border border-[#E9E7F0] bg-white p-4 sm:p-6 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-[#F4F3F8]">
                        <div class="flex items-center gap-2">
                            <Activity class="w-4 h-4 text-[#0071BA]" />
                            <h2 class="text-base font-bold text-[#1E1545]">Bitácora cronológica</h2>
                        </div>

                        <form @submit.prevent="applyFilters" class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2">
                            <div class="flex items-center gap-2">
                                <select
                                    v-model="filterType"
                                    @change="applyFilters"
                                    class="flex-1 sm:flex-initial h-10 text-xs font-semibold rounded-xl border-[#E9E7F0] text-[#1E1545] focus:border-[#0071BA] focus:ring-[#0071BA]"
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
                                    class="sm:hidden h-10 px-3 rounded-xl text-xs font-bold border transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                                    :class="(showDateFilters || filterDateFrom || filterDateTo)
                                        ? 'bg-[#1E1545] text-white border-[#1E1545]'
                                        : 'bg-[#F8F7FC] text-[#292638] border-[#E9E7F0]'"
                                >
                                    <SlidersHorizontal class="w-3.5 h-3.5" />
                                    <span>Fechas</span>
                                </button>
                            </div>

                            <div class="grid-cols-2 sm:flex items-center gap-2" :class="showDateFilters ? 'grid' : 'hidden sm:flex'">
                                <input v-model="filterDateFrom" type="date" @change="applyFilters" class="h-10 text-xs rounded-xl border-[#E9E7F0] text-[#1E1545] w-full sm:w-auto" />
                                <input v-model="filterDateTo" type="date" @change="applyFilters" class="h-10 text-xs rounded-xl border-[#E9E7F0] text-[#1E1545] w-full sm:w-auto" />
                            </div>

                            <button
                                v-if="filterType !== 'all' || filterDateFrom || filterDateTo"
                                type="button"
                                @click="clearFilters"
                                class="h-10 px-3 rounded-xl bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#1E1545] text-xs font-bold cursor-pointer self-start sm:self-auto"
                            >
                                Limpiar
                            </button>
                        </form>
                    </div>

                    <div v-if="movementRows.length === 0" class="py-10 text-center text-xs text-[#747181]">
                        No se encontraron movimientos con los filtros seleccionados.
                    </div>

                    <div v-else class="divide-y divide-[#F4F3F8]">
                        <div
                            v-for="mov in movementRows"
                            :key="mov.id"
                            class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs"
                        >
                            <div class="space-y-1 min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded-lg text-[11px] font-bold" :class="translateMovement(mov.movement_type).badge">
                                        {{ translateMovement(mov.movement_type).label }}
                                    </span>
                                    <span class="font-bold text-[#1E1545] tabular-nums">{{ mov.quantity }} u.</span>
                                    <span v-if="mov.customer" class="text-[#0071BA] font-semibold">
                                        · {{ mov.customer.nickname || mov.customer.name }}
                                    </span>
                                </div>
                                <p v-if="mov.notes" class="text-[#292638] leading-relaxed">{{ mov.notes }}</p>
                            </div>

                            <div class="text-[11px] text-[#747181] sm:text-right shrink-0 tabular-nums">
                                <div class="font-semibold text-[#1E1545]">{{ formatDate(mov.created_at) }}</div>
                                <div>{{ mov.confirmed_by_user?.name || mov.user?.name || 'Sistema' }}</div>
                            </div>
                        </div>
                    </div>

                    <PaginationBar :paginator="movements" item-label="registros" />
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
