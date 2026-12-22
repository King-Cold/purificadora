<script setup>
import { onUnmounted, ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AdminPageHeader from '@/Components/AdminPageHeader.vue';
import PaginationBar from '@/Components/PaginationBar.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { confirmAction } from '@/utils/swal';
import { useAutoRefreshOnFocus } from '@/Composables/useAutoRefreshOnFocus';

useAutoRefreshOnFocus(['reviews', 'stats']);
import {
    Star,
    Search,
    Globe,
    EyeOff,
    Trash2,
    MessageSquareQuote,
    MapPin,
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

const getRatingTileClass = (score) => {
    const num = Number(score || 0);
    if (num >= 4) return 'bg-[#10B981] text-white';
    if (num === 3) return 'bg-[#D97706] text-white';
    return 'bg-[#C91F47] text-white';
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
    { value: 'featured', label: 'En portada' },
    { value: 'hidden', label: 'Internos' },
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
                title="Comentarios"
                icon="fa-solid fa-star"
                accent="indigo"
                :badge-text="`${stats.total} opiniones`"
                :breadcrumbs="[
                    { label: 'Administración', href: route('dashboard') },
                    { label: 'Comentarios' },
                ]"
            />
        </template>

        <div class="admin-reviews-page py-5 bg-[#EBF3FA] min-h-[calc(100vh-8rem)]">
            <div class="mx-auto max-w-7xl px-3.5 sm:px-6 lg:px-8 space-y-4">

                <!-- 1. RESUMEN SÓLIDO MARINO (SIN FONDOS PASTEL) -->
                <section class="bg-[#0B1F3A] text-white rounded-[22px] p-4 grid grid-cols-3 divide-x divide-white/15 text-center shadow-sm">
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Comentarios</span>
                        <span class="admin-display text-2xl sm:text-3xl font-bold text-white tabular-nums mt-0.5 block leading-none">
                            {{ stats.total }}
                        </span>
                    </div>
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">Promedio</span>
                        <span class="admin-display text-2xl sm:text-3xl font-bold text-[#FBBF24] tabular-nums mt-0.5 inline-flex items-center justify-center gap-1 leading-none">
                            {{ Number(stats.average_rating || 0).toFixed(1) }}
                            <Star class="w-4 h-4 sm:w-5 sm:h-5 fill-[#FBBF24] text-[#FBBF24]" aria-hidden="true" />
                        </span>
                    </div>
                    <div class="px-1.5">
                        <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-[#9BC9EC] block">En portada</span>
                        <span class="admin-display text-2xl sm:text-3xl font-bold text-[#34D399] tabular-nums mt-0.5 block leading-none">
                            {{ stats.featured }}
                        </span>
                    </div>
                </section>

                <!-- 2. BARRA DE BÚSQUEDA Y FILTROS COMPACTA -->
                <section class="bg-white rounded-[22px] p-3.5 sm:p-4 shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] border border-[#D4E4F4] space-y-3">
                    <div class="flex flex-col lg:flex-row lg:items-center gap-2.5">
                        <!-- Buscador en píldora -->
                        <div class="relative flex-1 min-w-0">
                            <Search class="w-4 h-4 text-[#64748B] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                            <input
                                v-model="search"
                                @input="onSearchInput"
                                type="text"
                                placeholder="Buscar cliente, folio o comentario..."
                                class="w-full h-10 pl-10 pr-9 rounded-full border border-[#D4E4F4] bg-[#F4F9FD] focus:bg-white text-xs sm:text-sm font-medium text-[#0B1F3A] focus:border-[#4F46E5] focus:ring-2 focus:ring-[#4F46E5]/15 placeholder:text-[#94A3B8]"
                            />
                            <button
                                v-if="search"
                                type="button"
                                @click="clearSearch"
                                aria-label="Limpiar búsqueda"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 h-6 w-6 rounded-full bg-[#EBF3FA] text-[#475569] hover:text-[#0B1F3A] flex items-center justify-center cursor-pointer"
                            >
                                <X class="w-3.5 h-3.5" />
                            </button>
                        </div>

                        <!-- Selector de visibilidad -->
                        <div class="grid grid-cols-3 sm:inline-flex items-center gap-1 p-1 rounded-full bg-[#F4F9FD] border border-[#D4E4F4] shrink-0">
                            <button
                                v-for="opt in landingFilterOptions"
                                :key="opt.value"
                                type="button"
                                @click="selectLandingFilter(opt.value)"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer"
                                :class="String(landing) === opt.value
                                    ? (opt.value === 'featured'
                                        ? 'bg-[#2B95E0] text-white shadow-sm'
                                        : 'bg-[#0B1F3A] text-white shadow-sm')
                                    : 'text-[#475569] hover:text-[#0B1F3A]'"
                            >
                                {{ opt.label }}
                            </button>
                        </div>
                    </div>

                    <!-- Chips rápidos de estrellas + limpiar -->
                    <div class="flex items-center justify-between gap-2 flex-wrap pt-2.5 border-t border-[#EBF3FA]">
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
                            <button
                                v-for="opt in ratingFilterOptions"
                                :key="opt.value"
                                type="button"
                                @click="selectRatingFilter(opt.value)"
                                class="px-3 py-1 rounded-full text-xs font-bold border transition shrink-0 cursor-pointer"
                                :class="String(rating) === opt.value
                                    ? (opt.value === 'all'
                                        ? 'bg-[#4F46E5] text-white border-[#4F46E5] shadow-sm'
                                        : 'bg-[#D97706] text-white border-[#D97706] shadow-sm')
                                    : 'bg-[#F4F9FD] text-[#475569] border-[#D4E4F4] hover:bg-white'"
                            >
                                {{ opt.label }}
                            </button>
                        </div>

                        <button
                            v-if="hasActiveFilters()"
                            @click="resetFilters"
                            type="button"
                            class="px-3 py-1 rounded-full text-xs font-bold text-white bg-[#C91F47] hover:bg-[#A61739] transition inline-flex items-center gap-1 cursor-pointer shrink-0 shadow-sm"
                        >
                            <X class="w-3.5 h-3.5" aria-hidden="true" />
                            <span>Limpiar</span>
                        </button>
                    </div>
                </section>

                <!-- 3. LISTADO DE COMENTARIOS -->
                <div v-if="reviews.data.length === 0" class="rounded-[22px] bg-white border border-[#D4E4F4] shadow-sm p-10 text-center space-y-2">
                    <div class="w-12 h-12 rounded-2xl bg-[#4F46E5] text-white mx-auto flex items-center justify-center shadow-sm">
                        <MessageSquareQuote class="w-6 h-6" aria-hidden="true" />
                    </div>
                    <h2 class="admin-display text-sm sm:text-base font-bold text-[#0B1F3A]">
                        No hay comentarios registrados
                    </h2>
                    <p class="text-xs text-[#64748B] max-w-sm mx-auto">
                        Cuando tus clientes califiquen sus pedidos, aparecerán aquí para decidir cuáles mostrar en portada.
                    </p>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                    <article
                        v-for="review in reviews.data"
                        :key="review.id"
                        class="rounded-[22px] bg-white border border-[#D4E4F4] shadow-[0_6px_20px_-12px_rgba(11,31,58,0.14)] p-4 flex flex-col justify-between gap-3 transition"
                    >
                        <div class="space-y-3">
                            <!-- Cabecera: Bloque sólido de calificación + identidad sin recortar -->
                            <div class="flex items-start gap-3">
                                <div
                                    class="w-[46px] h-[46px] rounded-2xl flex flex-col items-center justify-center shrink-0 shadow-sm"
                                    :class="getRatingTileClass(review.rating)"
                                >
                                    <span class="admin-display text-lg font-extrabold tabular-nums leading-none">
                                        {{ review.rating }}
                                    </span>
                                    <Star class="w-3 h-3 fill-white text-white mt-0.5" aria-hidden="true" />
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="admin-display text-sm sm:text-[15px] font-bold text-[#0B1F3A] leading-tight break-words">
                                            {{ getReviewerName(review) }}
                                        </p>

                                        <span
                                            v-if="review.show_on_landing"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#2B95E0] text-white shrink-0"
                                        >
                                            <Globe class="w-2.5 h-2.5" aria-hidden="true" />
                                            <span>En portada</span>
                                        </span>
                                    </div>

                                    <p v-if="getReviewerFullName(review)" class="text-xs font-medium text-[#52657A] leading-snug break-words mt-0.5">
                                        {{ getReviewerFullName(review) }}
                                    </p>

                                    <div class="flex items-center gap-2 flex-wrap mt-1 text-[11px] text-[#64748B]">
                                        <Link
                                            v-if="review.order?.id"
                                            :href="route('admin.orders.show', review.order.id)"
                                            class="font-mono font-bold text-[#4F46E5] hover:underline tabular-nums"
                                        >
                                            {{ review.order.folio }}
                                        </Link>
                                        <span v-if="review.order?.zone_label" class="inline-flex items-center gap-0.5 font-medium">
                                            <MapPin class="w-3 h-3 text-[#2B95E0] shrink-0" aria-hidden="true" />
                                            <span>{{ review.order.zone_label }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Comentario limpio sin borde izquierdo -->
                            <div class="rounded-2xl bg-[#F4F9FD] border border-[#E2EEF9] px-3.5 py-3">
                                <p class="text-[13px] text-[#0B1F3A] font-medium leading-relaxed break-words">
                                    “{{ review.comment }}”
                                </p>
                            </div>
                        </div>

                        <!-- Pie: Fecha + acciones en píldora -->
                        <div class="pt-2.5 border-t border-[#EBF3FA] flex items-center justify-between gap-2">
                            <span class="text-[11px] font-medium text-[#64748B] tabular-nums">
                                {{ review.created_at }}
                            </span>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <button
                                    type="button"
                                    @click="toggleLanding(review)"
                                    :disabled="Boolean(processingIds[review.id])"
                                    class="h-8 px-3 rounded-full text-[11px] font-bold inline-flex items-center justify-center gap-1.5 transition cursor-pointer disabled:opacity-50"
                                    :class="review.show_on_landing
                                        ? 'bg-[#F4F9FD] hover:bg-[#E2EFFB] text-[#0B1F3A] border border-[#BFD6EC]'
                                        : 'bg-[#10B981] hover:bg-[#059669] text-white shadow-sm'"
                                >
                                    <EyeOff v-if="review.show_on_landing" class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                    <Globe v-else class="w-3.5 h-3.5 shrink-0" aria-hidden="true" />
                                    <span>{{ review.show_on_landing ? 'Quitar' : 'Mostrar' }}</span>
                                </button>

                                <button
                                    type="button"
                                    @click="deleteReview(review)"
                                    class="h-8 w-8 rounded-full bg-[#F4F9FD] hover:bg-[#C91F47] text-[#C91F47] hover:text-white border border-[#D4E4F4] hover:border-[#C91F47] flex items-center justify-center transition cursor-pointer shrink-0"
                                    title="Eliminar comentario"
                                    aria-label="Eliminar comentario"
                                >
                                    <Trash2 class="w-3.5 h-3.5" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </article>
                </div>

                <!-- Paginación limpia -->
                <div v-if="(reviews.total || 0) > 0 && reviews.links && reviews.links.length > 3" class="bg-white rounded-[22px] border border-[#D4E4F4] px-4 py-2.5 shadow-sm">
                    <PaginationBar :paginator="reviews" item-label="comentarios" />
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.admin-reviews-page {
    font-family: 'Manrope', 'Figtree', ui-sans-serif, system-ui, sans-serif;
}
.admin-display {
    font-family: 'Outfit', 'Manrope', ui-sans-serif, system-ui, sans-serif;
}
</style>
