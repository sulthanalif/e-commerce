import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/**
 * Satu-satunya tempat merakit tautan WhatsApp.
 *
 * Nomor dan template pesannya dibagikan dari HandleInertiaRequests, diatur
 * admin lewat Settings → Profil Toko. Jangan menulis `wa.me` langsung di
 * komponen — nomornya jadi tidak bisa diubah dari panel admin.
 */

type WhatsappProps = {
    number: string;
    messages: Record<string, string>;
};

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
                messages: {},
            },
    );

    const number = computed(() => config.value.number);

    /** Template mentah — dipakai kalau pesannya perlu dirakit dulu (mis. keranjang). */
    const message = (key: string, vars?: Record<string, string | number>) =>
        applyVars(config.value.messages?.[key] ?? '', vars);

    /** Tautan wa.me dari salah satu template. */
    const waLink = (key = 'wa_msg_default', vars?: Record<string, string | number>) => {
        const text = message(key, vars);
        const base = `https://wa.me/${number.value}`;
        return text ? `${base}?text=${encodeURIComponent(text)}` : base;
    };

    /** Tautan wa.me dari teks yang sudah jadi — untuk pesan yang dirakit sendiri. */
    const waLinkRaw = (text: string) =>
        `https://wa.me/${number.value}?text=${encodeURIComponent(text)}`;

    return { number, message, waLink, waLinkRaw };
}
