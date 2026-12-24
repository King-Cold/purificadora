<script setup>
import LegalPolicyModal from '@/Components/LegalPolicyModal.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Award,
    Camera,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Download,
    Droplet,
    Droplets,
    Gift,
    HelpCircle,
    Home,
    Map,
    MapPin,
    Menu,
    Minus,
    Navigation,
    Phone,
    Plus,
    RefreshCw,
    Settings,
    Share,
    ShieldCheck,
    ShoppingBag,
    Smartphone,
    Sparkles,
    Star,
    Store,
    Truck,
    X,
    Zap,
} from 'lucide-vue-next';
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';

const showLegalModal = ref(false);
const legalModalTab = ref('terms');
const openLegalModal = (tab = 'terms') => {
    legalModalTab.value = tab;
    showLegalModal.value = true;
};

const props = defineProps({
    canLogin: {
        type: Boolean,
        default: true,
    },
    canRegister: {
        type: Boolean,
        default: true,
    },
    schedule: {
        type: Object,
        default: () => ({
            opening_time: '08:00',
            break_start_time: '13:00',
            break_end_time: '15:00',
            closing_time: '19:00',
            order_cutoff_time: '18:00',
            days_applied: 'Lunes a Domingo',
        }),
    },
    scheduleStatus: {
        type: Object,
        default: () => ({
            can_receive: true,
            reason: 'allowed',
            message: 'Recepción de pedidos disponible.',
        }),
    },
    presentations: {
        type: Array,
        default: () => [],
    },
    reviews: {
        type: Array,
        default: () => [],
    },
    reviewsMeta: {
        type: Object,
        default: () => ({
            average: 0,
            count: 0,
        }),
    },
    deliveryZones: {
        type: Array,
        default: () => [
            { key: 'north', name: 'Norte' },
            { key: 'south', name: 'Sur' },
            { key: 'east', name: 'Este' },
            { key: 'west', name: 'Oeste' },
        ],
    },
    weeklyPromo: {
        type: Object,
        default: () => ({
            enabled: true,
            required_bottles: 9,
            free_bottles: 1,
        }),
    },
});

const format12h = (timeStr) => {
    if (!timeStr) return '';
    const [hStr, mStr] = timeStr.split(':');
    let h = parseInt(hStr, 10);
    const m = mStr || '00';
    if (isNaN(h)) return timeStr;
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12;
    if (h === 0) h = 12;
    return `${h}:${m} ${ampm}`;
};

const formattedScheduleDisplay = computed(() => {
    const s = props.schedule || {};
    const open = format12h(s.opening_time || '08:00');
    const close = format12h(s.closing_time || '19:00');
    let days = s.days_applied || 'Lunes a Domingo';
    days = days.replace(/\s*\(todos los días\)/i, '').trim();

    return {
        opening: open,
        closing: close,
        hours: `De ${open} a ${close}`,
        days,
        fullText: `${days} de ${open} a ${close}`,
    };
});

const isStoreOpen = computed(() => {
    if (props.scheduleStatus?.is_store_open !== undefined) {
        return Boolean(props.scheduleStatus.is_store_open);
    }
    const reason = props.scheduleStatus?.reason;
    if (reason === 'orders_closed_for_today') {
        return true;
    }
    return Boolean(props.scheduleStatus?.can_receive);
});

const storeOpenBadge = computed(() => {
    if (isStoreOpen.value) {
        return {
            label: 'Abierto ahora',
            shortLabel: 'Abierto',
            dotClass: 'bg-[#1EA95B]',
            pillClass: 'bg-[#E6F8EE] text-[#116437] border-[#BDE8D0]',
            textClass: 'text-[#116437]',
        };
    }

    if (props.scheduleStatus?.reason === 'on_break') {
        return {
            label: 'Cerrado · En descanso',
            shortLabel: 'Cerrado',
            dotClass: 'bg-[#64748B]',
            pillClass: 'bg-[#F1F5F9] text-[#475569] border-[#CBD5E1]',
            textClass: 'text-[#475569]',
        };
    }

    return {
        label: 'Cerrado ahora',
        shortLabel: 'Cerrado',
        dotClass: 'bg-[#64748B]',
        pillClass: 'bg-[#F1F5F9] text-[#475569] border-[#CBD5E1]',
        textClass: 'text-[#475569]',
    };
});

const mobileMenuOpen = ref(false);
const activeSection = ref('inicio');

const navItems = [
    { id: 'inicio', label: 'Inicio' },
    { id: 'catalogo', label: 'Precios' },
    { id: 'como-funciona', label: 'Cómo funciona' },
    { id: 'comentarios', label: 'Opiniones' },
    { id: 'sucursal', label: 'Sucursal' },
    { id: 'preguntas', label: 'Preguntas' },
    { id: 'contacto', label: 'Contacto' },
];

let isManualScrolling = false;
let scrollTimeout = null;
let scrollTicking = false;

const scrollToSection = (e, id) => {
    if (e) e.preventDefault();
    mobileMenuOpen.value = false;

    if (id === 'inicio') {
        activeSection.value = 'inicio';
        isManualScrolling = true;
        if (scrollTimeout) clearTimeout(scrollTimeout);

        window.scrollTo({
            top: 0,
            behavior: 'smooth',
        });

        scrollTimeout = setTimeout(() => {
            isManualScrolling = false;
        }, 800);
        return;
    }

    const targetId = id === 'precios' ? 'catalogo' : id;
    const el = document.getElementById(targetId) || document.getElementById(id);
    if (!el) return;

    activeSection.value = id;
    isManualScrolling = true;
    if (scrollTimeout) clearTimeout(scrollTimeout);

    nextTick(() => {
        const headerOffset = 88;
        const scrollY = window.pageYOffset || window.scrollY || document.documentElement.scrollTop || 0;
        const rect = el.getBoundingClientRect();
        const targetPosition = Math.max(0, Math.round(rect.top + scrollY - headerOffset));

        window.scrollTo({
            top: targetPosition,
            behavior: 'smooth',
        });

        scrollTimeout = setTimeout(() => {
            isManualScrolling = false;
        }, 800);
    });
};

const handleScroll = () => {
    if (isManualScrolling) return;

    if (!scrollTicking) {
        window.requestAnimationFrame(() => {
            const scrollY = window.pageYOffset || window.scrollY || document.documentElement.scrollTop || document.body.scrollTop || 0;

            if (window.innerHeight + scrollY >= document.documentElement.scrollHeight - 80) {
                activeSection.value = 'contacto';
                scrollTicking = false;
                return;
            }

            const checkPosition = scrollY + 110;
            const sectionIds = ['inicio', 'catalogo', 'como-funciona', 'comentarios', 'sucursal', 'preguntas', 'contacto'];

            // En escritorio #comentarios y #sucursal comparten fila horizontal; repartir su rango vertical
            const comEl = document.getElementById('comentarios');
            const sucEl = document.getElementById('sucursal');
            const pregEl = document.getElementById('preguntas');
            if (comEl && sucEl && pregEl) {
                const comTop = comEl.getBoundingClientRect().top + scrollY;
                const sucTop = sucEl.getBoundingClientRect().top + scrollY;
                const pregTop = pregEl.getBoundingClientRect().top + scrollY;
                if (Math.abs(sucTop - comTop) < 40 && checkPosition >= comTop && checkPosition < pregTop) {
                    const midBand = comTop + (pregTop - comTop) * 0.55;
                    activeSection.value = checkPosition < midBand ? 'comentarios' : 'sucursal';
                    scrollTicking = false;
                    return;
                }
            }

            for (let i = sectionIds.length - 1; i >= 0; i--) {
                const el = document.getElementById(sectionIds[i]);
                if (el) {
                    const elTop = el.getBoundingClientRect().top + scrollY;
                    if (checkPosition >= elTop) {
                        activeSection.value = sectionIds[i];
                        scrollTicking = false;
                        return;
                    }
                }
            }
            activeSection.value = 'inicio';
            scrollTicking = false;
        });
        scrollTicking = true;
    }
};

let revealObserver = null;

const setupScrollReveal = () => {
    const nodes = Array.from(document.querySelectorAll('.landing-puritronic .landing-reveal'));
    if (!nodes.length) return;

    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reducedMotion || typeof window.IntersectionObserver === 'undefined') {
        nodes.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const viewportBottom = window.innerHeight || document.documentElement.clientHeight || 800;
    nodes.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < viewportBottom * 0.92) {
            el.classList.add('is-visible');
        } else {
            el.classList.add('reveal-ready');
        }
    });

    revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    entry.target.classList.remove('reveal-ready');
                    revealObserver?.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -36px 0px' },
    );

    nodes.forEach((el) => {
        if (el.classList.contains('reveal-ready')) {
            revealObserver.observe(el);
        }
    });
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll, { passive: true });
    handleScroll();
    nextTick(() => setupScrollReveal());
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    if (scrollTimeout) clearTimeout(scrollTimeout);
    if (revealObserver) {
        revealObserver.disconnect();
        revealObserver = null;
    }
});

const openFaq = ref(null);
const toggleFaq = (index) => {
    openFaq.value = openFaq.value === index ? null : index;
};

const showBranchMap = ref(false);

const expandedComments = ref({});
const toggleComment = (index) => {
    expandedComments.value[index] = !expandedComments.value[index];
};

const faqs = computed(() => [
    {
        q: '¿Cómo hago mi primer pedido?',
        a: 'Crea tu cuenta, indica tu dirección en Hocabá y los garrafones que necesitas. Te confirmaremos al instante en pantalla y por WhatsApp.',
    },
    {
        q: '¿Cuál es el horario de entrega?',
        a: `Entregamos de ${formattedScheduleDisplay.value.days} de ${formattedScheduleDisplay.value.opening} a ${formattedScheduleDisplay.value.closing}. La recepción de pedidos cierra a las ${props.schedule?.order_cutoff_time ? format12h(props.schedule.order_cutoff_time) : '6:00 PM'}.`,
    },
    {
        q: '¿Aceptan garrafones de otras marcas?',
        a: 'Sí, aceptamos garrafones estándar de 20 litros limpios y en buen estado estructural para la modalidad de cambio.',
    },
    {
        q: '¿Cómo puedo pagar?',
        a: 'Puedes pagar en efectivo al momento de recibir tus garrafones o mediante transferencia bancaria.',
    },
]);

const comments = computed(() => Array.isArray(props.reviews) ? props.reviews : []);

const commentsTrackRef = ref(null);
const activeCommentIdx = ref(0);

const getCarouselStepWidth = () => {
    const el = commentsTrackRef.value;
    if (!el) return 320;
    const firstCard = el.firstElementChild;
    if (!firstCard) return 320;
    const gap = parseFloat(window.getComputedStyle(el).columnGap || window.getComputedStyle(el).gap || '16') || 16;
    return firstCard.getBoundingClientRect().width + gap;
};

const scrollCommentsBy = (direction) => {
    const el = commentsTrackRef.value;
    if (!el) return;
    const step = getCarouselStepWidth();
    const maxScroll = el.scrollWidth - el.clientWidth;
    if (direction > 0 && el.scrollLeft >= maxScroll - 8) {
        el.scrollTo({ left: 0, behavior: 'smooth' });
        return;
    }
    if (direction < 0 && el.scrollLeft <= 8) {
        el.scrollTo({ left: maxScroll, behavior: 'smooth' });
        return;
    }
    el.scrollBy({ left: direction * step, behavior: 'smooth' });
};

const scrollToComment = (idx) => {
    const el = commentsTrackRef.value;
    if (!el) return;
    const step = getCarouselStepWidth();
    el.scrollTo({ left: Math.min(el.scrollWidth - el.clientWidth, idx * step), behavior: 'smooth' });
};

const onCommentsScroll = () => {
    const el = commentsTrackRef.value;
    if (!el) return;
    const step = getCarouselStepWidth();
    if (step <= 0) return;
    const maxIdx = Math.max(0, comments.value.length - 1);
    activeCommentIdx.value = Math.min(maxIdx, Math.max(0, Math.round(el.scrollLeft / step)));
};

const formatPrice = (val, fallback = null) => {
    if (val === null || val === undefined || val === '') return fallback;
    const num = Number(val);
    if (isNaN(num) || num <= 0) return null;
    return (num % 1 === 0) ? String(num) : num.toFixed(2);
};

const bottleProducts = computed(() => {
    const db20L = props.presentations?.find((p) => p.capacity === 20 || p.name?.includes('20')) || props.presentations?.[0];

    const is20Available = db20L ? Boolean(db20L.is_available_for_delivery) : true;
    const p20Home = db20L ? formatPrice(db20L.refill_price) : '15';
    const p20Store = db20L ? formatPrice(db20L.store_price) : '10';
    const p20New = db20L ? formatPrice(db20L.new_bottle_price) : '95';

    return [
        {
            id: 'garrafon-20l',
            name: db20L?.name ? (db20L.name.includes('20') ? db20L.name : `${db20L.name} 20L`) : 'Botellón de 20 Litros',
            isAvailableForDelivery: is20Available,
            availabilityLabel: is20Available ? 'A domicilio y en planta' : 'Solo en planta',
            image: db20L?.image_url || '/images/garrafon-20l.webp',
            imageAlt: 'Botellón Puritronic de 20 Litros',
            homePrice: p20Home,
            storePrice: p20Store,
            newBottlePrice: p20New,
        },
    ];
});

const steps = [
    {
        num: '1',
        title: 'Haz tu pedido',
        desc: 'Desde nuestra aplicación web selecciona tus garrafones.',
        icon: Smartphone,
    },
    {
        num: '2',
        title: 'Confirmación al instante',
        desc: 'Recibe la confirmación y sigue tu entrega en vivo.',
        icon: Truck,
    },
    {
        num: '3',
        title: 'Recibe en tu puerta',
        desc: 'Disfruta de tu agua purificada sin complicaciones.',
        icon: Home,
    },
];

const heroHighlights = [
    { label: 'Entrega a domicilio', icon: Home },
    { label: 'Pedido en segundos', icon: Zap },
    { label: 'Estado en vivo', icon: ShieldCheck },
];

const heroQualityItems = [
    { title: 'Pureza 100%', subtitle: 'Ósmosis inversa', icon: Droplet },
    { title: 'Sellado total', subtitle: 'Lavado a presión', icon: Award },
    { title: 'Envío hoy', subtitle: 'Rápido a tu casa', icon: Home },
];

// Cotizador interactivo en 1 toque (#catalogo) + Promo semanal + Zonas activas
const calcQty = ref(2);
const decrementCalcQty = () => {
    if (calcQty.value > 1) calcQty.value -= 1;
};
const incrementCalcQty = () => {
    if (calcQty.value < 20) calcQty.value += 1;
};

const primaryHomePrice = computed(() => {
    const first = bottleProducts.value[0];
    const parsed = Number(first?.homePrice ?? 15);
    return Number.isFinite(parsed) && parsed > 0 ? parsed : 15;
});

const calcTotal = computed(() => {
    const total = calcQty.value * primaryHomePrice.value;
    return Number.isInteger(total) ? total : total.toFixed(2);
});

const calcWhatsappUrl = computed(() => {
    const unit = calcQty.value === 1 ? 'garrafón' : 'garrafones';
    const msg = `Hola, quisiera pedir ${calcQty.value} ${unit} de 20L a domicilio ($${calcTotal.value} MXN).`;
    return `https://wa.me/529991404397?text=${encodeURIComponent(msg)}`;
});

const goToOrderInApp = () => {
    try {
        sessionStorage.setItem('puritronic_pending_qty', String(calcQty.value));
    } catch {}

    const user = page.props.auth?.user;
    if (user?.role === 'Cliente') {
        router.visit(route('cliente.orders.create', { qty: calcQty.value }));
        return;
    }
    if (user) {
        router.visit(route('dashboard'));
        return;
    }
    router.visit(route('auth.portal'));
};

const promoEnabled = computed(() => props.weeklyPromo?.enabled !== false);
const promoRequired = computed(() => Number(props.weeklyPromo?.required_bottles) || 9);

const activeCoverageZones = computed(() => {
    const list = Array.isArray(props.deliveryZones) ? props.deliveryZones : [];
    return list
        .filter((z) => z && z.name)
        .map((z) => {
            const name = String(z.name).trim();
            return {
                key: z.key || name,
                label: /^zona\b/i.test(name) ? name : `Zona ${name}`,
            };
        });
});

// =========================================================================
// PWA: Redirección directa a Login/Panel si ya se abrió desde la app instalada
// + Banner elegante de instalación en el Landing Page (Android / iOS)
// =========================================================================
const page = usePage();
const deferredInstallPrompt = ref(null);
const showInstallBanner = ref(false);
const isIosSafari = ref(false);
const showIosInstallGuide = ref(false);

const handleBeforeInstallPrompt = (e) => {
    e.preventDefault();
    deferredInstallPrompt.value = e;
    if (!sessionStorage.getItem('puritronic_pwa_banner_dismissed')) {
        showInstallBanner.value = true;
    }
};

const handleAppInstalled = () => {
    deferredInstallPrompt.value = null;
    showInstallBanner.value = false;
    showIosInstallGuide.value = false;
};

const triggerPwaInstall = async () => {
    if (deferredInstallPrompt.value) {
        deferredInstallPrompt.value.prompt();
        const choice = await deferredInstallPrompt.value.userChoice;
        if (choice?.outcome === 'accepted') {
            showInstallBanner.value = false;
        }
        deferredInstallPrompt.value = null;
        return;
    }
    if (isIosSafari.value) {
        showIosInstallGuide.value = true;
    }
};

const dismissInstallBanner = () => {
    showInstallBanner.value = false;
    try {
        sessionStorage.setItem('puritronic_pwa_banner_dismissed', '1');
    } catch {}
};

onMounted(() => {
    const isStandalone =
        window.matchMedia?.('(display-mode: standalone)')?.matches ||
        window.navigator.standalone === true;

    if (isStandalone) {
        router.visit(page.props.auth?.user ? route('dashboard') : route('login'), { replace: true });
        return;
    }

    window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
    window.addEventListener('appinstalled', handleAppInstalled);

    const ua = window.navigator.userAgent || '';
    const isIos = /iphone|ipad|ipod/i.test(ua);
    const isSafari = /safari/i.test(ua) && !/crios|fxios|edgios/i.test(ua);
    if (isIos && isSafari) {
        isIosSafari.value = true;
        if (!sessionStorage.getItem('puritronic_pwa_banner_dismissed')) {
            showInstallBanner.value = true;
        }
    }
});

onUnmounted(() => {
    window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
    window.removeEventListener('appinstalled', handleAppInstalled);
});
</script>

<template>
    <Head title="Puritronic · Agua purificada en Hocabá" />

    <div class="landing-puritronic min-h-screen bg-white text-[#0B2559] antialiased selection:bg-[#087FC4] selection:text-white">
        <!-- ========================================================================= -->
        <!-- 1. NAVBAR PILL FLOTANTE FIJA AL SCROLL                                    -->
        <!-- ========================================================================= -->
        <header class="fixed top-0 left-0 right-0 z-50 pt-3 sm:pt-4 px-3 sm:px-6 pointer-events-none">
            <div class="pointer-events-auto max-w-6xl mx-auto bg-white/95 rounded-full border border-[#DCEDF9] shadow-[0_6px_26px_rgba(11,59,120,0.09)] px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-3">
                <!-- Logo -->
                <a
                    href="#inicio"
                    @click="scrollToSection($event, 'inicio')"
                    class="inline-flex items-center shrink-0 focus:outline-none"
                >
                    <img
                        src="/images/logo.webp"
                        alt="Puritronic Agua Purificada"
                        class="h-7 sm:h-8 w-auto object-contain"
                    />
                </a>

                <!-- Navegación Desktop -->
                <nav aria-label="Navegación principal" class="hidden lg:flex items-center gap-5 xl:gap-6">
                    <a
                        v-for="item in navItems"
                        :key="item.id"
                        :href="`#${item.id}`"
                        @click="scrollToSection($event, item.id)"
                        class="text-[13px] whitespace-nowrap py-1.5 relative transition-colors duration-150"
                        :class="activeSection === item.id
                            ? 'font-semibold text-[#0B3B78] after:absolute after:bottom-0 after:left-1/2 after:-translate-x-1/2 after:w-5 after:h-[2.5px] after:bg-[#0B3B78] after:rounded-full'
                            : 'font-medium text-[#526071] hover:text-[#0B3B78]'"
                    >
                        {{ item.label }}
                    </a>
                </nav>

                <!-- Acciones Desktop -->
                <div class="hidden lg:flex items-center gap-3 shrink-0">
                    <template v-if="$page.props.auth?.user">
                        <Link
                            :href="route('dashboard')"
                            class="inline-flex items-center gap-1.5 px-5 py-2.5 text-xs font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] rounded-full shadow-[0_3px_10px_rgba(11,59,120,0.2)] transition duration-150 min-h-[38px]"
                        >
                            <span>Ir a mi panel</span>
                            <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            v-if="canLogin"
                            :href="route('login')"
                            class="inline-flex items-center px-3 py-2 text-xs font-semibold text-[#0B2559] hover:text-[#087FC4] rounded-full transition duration-150 min-h-[38px]"
                        >
                            Iniciar sesión
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="inline-flex items-center px-5 py-2.5 text-xs font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] rounded-full shadow-[0_3px_10px_rgba(11,59,120,0.2)] transition duration-150 min-h-[38px]"
                        >
                            Crear cuenta
                        </Link>
                    </template>
                </div>

                <!-- Botón Menú Móvil -->
                <button
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    type="button"
                    class="lg:hidden w-9 h-9 rounded-full flex items-center justify-center text-[#0B3B78] bg-[#E5F4FD] border border-[#C6E5FA] hover:bg-[#DDF2FC] transition cursor-pointer shrink-0"
                    aria-label="Menú principal de navegación"
                    :aria-expanded="mobileMenuOpen"
                >
                    <X v-if="mobileMenuOpen" class="w-4 h-4" aria-hidden="true" />
                    <Menu v-else class="w-4 h-4" aria-hidden="true" />
                </button>
            </div>

            <!-- Backdrop móvil -->
            <div
                v-show="mobileMenuOpen"
                @click="mobileMenuOpen = false"
                class="lg:hidden fixed inset-0 bg-[#0B2559]/20 -z-10 pointer-events-auto"
                aria-hidden="true"
            ></div>

            <!-- Menú desplegable móvil -->
            <div
                v-show="mobileMenuOpen"
                class="lg:hidden pointer-events-auto mt-2 max-w-6xl mx-auto bg-white rounded-3xl border border-[#DCEDF9] shadow-lg py-3.5 px-4 space-y-1 max-h-[calc(100vh-5.5rem)] overflow-y-auto"
            >
                <a
                    v-for="item in navItems"
                    :key="item.id"
                    :href="`#${item.id}`"
                    @click="scrollToSection($event, item.id)"
                    class="block px-4 py-2.5 text-sm rounded-2xl transition-colors"
                    :class="activeSection === item.id
                        ? 'font-semibold text-[#0B3B78] bg-[#E5F4FD]'
                        : 'font-medium text-[#526071] hover:text-[#0B2559] hover:bg-[#F3FAFE]'"
                >
                    {{ item.label }}
                </a>

                <div class="pt-3 mt-2 border-t border-[#E2EFF8] grid grid-cols-2 gap-2.5">
                    <template v-if="$page.props.auth?.user">
                        <Link
                            :href="route('dashboard')"
                            class="col-span-2 text-center py-2.5 text-sm font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] rounded-full transition"
                        >
                            Ir a mi panel
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            v-if="canLogin"
                            :href="route('login')"
                            class="text-center py-2.5 text-sm font-semibold text-[#0B3B78] bg-[#E5F4FD] border border-[#C6E5FA] rounded-full transition"
                        >
                            Iniciar sesión
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="route('register')"
                            class="text-center py-2.5 text-sm font-semibold text-white bg-[#0B3B78] hover:bg-[#082E5E] rounded-full transition"
                        >
                            Crear cuenta
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- ========================================================================= -->
        <!-- 2. HERO CON ONDAS AZULES SUAVES + FOTO DE REPARTIDOR + BARRA FLOTANTE      -->
        <!-- ========================================================================= -->
        <section
            id="inicio"
            class="scroll-mt-16 relative bg-[#F7FBFF] pt-[92px] sm:pt-[116px] pb-10 sm:pb-12 lg:pb-14 overflow-hidden lg:border-b lg:border-[#D6EAFB]"
        >
            <!-- Fondo curvo proporcional en móvil/tablet (sin deformación vertical) -->
            <svg
                viewBox="0 0 430 200"
                preserveAspectRatio="xMidYMin slice"
                class="lg:hidden absolute top-0 inset-x-0 w-full h-[200px] pointer-events-none select-none"
                aria-hidden="true"
            >
                <path
                    d="M0,0 L430,0 L430,108 C335,148 235,88 135,128 C75,152 30,142 0,122 Z"
                    fill="#DCF0FD"
                    fill-opacity="0.82"
                />
            </svg>
            <svg
                viewBox="0 0 430 140"
                preserveAspectRatio="xMidYMax slice"
                class="lg:hidden absolute bottom-0 inset-x-0 w-full h-[140px] pointer-events-none select-none"
                aria-hidden="true"
            >
                <path
                    d="M0,48 C115,16 245,92 430,36 L430,140 L0,140 Z"
                    fill="#D6EEFD"
                    fill-opacity="0.92"
                />
            </svg>

            <!-- Curvas suaves azul cielo en escritorio (proporción preservada) -->
            <svg
                viewBox="0 0 1440 760"
                preserveAspectRatio="xMidYMid slice"
                class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none select-none"
                aria-hidden="true"
            >
                <!-- Forma suave superior izquierda -->
                <path
                    d="M0,0 L420,0 C310,90 190,140 165,280 C140,420 55,470 0,530 Z"
                    fill="#DCF0FD"
                    fill-opacity="0.78"
                />
                <!-- Curva inferior izquierda suave -->
                <path
                    d="M0,560 C150,515 265,620 470,695 C630,750 820,690 1040,680 L1440,655 L1440,760 L0,760 Z"
                    fill="#D6EEFD"
                    fill-opacity="0.9"
                />
                <!-- Curva superior derecha detrás de la composición del repartidor -->
                <path
                    d="M840,0 L1440,0 L1440,560 C1300,590 1120,560 1000,450 C880,340 850,140 840,0 Z"
                    fill="#DDF2FC"
                    fill-opacity="0.72"
                />
            </svg>

            <div class="max-w-[1380px] mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-4 xl:gap-6 items-center">
                    <!-- Columna izquierda: Estado, Título, CTAs y Beneficios -->
                    <div class="lg:col-span-5 space-y-5 sm:space-y-6 text-center lg:text-left">
                        <!-- Badge estado y horario -->
                        <div class="hero-anim-1 inline-flex flex-wrap items-center justify-center gap-2.5 px-3.5 py-1.5 rounded-full bg-[#DDF2FC] border border-[#C0E4FA] text-xs">
                            <span class="inline-flex items-center gap-1.5 font-semibold" :class="storeOpenBadge.textClass">
                                <span class="w-2 h-2 rounded-full" :class="storeOpenBadge.dotClass"></span>
                                <span>{{ storeOpenBadge.label }}</span>
                            </span>
                            <span class="text-[#9AC5E4]" aria-hidden="true">|</span>
                            <span class="inline-flex items-center gap-1.5 font-semibold text-[#0B2559] tabular-nums">
                                <Clock class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                <span>{{ formattedScheduleDisplay.opening }} – {{ formattedScheduleDisplay.closing }}</span>
                            </span>
                        </div>

                        <!-- Titular principal con chispa azul de agua -->
                        <div class="hero-anim-2 relative inline-block max-w-xl">
                            <h1 class="text-3xl sm:text-5xl lg:text-[44px] xl:text-[50px] font-bold text-[#0B2559] tracking-tight leading-[1.12]">
                                Tu garrafón lleno y fresco,
                                <span class="text-[#0E84D4] block sm:inline"> directo hasta tu puerta.</span>
                            </h1>

                            <!-- Imagen reutilizable de gotitas azules -->
                            <img
                                src="/images/landing-water-drops.webp"
                                alt=""
                                class="hidden sm:block absolute -top-3 -right-8 w-7 h-auto pointer-events-none select-none"
                                aria-hidden="true"
                            />
                        </div>

                        <p class="hero-anim-2 text-sm sm:text-base text-[#4B5E73] max-w-lg mx-auto lg:mx-0 leading-relaxed">
                            Haz tu pedido desde el celular en segundos, sigue la entrega en tiempo real y olvídate de salir a cargar garrafones.
                        </p>

                        <!-- Botones Pill -->
                        <div class="hero-anim-3 pt-1 flex flex-col sm:flex-row items-stretch sm:items-center justify-center lg:justify-start gap-3">
                            <Link
                                :href="$page.props.auth?.user ? route('dashboard') : route('auth.portal')"
                                class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full font-semibold text-white text-sm bg-[#0B3B78] hover:bg-[#082E5E] shadow-[0_8px_20px_rgba(11,59,120,0.22)] transition duration-150 min-h-[48px]"
                            >
                                <ShoppingBag class="w-4 h-4 shrink-0" aria-hidden="true" />
                                <span>{{ $page.props.auth?.user ? 'Ir a mi panel' : 'Pedir agua ahora' }}</span>
                                <ArrowRight class="w-4 h-4 shrink-0" aria-hidden="true" />
                            </Link>

                            <a
                                href="https://wa.me/529991404397?text=Hola,%20quisiera%20pedir%20un%20garrafón%20de%20agua%20a%20domicilio"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-2 px-5 py-3.5 rounded-full font-semibold text-[#115E35] bg-[#E8F9F0] hover:bg-[#D6F4E5] border border-[#52CF88] transition duration-150 text-sm min-h-[48px]"
                            >
                                <span class="w-5 h-5 rounded-full bg-[#25D366] text-white inline-flex items-center justify-center shrink-0">
                                    <svg class="w-3 h-3 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.391c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.422 1.344-1.969 1.422-.531.078-1.203.109-1.938-.125-.453-.141-1.031-.328-1.766-.656-3.094-1.344-5.109-4.469-5.266-4.672-.156-.203-1.266-1.688-1.266-3.219 0-1.531.797-2.281 1.078-2.594.281-.313.609-.391.813-.391.203 0 .406 0 .578.016.188.016.438-.078.688.531.25.609.859 2.094.938 2.25.078.156.125.344.031.547-.094.203-.156.344-.313.531-.156.188-.328.406-.469.547-.156.156-.328.328-.141.641.188.313.844 1.391 1.813 2.25 1.25 1.109 2.297 1.453 2.609 1.609.313.156.5.125.688-.078.188-.203.797-.938 1.016-1.25.219-.313.438-.266.734-.156.297.109 1.891.891 2.219 1.047.328.156.547.234.625.359.078.125.078.734-.172 1.438z"/>
                                    </svg>
                                </span>
                                <span>Pedir por WhatsApp</span>
                            </a>
                        </div>

                        <!-- Tira compacta de beneficios con línea vertical divisoria -->
                        <div class="hero-anim-3 pt-4 grid grid-cols-3 divide-x divide-[#CFE3F2] max-w-lg mx-auto lg:mx-0">
                            <div
                                v-for="(item, idx) in heroHighlights"
                                :key="item.label"
                                class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-1.5 sm:gap-2 text-center sm:text-left"
                                :class="idx === 0 ? 'pr-2 sm:pr-4' : idx === 1 ? 'px-2 sm:px-4' : 'pl-2 sm:pl-4'"
                            >
                                <component :is="item.icon" class="w-4 h-4 text-[#0E84D4] shrink-0" aria-hidden="true" />
                                <span class="text-[11px] sm:text-xs font-medium text-[#0B2559] leading-tight">
                                    {{ item.label }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Columna derecha: Foto del repartidor ampliada con bordes orgánicos + barra flotante -->
                    <div class="lg:col-span-7 relative">
                        <div class="relative w-full max-w-2xl lg:max-w-none mx-auto">
                            <img
                                src="/images/landing-hero-driver.webp"
                                alt="Repartidor Puritronic entregando garrafón de agua purificada en puerta"
                                fetchpriority="high"
                                decoding="async"
                                class="hero-anim-photo w-full max-w-full lg:w-[104%] lg:-ml-[2%] lg:max-w-none h-auto object-contain select-none relative z-10"
                            />

                            <!-- Tarjeta flotante de calidad superpuesta sobre la onda azul -->
                            <div class="hero-anim-4 relative z-20 -mt-10 sm:-mt-16 mx-2 sm:mx-8 lg:mx-10 bg-white border border-[#DFEEF8] rounded-2xl shadow-[0_12px_30px_rgba(11,59,120,0.12)] px-2.5 sm:px-5 py-3 sm:py-4 grid grid-cols-3 divide-x divide-[#E3EFF8]">
                                <div
                                    v-for="q in heroQualityItems"
                                    :key="q.title"
                                    class="flex flex-col sm:flex-row items-center justify-center gap-1.5 sm:gap-2.5 px-1.5 sm:px-2 text-center sm:text-left"
                                >
                                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#E5F4FD] text-[#0E84D4] flex items-center justify-center shrink-0">
                                        <component :is="q.icon" class="w-3.5 h-3.5 sm:w-4 sm:h-4" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-[11px] sm:text-xs font-bold text-[#0B2559] leading-tight">
                                            {{ q.title }}
                                        </span>
                                        <span class="block text-[10px] sm:text-[11px] text-[#5E7187] mt-0.5 leading-tight">
                                            {{ q.subtitle }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Difuminado suave inferior solo en celular para unir Hero con Precios sin corte -->
            <div class="lg:hidden pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-b from-transparent to-[#F7FBFF] z-[1]" aria-hidden="true"></div>
        </section>

        <!-- ========================================================================= -->
        <!-- 3. PRECIOS (GARRAFÓN DE 20 LITROS)                                        -->
        <!-- ========================================================================= -->
        <section id="catalogo" class="scroll-mt-24 relative py-10 sm:py-12 lg:py-20 bg-[#F7FBFF] lg:bg-[#FAFDFF] overflow-hidden lg:border-b lg:border-[#DCECF9]">
            <span id="precios" class="sr-only"></span>

            <!-- Curvas limpias azul cielo y azul marino en escritorio -->
            <svg
                viewBox="0 0 1440 620"
                preserveAspectRatio="xMidYMid slice"
                class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none select-none"
                aria-hidden="true"
            >
                <path
                    d="M0,0 L310,0 C235,95 165,165 115,310 C80,410 35,485 0,535 Z"
                    fill="#E4F4FE"
                    fill-opacity="0.85"
                />
                <path
                    d="M1170,0 L1440,0 L1440,420 C1340,340 1275,205 1235,95 C1215,45 1195,18 1170,0 Z"
                    fill="#E9F6FE"
                    fill-opacity="0.85"
                />
                <path
                    d="M1010,620 C1120,565 1235,455 1345,390 C1385,365 1415,355 1440,350 L1440,620 Z"
                    fill="#DDF2FC"
                />
                <path
                    d="M1085,620 C1190,565 1290,480 1380,435 C1405,422 1425,416 1440,412 L1440,620 Z"
                    fill="#0E84D4"
                    fill-opacity="0.88"
                />
                <path
                    d="M1165,620 C1255,580 1335,530 1440,498 L1440,620 Z"
                    fill="#0B3B78"
                />
            </svg>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="landing-reveal text-center max-w-xl mx-auto mb-7 sm:mb-8 lg:mb-12">
                    <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-semibold bg-white text-[#087FC4] border border-[#CFE6FA] shadow-[0_2px_10px_rgba(11,59,120,0.05)] mb-3.5">
                        <Droplets class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                        <span>Nuestros precios</span>
                    </span>
                    <h2 class="text-2xl sm:text-4xl font-bold text-[#0B2559] tracking-tight">
                        Precios claros y <span class="text-[#087FC4]">sin sorpresas</span>
                    </h2>
                    <p class="mt-2.5 text-sm sm:text-base text-[#526071]">
                        Elige recargar en sucursal o recibir tus garrafones directo en tu hogar.
                    </p>
                    <div class="w-9 h-[3px] rounded-full bg-[#087FC4] mx-auto mt-3.5" aria-hidden="true"></div>
                </div>

                <div class="landing-reveal landing-reveal-delay-1 max-w-[900px] mx-auto relative">
                    <!-- Gotitas azules reutilizables en los bordes de la tarjeta -->
                    <img
                        src="/images/landing-water-drops.webp"
                        alt=""
                        class="hidden md:block absolute top-12 -left-11 w-8 h-auto -scale-x-100 pointer-events-none select-none"
                        aria-hidden="true"
                    />
                    <img
                        src="/images/landing-water-drops.webp"
                        alt=""
                        class="hidden md:block absolute top-8 -right-11 w-8 h-auto pointer-events-none select-none"
                        aria-hidden="true"
                    />

                    <div
                        v-for="product in bottleProducts"
                        :key="product.id"
                        class="bg-white rounded-[28px] border border-[#DCEAF3] shadow-[0_14px_40px_rgba(11,59,120,0.08)] p-4 sm:p-6 grid grid-cols-1 md:grid-cols-12 gap-5 sm:gap-6 items-stretch"
                    >
                        <!-- Presentación visual del garrafón -->
                        <div class="md:col-span-5 bg-[#EFF7FE] border border-[#D4EBFB] rounded-[20px] p-5 sm:p-6 flex flex-col items-center justify-between text-center relative overflow-hidden">
                            <span
                                class="relative z-10 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold border bg-white/95 shadow-[0_2px_8px_rgba(11,59,120,0.05)]"
                                :class="product.isAvailableForDelivery ? 'text-[#089D9B] border-[#BFE8E7]' : 'text-[#475569] border-[#CBD5E1]'"
                            >
                                <span
                                    class="w-1.5 h-1.5 rounded-full"
                                    :class="product.isAvailableForDelivery ? 'bg-[#089D9B]' : 'bg-[#64748B]'"
                                ></span>
                                {{ product.availabilityLabel }}
                            </span>

                            <div class="relative my-4 sm:my-5 flex items-center justify-center w-full h-44 sm:h-48">
                                <!-- Halo y salpicadura limpia detrás del garrafón -->
                                <svg
                                    viewBox="0 0 220 170"
                                    class="absolute inset-0 m-auto w-52 h-44 pointer-events-none select-none"
                                    aria-hidden="true"
                                >
                                    <circle cx="110" cy="84" r="68" fill="#FFFFFF" fill-opacity="0.72" />
                                    <path
                                        d="M28,116 C56,144 164,144 192,116 C174,132 142,142 110,142 C78,142 46,132 28,116 Z"
                                        fill="#56B6F7"
                                        fill-opacity="0.35"
                                    />
                                    <path
                                        d="M40,104 C62,126 158,126 180,104 C162,120 136,128 110,128 C84,128 58,120 40,104 Z"
                                        fill="#087FC4"
                                        fill-opacity="0.22"
                                    />
                                    <circle cx="38" cy="88" r="3" fill="#56B6F7" fill-opacity="0.65" />
                                    <circle cx="184" cy="84" r="3.5" fill="#087FC4" fill-opacity="0.45" />
                                    <circle cx="176" cy="100" r="2" fill="#56B6F7" fill-opacity="0.75" />
                                </svg>

                                <img
                                    :src="product.image"
                                    :alt="product.imageAlt"
                                    class="relative z-10 h-40 sm:h-44 w-auto object-contain drop-shadow-[0_12px_20px_rgba(8,127,196,0.18)]"
                                    loading="lazy"
                                />
                            </div>

                            <div class="relative z-10">
                                <h3 class="text-lg sm:text-[19px] font-bold text-[#0B2559] leading-tight">
                                    Garrafón de 20 litros
                                </h3>
                                <p class="text-xs text-[#526071] mt-1">
                                    Agua purificada, directo a tu hogar
                                </p>
                            </div>
                        </div>

                        <!-- Desglose de precios + CTA principal PWA -->
                        <div class="md:col-span-7 py-1 sm:py-2 px-1 sm:px-2 flex flex-col justify-between">
                            <div class="divide-y divide-[#E7F1F9]">
                                <div v-if="product.isAvailableForDelivery && product.homePrice" class="py-3.5 first:pt-1 flex items-center justify-between gap-3 sm:gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-11 h-11 rounded-full bg-[#EDF7FE] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                                            <Home class="w-5 h-5" aria-hidden="true" />
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-sm sm:text-[15px] font-bold text-[#0B2559]">Llenado a domicilio</span>
                                            <span class="block text-xs text-[#5E7187]">Entrega directa en tu puerta</span>
                                        </div>
                                    </div>
                                    <span class="text-lg sm:text-[22px] font-bold text-[#0B2559] tabular-nums shrink-0">${{ product.homePrice }} MXN</span>
                                </div>

                                <div v-if="product.storePrice" class="py-3.5 flex items-center justify-between gap-3 sm:gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-11 h-11 rounded-full bg-[#EDF7FE] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                                            <Store class="w-5 h-5" aria-hidden="true" />
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-sm sm:text-[15px] font-bold text-[#0B2559]">Llenado en planta</span>
                                            <span class="block text-xs text-[#5E7187]">Compra en nuestra sucursal</span>
                                        </div>
                                    </div>
                                    <span class="text-lg sm:text-[22px] font-bold text-[#0B2559] tabular-nums shrink-0">${{ product.storePrice }} MXN</span>
                                </div>

                                <div v-if="product.newBottlePrice" class="py-3.5 last:pb-2 flex items-center justify-between gap-3 sm:gap-4">
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div class="w-11 h-11 rounded-full bg-[#EDF7FE] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                                            <Droplet class="w-5 h-5" aria-hidden="true" />
                                        </div>
                                        <div class="min-w-0">
                                            <span class="block text-sm sm:text-[15px] font-bold text-[#0B2559]">Envase nuevo</span>
                                            <span class="block text-xs text-[#5E7187]">Garrafón de 20 litros listo</span>
                                        </div>
                                    </div>
                                    <span class="text-lg sm:text-[22px] font-bold text-[#0B2559] tabular-nums shrink-0">${{ product.newBottlePrice }} MXN</span>
                                </div>
                            </div>

                            <!-- Cotizador interactivo en 1 toque + CTA principal -->
                            <div class="pt-4 space-y-3">
                                <div
                                    v-if="product.isAvailableForDelivery && product.homePrice"
                                    class="rounded-2xl bg-[#F4F9FE] border border-[#DCEAF3] px-3.5 py-3 flex flex-wrap items-center justify-between gap-3"
                                >
                                    <div class="min-w-0">
                                        <span class="block text-xs font-bold text-[#0B2559]">Calcula tu pedido a domicilio</span>
                                        <span class="block text-[11px] text-[#5E7187]">${{ product.homePrice }} MXN por garrafón</span>
                                    </div>

                                    <div class="flex items-center gap-3 ml-auto">
                                        <div class="inline-flex items-center rounded-full bg-white border border-[#CFE6FA] p-0.5 shadow-sm">
                                            <button
                                                type="button"
                                                @click="decrementCalcQty"
                                                :disabled="calcQty <= 1"
                                                class="w-8 h-8 rounded-full flex items-center justify-center text-[#07377B] hover:bg-[#EAF5FD] disabled:opacity-35 disabled:cursor-not-allowed transition cursor-pointer"
                                                aria-label="Restar un garrafón"
                                            >
                                                <Minus class="w-3.5 h-3.5" aria-hidden="true" />
                                            </button>
                                            <span class="min-w-[2rem] text-center text-sm font-extrabold text-[#0B2559] tabular-nums select-none">
                                                {{ calcQty }}
                                            </span>
                                            <button
                                                type="button"
                                                @click="incrementCalcQty"
                                                :disabled="calcQty >= 20"
                                                class="w-8 h-8 rounded-full flex items-center justify-center text-[#07377B] hover:bg-[#EAF5FD] disabled:opacity-35 disabled:cursor-not-allowed transition cursor-pointer"
                                                aria-label="Sumar un garrafón"
                                            >
                                                <Plus class="w-3.5 h-3.5" aria-hidden="true" />
                                            </button>
                                        </div>

                                        <div class="text-right min-w-[78px]">
                                            <span class="block text-[10px] font-semibold uppercase tracking-wide text-[#5E7187] leading-none">Total</span>
                                            <span class="block text-base sm:text-lg font-extrabold text-[#07377B] tabular-nums leading-tight">
                                                ${{ calcTotal }} <span class="text-[11px] font-semibold text-[#5E7187]">MXN</span>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="goToOrderInApp"
                                    class="w-full relative inline-flex items-center justify-center gap-2.5 py-3.5 px-6 rounded-full font-semibold text-sm sm:text-[15px] text-white bg-[#07377B] hover:bg-[#05295C] transition duration-150 min-h-[50px] group cursor-pointer"
                                >
                                    <Smartphone class="w-4 h-4 shrink-0" aria-hidden="true" />
                                    <span>
                                        {{ product.isAvailableForDelivery ? `Pedir ${calcQty} ${calcQty === 1 ? 'garrafón' : 'garrafones'} en la App` : 'Realizar mi pedido' }}
                                    </span>
                                    <ChevronRight class="w-4 h-4 shrink-0 opacity-90 group-hover:translate-x-0.5 transition-transform sm:absolute sm:right-5" aria-hidden="true" />
                                </button>

                                <div class="flex flex-wrap items-center justify-center sm:justify-between gap-x-3 gap-y-1 text-[11px] text-[#5E7187] px-1">
                                    <span class="inline-flex items-center gap-1.5 font-medium">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#087FC4]"></span>
                                        <span>{{ promoEnabled ? `Acumula para tu garrafón #${promoRequired + 1} gratis` : 'Gestiona tu pedido desde la app web' }}</span>
                                    </span>
                                    <a
                                        :href="calcWhatsappUrl"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-[#087FC4] hover:text-[#06659C] font-semibold underline underline-offset-2 decoration-[#087FC4]/40 transition-colors"
                                    >
                                        Pedir {{ calcQty }} por WhatsApp
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Banner Promoción Semanal: Acumula y llévate 1 garrafón GRATIS -->
                    <div
                        v-if="promoEnabled"
                        class="mt-5 sm:mt-6 rounded-[24px] bg-white border border-[#DCEAF3] shadow-[0_8px_24px_rgba(11,59,120,0.06)] p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-6"
                    >
                        <div class="flex items-start gap-3.5 min-w-0">
                            <div class="w-11 h-11 rounded-2xl bg-[#EDF7FE] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0 mt-0.5">
                                <Gift class="w-5 h-5" aria-hidden="true" />
                            </div>
                            <div class="min-w-0">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#EDF7FE] border border-[#CFE6FA] text-[#07377B] text-[10px] font-bold uppercase tracking-wider">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#087FC4]"></span>
                                    Promo semanal en la App
                                </span>
                                <h3 class="mt-2 text-base sm:text-lg font-extrabold text-[#0B2559] leading-snug">
                                    Compra {{ promoRequired }} garrafones y llévate el {{ promoRequired + 1 }}º GRATIS
                                </h3>
                                <p class="mt-1 text-xs sm:text-[13px] text-[#526071] leading-relaxed">
                                    Sin cupones ni tarjetas: tu cuenta suma automáticamente tus garrafones pagados cada semana y desbloquea 1 gratis en tu siguiente pedido.
                                </p>
                            </div>
                        </div>

                        <div class="shrink-0">
                            <Link
                                :href="$page.props.auth?.user ? route('dashboard') : route('auth.portal')"
                                class="w-full md:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-full bg-[#07377B] hover:bg-[#05295C] text-white text-xs sm:text-sm font-bold transition whitespace-nowrap"
                            >
                                <span>{{ $page.props.auth?.user ? 'Ver mi progreso' : 'Crear cuenta gratis' }}</span>
                                <ArrowRight class="w-4 h-4 shrink-0" aria-hidden="true" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- 4. MODALIDADES: FIJOS Y CAMBIOS                                           -->
        <!-- ========================================================================= -->
        <section id="modalidades" class="scroll-mt-24 relative py-10 sm:py-12 lg:py-20 bg-[#F7FBFF] lg:bg-[#F2F9FE] overflow-hidden lg:border-b lg:border-[#DCECF9]">
            <!-- Ondas limpias en escritorio -->
            <svg
                viewBox="0 0 1440 460"
                preserveAspectRatio="xMidYMid slice"
                class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none select-none"
                aria-hidden="true"
            >
                <path
                    d="M0,0 L460,0 C395,125 320,210 210,275 C120,330 50,365 0,385 Z"
                    fill="#E5F4FD"
                    fill-opacity="0.85"
                />
                <path
                    d="M1190,0 L1440,0 L1440,260 C1345,205 1255,115 1190,0 Z"
                    fill="#E7F5FE"
                    fill-opacity="0.75"
                />
                <path
                    d="M0,255 C95,295 190,385 330,460 L0,460 Z"
                    fill="#0E84D4"
                    fill-opacity="0.88"
                />
                <path
                    d="M0,335 C75,365 150,415 245,460 L0,460 Z"
                    fill="#0B3B78"
                />
                <path
                    d="M1125,460 C1235,405 1335,335 1440,285 L1440,460 Z"
                    fill="#0E84D4"
                    fill-opacity="0.88"
                />
                <path
                    d="M1220,460 C1305,420 1375,380 1440,355 L1440,460 Z"
                    fill="#0B3B78"
                />
            </svg>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="landing-reveal text-center max-w-xl mx-auto mb-7 sm:mb-8 lg:mb-12">
                    <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-semibold bg-white text-[#087FC4] border border-[#CFE6FA] shadow-[0_2px_10px_rgba(11,59,120,0.05)] mb-3.5">
                        <Sparkles class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                        <span>Nuestro servicio</span>
                    </span>
                    <h2 class="text-2xl sm:text-4xl font-bold text-[#0B2559] tracking-tight">
                        Modalidades de <span class="text-[#087FC4]">servicio</span>
                    </h2>
                    <p class="mt-2.5 text-sm sm:text-base text-[#526071]">
                        Elige cómo prefieres entregar y recibir tus garrafones de 20 L.
                    </p>
                    <div class="w-9 h-[3px] rounded-full bg-[#087FC4] mx-auto mt-3.5" aria-hidden="true"></div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5 max-w-4xl mx-auto">
                    <Link
                        :href="$page.props.auth?.user ? route('dashboard') : route('auth.portal')"
                        class="landing-reveal rounded-[24px] bg-white border border-[#DCEAF3] p-5 sm:p-6 flex items-center gap-4 shadow-[0_8px_24px_rgba(11,59,120,0.06)] hover:border-[#087FC4]/55 hover:shadow-[0_12px_30px_rgba(11,59,120,0.1)] transition duration-150 group"
                    >
                        <div class="w-12 h-12 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                            <Truck class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base sm:text-[17px] font-bold text-[#0B2559]">
                                Fijos · Tus propios envases
                            </h3>
                            <p class="text-xs sm:text-sm text-[#526071] mt-1 leading-relaxed">
                                Recogemos tus garrafones rotulados, los lavamos en planta y te devolvemos los mismos.
                            </p>
                        </div>
                        <span class="w-9 h-9 rounded-full bg-[#F3F9FE] border border-[#DCEAF3] text-[#087FC4] group-hover:bg-[#0B3B78] group-hover:border-[#0B3B78] group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                            <ArrowRight class="w-4 h-4" aria-hidden="true" />
                        </span>
                    </Link>

                    <Link
                        :href="$page.props.auth?.user ? route('dashboard') : route('auth.portal')"
                        class="landing-reveal landing-reveal-delay-1 rounded-[24px] bg-white border border-[#DCEAF3] p-5 sm:p-6 flex items-center gap-4 shadow-[0_8px_24px_rgba(11,59,120,0.06)] hover:border-[#087FC4]/55 hover:shadow-[0_12px_30px_rgba(11,59,120,0.1)] transition duration-150 group"
                    >
                        <div class="w-12 h-12 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                            <RefreshCw class="w-5 h-5" aria-hidden="true" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-base sm:text-[17px] font-bold text-[#0B2559]">
                                Cambios · Al instante
                            </h3>
                            <p class="text-xs sm:text-sm text-[#526071] mt-1 leading-relaxed">
                                Entregas tus envases vacíos al repartidor y recibes garrafones llenos y sellados en la misma visita.
                            </p>
                        </div>
                        <span class="w-9 h-9 rounded-full bg-[#F3F9FE] border border-[#DCEAF3] text-[#087FC4] group-hover:bg-[#0B3B78] group-hover:border-[#0B3B78] group-hover:text-white flex items-center justify-center shrink-0 transition-colors">
                            <ArrowRight class="w-4 h-4" aria-hidden="true" />
                        </span>
                    </Link>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- 5. CÓMO FUNCIONA (3 PASOS CLAROS)                                         -->
        <!-- ========================================================================= -->
        <section id="como-funciona" class="scroll-mt-24 relative py-10 sm:py-12 lg:py-20 bg-[#F7FBFF] lg:bg-[#FAFDFF] overflow-hidden lg:border-b lg:border-[#DCECF9]">
            <!-- Curvas limpias en escritorio -->
            <svg
                viewBox="0 0 1440 460"
                preserveAspectRatio="xMidYMid slice"
                class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none select-none"
                aria-hidden="true"
            >
                <path
                    d="M0,0 L300,0 C225,85 150,155 90,265 C55,325 25,365 0,395 Z"
                    fill="#E4F4FE"
                    fill-opacity="0.85"
                />
                <path
                    d="M1195,0 L1440,0 L1440,340 C1355,275 1280,155 1235,65 C1218,30 1208,14 1195,0 Z"
                    fill="#E9F6FE"
                    fill-opacity="0.85"
                />
                <path
                    d="M1070,460 C1175,410 1275,320 1370,265 C1400,248 1422,240 1440,236 L1440,460 Z"
                    fill="#DDF2FC"
                />
                <path
                    d="M1135,460 C1230,412 1320,335 1395,295 C1415,284 1428,280 1440,276 L1440,460 Z"
                    fill="#0E84D4"
                    fill-opacity="0.88"
                />
                <path
                    d="M1210,460 C1290,422 1360,375 1440,348 L1440,460 Z"
                    fill="#0B3B78"
                />
            </svg>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="landing-reveal text-center max-w-xl mx-auto mb-7 sm:mb-8 lg:mb-12">
                    <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-semibold bg-white text-[#087FC4] border border-[#CFE6FA] shadow-[0_2px_10px_rgba(11,59,120,0.05)] mb-3.5">
                        <Settings class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                        <span>¿Cómo funciona?</span>
                    </span>
                    <h2 class="text-2xl sm:text-4xl font-bold text-[#0B2559] tracking-tight">
                        Pide tu agua en <span class="text-[#087FC4]">tres pasos</span>
                    </h2>
                    <p class="mt-2.5 text-sm sm:text-base text-[#526071]">
                        Es rápido, fácil y desde nuestra PWA.
                    </p>
                    <div class="w-9 h-[3px] rounded-full bg-[#087FC4] mx-auto mt-3.5" aria-hidden="true"></div>
                </div>

                <div class="max-w-[960px] mx-auto relative">
                    <img
                        src="/images/landing-water-drops.webp"
                        alt=""
                        class="hidden md:block absolute top-10 -left-11 w-8 h-auto -scale-x-100 pointer-events-none select-none"
                        aria-hidden="true"
                    />
                    <img
                        src="/images/landing-water-drops.webp"
                        alt=""
                        class="hidden md:block absolute top-5 -right-11 w-8 h-auto pointer-events-none select-none"
                        aria-hidden="true"
                    />

                    <div class="flex flex-col md:flex-row items-stretch justify-center gap-4 md:gap-2.5">
                        <template v-for="(step, idx) in steps" :key="step.num">
                            <div
                                class="landing-reveal flex-1 bg-white rounded-[24px] border border-[#DCEAF3] shadow-[0_10px_28px_rgba(11,59,120,0.06)] p-6 text-center flex flex-col items-center justify-start hover:border-[#087FC4]/45 transition duration-150"
                                :class="idx > 0 ? `landing-reveal-delay-${idx}` : ''"
                            >
                                <div class="relative inline-flex items-center justify-center mb-4">
                                    <div class="w-14 h-14 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center">
                                        <component :is="step.icon" class="w-6 h-6" aria-hidden="true" />
                                    </div>
                                    <span class="absolute -left-3.5 top-2 w-7 h-7 rounded-full bg-[#087FC4] text-white text-xs font-bold shadow-[0_3px_8px_rgba(8,127,196,0.28)] flex items-center justify-center tabular-nums">
                                        {{ step.num }}
                                    </span>
                                </div>

                                <h3 class="text-base sm:text-[17px] font-bold text-[#0B2559]">
                                    {{ step.title }}
                                </h3>
                                <p class="text-xs sm:text-sm text-[#526071] mt-1.5 leading-relaxed max-w-[230px]">
                                    {{ step.desc }}
                                </p>
                            </div>

                            <div
                                v-if="idx < steps.length - 1"
                                class="hidden md:flex items-center justify-center shrink-0 px-0.5 text-[#087FC4]/70"
                                aria-hidden="true"
                            >
                                <ChevronRight class="w-5 h-5" />
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- 6 Y 7. OPINIONES DE CLIENTES Y SUCURSAL EN HOCABÁ                         -->
        <!-- ========================================================================= -->
        <section class="relative py-10 sm:py-12 lg:py-20 bg-[#F7FBFF] lg:bg-[#F2F9FE] overflow-hidden lg:border-b lg:border-[#DCECF9]">
            <!-- Ondas suaves proporcionales en escritorio -->
            <svg
                viewBox="0 0 1440 500"
                preserveAspectRatio="xMidYMid slice"
                class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none select-none"
                aria-hidden="true"
            >
                <path
                    d="M0,180 C95,95 215,105 265,220 C315,335 205,435 90,485 L0,485 Z"
                    fill="#E6F4FE"
                    fill-opacity="0.85"
                />
                <path
                    d="M1110,0 L1440,0 L1440,360 C1340,280 1245,155 1110,0 Z"
                    fill="#E9F6FE"
                    fill-opacity="0.8"
                />
                <path
                    d="M1175,500 C1270,455 1355,415 1440,392 L1440,500 Z"
                    fill="#0E84D4"
                    fill-opacity="0.85"
                />
                <path
                    d="M1265,500 C1330,472 1385,448 1440,435 L1440,500 Z"
                    fill="#0B3B78"
                />
            </svg>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 xl:gap-10 items-start max-w-6xl mx-auto">
                    <!-- 6. COLUMNA IZQUIERDA: OPINIONES -->
                    <div id="comentarios" class="landing-reveal lg:col-span-5 scroll-mt-28">
                        <div class="flex flex-col lg:flex-row items-center lg:items-start justify-between gap-4 mb-6 text-center lg:text-left">
                            <div class="space-y-2 flex flex-col items-center lg:items-start">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-semibold bg-white text-[#087FC4] border border-[#CFE6FA] shadow-[0_2px_10px_rgba(11,59,120,0.05)]">
                                    <Star class="w-3.5 h-3.5 fill-[#087FC4] text-[#087FC4]" aria-hidden="true" />
                                    <span>Opiniones</span>
                                    <template v-if="(reviewsMeta?.count || comments.length) > 0">
                                        <span class="text-[#0B2559] font-bold">· {{ Number(reviewsMeta?.average || 5).toFixed(1) }}</span>
                                    </template>
                                </span>

                                <h2 class="text-2xl sm:text-3xl lg:text-[34px] font-bold text-[#0B2559] tracking-tight leading-[1.15]">
                                    Lo que dicen <br class="hidden lg:inline" />
                                    <span class="text-[#087FC4]">nuestros clientes</span>
                                </h2>
                                <p class="text-xs sm:text-sm text-[#526071]">
                                    Tu confianza nos motiva.
                                </p>
                                <div class="lg:hidden w-9 h-[3px] rounded-full bg-[#087FC4] mx-auto mt-1" aria-hidden="true"></div>
                            </div>

                            <!-- Comillas decorativas suaves (solo escritorio) -->
                            <svg
                                viewBox="0 0 64 48"
                                class="hidden lg:block w-12 h-auto text-[#D4EBFB] shrink-0 mt-5 pointer-events-none select-none"
                                fill="currentColor"
                                aria-hidden="true"
                            >
                                <path d="M18,22 C18,14 22,9 28,6 L25,2 C15,6 10,15 10,26 C10,36 16,42 23,42 C29,42 33,38 33,32 C33,26 29,22 23,22 C21,22 19,22 18,22 Z" />
                                <path d="M46,22 C46,14 50,9 56,6 L53,2 C43,6 38,15 38,26 C38,36 44,42 51,42 C57,42 61,38 61,32 C61,26 57,22 51,22 C49,22 47,22 46,22 Z" />
                            </svg>
                        </div>

                        <!-- Estado vacío -->
                        <div
                            v-if="comments.length === 0"
                            class="rounded-[24px] bg-white border border-[#DCEAF3] p-6 text-center space-y-2.5 shadow-[0_10px_28px_rgba(11,59,120,0.06)]"
                        >
                            <div class="w-11 h-11 rounded-full bg-[#EAF5FD] text-[#087FC4] mx-auto flex items-center justify-center">
                                <Star class="w-5 h-5 fill-[#087FC4]" aria-hidden="true" />
                            </div>
                            <h3 class="text-sm sm:text-base font-bold text-[#0B2559]">
                                Próximamente verás aquí las opiniones de nuestros clientes
                            </h3>
                            <p class="text-xs text-[#526071] leading-relaxed">
                                Solo mostramos comentarios reales de pedidos realizados en nuestra plataforma y autorizados para portada.
                            </p>
                        </div>

                        <!-- Carrusel compacto de opiniones reales -->
                        <div v-else>
                            <div
                                ref="commentsTrackRef"
                                @scroll.passive="onCommentsScroll"
                                class="flex gap-4 overflow-x-auto snap-x snap-mandatory scroll-smooth pb-1 no-scrollbar"
                            >
                                <div
                                    v-for="(item, index) in comments"
                                    :key="item.id || index"
                                    class="w-full shrink-0 snap-center bg-white rounded-[24px] p-5 sm:p-6 border border-[#DCEAF3] shadow-[0_10px_28px_rgba(11,59,120,0.06)] flex flex-col justify-between space-y-4"
                                >
                                    <div>
                                        <div class="flex items-center text-[#F59E0B] gap-1 mb-2.5">
                                            <Star v-for="s in item.rating" :key="s" class="w-3.5 h-3.5 fill-[#F59E0B]" aria-hidden="true" />
                                        </div>

                                        <p
                                            class="text-[#0B2559] text-sm leading-relaxed"
                                            :class="{ 'line-clamp-3': !expandedComments[index] }"
                                        >
                                            “{{ item.comment }}”
                                        </p>

                                        <button
                                            v-if="item.comment && item.comment.length > 110"
                                            @click="toggleComment(index)"
                                            type="button"
                                            class="text-xs font-semibold text-[#087FC4] hover:underline focus:outline-none mt-2 inline-block cursor-pointer"
                                        >
                                            {{ expandedComments[index] ? 'Leer menos' : 'Leer más' }}
                                        </button>
                                    </div>

                                    <div class="pt-3 border-t border-[#E7F1F9] flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="w-9 h-9 rounded-full bg-[#DDF2FC] text-[#0B3B78] font-bold text-xs flex items-center justify-center shrink-0">
                                                {{ item.avatarText }}
                                            </div>
                                            <div class="min-w-0">
                                                <h4 class="text-xs sm:text-sm font-bold text-[#0B2559] truncate flex items-center gap-1">
                                                    <span>{{ item.name }}</span>
                                                    <CheckCircle2 v-if="item.verified" class="w-3.5 h-3.5 text-[#087FC4] shrink-0" aria-hidden="true" />
                                                </h4>
                                                <p class="text-[11px] text-[#5E7187] truncate">{{ item.role }}</p>
                                            </div>
                                        </div>
                                        <span class="text-[11px] text-[#5E7187] shrink-0">{{ item.time }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Indicadores y flechas del carrusel -->
                            <div v-if="comments.length > 1" class="mt-4 flex items-center justify-center gap-3">
                                <button
                                    type="button"
                                    @click="scrollCommentsBy(-1)"
                                    class="w-7 h-7 rounded-full bg-white border border-[#DCEAF3] text-[#0B2559] hover:border-[#087FC4] hover:text-[#087FC4] flex items-center justify-center transition cursor-pointer"
                                    aria-label="Comentario anterior"
                                >
                                    <ChevronLeft class="w-3.5 h-3.5" aria-hidden="true" />
                                </button>

                                <div class="flex items-center gap-1.5">
                                    <button
                                        v-for="(item, idx) in comments"
                                        :key="`dot-${idx}`"
                                        type="button"
                                        @click="scrollToComment(idx)"
                                        :aria-label="`Ver comentario ${idx + 1}`"
                                        class="h-2 rounded-full transition-all duration-200 cursor-pointer"
                                        :class="activeCommentIdx === idx ? 'w-5 bg-[#087FC4]' : 'w-2 bg-[#CBD5E1] hover:bg-[#94A3B8]'"
                                    />
                                </div>

                                <button
                                    type="button"
                                    @click="scrollCommentsBy(1)"
                                    class="w-7 h-7 rounded-full bg-white border border-[#DCEAF3] text-[#0B2559] hover:border-[#087FC4] hover:text-[#087FC4] flex items-center justify-center transition cursor-pointer"
                                    aria-label="Siguiente comentario"
                                >
                                    <ChevronRight class="w-3.5 h-3.5" aria-hidden="true" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 7. COLUMNA DERECHA: SUCURSAL -->
                    <div id="sucursal" class="landing-reveal landing-reveal-delay-1 lg:col-span-7 scroll-mt-28">
                        <div class="mb-6 space-y-2 text-center lg:text-left flex flex-col items-center lg:items-start">
                            <div class="flex flex-wrap items-center justify-center lg:justify-start gap-2">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-semibold bg-white text-[#087FC4] border border-[#CFE6FA] shadow-[0_2px_10px_rgba(11,59,120,0.05)]">
                                    <MapPin class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                    <span>Sucursal</span>
                                </span>
                                <span
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1 rounded-full border"
                                    :class="storeOpenBadge.pillClass"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="storeOpenBadge.dotClass"></span>
                                    {{ storeOpenBadge.label }}
                                </span>
                            </div>

                            <h2 class="text-2xl sm:text-3xl lg:text-[34px] font-bold text-[#0B2559] tracking-tight leading-[1.15]">
                                Visítanos en <span class="text-[#087FC4]">planta</span>
                            </h2>
                            <p class="text-xs sm:text-sm text-[#526071]">
                                Recarga tus garrafones o adquiere envases nuevos.
                            </p>
                            <div class="lg:hidden w-9 h-[3px] rounded-full bg-[#087FC4] mx-auto mt-1" aria-hidden="true"></div>
                        </div>

                        <div class="relative">
                            <img
                                src="/images/landing-water-drops.webp"
                                alt=""
                                class="hidden md:block absolute -top-9 -right-9 w-8 h-auto pointer-events-none select-none"
                                aria-hidden="true"
                            />

                            <div class="bg-white rounded-[24px] border border-[#DCEAF3] shadow-[0_10px_28px_rgba(11,59,120,0.06)] p-3.5 sm:p-4 grid grid-cols-1 sm:grid-cols-12 gap-4 sm:gap-5 items-stretch">
                                <!-- Foto real de la planta o mapa interactivo -->
                                <div class="sm:col-span-6 relative rounded-[18px] overflow-hidden border border-[#DCEAF3] bg-[#EAF5FD] min-h-[210px] sm:min-h-[235px]">
                                    <img
                                        v-if="!showBranchMap"
                                        src="/images/sucursal-real.webp"
                                        alt="Fachada de Sucursal Puritronic Hocabá"
                                        class="absolute inset-0 w-full h-full object-cover"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                    <iframe
                                        v-else
                                        src="https://www.google.com/maps/embed?pb=!1m17!1m12!1m3!1d3729.429274512127!2d-89.249962!3d20.814365!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m2!1m1!2zMjDCsDQ4JzUxLjciTiA4OcKwMTQnNTkuOSJX!5e0!3m2!1ses-419!2smx!4v1792245980366!5m2!1ses-419!2smx"
                                        class="absolute inset-0 w-full h-full border-0"
                                        allowfullscreen=""
                                        loading="lazy"
                                        referrerpolicy="strict-origin-when-cross-origin"
                                        title="Ubicación de Puritronic en Google Maps"
                                    ></iframe>

                                    <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between gap-2 z-10 pointer-events-none">
                                        <button
                                            type="button"
                                            @click="showBranchMap = !showBranchMap"
                                            class="pointer-events-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/95 border border-[#DCEAF3] hover:border-[#087FC4] text-[11px] font-semibold text-[#0B2559] shadow-sm transition cursor-pointer"
                                        >
                                            <Camera v-if="showBranchMap" class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                            <Map v-else class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                                            <span>{{ showBranchMap ? 'Ver foto' : 'Ver mapa' }}</span>
                                        </button>

                                        <a
                                            href="https://maps.app.goo.gl/dxB7hkU2R1xbzGr6A"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="pointer-events-auto inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-white/95 border border-[#DCEAF3] hover:border-[#087FC4] text-[11px] font-semibold text-[#087FC4] shadow-sm transition"
                                        >
                                            <Navigation class="w-3 h-3" aria-hidden="true" />
                                            <span>Cómo llegar</span>
                                        </a>
                                    </div>
                                </div>

                                <!-- Dirección, Horario y Teléfono -->
                                <div class="sm:col-span-6 flex flex-col justify-center space-y-4 py-1 px-1">
                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                                            <MapPin class="w-4 h-4" aria-hidden="true" />
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="text-xs font-bold text-[#0B2559]">Dirección</h3>
                                            <p class="text-xs text-[#526071] mt-0.5 leading-snug">
                                                Calle 20 #102, Centro · Hocabá, Yucatán
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                                            <Clock class="w-4 h-4" aria-hidden="true" />
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="text-xs font-bold text-[#0B2559]">Horario</h3>
                                            <p class="text-xs text-[#526071] mt-0.5 leading-snug">
                                                {{ formattedScheduleDisplay.days }}<br />
                                                {{ formattedScheduleDisplay.hours }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-start gap-3">
                                        <div class="w-9 h-9 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                                            <Phone class="w-4 h-4" aria-hidden="true" />
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="text-xs font-bold text-[#0B2559]">Teléfono</h3>
                                            <a
                                                href="tel:9991404397"
                                                class="text-xs font-bold text-[#087FC4] hover:underline mt-0.5 inline-block tabular-nums"
                                            >
                                                9991 40 43 97
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Zonas de cobertura activas en Hocabá -->
                            <div
                                v-if="activeCoverageZones.length > 0"
                                class="mt-4 pt-4 border-t border-[#E7F1F9] flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 px-1"
                            >
                                <div class="inline-flex items-center gap-2 text-xs font-bold text-[#0B2559] shrink-0">
                                    <Truck class="w-4 h-4 text-[#087FC4]" aria-hidden="true" />
                                    <span>Zonas de entrega activas en Hocabá</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        v-for="zone in activeCoverageZones"
                                        :key="zone.key"
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#F4F9FE] border border-[#DCEAF3] text-[11px] font-semibold text-[#0B2559]"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#10B981]"></span>
                                        <span>{{ zone.label }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- 8. PREGUNTAS FRECUENTES                                                   -->
        <!-- ========================================================================= -->
        <section id="preguntas" class="scroll-mt-24 relative py-10 sm:py-12 lg:py-20 bg-[#F7FBFF] lg:bg-[#FAFDFF] overflow-hidden lg:border-b lg:border-[#DCECF9]">
            <!-- Burbuja de duda y ondas limpias en escritorio -->
            <svg
                viewBox="0 0 1440 460"
                preserveAspectRatio="xMidYMid slice"
                class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none select-none"
                aria-hidden="true"
            >
                <!-- Fondo suave izquierda + globo ? -->
                <path
                    d="M0,210 C110,180 230,245 350,350 L0,460 Z"
                    fill="#E6F4FE"
                    fill-opacity="0.85"
                />
                <g opacity="0.55">
                    <circle cx="152" cy="242" r="56" fill="#DCEFFC" />
                    <path d="M126,286 L108,314 L152,296 Z" fill="#DCEFFC" />
                    <text x="152" y="264" text-anchor="middle" font-size="64" font-weight="700" fill="#4BAFF5">?</text>
                </g>

                <!-- Fondo derecho suave -->
                <path
                    d="M1125,0 L1440,0 L1440,390 C1315,320 1210,165 1125,0 Z"
                    fill="#E9F6FE"
                    fill-opacity="0.8"
                />

                <!-- Ondas azul cielo y azul marino inferiores -->
                <path
                    d="M0,295 C95,325 195,400 325,460 L0,460 Z"
                    fill="#0E84D4"
                    fill-opacity="0.88"
                />
                <path
                    d="M0,365 C75,390 145,425 230,460 L0,460 Z"
                    fill="#0B3B78"
                />
                <path
                    d="M1070,460 C1190,410 1315,305 1440,260 L1440,460 Z"
                    fill="#0E84D4"
                    fill-opacity="0.88"
                />
                <path
                    d="M1185,460 C1285,418 1365,368 1440,342 L1440,460 Z"
                    fill="#0B3B78"
                />
            </svg>

            <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="landing-reveal text-center max-w-xl mx-auto mb-7 sm:mb-8 lg:mb-10">
                    <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-semibold bg-white text-[#087FC4] border border-[#CFE6FA] shadow-[0_2px_10px_rgba(11,59,120,0.05)] mb-3.5">
                        <HelpCircle class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                        <span>Preguntas frecuentes</span>
                    </span>
                    <h2 class="text-2xl sm:text-4xl font-bold text-[#0B2559] tracking-tight">
                        Resolvemos <span class="text-[#087FC4]">tus dudas</span>
                    </h2>
                    <p class="mt-2.5 text-sm sm:text-base text-[#526071]">
                        Encuentra aquí las respuestas a las preguntas más comunes.
                    </p>
                    <div class="w-9 h-[3px] rounded-full bg-[#087FC4] mx-auto mt-3.5" aria-hidden="true"></div>
                </div>

                <div class="space-y-2.5 max-w-2xl mx-auto">
                    <div
                        v-for="(faq, index) in faqs"
                        :key="index"
                        class="landing-reveal rounded-2xl border transition-colors duration-150 overflow-hidden bg-white shadow-[0_4px_16px_rgba(11,59,120,0.05)]"
                        :class="[openFaq === index ? 'border-[#087FC4]' : 'border-[#DCEAF3]', index > 0 ? `landing-reveal-delay-${Math.min(index, 3)}` : '']"
                    >
                        <button
                            @click="toggleFaq(index)"
                            type="button"
                            class="w-full px-5 py-3.5 flex items-center justify-between text-left focus:outline-none gap-3 min-h-[50px] cursor-pointer"
                            :aria-expanded="openFaq === index"
                        >
                            <span
                                class="text-xs sm:text-sm font-bold transition-colors"
                                :class="openFaq === index ? 'text-[#087FC4]' : 'text-[#0B2559]'"
                            >
                                {{ faq.q }}
                            </span>

                            <ChevronDown
                                class="w-4 h-4 shrink-0 transition-transform duration-200"
                                :class="openFaq === index ? 'text-[#087FC4] rotate-180' : 'text-[#0B2559]'"
                                aria-hidden="true"
                            />
                        </button>

                        <div
                            v-show="openFaq === index"
                            class="px-5 pb-4 pt-2.5 text-[#526071] text-xs sm:text-sm leading-relaxed border-t border-[#E4EFF7]"
                        >
                            {{ faq.a }}
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- 9. CONTACTO Y LLAMADA A LA ACCIÓN                                         -->
        <!-- ========================================================================= -->
        <section id="contacto" class="scroll-mt-24 relative py-10 sm:py-12 lg:py-20 bg-[#F7FBFF] lg:bg-[#F2F9FE] overflow-hidden">
            <!-- Curvas suaves superiores en escritorio -->
            <svg
                viewBox="0 0 1440 420"
                preserveAspectRatio="xMidYMid slice"
                class="hidden lg:block absolute inset-0 w-full h-full pointer-events-none select-none"
                aria-hidden="true"
            >
                <path
                    d="M0,0 L340,0 C255,95 165,175 75,265 C35,305 15,335 0,360 Z"
                    fill="#E5F4FD"
                    fill-opacity="0.85"
                />
                <path
                    d="M1140,0 L1440,0 L1440,320 C1330,245 1230,130 1140,0 Z"
                    fill="#E8F5FE"
                    fill-opacity="0.85"
                />
            </svg>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
                <div class="landing-reveal text-center max-w-xl mx-auto mb-7 sm:mb-8 lg:mb-12">
                    <span class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-semibold bg-white text-[#087FC4] border border-[#CFE6FA] shadow-[0_2px_10px_rgba(11,59,120,0.05)] mb-3.5">
                        <Smartphone class="w-3.5 h-3.5 text-[#087FC4]" aria-hidden="true" />
                        <span>Pedidos y atención</span>
                    </span>
                    <h2 class="text-2xl sm:text-4xl font-bold text-[#0B2559] tracking-tight">
                        ¿Te hace falta <span class="text-[#087FC4]">agua hoy?</span>
                    </h2>
                    <p class="mt-2.5 text-sm sm:text-base text-[#526071]">
                        Realiza tu pedido desde nuestra plataforma web o solicita ayuda directa.
                    </p>
                    <div class="w-9 h-[3px] rounded-full bg-[#087FC4] mx-auto mt-3.5" aria-hidden="true"></div>
                </div>

                <div class="landing-reveal landing-reveal-delay-1 max-w-5xl mx-auto relative">
                    <img
                        src="/images/landing-water-drops.webp"
                        alt=""
                        class="hidden md:block absolute top-10 -left-11 w-8 h-auto -scale-x-100 pointer-events-none select-none"
                        aria-hidden="true"
                    />
                    <img
                        src="/images/landing-water-drops.webp"
                        alt=""
                        class="hidden md:block absolute top-6 -right-11 w-8 h-auto pointer-events-none select-none"
                        aria-hidden="true"
                    />

                    <div class="bg-white rounded-[28px] border border-[#DCEAF3] shadow-[0_14px_40px_rgba(11,59,120,0.08)] p-4 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-stretch">
                        <!-- Panel izquierdo: PWA principal -->
                        <div class="lg:col-span-7 bg-gradient-to-br from-[#EFF7FE] to-[#E2F2FD] border border-[#D4EBFB] rounded-[20px] p-6 sm:p-8 flex flex-col justify-between space-y-6">
                            <div class="space-y-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-white/95 border border-[#BFE8E7] text-[#089D9B] shadow-[0_2px_8px_rgba(11,59,120,0.04)]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#089D9B]"></span>
                                        <span>App Web (PWA) · Pedido en segundos</span>
                                    </span>

                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold border bg-white/95"
                                        :class="storeOpenBadge.pillClass"
                                    >
                                        <span class="w-1.5 h-1.5 rounded-full" :class="storeOpenBadge.dotClass"></span>
                                        {{ storeOpenBadge.label }}
                                    </span>
                                </div>

                                <div>
                                    <h3 class="text-xl sm:text-2xl font-bold text-[#0B2559] leading-snug">
                                        Pide directo desde tu celular
                                    </h3>
                                    <p class="mt-2 text-xs sm:text-sm text-[#526071] leading-relaxed max-w-lg">
                                        {{ $page.props.auth?.user
                                            ? 'Ingresa a tu panel para solicitar tus garrafones de 20 L en modalidad Fijos o Cambios y seguir tu entrega en vivo.'
                                            : 'Crea tu cuenta en menos de un minuto o inicia sesión para pedir a domicilio y consultar dónde va tu entrega en tiempo real.' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
                                <template v-if="$page.props.auth?.user">
                                    <Link
                                        :href="route('dashboard')"
                                        class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#0B3B78] hover:bg-[#082E5E] text-white font-semibold text-sm shadow-[0_8px_20px_rgba(11,59,120,0.22)] transition duration-150 min-h-[48px]"
                                    >
                                        <Smartphone class="w-4 h-4 shrink-0" aria-hidden="true" />
                                        <span>Realizar mi pedido</span>
                                        <ArrowRight class="w-4 h-4 shrink-0" aria-hidden="true" />
                                    </Link>
                                </template>
                                <template v-else>
                                    <Link
                                        v-if="canRegister"
                                        :href="route('register')"
                                        class="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-full bg-[#0B3B78] hover:bg-[#082E5E] text-white font-semibold text-sm shadow-[0_8px_20px_rgba(11,59,120,0.22)] transition duration-150 min-h-[48px]"
                                    >
                                        <Smartphone class="w-4 h-4 shrink-0" aria-hidden="true" />
                                        <span>Crear cuenta</span>
                                        <ArrowRight class="w-4 h-4 shrink-0" aria-hidden="true" />
                                    </Link>

                                    <Link
                                        v-if="canLogin"
                                        :href="route('login')"
                                        class="inline-flex items-center justify-center px-5 py-3.5 rounded-full bg-white hover:bg-[#F7FBFF] text-[#0B2559] border border-[#CFE6FA] font-semibold text-sm shadow-[0_2px_10px_rgba(11,59,120,0.05)] transition duration-150 min-h-[48px]"
                                    >
                                        <span>Iniciar sesión</span>
                                    </Link>
                                </template>
                            </div>
                        </div>

                        <!-- Panel derecho: Ventajas App Web + soporte en un toque (sin repetir sucursal) -->
                        <div class="lg:col-span-5 py-1 sm:py-2 px-1 sm:px-2 flex flex-col justify-between space-y-4">
                            <div class="divide-y divide-[#E7F1F9]">
                                <div class="py-3 first:pt-1 flex items-center gap-3.5">
                                    <div class="w-10 h-10 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                                        <Zap class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-xs font-bold text-[#0B2559]">Pedido en segundos</span>
                                        <span class="block text-xs text-[#5E7187] mt-0.5">Solicita tus garrafones desde el celular sin llamadas.</span>
                                    </div>
                                </div>

                                <div class="py-3 flex items-center gap-3.5">
                                    <div class="w-10 h-10 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                                        <RefreshCw class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-xs font-bold text-[#0B2559]">Fijos o Cambios en un toque</span>
                                        <span class="block text-xs text-[#5E7187] mt-0.5">Elige tu modalidad y guarda tu domicilio en Hocabá.</span>
                                    </div>
                                </div>

                                <div class="py-3 last:pb-1 flex items-center gap-3.5">
                                    <div class="w-10 h-10 rounded-full bg-[#EAF5FD] border border-[#CFE6FA] text-[#087FC4] flex items-center justify-center shrink-0">
                                        <Truck class="w-4 h-4" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0">
                                        <span class="block text-xs font-bold text-[#0B2559]">Seguimiento en vivo</span>
                                        <span class="block text-xs text-[#5E7187] mt-0.5">Ve en tiempo real cuando tu agua va en camino.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Acceso compacto de atención directa -->
                            <div class="pt-1 flex flex-wrap items-center justify-between gap-2 border-t border-[#E7F1F9]">
                                <span class="text-[11px] font-medium text-[#5E7187]">¿Necesitas ayuda?</span>

                                <div class="flex items-center gap-2">
                                    <a
                                        href="tel:9991404397"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#F3F9FE] hover:bg-[#E5F4FD] border border-[#CFE6FA] text-[11px] font-semibold text-[#0B2559] transition-colors tabular-nums"
                                    >
                                        <Phone class="w-3 h-3 text-[#087FC4]" aria-hidden="true" />
                                        <span>9991 40 43 97</span>
                                    </a>

                                    <a
                                        href="https://wa.me/529991404397?text=Hola,%20quisiera%20pedir%20un%20garrafón%20de%20agua%20a%20domicilio"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-[#F5FBFB] hover:bg-[#EAF6F6] border border-[#CDECEB] text-[11px] font-semibold text-[#067A79] transition-colors"
                                    >
                                        <span>WhatsApp</span>
                                        <ArrowRight class="w-3 h-3" aria-hidden="true" />
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================================= -->
        <!-- 10. FOOTER MODERNO EN AZUL MARINO                                         -->
        <!-- ========================================================================= -->
        <footer class="relative bg-[#092354] text-white overflow-hidden">
            <!-- Transición curva suave de sección clara a footer marino -->
            <div class="bg-[#F7FBFF] lg:bg-[#F2F9FE]" aria-hidden="true">
                <svg
                    viewBox="0 0 430 30"
                    class="lg:hidden block w-full h-auto -mb-px pointer-events-none select-none"
                >
                    <path
                        d="M0,12 C135,28 295,2 430,15 L430,30 L0,30 Z"
                        fill="#0E84D4"
                    />
                    <path
                        d="M0,18 C140,30 290,8 430,20 L430,30 L0,30 Z"
                        fill="#092354"
                    />
                </svg>

                <svg
                    viewBox="0 0 1440 72"
                    class="hidden lg:block w-full h-auto -mb-px pointer-events-none select-none"
                >
                    <path
                        d="M0,26 C360,64 1080,0 1440,34 L1440,72 L0,72 Z"
                        fill="#0E84D4"
                    />
                    <path
                        d="M0,38 C380,72 1060,12 1440,44 L1440,72 L0,72 Z"
                        fill="#092354"
                    />
                </svg>
            </div>

            <div class="max-w-6xl mx-auto px-5 sm:px-6 lg:px-8 pt-6 sm:pt-8 pb-24 sm:pb-8">
                <div class="grid grid-cols-2 lg:grid-cols-12 gap-x-6 gap-y-7 pb-7 border-b border-white/15">
                    <!-- Identidad Puritronic -->
                    <div class="col-span-2 lg:col-span-4 flex flex-col items-center text-center lg:items-start lg:text-left space-y-3 pb-5 border-b border-white/10 lg:pb-0 lg:border-b-0">
                        <div class="inline-flex items-center">
                            <img
                                src="/images/logo.webp"
                                alt="Puritronic Hocabá"
                                class="h-8 sm:h-9 w-auto object-contain"
                            />
                        </div>

                        <p class="text-[#C7DDF3] text-xs sm:text-sm max-w-xs leading-relaxed">
                            Agua purificada de calidad y entrega puntual a domicilio en Hocabá, Yucatán.
                        </p>

                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-white/10 text-[#DDF2FC] border border-white/15">
                            <span class="w-1.5 h-1.5 rounded-full" :class="isStoreOpen ? 'bg-[#34D399]' : 'bg-white/60'"></span>
                            <span>{{ storeOpenBadge.label }}</span>
                        </span>
                    </div>

                    <!-- Navegación -->
                    <div class="col-span-1 lg:col-span-3 space-y-2.5">
                        <h3 class="text-[11px] font-bold text-[#6CC5FA] uppercase tracking-wider">
                            Navegación
                        </h3>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-1.5 text-xs text-[#D5E6F7]">
                            <li><a href="#inicio" @click="scrollToSection($event, 'inicio')" class="inline-block py-0.5 hover:text-white transition-colors">Inicio</a></li>
                            <li><a href="#catalogo" @click="scrollToSection($event, 'catalogo')" class="inline-block py-0.5 hover:text-white transition-colors">Precios</a></li>
                            <li><a href="#modalidades" @click="scrollToSection($event, 'modalidades')" class="inline-block py-0.5 hover:text-white transition-colors">Modalidades</a></li>
                            <li><a href="#como-funciona" @click="scrollToSection($event, 'como-funciona')" class="inline-block py-0.5 hover:text-white transition-colors">Cómo funciona</a></li>
                            <li><a href="#comentarios" @click="scrollToSection($event, 'comentarios')" class="inline-block py-0.5 hover:text-white transition-colors">Opiniones</a></li>
                            <li><a href="#sucursal" @click="scrollToSection($event, 'sucursal')" class="inline-block py-0.5 hover:text-white transition-colors">Sucursal</a></li>
                            <li><a href="#preguntas" @click="scrollToSection($event, 'preguntas')" class="inline-block py-0.5 hover:text-white transition-colors">Preguntas</a></li>
                            <li><a href="#contacto" @click="scrollToSection($event, 'contacto')" class="inline-block py-0.5 hover:text-white transition-colors">Contacto</a></li>
                        </ul>
                    </div>

                    <!-- App Web -->
                    <div class="col-span-1 lg:col-span-2 lg:order-4 space-y-2.5">
                        <h3 class="text-[11px] font-bold text-[#6CC5FA] uppercase tracking-wider">
                            App Web
                        </h3>
                        <ul class="space-y-1.5 text-xs text-[#D5E6F7]">
                            <template v-if="$page.props.auth?.user">
                                <li>
                                    <Link :href="route('dashboard')" class="inline-flex items-center gap-1.5 py-0.5 font-semibold text-white hover:text-[#6CC5FA] transition-colors">
                                        <span>Mi panel</span>
                                        <ArrowRight class="w-3.5 h-3.5" aria-hidden="true" />
                                    </Link>
                                </li>
                            </template>
                            <template v-else>
                                <li v-if="canRegister">
                                    <Link :href="route('register')" class="inline-block py-0.5 font-semibold text-white hover:text-[#6CC5FA] transition-colors">
                                        Crear cuenta
                                    </Link>
                                </li>
                                <li v-if="canLogin">
                                    <Link :href="route('login')" class="inline-block py-0.5 hover:text-white transition-colors">
                                        Iniciar sesión
                                    </Link>
                                </li>
                                <li>
                                    <Link :href="route('auth.portal')" class="inline-block py-0.5 hover:text-white transition-colors">
                                        Pedir en línea
                                    </Link>
                                </li>
                            </template>
                            <li>
                                <a
                                    href="https://wa.me/529991404397?text=Hola,%20quisiera%20pedir%20un%20garrafón%20de%20agua%20a%20domicilio"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-block py-0.5 text-[#7DE0DE] hover:text-white transition-colors"
                                >
                                    WhatsApp directo
                                </a>
                            </li>
                        </ul>
                    </div>

                    <!-- Planta Hocabá (tarjeta compacta en móvil, columna limpia en escritorio) -->
                    <div class="col-span-2 lg:col-span-3 lg:order-3 rounded-2xl bg-white/5 border border-white/10 p-4 lg:p-0 lg:bg-transparent lg:border-0 lg:rounded-none space-y-3">
                        <h3 class="text-[11px] font-bold text-[#6CC5FA] uppercase tracking-wider">
                            Planta Hocabá
                        </h3>
                        <ul class="grid grid-cols-2 lg:grid-cols-1 gap-2.5 text-xs text-[#D5E6F7]">
                            <li class="col-span-2 lg:col-span-1 flex items-center lg:items-start gap-2">
                                <MapPin class="w-4 h-4 text-[#6CC5FA] shrink-0 lg:mt-0.5" aria-hidden="true" />
                                <span>Calle 20 #102, Centro · Hocabá</span>
                            </li>
                            <li>
                                <a
                                    href="tel:9991404397"
                                    class="flex items-center justify-center lg:justify-start gap-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 px-3 py-2 lg:p-0 lg:bg-transparent lg:hover:bg-transparent lg:border-0 lg:rounded-none font-semibold text-white lg:text-[#D5E6F7] lg:hover:text-white tabular-nums transition-colors"
                                >
                                    <Phone class="w-3.5 h-3.5 lg:w-4 lg:h-4 text-[#6CC5FA] shrink-0" aria-hidden="true" />
                                    <span>9991 40 43 97</span>
                                </a>
                            </li>
                            <li>
                                <a
                                    href="https://maps.app.goo.gl/dxB7hkU2R1xbzGr6A"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex items-center justify-center lg:justify-start gap-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 px-3 py-2 lg:p-0 lg:bg-transparent lg:hover:bg-transparent lg:border-0 lg:rounded-none font-medium text-white lg:text-[#D5E6F7] lg:hover:text-white transition-colors"
                                >
                                    <Navigation class="w-3.5 h-3.5 lg:w-4 lg:h-4 text-[#6CC5FA] shrink-0" aria-hidden="true" />
                                    <span>Google Maps</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-3.5 text-xs text-[#A5C2E1] text-center sm:text-left">
                    <div class="order-1 sm:order-2 flex flex-wrap items-center justify-center gap-x-5 gap-y-2">
                        <button type="button" @click="openLegalModal('terms')" class="hover:text-white transition-colors cursor-pointer">
                            Términos y Condiciones
                        </button>
                        <button type="button" @click="openLegalModal('privacy')" class="hover:text-white transition-colors cursor-pointer">
                            Privacidad
                        </button>
                        <a href="#inicio" @click="scrollToSection($event, 'inicio')" class="hover:text-white transition-colors">Volver arriba</a>
                    </div>
                    <p class="order-2 sm:order-1">© {{ new Date().getFullYear() }} Puritronic Hocabá. Todos los derechos reservados.</p>
                </div>
            </div>
        </footer>

        <!-- ========================================================================= -->
        <!-- 10.5 ANUNCIO FLOTANTE PARA INSTALAR LA APP (PWA)                          -->
        <!-- ========================================================================= -->
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-y-6 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="translate-y-0 opacity-100"
            leave-to-class="translate-y-6 opacity-0"
        >
            <div
                v-if="showInstallBanner"
                role="region"
                aria-label="Instalar aplicación Puritronic"
                class="fixed bottom-4 inset-x-3 sm:left-6 sm:right-auto sm:bottom-6 sm:w-[390px] z-40"
            >
                <div class="bg-[#07377B] text-white rounded-[22px] border border-white/15 shadow-[0_16px_38px_-10px_rgba(7,55,123,0.58)] px-3.5 py-3 flex items-center gap-3">
                    <div class="w-11 h-11 flex items-center justify-center shrink-0">
                        <img
                            src="/images/puritronic-emblem.webp"
                            alt="Ícono App Puritronic Hocabá"
                            class="w-full h-full object-contain"
                        />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-[13px] sm:text-sm font-bold leading-tight text-white">
                            App Puritronic
                        </p>
                        <p class="text-[11px] sm:text-xs text-[#BFE3FF] leading-snug mt-0.5">
                            Pide agua en 1 toque
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="triggerPwaInstall"
                        class="inline-flex items-center gap-1.5 h-9 px-3.5 rounded-full bg-[#087FC4] hover:bg-[#0669A3] text-white text-xs font-bold shadow-sm transition shrink-0 cursor-pointer"
                    >
                        <Download class="w-3.5 h-3.5" aria-hidden="true" />
                        <span>Instalar</span>
                    </button>
                    <button
                        type="button"
                        @click="dismissInstallBanner"
                        aria-label="Cerrar anuncio de instalación"
                        class="w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-white/85 hover:text-white flex items-center justify-center transition shrink-0 cursor-pointer"
                    >
                        <X class="w-3.5 h-3.5" aria-hidden="true" />
                    </button>
                </div>
            </div>
        </Transition>

        <!-- Modal instructivo rápido para instalar en iPhone / Safari -->
        <div
            v-if="showIosInstallGuide"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4 bg-[#07377B]/55 backdrop-blur-[2px]"
            @click.self="showIosInstallGuide = false"
        >
            <div class="bg-white rounded-[24px] max-w-sm w-full p-5 shadow-xl border border-[#DCEAF3] space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-[#07377B] text-white flex items-center justify-center shrink-0">
                            <Smartphone class="w-4 h-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-[#07377B]">Instalar Puritronic en iPhone</h3>
                            <p class="text-[11px] text-[#5E7187]">Solo toma 2 pasos desde Safari</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="showIosInstallGuide = false"
                        class="w-8 h-8 rounded-full bg-[#EEF7FE] text-[#07377B] flex items-center justify-center cursor-pointer"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <ol class="space-y-2.5 text-xs text-[#0B2559]">
                    <li class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F4F9FD] border border-[#DCEAF3]">
                        <span class="w-5 h-5 rounded-full bg-[#087FC4] text-white font-bold flex items-center justify-center shrink-0 text-[11px]">1</span>
                        <span>Toca el botón <strong>Compartir</strong> <Share class="w-3.5 h-3.5 inline text-[#087FC4] mx-0.5" /> en la barra inferior de Safari.</span>
                    </li>
                    <li class="flex items-start gap-2.5 p-2.5 rounded-xl bg-[#F4F9FD] border border-[#DCEAF3]">
                        <span class="w-5 h-5 rounded-full bg-[#087FC4] text-white font-bold flex items-center justify-center shrink-0 text-[11px]">2</span>
                        <span>Desliza hacia abajo y elige <strong>«Agregar a inicio»</strong>, luego toca <strong>Agregar</strong>.</span>
                    </li>
                </ol>

                <button
                    type="button"
                    @click="showIosInstallGuide = false"
                    class="w-full h-10 rounded-full bg-[#07377B] hover:bg-[#052B61] text-white text-xs font-bold cursor-pointer"
                >
                    Entendido
                </button>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- 11. BOTÓN FLOTANTE DE WHATSAPP                                            -->
        <!-- ========================================================================= -->
        <div
            class="fixed right-4 sm:bottom-6 sm:right-6 z-40 transition-all duration-300"
            :class="showInstallBanner ? 'bottom-[88px]' : 'bottom-5'"
        >
            <a
                href="https://wa.me/529991404397?text=Hola,%20quisiera%20pedir%20un%20garrafón%20de%20agua%20a%20domicilio"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="Pedir por WhatsApp"
                title="Pedir por WhatsApp"
                class="group inline-flex items-center gap-2.5 cursor-pointer"
            >
                <span class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-xl bg-white border border-[#DCEAF3] shadow-[0_4px_12px_rgba(8,127,196,0.12)] text-xs font-semibold text-[#0B2559] opacity-0 translate-x-2 group-hover:opacity-100 group-hover:translate-x-0 transition-all duration-200 pointer-events-none">
                    Pedir por WhatsApp
                </span>

                <span class="flex w-14 h-14 shrink-0 items-center justify-center rounded-full bg-[#25D366] hover:bg-[#1EBE5B] text-white shadow-[0_6px_18px_rgba(37,211,102,0.32)] hover:scale-105 transition-all duration-200">
                    <svg class="w-7 h-7 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12.031 2c-5.516 0-9.969 4.453-9.969 9.969 0 1.766.469 3.484 1.344 5l-1.406 5.156 5.281-1.391c1.469.797 3.109 1.219 4.75 1.219 5.516 0 9.969-4.453 9.969-9.969S17.547 2 12.031 2zm5.813 14.125c-.25.703-1.422 1.344-1.969 1.422-.531.078-1.203.109-1.938-.125-.453-.141-1.031-.328-1.766-.656-3.094-1.344-5.109-4.469-5.266-4.672-.156-.203-1.266-1.688-1.266-3.219 0-1.531.797-2.281 1.078-2.594.281-.313.609-.391.813-.391.203 0 .406 0 .578.016.188.016.438-.078.688.531.25.609.859 2.094.938 2.25.078.156.125.344.031.547-.094.203-.156.344-.313.531-.156.188-.328.406-.469.547-.156.156-.328.328-.141.641.188.313.844 1.391 1.813 2.25 1.25 1.109 2.297 1.453 2.609 1.609.313.156.5.125.688-.078.188-.203.797-.938 1.016-1.25.219-.313.438-.266.734-.156.297.109 1.891.891 2.219 1.047.328.156.547.234.625.359.078.125.078.734-.172 1.438z"/>
                    </svg>
                </span>
            </a>
        </div>

        <LegalPolicyModal
            :show="showLegalModal"
            v-model:active-tab="legalModalTab"
            @close="showLegalModal = false"
        />
    </div>
</template>

<style scoped>
.landing-puritronic {
    font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
    overflow-x: clip;
}

.no-scrollbar {
    scrollbar-width: none;
    -ms-overflow-style: none;
}

.no-scrollbar::-webkit-scrollbar {
    display: none;
}

@keyframes heroFadeUp {
    from {
        opacity: 0;
        transform: translateY(16px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes heroPhotoIn {
    from {
        opacity: 0;
        transform: translateY(14px) scale(0.985);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.hero-anim-1 {
    animation: heroFadeUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.hero-anim-2 {
    animation: heroFadeUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) 70ms both;
}

.hero-anim-3 {
    animation: heroFadeUp 0.6s cubic-bezier(0.22, 1, 0.36, 1) 140ms both;
}

.hero-anim-4 {
    animation: heroFadeUp 0.65s cubic-bezier(0.22, 1, 0.36, 1) 220ms both;
}

.hero-anim-photo {
    animation: heroPhotoIn 0.7s cubic-bezier(0.22, 1, 0.36, 1) 90ms both;
}

.landing-reveal {
    transition: opacity 0.6s cubic-bezier(0.22, 1, 0.36, 1), transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}

.landing-reveal.reveal-ready {
    opacity: 0;
    transform: translateY(20px);
}

.landing-reveal.is-visible {
    opacity: 1;
    transform: translateY(0);
}

.landing-reveal-delay-1 {
    transition-delay: 90ms;
}

.landing-reveal-delay-2 {
    transition-delay: 180ms;
}

.landing-reveal-delay-3 {
    transition-delay: 270ms;
}

@media (prefers-reduced-motion: reduce) {
    .hero-anim-1,
    .hero-anim-2,
    .hero-anim-3,
    .hero-anim-4,
    .hero-anim-photo {
        animation: none !important;
    }

    .landing-reveal,
    .landing-reveal.reveal-ready,
    .landing-reveal.is-visible {
        opacity: 1 !important;
        transform: none !important;
        transition: none !important;
    }
}
</style>
