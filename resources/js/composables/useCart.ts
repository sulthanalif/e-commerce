import { ref, computed } from 'vue'

export interface CartItem {
    id: string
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

export function useCart() {
    const totalItems = computed(() =>
        items.value.reduce((sum, item) => sum + item.qty, 0)
    )

    const totalPrice = computed(() =>
        items.value.reduce((sum, item) => sum + item.price * item.qty, 0)
    )

    const addItem = (item: Omit<CartItem, 'qty'>) => {
        const existing = items.value.find((i) => i.id === item.id)
        if (existing) {
            existing.qty = Math.min(existing.qty + 1, 99)
        } else {
            items.value.push({ ...item, qty: 1 })
        }
        save()
    }

    const removeItem = (id: string) => {
        items.value = items.value.filter((i) => i.id !== id)
        save()
    }

    const updateQty = (id: string, qty: number) => {
        const item = items.value.find((i) => i.id === id)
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

    return { items, totalItems, totalPrice, addItem, removeItem, updateQty, clearCart, syncFromStorage }
}