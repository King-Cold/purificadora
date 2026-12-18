<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import ClientProfileView from './Partials/ClientProfileView.vue';
import { Head } from '@inertiajs/vue3';
import { UserCog } from 'lucide-vue-next';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: null,
    },
    isClient: {
        type: Boolean,
        default: false,
    },
    clientData: {
        type: Object,
        default: null,
    },
    canDeleteAccount: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <Head title="Mi perfil" />

    <AuthenticatedLayout :wide="!isClient">
        <template #header v-if="!isClient">
            <AdminPageHeader
                title="Mi Perfil"
                :icon-component="UserCog"
                accent="indigo"
                compact-mobile
                :breadcrumbs="[
                    { label: 'Inicio', href: route('dashboard') },
                    { label: 'Mi Perfil' },
                ]"
            />
        </template>

        <!-- Vista especializada para el rol Cliente -->
        <ClientProfileView
            v-if="isClient && clientData"
            :client-data="clientData"
            :must-verify-email="mustVerifyEmail"
            :status="status"
        />

        <!-- Vista ejecutiva para perfiles administrativos y operativos -->
        <div v-else class="py-5 sm:py-7">
            <div class="mx-auto w-full max-w-5xl px-4 sm:px-6 lg:px-8 font-sans antialiased text-[#0B1F3A]">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
                    <div class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] p-5 sm:p-6">
                        <UpdateProfileInformationForm
                            :must-verify-email="mustVerifyEmail"
                            :status="status"
                        />
                    </div>

                    <div class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] p-5 sm:p-6">
                        <UpdatePasswordForm />
                    </div>

                    <div v-if="canDeleteAccount" class="lg:col-span-2 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] p-5 sm:p-6">
                        <DeleteUserForm class="max-w-xl" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
