<script setup lang="ts">
import ConfirmDialog from '@/components/AlertDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import InputCurrency from '@/components/ui/input/InputCurrency.vue';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { PaginatedResponse } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import axios from 'axios';
import {
    Banknote,
    Box,
    ClipboardList,
    Download,
    ExternalLink,
    Image as ImageIcon,
    PackageSearch,
    Pencil,
    Plus,
    RefreshCw,
    ToggleRight,
    Trash,
    Trash2,
    Upload,
    FileText,
    X,
} from 'lucide-vue-next';
import { computed, h, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

interface Product {
    id: string;
    product_code: string | null;
    online_code: string | null;
    name: string;
    slug: string;
    category: string;
    category_id: string;
    image: string | null;
    min_price: number;
    max_price: number;
    total_stock: number;
    total_variant: number;
    is_active: boolean;
    brand?: string;
    brand_id?: string | null;
    warranty?: string | null;
    tags?: string[] | null;
}

const props = defineProps<{
    products: PaginatedResponse<Product>;
    brands: { id: string; name: string }[];
    categories: { id: string; name: string }[];
    filters?: {
        search?: string;
        category_id?: string;
        brand_id?: string;
        status?: string;
        price_min?: number | string | null;
        price_max?: number | string | null;
    };
    importErrors?: string[];
    importSummary?: string;
}>();

const brandOptions = computed(() =>
    [...props.brands]
        .sort((a, b) => a.name.localeCompare(b.name))
        .map((b) => ({ value: b.id, label: b.name })),
);
const categoryOptions = computed(() =>
    [...props.categories]
        .sort((a, b) => a.name.localeCompare(b.name))
        .map((c) => ({ value: c.id, label: c.name })),
);

// ─── Filter ───────────────────────────────────
const filterCategory = ref<string | null>(props.filters?.category_id ?? null);
const filterBrand = ref<string | null>(props.filters?.brand_id ?? null);
const filterStatus = ref<string | null>(props.filters?.status ?? null);
const filterPriceMin = ref<number | null>(
    props.filters?.price_min != null ? Number(props.filters.price_min) : null,
);
const filterPriceMax = ref<number | null>(
    props.filters?.price_max != null ? Number(props.filters.price_max) : null,
);
const tempPriceMin = ref<number | null>(filterPriceMin.value);
const tempPriceMax = ref<number | null>(filterPriceMax.value);
const isPricePopoverOpen = ref(false);

const hasPriceFilter = computed(
    () => filterPriceMin.value !== null || filterPriceMax.value !== null,
);

const hasActiveFilters = computed(
    () =>
        !!(
            filterCategory.value ||
            filterBrand.value ||
            filterStatus.value ||
            hasPriceFilter.value
        ),
);

const pricePresets = [
    { label: '< 1 Jt', min: null, max: 1000000 },
    { label: '1 – 5 Jt', min: 1000000, max: 5000000 },
    { label: '5 – 15 Jt', min: 5000000, max: 15000000 },
    { label: '15 – 30 Jt', min: 15000000, max: 30000000 },
    { label: '> 30 Jt', min: 30000000, max: null },
];

const isPresetSelected = (preset: { min: number | null; max: number | null }) => {
    return tempPriceMin.value === preset.min && tempPriceMax.value === preset.max;
};

const applyPreset = (preset: { min: number | null; max: number | null }) => {
    if (isPresetSelected(preset)) {
        tempPriceMin.value = null;
        tempPriceMax.value = null;
    } else {
        tempPriceMin.value = preset.min;
        tempPriceMax.value = preset.max;
    }
};

const formatCompact = (val: number): string => {
    if (val >= 1000000000) return `${val / 1000000000}M`;
    if (val >= 1000000) return `${val / 1000000}Jt`;
    if (val >= 1000) return `${val / 1000}rb`;
    return `Rp ${val.toLocaleString('id-ID')}`;
};

const priceFilterButtonLabel = computed(() => {
    if (filterPriceMin.value != null && filterPriceMax.value != null) {
        return `${formatCompact(filterPriceMin.value)} – ${formatCompact(filterPriceMax.value)}`;
    }
    if (filterPriceMin.value != null) {
        return `≥ ${formatCompact(filterPriceMin.value)}`;
    }
    if (filterPriceMax.value != null) {
        return `≤ ${formatCompact(filterPriceMax.value)}`;
    }
    return 'Rentang Harga';
});

const applyFilters = () =>
    handleFilterChange({
        category_id: filterCategory.value,
        brand_id: filterBrand.value,
        status: filterStatus.value,
        price_min: filterPriceMin.value,
        price_max: filterPriceMax.value,
    });

const confirmPriceFilter = () => {
    filterPriceMin.value = tempPriceMin.value;
    filterPriceMax.value = tempPriceMax.value;
    isPricePopoverOpen.value = false;
    applyFilters();
};

const resetFilters = () => {
    filterCategory.value = null;
    filterBrand.value = null;
    filterStatus.value = null;
    filterPriceMin.value = null;
    filterPriceMax.value = null;
    tempPriceMin.value = null;
    tempPriceMax.value = null;
    applyFilters();
};

watch(isPricePopoverOpen, (open) => {
    if (open) {
        tempPriceMin.value = filterPriceMin.value;
        tempPriceMax.value = filterPriceMax.value;
    }
});

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canCreate = computed(() => !!authPermissions['product-create']);
const canEdit = computed(() => !!authPermissions['product-edit']);
const canDelete = computed(() => !!authPermissions['product-delete']);

const {
    handlePageChange,
    handlePerPageChange,
    handleSearchChange,
    handleFilterChange,
} = useDataTable({
    routeName: 'master.products.index',
    componentKey: 'products',
});

const fmt = (n: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(n);

// ─── Delete ───────────────────────────────────
const deleteForm = useForm({ id: '', name: '' });
const isDeleteOpen = ref(false);
const isDeleteLoading = ref(false);

const openDeleteAlert = (product: Product) => {
    deleteForm.id = product.id;
    deleteForm.name = product.name;
    isDeleteOpen.value = true;
};

const onDelete = () => {
    isDeleteLoading.value = true;
    deleteForm.delete(route('master.products.destroy', deleteForm.id), {
        preserveScroll: true,
        onSuccess: () => {
            isDeleteOpen.value = false;
        },
        onFinish: () => {
            isDeleteLoading.value = false;
        },
    });
};

// ─── Import ───────────────────────────────────
const isImportOpen = ref(false);
const importTab = ref<'combined' | 'parent' | 'sku' | 'prices'>('combined');

const combinedForm = useForm({ file: null as File | null });
const parentForm = useForm({ file: null as File | null });
const skuForm = useForm({ file: null as File | null });
const combinedFileRef = ref<HTMLInputElement | null>(null);
const parentFileRef = ref<HTMLInputElement | null>(null);
const skuFileRef = ref<HTMLInputElement | null>(null);
const priceFileRef = ref<HTMLInputElement | null>(null);

const combinedFileName = ref('');
const parentFileName = ref('');
const skuFileName = ref('');
const priceFileName = ref('');

const priceForm = useForm({ file: null as File | null });

// ─── Async import status polling ──────────────
// Import file diproses di background job (bisa ratusan/ribuan baris tanpa
// kena timeout request), jadi hasilnya dicek berkala, bukan langsung dari
// response submit.
const isImportProcessing = ref(false);
const importRowErrors = ref<string[]>([]);

const pollImportStatus = (importId: string) => {
    isImportProcessing.value = true;
    importRowErrors.value = [];

    const check = async () => {
        try {
            const { data } = await axios.get(
                route('master.products.import.status', importId),
            );

            if (data.status === 'queued' || data.status === 'processing') {
                setTimeout(check, 2500);
                return;
            }

            isImportProcessing.value = false;
            importRowErrors.value = data.errors ?? [];

            if (data.status === 'done') {
                toast.success(data.summary ?? 'Import selesai.');
                router.reload({ only: ['products'] });
            } else {
                toast.error(data.summary ?? 'Import gagal diproses.');
            }
        } catch {
            isImportProcessing.value = false;
            toast.error('Gagal memeriksa status import.');
        }
    };

    check();
};

const onCombinedFile = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null;
    combinedForm.file = file;
    combinedFileName.value = file?.name ?? '';
};

const onParentFile = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null;
    parentForm.file = file;
    parentFileName.value = file?.name ?? '';
};

const onSkuFile = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null;
    skuForm.file = file;
    skuFileName.value = file?.name ?? '';
};

const onPriceFile = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null;
    priceForm.file = file;
    priceFileName.value = file?.name ?? '';
};

const onImportQueued = () => {
    const importId = (page.props.flash as any)?.import_id;
    isImportOpen.value = false;
    toast.info('File diterima, import sedang diproses di background...');
    if (importId) pollImportStatus(importId);
};

const submitCombined = () => {
    combinedForm.post(route('master.products.import.combined'), {
        forceFormData: true,
        onSuccess: () => {
            combinedForm.reset();
            combinedFileName.value = '';
            onImportQueued();
        },
    });
};

const submitParent = () => {
    parentForm.post(route('master.products.import.parent'), {
        forceFormData: true,
        onSuccess: () => {
            parentForm.reset();
            parentFileName.value = '';
            onImportQueued();
        },
    });
};

const submitSku = () => {
    skuForm.post(route('master.products.import.sku'), {
        forceFormData: true,
        onSuccess: () => {
            skuForm.reset();
            skuFileName.value = '';
            onImportQueued();
        },
    });
};

const submitPrices = () => {
    priceForm.post(route('master.products.import.prices'), {
        forceFormData: true,
        onSuccess: () => {
            priceForm.reset();
            priceFileName.value = '';
            onImportQueued();
        },
    });
};

// ─── Columns ──────────────────────────────────
const columns: ColumnDef<Product>[] = [
    {
        id: 'select',
        header: () =>
            h('input', {
                type: 'checkbox',
                checked:
                    props.products.data.length > 0 &&
                    selectedIds.value.size === props.products.data.length,
                onChange: toggleAll,
                class: 'cursor-pointer w-4 h-4 accent-primary',
            }),
        cell: ({ row }) =>
            h('input', {
                type: 'checkbox',
                checked: selectedIds.value.has(row.original.id),
                onChange: () => toggleSelect(row.original.id),
                onClick: (e: Event) => e.stopPropagation(),
                class: 'cursor-pointer w-4 h-4 accent-primary',
            }),
        enableSorting: false,
        size: 40,
    },
    {
        accessorKey: 'image',
        header: 'Produk',
        cell: ({ row }) => {
            const img = row.original.image;
            return h('div', { class: 'flex items-center gap-3 py-1' }, [
                h('div', { class: 'relative h-12 w-12 flex-shrink-0' }, [
                    h(
                        'div',
                        {
                            class: 'absolute inset-0 flex items-center justify-center rounded-lg border border-dashed bg-muted/50',
                        },
                        [
                            h(ImageIcon, {
                                class: 'h-5 w-5 text-muted-foreground opacity-30',
                            }),
                        ],
                    ),
                    img
                        ? h('img', {
                              src: `/storage/${img}`,
                              class: 'absolute inset-0 h-12 w-12 rounded-lg border object-cover bg-white',
                              onError: (e: Event) => {
                                  (e.target as HTMLImageElement).src =
                                      '/images/default.jpg';
                              },
                          })
                        : h('img', {
                              src: '/images/default.jpg',
                              class: 'absolute inset-0 h-12 w-12 rounded-lg border object-cover bg-white',
                          }),
                ]),
                h('div', { class: 'flex flex-col gap-0.5' }, [
                    h('div', { class: 'flex items-center gap-1.5' }, [
                        h(
                            'span',
                            { class: 'font-semibold text-sm' },
                            row.original.name,
                        ),
                        row.original.product_code
                            ? h(
                                  'span',
                                  {
                                      class: 'font-mono text-[10px] font-bold text-primary bg-primary/5 border border-primary/20 rounded px-1.5 py-0.5',
                                  },
                                  row.original.product_code,
                              )
                            : null,
                    ]),
                    h('div', { class: 'flex items-center gap-1.5' }, [
                        h(
                            Badge,
                            {
                                variant: 'secondary',
                                class: 'text-[10px] px-1.5 py-0 h-4',
                            },
                            () => row.original.brand || '—',
                        ),
                        h(
                            'span',
                            { class: 'text-[10px] text-muted-foreground' },
                            row.original.category,
                        ),
                    ]),
                ]),
            ]);
        },
    },
    {
        accessorKey: 'online_code',
        header: 'Online Code',
        cell: ({ row }) =>
            row.original.online_code
                ? h(
                      'span',
                      {
                          class: 'font-mono text-xs font-semibold text-blue-700 bg-blue-50 border border-blue-200 rounded px-1.5 py-0.5',
                      },
                      row.original.online_code,
                  )
                : h('span', { class: 'text-muted-foreground text-xs' }, '—'),
    },
    {
        accessorKey: 'price',
        header: 'Harga',
        cell: ({ row }) => {
            const min = row.original.min_price;
            const max = row.original.max_price;
            return h('div', { class: 'flex flex-col' }, [
                h(
                    'span',
                    { class: 'text-sm font-bold text-primary' },
                    fmt(min),
                ),
                min !== max
                    ? h(
                          'span',
                          { class: 'text-[10px] text-muted-foreground' },
                          `s/d ${fmt(max)}`,
                      )
                    : null,
            ]);
        },
    },
    {
        accessorKey: 'total_variant',
        header: 'Varian',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-sm font-medium' },
                `${row.original.total_variant} varian`,
            ),
    },
    {
        accessorKey: 'total_stock',
        header: 'Stok',
        cell: ({ row }) => {
            const stock = row.original.total_stock;
            const low = stock <= 5;
            return h('div', { class: 'flex items-center gap-1.5' }, [
                h(Box, {
                    class: `h-4 w-4 ${low ? 'text-destructive' : 'text-muted-foreground'}`,
                }),
                h('div', { class: 'flex flex-col' }, [
                    h(
                        'span',
                        {
                            class: `text-sm font-medium ${low ? 'text-destructive font-bold' : ''}`,
                        },
                        `${stock} unit`,
                    ),
                    low
                        ? h(
                              'span',
                              {
                                  class: 'text-[9px] uppercase font-black text-destructive tracking-wide',
                              },
                              'Stok Tipis!',
                          )
                        : null,
                ]),
            ]);
        },
    },
    {
        accessorKey: 'is_active',
        header: 'Status',
        cell: ({ row }) => {
            const product = row.original;
            return h(
                'div',
                {
                    class: 'flex items-center gap-2',
                    onClick: (e: Event) => e.stopPropagation(),
                },
                [
                    h(
                        'div',
                        { class: 'relative inline-flex h-5 w-9 items-center' },
                        [
                            h('input', {
                                type: 'checkbox',
                                checked: product.is_active,
                                disabled: !canEdit.value,
                                class: 'peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary disabled:cursor-not-allowed disabled:opacity-50',
                                onChange: () =>
                                    canEdit.value && toggleStatus(product),
                            }),
                            h('span', {
                                class: 'pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4',
                            }),
                        ],
                    ),
                    h(
                        'span',
                        {
                            class: `text-xs font-medium ${product.is_active ? 'text-emerald-600' : 'text-slate-400'}`,
                        },
                        product.is_active ? 'Aktif' : 'Draft',
                    ),
                ],
            );
        },
    },
];

const actionList = computed<ActionItem<Product>[]>(() => [
    {
        label: 'Lihat Detail',
        icon: ExternalLink,
        onClick: (p: Product) =>
            router.get(route('master.products.show', p.id)),
    },
    ...(canEdit.value
        ? [
              {
                  label: 'Edit Produk',
                  icon: Pencil,
                  // Tab baru — edit produk sering dibuka sambil tetap
                  // menahan posisi/filter daftar.
                  onClick: (p: Product) =>
                      window.open(
                          route('master.products.edit', p.id),
                          '_blank',
                      ),
              },
          ]
        : []),
    ...(canDelete.value
        ? [
              {
                  label: 'Hapus Produk',
                  icon: Trash2,
                  class: 'text-destructive focus:text-destructive',
                  onClick: (p: Product) => openDeleteAlert(p),
              },
          ]
        : []),
]);

// ─── Field definitions ────────────────────────────────
const PRODUCT_FIELDS = [
    { key: 'name', label: 'Nama' },
    { key: 'product_code', label: 'Kode Toko' },
    { key: 'category_id', label: 'Kategori' },
    { key: 'brand_id', label: 'Brand' },
    { key: 'warranty', label: 'Garansi' },
    { key: 'tags', label: 'Tags' },
    { key: 'short_description', label: 'Deskripsi Singkat' },
    { key: 'description', label: 'Deskripsi Lengkap' },
    { key: 'is_active', label: 'Status Aktif' },
    { key: 'images', label: 'Gambar' },
    { key: 'attributes', label: 'Varian / Atribut' },
    { key: 'specifications', label: 'Spesifikasi Teknis' },
    { key: 'performance', label: 'Performa Game/App' },
];

// Tidak bisa disamakan: unik per produk (kode & nama) atau isinya memang
// per-produk (gambar & varian).
const UNIFORM_LOCKED = ['product_code', 'name', 'images', 'attributes'];
const uniformFields = computed(() =>
    PRODUCT_FIELDS.filter((f) => !UNIFORM_LOCKED.includes(f.key)),
);

const SKU_FIELDS = [
    { key: 'price', label: 'Harga (Rp)' },
    { key: 'stock', label: 'Stok' },
    { key: 'weight', label: 'Berat (g)' },
    { key: 'warehouse_sku', label: 'SKU Gudang' },
    { key: 'length', label: 'Panjang (cm)' },
    { key: 'width', label: 'Lebar (cm)' },
    { key: 'height', label: 'Tinggi (cm)' },
];

// ─── Bulk SKU Update ──────────────────────────────────
interface SkuRow {
    id: string;
    product_id: string;
    product_name: string;
    product_code: string | null;
    sku_code: string;
    warehouse_sku: string | null;
    price: number;
    stock: number;
    weight: number;
    length: number | null;
    width: number | null;
    height: number | null;
}

const selectedIds = ref<Set<string>>(new Set());
const isBulkSkuOpen = ref(false);
const skuStep = ref<1 | 2>(1);
const selectedSkuFields = ref<string[]>([]);
const bulkSkuLoading = ref(false);
const bulkSkuSaving = ref(false);
const bulkSkuRows = ref<SkuRow[]>([]);
const bulkSkuError = ref<string | null>(null);

const toggleSelect = (id: string) => {
    const s = new Set(selectedIds.value);
    s.has(id) ? s.delete(id) : s.add(id);
    selectedIds.value = s;
};
const toggleAll = () => {
    if (selectedIds.value.size === props.products.data.length) {
        selectedIds.value = new Set();
    } else {
        selectedIds.value = new Set(props.products.data.map((p) => p.id));
    }
};

const openBulkSku = () => {
    skuStep.value = 1;
    selectedSkuFields.value = [];
    bulkSkuError.value = null;
    bulkSkuRows.value = [];
    isBulkSkuOpen.value = true;
};

const proceedSkuStep2 = async () => {
    skuStep.value = 2;
    bulkSkuLoading.value = true;
    bulkSkuError.value = null;
    try {
        const res = await axios.get(route('master.products.bulk-skus'), {
            params: { ids: Array.from(selectedIds.value) },
        });
        bulkSkuRows.value = res.data.skus.map((s: any) => ({
            ...s,
            price: parseFloat(s.price) || 0,
            weight: parseFloat(s.weight) || 0,
            length: s.length != null ? parseFloat(s.length) : null,
            width: s.width != null ? parseFloat(s.width) : null,
            height: s.height != null ? parseFloat(s.height) : null,
        }));
    } catch {
        bulkSkuError.value = 'Gagal memuat data SKU.';
    } finally {
        bulkSkuLoading.value = false;
    }
};

const saveBulkSku = async () => {
    bulkSkuSaving.value = true;
    bulkSkuError.value = null;
    try {
        await axios.patch(route('master.products.bulk-skus-update'), {
            skus: bulkSkuRows.value,
        });
        isBulkSkuOpen.value = false;
        selectedIds.value = new Set();
        router.reload();
    } catch (e: any) {
        bulkSkuError.value =
            e?.response?.data?.message ?? 'Gagal menyimpan perubahan.';
    } finally {
        bulkSkuSaving.value = false;
    }
};

const toggleStatus = (product: Product) => {
    router.patch(
        route('master.products.toggle-status', product.id),
        {},
        { preserveScroll: true },
    );
};

const isBulkStatusOpen = ref(false);
const bulkStatusLoading = ref(false);
const bulkToggleStatus = async () => {
    bulkStatusLoading.value = true;
    try {
        await axios.patch(route('master.products.bulk-toggle-status'), {
            ids: Array.from(selectedIds.value),
        });
        isBulkStatusOpen.value = false;
        selectedIds.value = new Set();
        router.reload();
    } finally {
        bulkStatusLoading.value = false;
    }
};

// ─── Bulk Product Update ──────────────────────────────────
interface ProductRow {
    id: string;
    product_code: string | null;
    name: string;
    brand_id: string | null;
    category_id: string;
    warranty: string | null;
    tags: string;
}

const isBulkProductOpen = ref(false);
const productStep = ref<1 | 2>(1);
const selectedProductFields = ref<string[]>([]);
const bulkProductSaving = ref(false);
const bulkProductError = ref<string | null>(null);
const bulkProductRows = ref<ProductRow[]>([]);

// Mode "samakan": isi sekali, berlaku untuk semua produk terpilih.
const uniformMode = ref(false);
const productFieldOptions = computed(() =>
    uniformMode.value ? uniformFields.value : PRODUCT_FIELDS,
);

watch(uniformMode, (on) => {
    if (on) {
        selectedProductFields.value = selectedProductFields.value.filter(
            (k) => !UNIFORM_LOCKED.includes(k),
        );
    }
});

const allFieldsSelected = computed(
    () =>
        selectedProductFields.value.length === productFieldOptions.value.length,
);
const toggleAllFields = () => {
    selectedProductFields.value = allFieldsSelected.value
        ? []
        : productFieldOptions.value.map((f) => f.key);
};

const openBulkProduct = () => {
    productStep.value = 1;
    selectedProductFields.value = [];
    uniformMode.value = false;
    bulkProductError.value = null;
    isBulkProductOpen.value = true;
};

const proceedProductStep2 = () => {
    isBulkProductOpen.value = false;
    router.get(route('master.products.bulk-edit'), {
        ids: Array.from(selectedIds.value),
        fields: selectedProductFields.value,
        ...(uniformMode.value ? { uniform: 1 } : {}),
    });
};

const saveBulkProduct = async () => {
    bulkProductSaving.value = true;
    bulkProductError.value = null;
    try {
        await axios.patch(route('master.products.bulk-update'), {
            products: bulkProductRows.value,
        });
        isBulkProductOpen.value = false;
        selectedIds.value = new Set();
        router.reload();
    } catch (e: any) {
        bulkProductError.value =
            e?.response?.data?.message ?? 'Gagal menyimpan perubahan.';
    } finally {
        bulkProductSaving.value = false;
    }
};

// ─── Bulk Delete ──────────────────────────────────────
const isBulkDeleteOpen = ref(false);
const bulkDeleteLoading = ref(false);

const bulkDestroy = async () => {
    bulkDeleteLoading.value = true;
    try {
        await axios.delete(route('master.products.bulk-destroy'), {
            data: { ids: Array.from(selectedIds.value) },
        });
        isBulkDeleteOpen.value = false;
        selectedIds.value = new Set();
        router.reload();
    } finally {
        bulkDeleteLoading.value = false;
    }
};

const fmtNum = (n: number) => new Intl.NumberFormat('id-ID').format(n);

const breadcrumbs = [{ title: 'Produk', href: route('master.products.index') }];
</script>

<template>
    <Head title="Produk" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Produk</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola katalog produk, varian harga, dan stok.
                    </p>
                </div>
                <div
                    class="flex items-center gap-2"
                    data-tour="product-action-bar"
                >
                    <template v-if="selectedIds.size > 0">
                        <Button
                            variant="outline"
                            class="gap-2 border-slate-300 text-slate-600 hover:bg-slate-50"
                            :disabled="bulkStatusLoading"
                            @click="isBulkStatusOpen = true"
                        >
                            <ToggleRight class="h-4 w-4" /> Ganti Status
                            <Badge
                                class="ml-1 border-slate-200 bg-slate-100 text-slate-600"
                                >{{ selectedIds.size }}</Badge
                            >
                        </Button>
                        <Button
                            v-if="canDelete"
                            variant="outline"
                            class="gap-2 border-destructive/40 text-destructive hover:bg-destructive/5"
                            @click="isBulkDeleteOpen = true"
                        >
                            <Trash class="h-4 w-4" /> Hapus
                            <Badge
                                class="ml-1 border-destructive/20 bg-destructive/10 text-destructive"
                                >{{ selectedIds.size }}</Badge
                            >
                        </Button>
                        <Button
                            variant="outline"
                            class="gap-2 border-blue-300 text-blue-700 hover:bg-blue-50"
                            @click="openBulkProduct"
                        >
                            <ClipboardList class="h-4 w-4" /> Edit Produk
                            <Badge
                                class="ml-1 border-blue-200 bg-blue-100 text-blue-700"
                                >{{ selectedIds.size }}</Badge
                            >
                        </Button>
                        <Button
                            variant="outline"
                            class="gap-2 border-orange-300 text-orange-700 hover:bg-orange-50"
                            data-tour="product-bulk-sku-btn"
                            @click="openBulkSku"
                        >
                            <PackageSearch class="h-4 w-4" />
                            Update SKU
                            <Badge
                                class="ml-1 border-orange-200 bg-orange-100 text-orange-700"
                                >{{ selectedIds.size }}</Badge
                            >
                        </Button>
                    </template>
                    <Button
                        variant="outline"
                        class="gap-2"
                        data-tour="product-import-export"
                        @click="isImportOpen = true"
                    >
                        <Upload class="h-4 w-4" /> Import
                    </Button>
                    <Button
                        variant="outline"
                        class="gap-2"
                        @click="router.get(route('master.products.catalog'))"
                    >
                        <FileText class="h-4 w-4" /> Generate Katalog
                    </Button>
                    <Button
                        v-if="canCreate"
                        class="gap-2"
                        data-tour="product-add-btn"
                        @click="router.get(route('master.products.create'))"
                    >
                        <Plus class="h-4 w-4" /> Tambah Produk
                    </Button>
                </div>
            </div>

            <!-- Import sedang diproses di background -->
            <div
                v-if="isImportProcessing"
                class="flex items-center gap-2 rounded-lg border border-primary/30 bg-primary/5 p-4"
            >
                <RefreshCw class="h-4 w-4 animate-spin text-primary" />
                <p class="text-sm font-medium text-primary">
                    Import sedang diproses di background, hasilnya akan muncul
                    otomatis...
                </p>
            </div>

            <!-- Per-row import errors -->
            <div
                v-if="importRowErrors.length"
                class="space-y-1 rounded-lg border border-destructive/30 bg-destructive/5 p-4"
            >
                <p class="text-sm font-semibold text-destructive">
                    Beberapa baris dilewati:
                </p>
                <ul
                    class="list-inside list-disc space-y-0.5 text-xs text-destructive/80"
                >
                    <li v-for="(err, i) in importRowErrors" :key="i">
                        {{ err }}
                    </li>
                </ul>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="product-table"
            >
                <DataTable
                    :data="props.products.data"
                    :columns="columns"
                    :total="props.products.total"
                    :per-page="props.products.per_page"
                    :current-page="props.products.current_page"
                    :actions="true"
                    :action-list="actionList"
                    search-placeholder="Cari produk..."
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                    @search-change="handleSearchChange"
                >
                    <template #filters>
                        <div class="w-44">
                            <ComboBox
                                v-model="filterCategory"
                                :options="categoryOptions"
                                placeholder="Semua Kategori"
                                search-placeholder="Cari kategori..."
                                @update:model-value="applyFilters"
                            />
                        </div>
                        <div class="w-44">
                            <ComboBox
                                v-model="filterBrand"
                                :options="brandOptions"
                                placeholder="Semua Brand"
                                search-placeholder="Cari brand..."
                                @update:model-value="applyFilters"
                            />
                        </div>
                        <Select
                            :model-value="filterStatus ?? undefined"
                            @update:model-value="
                                (val) => {
                                    filterStatus = val as string;
                                    applyFilters();
                                }
                            "
                        >
                            <SelectTrigger class="h-9 w-36">
                                <SelectValue placeholder="Semua Status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="active">Aktif</SelectItem>
                                <SelectItem value="draft">Draft</SelectItem>
                            </SelectContent>
                        </Select>

                        <!-- Filter Rentang Harga -->
                        <Popover v-model:open="isPricePopoverOpen">
                            <PopoverTrigger as-child>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="h-9 gap-2 border-dashed"
                                    :class="{
                                        'border-primary bg-primary/5 font-medium text-primary':
                                            hasPriceFilter,
                                    }"
                                >
                                    <Banknote class="h-4 w-4" />
                                    <span>{{ priceFilterButtonLabel }}</span>
                                    <span
                                        v-if="hasPriceFilter"
                                        class="ml-0.5 rounded-full bg-primary/20 px-1.5 py-0.5 text-[10px] font-bold text-primary"
                                    >
                                        ✓
                                    </span>
                                </Button>
                            </PopoverTrigger>
                            <PopoverContent class="w-80 p-4" align="start">
                                <div class="space-y-3">
                                    <div
                                        class="flex items-center justify-between border-b pb-2"
                                    >
                                        <span class="text-xs font-semibold"
                                            >Filter Rentang Harga</span
                                        >
                                        <button
                                            v-if="
                                                tempPriceMin !== null ||
                                                tempPriceMax !== null
                                            "
                                            type="button"
                                            class="text-[11px] text-muted-foreground transition-colors hover:text-destructive"
                                            @click="
                                                tempPriceMin = null;
                                                tempPriceMax = null;
                                            "
                                        >
                                            Reset
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div class="space-y-1">
                                            <label
                                                class="text-[11px] font-medium text-muted-foreground"
                                                >Harga Min</label
                                            >
                                            <InputCurrency
                                                v-model="tempPriceMin"
                                                placeholder="Rp Min"
                                                class="h-8 text-xs"
                                            />
                                        </div>
                                        <div class="space-y-1">
                                            <label
                                                class="text-[11px] font-medium text-muted-foreground"
                                                >Harga Max</label
                                            >
                                            <InputCurrency
                                                v-model="tempPriceMax"
                                                placeholder="Rp Max"
                                                class="h-8 text-xs"
                                            />
                                        </div>
                                    </div>
                                    <!-- Preset Pilihan Cepat -->
                                    <div class="space-y-1 pt-1">
                                        <span
                                            class="text-[10px] text-muted-foreground"
                                            >Pilihan Cepat:</span
                                        >
                                        <div class="flex flex-wrap gap-1.5">
                                            <Button
                                                v-for="preset in pricePresets"
                                                :key="preset.label"
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                class="h-6 px-2 text-[11px]"
                                                :class="{
                                                    'border-primary bg-primary/10 font-semibold text-primary':
                                                        isPresetSelected(preset),
                                                }"
                                                @click="applyPreset(preset)"
                                            >
                                                {{ preset.label }}
                                            </Button>
                                        </div>
                                    </div>
                                    <div
                                        class="flex items-center justify-end gap-2 border-t pt-2.5"
                                    >
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            class="h-7 text-xs"
                                            @click="isPricePopoverOpen = false"
                                        >
                                            Batal
                                        </Button>
                                        <Button
                                            type="button"
                                            size="sm"
                                            class="h-7 text-xs"
                                            @click="confirmPriceFilter"
                                        >
                                            Terapkan
                                        </Button>
                                    </div>
                                </div>
                            </PopoverContent>
                        </Popover>

                        <Button
                            v-if="hasActiveFilters"
                            variant="ghost"
                            size="sm"
                            class="h-9 gap-1.5 text-muted-foreground"
                            @click="resetFilters"
                        >
                            <X class="h-3.5 w-3.5" /> Reset Filter
                        </Button>
                    </template>
                </DataTable>
            </div>
        </div>

        <!-- Import Dialog -->
        <Dialog v-model:open="isImportOpen">
            <DialogContent class="flex max-h-[90vh] max-w-3xl flex-col">
                <DialogHeader class="shrink-0">
                    <DialogTitle>Import Produk</DialogTitle>
                    <DialogDescription>
                        Import produk menggunakan file Excel (.xlsx) atau CSV.
                        Download template terlebih dahulu sebagai panduan.
                    </DialogDescription>
                </DialogHeader>

                <Tabs
                    v-model="importTab"
                    class="mt-2 flex min-h-0 flex-1 flex-col"
                >
                    <TabsList class="w-full shrink-0">
                        <TabsTrigger value="combined" class="flex-1"
                            >Produk + SKU</TabsTrigger
                        >
                        <TabsTrigger value="parent" class="flex-1"
                            >Produk Saja</TabsTrigger
                        >
                        <TabsTrigger value="sku" class="flex-1"
                            >SKU Saja</TabsTrigger
                        >
                        <TabsTrigger value="prices" class="flex-1"
                            >Update Harga</TabsTrigger
                        >
                    </TabsList>

                    <!-- Tab Combined -->
                    <TabsContent
                        value="combined"
                        class="mt-4 flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto pr-1"
                    >
                        <div
                            class="space-y-1 rounded-lg border border-green-200 bg-green-50 p-3 text-xs text-green-800"
                        >
                            <p class="font-semibold">
                                Import Produk + SKU Sekaligus ✓ Rekomendasi
                            </p>
                            <p>
                                Satu file untuk semua: data produk dan semua
                                varian SKU. Baris dengan
                                <code class="rounded bg-green-100 px-1"
                                    >product_code</code
                                >
                                atau nama yang sama otomatis dikelompokkan
                                sebagai satu produk multi-varian.
                            </p>
                            <p>
                                <code class="rounded bg-green-100 px-1"
                                    >online_code</code
                                >
                                dan
                                <code class="rounded bg-green-100 px-1"
                                    >sku_code</code
                                >
                                di-generate otomatis — tidak perlu diisi.
                            </p>
                        </div>

                        <div
                            class="flex items-center gap-3 rounded-lg border border-green-200 bg-green-50 p-3"
                        >
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-green-800">
                                    Langkah 1 — Download Template
                                </p>
                                <p class="mt-0.5 text-[11px] text-green-700">
                                    Template berisi semua kolom: produk + SKU
                                    dalam satu sheet.
                                </p>
                            </div>
                            <a
                                :href="
                                    route(
                                        'master.products.import.template-combined',
                                    )
                                "
                                class="flex items-center gap-1.5 rounded-lg border border-green-300 bg-white px-3 py-2 text-xs font-semibold whitespace-nowrap text-green-800 transition-colors hover:bg-green-50"
                            >
                                <Download class="h-3.5 w-3.5" /> Download
                                Template
                            </a>
                        </div>
                        <p
                            class="-mb-1 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            Langkah 2 — Import file yang sudah diisi
                        </p>
                        <div>
                            <label
                                class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed border-muted-foreground/20 p-6 transition-colors hover:bg-muted/30"
                                @click="combinedFileRef?.click()"
                            >
                                <Upload class="h-5 w-5 text-muted-foreground" />
                                <span class="text-sm text-muted-foreground">
                                    {{
                                        combinedFileName ||
                                        'Pilih file .xlsx / .csv ...'
                                    }}
                                </span>
                            </label>
                            <input
                                ref="combinedFileRef"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                                @change="onCombinedFile"
                            />
                        </div>
                        <Button
                            class="w-full shrink-0 gap-2"
                            :disabled="
                                !combinedForm.file || combinedForm.processing
                            "
                            @click="submitCombined"
                        >
                            <Upload class="h-4 w-4" />
                            {{
                                combinedForm.processing
                                    ? 'Mengimpor...'
                                    : 'Import Produk + SKU'
                            }}
                        </Button>
                    </TabsContent>

                    <!-- Tab Parent -->
                    <TabsContent
                        value="parent"
                        class="mt-4 flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto pr-1"
                    >
                        <div
                            class="space-y-1 rounded-lg border border-blue-200 bg-blue-50 p-3 text-xs text-blue-700"
                        >
                            <p class="font-semibold">
                                Template Produk (Parent)
                            </p>
                            <p>
                                Berisi data utama produk: nama, kategori, brand,
                                deskripsi, garansi, dimensi, dan nama atribut.
                            </p>
                            <p class="italic">
                                ⚠ Gunakan tab "Produk + SKU" untuk import
                                sekaligus.
                            </p>
                        </div>

                        <div
                            class="flex items-center gap-3 rounded-lg border border-blue-200 bg-blue-50 p-3"
                        >
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-blue-700">
                                    Langkah 1 — Download Template
                                </p>
                                <p class="mt-0.5 text-[11px] text-blue-600">
                                    Download template, isi data produk sesuai
                                    kolom yang tersedia, lalu import.
                                </p>
                            </div>
                            <a
                                :href="
                                    route(
                                        'master.products.import.template-parent',
                                    )
                                "
                                class="flex items-center gap-1.5 rounded-lg border border-blue-300 bg-white px-3 py-2 text-xs font-semibold whitespace-nowrap text-blue-700 transition-colors hover:bg-blue-50"
                            >
                                <Download class="h-3.5 w-3.5" /> Download
                                Template
                            </a>
                        </div>
                        <p
                            class="-mb-1 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            Langkah 2 — Import file yang sudah diisi
                        </p>
                        <div>
                            <label
                                class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed border-muted-foreground/20 p-6 transition-colors hover:bg-muted/30"
                                @click="parentFileRef?.click()"
                            >
                                <Upload class="h-5 w-5 text-muted-foreground" />
                                <span class="text-sm text-muted-foreground">
                                    {{
                                        parentFileName ||
                                        'Pilih file .xlsx / .csv ...'
                                    }}
                                </span>
                            </label>
                            <input
                                ref="parentFileRef"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                                @change="onParentFile"
                            />
                        </div>
                        <Button
                            class="w-full shrink-0 gap-2"
                            :disabled="
                                !parentForm.file || parentForm.processing
                            "
                            @click="submitParent"
                        >
                            <Upload class="h-4 w-4" />
                            {{
                                parentForm.processing
                                    ? 'Mengimpor...'
                                    : 'Import Produk'
                            }}
                        </Button>

                        <!-- Ketentuan kolom Parent -->
                        <div>
                            <p
                                class="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Ketentuan Kolom
                            </p>
                            <div
                                class="overflow-hidden rounded-lg border text-xs"
                            >
                                <table class="w-full">
                                    <thead class="bg-muted/60">
                                        <tr
                                            class="text-left text-[10px] tracking-wider text-muted-foreground uppercase"
                                        >
                                            <th
                                                class="w-36 px-3 py-2 font-bold"
                                            >
                                                Kolom
                                            </th>
                                            <th
                                                class="w-20 px-3 py-2 font-bold"
                                            >
                                                Status
                                            </th>
                                            <th class="px-3 py-2 font-bold">
                                                Ketentuan
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y">
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                product_code
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Kode Toko produk, maks 30
                                                karakter. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >GPU-001</span
                                                >. Kosongkan untuk
                                                auto-generate. Harus unik.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                name
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-semibold text-destructive"
                                                    >Wajib</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Nama lengkap produk, maks 255
                                                karakter. Harus unik di sistem.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                category
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-semibold text-destructive"
                                                    >Wajib</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Nama kategori yang sudah ada di
                                                sistem (tidak case-sensitif).
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                brand
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Nama brand yang sudah ada di
                                                sistem (tidak case-sensitif).
                                                Kosongkan jika tidak ada.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                short_description
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Deskripsi singkat 1–2 kalimat,
                                                maks 500 karakter.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                description
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-semibold text-destructive"
                                                    >Wajib</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Deskripsi lengkap produk. Boleh
                                                panjang.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                warranty
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Keterangan garansi. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >12 Bulan Resmi</span
                                                >.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                tags
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Kata kunci, pisahkan dengan
                                                koma. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >gaming, nvidia</span
                                                >.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                is_active
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >1</span
                                                >
                                                = Aktif,
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >0</span
                                                >
                                                = Draft. Default: 1.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                attribute_names
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Nama atribut varian, pisahkan
                                                koma. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >Warna, Ukuran</span
                                                >.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                image_urls
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                URL gambar produk, pisahkan
                                                dengan koma untuk beberapa
                                                gambar. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >https://...</span
                                                >. Gambar diunduh otomatis di
                                                background. Format: jpg, png,
                                                webp, gif. Maks 10MB/gambar.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </TabsContent>

                    <!-- Tab Update Harga -->
                    <TabsContent
                        value="prices"
                        class="mt-4 flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto pr-1"
                    >
                        <div
                            class="space-y-1 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-700"
                        >
                            <p class="font-semibold">Update Harga Massal</p>
                            <p>
                                Perbarui
                                <span class="font-semibold">harga jual</span>
                                dan
                                <span class="font-semibold">harga modal</span>
                                semua SKU sekaligus tanpa mengubah data lain.
                            </p>
                            <p class="italic">
                                ⚠ Pilih SKU dari dropdown di kolom A, harga lama
                                akan terisi otomatis. Ubah harga di kolom yang
                                tersedia lalu import.
                            </p>
                        </div>

                        <div
                            class="flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50 p-3"
                        >
                            <div class="flex-1">
                                <p
                                    class="text-xs font-semibold text-emerald-700"
                                >
                                    Langkah 1 — Download Template
                                </p>
                                <p class="mt-0.5 text-[11px] text-emerald-600">
                                    Template berisi dropdown SKU sistem. Pilih
                                    SKU, harga lama otomatis muncul. Isi harga
                                    baru lalu import.
                                </p>
                            </div>
                            <a
                                :href="route('master.products.export.prices')"
                                class="flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-white px-3 py-2 text-xs font-semibold whitespace-nowrap text-emerald-700 transition-colors hover:bg-emerald-50"
                            >
                                <Download class="h-3.5 w-3.5" /> Download
                                Template
                            </a>
                        </div>

                        <p
                            class="-mb-1 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            Langkah 2 — Import file yang sudah diisi
                        </p>
                        <div>
                            <label
                                class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed border-muted-foreground/20 p-6 transition-colors hover:bg-muted/30"
                                @click="priceFileRef?.click()"
                            >
                                <Upload class="h-5 w-5 text-muted-foreground" />
                                <span class="text-sm text-muted-foreground">
                                    {{
                                        priceFileName ||
                                        'Pilih file .xlsx / .csv ...'
                                    }}
                                </span>
                            </label>
                            <input
                                ref="priceFileRef"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                                @change="onPriceFile"
                            />
                        </div>
                        <Button
                            class="w-full shrink-0 gap-2 bg-emerald-600 hover:bg-emerald-700"
                            :disabled="!priceForm.file || priceForm.processing"
                            @click="submitPrices"
                        >
                            <RefreshCw class="h-4 w-4" />
                            {{
                                priceForm.processing
                                    ? 'Memperbarui...'
                                    : 'Update Harga'
                            }}
                        </Button>

                        <!-- Ketentuan kolom Update Harga -->
                        <div>
                            <p
                                class="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Ketentuan Kolom
                            </p>
                            <div
                                class="overflow-hidden rounded-lg border text-xs"
                            >
                                <table class="w-full">
                                    <thead class="bg-muted/60">
                                        <tr
                                            class="text-left text-[10px] tracking-wider text-muted-foreground uppercase"
                                        >
                                            <th
                                                class="w-36 px-3 py-2 font-bold"
                                            >
                                                Kolom
                                            </th>
                                            <th
                                                class="w-20 px-3 py-2 font-bold"
                                            >
                                                Status
                                            </th>
                                            <th class="px-3 py-2 font-bold">
                                                Ketentuan
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y">
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                sku_code
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-semibold text-destructive"
                                                    >Wajib</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Pilih SKU dari dropdown di kolom
                                                A. Memuat semua SKU yang ada di
                                                sistem.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                warehouse_sku
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-medium text-emerald-600"
                                                    >Otomatis</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                SKU Gudang, terisi otomatis dari
                                                sistem. Jangan diubah manual.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                current_price
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-medium text-emerald-600"
                                                    >Otomatis</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Harga jual saat ini, terisi
                                                otomatis sebagai referensi.
                                                Jangan diubah.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                price
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-semibold text-destructive"
                                                    >Wajib</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Harga jual baru dalam Rupiah.
                                                Angka bulat tanpa titik/koma.
                                                Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >17500000</span
                                                >.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </TabsContent>

                    <!-- Tab SKU -->
                    <TabsContent
                        value="sku"
                        class="mt-4 flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto pr-1"
                    >
                        <div
                            class="space-y-1 rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-700"
                        >
                            <p class="font-semibold">
                                Template SKU / Varian (Child)
                            </p>
                            <p>
                                Berisi data varian per produk: atribut, harga,
                                stok, berat, SKU Gudang.
                            </p>
                            <p class="italic">
                                ⚠ Produk harus sudah ada di sistem (import
                                parent terlebih dahulu).
                            </p>
                        </div>

                        <div
                            class="flex items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3"
                        >
                            <div class="flex-1">
                                <p class="text-xs font-semibold text-amber-700">
                                    Langkah 1 — Download Template
                                </p>
                                <p class="mt-0.5 text-[11px] text-amber-600">
                                    Download template, isi data SKU/varian
                                    sesuai kolom yang tersedia, lalu import.
                                </p>
                            </div>
                            <a
                                :href="
                                    route('master.products.import.template-sku')
                                "
                                class="flex items-center gap-1.5 rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs font-semibold whitespace-nowrap text-amber-700 transition-colors hover:bg-amber-50"
                            >
                                <Download class="h-3.5 w-3.5" /> Download
                                Template
                            </a>
                        </div>
                        <p
                            class="-mb-1 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                        >
                            Langkah 2 — Import file yang sudah diisi
                        </p>
                        <div>
                            <label
                                class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border-2 border-dashed border-muted-foreground/20 p-6 transition-colors hover:bg-muted/30"
                                @click="skuFileRef?.click()"
                            >
                                <Upload class="h-5 w-5 text-muted-foreground" />
                                <span class="text-sm text-muted-foreground">
                                    {{
                                        skuFileName ||
                                        'Pilih file .xlsx / .csv ...'
                                    }}
                                </span>
                            </label>
                            <input
                                ref="skuFileRef"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="hidden"
                                @change="onSkuFile"
                            />
                        </div>
                        <Button
                            class="w-full shrink-0 gap-2"
                            :disabled="!skuForm.file || skuForm.processing"
                            @click="submitSku"
                        >
                            <Upload class="h-4 w-4" />
                            {{
                                skuForm.processing
                                    ? 'Mengimpor...'
                                    : 'Import SKU'
                            }}
                        </Button>

                        <!-- Ketentuan kolom SKU -->
                        <div>
                            <p
                                class="mb-2 text-xs font-semibold tracking-wider text-muted-foreground uppercase"
                            >
                                Ketentuan Kolom
                            </p>
                            <div
                                class="overflow-hidden rounded-lg border text-xs"
                            >
                                <table class="w-full">
                                    <thead class="bg-muted/60">
                                        <tr
                                            class="text-left text-[10px] tracking-wider text-muted-foreground uppercase"
                                        >
                                            <th
                                                class="w-36 px-3 py-2 font-bold"
                                            >
                                                Kolom
                                            </th>
                                            <th
                                                class="w-20 px-3 py-2 font-bold"
                                            >
                                                Status
                                            </th>
                                            <th class="px-3 py-2 font-bold">
                                                Ketentuan
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y">
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                product_code
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-semibold text-destructive"
                                                    >Wajib</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Kode Toko produk parent yang
                                                sudah ada. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >GPU-001</span
                                                >.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                attribute_N_name
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Nama atribut ke-N. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >attribute_1_name</span
                                                >
                                                →
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >Warna</span
                                                >.
                                                <span
                                                    class="mt-1 block font-medium text-primary"
                                                    >Tambah kolom baru dengan
                                                    pola
                                                    <span
                                                        class="rounded bg-primary/10 px-1 font-mono"
                                                        >attribute_3_name</span
                                                    >,
                                                    <span
                                                        class="rounded bg-primary/10 px-1 font-mono"
                                                        >attribute_4_name</span
                                                    >, dst. — sistem akan
                                                    otomatis membacanya.</span
                                                >
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                attribute_N_value
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Nilai atribut ke-N, harus
                                                berpasangan dengan
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >attribute_N_name</span
                                                >. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >Hitam</span
                                                >,
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >8GB</span
                                                >.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                warehouse_sku
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                SKU Gudang — kode dari sistem
                                                manajemen gudang eksternal.
                                                Harus unik jika diisi.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                price
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-semibold text-destructive"
                                                    >Wajib</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Harga jual dalam Rupiah, angka
                                                bulat tanpa titik/koma. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >17500000</span
                                                >.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                stock
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-semibold text-destructive"
                                                    >Wajib</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Jumlah stok awal. Angka bulat,
                                                minimal
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >0</span
                                                >.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                weight
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="font-semibold text-destructive"
                                                    >Wajib</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Berat dalam
                                                <span class="font-semibold"
                                                    >gram</span
                                                >, angka desimal, minimal 1.
                                                Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >1450</span
                                                >.
                                            </td>
                                        </tr>
                                        <tr class="hover:bg-muted/20">
                                            <td
                                                class="px-3 py-2 font-mono text-[11px]"
                                            >
                                                length / width / height
                                            </td>
                                            <td class="px-3 py-2">
                                                <span
                                                    class="text-muted-foreground"
                                                    >Opsional</span
                                                >
                                            </td>
                                            <td
                                                class="px-3 py-2 text-muted-foreground"
                                            >
                                                Dimensi paket dalam
                                                <span class="font-semibold"
                                                    >cm</span
                                                >, angka desimal. Contoh:
                                                <span
                                                    class="rounded bg-muted px-1 font-mono"
                                                    >33.9</span
                                                >.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </TabsContent>
                </Tabs>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            v-model:open="isDeleteOpen"
            title="Hapus Produk?"
            :description="`Produk '${deleteForm.name}' beserta semua varian dan datanya akan dihapus permanen. Lanjutkan?`"
            confirm-text="Ya, Hapus"
            variant="destructive"
            :is-loading="isDeleteLoading"
            @confirm="onDelete"
        />

        <ConfirmDialog
            v-model:open="isBulkDeleteOpen"
            title="Hapus Produk Terpilih?"
            :description="`${selectedIds.size} produk beserta semua varian dan datanya akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.`"
            confirm-text="Ya, Hapus Semua"
            variant="destructive"
            :is-loading="bulkDeleteLoading"
            @confirm="bulkDestroy"
        />

        <ConfirmDialog
            v-model:open="isBulkStatusOpen"
            title="Ubah Status Produk Terpilih?"
            :description="`Apakah Anda yakin ingin mengubah status aktif/non-aktif untuk ${selectedIds.size} produk terpilih?`"
            confirm-text="Ya, Ubah Status"
            variant="default"
            :is-loading="bulkStatusLoading"
            @confirm="bulkToggleStatus"
        />

        <!-- Bulk Product Update Dialog -->
        <Dialog v-model:open="isBulkProductOpen">
            <DialogContent
                :class="
                    productStep === 1
                        ? 'max-w-2xl'
                        : 'max-h-[92vh] w-[95vw] !max-w-[95vw] sm:!max-w-[95vw]'
                "
                class="flex flex-col"
            >
                <DialogHeader class="shrink-0">
                    <DialogTitle class="flex items-center gap-2">
                        <ClipboardList class="h-5 w-5 text-blue-500" />
                        Update Produk — {{ selectedIds.size }} produk dipilih
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            productStep === 1
                                ? 'Pilih kolom yang ingin diedit.'
                                : 'Edit nilai untuk setiap produk yang dipilih.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <!-- Step 1: pilih kolom -->
                <div v-if="productStep === 1" class="mt-4 space-y-3">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <label
                            class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed px-4 py-3 transition-colors hover:bg-muted/40"
                            :class="
                                allFieldsSelected
                                    ? 'border-primary bg-primary/5'
                                    : 'border-muted'
                            "
                        >
                            <input
                                type="checkbox"
                                :checked="allFieldsSelected"
                                :indeterminate="
                                    selectedProductFields.length > 0 &&
                                    !allFieldsSelected
                                "
                                class="h-4 w-4 accent-primary"
                                @change="toggleAllFields"
                            />
                            <span
                                class="text-sm font-medium text-muted-foreground"
                                >Pilih Semua</span
                            >
                        </label>

                        <label
                            class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed px-4 py-3 transition-colors hover:bg-muted/40"
                            :class="
                                uniformMode
                                    ? 'border-primary bg-primary/5'
                                    : 'border-muted'
                            "
                        >
                            <input
                                type="checkbox"
                                v-model="uniformMode"
                                class="h-4 w-4 accent-primary"
                            />
                            <span class="min-w-0">
                                <span class="block text-sm font-medium"
                                    >Samakan Semua Produk</span
                                >
                                <span
                                    class="block text-[11px] text-muted-foreground"
                                    >Isi sekali, berlaku untuk semua produk
                                    terpilih</span
                                >
                            </span>
                        </label>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <label
                            v-for="f in PRODUCT_FIELDS"
                            :key="f.key"
                            class="flex items-center gap-3 rounded-lg border px-3 py-2.5 transition-colors"
                            :class="[
                                uniformMode && UNIFORM_LOCKED.includes(f.key)
                                    ? 'cursor-not-allowed border-muted opacity-40'
                                    : 'cursor-pointer hover:bg-muted/40',
                                selectedProductFields.includes(f.key)
                                    ? 'border-primary bg-primary/5'
                                    : 'border-muted',
                            ]"
                            :title="
                                uniformMode && UNIFORM_LOCKED.includes(f.key)
                                    ? 'Tidak bisa disamakan — nilainya unik/khusus per produk'
                                    : undefined
                            "
                        >
                            <input
                                type="checkbox"
                                :value="f.key"
                                v-model="selectedProductFields"
                                :disabled="
                                    uniformMode &&
                                    UNIFORM_LOCKED.includes(f.key)
                                "
                                class="h-4 w-4 accent-primary"
                            />
                            <span class="truncate text-xs font-semibold text-foreground/80">{{ f.label }}</span>
                        </label>
                    </div>
                </div>

                <!-- Step 2: tabel edit -->
                <div v-else class="mt-2 min-h-0 flex-1 overflow-auto">
                    <div
                        v-if="bulkProductError"
                        class="mb-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
                    >
                        {{ bulkProductError }}
                    </div>
                    <table class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="sticky top-0 bg-muted/50">
                                <th
                                    class="border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Produk
                                </th>
                                <th
                                    v-if="
                                        selectedProductFields.includes(
                                            'product_code',
                                        )
                                    "
                                    class="w-48 border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Kode Toko
                                </th>
                                <th
                                    v-if="
                                        selectedProductFields.includes('name')
                                    "
                                    class="w-80 border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Nama
                                </th>
                                <th
                                    v-if="
                                        selectedProductFields.includes(
                                            'brand_id',
                                        )
                                    "
                                    class="w-40 border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Brand
                                </th>
                                <th
                                    v-if="
                                        selectedProductFields.includes(
                                            'category_id',
                                        )
                                    "
                                    class="w-40 border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Kategori
                                </th>
                                <th
                                    v-if="
                                        selectedProductFields.includes(
                                            'warranty',
                                        )
                                    "
                                    class="w-52 border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Garansi
                                </th>
                                <th
                                    v-if="
                                        selectedProductFields.includes('tags')
                                    "
                                    class="w-72 border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Tags
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(row, i) in bulkProductRows"
                                :key="row.id"
                                :class="[
                                    'border-b border-muted/60',
                                    i % 2 === 0 ? 'bg-white' : 'bg-muted/20',
                                ]"
                            >
                                <td
                                    class="px-3 py-2 text-sm font-medium whitespace-nowrap text-muted-foreground"
                                >
                                    {{ row.name }}
                                </td>
                                <td
                                    v-if="
                                        selectedProductFields.includes(
                                            'product_code',
                                        )
                                    "
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model="row.product_code"
                                        class="h-9 w-full font-mono text-sm"
                                        placeholder="Kosong = hapus kode"
                                    />
                                </td>
                                <td
                                    v-if="
                                        selectedProductFields.includes('name')
                                    "
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model="row.name"
                                        class="h-9 w-full text-sm"
                                    />
                                </td>
                                <td
                                    v-if="
                                        selectedProductFields.includes(
                                            'brand_id',
                                        )
                                    "
                                    class="px-3 py-2"
                                >
                                    <ComboBox
                                        v-model="row.brand_id"
                                        :options="brandOptions"
                                        placeholder="— Tanpa Brand —"
                                    />
                                </td>
                                <td
                                    v-if="
                                        selectedProductFields.includes(
                                            'category_id',
                                        )
                                    "
                                    class="px-3 py-2"
                                >
                                    <ComboBox
                                        v-model="row.category_id"
                                        :options="categoryOptions"
                                        placeholder="Pilih Kategori..."
                                    />
                                </td>
                                <td
                                    v-if="
                                        selectedProductFields.includes(
                                            'warranty',
                                        )
                                    "
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model="row.warranty"
                                        class="h-9 w-full text-sm"
                                        placeholder="Contoh: 12 Bulan"
                                    />
                                </td>
                                <td
                                    v-if="
                                        selectedProductFields.includes('tags')
                                    "
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model="row.tags"
                                        class="h-9 w-full text-sm"
                                        placeholder="gaming, nvidia, ..."
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    class="flex shrink-0 items-center justify-between gap-3 border-t pt-4"
                >
                    <p
                        v-if="productStep === 2"
                        class="text-xs text-muted-foreground"
                    >
                        {{ bulkProductRows.length }} produk · Tags pisahkan koma
                    </p>
                    <p v-else class="text-xs text-muted-foreground">
                        {{ selectedProductFields.length }} kolom dipilih
                    </p>
                    <div class="flex gap-2">
                        <Button
                            variant="outline"
                            @click="
                                productStep === 1
                                    ? (isBulkProductOpen = false)
                                    : (productStep = 1)
                            "
                        >
                            {{ productStep === 1 ? 'Batal' : '← Kembali' }}
                        </Button>
                        <Button
                            v-if="productStep === 1"
                            :disabled="selectedProductFields.length === 0"
                            @click="proceedProductStep2"
                        >
                            Lanjutkan →
                        </Button>
                        <Button
                            v-else
                            :disabled="bulkProductSaving"
                            class="gap-2"
                            @click="saveBulkProduct"
                        >
                            <RefreshCw
                                v-if="bulkProductSaving"
                                class="h-4 w-4 animate-spin"
                            />
                            {{
                                bulkProductSaving
                                    ? 'Menyimpan...'
                                    : 'Simpan Semua Perubahan'
                            }}
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>

        <!-- Bulk SKU Update Dialog -->
        <Dialog v-model:open="isBulkSkuOpen">
            <DialogContent
                :class="
                    skuStep === 1
                        ? 'max-w-sm'
                        : 'max-h-[92vh] w-[95vw] !max-w-[95vw] sm:!max-w-[95vw]'
                "
                class="flex flex-col"
            >
                <DialogHeader class="shrink-0">
                    <DialogTitle class="flex items-center gap-2">
                        <PackageSearch class="h-5 w-5 text-orange-500" />
                        Update SKU — {{ selectedIds.size }} produk dipilih
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            skuStep === 1
                                ? 'Pilih kolom yang ingin diedit.'
                                : 'Edit nilai untuk setiap SKU.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <!-- Step 1: pilih kolom -->
                <div v-if="skuStep === 1" class="mt-4 flex flex-col gap-2">
                    <label
                        class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed px-4 py-3 transition-colors hover:bg-muted/40"
                        :class="
                            selectedSkuFields.length === SKU_FIELDS.length
                                ? 'border-primary bg-primary/5'
                                : 'border-muted'
                        "
                    >
                        <input
                            type="checkbox"
                            :checked="
                                selectedSkuFields.length === SKU_FIELDS.length
                            "
                            :indeterminate="
                                selectedSkuFields.length > 0 &&
                                selectedSkuFields.length < SKU_FIELDS.length
                            "
                            class="h-4 w-4 accent-primary"
                            @change="
                                selectedSkuFields =
                                    selectedSkuFields.length ===
                                    SKU_FIELDS.length
                                        ? []
                                        : SKU_FIELDS.map((f) => f.key)
                            "
                        />
                        <span class="text-sm font-medium text-muted-foreground"
                            >Pilih Semua</span
                        >
                    </label>
                    <label
                        v-for="f in SKU_FIELDS"
                        :key="f.key"
                        class="flex cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 transition-colors hover:bg-muted/40"
                        :class="
                            selectedSkuFields.includes(f.key)
                                ? 'border-primary bg-primary/5'
                                : 'border-muted'
                        "
                    >
                        <input
                            type="checkbox"
                            :value="f.key"
                            v-model="selectedSkuFields"
                            class="h-4 w-4 accent-primary"
                        />
                        <span class="text-sm font-medium">{{ f.label }}</span>
                    </label>
                </div>

                <!-- Step 2: tabel edit -->
                <div v-else class="mt-2 min-h-0 flex-1 overflow-auto">
                    <div
                        v-if="bulkSkuLoading"
                        class="flex items-center justify-center gap-2 py-16 text-sm text-muted-foreground"
                    >
                        <RefreshCw class="h-4 w-4 animate-spin" /> Memuat SKU...
                    </div>
                    <div
                        v-else-if="bulkSkuError"
                        class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700"
                    >
                        {{ bulkSkuError }}
                    </div>
                    <table v-else class="w-full border-collapse text-sm">
                        <thead>
                            <tr class="sticky top-0 bg-muted/50">
                                <th
                                    class="w-28 border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Kode Produk
                                </th>
                                <th
                                    class="border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Produk / SKU
                                </th>
                                <th
                                    v-if="selectedSkuFields.includes('price')"
                                    class="w-48 border-b px-3 py-2.5 text-right text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Harga (Rp)
                                </th>
                                <th
                                    v-if="selectedSkuFields.includes('stock')"
                                    class="w-28 border-b px-3 py-2.5 text-right text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Stok
                                </th>
                                <th
                                    v-if="selectedSkuFields.includes('weight')"
                                    class="w-28 border-b px-3 py-2.5 text-right text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Berat (g)
                                </th>
                                <th
                                    v-if="
                                        selectedSkuFields.includes(
                                            'warehouse_sku',
                                        )
                                    "
                                    class="w-36 border-b px-3 py-2.5 text-left text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    SKU Gudang
                                </th>
                                <th
                                    v-if="selectedSkuFields.includes('length')"
                                    class="w-28 border-b px-3 py-2.5 text-right text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    P (cm)
                                </th>
                                <th
                                    v-if="selectedSkuFields.includes('width')"
                                    class="w-28 border-b px-3 py-2.5 text-right text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    L (cm)
                                </th>
                                <th
                                    v-if="selectedSkuFields.includes('height')"
                                    class="w-28 border-b px-3 py-2.5 text-right text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    T (cm)
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(sku, i) in bulkSkuRows"
                                :key="sku.id"
                                :class="[
                                    'border-b border-muted/60',
                                    i % 2 === 0 ? 'bg-white' : 'bg-muted/20',
                                ]"
                            >
                                <td class="px-3 py-2">
                                    <span
                                        v-if="sku.product_code"
                                        class="rounded border border-primary/20 bg-primary/5 px-1.5 py-0.5 font-mono text-xs font-bold text-primary"
                                        >{{ sku.product_code }}</span
                                    >
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                        >—</span
                                    >
                                </td>
                                <td class="px-3 py-2">
                                    <p
                                        class="text-sm font-medium text-gray-700"
                                    >
                                        {{ sku.product_name }}
                                    </p>
                                    <p
                                        class="font-mono text-xs font-bold text-primary"
                                    >
                                        {{ sku.sku_code }}
                                    </p>
                                </td>
                                <td
                                    v-if="selectedSkuFields.includes('price')"
                                    class="px-3 py-2"
                                >
                                    <InputCurrency
                                        v-model="sku.price"
                                        class="h-9 w-full text-sm"
                                    />
                                </td>
                                <td
                                    v-if="selectedSkuFields.includes('stock')"
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model.number="sku.stock"
                                        type="number"
                                        min="0"
                                        class="h-9 w-full text-right text-sm"
                                    />
                                </td>
                                <td
                                    v-if="selectedSkuFields.includes('weight')"
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model.number="sku.weight"
                                        type="number"
                                        min="1"
                                        step="0.01"
                                        class="h-9 w-full text-right text-sm"
                                    />
                                </td>
                                <td
                                    v-if="
                                        selectedSkuFields.includes(
                                            'warehouse_sku',
                                        )
                                    "
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model="sku.warehouse_sku"
                                        class="h-9 w-full text-sm"
                                        placeholder="-"
                                    />
                                </td>
                                <td
                                    v-if="selectedSkuFields.includes('length')"
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model.number="sku.length"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="h-9 w-full text-right text-sm"
                                        placeholder="-"
                                    />
                                </td>
                                <td
                                    v-if="selectedSkuFields.includes('width')"
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model.number="sku.width"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="h-9 w-full text-right text-sm"
                                        placeholder="-"
                                    />
                                </td>
                                <td
                                    v-if="selectedSkuFields.includes('height')"
                                    class="px-3 py-2"
                                >
                                    <Input
                                        v-model.number="sku.height"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="h-9 w-full text-right text-sm"
                                        placeholder="-"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    class="flex shrink-0 items-center justify-between gap-3 border-t pt-4"
                >
                    <p
                        v-if="skuStep === 2"
                        class="text-xs text-muted-foreground"
                    >
                        {{ bulkSkuRows.length }} SKU dari
                        {{ selectedIds.size }} produk
                    </p>
                    <p v-else class="text-xs text-muted-foreground">
                        {{ selectedSkuFields.length }} kolom dipilih
                    </p>
                    <div class="flex gap-2">
                        <Button
                            variant="outline"
                            @click="
                                skuStep === 1
                                    ? (isBulkSkuOpen = false)
                                    : (skuStep = 1)
                            "
                        >
                            {{ skuStep === 1 ? 'Batal' : '← Kembali' }}
                        </Button>
                        <Button
                            v-if="skuStep === 1"
                            :disabled="selectedSkuFields.length === 0"
                            @click="proceedSkuStep2"
                        >
                            Lanjutkan →
                        </Button>
                        <Button
                            v-else
                            :disabled="bulkSkuSaving || bulkSkuLoading"
                            class="gap-2"
                            @click="saveBulkSku"
                        >
                            <RefreshCw
                                v-if="bulkSkuSaving"
                                class="h-4 w-4 animate-spin"
                            />
                            {{
                                bulkSkuSaving
                                    ? 'Menyimpan...'
                                    : 'Simpan Semua Perubahan'
                            }}
                        </Button>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
