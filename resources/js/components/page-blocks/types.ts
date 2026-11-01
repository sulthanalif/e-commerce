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
