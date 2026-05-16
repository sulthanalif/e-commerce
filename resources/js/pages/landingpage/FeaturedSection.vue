<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import {
    Save, Layout, Settings, Eye, EyeOff,
    ListFilter, MousePointer2,
} from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface Category {
    id: number;
    name: string;
    products_count: number;
}

interface FeaturedSectionData {
    id: number;
    subtitle: string;
    title: string;
    button_text: string;
    button_link: string;
    category_ids: any[]; // Ubah ke any sementara untuk handle string/number dari DB
    max_display: number;
    is_active: boolean;
}

const props = defineProps<{
    featuredSection: FeaturedSectionData;
    categories: Category[];
}>();

const form = useForm({
    _method: 'PUT',
    subtitle: props.featuredSection?.subtitle ?? 'PENAWARAN TERBAIK',
    title: props.featuredSection?.title ?? 'PRODUK UNGGULAN',
    button_text: props.featuredSection?.button_text ?? 'LIHAT SEMUA PRODUK',
    button_link: props.featuredSection?.button_link ?? '/products',
    // PASTIKAN: Data dari props dipaksa menjadi array angka agar singkron dengan ID kategori
    category_ids: props.featuredSection?.category_ids ? props.featuredSection.category_ids.map(Number) : [],
    max_display: props.featuredSection?.max_display ?? 8,
    is_active: props.featuredSection?.is_active ?? true,
});

// --- PERBAIKAN TOGGLE CATEGORY ---
const toggleCategory = (id: number) => {
    const categoryId = Number(id); // Paksa ke Number
    const currentIds = [...form.category_ids].map(Number); // Salin dan pastikan semua Number

    const index = currentIds.indexOf(categoryId);

    if (index === -1) {
        currentIds.push(categoryId);
    } else {
        currentIds.splice(index, 1);
    }

    // Timpa ulang form state agar Vue & Checkbox sadar ada perubahan
    form.category_ids = currentIds;
};

const submit = () => {
    form.post(route('landingpage.featured-section.update', 1), {
        preserveScroll: true,
        onSuccess: () => toast.success('Pengaturan Produk Unggulan berhasil diperbarui! 👑'),
    });
};

const breadcrumbs = [
    { title: 'Featured Section Settings', href: '#' }
];
</script>

<template>
    <Head title="Featured Section Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-8">

            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Pengaturan Product Unggulan</h2>
                    <p class="text-muted-foreground">Kelola etalase produk unggulan dan filter tab kategori.</p>
                </div>
                <Button type="submit" :disabled="form.processing" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

                <div class="space-y-6">
                    <Card :class="form.is_active ? 'border-blue-500/50' : 'border-destructive/50'">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <Settings class="w-4 h-4 text-blue-600" /> Konfigurasi Seksi
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6">
                            <div class="flex items-center justify-between p-4 rounded-lg border bg-muted/10">
                                <div class="space-y-0.5">
                                    <Label class="text-base">Status Tampilan</Label>
                                    <p class="text-xs text-muted-foreground">Munculkan di landing page?</p>
                                </div>
                                <Button
                                    type="button"
                                    @click="form.is_active = !form.is_active"
                                    :variant="form.is_active ? 'default' : 'destructive'"
                                    size="sm"
                                    class="gap-2"
                                >
                                    <component :is="form.is_active ? Eye : EyeOff" class="w-4 h-4" />
                                    {{ form.is_active ? 'Aktif' : 'Non-Aktif' }}
                                </Button>
                            </div>

                            <div class="space-y-2">
                                <Label class="flex items-center gap-2 font-bold">
                                    Limit Produk
                                </Label>
                                <Input type="number" v-model="form.max_display" min="1" max="20" />
                                <p class="text-[10px] text-muted-foreground italic">* Jumlah produk maksimal yang tampil di grid.</p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <ListFilter class="w-4 h-4 text-blue-600" /> Filter Tab (Kategori)
                            </CardTitle>
                            <CardDescription>Pilih kategori yang akan muncul sebagai tab filter.</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div class="grid grid-cols-1 gap-4 max-h-[400px] overflow-y-auto pr-2 custom-scrollbar">
                                <div
                                    v-for="cat in categories"
                                    :key="cat.id"
                                    class="flex items-start gap-3 p-4 rounded-lg border cursor-pointer transition-all hover:bg-accent/50 border-slate-200 dark:border-slate-800 bg-card group select-none"
                                    @click="toggleCategory(cat.id)"
                                >
                                    <div
                                        class="w-4 h-4 flex-shrink-0 mt-0.5 rounded border-2 flex items-center justify-center transition-colors"
                                        :class="form.category_ids.map(Number).includes(Number(cat.id))
                                            ? 'bg-blue-600 border-blue-600'
                                            : 'bg-white border-slate-300'"
                                        @click.stop
                                    >
                                        <svg v-if="form.category_ids.map(Number).includes(Number(cat.id))"
                                             xmlns="http://www.w3.org/2000/svg" class="w-2.5 h-2.5 text-white"
                                             viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                             stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                    </div>

                                    <div class="grid gap-1.5 font-normal flex-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-sm leading-none font-bold uppercase tracking-tighter">
                                                {{ cat.name }}
                                            </p>
                                            <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-full"
                                                  :class="form.category_ids.map(Number).includes(Number(cat.id))
                                                      ? 'bg-blue-100 text-blue-700'
                                                      : 'bg-slate-100 text-slate-500'">
                                                {{ cat.products_count }} produk
                                            </span>
                                        </div>
                                        <p class="text-muted-foreground text-[10px]">
                                            Tampilkan kategori ini sebagai tab filter di halaman depan.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="xl:col-span-2 space-y-6">
                    <Card>
                        <CardHeader class="border-b mb-4">
                            <CardTitle class="text-lg flex items-center gap-2">
                                <Layout class="w-4 h-4 text-blue-600" /> Konten Teks & Navigasi
                            </CardTitle>
                            <CardDescription>Sesuaikan judul seksi dan tombol aksi.</CardDescription>
                        </CardHeader>
                        <CardContent class="pt-2 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <Label>Subtitle (Teks Kecil Atas)</Label>
                                    <Input v-model="form.subtitle" placeholder="PENAWARAN TERBAIK" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Title (Judul Utama)</Label>
                                    <Input v-model="form.title" placeholder="PRODUK UNGGULAN" />
                                </div>
                            </div>

                            <Separator />

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <Label class="flex items-center gap-2">
                                        <MousePointer2 class="w-4 h-4 text-blue-600" /> Teks Tombol Bawah
                                    </Label>
                                    <Input v-model="form.button_text" placeholder="LIHAT SEMUA PRODUK" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Link Tujuan Tombol</Label>
                                    <Input v-model="form.button_link" placeholder="/products" />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Preview Publik -->
                    <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-sm">
                        <div class="bg-slate-100 px-4 py-2.5 flex items-center gap-2 border-b border-slate-200">
                            <div class="flex gap-1.5">
                                <span class="w-3 h-3 rounded-full bg-red-400"></span>
                                <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                                <span class="w-3 h-3 rounded-full bg-green-400"></span>
                            </div>
                            <span class="text-xs font-mono text-slate-400 mx-auto">preview — Produk Unggulan di halaman publik</span>
                        </div>
                        <div class="pointer-events-none select-none" style="background:#fff;padding:1.75rem 1.5rem;">

                            <!-- Section Header -->
                            <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:1.25rem;">
                                <div>
                                    <div style="display:inline-flex;align-items:center;border:1px solid #dbeafe;background:#eff6ff;border-radius:999px;padding:.15rem .65rem;font-size:.58rem;font-weight:700;color:#1d4ed8;letter-spacing:.1em;text-transform:uppercase;margin-bottom:.4rem;">
                                        {{ form.subtitle || 'Pilihan Editor' }}
                                    </div>
                                    <h3 style="font-size:1.35rem;font-weight:900;color:#111827;">
                                        Produk <span style="color:#2563eb;">{{ form.title?.replace('Produk', '').trim() || 'Unggulan' }}</span>
                                    </h3>
                                </div>
                                <span style="font-size:.68rem;font-weight:600;color:#2563eb;display:flex;align-items:center;gap:.3rem;white-space:nowrap;">
                                    {{ form.button_text || 'Semua Produk' }}
                                    <svg style="width:.8rem;height:.8rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            </div>

                            <!-- Tab Filter -->
                            <div style="display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:1.25rem;">
                                <span style="padding:.28rem .8rem;border-radius:.35rem;font-size:.62rem;font-weight:700;background:#1d4ed8;color:#fff;">Semua</span>
                                <span v-for="id in form.category_ids.slice(0,5)" :key="id"
                                      style="padding:.28rem .8rem;border-radius:.35rem;font-size:.62rem;font-weight:600;border:1.5px solid #e2e8f0;color:#374151;">
                                    {{ categories.find(c => Number(c.id) === Number(id))?.name || '—' }}
                                    <span style="font-size:.55rem;color:#9ca3af;margin-left:.2rem;">
                                        ({{ categories.find(c => Number(c.id) === Number(id))?.products_count ?? 0 }})
                                    </span>
                                </span>
                            </div>

                            <!-- Product Cards -->
                            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.65rem;">
                                <div v-for="n in 4" :key="n" style="background:#f8fafc;border-radius:.65rem;border:1px solid #e2e8f0;overflow:hidden;">
                                    <div style="background:linear-gradient(135deg,#e0e7ff,#dbeafe);height:80px;display:flex;align-items:center;justify-content:center;">
                                        <svg style="width:2rem;height:2rem;color:#93c5fd;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2" stroke-width="1.5"/><path d="M8 21h8M12 17v4" stroke-width="1.5"/></svg>
                                    </div>
                                    <div style="padding:.5rem .6rem;">
                                        <div style="font-size:.5rem;color:#6b7280;font-weight:600;margin-bottom:.1rem;">Brand</div>
                                        <div style="font-size:.62rem;font-weight:700;color:#111827;line-height:1.3;margin-bottom:.35rem;">Nama Produk {{ n }}</div>
                                        <div style="font-size:.72rem;font-weight:900;color:#1d4ed8;">Rp 5.000.000</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol bawah -->
                            <div style="text-align:center;margin-top:1.25rem;">
                                <span style="display:inline-flex;align-items:center;gap:.3rem;border:1.5px solid #2563eb;color:#2563eb;border-radius:.4rem;padding:.3rem 1rem;font-size:.65rem;font-weight:700;">
                                    {{ form.button_text || 'Lihat Semua Produk' }}
                                    <svg style="width:.7rem;height:.7rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </form>
    </AppLayout>
</template>
