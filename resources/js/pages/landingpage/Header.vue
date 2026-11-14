<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import NavStylePicker from '@/components/NavStylePicker.vue';
import HeroCtaLayer from '@/components/frontend/HeroCtaLayer.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { heroCtaItems, isPlaced, type HeroCtaKey, type HeroCtaPos } from '@/lib/heroCta';
import { NAV_STYLE_DEFAULT, type NavStyle } from '@/lib/navStyle';
import { Head, useForm } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    BarChart3,
    ChevronRight,
    Flame,
    Globe,
    Info,
    Layout,
    Megaphone,
    Eye,
    EyeOff,
    Phone,
    Plus,
    Save,
    Trash,
    Trash2,
    Upload,
} from 'lucide-vue-next';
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
    is_highlight: boolean;
    is_active: boolean;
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
    button: { text: string; link: string; icon: string; pos: HeroCtaPos | null };
    button2: { text: string; link: string; icon: string; is_wa: boolean; pos: HeroCtaPos | null };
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
    navbar_style?: NavStyle | null;
    jumbotron: JumbotronItem[];
    stats: Array<{ label: string; value: string }>;
    footer: Array<{ icon: string; title: string; sub_title: string }>;
}

const props = defineProps<{
    header: HeaderData;
}>();

const form = useForm({
    _method: 'PUT',
    // Stat bar hero — dipindah dari halaman Gaming PC karena tampilnya di sini.
    stats: props.header?.stats?.length
        ? props.header.stats.map((s) => ({ label: s.label, value: s.value }))
        : [{ label: '', value: '' }],
    number: props.header?.number ?? '',
    email: props.header?.email ?? '',
    day_open: props.header?.day_open ?? '',
    hot_sale:
        Array.isArray(props.header?.hot_sale) &&
        props.header.hot_sale.length > 0
            ? props.header.hot_sale.map((h: any) => ({
                  icon: h.icon ?? '',
                  title: h.title ?? '',
                  value: h.value ?? '',
              }))
            : [{ icon: '', title: '', value: '' }],
    navbar:
        (props.header?.navbar ?? []).length > 0
            ? (props.header.navbar as any[]).map((nav: any) => ({
                  title: nav.title ?? '',
                  link: nav.link ?? '',
                  is_sale: nav.is_sale ?? false,
                  is_highlight: nav.is_highlight ?? false,
                  is_active: nav.is_active ?? true,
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
            : [{ title: '', link: '', is_sale: false, is_highlight: false, is_active: true, sections: [] }],
    navbar_style: { ...NAV_STYLE_DEFAULT, ...props.header?.navbar_style } as NavStyle,
    jumbotron: props.header?.jumbotron?.map((j) => ({
        title: j.title ?? '',
        title_accent: j.title_accent ?? '',
        sub_title: j.sub_title ?? '',
        label_icon: j.label_icon ?? 'fa-solid fa-bolt',
        description: j.description ?? '',
        image: j.image ?? null,
        preview_url: j.image ? `/storage/${j.image}` : null,
        button: {
            text: j.button?.text ?? '',
            link: j.button?.link ?? '',
            icon: j.button?.icon ?? '',
            pos: toPos(j.button?.pos),
        },
        button2: {
            text: j.button2?.text ?? '',
            link: j.button2?.link ?? '',
            icon: j.button2?.icon ?? '',
            is_wa: j.button2?.is_wa ?? false,
            pos: toPos(j.button2?.pos),
        },
    })) ?? [
        {
            title: '',
            title_accent: '',
            sub_title: '',
            label_icon: 'fa-solid fa-bolt',
            description: '',
            image: null,
            preview_url: null,
            button: { text: '', link: '', icon: '', pos: null },
            button2: { text: '', link: '', icon: '', is_wa: false, pos: null },
        },
    ],
    footer: props.header?.footer ?? [{ icon: '', title: '', sub_title: '' }],
});

const addHotSale = () => form.hot_sale.push({ icon: '', title: '', value: '' });
const removeHotSale = (i: number) => form.hot_sale.splice(i, 1);

const addNavItem = () =>
    form.navbar.push({ title: '', link: '', is_sale: false, is_highlight: false, is_active: true, sections: [] });
const removeNavItem = (i: number) => form.navbar.splice(i, 1);
// Urutan di sini = urutan menu di navbar website.
const moveNavItem = (i: number, dir: -1 | 1) => {
    const [item] = form.navbar.splice(i, 1);
    form.navbar.splice(i + dir, 0, item);
};

const addSection = (navIdx: number) => {
    (form.navbar[navIdx].sections as NavSection[]).push({
        label: '',
        cols: 2,
        items: [],
    });
};
const removeSection = (navIdx: number, sIdx: number) => {
    (form.navbar[navIdx].sections as NavSection[]).splice(sIdx, 1);
};
const addSectionItem = (navIdx: number, sIdx: number) => {
    (
        (form.navbar[navIdx].sections as NavSection[])[sIdx]
            .items as NavSectionItem[]
    ).push({ icon: '', title: '', desc: '', link: '' });
};
const removeSectionItem = (navIdx: number, sIdx: number, iIdx: number) => {
    (
        (form.navbar[navIdx].sections as NavSection[])[sIdx]
            .items as NavSectionItem[]
    ).splice(iIdx, 1);
};

const addJumbotron = () =>
    form.jumbotron.push({
        title: '',
        title_accent: '',
        sub_title: '',
        label_icon: 'fa-solid fa-bolt',
        description: '',
        image: null,
        preview_url: null,
        button: { text: '', link: '', icon: '', pos: null },
        button2: { text: '', link: '', icon: '', is_wa: false, pos: null },
    });
const removeJumbotron = (index: number) => form.jumbotron.splice(index, 1);

// Posisi tombol di banner. Disimpan sebagai persen dari kiri/atas banner.
// FormData mengirim angka sebagai string, jadi nilai lama bisa berupa "12.5".
function toPos(p?: { x: unknown; y: unknown } | null): HeroCtaPos | null {
    const x = Number(p?.x);
    const y = Number(p?.y);
    return p && Number.isFinite(x) && Number.isFinite(y) ? { x, y } : null;
}
const CTA_START: Record<HeroCtaKey, HeroCtaPos> = { button: { x: 4, y: 72 }, button2: { x: 24, y: 72 } };
const placeCta = (index: number, key: HeroCtaKey, pos: HeroCtaPos | null) => {
    form.jumbotron[index][key].pos = pos;
};

const addStat = () => form.stats.push({ label: '', value: '' });
const removeStat = (index: number) => form.stats.splice(index, 1);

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
        onError: () => toast.error('Gagal menyimpan, cek kembali isian form.'),
    });
};

const breadcrumbs = [{ title: 'Header Settings', href: '#' }];
</script>

<template>
    <Teleport to="head">
        <link
            rel="stylesheet"
            href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
        />
    </Teleport>
    <Head title="Header & Footer Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="space-y-8 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">
                        Pengaturan Tampilan Header
                    </h2>
                    <p class="text-muted-foreground">
                        Kelola informasi kontak, navigasi, dan konten promosi
                        landing page.
                    </p>
                </div>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="px-8 shadow-lg shadow-primary/20"
                >
                    <Save class="mr-2 h-4 w-4" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
                <div class="space-y-6">
                    <Card data-tour="lp-header-contact">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg"
                                ><Phone class="h-4 w-4 text-primary" />
                                Informasi Kontak</CardTitle
                            >
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label>WhatsApp / No. Telp</Label>
                                <Input
                                    v-model="form.number"
                                    placeholder="0812..."
                                />
                            </div>
                            <div class="space-y-2">
                                <Label>Email Resmi</Label>
                                <Input
                                    v-model="form.email"
                                    type="email"
                                    placeholder="info@..."
                                />
                            </div>
                            <div class="space-y-2">
                                <Label>Jam Operasional</Label>
                                <Input
                                    v-model="form.day_open"
                                    placeholder="Senin–Sabtu..."
                                />
                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-header-hotsale">
                        <CardHeader
                            class="mb-2 flex flex-row items-center justify-between border-b"
                        >
                            <CardTitle class="flex items-center gap-2 text-lg"
                                ><Megaphone class="h-4 w-4 text-primary" />
                                Pengumuman (Hot Sale)</CardTitle
                            >
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addHotSale"
                            >
                                <Plus class="mr-1 h-4 w-4" /> Tambah
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-3 pt-3">
                            <div
                                v-for="(item, idx) in form.hot_sale"
                                :key="idx"
                                class="space-y-2 rounded-lg border bg-muted/30 p-3"
                            >
                                <div
                                    class="flex items-start justify-between gap-4"
                                >
                                    <div class="flex-1 space-y-1">
                                        <Label
                                            class="text-[10px] font-bold text-muted-foreground uppercase"
                                            >Ikon (FA Class)</Label
                                        >
                                        <div class="flex items-center gap-2">
                                            <i
                                                v-if="item.icon"
                                                :class="item.icon"
                                                class="w-4 flex-shrink-0 text-center text-sm text-primary"
                                            ></i>
                                            <Input
                                                v-model="item.icon"
                                                placeholder="fa-solid fa-bolt"
                                            />
                                        </div>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="mt-5 h-7 w-7 flex-shrink-0 text-destructive hover:bg-red-50"
                                        :disabled="form.hot_sale.length <= 1"
                                        @click="removeHotSale(idx)"
                                    >
                                        <Trash2 class="h-3 w-3" />
                                    </Button>
                                </div>
                                <div class="space-y-1">
                                    <Label
                                        class="text-[10px] font-bold text-muted-foreground uppercase"
                                        >Title</Label
                                    >
                                    <Input
                                        v-model="item.title"
                                        placeholder="Gajian Sale"
                                    />
                                </div>
                                <div class="space-y-1">
                                    <Label
                                        class="text-[10px] font-bold text-muted-foreground uppercase"
                                        >Value</Label
                                    >
                                    <Input
                                        v-model="item.value"
                                        placeholder="Diskon s/d 50%"
                                    />
                                </div>
                            </div>
                            <p class="text-[10px] text-muted-foreground">
                                Setiap item ditampilkan bergantian di topbar
                                halaman depan.
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <div class="space-y-6 xl:col-span-2">
                    <Card data-tour="lp-header-nav">
                        <CardHeader
                            class="mb-2 flex flex-row items-center justify-between border-b"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-lg"
                                    ><Globe class="h-4 w-4 text-primary" /> Menu
                                    Navigasi</CardTitle
                                >
                                <CardDescription
                                    >Atur menu, sub-menu, dan mega dropdown
                                    navigasi website.</CardDescription
                                >
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addNavItem"
                            >
                                <Plus class="mr-1 h-4 w-4" /> Tambah Menu
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-3 pt-3">
                            <NavStylePicker v-model="form.navbar_style" :items="form.navbar" />
                            <div
                                v-for="(nav, navIdx) in form.navbar"
                                :key="navIdx"
                                class="overflow-hidden rounded-xl border"
                                :class="{ 'border-dashed bg-muted/40': !nav.is_active }"
                            >
                                <!-- Nav item header -->
                                <div
                                    class="flex items-center gap-3 border-b bg-slate-50/80 p-3"
                                >
                                    <div class="grid flex-1 grid-cols-2 gap-3">
                                        <div class="space-y-1">
                                            <Label
                                                class="text-[10px] font-bold text-muted-foreground uppercase"
                                                >Judul Menu</Label
                                            >
                                            <Input
                                                v-model="nav.title"
                                                placeholder="Gaming PC"
                                                class="h-8"
                                            />
                                        </div>
                                        <div class="space-y-1">
                                            <Label
                                                class="text-[10px] font-bold text-muted-foreground uppercase"
                                                >Link (URL)</Label
                                            >
                                            <Input
                                                v-model="nav.link"
                                                placeholder="/shop?cat=gaming"
                                                class="h-8"
                                            />
                                        </div>
                                    </div>
                                    <div
                                        class="flex flex-shrink-0 items-center gap-2 pt-4"
                                    >
                                        <Button
                                            type="button"
                                            :variant="
                                                (nav as any).is_sale
                                                    ? 'default'
                                                    : 'outline'
                                            "
                                            size="sm"
                                            class="h-8 gap-1 text-xs"
                                            @click="
                                                (nav as any).is_sale = !(
                                                    nav as any
                                                ).is_sale
                                            "
                                        >
                                            <Flame
                                                class="h-3 w-3"
                                                :class="
                                                    (nav as any).is_sale
                                                        ? 'text-orange-300'
                                                        : 'text-orange-500'
                                                "
                                            />
                                            On Sale
                                        </Button>
                                        <Button
                                            type="button"
                                            :variant="
                                                (nav as any).is_highlight
                                                    ? 'default'
                                                    : 'outline'
                                            "
                                            size="sm"
                                            class="h-8 gap-1 text-xs"
                                            :aria-pressed="(nav as any).is_highlight"
                                            title="Tonjolkan menu ini di navbar"
                                            @click="
                                                (nav as any).is_highlight = !(
                                                    nav as any
                                                ).is_highlight
                                            "
                                        >
                                            <Megaphone class="h-3 w-3" />
                                            Highlight
                                        </Button>
                                        <Button
                                            type="button"
                                            :variant="nav.is_active ? 'outline' : 'secondary'"
                                            size="sm"
                                            class="h-8 gap-1 text-xs"
                                            :aria-pressed="nav.is_active"
                                            :title="nav.is_active ? 'Sembunyikan menu ini dari toko tanpa menghapusnya' : 'Tampilkan lagi menu ini di toko'"
                                            @click="nav.is_active = !nav.is_active"
                                        >
                                            <component :is="nav.is_active ? Eye : EyeOff" class="h-3 w-3" />
                                            {{ nav.is_active ? 'Aktif' : 'Nonaktif' }}
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8"
                                            :disabled="navIdx === 0"
                                            :aria-label="`Naikkan menu ${nav.title}`"
                                            title="Naikkan"
                                            @click="moveNavItem(navIdx, -1)"
                                        >
                                            <ArrowUp class="h-3 w-3" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8"
                                            :disabled="navIdx === form.navbar.length - 1"
                                            :aria-label="`Turunkan menu ${nav.title}`"
                                            title="Turunkan"
                                            @click="moveNavItem(navIdx, 1)"
                                        >
                                            <ArrowDown class="h-3 w-3" />
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            class="h-8 w-8 text-red-500 hover:bg-red-50"
                                            @click="removeNavItem(navIdx)"
                                        >
                                            <Trash class="h-3 w-3" />
                                        </Button>
                                    </div>
                                </div>

                                <!-- Sections panel -->
                                <div class="space-y-2 bg-white p-3">
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <p
                                            class="flex items-center gap-1 text-[10px] font-semibold tracking-wide text-muted-foreground uppercase"
                                        >
                                            <ChevronRight class="h-3 w-3" />
                                            Mega Dropdown ({{
                                                (nav as any).sections?.length ||
                                                0
                                            }}
                                            section)
                                        </p>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            class="h-7 text-xs"
                                            @click="addSection(navIdx)"
                                        >
                                            <Plus class="mr-1 h-3 w-3" /> Tambah
                                            Section
                                        </Button>
                                    </div>

                                    <p
                                        v-if="!(nav as any).sections?.length"
                                        class="rounded-lg border border-dashed py-2 text-center text-[10px] text-muted-foreground"
                                    >
                                        Tidak ada dropdown — link langsung tanpa
                                        sub-menu
                                    </p>

                                    <!-- Each section -->
                                    <div
                                        v-for="(section, sIdx) in (nav as any)
                                            .sections"
                                        :key="sIdx"
                                        class="overflow-hidden rounded-lg border bg-slate-50/50"
                                    >
                                        <!-- Section header -->
                                        <div
                                            class="flex items-center gap-2 border-b bg-slate-100/80 p-2"
                                        >
                                            <Input
                                                v-model="section.label"
                                                placeholder="Label Section (kosongkan jika tidak perlu)"
                                                class="h-7 flex-1 bg-white text-xs"
                                            />
                                            <select
                                                v-model="section.cols"
                                                class="h-7 w-28 flex-shrink-0 rounded-md border bg-white px-2 text-xs"
                                            >
                                                <option :value="2">
                                                    2 Kolom
                                                </option>
                                                <option :value="3">
                                                    3 Kolom
                                                </option>
                                                <option :value="4">
                                                    4 Kolom
                                                </option>
                                            </select>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                class="h-7 w-7 flex-shrink-0"
                                                @click="
                                                    removeSection(navIdx, sIdx)
                                                "
                                            >
                                                <Trash2
                                                    class="h-3 w-3 text-destructive"
                                                />
                                            </Button>
                                        </div>

                                        <!-- Section items -->
                                        <div class="space-y-1.5 p-2">
                                            <div
                                                v-if="!section.items?.length"
                                                class="py-1 text-center text-[10px] text-muted-foreground"
                                            >
                                                Belum ada item
                                            </div>
                                            <div
                                                v-for="(
                                                    item, iIdx
                                                ) in section.items"
                                                :key="iIdx"
                                                class="grid gap-1.5 rounded border bg-white p-2"
                                                style="
                                                    grid-template-columns: 1fr 1fr 1fr 1fr auto;
                                                "
                                            >
                                                <div class="space-y-0.5">
                                                    <Label
                                                        class="text-[9px] text-muted-foreground"
                                                        >Ikon (FA)</Label
                                                    >
                                                    <Input
                                                        v-model="item.icon"
                                                        placeholder="fa-solid fa-..."
                                                        class="h-7 text-xs"
                                                    />
                                                </div>
                                                <div class="space-y-0.5">
                                                    <Label
                                                        class="text-[9px] text-muted-foreground"
                                                        >Judul</Label
                                                    >
                                                    <Input
                                                        v-model="item.title"
                                                        placeholder="Graphics Card"
                                                        class="h-7 text-xs"
                                                    />
                                                </div>
                                                <div class="space-y-0.5">
                                                    <Label
                                                        class="text-[9px] text-muted-foreground"
                                                        >Deskripsi</Label
                                                    >
                                                    <Input
                                                        v-model="item.desc"
                                                        placeholder="NVIDIA GeForce..."
                                                        class="h-7 text-xs"
                                                    />
                                                </div>
                                                <div class="space-y-0.5">
                                                    <Label
                                                        class="text-[9px] text-muted-foreground"
                                                        >Link URL</Label
                                                    >
                                                    <Input
                                                        v-model="item.link"
                                                        placeholder="/shop?cat=gpu"
                                                        class="h-7 text-xs"
                                                    />
                                                </div>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    class="mt-4 h-7 w-7"
                                                    @click="
                                                        removeSectionItem(
                                                            navIdx,
                                                            sIdx,
                                                            iIdx,
                                                        )
                                                    "
                                                >
                                                    <Trash2
                                                        class="h-3 w-3 text-destructive"
                                                    />
                                                </Button>
                                            </div>

                                            <Button
                                                type="button"
                                                variant="ghost"
                                                class="h-7 w-full border border-dashed text-[10px]"
                                                @click="
                                                    addSectionItem(navIdx, sIdx)
                                                "
                                            >
                                                <Plus class="mr-1 h-3 w-3" />
                                                Tambah Item
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-header-jumbotron">
                        <CardHeader
                            class="mb-4 flex flex-row items-center justify-between border-b"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-lg"
                                    ><Layout class="h-4 w-4 text-primary" />
                                    Banner Jumbotron (Slider)</CardTitle
                                >
                                <CardDescription
                                    >Slider utama di halaman
                                    depan.</CardDescription
                                >
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addJumbotron"
                            >
                                <Plus class="mr-1 h-4 w-4" /> Tambah Slide
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-6">
                            <div
                                v-for="(jum, index) in form.jumbotron"
                                :key="index"
                                class="relative space-y-6 rounded-xl border-2 border-dashed bg-muted/5 p-6"
                            >
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="icon"
                                    class="absolute -top-3 -right-3 h-8 w-8 rounded-full shadow-md"
                                    @click="removeJumbotron(index)"
                                >
                                    <Trash class="h-3 w-3" />
                                </Button>
                                <div
                                    class="grid grid-cols-1 gap-6 md:grid-cols-3"
                                >
                                    <div class="space-y-2">
                                        <Label>Gambar Banner</Label>
                                        <div
                                            class="group relative flex aspect-[2/1] items-center justify-center overflow-hidden rounded-lg border-2 border-dashed bg-white"
                                        >
                                            <template v-if="jum.preview_url">
                                                <img
                                                    :src="jum.preview_url"
                                                    class="h-full w-full object-cover"
                                                />
                                                <div
                                                    class="absolute inset-0 flex items-center justify-center bg-black/40 opacity-0 transition-opacity group-hover:opacity-100"
                                                >
                                                    <Button
                                                        type="button"
                                                        variant="secondary"
                                                        size="sm"
                                                        @click="
                                                            removeImage(index)
                                                        "
                                                        >Ganti Gambar</Button
                                                    >
                                                </div>
                                            </template>
                                            <template v-else>
                                                <label
                                                    :for="
                                                        'slider-upload-' + index
                                                    "
                                                    class="flex h-full w-full cursor-pointer flex-col items-center justify-center transition-colors hover:bg-muted/50"
                                                >
                                                    <Upload
                                                        class="mb-2 h-8 w-8 text-muted-foreground"
                                                    />
                                                    <span
                                                        class="text-xs font-medium text-muted-foreground"
                                                        >Upload Image</span
                                                    >
                                                    <input
                                                        :id="
                                                            'slider-upload-' +
                                                            index
                                                        "
                                                        type="file"
                                                        class="hidden"
                                                        @change="
                                                            handleImageUpload(
                                                                $event,
                                                                index,
                                                            )
                                                        "
                                                        accept="image/jpeg,image/png,image/webp"
                                                    />
                                                </label>
                                            </template>
                                        </div>
                                        <div
                                            class="space-y-0.5 text-[9px] leading-relaxed text-muted-foreground"
                                        >
                                            <p>
                                                <span
                                                    class="font-semibold text-foreground"
                                                    >Format:</span
                                                >
                                                JPG, PNG, WEBP
                                            </p>
                                            <p>
                                                <span
                                                    class="font-semibold text-foreground"
                                                    >Rekomendasi:</span
                                                >
                                                <span class="font-semibold"
                                                    >2400×1200px</span
                                                >
                                                — rasio 2:1, ukuran 2× biar tajam
                                                di layar lebar &amp; Retina
                                            </p>
                                            <p>
                                                <span
                                                    class="font-semibold text-foreground"
                                                    >Min. lebar:</span
                                                >
                                                1920px &bull; banner tampil selebar
                                                layar, jadi gambar di bawah ukuran
                                                itu akan pecah
                                            </p>
                                        </div>
                                    </div>
                                    <div class="space-y-4 md:col-span-2">
                                        <!-- Judul & Label -->
                                        <div class="grid grid-cols-2 gap-4">
                                            <div class="space-y-1">
                                                <Label class="text-xs"
                                                    >Judul Utama</Label
                                                >
                                                <Input
                                                    v-model="jum.title"
                                                    placeholder="Gajian"
                                                />
                                            </div>
                                            <div class="space-y-1">
                                                <Label class="text-xs"
                                                    >Judul Aksen
                                                    <span
                                                        class="font-bold text-blue-500"
                                                        >(warna biru)</span
                                                    ></Label
                                                >
                                                <Input
                                                    v-model="jum.title_accent"
                                                    placeholder="Sale 50%"
                                                />
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div class="space-y-1">
                                                <Label class="text-xs"
                                                    >Label Badge</Label
                                                >
                                                <Input
                                                    v-model="jum.sub_title"
                                                    placeholder="Promo Eksklusif Jaya PC"
                                                />
                                            </div>
                                            <div class="space-y-1">
                                                <Label class="text-xs"
                                                    >Ikon Badge (FA
                                                    Class)</Label
                                                >
                                                <Input
                                                    v-model="jum.label_icon"
                                                    placeholder="fa-solid fa-bolt"
                                                />
                                            </div>
                                        </div>
                                        <div class="space-y-1">
                                            <Label class="text-xs"
                                                >Deskripsi</Label
                                            >
                                            <Input
                                                v-model="jum.description"
                                                placeholder="Komponen pilihan dengan diskon besar..."
                                            />
                                        </div>

                                        <!-- Tombol Utama (CTA1) -->
                                        <div
                                            class="space-y-2 rounded-lg border bg-blue-50/30 p-3"
                                        >
                                            <Label
                                                class="text-[10px] font-bold text-blue-700 uppercase"
                                                >Tombol Utama (CTA 1)</Label
                                            >
                                            <div class="grid grid-cols-3 gap-2">
                                                <div class="space-y-1">
                                                    <Label
                                                        class="text-[10px] text-muted-foreground"
                                                        >Ikon (FA)</Label
                                                    >
                                                    <Input
                                                        v-model="
                                                            jum.button.icon
                                                        "
                                                        placeholder="fa-solid fa-bag-shopping"
                                                        class="h-8 text-xs"
                                                    />
                                                </div>
                                                <div class="space-y-1">
                                                    <Label
                                                        class="text-[10px] text-muted-foreground"
                                                        >Teks</Label
                                                    >
                                                    <Input
                                                        v-model="
                                                            jum.button.text
                                                        "
                                                        placeholder="Belanja Sekarang"
                                                        class="h-8 text-xs"
                                                    />
                                                </div>
                                                <div class="space-y-1">
                                                    <Label
                                                        class="text-[10px] text-muted-foreground"
                                                        >Link URL</Label
                                                    >
                                                    <Input
                                                        v-model="
                                                            jum.button.link
                                                        "
                                                        placeholder="/shop?filter=sale"
                                                        class="h-8 text-xs"
                                                    />
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Tombol Kedua (CTA2) -->
                                        <div
                                            class="space-y-2 rounded-lg border bg-slate-50/50 p-3"
                                        >
                                            <div
                                                class="flex items-center justify-between"
                                            >
                                                <Label
                                                    class="text-[10px] font-bold text-muted-foreground uppercase"
                                                    >Tombol Kedua (CTA 2) —
                                                    opsional</Label
                                                >
                                                <Button
                                                    type="button"
                                                    :variant="
                                                        jum.button2.is_wa
                                                            ? 'default'
                                                            : 'outline'
                                                    "
                                                    size="sm"
                                                    class="h-7 gap-1 text-[10px]"
                                                    @click="
                                                        jum.button2.is_wa =
                                                            !jum.button2.is_wa
                                                    "
                                                >
                                                    <i
                                                        class="fa-brands fa-whatsapp text-xs"
                                                    ></i>
                                                    {{
                                                        jum.button2.is_wa
                                                            ? 'Mode WA'
                                                            : 'Mode Outline'
                                                    }}
                                                </Button>
                                            </div>
                                            <div class="grid grid-cols-3 gap-2">
                                                <div class="space-y-1">
                                                    <Label
                                                        class="text-[10px] text-muted-foreground"
                                                        >Ikon (FA)</Label
                                                    >
                                                    <Input
                                                        v-model="
                                                            jum.button2.icon
                                                        "
                                                        placeholder="fa-brands fa-whatsapp"
                                                        class="h-8 text-xs"
                                                    />
                                                </div>
                                                <div class="space-y-1">
                                                    <Label
                                                        class="text-[10px] text-muted-foreground"
                                                        >Teks</Label
                                                    >
                                                    <Input
                                                        v-model="
                                                            jum.button2.text
                                                        "
                                                        placeholder="Tanya via WA (kosongkan jika tidak ada)"
                                                        class="h-8 text-xs"
                                                    />
                                                </div>
                                                <div class="space-y-1">
                                                    <Label
                                                        class="text-[10px] text-muted-foreground"
                                                        >Link URL</Label
                                                    >
                                                    <Input
                                                        v-model="
                                                            jum.button2.link
                                                        "
                                                        placeholder="https://wa.me/..."
                                                        class="h-8 text-xs"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Posisi tombol di banner -->
                                <div class="space-y-3 border-t pt-5">
                                    <div>
                                        <Label>Posisi tombol di banner</Label>
                                        <p class="mt-1 text-xs text-muted-foreground">
                                            Seret tombol ke tempat yang pas dengan desain banner, atau klik tombolnya lalu geser dengan panah keyboard (tahan Shift untuk langkah besar). Preview ini sama dengan banner di layar desktop, hanya diperkecil. Judul dan deskripsi tidak ikut ditampilkan di sini. Di tablet dan HP, tombol tetap di bawah teks.
                                        </p>
                                    </div>
                                    <p
                                        v-if="!jum.preview_url"
                                        class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                                    >
                                        Unggah gambar banner dulu untuk mengatur posisi tombol.
                                    </p>
                                    <p
                                        v-else-if="!heroCtaItems(jum).length"
                                        class="rounded-lg border border-dashed p-4 text-sm text-muted-foreground"
                                    >
                                        Isi teks Tombol Utama atau Tombol Kedua dulu.
                                    </p>
                                    <template v-else>
                                        <div
                                            class="relative aspect-[2/1] overflow-hidden rounded-lg bg-[#060e28]"
                                        >
                                            <img
                                                :src="jum.preview_url"
                                                alt=""
                                                class="h-full w-full object-contain select-none"
                                                draggable="false"
                                            />
                                            <HeroCtaLayer
                                                editable
                                                :items="heroCtaItems(jum).filter(isPlaced)"
                                                @move="(key, pos) => placeCta(index, key, pos)"
                                            />
                                        </div>
                                        <ul class="space-y-2">
                                            <li
                                                v-for="cta in heroCtaItems(jum)"
                                                :key="cta.key"
                                                class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-sm"
                                            >
                                                <span>
                                                    <span class="font-medium">{{ cta.label }}</span>
                                                    <span class="text-muted-foreground">
                                                        ·
                                                        {{
                                                            cta.pos
                                                                ? `${cta.pos.x}% dari kiri, ${cta.pos.y}% dari atas`
                                                                : 'di bawah teks (bawaan)'
                                                        }}
                                                    </span>
                                                </span>
                                                <Button
                                                    v-if="cta.pos"
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    @click="placeCta(index, cta.key, null)"
                                                >
                                                    Kembalikan ke bawah teks
                                                </Button>
                                                <Button
                                                    v-else
                                                    type="button"
                                                    size="sm"
                                                    @click="placeCta(index, cta.key, { ...CTA_START[cta.key] })"
                                                >
                                                    Taruh di banner
                                                </Button>
                                            </li>
                                        </ul>
                                    </template>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-header-stats">
                        <CardHeader
                            class="mb-4 flex flex-row items-center justify-between border-b"
                        >
                            <div>
                                <CardTitle class="flex items-center gap-2 text-lg">
                                    <BarChart3 class="h-4 w-4 text-primary" />
                                    Statistik
                                </CardTitle>
                                <CardDescription class="mt-1">
                                    Bar angka di bawah banner hero. Jumlah
                                    kolomnya otomatis mengikuti berapa yang kamu
                                    isi.
                                </CardDescription>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="addStat"
                            >
                                <Plus class="h-4 w-4" />
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div
                                v-for="(stat, index) in form.stats"
                                :key="index"
                                class="group relative flex items-end gap-2 rounded-lg border bg-muted/20 p-3"
                            >
                                <div class="grid flex-1 grid-cols-2 gap-2">
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] font-bold uppercase"
                                            >Nilai</Label
                                        >
                                        <Input
                                            v-model="stat.value"
                                            placeholder="5.000+"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] font-bold uppercase"
                                            >Label</Label
                                        >
                                        <Input
                                            v-model="stat.label"
                                            placeholder="Pelanggan Puas"
                                        />
                                    </div>
                                </div>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-9 w-9 text-red-500"
                                    @click="removeStat(index)"
                                >
                                    <Trash class="h-4 w-4" />
                                </Button>
                            </div>
                            <p
                                v-if="!form.stats.length"
                                class="text-xs text-muted-foreground"
                            >
                                Belum ada statistik — bar ini tidak akan tampil
                                di halaman depan.
                            </p>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-header-trustbar">
                        <CardHeader
                            class="mb-4 flex flex-row items-center justify-between border-b"
                        >
                            <div>
                                <CardTitle
                                    class="flex items-center gap-2 text-lg"
                                    ><Info class="h-4 w-4 text-primary" /> Trust
                                    Bar (USP)</CardTitle
                                >
                                <CardDescription
                                    >4 keunggulan di bawah hero slider. Gunakan
                                    kelas Font Awesome untuk
                                    ikon.</CardDescription
                                >
                            </div>
                        </CardHeader>
                        <CardContent
                            class="grid grid-cols-1 gap-4 md:grid-cols-2"
                        >
                            <div
                                v-for="(foot, index) in form.footer"
                                :key="index"
                                class="flex items-start gap-4 rounded-lg border bg-white p-4"
                            >
                                <div class="flex-1 space-y-3">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div class="space-y-1">
                                            <Label
                                                class="text-[10px] font-bold uppercase"
                                                >Ikon (FA Class)</Label
                                            >
                                            <Input
                                                v-model="foot.icon"
                                                placeholder="fa-solid fa-shield-halved"
                                            />
                                        </div>
                                        <div class="space-y-1">
                                            <Label
                                                class="text-[10px] font-bold uppercase"
                                                >Judul</Label
                                            >
                                            <Input v-model="foot.title" />
                                        </div>
                                    </div>
                                    <div class="space-y-1">
                                        <Label
                                            class="text-[10px] font-bold uppercase"
                                            >Sub Judul</Label
                                        >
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
            <div
                class="overflow-hidden rounded-2xl border border-slate-200 shadow-sm"
                data-tour="lp-header-preview"
            >
                <div
                    class="flex items-center gap-2 border-b border-slate-200 bg-slate-100 px-4 py-2.5"
                >
                    <div class="flex gap-1.5">
                        <span class="h-3 w-3 rounded-full bg-red-400"></span>
                        <span class="h-3 w-3 rounded-full bg-yellow-400"></span>
                        <span class="h-3 w-3 rounded-full bg-green-400"></span>
                    </div>
                    <span class="mx-auto font-mono text-xs text-slate-400"
                        >preview — tampilan header di halaman publik</span
                    >
                </div>

                <div class="pointer-events-none select-none">
                    <!-- Topbar -->
                    <div
                        style="
                            background: #1a1a2e;
                            color: #94a3b8;
                            padding: 0.4rem 1.5rem;
                            font-size: 0.68rem;
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            gap: 1rem;
                            overflow: hidden;
                        "
                    >
                        <div
                            style="
                                overflow: hidden;
                                white-space: nowrap;
                                text-overflow: ellipsis;
                                flex: 1;
                            "
                        >
                            <template v-if="form.hot_sale.some((h) => h.title)">
                                <template
                                    v-for="(h, hi) in form.hot_sale.filter(
                                        (h) => h.title,
                                    )"
                                    :key="hi"
                                >
                                    <span>
                                        <i
                                            v-if="h.icon"
                                            :class="h.icon"
                                            style="
                                                margin-right: 0.3rem;
                                                color: #f59e0b;
                                            "
                                        ></i>
                                        {{ h.title
                                        }}<template v-if="h.value">
                                            — {{ h.value }}</template
                                        >
                                    </span>
                                    <span
                                        v-if="
                                            hi <
                                            form.hot_sale.filter((h) => h.title)
                                                .length -
                                                1
                                        "
                                        style="margin: 0 0.5rem; opacity: 0.4"
                                        >|</span
                                    >
                                </template>
                            </template>
                            <span v-else
                                ><i
                                    class="fa-solid fa-bolt"
                                    style="color: #f59e0b; margin-right: 0.3rem"
                                ></i>
                                Gajian Sale — Diskon s/d
                                <strong style="color: #fff">50%</strong></span
                            >
                        </div>
                        <div
                            style="
                                display: flex;
                                gap: 1rem;
                                flex-shrink: 0;
                                white-space: nowrap;
                            "
                        >
                            <span
                                ><i
                                    class="fa-solid fa-phone"
                                    style="
                                        color: #3b82f6;
                                        margin-right: 0.25rem;
                                    "
                                ></i
                                >{{ form.number || '0812-8009-7479' }}</span
                            >
                            <span class="hidden sm:inline"
                                ><i
                                    class="fa-solid fa-envelope"
                                    style="
                                        color: #3b82f6;
                                        margin-right: 0.25rem;
                                    "
                                ></i
                                >{{ form.email || 'info@jayapc.com' }}</span
                            >
                        </div>
                    </div>

                    <!-- Navbar -->
                    <div
                        style="
                            background: #fff;
                            padding: 0.65rem 1.5rem;
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            gap: 1rem;
                            border-bottom: 1px solid #e2e8f0;
                            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
                        "
                    >
                        <div
                            style="
                                font-weight: 900;
                                font-size: 0.95rem;
                                color: #1d4ed8;
                                letter-spacing: -0.03em;
                            "
                        >
                            JAYA PC
                        </div>
                        <div
                            style="
                                display: flex;
                                gap: 1.25rem;
                                align-items: center;
                            "
                        >
                            <span
                                v-for="(nav, i) in form.navbar.slice(0, 6)"
                                :key="i"
                                style="
                                    font-size: 0.68rem;
                                    font-weight: 600;
                                    color: #374151;
                                    white-space: nowrap;
                                "
                            >
                                {{ nav.title }}
                            </span>
                        </div>
                        <div
                            style="
                                display: flex;
                                gap: 0.6rem;
                                align-items: center;
                                flex-shrink: 0;
                            "
                        >
                            <span style="font-size: 0.75rem; color: #6b7280"
                                ><i class="fa-solid fa-magnifying-glass"></i
                            ></span>
                            <span style="font-size: 0.75rem; color: #6b7280"
                                ><i class="fa-solid fa-bag-shopping"></i
                            ></span>
                            <span
                                style="
                                    background: #1d4ed8;
                                    color: #fff;
                                    padding: 0.2rem 0.7rem;
                                    border-radius: 0.35rem;
                                    font-size: 0.6rem;
                                    font-weight: 700;
                                    white-space: nowrap;
                                "
                            >
                                <i
                                    class="fa-solid fa-screwdriver-wrench"
                                    style="margin-right: 0.2rem"
                                ></i
                                >Rakit PC
                            </span>
                        </div>
                    </div>

                    <!-- Hero Slide (slide pertama) -->
                    <div
                        style="
                            position: relative;
                            min-height: 240px;
                            background: linear-gradient(
                                135deg,
                                #0f172a,
                                #1e3a5f
                            );
                            overflow: hidden;
                        "
                    >
                        <img
                            v-if="form.jumbotron[0]?.preview_url"
                            :src="form.jumbotron[0].preview_url"
                            style="
                                position: absolute;
                                inset: 0;
                                width: 100%;
                                height: 100%;
                                object-fit: cover;
                                opacity: 0.35;
                            "
                        />
                        <div
                            style="
                                position: absolute;
                                inset: 0;
                                background: linear-gradient(
                                    90deg,
                                    rgba(0, 0, 0, 0.7) 0%,
                                    rgba(0, 0, 0, 0.2) 100%
                                );
                            "
                        ></div>
                        <div
                            style="
                                position: relative;
                                z-index: 1;
                                padding: 2.25rem 2rem;
                                max-width: 520px;
                            "
                        >
                            <div
                                style="
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 0.4rem;
                                    background: rgba(59, 130, 246, 0.2);
                                    border: 1px solid rgba(59, 130, 246, 0.4);
                                    border-radius: 999px;
                                    padding: 0.2rem 0.7rem;
                                    font-size: 0.6rem;
                                    font-weight: 700;
                                    color: #93c5fd;
                                    letter-spacing: 0.08em;
                                    text-transform: uppercase;
                                    margin-bottom: 0.75rem;
                                "
                            >
                                <i class="fa-solid fa-bolt"></i>
                                {{
                                    form.jumbotron[0]?.sub_title ||
                                    'Sub Judul Slide'
                                }}
                            </div>
                            <h3
                                style="
                                    font-size: 1.6rem;
                                    font-weight: 900;
                                    color: #fff;
                                    line-height: 1.1;
                                    margin-bottom: 0.6rem;
                                "
                            >
                                {{
                                    form.jumbotron[0]?.title ||
                                    'Judul Hero Slide'
                                }}
                            </h3>
                            <p
                                style="
                                    font-size: 0.7rem;
                                    color: #cbd5e1;
                                    margin-bottom: 1.25rem;
                                    line-height: 1.6;
                                "
                            >
                                {{
                                    form.jumbotron[0]?.description ||
                                    'Deskripsi singkat slide hero akan tampil di sini.'
                                }}
                            </p>
                            <div
                                style="
                                    display: flex;
                                    gap: 0.6rem;
                                    flex-wrap: wrap;
                                "
                            >
                                <span
                                    style="
                                        background: #1d4ed8;
                                        color: #fff;
                                        padding: 0.3rem 0.9rem;
                                        border-radius: 0.4rem;
                                        font-size: 0.65rem;
                                        font-weight: 700;
                                    "
                                >
                                    <i
                                        class="fa-solid fa-bag-shopping"
                                        style="margin-right: 0.3rem"
                                    ></i>
                                    {{
                                        form.jumbotron[0]?.button?.text ||
                                        'Lihat Produk'
                                    }}
                                </span>
                                <span
                                    style="
                                        border: 1px solid
                                            rgba(255, 255, 255, 0.45);
                                        color: #fff;
                                        padding: 0.3rem 0.9rem;
                                        border-radius: 0.4rem;
                                        font-size: 0.65rem;
                                        font-weight: 700;
                                    "
                                >
                                    Rakit PC
                                    <i
                                        class="fa-solid fa-arrow-right"
                                        style="margin-left: 0.25rem"
                                    ></i>
                                </span>
                            </div>
                        </div>
                        <!-- Slide dots -->
                        <div
                            style="
                                position: absolute;
                                bottom: 0.75rem;
                                left: 50%;
                                transform: translateX(-50%);
                                display: flex;
                                gap: 0.35rem;
                            "
                        >
                            <span
                                v-for="(_, i) in form.jumbotron"
                                :key="i"
                                :style="`width:${i === 0 ? '1.4rem' : '.45rem'};height:.45rem;border-radius:999px;background:${i === 0 ? '#3b82f6' : 'rgba(255,255,255,.35)'};transition:width .3s;`"
                            >
                            </span>
                        </div>
                        <!-- Slide counter badge -->
                        <div
                            style="
                                position: absolute;
                                top: 0.75rem;
                                right: 0.75rem;
                                background: rgba(0, 0, 0, 0.4);
                                color: #fff;
                                border-radius: 999px;
                                padding: 0.15rem 0.55rem;
                                font-size: 0.6rem;
                                font-weight: 700;
                            "
                        >
                            1 / {{ form.jumbotron.length }}
                        </div>
                    </div>

                    <!-- Trust Bar (USP) -->
                    <div
                        style="
                            background: #fff;
                            border-top: 3px solid #e2e8f0;
                            padding: 0.9rem 1.5rem;
                        "
                    >
                        <div
                            style="
                                display: flex;
                                gap: 1.5rem;
                                justify-content: center;
                                flex-wrap: wrap;
                            "
                        >
                            <div
                                v-for="(f, i) in form.footer"
                                :key="i"
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 0.6rem;
                                    padding: 0.4rem 0.75rem;
                                "
                            >
                                <span
                                    style="
                                        width: 2.25rem;
                                        height: 2.25rem;
                                        background: #eff6ff;
                                        border-radius: 0.5rem;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        color: #2563eb;
                                        flex-shrink: 0;
                                        font-size: 0.85rem;
                                    "
                                >
                                    <i
                                        :class="f.icon || 'fa-solid fa-check'"
                                    ></i>
                                </span>
                                <div>
                                    <div
                                        style="
                                            font-size: 0.68rem;
                                            font-weight: 700;
                                            color: #111827;
                                            white-space: nowrap;
                                        "
                                    >
                                        {{ f.title || 'Judul USP' }}
                                    </div>
                                    <div
                                        style="
                                            font-size: 0.6rem;
                                            color: #6b7280;
                                            white-space: nowrap;
                                        "
                                    >
                                        {{ f.sub_title || 'Sub judul' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
