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
});
</script>

<template>
    <div
        v-if="(paginator?.total || 0) > 0"
        class="pt-4 mt-2 border-t border-[#F4F3F8] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-[#747181]"
    >
        <div class="tabular-nums">
            Mostrando del <span class="font-bold text-[#1E1545]">{{ paginator.from || 0 }}</span>
            al <span class="font-bold text-[#1E1545]">{{ paginator.to || 0 }}</span>
            de <span class="font-bold text-[#1E1545]">{{ paginator.total }}</span> {{ itemLabel }}
        </div>

        <nav
            v-if="paginator.links && paginator.links.length > 3"
            aria-label="Paginación"
            class="flex flex-wrap items-center gap-1.5"
        >
            <template v-for="(link, key) in paginator.links" :key="key">
                <span
                    v-if="link.url === null"
                    class="px-3 py-1.5 rounded-lg text-xs text-[#A6A3B2] bg-white/60 border border-[#E9E7F0] cursor-not-allowed select-none tabular-nums"
                    v-html="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    :preserve-state="preserveState"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition tabular-nums"
                    :class="link.active
                        ? 'bg-[#1E1545] text-white border-[#1E1545] shadow-2xs'
                        : 'bg-white text-[#292638] border-[#E9E7F0] hover:bg-[#F4F3F8]'"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
