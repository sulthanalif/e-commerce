<script setup lang="ts">
import BotGuard from '@/components/BotGuard.vue';
import ChatDrawer from '@/components/frontend/ChatDrawer.vue';
import CheckinPopup from '@/components/frontend/CheckinPopup.vue';
import WhatsAppWidget from '@/components/frontend/WhatsAppWidget.vue';
import { useCart } from '@/composables/useCart';
import { useWhatsapp } from '@/composables/useWhatsapp';
import { useWishlist } from '@/composables/useWishlist';
import { consentBannerOpen } from '@/lib/analytics';
import { NAV_STYLE_DEFAULT, type NavStyle, navStyleVars } from '@/lib/navStyle';
import { socialIconClass } from '@/lib/utils';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

const { totalItems: cartCount, syncFromStorage: syncCart } = useCart();
const { totalItems: wishlistCount, syncFromStorage: syncWishlist } =
    useWishlist();

const page = usePage();
const gtmId = computed(() => (page.props as any).gtmId as string | null);
const { waLink } = useWhatsapp();
const openConsent = () => (consentBannerOpen.value = true);

const siteHeader = computed(
    () =>
        (page.props as any).siteHeader as {
            number?: string;
            email?: string;
            day_open?: string;
            hot_sale?: Array<{ icon?: string; title: string; value: string }>;
            navbar_style?: NavStyle | null;
            navbar?: Array<{
                title: string;
                link: string;
                is_sale?: boolean;
                is_highlight?: boolean;
                sections?: Array<{
                    label: string;
                    cols?: number;
                    items: Array<{
                        icon: string;
                        title: string;
                        desc: string;
                        link: string;
                    }>;
                }>;
            }>;
        } | null,
);

const footerBrands = computed(
    () =>
        ((page.props as any).footerBrands as {
            name: string;
            slug: string;
            logo: string | null;
        }[]) ?? [],
);

const siteFooter = computed(
    () =>
        (page.props as any).siteFooter as {
            logo?: string;
            description?: string;
            phone?: string;
            email?: string;
            opening_hours?: string;
            address?: string;
            social_links?: { icon: string; link: string }[];
            menu_columns?: {
                title: string;
                links: {
                    label: string;
                    url: string;
                    is_highlighted: boolean;
                }[];
            }[];
            copyright?: string;
            policy_links?: { label: string; url: string }[];
        } | null,
);

const siteLogo = computed(() => (page.props as any).logo as string | null);

// ─── Active nav link ──────────────────────────────────────────────────────────
const isNavActive = (href: string): boolean => {
    try {
        const target = new URL(href, window.location.origin);
        const current = new URL(page.url, window.location.origin);
        return target.pathname === current.pathname;
    } catch {
        return false;
    }
};

// ─── Navbar Search ────────────────────────────────────────────────────────────
const navSearchQuery = ref('');
const mobileSearchQuery = ref('');

const submitSearch = (query: string) => {
    const q = query.trim();
    if (!q) return;
    router.get(route('shop'), { q }, { preserveState: false });
};

const onNavSearchKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Enter') submitSearch(navSearchQuery.value);
};

// ─── Overlay pencarian ────────────────────────────────────────
const searchOpen = ref(false);
const searchInput = ref<HTMLInputElement | null>(null);

const openSearch = () => {
    searchOpen.value = true;
    // Fokus setelah elemennya benar-benar ada di DOM, supaya keyboard mobile
    // langsung terbuka dan pengguna bisa mengetik tanpa ketukan tambahan.
    nextTick(() => searchInput.value?.focus());
};

const closeSearch = () => {
    searchOpen.value = false;
    navSearchQuery.value = '';
};

const onSearchOverlayKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Escape') closeSearch();
};

// Pintasan keyboard: "/" atau Ctrl/Cmd+K, kebiasaan umum di situs katalog.
// Diabaikan saat pengguna sedang mengetik di input lain.
const onGlobalSearchShortcut = (e: KeyboardEvent) => {
    const el = e.target as HTMLElement | null;
    const sedangMengetik =
        !!el &&
        (el.tagName === 'INPUT' ||
            el.tagName === 'TEXTAREA' ||
            el.isContentEditable);
    if (sedangMengetik) return;

    if (e.key === '/' || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
        e.preventDefault();
        openSearch();
    }
};

const onMobileSearchKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Enter') submitSearch(mobileSearchQuery.value);
};

interface FaqItem {
    question: string;
    answer: string;
}

const helpSupport = computed(
    () =>
        (page.props as any).helpSupport as {
            hero_title?: string;
            hero_subtitle?: string;
            is_team_online?: boolean;
            is_currently_online?: boolean;
            open_time?: string;
            close_time?: string;
            online_label?: string;
            whatsapp_number?: string;
            whatsapp_message?: string;
            whatsapp_cta_label?: string;
            whatsapp_cta_desc?: string;
            phone_number?: string;
            email_address?: string;
            faq?: FaqItem[];
            footer_text?: string;
        } | null,
);

const defaultFaqs: FaqItem[] = [
    {
        question: 'Berapa lama estimasi pengiriman?',
        answer: 'Estimasi pengiriman 2–5 hari kerja untuk area Jakarta, dan 3–7 hari kerja untuk luar Jakarta.',
    },
    {
        question: 'Apakah barang bergaransi resmi?',
        answer: 'Ya, semua produk yang kami jual bergaransi resmi dari distributor atau produsen bersangkutan.',
    },
    {
        question: 'Bagaimana cara cek status pesanan?',
        answer: 'Kamu bisa cek status pesanan melalui halaman Lacak Pesanan menggunakan nomor order.',
    },
    {
        question: 'Apakah bisa COD?',
        answer: 'Saat ini kami belum menyediakan layanan COD. Pembayaran melalui transfer bank atau dompet digital.',
    },
    {
        question: 'Apakah ada garansi retur?',
        answer: 'Produk dapat diretur dalam 7 hari jika terdapat kerusakan dari pabrik atau tidak sesuai pesanan.',
    },
];

const faqItems = computed((): FaqItem[] => {
    const raw = helpSupport.value?.faq;
    if (!raw?.length) return defaultFaqs;
    return raw.map((item) =>
        typeof item === 'string'
            ? { question: item as string, answer: '' }
            : item,
    );
});

const openFaqIndex = ref<number | null>(null);
const toggleFaq = (i: number) => {
    openFaqIndex.value = openFaqIndex.value === i ? null : i;
};

const removeBootstrapArtifacts = () => {
    document
        .querySelectorAll('.offcanvas-backdrop')
        .forEach((el) => el.remove());
    // Drawer-nya sendiri juga ditutup. Kalau hanya backdrop yang dibuang,
    // panelnya bisa tertinggal dalam keadaan terbuka di halaman berikutnya.
    document
        .querySelectorAll('.offcanvas.show')
        .forEach((el) => el.classList.remove('show'));
    document.body.classList.remove('overflow-hidden', 'modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');
};

// Navigasi SPA — hanya untuk sesama halaman frontend (LandingLayout)
const navigateFromDrawer = (url: string, drawerId: string) => {
    const el = document.getElementById(drawerId);
    if (el) {
        el.style.transition = 'none';
        el.classList.remove('show');
    }
    removeBootstrapArtifacts();
    router.visit(url);
};

// Hard reload — untuk pindah ke halaman admin/auth (Tailwind/shadcn, beda layout)
const hardNavigateFromDrawer = (url: string, drawerId: string) => {
    const el = document.getElementById(drawerId);
    if (el) {
        el.style.transition = 'none';
        el.classList.remove('show');
    }
    removeBootstrapArtifacts();
    window.location.href = url;
};

// Nomor & pesan diatur admin di Settings -> Profil Toko (lihat useWhatsapp).
const helpWaLink = computed(() => waLink());

const navVariant = computed(() => siteHeader.value?.navbar_style?.variant ?? NAV_STYLE_DEFAULT.variant);
const navVars = computed(() => navStyleVars(siteHeader.value?.navbar_style));

// Chat admin: staf (admin/sales) membalas dari panel admin, jadi drawer pelanggan tidak dipasang.
// Guest tetap dapat drawer-nya: form chat tamu, atau ajakan login + WhatsApp kalau chat tamu mati.
const chatProp = computed(
    () => (page.props as any).chat as { staff: boolean; count: number } | null,
);
const showChat = computed(
    () => (page.props as any).chatEnabled && !chatProp.value?.staff,
);
const chatUnread = ref(chatProp.value?.staff ? 0 : (chatProp.value?.count ?? 0));

const authUser = computed(
    () =>
        (page.props as any).auth?.user as {
            id: string;
            name: string;
            email: string;
        } | null,
);
const authRole = computed(
    () => (page.props as any).auth?.roleName as string | null,
);
const isStaff = computed(
    () =>
        !!authRole.value &&
        !['user', 'affiliate', 'sales'].includes(authRole.value),
);
const isAffiliate = computed(() => authRole.value === 'affiliate');
const isSales = computed(() => authRole.value === 'sales');

const userInitials = computed(() => {
    const name = authUser.value?.name ?? '';
    return name
        .split(' ')
        .slice(0, 2)
        .map((w: string) => w[0])
        .join('')
        .toUpperCase();
});

interface ToastItem {
    id: string;
    message: string;
    type: 'success' | 'error';
}
const toasts = ref<ToastItem[]>([]);
let _toastId = 0;

const addToast = (message: string, type: ToastItem['type'] = 'success') => {
    const id = ++_toastId;
    toasts.value.push({ id, message, type });
    setTimeout(() => {
        toasts.value = toasts.value.filter((t) => t.id !== id);
    }, 4000);
};
const removeToast = (id: string) => {
    toasts.value = toasts.value.filter((t) => t.id !== id);
};

watch(
    () => (page.props as any).flash?.success,
    (msg: string | null) => {
        if (msg) addToast(msg, 'success');
    },
    { immediate: true },
);
watch(
    () => (page.props as any).flash?.error,
    (msg: string | null) => {
        if (msg) addToast(msg, 'error');
    },
    { immediate: true },
);

const loginTab = ref<'masuk' | 'daftar'>('masuk');

/** Indeks menu di drawer mobile yang submenu-nya sedang terbuka (akordeon, satu per waktu). */
const openMobileNav = ref<number | null>(null);

const loginForm = useForm({ email: '', password: '' });
const registerForm = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const closeDrawerInstantly = (drawerId: string) => {
    const el = document.getElementById(drawerId);
    if (el) {
        el.style.transition = 'none';
        el.classList.remove('show');
        requestAnimationFrame(() => el.style.removeProperty('transition'));
    }
    removeBootstrapArtifacts();
};

/**
 * Pindah dari satu drawer ke drawer lain.
 *
 * Jangan pasang `data-bs-toggle` dan `data-bs-dismiss` sekaligus di satu tombol:
 * Bootstrap menjalankan keduanya berbarengan, dan proses menutup drawer pertama
 * ikut membereskan backdrop milik drawer kedua yang baru saja dibuka — hasilnya
 * drawer tujuan tidak pernah benar-benar muncul. Jadi tutup dulu sampai
 * `hidden.bs.offcanvas`, baru buka yang berikutnya.
 */
/** Diisi saat Bootstrap selesai di-import (lihat onMounted). */
let bsOffcanvas: any = null;
const getOffcanvas = () => bsOffcanvas ?? (window as any).bootstrap?.Offcanvas;

const switchDrawer = (fromId: string, toId: string) => {
    const Offcanvas = getOffcanvas();
    const dari = document.getElementById(fromId);
    const tujuan = document.getElementById(toId);
    if (!Offcanvas || !tujuan) return;

    const buka = () => Offcanvas.getOrCreateInstance(tujuan).show();

    const instance = dari ? Offcanvas.getInstance(dari) : null;
    if (!instance || !dari?.classList.contains('show')) {
        buka();
        return;
    }

    let selesai = false;
    dari.addEventListener(
        'hidden.bs.offcanvas',
        () => {
            selesai = true;
            buka();
        },
        { once: true },
    );
    instance.hide();
    // Jaring pengaman kalau transitionend tidak pernah datang.
    setTimeout(() => {
        if (!selesai) buka();
    }, 400);
};

const closeDrawerSmooth = (drawerId: string) => {
    const el = document.getElementById(drawerId);
    if (!el) return;

    const Offcanvas = getOffcanvas();
    const instance = Offcanvas ? Offcanvas.getInstance(el) : null;

    if (instance) {
        let done = false;
        const onHidden = () => {
            done = true;
            removeBootstrapArtifacts();
        };
        el.addEventListener('hidden.bs.offcanvas', onHidden, { once: true });
        instance.hide();
        // Safety net: if Bootstrap's transitionend never fires, force-close
        setTimeout(() => {
            if (!done) closeDrawerInstantly(drawerId);
        }, 400);
    } else {
        // No Bootstrap instance available — fall back to instant close
        closeDrawerInstantly(drawerId);
    }
};

const loggingOut = ref(false);

// Akun customer dengan 2FA: server balas flash two_factor, kode diminta di drawer ini.
const twoFactorStep = ref(false);
const useRecoveryCode = ref(false);
const twoFactorForm = useForm({ code: '', recovery_code: '' });

const submitLogin = () => {
    loginForm.post('/login', {
        preserveState: true,
        onSuccess: (p) => {
            if ((p.props as any).flash?.two_factor) {
                twoFactorStep.value = true;
                return;
            }
            closeDrawerSmooth('jpLoginDrawer');
        },
    });
};

const submitTwoFactor = () => {
    twoFactorForm
        .transform((d) =>
            useRecoveryCode.value
                ? { recovery_code: d.recovery_code }
                : { code: d.code },
        )
        .post('/two-factor-challenge', {
            preserveState: true,
            onError: () => twoFactorForm.reset(),
        });
};

const cancelTwoFactor = () => {
    twoFactorStep.value = false;
    useRecoveryCode.value = false;
    twoFactorForm.reset();
    twoFactorForm.clearErrors();
    loginForm.reset('password');
};

const botGuard = ref<InstanceType<typeof BotGuard> | null>(null);
const submitRegister = () => {
    registerForm
        .transform((d) => ({ ...d, ...botGuard.value?.fields() }))
        .post('/register', {
            onSuccess: () => closeDrawerSmooth('jpLoginDrawer'),
            onError: () => botGuard.value?.reset(),
        });
};

const doLogout = () => {
    loggingOut.value = true;
    router.post(
        '/logout',
        {},
        {
            onSuccess: () => closeDrawerSmooth('jpLoginDrawer'),
            onFinish: () => {
                loggingOut.value = false;
            },
        },
    );
};

const TOPBAR_H = 36; // matches --jp-topbar-height: 36px

const scrollY = ref(0);
const isScrolled = ref(false);
const showBackToTop = ref(false);

// Smoothly slide the navbar up as the topbar scrolls away, then fix at top:0
const navbarStyle = computed(() => {
    const top = Math.max(0, TOPBAR_H - scrollY.value);
    return {
        position: 'fixed' as const,
        top: `${top}px`,
        left: '0',
        right: '0',
        width: '100%',
    };
});

// Menu diisi dari admin, jadi lebarnya tidak bisa ditebak lewat breakpoint.
// Jarak kiri-kanan tiap item ikut ruang yang ada (NAV_PAD_MIN..MAX). Baru kalau
// di jarak minimum pun tidak muat, item paling belakang masuk "Lainnya" (tanpa
// hamburger di desktop). Item yang disembunyikan tetap di-layout
// (visibility:hidden) supaya lebarnya bisa terus diukur.
const NAV_PAD_MIN = 6;
const NAV_PAD_MAX = 20;
const navInner = ref<HTMLElement | null>(null);
const navVisibleCount = ref(Infinity);
const navPad = ref<number | null>(null);
const navOverflow = computed(() =>
    (siteHeader.value?.navbar ?? []).slice(navVisibleCount.value),
);
const checkMenuFit = () => {
    const inner = navInner.value;
    const menu = inner?.querySelector<HTMLElement>('.jp-nav-menu');
    const more = menu?.querySelector<HTMLElement>('.jp-nav-more');
    if (!inner || !menu || !more || !menu.offsetWidth) return;
    const gapOf = (el: Element) => parseFloat(getComputedStyle(el).columnGap) || 0;
    const gap = gapOf(inner);
    const menuGap = gapOf(menu);
    const others = [...inner.children].filter((el) => el !== menu) as HTMLElement[];
    const avail = others.reduce((w, el) => w - el.offsetWidth - gap, inner.clientWidth);
    // Lebar isi tanpa padding, supaya hasilnya tidak bergantung pada padding saat ini.
    const contentOf = (li: HTMLElement) => {
        const link = li.querySelector('.jp-nav-link');
        const pad = link ? parseFloat(getComputedStyle(link).paddingLeft) : 0;
        return li.offsetWidth - pad * 2;
    };
    const content = ([...menu.children] as HTMLElement[])
        .filter((el) => el !== more)
        .map(contentOf);
    const moreContent = contentOf(more);
    const n = content.length;
    // Lebar bersih (isi + celah) kalau k item pertama tampil, plus "Lainnya" bila perlu.
    const row = (k: number) => {
        const count = k + (k < n ? 1 : 0);
        const sum = content.slice(0, k).reduce((a, b) => a + b, 0) + (k < n ? moreContent : 0);
        return { count, net: sum + menuGap * (count - 1) };
    };
    let fit = n;
    while (fit > 0) {
        const { count, net } = row(fit);
        if (net + NAV_PAD_MIN * 2 * count <= avail) break;
        fit--;
    }
    const { count, net } = row(fit);
    navVisibleCount.value = fit;
    navPad.value = Math.min(
        NAV_PAD_MAX,
        Math.max(NAV_PAD_MIN, Math.floor((avail - net) / (2 * count))),
    );
};
let navResizeObserver: ResizeObserver | null = null;

const handleScroll = () => {
    scrollY.value = window.scrollY;
    isScrolled.value = window.scrollY > TOPBAR_H;
    showBackToTop.value = window.scrollY > 300;
};

const scrollToTop = () => window.scrollTo({ top: 0, behavior: 'smooth' });

const onStorageUpdate = () => {
    syncCart();
    syncWishlist();
};

let offUnsubscribe: (() => void) | null = null;

onMounted(async () => {
    window.addEventListener('scroll', handleScroll);
    window.addEventListener('jp-cart-updated', onStorageUpdate);
    window.addEventListener('jp-wishlist-updated', onStorageUpdate);
    window.addEventListener('keydown', onGlobalSearchShortcut);

    navResizeObserver = new ResizeObserver(checkMenuFit);
    // Anak-anaknya ikut dipantau: logo menyempit setelah gambarnya termuat dan
    // item menu bisa bertambah, keduanya tanpa mengubah lebar baris.
    if (navInner.value) {
        navResizeObserver.observe(navInner.value);
        for (const el of navInner.value.children) navResizeObserver.observe(el);
    }
    document.fonts?.ready.then(checkMenuFit);

    // Didaftarkan SEBELUM `await` di bawah. Link menu di dalam drawer memakai
    // <Link> Inertia biasa tanpa penutup drawer, jadi backdrop-nya hanya
    // dibersihkan lewat event ini — kalau pendaftarannya menunggu import
    // selesai, navigasi yang terjadi lebih dulu tidak tersapu dan layar
    // tertinggal tertutup lapisan hitam yang tidak bisa diklik.
    offUnsubscribe = router.on('navigate', removeBootstrapArtifacts);

    // Sapu sisa milik halaman sebelumnya: backdrop menempel di <body>, di luar
    // root Vue, jadi ia selamat saat Inertia menukar halaman.
    removeBootstrapArtifacts();

    // eslint-disable-next-line @typescript-eslint/ban-ts-comment
    // @ts-ignore
    const bs = await import('bootstrap');
    // Bootstrap di-import sebagai modul ES, jadi TIDAK menempel ke
    // `window.bootstrap`. Kelasnya harus disimpan dari hasil import; kalau
    // tidak, semua kode yang mencari window.bootstrap diam-diam gagal.
    bsOffcanvas = (bs as any).Offcanvas ?? null;
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('jp-cart-updated', onStorageUpdate);
    window.removeEventListener('jp-wishlist-updated', onStorageUpdate);
    window.removeEventListener('keydown', onGlobalSearchShortcut);
    offUnsubscribe?.();
    navResizeObserver?.disconnect();
});
</script>

<template>
    <!-- Skip to content -->
    <a href="#jp-main-content" class="skip-to-content">Langsung ke Konten</a>

    <!-- Toast Notifications -->
    <div
        style="
            position: fixed;
            top: 1.25rem;
            right: 1.25rem;
            z-index: 99999;
            display: flex;
            flex-direction: column;
            gap: 0.625rem;
            pointer-events: none;
        "
        aria-live="polite"
        role="region"
        aria-label="Notifikasi"
    >
        <TransitionGroup name="jp-toast">
            <div
                v-for="toast in toasts"
                :key="toast.id"
                style="
                    pointer-events: all;
                    display: flex;
                    align-items: flex-start;
                    gap: 0.75rem;
                    min-width: 260px;
                    max-width: 340px;
                    border-radius: 0.75rem;
                    padding: 0.875rem 1rem;
                    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
                    backdrop-filter: blur(8px);
                "
                :style="
                    toast.type === 'success'
                        ? 'background:#f0fdf4;border:1px solid #bbf7d0;'
                        : 'background:#fff5f5;border:1px solid #fecaca;'
                "
            >
                <span style="flex-shrink: 0; margin-top: 0.05rem">
                    <i
                        v-if="toast.type === 'success'"
                        class="fa-solid fa-circle-check"
                        style="color: #22c55e; font-size: 1rem"
                    ></i>
                    <i
                        v-else
                        class="fa-solid fa-circle-xmark"
                        style="color: #ef4444; font-size: 1rem"
                    ></i>
                </span>
                <p
                    :style="
                        toast.type === 'success'
                            ? 'color:#166534;'
                            : 'color:#991b1b;'
                    "
                    style="
                        font-size: 0.85rem;
                        font-weight: 500;
                        margin: 0;
                        flex: 1;
                        line-height: 1.4;
                    "
                >
                    {{ toast.message }}
                </p>
                <button
                    type="button"
                    @click="removeToast(toast.id)"
                    :style="
                        toast.type === 'success'
                            ? 'color:#4ade80;'
                            : 'color:#f87171;'
                    "
                    style="
                        background: none;
                        border: none;
                        cursor: pointer;
                        padding: 0;
                        line-height: 1;
                        flex-shrink: 0;
                    "
                >
                    <i class="fa-solid fa-xmark" style="font-size: 0.8rem"></i>
                </button>
            </div>
        </TransitionGroup>
    </div>

    <!-- ═══════════════════════════════════════
         TOPBAR
    ═══════════════════════════════════════ -->
    <div class="jp-topbar" role="banner" aria-label="Info promo dan kontak">
        <div class="jp-container">
            <div class="jp-topbar-inner">
                <div class="jp-topbar-marquee" aria-label="Info promo">
                    <div class="jp-topbar-marquee-track" aria-hidden="true">
                        <template v-if="siteHeader?.hot_sale?.length">
                            <template
                                v-for="(item, i) in siteHeader.hot_sale"
                                :key="i"
                            >
                                <span class="jp-topbar-item">
                                    <i v-if="item.icon" :class="item.icon"></i>
                                    {{ item.title
                                    }}<template v-if="item.value">
                                        — {{ item.value }}</template
                                    >
                                </span>
                                <span class="jp-topbar-sep">|</span>
                            </template>
                            <template
                                v-for="(item, i) in siteHeader.hot_sale"
                                :key="'r' + i"
                            >
                                <span class="jp-topbar-item">
                                    <i v-if="item.icon" :class="item.icon"></i>
                                    {{ item.title
                                    }}<template v-if="item.value">
                                        — {{ item.value }}</template
                                    >
                                </span>
                                <span class="jp-topbar-sep">|</span>
                            </template>
                        </template>
                        <template v-else>
                            <span class="jp-topbar-item"
                                ><i class="fa-solid fa-bolt"></i> Gajian Sale —
                                Diskon s/d <strong>50%</strong></span
                            >
                            <span class="jp-topbar-sep">|</span>
                            <span class="jp-topbar-item"
                                ><i class="fa-solid fa-truck-fast"></i> Gratis
                                Ongkir min. <strong>Rp 500.000</strong></span
                            >
                            <span class="jp-topbar-sep">|</span>
                            <span class="jp-topbar-item"
                                ><i class="fa-solid fa-shield-halved"></i>
                                Garansi Resmi <strong>Distributor</strong></span
                            >
                            <span class="jp-topbar-sep">|</span>
                            <span class="jp-topbar-item"
                                ><i class="fa-brands fa-whatsapp"></i>
                                Konsultasi Gratis via
                                <strong>WhatsApp</strong></span
                            >
                        </template>
                    </div>
                </div>

                <div class="jp-topbar-right">
                    <span class="jp-topbar-contact">
                        <i class="fa-solid fa-phone"></i>
                        <a
                            :href="`tel:${siteHeader?.number ?? '0812-8009-7479'}`"
                            >{{ siteHeader?.number ?? '0812-8009-7479' }}</a
                        >
                    </span>
                    <span class="jp-topbar-contact">
                        <i class="fa-solid fa-envelope"></i>
                        <a
                            :href="`mailto:${siteHeader?.email ?? 'info@jayapc.com'}`"
                            >{{ siteHeader?.email ?? 'info@jayapc.com' }}</a
                        >
                    </span>
                    <span class="jp-topbar-contact d-none d-lg-inline-flex">
                        <i class="fa-regular fa-clock"></i>
                        {{
                            siteHeader?.day_open ??
                            'Senin–Sabtu 09.00–18.00 WIB'
                        }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════
         NAVBAR
    ═══════════════════════════════════════ -->
    <nav
        :class="['jp-navbar', { scrolled: isScrolled }]"
        :style="[navbarStyle, navVars]"
        :data-nav-style="navVariant"
        role="navigation"
        aria-label="Navigasi utama"
        id="jpNavbar"
    >
        <div class="jp-container">
            <div ref="navInner" class="jp-navbar-inner">
                <Link
                    href="/"
                    class="jp-navbar-brand"
                    aria-label="Jaya PC — Halaman Utama"
                >
                    <img
                        :src="
                            siteLogo ??
                            '/images/logo.png'
                        "
                        alt="Jaya PC Logo"
                        width="120"
                        height="36"
                        loading="eager"
                    />
                </Link>

                <ul
                    class="jp-nav-menu"
                    role="menubar"
                    aria-label="Menu utama"
                    :style="navPad === null ? undefined : { '--jp-nav-pad': `${navPad}px` }"
                >
                    <template v-if="siteHeader?.navbar?.length">
                        <li
                            v-for="(nav, navIdx) in siteHeader.navbar"
                            :key="nav.title"
                            :class="[
                                'jp-nav-item',
                                { 'is-overflow': navIdx >= navVisibleCount },
                            ]"
                            role="none"
                        >
                            <template v-if="nav.sections?.length">
                                <Link
                                    :href="nav.link"
                                    class="jp-nav-link"
                                    :class="{ highlight: nav.is_highlight }"
                                    role="menuitem"
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                >
                                    {{ nav.title }}
                                    <i class="fa-solid fa-chevron-down"></i>
                                </Link>
                                <div class="jp-mega-dropdown" role="menu">
                                    <template
                                        v-for="(section, sIdx) in nav.sections"
                                        :key="sIdx"
                                    >
                                        <div
                                            v-if="sIdx > 0"
                                            class="jp-mega-divider"
                                        ></div>
                                        <div
                                            v-if="section.label"
                                            class="jp-mega-label"
                                        >
                                            {{ section.label }}
                                        </div>
                                        <div
                                            class="jp-mega-dropdown-grid"
                                            :class="{
                                                'cols-3': section.cols === 3,
                                            }"
                                        >
                                            <Link
                                                v-for="item in section.items"
                                                :key="item.title"
                                                :href="item.link"
                                                class="jp-mega-item"
                                                role="menuitem"
                                            >
                                                <div class="jp-mega-item-icon">
                                                    <i
                                                        v-if="
                                                            item.icon?.startsWith(
                                                                'fa-',
                                                            )
                                                        "
                                                        :class="item.icon"
                                                    ></i>
                                                    <i
                                                        v-else
                                                        :class="item.icon"
                                                    ></i>
                                                </div>
                                                <div>
                                                    <div
                                                        class="jp-mega-item-title"
                                                    >
                                                        {{ item.title }}
                                                    </div>
                                                    <div
                                                        class="jp-mega-item-desc"
                                                    >
                                                        {{ item.desc }}
                                                    </div>
                                                </div>
                                            </Link>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <Link
                                v-else
                                :href="nav.link"
                                :class="[
                                    'jp-nav-link',
                                    {
                                        sale: nav.is_sale,
                                        highlight: nav.is_highlight,
                                        active:
                                            !nav.is_sale &&
                                            isNavActive(nav.link),
                                    },
                                ]"
                                role="menuitem"
                            >
                                <i
                                    v-if="nav.is_sale"
                                    class="fa-solid fa-fire"
                                ></i>
                                {{ nav.title }}
                            </Link>
                        </li>
                        <li
                            :class="[
                                'jp-nav-item jp-nav-more',
                                { 'is-overflow': !navOverflow.length },
                            ]"
                            role="none"
                        >
                            <button
                                type="button"
                                class="jp-nav-link"
                                role="menuitem"
                                aria-haspopup="true"
                            >
                                Lainnya
                                <i class="fa-solid fa-chevron-down"></i>
                            </button>
                            <div class="jp-mega-dropdown jp-more-dropdown" role="menu">
                                <Link
                                    v-for="nav in navOverflow"
                                    :key="nav.title"
                                    :href="nav.link"
                                    class="jp-mega-item jp-mega-item-title"
                                    :class="{ highlight: nav.is_highlight }"
                                    role="menuitem"
                                >
                                    {{ nav.title }}
                                </Link>
                            </div>
                        </li>
                    </template>
                    <template v-else>
                        <li class="jp-nav-item" role="none">
                            <Link
                                href="/shop?cat=gaming"
                                :class="[
                                    'jp-nav-link',
                                    { active: isNavActive('/shop') },
                                ]"
                                role="menuitem"
                                aria-haspopup="true"
                                aria-expanded="false"
                                >Gaming PC
                                <i class="fa-solid fa-chevron-down"></i
                            ></Link>
                        </li>
                        <li class="jp-nav-item" role="none">
                            <Link
                                href="/shop?cat=prebuilt"
                                :class="[
                                    'jp-nav-link',
                                    { active: isNavActive('/shop') },
                                ]"
                                role="menuitem"
                                aria-haspopup="true"
                                aria-expanded="false"
                                >Pre-Built PC
                                <i class="fa-solid fa-chevron-down"></i
                            ></Link>
                        </li>
                        <li class="jp-nav-item" role="none">
                            <Link
                                href="/shop?cat=office"
                                :class="[
                                    'jp-nav-link',
                                    { active: isNavActive('/shop') },
                                ]"
                                role="menuitem"
                                aria-haspopup="true"
                                aria-expanded="false"
                                >Office &amp; Kerja
                                <i class="fa-solid fa-chevron-down"></i
                            ></Link>
                        </li>
                        <li class="jp-nav-item" role="none">
                            <Link
                                href="/shop?cat=aksesoris"
                                :class="[
                                    'jp-nav-link',
                                    { active: isNavActive('/shop') },
                                ]"
                                role="menuitem"
                                aria-haspopup="true"
                                aria-expanded="false"
                                >Aksesoris
                                <i class="fa-solid fa-chevron-down"></i
                            ></Link>
                        </li>
                        <li class="jp-nav-item" role="none">
                            <Link
                                href="/shop?filter=sale"
                                class="jp-nav-link sale"
                                role="menuitem"
                                ><i class="fa-solid fa-fire"></i> On Sale</Link
                            >
                        </li>
                        <li class="jp-nav-item" role="none">
                            <Link
                                href="/blog"
                                :class="[
                                    'jp-nav-link',
                                    { active: isNavActive('/blog') },
                                ]"
                                role="menuitem"
                                >Blog</Link
                            >
                        </li>
                    </template>
                </ul>

                <!-- Actions -->
                <div class="jp-navbar-actions" aria-label="Aksi pengguna">
                    <!-- Search: tombol pemicu, kolomnya muncul sebagai overlay.
                         Ditaruh di dalam kelompok aksi supaya tidak menggantung
                         sendirian di antara menu dan ikon lain. -->
                    <button
                        type="button"
                        class="jp-nav-icon-btn jp-search-trigger"
                        aria-label="Cari produk"
                        :aria-expanded="searchOpen"
                        aria-haspopup="dialog"
                        @click="openSearch"
                    >
                        <i
                            class="fa-solid fa-magnifying-glass"
                            aria-hidden="true"
                        ></i>
                    </button>
                    <!-- Cari, Akun, Keranjang saja. Lacak Pesanan, Wishlist, dan
                         Pusat Bantuan ada di drawer Akun (dan drawer hamburger di
                         bawah 1200px); chat lewat tombol melayang. -->
                    <button
                        class="jp-nav-icon-btn"
                        type="button"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#jpLoginDrawer"
                        aria-controls="jpLoginDrawer"
                        title="Akun Saya"
                        aria-label="Login ke akun"
                    >
                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                    </button>
                    <Link
                        href="/cart"
                        class="jp-nav-icon-btn"
                        title="Keranjang Belanja"
                        aria-label="Keranjang belanja"
                    >
                        <i
                            class="fa-solid fa-bag-shopping"
                            aria-hidden="true"
                        ></i>
                        <span v-if="cartCount > 0" class="jp-nav-badge">{{
                            cartCount
                        }}</span>
                    </Link>
                    <Link
                        href="/pc-builder"
                        class="jp-btn-rakit"
                        aria-label="Rakit PC sekarang"
                    >
                        <i
                            class="fa-solid fa-screwdriver-wrench"
                            aria-hidden="true"
                        ></i>
                        Rakit PC
                    </Link>
                    <button
                        class="jp-nav-icon-btn d-xl-none"
                        type="button"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#jpMobileMenu"
                        aria-controls="jpMobileMenu"
                        aria-label="Buka menu navigasi"
                    >
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- ═══════════════════════════════════════
         MOBILE OFFCANVAS
    ═══════════════════════════════════════ -->
    <div
        class="offcanvas offcanvas-start"
        tabindex="-1"
        id="jpMobileMenu"
        aria-labelledby="jpMobileMenuLabel"
        style="width: 300px; max-width: 90vw"
        :style="navVars"
        :data-nav-style="navVariant"
    >
        <div
            class="offcanvas-header"
            style="
                border-bottom: 1px solid var(--jp-border-color);
                padding: 1rem 1.25rem;
            "
        >
            <Link href="/" id="jpMobileMenuLabel">
                <img
                    :src="
                        siteLogo ??
                        '/images/logo.png'
                    "
                    alt="Jaya PC"
                    height="32"
                />
            </Link>
            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="offcanvas"
                aria-label="Tutup menu"
            ></button>
        </div>
        <div class="offcanvas-body" style="padding: 0">
            <div
                style="
                    padding: 1rem 1.25rem;
                    border-bottom: 1px solid var(--jp-border-color);
                "
            >
                <div class="jp-search-wrap" style="position: relative">
                    <i
                        class="fa-solid fa-magnifying-glass jp-navbar-search-icon"
                        aria-hidden="true"
                        style="cursor: pointer"
                        @click="submitSearch(mobileSearchQuery)"
                    ></i>
                    <input
                        type="search"
                        class="jp-form-control"
                        placeholder="Cari produk..."
                        aria-label="Cari produk"
                        style="padding-left: 2.5rem"
                        v-model="mobileSearchQuery"
                        @keydown="onMobileSearchKeydown"
                    />
                </div>
            </div>
            <ul class="jp-mobile-nav list-unstyled mb-0">
                <template v-if="siteHeader?.navbar?.length">
                    <li
                        v-for="(nav, nIdx) in siteHeader.navbar"
                        :key="nav.title"
                        class="jp-mobile-nav-item"
                    >
                        <!-- Desktop membuka submenu lewat hover; di layar sentuh pakai akordeon. -->
                        <template v-if="nav.sections?.length">
                            <button
                                type="button"
                                class="jp-mobile-nav-link jp-mobile-nav-toggle"
                                :class="{
                                    open: openMobileNav === nIdx,
                                    highlight: nav.is_highlight,
                                }"
                                :aria-expanded="openMobileNav === nIdx"
                                :aria-controls="`jp-mobile-sub-${nIdx}`"
                                @click="
                                    openMobileNav =
                                        openMobileNav === nIdx ? null : nIdx
                                "
                            >
                                {{ nav.title }}
                                <i
                                    class="fa-solid fa-chevron-down"
                                    aria-hidden="true"
                                ></i>
                            </button>
                            <ul
                                :id="`jp-mobile-sub-${nIdx}`"
                                class="jp-mobile-submenu list-unstyled mb-0"
                                :style="{
                                    display:
                                        openMobileNav === nIdx
                                            ? 'block'
                                            : 'none',
                                }"
                            >
                                <li>
                                    <Link
                                        :href="nav.link"
                                        class="jp-mobile-nav-link jp-mobile-subnav-link jp-mobile-subnav-all"
                                    >
                                        Lihat semua {{ nav.title }}
                                    </Link>
                                </li>
                                <template
                                    v-for="(section, sIdx) in nav.sections"
                                    :key="sIdx"
                                >
                                    <li
                                        v-if="section.label"
                                        class="jp-mobile-sub-label"
                                    >
                                        {{ section.label }}
                                    </li>
                                    <li
                                        v-for="item in section.items"
                                        :key="item.title"
                                    >
                                        <Link
                                            :href="item.link"
                                            class="jp-mobile-nav-link jp-mobile-subnav-link"
                                        >
                                            <i
                                                v-if="item.icon"
                                                :class="item.icon"
                                                class="jp-mobile-sub-icon"
                                                aria-hidden="true"
                                            ></i>
                                            {{ item.title }}
                                        </Link>
                                    </li>
                                </template>
                            </ul>
                        </template>
                        <Link
                            v-else
                            :href="nav.link"
                            :class="[
                                'jp-mobile-nav-link',
                                { sale: nav.is_sale, highlight: nav.is_highlight },
                            ]"
                        >
                            <i v-if="nav.is_sale" class="fa-solid fa-fire"></i>
                            {{ nav.title }}
                        </Link>
                    </li>
                </template>
                <template v-else>
                    <li class="jp-mobile-nav-item">
                        <Link href="/shop?cat=gaming" class="jp-mobile-nav-link"
                            >Gaming PC</Link
                        >
                    </li>
                    <li class="jp-mobile-nav-item">
                        <Link
                            href="/shop?cat=prebuilt"
                            class="jp-mobile-nav-link"
                            >Pre-Built PC</Link
                        >
                    </li>
                    <li class="jp-mobile-nav-item">
                        <Link href="/shop?cat=office" class="jp-mobile-nav-link"
                            >Office &amp; Kerja</Link
                        >
                    </li>
                    <li class="jp-mobile-nav-item">
                        <Link
                            href="/shop?cat=aksesoris"
                            class="jp-mobile-nav-link"
                            >Aksesoris</Link
                        >
                    </li>
                    <li class="jp-mobile-nav-item">
                        <Link
                            href="/shop?filter=sale"
                            class="jp-mobile-nav-link sale"
                            ><i class="fa-solid fa-fire"></i> On Sale</Link
                        >
                    </li>
                    <li class="jp-mobile-nav-item">
                        <Link href="/blog" class="jp-mobile-nav-link"
                            >Blog</Link
                        >
                    </li>
                </template>
                <li class="jp-mobile-nav-item">
                    <Link href="/contact" class="jp-mobile-nav-link"
                        >Kontak</Link
                    >
                </li>
            </ul>
            <div
                style="
                    padding: 1.25rem;
                    border-top: 1px solid var(--jp-border-color);
                    margin-top: 1rem;
                    display: flex;
                    flex-direction: column;
                    gap: 0.75rem;
                "
            >
                <button
                    type="button"
                    class="jp-btn jp-btn-outline-primary jp-btn-block"
                    @click="switchDrawer('jpMobileMenu', 'jpLoginDrawer')"
                >
                    <i class="fa-solid fa-user"></i>
                    {{
                        authUser
                            ? authUser.name.split(' ')[0]
                            : 'Login / Daftar'
                    }}
                </button>
                <button
                    v-if="showChat"
                    type="button"
                    class="jp-btn jp-btn-outline-primary jp-btn-block"
                    @click="switchDrawer('jpMobileMenu', 'jpChatDrawer')"
                >
                    <i class="fa-regular fa-comments"></i> Chat dengan Admin
                    <span
                        v-if="chatUnread > 0"
                        style="
                            background: var(--jp-accent);
                            color: var(--jp-gray-900);
                            border-radius: 9999px;
                            padding: 0 0.45rem;
                            font-size: 0.7rem;
                            font-weight: 700;
                            margin-left: 0.25rem;
                        "
                        >{{ chatUnread }}</span
                    >
                </button>
                <button
                    type="button"
                    class="jp-btn jp-btn-outline-primary jp-btn-block"
                    @click="switchDrawer('jpMobileMenu', 'jpHelpDrawer')"
                >
                    <i class="fa-regular fa-circle-question"></i> Pusat Bantuan
                </button>
                <Link
                    href="/wishlist"
                    class="jp-btn jp-btn-outline-primary jp-btn-block"
                >
                    <i class="fa-regular fa-heart"></i> Wishlist
                    <span
                        v-if="wishlistCount > 0"
                        style="
                            background: var(--jp-accent);
                            color: var(--jp-gray-900);
                            border-radius: 9999px;
                            padding: 0 0.45rem;
                            font-size: 0.7rem;
                            font-weight: 700;
                            margin-left: 0.25rem;
                        "
                        >{{ wishlistCount }}</span
                    >
                </Link>
                <Link
                    href="/track-order"
                    class="jp-btn jp-btn-outline-primary jp-btn-block"
                >
                    <i class="fa-solid fa-truck-fast"></i> Lacak Pesanan
                </Link>
                <Link
                    href="/pc-builder"
                    class="jp-btn jp-btn-accent jp-btn-block"
                >
                    <i class="fa-solid fa-screwdriver-wrench"></i> Rakit PC
                    Sekarang
                </Link>
                <a
                    :href="waLink()"
                    class="jp-btn jp-btn-wa jp-btn-block"
                    target="_blank"
                    rel="noopener"
                >
                    <i class="fa-brands fa-whatsapp"></i> Konsultasi via
                    WhatsApp
                </a>
            </div>
        </div>
    </div>

    <ChatDrawer
        v-if="showChat"
        v-model:unread="chatUnread"
        @login="switchDrawer('jpChatDrawer', 'jpLoginDrawer')"
    />

    <!-- ═══════════════════════════════════════
         HELP & SUPPORT DRAWER
    ═══════════════════════════════════════ -->
    <div
        class="offcanvas offcanvas-end"
        tabindex="-1"
        id="jpHelpDrawer"
        aria-labelledby="jpHelpDrawerLabel"
        style="width: 360px; max-width: 95vw"
    >
        <div
            class="offcanvas-header"
            style="border-bottom: 1px solid #e5e7eb; padding: 1rem 1.25rem"
        >
            <h5
                class="offcanvas-title fw-semibold"
                id="jpHelpDrawerLabel"
                style="font-size: 0.95rem; color: #111827"
            >
                <i
                    class="fa-regular fa-circle-question me-2"
                    style="color: var(--jp-accent, #0ea5e9)"
                ></i>
                Help &amp; Support
            </h5>
            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="offcanvas"
                aria-label="Tutup"
            ></button>
        </div>
        <div
            class="offcanvas-body"
            style="padding: 0; overflow-y: auto; background: #f9fafb"
        >
            <!-- Hero Card -->
            <div
                style="
                    margin: 1rem;
                    border-radius: 0.75rem;
                    overflow: hidden;
                    background: linear-gradient(
                        135deg,
                        #0ea5e9 0%,
                        #0284c7 100%
                    );
                    padding: 1.25rem;
                "
            >
                <p
                    style="
                        font-size: 1rem;
                        font-weight: 700;
                        margin-bottom: 0.25rem;
                        line-height: 1.3;
                        color: #fff !important;
                    "
                >
                    {{ helpSupport?.hero_title ?? 'Ada yang bisa kami bantu?' }}
                </p>
                <p
                    style="
                        font-size: 0.8rem;
                        margin-bottom: 0.75rem;
                        line-height: 1.4;
                        color: rgba(255, 255, 255, 0.88) !important;
                    "
                >
                    {{
                        helpSupport?.hero_subtitle ??
                        'Tim Jaya PC siap membantu Senin–Sabtu, 09.00–18.00 WIB'
                    }}
                </p>
                <div
                    style="
                        display: flex;
                        align-items: center;
                        gap: 0.5rem;
                        flex-wrap: wrap;
                    "
                >
                    <!-- Status: online / offline dari server -->
                    <span
                        v-if="helpSupport?.is_currently_online"
                        style="
                            display: inline-flex;
                            align-items: center;
                            gap: 0.4rem;
                            background: rgba(255, 255, 255, 0.18);
                            border-radius: 9999px;
                            padding: 0.25rem 0.75rem;
                            font-size: 0.72rem;
                            font-weight: 600;
                            color: #fff !important;
                        "
                    >
                        <span
                            style="
                                width: 7px;
                                height: 7px;
                                border-radius: 50%;
                                background: #4ade80;
                                flex-shrink: 0;
                                box-shadow: 0 0 0 2px rgba(74, 222, 128, 0.35);
                            "
                        ></span>
                        {{ helpSupport?.online_label ?? 'Admin online' }}
                    </span>
                    <span
                        v-else
                        style="
                            display: inline-flex;
                            align-items: center;
                            gap: 0.4rem;
                            background: rgba(239, 68, 68, 0.25);
                            border-radius: 9999px;
                            padding: 0.25rem 0.75rem;
                            font-size: 0.72rem;
                            font-weight: 600;
                            color: #fff !important;
                        "
                    >
                        <span
                            style="
                                width: 7px;
                                height: 7px;
                                border-radius: 50%;
                                background: #f87171;
                                flex-shrink: 0;
                                box-shadow: 0 0 0 2px rgba(248, 113, 113, 0.35);
                            "
                        ></span>
                        Admin offline
                    </span>
                    <!-- Jam operasional -->
                    <span
                        v-if="helpSupport?.open_time && helpSupport?.close_time"
                        style="
                            display: inline-flex;
                            align-items: center;
                            gap: 0.3rem;
                            background: rgba(255, 255, 255, 0.12);
                            border-radius: 9999px;
                            padding: 0.25rem 0.65rem;
                            font-size: 0.68rem;
                            color: rgba(255, 255, 255, 0.9) !important;
                        "
                    >
                        <i
                            class="fa-regular fa-clock"
                            style="font-size: 0.6rem"
                        ></i>
                        {{ helpSupport.open_time.replace(':', '.') }}–{{
                            helpSupport.close_time.replace(':', '.')
                        }}
                        WIB
                    </span>
                    <span
                        v-else
                        style="
                            display: inline-flex;
                            align-items: center;
                            gap: 0.3rem;
                            background: rgba(255, 255, 255, 0.12);
                            border-radius: 9999px;
                            padding: 0.25rem 0.65rem;
                            font-size: 0.68rem;
                            color: rgba(255, 255, 255, 0.9) !important;
                        "
                    >
                        <i
                            class="fa-regular fa-clock"
                            style="font-size: 0.6rem"
                        ></i>
                        09.00–18.00 WIB
                    </span>
                </div>
            </div>

            <!-- Contact Buttons -->
            <div
                style="
                    padding: 0 1rem;
                    display: flex;
                    flex-direction: column;
                    gap: 0.625rem;
                "
            >
                <!-- Chat admin: jalur utama untuk pelanggan yang login -->
                <button
                    v-if="showChat"
                    type="button"
                    class="jp-help-chat-btn"
                    @click="switchDrawer('jpHelpDrawer', 'jpChatDrawer')"
                >
                    <i class="fa-regular fa-comments" aria-hidden="true"></i>
                    <span>
                        <span class="jp-help-chat-title">Chat dengan Admin</span>
                        <span class="jp-help-chat-desc">
                            {{
                                authUser
                                    ? 'Riwayat tersimpan di akunmu'
                                    : 'Masuk dulu untuk mulai chat'
                            }}
                        </span>
                    </span>
                    <span v-if="chatUnread > 0" class="jp-help-chat-count"
                        >{{ chatUnread }} baru</span
                    >
                    <i
                        v-else
                        class="fa-solid fa-chevron-right ms-auto"
                        style="font-size: 0.7rem"
                        aria-hidden="true"
                    ></i>
                </button>

                <!-- WhatsApp CTA -->
                <a
                    :href="helpWaLink"
                    target="_blank"
                    rel="noopener"
                    style="
                        display: flex;
                        align-items: center;
                        gap: 0.75rem;
                        background: #25d366;
                        color: #fff;
                        border-radius: 0.625rem;
                        padding: 0.875rem 1rem;
                        text-decoration: none;
                        transition: background 0.2s;
                    "
                    onmouseover="this.style.background = '#22c55e'"
                    onmouseout="this.style.background = '#25d366'"
                >
                    <i
                        class="fa-brands fa-whatsapp"
                        style="font-size: 1.4rem; flex-shrink: 0"
                    ></i>
                    <div>
                        <div
                            style="
                                font-size: 0.85rem;
                                font-weight: 700;
                                line-height: 1.2;
                            "
                        >
                            {{
                                helpSupport?.whatsapp_cta_label ??
                                'Chat via WhatsApp'
                            }}
                        </div>
                        <div style="font-size: 0.72rem; opacity: 0.9">
                            {{
                                helpSupport?.whatsapp_cta_desc ??
                                'Respon cepat dalam hitungan menit'
                            }}
                        </div>
                    </div>
                    <i
                        class="fa-solid fa-chevron-right ms-auto"
                        style="font-size: 0.7rem; opacity: 0.8"
                    ></i>
                </a>

                <!-- Phone -->
                <a
                    :href="`tel:${helpSupport?.phone_number ?? '0812-8897-7479'}`"
                    style="
                        display: flex;
                        align-items: center;
                        gap: 0.75rem;
                        background: #fff;
                        border: 1px solid #e5e7eb;
                        color: #374151;
                        border-radius: 0.625rem;
                        padding: 0.75rem 1rem;
                        text-decoration: none;
                        transition:
                            border-color 0.2s,
                            background 0.2s;
                    "
                    onmouseover="this.style.background = '#f3f4f6'"
                    onmouseout="this.style.background = '#fff'"
                >
                    <span
                        style="
                            width: 36px;
                            height: 36px;
                            border-radius: 50%;
                            background: #eff6ff;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            flex-shrink: 0;
                        "
                    >
                        <i
                            class="fa-solid fa-phone"
                            style="color: #3b82f6; font-size: 0.85rem"
                        ></i>
                    </span>
                    <div>
                        <div
                            style="
                                font-size: 0.72rem;
                                color: #9ca3af;
                                margin-bottom: 0.1rem;
                            "
                        >
                            Telepon
                        </div>
                        <div style="font-size: 0.85rem; font-weight: 600">
                            {{ helpSupport?.phone_number ?? '0812-8897-7479' }}
                        </div>
                    </div>
                    <i
                        class="fa-solid fa-chevron-right ms-auto"
                        style="font-size: 0.7rem; color: #d1d5db"
                    ></i>
                </a>

                <!-- Email -->
                <a
                    :href="`mailto:${helpSupport?.email_address ?? 'info@jayapc.com'}`"
                    style="
                        display: flex;
                        align-items: center;
                        gap: 0.75rem;
                        background: #fff;
                        border: 1px solid #e5e7eb;
                        color: #374151;
                        border-radius: 0.625rem;
                        padding: 0.75rem 1rem;
                        text-decoration: none;
                        transition:
                            border-color 0.2s,
                            background 0.2s;
                    "
                    onmouseover="this.style.background = '#f3f4f6'"
                    onmouseout="this.style.background = '#fff'"
                >
                    <span
                        style="
                            width: 36px;
                            height: 36px;
                            border-radius: 50%;
                            background: #fef3f2;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            flex-shrink: 0;
                        "
                    >
                        <i
                            class="fa-solid fa-envelope"
                            style="color: #ef4444; font-size: 0.85rem"
                        ></i>
                    </span>
                    <div>
                        <div
                            style="
                                font-size: 0.72rem;
                                color: #9ca3af;
                                margin-bottom: 0.1rem;
                            "
                        >
                            Email
                        </div>
                        <div style="font-size: 0.85rem; font-weight: 600">
                            {{
                                helpSupport?.email_address ?? 'info@jayapc.com'
                            }}
                        </div>
                    </div>
                    <i
                        class="fa-solid fa-chevron-right ms-auto"
                        style="font-size: 0.7rem; color: #d1d5db"
                    ></i>
                </a>
            </div>

            <!-- FAQ Accordion -->
            <div
                style="
                    margin: 1.25rem 1rem 0.5rem;
                    font-size: 0.65rem;
                    font-weight: 700;
                    letter-spacing: 0.1em;
                    text-transform: uppercase;
                    color: #9ca3af;
                "
            >
                FAQ Populer
            </div>
            <div
                style="
                    margin: 0 1rem;
                    background: #fff;
                    border: 1px solid #e5e7eb;
                    border-radius: 0.625rem;
                    overflow: hidden;
                "
            >
                <div
                    v-for="(item, i) in faqItems"
                    :key="i"
                    :style="
                        i < faqItems.length - 1
                            ? 'border-bottom:1px solid #f3f4f6;'
                            : ''
                    "
                >
                    <button
                        type="button"
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            padding: 0.75rem 1rem;
                            gap: 0.5rem;
                            background: transparent;
                            border: none;
                            cursor: pointer;
                            text-align: left;
                        "
                        @click="toggleFaq(i)"
                    >
                        <span
                            style="
                                font-size: 0.82rem;
                                color: #111827;
                                font-weight: 600;
                                line-height: 1.4;
                            "
                            >{{ item.question }}</span
                        >
                        <i
                            :class="
                                openFaqIndex === i
                                    ? 'fa-solid fa-chevron-up'
                                    : 'fa-solid fa-chevron-down'
                            "
                            style="
                                font-size: 0.65rem;
                                color: #9ca3af;
                                flex-shrink: 0;
                                transition: transform 0.2s;
                            "
                        ></i>
                    </button>
                    <div
                        v-if="openFaqIndex === i && item.answer"
                        style="
                            padding: 0.25rem 1rem 0.875rem;
                            font-size: 0.8rem;
                            color: #4b5563;
                            line-height: 1.6;
                            border-top: 1px solid #f9fafb;
                        "
                    >
                        {{ item.answer }}
                    </div>
                </div>
            </div>

            <!-- Footer text -->
            <p
                style="
                    text-align: center;
                    font-size: 0.72rem;
                    color: #9ca3af;
                    padding: 1.25rem 1rem 1.5rem;
                    margin: 0;
                "
            >
                {{
                    helpSupport?.footer_text ??
                    'Jaya PC — Garansi resmi semua produk.'
                }}
            </p>
        </div>
    </div>

    <!-- ═══════════════════════════════════════
         LOGIN / AKUN DRAWER
    ═══════════════════════════════════════ -->
    <div
        class="offcanvas offcanvas-end"
        tabindex="-1"
        id="jpLoginDrawer"
        aria-labelledby="jpLoginDrawerLabel"
        style="width: 380px; max-width: 95vw"
    >
        <!-- ── GUEST STATE ── -->
        <template v-if="!authUser">
            <div
                class="offcanvas-header"
                style="border-bottom: 1px solid #e5e7eb; padding: 1rem 1.25rem"
            >
                <h5
                    class="offcanvas-title fw-semibold"
                    id="jpLoginDrawerLabel"
                    style="font-size: 0.95rem; color: #111827"
                >
                    <i
                        class="fa-regular fa-user me-2"
                        style="color: var(--jp-accent, #0ea5e9)"
                    ></i>
                    Masuk / Daftar
                </h5>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="offcanvas"
                    aria-label="Tutup"
                ></button>
            </div>
            <div
                class="offcanvas-body"
                style="padding: 0; overflow-y: auto; background: #f9fafb"
            >
                <!-- Tab switcher -->
                <div
                    style="
                        display: flex;
                        gap: 0;
                        background: #fff;
                        border-bottom: 1px solid #e5e7eb;
                        padding: 0 1.25rem;
                    "
                >
                    <button
                        type="button"
                        :style="
                            loginTab === 'masuk'
                                ? 'border:none;background:transparent;padding:.75rem 1rem;font-size:.875rem;font-weight:700;color:var(--jp-accent,#0ea5e9);border-bottom:2px solid var(--jp-accent,#0ea5e9);cursor:pointer;'
                                : 'border:none;background:transparent;padding:.75rem 1rem;font-size:.875rem;font-weight:500;color:#6b7280;border-bottom:2px solid transparent;cursor:pointer;'
                        "
                        @click="loginTab = 'masuk'"
                    >
                        Masuk
                    </button>
                    <button
                        type="button"
                        :style="
                            loginTab === 'daftar'
                                ? 'border:none;background:transparent;padding:.75rem 1rem;font-size:.875rem;font-weight:700;color:var(--jp-accent,#0ea5e9);border-bottom:2px solid var(--jp-accent,#0ea5e9);cursor:pointer;'
                                : 'border:none;background:transparent;padding:.75rem 1rem;font-size:.875rem;font-weight:500;color:#6b7280;border-bottom:2px solid transparent;cursor:pointer;'
                        "
                        @click="loginTab = 'daftar'"
                    >
                        Daftar
                    </button>
                </div>

                <!-- Langkah 2FA (customer) -->
                <form
                    v-if="loginTab === 'masuk' && twoFactorStep"
                    @submit.prevent="submitTwoFactor"
                    style="
                        padding: 1.25rem;
                        display: flex;
                        flex-direction: column;
                        gap: 1rem;
                    "
                >
                    <div>
                        <p
                            style="
                                font-size: 0.95rem;
                                font-weight: 700;
                                color: #111827;
                                margin: 0 0 0.25rem;
                            "
                        >
                            Verifikasi 2 langkah
                        </p>
                        <p style="font-size: 0.8rem; color: #6b7280; margin: 0">
                            {{
                                useRecoveryCode
                                    ? 'Masukkan salah satu kode pemulihan yang kamu simpan.'
                                    : 'Masukkan kode 6 digit dari aplikasi authenticator di HP kamu.'
                            }}
                        </p>
                    </div>
                    <div>
                        <label
                            for="jp-2fa-code"
                            style="
                                display: block;
                                font-size: 0.8rem;
                                font-weight: 600;
                                color: #374151;
                                margin-bottom: 0.375rem;
                            "
                            >{{
                                useRecoveryCode ? 'Kode pemulihan' : 'Kode autentikasi'
                            }}</label
                        >
                        <input
                            v-if="!useRecoveryCode"
                            id="jp-2fa-code"
                            v-model="twoFactorForm.code"
                            inputmode="numeric"
                            autocomplete="one-time-code"
                            maxlength="6"
                            placeholder="123456"
                            autofocus
                            style="
                                width: 100%;
                                border: 1px solid #d1d5db;
                                border-radius: 0.5rem;
                                padding: 0.625rem 0.875rem;
                                font-size: 1.1rem;
                                letter-spacing: 0.3em;
                                text-align: center;
                                color: #111827;
                                background: #fff;
                            "
                        />
                        <input
                            v-else
                            id="jp-2fa-code"
                            v-model="twoFactorForm.recovery_code"
                            autocomplete="off"
                            autofocus
                            style="
                                width: 100%;
                                border: 1px solid #d1d5db;
                                border-radius: 0.5rem;
                                padding: 0.625rem 0.875rem;
                                font-size: 0.875rem;
                                color: #111827;
                                background: #fff;
                            "
                        />
                        <p
                            v-if="twoFactorForm.errors.code || twoFactorForm.errors.recovery_code"
                            role="alert"
                            style="
                                margin-top: 0.25rem;
                                font-size: 0.75rem;
                                color: #b91c1c;
                            "
                        >
                            {{ twoFactorForm.errors.code || twoFactorForm.errors.recovery_code }}
                        </p>
                    </div>
                    <button
                        type="submit"
                        :disabled="
                            twoFactorForm.processing ||
                            (useRecoveryCode
                                ? !twoFactorForm.recovery_code
                                : twoFactorForm.code.length < 6)
                        "
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            gap: 0.5rem;
                            background: var(--jp-accent, #0ea5e9);
                            color: #fff;
                            border: none;
                            border-radius: 0.5rem;
                            padding: 0.75rem;
                            font-size: 0.875rem;
                            font-weight: 700;
                            cursor: pointer;
                        "
                        :style="{
                            opacity: twoFactorForm.processing ? '0.75' : '1',
                        }"
                    >
                        <i
                            :class="
                                twoFactorForm.processing
                                    ? 'fa-solid fa-spinner fa-spin'
                                    : 'fa-solid fa-shield-halved'
                            "
                        ></i>
                        {{ twoFactorForm.processing ? 'Memverifikasi...' : 'Verifikasi' }}
                    </button>
                    <div
                        style="
                            display: flex;
                            justify-content: space-between;
                            gap: 0.5rem;
                            flex-wrap: wrap;
                            font-size: 0.8rem;
                        "
                    >
                        <button
                            type="button"
                            style="
                                background: none;
                                border: none;
                                color: #6b7280;
                                cursor: pointer;
                                padding: 0.5rem 0;
                            "
                            @click="cancelTwoFactor"
                        >
                            <i class="fa-solid fa-arrow-left"></i> Kembali
                        </button>
                        <button
                            type="button"
                            style="
                                background: none;
                                border: none;
                                color: var(--jp-accent, #0ea5e9);
                                font-weight: 600;
                                cursor: pointer;
                                padding: 0.5rem 0;
                            "
                            @click="
                                useRecoveryCode = !useRecoveryCode;
                                twoFactorForm.clearErrors();
                            "
                        >
                            {{
                                useRecoveryCode
                                    ? 'Pakai kode authenticator'
                                    : 'Pakai kode pemulihan'
                            }}
                        </button>
                    </div>
                </form>

                <!-- Masuk Form -->
                <form
                    v-if="loginTab === 'masuk' && !twoFactorStep"
                    @submit.prevent="submitLogin"
                    style="
                        padding: 1.25rem;
                        display: flex;
                        flex-direction: column;
                        gap: 1rem;
                    "
                >
                    <div>
                        <label
                            style="
                                display: block;
                                font-size: 0.8rem;
                                font-weight: 600;
                                color: #374151;
                                margin-bottom: 0.375rem;
                            "
                            >Email</label
                        >
                        <input
                            v-model="loginForm.email"
                            type="email"
                            autocomplete="email"
                            placeholder="email@jayapc.com"
                            style="
                                width: 100%;
                                border: 1px solid #d1d5db;
                                border-radius: 0.5rem;
                                padding: 0.625rem 0.875rem;
                                font-size: 0.875rem;
                                color: #111827;
                                background: #fff;
                                outline: none;
                                transition: border-color 0.2s;
                            "
                            onfocus="this.style.borderColor = '#0ea5e9'"
                            onblur="this.style.borderColor = '#d1d5db'"
                        />
                        <p
                            v-if="loginForm.errors.email"
                            style="
                                margin-top: 0.25rem;
                                font-size: 0.75rem;
                                color: #ef4444;
                            "
                        >
                            {{ loginForm.errors.email }}
                        </p>
                    </div>
                    <div>
                        <label
                            style="
                                display: block;
                                font-size: 0.8rem;
                                font-weight: 600;
                                color: #374151;
                                margin-bottom: 0.375rem;
                            "
                            >Password</label
                        >
                        <input
                            v-model="loginForm.password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="••••••••"
                            style="
                                width: 100%;
                                border: 1px solid #d1d5db;
                                border-radius: 0.5rem;
                                padding: 0.625rem 0.875rem;
                                font-size: 0.875rem;
                                color: #111827;
                                background: #fff;
                                outline: none;
                                transition: border-color 0.2s;
                            "
                            onfocus="this.style.borderColor = '#0ea5e9'"
                            onblur="this.style.borderColor = '#d1d5db'"
                        />
                        <p
                            v-if="loginForm.errors.password"
                            style="
                                margin-top: 0.25rem;
                                font-size: 0.75rem;
                                color: #ef4444;
                            "
                        >
                            {{ loginForm.errors.password }}
                        </p>
                    </div>
                    <div style="display: flex; justify-content: flex-end">
                        <button
                            type="button"
                            style="
                                background: none;
                                border: none;
                                cursor: pointer;
                                padding: 0;
                                font-size: 0.775rem;
                                color: var(--jp-accent, #0ea5e9);
                            "
                            @click="
                                hardNavigateFromDrawer(
                                    '/forgot-password',
                                    'jpLoginDrawer',
                                )
                            "
                        >
                            Lupa password?
                        </button>
                    </div>
                    <button
                        type="submit"
                        :disabled="loginForm.processing"
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            gap: 0.5rem;
                            background: var(--jp-accent, #0ea5e9);
                            color: #fff;
                            border: none;
                            border-radius: 0.5rem;
                            padding: 0.75rem;
                            font-size: 0.875rem;
                            font-weight: 700;
                            cursor: pointer;
                            transition: opacity 0.2s;
                        "
                        :style="{
                            opacity: loginForm.processing ? '0.75' : '1',
                        }"
                    >
                        <i
                            :class="
                                loginForm.processing
                                    ? 'fa-solid fa-spinner fa-spin'
                                    : 'fa-solid fa-right-to-bracket'
                            "
                        ></i>
                        {{ loginForm.processing ? 'Memproses...' : 'Masuk' }}
                    </button>
                    <p
                        style="
                            text-align: center;
                            font-size: 0.8rem;
                            color: #6b7280;
                        "
                    >
                        Belum punya akun?
                        <button
                            type="button"
                            @click="loginTab = 'daftar'"
                            style="
                                background: none;
                                border: none;
                                color: var(--jp-accent, #0ea5e9);
                                font-weight: 600;
                                cursor: pointer;
                                padding: 0;
                                font-size: 0.8rem;
                            "
                        >
                            Daftar sekarang
                        </button>
                    </p>
                </form>

                <!-- Daftar Form -->
                <form
                    v-if="loginTab === 'daftar'"
                    @submit.prevent="submitRegister"
                    style="
                        padding: 1.25rem;
                        display: flex;
                        flex-direction: column;
                        gap: 1rem;
                    "
                >
                    <div>
                        <label
                            style="
                                display: block;
                                font-size: 0.8rem;
                                font-weight: 600;
                                color: #374151;
                                margin-bottom: 0.375rem;
                            "
                            >Nama Lengkap</label
                        >
                        <input
                            v-model="registerForm.name"
                            type="text"
                            autocomplete="name"
                            placeholder="Nama lengkap kamu"
                            style="
                                width: 100%;
                                border: 1px solid #d1d5db;
                                border-radius: 0.5rem;
                                padding: 0.625rem 0.875rem;
                                font-size: 0.875rem;
                                color: #111827;
                                background: #fff;
                                outline: none;
                                transition: border-color 0.2s;
                            "
                            onfocus="this.style.borderColor = '#0ea5e9'"
                            onblur="this.style.borderColor = '#d1d5db'"
                        />
                        <p
                            v-if="registerForm.errors.name"
                            style="
                                margin-top: 0.25rem;
                                font-size: 0.75rem;
                                color: #ef4444;
                            "
                        >
                            {{ registerForm.errors.name }}
                        </p>
                    </div>
                    <div>
                        <label
                            style="
                                display: block;
                                font-size: 0.8rem;
                                font-weight: 600;
                                color: #374151;
                                margin-bottom: 0.375rem;
                            "
                            >Email</label
                        >
                        <input
                            v-model="registerForm.email"
                            type="email"
                            autocomplete="email"
                            placeholder="email@jayapc.com"
                            style="
                                width: 100%;
                                border: 1px solid #d1d5db;
                                border-radius: 0.5rem;
                                padding: 0.625rem 0.875rem;
                                font-size: 0.875rem;
                                color: #111827;
                                background: #fff;
                                outline: none;
                                transition: border-color 0.2s;
                            "
                            onfocus="this.style.borderColor = '#0ea5e9'"
                            onblur="this.style.borderColor = '#d1d5db'"
                        />
                        <p
                            v-if="registerForm.errors.email"
                            style="
                                margin-top: 0.25rem;
                                font-size: 0.75rem;
                                color: #ef4444;
                            "
                        >
                            {{ registerForm.errors.email }}
                        </p>
                    </div>
                    <div>
                        <label
                            style="
                                display: block;
                                font-size: 0.8rem;
                                font-weight: 600;
                                color: #374151;
                                margin-bottom: 0.375rem;
                            "
                            >Password</label
                        >
                        <input
                            v-model="registerForm.password"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Min. 8 karakter"
                            style="
                                width: 100%;
                                border: 1px solid #d1d5db;
                                border-radius: 0.5rem;
                                padding: 0.625rem 0.875rem;
                                font-size: 0.875rem;
                                color: #111827;
                                background: #fff;
                                outline: none;
                                transition: border-color 0.2s;
                            "
                            onfocus="this.style.borderColor = '#0ea5e9'"
                            onblur="this.style.borderColor = '#d1d5db'"
                        />
                        <p
                            v-if="registerForm.errors.password"
                            style="
                                margin-top: 0.25rem;
                                font-size: 0.75rem;
                                color: #ef4444;
                            "
                        >
                            {{ registerForm.errors.password }}
                        </p>
                    </div>
                    <div>
                        <label
                            style="
                                display: block;
                                font-size: 0.8rem;
                                font-weight: 600;
                                color: #374151;
                                margin-bottom: 0.375rem;
                            "
                            >Konfirmasi Password</label
                        >
                        <input
                            v-model="registerForm.password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Ulangi password"
                            style="
                                width: 100%;
                                border: 1px solid #d1d5db;
                                border-radius: 0.5rem;
                                padding: 0.625rem 0.875rem;
                                font-size: 0.875rem;
                                color: #111827;
                                background: #fff;
                                outline: none;
                                transition: border-color 0.2s;
                            "
                            onfocus="this.style.borderColor = '#0ea5e9'"
                            onblur="this.style.borderColor = '#d1d5db'"
                        />
                    </div>
                    <BotGuard ref="botGuard" />
                    <p
                        v-if="(registerForm.errors as Record<string, string>).captcha"
                        role="alert"
                        style="margin: 0; font-size: 0.75rem; color: #dc2626"
                    >
                        {{ (registerForm.errors as Record<string, string>).captcha }}
                    </p>
                    <button
                        type="submit"
                        :disabled="registerForm.processing"
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            gap: 0.5rem;
                            background: var(--jp-accent, #0ea5e9);
                            color: #fff;
                            border: none;
                            border-radius: 0.5rem;
                            padding: 0.75rem;
                            font-size: 0.875rem;
                            font-weight: 700;
                            cursor: pointer;
                            transition: opacity 0.2s;
                        "
                        :style="{
                            opacity: registerForm.processing ? '0.75' : '1',
                        }"
                    >
                        <i
                            :class="
                                registerForm.processing
                                    ? 'fa-solid fa-spinner fa-spin'
                                    : 'fa-solid fa-user-plus'
                            "
                        ></i>
                        {{
                            registerForm.processing
                                ? 'Membuat akun...'
                                : 'Buat Akun'
                        }}
                    </button>
                    <p
                        style="
                            text-align: center;
                            font-size: 0.8rem;
                            color: #6b7280;
                        "
                    >
                        Sudah punya akun?
                        <button
                            type="button"
                            @click="loginTab = 'masuk'"
                            style="
                                background: none;
                                border: none;
                                color: var(--jp-accent, #0ea5e9);
                                font-weight: 600;
                                cursor: pointer;
                                padding: 0;
                                font-size: 0.8rem;
                            "
                        >
                            Masuk di sini
                        </button>
                    </p>
                </form>

                <nav class="jp-drawer-quick" aria-label="Tanpa login">
                    <button
                        type="button"
                        @click="navigateFromDrawer(route('track-order'), 'jpLoginDrawer')"
                    >
                        <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                        Lacak Pesanan
                    </button>
                    <button
                        type="button"
                        @click="navigateFromDrawer(route('wishlist'), 'jpLoginDrawer')"
                    >
                        <i class="fa-regular fa-heart" aria-hidden="true"></i>
                        Wishlist
                        <span v-if="wishlistCount > 0" class="jp-drawer-quick-count">{{ wishlistCount }}</span>
                    </button>
                    <button
                        type="button"
                        @click="switchDrawer('jpLoginDrawer', 'jpHelpDrawer')"
                    >
                        <i class="fa-regular fa-circle-question" aria-hidden="true"></i>
                        Pusat Bantuan
                    </button>
                </nav>

                <!-- Affiliate promo -->
                <div
                    style="
                        margin: 0 1.25rem 1.25rem;
                        border: 1px solid #e9d5ff;
                        border-radius: 0.625rem;
                        padding: 0.875rem 1rem;
                        background: #faf5ff;
                        display: flex;
                        align-items: center;
                        gap: 0.75rem;
                    "
                >
                    <i
                        class="fa-solid fa-handshake"
                        style="
                            color: #7c3aed;
                            font-size: 1.2rem;
                            flex-shrink: 0;
                        "
                    ></i>
                    <div style="flex: 1; min-width: 0">
                        <div
                            style="
                                font-size: 0.8rem;
                                font-weight: 700;
                                color: #4c1d95;
                            "
                        >
                            Ingin hasilkan komisi?
                        </div>
                        <div
                            style="
                                font-size: 0.72rem;
                                color: #6b7280;
                                line-height: 1.4;
                            "
                        >
                            Bergabung ke program Affiliate & Clipper Jaya PC.
                        </div>
                    </div>
                    <button
                        type="button"
                        @click="
                            hardNavigateFromDrawer(
                                route('affiliate.landing'),
                                'jpLoginDrawer',
                            )
                        "
                        style="
                            flex-shrink: 0;
                            background: #7c3aed;
                            color: #fff;
                            border: none;
                            border-radius: 0.5rem;
                            padding: 0.375rem 0.75rem;
                            font-size: 0.75rem;
                            font-weight: 600;
                            cursor: pointer;
                            white-space: nowrap;
                        "
                    >
                        Pelajari
                    </button>
                </div>
            </div>
        </template>

        <!-- ── MEMBER STATE ── -->
        <template v-else>
            <div
                class="offcanvas-header"
                style="border-bottom: 1px solid #e5e7eb; padding: 1rem 1.25rem"
            >
                <h5
                    class="offcanvas-title fw-semibold"
                    id="jpLoginDrawerLabel"
                    style="font-size: 0.95rem; color: #111827"
                >
                    Akun Saya
                </h5>
                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="offcanvas"
                    aria-label="Tutup"
                ></button>
            </div>
            <div
                class="offcanvas-body"
                style="
                    padding: 0;
                    overflow-y: auto;
                    background: #f9fafb;
                    display: flex;
                    flex-direction: column;
                "
            >
                <!-- User Info -->
                <div
                    style="
                        background: #fff;
                        padding: 1.25rem;
                        display: flex;
                        align-items: center;
                        gap: 1rem;
                        border-bottom: 1px solid #e5e7eb;
                    "
                >
                    <div
                        style="
                            width: 52px;
                            height: 52px;
                            border-radius: 50%;
                            background: linear-gradient(
                                135deg,
                                #0ea5e9,
                                #0284c7
                            );
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            color: #fff;
                            font-size: 1.1rem;
                            font-weight: 700;
                            flex-shrink: 0;
                        "
                    >
                        {{ userInitials }}
                    </div>
                    <div style="min-width: 0">
                        <div
                            style="
                                font-size: 0.95rem;
                                font-weight: 700;
                                color: #111827;
                                white-space: nowrap;
                                overflow: hidden;
                                text-overflow: ellipsis;
                            "
                        >
                            {{ authUser.name }}
                        </div>
                        <div
                            style="
                                font-size: 0.78rem;
                                color: #6b7280;
                                white-space: nowrap;
                                overflow: hidden;
                                text-overflow: ellipsis;
                            "
                        >
                            {{ authUser.email }}
                        </div>
                    </div>
                </div>

                <!-- Stats -->
                <div
                    style="
                        display: grid;
                        grid-template-columns: 1fr 1fr;
                        gap: 0;
                        background: #fff;
                        border-bottom: 1px solid #e5e7eb;
                    "
                >
                    <div
                        style="
                            padding: 1rem;
                            text-align: center;
                            border-right: 1px solid #e5e7eb;
                        "
                    >
                        <div
                            style="
                                font-size: 1.25rem;
                                font-weight: 800;
                                color: #111827;
                            "
                        >
                            —
                        </div>
                        <div style="font-size: 0.75rem; color: #6b7280">
                            Pesanan
                        </div>
                    </div>
                    <div style="padding: 1rem; text-align: center">
                        <div
                            style="
                                font-size: 1.25rem;
                                font-weight: 800;
                                color: #111827;
                            "
                        >
                            {{ wishlistCount }}
                        </div>
                        <div style="font-size: 0.75rem; color: #6b7280">
                            Wishlist
                        </div>
                    </div>
                </div>

                <!-- Menu -->
                <div
                    style="
                        background: #fff;
                        margin-top: 0.625rem;
                        border-top: 1px solid #e5e7eb;
                        border-bottom: 1px solid #e5e7eb;
                    "
                >
                    <button
                        v-if="isStaff"
                        type="button"
                        @click="
                            hardNavigateFromDrawer(
                                '/dashboard',
                                'jpLoginDrawer',
                            )
                        "
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            gap: 0.875rem;
                            padding: 0.875rem 1.25rem;
                            color: #374151;
                            background: transparent;
                            border: none;
                            border-bottom: 1px solid #f3f4f6;
                            cursor: pointer;
                            text-align: left;
                            transition: background 0.15s;
                        "
                        onmouseover="this.style.background = '#f9fafb'"
                        onmouseout="this.style.background = 'transparent'"
                    >
                        <span
                            style="
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                background: #eef2ff;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                            "
                        >
                            <i
                                class="fa-solid fa-gauge"
                                style="color: #6366f1; font-size: 0.85rem"
                            ></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500"
                            >Dashboard</span
                        >
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                        ></i>
                    </button>
                    <button
                        v-if="isAffiliate"
                        type="button"
                        @click="
                            hardNavigateFromDrawer(
                                '/affiliate-dashboard',
                                'jpLoginDrawer',
                            )
                        "
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            gap: 0.875rem;
                            padding: 0.875rem 1.25rem;
                            color: #374151;
                            background: transparent;
                            border: none;
                            border-bottom: 1px solid #f3f4f6;
                            cursor: pointer;
                            text-align: left;
                            transition: background 0.15s;
                        "
                        onmouseover="this.style.background = '#f9fafb'"
                        onmouseout="this.style.background = 'transparent'"
                    >
                        <span
                            style="
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                background: #fdf4ff;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                            "
                        >
                            <i
                                class="fa-solid fa-chart-line"
                                style="color: #a855f7; font-size: 0.85rem"
                            ></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500"
                            >Dashboard Affiliate</span
                        >
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                        ></i>
                    </button>
                    <button
                        v-if="isSales"
                        type="button"
                        @click="
                            hardNavigateFromDrawer(
                                '/sales-dashboard',
                                'jpLoginDrawer',
                            )
                        "
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            gap: 0.875rem;
                            padding: 0.875rem 1.25rem;
                            color: #374151;
                            background: transparent;
                            border: none;
                            border-bottom: 1px solid #f3f4f6;
                            cursor: pointer;
                            text-align: left;
                            transition: background 0.15s;
                        "
                        onmouseover="this.style.background = '#f9fafb'"
                        onmouseout="this.style.background = 'transparent'"
                    >
                        <span
                            style="
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                background: #ecfdf5;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                            "
                        >
                            <i
                                class="fa-solid fa-calculator"
                                style="color: #059669; font-size: 0.85rem"
                            ></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500"
                            >Dashboard Sales</span
                        >
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                        ></i>
                    </button>
                    <button
                        type="button"
                        @click="
                            navigateFromDrawer(
                                route('orders.user-index'),
                                'jpLoginDrawer',
                            )
                        "
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            gap: 0.875rem;
                            padding: 0.875rem 1.25rem;
                            color: #374151;
                            background: transparent;
                            border: none;
                            border-bottom: 1px solid #f3f4f6;
                            cursor: pointer;
                            text-align: left;
                            transition: background 0.15s;
                        "
                        onmouseover="this.style.background = '#f9fafb'"
                        onmouseout="this.style.background = 'transparent'"
                    >
                        <span
                            style="
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                background: #f0fdf4;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                            "
                        >
                            <i
                                class="fa-solid fa-box-open"
                                style="color: #16a34a; font-size: 0.85rem"
                            ></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500"
                            >Pesanan Saya</span
                        >
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                        ></i>
                    </button>
                    <button
                        type="button"
                        @click="
                            navigateFromDrawer(
                                route('track-order'),
                                'jpLoginDrawer',
                            )
                        "
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            gap: 0.875rem;
                            padding: 0.875rem 1.25rem;
                            color: #374151;
                            background: transparent;
                            border: none;
                            border-bottom: 1px solid #f3f4f6;
                            cursor: pointer;
                            text-align: left;
                            transition: background 0.15s;
                        "
                        onmouseover="this.style.background = '#f9fafb'"
                        onmouseout="this.style.background = 'transparent'"
                    >
                        <span
                            style="
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                background: #eff6ff;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                            "
                        >
                            <i
                                class="fa-solid fa-truck-fast"
                                style="color: #3b82f6; font-size: 0.85rem"
                            ></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500"
                            >Lacak Pesanan</span
                        >
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                        ></i>
                    </button>
                    <button
                        type="button"
                        @click="
                            navigateFromDrawer(
                                route('wishlist'),
                                'jpLoginDrawer',
                            )
                        "
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            gap: 0.875rem;
                            padding: 0.875rem 1.25rem;
                            color: #374151;
                            background: transparent;
                            border: none;
                            border-bottom: 1px solid #f3f4f6;
                            cursor: pointer;
                            text-align: left;
                            transition: background 0.15s;
                        "
                        onmouseover="this.style.background = '#f9fafb'"
                        onmouseout="this.style.background = 'transparent'"
                    >
                        <span
                            style="
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                background: #fdf2f8;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                            "
                        >
                            <i
                                class="fa-regular fa-heart"
                                style="color: #ec4899; font-size: 0.85rem"
                            ></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500"
                            >Wishlist Saya</span
                        >
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                        ></i>
                    </button>
                    <button
                        type="button"
                        class="jp-drawer-row"
                        @click="switchDrawer('jpLoginDrawer', 'jpHelpDrawer')"
                    >
                        <span class="jp-drawer-row-icon">
                            <i class="fa-regular fa-circle-question" aria-hidden="true"></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500">Pusat Bantuan</span>
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                            aria-hidden="true"
                        ></i>
                    </button>
                    <button
                        type="button"
                        @click="
                            navigateFromDrawer(
                                route('pc-builds.index'),
                                'jpLoginDrawer',
                            )
                        "
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            gap: 0.875rem;
                            padding: 0.875rem 1.25rem;
                            color: #374151;
                            background: transparent;
                            border: none;
                            border-bottom: 1px solid #f3f4f6;
                            cursor: pointer;
                            text-align: left;
                            transition: background 0.15s;
                        "
                        onmouseover="this.style.background = '#f9fafb'"
                        onmouseout="this.style.background = 'transparent'"
                    >
                        <span
                            style="
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                background: #eef2ff;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                            "
                        >
                            <i
                                class="fa-solid fa-screwdriver-wrench"
                                style="color: #6366f1; font-size: 0.85rem"
                            ></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500"
                            >Build Saya</span
                        >
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                        ></i>
                    </button>
                    <button
                        type="button"
                        @click="
                            navigateFromDrawer(
                                route('account.profile'),
                                'jpLoginDrawer',
                            )
                        "
                        :style="
                            !isAffiliate && !isStaff
                                ? 'width:100%;display:flex;align-items:center;gap:.875rem;padding:.875rem 1.25rem;color:#374151;background:transparent;border:none;border-bottom:1px solid #f3f4f6;cursor:pointer;text-align:left;transition:background .15s;'
                                : 'width:100%;display:flex;align-items:center;gap:.875rem;padding:.875rem 1.25rem;color:#374151;background:transparent;border:none;cursor:pointer;text-align:left;transition:background .15s;'
                        "
                        onmouseover="this.style.background = '#f9fafb'"
                        onmouseout="this.style.background = 'transparent'"
                    >
                        <span
                            style="
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                background: #f0fdf4;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                            "
                        >
                            <i
                                class="fa-regular fa-user"
                                style="color: #22c55e; font-size: 0.85rem"
                            ></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500"
                            >Profil &amp; Pengaturan</span
                        >
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                        ></i>
                    </button>
                    <button
                        v-if="!isAffiliate && !isStaff"
                        type="button"
                        @click="
                            navigateFromDrawer(
                                route('affiliate.landing'),
                                'jpLoginDrawer',
                            )
                        "
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            gap: 0.875rem;
                            padding: 0.875rem 1.25rem;
                            color: #374151;
                            background: transparent;
                            border: none;
                            cursor: pointer;
                            text-align: left;
                            transition: background 0.15s;
                        "
                        onmouseover="this.style.background = '#f9fafb'"
                        onmouseout="this.style.background = 'transparent'"
                    >
                        <span
                            style="
                                width: 34px;
                                height: 34px;
                                border-radius: 50%;
                                background: #fdf4ff;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                flex-shrink: 0;
                            "
                        >
                            <i
                                class="fa-solid fa-handshake"
                                style="color: #a855f7; font-size: 0.85rem"
                            ></i>
                        </span>
                        <span style="font-size: 0.875rem; font-weight: 500"
                            >Daftar Affiliate</span
                        >
                        <i
                            class="fa-solid fa-chevron-right ms-auto"
                            style="font-size: 0.7rem; color: #d1d5db"
                        ></i>
                    </button>
                </div>

                <!-- Logout -->
                <div style="padding: 1.25rem; margin-top: auto">
                    <button
                        type="button"
                        @click="doLogout"
                        :disabled="loggingOut"
                        style="
                            width: 100%;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            gap: 0.5rem;
                            border: 1.5px solid #fca5a5;
                            background: #fff5f5;
                            color: #ef4444;
                            border-radius: 0.5rem;
                            padding: 0.75rem;
                            font-size: 0.875rem;
                            font-weight: 600;
                            cursor: pointer;
                            transition:
                                background 0.2s,
                                border-color 0.2s;
                        "
                        :style="{ opacity: loggingOut ? '0.75' : '1' }"
                        onmouseover="
                            if (!this.disabled)
                                this.style.background = '#fee2e2';
                        "
                        onmouseout="this.style.background = '#fff5f5'"
                    >
                        <i
                            :class="
                                loggingOut
                                    ? 'fa-solid fa-spinner fa-spin'
                                    : 'fa-solid fa-right-from-bracket'
                            "
                        ></i>
                        {{ loggingOut ? 'Keluar...' : 'Keluar' }}
                    </button>
                </div>
            </div>
        </template>
    </div>

    <!-- Main Content — padding-top reserves space for the fixed navbar (64px) -->
    <div style="padding-top: var(--jp-navbar-height)">
        <slot />
    </div>

    <!-- ═══════════════════════════════════════
         BRAND PARTNER MARQUEE
    ═══════════════════════════════════════ -->
    <div
        v-if="footerBrands.length"
        class="jp-brand-marquee"
        aria-label="Brand partner"
        role="complementary"
    >
        <div class="jp-brand-track">
            <a
                v-for="brand in footerBrands"
                :key="brand.slug"
                :href="`/shop?brand=${brand.slug}`"
                class="jp-brand-item"
            >
                <img
                    v-if="brand.logo"
                    :src="brand.logo"
                    :alt="brand.name"
                    class="jp-brand-logo"
                />
                <span v-else>{{ brand.name }}</span>
            </a>
            <!-- Duplikat untuk infinite scroll -->
            <a
                v-for="brand in footerBrands"
                :key="'dup-' + brand.slug"
                :href="`/shop?brand=${brand.slug}`"
                class="jp-brand-item"
                aria-hidden="true"
            >
                <img
                    v-if="brand.logo"
                    :src="brand.logo"
                    :alt="brand.name"
                    class="jp-brand-logo"
                />
                <span v-else>{{ brand.name }}</span>
            </a>
        </div>
    </div>

    <!-- ═══════════════════════════════════════
         FOOTER
    ═══════════════════════════════════════ -->
    <footer class="jp-footer" role="contentinfo" aria-label="Footer Jaya PC">
        <div class="jp-footer-top">
            <div class="jp-container">
                <div class="jp-footer-grid">
                    <!-- Kolom: Brand & Kontak -->
                    <div>
                        <Link href="/">
                            <img
                                v-if="siteFooter?.logo"
                                :src="`/storage/${siteFooter.logo}`"
                                alt="Jaya PC"
                                class="jp-footer-logo"
                                loading="lazy"
                            />
                            <img
                                v-else
                                :src="
                                    siteLogo ??
                                    '/images/logo.png'
                                "
                                alt="Jaya PC"
                                class="jp-footer-logo"
                                loading="lazy"
                            />
                        </Link>
                        <p class="jp-footer-brand-desc">
                            {{
                                siteFooter?.description ??
                                'Toko PC gaming dan office terpercaya di Jakarta. Komponen original, garansi resmi, harga terbaik sejak 2020.'
                            }}
                        </p>
                        <div
                            class="jp-footer-social"
                            aria-label="Media sosial Jaya PC"
                        >
                            <template v-if="siteFooter?.social_links?.length">
                                <a
                                    v-for="s in siteFooter.social_links"
                                    :key="s.icon"
                                    :href="s.link"
                                    class="jp-footer-social-link"
                                    target="_blank"
                                    rel="noopener"
                                    :aria-label="s.icon"
                                >
                                    <i :class="socialIconClass(s.icon)"></i>
                                </a>
                            </template>
                            <template v-else>
                                <a
                                    :href="waLink()"
                                    class="jp-footer-social-link"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="WhatsApp"
                                    ><i class="fa-brands fa-whatsapp"></i
                                ></a>
                                <a
                                    href="https://instagram.com/jayapc"
                                    class="jp-footer-social-link"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="Instagram"
                                    ><i class="fa-brands fa-instagram"></i
                                ></a>
                                <a
                                    href="https://youtube.com/@jayapc"
                                    class="jp-footer-social-link"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="YouTube"
                                    ><i class="fa-brands fa-youtube"></i
                                ></a>
                                <a
                                    href="https://tiktok.com/@jayapc"
                                    class="jp-footer-social-link"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="TikTok"
                                    ><i class="fa-brands fa-tiktok"></i
                                ></a>
                                <a
                                    href="https://facebook.com/jayapc"
                                    class="jp-footer-social-link"
                                    target="_blank"
                                    rel="noopener"
                                    aria-label="Facebook"
                                    ><i class="fa-brands fa-facebook-f"></i
                                ></a>
                            </template>
                        </div>
                        <address style="font-style: normal">
                            <div
                                v-if="siteFooter?.phone"
                                class="jp-footer-contact-item"
                            >
                                <i class="fa-solid fa-phone"></i>
                                <a
                                    :href="`tel:${siteFooter.phone}`"
                                    style="color: inherit"
                                    >{{ siteFooter.phone }}</a
                                >
                            </div>
                            <div
                                v-if="siteFooter?.email"
                                class="jp-footer-contact-item"
                            >
                                <i class="fa-solid fa-envelope"></i>
                                <a
                                    :href="`mailto:${siteFooter.email}`"
                                    style="color: inherit"
                                    >{{ siteFooter.email }}</a
                                >
                            </div>
                            <div
                                v-if="siteFooter?.address"
                                class="jp-footer-contact-item"
                            >
                                <i class="fa-solid fa-location-dot"></i>
                                <span>{{ siteFooter.address }}</span>
                            </div>
                            <div
                                v-if="siteFooter?.opening_hours"
                                class="jp-footer-contact-item"
                            >
                                <i class="fa-regular fa-clock"></i>
                                <span>{{ siteFooter.opening_hours }}</span>
                            </div>
                        </address>
                        <Link
                            href="/pc-builder"
                            class="jp-btn jp-btn-accent jp-btn-sm mt-4"
                            style="width: fit-content"
                        >
                            <i class="fa-solid fa-screwdriver-wrench"></i> Rakit
                            PC Sekarang
                        </Link>
                    </div>

                    <!-- Kolom menu dari backend -->
                    <template v-if="siteFooter?.menu_columns?.length">
                        <nav
                            v-for="col in siteFooter.menu_columns"
                            :key="col.title"
                            :aria-label="col.title"
                        >
                            <div class="jp-footer-col-title">
                                {{ col.title }}
                            </div>
                            <ul class="jp-footer-links">
                                <li v-for="link in col.links" :key="link.label">
                                    <a
                                        :href="link.url"
                                        :style="
                                            link.is_highlighted
                                                ? 'color:var(--jp-accent);font-weight:600;'
                                                : ''
                                        "
                                    >
                                        {{ link.label }}
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    </template>

                    <!-- Fallback: kolom statis jika belum ada data -->
                    <template v-else>
                        <nav aria-label="Link komponen PC">
                            <div class="jp-footer-col-title">Komponen PC</div>
                            <ul class="jp-footer-links">
                                <li>
                                    <a href="/shop?cat=gpu">Graphics Card</a>
                                </li>
                                <li>
                                    <a href="/shop?cat=cpu">Processor (CPU)</a>
                                </li>
                                <li>
                                    <a href="/shop?cat=ram"
                                        >RAM DDR4 &amp; DDR5</a
                                    >
                                </li>
                                <li>
                                    <a href="/shop?cat=storage"
                                        >SSD &amp; HDD</a
                                    >
                                </li>
                                <li>
                                    <a href="/shop?cat=motherboard"
                                        >Motherboard</a
                                    >
                                </li>
                                <li>
                                    <a href="/shop?cat=psu">Power Supply</a>
                                </li>
                                <li><a href="/shop?cat=case">PC Case</a></li>
                                <li>
                                    <a href="/shop?cat=cooling">CPU Cooler</a>
                                </li>
                            </ul>
                        </nav>
                        <nav aria-label="Link pre-built dan office">
                            <div class="jp-footer-col-title">
                                Pre-Built &amp; Office
                            </div>
                            <ul class="jp-footer-links">
                                <li>
                                    <a href="/shop?cat=gaming-pc"
                                        >Gaming Point (Rakitan)</a
                                    >
                                </li>
                                <li>
                                    <a href="/shop?cat=fullset"
                                        >PC Fullset + Monitor</a
                                    >
                                </li>
                                <li>
                                    <a href="/shop?cat=aio">All-in-One PC</a>
                                </li>
                                <li>
                                    <a href="/shop?cat=mini-aio">Mini AIO PC</a>
                                </li>
                                <li>
                                    <a href="/shop?cat=networking"
                                        >Networking</a
                                    >
                                </li>
                                <li>
                                    <a href="/shop?cat=cctv">CCTV Camera</a>
                                </li>
                                <li>
                                    <a href="/shop?cat=software"
                                        >Software &amp; Lisensi</a
                                    >
                                </li>
                            </ul>
                        </nav>
                        <nav aria-label="Link layanan dan informasi">
                            <div class="jp-footer-col-title">
                                Layanan &amp; Info
                            </div>
                            <ul class="jp-footer-links">
                                <li>
                                    <a href="/contact">Help &amp; Support</a>
                                </li>
                                <li>
                                    <a href="/track-order">Lacak Pesanan</a>
                                </li>
                                <li><a href="/kebijakan/kebijakan-garansi">Info Garansi</a></li>
                                <li><a href="/kebijakan/kebijakan-retur">Kebijakan Retur</a></li>
                                <li><a href="/contact">Kontak Kami</a></li>
                                <li><a href="#">Tentang Jaya PC</a></li>
                                <li><a href="/blog">Blog &amp; Tips</a></li>
                            </ul>
                        </nav>
                    </template>

                    <!-- Kolom Hubungi Kami (selalu tampil) -->
                    <div>
                        <div class="jp-footer-col-title">Hubungi Kami</div>
                        <ul class="jp-footer-links mb-4">
                            <li>
                                <a
                                    :href="`tel:${siteFooter?.phone ?? '0812-8009-7479'}`"
                                >
                                    <i
                                        class="fa-solid fa-phone"
                                        aria-hidden="true"
                                    ></i>
                                    {{ siteFooter?.phone ?? '0812-8009-7479' }}
                                </a>
                            </li>
                            <li>
                                <a
                                    :href="waLink()"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <i
                                        class="fa-brands fa-whatsapp"
                                        aria-hidden="true"
                                    ></i>
                                    WhatsApp
                                </a>
                            </li>
                            <li>
                                <a
                                    :href="`mailto:${siteFooter?.email ?? 'info@jayapc.com'}`"
                                >
                                    <i
                                        class="fa-solid fa-envelope"
                                        aria-hidden="true"
                                    ></i>
                                    {{ siteFooter?.email ?? 'info@jayapc.com' }}
                                </a>
                            </li>
                            <li>
                                <span style="color: rgba(255, 255, 255, 0.55)">
                                    <i
                                        class="fa-solid fa-location-dot"
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        siteFooter?.address ??
                                        'Jakarta, Indonesia'
                                    }}
                                </span>
                            </li>
                            <li>
                                <span style="color: rgba(255, 255, 255, 0.55)">
                                    <i
                                        class="fa-regular fa-clock"
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        siteFooter?.opening_hours ??
                                        'Senin – Sabtu: 09.00 – 18.00 WIB'
                                    }}
                                </span>
                            </li>
                        </ul>
                        <Link
                            href="/pc-builder"
                            class="jp-btn jp-btn-accent jp-btn-sm jp-btn-block"
                        >
                            <i
                                class="fa-solid fa-screwdriver-wrench"
                                aria-hidden="true"
                            ></i>
                            Rakit PC Sekarang
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <div class="jp-container">
            <div
                class="jp-footer-bottom"
                style="
                    flex-direction: column;
                    gap: 0.75rem;
                    padding-block: 1.25rem;
                "
            >
                <!-- Baris 1: copyright kiri — policy links kanan -->
                <div
                    style="
                        width: 100%;
                        display: flex;
                        align-items: center;
                        justify-content: space-between;
                        flex-wrap: wrap;
                        gap: 0.5rem;
                    "
                >
                    <p class="jp-footer-copy" style="margin: 0">
                        <span
                            v-html="
                                siteFooter?.copyright ??
                                '&copy; 2025 Jaya PC. Semua hak dilindungi.'
                            "
                        ></span>
                    </p>
                    <div
                        style="
                            display: flex;
                            align-items: center;
                            gap: 0.75rem;
                            flex-wrap: wrap;
                        "
                    >
                        <!-- Hanya tampil kalau admin sudah mengisi tautannya; tanpa tautan cadangan ke "#". -->
                        <a
                            v-for="pl in siteFooter?.policy_links ?? []"
                            :key="pl.label"
                            :href="pl.url"
                            class="jp-footer-policy-link"
                            style="
                                font-size: var(--jp-text-xs);
                                color: rgba(255, 255, 255, 0.6);
                                transition: color 0.2s;
                            "
                            onmouseover="
                                this.style.color = 'rgba(255,255,255,0.85)'
                            "
                            onmouseout="
                                this.style.color = 'rgba(255,255,255,0.6)'
                            "
                        >
                            {{ pl.label }}
                        </a>
                        <button
                            v-if="gtmId"
                            type="button"
                            class="jp-footer-cookie-btn"
                            @click="openConsent"
                        >
                            Pengaturan cookie
                        </button>
                    </div>
                </div>
                <!-- Baris 2: payment badges tengah -->
                <div
                    class="jp-payment-badges"
                    aria-label="Metode pembayaran"
                    style="justify-content: center; width: 100%"
                >
                    <span class="jp-payment-badge">BCA</span>
                    <span class="jp-payment-badge">Mandiri</span>
                    <span class="jp-payment-badge">BNI</span>
                    <span class="jp-payment-badge">BRI</span>
                    <span class="jp-payment-badge">GoPay</span>
                    <span class="jp-payment-badge">OVO</span>
                    <span class="jp-payment-badge">DANA</span>
                    <span class="jp-payment-badge">ShopeePay</span>
                    <span class="jp-payment-badge">COD</span>
                    <span class="jp-payment-badge">0% Cicilan</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Overlay pencarian -->
    <Teleport to="body">
        <Transition name="jp-search-fade">
            <div
                v-if="searchOpen"
                class="jp-search-overlay"
                role="dialog"
                aria-modal="true"
                aria-label="Cari produk"
                @click.self="closeSearch"
                @keydown="onSearchOverlayKeydown"
            >
                <div class="jp-search-panel">
                    <form
                        class="jp-search-panel-form"
                        role="search"
                        @submit.prevent="submitSearch(navSearchQuery)"
                    >
                        <button
                            type="submit"
                            class="jp-search-panel-icon"
                            aria-label="Cari"
                        >
                            <i
                                class="fa-solid fa-magnifying-glass"
                                aria-hidden="true"
                            ></i>
                        </button>
                        <input
                            ref="searchInput"
                            v-model="navSearchQuery"
                            type="search"
                            class="jp-search-panel-input"
                            placeholder="Cari GPU, CPU, RAM, motherboard…"
                            aria-label="Kata kunci pencarian"
                            autocomplete="off"
                            @keydown.enter.prevent="submitSearch(navSearchQuery)"
                        />
                        <button
                            type="button"
                            class="jp-search-panel-close"
                            aria-label="Tutup pencarian"
                            @click="closeSearch"
                        >
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </form>
                    <p class="jp-search-panel-hint">
                        Tekan <kbd>Enter</kbd> untuk mencari ·
                        <kbd>Esc</kbd> untuk menutup
                    </p>
                </div>
            </div>
        </Transition>
    </Teleport>

    <CheckinPopup />

    <!-- Live Chat Float: di atas tombol WhatsApp, membuka drawer chat yang sama dengan "Chat dengan Admin" -->
    <button
        v-if="showChat"
        type="button"
        class="jp-chat-float"
        data-bs-toggle="offcanvas"
        data-bs-target="#jpChatDrawer"
        aria-controls="jpChatDrawer"
        :aria-label="
            chatUnread > 0
                ? `Live chat dengan admin, ${chatUnread} balasan belum dibaca`
                : 'Live chat dengan admin'
        "
    >
        <i class="fa-regular fa-comments" aria-hidden="true"></i>
        <span v-if="chatUnread > 0" class="jp-nav-badge" aria-hidden="true">{{
            chatUnread > 9 ? '9+' : chatUnread
        }}</span>
    </button>

    <!-- WhatsApp Float / Multi-Contact Widget -->
    <WhatsAppWidget />

    <!-- Back to Top -->
    <button
        :class="['jp-back-to-top', { visible: showBackToTop }]"
        type="button"
        aria-label="Kembali ke atas"
        @click="scrollToTop"
    >
        <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
    </button>
</template>

<style scoped>
.jp-footer-cookie-btn {
    min-height: 44px;
    padding: 0;
    background: none;
    border: 0;
    color: rgba(255, 255, 255, 0.6);
    font-size: var(--jp-text-xs);
    cursor: pointer;
}
.jp-footer-cookie-btn:hover {
    color: rgba(255, 255, 255, 0.85);
}
.jp-footer-cookie-btn:focus-visible {
    outline: 2px solid var(--jp-white);
    outline-offset: 2px;
}
/* Jalan pintas di drawer Akun, pengganti ikon navbar yang dilepas. */
.jp-drawer-quick {
    display: flex;
    flex-direction: column;
    margin: 0 1.25rem 1rem;
    border-top: 1px solid #f3f4f6;
}
.jp-drawer-quick button,
.jp-drawer-row {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    width: 100%;
    min-height: 44px;
    padding: 0.5rem 0;
    background: none;
    border: 0;
    border-bottom: 1px solid #f3f4f6;
    color: #374151;
    font-size: 0.875rem;
    font-weight: 500;
    text-align: left;
    cursor: pointer;
}
.jp-drawer-row {
    gap: 0.875rem;
    padding: 0.875rem 1.25rem;
}
.jp-drawer-quick button:hover,
.jp-drawer-row:hover {
    background: #f9fafb;
}
.jp-drawer-quick button:focus-visible,
.jp-drawer-row:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: -2px;
}
.jp-drawer-quick i {
    width: 1.25rem;
    color: var(--jp-primary);
    text-align: center;
}
.jp-drawer-row-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #eff6ff;
    color: #3b82f6;
    font-size: 0.85rem;
}
.jp-drawer-quick-count {
    margin-left: auto;
    padding: 0 0.45rem;
    border-radius: 9999px;
    background: var(--jp-accent);
    color: var(--jp-gray-900);
    font-size: 0.7rem;
    font-weight: 700;
}
/* Tombol chat di panel bantuan: bentuk sama dengan tombol WhatsApp di bawahnya
 * supaya terbaca sebagai pilihan sejajar, warnanya navy brand. */
.jp-help-chat-btn {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    width: 100%;
    padding: 0.875rem 1rem;
    border: 0;
    border-radius: 0.625rem;
    background: var(--jp-primary);
    color: #fff;
    text-align: left;
    transition: background 0.2s;
}
.jp-help-chat-btn:hover {
    background: var(--jp-primary-light);
}
.jp-help-chat-btn:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 2px;
}
.jp-help-chat-btn > .fa-comments {
    font-size: 1.3rem;
    flex-shrink: 0;
}
.jp-help-chat-title {
    display: block;
    font-size: 0.85rem;
    font-weight: 700;
    line-height: 1.2;
}
.jp-help-chat-desc {
    display: block;
    font-size: 0.72rem;
    opacity: 0.9;
}
.jp-help-chat-count {
    margin-left: auto;
    padding: 0.1rem 0.5rem;
    border-radius: 9999px;
    background: var(--jp-accent);
    color: var(--jp-gray-900);
    font-size: 0.7rem;
    font-weight: 700;
    white-space: nowrap;
}
/* ── Drawer mobile: submenu akordeon ─────────────── */
.jp-mobile-nav-link:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: -2px;
}

.jp-mobile-subnav-all {
    font-weight: var(--jp-fw-semibold);
    color: var(--jp-primary);
}

.jp-mobile-sub-label {
    padding: var(--jp-space-3) var(--jp-space-5) var(--jp-space-1)
        var(--jp-space-8);
    font-size: var(--jp-text-xs);
    font-weight: var(--jp-fw-semibold);
    color: var(--jp-gray-600);
}

.jp-mobile-sub-icon {
    width: 1rem;
    text-align: center;
    color: var(--jp-gray-500);
}

/* ── Brand marquee ─────────────────────────────── */
.jp-brand-marquee {
    overflow: hidden;
    background: #fff;
    border-top: 1px solid #e5e7eb;
    border-bottom: 1px solid #e5e7eb;
    padding: 1.2rem 0;
}

.jp-brand-track {
    display: flex;
    width: max-content;
    animation: jp-brand-scroll 40s linear infinite;
    will-change: transform;
}

.jp-brand-marquee:hover .jp-brand-track {
    animation-play-state: paused;
}

.jp-brand-item {
    display: inline-flex;
    align-items: center;
    padding: 0 1.5rem;
    font-size: 0.9rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: #9ca3af;
    text-decoration: none;
    white-space: nowrap;
    transition: color 0.2s;
    gap: 0.75rem;
}

.jp-brand-item::after {
    content: '·';
    margin-left: 2rem;
    color: #d1d5db;
    font-weight: 400;
    font-size: 1rem;
}

.jp-brand-item:hover {
    color: var(--jp-primary, #2563eb);
}

.jp-brand-logo {
    height: 44px;
    width: auto;
    max-width: 140px;
    object-fit: contain;
    filter: grayscale(1) opacity(0.55);
    transition: filter 0.2s;
}

.jp-brand-item:hover .jp-brand-logo {
    filter: grayscale(0) opacity(1);
}

@keyframes jp-brand-scroll {
    0% {
        transform: translateX(0);
    }
    100% {
        transform: translateX(-50%);
    }
}

@media (prefers-reduced-motion: reduce) {
    .jp-brand-track {
        animation: none;
    }
}

/* Lihat checkMenuFit: item yang tidak muat disembunyikan tapi tetap terukur. */
.jp-nav-item.is-overflow {
    position: absolute;
    visibility: hidden;
    pointer-events: none;
}
.jp-nav-menu .jp-nav-link {
    padding-left: var(--jp-nav-pad, var(--jp-space-3));
    padding-right: var(--jp-nav-pad, var(--jp-space-3));
}
.jp-nav-more .jp-nav-link {
    border: 0;
    background: none;
    cursor: pointer;
}
.jp-more-dropdown {
    left: auto;
    right: 0;
    min-width: 220px;
    padding: var(--jp-space-2);
    transform: translateY(8px);
}
.jp-nav-more:hover .jp-more-dropdown,
.jp-nav-more:focus-within .jp-more-dropdown {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
    pointer-events: all;
}

/* ── Toast transitions ─────────────────────────── */
.jp-toast-enter-active,
.jp-toast-leave-active {
    transition: all 0.3s ease;
}
.jp-toast-enter-from {
    opacity: 0;
    transform: translateX(2rem);
}
.jp-toast-leave-to {
    opacity: 0;
    transform: translateX(2rem);
}
</style>
