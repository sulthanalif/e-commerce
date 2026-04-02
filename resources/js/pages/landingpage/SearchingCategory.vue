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

                    <div class="p-6 rounded-xl border-2 border-dashed bg-slate-50/50 space-y-4">
                        <div class="flex items-center gap-2 text-xs font-bold text-slate-400 uppercase tracking-widest">
                            <Eye class="w-3 h-3" /> Preview Struktur
                        </div>
                        <div class="flex justify-between items-end border-b pb-4">
                            <div>
                                <span class="text-[10px] font-bold text-blue-600 block mb-1">—— {{ form.subtitle }}</span>
                                <h3 class="text-2xl font-black">{{ form.title }}</h3>
                            </div>
                            <span class="text-xs font-bold flex items-center gap-1 text-slate-500">
                                {{ form.button_text }} <ChevronRight class="w-3 h-3" />
                            </span>
                        </div>
                        <p class="text-[10px] text-center text-slate-400 italic">Seksi ini akan menampilkan hingga {{ form.max_display }} kategori dari database.</p>
                    </div>
                </div>

            </div>
        </form>
    </AppLayout>
</template>
