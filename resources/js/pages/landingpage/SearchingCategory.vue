<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Save, Layout, Globe, Settings, Eye, EyeOff, Layers, ChevronRight } from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface SearchingCategoryData {
    id: number;
    subtitle: string;
    title: string;
    button_text: string;
    button_link: string;
    is_active: boolean;
    max_display: number;
}

const props = defineProps<{
    searchingCategory: SearchingCategoryData;
}>();

const form = useForm({
    _method: 'PUT',
    subtitle: props.searchingCategory?.subtitle ?? 'JELAJAHI PRODUK',
    title: props.searchingCategory?.title ?? 'KATEGORI UTAMA',
    button_text: props.searchingCategory?.button_text ?? 'SEMUA PRODUK',
    button_link: props.searchingCategory?.button_link ?? '/products',
    is_active: props.searchingCategory?.is_active ?? true,
    max_display: props.searchingCategory?.max_display ?? 16,
});

const submit = () => {
    form.post(route('landingpage.searching-category.update', props.searchingCategory.id), {
        preserveScroll: true,
        onSuccess: () => toast.success('Pengaturan Kategori Utama berhasil diperbarui! 👑'),
    });
};

const breadcrumbs = [
    { title: 'Searching Category Settings', href: '#' }
];
</script>

<template>
    <Head title="Searching Category Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-8">

            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Pengaturan Kategori</h2>
                    <p class="text-muted-foreground">Atur teks headline dan batasan tampilan kategori di halaman depan.</p>
                </div>
                <Button type="submit" :disabled="form.processing" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

                <div class="space-y-6">
                    <Card :class="form.is_active ? 'border-primary/50' : 'border-destructive/50'">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <Settings class="w-4 h-4 text-primary" /> Konfigurasi Umum
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6">
                            <div class="flex items-center justify-between p-4 rounded-lg border bg-muted/10">
                                <div class="space-y-0.5">
                                    <Label class="text-base">Status Seksi</Label>
                                    <p class="text-xs text-muted-foreground">Tampilkan seksi ini di landing page?</p>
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
                                <Label class="flex items-center gap-2">
                                    <Layers class="w-4 h-4 text-primary" /> Maksimal Tampilan
                                </Label>
                                <Input type="number" v-model="form.max_display" min="1" max="50" />
                                <p class="text-[10px] text-muted-foreground italic">* Jumlah kategori maksimal yang muncul di grid (Rekomendasi: 16).</p>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="xl:col-span-2 space-y-6">
                    <Card>
                        <CardHeader class="border-b mb-4">
                            <CardTitle class="text-lg flex items-center gap-2">
                                <Layout class="w-4 h-4 text-primary" /> Konten Teks & Navigasi
                            </CardTitle>
                            <CardDescription>Sesuaikan kata-kata pemikat untuk rakyat Anda.</CardDescription>
                        </CardHeader>
                        <CardContent class="pt-2 space-y-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <Label>Subtitle (Teks Kecil Atas)</Label>
                                    <Input v-model="form.subtitle" placeholder="JELAJAHI PRODUK" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Title (Judul Utama)</Label>
                                    <Input v-model="form.title" placeholder="KATEGORI UTAMA" />
                                </div>
                            </div>

                            <Separator />

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <Label class="flex items-center gap-2">
                                        <Globe class="w-4 h-4 text-primary" /> Label Tombol "Lihat Semua"
                                    </Label>
                                    <Input v-model="form.button_text" placeholder="SEMUA PRODUK" />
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
                            <span class="text-xs font-mono text-slate-400 mx-auto">preview — Kategori Utama di halaman publik</span>
                        </div>
                        <div class="pointer-events-none select-none" style="background:#f4f6fa;padding:1.75rem 1.5rem;">

                            <!-- Section Header -->
                            <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:1.25rem;">
                                <div>
                                    <div style="display:inline-flex;align-items:center;border:1px solid #dbeafe;background:#eff6ff;border-radius:999px;padding:.15rem .65rem;font-size:.58rem;font-weight:700;color:#1d4ed8;letter-spacing:.1em;text-transform:uppercase;margin-bottom:.4rem;">
                                        {{ form.subtitle || 'Jelajahi Produk' }}
                                    </div>
                                    <h3 style="font-size:1.35rem;font-weight:900;color:#111827;line-height:1.1;">
                                        Kategori <span style="color:#2563eb;">{{ form.title?.replace('Kategori', '').trim() || 'Utama' }}</span>
                                    </h3>
                                </div>
                                <span style="font-size:.68rem;font-weight:600;color:#2563eb;display:flex;align-items:center;gap:.3rem;white-space:nowrap;">
                                    {{ form.button_text || 'Semua Produk' }}
                                    <svg style="width:.8rem;height:.8rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            </div>

                            <!-- 3 Banner Besar -->
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.6rem;margin-bottom:.75rem;">
                                <div style="background:linear-gradient(135deg,#1e3a5f,#0f172a);border-radius:.65rem;padding:1.25rem .9rem;min-height:100px;display:flex;flex-direction:column;justify-content:flex-end;">
                                    <div style="font-size:.55rem;color:#93c5fd;font-weight:600;margin-bottom:.25rem;">GPU NVIDIA & AMD Radeon</div>
                                    <div style="font-size:.95rem;font-weight:900;color:#fff;line-height:1.1;">Graphics<br>Card</div>
                                </div>
                                <div style="display:flex;flex-direction:column;gap:.6rem;">
                                    <div style="background:linear-gradient(135deg,#1e3a5f,#0f172a);border-radius:.65rem;padding:.75rem .9rem;flex:1;display:flex;flex-direction:column;justify-content:flex-end;">
                                        <div style="font-size:.55rem;color:#93c5fd;margin-bottom:.15rem;">AMD Ryzen & Intel Core</div>
                                        <div style="font-size:.75rem;font-weight:900;color:#fff;">Processor</div>
                                    </div>
                                    <div style="background:linear-gradient(135deg,#1e3a5f,#0f172a);border-radius:.65rem;padding:.75rem .9rem;flex:1;display:flex;flex-direction:column;justify-content:flex-end;">
                                        <div style="font-size:.55rem;color:#93c5fd;margin-bottom:.15rem;">DDR4 & DDR5</div>
                                        <div style="font-size:.75rem;font-weight:900;color:#fff;">RAM</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Grid Kategori Kecil -->
                            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.5rem;">
                                <div v-for="(cat, i) in ['PSU','Case','Cooler','Monitor','AIO PC','On Sale 🔥','Storage','Mobo']" :key="i"
                                     :style="`background:#fff;border-radius:.5rem;border:1px solid #e2e8f0;padding:.6rem .4rem;text-align:center;font-size:.58rem;font-weight:700;color:${i===5?'#ef4444':'#374151'};`">
                                    {{ cat }}
                                </div>
                            </div>

                            <p style="text-align:center;margin-top:.75rem;font-size:.58rem;color:#94a3b8;font-style:italic;">
                                Menampilkan hingga {{ form.max_display }} kategori dari database
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </form>
    </AppLayout>
</template>
