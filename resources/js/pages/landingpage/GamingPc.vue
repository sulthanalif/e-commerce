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
import { Plus, Trash, Save, BarChart3, Wallet, Monitor, Upload, X, Layout, ImageIcon } from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface GamingPcData {
    id: number;
    hero_title: string;
    hero_description: string;
    stats: Array<{ label: string; value: string }>;
    configurator_title: string;
    budgets: Array<{ label: string; min: number; max: number }>;
    usages: Array<{ name: string; icon: string }>;
    background_image: any;
    pc_image: any;
    bg_preview?: string | null;
    pc_preview?: string | null;
}

const props = defineProps<{
    gamingPc: GamingPcData;
}>();

const form = useForm({
    _method: 'PUT',
    hero_title: props.gamingPc?.hero_title ?? '',
    hero_description: props.gamingPc?.hero_description ?? '',
    configurator_title: props.gamingPc?.configurator_title ?? 'PC CONFIGURATOR',

    // Stats Repeater
    stats: props.gamingPc?.stats ?? [{ label: '', value: '' }],

    // Configurator Repeater
    budgets: props.gamingPc?.budgets ?? [{ label: '', min: 0, max: 0 }],
    usages: props.gamingPc?.usages ?? [{ name: '', icon: '' }],

    // Images & Previews
    background_image: null as any,
    pc_image: null as any,
    bg_preview: props.gamingPc?.background_image ? `/storage/${props.gamingPc.background_image}` : null,
    pc_preview: props.gamingPc?.pc_image ? `/storage/${props.gamingPc.pc_image}` : null,
});

// --- LOGIKA REPEATER ---
const addStat = () => form.stats.push({ label: '', value: '' });
const removeStat = (index: number) => form.stats.splice(index, 1);

const addBudget = () => form.budgets.push({ label: '', min: 0, max: 0 });
const removeBudget = (index: number) => form.budgets.splice(index, 1);

const addUsage = () => form.usages.push({ name: '', icon: '' });
const removeUsage = (index: number) => form.usages.splice(index, 1);

// --- LOGIKA UPLOAD GAMBAR ---
const handleImageUpload = (event: Event, key: 'background_image' | 'pc_image') => {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (file) {
        form[key] = file;
        form[key === 'background_image' ? 'bg_preview' : 'pc_preview'] = URL.createObjectURL(file);
    }
};

const removePreview = (key: 'background_image' | 'pc_image') => {
    form[key] = null;
    form[key === 'background_image' ? 'bg_preview' : 'pc_preview'] = null;
};

const submit = () => {
    form.post(route('landingpage.gaming-pc.update', props.gamingPc.id), {
        preserveScroll: true,
    });
};

const breadcrumbs = [
    { title: 'Gaming PC Settings', href: '#' }
];
</script>

<template>
    <Head title="Gaming PC Configurator Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-8">

            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Pengaturan Tampilan Gaming PC</h2>
                    <p class="text-muted-foreground">Sesuaikan teks hero, statistik, dan logika budget configurator.</p>
                </div>
                <Button type="submit" :disabled="form.processing" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

                <div class="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg"><Layout class="w-4 h-4 text-primary" /> Konten Hero</CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label>Judul Utama (Headline)</Label>
                                <Input v-model="form.hero_title" placeholder="BUILD YOUR PERFECT..." />
                            </div>
                            <div class="space-y-2">
                                <Label>Deskripsi Hero</Label>
                                <Textarea v-model="form.hero_description" rows="4" placeholder="Rakit PC impianmu..." />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="flex flex-row items-center justify-between">
                            <CardTitle class="flex items-center gap-2 text-lg"><BarChart3 class="w-4 h-4 text-primary" /> Statistik</CardTitle>
                            <Button type="button" variant="outline" size="sm" @click="addStat"><Plus class="w-4 h-4" /></Button>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div v-for="(stat, index) in form.stats" :key="index" class="flex items-end gap-2 p-3 rounded-lg border bg-muted/20 relative group">
                                <div class="grid grid-cols-2 gap-2 flex-1">
                                    <div class="space-y-1">
                                        <Label class="text-[10px] uppercase font-bold">Nilai</Label>
                                        <Input v-model="stat.value" placeholder="5K+" />
                                    </div>
                                    <div class="space-y-1">
                                        <Label class="text-[10px] uppercase font-bold">Label</Label>
                                        <Input v-model="stat.label" placeholder="Pelanggan" />
                                    </div>
                                </div>
                                <Button type="button" variant="ghost" size="icon" class="text-red-500 h-9 w-9" @click="removeStat(index)">
                                    <Trash class="w-4 h-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="xl:col-span-2 space-y-6">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between border-b mb-4">
                                <div>
                                    <CardTitle class="flex items-center gap-2 text-lg"><Wallet class="w-4 h-4 text-primary" /> Pilihan Budget</CardTitle>
                                </div>
                                <Button type="button" variant="outline" size="sm" @click="addBudget"><Plus class="w-4 h-4 mr-1" /> Tambah</Button>
                            </CardHeader>
                            <CardContent class="space-y-3">
                                <div v-for="(b, index) in form.budgets" :key="index" class="flex gap-2 items-center p-2 border rounded-md bg-muted/10">
                                    <Input v-model="b.label" placeholder="3-5 JT" class="flex-1" />
                                    <Button type="button" variant="ghost" size="icon" @click="removeBudget(index)" class="text-red-500"><Trash class="w-4 h-4" /></Button>
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between border-b mb-4">
                                <div>
                                    <CardTitle class="flex items-center gap-2 text-lg"><Monitor class="w-4 h-4 text-primary" /> Kebutuhan</CardTitle>
                                </div>
                                <Button type="button" variant="outline" size="sm" @click="addUsage"><Plus class="w-4 h-4 mr-1" /> Tambah</Button>
                            </CardHeader>
                            <CardContent class="space-y-3">
                                <div v-for="(u, index) in form.usages" :key="index" class="flex gap-2 items-center p-2 border rounded-md bg-muted/10">
                                    <Input v-model="u.name" placeholder="Gaming" class="flex-1" />
                                    <Input v-model="u.icon" placeholder="Gamepad2" class="w-24" title="Icon Lucide" />
                                    <Button type="button" variant="ghost" size="icon" @click="removeUsage(index)" class="text-red-500"><Trash class="w-4 h-4" /></Button>
                                </div>
                            </CardContent>
                        </Card>
                    </div>

                    <Card>
                        <CardHeader class="border-b mb-4">
                            <CardTitle class="text-lg flex items-center gap-2"><ImageIcon class="w-4 h-4 text-primary" /> Media Visual</CardTitle>
                            <CardDescription>Atur gambar latar belakang dan gambar internal PC configurator.</CardDescription>
                        </CardHeader>
                        <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                            <div class="space-y-3">
                                <Label class="font-bold">Main Background Image</Label>
                                <div class="relative group aspect-video rounded-xl border-2 border-dashed flex items-center justify-center overflow-hidden bg-muted/5">
                                    <template v-if="form.bg_preview">
                                        <img :src="form.bg_preview" class="w-full h-full object-cover" />
                                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                            <Button type="button" variant="secondary" size="sm" @click="removePreview('background_image')">Ganti Gambar</Button>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <label for="bg-upload" class="flex flex-col items-center cursor-pointer">
                                            <Upload class="w-8 h-8 text-muted-foreground mb-2" />
                                            <span class="text-xs font-medium uppercase tracking-tighter">Upload Background</span>
                                            <input id="bg-upload" type="file" class="hidden" @change="handleImageUpload($event, 'background_image')" accept="image/*" />
                                        </label>
                                    </template>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <Label class="font-bold">Configurator PC Image</Label>
                                <div class="relative group aspect-video rounded-xl border-2 border-dashed flex items-center justify-center overflow-hidden bg-muted/5">
                                    <template v-if="form.pc_preview">
                                        <img :src="form.pc_preview" class="w-full h-full object-cover" />
                                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                            <Button type="button" variant="secondary" size="sm" @click="removePreview('pc_image')">Ganti Gambar</Button>
                                        </div>
                                    </template>
                                    <template v-else>
                                        <label for="pc-upload" class="flex flex-col items-center cursor-pointer">
                                            <Upload class="w-8 h-8 text-muted-foreground mb-2" />
                                            <span class="text-xs font-medium uppercase tracking-tighter">Upload PC Image</span>
                                            <input id="pc-upload" type="file" class="hidden" @change="handleImageUpload($event, 'pc_image')" accept="image/*" />
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                </div>
            </div>
        </form>
    </AppLayout>
</template>
