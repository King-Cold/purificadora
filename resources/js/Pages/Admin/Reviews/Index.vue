<script setup>
import { onUnmounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmAction } from '@/utils/swal';
import {
    Star,
    Search,
    Globe,
    EyeOff,
    Trash2,
    MessageSquareQuote,
    MapPin,
    Clock,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    reviews: {
        type: Object,
        required: true,
    },
    stats: {
        type: Object,
        default: () => ({
            total: 0,
            featured: 0,
            average_rating: 0,
        }),
    },
    filters: {
        type: Object,
        default: () => ({
            search: '',
            rating: 'all',
            landing: 'all',
        }),
    },
});

const search = ref(props.filters.search || '');
const rating = ref(props.filters.rating || 'all');
const landing = ref(props.filters.landing || 'all');
const processingIds = ref({});

let searchTimer = null;

const applyFilters = () => {
    router.get(
        route('admin.reviews.index'),
        {
            search: search.value || undefined,
            rating: rating.value !== 'all' ? rating.value : undefined,
            landing: landing.value !== 'all' ? landing.value : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        }
    );
};

const onSearchInput = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(), 350);
};

const resetFilters = () => {
    search.value = '';
    rating.value = 'all';
    landing.value = 'all';
    applyFilters();
};

const hasActiveFilters = () => {
    return Boolean(search.value || (rating.value && rating.value !== 'all') || (landing.value && landing.value !== 'all'));
};

const toggleLanding = (review) => {
    if (processingIds.value[review.id]) return;
    processingIds.value[review.id] = true;

    router.patch(
        route('admin.reviews.toggle-landing', review.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                processingIds.value[review.id] = false;
            },
        }
    );
};

const deleteReview = async (review) => {
    const confirmed = await confirmAction({
        title: '¿Eliminar comentario?',
        text: `Se eliminará permanentemente la opinión de ${review.customer?.nickname || review.customer?.name || 'este cliente'}.`,
        confirmText: 'Sí, eliminar',
        cancelText: 'Cancelar',
        icon: 'warning',
        danger: true,
    });

    if (!confirmed) return;

    router.delete(route('admin.reviews.destroy', review.id), {
        preserveScroll: true,
    });
};

const cleanPaginationLabel = (label) => {
    return String(label)
        .replace(/&laquo;\s*Previous/i, 'Anterior')
        .replace(/Next\s*&raquo;/i, 'Siguiente')
        .replace(/&laquo;/g, '‹')
        .replace(/&raquo;/g, '›');
};

const clearSearch = () => {
    clearTimeout(searchTimer);
    search.value = '';
    applyFilters();
};

const selectRatingFilter = (value) => {
    rating.value = String(value);
    applyFilters();
};

const selectLandingFilter = (value) => {
    landing.value = value;
    applyFilters();
};

const getReviewerName = (review) => {
    return review?.customer?.nickname || review?.customer?.name || 'Cliente';
};

const getReviewerFullName = (review) => {
    const nick = review?.customer?.nickname;
    const name = review?.customer?.name;
    if (nick && name && nick !== name) return name;
    return '';
};

const getReviewerInitials = (review) => {
    const raw = getReviewerName(review).replace(/["']/g, '').trim();
    const parts = raw.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return (raw.slice(0, 2) || 'CL').toUpperCase();
};

const getAvatarToneClass = (review) => {
    if (review.show_on_landing) {
        return 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]';
    }
    if (Number(review.rating) <= 2) {
        return 'bg-[#FDECF2] text-[#C93266] border-[#F9C4D6]';
    }
    if (Number(review.rating) === 3) {
        return 'bg-[#FFEED1] text-[#B85C00] border-[#F5C77E]';
    }
    return 'bg-[#ECECFB] text-[#5F5DC4] border-[#DCD9F4]';
};

const getQuoteAccentBorder = (review) => {
    if (review.show_on_landing) return 'border-l-[#089D9B]';
    if (Number(review.rating) <= 2) return 'border-l-[#F45288]';
    if (Number(review.rating) === 3) return 'border-l-[#FA9B13]';
    return 'border-l-[#5F5DC4]';
};

const ratingFilterOptions = [
    { value: 'all', label: 'Todas' },
    { value: '5', label: '5 ★' },
    { value: '4', label: '4 ★' },
    { value: '3', label: '3 ★' },
    { value: '2', label: '2 ★' },
    { value: '1', label: '1 ★' },
];

const landingFilterOptions = [
    { value: 'all', label: 'Todos' },
    { value: 'featured', label: 'En landing' },
    { value: 'hidden', label: 'Solo internos' },
];

onUnmounted(() => {
    clearTimeout(searchTimer);
});
</script>

<template>
    <Head title="Comentarios" />

    <AuthenticatedLayout :wide="true">
        <template #header>
            <AdminPageHeader
                title="Comentarios de Clientes"
                subtitle="Revisa las calificaciones de los pedidos y selecciona cuáles se muestran en el landing page."
                icon="fa-solid fa-star"
                accent="purple"
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Comentarios' },
                ]"
            />
        </template>

        <div class="py-4 sm:py-5 bg-[#F4F3F8] min-h-[calc(100vh-8rem)]">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-4">

                <!-- 1. MÉTRICAS RÁPIDAS COMPACTAS -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="rounded-2xl bg-[#F6F6FD] border border-[#DCD9F4] shadow-[0_2px_10px_-6px_rgba(95,93,196,0.18)] p-3.5 sm:p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#5F5DC4] block">
                                Total de comentarios
                            </span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <span class="text-2xl font-extrabold text-[#1E1545] tabular-nums leading-none">
                                    {{ stats.total }}
                                </span>
                                <span class="text-xs font-medium text-[#6E6A80]">opiniones</span>
                            </div>
                        </div>
                        <div class="h-10 w-10 rounded-xl bg-[#5F5DC4] text-white shadow-sm flex items-center justify-center shrink-0">
                            <MessageSquareQuote class="w-5 h-5" aria-hidden="true" />
                        </div>
                    </div>

                    <div class="rounded-2xl bg-[#FFFDF7] border border-[#F3DFC2] shadow-[0_2px_10px_-6px_rgba(232,131,0,0.18)] p-3.5 sm:p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#B85C00] block">
                                Calificación promedio
                            </span>
                            <div class="flex items-center gap-2 mt-1">
                                <span class="text-2xl font-extrabold text-[#1E1545] tabular-nums leading-none">
                                    {{ Number(stats.average_rating || 0).toFixed(1) }}
                                </span>
                                <div class="flex items-center gap-0.5" aria-hidden="true">
                                    <Star
                                        v-for="s in 5"
                                        :key="s"
                                        class="w-3.5 h-3.5"
                                        :class="s <= Math.round(Number(stats.average_rating || 0))
                                            ? 'fill-[#FA9B13] text-[#FA9B13]'
                                            : 'text-[#EAD6B5]'"
                                    />
                                </div>
                            </div>
                        </div>
                        <div class="h-10 w-10 rounded-xl bg-[#FA9B13] text-white shadow-sm flex items-center justify-center shrink-0">
                            <Star class="w-5 h-5 fill-white text-white" aria-hidden="true" />
                        </div>
                    </div>

                    <div class="rounded-2xl bg-[#F3FBFB] border border-[#BFE8E7] shadow-[0_2px_10px_-6px_rgba(8,157,155,0.18)] p-3.5 sm:p-4 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#077B79] block">
                                En landing page
                            </span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <span class="text-2xl font-extrabold text-[#1E1545] tabular-nums leading-none">
                                    {{ stats.featured }}
                                </span>
                                <span class="text-xs font-medium text-[#4A7D7C]">
                                    {{ stats.featured === 1 ? 'visible en portada' : 'visibles en portada' }}
                                </span>
                            </div>
                        </div>
                        <div class="h-10 w-10 rounded-xl bg-[#089D9B] text-white shadow-sm flex items-center justify-center shrink-0">
                            <Globe class="w-5 h-5" aria-hidden="true" />
                        </div>
                    </div>
                </div>

                <!-- 2. BARRA DE BÚSQUEDA Y FILTROS COMPACTA -->
                <div class="bg-white rounded-2xl p-3.5 sm:p-4 shadow-[0_2px_10px_-6px_rgba(30,21,69,0.06)] border border-[#E6E4F0] space-y-2.5">
                    <div class="flex flex-col lg:flex-row lg:items-center gap-2.5">
                        <!-- Buscador -->
                        <div class="relative flex-1 min-w-0">
                            <Search class="w-4 h-4 text-[#5F5DC4] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                            <input
                                v-model="search"
                                @input="onSearchInput"
                                type="text"
                                placeholder="Buscar por cliente, folio o comentario..."
                                class="w-full h-10 pl-9 pr-8 rounded-xl border-[#E6E4F0] bg-[#F8F7FC] focus:bg-white text-sm text-[#1E1545] focus:border-[#5F5DC4] focus:ring-[#5F5DC4]/20 placeholder:text-[#8E8A9E]"
                            />
                            <button
                                v-if="search"
                                type="button"
                                @click="clearSearch"
                                aria-label="Limpiar búsqueda"
                                class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-[#8E8A9E] hover:text-[#1E1545] cursor-pointer"
                            >
                                <X class="w-4 h-4" />
                            </button>
                        </div>

                        <!-- Selector de visibilidad en portada -->
                        <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-[#F4F3F8] border border-[#E6E4F0] shrink-0 overflow-x-auto">
                            <button
                                v-for="opt in landingFilterOptions"
                                :key="opt.value"
                                type="button"
                                @click="selectLandingFilter(opt.value)"
                                class="px-3 py-1 rounded-lg text-xs font-bold transition-colors whitespace-nowrap cursor-pointer"
                                :class="String(landing) === opt.value
                                    ? (opt.value === 'featured'
                                        ? 'bg-[#089D9B] text-white shadow-sm'
                                        : 'bg-[#5F5DC4] text-white shadow-sm')
                                    : 'text-[#5E5A70] hover:text-[#1E1545]'"
                            >
                                {{ opt.label }}
                            </button>
                        </div>
                    </div>

                    <!-- Filtro rápido de estrellas + botón limpiar -->
                    <div class="flex items-center justify-between gap-2 flex-wrap pt-2 border-t border-[#F2F0F7]">
                        <div class="flex items-center gap-1.5 overflow-x-auto">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#747181] mr-0.5 shrink-0">
                                Estrellas:
                            </span>
                            <button
                                v-for="opt in ratingFilterOptions"
                                :key="opt.value"
                                type="button"
                                @click="selectRatingFilter(opt.value)"
                                class="px-2.5 py-1 rounded-lg text-xs font-bold border transition-colors shrink-0 cursor-pointer"
                                :class="String(rating) === opt.value
                                    ? (opt.value === 'all'
                                        ? 'bg-[#5F5DC4] text-white border-[#5F5DC4] shadow-sm'
                                        : 'bg-[#FFEED1] text-[#9A5508] border-[#F5B84E]')
                                    : 'bg-[#F8F7FC] text-[#5E5A70] border-[#E6E4F0] hover:bg-white'"
                            >
                                {{ opt.label }}
                            </button>
                        </div>

                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="px-2.5 py-1 rounded-lg text-xs font-bold text-[#C93266] bg-[#FDECF2] hover:bg-[#FADBE6] border border-[#F9C4D6] transition inline-flex items-center gap-1 cursor-pointer shrink-0"
                        >
                            <X class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Limpiar filtros</span>
                        </button>
                    </div>
                </div>

                <!-- 3. LISTADO COMPACTO DE COMENTARIOS -->
                <div v-if="reviews.data.length === 0" class="rounded-2xl bg-white border border-[#E6E4F0] shadow-sm p-8 text-center space-y-2">
                    <div class="w-11 h-11 rounded-2xl bg-[#ECECFB] text-[#5F5DC4] mx-auto flex items-center justify-center">
                        <MessageSquareQuote class="w-5 h-5" aria-hidden="true" />
                    </div>
                    <h2 class="text-sm sm:text-base font-extrabold text-[#1E1545]">
                        No hay comentarios registrados
                    </h2>
                    <p class="text-xs text-[#6E6A80] max-w-md mx-auto">
                        Cuando tus clientes califiquen sus pedidos con estrellas y dejen su opinión, aparecerán aquí para que decidas cuáles destacar en el landing page.
                    </p>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                    <article
                        v-for="review in reviews.data"
                        :key="review.id"
                        class="rounded-2xl bg-white border p-3.5 sm:p-4 flex flex-col justify-between gap-2.5 transition-all"
                        :class="review.show_on_landing
                            ? 'border-[#8FD9D7] ring-1 ring-[#089D9B]/15 shadow-[0_3px_14px_-6px_rgba(8,157,155,0.18)]'
                            : 'border-[#E6E4F0] hover:border-[#C9C8EC] shadow-[0_1px_6px_-4px_rgba(30,21,69,0.06)]'"
                    >
                        <div class="space-y-2.5">
                            <!-- Cabecera compacta: Avatar + Cliente a la izquierda | Estado + Estrellas a la derecha -->
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <div
                                        class="w-9 h-9 rounded-xl border flex items-center justify-center text-xs font-extrabold shrink-0"
                                        :class="getAvatarToneClass(review)"
                                    >
                                        {{ getReviewerInitials(review) }}
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <p class="text-[13px] font-extrabold text-[#1E1545] truncate leading-tight">
                                            {{ getReviewerName(review) }}
                                        </p>
                                        <p v-if="getReviewerFullName(review)" class="text-[11px] text-[#7A758E] truncate mt-0.5 leading-tight">
                                            {{ getReviewerFullName(review) }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                        :class="review.show_on_landing
                                            ? 'bg-[#DCF6F6] text-[#077B79] border-[#99E6E5]'
                                            : 'bg-[#F4F3F8] text-[#6E6A80] border-[#E6E4F0]'"
                                    >
                                        <Globe v-if="review.show_on_landing" class="w-2.5 h-2.5" aria-hidden="true" />
                                        <EyeOff v-else class="w-2.5 h-2.5" aria-hidden="true" />
                                        <span>{{ review.show_on_landing ? 'En landing' : 'Solo interno' }}</span>
                                    </span>

                                    <div class="inline-flex items-center gap-0.5">
                                        <Star
                                            v-for="s in 5"
                                            :key="s"
                                            class="w-3 h-3"
                                            :class="s <= review.rating ? 'fill-[#FA9B13] text-[#FA9B13]' : 'text-[#EAD6B5]'"
                                        />
                                        <span class="ml-1 text-[11px] font-extrabold text-[#9A5508] tabular-nums leading-none">
                                            {{ review.rating }}/5
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Cita del comentario compacta -->
                            <div
                                class="rounded-xl border border-[#EAE8F2] border-l-[3px] px-3 py-2.5"
                                :class="[
                                    getQuoteAccentBorder(review),
                                    review.show_on_landing ? 'bg-[#F4FBFB]' : 'bg-[#F8F7FC]'
                                ]"
                            >
                                <p class="text-[13px] text-[#1E1545] font-medium leading-snug break-words">
                                    “{{ review.comment }}”
                                </p>
                            </div>
                        </div>

                        <!-- Pie compacto en 1 fila: metadatos + botones proporcionados -->
                        <div class="pt-2.5 border-t border-[#F0EEF7] flex items-center justify-between gap-2 flex-wrap">
                            <div class="flex items-center gap-1.5 flex-wrap text-[11px] min-w-0">
                                <Link
                                    v-if="review.order?.id"
                                    :href="route('admin.orders.show', review.order.id)"
                                    class="inline-flex items-center px-2 py-0.5 rounded-md bg-[#EEF4FE] hover:bg-[#DCE9FD] border border-[#D5E3FC] font-bold text-[#3B76DF] tabular-nums transition-colors"
                                >
                                    {{ review.order.folio }}
                                </Link>

                                <span
                                    v-if="review.order?.zone_label"
                                    class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-md bg-[#F4F3FC] border border-[#DCD9F4] text-[#5F5DC4] font-semibold"
                                >
                                    <MapPin class="w-2.5 h-2.5 shrink-0" aria-hidden="true" />
                                    <span>{{ review.order.zone_label }}</span>
                                </span>

                                <span class="inline-flex items-center gap-1 text-[10px] text-[#7A758E] font-medium tabular-nums">
                                    <Clock class="w-2.5 h-2.5 shrink-0" aria-hidden="true" />
                                    <span>{{ review.created_at }}</span>
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 ml-auto">
                                <button
                                    type="button"
                                    @click="toggleLanding(review)"
                                    :disabled="Boolean(processingIds[review.id])"
                                    class="h-8 px-2.5 rounded-lg text-[11px] font-bold inline-flex items-center justify-center gap-1.5 transition cursor-pointer disabled:opacity-50"
                                    :class="review.show_on_landing
                                        ? 'bg-[#F4F3F8] hover:bg-[#E9E7F2] text-[#4B475C] border border-[#DCD9EC]'
                                        : 'bg-[#4BAF58] hover:bg-[#3D9B4A] text-white shadow-sm'"
                                >
                                    <EyeOff v-if="review.show_on_landing" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                    <Globe v-else class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                    <span>{{ review.show_on_landing ? 'Quitar' : 'Mostrar en landing page' }}</span>
                                </button>

                                <button
                                    type="button"
                                    @click="deleteReview(review)"
                                    class="h-8 w-8 rounded-lg bg-[#FDECF2] hover:bg-[#FAD6E3] text-[#C93266] border border-[#F9C4D6] flex items-center justify-center transition cursor-pointer shrink-0"
                                    title="Eliminar comentario"
                                    aria-label="Eliminar comentario"
                                >
                                    <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Paginación -->
                <nav
                    v-if="reviews.links && reviews.links.length > 3"
                    aria-label="Paginación de comentarios"
                    class="flex flex-wrap items-center justify-center gap-1.5 pt-2"
                >
                    <template v-for="(link, idx) in reviews.links" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            class="px-3.5 py-2 rounded-xl text-xs font-bold border transition"
                            :class="link.active
                                ? 'bg-[#5F5DC4] text-white border-[#5F5DC4] shadow-sm'
                                : 'bg-white text-[#1E1545] border-[#E6E4F0] hover:bg-[#F5F4F8]'"
                        >
                            {{ cleanPaginationLabel(link.label) }}
                        </Link>
                        <span
                            v-else
                            class="px-3.5 py-2 rounded-xl text-xs font-bold text-[#9A96AB] bg-white/60 border border-[#E6E4F0]"
                        >
                            {{ cleanPaginationLabel(link.label) }}
                        </span>
                    </template>
                </nav>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
