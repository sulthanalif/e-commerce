<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    ChevronDown,
    ChevronUp,
    X as CloseIcon,
    Eye,
    EyeOff,
    Layout,
    ListFilter,
    MousePointer2,
    Package,
    Pin,
    Save,
    Search,
    Settings,
} from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';
import { toast } from 'vue-sonner';

interface Category {
    id: string;
    name: string;
    products_count: number;
}

interface Product {
    id: string;
    name: string;
    category_id: string;
}

interface FeaturedSectionData {
    id: string;
    subtitle: string;
    title: string;
    button_text: string;
    button_link: string;
    category_ids: string[];
    product_ids: string[];
    pinned_product_ids: string[];
    max_display: number;
    is_active: boolean;
}

const props = defineProps<{
    featuredSection: FeaturedSectionData;
    categories: Category[];
    products: Product[];
}>();

const searchQuery = ref('');

// Lookup O(1) — katalog bisa ribuan produk, jangan di-scan linear tiap tile render
const productById = computed(
    () => new Map(props.products.map((p) => [p.id, p])),
);

// Filter products based on search query AND selected categories in Filter Tab
const filteredProducts = computed(() => {
    let list = props.products;

    // Only show products from selected categories
    if (form.category_ids.length > 0) {
        list = list.filter((p) => form.category_ids.includes(p.category_id));
    } else {
        // If no categories selected, maybe show nothing or all?
        // User said "tampilkan productnya sesuai dengan kategori yang di ceklis"
        // so if none checked, show none for selection
        return [];
    }

    if (searchQuery.value) {
        list = list.filter((p) =>
            p.name.toLowerCase().includes(searchQuery.value.toLowerCase()),
        );
    }

    return list;
});

// Group filtered products by category for better UI
const groupedProducts = computed(() => {
    const groups: Record<string, Product[]> = {};
    filteredProducts.value.forEach((p) => {
        if (!groups[p.category_id]) groups[p.category_id] = [];
        groups[p.category_id].push(p);
    });
    return groups;
});

const form = useForm({
    _method: 'PUT',
    subtitle: props.featuredSection?.subtitle ?? 'PENAWARAN TERBAIK',
    title: props.featuredSection?.title ?? 'PRODUK UNGGULAN',
    button_text: props.featuredSection?.button_text ?? 'LIHAT SEMUA PRODUK',
    button_link: props.featuredSection?.button_link ?? '/products',
    category_ids: props.featuredSection?.category_ids ?? [],
    product_ids: props.featuredSection?.product_ids ?? [],
    pinned_product_ids: props.featuredSection?.pinned_product_ids ?? [],
    max_display: props.featuredSection?.max_display ?? 8,
    is_active: props.featuredSection?.is_active ?? true,
});

const toggleCategory = (id: string) => {
    const currentIds = [...form.category_ids];
    const index = currentIds.indexOf(id);
    if (index === -1) {
        currentIds.push(id);
    } else {
        currentIds.splice(index, 1);
        // Otomatis hapus centang produk (dan pin-nya) yang termasuk dalam kategori yang di-uncheck
        form.product_ids = form.product_ids.filter(
            (pid) => productById.value.get(pid)?.category_id !== id,
        );
        form.pinned_product_ids = form.pinned_product_ids.filter(
            (pid) => productById.value.get(pid)?.category_id !== id,
        );
    }
    form.category_ids = currentIds;
};

// Tidak ada limit pemilihan lagi — max_display cuma ngatur berapa yang tampil di FE.
// Dihitung sekali per perubahan product_ids (bukan per tile) — katalog bisa ribuan produk.
const categoryCounts = computed(() => {
    const counts: Record<string, number> = {};
    for (const id of form.product_ids) {
        const categoryId = productById.value.get(id)?.category_id;
        if (categoryId) counts[categoryId] = (counts[categoryId] ?? 0) + 1;
    }
    return counts;
});

const categorySelectedCount = (catId: string) =>
    categoryCounts.value[catId] ?? 0;

// Katalog bisa 600+ produk per kategori — render semuanya sekaligus bikin
// ribuan DOM node dan tiap klik jadi berat. Batasi tampilan awal per kategori,
// produk yang sudah dipilih tetap dipin ke depan biar nggak "hilang" dari slice
// (dan karena seleksi sekarang tidak dibatasi, ambil yang lebih besar dari jumlah
// yang sudah dipilih supaya semuanya tetap kelihatan).
const PRODUCT_LIST_LIMIT = 20;
const expandedCategories = ref<Set<string>>(new Set());

const toggleExpandCategory = (catId: string) => {
    const next = new Set(expandedCategories.value);
    next.has(catId) ? next.delete(catId) : next.add(catId);
    expandedCategories.value = next;
};

const visibleProductsByCategory = computed(() => {
    const result: Record<string, Product[]> = {};
    for (const [catId, catProducts] of Object.entries(groupedProducts.value)) {
        const selected = catProducts.filter((p) =>
            form.product_ids.includes(p.id),
        );
        const sliceSize = Math.max(PRODUCT_LIST_LIMIT, selected.length);
        if (
            expandedCategories.value.has(catId) ||
            catProducts.length <= sliceSize
        ) {
            result[catId] = catProducts;
            continue;
        }
        const rest = catProducts.filter(
            (p) => !form.product_ids.includes(p.id),
        );
        result[catId] = [...selected, ...rest].slice(0, sliceSize);
    }
    return result;
});

const toggleProduct = (product: Product) => {
    const id = product.id;
    const currentIds = [...form.product_ids];
    const index = currentIds.indexOf(id);
    if (index === -1) {
        currentIds.push(id);
    } else {
        currentIds.splice(index, 1);
        form.pinned_product_ids = form.pinned_product_ids.filter(
            (pid) => pid !== id,
        );
    }
    form.product_ids = currentIds;
};

// props.products hanya berisi produk aktif, sedangkan pin bisa menunjuk produk nonaktif.
const pinName = (id: string) =>
    productById.value.get(id)?.name ??
    'Produk nonaktif (tidak tampil di halaman depan)';

const togglePin = (id: string) => {
    const currentIds = [...form.pinned_product_ids];
    const index = currentIds.indexOf(id);
    if (index === -1) currentIds.push(id);
    else currentIds.splice(index, 1);
    form.pinned_product_ids = currentIds;
};

const movePin = async (index: number, step: -1 | 1, event: MouseEvent) => {
    const button = event.currentTarget as HTMLButtonElement;
    const ids = [...form.pinned_product_ids];
    [ids[index], ids[index + step]] = [ids[index + step], ids[index]];
    form.pinned_product_ids = ids;

    // Baris yang berpindah bisa kehilangan fokus; di ujung daftar tombolnya
    // nonaktif, jadi fokus dialihkan ke tombol arah sebaliknya.
    await nextTick();
    const target = button.disabled
        ? button.parentElement?.querySelector<HTMLButtonElement>(
              'button:not(:disabled)',
          )
        : button;
    target?.focus();
};

// Sama seperti halaman depan: yang di-pin duluan, sesuai urutannya.
const previewProductIds = computed(() =>
    [
        ...form.pinned_product_ids,
        ...form.product_ids.filter(
            (id) => !form.pinned_product_ids.includes(id),
        ),
    ].slice(0, 4),
);

const submit = () => {
    form.put(route('landingpage.featured-section.update'), {
        preserveScroll: true,
        onSuccess: () =>
            toast.success('Pengaturan Produk Unggulan berhasil diperbarui! 👑'),
        onError: (errors) =>
            toast.error(`Gagal menyimpan: ${Object.values(errors)[0]}`),
    });
};

const breadcrumbs = [{ title: 'Featured Section Settings', href: '#' }];
</script>

<template>
    <Head title="Featured Section Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="space-y-8 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">
                        Pengaturan Product Unggulan
                    </h2>
                    <p class="text-muted-foreground">
                        Kelola etalase produk unggulan dan filter tab kategori.
                    </p>
                </div>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="px-8 shadow-lg shadow-primary/20"
                >
                    <Save class="mr-2 h-4 w-4" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
                <div class="space-y-6">
                    <Card
                        data-tour="lp-featured-section-config"
                        :class="
                            form.is_active
                                ? 'border-blue-500/50'
                                : 'border-destructive/50'
                        "
                    >
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <Settings class="h-4 w-4 text-blue-600" />
                                Konfigurasi Section
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-6">
                            <div
                                class="flex items-center justify-between rounded-lg border bg-muted/10 p-4"
                            >
                                <div class="space-y-0.5">
                                    <Label class="text-base"
                                        >Status Tampilan</Label
                                    >
                                    <p class="text-xs text-muted-foreground">
                                        Munculkan di landing page?
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    @click="form.is_active = !form.is_active"
                                    :variant="
                                        form.is_active
                                            ? 'default'
                                            : 'destructive'
                                    "
                                    size="sm"
                                    class="gap-2"
                                >
                                    <component
                                        :is="form.is_active ? Eye : EyeOff"
                                        class="h-4 w-4"
                                    />
                                    {{ form.is_active ? 'Aktif' : 'Non-Aktif' }}
                                </Button>
                            </div>

                            <div class="space-y-2">
                                <Label
                                    class="flex items-center gap-2 font-bold"
                                >
                                    Limit Tampilan
                                </Label>
                                <Input
                                    type="number"
                                    v-model="form.max_display"
                                    min="1"
                                    max="20"
                                />
                                <p
                                    class="text-[10px] text-muted-foreground italic"
                                >
                                    * Cuma ngatur berapa banyak produk yang
                                    tampil di halaman depan, tidak membatasi
                                    jumlah produk yang bisa dipilih di sini.
                                    Berlaku untuk tab "Semua" maupun tiap tab
                                    kategori — kalau produk yang dipilih di satu
                                    tab lebih banyak dari angka ini, yang tampil
                                    dipilih acak (produk yang di-pin selalu
                                    duluan).
                                </p>
                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-featured-section-tabs">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <ListFilter class="h-4 w-4 text-blue-600" />
                                Filter Tab (Kategori)
                            </CardTitle>
                            <CardDescription
                                >Pilih kategori yang akan muncul sebagai tab
                                filter.</CardDescription
                            >
                        </CardHeader>
                        <CardContent>
                            <div
                                data-tour="lp-featured-section-add-tab"
                                class="custom-scrollbar grid max-h-[400px] grid-cols-1 gap-4 overflow-y-auto pr-2"
                            >
                                <div
                                    v-for="cat in categories"
                                    :key="cat.id"
                                    class="group flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 bg-card p-4 transition-all select-none hover:bg-accent/50 dark:border-slate-800"
                                    @click="toggleCategory(cat.id)"
                                >
                                    <div
                                        class="mt-0.5 flex h-4 w-4 flex-shrink-0 items-center justify-center rounded border-2 transition-colors"
                                        :class="
                                            form.category_ids.includes(cat.id)
                                                ? 'border-blue-600 bg-blue-600'
                                                : 'border-slate-300 bg-white'
                                        "
                                        @click.stop
                                    >
                                        <svg
                                            v-if="
                                                form.category_ids.includes(
                                                    cat.id,
                                                )
                                            "
                                            xmlns="http://www.w3.org/2000/svg"
                                            class="h-2.5 w-2.5 text-white"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="3.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <polyline
                                                points="20 6 9 17 4 12"
                                            ></polyline>
                                        </svg>
                                    </div>

                                    <div
                                        class="grid flex-1 gap-1.5 font-normal"
                                    >
                                        <div
                                            class="flex items-center justify-between gap-2"
                                        >
                                            <p
                                                class="text-sm leading-none font-bold tracking-tighter uppercase"
                                            >
                                                {{ cat.name }}
                                            </p>
                                            <span
                                                class="rounded-full px-1.5 py-0.5 text-[10px] font-semibold"
                                                :class="
                                                    form.category_ids.includes(
                                                        cat.id,
                                                    )
                                                        ? 'bg-blue-100 text-blue-700'
                                                        : 'bg-slate-100 text-slate-500'
                                                "
                                            >
                                                {{ cat.products_count }} produk
                                            </span>
                                        </div>
                                        <p
                                            class="text-[10px] text-muted-foreground"
                                        >
                                            Tampilkan kategori ini sebagai tab
                                            filter di halaman depan.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="space-y-6 xl:col-span-2">
                    <Card data-tour="lp-featured-section-text">
                        <CardHeader class="mb-4 border-b">
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <Layout class="h-4 w-4 text-blue-600" /> Konten
                                Teks & Navigasi
                            </CardTitle>
                            <CardDescription
                                >Sesuaikan judul section dan tombol
                                aksi.</CardDescription
                            >
                        </CardHeader>
                        <CardContent class="space-y-6 pt-2">
                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <div class="space-y-2">
                                    <Label>Subtitle (Teks Kecil Atas)</Label>
                                    <Input
                                        v-model="form.subtitle"
                                        placeholder="PENAWARAN TERBAIK"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label>Title (Judul Utama)</Label>
                                    <Input
                                        v-model="form.title"
                                        placeholder="PRODUK UNGGULAN"
                                    />
                                </div>
                            </div>

                            <Separator />

                            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                                <div class="space-y-2">
                                    <Label class="flex items-center gap-2">
                                        <MousePointer2
                                            class="h-4 w-4 text-blue-600"
                                        />
                                        Teks Tombol Bawah
                                    </Label>
                                    <Input
                                        v-model="form.button_text"
                                        placeholder="LIHAT SEMUA PRODUK"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label>Link Tujuan Tombol</Label>
                                    <Input
                                        v-model="form.button_link"
                                        placeholder="/products"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-featured-section-products">
                        <CardHeader class="mb-4 border-b">
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <Package class="h-4 w-4 text-blue-600" /> Pilih
                                Produk Unggulan
                            </CardTitle>
                            <CardDescription
                                >Pilih produk yang akan ditampilkan secara
                                khusus di section ini.</CardDescription
                            >
                        </CardHeader>
                        <CardContent class="space-y-4 pt-2">
                            <div
                                class="flex items-center gap-3 rounded-lg border bg-muted/20 px-3 py-1.5 transition-all focus-within:ring-2 focus-within:ring-primary/20"
                            >
                                <Search class="h-4 w-4 text-muted-foreground" />
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Cari produk berdasarkan nama..."
                                    class="h-8 flex-1 border-none bg-transparent text-sm focus:ring-0"
                                />
                                <button
                                    v-if="searchQuery"
                                    type="button"
                                    @click="searchQuery = ''"
                                    class="rounded-full p-1 transition-colors hover:bg-muted"
                                >
                                    <CloseIcon
                                        class="h-3.5 w-3.5 text-muted-foreground"
                                    />
                                </button>
                            </div>

                            <div
                                class="custom-scrollbar max-h-[500px] space-y-6 overflow-y-auto rounded-lg border bg-slate-50/30 p-4 pr-2"
                            >
                                <div
                                    v-if="form.category_ids.length === 0"
                                    class="py-12 text-center text-muted-foreground"
                                >
                                    <ListFilter
                                        class="mx-auto mb-2 h-8 w-8 opacity-20"
                                    />
                                    <p class="text-sm">
                                        Pilih kategori di samping terlebih
                                        dahulu.
                                    </p>
                                </div>
                                <div
                                    v-else-if="
                                        Object.keys(groupedProducts).length ===
                                        0
                                    "
                                    class="py-12 text-center text-muted-foreground"
                                >
                                    <Search
                                        class="mx-auto mb-2 h-8 w-8 opacity-20"
                                    />
                                    <p class="text-sm">
                                        Tidak ada produk ditemukan.
                                    </p>
                                </div>

                                <div
                                    v-for="(
                                        catProducts, catId
                                    ) in groupedProducts"
                                    :key="catId"
                                    class="space-y-3"
                                >
                                    <div
                                        class="flex items-center gap-2 border-b pb-1.5"
                                    >
                                        <span
                                            class="rounded bg-blue-50 px-2 py-0.5 text-[10px] font-black tracking-widest text-blue-600 uppercase"
                                        >
                                            {{
                                                categories.find(
                                                    (c) => c.id === catId,
                                                )?.name
                                            }}
                                        </span>
                                        <Separator class="flex-1" />
                                        <span
                                            v-if="
                                                categorySelectedCount(catId) > 0
                                            "
                                            class="rounded-full bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold whitespace-nowrap text-blue-700"
                                        >
                                            {{ categorySelectedCount(catId) }}
                                            dipilih
                                        </span>
                                    </div>
                                    <div
                                        class="grid grid-cols-1 gap-2 md:grid-cols-2"
                                    >
                                        <div
                                            v-for="product in visibleProductsByCategory[
                                                catId
                                            ]"
                                            :key="product.id"
                                            @click="toggleProduct(product)"
                                            class="group flex cursor-pointer items-center gap-3 rounded-lg border bg-white p-3 transition-all hover:border-blue-500/50 hover:shadow-sm"
                                            :class="
                                                form.product_ids.includes(
                                                    product.id,
                                                )
                                                    ? 'border-blue-600 ring-1 ring-blue-600/10'
                                                    : 'border-slate-200'
                                            "
                                        >
                                            <div
                                                class="flex h-4 w-4 flex-shrink-0 items-center justify-center rounded border-2 transition-colors"
                                                :class="
                                                    form.product_ids.includes(
                                                        product.id,
                                                    )
                                                        ? 'border-blue-600 bg-blue-600'
                                                        : 'border-slate-300 bg-white'
                                                "
                                            >
                                                <svg
                                                    v-if="
                                                        form.product_ids.includes(
                                                            product.id,
                                                        )
                                                    "
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    class="h-2.5 w-2.5 text-white"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="4"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                >
                                                    <polyline
                                                        points="20 6 9 17 4 12"
                                                    ></polyline>
                                                </svg>
                                            </div>
                                            <span
                                                class="line-clamp-2 flex-1 text-xs font-semibold text-slate-700 transition-colors group-hover:text-blue-700"
                                            >
                                                {{ product.name }}
                                            </span>
                                            <button
                                                v-if="
                                                    form.product_ids.includes(
                                                        product.id,
                                                    )
                                                "
                                                type="button"
                                                @click.stop="
                                                    togglePin(product.id)
                                                "
                                                class="-my-3 -mr-3 flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-lg"
                                                :aria-pressed="
                                                    form.pinned_product_ids.includes(
                                                        product.id,
                                                    )
                                                "
                                                :aria-label="`Pin ${product.name}`"
                                                :class="
                                                    form.pinned_product_ids.includes(
                                                        product.id,
                                                    )
                                                        ? 'text-amber-600'
                                                        : 'text-slate-500 hover:text-slate-700'
                                                "
                                                :title="
                                                    form.pinned_product_ids.includes(
                                                        product.id,
                                                    )
                                                        ? 'Batal pin'
                                                        : 'Pin produk ini di posisi paling atas'
                                                "
                                            >
                                                <Pin
                                                    class="h-4 w-4"
                                                    :fill="
                                                        form.pinned_product_ids.includes(
                                                            product.id,
                                                        )
                                                            ? 'currentColor'
                                                            : 'none'
                                                    "
                                                />
                                            </button>
                                        </div>
                                    </div>
                                    <button
                                        v-if="
                                            catProducts.length >
                                            PRODUCT_LIST_LIMIT
                                        "
                                        type="button"
                                        @click="toggleExpandCategory(catId)"
                                        class="text-[10px] font-bold text-blue-600 hover:underline"
                                    >
                                        {{
                                            expandedCategories.has(catId)
                                                ? 'Tampilkan lebih sedikit'
                                                : `Tampilkan ${catProducts.length - PRODUCT_LIST_LIMIT} produk lainnya`
                                        }}
                                    </button>
                                </div>
                            </div>

                            <div
                                class="flex flex-wrap items-center justify-between gap-2 px-1 pt-2"
                            >
                                <div class="flex flex-col gap-0.5">
                                    <p class="text-xs text-muted-foreground">
                                        <span class="font-bold text-blue-600">{{
                                            form.product_ids.length
                                        }}</span>
                                        produk dipilih
                                        <span
                                            v-if="
                                                form.pinned_product_ids.length >
                                                0
                                            "
                                            class="text-amber-600"
                                            >·
                                            {{ form.pinned_product_ids.length }}
                                            di-pin</span
                                        >
                                    </p>
                                </div>
                                <div class="flex items-center gap-4">
                                    <Dialog>
                                        <DialogTrigger
                                            v-if="
                                                form.pinned_product_ids.length >
                                                0
                                            "
                                            as-child
                                        >
                                            <Button
                                                type="button"
                                                variant="outline"
                                                class="h-11"
                                            >
                                                <Pin class="h-4 w-4" />
                                                Atur urutan pin
                                            </Button>
                                        </DialogTrigger>
                                        <DialogContent>
                                            <DialogHeader>
                                                <DialogTitle
                                                    >Urutan produk
                                                    di-pin</DialogTitle
                                                >
                                                <DialogDescription>
                                                    Nomor 1 tampil paling depan.
                                                    Setelah selesai, klik Simpan
                                                    Perubahan di halaman ini
                                                    untuk menerapkan urutan.
                                                    <template
                                                        v-if="
                                                            form
                                                                .pinned_product_ids
                                                                .length >
                                                            Number(
                                                                form.max_display,
                                                            )
                                                        "
                                                    >
                                                        Limit tampilan
                                                        {{
                                                            form.max_display
                                                        }}
                                                        produk, jadi pin
                                                        setelahnya tidak muncul
                                                        di tab Semua.
                                                    </template>
                                                </DialogDescription>
                                            </DialogHeader>
                                            <ol
                                                v-if="
                                                    form.pinned_product_ids
                                                        .length > 0
                                                "
                                                class="max-h-[55dvh] divide-y overflow-y-auto rounded-lg border bg-white"
                                            >
                                                <li
                                                    v-for="(
                                                        pid, index
                                                    ) in form.pinned_product_ids"
                                                    :key="pid"
                                                    class="flex items-center gap-2 py-1 pr-1 pl-3"
                                                >
                                                    <span
                                                        class="w-6 flex-shrink-0 text-xs font-bold text-slate-600 tabular-nums"
                                                        >{{ index + 1 }}</span
                                                    >
                                                    <span
                                                        class="min-w-0 flex-1 py-1 text-xs font-semibold break-words text-slate-700"
                                                        >{{
                                                            pinName(pid)
                                                        }}</span
                                                    >
                                                    <div
                                                        class="flex flex-shrink-0"
                                                    >
                                                        <button
                                                            type="button"
                                                            :disabled="
                                                                index === 0
                                                            "
                                                            :aria-label="`Naikkan ${pinName(pid)}, sekarang nomor ${index + 1}`"
                                                            title="Naikkan"
                                                            class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30 disabled:hover:bg-transparent"
                                                            @click="
                                                                movePin(
                                                                    index,
                                                                    -1,
                                                                    $event,
                                                                )
                                                            "
                                                        >
                                                            <ChevronUp
                                                                class="h-4 w-4"
                                                            />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            :disabled="
                                                                index ===
                                                                form
                                                                    .pinned_product_ids
                                                                    .length -
                                                                    1
                                                            "
                                                            :aria-label="`Turunkan ${pinName(pid)}, sekarang nomor ${index + 1}`"
                                                            title="Turunkan"
                                                            class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30 disabled:hover:bg-transparent"
                                                            @click="
                                                                movePin(
                                                                    index,
                                                                    1,
                                                                    $event,
                                                                )
                                                            "
                                                        >
                                                            <ChevronDown
                                                                class="h-4 w-4"
                                                            />
                                                        </button>
                                                        <button
                                                            type="button"
                                                            :aria-label="`Lepas pin ${pinName(pid)}`"
                                                            title="Lepas pin"
                                                            class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100"
                                                            @click="
                                                                togglePin(pid)
                                                            "
                                                        >
                                                            <CloseIcon
                                                                class="h-4 w-4"
                                                            />
                                                        </button>
                                                    </div>
                                                </li>
                                            </ol>
                                            <p
                                                v-else
                                                class="py-6 text-center text-sm text-muted-foreground"
                                            >
                                                Belum ada produk di-pin. Klik
                                                ikon pin di daftar produk untuk
                                                menambahkan.
                                            </p>
                                            <DialogFooter>
                                                <DialogClose as-child>
                                                    <Button
                                                        type="button"
                                                        class="h-11"
                                                        >Selesai</Button
                                                    >
                                                </DialogClose>
                                            </DialogFooter>
                                        </DialogContent>
                                    </Dialog>
                                    <button
                                        v-if="form.product_ids.length > 0"
                                        type="button"
                                        @click="
                                            form.product_ids = [];
                                            form.pinned_product_ids = [];
                                        "
                                        class="text-[10px] font-bold text-destructive hover:underline"
                                    >
                                        Kosongkan Pilihan
                                    </button>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Preview Publik -->
                    <div
                        class="overflow-hidden rounded-2xl border border-slate-200 shadow-sm"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-slate-200 bg-slate-100 px-4 py-2.5"
                        >
                            <div class="flex gap-1.5">
                                <span
                                    class="h-3 w-3 rounded-full bg-red-400"
                                ></span>
                                <span
                                    class="h-3 w-3 rounded-full bg-yellow-400"
                                ></span>
                                <span
                                    class="h-3 w-3 rounded-full bg-green-400"
                                ></span>
                            </div>
                            <span
                                class="mx-auto font-mono text-xs text-slate-400"
                                >preview — Produk Unggulan di halaman
                                publik</span
                            >
                        </div>
                        <div
                            class="pointer-events-none select-none"
                            style="background: #fff; padding: 1.75rem 1.5rem"
                        >
                            <!-- Section Header -->
                            <div
                                style="
                                    display: flex;
                                    justify-content: space-between;
                                    align-items: flex-end;
                                    margin-bottom: 1.25rem;
                                "
                            >
                                <div>
                                    <div
                                        style="
                                            display: inline-flex;
                                            align-items: center;
                                            border: 1px solid #dbeafe;
                                            background: #eff6ff;
                                            border-radius: 999px;
                                            padding: 0.15rem 0.65rem;
                                            font-size: 0.58rem;
                                            font-weight: 700;
                                            color: #1d4ed8;
                                            letter-spacing: 0.1em;
                                            text-transform: uppercase;
                                            margin-bottom: 0.4rem;
                                        "
                                    >
                                        {{ form.subtitle || 'Pilihan Editor' }}
                                    </div>
                                    <h3
                                        style="
                                            font-size: 1.35rem;
                                            font-weight: 900;
                                            color: #111827;
                                        "
                                    >
                                        Produk
                                        <span style="color: #2563eb">{{
                                            form.title
                                                ?.replace('Produk', '')
                                                .trim() || 'Unggulan'
                                        }}</span>
                                    </h3>
                                </div>
                                <span
                                    style="
                                        font-size: 0.68rem;
                                        font-weight: 600;
                                        color: #2563eb;
                                        display: flex;
                                        align-items: center;
                                        gap: 0.3rem;
                                        white-space: nowrap;
                                    "
                                >
                                    {{ form.button_text || 'Semua Produk' }}
                                    <svg
                                        style="width: 0.8rem; height: 0.8rem"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2.5"
                                            d="M9 5l7 7-7 7"
                                        />
                                    </svg>
                                </span>
                            </div>

                            <!-- Tab Filter -->
                            <div
                                style="
                                    display: flex;
                                    flex-wrap: wrap;
                                    gap: 0.4rem;
                                    margin-bottom: 1.25rem;
                                "
                            >
                                <span
                                    style="
                                        padding: 0.28rem 0.8rem;
                                        border-radius: 0.35rem;
                                        font-size: 0.62rem;
                                        font-weight: 700;
                                        background: #1d4ed8;
                                        color: #fff;
                                    "
                                    >Semua</span
                                >
                                <template
                                    v-for="id in form.category_ids"
                                    :key="id"
                                >
                                    <span
                                        v-if="
                                            categories.find((c) => c.id === id)
                                        "
                                        style="
                                            padding: 0.28rem 0.8rem;
                                            border-radius: 0.35rem;
                                            font-size: 0.62rem;
                                            font-weight: 600;
                                            border: 1.5px solid #e2e8f0;
                                            color: #374151;
                                        "
                                    >
                                        {{
                                            categories.find((c) => c.id === id)
                                                ?.name
                                        }}
                                        <span
                                            style="
                                                font-size: 0.55rem;
                                                color: #9ca3af;
                                                margin-left: 0.2rem;
                                            "
                                        >
                                            ({{
                                                form.product_ids.filter(
                                                    (pid) =>
                                                        products.find(
                                                            (p) => p.id === pid,
                                                        )?.category_id === id,
                                                ).length
                                            }})
                                        </span>
                                    </span>
                                </template>
                            </div>

                            <!-- Product Cards -->
                            <div
                                style="
                                    display: grid;
                                    grid-template-columns: repeat(4, 1fr);
                                    gap: 0.65rem;
                                "
                            >
                                <div
                                    v-for="pid in previewProductIds"
                                    :key="pid"
                                    style="
                                        background: #f8fafc;
                                        border-radius: 0.65rem;
                                        border: 1px solid #e2e8f0;
                                        overflow: hidden;
                                        position: relative;
                                    "
                                >
                                    <span
                                        v-if="
                                            form.pinned_product_ids.includes(
                                                pid,
                                            )
                                        "
                                        style="
                                            position: absolute;
                                            top: 0.3rem;
                                            right: 0.3rem;
                                            background: #f59e0b;
                                            color: #fff;
                                            border-radius: 999px;
                                            padding: 0.15rem;
                                            line-height: 0;
                                            z-index: 1;
                                        "
                                    >
                                        <Pin
                                            style="
                                                width: 0.6rem;
                                                height: 0.6rem;
                                            "
                                            fill="currentColor"
                                        />
                                    </span>
                                    <div
                                        style="
                                            background: linear-gradient(
                                                135deg,
                                                #e0e7ff,
                                                #dbeafe
                                            );
                                            height: 80px;
                                            display: flex;
                                            align-items: center;
                                            justify-content: center;
                                        "
                                    >
                                        <svg
                                            style="
                                                width: 2rem;
                                                height: 2rem;
                                                color: #93c5fd;
                                            "
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <rect
                                                x="2"
                                                y="3"
                                                width="20"
                                                height="14"
                                                rx="2"
                                                stroke-width="1.5"
                                            />
                                            <path
                                                d="M8 21h8M12 17v4"
                                                stroke-width="1.5"
                                            />
                                        </svg>
                                    </div>
                                    <div style="padding: 0.5rem 0.6rem">
                                        <div
                                            style="
                                                font-size: 0.5rem;
                                                color: #6b7280;
                                                font-weight: 600;
                                                margin-bottom: 0.1rem;
                                            "
                                        >
                                            {{
                                                categories.find(
                                                    (c) =>
                                                        c.id ===
                                                        products.find(
                                                            (p) => p.id === pid,
                                                        )?.category_id,
                                                )?.name
                                            }}
                                        </div>
                                        <div
                                            style="
                                                font-size: 0.62rem;
                                                font-weight: 700;
                                                color: #111827;
                                                line-height: 1.3;
                                                margin-bottom: 0.35rem;
                                                height: 1.6rem;
                                                overflow: hidden;
                                                display: -webkit-box;
                                                -webkit-line-clamp: 2;
                                                -webkit-box-orient: vertical;
                                            "
                                        >
                                            {{
                                                products.find(
                                                    (p) => p.id === pid,
                                                )?.name
                                            }}
                                        </div>
                                        <div
                                            style="
                                                font-size: 0.72rem;
                                                font-weight: 900;
                                                color: #1d4ed8;
                                            "
                                        >
                                            Rp ...
                                        </div>
                                    </div>
                                </div>
                                <!-- Placeholder if empty -->
                                <div
                                    v-if="form.product_ids.length === 0"
                                    v-for="n in 4"
                                    :key="'empty-' + n"
                                    style="
                                        background: #f1f5f9;
                                        border-radius: 0.65rem;
                                        border: 1px dashed #cbd5e1;
                                        height: 140px;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                    "
                                >
                                    <Package class="h-5 w-5 text-slate-300" />
                                </div>
                                <!-- Placeholder for the rest of 4 if less than 4 selected -->
                                <div
                                    v-else-if="form.product_ids.length < 4"
                                    v-for="n in 4 - form.product_ids.length"
                                    :key="'placeholder-' + n"
                                    style="
                                        background: #f1f5f9;
                                        border-radius: 0.65rem;
                                        border: 1px dashed #cbd5e1;
                                        height: 140px;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                    "
                                >
                                    <Package class="h-5 w-5 text-slate-300" />
                                </div>
                            </div>

                            <!-- Tombol bawah -->
                            <div
                                style="text-align: center; margin-top: 1.25rem"
                            >
                                <span
                                    style="
                                        display: inline-flex;
                                        align-items: center;
                                        gap: 0.3rem;
                                        border: 1.5px solid #2563eb;
                                        color: #2563eb;
                                        border-radius: 0.4rem;
                                        padding: 0.3rem 1rem;
                                        font-size: 0.65rem;
                                        font-weight: 700;
                                    "
                                >
                                    {{
                                        form.button_text || 'Lihat Semua Produk'
                                    }}
                                    <svg
                                        style="width: 0.7rem; height: 0.7rem"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2.5"
                                            d="M9 5l7 7-7 7"
                                        />
                                    </svg>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
