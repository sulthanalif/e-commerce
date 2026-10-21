import axios from 'axios';
import { computed, ref } from 'vue';

interface AvailableVoucher {
    code: string;
    type: string;
    discount_type: string;
    discount_value: number;
    max_discount: number | null;
    min_order: number | null;
}

export interface AppliedVoucher {
    code: string;
    name: string;
    type: string; // 'product_discount' | 'shipping_discount'
    discount: number;
    eligible_product_ids: string[];
    product_discounts: Record<string, number>; // product_id (string) => discount amount
}

export interface CartItem {
    product_id: string;
    price: number;
    qty: number;
}

interface VoucherSlots {
    product: AppliedVoucher | null;
    shipping: AppliedVoucher | null;
}

const VOUCHER_KEY = 'jp_vouchers';

const emptySlots = (): VoucherSlots => ({ product: null, shipping: null });

const parseStored = (): VoucherSlots => {
    try {
        const raw = localStorage.getItem(VOUCHER_KEY);
        if (!raw) return emptySlots();
        const parsed = JSON.parse(raw);
        if (!parsed) return emptySlots();
        // backward compat: old format stored a single AppliedVoucher object with 'code' at root
        if ('code' in parsed) {
            const v: AppliedVoucher = {
                eligible_product_ids: [],
                product_discounts: {},
                ...parsed,
            };
            return parsed.type === 'shipping_discount'
                ? { product: null, shipping: v }
                : { product: v, shipping: null };
        }
        const normalise = (v: any): AppliedVoucher | null => {
            if (!v) return null;
            return { eligible_product_ids: [], product_discounts: {}, ...v };
        };
        return {
            product: normalise(parsed.product),
            shipping: normalise(parsed.shipping),
        };
    } catch {
        return emptySlots();
    }
};

// Module-level singleton — shared reactive state across all composable instances
const vouchers = ref<VoucherSlots>(parseStored());
const voucherLoading = ref(false);
const voucherMsg = ref<{ type: 'success' | 'error'; text: string } | null>(
    null,
);

const persist = (v: VoucherSlots) => {
    localStorage.setItem(VOUCHER_KEY, JSON.stringify(v));
};

export function useVoucher() {
    const productVoucher = computed(() => vouchers.value.product);
    const shippingVoucher = computed(() => vouchers.value.shipping);
    const productDiscount = computed(
        () => vouchers.value.product?.discount ?? 0,
    );
    const shippingDiscount = computed(
        () => vouchers.value.shipping?.discount ?? 0,
    );
    const isFreeShipping = computed(() => !!vouchers.value.shipping);

    // `discount` = product discount only; shipping effect is via isFreeShipping + shippingCost=0
    const discount = productDiscount;

    const applyVoucher = async (
        code: string,
        subtotal: number,
        cartItems: CartItem[] = [],
        shippingCost?: number,
    ) => {
        const trimmed = code.trim().toUpperCase();
        if (!trimmed) {
            voucherMsg.value = {
                type: 'error',
                text: 'Masukkan kode voucher.',
            };
            return;
        }
        voucherLoading.value = true;
        voucherMsg.value = null;
        try {
            const res = await axios.post(route('checkout.voucher'), {
                code: trimmed,
                subtotal,
                shipping_cost: shippingCost,
                cart_items: cartItems.map((item) => ({
                    ...item,
                    product_id: String(item.product_id),
                })),
            });
            const v: AppliedVoucher = {
                eligible_product_ids: [],
                product_discounts: {},
                ...res.data.voucher,
            };
            if (v.type === 'shipping_discount') {
                vouchers.value = { ...vouchers.value, shipping: v };
            } else {
                vouchers.value = { ...vouchers.value, product: v };
            }
            persist(vouchers.value);
            voucherMsg.value = { type: 'success', text: res.data.message };
        } catch (err: any) {
            voucherMsg.value = {
                type: 'error',
                text: err?.response?.data?.message ?? 'Kode tidak valid.',
            };
        } finally {
            voucherLoading.value = false;
        }
    };

    const removeProductVoucher = () => {
        vouchers.value = { ...vouchers.value, product: null };
        persist(vouchers.value);
        voucherMsg.value = null;
    };

    const removeShippingVoucher = () => {
        vouchers.value = { ...vouchers.value, shipping: null };
        persist(vouchers.value);
        voucherMsg.value = null;
    };

    const removeVoucher = () => {
        vouchers.value = emptySlots();
        persist(vouchers.value);
        voucherMsg.value = null;
    };

    // Hitung estimasi nilai diskon voucher berdasarkan subtotal & shipping cost
    const estimateValue = (
        v: AvailableVoucher,
        subtotal: number,
        shippingCost = 25000,
    ): number => {
        if (v.min_order && subtotal < v.min_order) return -1;
        if (v.type === 'shipping_discount') {
            if (v.discount_type === 'fixed' && v.discount_value === 0)
                return shippingCost;
            if (v.discount_type === 'percentage') {
                const raw = shippingCost * (v.discount_value / 100);
                return v.max_discount ? Math.min(raw, v.max_discount) : raw;
            }
            return Math.min(v.discount_value, shippingCost);
        }
        if (v.discount_type === 'percentage') {
            const raw = subtotal * (v.discount_value / 100);
            return v.max_discount ? Math.min(raw, v.max_discount) : raw;
        }
        return v.discount_value;
    };

    // Terapkan voucher terbaik secara otomatis (silent — tanpa pesan ke user)
    const autoApplyBest = async (
        subtotal: number,
        cartItems: CartItem[],
        shippingCost?: number,
    ) => {
        const needProduct = !vouchers.value.product;
        // Skip shipping slot jika cost tidak diketahui atau sudah 0 (tidak ada yang bisa dihemat)
        const needShipping =
            !vouchers.value.shipping &&
            typeof shippingCost === 'number' &&
            shippingCost > 0;
        if (!needProduct && !needShipping) return;

        try {
            const res = await axios.get(route('checkout.vouchers'));
            const list: AvailableVoucher[] = res.data;

            const silentApply = async (v: AvailableVoucher) => {
                const r = await axios.post(route('checkout.voucher'), {
                    code: v.code,
                    subtotal,
                    shipping_cost:
                        v.type === 'shipping_discount'
                            ? shippingCost
                            : undefined,
                    cart_items: cartItems.map((i) => ({
                        ...i,
                        product_id: String(i.product_id),
                    })),
                });
                const applied: AppliedVoucher = {
                    eligible_product_ids: [],
                    product_discounts: {},
                    ...r.data.voucher,
                };
                if (applied.type === 'shipping_discount') {
                    vouchers.value = { ...vouchers.value, shipping: applied };
                } else {
                    vouchers.value = { ...vouchers.value, product: applied };
                }
                persist(vouchers.value);
            };

            // Estimasi di sini tidak tahu syarat produk/kategori voucher, jadi kandidat teratas bisa
            // ditolak server (422). Coba berurutan dari estimasi tertinggi sampai ada yang diterima.
            const applyFirstAccepted = async (candidates: AvailableVoucher[]) => {
                for (const v of candidates) {
                    try {
                        await silentApply(v);
                        return;
                    } catch {
                        /* ditolak server: coba kandidat berikutnya */
                    }
                }
            };

            if (needProduct) {
                await applyFirstAccepted(
                    list
                        .filter(
                            (v) =>
                                v.type === 'product_discount' &&
                                estimateValue(v, subtotal) > 0,
                        )
                        .sort(
                            (a, b) =>
                                estimateValue(b, subtotal) -
                                estimateValue(a, subtotal),
                        ),
                );
            }

            if (needShipping) {
                await applyFirstAccepted(
                    list
                        .filter(
                            (v) =>
                                v.type === 'shipping_discount' &&
                                estimateValue(v, subtotal, shippingCost) > 0,
                        )
                        .sort(
                            (a, b) =>
                                estimateValue(b, subtotal, shippingCost) -
                                estimateValue(a, subtotal, shippingCost),
                        ),
                );
            }
        } catch {
            // silently fail — guest / network error
        }
    };

    return {
        // primary API
        productVoucher,
        shippingVoucher,
        productDiscount,
        shippingDiscount,
        isFreeShipping,
        discount,
        voucherLoading,
        voucherMsg,
        applyVoucher,
        removeProductVoucher,
        removeShippingVoucher,
        removeVoucher,
        estimateValue,
        autoApplyBest,
    };
}
