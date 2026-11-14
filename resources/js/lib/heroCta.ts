// Data tombol banner hero, dipakai Home.vue dan form Header admin supaya
// keduanya menurunkan tombol dari data slide dengan cara yang sama.

export type HeroCtaPos = { x: number; y: number };
export type HeroCtaKey = 'button' | 'button2';
export type HeroCtaItem = {
    key: HeroCtaKey;
    label: string;
    text: string;
    href: string;
    icon: string;
    variant: 'accent' | 'wa' | 'outline';
    pos: HeroCtaPos | null;
};

type Btn = { text?: string; link?: string; icon?: string; is_wa?: boolean | string; pos?: { x: unknown; y: unknown } | null } | null | undefined;

// FormData mengirim angka sebagai string, jadi posisi tersimpan bisa "12.5".
const toPos = (p: NonNullable<Btn>['pos']): HeroCtaPos | null => {
    if (!p) return null;
    const x = Number(p.x);
    const y = Number(p.y);
    return Number.isFinite(x) && Number.isFinite(y) ? { x, y } : null;
};

const isTrue = (v: unknown) => v === true || v === 1 || v === '1' || v === 'true';

export function heroCtaItems(slide: { button?: Btn; button2?: Btn }): HeroCtaItem[] {
    const items: HeroCtaItem[] = [];
    const b1 = slide.button;
    if (b1?.text) {
        const icon = b1.icon || 'fa-solid fa-bag-shopping';
        items.push({
            key: 'button',
            label: 'Tombol utama',
            text: b1.text,
            href: b1.link || '/shop',
            icon,
            variant: icon.includes('whatsapp') ? 'wa' : 'accent',
            pos: toPos(b1.pos),
        });
    }
    const b2 = slide.button2;
    if (b2?.text) {
        items.push({
            key: 'button2',
            label: 'Tombol kedua',
            text: b2.text,
            href: b2.link || '/shop',
            icon: b2.icon || '',
            variant: isTrue(b2.is_wa) ? 'wa' : 'outline',
            pos: toPos(b2.pos),
        });
    }
    return items;
}

export type PlacedHeroCta = HeroCtaItem & { pos: HeroCtaPos };
export const isPlaced = (c: HeroCtaItem): c is PlacedHeroCta => c.pos !== null;
