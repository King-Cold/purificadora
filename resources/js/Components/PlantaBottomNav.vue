<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Boxes,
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
                route().current('planta.history.*')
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
        class="fixed inset-0 z-50 flex items-end justify-center bg-[#1E1545]/50 backdrop-blur-[2px] lg:hidden"
    >
        <div class="bg-white rounded-t-3xl w-full p-5 space-y-3 shadow-2xl border-t border-[#E9E7F0] pb-[max(1.5rem,env(safe-area-inset-bottom))]">
            <div class="w-10 h-1 rounded-full bg-[#D8D4E3] mx-auto"></div>

            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-[#1E1545]">Control y Almacén</h3>
                <button
                    type="button"
                    @click="showMoreSheet = false"
                    class="h-8 w-8 rounded-xl bg-[#F4F3F8] text-[#747181] flex items-center justify-center cursor-pointer"
                    aria-label="Cerrar menú"
                >
                    <X class="w-4 h-4" />
                </button>
            </div>

            <div class="space-y-2">
                <Link
                    :href="route('planta.inventory.index')"
                    class="w-full h-12 px-4 rounded-xl border flex items-center gap-3 text-sm font-bold transition"
                    :class="route().current('planta.inventory.*')
                        ? 'bg-[#EEEAF7] border-[#D8CEEE] text-[#1E1545]'
                        : 'bg-[#F8F7FC] border-[#E9E7F0] text-[#292638] hover:bg-[#F4F3F8]'"
                >
                    <Boxes class="w-4 h-4 text-[#1E1545]" />
                    <span>Existencias</span>
                </Link>

                <Link
                    :href="route('planta.incidents.index')"
                    class="w-full h-12 px-4 rounded-xl border flex items-center gap-3 text-sm font-bold transition"
                    :class="route().current('planta.incidents.*')
                        ? 'bg-[#FEF6E7] border-[#F5DFB5] text-[#9A630C]'
                        : 'bg-[#F8F7FC] border-[#E9E7F0] text-[#292638] hover:bg-[#F4F3F8]'"
                >
                    <AlertTriangle class="w-4 h-4 text-[#D99A27]" />
                    <span>Incidencias</span>
                </Link>

                <Link
                    :href="route('planta.history.index')"
                    class="w-full h-12 px-4 rounded-xl border flex items-center gap-3 text-sm font-bold transition"
                    :class="route().current('planta.history.*')
                        ? 'bg-[#E9F3F8] border-[#C8E3F6] text-[#0071BA]'
                        : 'bg-[#F8F7FC] border-[#E9E7F0] text-[#292638] hover:bg-[#F4F3F8]'"
                >
                    <Clock class="w-4 h-4 text-[#0071BA]" />
                    <span>Historial</span>
                </Link>
            </div>
        </div>
    </div>

    <nav
        aria-label="Navegación móvil de Planta"
        class="fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E9E7F0] shadow-[0_-4px_16px_rgba(30,21,69,0.08)] pb-[env(safe-area-inset-bottom)] lg:hidden"
    >
        <div class="grid grid-cols-5 h-16 max-w-lg mx-auto px-1">
            <!-- 1. Inicio -->
            <Link
                :href="route('planta.dashboard')"
                :aria-current="isCurrent('dashboard') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none"
                :class="isCurrent('dashboard') ? 'text-[#1E1545] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('dashboard') ? 'bg-[#ECE8F8] text-[#1E1545]' : ''"
                >
                    <Home class="w-[18px] h-[18px]" aria-hidden="true" />
                </div>
                <span class="text-[11px] leading-tight truncate">Inicio</span>
            </Link>

            <!-- 2. Mostrador (Llenado rápido) -->
            <Link
                :href="route('planta.quick-refill.index')"
                :aria-current="isCurrent('quick-refill') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none"
                :class="isCurrent('quick-refill') ? 'text-[#1E1545] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('quick-refill') ? 'bg-[#ECE8F8] text-[#1E1545]' : ''"
                >
                    <Droplets class="w-[18px] h-[18px]" aria-hidden="true" />
                </div>
                <span class="text-[11px] leading-tight truncate">Mostrador</span>
            </Link>

            <!-- 3. Fijos -->
            <Link
                :href="route('planta.fijos.index')"
                :aria-current="isCurrent('fijos') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none"
                :class="isCurrent('fijos') ? 'text-[#1E1545] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="relative h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('fijos') ? 'bg-[#ECE8F8] text-[#1E1545]' : ''"
                >
                    <Factory class="w-[18px] h-[18px]" aria-hidden="true" />
                    <span
                        v-if="pendingFixedCount > 0"
                        class="absolute -top-0.5 right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-[#E82147] text-white text-[10px] font-black leading-none flex items-center justify-center tabular-nums shadow-sm"
                        :title="`${pendingFixedCount} recepciones pendientes`"
                    >
                        {{ pendingFixedCount > 9 ? '9+' : pendingFixedCount }}
                    </span>
                </div>
                <span class="text-[11px] leading-tight truncate">Fijos</span>
            </Link>

            <!-- 4. Cambios -->
            <Link
                :href="route('planta.cambios.index')"
                :aria-current="isCurrent('cambios') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none"
                :class="isCurrent('cambios') ? 'text-[#1E1545] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('cambios') ? 'bg-[#ECE8F8] text-[#1E1545]' : ''"
                >
                    <RefreshCw class="w-[18px] h-[18px]" aria-hidden="true" />
                </div>
                <span class="text-[11px] leading-tight truncate">Cambios</span>
            </Link>

            <!-- 5. Más (Existencias, Incidencias, Historial) -->
            <button
                type="button"
                @click="showMoreSheet = true"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none cursor-pointer"
                :class="isCurrent('more') || showMoreSheet ? 'text-[#1E1545] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('more') || showMoreSheet ? 'bg-[#ECE8F8] text-[#1E1545]' : ''"
                >
                    <MoreHorizontal class="w-[18px] h-[18px]" aria-hidden="true" />
                </div>
                <span class="text-[11px] leading-tight truncate">Almacén</span>
            </button>
        </div>
    </nav>
</template>
