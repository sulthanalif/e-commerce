<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import { Separator } from '@/components/ui/separator';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Save, Globe, Phone, Mail, Clock, MapPin,
    Plus, Trash2, Facebook, Instagram, Twitter,
    Youtube, Link as LinkIcon, Image as ImageIcon,
    LayoutDashboard, Briefcase, Info, Flame
} from 'lucide-vue-next';
import { ref } from 'vue';
import { toast } from 'vue-sonner';

interface Brand {
    id: number;
    name: string;
}

interface FooterData {
    id: number;
    logo: string;
    description: string;
    social_links: { icon: string; link: string }[];
    phone: string;
    email: string;
    opening_hours: string;
    address: string;
    menu_columns: {
        title: string;
        links: { label: string; url: string; is_highlighted: boolean }[]
    }[];
    brand_ids: number[];
    copyright: string;
    policy_links: { label: string; url: string }[];
}

const props = defineProps<{
    footer: FooterData;
    brands: Brand[];
}>();

const form = useForm({
    _method: 'PUT',
    logo: null as File | null,
    description: props.footer?.description ?? '',
    social_links: props.footer?.social_links ?? [{ icon: 'instagram', link: '' }],
    phone: props.footer?.phone ?? '',
    email: props.footer?.email ?? '',
    opening_hours: props.footer?.opening_hours ?? '',
    address: props.footer?.address ?? '',
    menu_columns: props.footer?.menu_columns ?? [
        { title: 'MENU', links: [{ label: '', url: '', is_highlighted: false }] }
    ],
    brand_ids: props.footer?.brand_ids ? props.footer.brand_ids.map(Number) : [],
    copyright: props.footer?.copyright ?? '© 2025 Jaya PC. All rights reserved.',
    policy_links: props.footer?.policy_links ?? [{ label: 'Kebijakan Privasi', url: '' }],
});

// --- LOGIC: LOGO PREVIEW ---
const logoPreview = ref(props.footer?.logo ? `/storage/${props.footer.logo}` : null);
const handleLogoChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (file) {
        form.logo = file;
        logoPreview.value = URL.createObjectURL(file);
    }
};

// --- LOGIC: DYNAMIC MENU ---
const addColumn = () => {
    if (form.menu_columns.length < 4) {
        form.menu_columns.push({ title: 'KOLOM BARU', links: [{ label: '', url: '', is_highlighted: false }] });
    }
};
const removeColumn = (index: number) => form.menu_columns.splice(index, 1);
const addLink = (colIndex: number) => {
    form.menu_columns[colIndex].links.push({ label: '', url: '', is_highlighted: false });
};
const removeLink = (colIndex: number, linkIndex: number) => {
    form.menu_columns[colIndex].links.splice(linkIndex, 1);
};

// --- LOGIC: BRAND TOGGLE (MEKANISME SULTHAN) ---
const toggleBrand = (id: number) => {
    const targetId = Number(id);
    const currentIds = [...form.brand_ids].map(Number);
    const index = currentIds.indexOf(targetId);
    index === -1 ? currentIds.push(targetId) : currentIds.splice(index, 1);
    form.brand_ids = currentIds;
};

const submit = () => {
    form.post(route('landingpage.footer.update', props.footer.id), {
        preserveScroll: true,
    });
};

const breadcrumbs = [{ title: 'Footer Settings', href: '#' }];
</script>

<template>
    <Head title="Footer Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 space-y-8">

            <div class="flex justify-between items-center">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">Pengaturan Footer</h2>
                    <p class="text-muted-foreground text-sm italic">Kelola informasi kontak, navigasi, dan partner resmi Jaya PC.</p>
                </div>
                <Button type="submit" :disabled="form.processing" class="px-8 shadow-lg shadow-primary/20">
                    <Save class="w-4 h-4 mr-2" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-4 gap-8">

                <div class="space-y-6 xl:col-span-1">
                    <Card>
                        <CardHeader><CardTitle class="text-sm flex items-center gap-2"><ImageIcon class="w-4 h-4" /> Logo & Deskripsi</CardTitle></CardHeader>
                        <CardContent class="space-y-4">
                            <div class="relative h-24 w-full rounded-lg border-2 border-dashed flex items-center justify-center bg-slate-50 group">
                                <img v-if="logoPreview" :src="logoPreview" class="max-h-20 object-contain" />
                                <Label class="absolute inset-0 cursor-pointer flex items-center justify-center opacity-0 group-hover:opacity-100 bg-black/20 transition-all text-[10px] font-bold text-white uppercase">
                                    Ganti Logo <input type="file" class="hidden" @change="handleLogoChange" />
                                </Label>
                            </div>
                            <Textarea v-model="form.description" placeholder="Partner teknologi terpercaya..." rows="4" />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader><CardTitle class="text-sm flex items-center gap-2"><Phone class="w-4 h-4" /> Informasi Kontak</CardTitle></CardHeader>
                        <CardContent class="space-y-3">
                            <div class="space-y-1"><Label class="text-[10px]">WhatsApp/Telp</Label><Input v-model="form.phone" /></div>
                            <div class="space-y-1"><Label class="text-[10px]">Email Support</Label><Input v-model="form.email" /></div>
                            <div class="space-y-1"><Label class="text-[10px]">Jam Operasional</Label><Input v-model="form.opening_hours" /></div>
                            <div class="space-y-1"><Label class="text-[10px]">Alamat Fisik</Label><Textarea v-model="form.address" rows="2" /></div>
                        </CardContent>
                    </Card>
                </div>

                <div class="xl:col-span-3 space-y-6">
                    <Card>
                        <CardHeader class="flex flex-row items-center justify-between">
                            <CardTitle class="text-lg flex items-center gap-2"><Briefcase class="w-4 h-4 text-blue-600" /> Tampilkan Brand Partner</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="flex flex-wrap gap-3">
                                <div v-for="brand in brands" :key="brand.id"
                                    @click="toggleBrand(brand.id)"
                                    class="flex items-center gap-2 px-3 py-2 rounded-md border cursor-pointer transition-all hover:bg-slate-50"
                                    :class="form.brand_ids.includes(brand.id) ? 'border-blue-600 bg-blue-50/50' : 'border-slate-200'"
                                >
                                    <Checkbox :checked="form.brand_ids.includes(brand.id)" class="pointer-events-none" />
                                    <span class="text-xs font-bold uppercase">{{ brand.name }}</span>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader class="flex flex-row items-center justify-between border-b">
                            <CardTitle class="text-lg flex items-center gap-2"><LayoutDashboard class="w-4 h-4 text-blue-600" /> Kolom Navigasi Footer</CardTitle>
                            <Button type="button" variant="outline" size="sm" @click="addColumn"><Plus class="w-4 h-4 mr-1" /> Tambah Kolom</Button>
                        </CardHeader>
                        <CardContent class="pt-6">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div v-for="(col, colIdx) in form.menu_columns" :key="colIdx" class="p-4 rounded-xl border bg-slate-50/30 relative group">
                                    <button @click="removeColumn(colIdx)" type="button" class="absolute -top-2 -right-2 bg-destructive text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity"><Trash2 class="w-3 h-3" /></button>

                                    <Input v-model="col.title" class="font-black uppercase mb-4 bg-white" placeholder="JUDUL KOLOM" />

                                    <div class="space-y-3">
                                        <div v-for="(link, linkIdx) in col.links" :key="linkIdx" class="flex flex-col gap-2 p-2 rounded-md border bg-white shadow-sm relative">
                                            <div class="flex gap-2">
                                                <Input v-model="link.label" placeholder="Label (Blog)" class="h-8 text-xs" />
                                                <Button type="button" variant="ghost" size="icon" @click="removeLink(colIdx, linkIdx)" v-if="col.links.length > 1"><Trash2 class="w-3 h-3 text-destructive" /></Button>
                                            </div>
                                            <Input v-model="link.url" placeholder="URL (/blog)" class="h-8 text-xs" />
                                            <div class="flex items-center gap-2 mt-1">
                                                <Checkbox :id="'high-'+colIdx+'-'+linkIdx" :checked="link.is_highlighted" @update:checked="(val : boolean) => link.is_highlighted = val" />
                                                <Label :for="'high-'+colIdx+'-'+linkIdx" class="text-[10px] flex items-center gap-1 cursor-pointer">Highlight <Flame class="w-3 h-3 text-orange-500" /></Label>
                                            </div>
                                        </div>
                                        <Button type="button" variant="ghost" class="w-full h-8 text-[10px] border-dashed border-2" @click="addLink(colIdx)"><Plus class="w-3 h-3 mr-1" /> Tambah Link</Button>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <div class="p-10 rounded-3xl bg-[#0b0c10] text-white space-y-12 border border-slate-800 shadow-2xl opacity-90 select-none pointer-events-none">
                        <div class="flex flex-wrap justify-center gap-8 border-b border-slate-800 pb-8">
                            <span v-for="id in form.brand_ids" :key="id" class="text-[10px] font-black text-slate-500 uppercase tracking-widest italic">
                                {{ brands.find(b => b.id === id)?.name }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-4 gap-12">
                            <div class="space-y-6">
                                <div class="h-8 w-24 bg-slate-800 rounded animate-pulse" v-if="!logoPreview"></div>
                                <img v-else :src="logoPreview" class="h-8 object-contain opacity-80" />
                                <p class="text-[10px] text-slate-400 leading-relaxed">{{ form.description || 'Deskripsi toko...' }}</p>
                                <div class="flex gap-3">
                                    <div v-for="i in 3" :key="i" class="w-7 h-7 rounded-md border border-slate-700 flex items-center justify-center text-slate-400"><Globe class="w-3 h-3" /></div>
                                </div>
                                <div class="space-y-2 text-[10px] text-slate-400">
                                    <div class="flex items-center gap-2"><Phone class="w-3 h-3 text-blue-500" /> {{ form.phone }}</div>
                                    <div class="flex items-center gap-2"><Clock class="w-3 h-3 text-blue-500" /> {{ form.opening_hours }}</div>
                                </div>
                            </div>
                            <div v-for="(col, i) in form.menu_columns" :key="i" class="space-y-6">
                                <h4 class="text-xs font-black tracking-widest uppercase border-l-2 border-blue-600 pl-3">{{ col.title }}</h4>
                                <ul class="space-y-3">
                                    <li v-for="(l, j) in col.links" :key="j" class="text-[10px] text-slate-400 flex items-center gap-2">
                                        {{ l.label }} <Flame v-if="l.is_highlighted" class="w-3 h-3 text-orange-500" />
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="pt-8 border-t border-slate-800 flex justify-between items-center text-[9px] text-slate-500 font-bold uppercase tracking-widest">
                            <div>{{ form.copyright }}</div>
                            <div class="flex gap-6">
                                <span v-for="(p, i) in form.policy_links" :key="i">{{ p.label }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
