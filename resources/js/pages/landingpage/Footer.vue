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
    <Teleport to="head">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    </Teleport>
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

                    <!-- Preview Publik -->
                    <div class="rounded-2xl overflow-hidden border border-slate-200 shadow-sm">
                        <div class="bg-slate-100 px-4 py-2.5 flex items-center gap-2 border-b border-slate-200">
                            <div class="flex gap-1.5">
                                <span class="w-3 h-3 rounded-full bg-red-400"></span>
                                <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                                <span class="w-3 h-3 rounded-full bg-green-400"></span>
                            </div>
                            <span class="text-xs font-mono text-slate-400 mx-auto">preview — Footer di halaman publik</span>
                        </div>

                        <div class="select-none pointer-events-none" style="background:#0d1117;color:#fff;">

                            <!-- Brand Marquee -->
                            <div style="border-bottom:1px solid #1e293b;padding:.6rem 1.5rem;display:flex;flex-wrap:wrap;gap:1rem;justify-content:center;">
                                <span v-for="id in form.brand_ids.slice(0,8)" :key="id"
                                      style="font-size:.58rem;font-weight:900;color:#334155;text-transform:uppercase;letter-spacing:.12em;font-style:italic;">
                                    {{ brands.find(b => b.id === id)?.name }}
                                </span>
                            </div>

                            <!-- Footer Grid -->
                            <div style="padding:1.5rem;display:grid;grid-template-columns:1.5fr repeat(3,1fr);gap:1.5rem;">

                                <!-- Brand + Kontak -->
                                <div style="space-y:1rem;">
                                    <div v-if="!logoPreview" style="height:1.5rem;width:5rem;background:#1e293b;border-radius:.25rem;margin-bottom:.75rem;"></div>
                                    <img v-else :src="logoPreview" style="height:1.5rem;object-contain;opacity:.85;margin-bottom:.75rem;" />
                                    <p style="font-size:.6rem;color:#475569;line-height:1.6;margin-bottom:.75rem;">{{ form.description || 'Deskripsi toko...' }}</p>
                                    <!-- Social Icons -->
                                    <div style="display:flex;gap:.5rem;margin-bottom:.75rem;">
                                        <span v-for="s in form.social_links.slice(0,4)" :key="s.icon"
                                              style="width:1.6rem;height:1.6rem;border-radius:.35rem;border:1px solid #1e293b;display:flex;align-items:center;justify-content:center;color:#475569;font-size:.65rem;">
                                            <i :class="`fa-brands fa-${s.icon}`"></i>
                                        </span>
                                    </div>
                                    <div style="space-y:.3rem;">
                                        <div style="font-size:.58rem;color:#475569;display:flex;align-items:center;gap:.35rem;margin-bottom:.25rem;">
                                            <span style="color:#3b82f6;">📞</span> {{ form.phone || '—' }}
                                        </div>
                                        <div style="font-size:.58rem;color:#475569;display:flex;align-items:center;gap:.35rem;">
                                            <span style="color:#3b82f6;">🕐</span> {{ form.opening_hours || '—' }}
                                        </div>
                                    </div>
                                </div>

                                <!-- Menu Columns -->
                                <div v-for="(col, i) in form.menu_columns.slice(0,3)" :key="i">
                                    <h4 style="font-size:.62rem;font-weight:900;letter-spacing:.12em;text-transform:uppercase;border-left:2px solid #2563eb;padding-left:.5rem;margin-bottom:.75rem;color:#fff;">{{ col.title }}</h4>
                                    <ul style="list-style:none;padding:0;margin:0;space-y:.4rem;">
                                        <li v-for="(l, j) in col.links.slice(0,6)" :key="j"
                                            style="font-size:.58rem;color:#475569;margin-bottom:.3rem;display:flex;align-items:center;gap:.3rem;">
                                            {{ l.label }}
                                            <span v-if="l.is_highlighted" style="color:#f97316;font-size:.55rem;">🔥</span>
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Footer Bottom -->
                            <div style="border-top:1px solid #1e293b;padding:.65rem 1.5rem;display:flex;justify-content:space-between;align-items:center;">
                                <span v-html="form.copyright || '© 2025 Jaya PC. Semua hak dilindungi.'"
                                      style="font-size:.58rem;color:#334155;font-weight:700;text-transform:uppercase;letter-spacing:.06em;"></span>
                                <div style="display:flex;gap:.75rem;">
                                    <span v-for="(p, i) in form.policy_links" :key="i"
                                          style="font-size:.55rem;color:#334155;">{{ p.label }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
