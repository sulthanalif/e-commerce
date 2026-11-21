import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Satu-satunya tempat merakit tautan WhatsApp.
 *
 * Nomor dan template pesannya dibagikan dari HandleInertiaRequests, diatur
 * admin lewat Settings → Profil Toko.
 */

export interface WhatsappContact {
    id: string;
    name: string;
    number: string;
    raw_number?: string;
    role_desc?: string;
    hours?: string;
}

export interface WhatsappProps {
    number: string;
    widget_title?: string;
    widget_subtitle?: string;
    contacts?: WhatsappContact[];
    messages: Record<string, string>;
}

/** Ganti {variabel} dengan nilainya. Placeholder tak dikenal dibiarkan apa adanya. */
const applyVars = (text: string, vars: Record<string, string | number> = {}) =>
    text.replace(/\{(\w+)\}/g, (whole, key) =>
        key in vars ? String(vars[key]) : whole,
    );

export function useWhatsapp() {
    const page = usePage();

    const config = computed<WhatsappProps>(
        () =>
            ((page.props as any).whatsapp as WhatsappProps) ?? {
                number: '',
                widget_title: 'Ada yang bisa kami bantu?',
                widget_subtitle: 'Pilih customer support atau divisi yang ingin Anda hubungi:',
                contacts: [],
                messages: {},
            },
    );

    const number = computed(() => config.value.number);
    const widgetTitle = computed(
        () => config.value.widget_title || 'Ada yang bisa kami bantu?',
    );
    const widgetSubtitle = computed(
        () =>
            config.value.widget_subtitle ||
            'Pilih customer support atau divisi yang ingin Anda hubungi:',
    );
    const contacts = computed<WhatsappContact[]>(
        () => config.value.contacts || [],
    );
    const hasMulti = computed(() => contacts.value.length >= 2);

    /** Template mentah — dipakai kalau pesannya perlu dirakit dulu (mis. keranjang). */
    const message = (key: string, vars?: Record<string, string | number>) =>
        applyVars(config.value.messages?.[key] ?? '', vars);

    /** Tautan wa.me dari salah satu template untuk nomor utama. */
    const waLink = (
        key = 'wa_msg_default',
        vars?: Record<string, string | number>,
    ) => {
        const text = message(key, vars);
        const base = `https://wa.me/${number.value}`;
        return text ? `${base}?text=${encodeURIComponent(text)}` : base;
    };

    /** Tautan wa.me untuk nomor kontak tertentu */
    const waLinkFor = (
        targetNumber: string,
        key = 'wa_msg_default',
        vars?: Record<string, string | number>,
    ) => {
        const digits = (targetNumber || '').replace(/\D/g, '');
        const cleanNumber = digits.startsWith('0')
            ? '62' + digits.slice(1)
            : digits;
        const text = message(key, vars);
        const base = `https://wa.me/${cleanNumber || number.value}`;
        return text ? `${base}?text=${encodeURIComponent(text)}` : base;
    };

    /** Tautan wa.me dari teks yang sudah jadi — untuk pesan yang dirakit sendiri. */
    const waLinkRaw = (text: string) =>
        `https://wa.me/${number.value}?text=${encodeURIComponent(text)}`;

    return {
        number,
        widgetTitle,
        widgetSubtitle,
        contacts,
        hasMulti,
        message,
        waLink,
        waLinkFor,
        waLinkRaw,
    };
}
