import { ref, computed } from 'vue'

export interface CartItem {
    id: string | number  // product id — kunci utama keranjang
    sku_id?: number      // ProductSku id — dipakai saat checkout
    name: string
    price: number
    image: string
    brand: string
    qty: number
}

const CART_KEY = 'jp_cart'

const items = ref<CartItem[]>(JSON.parse(localStorage.getItem(CART_KEY) || '[]'))

const save = () => {
    localStorage.setItem(CART_KEY, JSON.stringify(items.value))
    window.dispatchEvent(new Event('jp-cart-updated'))
}

const keyOf = (id: string | number) => String(id)

export function useCart() {
    const totalItems = computed(() =>
        items.value.reduce((sum, item) => sum + item.qty, 0)
    )

    const totalPrice = computed(() =>
        items.value.reduce((sum, item) => sum + item.price * item.qty, 0)
    )

    const addItem = (item: Omit<CartItem, 'qty'>) => {
        const existing = items.value.find((i) => keyOf(i.id) === keyOf(item.id))
        if (existing) {
            existing.qty = Math.min(existing.qty + 1, 99)
            if (item.sku_id && !existing.sku_id) existing.sku_id = item.sku_id
        } else {
            items.value.push({ ...item, qty: 1 })
        }
        save()
    }

    const removeItem = (id: string | number) => {
        items.value = items.value.filter((i) => keyOf(i.id) !== keyOf(id))
        save()
    }

    const updateQty = (id: string | number, qty: number) => {
        const item = items.value.find((i) => keyOf(i.id) === keyOf(id))
        if (item) {
            item.qty = Math.max(1, Math.min(qty, 99))
            save()
        }
    }

    const clearCart = () => {
        items.value = []
        save()
    }

    const syncFromStorage = () => {
        items.value = JSON.parse(localStorage.getItem(CART_KEY) || '[]')
    }

    const updateSkuId = (productId: string | number, skuId: number) => {
        const item = items.value.find(i => keyOf(i.id) === keyOf(productId))
        if (item) {
            item.sku_id = skuId
            save()
        }
    }

    return { items, totalItems, totalPrice, addItem, removeItem, updateQty, clearCart, syncFromStorage, updateSkuId }
}
