<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    paginator: {
        type: Object,
        required: true,
    },
    itemLabel: {
        type: String,
        default: 'registros',
    },
    preserveState: {
        type: Boolean,
        default: true,
    },
    theme: {
        type: String,
        default: 'default', // 'default' | 'repartidor' | 'client'
    },
});

const formatLabel = (raw) => {
    const str = String(raw || '').trim();
    if (/previous|anterior/i.test(str)) return '‹ Anterior';
    if (/next|siguiente/i.test(str)) return 'Siguiente ›';
    return str;
};
</script>

<template>
    <div
        v-if="(paginator?.total || 0) > 0"
        class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs"
        :class="theme === 'repartidor'
            ? 'text-[#64748B]'
            : 'pt-4 mt-2 border-t border-[#EBF3FA] text-[#64748B]'"
    >
        <div class="tabular-nums">
            Mostrando del
            <span class="font-bold" :class="theme === 'repartidor' ? 'text-[#0F2942]' : 'text-[#0B1F3A]'">{{ paginator.from || 0 }}</span>
            al
            <span class="font-bold" :class="theme === 'repartidor' ? 'text-[#0F2942]' : 'text-[#0B1F3A]'">{{ paginator.to || 0 }}</span>
            de
            <span class="font-bold" :class="theme === 'repartidor' ? 'text-[#0F2942]' : 'text-[#0B1F3A]'">{{ paginator.total }}</span>
            {{ itemLabel }}
        </div>

        <nav
            v-if="paginator.links && paginator.links.length > 3"
            aria-label="Paginación"
            class="flex flex-wrap items-center gap-1.5"
        >
            <template v-for="(link, key) in paginator.links" :key="key">
                <span
                    v-if="link.url === null"
                    class="px-3 py-1.5 text-xs cursor-not-allowed select-none tabular-nums"
                    :class="theme === 'repartidor'
                        ? 'rounded-full text-[#94A3B8] bg-[#F4F9FD] border border-[#DCEAF6]'
                        : 'rounded-full text-[#94A3B8] bg-[#F4F9FD] border border-[#DCEAF6]'"
                >
                    {{ formatLabel(link.label) }}
                </span>
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    :preserve-state="preserveState"
                    class="px-3 py-1.5 text-xs font-bold border transition tabular-nums"
                    :class="theme === 'repartidor'
                        ? (link.active
                            ? 'rounded-full bg-[#0F2942] text-white border-[#0F2942] shadow-sm min-w-[34px] text-center'
                            : 'rounded-full bg-white text-[#0F2942] border-[#BFD6EC] hover:bg-[#EBF4FC] min-w-[34px] text-center')
                        : (link.active
                            ? 'rounded-full bg-[#4F46E5] text-white border-[#4F46E5] shadow-sm min-w-[34px] text-center'
                            : 'rounded-full bg-white text-[#0B1F3A] border-[#BFD6EC] hover:bg-[#EEF2FF] hover:border-[#C7D2FE] min-w-[34px] text-center')"
                >
                    {{ formatLabel(link.label) }}
                </Link>
            </template>
        </nav>
    </div>
</template>
