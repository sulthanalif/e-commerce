<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import Input from '@/components/ui/input/Input.vue';
import Label from '@/components/ui/label/Label.vue';
import Spinner from '@/components/ui/spinner/Spinner.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    AlarmClock,
    ArrowLeft,
    Award,
    BarChart2,
    BookOpen,
    Briefcase,
    CalendarDays,
    Contact,
    Cpu,
    FileText,
    Gamepad2,
    Gift,
    Handshake,
    Images,
    Landmark,
    Info,
    LayoutGrid,
    LifeBuoy,
    ListChecks,
    MessageCircle,
    MessageSquareQuote,
    MessagesSquare,
    Package,
    PanelBottom,
    PanelTop,
    Puzzle,
    Scissors,
    Search,
    Settings,
    ShieldCheck,
    ShoppingBag,
    Sparkles,
    Star,
    Tag,
    Users,
    Wallet,
} from 'lucide-vue-next';
import { computed, reactive } from 'vue';
import { toast } from 'vue-sonner';

interface Permission {
    id: string | number;
    name: string;
}
interface Role {
    id?: string | number;
    name: string;
    permissions: Permission[];
}

const props = defineProps<{ role?: Role | null; permissions: Permission[] }>();

const isEdit = computed(() => !!props.role?.id);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Hak Akses', href: '/roles' },
    { title: isEdit.value ? 'Edit' : 'Tambah', href: '#' },
];

// ── Sections — satu section per menu utama di sidebar ──────────────────────────
const permissionSections = [
    {
        label: 'Dashboard',
        groups: [
            {
                label: 'Dashboard',
                icon: LayoutGrid,
                description: 'Akses masuk ke panel admin',
                permissions: ['dashboard'],
            },
        ],
    },
    {
        label: 'Katalog',
        groups: [
            {
                label: 'Produk & Kategori',
                icon: Package,
                description: 'Kategori, produk, dan brand',
                permissions: [
                    'category-page',
                    'category-create',
                    'category-edit',
                    'category-delete',
                    'product-page',
                    'product-create',
                    'product-edit',
                    'product-delete',
                    'brand-page',
                    'brand-create',
                    'brand-edit',
                    'brand-delete',
                ],
            },
            {
                label: 'Kategori Builder',
                icon: ListChecks,
                description: 'Kategori komponen PC builder',
                permissions: [
                    'pc-builder-category-page',
                    'pc-builder-category-create',
                    'pc-builder-category-edit',
                    'pc-builder-category-delete',
                ],
            },
            {
                label: 'Budget & Kebutuhan',
                icon: Wallet,
                description: 'Master budget tier & jenis kebutuhan PC',
                permissions: [
                    'pc-option-page',
                    'pc-option-create',
                    'pc-option-edit',
                    'pc-option-delete',
                ],
            },
            {
                label: 'Paket PC Builder',
                icon: Cpu,
                description: 'Paket rakitan PC siap beli',
                permissions: [
                    'pc-package-page',
                    'pc-package-create',
                    'pc-package-edit',
                    'pc-package-delete',
                ],
            },
            {
                label: 'Kompatibilitas PC',
                icon: Puzzle,
                description: 'Aturan kecocokan antar komponen',
                permissions: [
                    'pc-compatibility-page',
                    'pc-compatibility-create',
                    'pc-compatibility-edit',
                    'pc-compatibility-delete',
                ],
            },
            {
                label: 'Diskon',
                icon: Tag,
                description: 'Diskon dan promo produk',
                permissions: [
                    'discount-page',
                    'discount-create',
                    'discount-edit',
                    'discount-delete',
                ],
            },
            {
                label: 'Ulasan Produk',
                icon: Star,
                description: 'Moderasi ulasan dari pembeli',
                permissions: ['review-page', 'review-approve', 'review-delete'],
            },
        ],
    },
    {
        label: 'Halaman Depan',
        groups: [
            {
                label: 'Header & Navigasi',
                icon: PanelTop,
                description: 'Logo, menu, dan navigasi atas',
                permissions: [
                    'landingpage-header-page',
                    'landingpage-header-edit',
                ],
            },
            {
                label: 'Partner Brand',
                icon: Handshake,
                description: 'Jadwal banner partner brand',
                permissions: [
                    'landingpage-partner-brand-page',
                    'landingpage-partner-brand-create',
                    'landingpage-partner-brand-edit',
                    'landingpage-partner-brand-delete',
                ],
            },
            {
                label: 'Banner Gaming PC',
                icon: Gamepad2,
                description: 'Banner promosi gaming PC',
                permissions: [
                    'landingpage-gaming-pc-page',
                    'landingpage-gaming-pc-edit',
                ],
            },
            {
                label: 'Telusuri Kategori',
                icon: Search,
                description: 'Kategori pencarian di beranda',
                permissions: [
                    'landingpage-searching-category-page',
                    'landingpage-searching-category-edit',
                ],
            },
            {
                label: 'Produk Unggulan',
                icon: Sparkles,
                description: 'Produk pilihan di beranda',
                permissions: [
                    'landingpage-featured-section-page',
                    'landingpage-featured-section-edit',
                ],
            },
            {
                label: 'Keunggulan Kami',
                icon: Award,
                description: 'Poin keunggulan toko',
                permissions: [
                    'landingpage-why-choose-us-page',
                    'landingpage-why-choose-us-edit',
                ],
            },
            {
                label: 'Testimonial',
                icon: MessageSquareQuote,
                description: 'Testimoni dan statistik pelanggan',
                permissions: [
                    'landingpage-testimonial-page',
                    'landingpage-testimonial-edit',
                ],
            },
            {
                label: 'Footer',
                icon: PanelBottom,
                description: 'Tautan dan info footer',
                permissions: [
                    'landingpage-footer-page',
                    'landingpage-footer-edit',
                ],
            },
            {
                label: 'Help & Support',
                icon: LifeBuoy,
                description: 'FAQ dan kontak bantuan',
                permissions: [
                    'landingpage-help-support-page',
                    'landingpage-help-support-edit',
                ],
            },
            {
                label: 'PC Builder',
                icon: ListChecks,
                description: 'Cara kerja dan FAQ halaman rakit PC',
                permissions: [
                    'landingpage-pc-builder-page',
                    'landingpage-pc-builder-edit',
                ],
            },
            {
                label: 'Event & Promo',
                icon: CalendarDays,
                description: 'Event dan promo landing page',
                permissions: [
                    'landingpage-event-page',
                    'landingpage-event-create',
                    'landingpage-event-edit',
                    'landingpage-event-delete',
                ],
            },
            {
                label: 'Halaman Affiliate',
                icon: Users,
                description: 'Konten landing page program affiliate',
                permissions: ['affiliate-landing-page'],
            },
            {
                label: 'Kontak',
                icon: Contact,
                description: 'Section kontak di landing page',
                permissions: [
                    'landingpage-contact-page',
                    'landingpage-contact-edit',
                ],
            },
            {
                label: 'Portfolio',
                icon: Images,
                description: 'Section portfolio di landing page',
                permissions: [
                    'landingpage-portfolio-page',
                    'landingpage-portfolio-edit',
                ],
            },
            {
                label: 'Kebijakan & Legal',
                icon: FileText,
                description: 'Pusat 4 pilar kebijakan (garansi, retur, privasi, syarat & ketentuan)',
                permissions: [
                    'landingpage-legal-page',
                    'landingpage-legal-edit',
                ],
            },
            {
                label: 'Halaman Kustom',
                icon: FileText,
                description: 'Halaman buatan sendiri lewat page builder',
                permissions: ['page-builder-page'],
            },
        ],
    },
    {
        label: 'Affiliate',
        note: 'Grup Affiliate dan Clipper untuk admin yang mengelola program. Grup Portal Affiliate untuk role "affiliate" sendiri: tanpa itu, affiliate tidak bisa membuka dashboard, komisi, dan penarikannya.',
        groups: [
            {
                label: 'Affiliate',
                icon: Users,
                description:
                    'Kelola anggota, persetujuan, komisi, dan penarikan',
                permissions: [
                    'affiliate-page',
                    'affiliate-approve',
                    'affiliate-commission-page',
                    'affiliate-commission-approve',
                    'affiliate-withdrawal-page',
                    'affiliate-withdrawal-approve',
                    'affiliate-setting',
                ],
            },
            {
                label: 'Clipper',
                icon: Scissors,
                description: 'Review, setujui, dan bayar submission video',
                permissions: ['clipper-page', 'clipper-approve'],
            },
            {
                label: 'Portal Affiliate',
                icon: LayoutGrid,
                description: 'Dashboard milik affiliate: komisi dan penarikan dana',
                permissions: [
                    'affiliate-dashboard',
                    'affiliate-commission',
                    'affiliate-withdrawal',
                ],
            },
        ],
    },
    {
        label: 'Blog',
        groups: [
            {
                label: 'Blog',
                icon: BookOpen,
                description: 'Artikel, kategori blog, dan tag',
                permissions: [
                    'blog-page',
                    'blog-post-create',
                    'blog-post-edit',
                    'blog-post-delete',
                    'blog-category-create',
                    'blog-category-edit',
                    'blog-category-delete',
                    'blog-tag-create',
                    'blog-tag-edit',
                    'blog-tag-delete',
                ],
            },
        ],
    },
    {
        label: 'Karir',
        groups: [
            {
                label: 'Karir',
                icon: Briefcase,
                description: 'Lowongan kerja dan lamaran masuk',
                permissions: [
                    'job-category-page',
                    'job-category-create',
                    'job-category-edit',
                    'job-category-delete',
                    'job-posting-page',
                    'job-posting-create',
                    'job-posting-edit',
                    'job-posting-delete',
                    'job-application-page',
                    'job-application-edit',
                    'job-application-delete',
                ],
            },
        ],
    },
    {
        label: 'Transaksi',
        groups: [
            {
                label: 'Transaksi',
                icon: ShoppingBag,
                description: 'Pesanan dan voucher',
                permissions: [
                    'order-page',
                    'order-create',
                    'order-update-status',
                    'order-update-shipping',
                    'order-shipper',
                    'order-export',
                    'voucher-page',
                    'voucher-create',
                    'voucher-edit',
                    'voucher-delete',
                ],
            },
        ],
    },
    {
        label: 'Layanan Pelanggan',
        groups: [
            {
                label: 'Chat Pelanggan',
                icon: MessageCircle,
                description: 'Membalas live chat dari pelanggan',
                permissions: ['chat-page'],
            },
            {
                label: 'Supervisi Chat',
                icon: MessagesSquare,
                description:
                    'Untuk atasan: cek spam dan terhapus, hapus/pulihkan chat, blokir pengguna, serta hapus permanen chat.',
                permissions: [
                    'chat-manage',
                    'chat-delete',
                    'chat-restore',
                    'chat-block',
                    'chat-force-delete',
                ],
            },
            {
                label: 'Hadiah Poin',
                icon: Gift,
                description: 'Hadiah poin member dan penukarannya',
                permissions: ['point-reward-page'],
            },
        ],
    },
    {
        label: 'Laporan',
        groups: [
            {
                label: 'Laporan',
                icon: BarChart2,
                description: 'Statistik penjualan, produk, dan aktivitas',
                permissions: [
                    'laporan-page',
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
            },
            {
                label: 'Panel Keuangan',
                icon: Landmark,
                description: 'Dashboard dan laporan khusus role finance',
                permissions: ['finance-dashboard', 'laporan-keuangan'],
            },
        ],
    },
    {
        label: 'Manajemen Akses',
        variant: 'warning' as const,
        note: 'Permission sensitif — berikan hanya ke role yang benar-benar memerlukan akses penuh ke sistem.',
        groups: [
            {
                label: 'Manajemen Akses',
                icon: ShieldCheck,
                description:
                    'Pengguna, role, izin, IP blacklist, dan log aktivitas',
                permissions: [
                    'user-page',
                    'user-create',
                    'user-edit',
                    'user-delete',
                    'user-toggle-active',
                    'role-page',
                    'role-create',
                    'role-edit',
                    'role-delete',
                    'permission-page',
                    'permission-create',
                    'permission-edit',
                    'permission-delete',
                    'activity-log-page',
                    'ip-blacklist-page',
                    'ip-blacklist-create',
                    'ip-blacklist-edit',
                    'ip-blacklist-toggle',
                    'ip-blacklist-delete',
                ],
            },
            {
                label: 'Jadwal Login',
                icon: AlarmClock,
                description: 'Batasi jam kerja login untuk akun staff',
                permissions: [
                    'login-schedule-page',
                    'login-schedule-edit',
                ],
            },
        ],
    },
    {
        label: 'Setelan',
        groups: [
            {
                label: 'Setelan',
                icon: Settings,
                description:
                    'Profil toko, pengiriman, pembayaran, karir, dan tampilan',
                permissions: [
                    'setting-store',
                    'setting-shipping',
                    'setting-payment',
                    'career-setting-page',
                    'career-setting-edit',
                    'chat-ai-setting',
                    'appearance-edit',
                ],
            },
        ],
    },
];

const permissionLabels: Record<string, string> = {
    dashboard: 'Dashboard',
    // Pengguna
    'user-page': 'Lihat Pengguna',
    'user-create': 'Tambah',
    'user-edit': 'Edit',
    'user-delete': 'Hapus',
    'user-toggle-active': 'Aktif/Non-aktif',
    // Role & Permission
    'role-page': 'Lihat Role',
    'role-create': 'Tambah',
    'role-edit': 'Edit',
    'role-delete': 'Hapus',
    'permission-page': 'Lihat Izin',
    'permission-create': 'Tambah',
    'permission-edit': 'Edit',
    'permission-delete': 'Hapus',
    // Keamanan
    'activity-log-page': 'Log Aktivitas',
    'ip-blacklist-page': 'Lihat IP Blacklist',
    'ip-blacklist-create': 'Blokir IP',
    'ip-blacklist-edit': 'Edit',
    'ip-blacklist-toggle': 'Aktif/Non-aktif',
    'ip-blacklist-delete': 'Hapus',
    'login-schedule-page': 'Lihat Jadwal',
    'login-schedule-edit': 'Edit',
    // Setelan
    'setting-store': 'Profil Toko',
    'setting-shipping': 'Pengiriman',
    'setting-payment': 'Pembayaran',
    'chat-ai-setting': 'Chat AI',
    'appearance-edit': 'Tampilan',
    // Katalog
    'category-page': 'Lihat Kategori',
    'category-create': 'Tambah',
    'category-edit': 'Edit',
    'category-delete': 'Hapus',
    'product-page': 'Lihat Produk',
    'product-create': 'Tambah',
    'product-edit': 'Edit',
    'product-delete': 'Hapus',
    'brand-page': 'Lihat Brand',
    'brand-create': 'Tambah',
    'brand-edit': 'Edit',
    'brand-delete': 'Hapus',
    'pc-builder-category-page': 'Lihat Kategori Builder',
    'pc-builder-category-create': 'Tambah',
    'pc-builder-category-edit': 'Edit',
    'pc-builder-category-delete': 'Hapus',
    'pc-option-page': 'Lihat Budget & Kebutuhan',
    'pc-option-create': 'Tambah',
    'pc-option-edit': 'Edit',
    'pc-option-delete': 'Hapus',
    'pc-package-page': 'Lihat Paket',
    'pc-package-create': 'Tambah',
    'pc-package-edit': 'Edit',
    'pc-package-delete': 'Hapus',
    'pc-compatibility-page': 'Lihat Aturan',
    'pc-compatibility-create': 'Tambah',
    'pc-compatibility-edit': 'Edit',
    'pc-compatibility-delete': 'Hapus',
    'discount-page': 'Lihat Diskon',
    'discount-create': 'Tambah',
    'discount-edit': 'Edit',
    'discount-delete': 'Hapus',
    // Ulasan
    'review-page': 'Lihat Ulasan',
    'review-approve': 'Setujui',
    'review-delete': 'Hapus',
    // Transaksi
    'order-page': 'Lihat Pesanan',
    'order-create': 'Buat Manual',
    'order-update-status': 'Ubah Status',
    'order-update-shipping': 'Edit Pengiriman',
    'order-shipper': 'Aksi Shipper',
    'order-export': 'Invoice & Label',
    'voucher-page': 'Lihat Voucher',
    'voucher-create': 'Tambah',
    'voucher-edit': 'Edit',
    'voucher-delete': 'Hapus',
    // Laporan
    'laporan-page': 'Akses Laporan',
    'laporan-orders': 'Pesanan',
    'laporan-products': 'Produk Terlaris',
    'laporan-vouchers': 'Voucher',
    'laporan-points': 'Poin Pelanggan',
    'laporan-sales': 'Performa Sales',
    'laporan-stock': 'Stok Produk',
    'laporan-applications': 'Lamaran Kerja',
    'laporan-reviews': 'Ulasan Produk',
    // Laporan Keuangan (admin)
    'laporan-keuangan-diskon': 'Diskon Claim',
    'laporan-keuangan-midtrans': 'Midtrans',
    'laporan-keuangan-shipper': 'Shipper',
    'laporan-keuangan-fee-toko': 'Fee Toko',
    'laporan-keuangan-affiliate': 'Komisi Affiliate',
    'laporan-keuangan-clipper': 'Komisi Clipper',
    // Halaman Depan
    'landingpage-header-page': 'Lihat',
    'landingpage-header-edit': 'Edit',
    'landingpage-partner-brand-page': 'Lihat',
    'landingpage-partner-brand-create': 'Tambah',
    'landingpage-partner-brand-edit': 'Edit',
    'landingpage-partner-brand-delete': 'Hapus',
    'landingpage-gaming-pc-page': 'Lihat',
    'landingpage-gaming-pc-edit': 'Edit',
    'landingpage-searching-category-page': 'Lihat',
    'landingpage-searching-category-edit': 'Edit',
    'landingpage-featured-section-page': 'Lihat',
    'landingpage-featured-section-edit': 'Edit',
    'landingpage-why-choose-us-page': 'Lihat',
    'landingpage-why-choose-us-edit': 'Edit',
    'landingpage-testimonial-page': 'Lihat',
    'landingpage-testimonial-edit': 'Edit',
    'landingpage-footer-page': 'Lihat',
    'landingpage-footer-edit': 'Edit',
    'landingpage-help-support-page': 'Lihat',
    'landingpage-help-support-edit': 'Edit',
    'landingpage-pc-builder-page': 'Lihat',
    'landingpage-pc-builder-edit': 'Edit',
    'landingpage-event-page': 'Lihat',
    'landingpage-event-create': 'Tambah Event',
    'landingpage-event-edit': 'Edit Event',
    'landingpage-event-delete': 'Hapus Event',
    // Blog
    'blog-page': 'Lihat Blog',
    'blog-post-create': 'Tambah Post',
    'blog-post-edit': 'Edit Post',
    'blog-post-delete': 'Hapus Post',
    'blog-category-create': 'Tambah Kategori',
    'blog-category-edit': 'Edit Kategori',
    'blog-category-delete': 'Hapus Kategori',
    'blog-tag-create': 'Tambah Tag',
    'blog-tag-edit': 'Edit Tag',
    'blog-tag-delete': 'Hapus Tag',
    // Karir
    'job-category-page': 'Lihat Kategori',
    'job-category-create': 'Tambah',
    'job-category-edit': 'Edit',
    'job-category-delete': 'Hapus',
    'job-posting-page': 'Lihat Lowongan',
    'job-posting-create': 'Tambah',
    'job-posting-edit': 'Edit',
    'job-posting-delete': 'Hapus',
    'job-application-page': 'Lihat Lamaran',
    'job-application-edit': 'Edit',
    'job-application-delete': 'Hapus',
    'career-setting-page': 'Lihat Setelan',
    'career-setting-edit': 'Edit Setelan',
    // Affiliate (admin)
    'affiliate-page': 'Lihat Daftar',
    'affiliate-approve': 'Setujui / Tolak',
    'affiliate-commission-page': 'Lihat Komisi',
    'affiliate-commission-approve': 'Setujui Komisi',
    'affiliate-withdrawal-page': 'Lihat Penarikan',
    'affiliate-withdrawal-approve': 'Setujui Penarikan',
    'affiliate-setting': 'Setelan Program',
    'affiliate-landing-page': 'Landing Page',
    // Clipper (admin)
    'clipper-page': 'Lihat Submission',
    'clipper-approve': 'Setujui / Tolak / Bayar',
    'affiliate-dashboard': 'Dashboard',
    'affiliate-commission': 'Lihat Komisi',
    'affiliate-withdrawal': 'Ajukan Penarikan',
    // Halaman depan, layanan, keuangan
    'landingpage-contact-page': 'Lihat',
    'landingpage-contact-edit': 'Edit',
    'landingpage-portfolio-page': 'Lihat',
    'landingpage-portfolio-edit': 'Edit',
    'landingpage-legal-page': 'Lihat',
    'landingpage-legal-edit': 'Edit',
    'page-builder-page': 'Kelola Halaman',
    'chat-page': 'Balas Chat',
    'chat-manage': 'Lihat Spam & Terhapus',
    'chat-delete': 'Hapus Chat (Tempat Sampah)',
    'chat-restore': 'Pulihkan & Batalkan Spam',
    'chat-block': 'Blokir Pengguna Chat',
    'chat-force-delete': 'Hapus Permanen Chat',
    'point-reward-page': 'Kelola Hadiah',
    'finance-dashboard': 'Dashboard Keuangan',
    'laporan-keuangan': 'Semua Laporan Keuangan',
};

// ── Computed ─────────────────────────────────────────────────────────────────
const dbPermNames = computed(
    () => new Set(props.permissions.map((p) => p.name)),
);

const filteredSections = computed(() =>
    permissionSections
        .map((section) => ({
            ...section,
            groups: section.groups
                .map((g) => ({
                    ...g,
                    permissions: g.permissions.filter((p) =>
                        dbPermNames.value.has(p),
                    ),
                }))
                .filter((g) => g.permissions.length > 0),
        }))
        .filter((s) => s.groups.length > 0),
);

const rolePermNames = new Set(
    Array.isArray(props.role?.permissions)
        ? props.role!.permissions.map((p: any) => String(p.name))
        : [],
);
const permChecked = reactive<Record<string, boolean>>(
    Object.fromEntries(
        props.permissions.map((p) => [p.name, rolePermNames.has(p.name)]),
    ),
);

function groupCheckState(perms: string[]): boolean | 'indeterminate' {
    const count = perms.filter((p) => permChecked[p]).length;
    if (count === perms.length && perms.length > 0) return true;
    if (count > 0) return 'indeterminate';
    return false;
}

function toggleGroup(perms: string[]) {
    const allChecked = perms.every((p) => permChecked[p]);
    perms.forEach((p) => {
        permChecked[p] = !allChecked;
    });
}

const allPermissions = computed(() =>
    filteredSections.value.flatMap((s) =>
        s.groups.flatMap((g) => g.permissions),
    ),
);

function masterCheckState(): boolean | 'indeterminate' {
    const all = allPermissions.value;
    const count = all.filter((p) => permChecked[p]).length;
    if (all.length > 0 && count === all.length) return true;
    if (count > 0) return 'indeterminate';
    return false;
}

function toggleMasterAll() {
    const all = allPermissions.value;
    const allChecked = all.every((p) => permChecked[p]);
    all.forEach((p) => {
        permChecked[p] = !allChecked;
    });
}

const form = useForm({
    name: props.role?.name ?? '',
    permissions: [] as string[],
});

function onSubmit() {
    form.permissions = Object.entries(permChecked)
        .filter(([, v]) => v)
        .map(([k]) => k);
    const url = isEdit.value
        ? route('roles.update', props.role!.id)
        : route('roles.store');
    const method = isEdit.value ? 'put' : 'post';
    form[method](url, {
        preserveScroll: true,
        onSuccess: () => {
            toast.success(
                isEdit.value
                    ? 'Hak akses berhasil diperbarui.'
                    : 'Hak akses berhasil dibuat.',
            );
            router.visit(route('roles.index'));
        },
        onError: (errors: any) => {
            if (errors.message) toast.error(errors.message);
        },
    });
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Hak Akses' : 'Tambah Hak Akses'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto w-full max-w-5xl flex-1 space-y-6 p-6 pt-4">
            <!-- Header -->
            <div class="flex items-center gap-3">
                <Button
                    variant="ghost"
                    size="icon"
                    @click="router.visit(route('roles.index'))"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Button>
                <div>
                    <h2 class="text-2xl font-bold">
                        {{ isEdit ? 'Edit Hak Akses' : 'Tambah Hak Akses' }}
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        Atur nama dan izin untuk hak akses ini
                    </p>
                </div>
            </div>

            <form @submit.prevent="onSubmit" class="space-y-6">
                <!-- Nama role -->
                <Card data-tour="roles-form-name">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">Informasi Dasar</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="max-w-sm space-y-2">
                            <Label for="name">Nama Hak Akses</Label>
                            <Input
                                id="name"
                                v-model="form.name"
                                placeholder="cth. Operator Gudang, Content Writer"
                                required
                                autofocus
                            />
                            <InputError :message="form.errors.name" />
                        </div>
                    </CardContent>
                </Card>

                <!-- Permissions -->
                <Card data-tour="roles-form-permissions">
                    <CardHeader class="pb-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <CardTitle class="text-base"
                                    >Izin Akses</CardTitle
                                >
                                <p class="mt-0.5 text-xs text-muted-foreground">
                                    Semua permission di bawah berlaku untuk
                                    panel admin
                                    <code class="rounded bg-muted px-1"
                                        >/dashboard</code
                                    >
                                </p>
                            </div>
                            <label
                                class="flex cursor-pointer items-center gap-2 select-none"
                            >
                                <Checkbox
                                    :model-value="masterCheckState()"
                                    @update:model-value="toggleMasterAll"
                                />
                                <span class="text-sm font-medium"
                                    >Pilih Semua</span
                                >
                            </label>
                        </div>
                    </CardHeader>

                    <CardContent class="space-y-8">
                        <div
                            v-for="section in filteredSections"
                            :key="section.label"
                        >
                            <!-- Section header -->
                            <div class="mb-4 flex items-center gap-3">
                                <span
                                    class="text-xs font-bold tracking-wider text-muted-foreground uppercase"
                                >
                                    {{ section.label }}
                                </span>
                                <div class="h-px flex-1 bg-border" />
                            </div>

                            <!-- Section note -->
                            <div
                                v-if="section.note"
                                :class="[
                                    'mb-4 flex items-start gap-2 rounded-lg px-3 py-2.5 text-xs',
                                    section.variant === 'warning'
                                        ? 'border border-orange-400 bg-orange-100 text-orange-900 dark:border-orange-500 dark:bg-orange-950/50 dark:text-orange-200'
                                        : 'border border-sky-400 bg-sky-100 text-sky-900 dark:border-sky-500 dark:bg-sky-950/50 dark:text-sky-200',
                                ]"
                            >
                                <Info class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                <span>{{ section.note }}</span>
                            </div>

                            <!-- Groups dalam section -->
                            <div
                                class="grid gap-3"
                                :class="
                                    section.groups.length === 1
                                        ? 'grid-cols-1'
                                        : 'grid-cols-1 lg:grid-cols-2'
                                "
                            >
                                <div
                                    v-for="group in section.groups"
                                    :key="group.label"
                                    :class="[
                                        'rounded-lg border p-4',
                                        section.variant === 'warning'
                                            ? 'border-orange-300 dark:border-orange-700'
                                            : 'border-border',
                                    ]"
                                >
                                    <!-- Group header -->
                                    <div
                                        class="mb-3 flex items-center justify-between"
                                    >
                                        <div class="flex items-center gap-2">
                                            <component
                                                :is="group.icon"
                                                :class="[
                                                    'h-4 w-4 shrink-0',
                                                    section.variant ===
                                                    'warning'
                                                        ? 'text-orange-600 dark:text-orange-400'
                                                        : 'text-primary',
                                                ]"
                                            />
                                            <div>
                                                <p
                                                    class="text-sm leading-none font-semibold"
                                                >
                                                    {{ group.label }}
                                                </p>
                                                <p
                                                    v-if="group.description"
                                                    class="mt-0.5 text-xs text-muted-foreground"
                                                >
                                                    {{ group.description }}
                                                </p>
                                            </div>
                                        </div>
                                        <label
                                            class="ml-2 flex shrink-0 cursor-pointer items-center gap-1.5 select-none"
                                        >
                                            <Checkbox
                                                :model-value="
                                                    groupCheckState(
                                                        group.permissions,
                                                    )
                                                "
                                                @update:model-value="
                                                    () =>
                                                        toggleGroup(
                                                            group.permissions,
                                                        )
                                                "
                                            />
                                            <span
                                                class="text-xs text-muted-foreground"
                                                >Semua</span
                                            >
                                        </label>
                                    </div>

                                    <!-- Checkboxes -->
                                    <div
                                        class="grid grid-cols-2 gap-2 border-t pt-2 sm:grid-cols-3"
                                    >
                                        <label
                                            v-for="perm in group.permissions"
                                            :key="perm"
                                            class="flex cursor-pointer items-center gap-2 select-none"
                                        >
                                            <Checkbox
                                                v-model="permChecked[perm]"
                                            />
                                            <span class="text-xs leading-tight">
                                                {{
                                                    permissionLabels[perm] ??
                                                    perm
                                                }}
                                            </span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <InputError :message="form.errors.permissions" />
                    </CardContent>
                </Card>

                <!-- Actions -->
                <div class="flex items-center gap-3">
                    <Button type="submit" :disabled="form.processing">
                        <Spinner
                            v-if="form.processing"
                            class="mr-2 animate-spin"
                        />
                        Simpan
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        @click="router.visit(route('roles.index'))"
                    >
                        Batal
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
