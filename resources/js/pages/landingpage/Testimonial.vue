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
    id: number;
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
    list: props.data?.list ?? [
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
                    <Card>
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

                    <Card>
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
                    <Card>
                        <CardHeader class="border-b">
                            <div class="flex justify-between items-center">
                                <CardTitle class="flex items-center gap-2 text-lg">
                                    <MessageSquare class="w-4 h-4 text-blue-600" /> Daftar Testimoni
                                </CardTitle>
                                <Button type="button" variant="outline" size="sm" @click="addTestimonial">
                                    <Plus class="w-3 h-3 mr-1" /> Tambah Testimoni
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent class="pt-6 space-y-6">
                            <div class="grid grid-cols-2 gap-6 mb-4">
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

                    <div class="p-10 rounded-3xl bg-[#0b0c10] text-white space-y-12 relative overflow-hidden border border-slate-800 shadow-2xl">
                        <div class="text-center space-y-2">
                            <span class="text-[10px] font-bold text-blue-400 tracking-[0.2em] uppercase">—— {{ form.subtitle }}</span>
                            <h3 class="text-4xl font-black tracking-tighter">{{ form.title }}</h3>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 opacity-70 pointer-events-none select-none">
                            <div v-for="(testi, idx) in form.list.slice(0, 4)" :key="idx" class="p-6 rounded-2xl bg-slate-900/50 border border-slate-800 space-y-4">
                                <div class="flex gap-1">
                                    <Star v-for="s in 5" :key="s" :class="['w-3 h-3', s <= testi.stars ? 'fill-orange-400 text-orange-400' : 'text-slate-700']" />
                                </div>
                                <p class="text-[11px] italic text-slate-400 leading-relaxed">"{{ testi.content || 'Isi testimoni...' }}"</p>
                                <div class="flex items-center gap-3 pt-2">
                                    <div :class="['w-8 h-8 rounded-full flex items-center justify-center text-[10px] font-bold', testi.color || 'bg-blue-600']">
                                        {{ testi.initials || '??' }}
                                    </div>
                                    <div class="space-y-0.5">
                                        <h5 class="text-[10px] font-bold uppercase tracking-tight">{{ testi.name || 'Nama Pelanggan' }}</h5>
                                        <p class="text-[9px] text-slate-500">{{ testi.role || 'Role — Lokasi' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-center gap-12 pt-8 border-t border-slate-800/50">
                            <div class="text-center">
                                <div class="text-4xl font-black tracking-tighter">{{ form.rating_score }}</div>
                                <div class="flex gap-0.5 justify-center my-1">
                                    <Star v-for="s in 5" :key="s" class="w-3 h-3 fill-orange-400 text-orange-400" />
                                </div>
                                <div class="text-[10px] text-slate-500 uppercase">{{ form.rating_count_text }}</div>
                            </div>
                            <div v-for="(s, i) in form.stats" :key="i" class="text-center space-y-1">
                                <div class="text-3xl font-black tracking-tighter">{{ s.value }}</div>
                                <div class="text-[10px] text-slate-500 font-bold uppercase tracking-widest">{{ s.label }}</div>
                            </div>
                        </div>

                        <div class="absolute top-4 right-4 rotate-12 opacity-5">
                            <Quote class="w-32 h-32" />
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
