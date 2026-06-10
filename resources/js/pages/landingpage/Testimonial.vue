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
    Save, MessageSquare, Star, Plus, Trash2, Users,
    TrendingUp, Layout, Quote, Palette, BarChart3
} from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface TestimonialItem {
    stars: number;
    content: string;
    name: string;
    role: string;
    initials: string;
    color: string;
}

interface StatItem {
    label: string;
    value: string;
}

interface TestimonialData {
    id: string;
    subtitle: string;
    title: string;
    list: TestimonialItem[];
    rating_score: string;
    rating_count_text: string;
    stats: StatItem[];
}

const props = defineProps<{
    data: TestimonialData;
}>();

const form = useForm({
    _method: 'PUT',
    subtitle: props.data?.subtitle ?? 'DARI PELANGGAN KAMI',
    title: props.data?.title ?? 'APA KATA MEREKA',
    list: props.data?.list?.map(item => ({
        ...item,
        color: item.color || 'bg-blue-600'
    })) ?? [
        { stars: 5, content: '', name: '', role: '', initials: '', color: 'bg-blue-600' }
    ],
    rating_score: props.data?.rating_score ?? '4.9',
    rating_count_text: props.data?.rating_count_text ?? 'dari 500+ ulasan',
    stats: props.data?.stats ?? [
        { label: 'PC TERJUAL', value: '5K+' },
        { label: 'TAHUN', value: '10+' },
        { label: 'PRODUK', value: '500+' }
    ],
});

// Management: Testimonials
const addTestimonial = () => {
    form.list.push({ stars: 5, content: '', name: '', role: '', initials: '', color: 'bg-blue-600' });
};
const removeTestimonial = (index: number) => {
    form.list.splice(index, 1);
};

// Management: Stats
const addStat = () => {
    form.stats.push({ label: '', value: '' });
};
const removeStat = (index: number) => {
    form.stats.splice(index, 1);
};

const submit = () => {
    form.post(route('landingpage.testimonial.update', props.data.id), {
        preserveScroll: true,
    });
};

const breadcrumbs = [{ title: 'Testimonial Settings', href: '#' }];
</script>

<template>
    <Head title="Testimonial Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-8">

            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Pengaturan Testimoni</h2>
                    <p class="text-muted-foreground text-sm italic">Kelola ulasan pelanggan dan statistik kepercayaan Jaya PC.</p>
                </div>
                <Button type="submit" :disabled="form.processing" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

                <div class="space-y-6">
                    <Card data-tour="lp-testimonial-rating">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <TrendingUp class="w-4 h-4 text-blue-600" /> Ringkasan Rating
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>Skor Rating</Label>
                                    <Input v-model="form.rating_score" placeholder="4.9" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Total Ulasan</Label>
                                    <Input v-model="form.rating_count_text" placeholder="dari 500+ ulasan" />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-testimonial-stats">
                        <CardHeader class="flex flex-row items-center justify-between space-y-0">
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <BarChart3 class="w-4 h-4 text-blue-600" /> Statistik Kepercayaan
                            </CardTitle>
                            <Button type="button" variant="ghost" size="icon" @click="addStat">
                                <Plus class="w-4 h-4" />
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div v-for="(stat, index) in form.stats" :key="index" class="flex gap-2 items-end group">
                                <div class="flex-1 space-y-2">
                                    <Label v-if="index === 0" class="text-[10px]">Label</Label>
                                    <Input v-model="stat.label" placeholder="PC TERJUAL" />
                                </div>
                                <div class="w-24 space-y-2">
                                    <Label v-if="index === 0" class="text-[10px]">Value</Label>
                                    <Input v-model="stat.value" placeholder="5K+" />
                                </div>
                                <Button type="button" variant="destructive" size="icon" @click="removeStat(index)" v-if="form.stats.length > 1">
                                    <Trash2 class="w-4 h-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="xl:col-span-2 space-y-6">
                    <Card data-tour="lp-testimonial-list">
                        <CardHeader class="border-b">
                            <div class="flex justify-between items-center">
                                <CardTitle class="flex items-center gap-2 text-lg">
                                    <MessageSquare class="w-4 h-4 text-blue-600" /> Daftar Testimoni
                                </CardTitle>
                                <Button data-tour="lp-testimonial-add-btn" type="button" variant="outline" size="sm" @click="addTestimonial">
                                    <Plus class="w-3 h-3 mr-1" /> Tambah Testimoni
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent class="pt-6 space-y-6">
                            <div data-tour="lp-testimonial-header" class="grid grid-cols-2 gap-6 mb-4">
                                <div class="space-y-2">
                                    <Label>Subtitle Section</Label>
                                    <Input v-model="form.subtitle" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Title Section</Label>
                                    <Input v-model="form.title" />
                                </div>
                            </div>

                            <Separator />

                            <div class="grid grid-cols-1 gap-6">
                                <div v-for="(item, index) in form.list" :key="index" class="p-6 rounded-xl border bg-slate-50/50 space-y-4 relative group transition-all hover:border-blue-200">
                                    <button @click="removeTestimonial(index)" type="button" class="absolute top-4 right-4 text-destructive opacity-0 group-hover:opacity-100 transition-opacity">
                                        <Trash2 class="w-4 h-4" />
                                    </button>

                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6">
                                        <div class="md:col-span-4 space-y-4">
                                            <div class="flex gap-4 items-center">
                                                <div class="space-y-2 flex-1">
                                                    <Label class="text-[10px]">Inisial</Label>
                                                    <Input v-model="item.initials" placeholder="RH" maxlength="3" />
                                                </div>
                                                <div class="space-y-2 flex-1">
                                                    <Label class="text-[10px]">Warna Avatar</Label>
                                                    <select v-model="item.color" class="w-full h-10 px-3 rounded-md border text-sm">
                                                        <option value="bg-blue-600">Biru</option>
                                                        <option value="bg-orange-600">Oranye</option>
                                                        <option value="bg-green-600">Hijau</option>
                                                        <option value="bg-purple-600">Ungu</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="space-y-2">
                                                <Label>Nama Lengkap</Label>
                                                <Input v-model="item.name" placeholder="Rizky Hamdani" />
                                            </div>
                                            <div class="space-y-2">
                                                <Label>Peran / Lokasi</Label>
                                                <Input v-model="item.role" placeholder="Gamer — Jakarta" />
                                            </div>
                                        </div>

                                        <div class="md:col-span-8 space-y-4">
                                            <div class="flex justify-between items-center">
                                                <Label>Isi Kesaksian</Label>
                                                <div class="flex gap-1">
                                                    <Star v-for="i in 5" :key="i" @click="item.stars = i"
                                                        :class="['w-4 h-4 cursor-pointer transition-colors', i <= item.stars ? 'fill-orange-400 text-orange-400' : 'text-slate-300']" />
                                                </div>
                                            </div>
                                            <Textarea v-model="item.content" rows="4" placeholder="Ketik ulasan di sini..." class="italic" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Preview Publik -->
                    <div data-tour="lp-testimonial-preview" class="rounded-2xl overflow-hidden border border-slate-200 shadow-sm">
                        <div class="bg-slate-100 px-4 py-2.5 flex items-center gap-2 border-b border-slate-200">
                            <div class="flex gap-1.5">
                                <span class="w-3 h-3 rounded-full bg-red-400"></span>
                                <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                                <span class="w-3 h-3 rounded-full bg-green-400"></span>
                            </div>
                            <span class="text-xs font-mono text-slate-400 mx-auto">preview — Testimoni di halaman publik</span>
                        </div>
                        <div class="pointer-events-none select-none" style="background:#fff;padding:2rem 1.5rem;">

                            <!-- Section header -->
                            <div style="text-align:center;margin-bottom:1.5rem;">
                                <div style="display:inline-flex;align-items:center;border:1px solid #dbeafe;background:#eff6ff;border-radius:999px;padding:.15rem .65rem;font-size:.58rem;font-weight:700;color:#1d4ed8;letter-spacing:.1em;text-transform:uppercase;margin-bottom:.5rem;">
                                    {{ form.subtitle || 'Kata Pelanggan Kami' }}
                                </div>
                                <h3 style="font-size:1.35rem;font-weight:900;color:#111827;">
                                    {{ form.title || 'Review Nyata' }}
                                </h3>
                            </div>

                            <!-- Testimonial Cards Grid -->
                            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.65rem;margin-bottom:1.25rem;">
                                <div v-for="(testi, idx) in form.list.slice(0, 6)" :key="idx"
                                     style="background:#f8fafc;border-radius:.65rem;border:1px solid #e2e8f0;padding:.85rem .75rem;">
                                    <!-- Stars -->
                                    <div style="display:flex;gap:.2rem;margin-bottom:.5rem;">
                                        <span v-for="s in 5" :key="s"
                                              :style="`font-size:.6rem;color:${s <= testi.stars ? '#f59e0b' : '#e2e8f0'};`">★</span>
                                    </div>
                                    <!-- Quote -->
                                    <p style="font-size:.58rem;color:#374151;line-height:1.55;margin-bottom:.65rem;font-style:italic;">
                                        "{{ testi.content ? testi.content.slice(0, 90) + (testi.content.length > 90 ? '...' : '') : 'Isi ulasan pelanggan akan tampil di sini.' }}"
                                    </p>
                                    <!-- Author -->
                                    <div style="display:flex;align-items:center;gap:.5rem;">
                                        <div :class="[testi.color || 'bg-blue-600']" style="width:1.75rem;height:1.75rem;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:.55rem;font-weight:700;color:#fff;flex-shrink:0;">
                                            {{ testi.initials || '??' }}
                                        </div>
                                        <div>
                                            <div style="font-size:.62rem;font-weight:700;color:#111827;">{{ testi.name || 'Nama Pelanggan' }}</div>
                                            <div style="font-size:.55rem;color:#6b7280;">{{ testi.role || 'Lokasi' }}</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Stats Bar -->
                            <div style="background:#f4f6fa;border-radius:.65rem;padding:.85rem 1rem;display:flex;flex-wrap:wrap;gap:1.5rem;justify-content:center;align-items:center;">
                                <div style="text-align:center;">
                                    <div style="font-size:1.1rem;font-weight:900;color:#111827;">{{ form.rating_score }}</div>
                                    <div style="display:flex;gap:.1rem;justify-content:center;margin:.1rem 0;">
                                        <span v-for="s in 5" :key="s" style="font-size:.65rem;color:#f59e0b;">★</span>
                                    </div>
                                    <div style="font-size:.55rem;color:#6b7280;text-transform:uppercase;letter-spacing:.05em;">{{ form.rating_count_text }}</div>
                                </div>
                                <div v-for="(s, i) in form.stats" :key="i" style="text-align:center;">
                                    <div style="font-size:1.1rem;font-weight:900;color:#111827;">{{ s.value }}</div>
                                    <div style="font-size:.55rem;color:#6b7280;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">{{ s.label }}</div>
                                </div>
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
