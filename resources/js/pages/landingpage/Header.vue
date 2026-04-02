<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
// Tambahkan Icon Upload & X (Close)
import { Plus, Trash, Save, Phone, Mail, Clock, Megaphone, Globe, Layout, Info, Upload, X } from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface HeaderData {
    id?: number;
    number: string;
    email: string;
    day_open: string;
    hot_sale: string;
    navbar: Array<{ title: string; link: string; route: string }>;
    // Update interface untuk menampung File dan Preview
    jumbotron: Array<{ title: string; sub_title: string; description: string; image: any; preview_url?: string | null; button: { text: string; link: string } }>;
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
    hot_sale: props.header?.hot_sale ?? '',
    navbar: props.header?.navbar ?? [{ title: '', link: '', route: '' }],
    // Map data awal untuk menyertakan preview URL dari storage
    jumbotron: props.header?.jumbotron?.map(j => ({
        ...j,
        preview_url: j.image ? `/storage/${j.image}` : null
    })) ?? [{ title: '', sub_title: '', description: '', image: null, preview_url: null, button: { text: '', link: '' } }],
    footer: props.header?.footer ?? [{ icon: '', title: '', sub_title: '' }],
});

// --- LOGIKA REPEATER ---
const addNavbar = () => form.navbar.push({ title: '', link: '', route: '' });
const removeNavbar = (index: number) => form.navbar.splice(index, 1);

const addJumbotron = () => form.jumbotron.push({ title: '', sub_title: '', description: '', image: null, preview_url: null, button: { text: '', link: '' } });
const removeJumbotron = (index: number) => form.jumbotron.splice(index, 1);

// --- LOGIKA UPLOAD GAMBAR SLIDER ---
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
    // Pastikan ID dikirim agar route tidak error
    form.post(route('landingpage.header.update', props.header.id), {
        preserveScroll: true,
        onSuccess: () => toast.success('Berhasil memperbarui tampilan slider! 👑')
    });
};

const breadcrumbs = [
    { title: 'Header Settings', href: '#' }
];
</script>

<template>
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
                    <Card>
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

                    <Card>
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg"><Megaphone class="w-4 h-4 text-primary" /> Pengumuman (Hot Sale)</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="space-y-2">
                                <Label>Teks Promosi (Running Text)</Label>
                                <Textarea v-model="form.hot_sale" rows="3" placeholder="Tulis promo yang sedang berlangsung..." />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="xl:col-span-2 space-y-6">

                    <Card>
                        <CardHeader class="flex flex-row items-center justify-between border-b mb-4">
                            <div>
                                <CardTitle class="flex items-center gap-2 text-lg"><Globe class="w-4 h-4 text-primary" /> Menu Navigasi</CardTitle>
                                <CardDescription>Atur link yang muncul di bagian atas website.</CardDescription>
                            </div>
                            <Button type="button" variant="outline" size="sm" @click="addNavbar">
                                <Plus class="w-4 h-4 mr-1" /> Tambah Menu
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div v-for="(nav, index) in form.navbar" :key="index" class="flex items-end gap-4 p-4 rounded-lg border bg-muted/20 relative group">
                                <div class="grid grid-cols-3 gap-4 flex-1">
                                    <div class="space-y-2">
                                        <Label class="text-xs">Judul Menu</Label>
                                        <Input v-model="nav.title" placeholder="Contoh: Gaming PC" />
                                    </div>
                                    <div class="space-y-2">
                                        <Label class="text-xs">Link (URL)</Label>
                                        <Input v-model="nav.link" placeholder="gaming-pc" />
                                    </div>
                                    <div class="space-y-2">
                                        <Label class="text-xs">Route Name</Label>
                                        <Input v-model="nav.route" placeholder="optional" />
                                    </div>
                                </div>
                                <Button type="button" variant="ghost" size="icon" class="text-red-500 hover:bg-red-50" @click="removeNavbar(index)">
                                    <Trash class="w-4 h-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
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
                                                    <input :id="'slider-upload-' + index" type="file" class="hidden" @change="handleImageUpload($event, index)" accept="image/*" />
                                                </label>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="space-y-2">
                                            <Label>Judul Utama</Label>
                                            <Input v-model="jum.title" placeholder="Contoh: Rakit PC Impian" />
                                        </div>
                                        <div class="space-y-2">
                                            <Label>Sub Judul</Label>
                                            <Input v-model="jum.sub_title" placeholder="Contoh: Custom Build" />
                                        </div>
                                        <div class="md:col-span-2 space-y-2">
                                            <Label>Deskripsi Singkat</Label>
                                            <Input v-model="jum.description" placeholder="Masukkan penjelasan singkat promo..." />
                                        </div>
                                        <div class="space-y-2">
                                            <Label>Text Tombol</Label>
                                            <Input v-model="jum.button.text" placeholder="Contoh: Rakit Sekarang" />
                                        </div>
                                        <div class="space-y-2">
                                            <Label>Link Tombol</Label>
                                            <Input v-model="jum.button.link" placeholder="Contoh: /gaming-pc" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="flex flex-row items-center justify-between border-b mb-4">
                            <div>
                                <CardTitle class="flex items-center gap-2 text-lg"><Info class="w-4 h-4 text-primary" /> Fitur Footer (USP)</CardTitle>
                                <CardDescription>Unique Selling Points di bagian bawah jumbotron.</CardDescription>
                            </div>
                        </CardHeader>
                        <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div v-for="(foot, index) in form.footer" :key="index" class="p-4 rounded-lg border flex gap-4 items-start relative bg-white">
                                <div class="flex-1 space-y-3">
                                    <div class="grid grid-cols-2 gap-2">
                                        <div class="space-y-1">
                                            <Label class="text-[10px] uppercase font-bold">Icon (Lucide)</Label>
                                            <Input v-model="foot.icon" placeholder="Truck" />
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
        </form>
    </AppLayout>
</template>
