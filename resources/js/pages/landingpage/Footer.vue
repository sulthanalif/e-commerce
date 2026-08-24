<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    Briefcase,
    Clock,
    Copyright,
    ExternalLink,
    Flame,
    Image as ImageIcon,
    LayoutDashboard,
    Mail,
    MapPin,
    Phone,
    Plus,
    Save,
    Share2,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Brand {
    id: string;
    name: string;
}

interface FooterData {
    id: string;
    logo: string;
    description: string;
    social_links: { icon: string; link: string }[];
    phone: string;
    email: string;
    opening_hours: string;
    address: string;
    menu_columns: {
        title: string;
        links: { label: string; url: string; is_highlighted: boolean }[];
    }[];
    brand_ids: string[];
    copyright: string;
    policy_links: { label: string; url: string }[];
}

const props = defineProps<{ footer: FooterData; brands: Brand[] }>();

const sortedBrands = computed(() =>
    [...props.brands].sort((a, b) => a.name.localeCompare(b.name)),
);

const SOCIAL_OPTIONS = [
    { value: 'whatsapp', label: 'WhatsApp', icon: 'fa-brands fa-whatsapp' },
    { value: 'instagram', label: 'Instagram', icon: 'fa-brands fa-instagram' },
    { value: 'youtube', label: 'YouTube', icon: 'fa-brands fa-youtube' },
    { value: 'tiktok', label: 'TikTok', icon: 'fa-brands fa-tiktok' },
    { value: 'facebook', label: 'Facebook', icon: 'fa-brands fa-facebook-f' },
    { value: 'twitter', label: 'Twitter / X', icon: 'fa-brands fa-x-twitter' },
    { value: 'linkedin', label: 'LinkedIn', icon: 'fa-brands fa-linkedin-in' },
];

const socialIconClass = (icon: string) => {
    if (icon.startsWith('fa-')) return icon;
    const map: Record<string, string> = {
        whatsapp: 'fa-brands fa-whatsapp',
        instagram: 'fa-brands fa-instagram',
        youtube: 'fa-brands fa-youtube',
        tiktok: 'fa-brands fa-tiktok',
        facebook: 'fa-brands fa-facebook-f',
        twitter: 'fa-brands fa-x-twitter',
        x: 'fa-brands fa-x-twitter',
        linkedin: 'fa-brands fa-linkedin-in',
    };
    return map[icon.toLowerCase()] ?? `fa-brands fa-${icon.toLowerCase()}`;
};

const form = useForm({
    _method: 'PUT',
    logo: null as File | null,
    description: props.footer?.description ?? '',
    social_links: props.footer?.social_links?.length
        ? props.footer.social_links
        : [{ icon: 'whatsapp', link: '' }],
    phone: props.footer?.phone ?? '',
    email: props.footer?.email ?? '',
    opening_hours: props.footer?.opening_hours ?? '',
    address: props.footer?.address ?? '',
    menu_columns: props.footer?.menu_columns?.length
        ? props.footer.menu_columns
        : [
              {
                  title: 'MENU',
                  links: [{ label: '', url: '', is_highlighted: false }],
              },
          ],
    brand_ids: props.footer?.brand_ids ?? [],
    copyright:
        props.footer?.copyright ?? '© 2025 Jaya PC. Semua hak dilindungi.',
    policy_links: props.footer?.policy_links?.length
        ? props.footer.policy_links
        : [{ label: 'Kebijakan Privasi', url: '#' }],
});

// Logo preview
const logoPreview = ref(
    props.footer?.logo ? `/storage/${props.footer.logo}` : null,
);
const handleLogoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

// Social links
const addSocial = () => form.social_links.push({ icon: 'instagram', link: '' });
const removeSocial = (i: number) => form.social_links.splice(i, 1);

// Menu columns
const addColumn = () => {
    if (form.menu_columns.length < 4)
        form.menu_columns.push({
            title: 'KOLOM BARU',
            links: [{ label: '', url: '', is_highlighted: false }],
        });
};
const removeColumn = (i: number) => form.menu_columns.splice(i, 1);
const addLink = (ci: number) =>
    form.menu_columns[ci].links.push({
        label: '',
        url: '',
        is_highlighted: false,
    });
const removeLink = (ci: number, li: number) =>
    form.menu_columns[ci].links.splice(li, 1);

// Brand toggle
const toggleBrand = (id: string) => {
    const ids = [...form.brand_ids];
    const idx = ids.indexOf(id);
    idx === -1 ? ids.push(id) : ids.splice(idx, 1);
    form.brand_ids = ids;
};

// Policy links
const addPolicy = () => form.policy_links.push({ label: '', url: '#' });
const removePolicy = (i: number) => form.policy_links.splice(i, 1);

const submit = () => {
    form.put(route('landingpage.footer.update'), { preserveScroll: true });
};

const breadcrumbs = [{ title: 'Footer Settings', href: '#' }];
</script>

<template>
    <Teleport to="head">
        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
        />
    </Teleport>
    <Head title="Footer Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="mx-auto max-w-7xl space-y-6 p-6">
            <!-- ── Header ── -->
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">
                        Pengaturan Footer
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola semua konten footer halaman publik Jaya PC.
                    </p>
                </div>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    size="lg"
                    class="px-8 shadow-lg shadow-primary/20"
                >
                    <Save class="mr-2 h-4 w-4" /> Simpan Perubahan
                </Button>
            </div>

            <!-- ══════════════════════════════════════════
                 BARIS 1 — Logo & Deskripsi | Informasi Kontak
            ══════════════════════════════════════════ -->
            <div
                data-tour="lp-footer-info"
                class="grid grid-cols-1 gap-6 lg:grid-cols-2"
            >
                <!-- Logo & Deskripsi -->
                <Card>
                    <CardHeader class="border-b pb-4">
                        <CardTitle class="flex items-center gap-2"
                            ><ImageIcon class="h-4 w-4 text-blue-600" /> Logo &
                            Deskripsi</CardTitle
                        >
                    </CardHeader>
                    <CardContent class="space-y-4 pt-5">
                        <!-- Logo Upload -->
                        <div>
                            <Label class="mb-2 block text-sm font-medium"
                                >Logo Toko</Label
                            >
                            <div
                                class="group relative flex h-32 w-full cursor-pointer items-center justify-center overflow-hidden rounded-xl border-2 border-dashed bg-slate-50"
                            >
                                <img
                                    v-if="logoPreview"
                                    :src="logoPreview"
                                    class="max-h-24 object-contain"
                                />
                                <div v-else class="text-center">
                                    <ImageIcon
                                        class="mx-auto mb-1 h-8 w-8 text-slate-300"
                                    />
                                    <span class="text-xs text-muted-foreground"
                                        >Klik untuk upload logo</span
                                    >
                                </div>
                                <Label
                                    class="absolute inset-0 flex cursor-pointer items-center justify-center bg-black/30 text-xs font-semibold text-white opacity-0 transition-all group-hover:opacity-100"
                                >
                                    Ganti Logo
                                    <input
                                        type="file"
                                        class="hidden"
                                        accept="image/png,image/webp,image/jpeg"
                                        @change="handleLogoChange"
                                    />
                                </Label>
                            </div>
                            <div
                                class="mt-1.5 space-y-0.5 text-[9px] leading-relaxed text-muted-foreground"
                            >
                                <p>
                                    <span class="font-semibold text-foreground"
                                        >Format:</span
                                    >
                                    PNG, WEBP, JPG · Maks.
                                    <span class="font-semibold">2 MB</span>
                                </p>
                                <p>
                                    <span class="font-semibold text-foreground"
                                        >Rekomendasi:</span
                                    >
                                    <span class="font-semibold">180×36px</span>
                                </p>
                            </div>
                        </div>
                        <!-- Deskripsi -->
                        <div>
                            <Label class="mb-2 block text-sm font-medium"
                                >Deskripsi Singkat</Label
                            >
                            <Textarea
                                v-model="form.description"
                                placeholder="Toko PC gaming dan office terpercaya di Jakarta. Komponen original, garansi resmi, harga terbaik sejak 2020."
                                rows="5"
                            />
                        </div>
                    </CardContent>
                </Card>

                <!-- Informasi Kontak -->
                <Card>
                    <CardHeader class="border-b pb-4">
                        <CardTitle class="flex items-center gap-2"
                            ><Phone class="h-4 w-4 text-blue-600" /> Informasi
                            Kontak</CardTitle
                        >
                        <p class="mt-1 text-xs text-muted-foreground">
                            Data ini mengisi kolom
                            <strong>"Hubungi Kami"</strong> yang selalu tampil
                            di footer.
                        </p>
                    </CardHeader>
                    <CardContent class="space-y-4 pt-5">
                        <div>
                            <Label
                                class="mb-2 block flex items-center gap-1.5 text-sm font-medium"
                            >
                                <Phone class="h-3.5 w-3.5 text-slate-400" /> No.
                                Telepon / WhatsApp
                            </Label>
                            <Input
                                v-model="form.phone"
                                placeholder="0812-8009-7479"
                                class="h-10"
                            />
                        </div>
                        <div>
                            <Label
                                class="mb-2 block flex items-center gap-1.5 text-sm font-medium"
                            >
                                <Mail class="h-3.5 w-3.5 text-slate-400" />
                                Email Support
                            </Label>
                            <Input
                                v-model="form.email"
                                placeholder="info@jayapc.com"
                                type="email"
                                class="h-10"
                            />
                        </div>
                        <div>
                            <Label
                                class="mb-2 block flex items-center gap-1.5 text-sm font-medium"
                            >
                                <Clock class="h-3.5 w-3.5 text-slate-400" /> Jam
                                Operasional
                            </Label>
                            <Input
                                v-model="form.opening_hours"
                                placeholder="Senin–Sabtu 09.00–18.00 WIB"
                                class="h-10"
                            />
                        </div>
                        <div>
                            <Label
                                class="mb-2 block flex items-center gap-1.5 text-sm font-medium"
                            >
                                <MapPin class="h-3.5 w-3.5 text-slate-400" />
                                Alamat
                            </Label>
                            <Textarea
                                v-model="form.address"
                                rows="2"
                                placeholder="Jakarta, Indonesia"
                            />
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- ══════════════════════════════════════════
                 BARIS 2 — Media Sosial
            ══════════════════════════════════════════ -->
            <Card data-tour="lp-footer-social">
                <CardHeader class="border-b pb-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <CardTitle class="flex items-center gap-2"
                                ><Share2 class="h-4 w-4 text-blue-600" /> Media
                                Sosial</CardTitle
                            >
                            <p class="mt-1 text-xs text-muted-foreground">
                                Ikon sosial media yang tampil di kolom brand
                                footer.
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            @click="addSocial"
                            :disabled="form.social_links.length >= 7"
                        >
                            <Plus class="mr-1.5 h-4 w-4" /> Tambah Platform
                        </Button>
                    </div>
                </CardHeader>
                <CardContent class="pt-5">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div
                            v-for="(s, i) in form.social_links"
                            :key="i"
                            class="flex items-center gap-3 rounded-xl border bg-slate-50/50 p-4"
                        >
                            <!-- Icon preview -->
                            <div
                                class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-lg border-2 bg-white text-blue-600 shadow-sm"
                            >
                                <i
                                    :class="socialIconClass(s.icon)"
                                    class="text-lg"
                                ></i>
                            </div>
                            <!-- Fields -->
                            <div class="grid min-w-0 flex-1 grid-cols-2 gap-2">
                                <div>
                                    <Label
                                        class="mb-1 block text-xs text-muted-foreground"
                                        >Platform</Label
                                    >
                                    <select
                                        v-model="s.icon"
                                        class="h-10 w-full rounded-lg border bg-white px-3 py-2 text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    >
                                        <option
                                            v-for="opt in SOCIAL_OPTIONS"
                                            :key="opt.value"
                                            :value="opt.value"
                                        >
                                            {{ opt.label }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <Label
                                        class="mb-1 block text-xs text-muted-foreground"
                                        >URL Profil</Label
                                    >
                                    <Input
                                        v-model="s.link"
                                        placeholder="https://..."
                                        class="h-10"
                                    />
                                </div>
                            </div>
                            <!-- Remove -->
                            <Button
                                v-if="form.social_links.length > 1"
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="flex-shrink-0 text-slate-400 hover:text-destructive"
                                @click="removeSocial(i)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- ══════════════════════════════════════════
                 BARIS 3 — Brand Partner
            ══════════════════════════════════════════ -->
            <Card data-tour="lp-footer-brand-partner">
                <CardHeader class="border-b pb-4">
                    <CardTitle class="flex items-center gap-2"
                        ><Briefcase class="h-4 w-4 text-blue-600" /> Brand
                        Partner</CardTitle
                    >
                    <p class="mt-1 text-xs text-muted-foreground">
                        Pilih brand yang ditampilkan di marquee atas footer.
                    </p>
                </CardHeader>
                <CardContent class="pt-5">
                    <div class="flex flex-wrap gap-3">
                        <div
                            v-for="brand in sortedBrands"
                            :key="brand.id"
                            @click="toggleBrand(brand.id)"
                            class="flex cursor-pointer items-center gap-2 rounded-lg border-2 px-4 py-2.5 transition-all select-none hover:bg-slate-50"
                            :class="
                                form.brand_ids.includes(brand.id)
                                    ? 'border-blue-600 bg-blue-50/60 text-blue-700'
                                    : 'border-slate-200 text-slate-600'
                            "
                        >
                            <div
                                class="pointer-events-none flex h-4 w-4 flex-shrink-0 items-center justify-center rounded border-2 transition-colors"
                                :class="
                                    form.brand_ids.includes(brand.id)
                                        ? 'border-blue-600 bg-blue-600'
                                        : 'border-slate-300 bg-white'
                                "
                            >
                                <svg
                                    v-if="form.brand_ids.includes(brand.id)"
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="h-2.5 w-2.5 text-white"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="3.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <polyline
                                        points="20 6 9 17 4 12"
                                    ></polyline>
                                </svg>
                            </div>
                            <span
                                class="text-sm font-bold tracking-wide uppercase"
                                >{{ brand.name }}</span
                            >
                        </div>
                        <p
                            v-if="!brands.length"
                            class="py-2 text-sm text-muted-foreground"
                        >
                            Belum ada brand. Tambahkan di
                            <strong>Master → Brands</strong>.
                        </p>
                    </div>
                </CardContent>
            </Card>

            <!-- ══════════════════════════════════════════
                 BARIS 4 — Kolom Navigasi Footer
            ══════════════════════════════════════════ -->
            <Card data-tour="lp-footer-columns">
                <CardHeader class="border-b pb-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <CardTitle class="flex items-center gap-2"
                                ><LayoutDashboard
                                    class="h-4 w-4 text-blue-600"
                                />
                                Kolom Navigasi Footer</CardTitle
                            >
                            <p class="mt-1 text-xs text-muted-foreground">
                                Kelola link di setiap kolom menu footer. Kolom
                                <strong>"Hubungi Kami"</strong> diisi otomatis
                                dari data kontak di atas.
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            @click="addColumn"
                            :disabled="form.menu_columns.length >= 4"
                        >
                            <Plus class="mr-1.5 h-4 w-4" /> Tambah Kolom
                        </Button>
                    </div>
                </CardHeader>
                <CardContent class="pt-6">
                    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                        <div
                            v-for="(col, ci) in form.menu_columns"
                            :key="ci"
                            class="overflow-hidden rounded-xl border bg-slate-50/40"
                        >
                            <!-- Column Header -->
                            <div
                                class="flex items-center gap-2 border-b bg-slate-100/70 p-4"
                            >
                                <Input
                                    v-model="col.title"
                                    class="flex-1 bg-white text-sm font-bold tracking-wide uppercase"
                                    placeholder="JUDUL KOLOM"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="flex-shrink-0 text-slate-400 hover:bg-red-50 hover:text-destructive"
                                    @click="removeColumn(ci)"
                                    title="Hapus kolom"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>

                            <!-- Links -->
                            <div class="space-y-3 p-4">
                                <div
                                    v-for="(link, li) in col.links"
                                    :key="li"
                                    class="space-y-2.5 rounded-lg border bg-white p-3 shadow-sm"
                                >
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1">
                                            <Label
                                                class="mb-1 block text-xs text-muted-foreground"
                                                >Label</Label
                                            >
                                            <Input
                                                v-model="link.label"
                                                placeholder="Contoh: Blog & Tips"
                                                class="h-9"
                                            />
                                        </div>
                                        <Button
                                            v-if="col.links.length > 1"
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="mt-5 flex-shrink-0 text-slate-400 hover:text-destructive"
                                            @click="removeLink(ci, li)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                    <div>
                                        <Label
                                            class="mb-1 block text-xs text-muted-foreground"
                                            >URL</Label
                                        >
                                        <Input
                                            v-model="link.url"
                                            placeholder="/blog"
                                            class="h-9"
                                        />
                                    </div>
                                    <div class="flex items-center gap-2 pt-0.5">
                                        <Checkbox
                                            :id="`high-${ci}-${li}`"
                                            :checked="link.is_highlighted"
                                            @update:checked="
                                                (val: boolean) =>
                                                    (link.is_highlighted = val)
                                            "
                                        />
                                        <Label
                                            :for="`high-${ci}-${li}`"
                                            class="flex cursor-pointer items-center gap-1 text-xs text-slate-600"
                                        >
                                            Highlight link ini
                                            <Flame
                                                class="h-3.5 w-3.5 text-orange-500"
                                            />
                                        </Label>
                                    </div>
                                </div>

                                <Button
                                    type="button"
                                    variant="outline"
                                    class="w-full border-dashed text-sm text-muted-foreground hover:text-foreground"
                                    @click="addLink(ci)"
                                >
                                    <Plus class="mr-1.5 h-4 w-4" /> Tambah Link
                                </Button>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- ══════════════════════════════════════════
                 BARIS 5 — Copyright & Policy Links
            ══════════════════════════════════════════ -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <!-- Copyright -->
                <Card data-tour="lp-footer-copyright">
                    <CardHeader class="border-b pb-4">
                        <CardTitle class="flex items-center gap-2"
                            ><Copyright class="h-4 w-4 text-blue-600" /> Teks
                            Copyright</CardTitle
                        >
                        <p class="mt-1 text-xs text-muted-foreground">
                            Muncul di pojok kiri bawah footer.
                        </p>
                    </CardHeader>
                    <CardContent class="space-y-3 pt-5">
                        <Input
                            v-model="form.copyright"
                            placeholder="&copy; 2025 Jaya PC. Semua hak dilindungi."
                            class="h-10"
                        />
                        <p class="text-xs text-muted-foreground">
                            Bisa pakai HTML:
                            <code
                                class="rounded bg-slate-100 px-1 py-0.5 text-[11px]"
                                >&amp;copy;</code
                            >
                            untuk simbol ©.
                        </p>
                        <!-- Live preview -->
                        <div class="rounded-lg border bg-slate-900 px-4 py-2.5">
                            <span
                                v-html="
                                    form.copyright || '&copy; 2025 Jaya PC.'
                                "
                                class="text-xs font-medium text-slate-400"
                            ></span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Policy Links -->
                <Card data-tour="lp-footer-policy">
                    <CardHeader class="border-b pb-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <CardTitle class="flex items-center gap-2"
                                    ><ExternalLink
                                        class="h-4 w-4 text-blue-600"
                                    />
                                    Link Kebijakan</CardTitle
                                >
                                <p class="mt-1 text-xs text-muted-foreground">
                                    Tampil di sebelah copyright di baris paling
                                    bawah.
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addPolicy"
                                :disabled="form.policy_links.length >= 5"
                            >
                                <Plus class="mr-1 h-3.5 w-3.5" /> Tambah
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent class="space-y-3 pt-5">
                        <div
                            v-for="(p, i) in form.policy_links"
                            :key="i"
                            class="flex items-center gap-3 rounded-lg border bg-slate-50/50 p-3"
                        >
                            <div class="flex-1">
                                <Label
                                    class="mb-1 block text-xs text-muted-foreground"
                                    >Label</Label
                                >
                                <Input
                                    v-model="p.label"
                                    placeholder="Kebijakan Privasi"
                                    class="h-9"
                                />
                            </div>
                            <div class="flex-1">
                                <Label
                                    class="mb-1 block text-xs text-muted-foreground"
                                    >URL</Label
                                >
                                <Input
                                    v-model="p.url"
                                    placeholder="/kebijakan-privasi"
                                    class="h-9"
                                />
                            </div>
                            <Button
                                v-if="form.policy_links.length > 1"
                                type="button"
                                variant="ghost"
                                size="icon"
                                class="mt-5 flex-shrink-0 text-slate-400 hover:text-destructive"
                                @click="removePolicy(i)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- ══════════════════════════════════════════
                 BARIS 6 — Preview Footer
            ══════════════════════════════════════════ -->
            <div
                data-tour="lp-footer-preview"
                class="overflow-hidden rounded-2xl border border-slate-200 shadow-sm"
            >
                <div
                    class="flex items-center gap-2 border-b border-slate-200 bg-slate-100 px-4 py-3"
                >
                    <div class="flex gap-1.5">
                        <span class="h-3 w-3 rounded-full bg-red-400"></span>
                        <span class="h-3 w-3 rounded-full bg-yellow-400"></span>
                        <span class="h-3 w-3 rounded-full bg-green-400"></span>
                    </div>
                    <span class="mx-auto font-mono text-xs text-slate-400"
                        >preview — Footer di halaman publik</span
                    >
                </div>

                <div
                    class="pointer-events-none select-none"
                    style="background: #0d1117; color: #fff"
                >
                    <!-- Brand Marquee -->
                    <div
                        v-if="form.brand_ids.length"
                        style="
                            border-bottom: 1px solid #1e293b;
                            padding: 0.5rem 1.5rem;
                            display: flex;
                            flex-wrap: wrap;
                            gap: 0.75rem;
                            justify-content: center;
                        "
                    >
                        <span
                            v-for="id in form.brand_ids.slice(0, 10)"
                            :key="id"
                            style="
                                font-size: 0.56rem;
                                font-weight: 900;
                                color: #334155;
                                text-transform: uppercase;
                                letter-spacing: 0.12em;
                                font-style: italic;
                            "
                        >
                            {{ brands.find((b) => b.id === id)?.name }}
                        </span>
                    </div>

                    <!-- Footer Grid: Brand + 3 menu cols + Hubungi Kami -->
                    <div
                        style="
                            padding: 1.5rem;
                            display: grid;
                            grid-template-columns: 1.4fr repeat(3, 1fr) 1.2fr;
                            gap: 1rem;
                        "
                    >
                        <!-- Kolom Brand -->
                        <div>
                            <div
                                v-if="!logoPreview"
                                style="
                                    height: 1.25rem;
                                    width: 4.5rem;
                                    background: #1e293b;
                                    border-radius: 0.25rem;
                                    margin-bottom: 0.6rem;
                                "
                            ></div>
                            <img
                                v-else
                                :src="logoPreview"
                                style="
                                    height: 1.25rem;
                                    object-fit: contain;
                                    opacity: 0.85;
                                    margin-bottom: 0.6rem;
                                "
                            />
                            <p
                                style="
                                    font-size: 0.56rem;
                                    color: #475569;
                                    line-height: 1.5;
                                    margin-bottom: 0.6rem;
                                "
                            >
                                {{ form.description || 'Deskripsi toko...' }}
                            </p>
                            <div
                                style="
                                    display: flex;
                                    gap: 0.35rem;
                                    margin-bottom: 0.6rem;
                                    flex-wrap: wrap;
                                "
                            >
                                <span
                                    v-for="s in form.social_links"
                                    :key="s.icon"
                                    style="
                                        width: 1.5rem;
                                        height: 1.5rem;
                                        border-radius: 0.3rem;
                                        border: 1px solid #1e293b;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        color: #475569;
                                        font-size: 0.6rem;
                                    "
                                >
                                    <i :class="socialIconClass(s.icon)"></i>
                                </span>
                            </div>
                            <div
                                style="
                                    font-size: 0.55rem;
                                    color: #475569;
                                    margin-bottom: 0.2rem;
                                "
                            >
                                📞 {{ form.phone || '—' }}
                            </div>
                            <div
                                style="
                                    font-size: 0.55rem;
                                    color: #475569;
                                    margin-bottom: 0.2rem;
                                "
                            >
                                ✉ {{ form.email || '—' }}
                            </div>
                            <div style="font-size: 0.55rem; color: #475569">
                                📍 {{ form.address || '—' }}
                            </div>
                        </div>

                        <!-- Kolom Menu -->
                        <div
                            v-for="(col, i) in form.menu_columns.slice(0, 3)"
                            :key="i"
                        >
                            <h4
                                style="
                                    font-size: 0.58rem;
                                    font-weight: 900;
                                    letter-spacing: 0.1em;
                                    text-transform: uppercase;
                                    border-left: 2px solid #2563eb;
                                    padding-left: 0.4rem;
                                    margin-bottom: 0.6rem;
                                    color: #fff;
                                "
                            >
                                {{ col.title || '—' }}
                            </h4>
                            <ul style="list-style: none; padding: 0; margin: 0">
                                <li
                                    v-for="(l, j) in col.links.slice(0, 8)"
                                    :key="j"
                                    style="
                                        font-size: 0.56rem;
                                        margin-bottom: 0.25rem;
                                        display: flex;
                                        align-items: center;
                                        gap: 0.25rem;
                                    "
                                    :style="
                                        l.is_highlighted
                                            ? 'color:#f97316;font-weight:700;'
                                            : 'color:#475569;'
                                    "
                                >
                                    {{ l.label || '—' }}
                                    <span
                                        v-if="l.is_highlighted"
                                        style="font-size: 0.5rem"
                                        >🔥</span
                                    >
                                </li>
                            </ul>
                        </div>

                        <!-- Kolom Hubungi Kami -->
                        <div>
                            <h4
                                style="
                                    font-size: 0.58rem;
                                    font-weight: 900;
                                    letter-spacing: 0.1em;
                                    text-transform: uppercase;
                                    border-left: 2px solid #2563eb;
                                    padding-left: 0.4rem;
                                    margin-bottom: 0.6rem;
                                    color: #fff;
                                "
                            >
                                Hubungi Kami
                            </h4>
                            <ul style="list-style: none; padding: 0; margin: 0">
                                <li
                                    style="
                                        font-size: 0.56rem;
                                        color: #60a5fa;
                                        margin-bottom: 0.25rem;
                                    "
                                >
                                    📞 {{ form.phone || '0812-8009-7479' }}
                                </li>
                                <li
                                    style="
                                        font-size: 0.56rem;
                                        color: #4ade80;
                                        margin-bottom: 0.25rem;
                                    "
                                >
                                    💬 WhatsApp
                                </li>
                                <li
                                    style="
                                        font-size: 0.56rem;
                                        color: #60a5fa;
                                        margin-bottom: 0.25rem;
                                    "
                                >
                                    ✉ {{ form.email || 'info@jayapc.com' }}
                                </li>
                                <li
                                    style="
                                        font-size: 0.56rem;
                                        color: #475569;
                                        margin-bottom: 0.25rem;
                                    "
                                >
                                    📍
                                    {{ form.address || 'Jakarta, Indonesia' }}
                                </li>
                                <li style="font-size: 0.56rem; color: #475569">
                                    🕐
                                    {{
                                        form.opening_hours ||
                                        'Senin–Sabtu 09.00–18.00'
                                    }}
                                </li>
                            </ul>
                            <div
                                style="
                                    margin-top: 0.6rem;
                                    background: #f97316;
                                    color: #fff;
                                    font-size: 0.55rem;
                                    font-weight: 700;
                                    padding: 0.3rem 0.5rem;
                                    border-radius: 0.3rem;
                                    text-align: center;
                                "
                            >
                                ⚙ Rakit PC Sekarang
                            </div>
                        </div>
                    </div>

                    <!-- Footer Bottom -->
                    <div
                        style="
                            border-top: 1px solid #1e293b;
                            padding: 0.65rem 1.5rem;
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            flex-wrap: wrap;
                            gap: 0.5rem;
                        "
                    >
                        <span
                            v-html="form.copyright || '© 2025 Jaya PC.'"
                            style="
                                font-size: 0.56rem;
                                color: #334155;
                                font-weight: 700;
                                letter-spacing: 0.05em;
                            "
                        ></span>
                        <div style="display: flex; gap: 0.5rem">
                            <span
                                v-for="(p, i) in form.policy_links"
                                :key="i"
                                style="font-size: 0.54rem; color: #334155"
                                >| {{ p.label }}</span
                            >
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
