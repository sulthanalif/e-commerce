import { ref, computed } from 'vue'
import axios from 'axios'

export interface AppliedVoucher {
    code: string
    name: string
    type: string       // 'product_discount' | 'shipping_discount'
    discount: number
    eligible_product_ids: number[]
    product_discounts: Record<string, number>   // product_id (string) => discount amount
}

export interface CartItem {
    product_id: string
    price: number
    qty: number
}

interface VoucherSlots {
    product: AppliedVoucher | null
    shipping: AppliedVoucher | null
}

const VOUCHER_KEY = 'jp_vouchers'

const emptySlots = (): VoucherSlots => ({ product: null, shipping: null })

const parseStored = (): VoucherSlots => {
    try {
        const raw = localStorage.getItem(VOUCHER_KEY)
        if (!raw) return emptySlots()
        const parsed = JSON.parse(raw)
        if (!parsed) return emptySlots()
        // backward compat: old format stored a single AppliedVoucher object with 'code' at root
        if ('code' in parsed) {
            const v: AppliedVoucher = { eligible_product_ids: [], product_discounts: {}, ...parsed }
            return parsed.type === 'shipping_discount'
                ? { product: null, shipping: v }
                : { product: v, shipping: null }
        }
        const normalise = (v: any): AppliedVoucher | null => {
            if (!v) return null
            return { eligible_product_ids: [], product_discounts: {}, ...v }
        }
        return { product: normalise(parsed.product), shipping: normalise(parsed.shipping) }
    } catch {
        return emptySlots()
    }
}

// Module-level singleton — shared reactive state across all composable instances
const vouchers = ref<VoucherSlots>(parseStored())
const voucherLoading = ref(false)
const voucherMsg = ref<{ type: 'success' | 'error'; text: string } | null>(null)

const persist = (v: VoucherSlots) => {
    localStorage.setItem(VOUCHER_KEY, JSON.stringify(v))
}

export function useVoucher() {
    const productVoucher  = computed(() => vouchers.value.product)
    const shippingVoucher = computed(() => vouchers.value.shipping)
    const productDiscount = computed(() => vouchers.value.product?.discount ?? 0)
    const isFreeShipping  = computed(() => !!vouchers.value.shipping)

    // `discount` = product discount only; shipping effect is via isFreeShipping + shippingCost=0
    const discount = productDiscount

    const applyVoucher = async (code: string, subtotal: number, cartItems: CartItem[] = []) => {
        const trimmed = code.trim().toUpperCase()
        if (!trimmed) {
            voucherMsg.value = { type: 'error', text: 'Masukkan kode voucher.' }
            return
        }
        voucherLoading.value = true
        voucherMsg.value = null
        try {
            const res = await axios.post(route('checkout.voucher'), {
                code: trimmed,
                subtotal,
                cart_items: cartItems.map(item => ({
                    ...item,
                    product_id: String(item.product_id)
                })),
            })
            const v: AppliedVoucher = {
                eligible_product_ids: [],
                product_discounts: {},
                ...res.data.voucher,
            }
            if (v.type === 'shipping_discount') {
                vouchers.value = { ...vouchers.value, shipping: v }
            } else {
                vouchers.value = { ...vouchers.value, product: v }
            }
            persist(vouchers.value)
            voucherMsg.value = { type: 'success', text: res.data.message }
        } catch (err: any) {
            voucherMsg.value = { type: 'error', text: err?.response?.data?.message ?? 'Kode tidak valid.' }
        } finally {
            voucherLoading.value = false
        }
    }

    const removeProductVoucher = () => {
        vouchers.value = { ...vouchers.value, product: null }
        persist(vouchers.value)
        voucherMsg.value = null
    }

    const removeShippingVoucher = () => {
        vouchers.value = { ...vouchers.value, shipping: null }
        persist(vouchers.value)
        voucherMsg.value = null
    }

    const removeVoucher = () => {
        vouchers.value = emptySlots()
        persist(vouchers.value)
        voucherMsg.value = null
    }

    return {
        // primary API
        productVoucher,
        shippingVoucher,
        productDiscount,
        isFreeShipping,
        discount,
        voucherLoading,
        voucherMsg,
        applyVoucher,
        removeProductVoucher,
        removeShippingVoucher,
        removeVoucher,
    }
}
