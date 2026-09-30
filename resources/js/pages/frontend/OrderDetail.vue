<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertCircle,
    ArrowLeft,
    CheckCircle,
    Clock,
    CreditCard,
    FileText,
    MapPin,
    Package,
    Truck,
    Upload,
    XCircle,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

interface OrderItem {
    id: string;
    product_name: string;
    sku_code: string;
    product_image: string | null;
    quantity: number;
    price_at_purchase: number;
    subtotal: number;
    variant_label: string | null;
    has_review: boolean;
    review_id: string | null;
}

interface StatusHistory {
    status: string;
    status_label: string;
    note: string | null;
    created_at: string;
}

interface BankAccount {
    bank: string;
    account_number: string;
    account_name: string;
}

interface Order {
    id: string;
    order_number: string;
    status: string;
    status_label: string;
    payment_method: string;
    payment_proof: string | null;
    midtrans_snap_token: string | null;
    midtrans_payment_type: string | null;
    midtrans_payment_details: Record<string, any> | null;
    selected_midtrans_method: string | null;
    is_faspay?: boolean;
    faspay_payment_channel?: string | null;
    faspay_channel?: string | null;
    faspay_payment_details?: Record<string, any> | null;
    faspay_expired_at?: string | null;
    courier: string | null;
    courier_service: string | null;
    estimated_days: string | null;
    tracking_number: string | null;
    shipper_order_id: string | null;
    shipper_awb: string | null;
    tracking_events: Array<{
        timestamp: string | null;
        status_code: number;
        status_name: string;
        logistic_status: string;
        location: string;
        remark: string;
    }>;
    total_product_price: number;
    shipping_cost: number;
    service_fee: number;
    voucher_discount: number;
    shipping_voucher_discount: number;
    grand_total: number;
    payment_deadline: string | null;
    voucher_code: string | null;
    shipping_voucher_code: string | null;
    notes: string | null;
    receiver_name: string;
    receiver_phone: string;
    shipping_address: string | null;
    created_at: string;
    address: {
        label: string;
        receiver_name: string;
        phone_number: string;
        full_address: string;
        province: string;
        city: string;
        district: string;
        postal_code: string;
    } | null;
    items: OrderItem[];
    status_histories: StatusHistory[];
    access_token: string | null;
}

const props = defineProps<{
    order: Order;
    bankAccounts: BankAccount[];
    autoOpenPayment?: boolean;
    midtransClientKey?: string;
    midtransIsProduction?: boolean;
    midtransEnabledMethods: string[];
    faspayMethods: { code: string; label: string; group: string }[];
    paymentGateways: { midtrans: boolean; faspay: boolean };
}>();

const orderRoute = (name: string) => {
    const base = route(name, props.order.order_number);
    return props.order.access_token
        ? `${base}?token=${props.order.access_token}`
        : base;
};

const MIDTRANS_METHOD_LABELS: Record<string, { label: string; icon: string }> =
    {
        credit_card: {
            label: 'Kartu Kredit/Debit',
            icon: 'fa-solid fa-credit-card',
        },
        bca_va: {
            label: 'BCA Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        bni_va: {
            label: 'BNI Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        bri_va: {
            label: 'BRI Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        cimb_va: {
            label: 'CIMB Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        permata_va: {
            label: 'Permata Virtual Account',
            icon: 'fa-solid fa-building-columns',
        },
        other_va: {
            label: 'Virtual Account Lain',
            icon: 'fa-solid fa-building-columns',
        },
        gopay: { label: 'GoPay', icon: 'fa-solid fa-mobile-screen' },
        shopeepay: { label: 'ShopeePay', icon: 'fa-solid fa-mobile-screen' },
        qris: { label: 'QRIS', icon: 'fa-solid fa-qrcode' },
        indomaret: { label: 'Indomaret', icon: 'fa-solid fa-store' },
        alfamart: { label: 'Alfamart', icon: 'fa-solid fa-store' },
        akulaku: { label: 'Akulaku', icon: 'fa-solid fa-clock' },
        kredivo: { label: 'Kredivo', icon: 'fa-solid fa-clock' },
    };

const SNAP_ONLY_METHODS = ['credit_card', 'akulaku', 'kredivo'];

const MIDTRANS_GROUPS = [
    {
        key: 'va',
        label: 'Virtual Account',
        icon: 'fa-solid fa-building-columns',
        methods: [
            'bca_va',
            'bni_va',
            'bri_va',
            'cimb_va',
            'permata_va',
            'other_va',
        ],
    },
    {
        key: 'ewallet',
        label: 'E-Wallet & QRIS',
        icon: 'fa-solid fa-qrcode',
        methods: ['gopay', 'shopeepay', 'qris'],
    },
    {
        key: 'minimarket',
        label: 'Minimarket',
        icon: 'fa-solid fa-store',
        methods: ['indomaret', 'alfamart'],
    },
    {
        key: 'paylater',
        label: 'Paylater',
        icon: 'fa-solid fa-clock',
        methods: ['akulaku', 'kredivo'],
    },
];

const QRIS_MAX_AMOUNT = 10_000_000; // Batas QRIS per BI PADG No.24/1/PADG/2022

const modalEnabledSet = computed(
    () =>
        new Set(
            props.midtransEnabledMethods.length > 0
                ? props.midtransEnabledMethods
                : Object.keys(MIDTRANS_METHOD_LABELS),
        ),
);

const modalShowCreditCard = computed(
    () => !isModalFaspay.value && modalEnabledSet.value.has('credit_card'),
);

// Faspay memakai pemilih metode yang sama; kodenya kode channel Faspay (mis. 402).
const FASPAY_GROUPS = [
    { key: 'va', label: 'Virtual Account', icon: 'fa-solid fa-building-columns' },
    { key: 'ewallet', label: 'E-Wallet & QRIS', icon: 'fa-solid fa-qrcode' },
    { key: 'retail', label: 'Minimarket', icon: 'fa-solid fa-store' },
    { key: 'paylater', label: 'Paylater', icon: 'fa-solid fa-clock' },
    { key: 'other', label: 'Kartu & Internet Banking', icon: 'fa-solid fa-credit-card' },
];
const isModalFaspay = computed(() => modalPaymentType.value === 'faspay');
const faspayLabels = computed<Record<string, { label: string; icon: string }>>(
    () =>
        Object.fromEntries(
            (props.faspayMethods ?? []).map((m) => [
                m.code,
                {
                    label: m.label,
                    icon:
                        FASPAY_GROUPS.find((g) => g.key === m.group)?.icon ??
                        'fa-solid fa-wallet',
                },
            ]),
        ),
);
const modalMethodLabels = computed(() =>
    isModalFaspay.value ? faspayLabels.value : MIDTRANS_METHOD_LABELS,
);

// True jika grand_total order melebihi batas QRIS
const qrisDisabledByLimit = computed(
    () => props.order.grand_total > QRIS_MAX_AMOUNT,
);

const filteredModalMidtransGroups = computed(() =>
    isModalFaspay.value
        ? FASPAY_GROUPS.map((g) => ({
              ...g,
              methods: (props.faspayMethods ?? [])
                  .filter((m) => m.group === g.key)
                  .map((m) => m.code),
          })).filter((g) => g.methods.length > 0)
        : MIDTRANS_GROUPS.map((g) => ({
              ...g,
              methods: g.methods.filter((c) => modalEnabledSet.value.has(c)),
          })).filter((g) => g.methods.length > 0),
);

const page = usePage();
const isAuth = computed(() => !!(page.props as any).auth?.user);
const backHref = computed(() => (isAuth.value ? '/my-orders' : '/'));
const backLabel = computed(() =>
    isAuth.value ? 'Riwayat Pesanan' : 'Kembali ke Beranda',
);

const fmt = (n: number) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

const STATUS_CONFIG: Record<string, { bg: string; text: string; icon: any }> = {
    pending: { bg: 'bg-amber-100', text: 'text-amber-700', icon: Clock },
    reviewing: { bg: 'bg-orange-100', text: 'text-orange-700', icon: Clock },
    paid: { bg: 'bg-blue-100', text: 'text-blue-700', icon: CheckCircle },
    processing: { bg: 'bg-purple-100', text: 'text-purple-700', icon: Package },
    shipping: { bg: 'bg-cyan-100', text: 'text-cyan-700', icon: Truck },
    completed: {
        bg: 'bg-green-100',
        text: 'text-green-700',
        icon: CheckCircle,
    },
    cancelled: { bg: 'bg-red-100', text: 'text-red-600', icon: XCircle },
};

// Status steps for progress bar — reviewing menggantikan posisi antara pending dan paid
const STEPS = [
    'pending',
    'reviewing',
    'paid',
    'processing',
    'shipping',
    'completed',
];
const STEP_LABELS: Record<string, string> = {
    pending: 'Menunggu',
    reviewing: 'Ditinjau',
    paid: 'Dikonfirmasi',
    processing: 'Diproses',
    shipping: 'Dikirim',
    completed: 'Selesai',
};
const currentStepIndex = computed(() => {
    if (props.order.status === 'cancelled') return -1;
    return STEPS.indexOf(props.order.status);
});

// Payment proof upload
const proofFile = ref<File | null>(null);
const proofPreview = ref<string | null>(null);
const uploadError = ref<string | null>(null);
const uploadSuccess = ref(false);
const uploading = ref(false);
const replaceProof = ref(false);

const onFileChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    proofFile.value = file;
    proofPreview.value = file.type.startsWith('image/')
        ? URL.createObjectURL(file)
        : null;
    uploadError.value = null;
};

const uploadProof = async () => {
    if (!proofFile.value) return;
    uploading.value = true;
    uploadError.value = null;

    const form = new FormData();
    form.append('payment_proof', proofFile.value);

    try {
        await axios.post(orderRoute('orders.upload-proof'), form, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        uploadSuccess.value = true;
        replaceProof.value = false;
        // Reload agar status "Sedang Ditinjau" langsung terlihat
        setTimeout(() => window.location.reload(), 1200);
    } catch (err: any) {
        uploadError.value =
            err?.response?.data?.message ?? 'Upload gagal, coba lagi.';
    } finally {
        uploading.value = false;
    }
};

// Tracking sync
const trackingEvents = ref(props.order.tracking_events ?? []);
const syncingTracking = ref(false);
const syncTrackingMsg = ref<string | null>(null);

const syncTracking = async () => {
    if (!props.order.shipper_order_id) return;
    syncingTracking.value = true;
    syncTrackingMsg.value = null;
    try {
        const res = await axios.post(orderRoute('orders.sync-tracking'));
        if (res.data.success) {
            trackingEvents.value = res.data.tracking_events ?? [];
            syncTrackingMsg.value = trackingEvents.value.length
                ? 'Tracking berhasil diperbarui.'
                : 'Belum ada data perjalanan dari Shipper.';
        } else {
            syncTrackingMsg.value =
                res.data.message ?? 'Gagal mengambil tracking.';
        }
    } catch {
        syncTrackingMsg.value = 'Gagal terhubung ke Shipper.';
    } finally {
        syncingTracking.value = false;
    }
};

const shippingDisplay = computed(() => {
    if (props.order.address) {
        const a = props.order.address;
        return `${a.full_address}, ${a.district}, ${a.city}, ${a.province} ${a.postal_code}`;
    }
    return props.order.shipping_address ?? null;
});

const canDownloadInvoice = computed(() =>
    ['paid', 'processing', 'shipping', 'completed'].includes(
        props.order.status,
    ),
);

// Tampilkan hanya rekening bank yang dipilih user saat checkout.
// payment_method tersimpan seperti "Transfer BCA" → cocokkan dengan bank.bank.
const matchedBanks = computed(() => {
    const pm = (props.order.payment_method ?? '').toLowerCase();
    const filtered = props.bankAccounts.filter((b) =>
        pm.includes(b.bank.toLowerCase()),
    );
    // Fallback: jika tidak ada yang cocok (data lama / metode lain), tampilkan semua
    return filtered.length > 0 ? filtered : props.bankAccounts;
});

// Midtrans Snap — cocokkan 'midtrans' maupun label hasil update seperti 'Midtrans - VA BCA'
const isMidtransOrder = computed(() =>
    (props.order.payment_method ?? '').toLowerCase().startsWith('midtrans'),
);
const isFaspayOrder = computed(() => !!props.order.is_faspay);
// Faspay VA/minimarket: nomor ditampilkan di bagian pembayaran yang sama dengan Midtrans.
const isFaspayInPage = computed(
    () => isFaspayOrder.value && !!props.order.faspay_payment_details,
);
const faspayChannelLabel = computed(
    () =>
        faspayLabels.value[props.order.faspay_channel ?? '']?.label ?? null,
);

// Faspay Xpress: backend memakai transaksi yang masih berlaku atau membuat yang baru,
// lalu pembeli diarahkan ke halaman Faspay untuk memilih metode.
const faspayLoading = ref(false);
const faspayError = ref<string | null>(null);
const payWithFaspay = async () => {
    faspayLoading.value = true;
    faspayError.value = null;
    try {
        const res = await axios.post(orderRoute('orders.faspay-pay'));
        if (res.data.success && res.data.redirect) {
            window.location.href = res.data.redirect;
            return;
        }
        faspayError.value =
            res.data.message ?? 'Gagal membuka halaman pembayaran.';
    } catch (e: any) {
        faspayError.value =
            e?.response?.data?.message ?? 'Gagal membuka halaman pembayaran.';
    }
    faspayLoading.value = false;
};

// True jika order menggunakan Core API (VA, QRIS, e-wallet, minimarket) — bukan Snap popup
const isCoreApiPayment = computed(() => {
    const method = props.order.selected_midtrans_method;
    return (
        isFaspayInPage.value ||
        (isMidtransOrder.value &&
            !!method &&
            !SNAP_ONLY_METHODS.includes(method))
    );
});

const paymentDetails = ref<Record<string, any> | null>(
    props.order.midtrans_payment_details ??
        props.order.faspay_payment_details ??
        null,
);

const snapLoading = ref(false);
const snapError = ref<string | null>(null);
const changingMethod = ref(false);
const changeMethodError = ref<string | null>(null);

// --- Copy to clipboard ---
const copiedKey = ref<string | null>(null);
const copyToClipboard = async (text: string, key: string) => {
    try {
        await navigator.clipboard.writeText(text);
        copiedKey.value = key;
        setTimeout(() => {
            copiedKey.value = null;
        }, 2000);
    } catch {}
};

// --- Ganti Metode Modal ---
const showChangeMethodModal = ref(false);
const modalStep = ref<1 | 2>(1);
type ModalPaymentType = 'bank_transfer' | 'midtrans' | 'faspay';
const defaultModalPaymentType = (): ModalPaymentType =>
    props.paymentGateways.faspay
        ? 'faspay'
        : props.paymentGateways.midtrans
          ? 'midtrans'
          : 'bank_transfer';
const modalPaymentType = ref<ModalPaymentType>(defaultModalPaymentType());
const modalSelectedBank = ref<BankAccount | null>(
    props.bankAccounts[0] ?? null,
);
const modalMidtransMethod = ref<string>('');
const modalLoading = ref(false);
const modalError = ref<string | null>(null);
const openModalGroup = ref<string | null>(null);

const toggleModalGroup = (key: string) => {
    openModalGroup.value = openModalGroup.value === key ? null : key;
};

const openChangeMethodModal = () => {
    modalStep.value = 1;
    modalPaymentType.value = defaultModalPaymentType();
    modalSelectedBank.value = props.bankAccounts[0] ?? null;
    modalMidtransMethod.value = '';
    openModalGroup.value = filteredModalMidtransGroups.value[0]?.key ?? null;
    modalError.value = null;
    showChangeMethodModal.value = true;
};

const closeChangeMethodModal = () => {
    showChangeMethodModal.value = false;
};

const goToModalStep2 = () => {
    // Faspay tanpa daftar metode: pembeli memilih di halaman Faspay (Xpress).
    if (
        modalPaymentType.value === 'faspay' &&
        (props.faspayMethods ?? []).length === 0
    ) {
        confirmChangeMethod();
        return;
    }
    modalMidtransMethod.value = '';
    modalStep.value = 2;
    if (modalPaymentType.value !== 'bank_transfer') {
        openModalGroup.value =
            filteredModalMidtransGroups.value[0]?.key ?? null;
    }
};

const confirmChangeMethod = async () => {
    modalLoading.value = true;
    modalError.value = null;
    try {
        const payload: Record<string, any> = {
            payment_type: modalPaymentType.value,
        };
        if (modalPaymentType.value === 'bank_transfer') {
            payload.bank_name = modalSelectedBank.value?.bank ?? '';
        } else if (modalPaymentType.value === 'midtrans') {
            payload.midtrans_method = modalMidtransMethod.value || null;
        } else {
            payload.faspay_channel = modalMidtransMethod.value || null;
        }

        const res = await axios.post(
            orderRoute('orders.change-payment'),
            payload,
        );
        if (res.data.success) {
            closeChangeMethodModal();
            if (res.data.payment_type === 'faspay') {
                // VA/minimarket: muat ulang untuk menampilkan nomornya.
                if (res.data.redirect) window.location.href = res.data.redirect;
                else window.location.reload();
            } else if (res.data.payment_type === 'bank_transfer') {
                window.location.reload();
            } else if (res.data.snap_token) {
                snapLoading.value = true;
                snapError.value = null;
                await openWithToken(res.data.snap_token, false);
            } else if (res.data.payment_details) {
                paymentDetails.value = res.data.payment_details;
                window.location.reload();
            }
        } else {
            modalError.value =
                res.data.message ?? 'Gagal mengganti metode pembayaran.';
        }
    } catch (e: any) {
        modalError.value =
            e?.response?.data?.message ?? 'Gagal terhubung ke server.';
    } finally {
        modalLoading.value = false;
    }
};

// --- Cek & Perbarui Detail Pembayaran (tombol terpisah) ---
const checkLoading = ref(false);
const checkMessage = ref<string | null>(null);
const checkError = ref<string | null>(null);

// "Cek Pembayaran" — hanya polling status; jika paid → reload
const checkPaymentStatus = async () => {
    checkLoading.value = true;
    checkMessage.value = null;
    checkError.value = null;
    try {
        const res = await axios.post(orderRoute('orders.check-payment'));
        const status = res.data.status ?? '';
        if (res.data.already_paid || status === 'paid') {
            window.location.reload();
        } else if (status === 'cancelled') {
            checkMessage.value =
                'Transaksi sudah expired. Gunakan "Ganti Metode Pembayaran" untuk membuat transaksi baru.';
        } else {
            checkMessage.value =
                'Pembayaran belum diterima. Pastikan kamu sudah menyelesaikan pembayaran.';
        }
    } catch (e: any) {
        checkError.value =
            e?.response?.data?.message ?? 'Gagal memeriksa status pembayaran.';
    } finally {
        checkLoading.value = false;
    }
};

// Countdown bayar
const countdown = ref('');
let countdownTimer: ReturnType<typeof setInterval> | null = null;

const updateCountdown = () => {
    if (!props.order.payment_deadline) {
        countdown.value = '';
        return;
    }
    const diff = new Date(props.order.payment_deadline).getTime() - Date.now();
    if (diff <= 0) {
        countdown.value = 'Batas waktu habis';
        return;
    }
    const h = Math.floor(diff / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    const s = Math.floor((diff % 60000) / 1000);
    countdown.value = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
};

const loadSnapScript = (): Promise<void> => {
    return new Promise((resolve, reject) => {
        if ((window as any).snap) {
            resolve();
            return;
        }
        const existing = document.getElementById('midtrans-snap-js');
        if (existing) {
            existing.addEventListener('load', () => resolve());
            return;
        }
        const script = document.createElement('script');
        script.id = 'midtrans-snap-js';
        script.src = props.midtransIsProduction
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
        script.setAttribute('data-client-key', props.midtransClientKey ?? '');
        script.onload = () => resolve();
        script.onerror = () =>
            reject(new Error('Gagal memuat skrip Midtrans.'));
        document.head.appendChild(script);
    });
};

// Buka Snap popup dengan token yang diberikan.
// allowRenew=true: jika onError terpicu (token expired/invalid), otomatis renew sekali.
// allowRenew=false: setelah renew, error langsung ditampilkan tanpa coba lagi.
const openWithToken = async (
    token: string,
    allowRenew = true,
): Promise<void> => {
    await loadSnapScript();
    (window as any).snap.pay(token, {
        onSuccess: async () => {
            try {
                await axios.post(orderRoute('orders.check-payment'));
            } catch {}
            window.location.reload();
        },
        onPending: () => {
            window.location.reload();
        },
        onError: async () => {
            if (allowRenew) {
                // Token kemungkinan expired — coba renew sekali
                await renewAndOpen();
            } else {
                snapError.value = 'Pembayaran gagal. Silakan coba lagi.';
                snapLoading.value = false;
            }
        },
        onClose: () => {
            // User tutup popup — hentikan loading, token tetap tersimpan
            // agar sesi (misal QRIS yang dipilih) bisa dilanjutkan saat buka lagi
            snapLoading.value = false;
        },
    });
};

// Minta token baru ke server (hanya jika token lama benar-benar expired),
// lalu buka popup dengan token baru. Tidak ada retry setelah renew.
const renewAndOpen = async (): Promise<void> => {
    try {
        const res = await axios.post(orderRoute('orders.renew-payment'));
        if (res.data.success) {
            await openWithToken(res.data.snap_token, false);
        } else {
            snapError.value =
                res.data.message ?? 'Gagal memperbarui pembayaran.';
            snapLoading.value = false;
        }
    } catch (e: any) {
        snapError.value =
            e?.response?.data?.message ?? 'Gagal terhubung ke server.';
        snapLoading.value = false;
    }
};

// Tombol "Bayar Sekarang" — selalu reuse token yang tersimpan agar sesi
// (metode pembayaran yang sudah dipilih user, misal QRIS) tetap terbuka.
// Hanya generate token baru jika token expired (onError akan trigger renewAndOpen).
const payNow = async () => {
    snapLoading.value = true;
    snapError.value = null;
    try {
        const token = props.order.midtrans_snap_token;
        if (token) {
            await openWithToken(token);
        } else {
            await renewAndOpen();
        }
    } catch (e: any) {
        snapError.value = e.message ?? 'Gagal membuka halaman pembayaran.';
        snapLoading.value = false;
    }
};

const changePaymentMethod = () => {
    openChangeMethodModal();
};

onMounted(async () => {
    if (
        props.order.payment_deadline &&
        ['pending', 'reviewing'].includes(props.order.status)
    ) {
        updateCountdown();
        countdownTimer = setInterval(updateCountdown, 1000);
    }

    if (
        props.autoOpenPayment &&
        props.order.status === 'pending' &&
        props.order.midtrans_snap_token
    ) {
        snapLoading.value = true;
        snapError.value = null;
        await openWithToken(props.order.midtrans_snap_token);
    }
});

onUnmounted(() => {
    if (countdownTimer) clearInterval(countdownTimer);
});

// ── Review form ───────────────────────────────────────────────────────────────

interface MediaPreview {
    url: string;
    type: 'image' | 'video';
    name: string;
    file: File;
}

interface ReviewState {
    rating: number;
    hoverRating: number;
    body: string;
    media: MediaPreview[];
    loading: boolean;
    done: boolean;
    error: string | null;
}

const reviewStates = ref<Record<string, ReviewState>>({});

const initReviewState = (itemId: string) => {
    if (!reviewStates.value[itemId]) {
        reviewStates.value[itemId] = {
            rating: 0,
            hoverRating: 0,
            body: '',
            media: [],
            loading: false,
            done: false,
            error: null,
        };
    }
    return reviewStates.value[itemId];
};

const MEDIA_MAX_BYTES = 15 * 1024 * 1024; // 15 MB
const MEDIA_MAX_FILES = 5;

const handleMediaChange = (itemId: string, e: Event) => {
    const state = initReviewState(itemId);
    const files = Array.from((e.target as HTMLInputElement).files ?? []);
    state.error = null;

    for (const file of files) {
        if (state.media.length >= MEDIA_MAX_FILES) {
            state.error = `Maksimal ${MEDIA_MAX_FILES} file media per ulasan.`;
            break;
        }
        if (file.size > MEDIA_MAX_BYTES) {
            state.error = `File "${file.name}" melebihi batas 15 MB.`;
            continue;
        }
        const isVideo = file.type.startsWith('video/');
        state.media.push({
            url: URL.createObjectURL(file),
            type: isVideo ? 'video' : 'image',
            name: file.name,
            file,
        });
    }
    // Reset input so same file can be re-selected
    (e.target as HTMLInputElement).value = '';
};

const removeMedia = (itemId: string, index: number) => {
    const state = reviewStates.value[itemId];
    if (!state) return;
    URL.revokeObjectURL(state.media[index].url);
    state.media.splice(index, 1);
};

// Pre-init state untuk semua item saat komponen mount
onMounted(() => {
    if (props.order.status === 'completed') {
        props.order.items.forEach((item) => initReviewState(item.id));
    }
});

const submitReview = async (itemId: string) => {
    const state = reviewStates.value[itemId];
    if (!state || state.loading) return;
    if (state.rating === 0) {
        state.error = 'Pilih rating bintang terlebih dahulu.';
        return;
    }
    if (state.body.trim().length < 10) {
        state.error = 'Ulasan minimal 10 karakter.';
        return;
    }

    state.loading = true;
    state.error = null;
    try {
        const fd = new FormData();
        fd.append('order_item_id', itemId);
        fd.append('rating', String(state.rating));
        fd.append('body', state.body.trim());
        if (props.order.access_token)
            fd.append('token', props.order.access_token);
        state.media.forEach((m) => fd.append('media[]', m.file));

        await axios.post(
            route('order.review.store', props.order.order_number),
            fd,
            {
                headers: { 'Content-Type': 'multipart/form-data' },
            },
        );
        state.done = true;
    } catch (e: any) {
        const errs = e.response?.data?.errors;
        state.error =
            errs?.['media.0']?.[0] ??
            errs?.['media.*']?.[0] ??
            e.response?.data?.message ??
            'Gagal mengirim ulasan.';
    } finally {
        state.loading = false;
    }
};
</script>

<template>
    <LandingLayout>
        <Head :title="`Pesanan ${order.order_number}`" />

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li v-if="isAuth" class="jp-breadcrumb-item">
                            <Link href="/my-orders">Pesanan Saya</Link>
                        </li>
                        <li class="jp-breadcrumb-item active">
                            {{ order.order_number }}
                        </li>
                    </ol>
                </div>
            </div>

            <section class="jp-section jp-section-sm">
                <div class="jp-container" style="max-width: 860px">
                    <!-- Back + Header -->
                    <div style="margin-bottom: var(--jp-space-6)">
                        <Link
                            :href="backHref"
                            style="
                                display: inline-flex;
                                align-items: center;
                                gap: 6px;
                                font-size: var(--jp-text-sm);
                                color: var(--jp-gray-500);
                                text-decoration: none;
                                margin-bottom: var(--jp-space-4);
                                transition: color 0.15s;
                            "
                            class="hover:text-gray-800"
                        >
                            <ArrowLeft style="width: 16px; height: 16px" />
                            {{ backLabel }}
                        </Link>
                        <div
                            style="
                                display: flex;
                                flex-wrap: wrap;
                                align-items: flex-start;
                                justify-content: space-between;
                                gap: 12px;
                            "
                        >
                            <div>
                                <h1
                                    style="
                                        font-size: var(--jp-text-2xl);
                                        font-weight: var(--jp-fw-bold);
                                        color: var(--jp-gray-900);
                                        font-family: monospace;
                                        letter-spacing: 0.02em;
                                    "
                                >
                                    {{ order.order_number }}
                                </h1>
                                <p
                                    style="
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-gray-500);
                                        margin-top: 2px;
                                    "
                                >
                                    {{ order.created_at }}
                                </p>
                            </div>
                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 10px;
                                    flex-wrap: wrap;
                                "
                            >
                                <span
                                    :class="[
                                        STATUS_CONFIG[order.status]?.bg ??
                                            'bg-gray-100',
                                        STATUS_CONFIG[order.status]?.text ??
                                            'text-gray-700',
                                    ]"
                                    style="
                                        padding: 4px 16px;
                                        border-radius: 999px;
                                        font-size: var(--jp-text-sm);
                                        font-weight: var(--jp-fw-semibold);
                                    "
                                >
                                    {{ order.status_label }}
                                </span>
                                <a
                                    v-if="canDownloadInvoice"
                                    :href="
                                        route(
                                            'orders.invoice-user',
                                            order.order_number,
                                        )
                                    "
                                    target="_blank"
                                    style="
                                        display: inline-flex;
                                        align-items: center;
                                        gap: 6px;
                                        padding: 5px 14px;
                                        border-radius: 8px;
                                        font-size: var(--jp-text-sm);
                                        font-weight: var(--jp-fw-semibold);
                                        color: var(--jp-primary);
                                        border: 1.5px solid var(--jp-primary);
                                        text-decoration: none;
                                        transition: all 0.15s;
                                    "
                                    class="hover:bg-blue-50"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        width="14"
                                        height="14"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2.5"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >
                                        <path
                                            d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"
                                        />
                                        <polyline points="7 10 12 15 17 10" />
                                        <line x1="12" y1="15" x2="12" y2="3" />
                                    </svg>
                                    Invoice
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Review Section — hanya tampil jika status completed -->
                    <div
                        v-if="order.status === 'completed'"
                        style="
                            background: #fff;
                            border: 1px solid #bbf7d0;
                            border-radius: var(--jp-radius-xl);
                            overflow: hidden;
                            margin-bottom: var(--jp-space-4);
                        "
                    >
                        <!-- Header -->
                        <div
                            style="
                                background: linear-gradient(
                                    135deg,
                                    #dcfce7,
                                    #bbf7d0
                                );
                                padding: var(--jp-space-4) var(--jp-space-5);
                                border-bottom: 1px solid #86efac;
                            "
                        >
                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 10px;
                                "
                            >
                                <span style="font-size: 20px">⭐</span>
                                <div>
                                    <h2
                                        style="
                                            font-size: var(--jp-text-base);
                                            font-weight: var(--jp-fw-bold);
                                            color: #14532d;
                                            margin: 0;
                                        "
                                    >
                                        Berikan Ulasan Produk
                                    </h2>
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: #166534;
                                            margin: 2px 0 0;
                                        "
                                    >
                                        Ceritakan pengalamanmu — ulasanmu
                                        membantu pembeli lain
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Per-item review forms -->
                        <div v-for="item in order.items" :key="item.id">
                            <div
                                style="
                                    padding: var(--jp-space-4) var(--jp-space-5);
                                    border-bottom: 1px solid var(--jp-gray-100);
                                "
                            >
                                <!-- Item info row -->
                                <div
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: var(--jp-space-3);
                                        margin-bottom: var(--jp-space-3);
                                    "
                                >
                                    <img
                                        v-if="item.product_image"
                                        :src="item.product_image"
                                        :alt="item.product_name"
                                        style="
                                            width: 48px;
                                            height: 48px;
                                            border-radius: 8px;
                                            object-fit: cover;
                                            background: var(--jp-gray-100);
                                            flex-shrink: 0;
                                        "
                                    />
                                    <div
                                        v-else
                                        style="
                                            width: 48px;
                                            height: 48px;
                                            border-radius: 8px;
                                            background: var(--jp-gray-100);
                                            flex-shrink: 0;
                                            display: flex;
                                            align-items: center;
                                            justify-content: center;
                                        "
                                    >
                                        <Package
                                            style="
                                                width: 20px;
                                                height: 20px;
                                                color: var(--jp-gray-300);
                                            "
                                        />
                                    </div>
                                    <div style="flex: 1; min-width: 0">
                                        <p
                                            style="
                                                font-size: var(--jp-text-sm);
                                                font-weight: var(
                                                    --jp-fw-semibold
                                                );
                                                color: var(--jp-gray-800);
                                                white-space: nowrap;
                                                overflow: hidden;
                                                text-overflow: ellipsis;
                                            "
                                        >
                                            {{ item.product_name }}
                                        </p>
                                        <p
                                            v-if="item.variant_label"
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-400);
                                                margin-top: 2px;
                                            "
                                        >
                                            {{ item.variant_label }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Already reviewed -->
                                <div
                                    v-if="
                                        item.has_review ||
                                        reviewStates[item.id]?.done
                                    "
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 8px;
                                        padding: 10px 14px;
                                        background: #f0fdf4;
                                        border-radius: 10px;
                                        border: 1px solid #bbf7d0;
                                    "
                                >
                                    <span style="font-size: 16px">✅</span>
                                    <p
                                        style="
                                            font-size: var(--jp-text-sm);
                                            color: #15803d;
                                            margin: 0;
                                            font-weight: 600;
                                        "
                                    >
                                        Sudah diulas — terima kasih atas
                                        ulasanmu!
                                    </p>
                                </div>

                                <!-- Review form -->
                                <template v-else>
                                    <!-- Star picker -->
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            gap: 6px;
                                            margin-bottom: var(--jp-space-3);
                                        "
                                    >
                                        <span
                                            style="
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-gray-600);
                                                margin-right: 4px;
                                            "
                                            >Rating:</span
                                        >
                                        <button
                                            v-for="star in 5"
                                            :key="star"
                                            type="button"
                                            @click="
                                                initReviewState(
                                                    item.id,
                                                ).rating = star
                                            "
                                            @mouseenter="
                                                initReviewState(
                                                    item.id,
                                                ).hoverRating = star
                                            "
                                            @mouseleave="
                                                initReviewState(
                                                    item.id,
                                                ).hoverRating = 0
                                            "
                                            style="
                                                background: none;
                                                border: none;
                                                cursor: pointer;
                                                padding: 2px;
                                                line-height: 1;
                                                font-size: 24px;
                                                transition: transform 0.1s;
                                            "
                                            :style="{
                                                transform:
                                                    (reviewStates[item.id]
                                                        ?.hoverRating ||
                                                        reviewStates[item.id]
                                                            ?.rating ||
                                                        0) >= star
                                                        ? 'scale(1.15)'
                                                        : 'scale(1)',
                                            }"
                                        >
                                            <span
                                                :style="{
                                                    color:
                                                        (reviewStates[item.id]
                                                            ?.hoverRating ||
                                                            reviewStates[
                                                                item.id
                                                            ]?.rating ||
                                                            0) >= star
                                                            ? '#f59e0b'
                                                            : '#d1d5db',
                                                }"
                                                >★</span
                                            >
                                        </button>
                                        <span
                                            v-if="reviewStates[item.id]?.rating"
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: #f59e0b;
                                                font-weight: 600;
                                                margin-left: 4px;
                                            "
                                        >
                                            {{
                                                [
                                                    '',
                                                    'Jelek',
                                                    'Kurang',
                                                    'Cukup',
                                                    'Bagus',
                                                    'Sangat Bagus',
                                                ][
                                                    reviewStates[item.id]
                                                        ?.rating ?? 0
                                                ]
                                            }}
                                        </span>
                                    </div>

                                    <!-- Textarea -->
                                    <textarea
                                        :value="
                                            reviewStates[item.id]?.body ?? ''
                                        "
                                        @input="
                                            (e) =>
                                                (initReviewState(item.id).body =
                                                    (
                                                        e.target as HTMLTextAreaElement
                                                    ).value)
                                        "
                                        placeholder="Ceritakan pengalamanmu dengan produk ini (min. 10 karakter)..."
                                        rows="3"
                                        style="
                                            width: 100%;
                                            box-sizing: border-box;
                                            padding: 10px 14px;
                                            border-radius: 10px;
                                            border: 1px solid var(--jp-gray-200);
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-800);
                                            resize: vertical;
                                            outline: none;
                                            font-family: inherit;
                                            transition: border-color 0.15s;
                                        "
                                        :style="{
                                            borderColor: reviewStates[item.id]
                                                ?.error
                                                ? '#fca5a5'
                                                : '',
                                        }"
                                        @focus="
                                            (e) => {
                                                (
                                                    e.target as HTMLElement
                                                ).style.borderColor =
                                                    'var(--jp-primary)';
                                            }
                                        "
                                        @blur="
                                            (e) => {
                                                (
                                                    e.target as HTMLElement
                                                ).style.borderColor =
                                                    reviewStates[item.id]?.error
                                                        ? '#fca5a5'
                                                        : 'var(--jp-gray-200)';
                                            }
                                        "
                                    ></textarea>
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            justify-content: space-between;
                                            margin-top: 2px;
                                            margin-bottom: var(--jp-space-2);
                                        "
                                    >
                                        <p
                                            v-if="reviewStates[item.id]?.error"
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: #dc2626;
                                                margin: 0;
                                            "
                                        >
                                            {{ reviewStates[item.id].error }}
                                        </p>
                                        <span
                                            v-else
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-400);
                                            "
                                            >{{
                                                (
                                                    reviewStates[item.id]
                                                        ?.body ?? ''
                                                ).length
                                            }}/2000</span
                                        >
                                    </div>

                                    <!-- Media upload -->
                                    <div
                                        style="margin-bottom: var(--jp-space-3)"
                                    >
                                        <p
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-500);
                                                margin-bottom: 6px;
                                                font-weight: 600;
                                            "
                                        >
                                            📷 Foto / Video (opsional, maks. 5
                                            file · 15 MB/file)
                                        </p>

                                        <!-- Previews -->
                                        <div
                                            v-if="
                                                reviewStates[item.id]?.media
                                                    ?.length
                                            "
                                            style="
                                                display: flex;
                                                flex-wrap: wrap;
                                                gap: 8px;
                                                margin-bottom: 8px;
                                            "
                                        >
                                            <div
                                                v-for="(m, idx) in reviewStates[
                                                    item.id
                                                ].media"
                                                :key="idx"
                                                style="
                                                    position: relative;
                                                    width: 72px;
                                                    height: 72px;
                                                    border-radius: 8px;
                                                    overflow: hidden;
                                                    border: 1px solid
                                                        var(--jp-gray-200);
                                                    flex-shrink: 0;
                                                "
                                            >
                                                <img
                                                    v-if="m.type === 'image'"
                                                    :src="m.url"
                                                    style="
                                                        width: 100%;
                                                        height: 100%;
                                                        object-fit: cover;
                                                    "
                                                />
                                                <video
                                                    v-else
                                                    :src="m.url"
                                                    style="
                                                        width: 100%;
                                                        height: 100%;
                                                        object-fit: cover;
                                                    "
                                                    muted
                                                />
                                                <div
                                                    v-if="m.type === 'video'"
                                                    style="
                                                        position: absolute;
                                                        top: 50%;
                                                        left: 50%;
                                                        transform: translate(
                                                            -50%,
                                                            -50%
                                                        );
                                                        background: rgba(
                                                            0,
                                                            0,
                                                            0,
                                                            0.5
                                                        );
                                                        border-radius: 50%;
                                                        width: 24px;
                                                        height: 24px;
                                                        display: flex;
                                                        align-items: center;
                                                        justify-content: center;
                                                    "
                                                >
                                                    <span
                                                        style="
                                                            color: #fff;
                                                            font-size: 10px;
                                                        "
                                                        >▶</span
                                                    >
                                                </div>
                                                <button
                                                    type="button"
                                                    @click="
                                                        removeMedia(
                                                            item.id,
                                                            idx,
                                                        )
                                                    "
                                                    style="
                                                        position: absolute;
                                                        top: 2px;
                                                        right: 2px;
                                                        background: rgba(
                                                            0,
                                                            0,
                                                            0,
                                                            0.6
                                                        );
                                                        color: #fff;
                                                        border: none;
                                                        border-radius: 50%;
                                                        width: 18px;
                                                        height: 18px;
                                                        cursor: pointer;
                                                        font-size: 10px;
                                                        display: flex;
                                                        align-items: center;
                                                        justify-content: center;
                                                        line-height: 1;
                                                    "
                                                >
                                                    ✕
                                                </button>
                                            </div>
                                        </div>

                                        <!-- File input -->
                                        <label
                                            v-if="
                                                (reviewStates[item.id]?.media
                                                    ?.length ?? 0) < 5
                                            "
                                            style="
                                                display: inline-flex;
                                                align-items: center;
                                                gap: 6px;
                                                padding: 6px 14px;
                                                border: 1px dashed
                                                    var(--jp-gray-300);
                                                border-radius: 8px;
                                                cursor: pointer;
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-500);
                                                background: var(--jp-gray-50);
                                                transition: border-color 0.15s;
                                            "
                                            class="hover:border-green-400"
                                        >
                                            <span>+ Tambah Media</span>
                                            <input
                                                type="file"
                                                accept="image/jpg,image/jpeg,image/png,image/webp,image/gif,video/mp4,video/mov,video/avi,video/webm"
                                                multiple
                                                style="display: none"
                                                @change="
                                                    handleMediaChange(
                                                        item.id,
                                                        $event,
                                                    )
                                                "
                                            />
                                        </label>
                                    </div>

                                    <!-- Submit button -->
                                    <button
                                        type="button"
                                        @click="submitReview(item.id)"
                                        :disabled="
                                            reviewStates[item.id]?.loading
                                        "
                                        style="
                                            display: inline-flex;
                                            align-items: center;
                                            gap: 6px;
                                            padding: 8px 20px;
                                            background: #16a34a;
                                            color: #fff;
                                            border: none;
                                            border-radius: 8px;
                                            font-size: var(--jp-text-sm);
                                            font-weight: 600;
                                            cursor: pointer;
                                            transition: background 0.15s;
                                        "
                                        :style="{
                                            opacity: reviewStates[item.id]
                                                ?.loading
                                                ? 0.7
                                                : 1,
                                            cursor: reviewStates[item.id]
                                                ?.loading
                                                ? 'not-allowed'
                                                : 'pointer',
                                        }"
                                    >
                                        <span
                                            v-if="
                                                reviewStates[item.id]?.loading
                                            "
                                            >Mengirim...</span
                                        >
                                        <span v-else>Kirim Ulasan</span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Steps (only non-cancelled) -->
                    <div
                        v-if="order.status !== 'cancelled'"
                        style="
                            background: #fff;
                            border: 1px solid var(--jp-gray-100);
                            border-radius: var(--jp-radius-xl);
                            padding: var(--jp-space-5);
                            margin-bottom: var(--jp-space-4);
                        "
                    >
                        <div
                            style="
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                                position: relative;
                            "
                        >
                            <!-- connecting line -->
                            <div
                                style="
                                    position: absolute;
                                    top: 14px;
                                    left: 14px;
                                    right: 14px;
                                    height: 2px;
                                    background: var(--jp-gray-100);
                                    z-index: 0;
                                "
                            ></div>
                            <div
                                style="
                                    position: absolute;
                                    top: 14px;
                                    left: 14px;
                                    height: 2px;
                                    background: var(--jp-primary);
                                    z-index: 1;
                                    transition: width 0.4s;
                                "
                                :style="`width: calc(${(Math.max(0, currentStepIndex) / (STEPS.length - 1)) * 100}% - 0px)`"
                            ></div>
                            <div
                                v-for="(step, i) in STEPS"
                                :key="step"
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    align-items: center;
                                    gap: 6px;
                                    z-index: 2;
                                    flex: 1;
                                "
                            >
                                <div
                                    :style="[
                                        'width:28px;height:28px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;transition:all .3s;',
                                        i <= currentStepIndex
                                            ? 'background:var(--jp-primary);color:#fff;'
                                            : 'background:var(--jp-gray-100);color:var(--jp-gray-400);',
                                    ]"
                                >
                                    <component
                                        :is="
                                            STATUS_CONFIG[step]?.icon ??
                                            AlertCircle
                                        "
                                        style="width: 13px; height: 13px"
                                    />
                                </div>
                                <span
                                    style="
                                        font-size: 10px;
                                        text-align: center;
                                        line-height: 1.3;
                                        max-width: 60px;
                                    "
                                    :style="
                                        i <= currentStepIndex
                                            ? 'color:var(--jp-primary);font-weight:600;'
                                            : 'color:var(--jp-gray-400);'
                                    "
                                >
                                    {{ STEP_LABELS[step] ?? step }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Cancelled banner -->
                    <div
                        v-if="order.status === 'cancelled'"
                        style="
                            background: #fef2f2;
                            border: 1px solid #fecaca;
                            border-radius: var(--jp-radius-xl);
                            padding: var(--jp-space-4);
                            margin-bottom: var(--jp-space-4);
                            display: flex;
                            align-items: center;
                            gap: 12px;
                        "
                    >
                        <XCircle
                            style="
                                width: 22px;
                                height: 22px;
                                color: #dc2626;
                                flex-shrink: 0;
                            "
                        />
                        <div>
                            <p
                                style="
                                    font-weight: var(--jp-fw-semibold);
                                    color: #991b1b;
                                    font-size: var(--jp-text-sm);
                                "
                            >
                                Pesanan Dibatalkan
                            </p>
                            <p
                                style="
                                    font-size: var(--jp-text-xs);
                                    color: #b91c1c;
                                    margin-top: 2px;
                                "
                            >
                                {{
                                    order.status_histories.find(
                                        (h) => h.status === 'cancelled',
                                    )?.note ?? 'Pesanan ini telah dibatalkan.'
                                }}
                            </p>
                        </div>
                    </div>

                    <!-- Tracking Info — tampil jika ada shipper_order_id atau tracking_number -->
                    <div
                        v-if="order.shipper_order_id || order.tracking_number"
                        style="
                            background: linear-gradient(
                                135deg,
                                #eff6ff,
                                #dbeafe
                            );
                            border: 1px solid #bfdbfe;
                            border-radius: var(--jp-radius-xl);
                            padding: var(--jp-space-5);
                            margin-bottom: var(--jp-space-4);
                        "
                    >
                        <!-- Header -->
                        <div
                            style="
                                display: flex;
                                align-items: center;
                                justify-content: space-between;
                                margin-bottom: var(--jp-space-3);
                            "
                        >
                            <div
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: 10px;
                                "
                            >
                                <Truck
                                    style="
                                        width: 20px;
                                        height: 20px;
                                        color: #1d4ed8;
                                    "
                                />
                                <h2
                                    style="
                                        font-weight: var(--jp-fw-semibold);
                                        color: #1e3a8a;
                                        font-size: var(--jp-text-base);
                                    "
                                >
                                    {{
                                        order.tracking_number
                                            ? 'Paket Sedang Dikirim'
                                            : 'Info Pengiriman'
                                    }}
                                </h2>
                            </div>
                            <button
                                @click="syncTracking"
                                :disabled="syncingTracking"
                                style="
                                    font-size: var(--jp-text-xs);
                                    color: #1d4ed8;
                                    background: rgba(255, 255, 255, 0.7);
                                    border: 1px solid #bfdbfe;
                                    border-radius: 999px;
                                    padding: 4px 10px;
                                    cursor: pointer;
                                    display: flex;
                                    align-items: center;
                                    gap: 4px;
                                "
                                :style="
                                    syncingTracking
                                        ? 'opacity:.6;cursor:not-allowed;'
                                        : ''
                                "
                            >
                                🔄
                                {{
                                    syncingTracking
                                        ? 'Memuat...'
                                        : 'Refresh Status'
                                }}
                            </button>
                        </div>

                        <!-- Courier info -->
                        <p
                            style="
                                font-size: var(--jp-text-sm);
                                color: #1d4ed8;
                                margin-bottom: var(--jp-space-3);
                            "
                        >
                            {{ order.courier }} {{ order.courier_service }}
                            <span v-if="order.estimated_days">
                                · Estimasi {{ order.estimated_days }}</span
                            >
                        </p>

                        <!-- Nomor resi jika sudah ada -->
                        <div
                            v-if="order.tracking_number"
                            style="
                                background: #fff;
                                border-radius: var(--jp-radius-lg);
                                padding: 12px 16px;
                                margin-bottom: var(--jp-space-3);
                            "
                        >
                            <p
                                style="
                                    font-size: 10px;
                                    font-weight: 600;
                                    color: #93c5fd;
                                    letter-spacing: 0.08em;
                                    margin-bottom: 4px;
                                "
                            >
                                NOMOR RESI
                            </p>
                            <p
                                style="
                                    font-family: monospace;
                                    font-size: var(--jp-text-xl);
                                    font-weight: var(--jp-fw-bold);
                                    color: #1e3a8a;
                                    letter-spacing: 0.04em;
                                "
                            >
                                {{ order.tracking_number }}
                            </p>
                        </div>

                        <!-- Belum ada resi -->
                        <div
                            v-else
                            style="
                                background: rgba(255, 255, 255, 0.6);
                                border-radius: var(--jp-radius-lg);
                                padding: 10px 14px;
                                margin-bottom: var(--jp-space-3);
                                font-size: var(--jp-text-xs);
                                color: #3b82f6;
                            "
                        >
                            Nomor resi belum tersedia. Tekan
                            <strong>Refresh Status</strong> untuk memuat
                            informasi terbaru dari kurir.
                        </div>

                        <p
                            v-if="syncTrackingMsg"
                            style="
                                font-size: var(--jp-text-xs);
                                color: #1d4ed8;
                                margin-bottom: var(--jp-space-2);
                            "
                        >
                            {{ syncTrackingMsg }}
                        </p>

                        <!-- Tracking Events Timeline -->
                        <div
                            v-if="trackingEvents.length > 0"
                            style="
                                background: #fff;
                                border-radius: var(--jp-radius-lg);
                                padding: var(--jp-space-4);
                            "
                        >
                            <p
                                style="
                                    font-size: 10px;
                                    font-weight: 600;
                                    color: #93c5fd;
                                    letter-spacing: 0.08em;
                                    margin-bottom: 12px;
                                "
                            >
                                RIWAYAT PERJALANAN PAKET
                            </p>
                            <div style="position: relative">
                                <div
                                    style="
                                        position: absolute;
                                        left: 9px;
                                        top: 0;
                                        bottom: 0;
                                        width: 2px;
                                        background: #e2e8f0;
                                    "
                                ></div>
                                <div
                                    v-for="(ev, idx) in trackingEvents"
                                    :key="idx"
                                    style="
                                        position: relative;
                                        padding-left: 28px;
                                        padding-bottom: 16px;
                                    "
                                >
                                    <div
                                        :style="{
                                            position: 'absolute',
                                            left: '4px',
                                            top: '4px',
                                            width: '12px',
                                            height: '12px',
                                            borderRadius: '50%',
                                            background:
                                                idx === 0
                                                    ? '#1d4ed8'
                                                    : '#cbd5e1',
                                            border: '2px solid white',
                                        }"
                                    ></div>
                                    <p
                                        :style="{
                                            fontSize: 'var(--jp-text-sm)',
                                            fontWeight: '600',
                                            color:
                                                idx === 0
                                                    ? '#1e3a8a'
                                                    : '#374151',
                                        }"
                                    >
                                        {{
                                            ev.logistic_status ||
                                            ev.status_name ||
                                            'Update Pengiriman'
                                        }}
                                    </p>
                                    <p
                                        v-if="ev.location"
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: #6b7280;
                                            margin-top: 2px;
                                        "
                                    >
                                        📍 {{ ev.location }}
                                    </p>
                                    <p
                                        v-if="ev.remark"
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: #6b7280;
                                            margin-top: 2px;
                                        "
                                    >
                                        {{ ev.remark }}
                                    </p>
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: #9ca3af;
                                            margin-top: 4px;
                                        "
                                    >
                                        {{
                                            ev.timestamp
                                                ? new Date(
                                                      ev.timestamp,
                                                  ).toLocaleString('id-ID')
                                                : ''
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div
                            v-else-if="!syncingTracking"
                            style="
                                background: rgba(255, 255, 255, 0.7);
                                border-radius: var(--jp-radius-lg);
                                padding: 12px 16px;
                                text-align: center;
                                font-size: var(--jp-text-xs);
                                color: #93c5fd;
                            "
                        >
                            Belum ada riwayat perjalanan paket
                        </div>
                    </div>

                    <!-- Midtrans: Pembayaran Berhasil -->
                    <div
                        v-if="
                            isMidtransOrder &&
                            [
                                'paid',
                                'processing',
                                'shipping',
                                'completed',
                            ].includes(order.status)
                        "
                        style="
                            background: #fff;
                            border: 1px solid #bbf7d0;
                            border-radius: var(--jp-radius-xl);
                            margin-bottom: var(--jp-space-4);
                            overflow: hidden;
                        "
                    >
                        <div
                            style="
                                padding: var(--jp-space-4) var(--jp-space-5);
                                background: #f0fdf4;
                                display: flex;
                                align-items: center;
                                gap: 12px;
                            "
                        >
                            <CheckCircle
                                style="
                                    width: 24px;
                                    height: 24px;
                                    color: #16a34a;
                                    flex-shrink: 0;
                                "
                            />
                            <div>
                                <p
                                    style="
                                        font-weight: var(--jp-fw-semibold);
                                        color: #15803d;
                                        font-size: var(--jp-text-base);
                                    "
                                >
                                    Pembayaran Berhasil
                                </p>
                                <p
                                    style="
                                        font-size: var(--jp-text-sm);
                                        color: #16a34a;
                                        margin-top: 2px;
                                    "
                                >
                                    Pembayaran kamu telah kami terima dan
                                    dikonfirmasi melalui Midtrans
                                    <span v-if="order.midtrans_payment_type">
                                        ·
                                        {{
                                            order.midtrans_payment_type
                                                .replace(/_/g, ' ')
                                                .replace(/\b\w/g, (c) =>
                                                    c.toUpperCase(),
                                                )
                                        }}</span
                                    >.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Faspay Payment Section -->
                    <div
                        v-if="
                            isFaspayOrder &&
                            !isFaspayInPage &&
                            order.status === 'pending'
                        "
                        style="
                            background: var(--jp-white);
                            border: 1px solid var(--jp-gray-200);
                            border-radius: var(--jp-radius-xl);
                            padding: var(--jp-space-5);
                            margin-bottom: var(--jp-space-4);
                        "
                    >
                        <h2
                            style="
                                font-size: var(--jp-text-md);
                                font-weight: var(--jp-fw-bold);
                                color: var(--jp-gray-900);
                                margin: 0 0 var(--jp-space-1);
                            "
                        >
                            Selesaikan Pembayaran
                        </h2>
                        <p
                            style="
                                font-size: var(--jp-text-sm);
                                color: var(--jp-gray-600);
                                margin: 0 0 var(--jp-space-4);
                            "
                        >
                            <template v-if="faspayChannelLabel">
                                Lanjutkan pembayaran
                                {{ faspayChannelLabel }} di halaman Faspay.
                            </template>
                            <template v-else>
                                Pilih Virtual Account, e-wallet, QRIS, atau
                                minimarket di halaman pembayaran Faspay.
                            </template>
                            <template v-if="countdown">
                                Sisa waktu:
                                <strong>{{ countdown }}</strong>
                            </template>
                        </p>
                        <p
                            v-if="faspayError || checkError"
                            role="alert"
                            style="
                                font-size: var(--jp-text-sm);
                                color: #b91c1c;
                                margin: 0 0 var(--jp-space-3);
                            "
                        >
                            {{ faspayError || checkError }}
                        </p>
                        <p
                            v-if="checkMessage"
                            style="
                                font-size: var(--jp-text-sm);
                                color: var(--jp-gray-700);
                                margin: 0 0 var(--jp-space-3);
                            "
                        >
                            {{ checkMessage }}
                        </p>
                        <div
                            style="
                                display: flex;
                                flex-wrap: wrap;
                                gap: var(--jp-space-2);
                            "
                        >
                            <button
                                type="button"
                                class="jp-btn jp-btn-accent"
                                style="
                                    flex: 2;
                                    min-width: 180px;
                                    min-height: 44px;
                                "
                                :disabled="faspayLoading"
                                @click="payWithFaspay"
                            >
                                {{
                                    faspayLoading
                                        ? 'Membuka halaman pembayaran...'
                                        : 'Bayar Sekarang'
                                }}
                            </button>
                            <button
                                type="button"
                                class="jp-btn jp-btn-outline-primary"
                                style="
                                    flex: 1;
                                    min-width: 140px;
                                    min-height: 44px;
                                "
                                :disabled="checkLoading"
                                @click="checkPaymentStatus"
                            >
                                {{
                                    checkLoading
                                        ? 'Memeriksa...'
                                        : 'Cek Pembayaran'
                                }}
                            </button>
                            <button
                                type="button"
                                class="jp-btn jp-btn-outline-primary"
                                style="
                                    flex: 1;
                                    min-width: 140px;
                                    min-height: 44px;
                                "
                                @click="changePaymentMethod"
                            >
                                Ganti Metode
                            </button>
                        </div>
                    </div>

                    <!-- Midtrans Payment Section -->
                    <div
                        v-if="
                            (isMidtransOrder || isFaspayInPage) &&
                            order.status === 'pending'
                        "
                        style="
                            background: #fff;
                            border: 1px solid #bbf7d0;
                            border-radius: var(--jp-radius-xl);
                            margin-bottom: var(--jp-space-4);
                            overflow: hidden;
                        "
                    >
                        <!-- Header -->
                        <div
                            style="
                                padding: var(--jp-space-4) var(--jp-space-5);
                                border-bottom: 1px solid #d1fae5;
                                background: #f0fdf4;
                            "
                        >
                            <h2
                                style="
                                    font-weight: var(--jp-fw-semibold);
                                    color: #15803d;
                                    display: flex;
                                    align-items: center;
                                    gap: 8px;
                                "
                            >
                                <i
                                    class="fa-solid fa-credit-card"
                                    style="color: #16a34a"
                                ></i>
                                Selesaikan Pembayaran
                            </h2>
                            <div
                                v-if="countdown"
                                style="
                                    margin-top: var(--jp-space-3);
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 8px;
                                    background: #dcfce7;
                                    border: 1px solid #86efac;
                                    border-radius: var(--jp-radius-lg);
                                    padding: 6px 14px;
                                "
                            >
                                <i
                                    class="fa-regular fa-clock"
                                    style="color: #15803d"
                                ></i>
                                <span
                                    style="
                                        font-size: var(--jp-text-sm);
                                        color: #15803d;
                                    "
                                    >Batas waktu bayar:</span
                                >
                                <span
                                    style="
                                        font-family: monospace;
                                        font-size: var(--jp-text-base);
                                        font-weight: var(--jp-fw-bold);
                                        color: #166534;
                                        letter-spacing: 0.04em;
                                    "
                                    >{{ countdown }}</span
                                >
                            </div>
                        </div>

                        <div style="padding: var(--jp-space-5)">
                            <!-- Feedback messages -->
                            <p
                                v-if="snapError"
                                style="
                                    font-size: var(--jp-text-sm);
                                    color: #dc2626;
                                    margin-bottom: var(--jp-space-3);
                                    padding: var(--jp-space-3) var(--jp-space-4);
                                    background: #fef2f2;
                                    border: 1px solid #fecaca;
                                    border-radius: var(--jp-radius-lg);
                                "
                            >
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                {{ snapError }}
                            </p>
                            <p
                                v-if="checkMessage"
                                style="
                                    font-size: var(--jp-text-sm);
                                    color: #92400e;
                                    margin-bottom: var(--jp-space-3);
                                    padding: var(--jp-space-3) var(--jp-space-4);
                                    background: #fffbeb;
                                    border: 1px solid #fde68a;
                                    border-radius: var(--jp-radius-lg);
                                "
                            >
                                <i
                                    class="fa-solid fa-circle-info"
                                    style="margin-right: 4px"
                                ></i>
                                {{ checkMessage }}
                            </p>
                            <p
                                v-if="checkError"
                                style="
                                    font-size: var(--jp-text-sm);
                                    color: #dc2626;
                                    margin-bottom: var(--jp-space-3);
                                    padding: var(--jp-space-3) var(--jp-space-4);
                                    background: #fef2f2;
                                    border: 1px solid #fecaca;
                                    border-radius: var(--jp-radius-lg);
                                "
                            >
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                {{ checkError }}
                            </p>

                            <!-- === Core API: VA Bank === -->
                            <template
                                v-if="
                                    isCoreApiPayment &&
                                    paymentDetails?.type === 'bank_transfer'
                                "
                            >
                                <div
                                    style="
                                        background: #f8fafc;
                                        border: 1px solid #e2e8f0;
                                        border-radius: var(--jp-radius-lg);
                                        padding: var(--jp-space-4);
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-500);
                                            margin-bottom: var(--jp-space-2);
                                            text-transform: uppercase;
                                            letter-spacing: 0.05em;
                                        "
                                    >
                                        Nomor Virtual Account
                                    </p>
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            justify-content: space-between;
                                            gap: var(--jp-space-3);
                                        "
                                    >
                                        <div>
                                            <p
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    font-weight: 700;
                                                    color: var(--jp-gray-500);
                                                    text-transform: uppercase;
                                                    letter-spacing: 0.05em;
                                                "
                                            >
                                                {{
                                                    (
                                                        paymentDetails?.bank ??
                                                        ''
                                                    ).toUpperCase()
                                                }}
                                            </p>
                                            <p
                                                style="
                                                    font-family: monospace;
                                                    font-size: 1.25rem;
                                                    font-weight: 700;
                                                    color: var(--jp-gray-900);
                                                    letter-spacing: 0.08em;
                                                    margin-top: 2px;
                                                "
                                            >
                                                {{ paymentDetails?.va_number }}
                                            </p>
                                        </div>
                                        <button
                                            @click="
                                                copyToClipboard(
                                                    paymentDetails?.va_number ??
                                                        '',
                                                    'va',
                                                )
                                            "
                                            style="
                                                padding: 8px 16px;
                                                background: var(--jp-primary);
                                                color: #fff;
                                                border: none;
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                                font-size: var(--jp-text-sm);
                                                font-weight: 600;
                                                cursor: pointer;
                                                flex-shrink: 0;
                                                display: flex;
                                                align-items: center;
                                                gap: 6px;
                                            "
                                        >
                                            <i
                                                :class="
                                                    copiedKey === 'va'
                                                        ? 'fa-solid fa-check'
                                                        : 'fa-regular fa-copy'
                                                "
                                            ></i>
                                            {{
                                                copiedKey === 'va'
                                                    ? 'Disalin!'
                                                    : 'Salin'
                                            }}
                                        </button>
                                    </div>
                                </div>
                                <p
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-500);
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    Transfer tepat sesuai nominal. Pembayaran
                                    dikonfirmasi otomatis.
                                </p>
                            </template>

                            <!-- === Core API: QRIS === -->
                            <template
                                v-else-if="
                                    isCoreApiPayment &&
                                    paymentDetails?.type === 'qris'
                                "
                            >
                                <div
                                    style="
                                        text-align: center;
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    <!-- qr_direct_url: publicly accessible (merchants-app Midtrans), tidak butuh auth -->
                                    <!-- Fallback ke proxy jika v2 URL tidak ada -->
                                    <img
                                        :src="
                                            paymentDetails?.qr_direct_url ??
                                            route(
                                                'orders.qr-image',
                                                order.order_number,
                                            )
                                        "
                                        alt="QRIS"
                                        style="
                                            width: 220px;
                                            height: 220px;
                                            border: 2px solid #e2e8f0;
                                            border-radius: var(--jp-radius-lg);
                                            display: inline-block;
                                            background: #f8fafc;
                                        "
                                    />
                                    <p
                                        style="
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-600);
                                            margin-top: var(--jp-space-3);
                                        "
                                    >
                                        Scan QR code di atas menggunakan
                                        aplikasi e-wallet atau mobile banking
                                        apapun.
                                    </p>
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                            margin-top: 4px;
                                        "
                                    >
                                        Berlaku sampai
                                        {{ paymentDetails?.expiry_time ?? '-' }}
                                    </p>
                                </div>
                            </template>

                            <!-- === Core API: GoPay / ShopeePay === -->
                            <template
                                v-else-if="
                                    isCoreApiPayment &&
                                    (paymentDetails?.type === 'gopay' ||
                                        paymentDetails?.type === 'shopeepay')
                                "
                            >
                                <div
                                    style="
                                        text-align: center;
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    <img
                                        :src="
                                            paymentDetails?.qr_direct_url ??
                                            route(
                                                'orders.qr-image',
                                                order.order_number,
                                            )
                                        "
                                        alt="QR Code"
                                        style="
                                            width: 220px;
                                            height: 220px;
                                            border: 2px solid #e2e8f0;
                                            border-radius: var(--jp-radius-lg);
                                            display: inline-block;
                                            background: #f8fafc;
                                        "
                                    />
                                    <p
                                        style="
                                            font-size: var(--jp-text-sm);
                                            color: var(--jp-gray-600);
                                            margin-top: var(--jp-space-3);
                                        "
                                    >
                                        Scan QR atau buka aplikasi
                                        {{
                                            paymentDetails?.type === 'gopay'
                                                ? 'GoPay/Gojek'
                                                : 'ShopeePay'
                                        }}.
                                    </p>
                                    <a
                                        v-if="paymentDetails?.deeplink_url"
                                        :href="paymentDetails.deeplink_url"
                                        style="
                                            display: inline-flex;
                                            align-items: center;
                                            gap: 6px;
                                            margin-top: var(--jp-space-3);
                                            padding: 10px 20px;
                                            background: #16a34a;
                                            color: #fff;
                                            border-radius: var(--jp-radius-lg);
                                            font-size: var(--jp-text-sm);
                                            font-weight: 600;
                                            text-decoration: none;
                                        "
                                    >
                                        <i
                                            class="fa-solid fa-mobile-screen"
                                        ></i>
                                        Buka
                                        {{
                                            paymentDetails?.type === 'gopay'
                                                ? 'GoPay'
                                                : 'ShopeePay'
                                        }}
                                    </a>
                                </div>
                            </template>

                            <!-- === Core API: Minimarket === -->
                            <template
                                v-else-if="
                                    isCoreApiPayment &&
                                    paymentDetails?.type === 'cstore'
                                "
                            >
                                <div
                                    style="
                                        background: #f8fafc;
                                        border: 1px solid #e2e8f0;
                                        border-radius: var(--jp-radius-lg);
                                        padding: var(--jp-space-4);
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-500);
                                            margin-bottom: var(--jp-space-2);
                                            text-transform: uppercase;
                                            letter-spacing: 0.05em;
                                        "
                                    >
                                        Kode Pembayaran
                                        {{ paymentDetails?.store }}
                                    </p>
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            justify-content: space-between;
                                            gap: var(--jp-space-3);
                                        "
                                    >
                                        <p
                                            style="
                                                font-family: monospace;
                                                font-size: 1.25rem;
                                                font-weight: 700;
                                                color: var(--jp-gray-900);
                                                letter-spacing: 0.08em;
                                            "
                                        >
                                            {{ paymentDetails?.payment_code }}
                                        </p>
                                        <button
                                            @click="
                                                copyToClipboard(
                                                    paymentDetails?.payment_code ??
                                                        '',
                                                    'code',
                                                )
                                            "
                                            style="
                                                padding: 8px 16px;
                                                background: var(--jp-primary);
                                                color: #fff;
                                                border: none;
                                                border-radius: var(
                                                    --jp-radius-lg
                                                );
                                                font-size: var(--jp-text-sm);
                                                font-weight: 600;
                                                cursor: pointer;
                                                flex-shrink: 0;
                                                display: flex;
                                                align-items: center;
                                                gap: 6px;
                                            "
                                        >
                                            <i
                                                :class="
                                                    copiedKey === 'code'
                                                        ? 'fa-solid fa-check'
                                                        : 'fa-regular fa-copy'
                                                "
                                            ></i>
                                            {{
                                                copiedKey === 'code'
                                                    ? 'Disalin!'
                                                    : 'Salin'
                                            }}
                                        </button>
                                    </div>
                                </div>
                                <p
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: var(--jp-gray-500);
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    Tunjukkan kode ini ke kasir
                                    {{ paymentDetails?.store }}.
                                </p>
                            </template>

                            <!-- === Snap popup (credit card, paylater, atau tidak ada method dipilih) === -->
                            <template v-else-if="!isCoreApiPayment">
                                <p
                                    style="
                                        font-size: var(--jp-text-sm);
                                        color: #16a34a;
                                        margin-bottom: var(--jp-space-4);
                                    "
                                >
                                    Klik tombol di bawah untuk membuka halaman
                                    pembayaran.
                                </p>
                                <button
                                    @click="payNow"
                                    :disabled="snapLoading"
                                    style="
                                        width: 100%;
                                        padding: 14px 20px;
                                        background: #16a34a;
                                        color: #fff;
                                        border: none;
                                        border-radius: var(--jp-radius-lg);
                                        font-size: var(--jp-text-base);
                                        font-weight: var(--jp-fw-bold);
                                        cursor: pointer;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        gap: 8px;
                                        transition: opacity 0.15s;
                                    "
                                    :style="
                                        snapLoading
                                            ? 'opacity:.6;cursor:not-allowed;'
                                            : 'opacity:1;'
                                    "
                                >
                                    <i
                                        :class="
                                            snapLoading
                                                ? 'fa-solid fa-spinner fa-spin'
                                                : 'fa-solid fa-lock'
                                        "
                                    ></i>
                                    {{
                                        snapLoading
                                            ? 'Memuat...'
                                            : 'Bayar Sekarang'
                                    }}
                                </button>
                            </template>

                            <!-- Tombol Cek Status untuk Core API -->
                            <button
                                v-if="isCoreApiPayment"
                                @click="checkPaymentStatus"
                                :disabled="checkLoading"
                                style="
                                    width: 100%;
                                    margin-top: var(--jp-space-3);
                                    padding: 11px 20px;
                                    background: #16a34a;
                                    color: #fff;
                                    border: none;
                                    border-radius: var(--jp-radius-lg);
                                    font-size: var(--jp-text-sm);
                                    font-weight: 700;
                                    cursor: pointer;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    gap: 8px;
                                    transition: opacity 0.15s;
                                "
                                :style="
                                    checkLoading
                                        ? 'opacity:.6;cursor:not-allowed;'
                                        : 'opacity:1;'
                                "
                            >
                                <i
                                    :class="
                                        checkLoading
                                            ? 'fa-solid fa-spinner fa-spin'
                                            : 'fa-solid fa-circle-check'
                                    "
                                ></i>
                                {{
                                    checkLoading
                                        ? 'Mengecek...'
                                        : 'Cek Status Pembayaran'
                                }}
                            </button>

                            <!-- Ganti Metode -->
                            <button
                                @click="changePaymentMethod"
                                :disabled="snapLoading || checkLoading"
                                style="
                                    width: 100%;
                                    margin-top: var(--jp-space-2);
                                    padding: 10px 20px;
                                    background: transparent;
                                    color: #6b7280;
                                    border: 1.5px solid #d1d5db;
                                    border-radius: var(--jp-radius-lg);
                                    font-size: var(--jp-text-sm);
                                    font-weight: var(--jp-fw-medium);
                                    cursor: pointer;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    gap: 8px;
                                    transition: all 0.15s;
                                "
                                :style="
                                    snapLoading || checkLoading
                                        ? 'opacity:.5;cursor:not-allowed;'
                                        : 'opacity:1;'
                                "
                            >
                                <i class="fa-solid fa-arrows-rotate"></i>
                                Ganti Metode Pembayaran
                            </button>

                            <p
                                style="
                                    font-size: var(--jp-text-xs);
                                    color: var(--jp-gray-400);
                                    text-align: center;
                                    margin-top: var(--jp-space-3);
                                "
                            >
                                <i
                                    class="fa-solid fa-shield-halved"
                                    style="margin-right: 3px"
                                ></i>
                                Pembayaran aman & terenkripsi via
                                {{ isFaspayInPage ? 'Faspay' : 'Midtrans' }}
                            </p>
                        </div>
                    </div>

                    <!-- Payment Proof Upload (pending & reviewing — reviewing = sudah upload, bisa ganti) -->
                    <!-- Sembunyikan untuk pesanan Midtrans (pembayaran lewat gateway, bukan manual) -->
                    <div
                        v-if="
                            ['pending', 'reviewing'].includes(order.status) &&
                            !isMidtransOrder &&
                            !isFaspayOrder
                        "
                        style="
                            background: #fff;
                            border: 1px solid var(--jp-gray-200);
                            border-radius: var(--jp-radius-xl);
                            margin-bottom: var(--jp-space-4);
                            overflow: hidden;
                        "
                    >
                        <div
                            style="
                                padding: var(--jp-space-4) var(--jp-space-5);
                                border-bottom: 1px solid var(--jp-gray-100);
                                background: var(--jp-gray-50);
                            "
                        >
                            <h2
                                style="
                                    font-weight: var(--jp-fw-semibold);
                                    color: var(--jp-gray-800);
                                    display: flex;
                                    align-items: center;
                                    gap: 8px;
                                "
                            >
                                <CreditCard
                                    style="
                                        width: 18px;
                                        height: 18px;
                                        color: var(--jp-primary);
                                    "
                                />
                                Upload Bukti Pembayaran
                            </h2>
                            <p
                                style="
                                    font-size: var(--jp-text-sm);
                                    color: var(--jp-gray-500);
                                    margin-top: 4px;
                                "
                            >
                                {{
                                    matchedBanks.length > 1
                                        ? 'Transfer ke salah satu rekening berikut'
                                        : 'Transfer ke rekening berikut'
                                }}, lalu upload bukti transfer.
                            </p>
                            <div
                                v-if="countdown"
                                style="
                                    margin-top: var(--jp-space-3);
                                    display: inline-flex;
                                    align-items: center;
                                    gap: 8px;
                                    background: #fef9c3;
                                    border: 1px solid #fde047;
                                    border-radius: var(--jp-radius-lg);
                                    padding: 6px 14px;
                                "
                            >
                                <i
                                    class="fa-regular fa-clock"
                                    style="color: #854d0e"
                                ></i>
                                <span
                                    style="
                                        font-size: var(--jp-text-sm);
                                        color: #854d0e;
                                    "
                                    >Batas waktu bayar:</span
                                >
                                <span
                                    style="
                                        font-family: monospace;
                                        font-size: var(--jp-text-base);
                                        font-weight: var(--jp-fw-bold);
                                        color: #713f12;
                                        letter-spacing: 0.04em;
                                    "
                                    >{{ countdown }}</span
                                >
                            </div>
                        </div>
                        <div style="padding: var(--jp-space-5)">
                            <!-- Bank Accounts — hanya rekening sesuai pilihan user -->
                            <div
                                v-if="matchedBanks.length > 0"
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-2);
                                    margin-bottom: var(--jp-space-4);
                                "
                            >
                                <div
                                    v-for="bank in matchedBanks"
                                    :key="bank.account_number"
                                    style="
                                        display: flex;
                                        align-items: center;
                                        justify-content: space-between;
                                        background: var(--jp-gray-50);
                                        border: 1px solid var(--jp-gray-100);
                                        border-radius: var(--jp-radius-lg);
                                        padding: 12px 16px;
                                        flex-wrap: wrap;
                                        gap: 8px;
                                    "
                                >
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            gap: 10px;
                                            flex-wrap: wrap;
                                        "
                                    >
                                        <span
                                            style="
                                                font-weight: var(--jp-fw-bold);
                                                color: var(--jp-gray-800);
                                                font-size: var(--jp-text-sm);
                                                min-width: 60px;
                                            "
                                            >{{ bank.bank }}</span
                                        >
                                        <span
                                            style="
                                                width: 1px;
                                                height: 20px;
                                                background: var(--jp-gray-200);
                                            "
                                        ></span>
                                        <span
                                            style="
                                                font-family: monospace;
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-gray-700);
                                                letter-spacing: 0.04em;
                                            "
                                            >{{ bank.account_number }}</span
                                        >
                                    </div>
                                    <span
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-500);
                                        "
                                        >a.n. {{ bank.account_name }}</span
                                    >
                                </div>
                            </div>

                            <!-- Upload area -->
                            <div
                                v-if="
                                    (uploadSuccess || order.payment_proof) &&
                                    !replaceProof
                                "
                                style="
                                    background: #f0fdf4;
                                    border: 1px solid #bbf7d0;
                                    border-radius: var(--jp-radius-lg);
                                    padding: var(--jp-space-4);
                                    display: flex;
                                    align-items: center;
                                    justify-content: space-between;
                                    gap: 10px;
                                    flex-wrap: wrap;
                                "
                            >
                                <div
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 10px;
                                    "
                                >
                                    <CheckCircle
                                        style="
                                            width: 20px;
                                            height: 20px;
                                            color: #16a34a;
                                            flex-shrink: 0;
                                        "
                                    />
                                    <div>
                                        <p
                                            style="
                                                font-size: var(--jp-text-sm);
                                                color: #15803d;
                                                font-weight: var(
                                                    --jp-fw-medium
                                                );
                                            "
                                        >
                                            Bukti pembayaran berhasil diupload.
                                        </p>
                                        <p
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: #16a34a;
                                                margin-top: 1px;
                                            "
                                        >
                                            Kami akan segera memverifikasi
                                            pembayaran Anda.
                                        </p>
                                    </div>
                                </div>
                                <button
                                    @click="replaceProof = true"
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: #6b7280;
                                        background: none;
                                        border: 1px solid #d1d5db;
                                        border-radius: 6px;
                                        padding: 4px 10px;
                                        cursor: pointer;
                                    "
                                >
                                    Ganti
                                </button>
                            </div>
                            <template v-else>
                                <label style="display: block; cursor: pointer">
                                    <div
                                        :style="[
                                            'border:2px dashed;border-radius:var(--jp-radius-lg);padding:var(--jp-space-8) var(--jp-space-5);text-align:center;transition:all .2s;',
                                            proofFile
                                                ? 'border-color:var(--jp-primary);background:var(--jp-primary-subtle);'
                                                : 'border-color:var(--jp-gray-200);background:var(--jp-gray-50);',
                                        ]"
                                    >
                                        <img
                                            v-if="proofPreview"
                                            :src="proofPreview"
                                            style="
                                                max-height: 160px;
                                                margin: 0 auto var(--jp-space-3);
                                                border-radius: 8px;
                                                display: block;
                                            "
                                        />
                                        <Upload
                                            v-else
                                            style="
                                                width: 36px;
                                                height: 36px;
                                                color: var(--jp-gray-300);
                                                margin: 0 auto var(--jp-space-3);
                                                display: block;
                                            "
                                        />
                                        <p
                                            style="
                                                font-size: var(--jp-text-sm);
                                                color: var(--jp-gray-600);
                                                font-weight: var(
                                                    --jp-fw-medium
                                                );
                                            "
                                        >
                                            {{
                                                proofFile
                                                    ? proofFile.name
                                                    : 'Klik untuk pilih foto/PDF bukti transfer'
                                            }}
                                        </p>
                                        <p
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-400);
                                                margin-top: 4px;
                                            "
                                        >
                                            JPG, PNG, PDF · Maks. 5MB
                                        </p>
                                    </div>
                                    <input
                                        type="file"
                                        style="display: none"
                                        accept=".jpg,.jpeg,.png,.pdf"
                                        @change="onFileChange"
                                    />
                                </label>
                                <p
                                    v-if="uploadError"
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: #dc2626;
                                        margin-top: 8px;
                                    "
                                >
                                    {{ uploadError }}
                                </p>
                                <button
                                    v-if="proofFile"
                                    @click="uploadProof"
                                    :disabled="uploading"
                                    class="jp-btn jp-btn-primary"
                                    style="
                                        width: 100%;
                                        margin-top: var(--jp-space-3);
                                    "
                                >
                                    {{
                                        uploading
                                            ? 'Mengupload...'
                                            : 'Kirim Bukti Pembayaran'
                                    }}
                                </button>
                            </template>

                            <!-- Ganti Metode -->
                            <button
                                @click="openChangeMethodModal"
                                style="
                                    width: 100%;
                                    margin-top: var(--jp-space-3);
                                    padding: 10px 20px;
                                    background: transparent;
                                    color: #6b7280;
                                    border: 1.5px solid #d1d5db;
                                    border-radius: var(--jp-radius-lg);
                                    font-size: var(--jp-text-sm);
                                    font-weight: var(--jp-fw-medium);
                                    cursor: pointer;
                                    display: flex;
                                    align-items: center;
                                    justify-content: center;
                                    gap: 8px;
                                    transition: all 0.15s;
                                "
                            >
                                <i class="fa-solid fa-arrows-rotate"></i>
                                Ganti Metode Pembayaran
                            </button>
                        </div>
                    </div>

                    <!-- Items + Summary -->
                    <div
                        style="
                            background: #fff;
                            border: 1px solid var(--jp-gray-200);
                            border-radius: var(--jp-radius-xl);
                            margin-bottom: var(--jp-space-4);
                            overflow: hidden;
                        "
                    >
                        <div
                            style="
                                padding: var(--jp-space-4) var(--jp-space-5);
                                border-bottom: 1px solid var(--jp-gray-100);
                                background: var(--jp-gray-50);
                            "
                        >
                            <h2
                                style="
                                    font-weight: var(--jp-fw-semibold);
                                    color: var(--jp-gray-800);
                                    display: flex;
                                    align-items: center;
                                    gap: 8px;
                                "
                            >
                                <Package
                                    style="
                                        width: 18px;
                                        height: 18px;
                                        color: var(--jp-primary);
                                    "
                                />
                                Item Pesanan
                            </h2>
                        </div>
                        <div style="divide-y: 1px solid var(--jp-gray-100)">
                            <div
                                v-for="item in order.items"
                                :key="item.id"
                                style="
                                    display: flex;
                                    align-items: center;
                                    gap: var(--jp-space-3);
                                    padding: var(--jp-space-3) var(--jp-space-5);
                                    border-bottom: 1px solid var(--jp-gray-50);
                                "
                            >
                                <img
                                    v-if="item.product_image"
                                    :src="item.product_image"
                                    :alt="item.product_name"
                                    style="
                                        width: 56px;
                                        height: 56px;
                                        border-radius: 10px;
                                        object-fit: cover;
                                        background: var(--jp-gray-100);
                                        flex-shrink: 0;
                                    "
                                />
                                <div
                                    v-else
                                    style="
                                        width: 56px;
                                        height: 56px;
                                        border-radius: 10px;
                                        background: var(--jp-gray-100);
                                        flex-shrink: 0;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                    "
                                >
                                    <Package
                                        style="
                                            width: 22px;
                                            height: 22px;
                                            color: var(--jp-gray-300);
                                        "
                                    />
                                </div>
                                <div style="flex: 1; min-width: 0">
                                    <p
                                        style="
                                            margin: 0;
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-medium);
                                            color: var(--jp-gray-800);
                                            white-space: nowrap;
                                            overflow: hidden;
                                            text-overflow: ellipsis;
                                        "
                                    >
                                        {{ item.product_name }}
                                    </p>
                                    <p
                                        v-if="item.variant_label"
                                        style="
                                            margin: 1px 0 0;
                                            font-size: var(--jp-text-xs);
                                            color: #6366f1;
                                        "
                                    >
                                        {{ item.variant_label }}
                                    </p>
                                    <p
                                        style="
                                            margin: 1px 0 0;
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-500);
                                        "
                                    >
                                        {{ item.quantity }} ×
                                        {{ fmt(item.price_at_purchase) }}
                                    </p>
                                </div>
                                <p
                                    style="
                                        font-size: var(--jp-text-sm);
                                        font-weight: var(--jp-fw-semibold);
                                        color: var(--jp-gray-800);
                                        flex-shrink: 0;
                                    "
                                >
                                    {{ fmt(item.subtotal) }}
                                </p>
                            </div>
                        </div>
                        <!-- Totals -->
                        <div
                            style="
                                padding: var(--jp-space-4) var(--jp-space-5);
                                background: var(--jp-gray-50);
                                border-top: 1px solid var(--jp-gray-100);
                            "
                        >
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-2);
                                "
                            >
                                <div
                                    style="
                                        display: flex;
                                        justify-content: space-between;
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-gray-600);
                                    "
                                >
                                    <span>Subtotal Produk</span
                                    ><span>{{
                                        fmt(order.total_product_price)
                                    }}</span>
                                </div>
                                <div
                                    v-if="order.voucher_discount > 0"
                                    style="
                                        display: flex;
                                        justify-content: space-between;
                                        font-size: var(--jp-text-sm);
                                        color: #16a34a;
                                    "
                                >
                                    <span
                                        >Diskon Voucher
                                        <span
                                            v-if="order.voucher_code"
                                            style="
                                                font-family: monospace;
                                                font-size: 11px;
                                            "
                                            >({{ order.voucher_code }})</span
                                        ></span
                                    >
                                    <span
                                        >-{{
                                            fmt(order.voucher_discount)
                                        }}</span
                                    >
                                </div>
                                <div
                                    style="
                                        display: flex;
                                        justify-content: space-between;
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-gray-600);
                                    "
                                >
                                    <span
                                        >Ongkos Kirim
                                        <span
                                            v-if="order.shipping_voucher_code"
                                            style="
                                                font-size: 11px;
                                                color: #16a34a;
                                                font-family: monospace;
                                            "
                                            >({{
                                                order.shipping_voucher_code
                                            }})</span
                                        >
                                    </span>
                                    <span
                                        style="
                                            display: flex;
                                            align-items: center;
                                            gap: 6px;
                                        "
                                    >
                                        <span
                                            v-if="
                                                order.shipping_voucher_discount >
                                                0
                                            "
                                            style="
                                                text-decoration: line-through;
                                                color: #9ca3af;
                                                font-size: 12px;
                                            "
                                        >
                                            {{
                                                fmt(
                                                    order.shipping_cost +
                                                        order.shipping_voucher_discount,
                                                )
                                            }}
                                        </span>
                                        <span
                                            :style="
                                                order.shipping_cost === 0
                                                    ? 'color:#16a34a;font-weight:600;'
                                                    : ''
                                            "
                                        >
                                            {{
                                                order.shipping_cost > 0
                                                    ? fmt(order.shipping_cost)
                                                    : 'GRATIS'
                                            }}
                                        </span>
                                    </span>
                                </div>
                                <div
                                    v-if="order.service_fee > 0"
                                    style="
                                        display: flex;
                                        justify-content: space-between;
                                        font-size: var(--jp-text-sm);
                                        color: var(--jp-gray-600);
                                    "
                                >
                                    <span>Biaya Layanan</span>
                                    <span>{{ fmt(order.service_fee) }}</span>
                                </div>
                                <div
                                    style="
                                        display: flex;
                                        justify-content: space-between;
                                        font-size: var(--jp-text-base);
                                        font-weight: var(--jp-fw-bold);
                                        color: var(--jp-gray-900);
                                        padding-top: var(--jp-space-2);
                                        border-top: 1px solid var(--jp-gray-200);
                                        margin-top: var(--jp-space-1);
                                    "
                                >
                                    <span>Total Pembayaran</span>
                                    <span style="color: var(--jp-primary)">{{
                                        fmt(order.grand_total)
                                    }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Delivery & Notes row -->
                    <div
                        style="
                            display: grid;
                            grid-template-columns: 1fr;
                            gap: var(--jp-space-4);
                            margin-bottom: var(--jp-space-4);
                        "
                    >
                        <!-- Shipping Address -->
                        <div
                            v-if="shippingDisplay || order.receiver_name"
                            style="
                                background: #fff;
                                border: 1px solid var(--jp-gray-200);
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-5);
                            "
                        >
                            <h2
                                style="
                                    font-weight: var(--jp-fw-semibold);
                                    color: var(--jp-gray-800);
                                    display: flex;
                                    align-items: center;
                                    gap: 8px;
                                    margin-bottom: var(--jp-space-3);
                                    font-size: var(--jp-text-sm);
                                "
                            >
                                <MapPin
                                    style="
                                        width: 16px;
                                        height: 16px;
                                        color: var(--jp-primary);
                                        flex-shrink: 0;
                                    "
                                />
                                Alamat Pengiriman
                            </h2>
                            <p
                                style="
                                    font-weight: var(--jp-fw-medium);
                                    color: var(--jp-gray-800);
                                    font-size: var(--jp-text-sm);
                                "
                            >
                                {{
                                    order.address?.receiver_name ??
                                    order.receiver_name
                                }}
                                <span
                                    v-if="
                                        order.address?.phone_number ??
                                        order.receiver_phone
                                    "
                                    style="
                                        font-weight: 400;
                                        color: var(--jp-gray-500);
                                    "
                                >
                                    ·
                                    {{
                                        order.address?.phone_number ??
                                        order.receiver_phone
                                    }}</span
                                >
                            </p>
                            <p
                                v-if="shippingDisplay"
                                style="
                                    font-size: var(--jp-text-sm);
                                    color: var(--jp-gray-600);
                                    margin-top: 4px;
                                    line-height: 1.5;
                                "
                            >
                                {{ shippingDisplay }}
                            </p>
                            <div
                                v-if="order.courier"
                                style="
                                    margin-top: var(--jp-space-3);
                                    padding-top: var(--jp-space-3);
                                    border-top: 1px solid var(--jp-gray-100);
                                    font-size: var(--jp-text-xs);
                                    color: var(--jp-gray-500);
                                "
                            >
                                <Truck
                                    style="
                                        width: 12px;
                                        height: 12px;
                                        display: inline;
                                        margin-right: 4px;
                                    "
                                />
                                {{ order.courier }} {{ order.courier_service }}
                                <span v-if="order.estimated_days">
                                    · Estimasi {{ order.estimated_days }}</span
                                >
                            </div>
                        </div>

                        <!-- Notes -->
                        <div
                            v-if="order.notes"
                            style="
                                background: #fff;
                                border: 1px solid var(--jp-gray-200);
                                border-radius: var(--jp-radius-xl);
                                padding: var(--jp-space-5);
                            "
                        >
                            <h2
                                style="
                                    font-weight: var(--jp-fw-semibold);
                                    color: var(--jp-gray-800);
                                    display: flex;
                                    align-items: center;
                                    gap: 8px;
                                    margin-bottom: var(--jp-space-2);
                                    font-size: var(--jp-text-sm);
                                "
                            >
                                <FileText
                                    style="
                                        width: 16px;
                                        height: 16px;
                                        color: var(--jp-primary);
                                    "
                                />
                                Catatan
                            </h2>
                            <p
                                style="
                                    font-size: var(--jp-text-sm);
                                    color: var(--jp-gray-600);
                                    line-height: 1.5;
                                "
                            >
                                {{ order.notes }}
                            </p>
                        </div>
                    </div>

                    <!-- Status History -->
                    <div
                        style="
                            background: #fff;
                            border: 1px solid var(--jp-gray-200);
                            border-radius: var(--jp-radius-xl);
                            overflow: hidden;
                        "
                    >
                        <div
                            style="
                                padding: var(--jp-space-4) var(--jp-space-5);
                                border-bottom: 1px solid var(--jp-gray-100);
                                background: var(--jp-gray-50);
                            "
                        >
                            <h2
                                style="
                                    font-weight: var(--jp-fw-semibold);
                                    color: var(--jp-gray-800);
                                    font-size: var(--jp-text-sm);
                                "
                            >
                                Riwayat Status
                            </h2>
                        </div>
                        <div
                            style="padding: var(--jp-space-4) var(--jp-space-5)"
                        >
                            <div
                                v-for="(h, i) in [
                                    ...order.status_histories,
                                ].reverse()"
                                :key="h.created_at"
                                style="
                                    display: flex;
                                    gap: var(--jp-space-3);
                                    align-items: flex-start;
                                    position: relative;
                                "
                                :style="
                                    i < order.status_histories.length - 1
                                        ? 'padding-bottom:var(--jp-space-4);'
                                        : ''
                                "
                            >
                                <!-- line -->
                                <div
                                    v-if="i < order.status_histories.length - 1"
                                    style="
                                        position: absolute;
                                        left: 13px;
                                        top: 28px;
                                        bottom: 0;
                                        width: 2px;
                                        background: var(--jp-gray-100);
                                        z-index: 0;
                                    "
                                ></div>
                                <div
                                    :class="[
                                        STATUS_CONFIG[h.status]?.bg ??
                                            'bg-gray-100',
                                        STATUS_CONFIG[h.status]?.text ??
                                            'text-gray-600',
                                    ]"
                                    style="
                                        width: 28px;
                                        height: 28px;
                                        border-radius: 50%;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        flex-shrink: 0;
                                        z-index: 1;
                                    "
                                >
                                    <component
                                        :is="
                                            STATUS_CONFIG[h.status]?.icon ??
                                            AlertCircle
                                        "
                                        style="width: 13px; height: 13px"
                                    />
                                </div>
                                <div style="flex: 1; padding-top: 4px">
                                    <p
                                        style="
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-medium);
                                            color: var(--jp-gray-800);
                                        "
                                    >
                                        {{ h.status_label }}
                                    </p>
                                    <p
                                        v-if="h.note"
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-500);
                                            margin-top: 2px;
                                        "
                                    >
                                        {{ h.note }}
                                    </p>
                                    <p
                                        style="
                                            font-size: var(--jp-text-xs);
                                            color: var(--jp-gray-400);
                                            margin-top: 2px;
                                        "
                                    >
                                        {{ h.created_at }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- Modal: Ganti Metode Pembayaran -->
        <Teleport to="body">
            <div
                v-if="showChangeMethodModal"
                style="
                    position: fixed;
                    inset: 0;
                    z-index: 9999;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    padding: 16px;
                "
                @click.self="closeChangeMethodModal"
            >
                <div
                    style="
                        position: absolute;
                        inset: 0;
                        background: rgba(0, 0, 0, 0.45);
                        backdrop-filter: blur(2px);
                    "
                    @click="closeChangeMethodModal"
                ></div>
                <div
                    style="
                        position: relative;
                        width: 100%;
                        max-width: 480px;
                        background: #fff;
                        border-radius: var(--jp-radius-xl);
                        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
                        display: flex;
                        flex-direction: column;
                        max-height: calc(100vh - 32px);
                        overflow: hidden;
                    "
                >
                    <!-- Modal Header (sticky) -->
                    <div
                        style="
                            padding: var(--jp-space-4) var(--jp-space-5);
                            border-bottom: 1px solid var(--jp-gray-100);
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            background: var(--jp-gray-50);
                            flex-shrink: 0;
                        "
                    >
                        <h3
                            style="
                                font-size: var(--jp-text-base);
                                font-weight: var(--jp-fw-semibold);
                                color: var(--jp-gray-800);
                                margin: 0;
                            "
                        >
                            <i
                                class="fa-solid fa-arrows-rotate"
                                style="
                                    color: var(--jp-primary);
                                    margin-right: 8px;
                                "
                            ></i>
                            Ganti Metode Pembayaran
                        </h3>
                        <button
                            @click="closeChangeMethodModal"
                            style="
                                border: none;
                                background: none;
                                color: var(--jp-gray-400);
                                font-size: 18px;
                                cursor: pointer;
                                padding: 4px;
                                line-height: 1;
                            "
                        >
                            &times;
                        </button>
                    </div>

                    <!-- Scrollable body -->
                    <div
                        style="
                            overflow-y: auto;
                            flex: 1;
                            min-height: 0;
                            padding: var(--jp-space-5);
                        "
                    >
                        <p
                            v-if="modalError"
                            style="
                                font-size: var(--jp-text-sm);
                                color: #dc2626;
                                margin-bottom: var(--jp-space-4);
                                padding: var(--jp-space-3) var(--jp-space-4);
                                background: #fef2f2;
                                border: 1px solid #fecaca;
                                border-radius: var(--jp-radius-lg);
                            "
                        >
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            {{ modalError }}
                        </p>

                        <!-- Langkah 1: Pilih jenis pembayaran -->
                        <template v-if="modalStep === 1">
                            <p
                                style="
                                    font-size: var(--jp-text-sm);
                                    font-weight: var(--jp-fw-semibold);
                                    color: var(--jp-gray-700);
                                    margin-bottom: var(--jp-space-3);
                                "
                            >
                                Pilih jenis pembayaran
                            </p>
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-2);
                                "
                            >
                                <label
                                    :style="[
                                        'display:flex;align-items:center;gap:var(--jp-space-3);padding:14px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;',
                                        modalPaymentType === 'bank_transfer'
                                            ? 'background:#eff6ff;border:2px solid var(--jp-primary);'
                                            : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        name="modal_payment_type"
                                        value="bank_transfer"
                                        v-model="modalPaymentType"
                                        style="
                                            width: 16px;
                                            height: 16px;
                                            accent-color: var(--jp-primary);
                                            flex-shrink: 0;
                                        "
                                    />
                                    <i
                                        class="fa-solid fa-building-columns"
                                        style="
                                            color: var(--jp-primary);
                                            font-size: 18px;
                                            flex-shrink: 0;
                                        "
                                    ></i>
                                    <div style="flex: 1">
                                        <div
                                            style="
                                                font-size: var(--jp-text-sm);
                                                font-weight: var(--jp-fw-bold);
                                                color: var(--jp-gray-800);
                                            "
                                        >
                                            Transfer Bank Manual
                                        </div>
                                        <div
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-500);
                                                margin-top: 1px;
                                            "
                                        >
                                            Upload bukti transfer, dikonfirmasi
                                            oleh admin
                                        </div>
                                    </div>
                                </label>
                                <label
                                    v-if="paymentGateways.midtrans"
                                    :style="[
                                        'display:flex;align-items:center;gap:var(--jp-space-3);padding:14px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;',
                                        modalPaymentType === 'midtrans'
                                            ? 'background:#f0fdf4;border:2px solid #22c55e;'
                                            : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        name="modal_payment_type"
                                        value="midtrans"
                                        v-model="modalPaymentType"
                                        style="
                                            width: 16px;
                                            height: 16px;
                                            accent-color: #22c55e;
                                            flex-shrink: 0;
                                        "
                                    />
                                    <i
                                        class="fa-solid fa-credit-card"
                                        style="
                                            color: #22c55e;
                                            font-size: 18px;
                                            flex-shrink: 0;
                                        "
                                    ></i>
                                    <div style="flex: 1">
                                        <div
                                            style="
                                                font-size: var(--jp-text-sm);
                                                font-weight: var(--jp-fw-bold);
                                                color: var(--jp-gray-800);
                                            "
                                        >
                                            Bayar via Midtrans
                                            <span
                                                style="
                                                    margin-left: 6px;
                                                    font-size: 10px;
                                                    background: #dcfce7;
                                                    color: #15803d;
                                                    padding: 1px 8px;
                                                    border-radius: 999px;
                                                    font-weight: 700;
                                                "
                                                >Otomatis</span
                                            >
                                        </div>
                                        <div
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-500);
                                                margin-top: 1px;
                                            "
                                        >
                                            VA, QRIS, GoPay, ShopeePay, Kartu
                                            Kredit, dll
                                        </div>
                                    </div>
                                </label>
                                <label
                                    v-if="paymentGateways.faspay"
                                    :style="[
                                        'display:flex;align-items:center;gap:var(--jp-space-3);padding:14px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;',
                                        modalPaymentType === 'faspay'
                                            ? 'background:#eff6ff;border:2px solid var(--jp-primary);'
                                            : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        name="modal_payment_type"
                                        value="faspay"
                                        v-model="modalPaymentType"
                                        style="
                                            width: 16px;
                                            height: 16px;
                                            accent-color: var(--jp-primary);
                                            flex-shrink: 0;
                                        "
                                    />
                                    <i
                                        class="fa-solid fa-wallet"
                                        style="
                                            color: var(--jp-primary);
                                            font-size: 18px;
                                            flex-shrink: 0;
                                        "
                                    ></i>
                                    <div style="flex: 1">
                                        <div
                                            style="
                                                font-size: var(--jp-text-sm);
                                                font-weight: var(--jp-fw-bold);
                                                color: var(--jp-gray-800);
                                            "
                                        >
                                            Bayar Online
                                        </div>
                                        <div
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-500);
                                                margin-top: 1px;
                                            "
                                        >
                                            Virtual Account, e-wallet, QRIS,
                                            minimarket
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div
                                style="
                                    display: flex;
                                    gap: var(--jp-space-3);
                                    margin-top: var(--jp-space-5);
                                "
                            >
                                <button
                                    @click="closeChangeMethodModal"
                                    style="
                                        flex: 1;
                                        padding: 11px 16px;
                                        background: transparent;
                                        color: var(--jp-gray-600);
                                        border: 1.5px solid var(--jp-gray-300);
                                        border-radius: var(--jp-radius-lg);
                                        font-size: var(--jp-text-sm);
                                        font-weight: 600;
                                        cursor: pointer;
                                    "
                                >
                                    Batal
                                </button>
                                <button
                                    @click="goToModalStep2"
                                    style="
                                        flex: 2;
                                        padding: 11px 16px;
                                        background: var(--jp-primary);
                                        color: #fff;
                                        border: none;
                                        border-radius: var(--jp-radius-lg);
                                        font-size: var(--jp-text-sm);
                                        font-weight: 700;
                                        cursor: pointer;
                                    "
                                >
                                    Lanjut
                                    <i
                                        class="fa-solid fa-arrow-right"
                                        style="margin-left: 4px"
                                    ></i>
                                </button>
                            </div>
                        </template>

                        <!-- Langkah 2a: Transfer Bank — pilih rekening -->
                        <template
                            v-else-if="
                                modalStep === 2 &&
                                modalPaymentType === 'bank_transfer'
                            "
                        >
                            <p
                                style="
                                    font-size: var(--jp-text-sm);
                                    font-weight: var(--jp-fw-semibold);
                                    color: var(--jp-gray-700);
                                    margin-bottom: var(--jp-space-3);
                                "
                            >
                                Pilih rekening tujuan transfer
                            </p>
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-2);
                                "
                            >
                                <label
                                    v-for="bank in bankAccounts"
                                    :key="bank.account_number"
                                    :style="[
                                        'display:flex;align-items:center;gap:var(--jp-space-3);padding:14px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;',
                                        modalSelectedBank?.account_number ===
                                        bank.account_number
                                            ? 'background:#eff6ff;border:2px solid var(--jp-primary);'
                                            : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        name="modal_bank"
                                        :value="bank"
                                        v-model="modalSelectedBank"
                                        style="
                                            width: 16px;
                                            height: 16px;
                                            accent-color: var(--jp-primary);
                                            flex-shrink: 0;
                                        "
                                    />
                                    <div style="flex: 1; min-width: 0">
                                        <div
                                            style="
                                                display: flex;
                                                align-items: center;
                                                gap: var(--jp-space-2);
                                                flex-wrap: wrap;
                                            "
                                        >
                                            <span
                                                style="
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                    font-weight: var(
                                                        --jp-fw-bold
                                                    );
                                                    color: var(--jp-gray-800);
                                                "
                                                >{{ bank.bank }}</span
                                            >
                                            <span
                                                style="
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                    font-family: monospace;
                                                    letter-spacing: 0.04em;
                                                    color: var(--jp-gray-700);
                                                "
                                                >{{ bank.account_number }}</span
                                            >
                                        </div>
                                        <div
                                            style="
                                                font-size: var(--jp-text-xs);
                                                color: var(--jp-gray-500);
                                                margin-top: 2px;
                                            "
                                        >
                                            a.n. {{ bank.account_name }}
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </template>

                        <!-- Langkah 2b: Midtrans — pilih metode spesifik (grouped accordion) -->
                        <template
                            v-else-if="
                                modalStep === 2 &&
                                modalPaymentType !== 'bank_transfer'
                            "
                        >
                            <p
                                style="
                                    font-size: var(--jp-text-sm);
                                    font-weight: var(--jp-fw-semibold);
                                    color: var(--jp-gray-700);
                                    margin-bottom: var(--jp-space-3);
                                "
                            >
                                Pilih metode pembayaran
                            </p>
                            <div
                                style="
                                    display: flex;
                                    flex-direction: column;
                                    gap: var(--jp-space-2);
                                "
                            >
                                <!-- Kartu Kredit — langsung tanpa dropdown -->
                                <label
                                    v-if="modalShowCreditCard"
                                    :style="[
                                        'display:flex;align-items:center;gap:var(--jp-space-3);padding:13px 16px;border-radius:var(--jp-radius-lg);cursor:pointer;transition:all .15s;',
                                        modalMidtransMethod === 'credit_card'
                                            ? 'background:#f0fdf4;border:2px solid #22c55e;'
                                            : 'background:var(--jp-bg-surface);border:2px solid var(--jp-gray-200);',
                                    ]"
                                >
                                    <input
                                        type="radio"
                                        name="modal_midtrans_method"
                                        value="credit_card"
                                        v-model="modalMidtransMethod"
                                        style="
                                            width: 16px;
                                            height: 16px;
                                            accent-color: #22c55e;
                                            flex-shrink: 0;
                                        "
                                    />
                                    <i
                                        class="fa-solid fa-credit-card"
                                        style="
                                            color: #22c55e;
                                            font-size: 16px;
                                            flex-shrink: 0;
                                            width: 18px;
                                            text-align: center;
                                        "
                                    ></i>
                                    <span
                                        style="
                                            flex: 1;
                                            font-size: var(--jp-text-sm);
                                            font-weight: var(--jp-fw-semibold);
                                            color: var(--jp-gray-800);
                                        "
                                        >Kartu Kredit/Debit</span
                                    >
                                    <span
                                        v-if="
                                            modalMidtransMethod ===
                                            'credit_card'
                                        "
                                        style="
                                            font-size: var(--jp-text-xs);
                                            font-weight: 600;
                                            color: #15803d;
                                            background: #dcfce7;
                                            padding: 2px 10px;
                                            border-radius: 999px;
                                        "
                                        >Dipilih</span
                                    >
                                </label>

                                <!-- Grup-grup -->
                                <div
                                    v-for="grp in filteredModalMidtransGroups"
                                    :key="grp.key"
                                    :style="[
                                        'border-radius:var(--jp-radius-lg);overflow:hidden;transition:all .15s;',
                                        grp.methods.some(
                                            (c) => c === modalMidtransMethod,
                                        )
                                            ? 'border:2px solid #22c55e;'
                                            : 'border:2px solid var(--jp-gray-200);',
                                    ]"
                                >
                                    <button
                                        type="button"
                                        @click="toggleModalGroup(grp.key)"
                                        style="
                                            width: 100%;
                                            display: flex;
                                            align-items: center;
                                            gap: var(--jp-space-3);
                                            padding: 13px 16px;
                                            background: var(--jp-bg-surface);
                                            border: none;
                                            cursor: pointer;
                                            text-align: left;
                                        "
                                    >
                                        <i
                                            :class="grp.icon"
                                            style="
                                                color: #22c55e;
                                                font-size: 16px;
                                                flex-shrink: 0;
                                                width: 18px;
                                                text-align: center;
                                            "
                                        ></i>
                                        <div style="flex: 1; min-width: 0">
                                            <div
                                                style="
                                                    font-size: var(
                                                        --jp-text-sm
                                                    );
                                                    font-weight: var(
                                                        --jp-fw-semibold
                                                    );
                                                    color: var(--jp-gray-800);
                                                "
                                            >
                                                {{ grp.label }}
                                            </div>
                                            <div
                                                v-if="
                                                    grp.methods.some(
                                                        (c) =>
                                                            c ===
                                                            modalMidtransMethod,
                                                    )
                                                "
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: #15803d;
                                                    margin-top: 1px;
                                                "
                                            >
                                                {{
                                                    modalMethodLabels[
                                                        modalMidtransMethod
                                                    ]?.label
                                                }}
                                            </div>
                                            <div
                                                v-else
                                                style="
                                                    font-size: var(
                                                        --jp-text-xs
                                                    );
                                                    color: var(--jp-gray-400);
                                                    margin-top: 1px;
                                                "
                                            >
                                                Pilih metode
                                            </div>
                                        </div>
                                        <span
                                            v-if="
                                                grp.methods.some(
                                                    (c) =>
                                                        c ===
                                                        modalMidtransMethod,
                                                )
                                            "
                                            style="
                                                font-size: var(--jp-text-xs);
                                                font-weight: 600;
                                                color: #15803d;
                                                background: #dcfce7;
                                                padding: 2px 10px;
                                                border-radius: 999px;
                                                flex-shrink: 0;
                                                margin-right: 4px;
                                            "
                                            >Dipilih</span
                                        >
                                        <i
                                            :class="
                                                openModalGroup === grp.key
                                                    ? 'fa-solid fa-chevron-up'
                                                    : 'fa-solid fa-chevron-down'
                                            "
                                            style="
                                                color: var(--jp-gray-400);
                                                font-size: 12px;
                                                flex-shrink: 0;
                                            "
                                        ></i>
                                    </button>
                                    <div
                                        v-if="openModalGroup === grp.key"
                                        style="
                                            border-top: 1px solid
                                                var(--jp-gray-100);
                                            background: var(--jp-gray-50);
                                            padding: var(--jp-space-2)
                                                var(--jp-space-3);
                                            display: flex;
                                            flex-direction: column;
                                            gap: 6px;
                                        "
                                    >
                                        <template
                                            v-for="code in grp.methods"
                                            :key="code"
                                        >
                                            <div
                                                v-if="
                                                    code === 'qris' &&
                                                    qrisDisabledByLimit
                                                "
                                                style="
                                                    display: flex;
                                                    align-items: center;
                                                    gap: var(--jp-space-3);
                                                    padding: 10px 12px;
                                                    border-radius: var(
                                                        --jp-radius-md
                                                    );
                                                    background: #fafafa;
                                                    border: 1.5px solid #e5e7eb;
                                                    opacity: 0.55;
                                                    cursor: not-allowed;
                                                "
                                            >
                                                <i
                                                    class="fa-solid fa-qrcode"
                                                    style="
                                                        color: #9ca3af;
                                                        font-size: 14px;
                                                        flex-shrink: 0;
                                                        width: 16px;
                                                        text-align: center;
                                                    "
                                                ></i>
                                                <div style="flex: 1">
                                                    <div
                                                        style="
                                                            font-size: var(
                                                                --jp-text-sm
                                                            );
                                                            font-weight: var(
                                                                --jp-fw-medium
                                                            );
                                                            color: var(
                                                                --jp-gray-500
                                                            );
                                                        "
                                                    >
                                                        QRIS
                                                    </div>
                                                    <div
                                                        style="
                                                            font-size: var(
                                                                --jp-text-xs
                                                            );
                                                            color: #ef4444;
                                                            margin-top: 1px;
                                                        "
                                                    >
                                                        Tidak tersedia untuk
                                                        transaksi > Rp 10 juta
                                                        (batas BI)
                                                    </div>
                                                </div>
                                            </div>
                                            <label
                                                v-else
                                                :style="[
                                                    'display:flex;align-items:center;gap:var(--jp-space-3);padding:10px 12px;border-radius:var(--jp-radius-md);cursor:pointer;transition:all .15s;',
                                                    modalMidtransMethod === code
                                                        ? 'background:#f0fdf4;border:1.5px solid #22c55e;'
                                                        : 'background:#fff;border:1.5px solid #e5e7eb;',
                                                ]"
                                            >
                                                <input
                                                    type="radio"
                                                    name="modal_midtrans_method"
                                                    :value="code"
                                                    v-model="
                                                        modalMidtransMethod
                                                    "
                                                    style="
                                                        width: 15px;
                                                        height: 15px;
                                                        accent-color: #22c55e;
                                                        flex-shrink: 0;
                                                    "
                                                />
                                                <i
                                                    :class="
                                                        modalMethodLabels[
                                                            code
                                                        ]?.icon
                                                    "
                                                    style="
                                                        color: #22c55e;
                                                        font-size: 14px;
                                                        flex-shrink: 0;
                                                        width: 16px;
                                                        text-align: center;
                                                    "
                                                ></i>
                                                <span
                                                    style="
                                                        font-size: var(
                                                            --jp-text-sm
                                                        );
                                                        color: var(
                                                            --jp-gray-800
                                                        );
                                                    "
                                                    >{{
                                                        modalMethodLabels[
                                                            code
                                                        ]?.label ?? code
                                                    }}</span
                                                >
                                            </label>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Sticky footer: tombol navigasi step 2 -->
                    <div
                        v-if="modalStep === 2"
                        style="
                            padding: var(--jp-space-4) var(--jp-space-5);
                            border-top: 1px solid var(--jp-gray-100);
                            background: #fff;
                            flex-shrink: 0;
                        "
                    >
                        <div style="display: flex; gap: var(--jp-space-3)">
                            <button
                                @click="modalStep = 1"
                                style="
                                    flex: 1;
                                    padding: 11px 16px;
                                    background: transparent;
                                    color: var(--jp-gray-600);
                                    border: 1.5px solid var(--jp-gray-300);
                                    border-radius: var(--jp-radius-lg);
                                    font-size: var(--jp-text-sm);
                                    font-weight: 600;
                                    cursor: pointer;
                                "
                            >
                                <i
                                    class="fa-solid fa-arrow-left"
                                    style="margin-right: 4px"
                                ></i>
                                Kembali
                            </button>
                            <!-- Konfirmasi Transfer Bank -->
                            <button
                                v-if="modalPaymentType === 'bank_transfer'"
                                @click="confirmChangeMethod"
                                :disabled="modalLoading || !modalSelectedBank"
                                :style="{
                                    flex: '2',
                                    padding: '11px 16px',
                                    background: 'var(--jp-primary)',
                                    color: '#fff',
                                    border: 'none',
                                    borderRadius: 'var(--jp-radius-lg)',
                                    fontSize: 'var(--jp-text-sm)',
                                    fontWeight: '700',
                                    cursor:
                                        modalLoading || !modalSelectedBank
                                            ? 'not-allowed'
                                            : 'pointer',
                                    opacity:
                                        modalLoading || !modalSelectedBank
                                            ? '0.6'
                                            : '1',
                                }"
                            >
                                <i
                                    :class="
                                        modalLoading
                                            ? 'fa-solid fa-spinner fa-spin'
                                            : 'fa-solid fa-check'
                                    "
                                    style="margin-right: 4px"
                                ></i>
                                {{
                                    modalLoading ? 'Memproses...' : 'Konfirmasi'
                                }}
                            </button>
                            <!-- Konfirmasi Midtrans -->
                            <button
                                v-else
                                @click="confirmChangeMethod"
                                :disabled="modalLoading || !modalMidtransMethod"
                                :style="{
                                    flex: '2',
                                    padding: '11px 16px',
                                    background: '#16a34a',
                                    color: '#fff',
                                    border: 'none',
                                    borderRadius: 'var(--jp-radius-lg)',
                                    fontSize: 'var(--jp-text-sm)',
                                    fontWeight: '700',
                                    cursor:
                                        modalLoading || !modalMidtransMethod
                                            ? 'not-allowed'
                                            : 'pointer',
                                    opacity:
                                        modalLoading || !modalMidtransMethod
                                            ? '0.6'
                                            : '1',
                                }"
                            >
                                <i
                                    :class="
                                        modalLoading
                                            ? 'fa-solid fa-spinner fa-spin'
                                            : 'fa-solid fa-check'
                                    "
                                    style="margin-right: 4px"
                                ></i>
                                {{
                                    modalLoading ? 'Memproses...' : 'Konfirmasi'
                                }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </LandingLayout>
</template>
