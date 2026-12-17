<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Boxes,
    HandCoins,
    Home,
    Truck,
    Users,
} from 'lucide-vue-next';

const page = usePage();
const pendingTransfersCount = computed(() =>
    Number(page.props.repartidor?.pending_transfers_count || 0)
);

const isCurrent = (name) => {
    try {
        if (name === 'dashboard') {
            return route().current('repartidor.dashboard');
        }
        if (name === 'reparto') {
            return route().current('repartidor.reparto') ||
                   route().current('repartidor.stops.*') ||
                   route().current('repartidor.direct-service.*') ||
                   route().current('repartidor.ready-to-load.*') ||
                   route().current('repartidor.route.*') ||
                   route().current('repartidor.collections.*') ||
                   route().current('repartidor.deliveries.*');
        }
        if (name === 'debt') {
            return route().current('repartidor.debt.*');
        }
        if (name === 'truck') {
            return route().current('repartidor.truck-load.*');
        }
        if (name === 'customers') {
            return route().current('repartidor.customers.*');
        }
        return false;
    } catch (e) {
        return false;
    }
};
</script>

<template>
    <nav
        aria-label="Navegación móvil del repartidor"
        class="rep-bottom-nav fixed bottom-0 inset-x-0 z-40 bg-white rounded-t-[22px] border-t border-[#D4E4F4] shadow-[0_-8px_24px_-12px_rgba(15,41,66,0.18)] pt-1.5 pb-[max(0.85rem,env(safe-area-inset-bottom))] lg:hidden"
    >
        <div class="grid grid-cols-5 max-w-lg mx-auto px-1.5">
            <!-- 1. Inicio (Dashboard) -->
            <Link
                :href="route('repartidor.dashboard')"
                :aria-current="isCurrent('dashboard') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none"
                :class="isCurrent('dashboard') ? 'text-[#0F2942]' : 'text-[#64748B] hover:text-[#0F2942]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('dashboard') ? 'bg-[#0F2942] text-white shadow-sm' : ''"
                >
                    <Home class="w-[18px] h-[18px]" :stroke-width="isCurrent('dashboard') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('dashboard') ? 'rep-nav-display font-bold text-[#0F2942]' : 'font-medium'"
                >
                    Inicio
                </span>
            </Link>

            <!-- 2. Reparto (Hub Principal) -->
            <Link
                :href="route('repartidor.reparto')"
                :aria-current="isCurrent('reparto') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none"
                :class="isCurrent('reparto') ? 'text-[#0F2942]' : 'text-[#64748B] hover:text-[#0F2942]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('reparto') ? 'bg-[#0F2942] text-white shadow-sm' : ''"
                >
                    <Truck class="w-[18px] h-[18px]" :stroke-width="isCurrent('reparto') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('reparto') ? 'rep-nav-display font-bold text-[#0F2942]' : 'font-medium'"
                >
                    Reparto
                </span>
            </Link>

            <!-- 3. Mi Carga -->
            <Link
                :href="route('repartidor.truck-load.index')"
                :aria-current="isCurrent('truck') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none"
                :class="isCurrent('truck') ? 'text-[#0F2942]' : 'text-[#64748B] hover:text-[#0F2942]'"
            >
                <div
                    class="relative h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('truck') ? 'bg-[#0F2942] text-white shadow-sm' : ''"
                >
                    <Boxes class="w-[18px] h-[18px]" :stroke-width="isCurrent('truck') ? 2.3 : 1.8" aria-hidden="true" />
                    <span
                        v-if="pendingTransfersCount > 0"
                        class="absolute -top-1 right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-[#10B981] text-white text-[10px] font-bold leading-none flex items-center justify-center tabular-nums shadow-sm ring-2 ring-white"
                        :title="`${pendingTransfersCount} cargas por confirmar`"
                    >
                        {{ pendingTransfersCount > 9 ? '9+' : pendingTransfersCount }}
                    </span>
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('truck') ? 'rep-nav-display font-bold text-[#0F2942]' : 'font-medium'"
                >
                    Mi Carga
                </span>
            </Link>

            <!-- 4. Cobros -->
            <Link
                :href="route('repartidor.debt.index')"
                :aria-current="isCurrent('debt') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none"
                :class="isCurrent('debt') ? 'text-[#0F2942]' : 'text-[#64748B] hover:text-[#0F2942]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('debt') ? 'bg-[#0F2942] text-white shadow-sm' : ''"
                >
                    <HandCoins class="w-[18px] h-[18px]" :stroke-width="isCurrent('debt') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('debt') ? 'rep-nav-display font-bold text-[#0F2942]' : 'font-medium'"
                >
                    Cobros
                </span>
            </Link>

            <!-- 5. Clientes -->
            <Link
                :href="route('repartidor.customers.index')"
                :aria-current="isCurrent('customers') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none"
                :class="isCurrent('customers') ? 'text-[#0F2942]' : 'text-[#64748B] hover:text-[#0F2942]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('customers') ? 'bg-[#0F2942] text-white shadow-sm' : ''"
                >
                    <Users class="w-[18px] h-[18px]" :stroke-width="isCurrent('customers') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight truncate"
                    :class="isCurrent('customers') ? 'rep-nav-display font-bold text-[#0F2942]' : 'font-medium'"
                >
                    Clientes
                </span>
            </Link>
        </div>
    </nav>
</template>

<style scoped>
.rep-bottom-nav {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.rep-nav-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
</style>

