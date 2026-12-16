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
                activeBtn: 'bg-[#134EB3] text-white border-[#134EB3] shadow-sm',
                hoverBtn: 'hover:bg-[#EAF1FC] hover:text-[#141C5C]',
                focusInput: 'focus:border-[#134EB3] focus:ring-[#134EB3]',
                iconText: 'text-[#134EB3]',
                countBadge: 'bg-white text-[#134EB3] border border-[#C5D8F5]',
            };
        case 'morado':
            return {
                activeBtn: 'bg-[#141C5C] text-white border-[#141C5C] shadow-sm',
                hoverBtn: 'hover:bg-[#EAF1FC] hover:text-[#141C5C]',
                focusInput: 'focus:border-[#141C5C] focus:ring-[#141C5C]',
                iconText: 'text-[#141C5C]',
                countBadge: 'bg-white text-[#141C5C] border border-[#C5D8F5]',
            };
        default:
            return {
                activeBtn: 'bg-[#E1014C] text-white border-[#E1014C] shadow-sm',
                hoverBtn: 'hover:bg-[#FDF0F4] hover:text-[#134EB3]',
                focusInput: 'focus:border-[#E1014C] focus:ring-[#2F80ED]',
                iconText: 'text-[#134EB3]',
                countBadge: 'bg-white text-[#134EB3] border border-[#F7C5D5]',
            };
    }
});
</script>

<template>
    <div class="bg-white rounded-[22px] border border-[#D8E4F8] shadow-[0_8px_24px_-16px_rgba(20,28,92,0.14)] p-3 sm:p-4 space-y-2.5">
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
                    class="w-full h-10 pl-10 pr-8 rounded-full border-[#D8E4F8] bg-[#F5F8FE] focus:bg-white text-xs sm:text-sm text-[#141C5C] placeholder:text-[#64748B]"
                    :class="toneClasses.focusInput"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    @click="$emit('update:searchQuery', '')"
                    aria-label="Limpiar búsqueda"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#64748B] hover:text-[#141C5C] p-1 cursor-pointer"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <button
                v-if="showZoneFilter"
                type="button"
                @click="$emit('update:showZones', !showZones)"
                class="h-10 px-3.5 rounded-full text-xs font-semibold border transition inline-flex items-center gap-1.5 shrink-0 cursor-pointer"
                :class="activeZone !== 'all' || showZones
                    ? toneClasses.activeBtn
                    : `bg-[#F5F8FE] text-[#141C5C] border-[#D8E4F8] ${toneClasses.hoverBtn}`"
            >
                <MapPin class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span class="max-w-[84px] truncate">{{ activeZone === 'all' ? 'Zona' : activeZoneLabel }}</span>
                <ChevronDown class="w-3.5 h-3.5 transition-transform" :class="{ 'rotate-180': showZones }" aria-hidden="true" />
            </button>
        </div>

        <!-- Selector desplegable de zonas -->
        <div v-if="showZoneFilter && showZones" class="flex items-center gap-1.5 overflow-x-auto pt-2 border-t border-[#EEF4FD]">
            <button
                v-for="z in zoneTabs"
                :key="z.key"
                type="button"
                @click="$emit('select-zone', z.key)"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition min-h-[34px] inline-flex items-center gap-1.5 shrink-0 cursor-pointer border"
                :class="activeZone === z.key
                    ? toneClasses.activeBtn
                    : `bg-[#F5F8FE] text-[#141C5C] border-[#D8E4F8] ${toneClasses.hoverBtn}`"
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
