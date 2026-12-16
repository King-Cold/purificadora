<script setup>
import { computed, ref } from 'vue';
import { CheckCircle2, ExternalLink, Link2, Loader2, LocateFixed, MapPin, Trash2 } from 'lucide-vue-next';
import { buildGoogleMapsUrl, parseGoogleMapsLocation } from '@/Utils/formValidators';

const props = defineProps({
    latitude: {
        type: [Number, String],
        default: null,
    },
    longitude: {
        type: [Number, String],
        default: null,
    },
    googleMapsUrl: {
        type: String,
        default: '',
    },
    title: {
        type: String,
        default: 'Ubicación exacta en Google Maps',
    },
    subtitle: {
        type: String,
        default: 'Captura tu punto GPS actual para que el repartidor llegue directo. Aun así selecciona tu zona abajo.',
    },
    compact: {
        type: Boolean,
        default: false,
    },
    variant: {
        type: String,
        default: 'default', // 'default' | 'client'
    },
    error: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:latitude', 'update:longitude', 'update:googleMapsUrl']);

const isLocating = ref(false);
const localError = ref('');
const showManualInput = ref(false);
const manualLinkDraft = ref('');

const resolvedMapsUrl = computed(() =>
    buildGoogleMapsUrl(props.latitude, props.longitude, props.googleMapsUrl)
);

const hasCoordinates = computed(() => {
    const lat = Number(props.latitude);
    const lng = Number(props.longitude);
    return (
        props.latitude !== null &&
        props.latitude !== '' &&
        props.longitude !== null &&
        props.longitude !== '' &&
        Number.isFinite(lat) &&
        Number.isFinite(lng)
    );
});

const hasLocation = computed(() => Boolean(resolvedMapsUrl.value));

const formattedCoords = computed(() => {
    if (!hasCoordinates.value) return '';
    return `${Number(props.latitude).toFixed(5)}, ${Number(props.longitude).toFixed(5)}`;
});

const captureCurrentLocation = () => {
    localError.value = '';

    if (typeof window === 'undefined' || !navigator?.geolocation) {
        localError.value = 'Tu navegador no soporta GPS automático. Puedes pegar un enlace de Google Maps manualmente.';
        showManualInput.value = true;
        return;
    }

    if (!window.isSecureContext && window.location.hostname !== 'localhost' && window.location.hostname !== '127.0.0.1') {
        localError.value = 'Para usar el GPS automático el navegador exige conexión segura (HTTPS). Mientras estés en IP local, abre Google Maps y pega tu enlace aquí.';
        showManualInput.value = true;
        return;
    }

    isLocating.value = true;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            const lat = Number(position.coords.latitude.toFixed(7));
            const lng = Number(position.coords.longitude.toFixed(7));
            const mapsUrl = `https://www.google.com/maps?q=${lat},${lng}`;

            emit('update:latitude', lat);
            emit('update:longitude', lng);
            emit('update:googleMapsUrl', mapsUrl);
            manualLinkDraft.value = '';
            showManualInput.value = false;
            isLocating.value = false;
        },
        (geoErr) => {
            isLocating.value = false;
            showManualInput.value = true;

            if (geoErr?.code === 1) {
                localError.value = 'Permiso de ubicación denegado. Activa el permiso en tu navegador o pega tu enlace de Google Maps.';
            } else if (geoErr?.code === 2) {
                localError.value = 'No se pudo detectar la señal GPS en este momento. Intenta al aire libre o pega un enlace de Google Maps.';
            } else {
                localError.value = 'Se agotó el tiempo buscando tu ubicación. Vuelve a intentar o pega un enlace de Google Maps.';
            }
        },
        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0,
        }
    );
};

const applyManualLink = () => {
    localError.value = '';
    const parsed = parseGoogleMapsLocation(manualLinkDraft.value);
    if (parsed.error) {
        localError.value = parsed.error;
        return;
    }

    emit('update:latitude', parsed.latitude);
    emit('update:longitude', parsed.longitude);
    emit('update:googleMapsUrl', parsed.google_maps_url || '');
    manualLinkDraft.value = '';
    showManualInput.value = false;
};

const clearLocation = () => {
    localError.value = '';
    manualLinkDraft.value = '';
    emit('update:latitude', null);
    emit('update:longitude', null);
    emit('update:googleMapsUrl', '');
};
</script>

<template>
    <!-- Variante estética exclusiva para el portal Cliente -->
    <div
        v-if="variant === 'client'"
        class="relative overflow-hidden rounded-[22px] border transition"
        :class="[
            compact ? 'p-4 space-y-3' : 'p-4 sm:p-5 space-y-3.5',
            hasLocation
                ? 'bg-[#F4FBF6] border-[#CDEBD6]'
                : 'bg-[#F4FAFE] border-[#CFE6FA]',
        ]"
    >
        <!-- Círculo decorativo sutil superior derecho -->
        <div
            aria-hidden="true"
            class="pointer-events-none absolute -right-7 -top-7 w-24 h-24 rounded-full"
            :class="hasLocation ? 'bg-[#DCF5E5]' : 'bg-[#DFF0FC]'"
        ></div>

        <div class="relative z-10 flex items-start justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <div
                    class="h-10 w-10 rounded-full flex items-center justify-center shrink-0"
                    :class="hasLocation ? 'bg-[#E8F8F0] text-[#15803D]' : 'bg-white text-[#087FC4] shadow-sm'"
                >
                    <CheckCircle2 v-if="hasLocation" class="w-5 h-5" aria-hidden="true" />
                    <MapPin v-else class="w-5 h-5" aria-hidden="true" />
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-bold text-[#0B2559] leading-snug">
                            {{ title }}
                        </span>
                        <span
                            v-if="hasLocation"
                            class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#E8F8F0] text-[#15803D]"
                        >
                            Lista
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-white text-[#087FC4] border border-[#CFE6FA]"
                        >
                            Recomendado
                        </span>
                    </div>
                    <p v-if="!compact || !hasLocation" class="text-xs text-[#5E7187] leading-relaxed mt-0.5">
                        {{ subtitle }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Acción principal llamativa 1-tap -->
        <div class="relative z-10 flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="captureCurrentLocation"
                :disabled="isLocating"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[46px] rounded-full text-xs sm:text-sm font-semibold transition cursor-pointer disabled:opacity-60 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#087FC4] focus-visible:ring-offset-1"
                :class="hasLocation
                    ? 'bg-white border border-[#CDEBD6] text-[#15803D] hover:bg-[#E8F8F0]'
                    : 'w-full bg-[#087FC4] hover:bg-[#076EA8] text-white shadow-[0_8px_20px_-10px_rgba(8,127,196,0.7)] active:scale-[0.99]'"
            >
                <Loader2 v-if="isLocating" class="w-4 h-4 animate-spin shrink-0" aria-hidden="true" />
                <LocateFixed v-else class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>
                    {{ isLocating ? 'Obteniendo ubicación...' : (hasLocation ? 'Actualizar ubicación' : 'Usar mi ubicación actual') }}
                </span>
            </button>

            <a
                v-if="resolvedMapsUrl"
                :href="resolvedMapsUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[44px] rounded-full text-xs font-semibold bg-white border border-[#DCEAF3] text-[#087FC4] hover:bg-[#EEF7FE] transition"
            >
                <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span>Ver mapa</span>
            </a>

            <button
                v-if="hasLocation"
                type="button"
                @click="clearLocation"
                title="Quitar ubicación"
                aria-label="Quitar ubicación"
                class="h-[44px] w-[44px] rounded-full bg-white border border-[#F3D2DA] text-[#C91F47] hover:bg-[#FFF1F3] inline-flex items-center justify-center transition cursor-pointer"
            >
                <Trash2 class="w-4 h-4" aria-hidden="true" />
            </button>
        </div>

        <p v-if="hasCoordinates" class="relative z-10 text-[11px] font-mono font-semibold text-[#15803D] tabular-nums">
            Pin GPS: {{ formattedCoords }}
        </p>
        <p v-else-if="hasLocation && resolvedMapsUrl" class="relative z-10 text-[11px] font-medium text-[#15803D] truncate">
            Enlace guardado: {{ resolvedMapsUrl }}
        </p>

        <!-- Toggle discreto para pegar link de Google Maps -->
        <div class="relative z-10">
            <button
                type="button"
                @click="showManualInput = !showManualInput"
                class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#087FC4] hover:text-[#0B3B78] transition cursor-pointer"
            >
                <Link2 class="w-3.5 h-3.5" aria-hidden="true" />
                <span>{{ showManualInput ? 'Ocultar enlace manual' : 'O pegar enlace de Google Maps' }}</span>
            </button>

            <div v-if="showManualInput" class="mt-2.5 p-3.5 rounded-2xl bg-white border border-[#DCEAF3] space-y-2.5">
                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="text-[#64748B]">Pega el enlace compartido desde Google Maps o lat, lng:</span>
                    <a
                        href="https://www.google.com/maps"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-semibold text-[#087FC4] hover:underline inline-flex items-center gap-1 shrink-0"
                    >
                        <span>Abrir Maps</span>
                        <ExternalLink class="w-3 h-3" aria-hidden="true" />
                    </a>
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <input
                        v-model="manualLinkDraft"
                        type="text"
                        placeholder="Ej. https://maps.app.goo.gl/... o 20.8143, -89.2499"
                        class="flex-1 min-h-[42px] px-3.5 text-base sm:text-xs rounded-2xl border border-[#DCEAF3] bg-[#F7FBFF] text-[#0B2559] focus:bg-white focus:border-[#087FC4] focus:ring-2 focus:ring-[#087FC4]/20"
                    />
                    <button
                        type="button"
                        @click="applyManualLink"
                        class="px-4 py-2 min-h-[42px] rounded-full bg-[#0B3B78] hover:bg-[#082E5E] text-white text-xs font-semibold transition cursor-pointer shrink-0"
                    >
                        Usar enlace
                    </button>
                </div>
            </div>
        </div>

        <p v-if="localError || error" role="alert" class="relative z-10 text-xs font-semibold text-[#C91F47]">
            {{ localError || error }}
        </p>
    </div>

    <!-- Variante estándar para paneles administrativos y operativos -->
    <div
        v-else
        class="rounded-2xl border transition"
        :class="[
            compact ? 'p-3.5 space-y-2.5' : 'p-4 space-y-3',
            hasLocation
                ? 'bg-[#EEF8EF] border-[#BCE3C1]'
                : 'bg-[#F8F8FC] border-[#EAE8F2]',
        ]"
    >
        <div class="flex items-start justify-between gap-2.5">
            <div class="min-w-0 space-y-0.5">
                <span class="text-xs font-extrabold text-[#1E1545] flex items-center gap-1.5">
                    <MapPin class="w-3.5 h-3.5 text-[#598FEF] shrink-0" aria-hidden="true" />
                    <span>{{ title }}</span>
                </span>
                <p v-if="!compact || !hasLocation" class="text-[11px] text-[#7A758E] leading-relaxed">
                    {{ subtitle }}
                </p>
            </div>

            <span
                v-if="hasLocation"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#DCF2DF] text-[#358840] shrink-0"
            >
                <CheckCircle2 class="w-3 h-3 text-[#4BAF58]" aria-hidden="true" />
                <span>Lista</span>
            </span>
        </div>

        <!-- Botón principal 1-tap + vista previa si ya hay ubicación -->
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                @click="captureCurrentLocation"
                :disabled="isLocating"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 min-h-[42px] rounded-xl text-xs font-extrabold transition cursor-pointer disabled:opacity-60"
                :class="hasLocation
                    ? 'bg-white border border-[#BCE3C1] text-[#358840] hover:bg-[#EEF8EF]'
                    : 'bg-[#598FEF] hover:bg-[#447AE0] text-white shadow-sm'"
            >
                <Loader2 v-if="isLocating" class="w-4 h-4 animate-spin shrink-0" aria-hidden="true" />
                <LocateFixed v-else class="w-4 h-4 shrink-0" aria-hidden="true" />
                <span>
                    {{ isLocating ? 'Obteniendo ubicación...' : (hasLocation ? 'Actualizar ubicación' : 'Tomar ubicación actual (Google Maps)') }}
                </span>
            </button>

            <a
                v-if="resolvedMapsUrl"
                :href="resolvedMapsUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 px-3 py-2 min-h-[42px] rounded-xl text-xs font-bold bg-white border border-[#E6E4F0] text-[#3B76DF] hover:bg-[#EEF4FE] transition"
            >
                <ExternalLink class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                <span>Ver mapa</span>
            </a>

            <button
                v-if="hasLocation"
                type="button"
                @click="clearLocation"
                title="Quitar ubicación"
                aria-label="Quitar ubicación"
                class="h-[42px] w-[42px] rounded-xl bg-white border border-[#F9C4D6] text-[#C93266] hover:bg-[#FDECF2] inline-flex items-center justify-center transition cursor-pointer"
            >
                <Trash2 class="w-4 h-4" aria-hidden="true" />
            </button>
        </div>

        <p v-if="hasCoordinates" class="text-[11px] font-mono font-semibold text-[#358840] tabular-nums">
            Pin GPS: {{ formattedCoords }}
        </p>
        <p v-else-if="hasLocation && resolvedMapsUrl" class="text-[11px] font-medium text-[#358840] truncate">
            Enlace guardado: {{ resolvedMapsUrl }}
        </p>

        <!-- Toggle fallback para pegar link de Google Maps -->
        <div>
            <button
                type="button"
                @click="showManualInput = !showManualInput"
                class="inline-flex items-center gap-1 text-[11px] font-bold text-[#3B76DF] hover:text-[#1E1545] cursor-pointer"
            >
                <Link2 class="w-3.5 h-3.5" aria-hidden="true" />
                <span>{{ showManualInput ? 'Ocultar enlace manual' : 'O pegar enlace / coordenadas de Google Maps' }}</span>
            </button>

            <div v-if="showManualInput" class="mt-2 p-3 rounded-xl bg-white border border-[#E6E4F0] space-y-2">
                <div class="flex items-center justify-between gap-2 text-[11px]">
                    <span class="text-[#7A758E]">Pega el enlace compartido desde Google Maps o lat, lng:</span>
                    <a
                        href="https://www.google.com/maps"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-bold text-[#3B76DF] hover:underline inline-flex items-center gap-1 shrink-0"
                    >
                        <span>Abrir Maps</span>
                        <ExternalLink class="w-3 h-3" aria-hidden="true" />
                    </a>
                </div>

                <div class="flex flex-col sm:flex-row gap-2">
                    <input
                        v-model="manualLinkDraft"
                        type="text"
                        placeholder="Ej. https://maps.app.goo.gl/... o 20.8143, -89.2499"
                        class="flex-1 min-h-[40px] px-3 text-base sm:text-xs rounded-xl border border-[#E6E4F0] bg-[#F8F8FC] text-[#1E1545] focus:bg-white focus:border-[#598FEF] focus:ring-2 focus:ring-[#598FEF]/20"
                    />
                    <button
                        type="button"
                        @click="applyManualLink"
                        class="px-3.5 py-2 min-h-[40px] rounded-xl bg-[#5F5DC4] hover:bg-[#4E4CB0] text-white text-xs font-bold transition cursor-pointer shrink-0"
                    >
                        Usar enlace
                    </button>
                </div>
            </div>
        </div>

        <p v-if="localError || error" role="alert" class="text-xs font-semibold text-[#C93266]">
            {{ localError || error }}
        </p>
    </div>
</template>
