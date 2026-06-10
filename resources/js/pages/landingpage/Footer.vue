<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Save, Phone, Mail, Clock, MapPin,
    Plus, Trash2, Image as ImageIcon,
    LayoutDashboard, Briefcase, Flame, Share2,
    Copyright, ExternalLink,
} from 'lucide-vue-next';
import { ref } from 'vue';

interface Brand { id: string; name: string }

interface FooterData {
    id: string;
    logo: string;
    description: string;
    social_links: { icon: string; link: string }[];
    phone: string;
    email: string;
    opening_hours: string;
    address: string;
    menu_columns: { title: string; links: { label: string; url: string; is_highlighted: boolean }[] }[];
    brand_ids: string[];
    copyright: string;
    policy_links: { label: string; url: string }[];
}

const props = defineProps<{ footer: FooterData; brands: Brand[] }>();

const SOCIAL_OPTIONS = [
    { value: 'whatsapp',   label: 'WhatsApp',   icon: 'fa-brands fa-whatsapp' },
    { value: 'instagram',  label: 'Instagram',   icon: 'fa-brands fa-instagram' },
    { value: 'youtube',    label: 'YouTube',     icon: 'fa-brands fa-youtube' },
    { value: 'tiktok',     label: 'TikTok',      icon: 'fa-brands fa-tiktok' },
    { value: 'facebook',   label: 'Facebook',    icon: 'fa-brands fa-facebook-f' },
    { value: 'twitter',    label: 'Twitter / X', icon: 'fa-brands fa-x-twitter' },
    { value: 'linkedin',   label: 'LinkedIn',    icon: 'fa-brands fa-linkedin-in' },
]

const socialIconClass = (icon: string) => {
    if (icon.startsWith('fa-')) return icon
    const map: Record<string, string> = {
        whatsapp:  'fa-brands fa-whatsapp',
        instagram: 'fa-brands fa-instagram',
        youtube:   'fa-brands fa-youtube',
        tiktok:    'fa-brands fa-tiktok',
        facebook:  'fa-brands fa-facebook-f',
        twitter:   'fa-brands fa-x-twitter',
        x:         'fa-brands fa-x-twitter',
        linkedin:  'fa-brands fa-linkedin-in',
    }
    return map[icon.toLowerCase()] ?? `fa-brands fa-${icon.toLowerCase()}`
}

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
        : [{ title: 'MENU', links: [{ label: '', url: '', is_highlighted: false }] }],
    brand_ids: props.footer?.brand_ids ?? [],
    copyright: props.footer?.copyright ?? '© 2025 Jaya PC. Semua hak dilindungi.',
    policy_links: props.footer?.policy_links?.length
        ? props.footer.policy_links
        : [{ label: 'Kebijakan Privasi', url: '#' }],
});

// Logo preview
const logoPreview = ref(props.footer?.logo ? `/storage/${props.footer.logo}` : null);
const handleLogoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) { form.logo = file; logoPreview.value = URL.createObjectURL(file) }
};

// Social links
const addSocial = () => form.social_links.push({ icon: 'instagram', link: '' });
const removeSocial = (i: number) => form.social_links.splice(i, 1);

// Menu columns
const addColumn = () => {
    if (form.menu_columns.length < 4)
        form.menu_columns.push({ title: 'KOLOM BARU', links: [{ label: '', url: '', is_highlighted: false }] });
};
const removeColumn = (i: number) => form.menu_columns.splice(i, 1);
const addLink = (ci: number) => form.menu_columns[ci].links.push({ label: '', url: '', is_highlighted: false });
const removeLink = (ci: number, li: number) => form.menu_columns[ci].links.splice(li, 1);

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
    form.post(route('landingpage.footer.update', props.footer.id), { preserveScroll: true });
};

const breadcrumbs = [{ title: 'Footer Settings', href: '#' }];
</script>

<template>
    <Teleport to="head">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    </Teleport>
    <Head title="Footer Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-6 max-w-7xl mx-auto">

            <!-- ── Header ── -->
            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">Pengaturan Footer</h2>
                    <p class="text-muted-foreground text-sm mt-1">Kelola semua konten footer halaman publik Jaya PC.</p>
                </div>
                <Button type="submit" :disabled="form.processing" size="lg" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <!-- ══════════════════════════════════════════
                 BARIS 1 — Logo & Deskripsi | Informasi Kontak
            ══════════════════════════════════════════ -->
            <div data-tour="lp-footer-info" class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- Logo & Deskripsi -->
                <Card>
                    <CardHeader class="border-b pb-4">
                        <CardTitle class="flex items-center gap-2"><ImageIcon class="w-4 h-4 text-blue-600" /> Logo & Deskripsi</CardTitle>
                    </CardHeader>
                    <CardContent class="pt-5 space-y-4">
                        <!-- Logo Upload -->
                        <div>
                            <Label class="text-sm font-medium mb-2 block">Logo Toko</Label>
                            <div class="relative h-32 w-full rounded-xl border-2 border-dashed flex items-center justify-center bg-slate-50 group overflow-hidden cursor-pointer">
                                <img v-if="logoPreview" :src="logoPreview" class="max-h-24 object-contain" />
                                <div v-else class="text-center">
                                    <ImageIcon class="w-8 h-8 text-slate-300 mx-auto mb-1" />
                                    <span class="text-xs text-muted-foreground">Klik untuk upload logo</span>
                                </div>
                                <Label class="absolute inset-0 cursor-pointer flex items-center justify-center opacity-0 group-hover:opacity-100 bg-black/30 transition-all text-xs font-semibold text-white">
                                    Ganti Logo
                                    <input type="file" class="hidden" accept="image/png,image/webp,image/jpeg" @change="handleLogoChange" />
                                </Label>
                            </div>
                            <div class="space-y-0.5 text-[9px] text-muted-foreground leading-relaxed mt-1.5">
                                <p><span class="font-semibold text-foreground">Format:</span> PNG, WEBP, JPG · Maks. <span class="font-semibold">2 MB</span></p>
                                <p><span class="font-semibold text-foreground">Rekomendasi:</span> <span class="font-semibold">180×36px</span></p>
                            </div>
                        </div>
                        <!-- Deskripsi -->
                        <div>
                            <Label class="text-sm font-medium mb-2 block">Deskripsi Singkat</Label>
                            <Textarea v-model="form.description"
                                      placeholder="Toko PC gaming dan office terpercaya di Jakarta. Komponen original, garansi resmi, harga terbaik sejak 2020."
                                      rows="5" />
                        </div>
                    </CardContent>
                </Card>

                <!-- Informasi Kontak -->
                <Card>
                    <CardHeader class="border-b pb-4">
                        <CardTitle class="flex items-center gap-2"><Phone class="w-4 h-4 text-blue-600" /> Informasi Kontak</CardTitle>
                        <p class="text-xs text-muted-foreground mt-1">Data ini mengisi kolom <strong>"Hubungi Kami"</strong> yang selalu tampil di footer.</p>
                    </CardHeader>
                    <CardContent class="pt-5 space-y-4">
                        <div>
                            <Label class="text-sm font-medium mb-2 block flex items-center gap-1.5">
                                <Phone class="w-3.5 h-3.5 text-slate-400" /> No. Telepon / WhatsApp
                            </Label>
                            <Input v-model="form.phone" placeholder="0812-8009-7479" class="h-10" />
                        </div>
                        <div>
                            <Label class="text-sm font-medium mb-2 block flex items-center gap-1.5">
                                <Mail class="w-3.5 h-3.5 text-slate-400" /> Email Support
                            </Label>
                            <Input v-model="form.email" placeholder="info@jayapc.com" type="email" class="h-10" />
                        </div>
                        <div>
                            <Label class="text-sm font-medium mb-2 block flex items-center gap-1.5">
                                <Clock class="w-3.5 h-3.5 text-slate-400" /> Jam Operasional
                            </Label>
                            <Input v-model="form.opening_hours" placeholder="Senin–Sabtu 09.00–18.00 WIB" class="h-10" />
                        </div>
                        <div>
                            <Label class="text-sm font-medium mb-2 block flex items-center gap-1.5">
                                <MapPin class="w-3.5 h-3.5 text-slate-400" /> Alamat
                            </Label>
                            <Textarea v-model="form.address" rows="2" placeholder="Jakarta, Indonesia" />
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
                            <CardTitle class="flex items-center gap-2"><Share2 class="w-4 h-4 text-blue-600" /> Media Sosial</CardTitle>
                            <p class="text-xs text-muted-foreground mt-1">Ikon sosial media yang tampil di kolom brand footer.</p>
                        </div>
                        <Button type="button" variant="outline" @click="addSocial" :disabled="form.social_links.length >= 7">
                            <Plus class="w-4 h-4 mr-1.5" /> Tambah Platform
                        </Button>
                    </div>
                </CardHeader>
                <CardContent class="pt-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div v-for="(s, i) in form.social_links" :key="i"
                             class="flex items-center gap-3 p-4 rounded-xl border bg-slate-50/50">
                            <!-- Icon preview -->
                            <div class="w-10 h-10 flex-shrink-0 rounded-lg bg-white border-2 flex items-center justify-center text-blue-600 shadow-sm">
                                <i :class="socialIconClass(s.icon)" class="text-lg"></i>
                            </div>
                            <!-- Fields -->
                            <div class="flex-1 grid grid-cols-2 gap-2 min-w-0">
                                <div>
                                    <Label class="text-xs text-muted-foreground mb-1 block">Platform</Label>
                                    <select v-model="s.icon"
                                            class="w-full text-sm border rounded-lg px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 h-10">
                                        <option v-for="opt in SOCIAL_OPTIONS" :key="opt.value" :value="opt.value">
                                            {{ opt.label }}
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <Label class="text-xs text-muted-foreground mb-1 block">URL Profil</Label>
                                    <Input v-model="s.link" placeholder="https://..." class="h-10" />
                                </div>
                            </div>
                            <!-- Remove -->
                            <Button v-if="form.social_links.length > 1"
                                    type="button" variant="ghost" size="icon"
                                    class="flex-shrink-0 text-slate-400 hover:text-destructive"
                                    @click="removeSocial(i)">
                                <Trash2 class="w-4 h-4" />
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
                    <CardTitle class="flex items-center gap-2"><Briefcase class="w-4 h-4 text-blue-600" /> Brand Partner</CardTitle>
                    <p class="text-xs text-muted-foreground mt-1">Pilih brand yang ditampilkan di marquee atas footer.</p>
                </CardHeader>
                <CardContent class="pt-5">
                    <div class="flex flex-wrap gap-3">
                        <div v-for="brand in brands" :key="brand.id"
                             @click="toggleBrand(brand.id)"
                             class="flex items-center gap-2 px-4 py-2.5 rounded-lg border-2 cursor-pointer transition-all hover:bg-slate-50 select-none"
                             :class="form.brand_ids.includes(brand.id)
                                 ? 'border-blue-600 bg-blue-50/60 text-blue-700'
                                 : 'border-slate-200 text-slate-600'">
                            <div class="w-4 h-4 flex-shrink-0 rounded border-2 flex items-center justify-center pointer-events-none transition-colors"
                                 :class="form.brand_ids.includes(brand.id)
                                     ? 'bg-blue-600 border-blue-600'
                                     : 'bg-white border-slate-300'">
                                <svg v-if="form.brand_ids.includes(brand.id)"
                                     xmlns="http://www.w3.org/2000/svg" class="w-2.5 h-2.5 text-white"
                                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"></polyline>
                                </svg>
                            </div>
                            <span class="text-sm font-bold uppercase tracking-wide">{{ brand.name }}</span>
                        </div>
                        <p v-if="!brands.length" class="text-sm text-muted-foreground py-2">
                            Belum ada brand. Tambahkan di <strong>Master → Brands</strong>.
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
                            <CardTitle class="flex items-center gap-2"><LayoutDashboard class="w-4 h-4 text-blue-600" /> Kolom Navigasi Footer</CardTitle>
                            <p class="text-xs text-muted-foreground mt-1">
                                Kelola link di setiap kolom menu footer. Kolom <strong>"Hubungi Kami"</strong> diisi otomatis dari data kontak di atas.
                            </p>
                        </div>
                        <Button type="button" variant="outline" @click="addColumn" :disabled="form.menu_columns.length >= 4">
                            <Plus class="w-4 h-4 mr-1.5" /> Tambah Kolom
                        </Button>
                    </div>
                </CardHeader>
                <CardContent class="pt-6">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div v-for="(col, ci) in form.menu_columns" :key="ci"
                             class="rounded-xl border bg-slate-50/40 overflow-hidden">

                            <!-- Column Header -->
                            <div class="flex items-center gap-2 p-4 bg-slate-100/70 border-b">
                                <Input v-model="col.title"
                                       class="font-bold uppercase bg-white text-sm tracking-wide flex-1"
                                       placeholder="JUDUL KOLOM" />
                                <Button type="button" variant="ghost" size="icon"
                                        class="flex-shrink-0 text-slate-400 hover:text-destructive hover:bg-red-50"
                                        @click="removeColumn(ci)"
                                        title="Hapus kolom">
                                    <Trash2 class="w-4 h-4" />
                                </Button>
                            </div>

                            <!-- Links -->
                            <div class="p-4 space-y-3">
                                <div v-for="(link, li) in col.links" :key="li"
                                     class="rounded-lg border bg-white p-3 space-y-2.5 shadow-sm">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1">
                                            <Label class="text-xs text-muted-foreground mb-1 block">Label</Label>
                                            <Input v-model="link.label" placeholder="Contoh: Blog & Tips" class="h-9" />
                                        </div>
                                        <Button v-if="col.links.length > 1"
                                                type="button" variant="ghost" size="icon"
                                                class="flex-shrink-0 mt-5 text-slate-400 hover:text-destructive"
                                                @click="removeLink(ci, li)">
                                            <Trash2 class="w-3.5 h-3.5" />
                                        </Button>
                                    </div>
                                    <div>
                                        <Label class="text-xs text-muted-foreground mb-1 block">URL</Label>
                                        <Input v-model="link.url" placeholder="/blog" class="h-9" />
                                    </div>
                                    <div class="flex items-center gap-2 pt-0.5">
                                        <Checkbox :id="`high-${ci}-${li}`"
                                                  :checked="link.is_highlighted"
                                                  @update:checked="(val: boolean) => link.is_highlighted = val" />
                                        <Label :for="`high-${ci}-${li}`" class="text-xs cursor-pointer flex items-center gap-1 text-slate-600">
                                            Highlight link ini <Flame class="w-3.5 h-3.5 text-orange-500" />
                                        </Label>
                                    </div>
                                </div>

                                <Button type="button" variant="outline"
                                        class="w-full border-dashed text-sm text-muted-foreground hover:text-foreground"
                                        @click="addLink(ci)">
                                    <Plus class="w-4 h-4 mr-1.5" /> Tambah Link
                                </Button>
                            </div>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- ══════════════════════════════════════════
                 BARIS 5 — Copyright & Policy Links
            ══════════════════════════════════════════ -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- Copyright -->
                <Card data-tour="lp-footer-copyright">
                    <CardHeader class="border-b pb-4">
                        <CardTitle class="flex items-center gap-2"><Copyright class="w-4 h-4 text-blue-600" /> Teks Copyright</CardTitle>
                        <p class="text-xs text-muted-foreground mt-1">Muncul di pojok kiri bawah footer.</p>
                    </CardHeader>
                    <CardContent class="pt-5 space-y-3">
                        <Input v-model="form.copyright"
                               placeholder="&copy; 2025 Jaya PC. Semua hak dilindungi."
                               class="h-10" />
                        <p class="text-xs text-muted-foreground">
                            Bisa pakai HTML: <code class="bg-slate-100 px-1 py-0.5 rounded text-[11px]">&amp;copy;</code> untuk simbol ©.
                        </p>
                        <!-- Live preview -->
                        <div class="rounded-lg border bg-slate-900 px-4 py-2.5">
                            <span v-html="form.copyright || '&copy; 2025 Jaya PC.'"
                                  class="text-xs text-slate-400 font-medium"></span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Policy Links -->
                <Card data-tour="lp-footer-policy">
                    <CardHeader class="border-b pb-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <CardTitle class="flex items-center gap-2"><ExternalLink class="w-4 h-4 text-blue-600" /> Link Kebijakan</CardTitle>
                                <p class="text-xs text-muted-foreground mt-1">Tampil di sebelah copyright di baris paling bawah.</p>
                            </div>
                            <Button type="button" variant="outline" size="sm" @click="addPolicy" :disabled="form.policy_links.length >= 5">
                                <Plus class="w-3.5 h-3.5 mr-1" /> Tambah
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent class="pt-5 space-y-3">
                        <div v-for="(p, i) in form.policy_links" :key="i"
                             class="flex items-center gap-3 p-3 rounded-lg border bg-slate-50/50">
                            <div class="flex-1">
                                <Label class="text-xs text-muted-foreground mb-1 block">Label</Label>
                                <Input v-model="p.label" placeholder="Kebijakan Privasi" class="h-9" />
                            </div>
                            <div class="flex-1">
                                <Label class="text-xs text-muted-foreground mb-1 block">URL</Label>
                                <Input v-model="p.url" placeholder="/kebijakan-privasi" class="h-9" />
                            </div>
                            <Button v-if="form.policy_links.length > 1"
                                    type="button" variant="ghost" size="icon"
                                    class="flex-shrink-0 mt-5 text-slate-400 hover:text-destructive"
                                    @click="removePolicy(i)">
                                <Trash2 class="w-4 h-4" />
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- ══════════════════════════════════════════
                 BARIS 6 — Preview Footer
            ══════════════════════════════════════════ -->
            <div data-tour="lp-footer-preview" class="rounded-2xl overflow-hidden border border-slate-200 shadow-sm">
                <div class="bg-slate-100 px-4 py-3 flex items-center gap-2 border-b border-slate-200">
                    <div class="flex gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-red-400"></span>
                        <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                        <span class="w-3 h-3 rounded-full bg-green-400"></span>
                    </div>
                    <span class="text-xs font-mono text-slate-400 mx-auto">preview — Footer di halaman publik</span>
                </div>

                <div class="select-none pointer-events-none" style="background:#0d1117;color:#fff;">

                    <!-- Brand Marquee -->
                    <div v-if="form.brand_ids.length"
                         style="border-bottom:1px solid #1e293b;padding:.5rem 1.5rem;display:flex;flex-wrap:wrap;gap:.75rem;justify-content:center;">
                        <span v-for="id in form.brand_ids.slice(0, 10)" :key="id"
                              style="font-size:.56rem;font-weight:900;color:#334155;text-transform:uppercase;letter-spacing:.12em;font-style:italic;">
                            {{ brands.find(b => b.id === id)?.name }}
                        </span>
                    </div>

                    <!-- Footer Grid: Brand + 3 menu cols + Hubungi Kami -->
                    <div style="padding:1.5rem;display:grid;grid-template-columns:1.4fr repeat(3,1fr) 1.2fr;gap:1rem;">

                        <!-- Kolom Brand -->
                        <div>
                            <div v-if="!logoPreview" style="height:1.25rem;width:4.5rem;background:#1e293b;border-radius:.25rem;margin-bottom:.6rem;"></div>
                            <img v-else :src="logoPreview" style="height:1.25rem;object-fit:contain;opacity:.85;margin-bottom:.6rem;" />
                            <p style="font-size:.56rem;color:#475569;line-height:1.5;margin-bottom:.6rem;">{{ form.description || 'Deskripsi toko...' }}</p>
                            <div style="display:flex;gap:.35rem;margin-bottom:.6rem;flex-wrap:wrap;">
                                <span v-for="s in form.social_links" :key="s.icon"
                                      style="width:1.5rem;height:1.5rem;border-radius:.3rem;border:1px solid #1e293b;display:flex;align-items:center;justify-content:center;color:#475569;font-size:.6rem;">
                                    <i :class="socialIconClass(s.icon)"></i>
                                </span>
                            </div>
                            <div style="font-size:.55rem;color:#475569;margin-bottom:.2rem;">📞 {{ form.phone || '—' }}</div>
                            <div style="font-size:.55rem;color:#475569;margin-bottom:.2rem;">✉ {{ form.email || '—' }}</div>
                            <div style="font-size:.55rem;color:#475569;">📍 {{ form.address || '—' }}</div>
                        </div>

                        <!-- Kolom Menu -->
                        <div v-for="(col, i) in form.menu_columns.slice(0, 3)" :key="i">
                            <h4 style="font-size:.58rem;font-weight:900;letter-spacing:.1em;text-transform:uppercase;border-left:2px solid #2563eb;padding-left:.4rem;margin-bottom:.6rem;color:#fff;">
                                {{ col.title || '—' }}
                            </h4>
                            <ul style="list-style:none;padding:0;margin:0;">
                                <li v-for="(l, j) in col.links.slice(0, 8)" :key="j"
                                    style="font-size:.56rem;margin-bottom:.25rem;display:flex;align-items:center;gap:.25rem;"
                                    :style="l.is_highlighted ? 'color:#f97316;font-weight:700;' : 'color:#475569;'">
                                    {{ l.label || '—' }}
                                    <span v-if="l.is_highlighted" style="font-size:.5rem;">🔥</span>
                                </li>
                            </ul>
                        </div>

                        <!-- Kolom Hubungi Kami -->
                        <div>
                            <h4 style="font-size:.58rem;font-weight:900;letter-spacing:.1em;text-transform:uppercase;border-left:2px solid #2563eb;padding-left:.4rem;margin-bottom:.6rem;color:#fff;">Hubungi Kami</h4>
                            <ul style="list-style:none;padding:0;margin:0;">
                                <li style="font-size:.56rem;color:#60a5fa;margin-bottom:.25rem;">📞 {{ form.phone || '0812-8009-7479' }}</li>
                                <li style="font-size:.56rem;color:#4ade80;margin-bottom:.25rem;">💬 WhatsApp</li>
                                <li style="font-size:.56rem;color:#60a5fa;margin-bottom:.25rem;">✉ {{ form.email || 'info@jayapc.com' }}</li>
                                <li style="font-size:.56rem;color:#475569;margin-bottom:.25rem;">📍 {{ form.address || 'Jakarta, Indonesia' }}</li>
                                <li style="font-size:.56rem;color:#475569;">🕐 {{ form.opening_hours || 'Senin–Sabtu 09.00–18.00' }}</li>
                            </ul>
                            <div style="margin-top:.6rem;background:#f97316;color:#fff;font-size:.55rem;font-weight:700;padding:.3rem .5rem;border-radius:.3rem;text-align:center;">⚙ Rakit PC Sekarang</div>
                        </div>
                    </div>

                    <!-- Footer Bottom -->
                    <div style="border-top:1px solid #1e293b;padding:.65rem 1.5rem;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;">
                        <span v-html="form.copyright || '© 2025 Jaya PC.'"
                              style="font-size:.56rem;color:#334155;font-weight:700;letter-spacing:.05em;"></span>
                        <div style="display:flex;gap:.5rem;">
                            <span v-for="(p, i) in form.policy_links" :key="i"
                                  style="font-size:.54rem;color:#334155;">| {{ p.label }}</span>
                        </div>
                    </div>
                </div>
            </div>

        </form>
    </AppLayout>
</template>
