<script setup lang="ts">
import VoucherModal from '@/components/frontend/VoucherModal.vue';
import { useCart, type CartItem } from '@/composables/useCart';
import { useVoucher } from '@/composables/useVoucher';
import { useWhatsapp } from '@/composables/useWhatsapp';
import { useWishlist } from '@/composables/useWishlist';
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';

interface RecommendedProduct {
    id: string;
    name: string;
    brand: string;
    price: number;
    originalPrice?: number | null;
    image: string;
    specs: string[];
    rating: number;
    reviews: number;
    badge?: string | null;
    badgeType?: string | null;
    inStock: boolean;
}

const props = defineProps<{ recommendedProducts?: RecommendedProduct[] }>();

const {
    items,
    totalItems,
    totalPrice,
    updateQty,
    removeItem,
    clearCart,
    addItem,
    getProductSkus,
    changeVariant,
    saveProductSkus,
    refreshSkuPrices,
} = useCart();

// ─── Real-time stock sync ─────────────────────────────────────
const stockSyncing = ref(false);

async function syncStock() {
    const skuIds = items.value.map((i) => i.sku_id).filter(Boolean) as string[];
    if (skuIds.length === 0) return;

    stockSyncing.value = true;
    try {
        const res = await fetch('/cart/sync-stock', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN':
                    (
                        document.querySelector(
                            'meta[name="csrf-token"]',
                        ) as HTMLMetaElement
                    )?.content ?? '',
            },
            body: JSON.stringify({ sku_ids: skuIds }),
        });
        if (!res.ok) return;
        const freshSkus: Record<string, any> = await res.json();

        // Group fresh SKU data by product_id using current cart state
        const byProduct: Record<string, any[]> = {};
        for (const item of items.value) {
            if (!item.sku_id || !freshSkus[item.sku_id]) continue;
            if (!byProduct[item.id]) byProduct[item.id] = [];
            byProduct[item.id].push(freshSkus[item.sku_id]);
        }

        // Merge fresh stock/price into cached SKU lists
        for (const [productId, freshList] of Object.entries(byProduct)) {
            const cached = getProductSkus(productId);
            const merged = cached.map((s) => {
                const fresh = freshSkus[s.id];
                return fresh
                    ? {
                          ...s,
                          stock: fresh.stock,
                          price: fresh.price,
                          original_price: fresh.original_price,
                          discount_label: fresh.discount_label,
                      }
                    : s;
            });
            // Add any SKUs not yet in cache (edge case)
            for (const f of freshList) {
                if (!merged.find((s) => s.id === f.id)) merged.push(f);
            }
            saveProductSkus(productId, merged);
        }

        // Sync price on cart items themselves
        refreshSkuPrices(freshSkus);
    } finally {
        stockSyncing.value = false;
    }
}

const skuLabel = (productId: string, skuId: string): string => {
    const sku = getProductSkus(productId).find((s) => s.id === skuId);
    if (!sku) return '';
    return sku.attributes.map((a) => a.value).join(' / ');
};

const hasVariants = (productId: string) =>
    getProductSkus(productId).length >= 1;

const skuOriginalPrice = (item: CartItem): number | null => {
    if (!item.sku_id) return null;
    return (
        getProductSkus(item.id).find((s) => s.id === item.sku_id)
            ?.original_price ?? null
    );
};

const onVariantChange = (item: CartItem, newSkuId: string) => {
    if (!item.sku_id || item.sku_id === newSkuId) return;
    const newSku = getProductSkus(item.id).find((s) => s.id === newSkuId);
    if (newSku) {
        changeVariant(
            item.id,
            item.sku_id,
            newSkuId,
            newSku.price,
            newSku.image,
        );
        openDropdown.value = null;
    }
};

// ─── Custom dropdown state ────────────────────────────────────
const openDropdown = ref<string | null>(null);
const dropdownPos = ref({ top: 0, left: 0, minWidth: 0 });

const dropdownKey = (item: CartItem) => `${item.id}_${item.sku_id}`;

const toggleDropdown = (item: CartItem, e: MouseEvent) => {
    const key = dropdownKey(item);
    if (openDropdown.value === key) {
        openDropdown.value = null;
        return;
    }
    const rect = (e.currentTarget as HTMLElement).getBoundingClientRect();
    dropdownPos.value = {
        top: rect.bottom + 6,
        left: rect.left,
        minWidth: Math.max(rect.width, 200),
    };
    openDropdown.value = key;
};

const closeDropdown = (e: MouseEvent) => {
    if (
        !(e.target as HTMLElement).closest(
            '.jp-variant-dropdown, .jp-variant-menu-teleport',
        )
    ) {
        openDropdown.value = null;
    }
};

onMounted(() => {
    document.addEventListener('click', closeDropdown);
    window.addEventListener(
        'scroll',
        () => {
            openDropdown.value = null;
        },
        { passive: true },
    );
    syncStock();
});
onUnmounted(() => {
    document.removeEventListener('click', closeDropdown);
});
const { isInWishlist, toggleItem: toggleWishlist } = useWishlist();
const {
    productVoucher,
    productDiscount,
    voucherMsg,
    applyVoucher,
    removeProductVoucher,
} = useVoucher();

// ─── Voucher ─────────────────────────────────────────────────
const showVoucherModal = ref(false);
const cartItemsPayload = computed(() =>
    items.value.map((i) => ({
        product_id: String(i.id),
        price: i.price,
        qty: i.qty,
    })),
);

// Voucher tersimpan di localStorage, jadi diskonnya basi begitu isi keranjang
// berubah. Hitung ulang ke server; kalau sudah tidak memenuhi syarat, lepas.
watch([totalPrice, () => items.value.length], async () => {
    const code = productVoucher.value?.code;
    if (!code) return;
    await applyVoucher(code, totalPrice.value, cartItemsPayload.value);
    if (voucherMsg.value?.type === 'error') removeProductVoucher();
    voucherMsg.value = null;
});

// ─── Tax ─────────────────────────────────────────────────────
const page = usePage();
const { message: waMessage, waLinkRaw } = useWhatsapp();
const storeTax = computed(
    () =>
        (page.props as any).storeTax as {
            enabled: boolean;
            percentage: number;
        },
);
const checkoutEnabled = computed(
    () => Boolean((page.props as any).checkoutEnabled),
);

// ─── Totals ───────────────────────────────────────────────────
const grandTotal = computed(() =>
    Math.max(0, totalPrice.value - productDiscount.value),
);

// ─── Recommended Products ─────────────────────────────────────
const recomProducts = props.recommendedProducts ?? [];

// ─── Helpers ─────────────────────────────────────────────────
const fmt = (p: number) => 'Rp ' + p.toLocaleString('id-ID');

const badgeClass = (type?: string | null) => {
    const map: Record<string, string> = {
        flagship: 'jp-badge-flagship',
        sale: 'jp-badge-sale',
        new: 'jp-badge-new',
        hot: 'jp-badge-hot',
        value: 'jp-badge-value',
    };
    return type ? (map[type] ?? 'jp-badge-new') : '';
};

const stars = (rating: number) => {
    const full = Math.floor(rating);
    const half = rating % 1 >= 0.5 ? 1 : 0;
    return { full, half, empty: 5 - full - half };
};

const whatsappUrl = computed(() => {
    if (items.value.length === 0) return '#';

    // Pembuka & penutup diatur admin; rincian belanjanya tetap dirakit di sini
    // supaya formatnya tidak bisa rusak dari panel.
    let message = waMessage('wa_msg_cart_intro') + '\n\n';

    items.value.forEach((item, index) => {
        const variant = item.sku_id ? skuLabel(item.id, item.sku_id) : '';
        const itemPrice = fmt(item.price);
        const itemSubtotal = fmt(item.price * item.qty);

        message += `*${index + 1}. ${item.brand} - ${item.name}*\n`;
        if (variant) {
            message += `   - Varian: ${variant}\n`;
        }
        message += `   - Jumlah: ${item.qty}x\n`;
        message += `   - Harga Satuan: ${itemPrice}\n`;
        message += `   - Subtotal: ${itemSubtotal}\n\n`;
    });

    message += `*Total Item:* ${totalItems.value} barang\n`;
    if (productVoucher.value) {
        message += `*Subtotal:* ${fmt(totalPrice.value)}\n`;
        message += `*Voucher ${productVoucher.value.code}:* -${fmt(productDiscount.value)}\n`;
    }
    message += `*Total Pembayaran:* ${fmt(grandTotal.value)}\n\n`;
    message += waMessage('wa_msg_cart_outro');

    return waLinkRaw(message);
});
</script>

<template>
    <LandingLayout>
        <Head>
            <title>Keranjang Belanja — Jaya PC Jakarta</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            Keranjang Belanja
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Page Header -->
            <div class="jp-shop-header">
                <div class="jp-container">
                    <div
                        style="
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            flex-wrap: wrap;
                            gap: 1rem;
                        "
                    >
                        <div>
                            <h1 class="jp-shop-page-title">
                                <i
                                    class="fa-solid fa-bag-shopping"
                                    aria-hidden="true"
                                    style="
                                        color: var(--jp-primary);
                                        margin-right: 0.5rem;
                                    "
                                ></i>
                                Keranjang Belanja
                            </h1>
                            <p class="jp-shop-page-desc">
                                {{ totalItems }} item dalam keranjangmu
                                <span
                                    v-if="stockSyncing"
                                    style="
                                        font-size: 0.75rem;
                                        color: var(--jp-gray-400);
                                        margin-left: 0.5rem;
                                    "
                                >
                                    <i class="fa-solid fa-rotate fa-spin"></i>
                                    memeriksa stok...
                                </span>
                            </p>
                        </div>
                        <Link
                            href="/shop"
                            class="jp-btn jp-btn-outline-primary jp-btn-sm"
                        >
                            <i class="fa-solid fa-arrow-left"></i> Lanjut
                            Belanja
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Cart Content -->
            <section
                class="jp-section jp-section-sm"
                aria-label="Keranjang belanja"
            >
                <div class="jp-container">
                    <div class="jp-cart-layout">
                        <!-- Cart Main -->
                        <div class="jp-cart-main">
                            <div class="jp-cart-card">
                                <div class="jp-cart-card-header">
                                    <h2 class="jp-cart-card-title">
                                        Produk dalam Keranjang
                                    </h2>
                                </div>

                                <!-- Empty State -->
                                <div
                                    v-if="items.length === 0"
                                    style="
                                        padding: var(--jp-space-12);
                                        text-align: center;
                                    "
                                >
                                    <i
                                        class="fa-solid fa-bag-shopping"
                                        style="
                                            font-size: 3rem;
                                            color: var(--jp-gray-300);
                                            display: block;
                                            margin-bottom: var(--jp-space-4);
                                        "
                                    ></i>
                                    <p
                                        style="
                                            color: var(--jp-gray-500);
                                            font-size: var(--jp-text-lg);
                                            margin-bottom: var(--jp-space-5);
                                        "
                                    >
                                        Keranjangmu masih kosong.
                                    </p>
                                    <Link
                                        href="/shop"
                                        class="jp-btn jp-btn-primary"
                                    >
                                        <i class="fa-solid fa-store"></i> Mulai
                                        Belanja
                                    </Link>
                                </div>

                                <!-- Cart Items -->
                                <div
                                    v-else
                                    aria-live="polite"
                                    aria-label="Daftar produk di keranjang"
                                >
                                    <div
                                        v-for="item in items"
                                        :key="`${item.id}_${item.sku_id}`"
                                        class="jp-cart-item"
                                    >
                                        <div class="jp-cart-item-img">
                                            <Link :href="`/product/${item.id}`">
                                                <img
                                                    :src="item.image"
                                                    :alt="item.name"
                                                    loading="lazy"
                                                    width="80"
                                                    height="80"
                                                    style="
                                                        width: 80px;
                                                        height: 80px;
                                                        object-fit: contain;
                                                    "
                                                    @error="
                                                        (
                                                            $event.target as HTMLImageElement
                                                        ).src =
                                                            '/images/default.jpg'
                                                    "
                                                />
                                            </Link>
                                        </div>
                                        <div class="jp-cart-item-info">
                                            <span class="jp-cart-item-brand">{{
                                                item.brand
                                            }}</span>
                                            <Link
                                                :href="`/product/${item.id}`"
                                                class="jp-cart-item-name"
                                                >{{ item.name }}</Link
                                            >
                                            <!-- Custom variant dropdown -->
                                            <div
                                                v-if="hasVariants(item.id)"
                                                class="jp-variant-dropdown"
                                            >
                                                <button
                                                    type="button"
                                                    class="jp-variant-trigger"
                                                    :class="{
                                                        open:
                                                            openDropdown ===
                                                            dropdownKey(item),
                                                        'jp-variant-trigger--single':
                                                            getProductSkus(
                                                                item.id,
                                                            ).length <= 1,
                                                    }"
                                                    :disabled="
                                                        getProductSkus(item.id)
                                                            .length <= 1
                                                    "
                                                    @click.stop="
                                                        getProductSkus(item.id)
                                                            .length > 1 &&
                                                        toggleDropdown(
                                                            item,
                                                            $event,
                                                        )
                                                    "
                                                >
                                                    <i
                                                        class="fa-solid fa-tag jp-variant-trigger-icon"
                                                    ></i>
                                                    <span
                                                        class="jp-variant-trigger-label"
                                                        >{{
                                                            skuLabel(
                                                                item.id,
                                                                item.sku_id ??
                                                                    '',
                                                            ) || 'Pilih Varian'
                                                        }}</span
                                                    >
                                                    <i
                                                        class="fa-solid fa-chevron-down jp-variant-trigger-chevron"
                                                    ></i>
                                                </button>
                                                <Teleport to="body">
                                                    <div
                                                        v-show="
                                                            openDropdown ===
                                                            dropdownKey(item)
                                                        "
                                                        class="jp-variant-menu-teleport"
                                                        :style="{
                                                            position: 'fixed',
                                                            top:
                                                                dropdownPos.top +
                                                                'px',
                                                            left:
                                                                dropdownPos.left +
                                                                'px',
                                                            minWidth:
                                                                dropdownPos.minWidth +
                                                                'px',
                                                            zIndex: 9999,
                                                        }"
                                                    >
                                                        <button
                                                            v-for="sku in getProductSkus(
                                                                item.id,
                                                            )"
                                                            :key="sku.id"
                                                            type="button"
                                                            class="jp-variant-option"
                                                            :class="{
                                                                'jp-variant-option--active':
                                                                    sku.id ===
                                                                    item.sku_id,
                                                                'jp-variant-option--disabled':
                                                                    sku.stock <=
                                                                    0,
                                                            }"
                                                            :disabled="
                                                                sku.stock <= 0
                                                            "
                                                            @click.stop="
                                                                onVariantChange(
                                                                    item,
                                                                    sku.id,
                                                                )
                                                            "
                                                        >
                                                            <i
                                                                class="fa-solid fa-check jp-variant-option-check"
                                                            ></i>
                                                            <span
                                                                class="jp-variant-option-text"
                                                            >
                                                                {{
                                                                    sku.attributes
                                                                        .map(
                                                                            (
                                                                                a,
                                                                            ) =>
                                                                                a.value,
                                                                        )
                                                                        .join(
                                                                            ' / ',
                                                                        )
                                                                }}
                                                            </span>
                                                            <span
                                                                v-if="
                                                                    sku.stock <=
                                                                    0
                                                                "
                                                                class="jp-variant-option-badge jp-variant-option-badge--sold"
                                                                >Habis</span
                                                            >
                                                            <span
                                                                v-else-if="
                                                                    sku.stock <=
                                                                    5
                                                                "
                                                                class="jp-variant-option-badge jp-variant-option-badge--low"
                                                                >Sisa
                                                                {{
                                                                    sku.stock
                                                                }}</span
                                                            >
                                                        </button>
                                                    </div>
                                                </Teleport>
                                            </div>
                                        </div>
                                        <div class="jp-cart-item-price">
                                            <span
                                                :class="
                                                    skuOriginalPrice(item)
                                                        ? 'jp-price-sale'
                                                        : ''
                                                "
                                                >{{ fmt(item.price) }}</span
                                            >
                                            <span
                                                v-if="skuOriginalPrice(item)"
                                                class="jp-price-original"
                                                style="display: block"
                                                >{{
                                                    fmt(skuOriginalPrice(item)!)
                                                }}</span
                                            >
                                        </div>
                                        <div class="jp-cart-item-qty">
                                            <div
                                                class="jp-qty-input"
                                                role="group"
                                                aria-label="Pilih jumlah"
                                            >
                                                <button
                                                    class="jp-qty-btn"
                                                    type="button"
                                                    aria-label="Kurangi jumlah"
                                                    @click="
                                                        updateQty(
                                                            item.id,
                                                            item.qty - 1,
                                                            item.sku_id,
                                                        )
                                                    "
                                                >
                                                    −
                                                </button>
                                                <input
                                                    class="jp-qty-value"
                                                    type="number"
                                                    :value="item.qty"
                                                    min="1"
                                                    max="99"
                                                    aria-label="Jumlah"
                                                    @change="
                                                        updateQty(
                                                            item.id,
                                                            Number(
                                                                (
                                                                    $event.target as HTMLInputElement
                                                                ).value,
                                                            ),
                                                            item.sku_id,
                                                        )
                                                    "
                                                />
                                                <button
                                                    class="jp-qty-btn"
                                                    type="button"
                                                    aria-label="Tambah jumlah"
                                                    @click="
                                                        updateQty(
                                                            item.id,
                                                            item.qty + 1,
                                                            item.sku_id,
                                                        )
                                                    "
                                                >
                                                    +
                                                </button>
                                            </div>
                                        </div>
                                        <div class="jp-cart-item-subtotal">
                                            {{ fmt(item.price * item.qty) }}
                                            <div
                                                v-if="
                                                    productVoucher
                                                        ?.eligible_product_ids
                                                        ?.length &&
                                                    productVoucher.eligible_product_ids.includes(
                                                        item.id,
                                                    )
                                                "
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-success);
                                                    font-weight: 600;
                                                    margin-top: 2px;
                                                    white-space: nowrap;
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-ticket"
                                                    style="font-size: 10px"
                                                ></i>
                                                -{{
                                                    fmt(
                                                        productVoucher
                                                            .product_discounts?.[
                                                            String(item.id)
                                                        ] ?? 0,
                                                    )
                                                }}
                                            </div>
                                        </div>
                                        <button
                                            class="jp-cart-item-remove"
                                            type="button"
                                            :aria-label="`Hapus ${item.name}`"
                                            @click="
                                                removeItem(item.id, item.sku_id)
                                            "
                                        >
                                            <i
                                                class="fa-solid fa-xmark"
                                                aria-hidden="true"
                                            ></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Clear Cart -->
                            <div
                                v-if="items.length > 0"
                                style="
                                    display: flex;
                                    justify-content: flex-end;
                                    margin-top: var(--jp-space-3);
                                "
                            >
                                <button
                                    class="jp-btn jp-btn-ghost jp-btn-sm"
                                    type="button"
                                    aria-label="Kosongkan keranjang"
                                    @click="clearCart()"
                                >
                                    <i
                                        class="fa-solid fa-trash"
                                        aria-hidden="true"
                                    ></i>
                                    Kosongkan Keranjang
                                </button>
                            </div>

                            <!-- Trust Badges -->
                            <div
                                style="
                                    display: flex;
                                    flex-wrap: wrap;
                                    gap: var(--jp-space-4);
                                    margin-top: var(--jp-space-5);
                                    padding: var(--jp-space-5);
                                    background: var(--jp-bg-surface);
                                    border-radius: var(--jp-radius-xl);
                                    border: var(--jp-border-width) solid
                                        var(--jp-border-color);
                                "
                            >
                                <div
                                    class="jp-trust-item"
                                    style="
                                        padding: 0;
                                        flex: 1;
                                        min-width: 160px;
                                    "
                                >
                                    <div class="jp-trust-icon">
                                        <i
                                            class="fa-solid fa-shield-halved"
                                        ></i>
                                    </div>
                                    <div>
                                        <div class="jp-trust-text-title">
                                            Garansi Resmi
                                        </div>
                                        <p class="jp-trust-text-desc">
                                            Distributor terpercaya
                                        </p>
                                    </div>
                                </div>
                                <div
                                    class="jp-trust-item"
                                    style="
                                        padding: 0;
                                        flex: 1;
                                        min-width: 160px;
                                    "
                                >
                                    <div class="jp-trust-icon">
                                        <i class="fa-solid fa-truck-fast"></i>
                                    </div>
                                    <div>
                                        <div class="jp-trust-text-title">
                                            Pengiriman Cepat
                                        </div>
                                        <p class="jp-trust-text-desc">
                                            Same-day Jakarta
                                        </p>
                                    </div>
                                </div>
                                <div
                                    class="jp-trust-item"
                                    style="
                                        padding: 0;
                                        flex: 1;
                                        min-width: 160px;
                                    "
                                >
                                    <div class="jp-trust-icon">
                                        <i class="fa-solid fa-rotate"></i>
                                    </div>
                                    <div>
                                        <div class="jp-trust-text-title">
                                            Retur 3 Hari
                                        </div>
                                        <p class="jp-trust-text-desc">
                                            Jika produk cacat
                                        </p>
                                    </div>
                                </div>
                                <div
                                    class="jp-trust-item"
                                    style="
                                        padding: 0;
                                        flex: 1;
                                        min-width: 160px;
                                    "
                                >
                                    <div class="jp-trust-icon">
                                        <i class="fa-solid fa-credit-card"></i>
                                    </div>
                                    <div>
                                        <div class="jp-trust-text-title">
                                            Cicilan 0%
                                        </div>
                                        <p class="jp-trust-text-desc">
                                            Via kartu kredit
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- /cart main -->

                        <!-- Order Summary -->
                        <div class="jp-cart-sidebar">
                            <div class="jp-order-summary">
                                <div class="jp-order-summary-header">
                                    <h2 class="jp-order-summary-title">
                                        Ringkasan Pesanan
                                    </h2>
                                </div>
                                <div class="jp-order-summary-body">
                                    <div class="jp-summary-row">
                                        <span class="jp-summary-label"
                                            >Subtotal ({{
                                                totalItems
                                            }}
                                            item)</span
                                        >
                                        <span class="jp-summary-value">{{
                                            fmt(totalPrice)
                                        }}</span>
                                    </div>

                                    <!-- Voucher -->
                                    <button
                                        type="button"
                                        class="jp-voucher-trigger"
                                        :class="{ applied: !!productVoucher }"
                                        :aria-label="
                                            productVoucher
                                                ? `Voucher ${productVoucher.code} terpasang, ubah voucher`
                                                : 'Pilih voucher'
                                        "
                                        @click="showVoucherModal = true"
                                    >
                                        <span class="jp-voucher-trigger-icon">
                                            <i
                                                class="fa-solid fa-ticket"
                                                aria-hidden="true"
                                            ></i>
                                        </span>
                                        <span class="jp-voucher-trigger-text">
                                            <span
                                                class="jp-voucher-trigger-title"
                                            >
                                                {{
                                                    productVoucher
                                                        ? productVoucher.code
                                                        : 'Pakai Voucher'
                                                }}
                                            </span>
                                            <span
                                                class="jp-voucher-trigger-sub"
                                            >
                                                {{
                                                    productVoucher
                                                        ? `Hemat ${fmt(productDiscount)} — ketuk untuk ganti`
                                                        : 'Ketuk untuk lihat voucher yang tersedia'
                                                }}
                                            </span>
                                        </span>
                                        <span
                                            v-if="productVoucher"
                                            class="jp-voucher-trigger-remove"
                                            role="button"
                                            tabindex="0"
                                            aria-label="Hapus voucher"
                                            @click.stop="removeProductVoucher"
                                            @keydown.enter.stop.prevent="
                                                removeProductVoucher
                                            "
                                        >
                                            <i
                                                class="fa-solid fa-xmark"
                                                aria-hidden="true"
                                            ></i>
                                        </span>
                                        <i
                                            v-else
                                            class="fa-solid fa-chevron-right jp-voucher-trigger-chevron"
                                            aria-hidden="true"
                                        ></i>
                                    </button>

                                    <div
                                        v-if="productVoucher"
                                        class="jp-summary-row"
                                    >
                                        <span
                                            class="jp-summary-label"
                                            style="color: var(--jp-success)"
                                        >
                                            Diskon Voucher
                                        </span>
                                        <span
                                            class="jp-summary-value"
                                            style="
                                                color: var(--jp-success);
                                                font-weight: 700;
                                            "
                                            >-{{ fmt(productDiscount) }}</span
                                        >
                                    </div>

                                    <hr class="jp-summary-divider" />
                                    <div class="jp-summary-total-row">
                                        <span class="jp-summary-total-label"
                                            >Total</span
                                        >
                                        <span class="jp-summary-total-price">{{
                                            fmt(grandTotal)
                                        }}</span>
                                    </div>
                                    <p
                                        v-if="storeTax.enabled"
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                            margin-top: var(--jp-space-2);
                                            margin-bottom: 0;
                                        "
                                    >
                                        Sudah termasuk PPN
                                        {{ storeTax.percentage }}%
                                    </p>
                                </div>

                                <div
                                    class="jp-order-summary-body"
                                    style="padding-top: 0"
                                >
                                    <div class="jp-summary-trust">
                                        <div class="jp-summary-trust-item">
                                            <i
                                                class="fa-solid fa-lock"
                                                aria-hidden="true"
                                            ></i>
                                            Pembayaran 100% aman &amp;
                                            terenkripsi
                                        </div>
                                        <div class="jp-summary-trust-item">
                                            <i
                                                class="fa-solid fa-shield-halved"
                                                aria-hidden="true"
                                            ></i>
                                            Garansi resmi distributor
                                        </div>
                                        <div class="jp-summary-trust-item">
                                            <i
                                                class="fa-solid fa-rotate"
                                                aria-hidden="true"
                                            ></i>
                                            Retur 3 hari jika produk cacat
                                        </div>
                                    </div>
                                </div>

                                <div class="jp-order-summary-footer">
                                    <template v-if="checkoutEnabled">
                                        <Link
                                            v-if="items.length > 0"
                                            href="/checkout"
                                            class="jp-btn jp-btn-accent jp-btn-block jp-btn-lg"
                                            aria-label="Lanjut ke checkout"
                                        >
                                            <i
                                                class="fa-solid fa-lock"
                                                aria-hidden="true"
                                            ></i>
                                            Lanjut ke Checkout
                                        </Link>
                                        <button
                                            v-else
                                            type="button"
                                            class="jp-btn jp-btn-accent jp-btn-block jp-btn-lg"
                                            disabled
                                            aria-label="Keranjang kosong"
                                            style="
                                                opacity: 0.45;
                                                cursor: not-allowed;
                                            "
                                        >
                                            <i
                                                class="fa-solid fa-lock"
                                                aria-hidden="true"
                                            ></i>
                                            Lanjut ke Checkout
                                        </button>
                                        <a
                                            v-if="items.length > 0"
                                            :href="whatsappUrl"
                                            class="jp-btn jp-btn-wa jp-btn-block jp-btn-lg"
                                            style="margin-top: var(--jp-space-3)"
                                            target="_blank"
                                            rel="noopener"
                                            aria-label="Order via WhatsApp"
                                        >
                                            <i
                                                class="fa-brands fa-whatsapp"
                                                aria-hidden="true"
                                            ></i>
                                            Order via WhatsApp
                                        </a>
                                        <button
                                            v-else
                                            type="button"
                                            class="jp-btn jp-btn-wa jp-btn-block jp-btn-lg"
                                            disabled
                                            aria-label="Keranjang kosong"
                                            style="
                                                opacity: 0.45;
                                                cursor: not-allowed;
                                                margin-top: var(--jp-space-3);
                                            "
                                        >
                                            <i
                                                class="fa-brands fa-whatsapp"
                                                aria-hidden="true"
                                            ></i>
                                            Order via WhatsApp
                                        </button>
                                    </template>
                                    <template v-else>
                                        <a
                                            v-if="items.length > 0"
                                            :href="whatsappUrl"
                                            class="jp-btn jp-btn-wa jp-btn-block jp-btn-lg"
                                            target="_blank"
                                            rel="noopener"
                                            aria-label="Order via WhatsApp"
                                        >
                                            <i
                                                class="fa-brands fa-whatsapp"
                                                aria-hidden="true"
                                            ></i>
                                            Order via WhatsApp
                                        </a>
                                        <button
                                            v-else
                                            type="button"
                                            class="jp-btn jp-btn-wa jp-btn-block jp-btn-lg"
                                            disabled
                                            aria-label="Keranjang kosong"
                                            style="
                                                opacity: 0.45;
                                                cursor: not-allowed;
                                            "
                                        >
                                            <i
                                                class="fa-brands fa-whatsapp"
                                                aria-hidden="true"
                                            ></i>
                                            Order via WhatsApp
                                        </button>
                                    </template>
                                    <div style="margin-top: var(--jp-space-4)">
                                        <p
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-400);
                                                text-align: center;
                                                margin-bottom: var(
                                                    --jp-space-2
                                                );
                                            "
                                        >
                                            Metode Pembayaran
                                        </p>
                                        <div
                                            class="jp-payment-badges"
                                            style="justify-content: center"
                                        >
                                            <span class="jp-payment-badge"
                                                >BCA</span
                                            >
                                            <span class="jp-payment-badge"
                                                >Mandiri</span
                                            >
                                            <span class="jp-payment-badge"
                                                >BNI</span
                                            >
                                            <span class="jp-payment-badge"
                                                >GoPay</span
                                            >
                                            <span class="jp-payment-badge"
                                                >OVO</span
                                            >
                                            <span class="jp-payment-badge"
                                                >DANA</span
                                            >
                                            <span class="jp-payment-badge"
                                                >COD</span
                                            >
                                            <span class="jp-payment-badge"
                                                >Cicilan 0%</span
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- PC Configurator CTA -->
                            <div
                                style="
                                    margin-top: var(--jp-space-5);
                                    padding: var(--jp-space-5);
                                    background: var(--jp-primary-subtle);
                                    border-radius: var(--jp-radius-xl);
                                    border: var(--jp-border-width) solid
                                        var(--jp-primary);
                                "
                            >
                                <p
                                    style="
                                        font-size: var(--jp-text-sm);
                                        font-weight: var(--jp-fw-semibold);
                                        color: var(--jp-primary);
                                        margin-bottom: var(--jp-space-3);
                                    "
                                >
                                    <i
                                        class="fa-solid fa-screwdriver-wrench"
                                        aria-hidden="true"
                                    ></i>
                                    Perlu komponen lain?
                                </p>
                                <p
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-600);
                                        margin-bottom: var(--jp-space-3);
                                    "
                                >
                                    Konsultasikan PC build-mu ke tim ahli kami.
                                    Gratis!
                                </p>
                                <Link
                                    href="/pc-builder"
                                    class="jp-btn jp-btn-primary jp-btn-sm jp-btn-block"
                                >
                                    <i
                                        class="fa-solid fa-screwdriver-wrench"
                                        aria-hidden="true"
                                    ></i>
                                    Cek PC Configurator
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Recommended Products -->
            <section
                v-if="recomProducts.length"
                class="jp-section-surface jp-section-sm"
                aria-labelledby="jpRecomTitle"
            >
                <div class="jp-container">
                    <div class="jp-section-header">
                        <div class="jp-section-header-left">
                            <div class="jp-section-label">Rekomendasi</div>
                            <h2 class="jp-section-title" id="jpRecomTitle">
                                Produk yang Mungkin
                                <span class="accent">Kamu Suka</span>
                            </h2>
                        </div>
                        <div class="jp-section-header-right">
                            <Link href="/shop" class="jp-see-all"
                                >Lihat Semua
                                <i class="fa-solid fa-arrow-right"></i
                            ></Link>
                        </div>
                    </div>
                    <div
                        class="jp-product-grid"
                        role="list"
                        aria-label="Rekomendasi produk"
                    >
                        <div
                            v-for="p in recomProducts"
                            :key="p.id"
                            class="jp-product-card-wrap"
                            role="listitem"
                        >
                            <article class="jp-product-card">
                                <div class="jp-product-card-img">
                                    <Link :href="`/product/${p.id}`">
                                        <img
                                            :src="p.image"
                                            :alt="p.name"
                                            loading="lazy"
                                            width="300"
                                            height="225"
                                            @error="
                                                (
                                                    $event.target as HTMLImageElement
                                                ).src = '/images/default.jpg'
                                            "
                                        />
                                    </Link>
                                    <div
                                        v-if="p.badge"
                                        class="jp-product-card-badges"
                                    >
                                        <span
                                            :class="[
                                                'jp-badge',
                                                badgeClass(p.badgeType),
                                            ]"
                                            >{{ p.badge }}</span
                                        >
                                    </div>
                                    <button
                                        class="jp-product-card-wishlist"
                                        :aria-label="
                                            isInWishlist(p.id)
                                                ? 'Hapus dari wishlist'
                                                : 'Tambah ke wishlist'
                                        "
                                        @click="
                                            toggleWishlist({
                                                id: p.id,
                                                name: p.name,
                                                price: p.price,
                                                image: p.image,
                                                brand: p.brand,
                                            })
                                        "
                                    >
                                        <i
                                            :class="
                                                isInWishlist(p.id)
                                                    ? 'fa-solid fa-heart'
                                                    : 'fa-regular fa-heart'
                                            "
                                        ></i>
                                    </button>
                                </div>
                                <div class="jp-product-card-body">
                                    <span class="jp-product-card-brand">{{
                                        p.brand
                                    }}</span>
                                    <h3 class="jp-product-card-name">
                                        <Link :href="`/product/${p.id}`">{{
                                            p.name
                                        }}</Link>
                                    </h3>
                                    <div class="jp-product-card-specs">
                                        <span
                                            v-for="s in p.specs"
                                            :key="s"
                                            class="jp-spec-chip"
                                            >{{ s }}</span
                                        >
                                    </div>
                                    <div class="jp-product-card-price">
                                        <div
                                            :class="[
                                                'jp-price',
                                                {
                                                    'jp-price-sale':
                                                        p.originalPrice,
                                                },
                                            ]"
                                        >
                                            {{ fmt(p.price) }}
                                        </div>
                                        <div
                                            v-if="p.originalPrice"
                                            class="jp-price-original"
                                        >
                                            {{ fmt(p.originalPrice) }}
                                        </div>
                                        <div class="jp-rating mt-2">
                                            <div
                                                class="jp-rating-stars"
                                                aria-hidden="true"
                                            >
                                                <i
                                                    v-for="n in stars(p.rating)
                                                        .full"
                                                    :key="`f${n}`"
                                                    class="fa-solid fa-star"
                                                ></i>
                                                <i
                                                    v-if="stars(p.rating).half"
                                                    class="fa-solid fa-star-half-stroke"
                                                ></i>
                                                <i
                                                    v-for="n in stars(p.rating)
                                                        .empty"
                                                    :key="`e${n}`"
                                                    class="fa-regular fa-star"
                                                ></i>
                                            </div>
                                            <span class="jp-rating-count"
                                                >({{ p.reviews }})</span
                                            >
                                        </div>
                                    </div>
                                </div>
                                <div class="jp-product-card-footer">
                                    <button
                                        class="jp-btn-cart"
                                        :disabled="!p.inStock"
                                        :title="!p.inStock ? 'Stok habis' : ''"
                                        @click="
                                            addItem({
                                                id: p.id,
                                                name: p.name,
                                                price: p.price,
                                                image: p.image,
                                                brand: p.brand,
                                            })
                                        "
                                    >
                                        <i class="fa-solid fa-bag-shopping"></i>
                                        {{ p.inStock ? 'Beli' : 'Stok Habis' }}
                                    </button>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <VoucherModal
            :show="showVoucherModal"
            :subtotal="totalPrice"
            :cart-items="cartItemsPayload"
            product-only
            @close="showVoucherModal = false"
        />
    </LandingLayout>
</template>

<style scoped>
/* ── Voucher trigger (ringkasan pesanan) ──────────────── */
.jp-voucher-trigger {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    margin: 12px 0;
    padding: 12px;
    border: 1.5px dashed var(--jp-primary, #2563eb);
    border-radius: 10px;
    background: var(--jp-primary-subtle, rgba(37, 99, 235, 0.05));
    cursor: pointer;
    text-align: left;
    transition:
        background 0.15s,
        border-color 0.15s,
        box-shadow 0.15s;
}

.jp-voucher-trigger:hover {
    background: rgba(37, 99, 235, 0.1);
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.15);
}

.jp-voucher-trigger:focus-visible {
    outline: 2px solid var(--jp-primary, #2563eb);
    outline-offset: 2px;
}

.jp-voucher-trigger.applied {
    border-style: solid;
    border-color: #86efac;
    background: #f0fdf4;
}

.jp-voucher-trigger.applied:hover {
    background: #dcfce7;
    box-shadow: 0 2px 8px rgba(22, 163, 74, 0.15);
}

.jp-voucher-trigger-icon {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: var(--jp-primary, #2563eb);
    color: #fff;
    font-size: 14px;
}

.jp-voucher-trigger.applied .jp-voucher-trigger-icon {
    background: #16a34a;
}

.jp-voucher-trigger-text {
    flex: 1;
    min-width: 0;
}

.jp-voucher-trigger-title {
    display: block;
    font-size: 13px;
    font-weight: 700;
    color: var(--jp-primary, #2563eb);
    line-height: 1.3;
}

.jp-voucher-trigger.applied .jp-voucher-trigger-title {
    color: #15803d;
    font-family: monospace;
    letter-spacing: 0.5px;
}

.jp-voucher-trigger-sub {
    display: block;
    font-size: 11px;
    color: var(--jp-gray-500, #6b7280);
    line-height: 1.4;
    margin-top: 1px;
}

.jp-voucher-trigger-chevron {
    flex-shrink: 0;
    font-size: 11px;
    color: var(--jp-primary, #2563eb);
}

.jp-voucher-trigger-remove {
    display: grid;
    place-items: center;
    flex-shrink: 0;
    width: 24px;
    height: 24px;
    border-radius: 6px;
    color: var(--jp-gray-400, #9ca3af);
    font-size: 13px;
}

.jp-voucher-trigger-remove:hover {
    background: #fee2e2;
    color: #dc2626;
}

/* ── Variant dropdown trigger ─────────────────────────── */
.jp-variant-dropdown {
    position: relative;
    display: inline-block;
    margin-top: 6px;
}

.jp-variant-trigger {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border: 1.5px solid var(--jp-border-color, #e5e7eb);
    border-radius: 8px;
    background: #fff;
    font-size: 12px;
    font-weight: 500;
    color: var(--jp-gray-700, #374151);
    cursor: pointer;
    transition:
        border-color 0.15s,
        box-shadow 0.15s,
        background 0.15s;
    white-space: nowrap;
    max-width: 220px;
    line-height: 1.4;
}

.jp-variant-trigger:hover {
    border-color: var(--jp-primary, #2563eb);
    background: var(--jp-primary-subtle, rgba(37, 99, 235, 0.04));
}

.jp-variant-trigger.open {
    border-color: var(--jp-primary, #2563eb);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.jp-variant-trigger-icon {
    font-size: 10px;
    color: var(--jp-primary, #2563eb);
    flex-shrink: 0;
}

.jp-variant-trigger-label {
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.jp-variant-trigger-chevron {
    font-size: 9px;
    color: var(--jp-gray-400, #9ca3af);
    flex-shrink: 0;
    transition: transform 0.2s;
}

.jp-variant-trigger.open .jp-variant-trigger-chevron {
    transform: rotate(180deg);
}

/* ── Dropdown menu panel (teleport ke body) ───────────── */
.jp-variant-menu-teleport {
    max-width: 300px;
    background: #fff;
    border: 1.5px solid var(--jp-border-color, #e5e7eb);
    border-radius: 10px;
    box-shadow:
        0 8px 28px rgba(0, 0, 0, 0.12),
        0 2px 8px rgba(0, 0, 0, 0.06);
    padding: 4px;
    overflow: hidden;
}

/* ── Option item ──────────────────────────────────────── */
.jp-variant-option {
    display: flex;
    align-items: center;
    gap: 8px;
    width: 100%;
    padding: 8px 10px;
    border: none;
    border-radius: 7px;
    background: transparent;
    font-size: 12.5px;
    font-weight: 500;
    color: var(--jp-gray-700, #374151);
    cursor: pointer;
    transition:
        background 0.12s,
        color 0.12s;
    text-align: left;
}

.jp-variant-option:hover:not(:disabled) {
    background: var(--jp-gray-50, #f9fafb);
    color: var(--jp-gray-900, #111827);
}

.jp-variant-option--active {
    background: var(--jp-primary-subtle, rgba(37, 99, 235, 0.08)) !important;
    color: var(--jp-primary, #2563eb) !important;
    font-weight: 600;
}

.jp-variant-option--disabled {
    opacity: 0.45;
    cursor: not-allowed;
}

.jp-variant-option-check {
    font-size: 10px;
    color: var(--jp-primary, #2563eb);
    visibility: hidden;
    flex-shrink: 0;
    width: 10px;
}

.jp-variant-option--active .jp-variant-option-check {
    visibility: visible;
}

.jp-variant-option-text {
    flex: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* ── Stock badges inside options ──────────────────────── */
.jp-variant-option-badge {
    font-size: 10px;
    font-weight: 600;
    padding: 2px 6px;
    border-radius: 999px;
    flex-shrink: 0;
    line-height: 1.4;
}

.jp-variant-option-badge--sold {
    background: #fee2e2;
    color: #dc2626;
}

.jp-variant-option-badge--low {
    background: #fef3c7;
    color: #d97706;
}

/* ── Single SKU — tampil tapi tidak interaktif ────────── */
.jp-variant-trigger--single {
    cursor: default;
    opacity: 0.75;
}

.jp-variant-trigger--single:hover {
    border-color: var(--jp-border-color, #e5e7eb);
    background: #fff;
    box-shadow: none;
}

.jp-variant-trigger--single .jp-variant-trigger-chevron {
    display: none;
}
</style>
