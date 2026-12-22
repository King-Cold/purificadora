<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Boxes,
    ClipboardCheck,
    Clock,
    Droplets,
    Factory,
    Home,
    MoreHorizontal,
    RefreshCw,
    X,
} from 'lucide-vue-next';

const page = usePage();
const showMoreSheet = ref(false);

const pendingFixedCount = computed(() =>
    Number(page.props.plant?.pending_fixed_count || 0)
);

const isCurrent = (name) => {
    try {
        if (name === 'dashboard') {
            return route().current('planta.dashboard');
        }
        if (name === 'quick-refill') {
            return route().current('planta.quick-refill.*');
        }
        if (name === 'fijos') {
            return (
                route().current('planta.fijos.*') ||
                route().current('planta.reception.*') ||
                route().current('planta.production.*') ||
                route().current('planta.loads.*')
            );
        }
        if (name === 'cambios') {
            return route().current('planta.cambios.*');
        }
        if (name === 'more') {
            return (
                route().current('planta.inventory.*') ||
                route().current('planta.incidents.*') ||
                route().current('planta.history.*') ||
                route().current('planta.logbooks.*')
            );
        }
        return false;
    } catch {
        return false;
    }
};

watch(
    () => page.url,
    () => {
        showMoreSheet.value = false;
    }
);

const handleEscape = (e) => {
    if (e.key === 'Escape' && showMoreSheet.value) {
        showMoreSheet.value = false;
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleEscape);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleEscape);
});
</script>

<template>
    <!-- Hoja inferior (Bottom Sheet) para Control y Almacén -->
    <div
        v-if="showMoreSheet"
        @click.self="showMoreSheet = false"
        class="fixed inset-0 z-50 flex items-end justify-center bg-[#0C2D48]/55 backdrop-blur-[2px] lg:hidden"
    >
        <div class="planta-bottom-nav bg-[#EDF4FB] rounded-t-[28px] w-full overflow-hidden shadow-2xl">
            <div class="bg-white px-5 pt-3 pb-4 shadow-[0_1px_0_rgba(12,45,72,0.06)]">
                <div class="w-10 h-1 rounded-full bg-[#CBD5E1] mx-auto mb-3"></div>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#0891B2] block">Operador Planta</span>
                        <h3 class="planta-nav-display text-base font-bold text-[#0C2D48]">Control y Almacén</h3>
                    </div>
                    <button
                        type="button"
                        @click="showMoreSheet = false"
                        class="h-9 w-9 rounded-full bg-[#EBF3FA] hover:bg-[#DCEAF7] text-[#0C2D48] flex items-center justify-center cursor-pointer transition"
                        aria-label="Cerrar menú"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>
            </div>

            <div class="p-4 space-y-2.5 pb-[max(1.5rem,env(safe-area-inset-bottom))]">
                <Link
                    :href="route('planta.logbooks.index')"
                    class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#F8FBFE] border shadow-[0_2px_8px_rgba(12,45,72,0.05)] flex items-center gap-3 transition"
                    :class="route().current('planta.logbooks.*')
                        ? 'border-[#0891B2] ring-1 ring-[#0891B2]/20'
                        : 'border-[#D4E4F4]'"
                >
                    <div class="w-10 h-10 rounded-xl bg-[#0891B2] text-white flex items-center justify-center shrink-0 shadow-sm">
                        <ClipboardCheck class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <span class="block text-sm font-bold text-[#0C2D48]">Bitácoras</span>
                        <span class="block text-xs text-[#64748B]">Mantenimiento, limpieza, cloración y PDF</span>
                    </div>
                </Link>

                <Link
                    :href="route('planta.inventory.index')"
                    class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#F8FBFE] border shadow-[0_2px_8px_rgba(12,45,72,0.05)] flex items-center gap-3 transition"
                    :class="route().current('planta.inventory.*')
                        ? 'border-[#0891B2] ring-1 ring-[#0891B2]/20'
                        : 'border-[#D4E4F4]'"
                >
                    <div class="w-10 h-10 rounded-xl bg-[#0C2D48] text-white flex items-center justify-center shrink-0 shadow-sm">
                        <Boxes class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <span class="block text-sm font-bold text-[#0C2D48]">Existencias</span>
                        <span class="block text-xs text-[#64748B]">Inventario físico de botellones en planta</span>
                    </div>
                </Link>

                <Link
                    :href="route('planta.incidents.index')"
                    class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#FFFBF2] border shadow-[0_2px_8px_rgba(12,45,72,0.05)] flex items-center gap-3 transition"
                    :class="route().current('planta.incidents.*')
                        ? 'border-[#D97706] ring-1 ring-[#D97706]/20'
                        : 'border-[#F3D59B]'"
                >
                    <div class="w-10 h-10 rounded-xl bg-[#D97706] text-white flex items-center justify-center shrink-0 shadow-sm">
                        <AlertTriangle class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <span class="block text-sm font-bold text-[#0C2D48]">Incidencias</span>
                        <span class="block text-xs text-[#B45309]">Envases dañados, merma o diferencias</span>
                    </div>
                </Link>

                <Link
                    :href="route('planta.history.index')"
                    class="w-full p-3.5 rounded-2xl bg-white hover:bg-[#F8FBFE] border shadow-[0_2px_8px_rgba(12,45,72,0.05)] flex items-center gap-3 transition"
                    :class="route().current('planta.history.*')
                        ? 'border-[#2B95E0] ring-1 ring-[#2B95E0]/20'
                        : 'border-[#D4E4F4]'"
                >
                    <div class="w-10 h-10 rounded-xl bg-[#2B95E0] text-white flex items-center justify-center shrink-0 shadow-sm">
                        <Clock class="w-4 h-4" />
                    </div>
                    <div class="min-w-0">
                        <span class="block text-sm font-bold text-[#0C2D48]">Historial</span>
                        <span class="block text-xs text-[#64748B]">Movimientos recientes de planta</span>
                    </div>
                </Link>
            </div>
        </div>
    </div>

    <nav
        aria-label="Navegación móvil de Planta"
        class="planta-bottom-nav fixed bottom-0 inset-x-0 z-40 bg-white rounded-t-[22px] border-t border-[#D4E4F4] shadow-[0_-8px_24px_-12px_rgba(12,45,72,0.18)] pt-1.5 pb-[max(0.85rem,env(safe-area-inset-bottom))] lg:hidden"
    >
        <div class="grid grid-cols-5 max-w-lg mx-auto px-1.5">
            <!-- 1. Inicio -->
            <Link
                :href="route('planta.dashboard')"
                :aria-current="isCurrent('dashboard') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none"
                :class="isCurrent('dashboard') ? 'text-[#0C2D48]' : 'text-[#64748B] hover:text-[#0C2D48]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('dashboard') ? 'bg-[#0C2D48] text-white shadow-sm' : ''"
                >
                    <Home class="w-[18px] h-[18px]" :stroke-width="isCurrent('dashboard') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('dashboard') ? 'planta-nav-display font-bold text-[#0C2D48]' : 'font-medium'"
                >
                    Inicio
                </span>
            </Link>

            <!-- 2. Mostrador (Llenado rápido) -->
            <Link
                :href="route('planta.quick-refill.index')"
                :aria-current="isCurrent('quick-refill') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none"
                :class="isCurrent('quick-refill') ? 'text-[#0891B2]' : 'text-[#64748B] hover:text-[#0C2D48]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('quick-refill') ? 'bg-[#0891B2] text-white shadow-sm' : ''"
                >
                    <Droplets class="w-[18px] h-[18px]" :stroke-width="isCurrent('quick-refill') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('quick-refill') ? 'planta-nav-display font-bold text-[#0891B2]' : 'font-medium'"
                >
                    Mostrador
                </span>
            </Link>

            <!-- 3. Fijos -->
            <Link
                :href="route('planta.fijos.index')"
                :aria-current="isCurrent('fijos') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none"
                :class="isCurrent('fijos') ? 'text-[#0C2D48]' : 'text-[#64748B] hover:text-[#0C2D48]'"
            >
                <div
                    class="relative h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('fijos') ? 'bg-[#0C2D48] text-white shadow-sm' : ''"
                >
                    <Factory class="w-[18px] h-[18px]" :stroke-width="isCurrent('fijos') ? 2.3 : 1.8" aria-hidden="true" />
                    <span
                        v-if="pendingFixedCount > 0"
                        class="absolute -top-1 right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-[#0891B2] text-white text-[10px] font-bold leading-none flex items-center justify-center tabular-nums shadow-sm ring-2 ring-white"
                        :title="`${pendingFixedCount} recepciones pendientes`"
                    >
                        {{ pendingFixedCount > 9 ? '9+' : pendingFixedCount }}
                    </span>
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('fijos') ? 'planta-nav-display font-bold text-[#0C2D48]' : 'font-medium'"
                >
                    Fijos
                </span>
            </Link>

            <!-- 4. Cambios -->
            <Link
                :href="route('planta.cambios.index')"
                :aria-current="isCurrent('cambios') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none"
                :class="isCurrent('cambios') ? 'text-[#0C2D48]' : 'text-[#64748B] hover:text-[#0C2D48]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('cambios') ? 'bg-[#0C2D48] text-white shadow-sm' : ''"
                >
                    <RefreshCw class="w-[18px] h-[18px]" :stroke-width="isCurrent('cambios') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('cambios') ? 'planta-nav-display font-bold text-[#0C2D48]' : 'font-medium'"
                >
                    Cambios
                </span>
            </Link>

            <!-- 5. Almacén (Existencias, Incidencias, Historial) -->
            <button
                type="button"
                @click="showMoreSheet = true"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none cursor-pointer"
                :class="isCurrent('more') || showMoreSheet ? 'text-[#0C2D48]' : 'text-[#64748B] hover:text-[#0C2D48]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('more') || showMoreSheet ? 'bg-[#0C2D48] text-white shadow-sm' : ''"
                >
                    <MoreHorizontal class="w-[18px] h-[18px]" :stroke-width="isCurrent('more') || showMoreSheet ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('more') || showMoreSheet ? 'planta-nav-display font-bold text-[#0C2D48]' : 'font-medium'"
                >
                    Almacén
                </span>
            </button>
        </div>
    </nav>
</template>

<style scoped>
.planta-bottom-nav {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.planta-nav-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
</style>
