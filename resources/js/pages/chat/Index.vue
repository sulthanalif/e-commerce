<script setup lang="ts">
import AlertDialog from '@/components/AlertDialog.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import {
    getNotificationPermission,
    notifyIncomingChat,
    playNotificationChime,
    registerServiceWorkerAndPush,
    requestNotificationPermission,
    showTestNotification,
} from '@/lib/chatNotification';
import { useChatRealtime } from '@/composables/useChatRealtime';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertCircle,
    AlertTriangle,
    ArrowLeft,
    ArrowRightLeft,
    Ban,
    Bell,
    BellOff,
    CheckCircle2,
    Clock,
    HelpCircle,
    Loader2,
    Lock,
    LogOut,
    Package,
    Receipt,
    RotateCcw,
    Search,
    Send,
    Settings,
    ShieldCheck,
    Trash2,
    UserCheck,
    UserPlus,
    UserRound,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Chat Pelanggan', href: '/admin/chat' }];

const props = defineProps<{
    pusher?: { enabled: boolean; key: string; cluster?: string };
    vapidPublicKey?: string;
    staffList?: { id: string; name: string; email: string }[];
    canManage?: boolean;
}>();

const { isPusherActive, listenInbox } = useChatRealtime(props.pusher);

type InboxItem = {
    id: string;
    customer_name: string;
    is_guest: boolean;
    status: 'open' | 'closed' | 'spam';
    assigned_to?: string | null;
    assigned_to_name?: string | null;
    assigned_at?: string | null;
    is_mine?: boolean;
    close_reason?: string | null;
    close_reason_label?: string | null;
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
    chat_blocked?: boolean;
    spam_count?: number;
    orders: { id: string; order_number: string; status_label: string; grand_total: number; created_at: string | null }[];
} | null;

const page = usePage();
const isSales = computed(() => (page.props as any).auth?.roleName === 'sales');
const currentUserId = computed(() => (page.props as any).auth?.user?.id as string | undefined);
const orderHref = (id: string) =>
    isSales.value ? route('sales-dashboard.orders.show', id) : route('transactions.orders.show', id);
const rupiah = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

// Supervisi atasan. Role mana yang dapat diatur dari form Hak Akses.
const perms = computed(() => ((page.props as any).auth?.permissions ?? {}) as Record<string, boolean>);
const canManage = computed(() => !!perms.value['chat-manage']);
const canDelete = computed(() => !!perms.value['chat-delete']);
const canRestore = computed(() => !!perms.value['chat-restore']);
const canBlock = computed(() => !!perms.value['chat-block']);
const canForceDelete = computed(() => !!perms.value['chat-force-delete']);

// ─── Inbox & Potting ──────────────────────────────────────────

type Tab = 'open' | 'closed' | 'spam' | 'trashed';
const tab = ref<Tab>('open');
const tabLabel: Record<Tab, string> = { open: 'Terbuka', closed: 'Ditutup', spam: 'Spam', trashed: 'Terhapus' };
const tabs = computed<Tab[]>(() => (canManage.value ? ['open', 'closed', 'spam', 'trashed'] : ['open', 'closed']));

type Scope = 'mine' | 'unassigned' | 'all' | 'staff';
const scope = ref<Scope>(canManage.value ? 'all' : 'mine');
const selectedFilterStaff = ref<string>('');
const counts = ref({ total: 0, unassigned: 0, mine: 0 });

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
        params: {
            status: tab.value,
            awaiting: awaitingOnly.value ? 1 : 0,
            q: search.value || undefined,
            scope: tab.value === 'open' ? scope.value : undefined,
            staff_id: tab.value === 'open' && scope.value === 'staff' ? selectedFilterStaff.value || undefined : undefined,
            page: pageNo,
        },
    });
    awaitingTotal.value = data.awaiting;
    if (data.counts) {
        counts.value = data.counts;
    }
    nextPage.value = data.sessions.next_page_url ? pageNo + 1 : null;
    return data.sessions.data as InboxItem[];
};

const notifPermission = ref<NotificationPermission | 'unsupported'>('default');

onMounted(() => {
    notifPermission.value = getNotificationPermission();

    if (notifPermission.value === 'granted' && props.vapidPublicKey) {
        registerServiceWorkerAndPush(props.vapidPublicKey);
    }

    listenInbox((payload: any) => {
        const isCurrentThread = selectedId.value === payload.sessionId;
        const isViewing = isCurrentThread && !document.hidden && document.hasFocus();

        // 1. Jika thread sedang dibuka, langsung masukkan pesan ke percakapan.
        if (isCurrentThread) {
            const atBottom = listEl.value
                ? listEl.value.scrollHeight - listEl.value.scrollTop - listEl.value.clientHeight < 80
                : true;
            messages.value = mergeMessages(messages.value, [payload.message]);
            if (session.value && payload.assignedTo !== undefined) {
                session.value = {
                    ...session.value,
                    assigned_to: payload.assignedTo,
                    assigned_to_name: payload.assignedName,
                    is_mine: currentUserId.value ? payload.assignedTo === currentUserId.value : false,
                };
            }
            if (atBottom) scrollToBottom();
        }

        // 2. Update daftar kotak masuk secara instan + geser ke paling atas.
        const idx = sessions.value.findIndex((x) => x.id === payload.sessionId);
        if (idx !== -1) {
            const s = sessions.value[idx];
            s.last_message = payload.message;
            s.last_message_at = payload.message.created_at;
            s.admin_unread = isViewing ? 0 : payload.adminUnread;
            s.awaiting_reply = payload.awaitingReply;
            if (payload.assignedTo !== undefined) {
                s.assigned_to = payload.assignedTo;
                s.assigned_to_name = payload.assignedName;
                s.is_mine = currentUserId.value ? payload.assignedTo === currentUserId.value : false;
            }
            if (tab.value === 'open' && idx > 0) {
                sessions.value.splice(idx, 1);
                sessions.value.unshift(s);
            }
        }

        // 3. Sinkronkan badge counter (Terbuka, Semua, Chat Saya, Antrean) & sesi baru tanpa flicker skeleton.
        refreshInbox();

        // 4. Notifikasi (chime / pop-up) hanya untuk pesan pelanggan yang relevan dengan staf ini.
        if (!payload.isAdmin) {
            const isAssignedToOther = payload.assignedTo && payload.assignedTo !== currentUserId.value && !canManage.value;
            if (!isAssignedToOther) {
                if (isViewing) {
                    playNotificationChime();
                } else {
                    notifyIncomingChat({
                        customerName: payload.customerName,
                        body: payload.message.body,
                        sessionId: payload.sessionId,
                        onClick: () => open(payload.sessionId),
                    });
                }
            }
        }
    });
});

const handleNotifToggle = async () => {
    if (notifPermission.value !== 'granted') {
        const res = await requestNotificationPermission();
        notifPermission.value = res;
        if (res === 'granted') {
            if (props.vapidPublicKey) {
                await registerServiceWorkerAndPush(props.vapidPublicKey);
            }
            await showTestNotification(
                'Notifikasi Chat Jaya PC Aktif',
                'Anda akan menerima notifikasi suara dan pop-up saat ada pesan baru dari pelanggan.',
            );
            toast.success('Notifikasi desktop & suara berhasil diaktifkan!');
        } else if (res === 'denied') {
            toast.error('Notifikasi diblokir browser. Izinkan notifikasi di pengaturan browser Anda.');
        }
    } else {
        await showTestNotification(
            'Uji Coba Notifikasi — Jaya PC Jakarta',
            'Notifikasi pop-up desktop dan denting suara Anda berfungsi normal.',
        );
        if (props.vapidPublicKey) {
            registerServiceWorkerAndPush(props.vapidPublicKey);
        }
        toast.info('Notifikasi desktop aktif. Pop-up & denting suara telah diuji.');
    }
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

/** Refresh diam-diam tanpa skeleton agar daftar & badge selalu sinkron saat ada event realtime. */
let inboxRefreshTimer: ReturnType<typeof setTimeout> | undefined;
const refreshInbox = () => {
    if (nextPage.value && sessions.value.length > 30) return;
    clearTimeout(inboxRefreshTimer);
    inboxRefreshTimer = setTimeout(async () => {
        try {
            const fresh = await fetchInbox();
            const viewingId = !document.hidden && document.hasFocus() ? selectedId.value : null;
            sessions.value = viewingId
                ? fresh.map((item) => (item.id === viewingId ? { ...item, admin_unread: 0 } : item))
                : fresh;
        } catch {
            // Biarkan daftar terakhir tetap tampil
        }
    }, 150);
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
const inboxPoll = usePolling(
    async () => {
        if (nextPage.value && sessions.value.length > 30) return false;
        const oldSessions = sessions.value;
        const newSessions = await fetchInbox();

        // Cek pesan baru masuk untuk membunyikan denting & notifikasi desktop
        if (tab.value === 'open' && oldSessions.length > 0) {
            for (const s of newSessions) {
                const old = oldSessions.find((x) => x.id === s.id);
                const isBrandNew = !old && s.awaiting_reply;
                const hasNewIncoming = old && s.admin_unread > old.admin_unread;
                const isCurrentlyViewing = selectedId.value === s.id && !document.hidden && document.hasFocus();

                if ((isBrandNew || hasNewIncoming) && !isCurrentlyViewing) {
                    notifyIncomingChat({
                        customerName: s.customer_name,
                        body: s.last_message?.body ?? 'Mengirim pesan baru.',
                        sessionId: s.id,
                        onClick: () => open(s.id),
                    });
                    break;
                }
            }
        }

        sessions.value = newSessions;
        return false;
    },
    10_000,
    15_000,
);

let searchTimer: ReturnType<typeof setTimeout> | undefined;
watch(search, () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(reloadInbox, 300);
});
watch([tab, awaitingOnly, scope, selectedFilterStaff], () => {
    selected.value = [];
    reloadInbox();
});

// ─── Pilih banyak & aksi atasan ──────────────────────────────

type BulkAction = 'delete' | 'restore' | 'unspam' | 'forceDelete';

/** Aksi yang tersedia per tab, sesuai permission. Tab Terbuka tidak punya aksi massal. */
const tabActions = computed<BulkAction[]>(() => {
    const list: BulkAction[] = [];
    if (tab.value === 'spam' && canRestore.value) list.push('unspam');
    if (tab.value === 'trashed') {
        if (canRestore.value) list.push('restore');
        if (canForceDelete.value) list.push('forceDelete');
    }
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
    forceDelete: { label: 'Hapus Permanen', done: 'dihapus permanen' },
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
    return {
        delete: `Hapus ${target}?`,
        restore: `Pulihkan ${target}?`,
        unspam: `Tandai ${target} bukan spam?`,
        forceDelete: `Hapus permanen ${target}?`,
    }[pending.value.action];
});
const pendingDescription = computed(() => {
    switch (pending.value?.action) {
        case 'delete':
            return 'Chat pindah ke tab Terhapus dan hilang dari riwayat pelanggan. Masih bisa dipulihkan kapan saja dari tab itu.';
        case 'restore':
            return 'Chat kembali ke tab asalnya (Ditutup atau Spam) dan muncul lagi di riwayat pelanggan.';
        case 'unspam':
            return 'Chat pindah ke tab Ditutup. Blokir 24 jam untuk browser tamu ini dicabut, jadi tamu bisa chat lagi.';
        case 'forceDelete':
            return 'Chat beserta seluruh riwayat pesan akan dihapus permanen dari basis data dan tidak dapat dipulihkan kembali.';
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

type CloseReason = 'resolved' | 'unresponsive' | 'trolling' | 'spam' | 'other';
const closeReason = ref<CloseReason>('resolved');
const blockSender = ref(false);

const closeReasons = [
    {
        value: 'resolved' as const,
        label: 'Selesai / Terjawab',
        description: 'Pertanyaan atau kendala pelanggan sudah terselesaikan dengan baik.',
        icon: CheckCircle2,
        iconClass: 'text-emerald-600',
    },
    {
        value: 'unresponsive' as const,
        label: 'Tidak merespons',
        description: 'Pelanggan tidak membalas lagi setelah ditunggu staf admin.',
        icon: Clock,
        iconClass: 'text-muted-foreground',
    },
    {
        value: 'trolling' as const,
        label: 'Iseng / Trolling',
        description: 'Pesan main-main, tidak serius, atau mengganggu operasional staf.',
        icon: AlertTriangle,
        iconClass: 'text-amber-600',
    },
    {
        value: 'spam' as const,
        label: 'Spam / Iklan',
        description: 'Pesan promosi liar, link mencurigakan, atau bot spam.',
        icon: Ban,
        iconClass: 'text-destructive',
    },
    {
        value: 'other' as const,
        label: 'Lainnya',
        description: 'Alasan penutupan sesi lainnya.',
        icon: HelpCircle,
        iconClass: 'text-muted-foreground',
    },
];

const reasonBadgeClass = (reason?: string | null) => {
    switch (reason) {
        case 'trolling':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        case 'spam':
            return 'bg-red-50 text-red-700 border-red-200';
        case 'unresponsive':
            return 'bg-slate-50 text-slate-600 border-slate-200';
        case 'resolved':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        default:
            return 'bg-slate-50 text-slate-600 border-slate-200';
    }
};

watch(closeReason, (val) => {
    if (canBlock.value && (val === 'spam' || val === 'trolling')) {
        blockSender.value = true;
    } else {
        blockSender.value = false;
    }
});

const openCloseModal = (reason: CloseReason = 'resolved') => {
    closeReason.value = reason;
    blockSender.value = canBlock.value && (reason === 'spam' || reason === 'trolling');
    closeOpen.value = true;
};

// ─── Sistem Potting (Klaim, Lepas, Alihkan) ────────────────────

const claiming = ref(false);
const releasing = ref(false);
const reassigning = ref(false);
const assignOpen = ref(false);
const targetStaffId = ref('');

const isLockedByOther = computed(() => {
    if (!session.value || session.value.status !== 'open') return false;
    if (!session.value.assigned_to) return false;
    if (session.value.is_mine) return false;
    if (canManage.value) return false;
    return true;
});

const claimChat = async () => {
    if (!session.value || claiming.value) return;
    claiming.value = true;
    try {
        const { data } = await axios.post(`/admin/chat/${session.value.id}/claim`);
        session.value = data.session;
        toast.success('Chat berhasil diambil.');
        reloadInbox();
    } catch (e: any) {
        toast.error(e?.response?.data?.message ?? 'Gagal mengambil chat.');
    } finally {
        claiming.value = false;
    }
};

const releaseChat = async () => {
    if (!session.value || releasing.value) return;
    releasing.value = true;
    try {
        const { data } = await axios.post(`/admin/chat/${session.value.id}/release`);
        session.value = data.session;
        toast.success('Chat dikembalikan ke antrean.');
        reloadInbox();
    } catch (e: any) {
        toast.error(e?.response?.data?.message ?? 'Gagal melepas chat.');
    } finally {
        releasing.value = false;
    }
};

const openAssignDialog = () => {
    targetStaffId.value = session.value?.assigned_to || '';
    assignOpen.value = true;
};

const assignChat = async () => {
    if (!session.value || !targetStaffId.value || reassigning.value) return;
    reassigning.value = true;
    try {
        const { data } = await axios.post(`/admin/chat/${session.value.id}/assign`, {
            staff_id: targetStaffId.value,
        });
        session.value = data.session;
        assignOpen.value = false;
        toast.success('Chat berhasil dialihkan.');
        reloadInbox();
    } catch (e: any) {
        toast.error(e?.response?.data?.message ?? 'Gagal mengalihkan chat.');
    } finally {
        reassigning.value = false;
    }
};

// ─── Rekomendasi Produk ──────────────────────────────────────

type ProductSearchItem = {
    id: string;
    name: string;
    price: number;
    price_label: string;
    stock: number;
    image?: string | null;
};

const pickerOpen = ref(false);
const productQuery = ref('');
const productList = ref<ProductSearchItem[]>([]);
const searchingProducts = ref(false);
const pendingProduct = ref<ProductSearchItem | null>(null);
let productSearchTimer: ReturnType<typeof setTimeout> | null = null;

const fetchProducts = async (q: string = '') => {
    searchingProducts.value = true;
    try {
        const { data } = await axios.get('/admin/chat/products', { params: { q } });
        productList.value = data.products ?? [];
    } catch {
        productList.value = [];
    } finally {
        searchingProducts.value = false;
    }
};

const openProductPicker = () => {
    pickerOpen.value = true;
    productQuery.value = '';
    fetchProducts('');
};

const onSearchInput = () => {
    if (productSearchTimer) clearTimeout(productSearchTimer);
    productSearchTimer = setTimeout(() => {
        fetchProducts(productQuery.value.trim());
    }, 250);
};

const selectProduct = (p: ProductSearchItem) => {
    pendingProduct.value = p;
    pickerOpen.value = false;
};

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
    pendingProduct.value = null;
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
        if (data.session.status === 'open' && !isPusherActive.value) threadPoll.start();
    } catch {
        threadError.value = true;
    } finally {
        threadLoading.value = false;
    }
};

const threadPoll = usePolling(
    async () => {
        if (!session.value || session.value.status !== 'open') return false;
        const res = await axios.get(`/admin/chat/${session.value.id}/poll`, {
            params: { after: lastServerId(messages.value), v: session.value.version },
        });
        if (res.status === 204) return false;
        const atBottom = listEl.value ? listEl.value.scrollHeight - listEl.value.scrollTop - listEl.value.clientHeight < 80 : true;
        session.value = res.data.session;

        // Cek jika ada pesan baru dari pelanggan saat admin sedang tidak fokus di tab
        const incoming = (res.data.messages as ChatMessage[]).filter((m) => !m.is_admin);
        if (incoming.length > 0 && (document.hidden || !document.hasFocus())) {
            const lastMsg = incoming[incoming.length - 1];
            notifyIncomingChat({
                customerName: session.value.customer_name,
                body: lastMsg.body,
                sessionId: session.value.id,
                onClick: () => {
                    if (selectedId.value !== session.value?.id) {
                        open(session.value!.id);
                    }
                },
            });
        }

        messages.value = mergeMessages(messages.value, res.data.messages);
        if (atBottom) await scrollToBottom();
        if (session.value?.status !== 'open') threadPoll.stop();
        return res.data.messages.length > 0;
    },
    undefined,
    10_000,
);

watch(
    isPusherActive,
    (active) => {
        if (active) {
            inboxPoll.stop();
            threadPoll.stop();
        } else {
            inboxPoll.start();
            if (session.value?.status === 'open') {
                threadPoll.start();
            }
        }
    },
    { immediate: true },
);

const send = async () => {
    const text = draft.value.trim();
    const productRef = pendingProduct.value ? { type: 'product', id: pendingProduct.value.id } : null;
    if ((!text && !productRef) || !session.value || sending.value) return;
    sending.value = true;
    sendError.value = '';
    const body = text || `Rekomendasi produk: ${pendingProduct.value?.name}`;
    try {
        const { data } = await axios.post(`/admin/chat/${session.value.id}/messages`, {
            body,
            ref: productRef,
        });
        draft.value = '';
        pendingProduct.value = null;
        session.value = data.session;
        messages.value = mergeMessages(messages.value, [data.message]);
        sessions.value = sessions.value.map((s) =>
            s.id === data.session.id
                ? {
                      ...s,
                      awaiting_reply: false,
                      admin_unread: 0,
                      assigned_to: data.session.assigned_to,
                      assigned_to_name: data.session.assigned_to_name,
                      is_mine: data.session.is_mine,
                      last_message: { body, is_admin: true },
                      last_message_at: data.message.created_at,
                  }
                : s,
        );
        if (awaitingOnly.value) sessions.value = sessions.value.filter((s) => s.id !== data.session.id || s.awaiting_reply);
        await scrollToBottom();
        refreshInbox();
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
        const { data } = await axios.post(`/admin/chat/${session.value.id}/close`, {
            reason: closeReason.value,
            block: blockSender.value,
        });
        session.value = data.session;
        threadPoll.stop();
        closeOpen.value = false;
        toast.success(
            data.session.status === 'spam'
                ? 'Chat ditutup dan dipindahkan ke tab Spam.'
                : 'Sesi chat berhasil ditutup.'
        );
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
    pendingProduct.value = null;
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
        if (canForceDelete.value) list.push('forceDelete');
        return list;
    }
    if (s.status === 'spam' && canRestore.value) list.push('unspam');
    if (canDelete.value) list.push('delete');
    return list;
});
const actionIcon = { delete: Trash2, restore: RotateCcw, unspam: ShieldCheck, forceDelete: Trash2 };

onMounted(async () => {
    await reloadInbox();
    if (!isPusherActive.value) inboxPoll.start();
    const fromUrl = new URLSearchParams(window.location.search).get('s') || new URLSearchParams(window.location.search).get('session');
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
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5">
                                <span class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Kotak Masuk</span>
                                <span
                                    v-if="isPusherActive"
                                    class="inline-flex items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-medium text-emerald-700"
                                    title="Pusher WebSocket Terhubung (Real-time)"
                                >
                                    <span class="size-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    Live
                                </span>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600"
                                    title="Mode Polling Standar Aktif"
                                >
                                    Polling
                                </span>
                            </div>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                                    :class="notifPermission === 'granted' ? 'bg-primary/10 text-primary hover:bg-primary/15' : 'bg-muted text-muted-foreground hover:bg-muted/80 hover:text-foreground'"
                                    :title="notifPermission === 'granted' ? 'Notifikasi Desktop & Suara Aktif (Klik untuk test nada)' : 'Aktifkan Notifikasi Desktop & Suara'"
                                    @click="handleNotifToggle"
                                >
                                    <component :is="notifPermission === 'granted' ? Bell : BellOff" class="size-3" />
                                    <span>{{ notifPermission === 'granted' ? 'Notif Aktif' : 'Aktifkan Notif' }}</span>
                                </button>
                                <Link
                                    v-if="perms['setting-notification']"
                                    :href="route('admin-settings.notification.index')"
                                    class="inline-flex size-6 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                                    title="Setelan Notifikasi & Pusher"
                                >
                                    <Settings class="size-3.5" />
                                </Link>
                            </div>
                        </div>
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

                        <!-- Scope filter sistem potting (khusus tab Terbuka) -->
                        <div v-if="tab === 'open'" class="flex items-center gap-1 rounded-md border p-1 bg-muted/40">
                            <button
                                v-if="canManage"
                                type="button"
                                class="flex-1 rounded py-1 px-1.5 text-xs font-medium transition-colors text-center"
                                :class="scope === 'all' && !selectedFilterStaff ? 'bg-background shadow-xs text-foreground font-semibold' : 'text-muted-foreground hover:text-foreground'"
                                @click="scope = 'all'; selectedFilterStaff = ''"
                            >
                                Semua
                                <span v-if="counts.total > 0" class="ml-1 rounded-full bg-primary/10 text-primary px-1.5 py-0.2 text-[10px]">
                                    {{ counts.total }}
                                </span>
                            </button>
                            <button
                                type="button"
                                class="flex-1 rounded py-1 px-1.5 text-xs font-medium transition-colors text-center"
                                :class="scope === 'mine' ? 'bg-background shadow-xs text-foreground font-semibold' : 'text-muted-foreground hover:text-foreground'"
                                @click="scope = 'mine'; selectedFilterStaff = ''"
                            >
                                Chat Saya
                                <span v-if="counts.mine > 0" class="ml-1 rounded-full bg-emerald-100 text-emerald-800 px-1.5 py-0.2 text-[10px]">
                                    {{ counts.mine }}
                                </span>
                            </button>
                            <button
                                type="button"
                                class="flex-1 rounded py-1 px-1.5 text-xs font-medium transition-colors text-center"
                                :class="scope === 'unassigned' ? 'bg-background shadow-xs text-foreground font-semibold' : 'text-muted-foreground hover:text-foreground'"
                                @click="scope = 'unassigned'; selectedFilterStaff = ''"
                            >
                                Antrean
                                <span v-if="counts.unassigned > 0" class="ml-1 rounded-full bg-amber-100 text-amber-800 px-1.5 py-0.2 text-[10px]">
                                    {{ counts.unassigned }}
                                </span>
                            </button>
                        </div>

                        <!-- Filter staf khusus supervisor -->
                        <div v-if="canManage && tab === 'open' && props.staffList && props.staffList.length > 0" class="pt-0.5">
                            <select
                                v-model="selectedFilterStaff"
                                class="h-8 w-full rounded-md border border-input bg-background px-2 text-xs text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                                @change="scope = selectedFilterStaff ? 'staff' : 'all'"
                            >
                                <option value="">Semua Staf Penangan</option>
                                <option v-for="st in props.staffList" :key="st.id" :value="st.id">
                                    {{ st.name }}
                                </option>
                            </select>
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
                                    :class="{ 'text-destructive': a === 'delete' || a === 'forceDelete' }"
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
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <!-- Badge Penanganan Potting -->
                                            <template v-if="s.status === 'open'">
                                                <span
                                                    v-if="s.assigned_to && s.is_mine"
                                                    class="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium text-emerald-700"
                                                >
                                                    <UserCheck class="size-2.5" /> Chat Saya
                                                </span>
                                                <span
                                                    v-else-if="s.assigned_to"
                                                    class="inline-flex items-center gap-1 rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-700"
                                                >
                                                    <Users class="size-2.5" /> {{ s.assigned_to_name || 'Staf lain' }}
                                                </span>
                                                <span
                                                    v-else
                                                    class="inline-flex items-center gap-1 rounded border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700"
                                                >
                                                    <UserPlus class="size-2.5" /> Antrean
                                                </span>
                                            </template>
                                            <span
                                                v-if="s.close_reason_label"
                                                class="inline-flex items-center rounded border px-1.5 py-0.5 text-[10px] font-medium"
                                                :class="reasonBadgeClass(s.close_reason)"
                                            >
                                                {{ s.close_reason_label }}
                                            </span>
                                        </div>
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
                        <header class="flex flex-wrap items-center gap-2 border-b px-3 py-2">
                            <Button variant="ghost" size="icon" class="size-11 md:hidden" aria-label="Kembali ke daftar" @click="back">
                                <ArrowLeft class="size-4" />
                            </Button>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="truncate text-sm font-semibold">{{ session?.customer_name ?? 'Memuat…' }}</p>
                                    <template v-if="session && !isClosed">
                                        <span
                                            v-if="session.assigned_to && session.is_mine"
                                            class="inline-flex items-center gap-1 rounded border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700"
                                        >
                                            <UserCheck class="size-3" /> Sedang Anda tangani
                                        </span>
                                        <span
                                            v-else-if="session.assigned_to"
                                            class="inline-flex items-center gap-1 rounded border border-slate-200 bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700"
                                        >
                                            <Users class="size-3" /> Dipegang: {{ session.assigned_to_name || 'Staf' }}
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center gap-1 rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700"
                                        >
                                            <UserPlus class="size-3" /> Antrean Bebas
                                        </span>
                                    </template>
                                </div>
                                <p v-if="session" class="text-xs text-muted-foreground mt-0.5">
                                    <template v-if="isTrashed">
                                        Dihapus{{ session.deleted_by_name ? ` oleh ${session.deleted_by_name}` : '' }}
                                        {{ session.deleted_at ? `· ${dateTimeLabel(session.deleted_at)}` : '' }}
                                    </template>
                                    <template v-else-if="isClosed">
                                        {{ session.status === 'spam' ? 'Ditandai spam' : 'Ditutup' }}
                                        <span
                                            v-if="session.close_reason_label"
                                            class="inline-flex items-center rounded border px-1.5 py-0.5 text-[10px] font-medium"
                                            :class="reasonBadgeClass(session.close_reason)"
                                        >
                                            {{ session.close_reason_label }}
                                        </span>
                                        {{ session.closed_by_name ? `oleh ${session.closed_by_name}` : '' }}
                                        {{ session.closed_at ? `· ${dateTimeLabel(session.closed_at)}` : '' }}
                                    </template>
                                    <template v-else>
                                        Sesi dimulai {{ session.created_at ? dateTimeLabel(session.created_at) : '' }}
                                        <span v-if="session.assigned_at"> · Diambil {{ dateTimeLabel(session.assigned_at) }}</span>
                                    </template>
                                </p>
                            </div>

                            <!-- Tombol Aksi Potting (Klaim / Lepas / Alihkan) -->
                            <template v-if="session && !isClosed">
                                <Button
                                    v-if="!session.assigned_to"
                                    size="sm"
                                    class="max-md:min-h-11"
                                    :disabled="claiming"
                                    @click="claimChat"
                                >
                                    <Loader2 v-if="claiming" class="mr-1.5 size-4 animate-spin" />
                                    <UserCheck v-else class="mr-1.5 size-4" />
                                    <span>Ambil Chat</span>
                                </Button>
                                <Button
                                    v-else-if="session.is_mine"
                                    variant="outline"
                                    size="sm"
                                    class="max-md:min-h-11"
                                    title="Lepas chat kembali ke antrean bebas"
                                    :disabled="releasing"
                                    @click="releaseChat"
                                >
                                    <Loader2 v-if="releasing" class="mr-1.5 size-4 animate-spin" />
                                    <LogOut v-else class="mr-1.5 size-4" />
                                    <span class="max-sm:sr-only">Lepas Chat</span>
                                </Button>
                                <template v-else-if="canManage">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="max-md:min-h-11"
                                        title="Alihkan chat ke staf lain"
                                        @click="openAssignDialog"
                                    >
                                        <ArrowRightLeft class="mr-1.5 size-4" />
                                        <span class="max-sm:sr-only">Alihkan</span>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        class="max-md:min-h-11 text-muted-foreground"
                                        title="Kembalikan ke antrean bebas"
                                        :disabled="releasing"
                                        @click="releaseChat"
                                    >
                                        <Loader2 v-if="releasing" class="mr-1.5 size-4 animate-spin" />
                                        <LogOut v-else class="mr-1.5 size-4" />
                                        <span class="max-sm:sr-only">Lepas</span>
                                    </Button>
                                </template>
                            </template>

                            <Button variant="outline" size="sm" class="max-md:min-h-11 xl:hidden" :aria-expanded="showInfo" @click="showInfo = !showInfo">
                                <UserRound class="size-4" /> Info
                            </Button>
                            <Button v-if="session && !isClosed" variant="outline" size="sm" class="max-md:min-h-11" title="Tutup sesi" @click="openCloseModal('resolved')">
                                <Lock class="size-4" /> <span :class="{ 'max-sm:sr-only': session.is_guest }">Tutup sesi</span>
                            </Button>
                            <Button
                                v-if="session && !isClosed"
                                variant="outline"
                                size="sm"
                                class="text-destructive max-md:min-h-11"
                                title="Tandai spam"
                                @click="openCloseModal('spam')"
                            >
                                <Ban class="size-4" /> <span class="max-sm:sr-only">Spam</span>
                            </Button>
                            <Button
                                v-for="a in threadActions"
                                :key="a"
                                variant="outline"
                                size="sm"
                                class="max-md:min-h-11"
                                :class="{ 'text-destructive': a === 'delete' || a === 'forceDelete' }"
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
                                        <div v-if="customer.chat_blocked" class="mt-1 flex items-center gap-1 text-xs font-medium text-destructive">
                                            <AlertTriangle class="size-3.5" /> Chat diblokir sementara (24 jam)
                                        </div>
                                        <div v-else-if="customer.spam_count && customer.spam_count > 0" class="mt-1 flex items-center gap-1 text-xs text-amber-700">
                                            <AlertCircle class="size-3.5" /> Riwayat spam/iseng: {{ customer.spam_count }}x
                                        </div>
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

                                <!-- Kunci input jika sedang ditangani staf lain & user bukan supervisor -->
                                <div v-if="session && !isClosed && isLockedByOther" class="border-t bg-muted/30 p-4 text-center text-xs text-muted-foreground">
                                    <div class="flex items-center justify-center gap-1.5 font-medium text-foreground">
                                        <Lock class="size-4 text-muted-foreground" />
                                        <span>Chat ini sedang ditangani oleh {{ session?.assigned_to_name || 'staf lain' }}</span>
                                    </div>
                                    <p class="mt-1 max-w-md mx-auto">
                                        Hanya staf bersangkutan atau supervisor yang dapat membalas chat ini untuk mencegah balasan ganda yang membingungkan pelanggan.
                                    </p>
                                </div>
                                <form v-else-if="session && !isClosed" class="border-t p-3" @submit.prevent="send">
                                    <div v-if="!session.assigned_to" class="mb-2 flex items-center justify-between gap-2 rounded bg-amber-50 px-2.5 py-1.5 text-xs text-amber-800 border border-amber-200">
                                        <div class="flex items-center gap-1.5">
                                            <UserPlus class="size-3.5 shrink-0" />
                                            <span>Chat ini masih di antrean bebas. Mengirim pesan balasan akan otomatis mengklaimnya untuk Anda.</span>
                                        </div>
                                    </div>
                                    <!-- Banner produk yang sedang dilampirkan -->
                                    <div v-if="pendingProduct" class="mb-2.5 flex items-center gap-2.5 rounded-lg border bg-muted/40 p-2 text-xs">
                                        <img v-if="pendingProduct.image" :src="pendingProduct.image" alt="" class="size-10 rounded object-cover shrink-0 border" />
                                        <div v-else class="size-10 rounded border bg-muted flex items-center justify-center shrink-0">
                                            <Package class="size-5 text-muted-foreground" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <span class="block font-medium truncate">{{ pendingProduct.name }}</span>
                                            <span class="block text-[11px] text-primary font-medium mt-0.5">{{ pendingProduct.price_label }} · Stok: {{ pendingProduct.stock }}</span>
                                        </div>
                                        <button
                                            type="button"
                                            class="size-7 inline-flex items-center justify-center rounded-md text-muted-foreground hover:bg-muted hover:text-foreground"
                                            title="Hapus lampiran produk"
                                            @click="pendingProduct = null"
                                        >
                                            <X class="size-4" />
                                        </button>
                                    </div>

                                    <p v-if="sendError" class="mb-2 text-xs text-destructive" role="alert">{{ sendError }}</p>
                                    <p v-if="threadPoll.failing.value" class="mb-2 text-xs text-muted-foreground" role="status">
                                        Koneksi terputus, mencoba lagi…
                                    </p>
                                    <div class="flex items-end gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="icon"
                                            class="size-11 shrink-0"
                                            title="Lampirkan rekomendasi produk"
                                            aria-label="Lampirkan rekomendasi produk"
                                            @click="openProductPicker"
                                        >
                                            <Package class="size-4" />
                                        </Button>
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
                                        <Button type="submit" size="icon" class="size-11 shrink-0" :disabled="(!draft.trim() && !pendingProduct) || sending" aria-label="Kirim balasan">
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
                                    <div v-if="customer.chat_blocked" class="mt-2 flex items-center gap-1.5 rounded-md border border-destructive/30 bg-destructive/10 p-2 text-xs font-medium text-destructive">
                                        <AlertTriangle class="size-4 shrink-0" />
                                        Chat diblokir sementara (24 jam)
                                    </div>
                                    <div v-else-if="customer.spam_count && customer.spam_count > 0" class="mt-2 flex items-center gap-1.5 rounded-md border border-amber-200 bg-amber-50 p-2 text-xs text-amber-800">
                                        <AlertCircle class="size-4 shrink-0" />
                                        Riwayat penandaan: {{ customer.spam_count }}x spam/iseng
                                    </div>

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
                                                    {{ h.messages_count }} pesan
                                                    <template v-if="h.close_reason_label">
                                                        · <span class="font-medium" :class="h.close_reason === 'trolling' || h.close_reason === 'spam' ? 'text-destructive' : ''">{{ h.close_reason_label }}</span>
                                                    </template>
                                                    {{ h.closed_by_name ? ` · ditutup ${h.closed_by_name}` : '' }}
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

        <Dialog v-model:open="closeOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Tutup Sesi Chat</DialogTitle>
                    <DialogDescription>
                        Pilih alasan penutupan sesi dengan pelanggan <strong class="text-foreground">{{ session?.customer_name ?? 'ini' }}</strong>.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-3 py-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Alasan Penutupan</p>
                    <div class="space-y-2" role="radiogroup" aria-label="Alasan penutupan sesi">
                        <button
                            v-for="r in closeReasons"
                            :key="r.value"
                            type="button"
                            class="flex w-full items-start gap-3 rounded-lg border p-3 text-left transition-all hover:bg-muted/50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                            :class="closeReason === r.value ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-border'"
                            @click="closeReason = r.value"
                        >
                            <component :is="r.icon" class="mt-0.5 size-4 shrink-0" :class="r.iconClass" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium leading-none" :class="{ 'text-primary': closeReason === r.value }">{{ r.label }}</p>
                                <p class="mt-1 text-xs text-muted-foreground">{{ r.description }}</p>
                            </div>
                        </button>
                    </div>

                    <div v-if="canBlock" class="pt-2 border-t">
                        <label class="flex items-start gap-3 rounded-lg border border-dashed p-3 cursor-pointer hover:bg-muted/30">
                            <Checkbox
                                :model-value="blockSender"
                                class="mt-0.5"
                                @update:model-value="(v) => (blockSender = !!v)"
                            />
                            <div class="text-xs">
                                <span class="font-medium text-foreground block">Blokir pengguna ini dari chat selama 24 jam</span>
                                <span class="text-muted-foreground mt-0.5 block">
                                    {{ session?.is_guest ? 'Browser dan alamat IP tamu' : 'Akun pelanggan ini' }} tidak akan bisa mengirim chat baru selama 24 jam.
                                </span>
                            </div>
                        </label>
                    </div>
                </div>

                <DialogFooter class="gap-2 sm:gap-0">
                    <Button variant="outline" :disabled="closing" @click="closeOpen = false">Batal</Button>
                    <Button
                        :variant="closeReason === 'spam' || closeReason === 'trolling' ? 'destructive' : 'default'"
                        :disabled="closing"
                        @click="closeSession"
                    >
                        <Loader2 v-if="closing" class="mr-1.5 size-4 animate-spin" />
                        {{ closeReason === 'spam' ? 'Tutup & Tandai Spam' : 'Tutup Sesi' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Dialog Pencarian & Pemilihan Produk untuk Rekomendasi -->
        <Dialog v-model:open="pickerOpen">
            <DialogContent class="flex max-h-[85vh] flex-col sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Pilih Produk untuk Dilampirkan</DialogTitle>
                    <DialogDescription>
                        Cari produk aktif dari katalog untuk dikirimkan kartu rekomendasinya ke pelanggan.
                    </DialogDescription>
                </DialogHeader>

                <div class="relative py-2">
                    <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="productQuery"
                        type="search"
                        placeholder="Ketik nama atau kode produk…"
                        class="pl-9"
                        @input="onSearchInput"
                    />
                </div>

                <div class="min-h-[240px] max-h-[360px] flex-1 divide-y overflow-y-auto rounded-md border">
                    <div v-if="searchingProducts" class="p-8 text-center text-xs text-muted-foreground">
                        <Loader2 class="mx-auto mb-2 size-5 animate-spin text-primary" />
                        Mencari produk…
                    </div>
                    <div v-else-if="!productList.length" class="p-8 text-center text-xs text-muted-foreground">
                        <template v-if="productQuery.trim()">
                            Tidak ada produk aktif yang cocok dengan "{{ productQuery }}".
                        </template>
                        <template v-else>
                            Ketik kata kunci untuk mencari produk.
                        </template>
                    </div>
                    <button
                        v-for="p in productList"
                        :key="p.id"
                        type="button"
                        class="flex w-full items-center gap-3 p-3 text-left transition-colors hover:bg-muted/60 focus-visible:bg-muted focus-visible:outline-none"
                        @click="selectProduct(p)"
                    >
                        <img v-if="p.image" :src="p.image" alt="" class="size-12 shrink-0 rounded border object-cover" />
                        <div v-else class="flex size-12 shrink-0 items-center justify-center rounded border bg-muted">
                            <Package class="size-6 text-muted-foreground" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="line-clamp-1 text-xs font-semibold">{{ p.name }}</p>
                            <p class="mt-0.5 text-xs font-medium text-primary">{{ p.price_label }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <span
                                class="inline-block rounded border px-1.5 py-0.5 text-[10px] font-medium"
                                :class="p.stock > 0 ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-red-200 bg-red-50 text-red-700'"
                            >
                                {{ p.stock > 0 ? `Stok ${p.stock}` : 'Habis' }}
                            </span>
                        </div>
                    </button>
                </div>

                <DialogFooter class="items-center sm:justify-between">
                    <span class="text-xs text-muted-foreground">Klik produk untuk melampirkan ke pesan.</span>
                    <Button variant="outline" size="sm" @click="pickerOpen = false">Batal</Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
        <!-- Dialog Alihkan Sesi Chat (Supervisor) -->
        <Dialog v-model:open="assignOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Alihkan Sesi Chat</DialogTitle>
                    <DialogDescription>
                        Pilih staf admin atau sales yang akan menangani percakapan dengan <strong class="text-foreground">{{ session?.customer_name }}</strong>.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-3 py-2">
                    <label class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Pilih Staf Penerima</label>
                    <select
                        v-model="targetStaffId"
                        class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                    >
                        <option value="" disabled>-- Pilih Staf --</option>
                        <option v-for="st in props.staffList || []" :key="st.id" :value="st.id">
                            {{ st.name }} ({{ st.email }})
                        </option>
                    </select>
                </div>

                <DialogFooter class="gap-2 sm:gap-0">
                    <Button variant="outline" :disabled="reassigning" @click="assignOpen = false">Batal</Button>
                    <Button :disabled="!targetStaffId || reassigning" @click="assignChat">
                        <Loader2 v-if="reassigning" class="mr-1.5 size-4 animate-spin" />
                        Alihkan Chat
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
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
            :variant="pending?.action === 'delete' || pending?.action === 'forceDelete' ? 'destructive' : 'default'"
            :is-loading="acting"
            @confirm="runPending"
        />
    </AppLayout>
</template>
