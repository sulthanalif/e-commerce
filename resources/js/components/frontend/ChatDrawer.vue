<script setup lang="ts">
import BotGuard from '@/components/BotGuard.vue';
import { usePolling } from '@/composables/usePolling';
import { useWhatsapp } from '@/composables/useWhatsapp';
import {
    type ChatHistoryItem,
    type ChatMessage,
    type ChatOpenDetail,
    type ChatSession,
    dateTimeLabel,
    dayLabel,
    lastServerId,
    mergeMessages,
    startsNewDay,
    timeLabel,
} from '@/lib/chat';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';

/**
 * Drawer chat pelanggan ↔ admin. Satu offcanvas Bootstrap seperti drawer lain di
 * LandingLayout, jadi focus trap, Esc, dan backdrop ikut dari Bootstrap.
 * Polling hanya jalan selama drawer terbuka; saat tertutup cukup cek badge tiap 60 detik.
 */

const unread = defineModel<number>('unread', { default: 0 });
const emit = defineEmits<{ login: [] }>();

const page = usePage();
const { waLink } = useWhatsapp();
const user = computed(() => (page.props as any).auth?.user as { name: string } | null);
const guestChatEnabled = computed(() => !!(page.props as any).guestChatEnabled);
const api = computed(() => (user.value ? '/chat' : '/chat/guest'));
const help = computed(
    () =>
        (page.props as any).helpSupport as {
            is_currently_online?: boolean;
            open_time?: string | null;
            close_time?: string | null;
        } | null,
);

const hours = computed(() =>
    help.value?.open_time && help.value?.close_time
        ? `${help.value.open_time.slice(0, 5).replace(':', '.')}–${help.value.close_time.slice(0, 5).replace(':', '.')} WIB`
        : null,
);

const root = ref<HTMLElement | null>(null);
const listEl = ref<HTMLElement | null>(null);
const inputEl = ref<HTMLTextAreaElement | null>(null);

const isOpen = ref(false);
const loading = ref(false);
const loadError = ref(false);
const session = ref<ChatSession | null>(null);
const messages = ref<ChatMessage[]>([]);
const history = ref<ChatHistoryItem[]>([]);
const historyOpen = ref(false);
const historyMessages = ref<Record<string, ChatMessage[] | 'loading' | 'error'>>({});
const expandedHistory = ref<string | null>(null);

const draft = ref('');
const sendError = ref('');
const pendingRef = ref<ChatOpenDetail | null>(null);
const showNewBelow = ref(false);
const MAX = computed(() => (user.value ? 2000 : 1000));

const nameEl = ref<HTMLInputElement | null>(null);
const botGuard = ref<InstanceType<typeof BotGuard> | null>(null);
const guestName = ref('');
const starting = ref(false);
const stateReady = ref(false);

/** Payload pesan yang gagal, supaya bisa dikirim ulang persis sama. */
const failedPayloads = new Map<string, { body: string; ref: ChatOpenDetail | null }>();

const isClosed = computed(() => session.value?.status === 'closed');

/** Tamu tanpa sesi terbuka: pesan berikutnya memulai sesi baru, jadi perlu nama dan cek bot. */
const guestStart = computed(
    () => !user.value && guestChatEnabled.value && (!session.value || isClosed.value),
);

const quickQuestions = computed(() =>
    pendingRef.value?.type === 'product'
        ? [
              'Apakah produk ini ready stok?',
              'Minta rekomendasi rakitan PC sesuai budget',
              'Saya mau cek status pesanan saya',
          ]
        : [
              'Saya mau cek status pesanan saya',
              'Minta rekomendasi rakitan PC sesuai budget',
          ],
);

/** Otomatis lampirkan produk/pesanan halaman aktif saat drawer dibuka dari tombol umum (float, menu, bantuan). */
const pageContextRef = (): ChatOpenDetail | null => {
    if (page.component === 'frontend/ProductDetail') {
        const p = (page.props as any).product as { id?: string; name?: string } | undefined;
        if (p?.id && p?.name) return { type: 'product', id: String(p.id), title: p.name };
    }
    if (user.value && page.component === 'frontend/OrderDetail') {
        const o = (page.props as any).order as { order_number?: string } | undefined;
        if (o?.order_number) return { type: 'order', id: o.order_number, title: `Pesanan #${o.order_number}` };
    }
    return null;
};

// ─── Data ────────────────────────────────────────────────────

const loadState = async () => {
    loading.value = true;
    loadError.value = false;
    try {
        const { data } = await axios.get(`${api.value}/state`);
        session.value = data.session;
        messages.value = data.messages;
        history.value = data.history;
        unread.value = 0;
        guestName.value ||= user.value ? '' : (data.session?.customer_name ?? '');
        stateReady.value = true;
        await scrollToBottom();
        if (session.value?.status === 'open') poll.start();
    } catch {
        loadError.value = true;
    } finally {
        loading.value = false;
    }
};

const pollOnce = async () => {
    if (!session.value || session.value.status !== 'open') return false;
    const res = await axios.get(`${api.value}/poll`, {
        params: {
            session: session.value.id,
            after: lastServerId(messages.value),
            v: session.value.version,
        },
    });
    if (res.status === 204) return false;

    const nearBottom = isNearBottom();
    session.value = res.data.session;
    messages.value = mergeMessages(messages.value, res.data.messages);
    unread.value = 0;
    if (res.data.messages.length) {
        if (nearBottom) await scrollToBottom();
        else showNewBelow.value = true;
    }
    if (session.value?.status === 'closed') poll.stop();
    return true;
};

const poll = usePolling(pollOnce);

const badgePoll = usePolling(async () => {
    const { data } = await axios.get(`${api.value}/unread`);
    const changed = data.unread !== unread.value;
    unread.value = data.unread;
    return changed;
}, 60_000);

/** Tamu yang belum pernah chat tidak punya apa pun untuk dicek. */
const watchesBadge = () =>
    !!user.value || !!(page.props as any).chat || session.value?.status === 'open';

const errorText = (e: any, fallback: string) => {
    const status = e?.response?.status;
    if (status === 429) return 'Terlalu banyak percobaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.';
    if (status !== 422) return fallback;
    const errors = e.response.data?.errors as Record<string, string[]> | undefined;
    return errors ? Object.values(errors)[0][0] : (e.response.data?.message ?? 'Pesan tidak valid.');
};

const startGuest = async () => {
    const body = draft.value.trim();
    const name = guestName.value.trim();
    if (!body || !name || starting.value) return;

    starting.value = true;
    sendError.value = '';
    try {
        await axios.post('/chat/guest/start', {
            name,
            body,
            ref: pendingRef.value ? { type: pendingRef.value.type, id: pendingRef.value.id } : null,
            ...botGuard.value?.fields(),
        });
        draft.value = '';
        pendingRef.value = null;
        nextTick(autosize);
        await loadState();
    } catch (e: any) {
        // Token Turnstile sekali pakai: percobaan berikutnya butuh token baru.
        botGuard.value?.reset();
        sendError.value = errorText(e, 'Chat gagal dimulai. Periksa koneksi lalu coba lagi.');
    } finally {
        starting.value = false;
    }
};

const send = async (body: string, attach: ChatOpenDetail | null, retryOf?: string) => {
    sendError.value = '';
    const previousSessionId = session.value?.id;
    const tempId = retryOf ?? `tmp-${Date.now()}`;

    const temp: ChatMessage = {
        id: tempId,
        body,
        is_admin: false,
        sender_name: user.value?.name ?? guestName.value,
        ref: attach ? { type: attach.type, title: attach.title, url: '' } : null,
        created_at: new Date().toISOString(),
        pending: true,
    };
    messages.value = retryOf
        ? messages.value.map((m) => (m.id === retryOf ? temp : m))
        : [...messages.value, temp];
    await scrollToBottom();

    try {
        const { data } = await axios.post(`${api.value}/messages`, {
            body,
            ref: attach ? { type: attach.type, id: attach.id } : null,
        });
        failedPayloads.delete(tempId);

        // Sesi lama sudah ditutup admin: pesan ini membuka sesi baru, jadi muat ulang
        // supaya sesi lama pindah ke riwayat.
        if (data.session.id !== previousSessionId) {
            await loadState();
            return;
        }
        session.value = data.session;
        messages.value = mergeMessages(
            messages.value.filter((m) => m.id !== tempId),
            [data.message],
        );
        poll.bump();
    } catch (e: any) {
        failedPayloads.set(tempId, { body, ref: attach });
        messages.value = messages.value.map((m) =>
            m.id === tempId ? { ...m, pending: false, failed: true } : m,
        );
        sendError.value = errorText(e, 'Pesan gagal terkirim. Periksa koneksi lalu ketuk "Kirim ulang".');
    }
};

const submit = () => {
    if (guestStart.value) return startGuest();

    const body = draft.value.trim();
    if (!body || body.length > MAX.value) return;
    const attach = pendingRef.value;
    draft.value = '';
    pendingRef.value = null;
    nextTick(autosize);
    send(body, attach);
};

const retry = (id: string) => {
    const payload = failedPayloads.get(id);
    if (payload) send(payload.body, payload.ref, id);
};

// Di layar sentuh Enter tetap membuat baris baru: keyboard HP tidak punya Shift+Enter.
const isTouch = () => window.matchMedia('(hover: none)').matches;

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && !isTouch()) {
        e.preventDefault();
        submit();
    }
};

const toggleHistory = (id: string) => {
    expandedHistory.value = expandedHistory.value === id ? null : id;
    if (expandedHistory.value === id && !historyMessages.value[id]) loadHistory(id);
};

const loadHistory = async (id: string) => {
    historyMessages.value[id] = 'loading';
    try {
        const { data } = await axios.get(`/chat/history/${id}`);
        historyMessages.value[id] = data.messages;
    } catch {
        historyMessages.value[id] = 'error';
    }
};

// ─── Tampilan ────────────────────────────────────────────────

const isRead = (m: ChatMessage) =>
    !!session.value?.admin_last_read_id && m.id <= session.value.admin_last_read_id;

/** Nama admin hanya ditulis saat pengirimnya berganti, supaya thread tidak ramai. */
const showSender = (list: ChatMessage[], i: number) =>
    list[i].is_admin && (i === 0 || !list[i - 1].is_admin || list[i - 1].sender_name !== list[i].sender_name);

const isNearBottom = () => {
    const el = listEl.value;
    return !el || el.scrollHeight - el.scrollTop - el.clientHeight < 80;
};

const scrollToBottom = async () => {
    await nextTick();
    if (listEl.value) listEl.value.scrollTop = listEl.value.scrollHeight;
    showNewBelow.value = false;
};

const onScroll = () => {
    if (isNearBottom()) showNewBelow.value = false;
};

const autosize = () => {
    const el = inputEl.value;
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = `${Math.min(el.scrollHeight, 132)}px`;
};

const pickQuestion = (q: string) => {
    draft.value = q;
    nextTick(() => {
        autosize();
        inputEl.value?.focus();
    });
};

// ─── Offcanvas ───────────────────────────────────────────────

let Offcanvas: any = null;
const loadOffcanvas = async () => {
    // eslint-disable-next-line @typescript-eslint/ban-ts-comment
    // @ts-ignore bootstrap tidak membawa deklarasi tipe (sama seperti di LandingLayout)
    Offcanvas ??= (await import('bootstrap')).Offcanvas;
};

const hide = () => root.value && Offcanvas?.getInstance(root.value)?.hide();

/** Kartu produk/pesanan: tutup drawer dulu supaya backdrop tidak tertinggal. */
const visitRef = (url: string) => {
    if (!url) return;
    hide();
    router.visit(url);
};

const onShow = () => {
    pendingRef.value ??= pageContextRef();
};

const onShown = () => {
    isOpen.value = true;
    badgePoll.stop();
    if (user.value || guestChatEnabled.value) loadState();
    setTimeout(() => (guestStart.value && !guestName.value ? nameEl.value : inputEl.value)?.focus(), 50);
};

const onHidden = () => {
    isOpen.value = false;
    poll.stop();
    if (watchesBadge()) badgePoll.start();
};

const onOpenRequest = async (e: Event) => {
    const detail = (e as CustomEvent<ChatOpenDetail | undefined>).detail;
    if (detail) pendingRef.value = detail;
    if (!root.value) return;
    await loadOffcanvas();
    Offcanvas.getOrCreateInstance(root.value).show();
};

onMounted(async () => {
    root.value?.addEventListener('show.bs.offcanvas', onShow);
    root.value?.addEventListener('shown.bs.offcanvas', onShown);
    root.value?.addEventListener('hidden.bs.offcanvas', onHidden);
    window.addEventListener('jp-chat-open', onOpenRequest);
    if (watchesBadge()) badgePoll.start();
    await loadOffcanvas();
});

onUnmounted(() => {
    window.removeEventListener('jp-chat-open', onOpenRequest);
    // Navigasi Inertia saat drawer terbuka: lepas backdrop milik drawer ini.
    if (isOpen.value) {
        document.querySelectorAll('.offcanvas-backdrop').forEach((el) => el.remove());
        document.body.style.removeProperty('overflow');
    }
});
</script>

<template>
    <div
        ref="root"
        id="jpChatDrawer"
        class="offcanvas offcanvas-end jp-chat"
        tabindex="-1"
        aria-labelledby="jpChatDrawerLabel"
    >
        <header class="jp-chat-header">
            <div class="jp-chat-header-text">
                <h2 id="jpChatDrawerLabel" class="jp-chat-title">
                    Chat dengan Admin
                </h2>
                <p v-if="hours" class="jp-chat-status">
                    <span
                        class="jp-chat-dot"
                        :class="{ 'is-online': help?.is_currently_online }"
                        aria-hidden="true"
                    ></span>
                    <template v-if="help?.is_currently_online">
                        Admin sedang online, membalas di jam {{ hours }}
                    </template>
                    <template v-else>
                        Di luar jam operasional. Pesanmu tetap masuk dan dibalas
                        di jam {{ hours }}.
                    </template>
                </p>
            </div>
            <button
                type="button"
                class="btn-close"
                data-bs-dismiss="offcanvas"
                aria-label="Tutup chat"
            ></button>
        </header>

        <!-- Chat tamu dimatikan: arahkan ke login atau WhatsApp -->
        <div v-if="!user && !guestChatEnabled" class="jp-chat-guest">
            <i class="fa-regular fa-comments jp-chat-guest-icon" aria-hidden="true"></i>
            <p class="jp-chat-guest-title">Masuk dulu untuk chat dengan admin</p>
            <p class="jp-chat-guest-text">
                Riwayat chat tersimpan di akunmu, dan admin bisa langsung melihat
                pesanan yang kamu tanyakan.
            </p>
            <button type="button" class="jp-btn jp-btn-primary jp-btn-block" @click="emit('login')">
                Masuk atau Daftar
            </button>
            <a :href="waLink()" target="_blank" rel="noopener" class="jp-btn jp-btn-wa jp-btn-block">
                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                Tanya lewat WhatsApp tanpa akun
            </a>
        </div>

        <template v-else>
            <div v-if="sendError === '' && poll.failing.value" class="jp-chat-banner" role="status">
                Koneksi terputus, mencoba lagi…
            </div>

            <div
                ref="listEl"
                class="jp-chat-body"
                role="log"
                aria-live="polite"
                aria-label="Percakapan"
                @scroll.passive="onScroll"
            >
                <!-- Loading -->
                <div v-if="loading && !session && !messages.length" class="jp-chat-skeleton" aria-label="Memuat percakapan">
                    <span class="is-left"></span>
                    <span class="is-right"></span>
                    <span class="is-left is-short"></span>
                </div>

                <!-- Gagal memuat -->
                <div v-else-if="loadError" class="jp-chat-empty">
                    <p class="jp-chat-empty-title">Percakapan belum bisa dimuat</p>
                    <p class="jp-chat-empty-text">Periksa koneksi internetmu, lalu coba lagi.</p>
                    <button type="button" class="jp-btn jp-btn-outline-primary jp-btn-sm" @click="loadState">
                        Muat ulang
                    </button>
                </div>

                <template v-else>
                    <!-- Riwayat sesi yang sudah selesai -->
                    <div v-if="history.length" class="jp-chat-history">
                        <button
                            type="button"
                            class="jp-chat-history-toggle"
                            :aria-expanded="historyOpen"
                            @click="historyOpen = !historyOpen"
                        >
                            <i
                                class="fa-solid fa-clock-rotate-left"
                                aria-hidden="true"
                            ></i>
                            Sesi sebelumnya ({{ history.length }})
                            <i
                                class="fa-solid ms-auto"
                                :class="historyOpen ? 'fa-chevron-up' : 'fa-chevron-down'"
                                aria-hidden="true"
                            ></i>
                        </button>
                        <ul v-if="historyOpen" class="jp-chat-history-list">
                            <li v-for="h in history" :key="h.id">
                                <button
                                    type="button"
                                    class="jp-chat-history-item"
                                    :aria-expanded="expandedHistory === h.id"
                                    @click="toggleHistory(h.id)"
                                >
                                    <span>
                                        {{ h.created_at ? dateTimeLabel(h.created_at) : '' }}
                                        · {{ h.messages_count }} pesan
                                    </span>
                                    <span class="jp-chat-meta">
                                        Ditutup{{ h.closed_by_name ? ` oleh ${h.closed_by_name}` : '' }}
                                    </span>
                                </button>
                                <div v-if="expandedHistory === h.id" class="jp-chat-history-thread">
                                    <p v-if="historyMessages[h.id] === 'loading'" class="jp-chat-meta">Memuat…</p>
                                    <p v-else-if="historyMessages[h.id] === 'error'" class="jp-chat-meta">
                                        Gagal memuat.
                                        <button type="button" class="jp-chat-link" @click="loadHistory(h.id)">Coba lagi</button>
                                    </p>
                                    <template v-else>
                                        <p
                                            v-for="m in (historyMessages[h.id] as ChatMessage[])"
                                            :key="m.id"
                                            class="jp-chat-history-line"
                                        >
                                            <strong>{{ m.is_admin ? m.sender_name : 'Kamu' }}:</strong>
                                            {{ m.body }}
                                        </p>
                                    </template>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Belum pernah chat, atau sesi baru belum dimulai -->
                    <div v-if="!messages.length" class="jp-chat-empty">
                        <p class="jp-chat-empty-title">Ada yang bisa kami bantu?</p>
                        <p class="jp-chat-empty-text">
                            Tanya soal stok, rakitan, atau pesananmu. Pilih salah satu
                            atau tulis sendiri.
                        </p>
                        <div class="jp-chat-chips">
                            <button
                                v-for="q in quickQuestions"
                                :key="q"
                                type="button"
                                class="jp-chat-chip"
                                @click="pickQuestion(q)"
                            >
                                {{ q }}
                            </button>
                        </div>
                    </div>

                    <template v-for="(m, i) in messages" :key="m.id">
                        <div v-if="startsNewDay(messages, i)" class="jp-chat-day">
                            {{ dayLabel(m.created_at) }}
                        </div>
                        <div class="jp-chat-row" :class="m.is_admin ? 'is-admin' : 'is-me'">
                            <span v-if="showSender(messages, i)" class="jp-chat-sender">
                                {{ m.sender_name }} · Admin
                            </span>
                            <div class="jp-chat-bubble" :class="{ 'is-failed': m.failed }">
                                <a
                                    v-if="m.ref"
                                    :href="m.ref.url || undefined"
                                    class="jp-chat-ref"
                                    @click.prevent="visitRef(m.ref.url)"
                                >
                                    <img v-if="m.ref.image" :src="m.ref.image" alt="" class="jp-chat-ref-img" />
                                    <i
                                        v-else
                                        class="fa-solid jp-chat-ref-icon"
                                        :class="m.ref.type === 'order' ? 'fa-receipt' : 'fa-box'"
                                        aria-hidden="true"
                                    ></i>
                                    <span class="jp-chat-ref-text">
                                        <span class="jp-chat-ref-title">{{ m.ref.title }}</span>
                                        <span v-if="m.ref.subtitle" class="jp-chat-ref-sub">{{ m.ref.subtitle }}</span>
                                    </span>
                                </a>
                                <p class="jp-chat-text">{{ m.body }}</p>
                            </div>
                            <span class="jp-chat-meta">
                                {{ timeLabel(m.created_at) }}
                                <template v-if="!m.is_admin">
                                    <template v-if="m.pending">· Mengirim…</template>
                                    <template v-else-if="m.failed">
                                        · Gagal terkirim ·
                                        <button type="button" class="jp-chat-link" @click="retry(m.id)">Kirim ulang</button>
                                    </template>
                                    <template v-else-if="isRead(m)">· Dibaca</template>
                                    <template v-else>· Terkirim</template>
                                </template>
                            </span>
                        </div>
                    </template>

                    <div v-if="isClosed && session" class="jp-chat-closed" role="status">
                        <p class="jp-chat-closed-title">
                            Sesi selesai
                            <template v-if="session.closed_at"> · {{ dateTimeLabel(session.closed_at) }}</template>
                        </p>
                        <p class="jp-chat-closed-text">
                            <template v-if="session.closed_by_name">Ditutup oleh {{ session.closed_by_name }}. </template>
                            <template v-else-if="session.close_reason === 'unresponsive'">Ditutup otomatis karena tidak ada balasan. </template>
                            Ada pertanyaan lain? Tulis pesan di bawah untuk memulai sesi baru.
                        </p>
                    </div>
                </template>
            </div>

            <button
                v-if="showNewBelow"
                type="button"
                class="jp-chat-new-below"
                @click="scrollToBottom"
            >
                Ada balasan baru
                <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
            </button>

            <form class="jp-chat-composer" @submit.prevent="submit">
                <div v-if="pendingRef" class="jp-chat-attach">
                    <i
                        class="fa-solid"
                        :class="pendingRef.type === 'order' ? 'fa-receipt' : 'fa-box'"
                        aria-hidden="true"
                    ></i>
                    <span class="jp-chat-attach-text">Melampirkan: {{ pendingRef.title }}</span>
                    <button
                        type="button"
                        class="jp-chat-attach-remove"
                        aria-label="Hapus lampiran"
                        @click="pendingRef = null"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <p v-if="sendError" class="jp-chat-error" role="alert">{{ sendError }}</p>
                <div v-if="guestStart" class="jp-chat-guest-start">
                    <label for="jpChatName" class="jp-chat-label">Nama kamu</label>
                    <input
                        id="jpChatName"
                        ref="nameEl"
                        v-model="guestName"
                        class="jp-chat-name"
                        type="text"
                        maxlength="50"
                        autocomplete="name"
                        :disabled="starting"
                    />
                    <BotGuard v-if="stateReady" ref="botGuard" />
                </div>
                <div class="jp-chat-input-row">
                    <label for="jpChatInput" class="visually-hidden">Tulis pesan</label>
                    <textarea
                        id="jpChatInput"
                        ref="inputEl"
                        v-model="draft"
                        class="jp-chat-input"
                        rows="1"
                        :maxlength="MAX"
                        placeholder="Tulis pesan…"
                        :disabled="(loading && !session) || starting"
                        @input="autosize"
                        @keydown="onKeydown"
                    ></textarea>
                    <button
                        type="submit"
                        class="jp-chat-send"
                        :disabled="!draft.trim() || starting || (guestStart && !guestName.trim())"
                        aria-label="Kirim pesan"
                    >
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    </button>
                </div>
                <p class="jp-chat-hint">
                    <span>Enter untuk kirim, Shift+Enter untuk baris baru</span>
                    <span v-if="draft.length > MAX - 200">{{ draft.length }}/{{ MAX }}</span>
                </p>
                <p v-if="guestStart" class="jp-chat-login">
                    Sudah punya akun?
                    <button type="button" class="jp-chat-link" @click="emit('login')">Masuk</button>
                </p>
            </form>
        </template>
    </div>
</template>

<style scoped>
/* Bubble pelanggan memakai navy brand (sama dengan topbar), bubble admin netral, supaya
 * siapa bicara terbaca tanpa label. Oranye aksen hanya untuk badge di navbar. */
.jp-chat {
    width: 400px;
    max-width: 100vw;
    height: 100dvh;
    display: flex;
    flex-direction: column;
    background: #fff;
}
@media (max-width: 575px) {
    .jp-chat {
        width: 100vw;
    }
}

.jp-chat-header {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 1rem 1.25rem;
    border-bottom: 1px solid var(--jp-border-color);
}
.jp-chat-header-text {
    flex: 1;
    min-width: 0;
}
.jp-chat-title {
    margin: 0;
    font-size: var(--jp-text-base);
    font-weight: var(--jp-fw-bold);
    color: var(--jp-gray-900);
}
.jp-chat-status {
    margin: 0.25rem 0 0;
    font-size: var(--jp-text-xs);
    line-height: 1.45;
    color: var(--jp-gray-600);
}
.jp-chat-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    margin-right: 0.35rem;
    border-radius: 50%;
    background: var(--jp-gray-400);
    vertical-align: 1px;
}
.jp-chat-dot.is-online {
    background: var(--jp-success);
}

.jp-chat-banner {
    padding: 0.5rem 1.25rem;
    font-size: var(--jp-text-xs);
    color: #92400e;
    background: #fef3c7;
}

.jp-chat-body {
    flex: 1;
    overflow-y: auto;
    padding: 1rem 1.25rem;
    background: var(--jp-bg-surface);
    overscroll-behavior: contain;
}

.jp-chat-day {
    margin: 1rem 0 0.75rem;
    text-align: center;
    font-size: var(--jp-text-xs);
    font-weight: var(--jp-fw-semibold);
    color: var(--jp-gray-600);
}

.jp-chat-row {
    display: flex;
    flex-direction: column;
    margin-bottom: 0.625rem;
}
.jp-chat-row.is-me {
    align-items: flex-end;
}
.jp-chat-row.is-admin {
    align-items: flex-start;
}
.jp-chat-sender {
    margin: 0 0 0.2rem 0.25rem;
    font-size: var(--jp-text-xs);
    font-weight: var(--jp-fw-semibold);
    color: var(--jp-primary);
}

.jp-chat-bubble {
    max-width: 85%;
    padding: 0.55rem 0.8rem;
    border-radius: var(--jp-radius-lg);
    font-size: var(--jp-text-sm);
    line-height: 1.5;
}
.is-me .jp-chat-bubble {
    background: var(--jp-primary);
    color: #fff;
    border-bottom-right-radius: var(--jp-radius-sm);
}
.is-admin .jp-chat-bubble {
    background: #fff;
    color: var(--jp-gray-900);
    border: 1px solid var(--jp-border-color);
    border-bottom-left-radius: var(--jp-radius-sm);
}
.jp-chat-bubble.is-failed {
    background: #fff;
    color: var(--jp-gray-900);
    border: 1px solid var(--jp-danger);
}
.jp-chat-text {
    margin: 0;
    color: inherit; /* warna <p> global menimpa putih di bubble navy */
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.jp-chat-ref {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    margin-bottom: 0.45rem;
    padding: 0.45rem;
    border-radius: var(--jp-radius-md);
    background: #fff;
    color: var(--jp-gray-900);
    text-decoration: none;
    border: 1px solid var(--jp-border-color);
}
.jp-chat-ref:hover {
    border-color: var(--jp-primary-light);
}
.jp-chat-ref-img {
    width: 40px;
    height: 40px;
    object-fit: cover;
    border-radius: var(--jp-radius-sm);
    flex-shrink: 0;
}
.jp-chat-ref-icon {
    width: 40px;
    height: 40px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    border-radius: var(--jp-radius-sm);
    background: var(--jp-primary-subtle);
    color: var(--jp-primary);
}
.jp-chat-ref-text {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.jp-chat-ref-title {
    font-size: var(--jp-text-xs);
    font-weight: var(--jp-fw-semibold);
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}
.jp-chat-ref-sub {
    font-size: var(--jp-text-xs);
    color: var(--jp-gray-600);
}

.jp-chat-meta {
    margin-top: 0.2rem;
    font-size: 0.6875rem;
    color: var(--jp-gray-600);
}
.jp-chat-link {
    padding: 0;
    border: 0;
    background: none;
    color: var(--jp-primary);
    font-weight: var(--jp-fw-semibold);
    text-decoration: underline;
    font-size: inherit;
}

.jp-chat-closed {
    margin: 1rem 0 0.25rem;
    padding: 0.75rem 1rem;
    border-radius: var(--jp-radius-lg);
    background: #fff;
    border: 1px dashed var(--jp-gray-300);
    text-align: center;
}
.jp-chat-closed-title {
    margin: 0;
    font-size: var(--jp-text-sm);
    font-weight: var(--jp-fw-semibold);
    color: var(--jp-gray-900);
}
.jp-chat-closed-text {
    margin: 0.25rem 0 0;
    font-size: var(--jp-text-xs);
    color: var(--jp-gray-600);
}

.jp-chat-empty {
    padding: 1.5rem 0.25rem;
}
.jp-chat-empty-title {
    margin: 0 0 0.25rem;
    font-size: var(--jp-text-md);
    font-weight: var(--jp-fw-bold);
    color: var(--jp-gray-900);
}
.jp-chat-empty-text {
    margin: 0 0 1rem;
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600);
}
.jp-chat-chips {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 0.5rem;
}
.jp-chat-chip {
    min-height: 44px;
    padding: 0.5rem 0.875rem;
    border: 1px solid var(--jp-gray-300);
    border-radius: var(--jp-radius-lg);
    background: #fff;
    color: var(--jp-gray-800);
    font-size: var(--jp-text-sm);
    text-align: left;
}
.jp-chat-chip:hover {
    border-color: var(--jp-primary);
    color: var(--jp-primary);
}

.jp-chat-history {
    margin-bottom: 0.75rem;
}
.jp-chat-history-toggle {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    width: 100%;
    min-height: 44px;
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--jp-border-color);
    border-radius: var(--jp-radius-md);
    background: #fff;
    color: var(--jp-gray-700);
    font-size: var(--jp-text-sm);
    font-weight: var(--jp-fw-semibold);
}
.jp-chat-history-list {
    list-style: none;
    margin: 0.375rem 0 0;
    padding: 0;
    border: 1px solid var(--jp-border-color);
    border-radius: var(--jp-radius-md);
    background: #fff;
}
.jp-chat-history-list li + li {
    border-top: 1px solid var(--jp-border-color);
}
.jp-chat-history-item {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    width: 100%;
    min-height: 44px;
    padding: 0.5rem 0.75rem;
    border: 0;
    background: none;
    text-align: left;
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-900);
}
.jp-chat-history-thread {
    padding: 0 0.75rem 0.75rem;
    max-height: 240px;
    overflow-y: auto;
}
.jp-chat-history-line {
    margin: 0 0 0.375rem;
    font-size: var(--jp-text-xs);
    color: var(--jp-gray-700);
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.jp-chat-skeleton {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    padding-top: 0.5rem;
}
.jp-chat-skeleton span {
    height: 40px;
    width: 65%;
    border-radius: var(--jp-radius-lg);
    background: var(--jp-gray-200);
    animation: jp-chat-pulse 1.2s ease-in-out infinite;
}
.jp-chat-skeleton .is-right {
    align-self: flex-end;
}
.jp-chat-skeleton .is-short {
    width: 40%;
}
@keyframes jp-chat-pulse {
    50% {
        opacity: 0.5;
    }
}
@media (prefers-reduced-motion: reduce) {
    .jp-chat-skeleton span {
        animation: none;
    }
}

.jp-chat-new-below {
    position: absolute;
    left: 50%;
    bottom: 8.5rem;
    transform: translateX(-50%);
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    min-height: 36px;
    padding: 0.35rem 0.9rem;
    border: 0;
    border-radius: var(--jp-radius-full);
    background: var(--jp-primary);
    color: #fff;
    font-size: var(--jp-text-xs);
    font-weight: var(--jp-fw-semibold);
    box-shadow: 0 4px 12px rgba(30, 58, 138, 0.25);
}

.jp-chat-composer {
    padding: 0.75rem 1rem calc(0.75rem + env(safe-area-inset-bottom));
    border-top: 1px solid var(--jp-border-color);
    background: #fff;
}
.jp-chat-attach {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
    padding: 0.25rem 0.25rem 0.25rem 0.75rem;
    border-radius: var(--jp-radius-md);
    background: var(--jp-primary-subtle);
    color: var(--jp-primary);
    font-size: var(--jp-text-xs);
}
.jp-chat-attach-text {
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.jp-chat-attach-remove {
    width: 32px;
    height: 32px;
    border: 0;
    background: none;
    color: inherit;
}
.jp-chat-error {
    margin: 0 0 0.5rem;
    font-size: var(--jp-text-xs);
    color: var(--jp-danger);
}
.jp-chat-guest-start {
    margin-bottom: 0.5rem;
}
.jp-chat-label {
    display: block;
    margin-bottom: 0.25rem;
    font-size: var(--jp-text-xs);
    font-weight: var(--jp-fw-semibold);
    color: var(--jp-gray-700);
}
.jp-chat-name {
    display: block;
    width: 100%;
    min-height: 44px;
    margin-bottom: 0.5rem;
    padding: 0.5rem 0.8rem;
    border: 1px solid var(--jp-gray-300);
    border-radius: var(--jp-radius-lg);
    font-size: 16px; /* di bawah 16px, Safari iOS men-zoom halaman saat input difokus */
}
.jp-chat-name:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 1px;
    border-color: transparent;
}
.jp-chat-login {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    min-height: 44px;
    margin: 0;
    font-size: var(--jp-text-xs);
    color: var(--jp-gray-600);
}
.jp-chat-login .jp-chat-link {
    min-height: 44px;
}
.jp-chat-input-row {
    display: flex;
    align-items: flex-end;
    gap: 0.5rem;
}
.jp-chat-input {
    flex: 1;
    min-height: 44px;
    max-height: 132px;
    padding: 0.6rem 0.8rem;
    border: 1px solid var(--jp-gray-300);
    border-radius: var(--jp-radius-lg);
    font-size: 16px; /* di bawah 16px, Safari iOS men-zoom halaman saat input difokus */
    line-height: 1.4;
    resize: none;
}
.jp-chat-input:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 1px;
    border-color: transparent;
}
.jp-chat-send {
    width: 44px;
    height: 44px;
    flex-shrink: 0;
    border: 0;
    border-radius: var(--jp-radius-lg);
    background: var(--jp-primary);
    color: #fff;
}
.jp-chat-send:disabled {
    background: var(--jp-gray-300);
    color: var(--jp-gray-600);
}
.jp-chat-send:focus-visible,
.jp-chat-chip:focus-visible,
.jp-chat-history-toggle:focus-visible,
.jp-chat-history-item:focus-visible,
.jp-chat-ref:focus-visible,
.jp-chat-new-below:focus-visible,
.jp-chat-attach-remove:focus-visible,
.jp-chat-link:focus-visible {
    outline: 2px solid var(--jp-primary);
    outline-offset: 2px;
}
.jp-chat-hint {
    display: flex;
    justify-content: space-between;
    margin: 0.375rem 0 0;
    font-size: 0.6875rem;
    color: var(--jp-gray-600);
}
@media (hover: none) {
    /* Di layar sentuh Enter membuat baris baru (keyboard HP tidak punya Shift+Enter). */
    .jp-chat-hint span:first-child {
        visibility: hidden;
    }
}

.jp-chat-guest {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    padding: 2rem 1.25rem;
}
.jp-chat-guest-icon {
    font-size: 2rem;
    color: var(--jp-primary);
}
.jp-chat-guest-title {
    margin: 0;
    font-size: var(--jp-text-md);
    font-weight: var(--jp-fw-bold);
    color: var(--jp-gray-900);
}
.jp-chat-guest-text {
    margin: 0 0 0.5rem;
    font-size: var(--jp-text-sm);
    color: var(--jp-gray-600);
}
</style>
