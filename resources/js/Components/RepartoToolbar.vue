<script setup>
import { computed } from 'vue';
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
    tone: {
        type: String,
        default: 'azul', // 'turquesa' | 'morado' | 'azul'
    },
});

defineEmits(['update:searchQuery', 'update:showZones', 'select-zone']);

const toneClasses = computed(() => {
    switch (props.tone) {
        case 'turquesa':
            return {
                activeBtn: 'bg-[#089D9B] text-white border-[#089D9B] shadow-sm',
                hoverBtn: 'hover:bg-[#DCF6F6] hover:text-[#077B79]',
                focusInput: 'focus:border-[#089D9B] focus:ring-[#089D9B]',
                iconText: 'text-[#089D9B]',
                countBadge: 'bg-white text-[#089D9B] border border-[#99E6E5]',
            };
        case 'morado':
            return {
                activeBtn: 'bg-[#5F5DC4] text-white border-[#5F5DC4] shadow-sm',
                hoverBtn: 'hover:bg-[#ECECFB] hover:text-[#4F4DB2]',
                focusInput: 'focus:border-[#5F5DC4] focus:ring-[#5F5DC4]',
                iconText: 'text-[#5F5DC4]',
                countBadge: 'bg-white text-[#5F5DC4] border border-[#C9C8EC]',
            };
        default:
            return {
                activeBtn: 'bg-[#598FEF] text-white border-[#598FEF] shadow-sm',
                hoverBtn: 'hover:bg-[#EEF4FE] hover:text-[#3B76DF]',
                focusInput: 'focus:border-[#598FEF] focus:ring-[#598FEF]',
                iconText: 'text-[#598FEF]',
                countBadge: 'bg-white text-[#3B76DF] border border-[#C5DAFC]',
            };
    }
});
</script>

<template>
    <div class="bg-white rounded-2xl border border-[#E6E4F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] p-2.5 sm:p-3.5 space-y-2.5">
        <slot name="tabs" />

        <!-- Buscador + filtro por zona compacto -->
        <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
                <Search class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none opacity-75" :class="toneClasses.iconText" aria-hidden="true" />
                <input
                    :value="searchQuery"
                    @input="$emit('update:searchQuery', $event.target.value)"
                    type="text"
                    :placeholder="searchPlaceholder"
                    class="w-full h-10 pl-9 pr-8 rounded-xl border-[#E6E4F0] bg-[#F8F8FC] focus:bg-white text-xs sm:text-sm text-[#1E1545] placeholder:text-[#747181]"
                    :class="toneClasses.focusInput"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    @click="$emit('update:searchQuery', '')"
                    aria-label="Limpiar búsqueda"
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-[#747181] hover:text-[#1E1545] p-1 cursor-pointer"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <button
                v-if="showZoneFilter"
                type="button"
                @click="$emit('update:showZones', !showZones)"
                class="h-10 px-3 rounded-xl text-xs font-bold border transition-colors inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                :class="activeZone !== 'all' || showZones
                    ? toneClasses.activeBtn
                    : `bg-[#F8F8FC] text-[#334155] border-[#E6E4F0] ${toneClasses.hoverBtn}`"
            >
                <MapPin class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span class="max-w-[84px] truncate">{{ activeZone === 'all' ? 'Zona' : activeZoneLabel }}</span>
                <ChevronDown class="w-3.5 h-3.5 transition-transform" :class="{ 'rotate-180': showZones }" aria-hidden="true" />
            </button>
        </div>

        <!-- Selector desplegable de zonas -->
        <div v-if="showZoneFilter && showZones" class="flex items-center gap-1.5 overflow-x-auto pt-1.5 border-t border-[#ECEAF4]">
            <button
                v-for="z in zoneTabs"
                :key="z.key"
                type="button"
                @click="$emit('select-zone', z.key)"
                class="px-3 py-1.5 rounded-xl text-xs font-semibold transition-colors min-h-[34px] inline-flex items-center gap-1.5 shrink-0 cursor-pointer border"
                :class="activeZone === z.key
                    ? toneClasses.activeBtn
                    : `bg-[#F8F8FC] text-[#334155] border-[#E6E4F0] ${toneClasses.hoverBtn}`"
            >
                <span>{{ z.label }}</span>
                <span
                    v-if="zoneCounts && zoneCounts[z.key] !== undefined"
                    class="px-1.5 py-0.5 rounded-md text-[10px] font-bold tabular-nums"
                    :class="activeZone === z.key ? 'bg-white/25 text-white' : toneClasses.countBadge"
                >
                    {{ zoneCounts[z.key] || 0 }}
                </span>
            </button>
        </div>
    </div>
</template>
