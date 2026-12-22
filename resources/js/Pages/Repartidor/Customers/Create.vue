<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import LocationCaptureField from '@/Components/LocationCaptureField.vue';
import { alertWarning } from '@/utils/swal';
import {
    ArrowLeft,
    Check,
    CheckCircle2,
    Droplets,
    MapPin,
    Route,
    UserPlus,
} from 'lucide-vue-next';

const props = defineProps({
    hasActiveRoute: {
        type: Boolean,
        default: false,
    },
    createdCustomer: {
        type: Object,
        default: null,
    },
});

const page = usePage();
const newlyCreated = ref(props.createdCustomer || null);

const availableZones = computed(() => {
    const shared = page.props.deliveryZones;
    if (Array.isArray(shared) && shared.length > 0) {
        return shared.map((z) => ({ id: z.key, label: z.name }));
    }
    return [
        { id: 'north', label: 'Norte' },
        { id: 'south', label: 'Sur' },
        { id: 'east', label: 'Este' },
        { id: 'west', label: 'Oeste' },
    ];
});

const form = useForm({
    nickname: '',
    name: '',
    delivery_zone: '',
    latitude: null,
    longitude: null,
    google_maps_url: '',
});

const submitCustomer = () => {
    if (!form.nickname.trim()) {
        return;
    }
    if (!form.delivery_zone) {
        alertWarning('Selecciona la zona de reparto del cliente.');
        return;
    }
    form.post(route('repartidor.customers.store-quick'), {
        preserveScroll: true,
        onSuccess: (pageRes) => {
            if (pageRes.props.flash?.createdCustomer) {
                newlyCreated.value = pageRes.props.flash.createdCustomer;
            } else if (page.props.createdCustomer) {
                newlyCreated.value = page.props.createdCustomer;
            }
            form.reset();
        },
    });
};

const registerAnother = () => {
    newlyCreated.value = null;
    form.reset();
    form.clearErrors();
};
</script>

<template>
    <Head title="Nuevo cliente" />

    <AuthenticatedLayout>
        <div class="bg-[#F4F9FD] min-h-full pb-24 md:pb-14">
            <!-- Encabezado sólido verde ruta -->
            <header class="relative -mt-px w-full overflow-hidden bg-[#0F2942] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(15,41,66,0.4)]">
                <div class="relative z-10 max-w-xl mx-auto px-4 sm:px-6 pt-4 pb-6 sm:pt-6 sm:pb-7 space-y-3">
                    <div>
                        <Link
                            :href="route('repartidor.customers.index')"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 min-h-[36px] rounded-full text-xs font-semibold text-white bg-white/15 hover:bg-white/25 border border-white/20 transition"
                        >
                            <ArrowLeft class="w-3.5 h-3.5" />
                            <span>Clientes</span>
                        </Link>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium uppercase tracking-[0.04em] text-[#7CC4F8]">
                            Reparto · Alta rápida
                        </p>
                        <h1 class="text-[22px] sm:text-[28px] font-bold tracking-[-0.02em] text-white leading-tight mt-0.5">
                            Agregar cliente en ruta
                        </h1>
                    </div>
                </div>
            </header>

            <div class="max-w-xl mx-auto px-3.5 sm:px-6 pt-5 space-y-4">

                <!-- 1. Confirmación minimalista tras guardar -->
                <section
                    v-if="newlyCreated"
                    class="bg-white rounded-[22px] p-6 border border-[#D5E8F7] shadow-[0_8px_24px_-16px_rgba(15,41,66,0.14)] text-center space-y-5"
                >
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-[#10B981] text-white flex items-center justify-center shadow-sm">
                        <CheckCircle2 class="w-7 h-7" />
                    </div>

                    <div class="space-y-1">
                        <span
                            v-if="newlyCreated.zone"
                            class="inline-flex items-center gap-1 px-3 py-0.5 rounded-full text-[11px] font-bold bg-[#2B95E0] text-white shadow-sm"
                        >
                            <MapPin class="w-3 h-3" />
                            <span>{{ newlyCreated.zone }}</span>
                        </span>
                        <h3 class="text-xl font-bold text-[#0F2942] pt-1">
                            "{{ newlyCreated.nickname }}"
                        </h3>
                        <p v-if="newlyCreated.name" class="text-xs text-[#64748B] font-medium">
                            {{ newlyCreated.name }}
                        </p>
                        <p class="text-[11px] font-mono text-[#64748B]">{{ newlyCreated.code }}</p>
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <Link
                            :href="route('repartidor.direct-service.create', { customer_id: newlyCreated.id })"
                            class="w-full h-12 px-5 rounded-full font-semibold text-sm bg-[#10B981] hover:bg-[#059669] text-white transition inline-flex items-center justify-center gap-2 shadow-sm"
                        >
                            <Droplets class="w-4 h-4" />
                            <span>Registrar servicio ahora</span>
                        </Link>

                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="registerAnother"
                                class="h-11 px-3 rounded-full font-semibold text-xs bg-[#F4F9FD] hover:bg-[#E8F4FC] text-[#0F2942] border border-[#D5E8F7] transition inline-flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <UserPlus class="w-3.5 h-3.5" />
                                <span>Otro cliente</span>
                            </button>

                            <Link
                                :href="route('repartidor.reparto')"
                                class="h-11 px-3 rounded-full font-semibold text-xs bg-[#0F2942] hover:bg-[#0A1D30] text-white transition inline-flex items-center justify-center gap-1.5"
                            >
                                <Route class="w-3.5 h-3.5" />
                                <span>Ir a Reparto</span>
                            </Link>
                        </div>
                    </div>
                </section>

                <!-- 2. Formulario compacto y enfocado -->
                <form
                    v-else
                    @submit.prevent="submitCustomer"
                    class="bg-white rounded-[22px] p-5 sm:p-6 border border-[#D5E8F7] shadow-[0_8px_24px_-16px_rgba(15,41,66,0.14)] space-y-5"
                >
                    <div class="space-y-1.5">
                        <label for="nickname" class="block text-xs font-bold uppercase tracking-wider text-[#5A7490]">
                            Apodo o referencia <span class="text-[#C91F47]">*</span>
                        </label>
                        <input
                            id="nickname"
                            v-model="form.nickname"
                            type="text"
                            required
                            autofocus
                            placeholder="Ej. Don Beto, Tienda La Esquina..."
                            class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm font-semibold text-[#0F2942] placeholder:text-[#64748B] focus:border-[#2B95E0] focus:ring-[#2B95E0]/20"
                        />
                        <InputError :message="form.errors.nickname" />
                    </div>

                    <div class="space-y-1.5">
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-[#5A7490]">
                            Nombre completo <span class="font-normal lowercase text-[#64748B]">(opcional)</span>
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            placeholder="Ej. Alberto Pérez Dzul"
                            class="w-full h-11 rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-sm text-[#0F2942] placeholder:text-[#64748B] focus:border-[#2B95E0] focus:ring-[#2B95E0]/20"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#5A7490]">
                            Zona de reparto <span class="text-[#C91F47]">*</span>
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <button
                                v-for="zone in availableZones"
                                :key="zone.id"
                                type="button"
                                @click="form.delivery_zone = zone.id"
                                class="h-11 px-3 rounded-xl text-xs font-bold border transition flex items-center justify-center gap-1.5 cursor-pointer"
                                :class="form.delivery_zone === zone.id
                                    ? 'bg-[#2B95E0] text-white border-[#2B95E0] shadow-sm'
                                    : 'bg-[#F4F9FD] text-[#0F2942] border-[#BFD6EC] hover:border-[#2B95E0]'"
                            >
                                <MapPin class="w-3.5 h-3.5" :class="form.delivery_zone === zone.id ? 'text-white' : 'text-[#2B95E0]'" />
                                <span>{{ zone.label }}</span>
                            </button>
                        </div>
                        <InputError :message="form.errors.delivery_zone" />
                    </div>

                    <LocationCaptureField
                        v-model:latitude="form.latitude"
                        v-model:longitude="form.longitude"
                        v-model:google-maps-url="form.google_maps_url"
                        compact
                        title="Ubicación del cliente (Google Maps)"
                        subtitle="Opcional: toma la ubicación actual para futuras entregas en Google Maps. La zona sigue siendo obligatoria."
                        :error="form.errors.latitude || form.errors.longitude || form.errors.google_maps_url"
                    />

                    <div class="pt-3 flex items-center gap-2.5 border-t border-[#E6F0F8]">
                        <Link
                            :href="route('repartidor.customers.index')"
                            class="h-12 px-5 rounded-full font-bold text-xs bg-[#EBF4FC] hover:bg-[#DCEAF7] text-[#0F2942] transition inline-flex items-center justify-center"
                        >
                            Cancelar
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing || !form.nickname.trim()"
                            class="flex-1 h-12 px-5 rounded-full font-bold text-sm bg-[#10B981] hover:bg-[#059669] text-white disabled:opacity-50 transition shadow-sm inline-flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <Check class="w-4 h-4" />
                            <span>{{ form.processing ? 'Guardando...' : 'Guardar cliente' }}</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <RepartidorBottomNav />
    </AuthenticatedLayout>
</template>
