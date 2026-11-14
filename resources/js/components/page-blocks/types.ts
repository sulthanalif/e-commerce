export type BlockType =
    | 'hero'
    | 'text'
    | 'image'
    | 'button'
    | 'spacer'
    | 'html'
    | 'columns';

export interface PageBlock {
    id: string;
    type: BlockType;
    props: Record<string, any>;
    style: { bg?: string; py?: string; hide?: string; container?: boolean };
    columns?: { span: number; blocks: PageBlock[] }[];
    /** Hanya ada saat dirender: diisi server dari props blok `products`. */
    products?: ProductCard[];
}

export interface CustomPage {
    id?: string;
    title: string;
    slug: string;
    type: 'page' | 'redirect';
    redirect_to: string | null;
    redirect_code: number;
    blocks: PageBlock[] | null;
    meta_title: string | null;
    meta_description: string | null;
    layout: 'landing' | 'blank';
    status: 'draft' | 'published';
}

/** Kartu dari ProductCardService::card() / skuCard(). */
export interface ProductCard {
    id: string;
    sku_id: string | null;
    name: string;
    brand: string;
    image: string;
    min_price: number;
    best_original_price: number | null;
    discounted_price: number | null;
    discount_label: string | null;
    /** Ada kalau kartu ini satu varian yang dipilih admin, bukan produk utuh. */
    variant_sku_id?: string;
    variant?: string;
    skus: {
        id: string;
        sku_code: string;
        price: number;
        original_price: number | null;
        stock: number;
        discount_label: string | null;
        image: string | null;
        attributes: { name: string; value: string }[];
    }[];
}
