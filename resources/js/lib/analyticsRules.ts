// Aturan murni tanpa DOM, dicek oleh tests/js/analyticsRules.check.mjs.

export type LinkKind = 'whatsapp' | 'pc_builder' | 'product' | 'event' | null;

const SECRET_PARAMS = ['token', 'signature', 'expires', 'hash', 'email'];
const RESET_PATH = /^\/reset-password\/.+/;

const host = (h: string) => h.replace(/^www\./, '');

const parse = (href: string, base: string): URL | null => {
    try {
        return new URL(href, base);
    } catch {
        return null;
    }
};

/** Buang token dan email dari URL sebelum dikirim ke Google. */
export function cleanUrl(href: string, base = 'https://localhost'): string {
    const url = parse(href, base);
    if (!url) return '';
    SECRET_PARAMS.forEach((p) => url.searchParams.delete(p));
    if (RESET_PATH.test(url.pathname)) url.pathname = '/reset-password';
    url.hash = '';
    return url.href;
}

export function hasSecret(href: string): boolean {
    const url = parse(href, 'https://localhost');
    return (
        !!url &&
        (RESET_PATH.test(url.pathname) ||
            SECRET_PARAMS.some((p) => url.searchParams.has(p)))
    );
}

export function classifyLink(href: string, pageUrl: string): LinkKind {
    const url = parse(href, pageUrl);
    if (!url) return null;

    // wa.me tanpa nomor adalah tombol bagikan, bukan chat ke toko.
    if (host(url.hostname) === 'wa.me') {
        return /^\/\d+/.test(url.pathname) ? 'whatsapp' : null;
    }
    if (host(url.hostname) === 'api.whatsapp.com') {
        return url.searchParams.has('phone') ? 'whatsapp' : null;
    }

    if (host(url.host) !== host(new URL(pageUrl).host)) return null;
    if (/^\/pc-builder\/?$/.test(url.pathname)) return 'pc_builder';
    if (/^\/(product\/[^/]+|shop)\/?$/.test(url.pathname)) return 'product';
    if (/^\/event\/[^/]+\/?$/.test(url.pathname)) return 'event';
    return null;
}

/** Sepertiga akhir artikel = bottom. */
export const ctaPosition = (blockIndex: number, blockCount: number) =>
    blockIndex >= (blockCount * 2) / 3 ? 'bottom' : 'middle';

export const lastSegment = (href: string, base: string): string => {
    const part = parse(href, base)?.pathname.split('/').filter(Boolean).pop() ?? '';
    try {
        return decodeURIComponent(part);
    } catch {
        return part;
    }
};
