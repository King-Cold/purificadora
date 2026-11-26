<script setup>
import { computed } from 'vue';

const props = defineProps({
    modelValue: {
        type: [Number, String],
        default: 0,
    },
    amountDue: {
        type: Number,
        default: 0,
    },
    label: {
        type: String,
        default: 'Efectivo recibido ($)',
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['update:modelValue']);

const roundTwo = (val) => Math.round((Number(val || 0) + Number.EPSILON) * 100) / 100;

const formatCurrency = (val) => {
    return Number(val || 0).toLocaleString('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

const numericTendered = computed(() => Number(props.modelValue || 0));
const requiredAmount = computed(() => roundTwo(props.amountDue));

const changeReturned = computed(() => {
    const diff = roundTwo(numericTendered.value - requiredAmount.value);
    return diff > 0 ? diff : 0;
});

const isInsufficient = computed(() => {
    return requiredAmount.value > 0 && numericTendered.value < requiredAmount.value;
});

const quickBills = computed(() => {
    return [50, 100, 200, 500].filter((bill) => bill > requiredAmount.value);
});

const setCash = (val) => {
    emit('update:modelValue', roundTwo(val));
};
</script>

<template>
    <div
        class="rounded-xl bg-[#F4F3F8] border border-[#E9E7F0] space-y-2.5"
        :class="compact ? 'p-3' : 'p-3.5 sm:p-4'"
    >
        <div class="flex items-center justify-between gap-2">
            <label class="text-xs font-bold text-[#1E1545]">
                {{ label }}
            </label>
            <span class="text-xs font-semibold text-[#4B475C] tabular-nums">
                A cobrar: {{ formatCurrency(requiredAmount) }}
            </span>
        </div>

        <input
            :value="modelValue"
            @input="emit('update:modelValue', $event.target.value === '' ? 0 : Number($event.target.value))"
            type="number"
            min="0"
            step="0.5"
            inputmode="decimal"
            class="w-full text-lg font-black py-2 px-3 rounded-xl border border-[#E9E7F0] bg-white text-[#1E1545] tabular-nums focus:border-[#0071BA] focus:ring-[#0071BA]"
        />

        <div class="flex flex-wrap gap-1.5">
            <button
                type="button"
                @click="setCash(requiredAmount)"
                class="px-3 py-1.5 min-h-[34px] rounded-lg text-xs font-bold border transition cursor-pointer"
                :class="roundTwo(numericTendered) === requiredAmount
                    ? 'bg-[#1E1545] text-white border-[#1E1545]'
                    : 'bg-white border-[#E9E7F0] text-[#1E1545] hover:bg-[#EEEAF7]'"
            >
                Exacto ({{ formatCurrency(requiredAmount) }})
            </button>
            <button
                v-for="bill in quickBills"
                :key="bill"
                type="button"
                @click="setCash(bill)"
                class="px-3 py-1.5 min-h-[34px] rounded-lg text-xs font-bold border transition cursor-pointer tabular-nums"
                :class="roundTwo(numericTendered) === bill
                    ? 'bg-[#1E1545] text-white border-[#1E1545]'
                    : 'bg-white border-[#E9E7F0] text-[#1E1545] hover:bg-[#EEEAF7]'"
            >
                ${{ bill }}
            </button>
        </div>

        <div
            v-if="changeReturned > 0"
            class="p-2.5 rounded-xl bg-[#E8F2EC] border border-[#BBE4CE] text-[#26845B] font-extrabold flex items-center justify-between text-xs sm:text-sm"
        >
            <span>Cambio a devolver:</span>
            <span class="text-base font-black tabular-nums">{{ formatCurrency(changeReturned) }}</span>
        </div>

        <div
            v-else-if="isInsufficient"
            class="p-2 rounded-lg bg-[#FCECEF] border border-[#F6C8D2] text-[#B91C3C] text-xs font-bold"
        >
            Faltan {{ formatCurrency(requiredAmount - numericTendered) }} para cubrir el total.
        </div>
    </div>
</template>
