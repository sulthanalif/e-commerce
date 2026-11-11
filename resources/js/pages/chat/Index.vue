<script setup lang="ts">
import AlertDialog from '@/components/AlertDialog.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { usePolling } from '@/composables/usePolling';
import AppLayout from '@/layouts/AppLayout.vue';
import {
    type ChatHistoryItem,
    type ChatMessage,
    type ChatSession,
    dateTimeLabel,
    dayLabel,
    lastServerId,
    mergeMessages,
    startsNewDay,
    timeLabel,
} from '@/lib/chat';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { ArrowLeft, Ban, Lock, Package, Receipt, RotateCcw, Send, ShieldCheck, Trash2, UserRound } from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Chat Pelanggan', href: '/admin/chat' }];

type InboxItem = {
    id: string;
    customer_name: string;
    is_guest: boolean;
    status: 'open' | 'closed' | 'spam';
    awaiting_reply: boolean;
    deleted_at: string | null;
    deleted_by_name: string | null;
    admin_unread: number;
    last_message_at: string | null;
    last_message: { body: string; is_admin: boolean } | null;
};

type Customer = {
    name: string;
    email: string;
    since: string | null;
    orders: { id: string; order_number: string; status_label: string; grand_total: number; created_at: string | null }[];
} | null;

const page = usePage();
const isSales = computed(() => (page.props as any).auth?.roleName === 'sales');
const orderHref = (id: string) =>
    isSales.value ? route('sales-dashboard.orders.show', id) : route('transactions.orders.show', id);
const rupiah = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

// Supervisi atasan. Role mana yang dapat diatur dari form Hak Akses.
const perms = computed(() => ((page.props as any).auth?.permissions ?? {}) as Record<string, boolean>);
const canManage = computed(() => !!perms.value['chat-manage']);
const canDelete = computed(() => !!perms.value['chat-delete']);
const canRestore = computed(() => !!perms.value['chat-restore']);

// ─── Inbox ───────────────────────────────────────────────────

type Tab = 'open' | 'closed' | 'spam' | 'trashed';
const tab = ref<Tab>('open');
const tabLabel: Record<Tab, string> = { open: 'Terbuka', closed: 'Ditutup', spam: 'Spam', trashed: 'Terhapus' };
const tabs = computed<Tab[]>(() => (canManage.value ? ['open', 'closed', 'spam', 'trashed'] : ['open', 'closed']));
const awaitingOnly = ref(false);
const search = ref('');
const sessions = ref<InboxItem[]>([]);
const awaitingTotal = ref((page.props as any).chat?.count ?? 0);
const listLoading = ref(true);
const listError = ref(false);
const nextPage = ref<number | null>(null);
const loadingMore = ref(false);

const fetchInbox = async (pageNo = 1) => {
    const { data } = await axios.get('/admin/chat/inbox', {
        params: { status: tab.value, awaiting: awaitingOnly.value ? 1 : 0, q: search.value || undefined, page: pageNo },
    });
    awaitingTotal.value = data.awaiting;
    nextPage.value = data.sessions.next_page_url ? pageNo + 1 : null;
    return data.sessions.data as InboxItem[];
};

const reloadInbox = async () => {
    listLoading.value = true;
    listError.value = false;
    try {
        sessions.value = await fetchInbox();
    } catch {
        listError.value = true;
    } finally {
        listLoading.value = false;
    }
};

const loadMore = async () => {
    if (!nextPage.value) return;
    loadingMore.value = true;
    try {
        sessions.value = [...sessions.value, ...(await fetchInbox(nextPage.value))];
    } finally {
        loadingMore.value = false;
    }
};

// Poll inbox hanya menyegarkan halaman pertama; daftar yang sudah di-"muat lagi" dibiarkan.
const inboxPoll = usePolling(async () => {
    if (nextPage.value && sessions.value.length > 30) return false;
    sessions.value = await fetchInbox();
    return false;
}, 10_000);

let searchTimer: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(reloadInbox, 300);
});
watch([tab, awaitingOnly], () => {
    selected.value = [];
    reloadInbox();
});

// ─── Pilih banyak & aksi atasan ──────────────────────────────

type BulkAction = 'delete' | 'restore' | 'unspam';

/** Aksi yang tersedia per tab, sesuai permission. Tab Terbuka tidak punya aksi massal. */
const tabActions = computed<BulkAction[]>(() => {
    const list: BulkAction[] = [];
    if (tab.value === 'spam' && canRestore.value) list.push('unspam');
    if (tab.value === 'trashed' && canRestore.value) list.push('restore');
    if ((tab.value === 'closed' || tab.value === 'spam') && canDelete.value) list.push('delete');
    return list;
});
const selectable = computed(() => tabActions.value.length > 0);
const selected = ref<string[]>([]);
const allSelected = computed(() => sessions.value.length > 0 && selected.value.length === sessions.value.length);
const toggleSelect = (id: string, on: boolean) => {
    selected.value = on ? [...new Set([...selected.value, id])] : selected.value.filter((x) => x !== id);
};
const toggleAll = (on: boolean) => {
    selected.value = on ? sessions.value.map((s) => s.id) : [];
};

const actionMeta: Record<BulkAction, { label: string; done: string }> = {
    delete: { label: 'Hapus', done: 'dihapus' },
    restore: { label: 'Pulihkan', done: 'dipulihkan' },
    unspam: { label: 'Bukan spam', done: 'dikembalikan ke Ditutup' },
};

const pending = ref<{ action: BulkAction; ids: string[] } | null>(null);
const pendingOpen = computed({
    get: () => pending.value !== null,
    set: (v) => {
        if (!v) pending.value = null;
    },
});
const acting = ref(false);

const pendingTitle = computed(() => {
    if (!pending.value) return '';
    const n = pending.value.ids.length;
    const who = n === 1 ? (sessions.value.find((s) => s.id === pending.value!.ids[0])?.customer_name ?? session.value?.customer_name) : null;
    const target = who ? `chat ${who}` : `${n} chat`;
    return { delete: `Hapus ${target}?`, restore: `Pulihkan ${target}?`, unspam: `Tandai ${target} bukan spam?` }[pending.value.action];
});
const pendingDescription = computed(() => {
    switch (pending.value?.action) {
        case 'delete':
            return 'Chat pindah ke tab Terhapus dan hilang dari riwayat pelanggan. Masih bisa dipulihkan kapan saja dari tab itu.';
        case 'restore':
            return 'Chat kembali ke tab asalnya (Ditutup atau Spam) dan muncul lagi di riwayat pelanggan.';
        case 'unspam':
            return 'Chat pindah ke tab Ditutup. Blokir 24 jam untuk browser tamu ini dicabut, jadi tamu bisa chat lagi.';
        default:
            return '';
    }
});

const ask = (action: BulkAction, ids: string[]) => {
    if (ids.length) pending.value = { action, ids };
};

const runPending = async () => {
    if (!pending.value) return;
    const { action, ids } = pending.value;
    acting.value = true;
    try {
        const { data } = await axios.post('/admin/chat/bulk', { action, ids });
        const msg = `${data.done} chat ${actionMeta[action].done}.`;
        if (data.skipped > 0) toast.warning(`${msg} ${data.skipped} dilewati karena statusnya sudah berubah.`);
        else toast.success(msg);
        selected.value = [];
        if (selectedId.value && ids.includes(selectedId.value)) back();
        reloadInbox();
    } catch (e: any) {
        toast.error(
            e?.response?.status === 403
                ? 'Kamu tidak punya izin untuk aksi ini.'
                : (e?.response?.data?.message ?? 'Aksi gagal. Coba lagi.'),
        );
    } finally {
        acting.value = false;
        pending.value = null;
    }
};

// ─── Thread ──────────────────────────────────────────────────

const selectedId = ref<string | null>(null);
const session = ref<ChatSession | null>(null);
const messages = ref<ChatMessage[]>([]);
const customer = ref<Customer>(null);
const historyList = ref<ChatHistoryItem[]>([]);
const threadLoading = ref(false);
const threadError = ref(false);
const showInfo = ref(false);
const listEl = ref<HTMLElement | null>(null);

const draft = ref('');
const sendError = ref('');
const sending = ref(false);
const closeOpen = ref(false);
const closing = ref(false);
const spamOpen = ref(false);
const markingSpam = ref(false);

const scrollToBottom = async () => {
    await nextTick();
    if (listEl.value) listEl.value.scrollTop = listEl.value.scrollHeight;
};

const open = async (id: string) => {
    selectedId.value = id;
    threadPoll.stop();
    threadLoading.value = true;
    threadError.value = false;
    sendError.value = '';
    draft.value = '';
    window.history.replaceState(null, '', `?s=${id}`);
    try {
        const { data } = await axios.get(`/admin/chat/${id}`);
        if (selectedId.value !== id) return;
        session.value = data.session;
        messages.value = data.messages;
        customer.value = data.customer;
        historyList.value = data.history;
        // Membuka thread menandai pesan dibaca: titik unread di daftar ikut hilang.
        sessions.value = sessions.value.map((s) => (s.id === id ? { ...s, admin_unread: 0 } : s));
        await scrollToBottom();
        if (data.session.status === 'open') threadPoll.start();
    } catch {
        threadError.value = true;
    } finally {
        threadLoading.value = false;
    }
};

const threadPoll = usePolling(async () => {
    if (!session.value || session.value.status !== 'open') return false;
    const res = await axios.get(`/admin/chat/${session.value.id}/poll`, {
        params: { after: lastServerId(messages.value), v: session.value.version },
    });
    if (res.status === 204) return false;
    const atBottom = listEl.value ? listEl.value.scrollHeight - listEl.value.scrollTop - listEl.value.clientHeight < 80 : true;
    session.value = res.data.session;
    messages.value = mergeMessages(messages.value, res.data.messages);
    if (atBottom) await scrollToBottom();
    if (session.value?.status !== 'open') threadPoll.stop();
    return res.data.messages.length > 0;
});

const send = async () => {
    const body = draft.value.trim();
    if (!body || !session.value || sending.value) return;
    sending.value = true;
    sendError.value = '';
    try {
        const { data } = await axios.post(`/admin/chat/${session.value.id}/messages`, { body });
        draft.value = '';
        session.value = data.session;
        messages.value = mergeMessages(messages.value, [data.message]);
        sessions.value = sessions.value.map((s) =>
            s.id === data.session.id
                ? { ...s, awaiting_reply: false, last_message: { body, is_admin: true }, last_message_at: data.message.created_at }
                : s,
        );
        if (awaitingOnly.value) sessions.value = sessions.value.filter((s) => s.id !== data.session.id || s.awaiting_reply);
        await scrollToBottom();
        threadPoll.bump();
    } catch (e: any) {
        const status = e?.response?.status;
        sendError.value =
            status === 422
                ? (e.response.data?.message ?? 'Pesan tidak valid.')
                : status === 429
                  ? 'Terlalu banyak pesan dalam waktu singkat. Tunggu sebentar.'
                  : 'Balasan gagal terkirim. Teks masih tersimpan, coba kirim lagi.';
        if (status === 422 && e.response.data?.message?.includes('ditutup') && selectedId.value) open(selectedId.value);
    } finally {
        sending.value = false;
    }
};

const onKeydown = (e: KeyboardEvent) => {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
        e.preventDefault();
        send();
    }
};

const closeSession = async () => {
    if (!session.value) return;
    closing.value = true;
    try {
        const { data } = await axios.post(`/admin/chat/${session.value.id}/close`);
        session.value = data.session;
        threadPoll.stop();
        closeOpen.value = false;
        if (tab.value === 'open') sessions.value = sessions.value.filter((s) => s.id !== data.session.id);
        awaitingTotal.value = Math.max(0, awaitingTotal.value - 1);
        reloadInbox();
    } catch (e: any) {
        sendError.value = e?.response?.data?.message ?? 'Sesi gagal ditutup. Coba lagi.';
        closeOpen.value = false;
    } finally {
        closing.value = false;
    }
};

const markSpam = async () => {
    if (!session.value) return;
    markingSpam.value = true;
    try {
        await axios.post(`/admin/chat/${session.value.id}/spam`);
        spamOpen.value = false;
        back();
        reloadInbox();
    } catch (e: any) {
        sendError.value = e?.response?.data?.message ?? 'Gagal menandai spam. Coba lagi.';
        spamOpen.value = false;
    } finally {
        markingSpam.value = false;
    }
};

const back = () => {
    selectedId.value = null;
    session.value = null;
    threadPoll.stop();
    window.history.replaceState(null, '', window.location.pathname);
};

const showSender = (i: number) =>
    messages.value[i].is_admin && (i === 0 || !messages.value[i - 1].is_admin || messages.value[i - 1].sender_name !== messages.value[i].sender_name);

const isClosed = computed(() => !!session.value && session.value.status !== 'open');
const isTrashed = computed(() => !!session.value?.deleted_at);

/** Aksi atasan untuk thread yang sedang dibuka. */
const threadActions = computed<BulkAction[]>(() => {
    const s = session.value;
    if (!s || s.status === 'open') return [];
    const list: BulkAction[] = [];
    if (isTrashed.value) {
        if (canRestore.value) list.push('restore');
        return list;
    }
    if (s.status === 'spam' && canRestore.value) list.push('unspam');
    if (canDelete.value) list.push('delete');
    return list;
});
const actionIcon = { delete: Trash2, restore: RotateCcw, unspam: ShieldCheck };

onMounted(async () => {
    await reloadInbox();
    inboxPoll.start();
    const fromUrl = new URLSearchParams(window.location.search).get('s');
    if (fromUrl) open(fromUrl);
});
</script>

<template>
    <Head title="Chat Pelanggan" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-[calc(100dvh-5rem)] min-h-[480px] gap-0 overflow-hidden p-2 md:p-4">
            <div class="flex w-full overflow-hidden rounded-lg border bg-card">
                <!-- ── Daftar sesi ── -->
                <aside
                    class="flex w-full flex-col border-r md:w-80 md:shrink-0"
                    :class="selectedId ? 'hidden md:flex' : 'flex'"
                    aria-label="Daftar percakapan"
                >
                    <div class="space-y-3 border-b p-3">
                        <div class="grid grid-cols-2 gap-1 rounded-md bg-muted p-1" role="tablist">
                            <button
                                v-for="t in tabs"
                                :key="t"
                                type="button"
                                role="tab"
                                :aria-selected="tab === t"
                                class="min-h-11 rounded-sm text-sm font-medium md:min-h-9 transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                :class="tab === t ? 'bg-background text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'"
                                @click="tab = t"
                            >
                                {{ tabLabel[t] }}
                                <span
                                    v-if="t === 'open' && awaitingTotal > 0"
                                    class="ml-1 rounded-full bg-primary px-1.5 text-xs text-primary-foreground"
                                    >{{ awaitingTotal }}</span
                                >
                            </button>
                        </div>
                        <Input v-model="search" type="search" placeholder="Cari nama pelanggan" aria-label="Cari nama pelanggan" />
                        <label v-if="tab === 'open'" class="flex min-h-9 cursor-pointer items-center justify-between text-sm">
                            <span>Hanya yang belum dibalas</span>
                            <Switch v-model="awaitingOnly" />
                        </label>
                        <div v-if="selectable && sessions.length" class="flex min-h-9 flex-wrap items-center gap-2 text-sm">
                            <label class="flex min-h-11 cursor-pointer items-center gap-2 md:min-h-9">
                                <Checkbox :model-value="allSelected ? true : selected.length ? 'indeterminate' : false" aria-label="Pilih semua yang tampil" @update:model-value="(v) => toggleAll(!!v)" />
                                <span>{{ selected.length ? `${selected.length} dipilih` : 'Pilih semua' }}</span>
                            </label>
                            <div v-if="selected.length" class="ml-auto flex gap-1">
                                <Button
                                    v-for="a in tabActions"
                                    :key="a"
                                    size="sm"
                                    variant="outline"
                                    class="max-md:min-h-11"
                                    :class="{ 'text-destructive': a === 'delete' }"
                                    @click="ask(a, selected)"
                                >
                                    <component :is="actionIcon[a]" class="size-4" /> {{ actionMeta[a].label }}
                                </Button>
                            </div>
                        </div>
                    </div>

                    <div class="flex-1 overflow-y-auto">
                        <div v-if="listLoading" class="space-y-3 p-3" aria-label="Memuat daftar">
                            <Skeleton v-for="n in 5" :key="n" class="h-14 w-full" />
                        </div>
                        <div v-else-if="listError" class="p-6 text-center text-sm">
                            <p class="mb-3 text-muted-foreground">Daftar chat belum bisa dimuat.</p>
                            <Button size="sm" variant="outline" @click="reloadInbox">Muat ulang</Button>
                        </div>
                        <div v-else-if="!sessions.length" class="p-6 text-center text-sm text-muted-foreground">
                            <template v-if="search">Tidak ada pelanggan bernama "{{ search }}".</template>
                            <template v-else-if="tab === 'open' && awaitingOnly">Semua chat sudah dibalas.</template>
                            <template v-else-if="tab === 'open'">Belum ada chat yang terbuka. Chat baru dari pelanggan akan muncul di sini.</template>
                            <template v-else-if="tab === 'spam'">Tidak ada chat spam.</template>
                            <template v-else-if="tab === 'trashed'">Tempat sampah kosong.</template>
                            <template v-else>Belum ada sesi yang ditutup.</template>
                        </div>
                        <ul v-else>
                            <li v-for="s in sessions" :key="s.id" class="flex items-stretch border-b">
                                <label v-if="selectable" class="flex min-w-11 cursor-pointer items-center justify-center pl-1">
                                    <Checkbox
                                        :model-value="selected.includes(s.id)"
                                        :aria-label="`Pilih chat ${s.customer_name}`"
                                        @update:model-value="(v) => toggleSelect(s.id, !!v)"
                                    />
                                </label>
                                <button
                                    type="button"
                                    class="flex min-w-0 flex-1 items-start gap-3 py-3 pr-3 text-left transition-colors hover:bg-muted/60 focus-visible:bg-muted focus-visible:outline-none"
                                    :class="[selectable ? 'pl-1' : 'pl-3', { 'bg-muted': selectedId === s.id }]"
                                    :aria-current="selectedId === s.id ? 'true' : undefined"
                                    @click="open(s.id)"
                                >
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center justify-between gap-2">
                                            <span class="truncate text-sm" :class="s.admin_unread ? 'font-semibold' : 'font-medium'">
                                                {{ s.customer_name }}
                                                <span v-if="s.is_guest" class="ml-1 rounded border px-1 text-xs font-normal text-muted-foreground">Tamu</span>
                                            </span>
                                            <span v-if="s.last_message_at" class="shrink-0 text-xs text-muted-foreground">
                                                {{ dateTimeLabel(s.last_message_at) }}
                                            </span>
                                        </span>
                                        <span class="mt-0.5 flex items-center gap-2">
                                            <span class="line-clamp-1 flex-1 text-xs text-muted-foreground">
                                                <template v-if="s.last_message?.is_admin">Kamu: </template>{{ s.last_message?.body }}
                                            </span>
                                            <span
                                                v-if="s.admin_unread"
                                                class="shrink-0 rounded-full bg-primary px-1.5 text-xs font-semibold text-primary-foreground"
                                                :aria-label="`${s.admin_unread} pesan belum dibaca`"
                                                >{{ s.admin_unread }}</span
                                            >
                                            <span v-else-if="s.awaiting_reply" class="shrink-0 text-xs font-medium text-primary">Belum dibalas</span>
                                        </span>
                                        <span v-if="s.deleted_at" class="mt-0.5 block text-xs text-muted-foreground">
                                            Dihapus{{ s.deleted_by_name ? ` oleh ${s.deleted_by_name}` : '' }} · {{ dateTimeLabel(s.deleted_at) }}
                                        </span>
                                    </span>
                                </button>
                            </li>
                        </ul>
                        <div v-if="nextPage && !listLoading" class="p-3">
                            <Button variant="outline" size="sm" class="w-full" :disabled="loadingMore" @click="loadMore">
                                {{ loadingMore ? 'Memuat…' : 'Muat lebih banyak' }}
                            </Button>
                        </div>
                    </div>
                </aside>

                <!-- ── Thread ── -->
                <section class="min-w-0 flex-1 flex-col" :class="selectedId ? 'flex' : 'hidden md:flex'" aria-label="Isi percakapan">
                    <div v-if="!selectedId" class="m-auto max-w-xs p-6 text-center text-sm text-muted-foreground">
                        Pilih percakapan di sebelah kiri untuk membaca dan membalas.
                    </div>

                    <template v-else>
                        <header class="flex items-center gap-2 border-b px-3 py-2">
                            <Button variant="ghost" size="icon" class="size-11 md:hidden" aria-label="Kembali ke daftar" @click="back">
                                <ArrowLeft class="size-4" />
                            </Button>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ session?.customer_name ?? 'Memuat…' }}</p>
                                <p v-if="session" class="text-xs text-muted-foreground">
                                    <template v-if="isTrashed">
                                        Dihapus{{ session.deleted_by_name ? ` oleh ${session.deleted_by_name}` : '' }}
                                        {{ session.deleted_at ? `· ${dateTimeLabel(session.deleted_at)}` : '' }}
                                    </template>
                                    <template v-else-if="isClosed">
                                        {{ session.status === 'spam' ? 'Ditandai spam' : 'Ditutup' }}{{ session.closed_by_name ? ` oleh ${session.closed_by_name}` : '' }}
                                        {{ session.closed_at ? `· ${dateTimeLabel(session.closed_at)}` : '' }}
                                    </template>
                                    <template v-else>Sesi dimulai {{ session.created_at ? dateTimeLabel(session.created_at) : '' }}</template>
                                </p>
                            </div>
                            <Button variant="outline" size="sm" class="max-md:min-h-11 xl:hidden" :aria-expanded="showInfo" @click="showInfo = !showInfo">
                                <UserRound class="size-4" /> Info
                            </Button>
                            <Button v-if="session && !isClosed" variant="outline" size="sm" class="max-md:min-h-11" title="Tutup sesi" @click="closeOpen = true">
                                <Lock class="size-4" /> <span :class="{ 'max-sm:sr-only': session.is_guest }">Tutup sesi</span>
                            </Button>
                            <Button
                                v-if="session?.is_guest && !isClosed"
                                variant="outline"
                                size="sm"
                                class="text-destructive max-md:min-h-11"
                                title="Tandai spam"
                                @click="spamOpen = true"
                            >
                                <Ban class="size-4" /> <span class="max-sm:sr-only">Spam</span>
                            </Button>
                            <Button
                                v-for="a in threadActions"
                                :key="a"
                                variant="outline"
                                size="sm"
                                class="max-md:min-h-11"
                                :class="{ 'text-destructive': a === 'delete' }"
                                @click="ask(a, [session!.id])"
                            >
                                <component :is="actionIcon[a]" class="size-4" /> <span class="max-sm:sr-only">{{ actionMeta[a].label }}</span>
                            </Button>
                        </header>

                        <div class="flex min-h-0 flex-1">
                            <div class="flex min-w-0 flex-1 flex-col">
                                <!-- Info pelanggan versi layar sempit -->
                                <div v-if="showInfo" class="border-b bg-muted/40 p-3 text-sm xl:hidden">
                                    <template v-if="customer">
                                        <p class="font-medium">{{ customer.email }}</p>
                                        <ul class="mt-2 space-y-1">
                                            <li v-for="o in customer.orders" :key="o.id">
                                                <Link :href="orderHref(o.id)" class="text-primary underline-offset-2 hover:underline">#{{ o.order_number }}</Link>
                                                · {{ o.status_label }} · {{ rupiah(o.grand_total) }}
                                            </li>
                                            <li v-if="!customer.orders.length" class="text-muted-foreground">Belum pernah memesan.</li>
                                        </ul>
                                    </template>
                                    <p v-else-if="session?.is_guest" class="text-muted-foreground">Tamu tanpa akun. Balasanmu terbaca saat tamu membuka chat lagi di browser yang sama.</p>
                                    <p v-else class="text-muted-foreground">Akun pelanggan ini sudah dihapus.</p>
                                </div>

                                <div ref="listEl" class="flex-1 overflow-y-auto bg-muted/30 p-4" role="log" aria-live="polite">
                                    <div v-if="threadLoading && !messages.length" class="space-y-3">
                                        <Skeleton class="h-10 w-2/3" />
                                        <Skeleton class="ml-auto h-10 w-1/2" />
                                        <Skeleton class="h-10 w-1/3" />
                                    </div>
                                    <div v-else-if="threadError" class="py-10 text-center text-sm">
                                        <p class="mb-3 text-muted-foreground">Percakapan belum bisa dimuat.</p>
                                        <Button size="sm" variant="outline" @click="open(selectedId!)">Muat ulang</Button>
                                    </div>
                                    <template v-else>
                                        <template v-for="(m, i) in messages" :key="m.id">
                                            <p v-if="startsNewDay(messages, i)" class="my-3 text-center text-xs font-medium text-muted-foreground">
                                                {{ dayLabel(m.created_at) }}
                                            </p>
                                            <div class="mb-2 flex flex-col" :class="m.is_admin ? 'items-end' : 'items-start'">
                                                <span v-if="showSender(i)" class="mr-1 mb-0.5 text-xs font-medium text-muted-foreground">
                                                    {{ m.sender_name }}
                                                </span>
                                                <div
                                                    class="max-w-[80%] rounded-lg px-3 py-2 text-sm"
                                                    :class="m.is_admin ? 'rounded-br-sm bg-primary text-primary-foreground' : 'rounded-bl-sm border bg-background'"
                                                >
                                                    <a
                                                        v-if="m.ref"
                                                        :href="m.ref.url"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="mb-1.5 flex items-center gap-2 rounded-md border bg-background p-1.5 text-foreground hover:border-primary"
                                                    >
                                                        <img v-if="m.ref.image" :src="m.ref.image" alt="" class="size-9 rounded object-cover" />
                                                        <component :is="m.ref.type === 'order' ? Receipt : Package" v-else class="size-5 text-primary" />
                                                        <span class="min-w-0">
                                                            <span class="line-clamp-2 block text-xs font-medium">{{ m.ref.title }}</span>
                                                            <span v-if="m.ref.subtitle" class="block text-xs text-muted-foreground">{{ m.ref.subtitle }}</span>
                                                        </span>
                                                    </a>
                                                    <p class="break-words whitespace-pre-wrap">{{ m.body }}</p>
                                                </div>
                                                <span class="mt-0.5 text-[11px] text-muted-foreground">{{ timeLabel(m.created_at) }}</span>
                                            </div>
                                        </template>
                                        <p v-if="isClosed" class="mt-4 rounded-md border border-dashed bg-background p-3 text-center text-xs text-muted-foreground">
                                            <template v-if="isTrashed">Chat ini ada di tempat sampah. Pelanggan tidak melihatnya di riwayat mereka.</template>
                                            <template v-else-if="session?.status === 'spam'">Chat ini ditandai spam dan tidak tampil di inbox staf lain.</template>
                                            <template v-else>Sesi ini sudah ditutup. Kalau pelanggan menulis lagi, sesi baru akan muncul di tab Terbuka.</template>
                                        </p>
                                    </template>
                                </div>

                                <form v-if="session && !isClosed" class="border-t p-3" @submit.prevent="send">
                                    <p v-if="sendError" class="mb-2 text-xs text-destructive" role="alert">{{ sendError }}</p>
                                    <p v-if="threadPoll.failing.value" class="mb-2 text-xs text-muted-foreground" role="status">
                                        Koneksi terputus, mencoba lagi…
                                    </p>
                                    <div class="flex items-end gap-2">
                                        <label for="adminChatInput" class="sr-only">Tulis balasan</label>
                                        <Textarea
                                            id="adminChatInput"
                                            v-model="draft"
                                            rows="2"
                                            maxlength="2000"
                                            placeholder="Tulis balasan…"
                                            title="Enter untuk kirim, Shift+Enter untuk baris baru"
                                            class="max-h-40 min-h-11 resize-none"
                                            @keydown="onKeydown"
                                        />
                                        <Button type="submit" size="icon" class="size-11 shrink-0" :disabled="!draft.trim() || sending" aria-label="Kirim balasan">
                                            <Send class="size-4" />
                                        </Button>
                                    </div>
                                </form>
                                <p v-else-if="session" class="border-t p-3 text-center text-xs text-muted-foreground">
                                    Sesi sudah ditutup, balasan tidak bisa dikirim.
                                </p>
                            </div>

                            <!-- Info pelanggan versi layar lebar -->
                            <aside class="hidden w-72 shrink-0 overflow-y-auto border-l p-4 text-sm xl:block" aria-label="Info pelanggan">
                                <template v-if="customer">
                                    <p class="font-semibold">{{ customer.name }}</p>
                                    <p class="text-muted-foreground">{{ customer.email }}</p>
                                    <p v-if="customer.since" class="text-xs text-muted-foreground">
                                        Bergabung {{ new Date(customer.since).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }) }}
                                    </p>

                                    <h3 class="mt-5 mb-2 text-xs font-semibold text-muted-foreground">Pesanan terakhir</h3>
                                    <ul class="space-y-2">
                                        <li v-for="o in customer.orders" :key="o.id">
                                            <Link :href="orderHref(o.id)" class="block rounded-md border p-2 hover:border-primary">
                                                <span class="block font-medium">#{{ o.order_number }}</span>
                                                <span class="block text-xs text-muted-foreground">{{ o.status_label }} · {{ rupiah(o.grand_total) }}</span>
                                            </Link>
                                        </li>
                                        <li v-if="!customer.orders.length" class="text-muted-foreground">Belum pernah memesan.</li>
                                    </ul>
                                </template>
                                <p v-else-if="session?.is_guest" class="text-muted-foreground">Tamu tanpa akun. Balasanmu terbaca saat tamu membuka chat lagi di browser yang sama.</p>
                                <p v-else-if="!threadLoading" class="text-muted-foreground">Akun pelanggan ini sudah dihapus. Riwayat chat tetap tersimpan.</p>

                                <template v-if="historyList.length">
                                    <h3 class="mt-5 mb-2 text-xs font-semibold text-muted-foreground">Sesi lain pelanggan ini</h3>
                                    <ul class="space-y-1">
                                        <li v-for="h in historyList" :key="h.id">
                                            <button
                                                type="button"
                                                class="w-full rounded-md px-2 py-1.5 text-left hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                                @click="open(h.id)"
                                            >
                                                <span class="block text-xs font-medium">{{ h.created_at ? dateTimeLabel(h.created_at) : '' }}</span>
                                                <span class="block text-xs text-muted-foreground">
                                                    {{ h.messages_count }} pesan{{ h.closed_by_name ? ` · ditutup ${h.closed_by_name}` : '' }}
                                                </span>
                                            </button>
                                        </li>
                                    </ul>
                                </template>
                            </aside>
                        </div>
                    </template>
                </section>
            </div>
        </div>

        <AlertDialog
            v-model:open="closeOpen"
            title="Tutup sesi chat ini?"
            :description="`Percakapan dengan ${session?.customer_name ?? 'pelanggan'} akan jadi read-only. Riwayatnya tetap tersimpan, dan kalau pelanggan menulis lagi, sesi baru akan dibuat.`"
            confirm-text="Tutup sesi"
            :is-loading="closing"
            @confirm="closeSession"
        />
        <AlertDialog
            v-model:open="spamOpen"
            title="Tandai chat ini sebagai spam?"
            :description="`Percakapan dengan ${session?.customer_name ?? 'tamu'} hilang dari inbox. Browser dan jaringan tamu ini tidak bisa chat selama 24 jam, termasuk tamu lain di jaringan yang sama.`"
            confirm-text="Tandai spam"
            :is-loading="markingSpam"
            @confirm="markSpam"
        />
        <AlertDialog
            v-model:open="pendingOpen"
            :title="pendingTitle"
            :description="pendingDescription"
            :confirm-text="pending ? actionMeta[pending.action].label : ''"
            :variant="pending?.action === 'delete' ? 'destructive' : 'default'"
            :is-loading="acting"
            @confirm="runPending"
        />
    </AppLayout>
</template>
