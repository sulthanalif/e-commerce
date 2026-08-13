import { InertiaLinkProps, router } from '@inertiajs/vue3';
import { Updater } from '@tanstack/vue-table';
import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';
import { Ref } from 'vue';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function urlIsActive(
    urlToCheck: NonNullable<InertiaLinkProps['href']>,
    currentUrl: string,
) {
    return toUrl(urlToCheck) === currentUrl;
}

export function toUrl(href: NonNullable<InertiaLinkProps['href']>) {
    return typeof href === 'string' ? href : href?.url;
}

/**
 * Kembali ke halaman sebelumnya (mempertahankan page/filter list via browser
 * history), fallback ke `fallbackHref` kalau halaman ini dibuka langsung
 * (refresh/bookmark) tanpa riwayat dari dalam app.
 */
export function goBack(fallbackHref: string) {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        router.get(fallbackHref);
    }
}

export function valueUpdater<T extends Updater<any>>(
    updaterOrValue: T,
    ref: Ref,
) {
    ref.value =
        typeof updaterOrValue === 'function'
            ? updaterOrValue(ref.value)
            : updaterOrValue;
}

/**
 * Format date string to 'd m Y H:i:s' or 'd m Y'
 */
export function formatDateTime(
    dateStr: string | null | undefined,
    includeTime = true,
) {
    if (!dateStr) return '—';
    try {
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return dateStr;

        const day = String(d.getDate()).padStart(2, '0');
        const months = [
            'Jan',
            'Feb',
            'Mar',
            'Apr',
            'Mei',
            'Jun',
            'Jul',
            'Agu',
            'Sep',
            'Okt',
            'Nov',
            'Des',
        ];
        const month = months[d.getMonth()];
        const year = d.getFullYear();

        if (!includeTime) return `${day} ${month} ${year}`;

        const hours = String(d.getHours()).padStart(2, '0');
        const mins = String(d.getMinutes()).padStart(2, '0');
        const secs = String(d.getSeconds()).padStart(2, '0');

        return `${day} ${month} ${year} ${hours}:${mins}:${secs}`;
    } catch {
        return dateStr;
    }
}

/**
 * Ikon sosmed disimpan admin sebagai nama pendek ("instagram"), tapi boleh juga
 * kelas Font Awesome utuh. Dipakai footer dan halaman kontak.
 */
export function socialIconClass(icon: string): string {
    if (icon.startsWith('fa-')) return icon;
    const map: Record<string, string> = {
        instagram: 'fa-brands fa-instagram',
        facebook: 'fa-brands fa-facebook-f',
        youtube: 'fa-brands fa-youtube',
        twitter: 'fa-brands fa-twitter',
        tiktok: 'fa-brands fa-tiktok',
        whatsapp: 'fa-brands fa-whatsapp',
        x: 'fa-brands fa-x-twitter',
    };
    return map[icon.toLowerCase()] ?? `fa-brands fa-${icon.toLowerCase()}`;
}
