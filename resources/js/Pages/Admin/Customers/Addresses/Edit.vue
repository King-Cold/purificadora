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
    address: {
        type: Object,
        required: true,
    },
    zones: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    municipality_type: props.address.municipality_type || 'hocaba',
    other_municipality: props.address.other_municipality || '',
    delivery_zone: props.address.delivery_zone || '',
    street_and_number: props.address.street_and_number || '',
    reference: props.address.reference || '',
});

const submit = () => {
    form.put(route('admin.customers.addresses.update', [props.customer.id, props.address.id]));
};
</script>

<template>
    <Head :title="`Domicilio · ${customer.name || customer.nickname || 'Cliente'}`" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Editar Domicilio"
                icon="fa-solid fa-location-dot"
                accent="green"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Clientes', href: route('admin.customers.index') },
                    { label: customer.code || customer.name || customer.nickname || 'Cliente', href: route('admin.customers.show', customer.id) },
                    { label: 'Editar Domicilio' },
                ]"
            >
                <template #badges>
                    <span class="text-[11px] sm:text-xs font-medium px-2.5 py-0.5 rounded-full bg-[#F5F4F8] text-[#211B35] border border-[#E7E4ED]">
                        {{ customer.name || customer.nickname || customer.code }}
                    </span>
                </template>

                <template #actions>
                    <div class="hidden md:flex items-center gap-2.5">
                        <Link
                            :href="route('admin.customers.show', customer.id)"
                            class="inline-flex items-center justify-center px-4 py-2 text-xs sm:text-sm font-medium text-[#777386] hover:text-[#211B35] bg-[#F5F4F8] hover:bg-[#EEEAF7] border border-[#E7E4ED] rounded-xl transition"
                        >
                            Cancelar
                        </Link>

                        <button
                            type="button"
                            @click="submit"
                            :disabled="form.processing"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#26845B] hover:bg-[#1F6D4B] rounded-xl font-semibold text-xs sm:text-sm text-white focus:outline-none focus:ring-2 focus:ring-[#26845B]/30 transition disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                        >
                            <Save v-if="!form.processing" class="w-4 h-4" />
                            <span>{{ form.processing ? 'Guardando...' : 'Guardar cambios' }}</span>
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
                        submit-label="Guardar cambios"
                    />
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
