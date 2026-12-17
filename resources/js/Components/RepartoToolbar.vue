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
                activeBtn: 'bg-[#0F2942] text-white border-[#0F2942] shadow-sm',
                hoverBtn: 'hover:bg-[#E8F4FC] hover:text-[#0F2942]',
                focusInput: 'focus:border-[#0F2942] focus:ring-[#0F2942]/20',
                iconText: 'text-[#0F2942]',
                countBadge: 'bg-white text-[#0F2942] border border-[#C5DCF0]',
            };
        case 'morado':
            return {
                activeBtn: 'bg-[#2B95E0] text-white border-[#2B95E0] shadow-sm',
                hoverBtn: 'hover:bg-[#E8F4FC] hover:text-[#0F2942]',
                focusInput: 'focus:border-[#2B95E0] focus:ring-[#2B95E0]/20',
                iconText: 'text-[#2B95E0]',
                countBadge: 'bg-white text-[#2B95E0] border border-[#C4E0F5]',
            };
        default:
            return {
                activeBtn: 'bg-[#10B981] text-white border-[#10B981] shadow-sm',
                hoverBtn: 'hover:bg-[#ECFDF5] hover:text-[#059669]',
                focusInput: 'focus:border-[#10B981] focus:ring-[#10B981]/20',
                iconText: 'text-[#059669]',
                countBadge: 'bg-white text-[#059669] border border-[#A7F3D0]',
            };
    }
});
</script>

<template>
    <div class="bg-white rounded-[22px] border border-[#C5DCF0] shadow-[0_6px_20px_-14px_rgba(15,41,66,0.2)] p-3 sm:p-4 space-y-2.5">
        <slot name="tabs" />

        <!-- Buscador + filtro por zona compacto -->
        <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
                <Search class="w-4 h-4 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none opacity-80" :class="toneClasses.iconText" aria-hidden="true" />
                <input
                    :value="searchQuery"
                    @input="$emit('update:searchQuery', $event.target.value)"
                    type="text"
                    :placeholder="searchPlaceholder"
                    class="w-full h-10 pl-10 pr-8 rounded-full border-[#C5DCF0] bg-[#F1F6FB] focus:bg-white text-xs sm:text-sm text-[#0F2942] placeholder:text-[#64748B]"
                    :class="toneClasses.focusInput"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    @click="$emit('update:searchQuery', '')"
                    aria-label="Limpiar búsqueda"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#64748B] hover:text-[#0F2942] p-1 cursor-pointer"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <button
                v-if="showZoneFilter"
                type="button"
                @click="$emit('update:showZones', !showZones)"
                class="h-10 px-3.5 rounded-full text-xs font-bold border transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                :class="activeZone !== 'all' || showZones
                    ? toneClasses.activeBtn
                    : `bg-[#F1F6FB] text-[#0F2942] border-[#C5DCF0] ${toneClasses.hoverBtn}`"
            >
                <MapPin class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span class="max-w-[84px] truncate">{{ activeZone === 'all' ? 'Zona' : activeZoneLabel }}</span>
                <ChevronDown class="w-3.5 h-3.5 transition-transform" :class="{ 'rotate-180': showZones }" aria-hidden="true" />
            </button>
        </div>

        <!-- Selector desplegable de zonas -->
        <div v-if="showZoneFilter && showZones" class="flex items-center gap-1.5 overflow-x-auto pt-2 border-t border-[#E6F1FA]">
            <button
                v-for="z in zoneTabs"
                :key="z.key"
                type="button"
                @click="$emit('select-zone', z.key)"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition min-h-[34px] inline-flex items-center gap-1.5 shrink-0 cursor-pointer border"
                :class="activeZone === z.key
                    ? toneClasses.activeBtn
                    : `bg-[#F1F6FB] text-[#0F2942] border-[#C5DCF0] ${toneClasses.hoverBtn}`"
            >
                <span>{{ z.label }}</span>
                <span
                    v-if="zoneCounts && zoneCounts[z.key] !== undefined"
                    class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                    :class="activeZone === z.key ? 'bg-white/25 text-white' : toneClasses.countBadge"
                >
                    {{ zoneCounts[z.key] || 0 }}
                </span>
            </button>
        </div>
    </div>
</template>
