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
import { Plus, Trash, Save, Phone, Mail, Clock, Megaphone, Globe, Layout, Info } from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface HeaderData {
    id?: number;
    number: string;
    email: string;
    day_open: string;
    hot_sale: string;
    navbar: Array<{ title: string; link: string; route: string }>;
    jumbotron: Array<{ title: string; sub_title: string; description: string; image: string }>;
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
    jumbotron: props.header?.jumbotron ?? [{ title: '', sub_title: '', description: '', image: '' }],
    footer: props.header?.footer ?? [{ icon: '', title: '', sub_title: '' }],
});

// --- LOGIKA REPEATER ---
const addNavbar = () => form.navbar.push({ title: '', link: '', route: '' });
const removeNavbar = (index: number) => form.navbar.splice(index, 1);

const addJumbotron = () => form.jumbotron.push({ title: '', sub_title: '', description: '', image: '' });
const removeJumbotron = (index: number) => form.jumbotron.splice(index, 1);

// const addFooter = () => form.footer.push({ icon: '', title: '', sub_title: '' });
// const removeFooter = (index: number) => form.footer.splice(index, 1);

const submit = () => {
    form.post(route('master.appearance.update', props.header.id), {
        preserveScroll: true,
        onSuccess: () => toast.success('Pengaturan tampilan berhasil diperbarui! 👑'),
    });
};

const breadcrumbs = [
    { title: 'Appearance', href: '#' },
    { title: 'Header & Footer Settings', href: '#' }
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
                            <div v-for="(jum, index) in form.jumbotron" :key="index" class="p-6 rounded-xl border-2 border-dashed space-y-4 relative bg-muted/10">
                                <Button type="button" variant="destructive" size="icon" class="absolute -top-3 -right-3 h-8 w-8 rounded-full" @click="removeJumbotron(index)">
                                    <Trash class="w-3 h-3" />
                                </Button>
                                <div class="grid grid-cols-2 gap-4">
                                    <div class="space-y-2">
                                        <Label>Judul Utama</Label>
                                        <Input v-model="jum.title" />
                                    </div>
                                    <div class="space-y-2">
                                        <Label>Sub Judul</Label>
                                        <Input v-model="jum.sub_title" />
                                    </div>
                                    <div class="col-span-2 space-y-2">
                                        <Label>Deskripsi Singkat</Label>
                                        <Input v-model="jum.description" />
                                    </div>
                                    <div class="col-span-2 space-y-2">
                                        <Label>Path Gambar (Asset)</Label>
                                        <Input v-model="jum.image" placeholder="images/hero.webp" />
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
                            <!-- <Button type="button" variant="outline" size="sm" @click="addFooter">
                                <Plus class="w-4 h-4 mr-1" /> Tambah Fitur
                            </Button> -->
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
                                <!-- <Button type="button" variant="ghost" size="icon" class="text-red-500" @click="removeFooter(index)">
                                    <Trash class="w-4 h-4" />
                                </Button> -->
                            </div>
                        </CardContent>
                    </Card>

                </div>
            </div>
        </form>
    </AppLayout>
</template>
