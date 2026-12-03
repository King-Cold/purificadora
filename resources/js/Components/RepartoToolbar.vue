<script setup>
import { ChevronDown, MapPin, Search, X } from 'lucide-vue-next';

const props = defineProps({
    searchQuery: {
        type: String,
        default: '',
    },
    searchPlaceholder: {
        type: String,
        default: 'Buscar cliente o calle...',
    },
    activeZone: {
        type: String,
        default: 'all',
    },
    activeZoneLabel: {
        type: String,
        default: 'Todas',
    },
    showZones: {
        type: Boolean,
        default: false,
    },
    zoneTabs: {
        type: Array,
        default: () => [],
    },
    zoneCounts: {
        type: Object,
        default: () => ({}),
    },
    showZoneFilter: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['update:searchQuery', 'update:showZones', 'select-zone']);
</script>

<template>
    <div class="bg-white rounded-2xl border border-[#DCE6F0] shadow-[0_1px_3px_rgba(15,36,66,0.05)] p-2.5 sm:p-3.5 space-y-2.5">
        <slot name="tabs" />

        <!-- Buscador + filtro por zona compacto -->
        <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
                <Search class="w-4 h-4 text-[#0071BA]/70 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                <input
                    :value="searchQuery"
                    @input="$emit('update:searchQuery', $event.target.value)"
                    type="text"
                    :placeholder="searchPlaceholder"
                    class="w-full h-10 pl-9 pr-8 rounded-xl border-[#DCE6F0] bg-[#F8FAFC] focus:bg-white text-xs sm:text-sm text-[#0F2442] placeholder:text-[#64748B] focus:border-[#0071BA] focus:ring-[#0071BA]"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    @click="$emit('update:searchQuery', '')"
                    aria-label="Limpiar búsqueda"
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-[#64748B] hover:text-[#0F2442] p-1 cursor-pointer"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <button
                v-if="showZoneFilter"
                type="button"
                @click="$emit('update:showZones', !showZones)"
                class="h-10 px-3 rounded-xl text-xs font-bold border transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                :class="activeZone !== 'all' || showZones
                    ? 'bg-[#0071BA] text-white border-[#0071BA] shadow-sm'
                    : 'bg-[#F8FAFC] text-[#334155] border-[#DCE6F0] hover:bg-[#EAF4FB]'"
            >
                <MapPin class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span class="max-w-[84px] truncate">{{ activeZone === 'all' ? 'Zona' : activeZoneLabel }}</span>
                <ChevronDown class="w-3.5 h-3.5 transition-transform" :class="{ 'rotate-180': showZones }" aria-hidden="true" />
            </button>
        </div>

        <!-- Selector desplegable de zonas -->
        <div v-if="showZoneFilter && showZones" class="flex items-center gap-1.5 overflow-x-auto pt-1.5 border-t border-[#E6EEF5]">
            <button
                v-for="z in zoneTabs"
                :key="z.key"
                type="button"
                @click="$emit('select-zone', z.key)"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition min-h-[34px] inline-flex items-center gap-1.5 shrink-0 cursor-pointer border"
                :class="activeZone === z.key
                    ? 'bg-[#0071BA] text-white border-[#0071BA] shadow-sm'
                    : 'bg-[#F8FAFC] text-[#334155] border-[#DCE6F0] hover:bg-[#EAF4FB]'"
            >
                <span>{{ z.label }}</span>
                <span
                    v-if="zoneCounts && zoneCounts[z.key] !== undefined"
                    class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums"
                    :class="activeZone === z.key ? 'bg-white/20 text-white' : 'bg-white text-[#0071BA] border border-[#DCE6F0]'"
                >
                    {{ zoneCounts[z.key] || 0 }}
                </span>
            </button>
        </div>
    </div>
</template>
