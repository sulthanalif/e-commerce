<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Separator } from '@/components/ui/separator';
import {
    Save, ShieldCheck, MonitorSmartphone, Store, Trash2,
    Plus, Image as ImageIcon, MessageSquare, Layout,
    ChevronRight, Info
} from 'lucide-vue-next';
import { ref } from 'vue';
import { toast } from 'vue-sonner';

interface Feature {
    icon: string;
    title: string;
    description: string;
}

interface WhyChooseUsData {
    id: number;
    subtitle: string;
    title: string;
    description: string;
    image: string;
    features: Feature[];
    consultation_title: string;
    consultation_description: string;
    consultation_button_text: string;
    consultation_button_link: string;
}

const props = defineProps<{
    data: WhyChooseUsData;
}>();

const form = useForm({
    _method: 'PUT',
    subtitle: props.data?.subtitle ?? 'KEUNGGULAN KAMI',
    title: props.data?.title ?? 'KENAPA PILIH JAYA PC?',
    description: props.data?.description ?? '',
    features: props.data?.features ?? [
        { icon: 'ShieldCheck', title: '', description: '' }
    ],
    image: null as File | null,
    consultation_title: props.data?.consultation_title ?? 'KONSULTASI GRATIS VIA WHATSAPP',
    consultation_description: props.data?.consultation_description ?? '',
    consultation_button_text: props.data?.consultation_button_text ?? 'CHAT',
    consultation_button_link: props.data?.consultation_button_link ?? '',
});

// Image Preview Logic
const imagePreview = ref(props.data?.image ? `/storage/${props.data.image}` : null);
const handleImageChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.image = file;
        imagePreview.value = URL.createObjectURL(file);
    }
};

// Features Management
const addFeature = () => {
    if (form.features.length < 5) {
        form.features.push({ icon: 'ShieldCheck', title: '', description: '' });
    } else {
        toast.error('Maksimal 5 poin keunggulan demi keindahan layout, Yang Mulia 👑');
    }
};

const removeFeature = (index: number) => {
    form.features.splice(index, 1);
};

const submit = () => {
    form.post(route('landingpage.why-choose-us.update', props.data.id), {
        preserveScroll: true,
    });
};

const breadcrumbs = [{ title: 'Why Choose Us Settings', href: '#' }];

const iconMap = {
    ShieldCheck: ShieldCheck,
    MonitorSmartphone: MonitorSmartphone,
    Store: Store,
};
</script>

<template>
    <Head title="Why Choose Us Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-8">

            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Pengaturan Keunggulan Kami</h2>
                    <p class="text-muted-foreground text-sm italic">Kelola poin keunggulan dan pilar kepercayaan brand Anda.</p>
                </div>
                <Button type="submit" :disabled="form.processing" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

                <div class="space-y-6">
                    <Card>
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <ImageIcon class="w-4 h-4 text-blue-600" /> Media & Gambar
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="relative aspect-video rounded-xl overflow-hidden border-2 border-dashed border-slate-200 bg-slate-50 flex items-center justify-center group">
                                <img v-if="imagePreview" :src="imagePreview" class="w-full h-full object-cover" />
                                <div v-else class="text-slate-400 text-center p-4">
                                    <ImageIcon class="w-8 h-8 mx-auto mb-2 opacity-20" />
                                    <p class="text-xs">Belum ada gambar terpilih</p>
                                </div>
                                <label class="absolute inset-0 cursor-pointer bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold uppercase tracking-widest">
                                    Ganti Gambar
                                    <input type="file" class="hidden" @change="handleImageChange" accept="image/*" />
                                </label>
                            </div>
                            <p class="text-[10px] text-muted-foreground italic text-center">* Disarankan rasio 16:9 dengan kualitas tinggi.</p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <MessageSquare class="w-4 h-4 text-blue-600" /> Bilah Konsultasi
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="space-y-2">
                                <Label>Judul Chat</Label>
                                <Input v-model="form.consultation_title" placeholder="KONSULTASI GRATIS..." />
                            </div>
                            <div class="space-y-2">
                                <Label>Deskripsi Singkat</Label>
                                <Input v-model="form.consultation_description" placeholder="Tim expert siap bantu..." />
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>Teks Tombol</Label>
                                    <Input v-model="form.consultation_button_text" placeholder="CHAT" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Link (WhatsApp)</Label>
                                    <Input v-model="form.consultation_button_link" placeholder="https://wa.me/..." />
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="xl:col-span-2 space-y-6">
                    <Card>
                        <CardHeader class="border-b">
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <Layout class="w-4 h-4 text-blue-600" /> Konten Utama
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="pt-6 space-y-6">
                            <div class="grid grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <Label>Subtitle (Atas)</Label>
                                    <Input v-model="form.subtitle" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Title (Judul Besar)</Label>
                                    <Input v-model="form.title" />
                                </div>
                            </div>
                            <div class="space-y-2">
                                <Label>Deskripsi Paragraf</Label>
                                <Textarea v-model="form.description" rows="3" placeholder="Partner teknologi terpercaya..." />
                            </div>

                            <Separator />

                            <div class="space-y-4">
                                <div class="flex justify-between items-center">
                                    <Label class="text-sm font-bold flex items-center gap-2">
                                        <Info class="w-4 h-4 text-blue-600" /> Poin Keunggulan (Max 5)
                                    </Label>
                                    <Button type="button" variant="outline" size="sm" @click="addFeature">
                                        <Plus class="w-3 h-3 mr-1" /> Tambah Poin
                                    </Button>
                                </div>

                                <div v-for="(feature, index) in form.features" :key="index" class="p-4 rounded-xl border bg-slate-50/50 space-y-4 relative group">
                                    <button @click="removeFeature(index)" type="button" class="absolute top-2 right-2 text-destructive opacity-0 group-hover:opacity-100 transition-opacity">
                                        <Trash2 class="w-4 h-4" />
                                    </button>

                                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                        <div class="space-y-2">
                                            <Label>Ikon</Label>
                                            <select v-model="feature.icon" class="w-full h-10 px-3 rounded-md border border-input bg-background text-sm">
                                                <option value="ShieldCheck">Perisai (Garansi)</option>
                                                <option value="MonitorSmartphone">Layar (Perakitan)</option>
                                                <option value="Store">Toko (Lengkap)</option>
                                            </select>
                                        </div>
                                        <div class="md:col-span-3 space-y-2">
                                            <Label>Judul Keunggulan</Label>
                                            <Input v-model="feature.title" placeholder="100% ORIGINAL..." />
                                        </div>
                                    </div>
                                    <div class="space-y-2">
                                        <Label>Deskripsi Singkat</Label>
                                        <Input v-model="feature.description" placeholder="Garansi resmi distributor..." />
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <div class="p-10 rounded-3xl bg-[#0b0c10] text-white space-y-10 relative overflow-hidden border border-slate-800 shadow-2xl">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center opacity-80 pointer-events-none select-none">
                            <div class="space-y-8">
                                <div class="space-y-4">
                                    <span class="text-[10px] font-bold text-blue-400 tracking-[0.2em] uppercase">—— {{ form.subtitle }}</span>
                                    <h3 class="text-3xl font-black tracking-tighter leading-none">{{ form.title }}</h3>
                                    <p class="text-slate-500 text-xs line-clamp-2">{{ form.description }}</p>
                                </div>
                                <div class="space-y-6">
                                    <div v-for="(feat, i) in form.features" :key="i" class="flex gap-4 items-start">
                                        <div class="p-2 bg-blue-600/20 rounded-lg text-blue-500">
                                            <component :is="iconMap[feat.icon as keyof typeof iconMap] || ShieldCheck" class="w-5 h-5" />
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-bold tracking-tight">{{ feat.title || 'Judul Keunggulan' }}</h4>
                                            <p class="text-[10px] text-slate-500">{{ feat.description || 'Deskripsi singkat...' }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="relative rounded-2xl overflow-hidden aspect-video border border-slate-700 bg-slate-800">
                                <img v-if="imagePreview" :src="imagePreview" class="w-full h-full object-cover opacity-50" />
                                <div class="absolute bottom-2 left-2 right-2 p-3 rounded-xl bg-slate-900/90 border border-slate-700 flex justify-between items-center">
                                    <div class="flex items-center gap-2">
                                        <div class="w-6 h-6 bg-blue-600 rounded flex items-center justify-center"><MessageSquare class="w-3 h-3" /></div>
                                        <span class="text-[8px] font-bold uppercase tracking-tighter">Konsultasi</span>
                                    </div>
                                    <div class="px-3 py-1 bg-blue-600 rounded text-[8px] font-bold">{{ form.consultation_button_text }} ⟶</div>
                                </div>
                            </div>
                        </div>
                        <div class="absolute inset-0 flex items-center justify-center">
                             <span class="px-4 py-1 rounded-full border border-white/20 bg-white/5 text-[10px] font-bold uppercase tracking-[0.3em] backdrop-blur-sm">Live Preview</span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </AppLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar { width: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
</style>
