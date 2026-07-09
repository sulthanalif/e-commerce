<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Layers, Save, Shuffle, Ticket } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Product {
    id: string;
    name: string;
}

interface Voucher {
    id: string;
    code: string;
    name: string;
    description: string | null;
    type: 'product_discount' | 'shipping_discount';
    discount_type: 'percentage' | 'fixed';
    discount_value: number;
    max_discount: number | null;
    min_order: number | null;
    quota: number | null;
    per_user_limit: number;
    start_date: string | null;
    end_date: string | null;
    is_active: boolean;
    product_ids: string[];
    never_ordered: boolean;
    max_registration_days: number | null;
}

const props = defineProps<{ voucher?: Voucher; products?: Product[] }>();

const isEdit = computed(() => !!props.voucher);

// 'single' | 'bulk' — only relevant on create
const mode = ref<'single' | 'bulk'>('single');

const generateCode = () => {
    const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    const suffix = Array.from(
        { length: 6 },
        () => chars[Math.floor(Math.random() * chars.length)],
    ).join('');
    singleForm.code = 'VOUCHER-' + suffix;
};

// ── Product search filter ─────────────────────────────────────────────────────
const productSearch = ref('');
const filteredProducts = computed(() => {
    const q = productSearch.value.toLowerCase().trim();
    return q
        ? (props.products ?? []).filter((p) => p.name.toLowerCase().includes(q))
        : (props.products ?? []);
});

// ── Shared fields (used by both modes) ───────────────────────────────────────
const sharedDefaults = () => ({
    name: props.voucher?.name ?? '',
    description: props.voucher?.description ?? '',
    type:
        props.voucher?.type ??
        ('product_discount' as 'product_discount' | 'shipping_discount'),
    discount_type:
        props.voucher?.discount_type ??
        ('percentage' as 'percentage' | 'fixed'),
    discount_value: props.voucher?.discount_value ?? ('' as unknown as number),
    max_discount: props.voucher?.max_discount ?? ('' as unknown as number),
    min_order: props.voucher?.min_order ?? ('' as unknown as number),
    quota: props.voucher?.quota ?? ('' as unknown as number),
    per_user_limit: props.voucher?.per_user_limit ?? 1,
    start_date: props.voucher?.start_date ?? '',
    end_date: props.voucher?.end_date ?? '',
    is_active: props.voucher?.is_active ?? true,
    product_ids: props.voucher?.product_ids ?? ([] as string[]),
    never_ordered: props.voucher?.never_ordered ?? false,
    max_registration_days:
        props.voucher?.max_registration_days ?? ('' as unknown as number),
});

// ── Single-voucher form ───────────────────────────────────────────────────────
const singleForm = useForm({
    code: props.voucher?.code ?? '',
    ...sharedDefaults(),
});

// ── Bulk-voucher form ─────────────────────────────────────────────────────────
const bulkForm = useForm({
    prefix: '',
    quantity: 10 as unknown as number,
    ...sharedDefaults(),
});

const submitSingle = () => {
    if (isEdit.value) {
        singleForm.put(
            route('transactions.vouchers.update', props.voucher!.id),
        );
    } else {
        singleForm.post(route('transactions.vouchers.store'));
    }
};

const submitBulk = () => {
    bulkForm.post(route('transactions.vouchers.bulk-store'));
};

const isShippingDiscount = computed(() =>
    mode.value === 'single'
        ? singleForm.type === 'shipping_discount'
        : bulkForm.type === 'shipping_discount',
);

const activeForm = computed(() =>
    mode.value === 'single' ? singleForm : bulkForm,
);

const toggleProduct = (
    form: typeof singleForm | typeof bulkForm,
    id: string,
) => {
    const idx = form.product_ids.indexOf(id);
    if (idx === -1) form.product_ids.push(id);
    else form.product_ids.splice(idx, 1);
};
</script>

<template>
    <AppLayout>
        <Head :title="isEdit ? 'Edit Voucher' : 'Buat Voucher'" />

        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-3">
                <Link :href="route('transactions.vouchers.index')">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft class="h-4 w-4"
                    /></Button>
                </Link>
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold text-gray-900"
                    >
                        <Ticket class="h-6 w-6 text-primary" />
                        {{ isEdit ? 'Edit Voucher' : 'Buat Voucher' }}
                    </h1>
                    <p class="mt-0.5 text-sm text-gray-500">
                        {{
                            isEdit
                                ? 'Perbarui detail voucher'
                                : 'Buat kode voucher baru untuk pelanggan'
                        }}
                    </p>
                </div>
            </div>

            <!-- Mode toggle (only on create) -->
            <div v-if="!isEdit" class="flex gap-2">
                <button
                    type="button"
                    @click="mode = 'single'"
                    :class="[
                        'flex items-center gap-2 rounded-lg border px-4 py-2 text-sm font-semibold transition-colors',
                        mode === 'single'
                            ? 'border-primary bg-primary text-white'
                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                    ]"
                >
                    <Ticket class="h-4 w-4" /> Satu Voucher
                </button>
                <button
                    type="button"
                    @click="mode = 'bulk'"
                    :class="[
                        'flex items-center gap-2 rounded-lg border px-4 py-2 text-sm font-semibold transition-colors',
                        mode === 'bulk'
                            ? 'border-primary bg-primary text-white'
                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                    ]"
                >
                    <Layers class="h-4 w-4" /> Banyak Voucher (Bulk)
                </button>
            </div>

            <!-- ── SINGLE MODE ──────────────────────────────────────────────── -->
            <form
                v-if="mode === 'single' || isEdit"
                @submit.prevent="submitSingle"
                class="max-w-2xl space-y-6"
            >
                <!-- Kode & Nama -->
                <div
                    data-tour="voucher-form-basic"
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <h2 class="font-semibold text-gray-800">Informasi Dasar</h2>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label for="code"
                                >Kode Voucher
                                <span class="text-red-500">*</span></Label
                            >
                            <div class="flex gap-2">
                                <Input
                                    id="code"
                                    v-model="singleForm.code"
                                    placeholder="contoh: HEMAT50"
                                    class="flex-1 uppercase"
                                    style="text-transform: uppercase"
                                />
                                <Button
                                    v-if="!isEdit"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="generateCode"
                                    title="Generate kode otomatis"
                                >
                                    <Shuffle class="h-4 w-4" />
                                </Button>
                            </div>
                            <p class="text-xs text-gray-400">
                                Atau klik
                                <Shuffle class="inline h-3 w-3" /> untuk
                                generate otomatis
                            </p>
                            <p
                                v-if="singleForm.errors.code"
                                class="text-xs text-red-500"
                            >
                                {{ singleForm.errors.code }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="name"
                                >Nama Voucher
                                <span class="text-red-500">*</span></Label
                            >
                            <Input
                                id="name"
                                v-model="singleForm.name"
                                placeholder="contoh: Hemat 50%"
                            />
                            <p
                                v-if="singleForm.errors.name"
                                class="text-xs text-red-500"
                            >
                                {{ singleForm.errors.name }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="description">Deskripsi</Label>
                        <Textarea
                            id="description"
                            v-model="singleForm.description"
                            placeholder="Deskripsi singkat voucher (opsional)"
                            rows="2"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label>Status</Label>
                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                @click="singleForm.is_active = true"
                                :class="[
                                    'rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                                    singleForm.is_active
                                        ? 'border-green-400 bg-green-100 text-green-700'
                                        : 'border-gray-200 text-gray-500 hover:bg-gray-50',
                                ]"
                            >
                                Aktif
                            </button>
                            <button
                                type="button"
                                @click="singleForm.is_active = false"
                                :class="[
                                    'rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                                    !singleForm.is_active
                                        ? 'border-red-400 bg-red-100 text-red-600'
                                        : 'border-gray-200 text-gray-500 hover:bg-gray-50',
                                ]"
                            >
                                Nonaktif
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tipe Diskon -->
                <div
                    data-tour="voucher-form-discount"
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <h2 class="font-semibold text-gray-800">Tipe Diskon</h2>

                    <div class="space-y-1.5">
                        <Label
                            >Tipe Voucher
                            <span class="text-red-500">*</span></Label
                        >
                        <div class="grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="singleForm.type = 'product_discount'"
                                :class="[
                                    'rounded-lg border p-3 text-left transition-colors',
                                    singleForm.type === 'product_discount'
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 hover:bg-gray-50',
                                ]"
                            >
                                <p class="text-sm font-semibold">
                                    Diskon Produk
                                </p>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    Potongan harga dari subtotal produk
                                </p>
                            </button>
                            <button
                                type="button"
                                @click="singleForm.type = 'shipping_discount'"
                                :class="[
                                    'rounded-lg border p-3 text-left transition-colors',
                                    singleForm.type === 'shipping_discount'
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 hover:bg-gray-50',
                                ]"
                            >
                                <p class="text-sm font-semibold">
                                    Diskon Ongkir
                                </p>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    Potongan sebagian atau seluruh biaya
                                    pengiriman
                                </p>
                            </button>
                        </div>
                        <p
                            v-if="singleForm.errors.type"
                            class="text-xs text-red-500"
                        >
                            {{ singleForm.errors.type }}
                        </p>
                    </div>

                    <template v-if="singleForm.type !== 'shipping_discount'">
                        <div class="space-y-1.5">
                            <Label
                                >Jenis Nilai Diskon
                                <span class="text-red-500">*</span></Label
                            >
                            <div class="flex gap-3">
                                <button
                                    type="button"
                                    @click="
                                        singleForm.discount_type = 'percentage'
                                    "
                                    :class="[
                                        'flex-1 rounded-lg border p-2.5 text-sm font-semibold transition-colors',
                                        singleForm.discount_type ===
                                        'percentage'
                                            ? 'border-primary bg-primary/5 text-primary'
                                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                                    ]"
                                >
                                    Persentase (%)
                                </button>
                                <button
                                    type="button"
                                    @click="singleForm.discount_type = 'fixed'"
                                    :class="[
                                        'flex-1 rounded-lg border p-2.5 text-sm font-semibold transition-colors',
                                        singleForm.discount_type === 'fixed'
                                            ? 'border-primary bg-primary/5 text-primary'
                                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                                    ]"
                                >
                                    Nominal (Rp)
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <Label for="s_discount_value">
                                    Nilai Diskon
                                    <span class="text-red-500">*</span>
                                    <span class="font-normal text-gray-400"
                                        >({{
                                            singleForm.discount_type ===
                                            'percentage'
                                                ? '%'
                                                : 'Rp'
                                        }})</span
                                    >
                                </Label>
                                <Input
                                    id="s_discount_value"
                                    v-model="singleForm.discount_value"
                                    type="number"
                                    min="0"
                                    :max="
                                        singleForm.discount_type ===
                                        'percentage'
                                            ? 100
                                            : undefined
                                    "
                                    placeholder="0"
                                />
                                <p
                                    v-if="singleForm.errors.discount_value"
                                    class="text-xs text-red-500"
                                >
                                    {{ singleForm.errors.discount_value }}
                                </p>
                            </div>
                            <div
                                v-if="singleForm.discount_type === 'percentage'"
                                class="space-y-1.5"
                            >
                                <Label for="s_max_discount"
                                    >Maks. Diskon (Rp)
                                    <span class="font-normal text-gray-400"
                                        >opsional</span
                                    ></Label
                                >
                                <Input
                                    id="s_max_discount"
                                    v-model="singleForm.max_discount"
                                    type="number"
                                    min="0"
                                    placeholder="Tidak terbatas"
                                />
                                <p
                                    v-if="singleForm.errors.max_discount"
                                    class="text-xs text-red-500"
                                >
                                    {{ singleForm.errors.max_discount }}
                                </p>
                            </div>
                        </div>
                    </template>
                    <template v-else>
                        <div class="space-y-1.5">
                            <Label
                                >Jenis Potongan Ongkir
                                <span class="text-red-500">*</span></Label
                            >
                            <div class="flex gap-3">
                                <button
                                    type="button"
                                    @click="
                                        singleForm.discount_type = 'percentage'
                                    "
                                    :class="[
                                        'flex-1 rounded-lg border p-2.5 text-sm font-semibold transition-colors',
                                        singleForm.discount_type ===
                                        'percentage'
                                            ? 'border-primary bg-primary/5 text-primary'
                                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                                    ]"
                                >
                                    Persentase (%)
                                </button>
                                <button
                                    type="button"
                                    @click="singleForm.discount_type = 'fixed'"
                                    :class="[
                                        'flex-1 rounded-lg border p-2.5 text-sm font-semibold transition-colors',
                                        singleForm.discount_type === 'fixed'
                                            ? 'border-primary bg-primary/5 text-primary'
                                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                                    ]"
                                >
                                    Nominal (Rp)
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <Label>
                                    Nilai Potongan
                                    <span class="text-red-500">*</span>
                                    <span class="font-normal text-gray-400"
                                        >({{
                                            singleForm.discount_type ===
                                            'percentage'
                                                ? '%'
                                                : 'Rp'
                                        }})</span
                                    >
                                </Label>
                                <Input
                                    v-model="singleForm.discount_value"
                                    type="number"
                                    min="0"
                                    :max="
                                        singleForm.discount_type ===
                                        'percentage'
                                            ? 100
                                            : undefined
                                    "
                                    placeholder="0"
                                />
                                <p class="text-xs text-gray-400">
                                    {{
                                        singleForm.discount_type === 'fixed'
                                            ? 'Isi 0 untuk memotong seluruh ongkir (gratis ongkir)'
                                            : 'Persen dari total biaya pengiriman'
                                    }}
                                </p>
                                <p
                                    v-if="singleForm.errors.discount_value"
                                    class="text-xs text-red-500"
                                >
                                    {{ singleForm.errors.discount_value }}
                                </p>
                            </div>
                            <div
                                v-if="singleForm.discount_type === 'percentage'"
                                class="space-y-1.5"
                            >
                                <Label
                                    >Maks. Potongan (Rp)
                                    <span class="font-normal text-gray-400"
                                        >opsional</span
                                    ></Label
                                >
                                <Input
                                    v-model="singleForm.max_discount"
                                    type="number"
                                    min="0"
                                    placeholder="Tidak terbatas"
                                />
                                <p
                                    v-if="singleForm.errors.max_discount"
                                    class="text-xs text-red-500"
                                >
                                    {{ singleForm.errors.max_discount }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="
                                singleForm.discount_type === 'fixed' &&
                                (!singleForm.discount_value ||
                                    Number(singleForm.discount_value) === 0)
                            "
                            class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-700"
                        >
                            Nilai 0 = Gratis Ongkir penuh — seluruh biaya
                            pengiriman akan dipotong menjadi 0.
                        </div>
                    </template>
                </div>

                <!-- Aturan Penggunaan -->
                <div
                    data-tour="voucher-form-quota"
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <h2 class="font-semibold text-gray-800">
                        Aturan Penggunaan
                    </h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label for="s_min_order"
                                >Min. Order (Rp)
                                <span class="font-normal text-gray-400"
                                    >opsional</span
                                ></Label
                            >
                            <Input
                                id="s_min_order"
                                v-model="singleForm.min_order"
                                type="number"
                                min="0"
                                placeholder="Tidak ada minimum"
                            />
                            <p
                                v-if="singleForm.errors.min_order"
                                class="text-xs text-red-500"
                            >
                                {{ singleForm.errors.min_order }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="s_per_user_limit"
                                >Batas per Pengguna
                                <span class="text-red-500">*</span></Label
                            >
                            <Input
                                id="s_per_user_limit"
                                v-model="singleForm.per_user_limit"
                                type="number"
                                min="1"
                                placeholder="1"
                            />
                            <p class="text-xs text-gray-400">
                                Berapa kali 1 pengguna bisa pakai voucher ini
                            </p>
                            <p
                                v-if="singleForm.errors.per_user_limit"
                                class="text-xs text-red-500"
                            >
                                {{ singleForm.errors.per_user_limit }}
                            </p>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="s_quota"
                            >Kuota Total
                            <span class="font-normal text-gray-400"
                                >opsional</span
                            ></Label
                        >
                        <Input
                            id="s_quota"
                            v-model="singleForm.quota"
                            type="number"
                            min="1"
                            placeholder="Tidak terbatas"
                        />
                        <p class="text-xs text-gray-400">
                            Kosongkan jika tidak ada batas total pemakaian
                        </p>
                        <p
                            v-if="singleForm.errors.quota"
                            class="text-xs text-red-500"
                        >
                            {{ singleForm.errors.quota }}
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label for="s_start_date"
                                >Tanggal Mulai
                                <span class="font-normal text-gray-400"
                                    >opsional</span
                                ></Label
                            >
                            <DatePicker
                                v-model="singleForm.start_date"
                                include-time
                            />
                            <p
                                v-if="singleForm.errors.start_date"
                                class="text-xs text-red-500"
                            >
                                {{ singleForm.errors.start_date }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="s_end_date"
                                >Tanggal Berakhir
                                <span class="font-normal text-gray-400"
                                    >opsional</span
                                ></Label
                            >
                            <DatePicker
                                v-model="singleForm.end_date"
                                include-time
                                :min-value="singleForm.start_date"
                            />
                            <p
                                v-if="singleForm.errors.end_date"
                                class="text-xs text-red-500"
                            >
                                {{ singleForm.errors.end_date }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Produk Tertentu (only for product_discount) -->
                <div
                    v-if="singleForm.type === 'product_discount'"
                    data-tour="voucher-form-products"
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <div>
                        <h2 class="font-semibold text-gray-800">
                            Batasi ke Produk Tertentu
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Opsional — kosongkan jika voucher berlaku untuk
                            semua produk
                        </p>
                    </div>

                    <div class="space-y-2">
                        <Input
                            v-model="productSearch"
                            placeholder="Cari nama produk..."
                            class="text-sm"
                        />
                        <div
                            class="max-h-52 divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200"
                        >
                            <div
                                v-if="filteredProducts.length === 0"
                                class="p-3 text-center text-sm text-gray-400"
                            >
                                Tidak ada produk ditemukan
                            </div>
                            <label
                                v-for="p in filteredProducts"
                                :key="p.id"
                                class="flex cursor-pointer items-center gap-3 px-3 py-2 hover:bg-gray-50"
                            >
                                <input
                                    type="checkbox"
                                    :value="p.id"
                                    :checked="
                                        singleForm.product_ids.includes(p.id)
                                    "
                                    @change="toggleProduct(singleForm, p.id)"
                                    class="rounded border-gray-300 text-primary"
                                />
                                <span class="truncate text-sm text-gray-700">{{
                                    p.name
                                }}</span>
                            </label>
                        </div>
                        <p
                            v-if="singleForm.product_ids.length > 0"
                            class="text-xs font-semibold text-primary"
                        >
                            {{ singleForm.product_ids.length }} produk dipilih
                        </p>
                    </div>
                </div>

                <!-- Pengguna Baru -->
                <div
                    data-tour="voucher-form-new-user"
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <div>
                        <h2 class="font-semibold text-gray-800">
                            Syarat Pengguna Baru
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Opsional — biarkan kosong jika voucher berlaku untuk
                            semua pengguna
                        </p>
                    </div>

                    <label class="flex cursor-pointer items-start gap-3">
                        <input
                            type="checkbox"
                            v-model="singleForm.never_ordered"
                            class="mt-0.5 rounded border-gray-300 text-primary"
                        />
                        <div>
                            <p class="text-sm font-medium text-gray-700">
                                Hanya untuk yang belum pernah bertransaksi
                            </p>
                            <p class="mt-0.5 text-xs text-gray-400">
                                Voucher hanya bisa dipakai user yang belum punya
                                order terkonfirmasi
                            </p>
                        </div>
                    </label>

                    <div class="space-y-1.5">
                        <Label for="s_max_reg_days">
                            Maks. hari sejak registrasi
                            <span class="font-normal text-gray-400"
                                >opsional</span
                            >
                        </Label>
                        <div class="flex items-center gap-2">
                            <Input
                                id="s_max_reg_days"
                                v-model="singleForm.max_registration_days"
                                type="number"
                                min="1"
                                max="3650"
                                placeholder="Tidak dibatasi"
                                class="max-w-xs"
                            />
                            <span class="text-sm text-gray-500">hari</span>
                        </div>
                        <p class="text-xs text-gray-400">
                            Contoh: 30 → hanya user yang daftar dalam 30 hari
                            terakhir
                        </p>
                        <p
                            v-if="singleForm.errors.max_registration_days"
                            class="text-xs text-red-500"
                        >
                            {{ singleForm.errors.max_registration_days }}
                        </p>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-3">
                    <Button type="submit" :disabled="singleForm.processing">
                        <Save class="mr-1 h-4 w-4" />
                        {{
                            singleForm.processing
                                ? 'Menyimpan...'
                                : isEdit
                                  ? 'Simpan Perubahan'
                                  : 'Buat Voucher'
                        }}
                    </Button>
                    <Link :href="route('transactions.vouchers.index')">
                        <Button type="button" variant="outline">Batal</Button>
                    </Link>
                </div>
            </form>

            <!-- ── BULK MODE ────────────────────────────────────────────────── -->
            <form
                v-else
                @submit.prevent="submitBulk"
                class="max-w-2xl space-y-6"
            >
                <!-- Konfigurasi Bulk -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <h2 class="font-semibold text-gray-800">
                        Konfigurasi Bulk
                    </h2>
                    <p class="text-sm text-gray-500">
                        Kode voucher akan di-generate otomatis dengan format
                        <span class="rounded bg-gray-100 px-1 font-mono"
                            >PREFIX-XXXXX</span
                        >.
                    </p>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label for="prefix"
                                >Prefix Kode
                                <span class="font-normal text-gray-400"
                                    >opsional</span
                                ></Label
                            >
                            <Input
                                id="prefix"
                                v-model="bulkForm.prefix"
                                placeholder="contoh: HEMAT"
                                class="uppercase"
                                style="text-transform: uppercase"
                            />
                            <p class="text-xs text-gray-400">
                                Jika kosong, hanya 5 karakter acak
                            </p>
                            <p
                                v-if="bulkForm.errors.prefix"
                                class="text-xs text-red-500"
                            >
                                {{ bulkForm.errors.prefix }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="quantity"
                                >Jumlah Voucher
                                <span class="text-red-500">*</span></Label
                            >
                            <Input
                                id="quantity"
                                v-model="bulkForm.quantity"
                                type="number"
                                min="1"
                                max="500"
                                placeholder="10"
                            />
                            <p class="text-xs text-gray-400">
                                Maksimal 500 voucher sekaligus
                            </p>
                            <p
                                v-if="bulkForm.errors.quantity"
                                class="text-xs text-red-500"
                            >
                                {{ bulkForm.errors.quantity }}
                            </p>
                        </div>
                    </div>

                    <!-- Preview -->
                    <div
                        class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm text-gray-600"
                    >
                        <p class="mb-1 font-medium">
                            Contoh kode yang akan dibuat:
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="i in 3"
                                :key="i"
                                class="rounded border border-gray-200 bg-white px-2 py-0.5 font-mono text-xs"
                            >
                                {{
                                    bulkForm.prefix
                                        ? bulkForm.prefix.toUpperCase() + '-'
                                        : ''
                                }}XXXXX
                            </span>
                            <span class="self-center text-xs text-gray-400"
                                >... ({{ bulkForm.quantity || 0 }} total)</span
                            >
                        </div>
                    </div>
                </div>

                <!-- Informasi Voucher -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <h2 class="font-semibold text-gray-800">
                        Informasi Voucher
                    </h2>

                    <div class="space-y-1.5">
                        <Label for="b_name"
                            >Nama Voucher
                            <span class="text-red-500">*</span></Label
                        >
                        <Input
                            id="b_name"
                            v-model="bulkForm.name"
                            placeholder="contoh: Hemat 50%"
                        />
                        <p
                            v-if="bulkForm.errors.name"
                            class="text-xs text-red-500"
                        >
                            {{ bulkForm.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="b_description">Deskripsi</Label>
                        <Textarea
                            id="b_description"
                            v-model="bulkForm.description"
                            placeholder="Deskripsi singkat voucher (opsional)"
                            rows="2"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label>Status</Label>
                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                @click="bulkForm.is_active = true"
                                :class="[
                                    'rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                                    bulkForm.is_active
                                        ? 'border-green-400 bg-green-100 text-green-700'
                                        : 'border-gray-200 text-gray-500 hover:bg-gray-50',
                                ]"
                            >
                                Aktif
                            </button>
                            <button
                                type="button"
                                @click="bulkForm.is_active = false"
                                :class="[
                                    'rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                                    !bulkForm.is_active
                                        ? 'border-red-400 bg-red-100 text-red-600'
                                        : 'border-gray-200 text-gray-500 hover:bg-gray-50',
                                ]"
                            >
                                Nonaktif
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Tipe Diskon (bulk) -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <h2 class="font-semibold text-gray-800">Tipe Diskon</h2>

                    <div class="space-y-1.5">
                        <Label
                            >Tipe Voucher
                            <span class="text-red-500">*</span></Label
                        >
                        <div class="grid grid-cols-2 gap-3">
                            <button
                                type="button"
                                @click="bulkForm.type = 'product_discount'"
                                :class="[
                                    'rounded-lg border p-3 text-left transition-colors',
                                    bulkForm.type === 'product_discount'
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 hover:bg-gray-50',
                                ]"
                            >
                                <p class="text-sm font-semibold">
                                    Diskon Produk
                                </p>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    Potongan harga dari subtotal produk
                                </p>
                            </button>
                            <button
                                type="button"
                                @click="bulkForm.type = 'shipping_discount'"
                                :class="[
                                    'rounded-lg border p-3 text-left transition-colors',
                                    bulkForm.type === 'shipping_discount'
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 hover:bg-gray-50',
                                ]"
                            >
                                <p class="text-sm font-semibold">
                                    Diskon Ongkir
                                </p>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    Potongan sebagian atau seluruh biaya
                                    pengiriman
                                </p>
                            </button>
                        </div>
                    </div>

                    <template v-if="bulkForm.type !== 'shipping_discount'">
                        <div class="space-y-1.5">
                            <Label
                                >Jenis Nilai Diskon
                                <span class="text-red-500">*</span></Label
                            >
                            <div class="flex gap-3">
                                <button
                                    type="button"
                                    @click="
                                        bulkForm.discount_type = 'percentage'
                                    "
                                    :class="[
                                        'flex-1 rounded-lg border p-2.5 text-sm font-semibold transition-colors',
                                        bulkForm.discount_type === 'percentage'
                                            ? 'border-primary bg-primary/5 text-primary'
                                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                                    ]"
                                >
                                    Persentase (%)
                                </button>
                                <button
                                    type="button"
                                    @click="bulkForm.discount_type = 'fixed'"
                                    :class="[
                                        'flex-1 rounded-lg border p-2.5 text-sm font-semibold transition-colors',
                                        bulkForm.discount_type === 'fixed'
                                            ? 'border-primary bg-primary/5 text-primary'
                                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                                    ]"
                                >
                                    Nominal (Rp)
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <Label for="b_discount_value">
                                    Nilai Diskon
                                    <span class="text-red-500">*</span>
                                    <span class="font-normal text-gray-400"
                                        >({{
                                            bulkForm.discount_type ===
                                            'percentage'
                                                ? '%'
                                                : 'Rp'
                                        }})</span
                                    >
                                </Label>
                                <Input
                                    id="b_discount_value"
                                    v-model="bulkForm.discount_value"
                                    type="number"
                                    min="0"
                                    :max="
                                        bulkForm.discount_type === 'percentage'
                                            ? 100
                                            : undefined
                                    "
                                    placeholder="0"
                                />
                                <p
                                    v-if="bulkForm.errors.discount_value"
                                    class="text-xs text-red-500"
                                >
                                    {{ bulkForm.errors.discount_value }}
                                </p>
                            </div>
                            <div
                                v-if="bulkForm.discount_type === 'percentage'"
                                class="space-y-1.5"
                            >
                                <Label for="b_max_discount"
                                    >Maks. Diskon (Rp)
                                    <span class="font-normal text-gray-400"
                                        >opsional</span
                                    ></Label
                                >
                                <Input
                                    id="b_max_discount"
                                    v-model="bulkForm.max_discount"
                                    type="number"
                                    min="0"
                                    placeholder="Tidak terbatas"
                                />
                            </div>
                        </div>
                    </template>
                    <template v-else>
                        <div class="space-y-1.5">
                            <Label
                                >Jenis Potongan Ongkir
                                <span class="text-red-500">*</span></Label
                            >
                            <div class="flex gap-3">
                                <button
                                    type="button"
                                    @click="
                                        bulkForm.discount_type = 'percentage'
                                    "
                                    :class="[
                                        'flex-1 rounded-lg border p-2.5 text-sm font-semibold transition-colors',
                                        bulkForm.discount_type === 'percentage'
                                            ? 'border-primary bg-primary/5 text-primary'
                                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                                    ]"
                                >
                                    Persentase (%)
                                </button>
                                <button
                                    type="button"
                                    @click="bulkForm.discount_type = 'fixed'"
                                    :class="[
                                        'flex-1 rounded-lg border p-2.5 text-sm font-semibold transition-colors',
                                        bulkForm.discount_type === 'fixed'
                                            ? 'border-primary bg-primary/5 text-primary'
                                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                                    ]"
                                >
                                    Nominal (Rp)
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <Label>
                                    Nilai Potongan
                                    <span class="text-red-500">*</span>
                                    <span class="font-normal text-gray-400"
                                        >({{
                                            bulkForm.discount_type ===
                                            'percentage'
                                                ? '%'
                                                : 'Rp'
                                        }})</span
                                    >
                                </Label>
                                <Input
                                    v-model="bulkForm.discount_value"
                                    type="number"
                                    min="0"
                                    :max="
                                        bulkForm.discount_type === 'percentage'
                                            ? 100
                                            : undefined
                                    "
                                    placeholder="0"
                                />
                                <p class="text-xs text-gray-400">
                                    {{
                                        bulkForm.discount_type === 'fixed'
                                            ? 'Isi 0 untuk memotong seluruh ongkir (gratis ongkir)'
                                            : 'Persen dari total biaya pengiriman'
                                    }}
                                </p>
                                <p
                                    v-if="bulkForm.errors.discount_value"
                                    class="text-xs text-red-500"
                                >
                                    {{ bulkForm.errors.discount_value }}
                                </p>
                            </div>
                            <div
                                v-if="bulkForm.discount_type === 'percentage'"
                                class="space-y-1.5"
                            >
                                <Label
                                    >Maks. Potongan (Rp)
                                    <span class="font-normal text-gray-400"
                                        >opsional</span
                                    ></Label
                                >
                                <Input
                                    v-model="bulkForm.max_discount"
                                    type="number"
                                    min="0"
                                    placeholder="Tidak terbatas"
                                />
                            </div>
                        </div>

                        <div
                            v-if="
                                bulkForm.discount_type === 'fixed' &&
                                (!bulkForm.discount_value ||
                                    Number(bulkForm.discount_value) === 0)
                            "
                            class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-700"
                        >
                            Nilai 0 = Gratis Ongkir penuh — seluruh biaya
                            pengiriman akan dipotong menjadi 0.
                        </div>
                    </template>
                </div>

                <!-- Aturan Penggunaan (bulk) -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <h2 class="font-semibold text-gray-800">
                        Aturan Penggunaan
                    </h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label for="b_min_order"
                                >Min. Order (Rp)
                                <span class="font-normal text-gray-400"
                                    >opsional</span
                                ></Label
                            >
                            <Input
                                id="b_min_order"
                                v-model="bulkForm.min_order"
                                type="number"
                                min="0"
                                placeholder="Tidak ada minimum"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="b_per_user_limit"
                                >Batas per Pengguna
                                <span class="text-red-500">*</span></Label
                            >
                            <Input
                                id="b_per_user_limit"
                                v-model="bulkForm.per_user_limit"
                                type="number"
                                min="1"
                                placeholder="1"
                            />
                            <p class="text-xs text-gray-400">
                                Berapa kali 1 pengguna bisa pakai tiap voucher
                            </p>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="b_quota"
                            >Kuota per Voucher
                            <span class="font-normal text-gray-400"
                                >opsional</span
                            ></Label
                        >
                        <Input
                            id="b_quota"
                            v-model="bulkForm.quota"
                            type="number"
                            min="1"
                            placeholder="Tidak terbatas"
                        />
                        <p class="text-xs text-gray-400">
                            Berapa kali setiap kode bisa dipakai (semua
                            pengguna)
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <Label for="b_start_date"
                                >Tanggal Mulai
                                <span class="font-normal text-gray-400"
                                    >opsional</span
                                ></Label
                            >
                            <DatePicker
                                v-model="bulkForm.start_date"
                                include-time
                            />
                            <p
                                v-if="bulkForm.errors.start_date"
                                class="text-xs text-red-500"
                            >
                                {{ bulkForm.errors.start_date }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <Label for="b_end_date"
                                >Tanggal Berakhir
                                <span class="font-normal text-gray-400"
                                    >opsional</span
                                ></Label
                            >
                            <DatePicker
                                v-model="bulkForm.end_date"
                                include-time
                                :min-value="bulkForm.start_date"
                            />
                            <p
                                v-if="bulkForm.errors.end_date"
                                class="text-xs text-red-500"
                            >
                                {{ bulkForm.errors.end_date }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Produk Tertentu bulk (only for product_discount) -->
                <div
                    v-if="bulkForm.type === 'product_discount'"
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <div>
                        <h2 class="font-semibold text-gray-800">
                            Batasi ke Produk Tertentu
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Opsional — kosongkan jika voucher berlaku untuk
                            semua produk
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Input
                            v-model="productSearch"
                            placeholder="Cari nama produk..."
                            class="text-sm"
                        />
                        <div
                            class="max-h-52 divide-y divide-gray-100 overflow-y-auto rounded-lg border border-gray-200"
                        >
                            <div
                                v-if="filteredProducts.length === 0"
                                class="p-3 text-center text-sm text-gray-400"
                            >
                                Tidak ada produk ditemukan
                            </div>
                            <label
                                v-for="p in filteredProducts"
                                :key="p.id"
                                class="flex cursor-pointer items-center gap-3 px-3 py-2 hover:bg-gray-50"
                            >
                                <input
                                    type="checkbox"
                                    :value="p.id"
                                    :checked="
                                        bulkForm.product_ids.includes(p.id)
                                    "
                                    @change="toggleProduct(bulkForm, p.id)"
                                    class="rounded border-gray-300 text-primary"
                                />
                                <span class="truncate text-sm text-gray-700">{{
                                    p.name
                                }}</span>
                            </label>
                        </div>
                        <p
                            v-if="bulkForm.product_ids.length > 0"
                            class="text-xs font-semibold text-primary"
                        >
                            {{ bulkForm.product_ids.length }} produk dipilih
                        </p>
                    </div>
                </div>

                <!-- Pengguna Baru bulk -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <div>
                        <h2 class="font-semibold text-gray-800">
                            Syarat Pengguna Baru
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Opsional — biarkan kosong jika voucher berlaku untuk
                            semua pengguna
                        </p>
                    </div>
                    <label class="flex cursor-pointer items-start gap-3">
                        <input
                            type="checkbox"
                            v-model="bulkForm.never_ordered"
                            class="mt-0.5 rounded border-gray-300 text-primary"
                        />
                        <div>
                            <p class="text-sm font-medium text-gray-700">
                                Hanya untuk yang belum pernah bertransaksi
                            </p>
                            <p class="mt-0.5 text-xs text-gray-400">
                                Voucher hanya bisa dipakai user yang belum punya
                                order terkonfirmasi
                            </p>
                        </div>
                    </label>
                    <div class="space-y-1.5">
                        <Label for="b_max_reg_days"
                            >Maks. hari sejak registrasi
                            <span class="font-normal text-gray-400"
                                >opsional</span
                            ></Label
                        >
                        <div class="flex items-center gap-2">
                            <Input
                                id="b_max_reg_days"
                                v-model="bulkForm.max_registration_days"
                                type="number"
                                min="1"
                                max="3650"
                                placeholder="Tidak dibatasi"
                                class="max-w-xs"
                            />
                            <span class="text-sm text-gray-500">hari</span>
                        </div>
                        <p class="text-xs text-gray-400">
                            Contoh: 30 → hanya user yang daftar dalam 30 hari
                            terakhir
                        </p>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-3">
                    <Button type="submit" :disabled="bulkForm.processing">
                        <Layers class="mr-1 h-4 w-4" />
                        {{
                            bulkForm.processing
                                ? 'Membuat...'
                                : `Buat ${bulkForm.quantity || 0} Voucher`
                        }}
                    </Button>
                    <Link :href="route('transactions.vouchers.index')">
                        <Button type="button" variant="outline">Batal</Button>
                    </Link>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
