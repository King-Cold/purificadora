<script setup>
import {
    Droplets as IconDroplets,
    Package as IconPackage,
    MapPin as IconMapPin,
    CheckCircle2 as IconCheckCircle2,
    PenSquare as IconPenSquare,
    Plus as IconPlus,
    Minus as IconMinus,
    LogOut as IconLogOut,
    ShieldCheck as IconShieldCheck,
    User as IconUser,
    Wallet as IconWallet,
    ChevronRight as IconChevronRight,
    ExternalLink as IconExternalLink,
} from 'lucide-vue-next';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import UpdatePasswordForm from './UpdatePasswordForm.vue';
import {
    MAX_SELF_SERVICE_BOTTLES,
    sanitizeNickname,
    sanitizePersonName,
    sanitizePhone,
    validateBottlesCount,
    validateEmailDomain,
    validateNickname,
    validatePersonName,
    validatePhone,
} from '@/Utils/formValidators';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    mustVerifyEmail: {
        type: Boolean,
        default: false,
    },
    status: {
        type: String,
        default: null,
    },
    clientData: {
        type: Object,
        required: true,
    },
});

const user = usePage().props.auth.user;
const activeTab = ref('personal'); // 'personal' | 'security'

// Formulario de Datos Personales
const form = useForm({
    name: props.clientData.customer.name || user.name || '',
    nickname: props.clientData.customer.nickname || '',
    phone: props.clientData.customer.phone || '',
    email: props.clientData.customer.email || user.email || '',
});

const formRecentlySuccessful = ref(false);

const submit = () => {
    form.name = sanitizePersonName(form.name).trim().replace(/\s+/g, ' ');
    form.nickname = sanitizeNickname(form.nickname).trim().replace(/\s+/g, ' ');
    form.phone = sanitizePhone(form.phone);
    form.email = String(form.email || '').trim().toLowerCase();

    form.clearErrors();
    const nameErr = validatePersonName(form.name);
    const nickErr = validateNickname(form.nickname);
    const phoneErr = validatePhone(form.phone);
    const emailErr = validateEmailDomain(form.email);

    if (nameErr) form.setError('name', nameErr);
    if (nickErr) form.setError('nickname', nickErr);
    if (phoneErr) form.setError('phone', phoneErr);
    if (emailErr) form.setError('email', emailErr);

    if (nameErr || nickErr || phoneErr || emailErr) {
        return;
    }

    form.patch(route('profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            formRecentlySuccessful.value = true;
            setTimeout(() => {
                formRecentlySuccessful.value = false;
            }, 3500);
        },
    });
};

// Edición de Botellones (modalidad exclusiva: fijos o de cambio)
const isEditingBottles = ref(false);
const bottleRecentlySuccessful = ref(false);

const getInitialBottleType = (cust) => {
    if (Number(cust?.fixed_bottles_count || 0) > 0) return 'fixed';
    return 'exchange';
};

const selectedBottleType = ref(getInitialBottleType(props.clientData.customer));
const selectedBottleQty = ref(
    Number(props.clientData.customer?.fixed_bottles_count || 0) > 0
        ? Number(props.clientData.customer.fixed_bottles_count)
        : Number(props.clientData.customer?.exchange_bottles_count || 0)
);

const bottleForm = useForm({
    bottle_type: selectedBottleType.value,
    bottles_count: selectedBottleQty.value,
    fixed_bottles_count: props.clientData.customer.fixed_bottles_count ?? 0,
    exchange_bottles_count: props.clientData.customer.exchange_bottles_count ?? 0,
});

const syncBottleForm = () => {
    bottleForm.clearErrors();
    const err = validateBottlesCount(selectedBottleQty.value, MAX_SELF_SERVICE_BOTTLES);
    if (err) {
        bottleForm.setError('bottles_count', err);
        return;
    }

    const qty = Number.isInteger(Number(selectedBottleQty.value))
        ? Math.min(MAX_SELF_SERVICE_BOTTLES, Math.max(0, Number(selectedBottleQty.value)))
        : 0;
    selectedBottleQty.value = qty;
    bottleForm.bottle_type = selectedBottleType.value;
    bottleForm.bottles_count = qty;
    if (selectedBottleType.value === 'fixed') {
        bottleForm.fixed_bottles_count = qty;
        bottleForm.exchange_bottles_count = 0;
    } else {
        bottleForm.fixed_bottles_count = 0;
        bottleForm.exchange_bottles_count = qty;
    }
};

watch(
    () => props.clientData.customer,
    (newCust) => {
        if (newCust && !isEditingBottles.value) {
            selectedBottleType.value = getInitialBottleType(newCust);
            selectedBottleQty.value = Number(newCust.fixed_bottles_count || 0) > 0
                ? Number(newCust.fixed_bottles_count)
                : Number(newCust.exchange_bottles_count || 0);
            bottleForm.fixed_bottles_count = newCust.fixed_bottles_count ?? 0;
            bottleForm.exchange_bottles_count = newCust.exchange_bottles_count ?? 0;
        }
    },
    { deep: true }
);

const computedEditingTotal = computed(() => {
    return Number.isFinite(Number(selectedBottleQty.value))
        ? Math.max(0, parseInt(selectedBottleQty.value, 10))
        : 0;
});

const openEditBottles = () => {
    selectedBottleType.value = getInitialBottleType(props.clientData.customer);
    selectedBottleQty.value = Number(props.clientData.customer?.fixed_bottles_count || 0) > 0
        ? Number(props.clientData.customer.fixed_bottles_count)
        : Number(props.clientData.customer?.exchange_bottles_count || 0);
    syncBottleForm();
    bottleForm.clearErrors();
    isEditingBottles.value = true;
};

const cancelEditBottles = () => {
    bottleForm.clearErrors();
    isEditingBottles.value = false;
};

const submitBottles = () => {
    bottleForm.clearErrors();
    const err = validateBottlesCount(selectedBottleQty.value, MAX_SELF_SERVICE_BOTTLES);
    if (err) {
        bottleForm.setError('bottles_count', err);
        return;
    }
    syncBottleForm();
    bottleForm.put(route('cliente.bottles.update'), {
        preserveScroll: true,
        onSuccess: () => {
            isEditingBottles.value = false;
            bottleRecentlySuccessful.value = true;
            setTimeout(() => {
                bottleRecentlySuccessful.value = false;
            }, 3500);
        },
    });
};

const currentModalityInfo = computed(() => {
    const fixed = Number(props.clientData.customer?.fixed_bottles_count || 0);
    const exchange = Number(props.clientData.customer?.exchange_bottles_count || 0);
    const total = Number(props.clientData.customer?.total_bottles || 0);

    if (fixed > 0) {
        return {
            type: 'fixed',
            label: 'Botellones Fijos',
            description: 'Tus propios envases rotulados',
            count: fixed,
            badgeClass: 'bg-[#E5F4FD] text-[#0B3B78] border-[#CFE6FA]',
            panelClass: 'bg-[#F4FAFE] border-[#DCEAF3]',
        };
    }
    if (exchange > 0) {
        return {
            type: 'exchange',
            label: 'Botellones de Cambio',
            description: 'Intercambio rápido vacío por lleno',
            count: exchange,
            badgeClass: 'bg-[#E5F4FD] text-[#087FC4] border-[#CFE6FA]',
            panelClass: 'bg-[#F4FAFE] border-[#DCEAF3]',
        };
    }
    return {
        type: 'none',
        label: 'Sin envases configurados',
        description: 'Define cuántos botellones de 20 L usas',
        count: total,
        badgeClass: 'bg-[#FFF1F3] text-[#C91F47] border-[#F3D2DA]',
        panelClass: 'bg-[#FFF8F9] border-[#F3D2DA]',
    };
});

// Formato limpio del Domicilio usando campos reales
const addressDisplay = computed(() => {
    const addr = props.clientData.address;
    if (!addr || !addr.has_address) return null;

    const street = addr.street?.trim() || addr.street_and_number?.trim() || '';
    const ext = addr.exterior_number?.trim();
    const interior = addr.interior_number?.trim();

    let streetPart = street;
    if (ext && ext !== 'S/N' && !street.toLowerCase().includes(ext.toLowerCase())) {
        streetPart += ` #${ext}`;
    } else if (ext === 'S/N' && !street.toLowerCase().includes('s/n') && !street.toLowerCase().includes('sin número')) {
        streetPart += ' S/N';
    }
    if (interior && !street.toLowerCase().includes(interior.toLowerCase())) {
        streetPart += `, Int. ${interior}`;
    }

    const lines = [];
    if (streetPart) lines.push(streetPart);
    if (addr.between_streets?.trim()) lines.push(`Cruzamientos: ${addr.between_streets.trim()}`);

    const locationParts = [];
    if (addr.neighborhood?.trim()) {
        const neigh = addr.neighborhood.trim();
        locationParts.push(
            neigh.toLowerCase().startsWith('col.') || neigh.toLowerCase().startsWith('colonia')
                ? neigh
                : `Col. ${neigh}`
        );
    }

    const city = addr.city?.trim() || addr.municipality?.trim() || 'Hocabá';
    locationParts.push(city);

    const state = addr.state?.trim() || 'Yucatán';
    if (!city.toLowerCase().includes(state.toLowerCase())) {
        locationParts.push(state);
    }

    if (addr.postal_code?.trim()) {
        locationParts.push(`C.P. ${addr.postal_code.trim()}`);
    }

    if (locationParts.length > 0) {
        lines.push(locationParts.join(', '));
    }

    return {
        lines,
        reference: addr.reference?.trim() || null,
        zoneLabel: addr.zone_label || 'Sin zona asignada',
    };
});

const initials = computed(() => {
    const raw = form.name || user.name || 'C';
    const parts = raw.trim().split(/\s+/).filter(Boolean);
    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
    return raw.slice(0, 2).toUpperCase();
});

const debtSummary = computed(() => ({
    pendingBottles: Number(props.clientData.debt?.pending_bottles || 0),
    pendingAmount: Number(props.clientData.debt?.pending_amount || 0),
}));

const formatCurrency = (val) => {
    return Number(val || 0).toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};
</script>

<template>
    <div class="client-profile-page bg-[#F5FAFF] min-h-full pb-8 lg:pb-10">
        <!-- ========================================== -->
        <!-- 1. ENCABEZADO SÓLIDO DE CUENTA             -->
        <!-- ========================================== -->
        <header class="relative -mt-px w-full overflow-hidden bg-[#07377B] text-white rounded-b-[28px] sm:rounded-b-[32px] shadow-[0_14px_32px_-16px_rgba(6,46,104,0.38)]">
            <div class="relative z-10 mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 pt-4 pb-6 sm:pt-6 sm:pb-7">
                <div class="profile-anim-up flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div class="client-display h-12 w-12 sm:h-14 sm:w-14 rounded-full bg-white/15 border border-white/25 text-white text-base sm:text-lg font-bold flex items-center justify-center shrink-0">
                            {{ initials }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium tracking-[0.04em] uppercase text-[#9BC7EC]">
                                Mi cuenta
                            </p>
                            <h1 class="client-display text-[20px] sm:text-[26px] font-bold tracking-[-0.02em] leading-snug break-words text-white">
                                {{ form.name || user.name }}
                            </h1>
                            <p class="text-xs sm:text-[13px] text-[#CFE6FA] break-all">
                                {{ form.email || user.email }}
                            </p>
                        </div>
                    </div>

                    <!-- Pestañas en píldora -->
                    <div
                        class="grid grid-cols-2 w-full sm:w-auto sm:inline-flex p-1 rounded-full bg-white/15 border border-white/20 shrink-0"
                        role="tablist"
                        aria-label="Secciones de tu cuenta"
                    >
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === 'personal'"
                            @click="activeTab = 'personal'"
                            class="client-display inline-flex items-center justify-center gap-1.5 px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold transition cursor-pointer"
                            :class="activeTab === 'personal'
                                ? 'bg-white text-[#0B3B78] shadow-sm'
                                : 'text-[#DCEFFB] hover:text-white'"
                        >
                            <IconUser class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Mi cuenta</span>
                        </button>

                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === 'security'"
                            @click="activeTab = 'security'"
                            class="client-display inline-flex items-center justify-center gap-1.5 px-4 py-2 min-h-[40px] rounded-full text-xs font-semibold transition cursor-pointer"
                            :class="activeTab === 'security'
                                ? 'bg-white text-[#0B3B78] shadow-sm'
                                : 'text-[#DCEFFB] hover:text-white'"
                        >
                            <IconShieldCheck class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Seguridad</span>
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 pt-5 sm:pt-6 space-y-5">
            <!-- ========================================== -->
            <!-- ACCESOS RÁPIDOS DE TU CUENTA               -->
            <!-- ========================================== -->
            <section v-show="activeTab === 'personal'" aria-label="Accesos rápidos de cuenta" class="profile-anim-up profile-delay-1 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <Link
                    :href="route('cliente.debt.index', { from: 'account' })"
                    class="relative overflow-hidden group rounded-[22px] bg-white border border-[#DCEAF3] hover:border-[#087FC4]/50 shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 sm:p-5 flex items-center justify-between gap-3 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                >
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute -right-7 -top-7 w-24 h-24 rounded-full"
                        :class="debtSummary.pendingBottles > 0 ? 'bg-[#FFF1F3]' : 'bg-[#EEF7FE]'"
                    ></div>

                    <div class="relative z-10 flex items-center gap-3.5 min-w-0">
                        <div
                            class="h-11 w-11 rounded-full flex items-center justify-center shrink-0"
                            :class="debtSummary.pendingBottles > 0 ? 'bg-[#FFF1F3] text-[#C91F47]' : 'bg-[#EEF7FE] text-[#087FC4]'"
                        >
                            <IconWallet class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <p class="client-display text-[15px] font-bold text-[#0B2559] group-hover:text-[#087FC4] transition">
                                Mi estado de cuenta
                            </p>
                            <p
                                v-if="debtSummary.pendingBottles > 0"
                                class="text-xs font-semibold text-[#C91F47] tabular-nums truncate mt-0.5"
                            >
                                ${{ formatCurrency(debtSummary.pendingAmount) }} · {{ debtSummary.pendingBottles }} {{ debtSummary.pendingBottles === 1 ? 'fiado' : 'fiados' }}
                            </p>
                            <p v-else class="text-xs font-medium text-[#15803D] truncate mt-0.5">
                                Al corriente · Consulta tus abonos
                            </p>
                        </div>
                    </div>
                    <span class="relative z-10 h-8 w-8 rounded-full bg-[#F4FAFE] text-[#087FC4] flex items-center justify-center shrink-0">
                        <IconChevronRight class="w-4 h-4 group-hover:translate-x-0.5 transition" aria-hidden="true" />
                    </span>
                </Link>

                <Link
                    :href="route('cliente.addresses.index')"
                    class="relative overflow-hidden group rounded-[22px] bg-white border border-[#DCEAF3] hover:border-[#087FC4]/50 shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-4 sm:p-5 flex items-center justify-between gap-3 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                >
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute -right-7 -top-7 w-24 h-24 rounded-full bg-[#ECFDF5]"
                    ></div>

                    <div class="relative z-10 flex items-center gap-3.5 min-w-0">
                        <div class="h-11 w-11 rounded-full bg-[#ECFDF5] text-[#15803D] flex items-center justify-center shrink-0">
                            <IconMapPin class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0">
                            <p class="client-display text-[15px] font-bold text-[#0B2559] group-hover:text-[#087FC4] transition">
                                Mi domicilio
                            </p>
                            <p
                                v-if="clientData.address.has_address && addressDisplay"
                                class="text-xs text-[#64748B] truncate mt-0.5"
                            >
                                {{ addressDisplay.lines[0] || addressDisplay.zoneLabel }}
                            </p>
                            <p v-else class="text-xs font-semibold text-[#C91F47] truncate mt-0.5">
                                Registrar domicilio de entrega
                            </p>
                        </div>
                    </div>
                    <span class="relative z-10 h-8 w-8 rounded-full bg-[#F4FAFE] text-[#087FC4] flex items-center justify-center shrink-0">
                        <IconChevronRight class="w-4 h-4 group-hover:translate-x-0.5 transition" aria-hidden="true" />
                    </span>
                </Link>
            </section>

            <!-- ========================================== -->
            <!-- PESTAÑA 1: MI CUENTA                       -->
            <!-- ========================================== -->
            <div v-show="activeTab === 'personal'" class="profile-anim-up profile-delay-2 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Columna Izquierda: Datos personales (7 cols) -->
                <div class="lg:col-span-7 bg-white rounded-[22px] border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-5 sm:p-6 space-y-5">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center shrink-0">
                            <IconUser class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div>
                            <h2 class="client-display text-base sm:text-lg font-bold text-[#0B2559]">
                                Información personal
                            </h2>
                            <p class="text-xs text-[#64748B] mt-0.5">
                                Actualiza tus datos de contacto para la entrega de pedidos
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="submit" class="space-y-4">
                        <div>
                            <InputLabel for="name" value="Nombre completo *" />
                            <TextInput
                                id="name"
                                type="text"
                                class="mt-1 block w-full min-h-[44px] rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white focus:border-[#087FC4] focus:ring-[#087FC4]"
                                v-model="form.name"
                                @input="form.name = sanitizePersonName(form.name)"
                                required
                                maxlength="120"
                                autocomplete="name"
                                placeholder="Nombre y apellidos"
                            />
                            <InputError class="mt-1" :message="form.errors.name" />
                        </div>

                        <div
                            v-if="!clientData.customer.nickname || !String(clientData.customer.nickname).trim()"
                            class="p-3.5 rounded-2xl bg-[#F4FAFE] border border-[#CFE6FA] text-xs text-[#0B3B78] font-semibold"
                        >
                            Agrega tu apodo para entregas para poder realizar pedidos.
                        </div>

                        <div>
                            <InputLabel for="nickname" value="Apodo para entregas *" />
                            <TextInput
                                id="nickname"
                                type="text"
                                class="mt-1 block w-full min-h-[44px] rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white focus:border-[#087FC4] focus:ring-[#087FC4]"
                                v-model="form.nickname"
                                @input="form.nickname = sanitizeNickname(form.nickname)"
                                required
                                placeholder="Ej. Don Pepe"
                                maxlength="100"
                            />
                            <span class="text-xs text-[#64748B] mt-1 block">
                                Obligatorio para identificarte fácilmente al entregar tus botellones.
                            </span>
                            <InputError class="mt-1" :message="form.errors.nickname" />
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <InputLabel for="phone" value="Número de celular (10 dígitos) *" />
                                <span
                                    class="text-[11px] font-semibold tabular-nums"
                                    :class="(form.phone || '').length === 10 && !validatePhone(form.phone) ? 'text-[#15803D]' : 'text-[#64748B]'"
                                >
                                    {{ (form.phone || '').length }}/10
                                </span>
                            </div>
                            <TextInput
                                id="phone"
                                type="tel"
                                inputmode="numeric"
                                pattern="[0-9]{10}"
                                class="mt-1 block w-full min-h-[44px] rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white focus:border-[#087FC4] focus:ring-[#087FC4] tabular-nums"
                                v-model="form.phone"
                                @input="form.phone = sanitizePhone(form.phone)"
                                required
                                autocomplete="tel-national"
                                placeholder="Ej. 9991234567"
                                maxlength="10"
                            />
                            <InputError class="mt-1" :message="form.errors.phone" />
                        </div>

                        <div>
                            <InputLabel for="email" value="Correo electrónico *" />
                            <TextInput
                                id="email"
                                type="email"
                                class="mt-1 block w-full min-h-[44px] rounded-2xl border-[#DCEAF3] bg-[#F7FBFF] focus:bg-white focus:border-[#087FC4] focus:ring-[#087FC4]"
                                v-model="form.email"
                                required
                                autocomplete="username"
                            />
                            <InputError class="mt-1" :message="form.errors.email" />

                            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="mt-3 p-3.5 rounded-2xl bg-[#F4FAFE] border border-[#CFE6FA] text-xs text-[#0B3B78]">
                                Tu dirección de correo aún no ha sido verificada.
                                <Link
                                    :href="route('verification.send')"
                                    method="post"
                                    as="button"
                                    class="underline font-bold hover:text-[#087FC4] ml-1 cursor-pointer"
                                >
                                    Reenviar correo de verificación
                                </Link>
                                <div v-show="status === 'verification-link-sent'" class="mt-1 font-bold text-[#15803D]">
                                    Se ha enviado un nuevo enlace de verificación a tu correo.
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-[#EDF4FA]">
                            <div>
                                <span v-if="formRecentlySuccessful" class="text-xs font-bold text-[#15803D] flex items-center gap-1.5">
                                    <IconCheckCircle2 class="w-4 h-4 text-[#16A34A]" aria-hidden="true" />
                                    <span>Cambios guardados</span>
                                </span>
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="client-display w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-2.5 min-h-[46px] text-sm font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] rounded-full transition shadow-sm disabled:opacity-50 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4] focus-visible:ring-offset-2"
                            >
                                <span>{{ form.processing ? 'Guardando...' : 'Guardar cambios' }}</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Columna Derecha: Botellones y Domicilio (5 cols) -->
                <div class="lg:col-span-5 space-y-5">
                    <!-- Resumen 1: Mis Botellones -->
                    <div class="bg-white rounded-[22px] border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-10 w-10 rounded-full bg-[#EEF7FE] text-[#087FC4] flex items-center justify-center shrink-0">
                                    <IconDroplets class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <div class="min-w-0">
                                    <h3 class="client-display text-[15px] font-bold text-[#0B2559]">
                                        Mis botellones
                                    </h3>
                                    <p class="text-xs text-[#64748B]">
                                        Envases de 20 litros
                                    </p>
                                </div>
                            </div>

                            <button
                                v-if="!isEditingBottles"
                                type="button"
                                @click="openEditBottles"
                                class="client-display inline-flex items-center gap-1.5 px-3.5 py-2 min-h-[38px] text-xs font-semibold text-[#0B3B78] bg-[#EEF7FE] hover:bg-[#E0F2FE] rounded-full transition cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                            >
                                <IconPenSquare class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                <span>Modificar</span>
                            </button>
                        </div>

                        <div v-if="bottleRecentlySuccessful" class="p-3.5 rounded-2xl bg-[#E8F8F0] border border-[#BCE3C1] text-[#15803D] text-xs flex items-center gap-2">
                            <IconCheckCircle2 class="w-4 h-4 text-[#16A34A] shrink-0" aria-hidden="true" />
                            <span class="font-semibold">Botellones actualizados correctamente.</span>
                        </div>

                        <!-- MODO EDICIÓN BOTELLONES -->
                        <form v-if="isEditingBottles" @submit.prevent="submitBottles" class="space-y-4 pt-1">
                            <div class="grid grid-cols-2 gap-2.5">
                                <button
                                    type="button"
                                    @click="selectedBottleType = 'exchange'; syncBottleForm()"
                                    class="p-3.5 min-h-[60px] rounded-2xl border text-left transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                                    :class="selectedBottleType === 'exchange'
                                        ? 'bg-[#EEF7FE] border-[#087FC4] text-[#0B2559] ring-1 ring-[#087FC4]/30'
                                        : 'bg-white border-[#DCEAF3] text-[#64748B] hover:bg-[#F7FBFF]'"
                                >
                                    <span class="client-display flex items-center gap-1.5 text-xs font-bold">
                                        <IconDroplets class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                        <span>De cambio</span>
                                    </span>
                                    <span class="block text-[11px] text-[#64748B] mt-0.5">Intercambias vacío por lleno</span>
                                </button>
                                <button
                                    type="button"
                                    @click="selectedBottleType = 'fixed'; syncBottleForm()"
                                    class="p-3.5 min-h-[60px] rounded-2xl border text-left transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B3B78]"
                                    :class="selectedBottleType === 'fixed'
                                        ? 'bg-[#EEF7FE] border-[#0B3B78] text-[#0B2559] ring-1 ring-[#0B3B78]/30'
                                        : 'bg-white border-[#DCEAF3] text-[#64748B] hover:bg-[#F7FBFF]'"
                                >
                                    <span class="client-display flex items-center gap-1.5 text-xs font-bold">
                                        <IconPackage class="w-3.5 h-3.5 text-[#0B3B78]" aria-hidden="true" />
                                        <span>Fijos</span>
                                    </span>
                                    <span class="block text-[11px] text-[#64748B] mt-0.5">Rotulados con tu nombre</span>
                                </button>
                            </div>
                            <InputError :message="bottleForm.errors.bottle_type" />

                            <div class="p-3.5 rounded-2xl bg-[#F7FBFF] border border-[#E6F1F8] flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <span class="text-xs font-bold text-[#0B2559] block">
                                        Cantidad ({{ selectedBottleType === 'fixed' ? 'Fijos' : 'De cambio' }})
                                    </span>
                                    <span class="text-[11px] text-[#64748B]">Máx. {{ MAX_SELF_SERVICE_BOTTLES }} por pedido</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        @click="selectedBottleQty = Math.max(0, (parseInt(selectedBottleQty) || 0) - 1); syncBottleForm()"
                                        :disabled="selectedBottleQty <= 0"
                                        class="h-10 w-10 rounded-full bg-white border border-[#DCEAF3] text-[#0B3B78] hover:bg-[#EEF7FE] disabled:opacity-40 flex items-center justify-center transition cursor-pointer"
                                        aria-label="Restar botellón"
                                    >
                                        <IconMinus class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                    <input
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        :max="MAX_SELF_SERVICE_BOTTLES"
                                        step="1"
                                        v-model.number="selectedBottleQty"
                                        @input="syncBottleForm"
                                        aria-label="Cantidad de botellones"
                                        class="client-display w-14 h-10 text-center font-bold text-base rounded-xl border border-[#DCEAF3] bg-white text-[#0B2559] focus:border-[#087FC4] focus:ring-[#087FC4] tabular-nums"
                                    />
                                    <button
                                        type="button"
                                        @click="selectedBottleQty = Math.min(MAX_SELF_SERVICE_BOTTLES, (parseInt(selectedBottleQty) || 0) + 1); syncBottleForm()"
                                        :disabled="selectedBottleQty >= MAX_SELF_SERVICE_BOTTLES"
                                        class="h-10 w-10 rounded-full bg-white border border-[#DCEAF3] text-[#0B3B78] hover:bg-[#EEF7FE] disabled:opacity-40 flex items-center justify-center transition cursor-pointer"
                                        aria-label="Sumar botellón"
                                    >
                                        <IconPlus class="w-4 h-4" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                            <InputError :message="bottleForm.errors.bottles_count || bottleForm.errors.fixed_bottles_count || bottleForm.errors.exchange_bottles_count" />

                            <div class="p-3.5 rounded-2xl bg-[#EEF7FE] border border-[#CFE6FA] text-[#0B2559] flex items-center justify-between text-xs font-semibold">
                                <span>Modalidad activa: {{ selectedBottleType === 'fixed' ? 'Fijos' : 'De cambio' }}</span>
                                <span class="client-display text-base font-bold text-[#087FC4] tabular-nums">{{ computedEditingTotal }} u.</span>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-[#EDF4FA]">
                                <button
                                    type="button"
                                    @click="cancelEditBottles"
                                    class="client-display px-4 py-2.5 min-h-[42px] text-xs font-semibold text-[#5E7187] bg-[#F4FAFE] hover:bg-[#E5F4FD] rounded-full transition cursor-pointer"
                                >
                                    Cancelar
                                </button>
                                <button
                                    type="submit"
                                    :disabled="bottleForm.processing"
                                    class="client-display inline-flex items-center gap-1.5 px-5 py-2.5 min-h-[42px] text-xs font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] rounded-full transition shadow-sm disabled:opacity-50 cursor-pointer"
                                >
                                    <span>{{ bottleForm.processing ? 'Guardando...' : 'Guardar botellones' }}</span>
                                </button>
                            </div>
                        </form>

                        <!-- MODO VISTA LIMPIO: MODALIDAD ACTIVA + TOTAL -->
                        <div v-else class="rounded-2xl border p-4 flex items-center justify-between gap-3" :class="currentModalityInfo.panelClass">
                            <div class="min-w-0 space-y-1">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold border" :class="currentModalityInfo.badgeClass">
                                    {{ currentModalityInfo.label }}
                                </span>
                                <p class="text-xs text-[#64748B]">
                                    {{ currentModalityInfo.description }}
                                </p>
                            </div>

                            <div class="text-right shrink-0 pl-2">
                                <span class="client-display text-[32px] font-bold text-[#0B2559] tabular-nums leading-none block">
                                    {{ currentModalityInfo.count }}
                                </span>
                                <span class="text-[11px] font-medium text-[#64748B]">
                                    {{ currentModalityInfo.count === 1 ? 'botellón' : 'botellones' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Resumen 2: Domicilio de entrega -->
                    <div class="bg-white rounded-[22px] border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-5 sm:p-6 space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-10 w-10 rounded-full bg-[#ECFDF5] text-[#15803D] flex items-center justify-center shrink-0">
                                    <IconMapPin class="w-5 h-5" aria-hidden="true" />
                                </div>
                                <h3 class="client-display text-[15px] font-bold text-[#0B2559]">
                                    Domicilio de entrega
                                </h3>
                            </div>

                            <span
                                v-if="clientData.address.has_address && addressDisplay"
                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#ECFDF5] text-[#15803D] shrink-0"
                            >
                                {{ addressDisplay.zoneLabel }}
                            </span>
                        </div>

                        <div v-if="clientData.address.has_address && addressDisplay" class="space-y-3">
                            <div class="rounded-2xl bg-[#F7FBFF] border border-[#E6F1F8] p-4 text-xs sm:text-sm text-[#64748B] space-y-1">
                                <p
                                    v-for="(line, idx) in addressDisplay.lines"
                                    :key="idx"
                                    :class="idx === 0 ? 'client-display font-bold text-[#0B2559] break-words' : 'break-words text-[#64748B]'"
                                >
                                    {{ line }}
                                </p>
                            </div>

                            <div v-if="addressDisplay.reference" class="pt-1">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-[#94A3B8] block mb-0.5">
                                    Referencias
                                </span>
                                <p class="text-xs text-[#475569] leading-relaxed break-words">
                                    {{ addressDisplay.reference }}
                                </p>
                            </div>

                            <div class="pt-1 flex flex-wrap items-center gap-2">
                                <Link
                                    :href="route('cliente.addresses.edit')"
                                    class="client-display w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-full text-xs font-semibold text-[#0B3B78] bg-[#EEF7FE] hover:bg-[#E0F2FE] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4]"
                                >
                                    <IconPenSquare class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                    <span>Editar domicilio</span>
                                </Link>

                                <a
                                    v-if="clientData.address.maps_url"
                                    :href="clientData.address.maps_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="client-display w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-full text-xs font-semibold text-[#087FC4] bg-white hover:bg-[#F4FAFE] border border-[#DCEAF3] transition"
                                >
                                    <IconExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                    <span>Ver en Google Maps</span>
                                </a>
                            </div>
                        </div>

                        <div v-else class="text-center py-4 space-y-3">
                            <p class="text-xs text-[#64748B]">
                                Aún no has registrado tu domicilio de entrega.
                            </p>
                            <div>
                                <Link
                                    :href="route('cliente.addresses.create')"
                                    class="client-display inline-flex items-center justify-center gap-1.5 px-5 py-2.5 min-h-[44px] text-xs font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] rounded-full transition shadow-sm cursor-pointer"
                                >
                                    <IconPlus class="w-4 h-4" aria-hidden="true" />
                                    <span>Registrar domicilio</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- PESTAÑA 2: SEGURIDAD                       -->
            <!-- ========================================== -->
            <div v-show="activeTab === 'security'" class="profile-anim-up space-y-5 max-w-2xl">
                <div class="bg-white rounded-[22px] border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-5 sm:p-6">
                    <UpdatePasswordForm variant="client" />
                </div>

                <div class="bg-white rounded-[22px] border border-[#DCEAF3] shadow-[0_8px_24px_-16px_rgba(11,59,120,0.14)] p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 rounded-full bg-[#FFF1F3] text-[#C91F47] flex items-center justify-center shrink-0">
                            <IconLogOut class="w-4 h-4" aria-hidden="true" />
                        </div>
                        <div>
                            <h3 class="client-display text-[15px] font-bold text-[#0B2559]">Cerrar sesión</h3>
                            <p class="text-xs text-[#64748B] mt-0.5">
                                Finaliza tu sesión actual en este dispositivo de manera segura.
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="route('logout')"
                        method="post"
                        as="button"
                        class="client-display w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] text-xs font-semibold text-[#C91F47] bg-[#FFF1F3] hover:bg-[#FFE4E8] border border-[#F3D2DA] rounded-full transition cursor-pointer shrink-0"
                    >
                        <IconLogOut class="w-4 h-4" aria-hidden="true" />
                        <span>Cerrar sesión</span>
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.client-profile-page {
    font-family: 'Manrope', 'Inter', system-ui, -apple-system, sans-serif;
}

.client-display {
    font-family: 'Outfit', 'Manrope', system-ui, -apple-system, sans-serif;
}

@keyframes profileFadeUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.profile-anim-up {
    animation: profileFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.profile-delay-1 {
    animation-delay: 0.06s;
}

.profile-delay-2 {
    animation-delay: 0.12s;
}

@media (prefers-reduced-motion: reduce) {
    .profile-anim-up {
        animation: none !important;
    }
}
</style>
