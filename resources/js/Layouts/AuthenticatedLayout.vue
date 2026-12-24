<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AppSidebar from '@/Components/AppSidebar.vue';
import ClienteBottomNav from '@/Components/ClienteBottomNav.vue';
import PlantaBottomNav from '@/Components/PlantaBottomNav.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { getOfflineUpdatedEventName, getOutboxOperations, syncPendingOperations } from '@/utils/repartoOffline';

defineProps({
    wide: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const mobileSidebarOpen = ref(false);
const sidebarCollapsed = ref(localStorage.getItem('puritronic_sidebar_collapsed') === 'true');
const isOnline = ref(typeof navigator !== 'undefined' ? navigator.onLine : true);
const justReconnected = ref(false);
const pendingSyncCount = ref(0);
const syncResultBanner = ref('');
let reconnectTimer = null;

const currentUserId = computed(() => page.props.auth?.user?.id || null);

const isOnRepartoRoute = computed(() => {
    try {
        return route().current('repartidor.reparto');
    } catch {
        return false;
    }
});

const refreshOfflineQueueCount = async () => {
    if (!currentUserId.value) {
        pendingSyncCount.value = 0;
        return;
    }
    try {
        const ops = await getOutboxOperations(currentUserId.value);
        pendingSyncCount.value = ops.filter((o) => o.status === 'pending' || o.status === 'syncing').length;
    } catch {
        // Ignorar errores de lectura de cola offline
    }
};

const handleOffline = () => {
    isOnline.value = false;
    justReconnected.value = false;
    syncResultBanner.value = '';
    if (reconnectTimer) {
        clearTimeout(reconnectTimer);
        reconnectTimer = null;
    }
};

const handleOnline = async () => {
    isOnline.value = true;
    justReconnected.value = true;
    syncResultBanner.value = '';

    let syncedInfo = null;
    if (currentUserId.value) {
        syncedInfo = await syncPendingOperations(currentUserId.value);
        await refreshOfflineQueueCount();
        if (syncedInfo?.syncedCount > 0) {
            syncResultBanner.value = `Conexión restablecida · ${syncedInfo.syncedCount} ${syncedInfo.syncedCount === 1 ? 'operación sincronizada' : 'operaciones sincronizadas'}.`;
        } else if (syncedInfo?.authExpired) {
            syncResultBanner.value = 'Conexión restablecida · inicia sesión para sincronizar tus operaciones pendientes.';
        }
    }

    router.reload({
        preserveScroll: true,
        preserveState: true,
    });
    if (reconnectTimer) {
        clearTimeout(reconnectTimer);
    }
    reconnectTimer = setTimeout(() => {
        justReconnected.value = false;
        syncResultBanner.value = '';
    }, 4500);
};

onMounted(() => {
    if (typeof window !== 'undefined') {
        isOnline.value = navigator.onLine;
        window.addEventListener('offline', handleOffline);
        window.addEventListener('online', handleOnline);
        window.addEventListener(getOfflineUpdatedEventName(), refreshOfflineQueueCount);
        refreshOfflineQueueCount();
        if (navigator.onLine && currentUserId.value) {
            syncPendingOperations(currentUserId.value).then((res) => {
                refreshOfflineQueueCount();
                if (res?.syncedCount > 0) {
                    router.reload({ preserveScroll: true, preserveState: true });
                }
            });
        }
    }
});

const toggleSidebar = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    try {
        localStorage.setItem('puritronic_sidebar_collapsed', sidebarCollapsed.value);
    } catch (e) {
        // Ignorar si el almacenamiento local no está disponible
    }
};

const handleMenuToggle = () => {
    if (typeof window !== 'undefined' && window.innerWidth < 1024) {
        mobileSidebarOpen.value = !mobileSidebarOpen.value;
    } else {
        toggleSidebar();
    }
};

// Cerrar drawer en móvil cuando cambie de ruta
watch(
    () => page.url,
    () => {
        mobileSidebarOpen.value = false;
    }
);

// Bloquear interacción y scroll de fondo cuando el menú móvil esté abierto
watch(mobileSidebarOpen, (open) => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = open ? 'hidden' : '';
    }
});

onUnmounted(() => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
    if (typeof window !== 'undefined') {
        window.removeEventListener('offline', handleOffline);
        window.removeEventListener('online', handleOnline);
        window.removeEventListener(getOfflineUpdatedEventName(), refreshOfflineQueueCount);
    }
    if (reconnectTimer) {
        clearTimeout(reconnectTimer);
    }
});

// Nombre de la sección actual para el encabezado
const currentSectionTitle = computed(() => {
    try {
        if (route().current('cliente.dashboard') || route().current('dashboard')) return 'Inicio';
        if (route().current('cliente.orders.create')) return 'Nuevo pedido';
        if (route().current('cliente.orders.index')) return 'Mis pedidos';
        if (route().current('cliente.orders.show')) return 'Detalle del pedido';
        if (route().current('cliente.addresses.*')) return 'Mi domicilio';
        if (route().current('cliente.debt.*')) return 'Estado de cuenta';
        if (route().current('profile.edit')) return 'Mi perfil';

        // Rutas de administración y otros roles
        if (route().current('admin.dashboard')) return 'Inicio';
        if (route().current('admin.users.*')) return 'Personal';
        if (route().current('admin.customers.*')) return 'Clientes';
        if (route().current('admin.orders.*')) return 'Pedidos';
        if (route().current('admin.reviews.*')) return 'Comentarios';
        if (route().current('admin.exchange-inventory.*')) {
            const url = page.url || '';
            return url.includes('tab=incidencias') ? 'Incidencias' : 'Cambios';
        }
        if (route().current('admin.debt.*')) return 'Adeudos';
        if (route().current('admin.logbooks.*')) return 'Bitácoras de Planta';
        if (route().current('admin.settings.*')) return 'Configuración';

        // Rutas de Repartidor
        if (route().current('repartidor.dashboard')) return 'Inicio';
        if (route().current('repartidor.truck-load.*')) return 'Mi carga';
        if (route().current('repartidor.debt.*')) return 'Cobros';
        if (route().current('repartidor.customers.*')) return 'Clientes';
        if (route().current('repartidor.direct-service.*')) return 'Pedido al paso';
        if (route().current('repartidor.stops.*')) return 'Atender pedido';
        if (route().current('repartidor.reparto') || route().current('repartidor.*')) return 'Reparto';

        // Rutas de Planta
        if (route().current('planta.dashboard')) return 'Inicio';
        if (route().current('planta.quick-refill.*')) return 'Llenado rápido';
        if (route().current('planta.fijos.*')) return 'Fijos';
        if (route().current('planta.cambios.*')) return 'Cambios';
        if (route().current('planta.inventory.*')) return 'Existencias';
        if (route().current('planta.incidents.*')) return 'Incidencias';
        if (route().current('planta.history.*')) return 'Historial';
        if (route().current('planta.logbooks.*')) return 'Bitácoras';
        if (route().current('planta.reception.*')) return 'Recepción en planta';
        if (route().current('planta.production.*')) return 'Lavado y llenado';
        if (route().current('planta.loads.*')) return 'Cargas al repartidor';
        if (route().current('planta.*')) return 'Planta';
    } catch (e) {
        // fallback
    }
    return 'Puritronic';
});

const currentModuleSubtitle = computed(() => {
    try {
        if (route().current('planta.*')) return 'Planta';
        if (route().current('repartidor.*')) return 'Reparto';
        if (route().current('admin.*')) return 'Administración';
        if (route().current('cliente.*')) return 'Portal Cliente';
    } catch (e) {
        // fallback
    }
    return 'Puritronic';
});

// Fecha en formato corto
const shortFormattedDate = computed(() => {
    const now = new Date();
    const day = now.getDate();
    const monthNames = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    const month = monthNames[now.getMonth()];
    const year = now.getFullYear();
    return `${day} ${month} ${year}`;
});

// Iniciales para el avatar
const getInitials = (name) => {
    if (!name) return 'U';
    const parts = name.trim().split(/\s+/);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return parts[0].slice(0, 2).toUpperCase();
};

// Nombre corto para el botón del header
const shortName = computed(() => {
    const fullName = page.props.auth?.user?.name || '';
    if (!fullName) return 'Usuario';
    const parts = fullName.trim().split(/\s+/);
    return parts[0];
});

// Rol exclusivo Cliente: en móvil usa experiencia PWA nativa sin menú lateral administrativo
const isClientOnly = computed(() => {
    const roles = page.props.auth?.user?.roles || [];
    return (
        roles.includes('Cliente') &&
        !roles.includes('Administrador') &&
        !roles.includes('Super Admin') &&
        !roles.includes('Repartidor') &&
        !roles.includes('Operador Planta')
    );
});

// Rol exclusivo Repartidor: en móvil usa RepartidorBottomNav sin duplicar menú hamburguesa
const isRepartidorOnly = computed(() => {
    const roles = page.props.auth?.user?.roles || [];
    return (
        roles.includes('Repartidor') &&
        !roles.includes('Administrador') &&
        !roles.includes('Super Admin')
    );
});

// Rol exclusivo Operador de Planta: en móvil usa PlantaBottomNav sin duplicar menú hamburguesa
const isPlantaOnly = computed(() => {
    const roles = page.props.auth?.user?.roles || [];
    return (
        roles.includes('Operador Planta') &&
        !roles.includes('Administrador') &&
        !roles.includes('Super Admin')
    );
});
</script>

<template>
    <div
        class="min-h-screen flex flex-col antialiased"
        :class="isClientOnly
            ? 'bg-[#F7FBFF] text-[#0B2559]'
            : isRepartidorOnly
                ? 'bg-[#F4F9FD] text-[#0F2942]'
                : isPlantaOnly
                    ? 'bg-[#EBF3FA] text-[#0C2D48]'
                    : 'bg-[#EBF3FA] text-[#0B1F3A]'"
    >

        <!-- ========================================================================= -->
        <!-- 1. COMPONENTE DEL SIDEBAR                                                 -->
        <!-- ========================================================================= -->
        <AppSidebar
            :collapsed="sidebarCollapsed"
            :mobile-open="mobileSidebarOpen"
            @close="mobileSidebarOpen = false"
        />

        <!-- ========================================================================= -->
        <!-- 2. CONTENIDO PRINCIPAL Y BARRA SUPERIOR                                   -->
        <!-- ========================================================================= -->
        <div
            class="flex-1 flex flex-col min-w-0 transition-[padding] duration-300 ease-in-out"
            :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'"
            :inert="mobileSidebarOpen ? true : undefined"
            :aria-hidden="mobileSidebarOpen ? 'true' : undefined"
        >

            <!-- Barra Superior Limpia y Minimalista (h-16 / 64px) -->
            <header
                class="sticky top-0 z-30 h-16 flex items-center justify-between px-4 sm:px-6"
                :class="isClientOnly
                    ? 'bg-[#07377B] border-b-0 lg:bg-white/95 lg:backdrop-blur-md lg:border-b lg:border-[#DCEAF3]'
                    : isRepartidorOnly
                        ? 'bg-[#0F2942] border-b-0 lg:bg-white/95 lg:backdrop-blur-md lg:border-b lg:border-[#D5E8F7]'
                        : isPlantaOnly
                            ? 'bg-[#0C2D48] border-b-0 lg:bg-white/95 lg:backdrop-blur-md lg:border-b lg:border-[#D4E4F4]'
                            : 'bg-[#0B1F3A] border-b-0 lg:bg-white/95 lg:backdrop-blur-md lg:border-b lg:border-[#D4E4F4]'"
            >
                <!-- Lado Izquierdo: Botón menú (oculto en móvil para Cliente PWA) + Marca / Ruta -->
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        @click="handleMenuToggle"
                        type="button"
                        class="h-9 w-9 items-center justify-center rounded-xl bg-white transition-colors focus:outline-none cursor-pointer shrink-0 border"
                        :class="[
                            (isClientOnly || isRepartidorOnly || isPlantaOnly) ? 'hidden lg:inline-flex' : 'inline-flex',
                            isClientOnly
                                ? 'hover:bg-[#E5F4FD] text-[#526071] hover:text-[#087FC4] border-[#DCEAF3] focus:ring-2 focus:ring-[#087FC4]/25'
                                : isRepartidorOnly
                                    ? 'hover:bg-[#E8F4FC] text-[#4B5563] hover:text-[#2B95E0] border-[#D5E8F7] focus:ring-2 focus:ring-[#2B95E0]/25'
                                    : isPlantaOnly
                                        ? 'hover:bg-[#E6F7FA] text-[#475569] hover:text-[#0891B2] border-[#D4E4F4] focus:ring-2 focus:ring-[#0891B2]/25'
                                        : 'bg-white/10 hover:bg-white/20 text-white border-white/15 focus:ring-2 focus:ring-white/30 lg:bg-white lg:hover:bg-[#EEF2FF] lg:text-[#475569] lg:hover:text-[#4F46E5] lg:border-[#D4E4F4] lg:focus:ring-[#4F46E5]/25'
                        ]"
                        :title="sidebarCollapsed ? 'Expandir menú' : 'Contraer menú'"
                        aria-label="Alternar menú de navegación"
                    >
                        <i class="fa-solid fa-bars text-sm"></i>
                    </button>

                    <!-- Cabecera PWA limpia en móvil para Cliente, Repartidor y Planta con logo oficial -->
                    <Link
                        v-if="isClientOnly || isRepartidorOnly || isPlantaOnly"
                        :href="isRepartidorOnly ? route('repartidor.dashboard') : (isPlantaOnly ? route('planta.dashboard') : route('cliente.dashboard'))"
                        class="lg:hidden inline-flex items-center min-w-0 focus:outline-none"
                        aria-label="Puritronic - Ir al inicio"
                    >
                        <img
                            src="/images/logo.webp"
                            alt="Puritronic"
                            class="h-8 w-auto max-w-[152px] object-contain shrink-0"
                        />
                    </Link>

                    <nav
                        aria-label="Ubicación actual"
                        class="items-center gap-2 min-w-0"
                        :class="(isClientOnly || isRepartidorOnly || isPlantaOnly) ? 'hidden lg:flex' : 'flex'"
                    >
                        <span
                            class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium shrink-0"
                            :class="isClientOnly
                                ? 'bg-[#E5F4FD] text-[#087FC4]'
                                : isRepartidorOnly
                                    ? 'bg-[#E8F4FC] text-[#2B95E0]'
                                    : isPlantaOnly
                                        ? 'bg-[#E6F7FA] text-[#0891B2]'
                                        : 'bg-white/15 text-[#9BC9EC] lg:bg-[#EEF2FF] lg:text-[#4F46E5]'"
                        >
                            {{ currentModuleSubtitle }}
                        </span>
                        <i
                            class="hidden sm:inline-block fa-solid fa-chevron-right text-[9px]"
                            :class="isClientOnly
                                ? 'text-[#8FA8C2]'
                                : isRepartidorOnly
                                    ? 'text-[#7DA88B]'
                                    : 'text-[#A6A3B2]'"
                        ></i>
                        <h2
                            class="text-sm sm:text-[15px] font-semibold tracking-[-0.01em] truncate"
                            :class="isClientOnly
                                ? 'text-[#0B2559]'
                                : isRepartidorOnly
                                    ? 'text-[#0F2942]'
                                    : 'text-white lg:text-[#0B1F3A]'"
                        >
                            {{ currentSectionTitle }}
                        </h2>
                    </nav>
                </div>

                <!-- Lado Derecho: Fecha discreta + Perfil del usuario -->
                <div class="flex items-center gap-3 sm:gap-4 ml-auto shrink-0">
                    <!-- Fecha en formato discreto (no necesaria en móvil cliente/repartidor PWA) -->
                    <div
                        class="items-center gap-1.5 text-xs font-medium px-2.5 py-1.5 rounded-lg border"
                        :class="isClientOnly
                            ? 'hidden lg:inline-flex text-[#526071] bg-[#F4FAFE] border-[#DCEAF3]'
                            : isRepartidorOnly
                                ? 'hidden lg:inline-flex text-[#4B5563] bg-[#F4F9FD] border-[#D5E8F7]'
                                : 'hidden lg:inline-flex text-[#475569] bg-[#F4F9FD] border-[#D4E4F4]'"
                    >
                        <i
                            class="fa-regular fa-calendar text-xs"
                            :class="isClientOnly
                                ? 'text-[#087FC4]'
                                : isRepartidorOnly
                                    ? 'text-[#2B95E0]'
                                    : 'text-[#4F46E5]'"
                        ></i>
                        <span>{{ shortFormattedDate }}</span>
                    </div>

                    <span
                        class="h-5 w-px"
                        :class="isClientOnly
                            ? 'hidden lg:block bg-[#DCEAF3]'
                            : (isRepartidorOnly || isPlantaOnly)
                                ? 'hidden lg:block bg-[#D5E8F7]'
                                : 'hidden lg:block bg-[#D4E4F4]'"
                    ></span>

                    <!-- Menú de Usuario -->
                    <Dropdown align="right" width="56">
                        <template #trigger>
                            <button
                                type="button"
                                class="group inline-flex items-center gap-2.5 py-1 px-1.5 sm:pr-2.5 rounded-xl border border-transparent transition-colors focus:outline-none cursor-pointer min-h-[40px]"
                                :class="isClientOnly
                                    ? 'hover:bg-white/10 focus:ring-2 focus:ring-white/30 lg:hover:bg-[#F4FAFE] lg:hover:border-[#DCEAF3] lg:focus:ring-[#087FC4]/25'
                                    : (isRepartidorOnly || isPlantaOnly)
                                        ? 'hover:bg-white/10 focus:ring-2 focus:ring-white/30 lg:hover:bg-[#F4F9FD] lg:hover:border-[#D5E8F7] lg:focus:ring-[#0891B2]/25'
                                        : 'hover:bg-white/10 focus:ring-2 focus:ring-white/30 lg:hover:bg-[#F4F9FD] lg:hover:border-[#D4E4F4] lg:focus:ring-[#4F46E5]/25'"
                            >
                                <div
                                    class="h-8 w-8 font-semibold text-xs flex items-center justify-center shrink-0"
                                    :class="isClientOnly
                                        ? 'rounded-full bg-white/15 text-white border border-white/25 lg:bg-[#E5F4FD] lg:text-[#0B3B78] lg:border-transparent'
                                        : (isRepartidorOnly || isPlantaOnly)
                                            ? 'rounded-full bg-white/15 text-white border border-white/25 lg:bg-[#E8F4FC] lg:text-[#0C2D48] lg:border-transparent'
                                            : 'rounded-full bg-[#4F46E5] text-white border border-white/20 lg:border-transparent shadow-sm'"
                                >
                                    {{ getInitials($page.props.auth.user.name) }}
                                </div>
                                <div class="hidden sm:flex flex-col items-start text-left leading-tight">
                                    <span
                                        class="max-w-[130px] truncate font-semibold text-xs"
                                        :class="isClientOnly
                                            ? 'text-white lg:text-[#0B2559]'
                                            : (isRepartidorOnly || isPlantaOnly)
                                                ? 'text-white lg:text-[#0C2D48]'
                                                : 'text-white lg:text-[#0B1F3A]'"
                                    >
                                        {{ shortName }}
                                    </span>
                                    <span
                                        class="text-[11px] font-normal truncate max-w-[130px]"
                                        :class="isClientOnly
                                            ? 'text-[#CFE6FA] lg:text-[#526071]'
                                            : (isRepartidorOnly || isPlantaOnly)
                                                ? 'text-[#93CCF5] lg:text-[#4B5563]'
                                                : 'text-[#9BC9EC] lg:text-[#64748B]'"
                                    >
                                        {{ $page.props.auth.user.roles?.[0] || 'Usuario' }}
                                    </span>
                                </div>
                                <i
                                    class="fa-solid fa-chevron-down text-[10px] transition-colors"
                                    :class="isClientOnly
                                        ? 'text-[#CFE6FA] group-hover:text-white lg:text-[#8FA8C2] lg:group-hover:text-[#087FC4]'
                                        : (isRepartidorOnly || isPlantaOnly)
                                            ? 'text-[#93CCF5] group-hover:text-white lg:text-[#6B7280] lg:group-hover:text-[#0891B2]'
                                            : 'text-[#9BC9EC] group-hover:text-white lg:text-[#94A3B8] lg:group-hover:text-[#4F46E5]'"
                                ></i>
                            </button>
                        </template>

                        <template #content>
                            <!-- Información del operador -->
                            <div
                                class="px-4 py-3 border-b"
                                :class="isClientOnly
                                    ? 'border-[#DCEAF3] bg-[#F4FAFE]/80'
                                    : isRepartidorOnly
                                        ? 'border-[#D5E8F7] bg-[#F4F9FD]/80'
                                        : 'border-[#D4E4F4] bg-[#F4F9FD]/90'"
                            >
                                <p
                                    class="text-xs font-semibold truncate"
                                    :class="isClientOnly
                                        ? 'text-[#0B2559]'
                                        : isRepartidorOnly
                                            ? 'text-[#0F2942]'
                                            : 'text-[#0B1F3A]'"
                                >
                                    {{ $page.props.auth.user.name }}
                                </p>
                                <p
                                    class="text-[11px] truncate mt-0.5"
                                    :class="isClientOnly
                                        ? 'text-[#526071]'
                                        : isRepartidorOnly
                                            ? 'text-[#4B6354]'
                                            : 'text-[#64748B]'"
                                >
                                    {{ $page.props.auth.user.email }}
                                </p>
                                <div class="mt-2">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md text-[11px] font-medium"
                                        :class="isClientOnly
                                            ? 'bg-[#E5F4FD] text-[#0B3B78]'
                                            : isRepartidorOnly
                                                ? 'bg-[#E8F4FC] text-[#0F2942]'
                                                : 'bg-[#EEF2FF] text-[#4F46E5]'"
                                    >
                                        <span
                                            class="h-1.5 w-1.5 rounded-full"
                                            :class="isClientOnly
                                                ? 'bg-[#087FC4]'
                                                : isRepartidorOnly
                                                    ? 'bg-[#10B981]'
                                                    : isPlantaOnly
                                                        ? 'bg-[#0891B2]'
                                                        : 'bg-[#4F46E5]'"
                                        ></span>
                                        {{ $page.props.auth.user.roles?.[0] || 'Cliente' }}
                                    </span>
                                </div>
                            </div>

                            <div class="py-1 bg-white">
                                <DropdownLink
                                    :href="route('profile.edit')"
                                    class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium"
                                    :class="isClientOnly
                                        ? 'text-[#0B2559] hover:bg-[#E5F4FD] hover:text-[#087FC4]'
                                        : isRepartidorOnly
                                            ? 'text-[#0F2942] hover:bg-[#E8F4FC] hover:text-[#2B95E0]'
                                            : 'text-[#292638] hover:bg-[#E9F3F8] hover:text-[#0071BA]'"
                                >
                                    <i
                                        class="fa-regular fa-user text-xs w-4 text-center"
                                        :class="isClientOnly
                                            ? 'text-[#526071]'
                                            : isRepartidorOnly
                                                ? 'text-[#2B95E0]'
                                                : 'text-[#5A7490]'"
                                    ></i>
                                    <span>Mi perfil</span>
                                </DropdownLink>

                                <div
                                    class="my-1 border-t"
                                    :class="isClientOnly ? 'border-[#DCEAF3]' : 'border-[#E2EEF9]'"
                                ></div>

                                <DropdownLink
                                    :href="route('logout')"
                                    method="post"
                                    as="button"
                                    class="flex items-center gap-2.5 px-4 py-2 text-xs font-medium text-[#E82147] hover:bg-[#FCECEF]"
                                >
                                    <i class="fa-solid fa-arrow-right-from-bracket text-xs w-4 text-center"></i>
                                    <span>Cerrar sesión</span>
                                </DropdownLink>
                            </div>
                        </template>
                    </Dropdown>
                </div>
            </header>

            <!-- Aviso global de estado de red (sin conexión / reconexión) -->
            <div
                v-if="!isOnline"
                role="status"
                aria-live="polite"
                class="bg-amber-600 text-white px-4 py-2 text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 shadow-sm"
            >
                <i class="fa-solid fa-wifi text-xs opacity-90"></i>
                <span v-if="isOnRepartoRoute">
                    Sin conexión — puedes consultar Por recoger/Por entregar y guardar operaciones offline{{ pendingSyncCount > 0 ? ` (${pendingSyncCount} pend.)` : '' }}.
                </span>
                <span v-else>
                    Sin conexión a internet — verifica tu señal antes de registrar entregas o cobros.
                </span>
            </div>
            <div
                v-else-if="justReconnected"
                role="status"
                aria-live="polite"
                class="bg-emerald-600 text-white px-4 py-1.5 text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 shadow-sm"
            >
                <i class="fa-solid fa-rotate text-xs fa-spin"></i>
                <span>{{ syncResultBanner || 'Conexión restablecida — sincronizando datos actualizados.' }}</span>
            </div>

            <!-- Encabezado de Página ($slots.header) -->
            <div
                v-if="$slots.header"
                class="relative overflow-hidden sm:overflow-visible"
                :class="isClientOnly
                    ? 'bg-[#F7FBFF] sm:bg-white sm:border-b sm:border-[#DCEAF3]'
                    : (isRepartidorOnly || isPlantaOnly)
                        ? 'bg-[#EBF3FA] sm:bg-white sm:border-b sm:border-[#D4E4F4]'
                        : 'bg-[#0B1F3A] text-white rounded-b-[28px] -mt-px shadow-[0_14px_30px_-16px_rgba(11,31,58,0.45)] sm:bg-white sm:text-[#0B1F3A] sm:rounded-none sm:mt-0 sm:shadow-none sm:border-b sm:border-[#D4E4F4]'"
            >
                <div
                    :class="[
                        wide ? 'mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8' : 'mx-auto max-w-7xl 2xl:max-w-screen-2xl px-4 sm:px-6 lg:px-8',
                        (isRepartidorOnly || isPlantaOnly) ? 'pt-3 pb-1 sm:py-5' : 'pt-2.5 pb-5 sm:py-6',
                    ]"
                >
                    <slot name="header" />
                </div>
            </div>

            <!-- Contenido Principal -->
            <main class="flex-1" :class="(isClientOnly || isPlantaOnly) ? 'pb-24 lg:pb-0' : ''">
                <slot />
            </main>
        </div>

        <!-- Navegación inferior PWA para Cliente y Planta en móvil -->
        <ClienteBottomNav v-if="isClientOnly" />
        <PlantaBottomNav v-if="isPlantaOnly" />

    </div>
</template>
