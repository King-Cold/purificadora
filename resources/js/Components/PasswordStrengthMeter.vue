<script setup>
import { computed } from 'vue';
import { Check, X } from 'lucide-vue-next';
import { evaluatePassword } from '@/Utils/formValidators';

const props = defineProps({
    password: {
        type: String,
        default: '',
    },
    personalContext: {
        type: Object,
        default: () => ({}),
    },
});

const evaluation = computed(() => evaluatePassword(props.password, props.personalContext));
</script>

<template>
    <div
        v-if="password.length > 0"
        class="p-3 rounded-xl bg-[#F5F4F8] border border-[#E7E4ED] space-y-2 text-[11px]"
    >
        <div class="flex items-center justify-between gap-2">
            <span class="font-semibold text-[#4B475C]">Seguridad de la contraseña</span>
            <span class="font-bold" :class="evaluation.textColor">{{ evaluation.label }}</span>
        </div>

        <div class="grid grid-cols-4 gap-1.5" aria-hidden="true">
            <div
                v-for="step in 4"
                :key="step"
                class="h-1.5 rounded-full transition-colors duration-150"
                :class="step <= evaluation.score ? evaluation.barColor : 'bg-[#E2DFEC]'"
            ></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-2 gap-y-1 pt-0.5">
            <div
                v-for="item in evaluation.checks"
                :key="item.key"
                class="flex items-center gap-1.5"
                :class="item.passed ? 'text-[#26845B] font-medium' : 'text-[#777386]'"
            >
                <Check v-if="item.passed" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <X v-else class="w-3.5 h-3.5 shrink-0 text-[#B91C3C]" aria-hidden="true" />
                <span>{{ item.label }}</span>
            </div>
        </div>
    </div>
</template>
