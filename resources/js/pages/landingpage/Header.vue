<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Plus, Trash, Trash2, Flame, Save, Phone, Megaphone, Globe, Layout, Info, Upload, ChevronRight } from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface NavSectionItem {
    icon: string;
    title: string;
    desc: string;
    link: string;
}

interface NavSection {
    label: string;
    cols: number;
    items: NavSectionItem[];
}

interface NavItem {
    title: string;
    link: string;
    is_sale: boolean;
    sections: NavSection[];
}

interface JumbotronItem {
    title: string;
    title_accent: string;
    sub_title: string;
    label_icon: string;
    description: string;
    image: any;
    preview_url?: string | null;
    button: { text: string; link: string; icon: string };
    button2: { text: string; link: string; icon: string; is_wa: boolean };
}

interface HotSaleItem {
    icon: string;
    title: string;
    value: string;
}

interface HeaderData {
    id?: string;
    number: string;
    email: string;
    day_open: string;
    hot_sale: HotSaleItem[];
    navbar: NavItem[];
    jumbotron: JumbotronItem[];
    footer: Array<{ icon: string; title: string; sub_title: string }>;
}

const props = defineProps<{
    header: HeaderData;
}>();

const form = useForm({
    _method: 'PUT',
    number: props.header?.number ?? '',
    email: props.header?.email ?? '',
    day_open: props.header?.day_open ?? '',
    hot_sale: Array.isArray(props.header?.hot_sale) && props.header.hot_sale.length > 0
        ? props.header.hot_sale.map((h: any) => ({ icon: h.icon ?? '', title: h.title ?? '', value: h.value ?? '' }))
        : [{ icon: '', title: '', value: '' }],
    navbar: (props.header?.navbar ?? []).length > 0
        ? (props.header.navbar as any[]).map((nav: any) => ({
            title: nav.title ?? '',
            link: nav.link ?? '',
            is_sale: nav.is_sale ?? false,
            sections: (nav.sections ?? []).map((s: any) => ({
                label: s.label ?? '',
                cols: s.cols ?? 2,
                items: (s.items ?? []).map((it: any) => ({
                    icon: it.icon ?? '',
                    title: it.title ?? '',
                    desc: it.desc ?? '',
                    link: it.link ?? '',
                })),
            })),
        }))
        : [{ title: '', link: '', is_sale: false, sections: [] }],
    jumbotron: props.header?.jumbotron?.map(j => ({
        title:        j.title ?? '',
        title_accent: j.title_accent ?? '',
        sub_title:    j.sub_title ?? '',
        label_icon:   j.label_icon ?? 'fa-solid fa-bolt',
        description:  j.description ?? '',
        image:        j.image ?? null,
        preview_url:  j.image ? `/storage/${j.image}` : null,
        button:  { text: j.button?.text ?? '', link: j.button?.link ?? '', icon: j.button?.icon ?? '' },
        button2: { text: j.button2?.text ?? '', link: j.button2?.link ?? '', icon: j.button2?.icon ?? '', is_wa: j.button2?.is_wa ?? false },
    })) ?? [{ title: '', title_accent: '', sub_title: '', label_icon: 'fa-solid fa-bolt', description: '', image: null, preview_url: null, button: { text: '', link: '', icon: '' }, button2: { text: '', link: '', icon: '', is_wa: false } }],
    footer: props.header?.footer ?? [{ icon: '', title: '', sub_title: '' }],
});

const addHotSale = () => form.hot_sale.push({ icon: '', title: '', value: '' });
const removeHotSale = (i: number) => form.hot_sale.splice(i, 1);

const addNavItem = () => form.navbar.push({ title: '', link: '', is_sale: false, sections: [] });
const removeNavItem = (i: number) => form.navbar.splice(i, 1);

const addSection = (navIdx: number) => {
    (form.navbar[navIdx].sections as NavSection[]).push({ label: '', cols: 2, items: [] });
};
const removeSection = (navIdx: number, sIdx: number) => {
    (form.navbar[navIdx].sections as NavSection[]).splice(sIdx, 1);
};
const addSectionItem = (navIdx: number, sIdx: number) => {
    ((form.navbar[navIdx].sections as NavSection[])[sIdx].items as NavSectionItem[]).push({ icon: '', title: '', desc: '', link: '' });
};
const removeSectionItem = (navIdx: number, sIdx: number, iIdx: number) => {
    ((form.navbar[navIdx].sections as NavSection[])[sIdx].items as NavSectionItem[]).splice(iIdx, 1);
};

const addJumbotron = () => form.jumbotron.push({ title: '', title_accent: '', sub_title: '', label_icon: 'fa-solid fa-bolt', description: '', image: null, preview_url: null, button: { text: '', link: '', icon: '' }, button2: { text: '', link: '', icon: '', is_wa: false } });
const removeJumbotron = (index: number) => form.jumbotron.splice(index, 1);

const handleImageUpload = (event: Event, index: number) => {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (file) {
        form.jumbotron[index].image = file;
        form.jumbotron[index].preview_url = URL.createObjectURL(file);
    }
};

const removeImage = (index: number) => {
    form.jumbotron[index].image = null;
    form.jumbotron[index].preview_url = null;
};

const submit = () => {
    form.post(route('landingpage.header.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => toast.success('Header berhasil diperbarui!'),
        onError:   () => toast.error('Gagal menyimpan, cek kembali isian form.'),
    });
};

const breadcrumbs = [{ title: 'Header Settings', href: '#' }];
</script>

<template>
    <Teleport to="head">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    </Teleport>
    <Head title="Header & Footer Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-8">

            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Pengaturan Tampilan Header</h2>
                    <p class="text-muted-foreground">Kelola informasi kontak, navigasi, dan konten promosi landing page.</p>
                </div>
                <Button type="submit" :disabled="form.processing" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

                <div class="space-y-6">
                    <Card data-tour="lp-header-contact">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg"><Phone class="w-4 h-4 text-primary" /> Informasi Kontak</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label>WhatsApp / No. Telp</Label>
                                <Input v-model="form.number" placeholder="0812..." />
                            </div>
                            <div class="space-y-2">
                                <Label>Email Resmi</Label>
                                <Input v-model="form.email" type="email" placeholder="info@..." />
                            </div>
                            <div class="space-y-2">
                                <Label>Jam Operasional</Label>
                                <Input v-model="form.day_open" placeholder="Senin–Sabtu..." />
                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-header-hotsale">
                        <CardHeader class="flex flex-row items-center justify-between border-b mb-2">
                            <CardTitle class="flex items-center gap-2 text-lg"><Megaphone class="w-4 h-4 text-primary" /> Pengumuman (Hot Sale)</CardTitle>
                            <Button type="button" variant="outline" size="sm" @click="addHotSale">
                                <Plus class="w-4 h-4 mr-1" /> Tambah
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-3 pt-3">
                            <div v-for="(item, idx) in form.hot_sale" :key="idx" class="rounded-lg border p-3 space-y-2 bg-muted/30">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="space-y-1 flex-1">
                                        <Label class="text-[10px] uppercase font-bold text-muted-foreground">Ikon (FA Class)</Label>
                                        <div class="flex items-center gap-2">
                                            <i v-if="item.icon" :class="item.icon" class="text-primary text-sm w-4 text-center flex-shrink-0"></i>
                                            <Input v-model="item.icon" placeholder="fa-solid fa-bolt" />
                                        </div>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="h-7 w-7 mt-5 flex-shrink-0 text-destructive hover:bg-red-50"
                                        :disabled="form.hot_sale.length <= 1"
                                        @click="removeHotSale(idx)"
                                    >
                                        <Trash2 class="w-3 h-3" />
                                    </Button>
                                </div>
                                <div class="space-y-1">
                                    <Label class="text-[10px] uppercase font-bold text-muted-foreground">Title</Label>
                                    <Input v-model="item.title" placeholder="Gajian Sale" />
                                </div>
                                <div class="space-y-1">
                                    <Label class="text-[10px] uppercase font-bold text-muted-foreground">Value</Label>
                                    <Input v-model="item.value" placeholder="Diskon s/d 50%" />
                                </div>
                            </div>
                            <p class="text-[10px] text-muted-foreground">Setiap item ditampilkan bergantian di topbar halaman depan.</p>
                        </CardContent>
                    </Card>
                </div>

                <div class="xl:col-span-2 space-y-6">

                    <Card data-tour="lp-header-nav">
                        <CardHeader class="flex flex-row items-center justify-between border-b mb-2">
                            <div>
                                <CardTitle class="flex items-center gap-2 text-lg"><Globe class="w-4 h-4 text-primary" /> Menu Navigasi</CardTitle>
                                <CardDescription>Atur menu, sub-menu, dan mega dropdown navigasi website.</CardDescription>
                            </div>
                            <Button type="button" variant="outline" size="sm" @click="addNavItem">
                                <Plus class="w-4 h-4 mr-1" /> Tambah Menu
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-3 pt-3">
                            <div v-for="(nav, navIdx) in form.navbar" :key="navIdx" class="rounded-xl border overflow-hidden">

                                <!-- Nav item header -->
                                <div class="flex items-center gap-3 p-3 bg-slate-50/80 border-b">
                                    <div class="grid grid-cols-2 gap-3 flex-1">
                                        <div class="space-y-1">
                                            <Label class="text-[10px] uppercase font-bold text-muted-foreground">Judul Menu</Label>
                                            <Input v-model="nav.title" placeholder="Gaming PC" class="h-8" />
                                        </div>
                                        <div class="space-y-1">
                                            <Label class="text-[10px] uppercase font-bold text-muted-foreground">Link (URL)</Label>
                                            <Input v-model="nav.link" placeholder="/shop?cat=gaming" class="h-8" />
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0 pt-4">
                                        <Button
                                            type="button"
                                            :variant="(nav as any).is_sale ? 'default' : 'outline'"
                                            size="sm"
                                            class="gap-1 h-8 text-xs"
                                            @click="(nav as any).is_sale = !(nav as any).is_sale"
                                        >
                                            <Flame class="w-3 h-3" :class="(nav as any).is_sale ? 'text-orange-300' : 'text-orange-500'" />
                                            On Sale
                                        </Button>
                                        <Button type="button" variant="ghost" size="icon" class="h-8 w-8 text-red-500 hover:bg-red-50" @click="removeNavItem(navIdx)">
                                            <Trash class="w-3 h-3" />
                                        </Button>
                                    </div>
                                </div>

                                <!-- Sections panel -->
                                <div class="p-3 space-y-2 bg-white">
                                    <div class="flex items-center justify-between">
                                        <p class="text-[10px] text-muted-foreground font-semibold uppercase tracking-wide flex items-center gap-1">
                                            <ChevronRight class="w-3 h-3" /> Mega Dropdown ({{ (nav as any).sections?.length || 0 }} section)
                                        </p>
                                        <Button type="button" variant="ghost" size="sm" class="h-7 text-xs" @click="addSection(navIdx)">
                                            <Plus class="w-3 h-3 mr-1" /> Tambah Section
                                        </Button>
                                    </div>

                                    <p v-if="!(nav as any).sections?.length" class="text-center text-[10px] text-muted-foreground py-2 border border-dashed rounded-lg">
                                        Tidak ada dropdown — link langsung tanpa sub-menu
                                    </p>

                                    <!-- Each section -->
                                    <div v-for="(section, sIdx) in (nav as any).sections" :key="sIdx" class="rounded-lg border bg-slate-50/50 overflow-hidden">

                                        <!-- Section header -->
                                        <div class="flex items-center gap-2 p-2 border-b bg-slate-100/80">
                                            <Input v-model="section.label" placeholder="Label Section (kosongkan jika tidak perlu)" class="h-7 text-xs flex-1 bg-white" />
                                            <select v-model="section.cols" class="h-7 px-2 text-xs rounded-md border bg-white w-28 flex-shrink-0">
                                                <option :value="2">2 Kolom</option>
                                                <option :value="3">3 Kolom</option>
                                                <option :value="4">4 Kolom</option>
                                            </select>
                                            <Button type="button" variant="ghost" size="icon" class="h-7 w-7 flex-shrink-0" @click="removeSection(navIdx, sIdx)">
                                                <Trash2 class="w-3 h-3 text-destructive" />
                                            </Button>
                                        </div>

                                        <!-- Section items -->
                                        <div class="p-2 space-y-1.5">
                                            <div v-if="!section.items?.length" class="text-[10px] text-muted-foreground text-center py-1">
                                                Belum ada item
                                            </div>
                                            <div v-for="(item, iIdx) in section.items" :key="iIdx" class="grid gap-1.5 p-2 rounded border bg-white" style="grid-template-columns:1fr 1fr 1fr 1fr auto;">
                                                <div class="space-y-0.5">
                                                    <Label class="text-[9px] text-muted-foreground">Ikon (FA)</Label>
                                                    <Input v-model="item.icon" placeholder="fa-solid fa-..." class="h-7 text-xs" />
                                                </div>
                                                <div class="space-y-0.5">
                                                    <Label class="text-[9px] text-muted-foreground">Judul</Label>
                                                    <Input v-model="item.title" placeholder="Graphics Card" class="h-7 text-xs" />
                                                </div>
                                                <div class="space-y-0.5">
                                                    <Label class="text-[9px] text-muted-foreground">Deskripsi</Label>
                                                    <Input v-model="item.desc" placeholder="NVIDIA GeForce..." class="h-7 text-xs" />
                                                </div>
                                                <div class="space-y-0.5">
                                                    <Label class="text-[9px] text-muted-foreground">Link URL</Label>
                                                    <Input v-model="item.link" placeholder="/shop?cat=gpu" class="h-7 text-xs" />
                                                </div>
                                                <Button type="button" variant="ghost" size="icon" class="h-7 w-7 mt-4" @click="removeSectionItem(navIdx, sIdx, iIdx)">
                                                    <Trash2 class="w-3 h-3 text-destructive" />
                                                </Button>
                                            </div>

                                            <Button type="button" variant="ghost" class="w-full h-7 text-[10px] border border-dashed" @click="addSectionItem(navIdx, sIdx)">
                                                <Plus class="w-3 h-3 mr-1" /> Tambah Item
                                            </Button>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-header-jumbotron">
                        <CardHeader class="flex flex-row items-center justify-between border-b mb-4">
                            <div>
                                <CardTitle class="flex items-center gap-2 text-lg"><Layout class="w-4 h-4 text-primary" /> Banner Jumbotron (Slider)</CardTitle>
                                <CardDescription>Slider utama di halaman depan.</CardDescription>
                            </div>
                            <Button type="button" variant="outline" size="sm" @click="addJumbotron">
                                <Plus class="w-4 h-4 mr-1" /> Tambah Slide
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-6">
                            <div v-for="(jum, index) in form.jumbotron" :key="index" class="p-6 rounded-xl border-2 border-dashed space-y-6 relative bg-muted/5">
                                <Button type="button" variant="destructive" size="icon" class="absolute -top-3 -right-3 h-8 w-8 rounded-full shadow-md" @click="removeJumbotron(index)">
                                    <Trash class="w-3 h-3" />
                                </Button>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="space-y-2">
                                        <Label>Gambar Banner</Label>
                                        <div class="relative group aspect-video rounded-lg border-2 border-dashed bg-white overflow-hidden flex items-center justify-center">
                                            <template v-if="jum.preview_url">
                                                <img :src="jum.preview_url" class="h-full w-full object-cover" />
                                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                                    <Button type="button" variant="secondary" size="sm" @click="removeImage(index)">Ganti Gambar</Button>
                                                </div>
                                            </template>
                                            <template v-else>
                                                <label :for="'slider-upload-' + index" class="flex flex-col items-center justify-center cursor-pointer w-full h-full hover:bg-muted/50 transition-colors">
                                                    <Upload class="h-8 w-8 text-muted-foreground mb-2" />
                                                    <span class="text-xs font-medium text-muted-foreground">Upload Image</span>
                                                    <input :id="'slider-upload-' + index" type="file" class="hidden" @change="handleImageUpload($event, index)" accept="image/jpeg,image/png,image/webp" />
                                                </label>
                                            </template>
                                        </div>
                                        <div class="space-y-0.5 text-[9px] text-muted-foreground leading-relaxed">
                                            <p><span class="font-semibold text-foreground">Format:</span> JPG, PNG, WEBP</p>
                                            <p><span class="font-semibold text-foreground">Rekomendasi:</span> <span class="font-semibold">1920×650px</span> — lebar penuh, tinggi banner desktop</p>
                                            <p><span class="font-semibold text-foreground">Min. lebar:</span> 1280px &bull; Objek penting taruh di tengah (gambar dikrop di mobile)</p>
                                        </div>
                                    </div>
                                    <div class="md:col-span-2 space-y-4">
                                        <!-- Judul & Label -->
                                        <div class="grid grid-cols-2 gap-4">
                                            <div class="space-y-1">
                                                <Label class="text-xs">Judul Utama</Label>
                                                <Input v-model="jum.title" placeholder="Gajian" />
                                            </div>
                                            <div class="space-y-1">
                                                <Label class="text-xs">Judul Aksen <span class="text-blue-500 font-bold">(warna biru)</span></Label>
                                                <Input v-model="jum.title_accent" placeholder="Sale 50%" />
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div class="space-y-1">
                                                <Label class="text-xs">Label Badge</Label>
                                                <Input v-model="jum.sub_title" placeholder="Promo Eksklusif Jaya PC" />
                                            </div>
                                            <div class="space-y-1">
                                                <Label class="text-xs">Ikon Badge (FA Class)</Label>
                                                <Input v-model="jum.label_icon" placeholder="fa-solid fa-bolt" />
                                            </div>
                                        </div>
                                        <div class="space-y-1">
                                            <Label class="text-xs">Deskripsi</Label>
                                            <Input v-model="jum.description" placeholder="Komponen pilihan dengan diskon besar..." />
                                        </div>

                                        <!-- Tombol Utama (CTA1) -->
                                        <div class="rounded-lg border p-3 space-y-2 bg-blue-50/30">
                                            <Label class="text-[10px] font-bold uppercase text-blue-700">Tombol Utama (CTA 1)</Label>
                                            <div class="grid grid-cols-3 gap-2">
                                                <div class="space-y-1">
                                                    <Label class="text-[10px] text-muted-foreground">Ikon (FA)</Label>
                                                    <Input v-model="jum.button.icon" placeholder="fa-solid fa-bag-shopping" class="h-8 text-xs" />
                                                </div>
                                                <div class="space-y-1">
                                                    <Label class="text-[10px] text-muted-foreground">Teks</Label>
                                                    <Input v-model="jum.button.text" placeholder="Belanja Sekarang" class="h-8 text-xs" />
                                                </div>
                                                <div class="space-y-1">
                                                    <Label class="text-[10px] text-muted-foreground">Link URL</Label>
                                                    <Input v-model="jum.button.link" placeholder="/shop?filter=sale" class="h-8 text-xs" />
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Tombol Kedua (CTA2) -->
                                        <div class="rounded-lg border p-3 space-y-2 bg-slate-50/50">
                                            <div class="flex items-center justify-between">
                                                <Label class="text-[10px] font-bold uppercase text-muted-foreground">Tombol Kedua (CTA 2) — opsional</Label>
                                                <Button
                                                    type="button"
                                                    :variant="jum.button2.is_wa ? 'default' : 'outline'"
                                                    size="sm"
                                                    class="h-7 text-[10px] gap-1"
                                                    @click="jum.button2.is_wa = !jum.button2.is_wa"
                                                >
                                                    <i class="fa-brands fa-whatsapp text-xs"></i>
                                                    {{ jum.button2.is_wa ? 'Mode WA' : 'Mode Outline' }}
                                                </Button>
                                            </div>
                                            <div class="grid grid-cols-3 gap-2">
                                                <div class="space-y-1">
                                                    <Label class="text-[10px] text-muted-foreground">Ikon (FA)</Label>
                                                    <Input v-model="jum.button2.icon" placeholder="fa-brands fa-whatsapp" class="h-8 text-xs" />
                                                </div>
                                                <div class="space-y-1">
                                                    <Label class="text-[10px] text-muted-foreground">Teks</Label>
                                                    <Input v-model="jum.button2.text" placeholder="Tanya via WA (kosongkan jika tidak ada)" class="h-8 text-xs" />
                                                </div>
                                                <div class="space-y-1">
                                                    <Label class="text-[10px] text-muted-foreground">Link URL</Label>
                                                    <Input v-model="jum.button2.link" placeholder="https://wa.me/..." class="h-8 text-xs" />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-header-trustbar">
                        <CardHeader class="flex flex-row items-center justify-between border-b mb-4">
                            <div>
                                <CardTitle class="flex items-center gap-2 text-lg"><Info class="w-4 h-4 text-primary" /> Trust Bar (USP)</CardTitle>
                                <CardDescription>4 keunggulan di bawah hero slider. Gunakan kelas Font Awesome untuk ikon.</CardDescription>
                            </div>
                        </CardHeader>
                        <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div v-for="(foot, index) in form.footer" :key="index" class="p-4 rounded-lg border flex gap-4 items-start bg-white">
                                <div class="flex-1 space-y-3">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div class="space-y-1">
                                            <Label class="text-[10px] uppercase font-bold">Ikon (FA Class)</Label>
                                            <Input v-model="foot.icon" placeholder="fa-solid fa-shield-halved" />
                                        </div>
                                        <div class="space-y-1">
                                            <Label class="text-[10px] uppercase font-bold">Judul</Label>
                                            <Input v-model="foot.title" />
                                        </div>
                                    </div>
                                    <div class="space-y-1">
                                        <Label class="text-[10px] uppercase font-bold">Sub Judul</Label>
                                        <Input v-model="foot.sub_title" />
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                </div>
            </div>

            <!-- ═══════════════════════════════════════════
                 PREVIEW PUBLIK
            ════════════════════════════════════════════ -->
            <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-sm" data-tour="lp-header-preview">
                <div class="bg-slate-100 px-4 py-2.5 flex items-center gap-2 border-b border-slate-200">
                    <div class="flex gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-red-400"></span>
                        <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                        <span class="w-3 h-3 rounded-full bg-green-400"></span>
                    </div>
                    <span class="text-xs font-mono text-slate-400 mx-auto">preview — tampilan header di halaman publik</span>
                </div>

                <div class="pointer-events-none select-none">

                    <!-- Topbar -->
                    <div style="background:#1a1a2e;color:#94a3b8;padding:.4rem 1.5rem;font-size:.68rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;overflow:hidden;">
                        <div style="overflow:hidden;white-space:nowrap;text-overflow:ellipsis;flex:1;">
                            <template v-if="form.hot_sale.some(h => h.title)">
                                <template v-for="(h, hi) in form.hot_sale.filter(h => h.title)" :key="hi">
                                    <span>
                                        <i v-if="h.icon" :class="h.icon" style="margin-right:.3rem;color:#f59e0b;"></i>
                                        {{ h.title }}<template v-if="h.value"> — {{ h.value }}</template>
                                    </span>
                                    <span v-if="hi < form.hot_sale.filter(h => h.title).length - 1" style="margin:0 .5rem;opacity:.4;">|</span>
                                </template>
                            </template>
                            <span v-else><i class="fa-solid fa-bolt" style="color:#f59e0b;margin-right:.3rem;"></i> Gajian Sale — Diskon s/d <strong style="color:#fff;">50%</strong></span>
                        </div>
                        <div style="display:flex;gap:1rem;flex-shrink:0;white-space:nowrap;">
                            <span><i class="fa-solid fa-phone" style="color:#3b82f6;margin-right:.25rem;"></i>{{ form.number || '0812-8009-7479' }}</span>
                            <span class="hidden sm:inline"><i class="fa-solid fa-envelope" style="color:#3b82f6;margin-right:.25rem;"></i>{{ form.email || 'info@jayapc.com' }}</span>
                        </div>
                    </div>

                    <!-- Navbar -->
                    <div style="background:#fff;padding:.65rem 1.5rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;border-bottom:1px solid #e2e8f0;box-shadow:0 2px 8px rgba(0,0,0,.06);">
                        <div style="font-weight:900;font-size:.95rem;color:#1d4ed8;letter-spacing:-.03em;">JAYA PC</div>
                        <div style="display:flex;gap:1.25rem;align-items:center;">
                            <span v-for="(nav, i) in form.navbar.slice(0, 6)" :key="i"
                                  style="font-size:.68rem;font-weight:600;color:#374151;white-space:nowrap;">
                                {{ nav.title }}
                            </span>
                        </div>
                        <div style="display:flex;gap:.6rem;align-items:center;flex-shrink:0;">
                            <span style="font-size:.75rem;color:#6b7280;"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <span style="font-size:.75rem;color:#6b7280;"><i class="fa-solid fa-bag-shopping"></i></span>
                            <span style="background:#1d4ed8;color:#fff;padding:.2rem .7rem;border-radius:.35rem;font-size:.6rem;font-weight:700;white-space:nowrap;">
                                <i class="fa-solid fa-screwdriver-wrench" style="margin-right:.2rem;"></i>Rakit PC
                            </span>
                        </div>
                    </div>

                    <!-- Hero Slide (slide pertama) -->
                    <div style="position:relative;min-height:240px;background:linear-gradient(135deg,#0f172a,#1e3a5f);overflow:hidden;">
                        <img v-if="form.jumbotron[0]?.preview_url"
                             :src="form.jumbotron[0].preview_url"
                             style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.35;" />
                        <div style="position:absolute;inset:0;background:linear-gradient(90deg,rgba(0,0,0,.7) 0%,rgba(0,0,0,.2) 100%);"></div>
                        <div style="position:relative;z-index:1;padding:2.25rem 2rem;max-width:520px;">
                            <div style="display:inline-flex;align-items:center;gap:.4rem;background:rgba(59,130,246,.2);border:1px solid rgba(59,130,246,.4);border-radius:999px;padding:.2rem .7rem;font-size:.6rem;font-weight:700;color:#93c5fd;letter-spacing:.08em;text-transform:uppercase;margin-bottom:.75rem;">
                                <i class="fa-solid fa-bolt"></i>
                                {{ form.jumbotron[0]?.sub_title || 'Sub Judul Slide' }}
                            </div>
                            <h3 style="font-size:1.6rem;font-weight:900;color:#fff;line-height:1.1;margin-bottom:.6rem;">
                                {{ form.jumbotron[0]?.title || 'Judul Hero Slide' }}
                            </h3>
                            <p style="font-size:.7rem;color:#cbd5e1;margin-bottom:1.25rem;line-height:1.6;">
                                {{ form.jumbotron[0]?.description || 'Deskripsi singkat slide hero akan tampil di sini.' }}
                            </p>
                            <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
                                <span style="background:#1d4ed8;color:#fff;padding:.3rem .9rem;border-radius:.4rem;font-size:.65rem;font-weight:700;">
                                    <i class="fa-solid fa-bag-shopping" style="margin-right:.3rem;"></i>
                                    {{ form.jumbotron[0]?.button?.text || 'Lihat Produk' }}
                                </span>
                                <span style="border:1px solid rgba(255,255,255,.45);color:#fff;padding:.3rem .9rem;border-radius:.4rem;font-size:.65rem;font-weight:700;">
                                    Rakit PC <i class="fa-solid fa-arrow-right" style="margin-left:.25rem;"></i>
                                </span>
                            </div>
                        </div>
                        <!-- Slide dots -->
                        <div style="position:absolute;bottom:.75rem;left:50%;transform:translateX(-50%);display:flex;gap:.35rem;">
                            <span v-for="(_, i) in form.jumbotron" :key="i"
                                  :style="`width:${i===0?'1.4rem':'.45rem'};height:.45rem;border-radius:999px;background:${i===0?'#3b82f6':'rgba(255,255,255,.35)'};transition:width .3s;`">
                            </span>
                        </div>
                        <!-- Slide counter badge -->
                        <div style="position:absolute;top:.75rem;right:.75rem;background:rgba(0,0,0,.4);color:#fff;border-radius:999px;padding:.15rem .55rem;font-size:.6rem;font-weight:700;">
                            1 / {{ form.jumbotron.length }}
                        </div>
                    </div>

                    <!-- Trust Bar (USP) -->
                    <div style="background:#fff;border-top:3px solid #e2e8f0;padding:.9rem 1.5rem;">
                        <div style="display:flex;gap:1.5rem;justify-content:center;flex-wrap:wrap;">
                            <div v-for="(f, i) in form.footer" :key="i"
                                 style="display:flex;align-items:center;gap:.6rem;padding:.4rem .75rem;">
                                <span style="width:2.25rem;height:2.25rem;background:#eff6ff;border-radius:.5rem;display:flex;align-items:center;justify-content:center;color:#2563eb;flex-shrink:0;font-size:.85rem;">
                                    <i :class="f.icon || 'fa-solid fa-check'"></i>
                                </span>
                                <div>
                                    <div style="font-size:.68rem;font-weight:700;color:#111827;white-space:nowrap;">{{ f.title || 'Judul USP' }}</div>
                                    <div style="font-size:.6rem;color:#6b7280;white-space:nowrap;">{{ f.sub_title || 'Sub judul' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </form>
    </AppLayout>
</template>
