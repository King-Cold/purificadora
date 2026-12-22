<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { CheckCircle2, Save, User } from 'lucide-vue-next';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    accentClass: {
        type: String,
        default: 'bg-[#4F46E5]',
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section>
        <header class="flex items-center gap-3 pb-4 border-b border-[#E2EEF9]">
            <div class="w-9 h-9 rounded-xl text-white flex items-center justify-center shrink-0 shadow-sm" :class="accentClass">
                <User class="w-4 h-4" />
            </div>
            <div>
                <h2 class="text-sm sm:text-base font-extrabold text-[#0B1F3A]">
                    Información de la cuenta
                </h2>
                <p class="text-xs text-[#5A7490] mt-0.5">
                    Actualiza tu nombre y correo de inicio de sesión.
                </p>
            </div>
        </header>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="mt-5 space-y-4"
        >
            <div>
                <InputLabel for="name" value="Nombre" class="font-bold text-[#0B1F3A] text-xs" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 min-h-[42px]"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-1.5" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="Correo electrónico" class="font-bold text-[#0B1F3A] text-xs" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-1.5 block w-full text-sm rounded-xl border-[#BFD6EC] bg-[#F4F9FD] focus:bg-white text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-[#4F46E5]/20 min-h-[42px]"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />

                <InputError class="mt-1.5" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="rounded-xl bg-[#F4F9FD] border border-[#D4E4F4] p-3.5 text-xs text-[#3A5470] space-y-1.5">
                <p>
                    Tu correo electrónico aún no está verificado.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="font-bold text-[#4F46E5] underline hover:text-[#4338CA] cursor-pointer"
                    >
                        Reenviar enlace de verificación
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="font-bold text-[#059669]"
                >
                    Se envió un nuevo enlace de verificación a tu correo.
                </div>
            </div>

            <div class="pt-2 flex items-center gap-3">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full bg-[#10B981] hover:bg-[#059669] text-white text-xs sm:text-sm font-bold shadow-sm transition disabled:opacity-50 cursor-pointer"
                >
                    <Save class="w-4 h-4" />
                    <span>{{ form.processing ? 'Guardando...' : 'Guardar cambios' }}</span>
                </button>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <span
                        v-if="form.recentlySuccessful"
                        class="inline-flex items-center gap-1 text-xs font-bold text-[#059669]"
                    >
                        <CheckCircle2 class="w-4 h-4" />
                        Guardado
                    </span>
                </Transition>
            </div>
        </form>
    </section>
</template>
