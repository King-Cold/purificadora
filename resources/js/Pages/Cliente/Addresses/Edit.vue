<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AddressForm from './Partials/AddressForm.vue';
import { ArrowLeft, MapPin } from 'lucide-vue-next';

const props = defineProps({
    address: {
        type: Object,
        required: true,
    },
    zones: {
        type: Object,
        default: () => ({}),
    },
});

const form = useForm({
    municipality_type: props.address.is_hocaba === false ? 'other' : 'hocaba',
    other_municipality: props.address.is_hocaba === false ? (props.address.municipality || '') : '',
    delivery_zone: props.address.delivery_zone || '',
    street_and_number: props.address.street_and_number || '',
    reference: props.address.reference || '',
    latitude: props.address.latitude ?? null,
    longitude: props.address.longitude ?? null,
    google_maps_url: props.address.google_maps_url || '',
});

const submit = () => {
    form.put(route('cliente.addresses.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Editar domicilio" />

    <AuthenticatedLayout>
        <div class="client-addr-form-page bg-[#F5FAFF] min-h-full pb-8 lg:pb-10">
            <header class="relative -mt-px w-full overflow-hidden bg-[#07377B] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(6,46,104,0.38)]">
                <div class="relative z-10 max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 space-y-4">
                    <div class="addr-anim-up">
                        <Link
                            :href="route('cliente.addresses.index')"
                            class="client-display inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[36px] rounded-full text-xs font-semibold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition"
                        >
                            <ArrowLeft class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                            <span>Mi domicilio</span>
                        </Link>
                    </div>

                    <div class="addr-anim-up addr-delay-1 flex items-center gap-3.5">
                        <div class="h-11 w-11 rounded-full bg-white/15 border border-white/20 text-[#7DD3FC] flex items-center justify-center shrink-0">
                            <MapPin class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium uppercase tracking-[0.04em] text-[#9BC7EC]">
                                Mi cuenta · Entrega
                            </p>
                            <h1 class="client-display text-[22px] sm:text-[28px] font-bold tracking-[-0.02em] leading-tight">
                                Editar domicilio
                            </h1>
                        </div>
                    </div>
                </div>
            </header>

            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-5 sm:pt-6">
                <section class="addr-anim-up addr-delay-1 rounded-[22px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-5 sm:p-7">
                    <AddressForm
                        :form="form"
                        :zones="zones"
                        submit-label="Actualizar domicilio"
                        submitting-label="Guardando..."
                        :cancel-href="route('cliente.addresses.index')"
                        @submit="submit"
                    />
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.client-addr-form-page {
    font-family: 'Manrope', 'Inter', system-ui, -apple-system, sans-serif;
}

.client-display {
    font-family: 'Outfit', 'Manrope', system-ui, -apple-system, sans-serif;
}

@keyframes addrFormFadeUp {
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
    animation: addrFormFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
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
