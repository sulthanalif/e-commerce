import { type AnalyticsItem, trackEcommerce } from '@/lib/analytics';
import { computed, ref } from 'vue';

export interface CartItem {
    id: string; // product id (ULID) — kunci utama keranjang
    sku_id?: string; // ProductSku id (ULID) — dipakai saat checkout
    name: string;
    price: number;
    image: string;
    brand: string;
    qty: number;
}

export interface SkuAttribute {
    name: string;
    value: string;
}
export interface ProductSkuData {
    id: string;
    sku_code: string;
    price: number;
    original_price: number | null;
    stock: number;
    attributes: SkuAttribute[];
    discount_label?: string | null;
    image?: string | null;
}

const CART_KEY = 'jp_cart';
const SKU_DATA_KEY = 'jp_product_skus';

const items = ref<CartItem[]>(
    JSON.parse(localStorage.getItem(CART_KEY) || '[]'),
);
const productSkus = ref<Record<string, ProductSkuData[]>>(
    JSON.parse(localStorage.getItem(SKU_DATA_KEY) || '{}'),
);

// addItem dipanggil sekali per unit; satu aksi pembeli digabung jadi satu event.
let addedItems = new Map<string, AnalyticsItem>();
const queueAddToCart = (item: Omit<CartItem, 'qty'>) => {
    if (!addedItems.size) {
        queueMicrotask(() => {
            const items = [...addedItems.values()];
            addedItems = new Map();
            trackEcommerce('add_to_cart', { value: itemsValue(items), items });
        });
    }
    const key = `${item.id}:${item.sku_id ?? ''}`;
    const existing = addedItems.get(key);
    if (existing) existing.quantity!++;
    else addedItems.set(key, toAnalyticsItem({ ...item, qty: 1 }));
};

export const toAnalyticsItem = (item: CartItem): AnalyticsItem => ({
    item_id: item.id,
    item_name: item.name,
    item_brand: item.brand,
    item_variant: item.sku_id,
    price: item.price,
    quantity: item.qty,
});
const itemsValue = (items: AnalyticsItem[]) =>
    items.reduce((sum, i) => sum + (i.price ?? 0) * (i.quantity ?? 1), 0);

const save = () => {
    localStorage.setItem(CART_KEY, JSON.stringify(items.value));
    window.dispatchEvent(new Event('jp-cart-updated'));
};

const saveSkuData = () => {
    localStorage.setItem(SKU_DATA_KEY, JSON.stringify(productSkus.value));
};

export function useCart() {
    const totalItems = computed(() =>
        items.value.reduce((sum, item) => sum + item.qty, 0),
    );

    const totalPrice = computed(() =>
        items.value.reduce((sum, item) => sum + item.price * item.qty, 0),
    );

    const trackCartAdd = (productId: string) => {
        if (!productId) return;
        try {
            if (typeof navigator !== 'undefined' && navigator.sendBeacon) {
                const blob = new Blob(
                    [JSON.stringify({ product_id: productId, event_type: 'cart_add' })],
                    { type: 'application/json' },
                );
                navigator.sendBeacon('/analytics/track-product-event', blob);
            } else if (typeof fetch !== 'undefined') {
                fetch('/analytics/track-product-event', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ product_id: productId, event_type: 'cart_add' }),
                }).catch(() => {});
            }
        } catch (_) {
            // Abaikan kesalahan agar alur keranjang belanja tidak terganggu
        }
    };

    const addItem = (item: Omit<CartItem, 'qty'>) => {
        const existing = items.value.find(
            (i) => i.id === item.id && i.sku_id === item.sku_id,
        );
        if (existing) {
            existing.qty = Math.min(existing.qty + 1, 99);
        } else {
            items.value.push({ ...item, qty: 1 });
        }
        save();
        trackCartAdd(item.id);
        queueAddToCart(item);
    };

    const removeItem = (id: string, skuId?: string) => {
        items.value = skuId
            ? items.value.filter((i) => !(i.id === id && i.sku_id === skuId))
            : items.value.filter((i) => i.id !== id);
        save();
    };

    const updateQty = (id: string, qty: number, skuId?: string) => {
        const item = skuId
            ? items.value.find((i) => i.id === id && i.sku_id === skuId)
            : items.value.find((i) => i.id === id);
        if (item) {
            item.qty = Math.max(1, Math.min(qty, 99));
            save();
        }
    };

    // Ganti varian item di cart — merge qty jika sku target sudah ada
    const changeVariant = (
        productId: string,
        oldSkuId: string,
        newSkuId: string,
        newPrice: number,
        newImage?: string | null,
    ) => {
        const current = items.value.find(
            (i) => i.id === productId && i.sku_id === oldSkuId,
        );
        if (!current) return;
        const target = items.value.find(
            (i) => i.id === productId && i.sku_id === newSkuId,
        );
        if (target) {
            target.qty = Math.min(target.qty + current.qty, 99);
            if (newImage) target.image = newImage;
            items.value = items.value.filter(
                (i) => !(i.id === productId && i.sku_id === oldSkuId),
            );
        } else {
            current.sku_id = newSkuId;
            current.price = newPrice;
            if (newImage) current.image = newImage;
        }
        save();
    };

    const clearCart = () => {
        items.value = [];
        save();
    };

    const syncFromStorage = () => {
        items.value = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
    };

    // Simpan data SKU produk untuk ditampilkan di halaman cart
    const saveProductSkus = (productId: string, skus: ProductSkuData[]) => {
        productSkus.value[productId] = skus;
        saveSkuData();
    };

    const getProductSkus = (productId: string): ProductSkuData[] =>
        productSkus.value[productId] ?? [];

    const updateSkuId = (productId: string, skuId: string) => {
        const item = items.value.find((i) => i.id === productId);
        if (item) {
            item.sku_id = skuId;
            save();
        }
    };

    // Update harga item di cart berdasarkan data SKU terbaru dari server
    const refreshSkuPrices = (freshSkus: Record<string, { price: number }>) => {
        let changed = false;
        for (const item of items.value) {
            if (item.sku_id && freshSkus[item.sku_id] !== undefined) {
                const newPrice = freshSkus[item.sku_id].price;
                if (item.price !== newPrice) {
                    item.price = newPrice;
                    changed = true;
                }
            }
        }
        if (changed) save();
    };

    return {
        items,
        totalItems,
        totalPrice,
        addItem,
        removeItem,
        updateQty,
        clearCart,
        syncFromStorage,
        changeVariant,
        saveProductSkus,
        getProductSkus,
        updateSkuId,
        refreshSkuPrices,
    };
}
