<script setup lang="ts">
import { ref, watch, onMounted, computed } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Plus, Trash, Save, ArrowLeft, Image as ImageIcon, X, Upload, RotateCcw } from 'lucide-vue-next';
import { route } from 'ziggy-js';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import InputError from '@/components/InputError.vue';
import Badge from '@/components/ui/badge/Badge.vue';

// --- INTERFACES ---
interface Category {
    id: number;
    name: string;
    parent?: { id: number; name: string } | null;
}

interface Product {
    id: number;
    name: string;
    brand: string | null;
    category_id: number;
    description: string;
    images: { id: number, image_path: string }[];
    attributes: { name: string, values: string[] }[];
    skus: any[];
}

const props = defineProps<{
    categories: Category[];
    product?: Product; // Jika dikirim dari controller, maka mode EDIT aktif
}>();

// Menentukan mode aktif
const isEdit = computed(() => !!props.product);
const STORAGE_KEY = 'product_draft_ecommerce';

// --- STATE FORM ---
const form = useForm({
    // Laravel butuh spoofing _method 'PUT' jika ada upload file via POST
    _method: isEdit.value ? 'PUT' : 'POST', 
    name: props.product?.name ?? '',
    brand: props.product?.brand ?? '',
    category_id: props.product?.category_id?.toString() ?? '',
    description: props.product?.description ?? '',
    images: [] as File[], // Untuk menampung file baru
    attributes: props.product?.attributes ?? [{ name: 'Warna', values: [] }],
    skus: props.product?.skus?.map(sku => ({
        ...sku,
        name: sku.name ?? sku.attribute_values?.map((av: any) => av.value).join(' / ')
    })) ?? []
});

const imagePreviews = ref<string[]>([]);
// Untuk menampilkan gambar yang sudah ada di database saat mode Edit
const existingImages = ref(props.product?.images ?? []);

// --- LOGIKA ANTI-REFRESH (Hanya untuk Create) ---
const saveToDraft = () => {
    if (isEdit.value) return; // Matikan draft jika sedang edit
    const draft = {
        name: form.name,
        brand: form.brand,
        category_id: form.category_id,
        description: form.description,
        attributes: form.attributes,
        skus: form.skus
    };
    localStorage.setItem(STORAGE_KEY, JSON.stringify(draft));
};

const loadFromDraft = () => {
    if (isEdit.value) return; 
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved) {
        try {
            const data = JSON.parse(saved);
            Object.assign(form, data);
        } catch (e) { console.error("Gagal muat draft", e); }
    }
};

const clearDraft = () => localStorage.removeItem(STORAGE_KEY);

// --- LOGIKA ATRIBUT & SKU ---
const addAttribute = () => {
    if (isEdit.value) return; // Opsional: biasanya struktur varian dikunci saat edit
    form.attributes.push({ name: '', values: [] });
};

const removeAttribute = (index: number) => {
    if (isEdit.value) return;
    form.attributes.splice(index, 1);
};

const generateSkus = () => {
    // Jangan re-generate jika sedang edit untuk menjaga integritas data lama
    if (isEdit.value) return; 

    const activeAttributes = form.attributes.filter(attr => attr.values.length > 0 && attr.name !== '');
    if (activeAttributes.length === 0) {
        form.skus = [];
        return;
    }

    const combinations = activeAttributes.reduce((a, b) => {
        return a.flatMap(d => b.values.map(e => ({ ...d, [b.name]: e })));
    }, [{}]);

    form.skus = combinations.map(combo => {
        const name = Object.values(combo).join(' / ');
        const existingSku = form.skus.find(s => s.name === name);
        return {
            name: name,
            variant_values: combo,
            sku_code: existingSku?.sku_code || '',
            price: existingSku?.price || 0,
            stock: existingSku?.stock || 0,
            weight: existingSku?.weight || 500,
        };
    });
};

// --- LOGIKA GAMBAR ---
const handleImageUpload = (e: Event) => {
    const files = (e.target as HTMLInputElement).files;
    if (!files) return;
    for (let i = 0; i < files.length; i++) {
        const file = files[i];
        form.images.push(file);
        const reader = new FileReader();
        reader.onload = (e) => imagePreviews.value.push(e.target?.result as string);
        reader.readAsDataURL(file);
    }
};

const removeImage = (index: number) => {
    form.images.splice(index, 1);
    imagePreviews.value.splice(index, 1);
};

// --- WATCHERS & LIFECYCLE ---
watch(() => form.attributes, () => generateSkus(), { deep: true });
watch(() => [form.name, form.brand, form.category_id, form.description, form.attributes, form.skus], 
    () => saveToDraft(), { deep: true }
);

onMounted(() => {
    loadFromDraft();
});

const categoryOptions = computed(() => {
    return props.categories.map(cat => ({
        value: cat.id.toString(), 
        label: cat.parent ? `${cat.parent.name} > ${cat.name}` : cat.name,
    }));
});

const getError = (key: string): string | undefined => {
    return (form.errors as Record<string, any>)[key];
};

const submit = () => {
    const actionUrl = isEdit.value 
        ? route('master.products.update', props.product!.id) 
        : route('master.products.store');

    // Gunakan POST bahkan untuk Edit karena Laravel butuh POST untuk memproses File Upload
    form.post(actionUrl, {
        onSuccess: () => {
            if (!isEdit.value) clearDraft();
        },
        onError: (error) => {
            const errorElement = document.querySelector('.text-red-500');
            errorElement?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            // console.log(error)
        }
    });
};

const breadcrumbs = [
    { title: 'Master Produk', href: route('master.products.index') },
    { title: isEdit.value ? 'Edit Produk' : 'Tambah Baru', href: '#' }
];
</script>

<template>
    <Head :title="isEdit ? `Edit: ${product?.name}` : 'Tambah Produk Baru'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="p-6 w-full space-y-6">
            
            <div class="flex justify-between items-center bg-white/80 backdrop-blur-md p-4 rounded-xl border shadow-sm sticky top-0 z-10">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">
                        {{ isEdit ? 'Perbarui Produk' : 'Buat Produk Baru' }} 
                    </h2>
                    <p class="text-sm text-muted-foreground">
                        {{ isEdit ? 'Sesuaikan detail katalog dan stok varian produk Anda.' : 'Isi detail katalog dan kelola inventaris SKU baru.' }}
                    </p>
                </div>
                <div class="flex gap-3">
                    <Button v-if="!isEdit" variant="ghost" type="button" @click="clearDraft(); router.reload()">
                        <RotateCcw class="w-4 h-4 mr-2" /> Reset Form
                    </Button>
                    <Button variant="outline" type="button" @click="router.get(route('master.products.index'))">
                        <ArrowLeft class="w-4 h-4 mr-2" /> Kembali
                    </Button>
                    <Button type="submit" :disabled="form.processing" class="shadow-lg shadow-primary/20">
                        <Save class="w-4 h-4 mr-2" /> {{ isEdit ? 'Simpan Perubahan' : 'Simpan Produk' }}
                    </Button>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="xl:col-span-2 space-y-6">
                    
                    <Card class="border-none shadow-sm ring-1 ring-muted">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2">
                                <ImageIcon class="w-5 h-5" /> Galeri Foto Produk
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                                <div v-for="img in existingImages" :key="img.id" class="relative group aspect-square rounded-xl border border-muted overflow-hidden bg-muted/20">
                                    <img :src="`/storage/${img.image_path}`" class="object-cover w-full h-full" />
                                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                        <Badge variant="outline" class="text-[9px] bg-white/20 text-white border-white/50 uppercase">Tersimpan</Badge>
                                    </div>
                                </div>

                                <div v-for="(src, index) in imagePreviews" :key="index" class="relative group aspect-square rounded-xl border-2 border-primary/20 overflow-hidden shadow-sm">
                                    <img :src="src" class="object-cover w-full h-full" />
                                    <button type="button" @click="removeImage(index)" class="absolute top-1 right-1 p-1.5 bg-red-500 text-white rounded-full shadow-lg">
                                        <X class="w-3 h-3" />
                                    </button>
                                </div>

                                <label class="aspect-square flex flex-col items-center justify-center border-2 border-dashed border-muted-foreground/20 rounded-xl cursor-pointer hover:bg-muted/50 transition-all hover:border-primary/50">
                                    <Upload class="w-6 h-6 text-muted-foreground" />
                                    <span class="text-[10px] mt-2 font-bold uppercase text-muted-foreground">Tambah Foto</span>
                                    <input type="file" multiple class="hidden" @change="handleImageUpload" accept="image/*" />
                                </label>
                            </div>
                            <p v-if="isEdit" class="text-[10px] text-muted-foreground mt-3 italic">
                                * Foto yang diupload akan ditambahkan ke galeri produk saat ini.
                            </p>
                            <InputError :message="form.errors.images" class="mt-2" />
                        </CardContent>
                    </Card>

                    <Card class="border-none shadow-sm ring-1 ring-muted">
                        <CardHeader><CardTitle>Informasi Utama</CardTitle></CardHeader>
                        <CardContent class="grid grid-cols-2 gap-6">
                            <div class="space-y-2 col-span-2">
                                <Label>Nama Produk <span class="text-red-500 font-bold">*</span></Label>
                                <Input v-model="form.name" placeholder="Misal: iPhone 15 Pro Max" :class="{'border-red-500': form.errors.name}" />
                                <InputError :message="form.errors.name" />
                            </div>
                            <div class="space-y-2">
                                <Label>Kategori <span class="text-red-500 font-bold">*</span></Label>
                                <ComboBox v-model="form.category_id" :options="categoryOptions" placeholder="Pilih Kategori..." />
                                <InputError :message="form.errors.category_id" />
                            </div>
                            <div class="space-y-2">
                                <Label>Brand (Opsional)</Label>
                                <Input v-model="form.brand" placeholder="Misal: Apple" />
                            </div>
                            <div class="space-y-2 col-span-2">
                                <Label>Deskripsi Lengkap <span class="text-red-500 font-bold">*</span></Label>
                                <Textarea v-model="form.description" rows="5" placeholder="Tuliskan spesifikasi dan detail produk..." />
                                <InputError :message="form.errors.description" />
                            </div>
                        </CardContent>
                    </Card>

                    <Card v-if="form.skus.length > 0" class="border-none shadow-sm ring-1 ring-muted overflow-hidden">
                        <CardHeader class="bg-muted/30 border-b flex flex-row items-center justify-between">
                            <CardTitle>Daftar Harga & Stok Varian</CardTitle>
                            <Badge variant="outline" class="font-bold">{{ form.skus.length }} SKU</Badge>
                        </CardHeader>
                        <CardContent class="p-0">
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-muted/50 border-b">
                                        <tr class="text-muted-foreground uppercase text-[11px] font-black tracking-wider">
                                            <th class="text-left p-4">Varian</th>
                                            <th class="text-left p-4">Kode SKU *</th>
                                            <th class="text-left p-4">Harga (Rp) *</th>
                                            <th class="text-left p-4">Stok *</th>
                                            <th class="text-left p-4">Berat (Gr)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y">
                                        <tr v-for="(sku, index) in form.skus" :key="index" class="hover:bg-muted/10 transition-colors">
                                            <td class="p-4">
                                                <span class="font-bold text-primary">{{ sku.name }}</span>
                                            </td>
                                            <td class="p-4">
                                                <Input v-model="sku.sku_code" class="w-32 bg-white" :class="{'border-red-500': getError(`skus.${index}.sku_code`)}" />
                                                <InputError :message="getError(`skus.${index}.sku_code`)" />
                                            </td>
                                            <td class="p-4">
                                                <Input type="number" v-model="sku.price" class="w-32 bg-white" />
                                                <InputError :message="getError(`skus.${index}.price`)" />
                                            </td>
                                            <td class="p-4">
                                                <Input type="number" v-model="sku.stock" class="w-24 bg-white" />
                                                <InputError :message="getError(`skus.${index}.stock`)" />
                                            </td>
                                            <td class="p-4">
                                                <Input type="number" v-model="sku.weight" class="w-24 bg-white" />
                                                <InputError :message="getError(`skus.${index}.weight`)" />
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="space-y-6">
                    <Card class="border-none shadow-sm ring-1 ring-muted sticky top-24">
                        <CardHeader class="flex flex-row items-center justify-between pb-4 border-b">
                            <div>
                                <CardTitle class="text-lg">Konfigurasi Varian</CardTitle>
                                <p class="text-[11px] text-muted-foreground mt-1">Atur Warna, Ukuran, dll.</p>
                            </div>
                            <Button v-if="!isEdit" variant="outline" size="sm" type="button" @click="addAttribute" class="h-8">
                                <Plus class="w-3 h-3 mr-1" /> Atribut
                            </Button>
                            <Badge v-else variant="secondary" class="uppercase text-[10px] font-bold">Struktur Locked</Badge>
                        </CardHeader>
                        <CardContent class="space-y-6 pt-6">
                            <div v-for="(attr, index) in form.attributes" :key="index" class="p-4 rounded-xl border bg-muted/20 relative">
                                <Button 
                                    v-if="form.attributes.length > 1 && !isEdit" 
                                    variant="ghost" size="icon" 
                                    class="absolute -top-2 -right-2 h-6 w-6 rounded-full bg-red-500 text-white shadow-md hover:bg-red-600" 
                                    @click="removeAttribute(index)"
                                >
                                    <Trash class="w-3 h-3" />
                                </Button>

                                <div class="space-y-4">
                                    <div class="space-y-2">
                                        <Label class="text-[10px] uppercase font-black text-muted-foreground tracking-widest">Nama Atribut</Label>
                                        <Input 
                                            v-model="attr.name" 
                                            placeholder="Misal: Warna" 
                                            :disabled="isEdit" 
                                            class="bg-white disabled:opacity-70" 
                                        />
                                        <InputError :message="form.errors[`attributes.${index}.name`]" />
                                    </div>

                                    <div class="space-y-2">
                                        <Label class="text-[10px] uppercase font-black text-muted-foreground tracking-widest">Nilai (Pisahkan Koma)</Label>
                                        
                                        <Textarea 
                                            v-if="!isEdit"
                                            placeholder="Merah, Hitam, Putih" 
                                            class="min-h-[80px] resize-none bg-white"
                                            @input="(e: any) => attr.values = e.target.value.split(',').filter((v: string) => v.trim() !== '').map((v: string) => v.trim())" 
                                        />

                                        <Textarea 
                                            v-else
                                            :model-value="attr.values.join(', ')" 
                                            disabled 
                                            class="min-h-[80px] resize-none bg-white opacity-70 cursor-not-allowed"
                                        />
                                        
                                        <InputError :message="form.errors[`attributes.${index}.values`]" />
                                    </div>
                                </div>
                            </div>
                            
                            <div v-if="isEdit" class="p-3 bg-amber-50 border border-amber-100 rounded-lg flex gap-3">
                                <div class="text-amber-500">⚠️</div>
                                <p class="text-[11px] text-amber-800 leading-tight italic">
                                    Struktur atribut tidak dapat diubah pada mode edit untuk menjaga konsistensi data SKU. Anda tetap dapat mengubah harga dan stok pada tabel utama.
                                </p>
                            </div>
                            <div v-else class="p-3 bg-primary/5 border border-primary/10 rounded-lg">
                                <p class="text-[11px] text-primary/80 leading-relaxed italic">
                                    * Atribut yang Yang Mulia isi akan otomatis men-generate tabel SKU di sebelah kiri secara real-time.
                                </p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>

        </form>
    </AppLayout>
</template>