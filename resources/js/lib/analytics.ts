import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    classifyLink,
    cleanUrl,
    ctaPosition,
    hasSecret,
    lastSegment,
} from './analyticsRules';

declare global {
    interface Window {
        dataLayer?: unknown[];
    }
}

type Params = Record<string, unknown>;
interface PageLike {
    component: string;
    props: Record<string, any>;
}
export interface AnalyticsItem {
    item_id: string;
    item_name: string;
    item_brand?: string;
    item_variant?: string;
    price?: number;
    quantity?: number;
}

const CONSENT_KEY = 'jp_cookie_consent';

export const consentBannerOpen = ref(false);

let page: PageLike | null = null;
let loaded = false;
let loadedUrl = '';
let lastPageView = '';
let pending: { url: string; data: Params; onceKey?: string }[] = [];

// localStorage bisa diblokir browser; pelacakan tidak boleh merusak halaman.
const stored = (key: string) => {
    try {
        return localStorage.getItem(key);
    } catch {
        return null;
    }
};
const store = (key: string, value: string) => {
    try {
        localStorage.setItem(key, value);
    } catch {
        /* diabaikan */
    }
};

const isPublic = () => /^(frontend|errors|auth)\//.test(page?.component ?? '');
const canLoad = () => isPublic() && !!page?.props.gtmId;

function push(data: Params, onceKey?: string) {
    if (onceKey) {
        if (stored(onceKey)) return;
        store(onceKey, '1');
    }
    if (data.ecommerce) window.dataLayer!.push({ ecommerce: null });
    window.dataLayer!.push(data);
}

/**
 * Kirim event ke dataLayer. Sebelum ada izin, event ditahan dan hanya dikirim
 * kalau pengunjung menyetujui di halaman yang sama.
 */
export function track(event: string, params: Params = {}, onceKey?: string) {
    if (typeof window === 'undefined') return;
    const data = {
        event,
        page_location: cleanUrl(window.location.href),
        ...params,
    };
    if (loaded) push(data, onceKey);
    else if (stored(CONSENT_KEY) !== 'denied')
        pending.push({ url: window.location.href, data, onceKey });
}

export const trackEcommerce = (
    event: string,
    ecommerce: Params & { items: AnalyticsItem[] },
    onceKey?: string,
) => track(event, { ecommerce: { currency: 'IDR', ...ecommerce } }, onceKey);

/** Panggil hanya setelah server menerima form. Jangan kirim isian pengunjung. */
export const trackFormSubmit = (formName: string) =>
    track('form_submit', { form_name: formName });

function trackPageView() {
    const url = cleanUrl(window.location.href);
    if (url === lastPageView) return;
    const referrer = lastPageView || cleanReferrer();
    lastPageView = url;
    // Judul halaman baru dipasang Inertia sesaat setelah event navigate.
    setTimeout(
        () =>
            push({
                event: 'page_view',
                page_location: url,
                page_referrer: referrer,
                page_title: document.title,
            }),
        50,
    );
}

const cleanReferrer = () =>
    document.referrer ? cleanUrl(document.referrer) : '';

// GTM hanya mengenali perintah consent berbentuk objek `arguments`, bukan array.
const gtag: (...args: unknown[]) => void = function () {
    // eslint-disable-next-line prefer-rest-params
    window.dataLayer!.push(arguments);
};

function load() {
    const id = page!.props.gtmId as string;
    loaded = true;
    loadedUrl = window.location.href;
    window.dataLayer = window.dataLayer ?? [];

    gtag('consent', 'default', {
        ad_storage: 'denied',
        ad_user_data: 'denied',
        ad_personalization: 'denied',
        analytics_storage: 'granted',
    });
    window.dataLayer.push({
        // Dipakai Google tag untuk event otomatis, yang tanpa ini mengirim URL asli.
        safe_page_location: hasSecret(loadedUrl) ? cleanUrl(loadedUrl) : undefined,
        safe_page_referrer: cleanReferrer(),
    });
    window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });

    const script = document.createElement('script');
    script.async = true;
    script.src = `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(id)}`;
    document.head.appendChild(script);
}

function start() {
    if (!loaded) load();
    trackPageView();
    const here = window.location.href;
    const queued = pending.filter((p) => p.url === here);
    pending = [];
    queued.forEach((p) => push(p.data, p.onceKey));
}

export function setConsent(granted: boolean) {
    store(CONSENT_KEY, granted ? 'granted' : 'denied');
    consentBannerOpen.value = false;
    if (granted) {
        if (canLoad()) start();
        return;
    }
    pending = [];
    if (loaded) {
        clearGaCookies();
        // GTM yang sudah berjalan tidak bisa dilepas tanpa memuat ulang.
        window.location.reload();
    }
}

function clearGaCookies() {
    const parts = window.location.hostname.split('.');
    const domains = ['', ...parts.map((_, i) => parts.slice(i).join('.'))];
    document.cookie
        .split(';')
        .map((c) => c.split('=')[0].trim())
        .filter((name) => /^_ga/.test(name))
        .forEach((name) =>
            domains.forEach((d) => {
                document.cookie = `${name}=; Max-Age=0; path=/${d ? `; domain=${d}` : ''}`;
            }),
        );
}

function onNavigate(next: PageLike) {
    page = next;
    const url = window.location.href;

    // Panel admin dan URL bertoken tidak boleh dibuka dengan GTM yang sudah berjalan.
    if (loaded && (!isPublic() || (hasSecret(url) && url !== loadedUrl))) {
        window.location.reload();
        return;
    }

    const choice = stored(CONSENT_KEY);
    consentBannerOpen.value = canLoad() && !choice;
    if (choice === 'granted' && canLoad()) start();
}

const linkText = (a: HTMLAnchorElement) =>
    (
        a.textContent?.trim() ||
        a.getAttribute('aria-label') ||
        a.querySelector('img')?.alt ||
        ''
    )
        .replace(/\s+/g, ' ')
        .slice(0, 100);

function onClick(e: MouseEvent) {
    if (!isPublic()) return;
    const a = (e.target as Element | null)?.closest?.<HTMLAnchorElement>('a[href]');
    if (!a) return;

    const here = window.location.href;
    const kind = classifyLink(a.href, here);
    if (!kind) return;

    const body = a.closest('.jp-article-body');
    const location = body ? 'article' : page!.component.replace(/^\w+\//, '');

    if (kind === 'whatsapp') return track('whatsapp_click', { click_location: location });
    if (kind === 'pc_builder') return track('pc_builder_click', { click_location: location });

    const post = page!.props.post;
    if (body && post) {
        const blocks = Array.from(body.children);
        return track('article_cta_click', {
            article_slug: post.slug,
            cta_type: kind,
            cta_name: linkText(a),
            cta_position: ctaPosition(
                blocks.findIndex((b) => b.contains(a)),
                blocks.length,
            ),
            destination_url: cleanUrl(a.href),
            campaign_name:
                post.campaign_name ||
                (kind === 'event' ? lastSegment(a.href, here) : '(none)'),
        });
    }

    if (kind === 'product' && /\/product\//.test(a.pathname)) {
        trackEcommerce('select_item', {
            item_list_name: location,
            items: [{ item_id: lastSegment(a.href, here), item_name: linkText(a) }],
        });
    }
}

/** Dipanggil sebelum createInertiaApp supaya event navigate pertama tertangkap. */
export function initAnalytics() {
    router.on('navigate', (e) => onNavigate(e.detail.page as unknown as PageLike));
    // Fase capture: klik tetap tercatat walau komponennya menghentikan event.
    document.addEventListener('click', onClick, true);
}
