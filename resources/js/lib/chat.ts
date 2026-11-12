/** Tipe & helper yang dipakai bersama oleh drawer chat pelanggan dan inbox admin. */

export type ChatRef = {
    type: 'product' | 'order';
    title: string;
    subtitle?: string;
    url: string;
    image?: string | null;
};

export type ChatMessage = {
    id: string;
    body: string;
    is_admin: boolean;
    sender_name: string;
    ref: ChatRef | null;
    created_at: string;
    /** Hanya di klien: pesan yang belum dikonfirmasi server. */
    pending?: boolean;
    failed?: boolean;
};

export type ChatSession = {
    id: string;
    status: 'open' | 'closed' | 'spam';
    customer_name: string;
    is_guest: boolean;
    assigned_to?: string | null;
    assigned_to_name?: string | null;
    assigned_at?: string | null;
    is_mine?: boolean;
    can_claim?: boolean;
    can_release?: boolean;
    admin_last_read_id: string | null;
    created_at: string | null;
    closed_at: string | null;
    closed_by_name: string | null;
    close_reason?: string | null;
    close_reason_label?: string | null;
    deleted_at: string | null;
    deleted_by_name: string | null;
    version: string;
};

export type ChatHistoryItem = {
    id: string;
    created_at: string | null;
    closed_at: string | null;
    closed_by_name: string | null;
    close_reason?: string | null;
    close_reason_label?: string | null;
    messages_count: number;
};

/** Lampiran yang dikirim halaman produk/pesanan saat membuka chat. */
export type ChatOpenDetail = { type: 'product' | 'order'; id: string; title: string };

/** Buka drawer chat dari halaman mana pun di LandingLayout. */
export const openChat = (detail?: ChatOpenDetail) =>
    window.dispatchEvent(new CustomEvent('jp-chat-open', { detail }));

/** Gabungkan pesan baru ke daftar tanpa duplikat, urut menurut ULID. */
export const mergeMessages = (list: ChatMessage[], incoming: ChatMessage[]) => {
    const byId = new Map(list.filter((m) => !m.pending && !m.failed).map((m) => [m.id, m]));
    incoming.forEach((m) => byId.set(m.id, m));
    const local = list.filter((m) => m.pending || m.failed);
    return [...[...byId.values()].sort((a, b) => (a.id < b.id ? -1 : 1)), ...local];
};

/** Cursor polling: ID pesan terakhir yang sudah dari server. */
export const lastServerId = (list: ChatMessage[]) =>
    [...list].reverse().find((m) => !m.pending && !m.failed)?.id ?? null;

const dayKey = (iso: string) => new Date(iso).toDateString();

/** Label pemisah tanggal: "Hari ini", "Kemarin", atau tanggal lengkap. */
export const dayLabel = (iso: string) => {
    const today = new Date();
    const yesterday = new Date(Date.now() - 86_400_000);
    if (dayKey(iso) === today.toDateString()) return 'Hari ini';
    if (dayKey(iso) === yesterday.toDateString()) return 'Kemarin';
    return new Date(iso).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
};

export const timeLabel = (iso: string) =>
    new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

export const dateTimeLabel = (iso: string) =>
    new Date(iso).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

/** True kalau pesan ini pesan pertama di harinya, untuk menaruh pemisah tanggal. */
export const startsNewDay = (list: ChatMessage[], i: number) =>
    i === 0 || dayKey(list[i].created_at) !== dayKey(list[i - 1].created_at);
