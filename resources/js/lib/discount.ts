// Harus sama dengan DiscountItem::discountedPrice() di backend, supaya pratinjau di admin = harga di toko.
export const ROUND_TO = 1000;

export const discountedPrice = (
    type: string,
    value: number,
    price: number,
): number => {
    const raw =
        type === 'percentage' ? price * (1 - value / 100) : price - value;
    return Math.min(price, Math.max(0, Math.ceil(raw / ROUND_TO) * ROUND_TO));
};

/** Label kartu produk: nama event kalau ada, selain itu persen potongan dari harga asli vs harga akhir. */
export const discountBadge = (
    original: number | null | undefined,
    price: number,
    eventLabel?: string | null,
): string | null => {
    if (!original || price >= original) return null;
    if (eventLabel) return eventLabel;
    return `-${Math.max(1, Math.round((1 - price / original) * 100))}%`;
};
