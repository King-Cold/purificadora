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
    theme: {
        type: String,
        default: 'default', // 'default' | 'repartidor'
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
        :class="[
            compact ? 'p-3.5' : 'p-4',
            theme === 'repartidor'
                ? 'bg-[#F1F6FB] border-[#C5DCF0] rounded-2xl'
                : 'bg-[#F4F3F8] border-[#E9E7F0] rounded-2xl',
        ]"
    >
        <div class="flex items-center justify-between gap-2">
            <label class="text-xs font-bold" :class="theme === 'repartidor' ? 'text-[#0F2942]' : 'text-[#1E1545]'">
                {{ label }}
            </label>
            <span class="text-xs font-semibold tabular-nums" :class="theme === 'repartidor' ? 'text-[#2B95E0]' : 'text-[#4B475C]'">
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
            class="w-full text-lg font-extrabold py-2.5 px-3.5 rounded-xl border bg-white tabular-nums"
            :class="theme === 'repartidor'
                ? 'border-[#C5DCF0] text-[#0F2942] focus:border-[#2B95E0] focus:ring-[#2B95E0]/25'
                : 'border-[#E9E7F0] text-[#1E1545] focus:border-[#0071BA] focus:ring-[#0071BA]'"
        />

        <div class="flex flex-wrap gap-1.5">
            <button
                type="button"
                @click="setCash(requiredAmount)"
                class="px-3.5 py-1.5 min-h-[36px] text-xs font-bold border transition cursor-pointer"
                :class="[
                    theme === 'repartidor' ? 'rounded-full' : 'rounded-lg',
                    roundTwo(numericTendered) === requiredAmount
                        ? (theme === 'repartidor' ? 'bg-[#0F2942] text-white border-[#0F2942] shadow-sm' : 'bg-[#1E1545] text-white border-[#1E1545]')
                        : (theme === 'repartidor' ? 'bg-white border-[#C5DCF0] text-[#0F2942] hover:bg-[#E8F4FC]' : 'bg-white border-[#E9E7F0] text-[#1E1545] hover:bg-[#EEEAF7]')
                ]"
            >
                Exacto ({{ formatCurrency(requiredAmount) }})
            </button>
            <button
                v-for="bill in quickBills"
                :key="bill"
                type="button"
                @click="setCash(bill)"
                class="px-3.5 py-1.5 min-h-[36px] text-xs font-bold border transition cursor-pointer tabular-nums"
                :class="[
                    theme === 'repartidor' ? 'rounded-full' : 'rounded-lg',
                    roundTwo(numericTendered) === bill
                        ? (theme === 'repartidor' ? 'bg-[#0F2942] text-white border-[#0F2942] shadow-sm' : 'bg-[#1E1545] text-white border-[#1E1545]')
                        : (theme === 'repartidor' ? 'bg-white border-[#C5DCF0] text-[#0F2942] hover:bg-[#E8F4FC]' : 'bg-white border-[#E9E7F0] text-[#1E1545] hover:bg-[#EEEAF7]')
                ]"
            >
                ${{ bill }}
            </button>
        </div>

        <div
            v-if="changeReturned > 0"
            class="p-2.5 rounded-xl bg-[#ECFDF5] border border-[#A7F3D0] text-[#059669] font-extrabold flex items-center justify-between text-xs sm:text-sm"
        >
            <span>Cambio a devolver:</span>
            <span class="text-base font-black tabular-nums">{{ formatCurrency(changeReturned) }}</span>
        </div>

        <div
            v-else-if="isInsufficient"
            class="p-2.5 rounded-xl bg-[#FFF1F3] border border-[#F3D2DA] text-[#C91F47] text-xs font-bold"
        >
            Faltan {{ formatCurrency(requiredAmount - numericTendered) }} para cubrir el total.
        </div>
    </div>
</template>
