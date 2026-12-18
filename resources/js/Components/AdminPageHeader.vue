<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ChevronRight, Home } from 'lucide-vue-next';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    mobileTitle: {
        type: String,
        default: '',
    },
    subtitle: {
        type: String,
        default: '',
    },
    breadcrumbs: {
        type: Array,
        default: () => [],
        // Each item: { label: String, href?: String }
    },
    icon: {
        type: String,
        default: '',
    },
    iconComponent: {
        type: [Object, Function],
        default: null,
    },
    accent: {
        type: String,
        default: 'purple',
        validator: (val) => ['blue', 'purple', 'green', 'magenta', 'amber'].includes(val),
    },
    badgeText: {
        type: String,
        default: '',
    },
    monoTitle: {
        type: Boolean,
        default: false,
    },
    showHome: {
        type: Boolean,
        default: true,
    },
    compactMobile: {
        type: Boolean,
        default: false,
    },
    stackActionsOnMobile: {
        type: Boolean,
        default: false,
    },
});

const homeUrl = computed(() => {
    try {
        return route('dashboard');
    } catch {
        return '/';
    }
});

const shouldShowBreadcrumbs = computed(() => {
    try {
        if (route().current('admin.*') || route().current('admin.dashboard')) {
            return false;
        }
    } catch {
        // fallback
    }
    return props.showHome || props.breadcrumbs.length > 0;
});

const accentStyles = computed(() => {
    const map = {
        blue: {
            iconBox: 'sm:bg-[#2B95E0] sm:text-white sm:border-transparent',
            badge: 'sm:bg-[#EBF4FC] sm:text-[#2B95E0] sm:border-[#BAE6FD]',
        },
        purple: {
            iconBox: 'sm:bg-[#4F46E5] sm:text-white sm:border-transparent',
            badge: 'sm:bg-[#EEF2FF] sm:text-[#4F46E5] sm:border-[#C7D2FE]',
        },
        green: {
            iconBox: 'sm:bg-[#10B981] sm:text-white sm:border-transparent',
            badge: 'sm:bg-[#ECFDF5] sm:text-[#059669] sm:border-[#A7F3D0]',
        },
        magenta: {
            iconBox: 'sm:bg-[#C91F47] sm:text-white sm:border-transparent',
            badge: 'sm:bg-[#FFF1F3] sm:text-[#C91F47] sm:border-[#F0BAC7]',
        },
        amber: {
            iconBox: 'sm:bg-[#D97706] sm:text-white sm:border-transparent',
            badge: 'sm:bg-[#FFFBEB] sm:text-[#B45309] sm:border-[#FDE68A]',
        },
    };
    return map[props.accent] || map.purple;
});
</script>

<template>
    <div class="font-sans antialiased" :class="compactMobile ? 'space-y-2 sm:space-y-3' : 'space-y-3'">
        <!-- Breadcrumbs minimalistas (ocultos en Administración) -->
        <nav
            v-if="shouldShowBreadcrumbs"
            aria-label="Migas de pan"
            class="items-center flex-wrap gap-1.5 text-xs select-none"
            :class="compactMobile ? 'hidden sm:flex' : 'flex'"
        >
            <template v-if="showHome">
                <Link
                    :href="homeUrl"
                    class="inline-flex items-center justify-center h-6 w-6 rounded-lg bg-[#F5F4F8] border border-[#E7E4ED] text-[#777386] hover:text-[#1E1545] hover:bg-[#EEEAF7] hover:border-[#D8CEEE] transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1E1545]/30"
                    title="Ir al Dashboard"
                >
                    <Home class="w-3.5 h-3.5" />
                </Link>

                <ChevronRight
                    v-if="breadcrumbs.length > 0"
                    class="w-3.5 h-3.5 text-[#C8C2D6] shrink-0"
                />
            </template>

            <template v-for="(item, index) in breadcrumbs" :key="`${item.label}-${index}`">
                <Link
                    v-if="item.href && index < breadcrumbs.length - 1"
                    :href="item.href"
                    class="inline-flex items-center px-2 py-0.5 rounded-lg text-[#777386] hover:text-[#1E1545] hover:bg-[#F5F4F8] font-medium transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1E1545]/30"
                >
                    <span class="max-w-[160px] sm:max-w-xs truncate">{{ item.label }}</span>
                </Link>

                <span
                    v-else
                    class="inline-flex items-center px-2.5 py-0.5 rounded-lg bg-[#F5F4F8] border border-[#E7E4ED] text-[#211B35] font-semibold"
                >
                    <span class="max-w-[180px] sm:max-w-xs truncate">{{ item.label }}</span>
                </span>

                <ChevronRight
                    v-if="index < breadcrumbs.length - 1"
                    class="w-3.5 h-3.5 text-[#C8C2D6] shrink-0"
                />
            </template>
        </nav>

        <!-- Encabezado ejecutivo integrado a todo lo ancho en móvil + transparente limpio en escritorio -->
        <div
            class="relative sm:overflow-visible bg-transparent p-0"
        >
            <!-- Ícono sutil de marca de agua en móvil -->
            <div
                v-if="iconComponent || icon"
                aria-hidden="true"
                class="sm:hidden pointer-events-none select-none absolute -right-3 top-1/2 -translate-y-1/2 text-white/[0.07] flex items-center justify-center"
            >
                <component :is="iconComponent" v-if="iconComponent" class="w-20 h-20 -rotate-12" />
                <i v-else :class="[icon, 'text-[68px] leading-none -rotate-12']"></i>
            </div>

            <!-- Identidad + Acciones -->
            <div
                class="relative z-10 flex justify-between gap-3 sm:gap-4"
                :class="(compactMobile && !stackActionsOnMobile) ? 'flex-row items-center' : 'flex-col md:flex-row md:items-center'"
            >
                <div class="flex items-center gap-3 sm:gap-3.5 min-w-0">
                    <div
                        v-if="iconComponent || icon || $slots.icon"
                        class="flex w-10 h-10 sm:w-11 sm:h-11 rounded-2xl border items-center justify-center shrink-0 bg-[#4F46E5] border-white/15 text-white shadow-sm"
                        :class="accentStyles.iconBox"
                    >
                        <slot name="icon">
                            <component :is="iconComponent" v-if="iconComponent" class="w-4 h-4 sm:w-5 sm:h-5" />
                            <i v-else :class="[icon, 'text-sm sm:text-base leading-none']"></i>
                        </slot>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                            <h1
                                class="admin-hdr-display font-bold text-white sm:text-[#0B1F3A] tracking-[-0.02em] leading-snug text-lg sm:text-[24px]"
                                :class="{ 'font-mono': monoTitle }"
                            >
                                <span v-if="mobileTitle" class="sm:hidden">{{ mobileTitle }}</span>
                                <span :class="{ 'hidden sm:inline': Boolean(mobileTitle) }">{{ title }}</span>
                            </h1>

                            <span
                                v-if="badgeText"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-bold border tabular-nums bg-white/15 text-white border-white/20"
                                :class="accentStyles.badge"
                            >
                                {{ badgeText }}
                            </span>

                            <slot name="badges" />
                        </div>
                    </div>
                </div>

                <div
                    v-if="$slots.actions"
                    class="flex flex-wrap items-center gap-2.5 shrink-0 md:justify-end"
                >
                    <slot name="actions" />
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.admin-hdr-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
</style>
