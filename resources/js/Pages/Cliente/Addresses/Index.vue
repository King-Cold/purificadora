<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';
import {
    ArrowLeft,
    MapPin,
    Navigation,
    PenSquare,
    Trash2,
    Plus,
    AlertTriangle,
    CheckCircle2,
    ExternalLink,
    Home,
    Info,
} from 'lucide-vue-next';

const props = defineProps({
    address: {
        type: Object,
        default: null,
    },
    customer: {
        type: Object,
        default: null,
    },
    zones: {
        type: Object,
        default: () => ({}),
    },
});

const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success);

useAutoRefreshOnFocus(['address', 'customer']);
const flashError = computed(() => page.props.flash?.error);

const showDeleteModal = ref(false);
const isDeleting = ref(false);

const streetAndNumber = computed(() => {
    if (!props.address) return '';
    return [props.address.street_and_number || props.address.street, props.address.exterior_number ? `#${props.address.exterior_number}` : null]
        .filter(Boolean)
        .join(' ');
});

const betweenStreets = computed(() => props.address?.between_streets || '');

const locationLine = computed(() => {
    if (!props.address) return '';
    return [props.address.neighborhood, props.address.municipality, props.address.state]
        .filter(Boolean)
        .join(', ');
});

const postalCode = computed(() => props.address?.postal_code || '');

const missingDataNotice = computed(() => {
    if (!props.address) return null;
    if (!props.address.delivery_zone) {
        return 'Tu domicilio aún no tiene una zona de reparto asignada. Edítalo para acelerar tus entregas.';
    }
    return null;
});

const confirmDelete = () => {
    if (isDeleting.value) return;
    isDeleting.value = true;
    router.delete(route('cliente.addresses.destroy'), {
        preserveScroll: true,
        onFinish: () => {
            isDeleting.value = false;
            showDeleteModal.value = false;
        },
    });
};
</script>

<template>
    <Head title="Mi domicilio de entrega" />

    <AuthenticatedLayout>
        <div class="client-addr-page bg-[#F5FAFF] min-h-full pb-8 lg:pb-10">
            <!-- ========================================== -->
            <!-- 1. ENCABEZADO SÓLIDO DE DOMICILIO          -->
            <!-- ========================================== -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#07377B] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(6,46,104,0.38)]">
                <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 space-y-4">
                    <div class="addr-anim-up flex items-center justify-between gap-3">
                        <Link
                            :href="route('profile.edit')"
                            class="client-display inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[36px] rounded-full text-xs font-semibold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition"
                        >
                            <ArrowLeft class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            <span>Mi cuenta</span>
                        </Link>

                        <Link
                            v-if="address"
                            :href="route('cliente.addresses.edit')"
                            class="client-display inline-flex items-center justify-center gap-1.5 px-4 py-2 min-h-[40px] rounded-full text-xs sm:text-sm font-semibold text-[#0B3B78] bg-white hover:bg-[#E5F4FD] shadow-sm transition shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <PenSquare class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                            <span>Editar</span>
                        </Link>

                        <Link
                            v-else
                            :href="route('cliente.addresses.create')"
                            class="client-display inline-flex items-center justify-center gap-1.5 px-4 py-2 min-h-[40px] rounded-full text-xs sm:text-sm font-semibold text-[#0B3B78] bg-white hover:bg-[#E5F4FD] shadow-sm transition shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <Plus class="w-4 h-4 text-[#087FC4]" aria-hidden="true" />
                            <span>Registrar</span>
                        </Link>
                    </div>

                    <div class="addr-anim-up addr-delay-1 flex items-center gap-3.5 min-w-0">
                        <div class="h-11 w-11 rounded-full bg-white/15 border border-white/20 text-[#7DD3FC] flex items-center justify-center shrink-0">
                            <MapPin class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium uppercase tracking-[0.04em] text-[#9BC7EC]">
                                Mi cuenta · Entrega
                            </p>
                            <h1 class="client-display text-[22px] sm:text-[28px] font-bold tracking-[-0.02em] text-white leading-tight">
                                Mi domicilio de entrega
                            </h1>
                        </div>
                    </div>
                </div>
            </header>

            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 sm:pt-6 space-y-4 sm:space-y-5">
                <!-- Alertas Flash -->
                <div
                    v-if="flashSuccess"
                    role="status"
                    class="addr-anim-up rounded-[20px] bg-white border border-[#BCE3C1] shadow-[0_8px_24px_-16px_rgba(21,128,61,0.16)] p-4 flex items-center gap-3 text-xs sm:text-sm font-semibold text-[#15803D]"
                >
                    <div class="h-8 w-8 rounded-full bg-[#E8F8F0] text-[#15803D] flex items-center justify-center shrink-0">
                        <CheckCircle2 class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <span>{{ flashSuccess }}</span>
                </div>

                <div
                    v-if="flashError"
                    role="alert"
                    class="addr-anim-up rounded-[20px] bg-white border border-[#F3D2DA] shadow-[0_8px_24px_-16px_rgba(201,31,71,0.16)] p-4 flex items-center gap-3 text-xs sm:text-sm font-semibold text-[#C91F47]"
                >
                    <div class="h-8 w-8 rounded-full bg-[#FFF1F3] text-[#C91F47] flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-4 h-4" aria-hidden="true" />
                    </div>
                    <span>{{ flashError }}</span>
                </div>

                <!-- Aviso de datos incompletos -->
                <div
                    v-if="missingDataNotice"
                    class="addr-anim-up rounded-[20px] bg-[#F4FAFE] border border-[#CFE6FA] p-4 flex items-start gap-3 text-xs sm:text-sm font-medium text-[#0B3B78]"
                >
                    <Info class="w-5 h-5 text-[#087FC4] shrink-0 mt-0.5" aria-hidden="true" />
                    <span>{{ missingDataNotice }}</span>
                </div>

                <!-- ========================================== -->
                <!-- 2. TARJETA DEL DOMICILIO REGISTRADO        -->
                <!-- ========================================== -->
                <section
                    v-if="address"
                    aria-label="Detalles de tu domicilio"
                    class="addr-anim-up addr-delay-1 relative overflow-hidden rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)]"
                >
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute -right-8 -top-8 w-28 h-28 rounded-full bg-[#ECFDF5]"
                    ></div>

                    <div class="relative z-10 p-5 sm:p-7 space-y-5">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="flex items-start gap-3.5">
                                <div class="h-11 w-11 rounded-full bg-[#ECFDF5] text-[#15803D] flex items-center justify-center shrink-0">
                                    <Home class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div>
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#94A3B8] block">
                                        Calle y número
                                    </span>
                                    <h2 class="client-display text-lg sm:text-xl font-bold text-[#0B2559] break-words mt-0.5">
                                        {{ streetAndNumber }}
                                    </h2>
                                    <p v-if="betweenStreets" class="text-xs sm:text-sm text-[#64748B] mt-1 break-words">
                                        {{ betweenStreets }}
                                    </p>
                                </div>
                            </div>

                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#ECFDF5] text-[#15803D]">
                                <Navigation class="w-3.5 h-3.5 text-[#15803D]" aria-hidden="true" />
                                <span>{{ address.zone_label }}</span>
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-4 border-t border-[#EDF4FA]">
                            <div class="rounded-2xl bg-[#F7FBFF] border border-[#E6F1F8] p-4">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-[#94A3B8] block">
                                    Localidad / Municipio
                                </span>
                                <p class="client-display text-sm font-bold text-[#0B2559] mt-1">
                                    {{ locationLine || 'Hocabá, Yucatán' }}
                                </p>
                                <p v-if="postalCode" class="text-xs text-[#64748B] mt-0.5 tabular-nums">
                                    C.P. {{ postalCode }}
                                </p>
                            </div>

                            <div class="rounded-2xl bg-[#F7FBFF] border border-[#E6F1F8] p-4">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-[#94A3B8] block">
                                    Referencias para entrega
                                </span>
                                <p class="text-xs sm:text-sm text-[#475569] mt-1 break-words">
                                    {{ address.reference || 'Sin referencias adicionales registradas.' }}
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#EDF4FA] flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <a
                                    v-if="address.maps_is_exact && address.maps_url"
                                    :href="address.maps_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="client-display inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-full text-xs font-bold text-white bg-[#087FC4] hover:bg-[#0669A3] shadow-sm transition"
                                >
                                    <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                    <span>Ver punto en Google Maps</span>
                                </a>

                                <p class="text-xs text-[#64748B]">
                                    Tus pedidos en curso se actualizan automáticamente; los ya entregados conservan la dirección original.
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="showDeleteModal = true"
                                class="client-display inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-full text-xs font-semibold text-[#C91F47] bg-[#FFF1F3] hover:bg-[#FFE4E8] border border-[#F3D2DA] transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#C91F47]"
                            >
                                <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                                <span>Eliminar domicilio</span>
                            </button>
                        </div>
                    </div>
                </section>

                <!-- Estado vacío -->
                <section
                    v-else
                    class="addr-anim-up addr-delay-1 rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-8 sm:p-10 text-center space-y-4"
                >
                    <div class="mx-auto h-14 w-14 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center">
                        <MapPin class="w-7 h-7" aria-hidden="true" />
                    </div>
                    <div class="space-y-1 max-w-md mx-auto">
                        <h2 class="client-display text-base sm:text-lg font-bold text-[#0B2559]">
                            Aún no has registrado tu domicilio
                        </h2>
                        <p class="text-xs sm:text-sm text-[#64748B]">
                            Agrega tu dirección y zona de entrega para poder solicitar botellones a domicilio con un solo clic.
                        </p>
                    </div>
                    <div class="pt-1">
                        <Link
                            :href="route('cliente.addresses.create')"
                            class="client-display inline-flex items-center justify-center gap-2 px-6 py-2.5 min-h-[46px] rounded-full text-sm font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] shadow-sm transition"
                        >
                            <Plus class="w-4 h-4" aria-hidden="true" />
                            <span>Registrar mi domicilio</span>
                        </Link>
                    </div>
                </section>
            </div>
        </div>

        <!-- Modal de confirmación para eliminar -->
        <div
            v-if="showDeleteModal"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-address-title"
            class="fixed inset-0 z-50 overflow-y-auto bg-[#0B2559]/50 backdrop-blur-sm flex items-center justify-center p-4"
            @keydown.escape="showDeleteModal = false"
        >
            <div class="w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-[24px] bg-white border border-[#DCEAF3] shadow-xl p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="h-10 w-10 rounded-full bg-[#FFF1F3] text-[#C91F47] flex items-center justify-center shrink-0">
                        <AlertTriangle class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <div>
                        <h3 id="delete-address-title" class="client-display text-base font-bold text-[#0B2559]">
                            ¿Eliminar tu domicilio registrado?
                        </h3>
                        <p class="text-xs sm:text-sm text-[#64748B] mt-1">
                            Necesitarás registrar un nuevo domicilio antes de volver a pedir agua a domicilio.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        @click="showDeleteModal = false"
                        class="client-display px-4 py-2.5 min-h-[44px] rounded-full text-xs sm:text-sm font-semibold text-[#3B4C62] bg-[#F4FAFE] hover:bg-[#E5F4FD] transition cursor-pointer"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        @click="confirmDelete"
                        :disabled="isDeleting"
                        class="client-display px-5 py-2.5 min-h-[44px] rounded-full text-xs sm:text-sm font-semibold text-white bg-[#C91F47] hover:bg-[#A61B3A] disabled:opacity-50 transition cursor-pointer"
                    >
                        {{ isDeleting ? 'Eliminando...' : 'Sí, eliminar' }}
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.client-addr-page {
    font-family: 'Manrope', 'Inter', system-ui, -apple-system, sans-serif;
}

.client-display {
    font-family: 'Outfit', 'Manrope', system-ui, -apple-system, sans-serif;
}

@keyframes addrFadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.addr-anim-up {
    animation: addrFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.addr-delay-1 {
    animation-delay: 0.06s;
}

@media (prefers-reduced-motion: reduce) {
    .addr-anim-up {
        animation: none !important;
    }
}
</style>
