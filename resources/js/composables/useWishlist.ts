import { computed, ref } from 'vue';

export interface WishlistItem {
    id: string;
    name: string;
    price: number;
    image: string;
    brand: string;
}

const WISHLIST_KEY = 'jp_wishlist';

const items = ref<WishlistItem[]>(
    JSON.parse(localStorage.getItem(WISHLIST_KEY) || '[]'),
);

const save = () => {
    localStorage.setItem(WISHLIST_KEY, JSON.stringify(items.value));
    window.dispatchEvent(new Event('jp-wishlist-updated'));
};

export function useWishlist() {
    const totalItems = computed(() => items.value.length);

    const isInWishlist = (id: string) => items.value.some((i) => i.id === id);

    const toggleItem = (item: WishlistItem) => {
        const idx = items.value.findIndex((i) => i.id === item.id);
        if (idx >= 0) {
            items.value.splice(idx, 1);
        } else {
            items.value.push(item);
        }
        save();
    };

    const removeItem = (id: string) => {
        items.value = items.value.filter((i) => i.id !== id);
        save();
    };

    const syncFromStorage = () => {
        items.value = JSON.parse(localStorage.getItem(WISHLIST_KEY) || '[]');
    };

    return {
        items,
        totalItems,
        isInWishlist,
        toggleItem,
        removeItem,
        syncFromStorage,
    };
}
