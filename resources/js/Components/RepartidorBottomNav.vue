<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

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
        class="fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-[#E9E7F0] shadow-[0_-4px_16px_rgba(30,21,69,0.08)] pb-[env(safe-area-inset-bottom)] lg:hidden"
    >
        <div class="grid grid-cols-5 h-16 max-w-lg mx-auto px-1">
            <!-- 1. Inicio (Dashboard) -->
            <Link
                :href="route('repartidor.dashboard')"
                :aria-current="isCurrent('dashboard') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none"
                :class="isCurrent('dashboard') ? 'text-[#0071BA] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('dashboard') ? 'bg-[#E9F3F8] text-[#0071BA]' : ''"
                >
                    <i class="fa-solid fa-house text-base"></i>
                </div>
                <span class="text-[11px] leading-tight truncate">Inicio</span>
            </Link>

            <!-- 2. Reparto (Hub Principal) -->
            <Link
                :href="route('repartidor.reparto')"
                :aria-current="isCurrent('reparto') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none"
                :class="isCurrent('reparto') ? 'text-[#0071BA] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('reparto') ? 'bg-[#E9F3F8] text-[#0071BA]' : ''"
                >
                    <i class="fa-solid fa-truck text-base"></i>
                </div>
                <span class="text-[11px] leading-tight truncate">Reparto</span>
            </Link>

            <!-- 3. Mi Carga -->
            <Link
                :href="route('repartidor.truck-load.index')"
                :aria-current="isCurrent('truck') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none"
                :class="isCurrent('truck') ? 'text-[#0071BA] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="relative h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('truck') ? 'bg-[#E9F3F8] text-[#0071BA]' : ''"
                >
                    <i class="fa-solid fa-boxes-stacked text-base"></i>
                    <span
                        v-if="pendingTransfersCount > 0"
                        class="absolute -top-0.5 right-1 min-w-[16px] h-4 px-1 rounded-full bg-[#E82147] text-white text-[10px] font-black leading-none flex items-center justify-center tabular-nums shadow-sm"
                        :title="`${pendingTransfersCount} cargas por confirmar`"
                    >
                        {{ pendingTransfersCount > 9 ? '9+' : pendingTransfersCount }}
                    </span>
                </div>
                <span class="text-[11px] leading-tight truncate">Mi Carga</span>
            </Link>

            <!-- 4. Cobros -->
            <Link
                :href="route('repartidor.debt.index')"
                :aria-current="isCurrent('debt') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none"
                :class="isCurrent('debt') ? 'text-[#0071BA] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('debt') ? 'bg-[#E9F3F8] text-[#0071BA]' : ''"
                >
                    <i class="fa-solid fa-hand-holding-dollar text-base"></i>
                </div>
                <span class="text-[11px] leading-tight truncate">Cobros</span>
            </Link>

            <!-- 5. Clientes -->
            <Link
                :href="route('repartidor.customers.index')"
                :aria-current="isCurrent('customers') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 min-h-[48px] py-1 px-1 transition-colors select-none"
                :class="isCurrent('customers') ? 'text-[#0071BA] font-extrabold' : 'text-slate-500 hover:text-[#1E1545] font-medium'"
            >
                <div
                    class="h-7 w-11 rounded-full flex items-center justify-center transition-colors"
                    :class="isCurrent('customers') ? 'bg-[#E9F3F8] text-[#0071BA]' : ''"
                >
                    <i class="fa-solid fa-users text-base"></i>
                </div>
                <span class="text-[11px] leading-tight truncate">Clientes</span>
            </Link>
        </div>
    </nav>
</template>

