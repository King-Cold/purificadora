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
            iconBox: 'sm:bg-[#EAF4FB] sm:text-[#0071BA] sm:border-[#C8E3F6]',
            badge: 'sm:bg-[#EAF4FB] sm:text-[#0071BA] sm:border-[#C8E3F6]',
        },
        purple: {
            iconBox: 'sm:bg-[#EEEAF7] sm:text-[#1E1545] sm:border-[#D8CEEE]',
            badge: 'sm:bg-[#EEEAF7] sm:text-[#1E1545] sm:border-[#D8CEEE]',
        },
        green: {
            iconBox: 'sm:bg-[#E8F5EE] sm:text-[#26845B] sm:border-[#BBE4CE]',
            badge: 'sm:bg-[#E8F5EE] sm:text-[#26845B] sm:border-[#BBE4CE]',
        },
        magenta: {
            iconBox: 'sm:bg-[#FDECF3] sm:text-[#D9266F] sm:border-[#F6C8DB]',
            badge: 'sm:bg-[#FDECF3] sm:text-[#D9266F] sm:border-[#F6C8DB]',
        },
        amber: {
            iconBox: 'sm:bg-[#FEF6E7] sm:text-[#B87A14] sm:border-[#F5DFB5]',
            badge: 'sm:bg-[#FEF6E7] sm:text-[#B87A14] sm:border-[#F5DFB5]',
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

        <!-- Tarjeta corporativa en celular (mismo estilo del Hero Cliente) + encabezado limpio en escritorio -->
        <div
            class="relative overflow-hidden sm:overflow-visible rounded-2xl sm:rounded-none bg-gradient-to-br from-[#1E1545] via-[#2A1E5E] to-[#3B297D] sm:bg-none border border-[#34266E] sm:border-0 px-4 py-3.5 sm:p-0 shadow-md sm:shadow-none"
        >
            <!-- Destello violeta sutil + ícono gigante a la mitad en un lado del fondo (solo celular) -->
            <div
                class="sm:hidden pointer-events-none select-none absolute -right-10 -top-10 w-40 h-40 rounded-full bg-violet-400/15 blur-2xl"
                aria-hidden="true"
            />
            <div
                v-if="iconComponent || icon"
                aria-hidden="true"
                class="sm:hidden pointer-events-none select-none absolute -right-4 top-1/2 -translate-y-1/2 text-white/[0.12] flex items-center justify-center"
            >
                <component :is="iconComponent" v-if="iconComponent" class="w-24 h-24 -rotate-12" />
                <i v-else :class="[icon, 'text-[76px] leading-none -rotate-12']"></i>
            </div>

            <!-- Identidad + Acciones -->
            <div
                class="relative z-10 flex justify-between gap-3 sm:gap-4"
                :class="(compactMobile && !stackActionsOnMobile) ? 'flex-row items-center' : 'flex-col md:flex-row md:items-center'"
            >
                <div class="flex items-center gap-3 sm:gap-3.5 min-w-0">
                    <div
                        v-if="iconComponent || icon || $slots.icon"
                        class="flex w-9 h-9 sm:w-11 sm:h-11 rounded-xl sm:rounded-2xl border items-center justify-center shrink-0 bg-white/15 border-white/25 text-white shadow-sm sm:shadow-[0_2px_6px_rgba(33,27,53,0.04)]"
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
                                class="font-extrabold sm:font-bold text-white sm:text-[#211B35] uppercase sm:normal-case tracking-wide sm:tracking-tight leading-snug text-base sm:text-[22px]"
                                :class="{ 'font-mono': monoTitle }"
                            >
                                <span v-if="mobileTitle" class="sm:hidden">{{ mobileTitle }}</span>
                                <span :class="{ 'hidden sm:inline': Boolean(mobileTitle) }">{{ title }}</span>
                            </h1>

                            <span
                                v-if="badgeText"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] sm:text-xs font-semibold border tabular-nums bg-white/20 text-white border-white/30"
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
