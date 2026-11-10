import '../../css/nav-styles.css';

/** Gaya menu aktif dan menu highlight di navbar toko. Dipakai LandingLayout dan preview di admin. */

export type NavStyleVariant = 'a' | 'b' | 'c' | 'd';

export type NavStyle = {
    variant: NavStyleVariant;
    active_color: string;
    highlight_color: string;
};

export const NAV_STYLE_DEFAULT: NavStyle = {
    variant: 'c',
    active_color: '#1E3A8A',
    highlight_color: '#F97316',
};

export const NAV_STYLE_VARIANTS: { value: NavStyleVariant; title: string; desc: string }[] = [
    { value: 'a', title: 'A. Garis bawah', desc: 'Aktif dan highlight sama-sama bergaris bawah' },
    { value: 'b', title: 'B. Kotak lembut', desc: 'Keduanya kotak berlatar warna muda' },
    { value: 'c', title: 'C. Bingkai', desc: 'Aktif bergaris bawah, highlight berbingkai' },
    { value: 'd', title: 'D. Blok solid', desc: 'Aktif bergaris bawah, highlight blok penuh' },
];

type Rgb = [number, number, number];

const WHITE: Rgb = [255, 255, 255];
const BLACK: Rgb = [0, 0, 0];
const INK: Rgb = [15, 23, 42];

const toRgb = (hex: string): Rgb => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16)) as Rgb;
const toHex = (c: Rgb) => `#${c.map((v) => Math.round(v).toString(16).padStart(2, '0')).join('')}`;
const mix = (a: Rgb, b: Rgb, t: number) => a.map((v, i) => v + (b[i] - v) * t) as Rgb;

const luminance = (c: Rgb) => {
    const [r, g, b] = c.map((v) => {
        const s = v / 255;
        return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};

export const contrast = (a: Rgb, b: Rgb) => {
    const [hi, lo] = [luminance(a), luminance(b)].sort((x, y) => y - x);
    return (hi + 0.05) / (lo + 0.05);
};

/** Gelapkan warna seperlunya sampai lolos 4,5:1 di atas latarnya. */
const readableOn = (color: Rgb, background: Rgb) => {
    for (let t = 0; t < 1; t += 0.05) {
        const candidate = mix(color, BLACK, t);
        if (contrast(candidate, background) >= 4.5) return candidate;
    }
    return BLACK;
};

const tint = (color: Rgb) => mix(color, WHITE, 0.9);

/** Warna teks diturunkan dari warna pilihan admin, jadi warna terang pun tetap terbaca. */
export const navStyleVars = (style?: Partial<NavStyle> | null): Record<string, string> => {
    const { active_color, highlight_color } = { ...NAV_STYLE_DEFAULT, ...style };
    const active = toRgb(active_color);
    const highlight = toRgb(highlight_color);

    return {
        '--nav-active': active_color,
        '--nav-active-soft': toHex(tint(active)),
        '--nav-active-text': toHex(readableOn(active, tint(active))),
        '--nav-hl': highlight_color,
        '--nav-hl-soft': toHex(tint(highlight)),
        '--nav-hl-text': toHex(readableOn(highlight, tint(highlight))),
        '--nav-hl-on': toHex(contrast(WHITE, highlight) >= contrast(INK, highlight) ? WHITE : INK),
    };
};
