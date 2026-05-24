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
    Save, Trash2,
    Plus, Image as ImageIcon, MessageSquare, Layout,
    Info
} from 'lucide-vue-next';
import { ref } from 'vue';
import { toast } from 'vue-sonner';

interface Feature {
    icon: string;
    title: string;
    description: string;
}

interface WhyChooseUsData {
    id: string;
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
        { icon: 'fa-solid fa-shield-halved', title: '', description: '' }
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
    if (form.features.length < 8) {
        form.features.push({ icon: 'fa-solid fa-check', title: '', description: '' });
    } else {
        toast.error('Maksimal 8 poin keunggulan.');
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
</script>

<template>
    <Teleport to="head">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    </Teleport>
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
                                        <Info class="w-4 h-4 text-blue-600" /> Poin Keunggulan (Max 8)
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
                                            <Label>Ikon (FA Class)</Label>
                                            <Input v-model="feature.icon" placeholder="fa-solid fa-shield-halved" />
                                            <p class="text-[10px] text-muted-foreground">Contoh: <code>fa-solid fa-truck-fast</code></p>
                                        </div>
                                        <div class="md:col-span-3 space-y-2">
                                            <Label>Judul Keunggulan</Label>
                                            <Input v-model="feature.title" placeholder="Garansi Resmi Distributor" />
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

                    <!-- Preview Publik -->
                    <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-sm">
                        <div class="bg-slate-100 px-4 py-2.5 flex items-center gap-2 border-b border-slate-200">
                            <div class="flex gap-1.5">
                                <span class="w-3 h-3 rounded-full bg-red-400"></span>
                                <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                                <span class="w-3 h-3 rounded-full bg-green-400"></span>
                            </div>
                            <span class="text-xs font-mono text-slate-400 mx-auto">preview — Mengapa Jaya PC di halaman publik</span>
                        </div>
                        <div class="pointer-events-none select-none" style="background:#f4f6fa;padding:2rem 1.5rem;">

                            <!-- Section header -->
                            <div style="text-align:center;margin-bottom:1.5rem;">
                                <div style="display:inline-flex;align-items:center;border:1px solid #dbeafe;background:#eff6ff;border-radius:999px;padding:.15rem .65rem;font-size:.58rem;font-weight:700;color:#1d4ed8;letter-spacing:.1em;text-transform:uppercase;margin-bottom:.5rem;">
                                    {{ form.subtitle || 'Keunggulan Kami' }}
                                </div>
                                <h3 style="font-size:1.35rem;font-weight:900;color:#111827;margin-bottom:.35rem;">
                                    {{ form.title || 'Mengapa Jaya PC?' }}
                                </h3>
                                <p style="font-size:.68rem;color:#6b7280;max-width:380px;margin:0 auto;line-height:1.5;">
                                    {{ form.description || 'Lebih dari 5 tahun melayani pelanggan gaming dan profesional.' }}
                                </p>
                            </div>

                            <!-- Feature Grid -->
                            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.65rem;margin-bottom:1.25rem;">
                                <div v-for="(feat, i) in form.features.slice(0, 8)" :key="i"
                                     style="background:#fff;border-radius:.65rem;border:1px solid #e2e8f0;padding:.85rem .7rem;text-align:center;">
                                    <div style="width:2.25rem;height:2.25rem;background:#eff6ff;border-radius:.5rem;display:flex;align-items:center;justify-content:center;margin:0 auto .5rem;color:#2563eb;font-size:.85rem;">
                                        <i :class="feat.icon || 'fa-solid fa-check'"></i>
                                    </div>
                                    <div style="font-size:.6rem;font-weight:700;color:#111827;line-height:1.3;margin-bottom:.2rem;">{{ feat.title || 'Judul Keunggulan' }}</div>
                                    <p style="font-size:.55rem;color:#6b7280;line-height:1.4;">{{ feat.description || 'Deskripsi singkat...' }}</p>
                                </div>
                            </div>

                            <!-- Konsultasi CTA Bar -->
                            <div style="background:linear-gradient(135deg,#1d4ed8,#1e40af);border-radius:.75rem;padding:.85rem 1.25rem;display:flex;justify-content:space-between;align-items:center;">
                                <div>
                                    <div style="font-size:.7rem;font-weight:700;color:#fff;">{{ form.consultation_title || 'Konsultasi Gratis via WhatsApp' }}</div>
                                    <div style="font-size:.6rem;color:#93c5fd;">{{ form.consultation_description || 'Tim expert siap bantu — respon cepat' }}</div>
                                </div>
                                <span style="background:#25d366;color:#fff;border-radius:.4rem;padding:.3rem .8rem;font-size:.65rem;font-weight:700;white-space:nowrap;flex-shrink:0;">
                                    <i class="fa-brands fa-whatsapp" style="margin-right:.3rem;"></i>
                                    {{ form.consultation_button_text || 'Chat Sekarang' }}
                                </span>
                            </div>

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
