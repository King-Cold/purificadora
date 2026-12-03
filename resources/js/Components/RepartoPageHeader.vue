<script setup>
import { Truck } from 'lucide-vue-next';

defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: '',
    },
    badgeText: {
        type: String,
        default: '',
    },
    icon: {
        type: [Object, Function],
        default: () => Truck,
    },
});
</script>

<template>
    <div class="bg-white border-b border-[#DCE6F0]">
        <div class="max-w-5xl mx-auto px-3 sm:px-6 lg:px-8 py-3 sm:py-3.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#EAF4FB] border border-[#C8E3F6] text-[#0071BA] flex items-center justify-center shrink-0">
                    <component :is="icon" class="w-4 h-4 sm:w-5 sm:h-5" aria-hidden="true" />
                </div>

                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-base sm:text-lg font-extrabold text-[#0F2442] tracking-tight leading-tight truncate">
                            {{ title }}
                        </h1>
                        <span
                            v-if="badgeText"
                            class="px-2 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold bg-[#EAF4FB] text-[#0071BA] border border-[#C8E3F6] tabular-nums shrink-0"
                        >
                            {{ badgeText }}
                        </span>
                    </div>
                    <p v-if="subtitle" class="text-[11px] sm:text-xs text-[#64748B] truncate mt-0.5">
                        {{ subtitle }}
                    </p>
                </div>
            </div>

            <div v-if="$slots.actions" class="flex items-center gap-2 shrink-0">
                <slot name="actions" />
            </div>
        </div>
    </div>
</template>

