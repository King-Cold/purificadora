<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import CustomerAddressFormFields from '@/Components/CustomerAddressFormFields.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Save } from 'lucide-vue-next';

const props = defineProps({
    customer: {
        type: Object,
        required: true,
    },
    zones: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    municipality_type: 'hocaba',
    other_municipality: '',
    delivery_zone: '',
    street_and_number: '',
    reference: '',
});

const submit = () => {
    form.post(route('admin.customers.addresses.store', props.customer.id));
};
</script>

<template>
    <Head :title="`Domicilio · ${customer.name || customer.nickname || 'Cliente'}`" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Registrar Domicilio"
                icon="fa-solid fa-map-location-dot"
                accent="indigo"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Clientes', href: route('admin.customers.index') },
                    { label: customer.code || customer.name || customer.nickname || 'Cliente', href: route('admin.customers.show', customer.id) },
                    { label: 'Registrar Domicilio' },
                ]"
            >
                <template #badges>
                    <span class="text-[11px] sm:text-xs font-bold px-2.5 py-0.5 rounded-full bg-[#4F46E5] text-white">
                        {{ customer.name || customer.nickname || customer.code }}
                    </span>
                </template>

                <template #actions>
                    <div class="hidden md:flex items-center gap-2.5">
                        <Link
                            :href="route('admin.customers.show', customer.id)"
                            class="inline-flex items-center justify-center px-4 py-2 text-xs sm:text-sm font-bold text-[#0B1F3A] bg-white hover:bg-[#F4F9FD] border border-[#BFD6EC] rounded-full transition"
                        >
                            Cancelar
                        </Link>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2 bg-[#10B981] hover:bg-[#059669] rounded-full font-bold text-xs sm:text-sm text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-[#10B981]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            <Save v-if="!form.processing" class="w-4 h-4" />
                            <span>{{ form.processing ? 'Guardando...' : 'Guardar domicilio' }}</span>
                        </button>
                    </div>
                </template>
            </AdminPageHeader>
        </template>

        <div class="py-6 sm:py-8 pb-24 md:pb-8">
            <div class="mx-auto w-full max-w-[98%] 2xl:max-w-[1850px] px-4 sm:px-6 lg:px-8">
                <form @submit.prevent="submit">
                    <CustomerAddressFormFields
                        :form="form"
                        :zones="zones"
                        :cancel-href="route('admin.customers.show', customer.id)"
                        submit-label="Guardar domicilio"
                    />
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
