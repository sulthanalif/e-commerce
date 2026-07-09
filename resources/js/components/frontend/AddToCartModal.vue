<script setup lang="ts">
import { Dialog, DialogContent } from '@/Components/ui/dialog';
import { useCart, type ProductSkuData } from '@/composables/useCart';
import { computed, ref, watch } from 'vue';

export interface ModalProduct {
    id: string;
    name: string;
    brand: string;
    image: string;
    skus: ProductSkuData[];
}

const props = defineProps<{ product: ModalProduct | null }>();
const emit = defineEmits<{ close: [] }>();

const { addItem, saveProductSkus } = useCart();

const selectedAttrs = ref<Record<string, string>>({});

const open = computed(() => props.product !== null);

const attributeGroups = computed((): Record<string, string[]> => {
    const groups: Record<string, string[]> = {};
    for (const sku of props.product?.skus ?? []) {
        for (const attr of sku.attributes) {
            if (!groups[attr.name]) groups[attr.name] = [];
            if (!groups[attr.name].includes(attr.value))
                groups[attr.name].push(attr.value);
        }
    }
    return groups;
});

const hasVariants = computed(
    () => Object.keys(attributeGroups.value).length > 0,
);

const selectedSku = computed((): ProductSkuData | null => {
    const skus = props.product?.skus ?? [];
    if (!skus.length) return null;
    if (!hasVariants.value) return skus[0];
    const match = skus.find((sku) =>
        sku.attributes.every(
            (attr) => selectedAttrs.value[attr.name] === attr.value,
        ),
    );
    return match ?? skus[0];
});

// SKU habis stok tetap tampil tapi tidak bisa dipilih (hanya saat produk punya >1 varian)
const isVariantValueOutOfStock = (attrName: string, val: string) => {
    const skus = props.product?.skus ?? [];
    const candidate = { ...selectedAttrs.value, [attrName]: val };
    const matches = skus.filter((sku) =>
        sku.attributes.every((attr) => candidate[attr.name] === attr.value),
    );
    return matches.length > 0 && matches.every((sku) => (sku.stock ?? 0) <= 0);
};

const displayImage = computed(
    () =>
        selectedSku.value?.image ??
        props.product?.image ??
        '/images/default.jpg',
);

const displayPrice = computed(() => selectedSku.value?.price ?? 0);
const displayOriginalPrice = computed(
    () => selectedSku.value?.original_price ?? null,
);
const discountLabel = computed(() => selectedSku.value?.discount_label ?? null);
const displayStock = computed(() => selectedSku.value?.stock ?? 0);
const isOutOfStock = computed(() => displayStock.value <= 0);

const discountPct = computed(() => {
    if (!displayOriginalPrice.value || !displayPrice.value) return 0;
    return Math.round(
        (1 - displayPrice.value / displayOriginalPrice.value) * 100,
    );
});

const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID');

const initSelection = () => {
    const skus = props.product?.skus ?? [];
    if (!skus.length) return;
    const target = skus.find((s) => s.original_price !== null) ?? skus[0];
    if (!target.attributes.length) return;
    const attrs: Record<string, string> = {};
    for (const attr of target.attributes) attrs[attr.name] = attr.value;
    selectedAttrs.value = attrs;
};

watch(
    () => props.product,
    (p) => {
        if (p) initSelection();
        else selectedAttrs.value = {};
    },
    { immediate: true },
);

const handleAddToCart = () => {
    const p = props.product;
    const sku = selectedSku.value;
    if (!p || !sku || isOutOfStock.value) return;

    addItem({
        id: p.id,
        sku_id: sku.id,
        name: p.name,
        price: sku.price,
        image: sku.image ?? p.image,
        brand: p.brand,
    });
    if (p.skus?.length) saveProductSkus(p.id, p.skus);
    emit('close');
};
</script>

<template>
    <Dialog
        :open="open"
        @update:open="
            (v) => {
                if (!v) emit('close');
            }
        "
    >
        <DialogContent class="atc-modal" :show-close-button="false">
            <!-- Close button -->
            <button
                type="button"
                class="atc-close"
                aria-label="Tutup"
                @click="emit('close')"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>

            <div class="atc-layout">
                <!-- ── Panel kiri: gambar ── -->
                <div class="atc-img-panel">
                    <div class="atc-img-wrap">
                        <img
                            :src="displayImage"
                            :alt="product?.name"
                            class="atc-img"
                            @error="
                                ($event.target as HTMLImageElement).src =
                                    '/images/default.jpg'
                            "
                        />
                    </div>
                    <!-- Badge brand -->
                    <div v-if="product?.brand" class="atc-brand-badge">
                        {{ product.brand }}
                    </div>
                </div>

                <!-- ── Panel kanan: info ── -->
                <div class="atc-body">
                    <!-- Nama produk -->
                    <h2 class="atc-name">{{ product?.name }}</h2>

                    <!-- Harga -->
                    <div class="atc-price-block">
                        <div class="atc-price-row">
                            <span class="atc-price-main">{{
                                fmt(displayPrice)
                            }}</span>
                            <span
                                v-if="discountPct > 0"
                                class="atc-discount-pill"
                                >-{{ discountPct }}%</span
                            >
                        </div>
                        <div
                            v-if="displayOriginalPrice"
                            class="atc-price-original"
                        >
                            {{ fmt(displayOriginalPrice) }}
                        </div>
                    </div>

                    <div class="atc-divider"></div>

                    <!-- Pilihan varian -->
                    <div v-if="hasVariants" class="atc-variants">
                        <div
                            v-for="(values, attrName) in attributeGroups"
                            :key="attrName"
                            class="atc-variant-group"
                        >
                            <div class="atc-variant-label">
                                {{ attrName }}:
                                <strong>{{ selectedAttrs[attrName] }}</strong>
                            </div>
                            <div class="atc-variant-options">
                                <button
                                    v-for="val in values"
                                    :key="val"
                                    type="button"
                                    :class="[
                                        'atc-vbtn',
                                        {
                                            'atc-vbtn--active':
                                                selectedAttrs[attrName] === val,
                                            'atc-vbtn--disabled':
                                                isVariantValueOutOfStock(
                                                    attrName,
                                                    val,
                                                ),
                                        },
                                    ]"
                                    :disabled="
                                        isVariantValueOutOfStock(attrName, val)
                                    "
                                    @click="selectedAttrs[attrName] = val"
                                >
                                    {{ val }}
                                    <span
                                        v-if="
                                            isVariantValueOutOfStock(
                                                attrName,
                                                val,
                                            )
                                        "
                                        class="atc-vbtn-sold"
                                        >Habis</span
                                    >
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Status stok -->
                    <div
                        :class="[
                            'atc-stock',
                            isOutOfStock ? 'atc-stock--empty' : 'atc-stock--ok',
                        ]"
                    >
                        <i
                            :class="
                                isOutOfStock
                                    ? 'fa-solid fa-circle-xmark'
                                    : 'fa-solid fa-circle-check'
                            "
                        ></i>
                        <span>{{
                            isOutOfStock
                                ? 'Stok habis untuk varian ini'
                                : `Stok tersedia: ${displayStock} unit`
                        }}</span>
                    </div>

                    <!-- Tombol CTA -->
                    <button
                        type="button"
                        class="atc-cta"
                        :disabled="!selectedSku || isOutOfStock"
                        @click="handleAddToCart"
                    >
                        <i class="fa-solid fa-bag-shopping"></i>
                        Tambah ke Keranjang
                    </button>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
/* ── Override DialogContent default padding ── */
:deep([data-slot='dialog-content']) {
    padding: 0;
    gap: 0;
    max-width: 580px;
    border-radius: 16px;
    overflow: hidden;
}

/* ── Close button ── */
.atc-close {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 10;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.06);
    border: none;
    color: #6b7280;
    font-size: 0.875rem;
    cursor: pointer;
    transition:
        background 0.15s,
        color 0.15s;
}
.atc-close:hover {
    background: rgba(0, 0, 0, 0.12);
    color: #111827;
}

/* ── Layout dua kolom ── */
.atc-layout {
    display: flex;
    flex-direction: column;
    min-height: 0;
}

@media (min-width: 540px) {
    .atc-layout {
        flex-direction: row;
        min-height: 340px;
    }
}

/* ── Panel gambar ── */
.atc-img-panel {
    position: relative;
    background: linear-gradient(145deg, #f0f4ff 0%, #e8eef8 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
    flex-shrink: 0;
}

@media (max-width: 539px) {
    .atc-img-panel {
        min-height: 200px;
    }
}

@media (min-width: 540px) {
    .atc-img-panel {
        width: 220px;
    }
}

.atc-img-wrap {
    width: 100%;
    max-width: 180px;
    aspect-ratio: 1 / 1;
    display: flex;
    align-items: center;
    justify-content: center;
}

.atc-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    filter: drop-shadow(0 8px 16px rgba(37, 99, 235, 0.12));
    transition: transform 0.3s ease;
}

.atc-img:hover {
    transform: scale(1.04);
}

.atc-brand-badge {
    position: absolute;
    bottom: 12px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(4px);
    border: 1px solid rgba(37, 99, 235, 0.15);
    border-radius: 20px;
    padding: 3px 12px;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--jp-primary, #2563eb);
    white-space: nowrap;
}

/* ── Panel info ── */
.atc-body {
    flex: 1;
    padding: 1.5rem 1.5rem 1.5rem 1.5rem;
    display: flex;
    flex-direction: column;
    gap: 1rem;
    min-width: 0;
    padding-top: 2rem;
}

@media (min-width: 540px) {
    .atc-body {
        padding-top: 1.5rem;
    }
}

.atc-name {
    font-size: 1rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.4;
    margin: 0;
    padding-right: 1.5rem;
}

/* ── Harga ── */
.atc-price-block {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.atc-price-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.atc-price-main {
    font-size: 1.375rem;
    font-weight: 800;
    color: var(--jp-primary, #2563eb);
    letter-spacing: -0.01em;
}

.atc-discount-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 20px;
    background: #fee2e2;
    color: #dc2626;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.02em;
}

.atc-price-original {
    font-size: 0.8rem;
    color: #9ca3af;
    text-decoration: line-through;
    font-weight: 400;
}

/* ── Divider ── */
.atc-divider {
    height: 1px;
    background: #f1f5f9;
    margin: 0;
}

/* ── Varian ── */
.atc-variants {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.atc-variant-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.atc-variant-label {
    font-size: 0.8rem;
    color: #6b7280;
    font-weight: 500;
}

.atc-variant-label strong {
    color: #111827;
    font-weight: 600;
}

.atc-variant-options {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.atc-vbtn {
    padding: 5px 12px;
    border: 1.5px solid #e2e8f0;
    border-radius: 6px;
    background: #fff;
    font-size: 0.8rem;
    font-weight: 500;
    color: #374151;
    cursor: pointer;
    transition:
        border-color 0.15s,
        background 0.15s,
        color 0.15s,
        box-shadow 0.15s;
    line-height: 1.4;
}

.atc-vbtn:hover {
    border-color: var(--jp-primary, #2563eb);
    color: var(--jp-primary, #2563eb);
}

.atc-vbtn--active {
    border-color: var(--jp-primary, #2563eb);
    background: rgba(37, 99, 235, 0.07);
    color: var(--jp-primary, #2563eb);
    font-weight: 700;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.atc-vbtn--disabled {
    cursor: not-allowed;
    opacity: 0.5;
    text-decoration: line-through;
}

.atc-vbtn--disabled:hover {
    border-color: #e2e8f0;
    color: #374151;
}

.atc-vbtn-sold {
    display: block;
    font-size: 9px;
    font-weight: 700;
    text-decoration: none;
    color: #dc2626;
}

/* ── Stok ── */
.atc-stock {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.78rem;
    font-weight: 500;
    margin-top: auto;
}

.atc-stock--ok {
    color: #16a34a;
}

.atc-stock--empty {
    color: #dc2626;
}

/* ── Tombol CTA ── */
.atc-cta {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    background: var(--jp-primary, #2563eb);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-size: 0.875rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    cursor: pointer;
    transition:
        background 0.2s,
        transform 0.15s,
        box-shadow 0.2s;
}

.atc-cta:hover:not(:disabled) {
    background: #1d4ed8;
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.35);
    transform: translateY(-1px);
}

.atc-cta:active:not(:disabled) {
    transform: translateY(0);
}

.atc-cta:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
</style>
