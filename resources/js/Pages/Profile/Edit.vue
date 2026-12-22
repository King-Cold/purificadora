<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import ClientProfileView from './Partials/ClientProfileView.vue';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { UserCog } from 'lucide-vue-next';

const props = defineProps({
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

const page = usePage();
const roleTheme = computed(() => {
    const roles = page.props.auth?.roles || [];
    if (roles.includes('Repartidor')) {
        return {
            headerBg: 'bg-[#0F2942]',
            subText: 'text-[#7CC4F8]',
            iconBg: 'bg-[#2B95E0]',
            accentBg: 'bg-[#2B95E0]',
            isCustomRole: true,
        };
    }
    if (roles.includes('Operador de Planta') || roles.includes('Operador Planta') || roles.includes('Planta')) {
        return {
            headerBg: 'bg-[#0C2D48]',
            subText: 'text-[#7CC4F8]',
            iconBg: 'bg-[#0891B2]',
            accentBg: 'bg-[#0891B2]',
            isCustomRole: true,
        };
    }
    return {
        headerBg: 'bg-[#0B1F3A]',
        subText: 'text-[#93C5FD]',
        iconBg: 'bg-[#4F46E5]',
        accentBg: 'bg-[#4F46E5]',
        isCustomRole: false,
    };
});
</script>

<template>
    <Head title="Mi perfil" />

    <AuthenticatedLayout :wide="!isClient">
        <template #header v-if="!isClient">
            <header
                v-if="roleTheme.isCustomRole"
                class="relative -mt-px w-full overflow-hidden text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(11,31,58,0.45)]"
                :class="roleTheme.headerBg"
            >
                <div class="mx-auto w-full max-w-5xl px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7 flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl text-white flex items-center justify-center shrink-0 shadow-sm" :class="roleTheme.iconBg">
                        <UserCog class="w-5 h-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.06em]" :class="roleTheme.subText">
                            Cuenta y seguridad
                        </p>
                        <h1 class="text-2xl sm:text-[30px] font-bold tracking-[-0.025em] text-white leading-tight mt-0.5">
                            Mi Perfil
                        </h1>
                    </div>
                </div>
            </header>
            <AdminPageHeader
                v-else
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
                            :accent-class="roleTheme.accentBg"
                        />
                    </div>

                    <div class="bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] p-5 sm:p-6">
                        <UpdatePasswordForm :accent-class="roleTheme.accentBg" />
                    </div>

                    <div v-if="canDeleteAccount" class="lg:col-span-2 bg-white rounded-[22px] border border-[#D4E4F4] shadow-[0_8px_24px_-16px_rgba(11,31,58,0.16)] p-5 sm:p-6">
                        <DeleteUserForm class="max-w-xl" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
