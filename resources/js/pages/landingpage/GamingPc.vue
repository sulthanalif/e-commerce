<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Plus, Trash, Save, BarChart3, Wallet, Monitor, Upload, Layout } from 'lucide-vue-next';
import { toast } from 'vue-sonner';

interface GamingPcData {
    id: string;
    hero_title: string;
    hero_description: string;
    stats: Array<{ label: string; value: string }>;
    configurator_title: string;
    budgets: Array<{ id: string; label: string }>;
    usages: Array<{ id: string; icon: string; label: string }>;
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
    stats: props.gamingPc?.stats ?? [{ label: '', value: '' }],
    budgets: props.gamingPc?.budgets ?? [{ id: '', label: '' }],
    usages: props.gamingPc?.usages ?? [{ id: '', icon: '', label: '' }],
    background_image: null as any,
    pc_image: null as any,
    bg_preview: props.gamingPc?.background_image ? `/storage/${props.gamingPc.background_image}` : null,
    pc_preview: props.gamingPc?.pc_image ? `/storage/${props.gamingPc.pc_image}` : null,
});

const addStat = () => form.stats.push({ label: '', value: '' });
const removeStat = (index: number) => form.stats.splice(index, 1);

const addBudget = () => form.budgets.push({ id: '', label: '' });
const removeBudget = (index: number) => form.budgets.splice(index, 1);

const addUsage = () => form.usages.push({ id: '', icon: '', label: '' });
const removeUsage = (index: number) => form.usages.splice(index, 1);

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
        onSuccess: () => toast.success('Pengaturan PC Configurator berhasil disimpan!'),
    });
};

const breadcrumbs = [{ title: 'Gaming PC Settings', href: '#' }];
</script>

<template>
    <Teleport to="head">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    </Teleport>
    <Head title="Gaming PC Configurator Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-8">

            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Pengaturan Tampilan Gaming PC</h2>
                    <p class="text-muted-foreground">Sesuaikan teks hero, statistik, dan logika budget configurator.</p>
                </div>
                <Button data-tour="lp-gaming-pc-save" type="submit" :disabled="form.processing" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">

                <div class="space-y-6">
                    <Card data-tour="lp-gaming-pc-form">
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

                    <Card data-tour="lp-gaming-pc-stats">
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

                    <div data-tour="lp-gaming-pc-items" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between border-b mb-4">
                                <div>
                                    <CardTitle class="flex items-center gap-2 text-lg"><Wallet class="w-4 h-4 text-primary" /> Pilihan Budget</CardTitle>
                                    <CardDescription class="text-[10px]">ID unik + Label tampil di tombol.</CardDescription>
                                </div>
                                <Button type="button" variant="outline" size="sm" @click="addBudget"><Plus class="w-4 h-4 mr-1" /> Tambah</Button>
                            </CardHeader>
                            <CardContent class="space-y-3">
                                <div v-for="(b, index) in form.budgets" :key="index" class="flex gap-2 items-center p-2 border rounded-md bg-muted/10">
                                    <Input v-model="b.id" placeholder="5-10jt" class="w-24 text-xs" title="ID (dipakai di URL)" />
                                    <Input v-model="b.label" placeholder="Rp 5–10 Juta" class="flex-1" />
                                    <Button type="button" variant="ghost" size="icon" @click="removeBudget(index)" class="text-red-500"><Trash class="w-4 h-4" /></Button>
                                </div>
                                <p class="text-[10px] text-muted-foreground">ID digunakan di URL query string (contoh: <code>?budget=5-10jt</code>)</p>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader class="flex flex-row items-center justify-between border-b mb-4">
                                <div>
                                    <CardTitle class="flex items-center gap-2 text-lg"><Monitor class="w-4 h-4 text-primary" /> Kebutuhan</CardTitle>
                                    <CardDescription class="text-[10px]">ID + ikon FA + label.</CardDescription>
                                </div>
                                <Button type="button" variant="outline" size="sm" @click="addUsage"><Plus class="w-4 h-4 mr-1" /> Tambah</Button>
                            </CardHeader>
                            <CardContent class="space-y-3">
                                <div v-for="(u, index) in form.usages" :key="index" class="flex gap-2 items-center p-2 border rounded-md bg-muted/10">
                                    <Input v-model="u.id" placeholder="gaming" class="w-20 text-xs" title="ID" />
                                    <Input v-model="u.icon" placeholder="fa-solid fa-gamepad" class="flex-1 text-xs" title="FA Class" />
                                    <Input v-model="u.label" placeholder="Gaming" class="w-24" />
                                    <Button type="button" variant="ghost" size="icon" @click="removeUsage(index)" class="text-red-500"><Trash class="w-4 h-4" /></Button>
                                </div>
                                <p class="text-[10px] text-muted-foreground">Contoh ikon: <code>fa-solid fa-gamepad</code>, <code>fa-solid fa-palette</code></p>
                            </CardContent>
                        </Card>
                    </div>

                    <Card data-tour="lp-gaming-pc-media">
                        <CardHeader class="border-b mb-4">
                            <CardTitle class="text-lg flex items-center gap-2"><Upload class="w-4 h-4 text-primary" /> Media Visual</CardTitle>
                            <CardDescription>Gambar latar dan gambar PC untuk halaman PC Builder.</CardDescription>
                        </CardHeader>
                        <CardContent class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
                            <div class="space-y-3">
                                <Label class="font-bold">Main Background Image</Label>
                                <div class="relative group aspect-video rounded-xl border-2 border-dashed flex items-center justify-center overflow-hidden bg-muted/5">
                                    <template v-if="form.bg_preview">
                                        <img :src="form.bg_preview" class="w-full h-full object-cover" />
                                        <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                            <Button type="button" variant="secondary" size="sm" @click="removePreview('background_image')">Ganti</Button>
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
                                            <Button type="button" variant="secondary" size="sm" @click="removePreview('pc_image')">Ganti</Button>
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

            <!-- ═══════════════════════════════════════════
                 PREVIEW PUBLIK — PC CONFIGURATOR WIDGET
            ════════════════════════════════════════════ -->
            <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-sm">
                <div class="bg-slate-100 px-4 py-2.5 flex items-center gap-2 border-b border-slate-200">
                    <div class="flex gap-1.5">
                        <span class="w-3 h-3 rounded-full bg-red-400"></span>
                        <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                        <span class="w-3 h-3 rounded-full bg-green-400"></span>
                    </div>
                    <span class="text-xs font-mono text-slate-400 mx-auto">preview — PC Configurator Widget di halaman publik</span>
                </div>

                <div class="pointer-events-none select-none" style="background:#f8fafc;">

                    <!-- Section header -->
                    <div style="text-align:center;padding:2rem 2rem 1rem;">
                        <div style="display:inline-flex;align-items:center;gap:.4rem;border:1px solid #dbeafe;background:#eff6ff;border-radius:999px;padding:.2rem .75rem;font-size:.6rem;font-weight:700;color:#1d4ed8;letter-spacing:.1em;text-transform:uppercase;margin-bottom:.6rem;">
                            PC Configurator
                        </div>
                        <h3 style="font-size:1.5rem;font-weight:900;color:#111827;margin-bottom:.4rem;">
                            Rakit PC <span style="color:#2563eb;">Impianmu</span>
                        </h3>
                        <p style="font-size:.72rem;color:#6b7280;max-width:380px;margin:0 auto;">Pilih budget dan kebutuhan, kami carikan rekomendasi komponen terbaik.</p>
                    </div>

                    <!-- Configurator Widget -->
                    <div style="max-width:420px;margin:0 auto 2rem;background:#fff;border-radius:1rem;border:1px solid #e2e8f0;padding:1.5rem;box-shadow:0 4px 24px rgba(0,0,0,.07);">

                        <!-- Budget -->
                        <div style="font-size:.72rem;font-weight:700;color:#374151;margin-bottom:.6rem;display:flex;align-items:center;gap:.4rem;">
                            <i class="fa-solid fa-wallet" style="color:#2563eb;"></i> 1. Pilih Budget
                        </div>
                        <div style="display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:1rem;">
                            <span v-for="(b, i) in form.budgets" :key="i"
                                  :style="`padding:.3rem .8rem;border-radius:.4rem;font-size:.65rem;font-weight:600;border:1.5px solid ${i===1?'#1d4ed8':'#e2e8f0'};background:${i===1?'#1d4ed8':'#f8fafc'};color:${i===1?'#fff':'#374151'};`">
                                {{ b.label || `Budget ${i+1}` }}
                            </span>
                        </div>

                        <!-- Kebutuhan -->
                        <div style="font-size:.72rem;font-weight:700;color:#374151;margin-bottom:.6rem;display:flex;align-items:center;gap:.4rem;">
                            <i class="fa-solid fa-sliders" style="color:#2563eb;"></i> 2. Pilih Kebutuhan
                        </div>
                        <div style="display:flex;flex-wrap:wrap;gap:.4rem;margin-bottom:1.25rem;">
                            <span v-for="(u, i) in form.usages" :key="i"
                                  :style="`padding:.3rem .8rem;border-radius:.4rem;font-size:.65rem;font-weight:600;border:1.5px solid ${i===0?'#1d4ed8':'#e2e8f0'};background:${i===0?'#1d4ed8':'#f8fafc'};color:${i===0?'#fff':'#374151'};display:inline-flex;align-items:center;gap:.35rem;`">
                                <i :class="u.icon || 'fa-solid fa-check'"></i>
                                {{ u.label || `Kebutuhan ${i+1}` }}
                            </span>
                        </div>

                        <!-- CTA -->
                        <div style="background:#1d4ed8;color:#fff;border-radius:.5rem;padding:.55rem;text-align:center;font-size:.7rem;font-weight:700;">
                            <i class="fa-solid fa-magnifying-glass" style="margin-right:.35rem;"></i> Lihat Rekomendasi PC
                        </div>
                        <div style="text-align:center;margin-top:.75rem;">
                            <span style="display:inline-flex;align-items:center;gap:.35rem;background:#25d366;color:#fff;border-radius:.4rem;padding:.3rem .8rem;font-size:.65rem;font-weight:700;">
                                <i class="fa-brands fa-whatsapp"></i> Tanya via WA
                            </span>
                        </div>
                    </div>

                    <!-- Stats bar -->
                    <div style="background:#fff;border-top:1px solid #e2e8f0;padding:.75rem 1.5rem;">
                        <div style="display:flex;gap:2rem;justify-content:center;flex-wrap:wrap;">
                            <div v-for="(s, i) in form.stats" :key="i" style="text-align:center;">
                                <div style="font-size:1.1rem;font-weight:900;color:#111827;">{{ s.value || '—' }}</div>
                                <div style="font-size:.6rem;color:#6b7280;font-weight:600;text-transform:uppercase;letter-spacing:.05em;">{{ s.label || 'Label' }}</div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </form>
    </AppLayout>
</template>
