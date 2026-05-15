<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { useCart } from '@/composables/useCart'
import { useWishlist } from '@/composables/useWishlist'

const { totalItems: cartCount, syncFromStorage: syncCart } = useCart()
const { syncFromStorage: syncWishlist } = useWishlist()

const page = usePage()

const siteHeader = computed(() => (page.props as any).siteHeader as {
    number?: string
    email?: string
    day_open?: string
    hot_sale?: string
} | null)

const siteFooter = computed(() => (page.props as any).siteFooter as {
    logo?: string
    description?: string
    phone?: string
    email?: string
    opening_hours?: string
    address?: string
    social_links?: { icon: string; link: string }[]
    menu_columns?: { title: string; links: { label: string; url: string; is_highlighted: boolean }[] }[]
    copyright?: string
    policy_links?: { label: string; url: string }[]
} | null)

const siteLogo = computed(() => (page.props as any).logo as string | null)

const waLink = computed(() => {
    const num = siteHeader.value?.number?.replace(/\D/g, '') ?? '6281280097479'
    const normalized = num.startsWith('0') ? '62' + num.slice(1) : num
    return `https://wa.me/${normalized}`
})

const socialIconClass = (icon: string): string => {
    if (icon.startsWith('fa-')) return icon
    const map: Record<string, string> = {
        instagram: 'fa-brands fa-instagram',
        facebook: 'fa-brands fa-facebook-f',
        youtube: 'fa-brands fa-youtube',
        twitter: 'fa-brands fa-twitter',
        tiktok: 'fa-brands fa-tiktok',
        whatsapp: 'fa-brands fa-whatsapp',
        x: 'fa-brands fa-x-twitter',
    }
    return map[icon.toLowerCase()] ?? `fa-brands fa-${icon.toLowerCase()}`
}

const isScrolled = ref(false)
const showBackToTop = ref(false)

const handleScroll = () => {
    isScrolled.value = window.scrollY > 100
    showBackToTop.value = window.scrollY > 500
}

const scrollToTop = () => window.scrollTo({ top: 0, behavior: 'smooth' })

const onStorageUpdate = () => {
    syncCart()
    syncWishlist()
}

onMounted(async () => {
    window.addEventListener('scroll', handleScroll)
    window.addEventListener('jp-cart-updated', onStorageUpdate)
    window.addEventListener('jp-wishlist-updated', onStorageUpdate)
    // eslint-disable-next-line @typescript-eslint/ban-ts-comment
    // @ts-ignore
    await import('bootstrap')
})

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll)
    window.removeEventListener('jp-cart-updated', onStorageUpdate)
    window.removeEventListener('jp-wishlist-updated', onStorageUpdate)
})
</script>

<template>
    <!-- Skip to content -->
    <a href="#jp-main-content" class="skip-to-content">Langsung ke Konten</a>

    <!-- Toast container -->
    <div class="jp-toast-container" role="region" aria-label="Notifikasi" aria-live="polite"></div>

    <!-- ═══════════════════════════════════════
         TOPBAR
    ═══════════════════════════════════════ -->
    <div class="jp-topbar" role="banner" aria-label="Info promo dan kontak">
        <div class="jp-container">
            <div class="jp-topbar-inner">

                <div class="jp-topbar-marquee" aria-label="Info promo">
                    <div class="jp-topbar-marquee-track" aria-hidden="true">
                        <template v-if="siteHeader?.hot_sale">
                            <span class="jp-topbar-item" v-html="siteHeader.hot_sale"></span>
                            <span class="jp-topbar-sep">|</span>
                            <span class="jp-topbar-item" v-html="siteHeader.hot_sale"></span>
                        </template>
                        <template v-else>
                            <span class="jp-topbar-item"><i class="fa-solid fa-bolt"></i> Gajian Sale — Diskon s/d <strong>50%</strong></span>
                            <span class="jp-topbar-sep">|</span>
                            <span class="jp-topbar-item"><i class="fa-solid fa-truck-fast"></i> Gratis Ongkir min. <strong>Rp 500.000</strong></span>
                            <span class="jp-topbar-sep">|</span>
                            <span class="jp-topbar-item"><i class="fa-solid fa-shield-halved"></i> Garansi Resmi <strong>Distributor</strong></span>
                            <span class="jp-topbar-sep">|</span>
                            <span class="jp-topbar-item"><i class="fa-brands fa-whatsapp"></i> Konsultasi Gratis via <strong>WhatsApp</strong></span>
                        </template>
                    </div>
                </div>

                <div class="jp-topbar-right">
                    <span class="jp-topbar-contact">
                        <i class="fa-solid fa-phone"></i>
                        <a :href="`tel:${siteHeader?.number ?? '0812-8009-7479'}`">{{ siteHeader?.number ?? '0812-8009-7479' }}</a>
                    </span>
                    <span class="jp-topbar-contact">
                        <i class="fa-solid fa-envelope"></i>
                        <a :href="`mailto:${siteHeader?.email ?? 'info@jayapc.com'}`">{{ siteHeader?.email ?? 'info@jayapc.com' }}</a>
                    </span>
                    <span class="jp-topbar-contact d-none d-lg-inline-flex">
                        <i class="fa-regular fa-clock"></i>
                        {{ siteHeader?.day_open ?? 'Senin–Sabtu 09.00–18.00 WIB' }}
                    </span>
                </div>

            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════
         NAVBAR
    ═══════════════════════════════════════ -->
    <nav :class="['jp-navbar', { scrolled: isScrolled }]" role="navigation" aria-label="Navigasi utama" id="jpNavbar">
        <div class="jp-container">
            <div class="jp-navbar-inner">

                <Link href="/" class="jp-navbar-brand" aria-label="Jaya PC — Halaman Utama">
                    <img :src="siteLogo ?? 'https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png'"
                         alt="Jaya PC Logo" width="120" height="36" loading="eager">
                </Link>

                <ul class="jp-nav-menu" role="menubar" aria-label="Menu utama">

                    <!-- Gaming PC -->
                    <li class="jp-nav-item" role="none">
                        <Link href="/shop?cat=gaming" class="jp-nav-link" role="menuitem" aria-haspopup="true" aria-expanded="false">
                            Gaming PC <i class="fa-solid fa-chevron-down"></i>
                        </Link>
                        <div class="jp-mega-dropdown" role="menu">
                            <div class="jp-mega-label">Komponen Gaming</div>
                            <div class="jp-mega-dropdown-grid cols-3">
                                <Link href="/shop?cat=gpu" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-microchip"></i></div>
                                    <div><div class="jp-mega-item-title">Graphics Card</div><div class="jp-mega-item-desc">NVIDIA GeForce &amp; AMD Radeon</div></div>
                                </Link>
                                <Link href="/shop?cat=cpu" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-cpu"></i></div>
                                    <div><div class="jp-mega-item-title">Processor</div><div class="jp-mega-item-desc">AMD Ryzen &amp; Intel Core</div></div>
                                </Link>
                                <Link href="/shop?cat=ram" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-memory"></i></div>
                                    <div><div class="jp-mega-item-title">RAM DDR4 &amp; DDR5</div><div class="jp-mega-item-desc">G.Skill, Corsair, Kingston</div></div>
                                </Link>
                                <Link href="/shop?cat=storage" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-hard-drive"></i></div>
                                    <div><div class="jp-mega-item-title">Storage</div><div class="jp-mega-item-desc">SSD NVMe &amp; HDD Internal</div></div>
                                </Link>
                                <Link href="/shop?cat=motherboard" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-server"></i></div>
                                    <div><div class="jp-mega-item-title">Motherboard</div><div class="jp-mega-item-desc">AM5, LGA1700 — LGA1851</div></div>
                                </Link>
                                <Link href="/shop?cat=cooling" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-wind"></i></div>
                                    <div><div class="jp-mega-item-title">CPU Cooler</div><div class="jp-mega-item-desc">Air &amp; AIO Liquid Cooling</div></div>
                                </Link>
                            </div>
                            <div class="jp-mega-divider"></div>
                            <div class="jp-mega-label">Aksesoris Gaming</div>
                            <div class="jp-mega-dropdown-grid cols-3">
                                <Link href="/shop?cat=psu" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-plug"></i></div>
                                    <div><div class="jp-mega-item-title">Power Supply</div><div class="jp-mega-item-desc">80+ Bronze hingga Platinum</div></div>
                                </Link>
                                <Link href="/shop?cat=case" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-box"></i></div>
                                    <div><div class="jp-mega-item-title">PC Case</div><div class="jp-mega-item-desc">ATX, mATX, ITX</div></div>
                                </Link>
                                <Link href="/shop?cat=monitor" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-display"></i></div>
                                    <div><div class="jp-mega-item-title">Monitor</div><div class="jp-mega-item-desc">144Hz, 240Hz, 4K Gaming</div></div>
                                </Link>
                            </div>
                        </div>
                    </li>

                    <!-- Pre-Built PC -->
                    <li class="jp-nav-item" role="none">
                        <Link href="/shop?cat=prebuilt" class="jp-nav-link" role="menuitem" aria-haspopup="true" aria-expanded="false">
                            Pre-Built PC <i class="fa-solid fa-chevron-down"></i>
                        </Link>
                        <div class="jp-mega-dropdown" role="menu">
                            <div class="jp-mega-dropdown-grid">
                                <Link href="/shop?cat=gaming-pc" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-gamepad"></i></div>
                                    <div><div class="jp-mega-item-title">Gaming Point (Rakitan)</div><div class="jp-mega-item-desc">PC rakitan siap pakai</div></div>
                                </Link>
                                <Link href="/shop?cat=fullset" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-computer"></i></div>
                                    <div><div class="jp-mega-item-title">PC Fullset + Monitor</div><div class="jp-mega-item-desc">Paket lengkap siap kerja</div></div>
                                </Link>
                                <Link href="/shop?cat=aio" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-tv"></i></div>
                                    <div><div class="jp-mega-item-title">All-in-One PC</div><div class="jp-mega-item-desc">Hemat tempat, performa tinggi</div></div>
                                </Link>
                                <Link href="/shop?cat=mini-aio" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-cube"></i></div>
                                    <div><div class="jp-mega-item-title">Mini AIO PC</div><div class="jp-mega-item-desc">Compact &amp; powerful</div></div>
                                </Link>
                            </div>
                        </div>
                    </li>

                    <!-- Office & Kerja -->
                    <li class="jp-nav-item" role="none">
                        <Link href="/shop?cat=office" class="jp-nav-link" role="menuitem" aria-haspopup="true" aria-expanded="false">
                            Office &amp; Kerja <i class="fa-solid fa-chevron-down"></i>
                        </Link>
                        <div class="jp-mega-dropdown" role="menu">
                            <div class="jp-mega-dropdown-grid">
                                <Link href="/shop?cat=networking" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-network-wired"></i></div>
                                    <div><div class="jp-mega-item-title">Networking</div><div class="jp-mega-item-desc">Router, Switch, Access Point</div></div>
                                </Link>
                                <Link href="/shop?cat=cctv" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-camera"></i></div>
                                    <div><div class="jp-mega-item-title">CCTV Camera</div><div class="jp-mega-item-desc">IP Cam, DVR, NVR System</div></div>
                                </Link>
                                <Link href="/shop?cat=software" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-key"></i></div>
                                    <div><div class="jp-mega-item-title">Software &amp; Lisensi</div><div class="jp-mega-item-desc">Windows, Office, Antivirus</div></div>
                                </Link>
                                <Link href="/shop?cat=workstation" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-briefcase"></i></div>
                                    <div><div class="jp-mega-item-title">PC Workstation</div><div class="jp-mega-item-desc">Rendering, CAD, 3D Design</div></div>
                                </Link>
                            </div>
                        </div>
                    </li>

                    <!-- Aksesoris -->
                    <li class="jp-nav-item" role="none">
                        <Link href="/shop?cat=aksesoris" class="jp-nav-link" role="menuitem" aria-haspopup="true" aria-expanded="false">
                            Aksesoris <i class="fa-solid fa-chevron-down"></i>
                        </Link>
                        <div class="jp-mega-dropdown" role="menu">
                            <div class="jp-mega-dropdown-grid">
                                <Link href="/shop?cat=keyboard" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-keyboard"></i></div>
                                    <div><div class="jp-mega-item-title">Keyboard</div><div class="jp-mega-item-desc">Mechanical &amp; Membrane</div></div>
                                </Link>
                                <Link href="/shop?cat=mouse" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-computer-mouse"></i></div>
                                    <div><div class="jp-mega-item-title">Mouse Gaming</div><div class="jp-mega-item-desc">Wired &amp; Wireless</div></div>
                                </Link>
                                <Link href="/shop?cat=headset" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-headphones"></i></div>
                                    <div><div class="jp-mega-item-title">Headset &amp; Speaker</div><div class="jp-mega-item-desc">Gaming &amp; Studio Audio</div></div>
                                </Link>
                                <Link href="/shop?cat=mousepad" class="jp-mega-item" role="menuitem">
                                    <div class="jp-mega-item-icon"><i class="fa-solid fa-expand"></i></div>
                                    <div><div class="jp-mega-item-title">Mousepad &amp; Desk Mat</div><div class="jp-mega-item-desc">Small, Medium, XL, XXL</div></div>
                                </Link>
                            </div>
                        </div>
                    </li>

                    <li class="jp-nav-item" role="none">
                        <Link href="/shop?filter=sale" class="jp-nav-link sale" role="menuitem">
                            <i class="fa-solid fa-fire"></i> On Sale
                        </Link>
                    </li>

                    <li class="jp-nav-item" role="none">
                        <Link href="/blog" class="jp-nav-link" role="menuitem">Blog</Link>
                    </li>
                </ul>

                <!-- Search -->
                <div class="jp-navbar-search" role="search" aria-label="Cari produk">
                    <i class="fa-solid fa-magnifying-glass jp-navbar-search-icon" aria-hidden="true"></i>
                    <input type="search" placeholder="Cari GPU, CPU, RAM..."
                           aria-label="Cari produk" autocomplete="off" id="jpNavSearch">
                </div>

                <!-- Actions -->
                <div class="jp-navbar-actions" aria-label="Aksi pengguna">
                    <Link href="/cart" class="jp-nav-icon-btn" title="Keranjang" aria-label="Keranjang belanja">
                        <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                        <span v-if="cartCount > 0" class="jp-nav-badge">{{ cartCount }}</span>
                    </Link>
                    <Link href="/pc-builder" class="jp-btn-rakit" aria-label="Rakit PC sekarang">
                        <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                        Rakit PC
                    </Link>
                    <button class="jp-nav-icon-btn d-lg-none" type="button"
                            data-bs-toggle="offcanvas" data-bs-target="#jpMobileMenu"
                            aria-controls="jpMobileMenu" aria-label="Buka menu navigasi">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- ═══════════════════════════════════════
         MOBILE OFFCANVAS
    ═══════════════════════════════════════ -->
    <div class="offcanvas offcanvas-start" tabindex="-1"
         id="jpMobileMenu" aria-labelledby="jpMobileMenuLabel"
         style="width:300px; max-width:90vw;">
        <div class="offcanvas-header" style="border-bottom:1px solid var(--jp-border-color); padding: 1rem 1.25rem;">
            <Link href="/" id="jpMobileMenuLabel">
                <img :src="siteLogo ?? 'https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png'" alt="Jaya PC" height="32">
            </Link>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu"></button>
        </div>
        <div class="offcanvas-body" style="padding: 0;">
            <div style="padding: 1rem 1.25rem; border-bottom: 1px solid var(--jp-border-color);">
                <div class="jp-search-wrap" style="position:relative;">
                    <i class="fa-solid fa-magnifying-glass jp-navbar-search-icon" aria-hidden="true"></i>
                    <input type="search" class="jp-form-control" placeholder="Cari produk..."
                           aria-label="Cari produk" style="padding-left: 2.5rem;">
                </div>
            </div>
            <ul class="jp-mobile-nav list-unstyled mb-0">
                <li class="jp-mobile-nav-item"><Link href="/shop?cat=gaming" class="jp-mobile-nav-link">Gaming PC</Link></li>
                <li class="jp-mobile-nav-item"><Link href="/shop?cat=prebuilt" class="jp-mobile-nav-link">Pre-Built PC</Link></li>
                <li class="jp-mobile-nav-item"><Link href="/shop?cat=office" class="jp-mobile-nav-link">Office &amp; Kerja</Link></li>
                <li class="jp-mobile-nav-item"><Link href="/shop?cat=aksesoris" class="jp-mobile-nav-link">Aksesoris</Link></li>
                <li class="jp-mobile-nav-item">
                    <Link href="/shop?filter=sale" class="jp-mobile-nav-link sale">
                        <i class="fa-solid fa-fire"></i> On Sale
                    </Link>
                </li>
                <li class="jp-mobile-nav-item"><Link href="/blog" class="jp-mobile-nav-link">Blog</Link></li>
                <li class="jp-mobile-nav-item"><Link href="/contact" class="jp-mobile-nav-link">Kontak</Link></li>
            </ul>
            <div style="padding: 1.25rem; border-top: 1px solid var(--jp-border-color); margin-top: 1rem;">
                <Link href="/pc-builder" class="jp-btn jp-btn-accent jp-btn-block mb-3">
                    <i class="fa-solid fa-screwdriver-wrench"></i> Rakit PC Sekarang
                </Link>
                <a href="https://wa.me/6281280097479" class="jp-btn jp-btn-wa jp-btn-block" target="_blank" rel="noopener">
                    <i class="fa-brands fa-whatsapp"></i> Konsultasi via WhatsApp
                </a>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <slot />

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
                            <img v-if="siteFooter?.logo"
                                 :src="`/storage/${siteFooter.logo}`"
                                 alt="Jaya PC" class="jp-footer-brand img" width="120" height="36" loading="lazy">
                            <img v-else
                                 :src="siteLogo ?? 'https://jayapc.com/wp-content/uploads/2024/12/logo-color-1.png'"
                                 alt="Jaya PC" class="jp-footer-brand img" width="120" height="36" loading="lazy">
                        </Link>
                        <p class="jp-footer-brand-desc">
                            {{ siteFooter?.description ?? 'Toko PC gaming dan office terpercaya di Jakarta. Komponen original, garansi resmi, harga terbaik sejak 2020.' }}
                        </p>
                        <div class="jp-footer-social" aria-label="Media sosial Jaya PC">
                            <template v-if="siteFooter?.social_links?.length">
                                <a v-for="s in siteFooter.social_links" :key="s.icon"
                                   :href="s.link" class="jp-footer-social-link"
                                   target="_blank" rel="noopener" :aria-label="s.icon">
                                    <i :class="socialIconClass(s.icon)"></i>
                                </a>
                            </template>
                            <template v-else>
                                <a :href="waLink" class="jp-footer-social-link" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                                <a href="https://instagram.com/jayapc" class="jp-footer-social-link" target="_blank" rel="noopener" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                                <a href="https://youtube.com/@jayapc" class="jp-footer-social-link" target="_blank" rel="noopener" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a>
                                <a href="https://tiktok.com/@jayapc" class="jp-footer-social-link" target="_blank" rel="noopener" aria-label="TikTok"><i class="fa-brands fa-tiktok"></i></a>
                            </template>
                        </div>
                        <address style="font-style:normal;">
                            <div v-if="siteFooter?.phone" class="jp-footer-contact-item">
                                <i class="fa-solid fa-phone"></i>
                                <a :href="`tel:${siteFooter.phone}`" style="color:inherit;">{{ siteFooter.phone }}</a>
                            </div>
                            <div v-if="siteFooter?.email" class="jp-footer-contact-item">
                                <i class="fa-solid fa-envelope"></i>
                                <a :href="`mailto:${siteFooter.email}`" style="color:inherit;">{{ siteFooter.email }}</a>
                            </div>
                            <div v-if="siteFooter?.address" class="jp-footer-contact-item">
                                <i class="fa-solid fa-location-dot"></i>
                                <span>{{ siteFooter.address }}</span>
                            </div>
                            <div v-if="siteFooter?.opening_hours" class="jp-footer-contact-item">
                                <i class="fa-regular fa-clock"></i>
                                <span>{{ siteFooter.opening_hours }}</span>
                            </div>
                        </address>
                        <Link href="/pc-builder" class="jp-btn jp-btn-accent jp-btn-sm mt-4" style="width:fit-content;">
                            <i class="fa-solid fa-screwdriver-wrench"></i> Rakit PC Sekarang
                        </Link>
                    </div>

                    <!-- Kolom menu dari backend -->
                    <template v-if="siteFooter?.menu_columns?.length">
                        <nav v-for="col in siteFooter.menu_columns" :key="col.title" :aria-label="col.title">
                            <div class="jp-footer-col-title">{{ col.title }}</div>
                            <ul class="jp-footer-links">
                                <li v-for="link in col.links" :key="link.label">
                                    <a :href="link.url"
                                       :style="link.is_highlighted ? 'color:var(--jp-accent);font-weight:600;' : ''">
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
                                <li><a href="/shop?cat=gpu">Graphics Card</a></li>
                                <li><a href="/shop?cat=cpu">Processor (CPU)</a></li>
                                <li><a href="/shop?cat=ram">RAM DDR4 &amp; DDR5</a></li>
                                <li><a href="/shop?cat=storage">SSD &amp; HDD</a></li>
                                <li><a href="/shop?cat=motherboard">Motherboard</a></li>
                                <li><a href="/shop?cat=psu">Power Supply</a></li>
                                <li><a href="/shop?cat=case">PC Case</a></li>
                                <li><a href="/shop?cat=cooling">CPU Cooler</a></li>
                            </ul>
                        </nav>
                        <nav aria-label="Link pre-built">
                            <div class="jp-footer-col-title">Pre-Built &amp; Office</div>
                            <ul class="jp-footer-links">
                                <li><a href="/shop?cat=gaming-pc">Gaming Point (Rakitan)</a></li>
                                <li><a href="/shop?cat=fullset">PC Fullset + Monitor</a></li>
                                <li><a href="/shop?cat=aio">All-in-One PC</a></li>
                                <li><a href="/shop?cat=networking">Networking</a></li>
                                <li><a href="/shop?cat=cctv">CCTV Camera</a></li>
                                <li><a href="/shop?cat=software">Software &amp; Lisensi</a></li>
                            </ul>
                        </nav>
                        <nav aria-label="Link layanan">
                            <div class="jp-footer-col-title">Layanan &amp; Info</div>
                            <ul class="jp-footer-links">
                                <li><a href="/contact">Help &amp; Support</a></li>
                                <li><a href="/contact">Kontak Kami</a></li>
                                <li><a href="/blog">Blog &amp; Tips</a></li>
                            </ul>
                        </nav>
                    </template>

                </div>
            </div>
        </div>

        <div class="jp-container">
            <div class="jp-footer-bottom">
                <p class="jp-footer-copy">
                    <span v-html="siteFooter?.copyright ?? '&copy; 2025 Jaya PC. Semua hak dilindungi.'"></span>
                    <template v-if="siteFooter?.policy_links?.length">
                        <span v-for="pl in siteFooter.policy_links" :key="pl.label">
                            | <a :href="pl.url">{{ pl.label }}</a>
                        </span>
                    </template>
                    <template v-else>
                        | <a href="#">Kebijakan Privasi</a> | <a href="#">Syarat &amp; Ketentuan</a>
                    </template>
                </p>
                <div class="jp-payment-badges" aria-label="Metode pembayaran">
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

    <!-- WhatsApp Float -->
    <a :href="`${waLink}?text=Halo%20Jaya%20PC%2C%20saya%20ingin%20bertanya`"
       class="jp-wa-float" target="_blank" rel="noopener" aria-label="Chat via WhatsApp">
        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
    </a>

    <!-- Back to Top -->
    <button v-show="showBackToTop" class="jp-back-to-top"
            type="button" aria-label="Kembali ke atas" @click="scrollToTop">
        <i class="fa-solid fa-chevron-up" aria-hidden="true"></i>
    </button>
</template>