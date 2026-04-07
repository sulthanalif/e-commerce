<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Save, Layout, Settings, Eye, EyeOff, ShoppingBag,
    ListFilter, MousePointer2, ChevronRight
} from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface Category {
    id: number;
    name: string;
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
    form.post(route('admin.landingpage.featured-section.update'), {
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
                                    <Checkbox
                                         :checked="form.category_ids.map(Number).includes(Number(cat.id))"
                                        @update:checked="() => toggleCategory(cat.id)"
                                        @click.stop
                                        class="mt-0.5 data-[state=checked]:border-blue-600 data-[state=checked]:bg-blue-600 data-[state=checked]:text-white"
                                    />

                                    <div class="grid gap-1.5 font-normal">
                                        <p class="text-sm leading-none font-bold uppercase tracking-tighter">
                                            {{ cat.name }}
                                        </p>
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

                    <div class="p-8 rounded-2xl bg-slate-900 text-white space-y-6 relative overflow-hidden">
                        <div class="absolute top-0 right-0 p-4 opacity-10">
                            <ShoppingBag class="w-24 h-24" />
                        </div>

                        <div class="space-y-1">
                            <span class="text-[10px] font-bold text-blue-400 tracking-[0.2em] uppercase">—— {{ form.subtitle }}</span>
                            <h3 class="text-3xl font-black tracking-tighter">{{ form.title }}</h3>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <div class="px-4 py-1.5 rounded-md bg-blue-600 text-[10px] font-bold uppercase">SEMUA</div>

                            <div v-for="id in form.category_ids" :key="id"
                                class="px-4 py-1.5 rounded-md bg-white/10 text-[10px] font-bold uppercase border border-white/5">
                                {{ categories.find(c => Number(c.id) === Number(id))?.name }}
                            </div>
                        </div>

                        <div class="pt-8 flex justify-center">
                            <div class="px-6 py-2 border border-white/20 rounded-md text-[10px] font-bold uppercase tracking-widest flex items-center gap-2 hover:bg-white/5 cursor-default transition-colors">
                                {{ form.button_text }} <ChevronRight class="w-3 h-3" />
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </form>
    </AppLayout>
</template>
