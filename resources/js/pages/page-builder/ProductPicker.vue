<script setup lang="ts">
import type { ProductCard } from '@/components/page-blocks/types';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { discountBadge } from '@/lib/discount';
import axios from 'axios';
import { debounce } from 'lodash';
import { ArrowDown, ArrowUp, Check, ChevronDown, Plus, RotateCcw, X } from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';

type Option = { id: string; name: string };

// `p` adalah props blok `products` dan diubah langsung (reaktif, ikut tersimpan bersama halaman).
const props = defineProps<{
    p: Record<string, any>;
    categories: Option[];
    brands: Option[];
}>();
const p = props.p;

const fieldCls =
    'w-full rounded-md border border-input bg-background px-3 py-2 text-sm';
const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
const priceOf = (c: ProductCard) => c.discounted_price ?? c.min_price;
const promoOf = (c: ProductCard) =>
    c.discounted_price == null
        ? null
        : discountBadge(
              c.best_original_price ?? c.min_price,
              c.discounted_price,
              c.discount_label,
          );

const isManual = computed(() => p.source === 'manual');

// ── Hasil filter (yang akan tampil di halaman) ──────────────────────────────
const results = ref<ProductCard[]>([]);
const excluded = ref<ProductCard[]>([]);
const loading = ref(false);

const load = async () => {
    loading.value = true;
    try {
        const { data } = await axios.get(route('pages.products'), {
            params: { props: JSON.stringify(p) },
        });
        results.value = data.products;
        excluded.value = data.excluded;
    } finally {
        loading.value = false;
    }
};
const loadSoon = debounce(load, 300);
onMounted(load);
watch(
    () =>
        JSON.stringify([
            p.source,
            p.category_ids,
            p.brand_ids,
            p.exclude_ids,
            p.product_ids,
            p.on_sale,
            p.in_stock,
            p.sort,
            p.limit,
        ]),
    loadSoon,
);

const exclude = (id: string) =>
    (p.exclude_ids = [...(p.exclude_ids ?? []), id]);
const include = (id: string) =>
    (p.exclude_ids = (p.exclude_ids ?? []).filter((x: string) => x !== id));

// ── Pilihan kategori & brand ─────────────────────────────────────────────────
const listSearch = reactive({ category_ids: '', brand_ids: '' });
const filtered = (list: Option[], q: string) =>
    list.filter((o) => o.name.toLowerCase().includes(q.toLowerCase()));
const toggle = (key: 'category_ids' | 'brand_ids', id: string) => {
    const cur: string[] = p[key] ?? [];
    p[key] = cur.includes(id) ? cur.filter((x) => x !== id) : [...cur, id];
};

// ── Mode manual: cari lalu tambah ────────────────────────────────────────────
const q = ref('');
const found = ref<ProductCard[]>([]);
const searching = ref(false);
const searched = ref('');
const search = debounce(async () => {
    const term = q.value.trim();
    if (term.length < 2) {
        found.value = [];
        searched.value = '';
        return;
    }
    searching.value = true;
    try {
        const { data } = await axios.get(route('pages.products'), {
            params: { q: term },
        });
        found.value = data.products;
        searched.value = term;
    } finally {
        searching.value = false;
    }
    // Kalau yang diketik kode SKU, langsung buka daftar varian produk itu.
    openVariants.value =
        found.value.find((c) => c.skus.length > 1 && c.skus.some((s) => matchesSku(s, term.toLowerCase())))?.id ?? null;
}, 300);
watch(q, search);

// product_ids menyimpan ID produk (kartu produk utuh) atau ID SKU (kartu satu varian).
const pickId = (c: ProductCard) => c.variant_sku_id ?? c.id;
const isPicked = (id: string) => (p.product_ids ?? []).includes(id);
const openVariants = ref<string | null>(null);
const variantLabel = (s: ProductCard['skus'][number]) =>
    s.attributes.map((a) => a.value).join(' / ') || s.sku_code;
const matchesSku = (s: ProductCard['skus'][number], term: string) =>
    term.length >= 2 && s.sku_code.toLowerCase().includes(term);
// Label di daftar pilihan supaya produk utuh dan varian tidak tertukar.
const pickedKind = (c: ProductCard) =>
    c.variant_sku_id
        ? `Varian: ${c.skus[0] ? variantLabel(c.skus[0]) : ''}`
        : c.skus.length > 1
          ? 'Semua varian'
          : null;
// Pengaturan tampilan dibuka otomatis kalau sudah pernah diisi.
const displayOpen = !!(p.title || p.more_label || p.more_url || (p.per_row && p.per_row !== 4));

const addManual = (id: string) => {
    if (!(p.product_ids ?? []).includes(id))
        p.product_ids = [...(p.product_ids ?? []), id];
};
const removeManual = (id: string) =>
    (p.product_ids = (p.product_ids ?? []).filter((x: string) => x !== id));
const moveManual = (i: number, dir: -1 | 1) => {
    const ids = [...p.product_ids];
    const j = i + dir;
    if (j < 0 || j >= ids.length) return;
    [ids[i], ids[j]] = [ids[j], ids[i]];
    p.product_ids = ids;
};
</script>

<template>
    <div class="grid grid-cols-1 gap-4">
        <div
            class="grid grid-cols-2 gap-1 rounded-md border p-1"
            role="radiogroup"
            aria-label="Sumber produk"
        >
            <button
                v-for="[v, l] in [
                    ['filter', 'Otomatis (filter)'],
                    ['manual', 'Pilih manual'],
                ]"
                :key="v"
                type="button"
                role="radio"
                :aria-checked="(p.source ?? 'filter') === v"
                class="rounded px-2 py-1.5 text-xs font-medium"
                :class="
                    (p.source ?? 'filter') === v
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-muted'
                "
                @click="p.source = v"
            >
                {{ l }}
            </button>
        </div>

        <!-- ── Mode filter ── -->
        <template v-if="!isManual">
            <p class="text-xs text-muted-foreground">
                Produk baru yang cocok dengan filter otomatis ikut tampil.
            </p>

            <div
                v-for="[key, label, list] in [
                    ['category_ids', 'Kategori', categories],
                    ['brand_ids', 'Brand', brands],
                ] as const"
                :key="key"
                class="grid grid-cols-1 gap-1.5"
            >
                <Label>
                    {{ label }}
                    <span class="font-normal text-muted-foreground">
                        {{
                            (p[key] ?? []).length
                                ? `· ${(p[key] ?? []).length} dipilih`
                                : '· semua'
                        }}
                    </span>
                </Label>
                <input
                    :value="listSearch[key]"
                    :placeholder="`Cari ${label.toLowerCase()}…`"
                    :class="fieldCls"
                    class="py-1.5"
                    @input="
                        listSearch[key] = (
                            $event.target as HTMLInputElement
                        ).value
                    "
                />
                <div class="max-h-36 overflow-y-auto rounded-md border p-1">
                    <label
                        v-for="o in filtered(list, listSearch[key])"
                        :key="o.id"
                        class="flex cursor-pointer items-center gap-2 rounded px-2 py-1 text-sm hover:bg-muted"
                    >
                        <input
                            type="checkbox"
                            class="h-4 w-4"
                            :checked="(p[key] ?? []).includes(o.id)"
                            @change="toggle(key, o.id)"
                        />
                        {{ o.name }}
                    </label>
                </div>
            </div>

            <label class="flex items-center gap-2 text-sm"
                ><input v-model="p.on_sale" type="checkbox" class="h-4 w-4" />
                Hanya yang sedang diskon/promo</label
            >
            <label class="flex items-center gap-2 text-sm"
                ><input v-model="p.in_stock" type="checkbox" class="h-4 w-4" />
                Sembunyikan yang stoknya habis</label
            >

            <div class="grid grid-cols-2 gap-2">
                <div class="grid grid-cols-1 gap-1.5">
                    <Label for="pp-sort">Urutan</Label>
                    <select id="pp-sort" v-model="p.sort" :class="fieldCls">
                        <option value="newest">Terbaru</option>
                        <option value="popular">Terlaris</option>
                        <option value="rating">Rating tertinggi</option>
                        <option value="price_asc">Harga termurah</option>
                        <option value="price_desc">Harga termahal</option>
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-1.5">
                    <Label for="pp-limit">Jumlah</Label>
                    <input
                        id="pp-limit"
                        v-model.number="p.limit"
                        type="number"
                        min="1"
                        max="48"
                        :class="fieldCls"
                    />
                </div>
            </div>
        </template>

        <!-- ── Mode manual ── -->
        <div v-else class="grid grid-cols-1 gap-1.5">
            <Label for="pp-q">Cari produk</Label>
            <Input
                id="pp-q"
                v-model="q"
                placeholder="Nama produk atau kode SKU"
                autocomplete="off"
            />
            <p
                v-if="searching"
                class="text-xs text-muted-foreground"
                aria-live="polite"
            >
                Mencari…
            </p>
            <p
                v-else-if="searched && !found.length"
                class="rounded-md border border-dashed p-3 text-center text-xs text-muted-foreground"
                aria-live="polite"
            >
                Tidak ada produk atau SKU yang cocok dengan "{{ searched }}".
            </p>
            <ul
                v-else-if="found.length"
                class="max-h-72 overflow-y-auto rounded-md border"
            >
                <li
                    v-for="c in found"
                    :key="c.id"
                    class="border-b last:border-0"
                >
                    <div class="flex items-center gap-2 p-1.5">
                        <img
                            :src="c.image"
                            alt=""
                            class="h-8 w-8 shrink-0 rounded object-cover"
                        />
                        <span class="min-w-0 flex-1 truncate text-xs">{{
                            c.name
                        }}</span>
                        <button
                            v-if="c.skus.length > 1"
                            type="button"
                            class="flex shrink-0 items-center gap-0.5 rounded px-1.5 py-1 text-xs hover:bg-muted"
                            :aria-expanded="openVariants === c.id"
                            @click="openVariants = openVariants === c.id ? null : c.id"
                        >
                            {{ c.skus.length }} varian
                            <ChevronDown
                                class="h-3 w-3 transition-transform"
                                :class="{ 'rotate-180': openVariants === c.id }"
                            />
                        </button>
                        <span
                            v-if="isPicked(c.id)"
                            class="flex shrink-0 items-center gap-1 px-1.5 text-xs font-medium text-emerald-700"
                        >
                            <Check class="h-3.5 w-3.5" /> Ditambahkan
                        </span>
                        <button
                            v-else
                            type="button"
                            class="flex shrink-0 items-center gap-1 rounded border px-2 py-1 text-xs font-medium hover:bg-muted"
                            :aria-label="`Tambah ${c.name}${c.skus.length > 1 ? ' (semua varian)' : ''}`"
                            @click="addManual(c.id)"
                        >
                            <Plus class="h-3.5 w-3.5" /> Produk
                        </button>
                    </div>
                    <ul
                        v-if="openVariants === c.id"
                        class="border-t bg-muted/30 py-1 pl-11"
                    >
                        <li
                            v-for="sku in c.skus"
                            :key="sku.id"
                            class="flex items-center gap-2 py-1 pr-1.5"
                        >
                            <span
                                class="min-w-0 flex-1 text-xs"
                                :class="{ 'font-semibold': matchesSku(sku, q.trim().toLowerCase()) }"
                            >
                                <span class="block truncate">{{ variantLabel(sku) }}</span>
                                <span class="block truncate text-muted-foreground">
                                    {{ sku.sku_code }} · {{ fmt(sku.price) }} · stok {{ sku.stock }}
                                </span>
                            </span>
                            <span
                                v-if="isPicked(sku.id)"
                                class="flex shrink-0 items-center gap-1 px-1.5 text-xs font-medium text-emerald-700"
                            >
                                <Check class="h-3.5 w-3.5" /> Ditambahkan
                            </span>
                            <button
                                v-else
                                type="button"
                                class="flex shrink-0 items-center gap-1 rounded border bg-background px-2 py-1 text-xs font-medium hover:bg-muted"
                                :aria-label="`Tambah varian ${variantLabel(sku)}`"
                                @click="addManual(sku.id)"
                            >
                                <Plus class="h-3.5 w-3.5" /> Varian ini
                            </button>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>

        <!-- ── Yang tampil di halaman (langsung di bawah pencarian) ── -->
        <div class="grid grid-cols-1 gap-1.5">
            <p class="text-sm font-semibold">
                {{ isManual ? 'Produk di halaman ini' : 'Yang tampil di halaman' }}
                <span class="font-normal text-muted-foreground"
                    >({{ loading ? 'memuat…' : results.length }})</span
                >
            </p>
            <p v-if="!isManual" class="text-xs text-muted-foreground">
                Klik × untuk mengecualikan produk yang tidak diinginkan.
            </p>
            <ul class="rounded-md border" :class="{ 'opacity-60': loading }">
                <li
                    v-if="!results.length"
                    class="p-3 text-center text-xs text-muted-foreground"
                >
                    {{
                        isManual
                            ? 'Belum ada produk. Cari di atas lalu tambahkan.'
                            : 'Tidak ada produk yang cocok.'
                    }}
                </li>
                <li
                    v-for="(c, i) in results"
                    :key="pickId(c)"
                    class="flex items-center gap-2 border-b p-1.5 last:border-0"
                >
                    <img
                        :src="c.image"
                        alt=""
                        class="h-9 w-9 shrink-0 rounded object-cover"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-medium">{{ c.name }}</p>
                        <p class="flex flex-wrap items-center gap-1 text-xs">
                            {{ fmt(priceOf(c)) }}
                            <span
                                v-if="promoOf(c)"
                                class="rounded bg-red-100 px-1 text-[10px] font-semibold text-red-700"
                                >{{ promoOf(c) }}</span
                            >
                            <span
                                v-if="isManual && pickedKind(c)"
                                class="rounded bg-slate-100 px-1 text-[10px] font-medium text-slate-700"
                                >{{ pickedKind(c) }}</span
                            >
                        </p>
                    </div>
                    <template v-if="isManual">
                        <button
                            type="button"
                            class="rounded p-1 hover:bg-muted disabled:opacity-40"
                            :aria-label="`Naikkan ${c.name}`"
                            :disabled="i === 0"
                            @click="moveManual(i, -1)"
                        >
                            <ArrowUp class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            class="rounded p-1 hover:bg-muted disabled:opacity-40"
                            :aria-label="`Turunkan ${c.name}`"
                            :disabled="i === results.length - 1"
                            @click="moveManual(i, 1)"
                        >
                            <ArrowDown class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            class="rounded p-1 text-destructive hover:bg-muted"
                            :aria-label="`Hapus ${c.name}`"
                            @click="removeManual(pickId(c))"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </template>
                    <button
                        v-else
                        type="button"
                        class="rounded p-1 text-destructive hover:bg-muted"
                        :aria-label="`Kecualikan ${c.name}`"
                        @click="exclude(c.id)"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </li>
            </ul>
        </div>

        <div v-if="!isManual && excluded.length" class="grid grid-cols-1 gap-1.5">
            <p class="text-sm font-semibold">
                Dikecualikan
                <span class="font-normal text-muted-foreground"
                    >({{ excluded.length }})</span
                >
            </p>
            <ul class="rounded-md border bg-muted/30">
                <li
                    v-for="c in excluded"
                    :key="c.id"
                    class="flex items-center gap-2 border-b p-1.5 last:border-0"
                >
                    <span
                        class="min-w-0 flex-1 truncate text-xs text-muted-foreground line-through"
                        >{{ c.name }}</span
                    >
                    <button
                        type="button"
                        class="flex items-center gap-1 rounded px-1.5 py-0.5 text-xs hover:bg-muted"
                        @click="include(c.id)"
                    >
                        <RotateCcw class="h-3 w-3" /> Kembalikan
                    </button>
                </li>
            </ul>
        </div>

        <!-- ── Jarang diubah: disembunyikan supaya alur utama tetap pendek ── -->
        <details class="group rounded-md border" :open="displayOpen">
            <summary
                class="flex cursor-pointer list-none items-center justify-between px-3 py-2 text-sm font-medium"
            >
                Pengaturan tampilan
                <ChevronDown class="h-4 w-4 transition-transform group-open:rotate-180" />
            </summary>
            <div class="grid grid-cols-1 gap-3 border-t p-3">
                <div class="grid grid-cols-1 gap-1.5">
                    <Label for="pp-title">Judul di atas daftar produk</Label>
                    <Input
                        id="pp-title"
                        v-model="p.title"
                        placeholder="Mis. Promo GPU minggu ini"
                    />
                </div>
                <div class="grid grid-cols-1 gap-1.5">
                    <Label for="pp-row">Produk per baris (desktop)</Label>
                    <select id="pp-row" v-model.number="p.per_row" :class="fieldCls">
                        <option v-for="n in [2, 3, 4, 5, 6]" :key="n" :value="n">
                            {{ n }}
                        </option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div class="grid grid-cols-1 gap-1.5">
                        <Label for="pp-more">Teks link "lihat semua"</Label>
                        <Input
                            id="pp-more"
                            v-model="p.more_label"
                            placeholder="Lihat semua"
                        />
                    </div>
                    <div class="grid grid-cols-1 gap-1.5">
                        <Label for="pp-more-url">Link</Label>
                        <Input
                            id="pp-more-url"
                            v-model="p.more_url"
                            placeholder="/shop?filter=sale"
                        />
                    </div>
                </div>
            </div>
        </details>
    </div>
</template>
