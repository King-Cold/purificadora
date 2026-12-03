<script setup>
import { ref, computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import RepartidorBottomNav from '@/Components/RepartidorBottomNav.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import LocationCaptureField from '@/Components/LocationCaptureField.vue';
import { alertWarning } from '@/utils/swal';
import {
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
        <template #header>
            <AdminPageHeader
                title="Agregar Cliente en Ruta"
                subtitle="Alta rápida sin trámites pesados para atención inmediata en campo."
                icon="fa-solid fa-user-plus"
                accent="green"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Reparto', href: route('repartidor.dashboard') },
                    { label: 'Clientes', href: route('repartidor.customers.index') },
                    { label: 'Agregar cliente' },
                ]"
            >
                <template #actions>
                    <Link
                        :href="route('repartidor.customers.index')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-[#4B475C] hover:text-[#1E1545] bg-[#F8F7FC] hover:bg-[#F4F3F8] border border-[#E7E4ED] transition"
                    >
                        <i class="fa-solid fa-arrow-left text-xs"></i>
                        <span>Clientes</span>
                    </Link>
                </template>
            </AdminPageHeader>
        </template>

        <div class="bg-[#F4F3F8] min-h-full py-5 sm:py-7 pb-24 md:pb-14">
            <div class="max-w-xl mx-auto px-3.5 sm:px-6 space-y-4">

                <!-- 1. Confirmación minimalista tras guardar -->
                <section
                    v-if="newlyCreated"
                    class="bg-white rounded-2xl p-6 border border-[#E9E7F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] text-center space-y-5"
                >
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-[#E6F7EE] text-[#26845B] flex items-center justify-center">
                        <CheckCircle2 class="w-7 h-7" />
                    </div>

                    <div class="space-y-1">
                        <span
                            v-if="newlyCreated.zone"
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E9F3F8] text-[#0071BA]"
                        >
                            <MapPin class="w-3 h-3" />
                            <span>{{ newlyCreated.zone }}</span>
                        </span>
                        <h3 class="text-xl font-extrabold text-[#1E1545] pt-1">
                            "{{ newlyCreated.nickname }}"
                        </h3>
                        <p v-if="newlyCreated.name" class="text-xs text-[#747181] font-medium">
                            {{ newlyCreated.name }}
                        </p>
                        <p class="text-[11px] font-mono text-[#747181]">{{ newlyCreated.code }}</p>
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <Link
                            :href="route('repartidor.direct-service.create', { customer_id: newlyCreated.id })"
                            class="w-full h-12 px-4 rounded-xl font-bold text-sm bg-[#26845B] hover:bg-[#1E6B49] text-white transition inline-flex items-center justify-center gap-2 shadow-sm"
                        >
                            <Droplets class="w-4 h-4" />
                            <span>Registrar servicio ahora</span>
                        </Link>

                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="registerAnother"
                                class="h-11 px-3 rounded-xl font-bold text-xs bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#1E1545] transition inline-flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <UserPlus class="w-3.5 h-3.5" />
                                <span>Otro cliente</span>
                            </button>

                            <Link
                                :href="route('repartidor.reparto')"
                                class="h-11 px-3 rounded-xl font-bold text-xs bg-[#1E1545] hover:bg-[#2B1F60] text-white transition inline-flex items-center justify-center gap-1.5"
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
                    class="bg-white rounded-2xl p-5 sm:p-6 border border-[#E9E7F0] shadow-[0_1px_3px_rgba(30,21,69,0.04)] space-y-5"
                >
                    <div class="space-y-1.5">
                        <label for="nickname" class="block text-xs font-bold uppercase tracking-wider text-[#747181]">
                            Apodo o referencia <span class="text-[#E82147]">*</span>
                        </label>
                        <input
                            id="nickname"
                            v-model="form.nickname"
                            type="text"
                            required
                            autofocus
                            placeholder="Ej. Don Beto, Tienda La Esquina..."
                            class="w-full h-11 rounded-xl border-[#E9E7F0] bg-[#F8F7FC] focus:bg-white text-sm font-semibold text-[#1E1545] focus:border-[#0071BA] focus:ring-[#0071BA]"
                        />
                        <InputError :message="form.errors.nickname" />
                    </div>

                    <div class="space-y-1.5">
                        <label for="name" class="block text-xs font-bold uppercase tracking-wider text-[#747181]">
                            Nombre completo <span class="font-normal lowercase text-[#A6A3B2]">(opcional)</span>
                        </label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            placeholder="Ej. Alberto Pérez Dzul"
                            class="w-full h-11 rounded-xl border-[#E9E7F0] bg-[#F8F7FC] focus:bg-white text-sm text-[#1E1545] focus:border-[#0071BA] focus:ring-[#0071BA]"
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#747181]">
                            Zona de reparto <span class="text-[#E82147]">*</span>
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            <button
                                v-for="zone in availableZones"
                                :key="zone.id"
                                type="button"
                                @click="form.delivery_zone = zone.id"
                                class="h-11 px-3 rounded-xl text-xs font-bold border transition flex items-center justify-center gap-1.5 cursor-pointer"
                                :class="form.delivery_zone === zone.id
                                    ? 'bg-[#1E1545] text-white border-[#1E1545] shadow-sm'
                                    : 'bg-[#F8F7FC] text-[#292638] border-[#E9E7F0] hover:bg-[#EEEAF7]'"
                            >
                                <MapPin class="w-3.5 h-3.5" :class="form.delivery_zone === zone.id ? 'text-[#7DD3FC]' : 'text-[#A6A3B2]'" />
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

                    <div class="pt-2 flex items-center gap-2.5 border-t border-[#F4F3F8]">
                        <Link
                            :href="route('repartidor.customers.index')"
                            class="h-12 px-4 rounded-xl font-bold text-xs bg-[#F4F3F8] hover:bg-[#E9E7F0] text-[#747181] transition inline-flex items-center justify-center"
                        >
                            Cancelar
                        </Link>
                        <button
                            type="submit"
                            :disabled="form.processing || !form.nickname.trim()"
                            class="flex-1 h-12 px-5 rounded-xl font-bold text-sm bg-[#1E1545] hover:bg-[#2B1F60] text-white disabled:opacity-50 transition shadow-sm inline-flex items-center justify-center gap-2 cursor-pointer"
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
