<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePanduan } from '@/composables/usePanduan';
import { usePolling } from '@/composables/usePolling';
import axios from 'axios';
import { dashboard } from '@/routes';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Banknote,
    BarChart2,
    BookOpen,
    Briefcase,
    ClipboardList,
    Gift,
    Globe,
    LayoutGrid,
    MapPinned,
    MessagesSquare,
    Scissors,
    Settings,
    ShieldCheck,
    ShoppingBag,
    Users,
} from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';
import AppLogo from './AppLogo.vue';

const { openModal } = usePanduan();

const page = usePage();

const userPermissions = computed(
    () =>
        ((page.props.auth as any).permissions as Record<string, boolean>) || {},
);
const roleName = computed(
    () => (page.props.auth as any).roleName as string | undefined,
);
const isAffiliate = computed(() => roleName.value === 'affiliate');
const isSales = computed(() => roleName.value === 'sales');
const isFinance = computed(() => roleName.value === 'finance');
const isSuperAdmin = computed(() => roleName.value === 'superadmin');

// Jumlah chat yang menunggu balasan. Ikut terbarui tiap pindah halaman (shared prop `chat`),
// ditambah cek ringan tiap 60 detik selama tab aktif untuk staf yang diam di satu halaman.
const chatAwaiting = ref<number>((page.props as any).chat?.count ?? 0);
watch(
    () => (page.props as any).chat?.count,
    (n) => (chatAwaiting.value = n ?? 0),
);
const chatNavItem = computed<NavItem>(() => ({
    title: 'Chat Pelanggan',
    href: route('admin-chat.index'),
    icon: MessagesSquare,
    isActive: route().current('admin-chat.*'),
    badge: chatAwaiting.value,
}));
const chatPoll = usePolling(async () => {
    const { data } = await axios.get('/admin/chat/awaiting');
    chatAwaiting.value = data.awaiting;
    return false;
}, 60_000);
onMounted(() => {
    if ((page.props as any).chat?.staff) chatPoll.start();
});

const can = (permission: string | string[]) => {
    if (Array.isArray(permission)) {
        return permission.some((p) => !!userPermissions.value[p]);
    }

    return !!userPermissions.value[permission];
};

interface NavItemWithPermission extends NavItem {
    permission?: string | string[];
    superadminOnly?: boolean;
}

const rawMainNavItems: NavItemWithPermission[] = [
    {
        title: 'Dashboard',
        href: route('dashboard'),
        icon: LayoutGrid,
        isActive: route().current('dashboard'),
        permission: 'dashboard',
    },
    {
        title: 'Katalog',
        href: '#',
        icon: ShoppingBag,
        isActive: route().current('master.*') || route().current('discounts.*'),
        permission: [
            'category-page',
            'product-page',
            'brand-page',
            'pc-builder-category-page',
            'pc-package-page',
            'pc-compatibility-page',
            'discount-page',
        ],
        dataTour: 'katalog-nav',
        items: [
            {
                title: 'Kategori',
                href: route('master.categories.index'),
                isActive: route().current('master.categories.*'),
                permission: 'category-page',
            },
            {
                title: 'Produk',
                href: route('master.products.index'),
                isActive: route().current('master.products.*'),
                permission: 'product-page',
            },
            {
                title: 'Brand',
                href: route('master.brands.index'),
                isActive: route().current('master.brands.*'),
                permission: 'brand-page',
            },
            {
                title: 'Kategori Builder',
                href: route('master.pc-builder-categories.index'),
                isActive: route().current('master.pc-builder-categories.*'),
                permission: 'pc-builder-category-page',
            },
            {
                title: 'Budget & Kebutuhan',
                href: route('master.pc-options.index'),
                isActive: route().current('master.pc-options.*'),
                permission: 'pc-option-page',
            },
            {
                title: 'Paket PC Builder',
                href: route('master.pc-packages.index'),
                isActive: route().current('master.pc-packages.*'),
                permission: 'pc-package-page',
            },
            {
                title: 'Kompatibilitas PC',
                href: route('master.pc-compatibility.index'),
                isActive: route().current('master.pc-compatibility.*'),
                permission: 'pc-compatibility-page',
            },
            {
                title: 'Diskon',
                href: route('discounts.index'),
                isActive: route().current('discounts.*'),
                permission: 'discount-page',
            },
            {
                title: 'Ulasan Produk',
                href: route('master.reviews.index'),
                isActive: route().current('master.reviews.*'),
                permission: 'review-page',
            },
        ],
    },
    {
        title: 'Halaman Depan',
        href: '#',
        icon: Globe,
        isActive:
            route().current('landingpage.*') || route().current('pages.*'),
        permission: [
            'landingpage-header-page',
            'landingpage-partner-brand-page',
            'landingpage-gaming-pc-page',
            'landingpage-searching-category-page',
            'landingpage-featured-section-page',
            'landingpage-why-choose-us-page',
            'landingpage-testimonial-page',
            'landingpage-footer-page',
            'landingpage-contact-page',
            'landingpage-help-support-page',
            'landingpage-pc-builder-page',
            'landingpage-event-page',
            'landingpage-portfolio-page',
            'landingpage-legal-page',
            'affiliate-landing-page',
            'page-builder-page',
        ],
        items: [
            {
                title: 'Header & Navigasi',
                href: route('landingpage.header.index'),
                isActive: route().current('landingpage.header.index'),
                permission: 'landingpage-header-page',
            },
            {
                title: 'Partner Brand',
                href: route('landingpage.partner-brand.index'),
                isActive: route().current('landingpage.partner-brand.*'),
                permission: 'landingpage-partner-brand-page',
            },
            {
                title: 'Banner Gaming PC',
                href: route('landingpage.gaming-pc.index'),
                isActive: route().current('landingpage.gaming-pc.index'),
                permission: 'landingpage-gaming-pc-page',
            },
            {
                title: 'Telusuri Kategori',
                href: route('landingpage.searching-category.index'),
                isActive: route().current(
                    'landingpage.searching-category.index',
                ),
                permission: 'landingpage-searching-category-page',
            },
            {
                title: 'Produk Unggulan',
                href: route('landingpage.featured-section.index'),
                isActive: route().current('landingpage.featured-section.index'),
                permission: 'landingpage-featured-section-page',
            },
            {
                title: 'Keunggulan Kami',
                href: route('landingpage.why-choose-us.index'),
                isActive: route().current('landingpage.why-choose-us.index'),
                permission: 'landingpage-why-choose-us-page',
            },
            {
                title: 'Testimonial',
                href: route('landingpage.testimonial.index'),
                isActive: route().current('landingpage.testimonial.index'),
                permission: 'landingpage-testimonial-page',
            },
            {
                title: 'Footer',
                href: route('landingpage.footer.index'),
                isActive: route().current('landingpage.footer.index'),
                permission: 'landingpage-footer-page',
            },
            {
                title: 'Kontak',
                href: route('landingpage.contact.index'),
                isActive: route().current('landingpage.contact.*'),
                permission: 'landingpage-contact-page',
            },
            {
                title: 'Help & Support',
                href: route('landingpage.help-support.index'),
                isActive: route().current('landingpage.help-support.*'),
                permission: 'landingpage-help-support-page',
            },
            {
                title: 'PC Builder',
                href: route('landingpage.pc-builder-section.index'),
                isActive: route().current('landingpage.pc-builder-section.*'),
                permission: 'landingpage-pc-builder-page',
            },
            {
                title: 'Event & Promo',
                href: route('landingpage.events.index'),
                isActive: route().current('landingpage.events.*'),
                permission: 'landingpage-event-page',
            },
            {
                title: 'Portfolio',
                href: route('landingpage.portfolio.index'),
                isActive: route().current('landingpage.portfolio.*'),
                permission: 'landingpage-portfolio-page',
            },
            {
                title: 'Halaman Affiliate',
                href: route('landingpage.affiliate.index'),
                isActive: route().current('landingpage.affiliate.*'),
                permission: 'affiliate-landing-page',
            },
            {
                title: 'Kebijakan & Legal',
                href: route('landingpage.legal.index'),
                isActive: route().current('landingpage.legal.*'),
                permission: 'landingpage-legal-page',
            },
            {
                title: 'Halaman Kustom',
                href: route('pages.index'),
                isActive: route().current('pages.*'),
                permission: 'page-builder-page',
            },
        ],
    },
    {
        title: 'Affiliate',
        href: '#',
        icon: Users,
        isActive:
            route().current('affiliates.*') ||
            route().current('affiliate-commissions.*') ||
            route().current('affiliate-withdrawals.*') ||
            route().current('affiliate-commission-rules.*') ||
            route().current('clipper.*') ||
            route().current('clipper-jobs.*') ||
            route().current('admin-settings.clipper.*'),
        permission: [
            'affiliate-page',
            'affiliate-commission-page',
            'affiliate-withdrawal-page',
            'affiliate-setting',
            'clipper-page',
        ],
        items: [
            {
                title: 'Daftar Affiliate',
                href: route('affiliates.index'),
                isActive: route().current('affiliates.*'),
                permission: 'affiliate-page',
            },
            {
                title: 'Komisi',
                href: route('affiliate-commissions.index'),
                isActive: route().current('affiliate-commissions.*'),
                permission: 'affiliate-commission-page',
            },
            {
                title: 'Komisi Khusus',
                href: route('affiliate-commission-rules.index'),
                isActive: route().current('affiliate-commission-rules.*'),
                permission: 'affiliate-setting',
            },
            {
                title: 'Penarikan',
                href: route('affiliate-withdrawals.index'),
                isActive: route().current('affiliate-withdrawals.*'),
                permission: 'affiliate-withdrawal-page',
            },
            {
                title: 'Clipper Jobs',
                href: route('clipper-jobs.index'),
                isActive: route().current('clipper-jobs.*'),
                permission: 'clipper-page',
            },
            {
                title: 'Clipper Submissions',
                href: route('clipper.index'),
                isActive: route().current('clipper.*'),
                permission: 'clipper-page',
            },
        ],
    },
    {
        title: 'Blog',
        href: '#',
        icon: BookOpen,
        isActive: route().current('blogs.*'),
        permission: ['blog-page'],
        items: [
            {
                title: 'Post',
                href: route('blogs.posts.index'),
                isActive: route().current('blogs.posts.*'),
                permission: 'blog-page',
            },
            {
                title: 'Kategori',
                href: route('blogs.categories.index'),
                isActive: route().current('blogs.categories.*'),
                permission: 'blog-page',
            },
            {
                title: 'Tag',
                href: route('blogs.tags.index'),
                isActive: route().current('blogs.tags.*'),
                permission: 'blog-page',
            },
        ],
    },
    {
        title: 'Karir',
        href: '#',
        icon: Briefcase,
        isActive: route().current('careers.*'),
        permission: [
            'job-category-page',
            'job-posting-page',
            'job-application-page',
        ],
        items: [
            {
                title: 'Kategori Lowongan',
                href: route('careers.job-categories.index'),
                isActive: route().current('careers.job-categories.*'),
                permission: 'job-category-page',
            },
            {
                title: 'Lowongan Kerja',
                href: route('careers.job-postings.index'),
                isActive: route().current('careers.job-postings.*'),
                permission: 'job-posting-page',
            },
            {
                title: 'Lamaran Masuk',
                href: route('careers.job-applications.index'),
                isActive: route().current('careers.job-applications.*'),
                permission: 'job-application-page',
            },
        ],
    },
    {
        title: 'Transaksi',
        href: '#',
        icon: ClipboardList,
        isActive: route().current('transactions.*'),
        permission: ['order-page', 'voucher-page'],
        items: [
            {
                title: 'Pesanan',
                href: route('transactions.orders.index'),
                isActive: route().current('transactions.orders.*'),
                permission: 'order-page',
            },
            {
                title: 'Voucher',
                href: route('transactions.vouchers.index'),
                isActive: route().current('transactions.vouchers.*'),
                permission: 'voucher-page',
            },
        ],
    },
    {
        title: 'Poin Member',
        href: '#',
        icon: Gift,
        isActive: route().current('point-rewards.*'),
        permission: 'point-reward-page',
        items: [
            {
                title: 'Hadiah Poin',
                href: route('point-rewards.index'),
                isActive: route().current('point-rewards.index'),
                permission: 'point-reward-page',
            },
            {
                title: 'Penukaran Poin',
                href: route('point-rewards.redemptions'),
                isActive: route().current('point-rewards.redemptions'),
                permission: 'point-reward-page',
            },
        ],
    },
    {
        title: 'Laporan',
        href: '#',
        icon: BarChart2,
        isActive: route().current('reports.*'),
        permission: [
            'laporan-orders',
            'laporan-products',
            'laporan-vouchers',
            'laporan-points',
            'laporan-sales',
            'laporan-stock',
            'laporan-applications',
            'laporan-reviews',
            'laporan-keuangan-diskon',
            'laporan-keuangan-midtrans',
            'laporan-keuangan-shipper',
            'laporan-keuangan-fee-toko',
            'laporan-keuangan-affiliate',
            'laporan-keuangan-clipper',
        ],
        dataTour: 'laporan-nav',
        items: [
            {
                title: 'Pesanan',
                href: route('reports.orders'),
                isActive: route().current('reports.orders'),
                permission: 'laporan-orders',
            },
            {
                title: 'Produk Terlaris',
                href: route('reports.products'),
                isActive: route().current('reports.products'),
                permission: 'laporan-products',
            },
            {
                title: 'Analisis Produk',
                href: route('reports.product-analytics'),
                isActive: route().current('reports.product-analytics'),
                permission: 'laporan-products',
            },
            {
                title: 'Voucher',
                href: route('reports.vouchers'),
                isActive: route().current('reports.vouchers'),
                permission: 'laporan-vouchers',
            },
            {
                title: 'Poin Pelanggan',
                href: route('reports.points'),
                isActive: route().current('reports.points'),
                permission: 'laporan-points',
            },
            {
                title: 'Performa Sales',
                href: route('reports.sales'),
                isActive: route().current('reports.sales'),
                permission: 'laporan-sales',
            },
            {
                title: 'Stok Produk',
                href: route('reports.stock'),
                isActive: route().current('reports.stock'),
                permission: 'laporan-stock',
            },
            {
                title: 'Lamaran Kerja',
                href: route('reports.applications'),
                isActive: route().current('reports.applications'),
                permission: 'laporan-applications',
            },
            {
                title: 'Ulasan Produk',
                href: route('reports.reviews'),
                isActive: route().current('reports.reviews'),
                permission: 'laporan-reviews',
            },
            {
                title: 'Diskon Claim',
                href: route('reports.finance.discounts'),
                isActive: route().current('reports.finance.discounts'),
                permission: 'laporan-keuangan-diskon',
            },
            {
                title: 'Midtrans',
                href: route('reports.finance.midtrans'),
                isActive: route().current('reports.finance.midtrans'),
                permission: 'laporan-keuangan-midtrans',
            },
            {
                title: 'Shipper',
                href: route('reports.finance.shipper'),
                isActive: route().current('reports.finance.shipper'),
                permission: 'laporan-keuangan-shipper',
            },
            {
                title: 'Fee Toko',
                href: route('reports.finance.fee-toko'),
                isActive: route().current('reports.finance.fee-toko'),
                permission: 'laporan-keuangan-fee-toko',
            },
            {
                title: 'Komisi Affiliate',
                href: route('reports.finance.affiliate'),
                isActive: route().current('reports.finance.affiliate'),
                permission: 'laporan-keuangan-affiliate',
            },
            {
                title: 'Komisi Clipper',
                href: route('reports.finance.clipper'),
                isActive: route().current('reports.finance.clipper'),
                permission: 'laporan-keuangan-clipper',
            },
        ],
    },
    {
        title: 'Manajemen Akses',
        href: '#',
        icon: ShieldCheck,
        isActive:
            route().current('users.*') ||
            route().current('roles.*') ||
            route().current('permissions.*') ||
            route().current('activity-logs.*') ||
            route().current('ip-blacklists.*') ||
            route().current('error-logs.*') ||
            route().current('login-schedule.*') ||
            route().current('authentication.*'),
        permission: [
            'user-page',
            'role-page',
            'permission-page',
            'activity-log-page',
            'ip-blacklist-page',
            'login-schedule-page',
        ],
        dataTour: 'access-nav',
        items: [
            {
                title: 'Pengguna',
                href: route('users.index'),
                isActive: route().current('users.*'),
                permission: 'user-page',
            },
            {
                title: 'Hak Akses',
                href: route('roles.index'),
                isActive: route().current('roles.*'),
                permission: 'role-page',
                dataTour: 'access-nav-roles',
            },
            {
                title: 'Izin',
                href: route('permissions.index'),
                isActive: route().current('permissions.*'),
                permission: 'permission-page',
                dataTour: 'access-nav-permissions',
            },
            {
                title: 'Log Aktivitas',
                href: route('activity-logs.index'),
                isActive: route().current('activity-logs.*'),
                permission: 'activity-log-page',
                dataTour: 'access-nav-logs',
            },
            {
                title: 'IP Blacklist',
                href: route('ip-blacklists.index'),
                isActive: route().current('ip-blacklists.*'),
                permission: 'ip-blacklist-page',
                dataTour: 'access-nav-ip-blacklist',
            },
            {
                title: 'Jadwal Login',
                href: route('login-schedule.index'),
                isActive: route().current('login-schedule.*'),
                permission: 'login-schedule-page',
            },
            {
                title: 'Log Error',
                href: route('error-logs.index'),
                isActive: route().current('error-logs.*'),
                superadminOnly: true,
            },
            {
                title: 'Autentikasi',
                href: route('authentication.index'),
                isActive: route().current('authentication.*'),
                superadminOnly: true,
            },
        ],
    },
    {
        title: 'Setelan',
        href: '#',
        icon: Settings,
        isActive: route().current('admin-settings.*'),
        permission: [
            'setting-store',
            'setting-shipping',
            'setting-payment',
            'career-setting-page',
            'chat-ai-setting',
            'affiliate-setting',
            'setting-notification',
        ],
        items: [
            {
                title: 'Profil Toko',
                href: route('admin-settings.profile.index'),
                isActive: route().current('admin-settings.profile.*'),
                permission: 'setting-store',
            },
            {
                title: 'Pengiriman',
                href: route('admin-settings.shipping.index'),
                isActive: route().current('admin-settings.shipping.*'),
                permission: 'setting-shipping',
            },
            {
                title: 'Pembayaran',
                href: route('admin-settings.payment.index'),
                isActive: route().current('admin-settings.payment.*'),
                permission: 'setting-payment',
            },
            {
                title: 'Promo & Poin',
                href: route('admin-settings.promo.index'),
                isActive: route().current('admin-settings.promo.*'),
                permission: 'setting-payment',
            },
            {
                title: 'Setelan Karir',
                href: route('admin-settings.career.index'),
                isActive: route().current('admin-settings.career.*'),
                permission: 'career-setting-page',
            },
            {
                title: 'Chat AI',
                href: route('admin-settings.chat-ai.index'),
                isActive: route().current('admin-settings.chat-ai.*'),
                permission: 'chat-ai-setting',
            },
            {
                title: 'Notifikasi & Chat',
                href: route('admin-settings.notification.index'),
                isActive: route().current('admin-settings.notification.*'),
                permission: 'setting-notification',
            },
            {
                title: 'Setelan Affiliate',
                href: route('admin-settings.affiliate.index'),
                isActive: route().current('admin-settings.affiliate.*'),
                permission: 'affiliate-setting',
            },
            {
                title: 'Setelan Clipper',
                href: route('admin-settings.clipper.index'),
                isActive: route().current('admin-settings.clipper.*'),
                permission: 'affiliate-setting',
            },
        ],
    },
    {
        title: 'Panduan',
        href: '#',
        icon: MapPinned,
        isActive: false,
        action: () => openModal(),
    },
];

const mainNavItems = computed(() => {
    return rawMainNavItems
        .map((item) => {
            if (item.items) {
                const filteredChildren = item.items.filter((child) => {
                    if (child.superadminOnly && !isSuperAdmin.value)
                        return false;
                    return !child.permission || can(child.permission);
                });

                return {
                    ...item,
                    items: filteredChildren,
                };
            }

            return item;
        })
        .flatMap((item) =>
            // Chat Pelanggan ditaruh tepat di bawah Dashboard.
            item.title === 'Dashboard' && can('chat-page')
                ? [item, chatNavItem.value]
                : [item],
        )
        .filter((item) => {
            if (item.permission && !can(item.permission)) {
                return false;
            }

            if (item.items) {
                return item.items.length > 0;
            }

            return true;
        });
});

const salesNavItems = computed<NavItem[]>(() => [
    {
        title: 'Dashboard',
        href: route('sales-dashboard.index'),
        icon: LayoutGrid,
        isActive: route().current('sales-dashboard.index'),
    },
    ...(can('chat-page') ? [chatNavItem.value] : []),
    {
        title: 'Pesanan',
        href: route('sales-dashboard.orders.index'),
        icon: ClipboardList,
        isActive: route().current('sales-dashboard.orders.*'),
    },
]);

const affiliateNavItems: NavItem[] = [
    {
        title: 'Dashboard Affiliate',
        href: route('affiliate-dashboard.index'),
        icon: LayoutGrid,
        isActive: route().current('affiliate-dashboard.index'),
    },
    {
        title: 'Komisi Saya',
        href: route('affiliate-dashboard.commissions'),
        icon: BarChart2,
        isActive: route().current('affiliate-dashboard.commissions'),
    },
    {
        title: 'Penarikan',
        href: route('affiliate-dashboard.withdrawals'),
        icon: Banknote,
        isActive: route().current('affiliate-dashboard.withdrawals'),
    },
    {
        title: 'Rekening & Dompet',
        href: route('affiliate-dashboard.bank-accounts.index'),
        icon: Briefcase,
        isActive: route().current('affiliate-dashboard.bank-accounts.*'),
    },
    {
        title: 'Clipper',
        href: route('affiliate-dashboard.clipper.index'),
        icon: Scissors,
        isActive: route().current('affiliate-dashboard.clipper.*'),
    },
];

const rawFinanceNavItems: NavItemWithPermission[] = [
    {
        title: 'Dashboard Keuangan',
        href: route('finance.dashboard'),
        icon: Banknote,
        isActive: route().current('finance.dashboard'),
        permission: 'finance-dashboard',
    },
    {
        title: 'Laporan',
        href: '#',
        icon: BarChart2,
        isActive: route().current('finance.report.*'),
        permission: 'laporan-keuangan',
        items: [
            {
                title: 'Voucher Claim',
                href: route('finance.report.vouchers'),
                isActive: route().current('finance.report.vouchers'),
                permission: 'laporan-keuangan',
            },
            {
                title: 'Diskon Claim',
                href: route('finance.report.discounts'),
                isActive: route().current('finance.report.discounts'),
                permission: 'laporan-keuangan',
            },
            {
                title: 'Midtrans',
                href: route('finance.report.midtrans'),
                isActive: route().current('finance.report.midtrans'),
                permission: 'laporan-keuangan',
            },
            {
                title: 'Shipper',
                href: route('finance.report.shipper'),
                isActive: route().current('finance.report.shipper'),
                permission: 'laporan-keuangan',
            },
            {
                title: 'Fee Toko',
                href: route('finance.report.fee-toko'),
                isActive: route().current('finance.report.fee-toko'),
                permission: 'laporan-keuangan',
            },
            {
                title: 'Komisi Affiliate',
                href: route('finance.report.affiliate'),
                isActive: route().current('finance.report.affiliate'),
                permission: 'laporan-keuangan',
            },
            {
                title: 'Clipper',
                href: route('finance.report.clipper'),
                isActive: route().current('finance.report.clipper'),
                permission: 'laporan-keuangan',
            },
        ],
    },
];

const financeNavItems = computed(() => {
    return rawFinanceNavItems
        .map((item) => {
            if (item.items) {
                const filteredChildren = item.items.filter(
                    (child) => !child.permission || can(child.permission),
                );
                return { ...item, items: filteredChildren };
            }
            return item;
        })
        .filter((item) => {
            if (item.permission && !can(item.permission)) return false;
            if (item.items) return item.items.length > 0;
            return true;
        });
});

const footerNavItems: NavItem[] = [
    // {
    //     title: 'Github Repo',
    //     href: 'https://github.com/laravel/vue-starter-kit',
    //     icon: Folder,
    // },
    // {
    //     title: 'Documentation',
    //     href: 'https://laravel.com/docs/starter-kits#vue',
    //     icon: BookOpen,
    // },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain
                :items="
                    isAffiliate
                        ? affiliateNavItems
                        : isSales
                          ? salesNavItems
                          : isFinance
                            ? financeNavItems
                            : mainNavItems
                "
            />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
