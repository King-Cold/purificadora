<script setup>
import { Link } from '@inertiajs/vue3';
import { Home, Droplets, ClipboardList, User } from 'lucide-vue-next';

const isCurrent = (tab) => {
    try {
        if (tab === 'home') {
            return route().current('cliente.dashboard') || route().current('dashboard');
        }
        if (tab === 'order') {
            return route().current('cliente.orders.create');
        }
        if (tab === 'orders') {
            return route().current('cliente.orders.index') || route().current('cliente.orders.show');
        }
        if (tab === 'account') {
            return (
                route().current('profile.edit') ||
                route().current('cliente.profile.*') ||
                route().current('cliente.addresses.*') ||
                route().current('cliente.debt.*')
            );
        }
    } catch (e) {
        return false;
    }
    return false;
};
</script>

<template>
    <nav
        aria-label="Navegación rápida del cliente"
        class="cli-bottom-nav fixed bottom-0 inset-x-0 z-40 lg:hidden bg-white rounded-t-[22px] border-t border-[#D6E6F5] shadow-[0_-8px_24px_-12px_rgba(7,55,123,0.18)] pt-1.5 pb-[max(0.85rem,env(safe-area-inset-bottom))]"
    >
        <div class="grid grid-cols-4 max-w-lg mx-auto px-2">
            <!-- 1. Inicio -->
            <Link
                :href="route('cliente.dashboard')"
                :aria-current="isCurrent('home') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4] rounded-xl"
                :class="isCurrent('home') ? 'text-[#07377B]' : 'text-[#64748B] hover:text-[#07377B]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('home') ? 'bg-[#07377B] text-white shadow-sm' : ''"
                >
                    <Home class="w-[18px] h-[18px]" :stroke-width="isCurrent('home') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight"
                    :class="isCurrent('home') ? 'cli-nav-display font-bold text-[#07377B]' : 'font-medium'"
                >
                    Inicio
                </span>
            </Link>

            <!-- 2. Pedir -->
            <Link
                :href="route('cliente.orders.create')"
                :aria-current="isCurrent('order') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4] rounded-xl"
                :class="isCurrent('order') ? 'text-[#087FC4]' : 'text-[#64748B] hover:text-[#07377B]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all active:scale-95"
                    :class="isCurrent('order')
                        ? 'bg-[#087FC4] text-white shadow-sm'
                        : 'bg-[#EEF7FE] text-[#087FC4]'"
                >
                    <Droplets class="w-[18px] h-[18px]" :stroke-width="isCurrent('order') ? 2.3 : 2" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight"
                    :class="isCurrent('order') ? 'cli-nav-display font-bold text-[#087FC4]' : 'font-semibold text-[#07377B]'"
                >
                    Pedir
                </span>
            </Link>

            <!-- 3. Pedidos -->
            <Link
                :href="route('cliente.orders.index')"
                :aria-current="isCurrent('orders') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4] rounded-xl"
                :class="isCurrent('orders') ? 'text-[#07377B]' : 'text-[#64748B] hover:text-[#07377B]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('orders') ? 'bg-[#07377B] text-white shadow-sm' : ''"
                >
                    <ClipboardList class="w-[18px] h-[18px]" :stroke-width="isCurrent('orders') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight"
                    :class="isCurrent('orders') ? 'cli-nav-display font-bold text-[#07377B]' : 'font-medium'"
                >
                    Pedidos
                </span>
            </Link>

            <!-- 4. Cuenta -->
            <Link
                :href="route('profile.edit')"
                :aria-current="isCurrent('account') ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-1 py-1 px-1 transition-colors select-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4] rounded-xl"
                :class="isCurrent('account') ? 'text-[#07377B]' : 'text-[#64748B] hover:text-[#07377B]'"
            >
                <div
                    class="h-8 w-12 rounded-full flex items-center justify-center transition-all"
                    :class="isCurrent('account') ? 'bg-[#07377B] text-white shadow-sm' : ''"
                >
                    <User class="w-[18px] h-[18px]" :stroke-width="isCurrent('account') ? 2.3 : 1.8" aria-hidden="true" />
                </div>
                <span
                    class="text-[11px] leading-tight"
                    :class="isCurrent('account') ? 'cli-nav-display font-bold text-[#07377B]' : 'font-medium'"
                >
                    Cuenta
                </span>
            </Link>
        </div>
    </nav>
</template>

<style scoped>
.cli-bottom-nav {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.cli-nav-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
</style>
