<script setup lang="ts">
import type { ProductCard } from '@/components/page-blocks/types';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { discountBadge } from '@/lib/discount';
import axios from 'axios';
import { debounce } from 'lodash';
import { ArrowDown, ArrowUp, Plus, RotateCcw, X } from 'lucide-vue-next';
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
const search = debounce(async () => {
    if (q.value.trim().length < 2) return (found.value = []);
    const { data } = await axios.get(route('pages.products'), {
        params: { q: q.value },
    });
    found.value = data.products;
}, 300);
watch(q, search);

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
        <div class="grid grid-cols-1 gap-1.5">
            <Label for="pp-title">Judul bagian (opsional)</Label>
            <Input
                id="pp-title"
                v-model="p.title"
                placeholder="Mis. Promo GPU minggu ini"
            />
        </div>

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
        <template v-else>
            <div class="grid grid-cols-1 gap-1.5">
                <Label for="pp-q">Cari produk</Label>
                <Input id="pp-q" v-model="q" placeholder="Ketik nama produk…" />
                <ul
                    v-if="found.length"
                    class="max-h-48 overflow-y-auto rounded-md border"
                >
                    <li
                        v-for="c in found"
                        :key="c.id"
                        class="flex items-center gap-2 border-b p-1.5 last:border-0"
                    >
                        <img
                            :src="c.image"
                            alt=""
                            class="h-8 w-8 shrink-0 rounded object-cover"
                        />
                        <span class="min-w-0 flex-1 truncate text-xs">{{
                            c.name
                        }}</span>
                        <button
                            type="button"
                            class="rounded p-1 hover:bg-muted disabled:opacity-40"
                            :disabled="(p.product_ids ?? []).includes(c.id)"
                            :aria-label="`Tambah ${c.name}`"
                            @click="addManual(c.id)"
                        >
                            <Plus class="h-4 w-4" />
                        </button>
                    </li>
                </ul>
            </div>
        </template>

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

        <!-- ── Hasil ── -->
        <div class="grid grid-cols-1 gap-1.5">
            <p class="text-sm font-semibold">
                Yang tampil di halaman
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
                    Tidak ada produk yang cocok.
                </li>
                <li
                    v-for="(c, i) in results"
                    :key="c.id"
                    class="flex items-center gap-2 border-b p-1.5 last:border-0"
                >
                    <img
                        :src="c.image"
                        alt=""
                        class="h-9 w-9 shrink-0 rounded object-cover"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-medium">{{ c.name }}</p>
                        <p class="text-xs">
                            {{ fmt(priceOf(c)) }}
                            <span
                                v-if="promoOf(c)"
                                class="ml-1 rounded bg-red-100 px-1 text-[10px] font-semibold text-red-700"
                                >{{ promoOf(c) }}</span
                            >
                        </p>
                    </div>
                    <template v-if="isManual">
                        <button
                            type="button"
                            class="rounded p-1 hover:bg-muted"
                            aria-label="Naikkan"
                            :disabled="i === 0"
                            @click="moveManual(i, -1)"
                        >
                            <ArrowUp class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            class="rounded p-1 hover:bg-muted"
                            aria-label="Turunkan"
                            :disabled="i === results.length - 1"
                            @click="moveManual(i, 1)"
                        >
                            <ArrowDown class="h-3.5 w-3.5" />
                        </button>
                        <button
                            type="button"
                            class="rounded p-1 text-destructive hover:bg-muted"
                            :aria-label="`Hapus ${c.name}`"
                            @click="removeManual(c.id)"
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
    </div>
</template>
