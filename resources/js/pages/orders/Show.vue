<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm, usePage, usePoll } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Ban,
    Briefcase,
    CheckCircle,
    CircleDollarSign,
    ClipboardList,
    Clock,
    CreditCard,
    ExternalLink,
    FileDown,
    FileImage,
    MapPin,
    MessageSquare,
    Package,
    PackageCheck,
    PackageSearch,
    Pencil,
    Printer,
    RefreshCw,
    Tag,
    Truck,
    User,
    XCircle,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface OrderItem {
    id: string;
    product_name: string;
    sku_code: string;
    product_image: string | null;
    quantity: number;
    price_at_purchase: number;
    subtotal: number;
    variant_label: string | null;
}

interface StatusHistory {
    status: string;
    status_label: string;
    note: string | null;
    created_by: string | null;
    created_at: string;
}

interface Order {
    id: string;
    order_number: string;
    status: string;
    status_label: string;
    payment_method: string;
    payment_proof: string | null;
    midtrans_order_id: string | null;
    midtrans_transaction_id: string | null;
    midtrans_payment_type: string | null;
    midtrans_snap_token: string | null;
    midtrans_snap_url: string | null;
    midtrans_payment_details: Record<string, any> | null;
    selected_midtrans_method: string | null;
    guest_email: string | null;
    courier: string | null;
    courier_service: string | null;
    estimated_days: string | null;
    tracking_number: string | null;
    shipper_order_id: string | null;
    shipper_awb: string | null;
    pickup_requested_at: string | null;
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
    voucher_code: string | null;
    shipping_voucher_code: string | null;
    notes: string | null;
    receiver_name: string;
    receiver_phone: string;
    shipping_address: string;
    created_at: string;
    paid_at: string | null;
    processed_at: string | null;
    shipped_at: string | null;
    completed_at: string | null;
    cancelled_at: string | null;
    user: { id: string; name: string; email: string } | null;
    sales: { id: string; name: string } | null;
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
}

const props = withDefaults(
    defineProps<{
        order: Order;
        statuses: Record<string, string>;
        routeBase?: string;
    }>(),
    {
        routeBase: 'transactions.orders',
    },
);

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const perms = computed(
    () =>
        ((page.props as any).auth?.permissions ?? {}) as Record<
            string,
            boolean
        >,
);
const can = (p: string) => !!perms.value[p];

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

// ── Status config ─────────────────────────────────────────────────────────────
const STATUS_COLORS: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-700 border-yellow-200',
    reviewing: 'bg-orange-100 text-orange-700 border-orange-200',
    paid: 'bg-blue-100 text-blue-700 border-blue-200',
    processing: 'bg-purple-100 text-purple-700 border-purple-200',
    shipping: 'bg-cyan-100 text-cyan-700 border-cyan-200',
    completed: 'bg-green-100 text-green-700 border-green-200',
    cancelled: 'bg-red-100 text-red-600 border-red-200',
};

const STATUS_DOT: Record<string, string> = {
    pending: 'bg-yellow-400',
    reviewing: 'bg-orange-400',
    paid: 'bg-blue-500',
    processing: 'bg-purple-500',
    shipping: 'bg-cyan-500',
    completed: 'bg-green-500',
    cancelled: 'bg-red-500',
};

const PROGRESS_STEPS = [
    { key: 'pending', label: 'Menunggu Bayar', icon: Clock },
    { key: 'reviewing', label: 'Ditinjau', icon: FileImage },
    { key: 'paid', label: 'Dibayar', icon: CreditCard },
    { key: 'processing', label: 'Diproses', icon: Package },
    { key: 'shipping', label: 'Dikirim', icon: Truck },
    { key: 'completed', label: 'Selesai', icon: CheckCircle },
];

const STEP_ORDER = [
    'pending',
    'reviewing',
    'paid',
    'processing',
    'shipping',
    'completed',
];

const currentStepIndex = computed(() => {
    if (props.order.status === 'cancelled') return -1;
    return STEP_ORDER.indexOf(props.order.status);
});

const NEXT_STATUSES: Record<
    string,
    { value: string; label: string; variant: string; manualOnly?: boolean }[]
> = {
    pending: [
        { value: 'paid', label: 'Konfirmasi Pembayaran', variant: 'blue' },
        { value: 'cancelled', label: 'Batalkan Pesanan', variant: 'red' },
    ],
    reviewing: [
        { value: 'paid', label: 'Konfirmasi Pembayaran', variant: 'blue' },
        { value: 'cancelled', label: 'Batalkan Pesanan', variant: 'red' },
    ],
    paid: [
        { value: 'processing', label: 'Proses Pesanan', variant: 'purple' },
        { value: 'cancelled', label: 'Batalkan Pesanan', variant: 'red' },
    ],
    processing: [
        {
            value: 'shipping',
            label: 'Tandai Dikirim',
            variant: 'cyan',
            manualOnly: true,
        },
        // Order Shipper dibuat di tahap ini; backend ikut membatalkannya di Shipper.
        { value: 'cancelled', label: 'Batalkan Pesanan', variant: 'red' },
    ],
    shipping: [
        {
            value: 'completed',
            label: 'Selesaikan Pesanan',
            variant: 'green',
            manualOnly: true,
        },
    ],
};

const ACTION_STYLE: Record<string, string> = {
    blue: 'bg-blue-600 text-white hover:bg-blue-700',
    purple: 'bg-purple-600 text-white hover:bg-purple-700',
    cyan: 'bg-cyan-600 text-white hover:bg-cyan-700',
    green: 'bg-green-600 text-white hover:bg-green-700',
    red: 'bg-red-50 text-red-600 border border-red-200 hover:bg-red-100',
};

const isInternalDelivery = computed(
    () => (props.order.courier ?? '').toUpperCase() === 'INTERNAL',
);

const availableActions = computed(() => {
    const actions = NEXT_STATUSES[props.order.status] ?? [];
    // Hide manual-only status buttons when Shipper is handling fulfillment
    if (props.order.shipper_order_id) {
        return actions.filter((a) => !a.manualOnly);
    }
    return actions;
});

// Show manual override when Shipper is connected but there are manualOnly actions hidden
const hasHiddenManualActions = computed(
    () =>
        !!props.order.shipper_order_id &&
        (NEXT_STATUSES[props.order.status] ?? []).some((a) => a.manualOnly),
);

// ── Status update modal ───────────────────────────────────────────────────────
const showStatusModal = ref(false);
const selectedStatus = ref('');
const statusNote = ref('');
const statusUpdating = ref(false);

const openStatusModal = (s: string) => {
    selectedStatus.value = s;
    statusNote.value = '';
    showStatusModal.value = true;
};

const updateStatus = () => {
    statusUpdating.value = true;
    router.patch(
        route('transactions.orders.update-status', props.order.id),
        {
            status: selectedStatus.value,
            note: statusNote.value,
        },
        {
            onFinish: () => {
                statusUpdating.value = false;
                showStatusModal.value = false;
            },
        },
    );
};

// ── Tunggu shipment Shipper ───────────────────────────────────────────────────
// CreateShipperShipment jalan di queue setelah "Proses Pesanan", jadi ID Shipper
// belum ada saat halaman kembali. Muat ulang prop order tiap 3 detik sampai muncul.
// ponytail: berhenti setelah ~1 menit; kalau job gagal admin pakai "Buat Pengiriman Shipper".
const awaitingShipper = computed(
    () =>
        props.order.status === 'processing' &&
        !props.order.shipper_order_id &&
        !isInternalDelivery.value,
);
let shipperPolls = 0;
const { start: startShipperPoll, stop: stopShipperPoll } = usePoll(
    3000,
    {
        only: ['order'],
        onFinish: () => {
            if (!awaitingShipper.value || ++shipperPolls >= 20) stopShipperPoll();
        },
    },
    { autoStart: false },
);
watch(
    awaitingShipper,
    (waiting) => {
        if (waiting) {
            shipperPolls = 0;
            startShipperPoll();
        } else {
            stopShipperPoll();
        }
    },
    { immediate: true },
);

// ── Snap link copy ────────────────────────────────────────────────────────────
const snapCopied = ref(false);

// ── Shipping form ─────────────────────────────────────────────────────────────
const showShippingForm = ref(false);
const shippingForm = useForm({
    tracking_number: props.order.tracking_number ?? '',
    courier: props.order.courier ?? '',
    courier_service: props.order.courier_service ?? '',
    estimated_days: props.order.estimated_days ?? '',
});

const saveShipping = () => {
    shippingForm.patch(
        route('transactions.orders.update-shipping', props.order.id),
        {
            onSuccess: () => {
                showShippingForm.value = false;
            },
        },
    );
};

// ── Shipper sync ──────────────────────────────────────────────────────────────
const syncingShipper = ref(false);
const syncShipper = () => {
    syncingShipper.value = true;
    router.post(
        route('transactions.orders.sync-shipper', props.order.id),
        {},
        {
            onFinish: () => {
                syncingShipper.value = false;
            },
        },
    );
};

const creatingShipper = ref(false);
const createShipperOrder = () => {
    creatingShipper.value = true;
    router.post(
        route('transactions.orders.create-shipper', props.order.id),
        {},
        {
            onFinish: () => {
                creatingShipper.value = false;
            },
        },
    );
};

// ── Pickup request ────────────────────────────────────────────────────────────
const showPickupModal = ref(false);
const loadingTimeslots = ref(false);
const requestingPickup = ref(false);
const timeslots = ref<Array<{ start_time: string; end_time: string }>>([]);
const selectedTimeslot = ref<{ start_time: string; end_time: string } | null>(
    null,
);

const openPickupModal = async () => {
    showPickupModal.value = true;
    loadingTimeslots.value = true;
    selectedTimeslot.value = null;
    try {
        const res = await fetch(
            route('transactions.orders.pickup-timeslots', props.order.id),
        );
        const data = await res.json();
        timeslots.value = data.slots ?? [];
    } catch {
        timeslots.value = [];
    } finally {
        loadingTimeslots.value = false;
    }
};

const submitPickup = () => {
    requestingPickup.value = true;
    router.post(
        route('transactions.orders.request-pickup', props.order.id),
        {
            start_time: selectedTimeslot.value?.start_time ?? null,
            end_time: selectedTimeslot.value?.end_time ?? null,
        },
        {
            onFinish: () => {
                requestingPickup.value = false;
                showPickupModal.value = false;
            },
        },
    );
};

const fmtSlot = (iso: string) =>
    new Date(iso).toLocaleString('id-ID', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });

// ── Helpers ───────────────────────────────────────────────────────────────────
const customerEmail = computed(
    () => props.order.user?.email ?? props.order.guest_email ?? null,
);

const statusHistoryIcon: Record<string, any> = {
    pending: Clock,
    reviewing: FileImage,
    paid: CreditCard,
    processing: Package,
    shipping: Truck,
    completed: CheckCircle,
    cancelled: XCircle,
};

const paymentMethodLabel: Record<string, string> = {
    bank_transfer: 'Transfer Bank',
    cash: 'Tunai',
    qris: 'QRIS',
    cod: 'COD (Bayar di Tempat)',
};

// ── Midtrans payment method label ──────────────────────────────────────────────

const MIDTRANS_BANK_LABELS: Record<string, string> = {
    bca: 'BCA',
    bni: 'BNI',
    bri: 'BRI',
    cimb: 'CIMB Niaga',
    permata: 'Permata',
    mandiri: 'Mandiri',
    danamon: 'Danamon',
    maybank: 'Maybank',
    mega: 'Mega',
};

const midtransPaymentLabel = computed(() => {
    const o = props.order;
    if (!o.payment_method?.toLowerCase().startsWith('midtrans')) return null;

    const details = o.midtrans_payment_details as Record<string, any> | null;
    const type = details?.type ?? o.midtrans_payment_type ?? '';
    const method = o.selected_midtrans_method ?? '';

    // Bank Transfer / Virtual Account
    if (type === 'bank_transfer' || method.endsWith('_va')) {
        const bank = details?.bank ?? '';
        const bankLabel =
            MIDTRANS_BANK_LABELS[bank.toLowerCase()] ?? bank.toUpperCase();
        return bankLabel ? `Virtual Account ${bankLabel}` : 'Virtual Account';
    }

    // Mandiri Echannel (Bill Payment)
    if (type === 'echannel' || method === 'mandiri_echannel') {
        const billKey = details?.bill_key ?? '';
        const billerKey = details?.biller_key ?? '';
        if (billKey) return `VA Mandiri — Kode: ${billKey} / ${billerKey}`;
        return 'VA Mandiri (Echannel)';
    }

    // QRIS
    if (type === 'qris' || method === 'qris') {
        const acquirer = details?.acquirer ?? '';
        const label = acquirer
            ? acquirer.charAt(0).toUpperCase() + acquirer.slice(1).toLowerCase()
            : '';
        return label ? `QRIS (${label})` : 'QRIS';
    }

    // E-wallet
    if (type === 'gopay' || method === 'gopay') return 'GoPay';
    if (type === 'shopeepay' || method === 'shopeepay') return 'ShopeePay';

    // Convenience store
    if (type === 'cstore') {
        const store = details?.store ?? method;
        return store ? `Bayar di ${store}` : 'Convenience Store';
    }
    if (method === 'indomaret') return 'Bayar di Indomaret';
    if (method === 'alfamart') return 'Bayar di Alfamart';

    // Credit Card
    if (type === 'credit_card' || method === 'credit_card')
        return 'Kartu Kredit / Debit';

    // Paylater
    if (type === 'akulaku' || method === 'akulaku') return 'Akulaku Paylater';
    if (type === 'kredivo' || method === 'kredivo') return 'Kredivo Paylater';

    // Snap generic (selected_midtrans_method kosong — belum dipilih)
    if (!type && !method && o.midtrans_snap_token)
        return 'Snap (belum dipilih)';

    return type
        ? type.replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase())
        : 'Midtrans';
});

// ── 3 Status Computed ─────────────────────────────────────────────────────────

const paymentStatus = computed(() => {
    if (props.order.status === 'cancelled')
        return {
            label: 'Dibatalkan',
            icon: Ban,
            class: 'bg-gray-100 text-gray-500 border-gray-200',
        };
    if (['pending', 'reviewing'].includes(props.order.status))
        return {
            label: 'Belum Lunas',
            icon: Clock,
            class: 'bg-red-50 text-red-600 border-red-200',
        };
    return {
        label: 'Lunas',
        icon: CircleDollarSign,
        class: 'bg-green-100 text-green-700 border-green-200',
    };
});

const shippingStatus = computed(() => {
    if (!props.order.courier) return null;

    // Internal delivery: derive from order status directly
    if (isInternalDelivery.value) {
        if (props.order.status === 'processing')
            return {
                label: 'Sedang Disiapkan',
                icon: Package,
                class: 'bg-purple-50 text-purple-700 border-purple-200',
                sub: null,
            };
        if (props.order.status === 'shipping')
            return {
                label: 'Dalam Pengiriman',
                icon: Truck,
                class: 'bg-blue-100 text-blue-700 border-blue-200',
                sub: null,
            };
        if (props.order.status === 'completed')
            return {
                label: 'Sudah Terkirim',
                icon: PackageCheck,
                class: 'bg-green-100 text-green-700 border-green-200',
                sub: null,
            };
        return {
            label: 'Pending',
            icon: Package,
            class: 'bg-yellow-50 text-yellow-700 border-yellow-200',
            sub: null,
        };
    }

    if (!props.order.shipper_order_id)
        return {
            label: 'Pending',
            icon: Package,
            class: 'bg-yellow-50 text-yellow-700 border-yellow-200',
            sub: null,
        };

    const events = props.order.tracking_events ?? [];
    const latestCode = (events[0]?.status_code ?? 0) as number;

    if (events.length === 0 || latestCode < 2000) {
        if (props.order.pickup_requested_at)
            return {
                label: 'Pickup Diminta',
                icon: PackageSearch,
                class: 'bg-blue-50 text-blue-600 border-blue-200',
                sub: props.order.pickup_requested_at,
            };
        return {
            label: 'Menunggu Jemput',
            icon: Clock,
            class: 'bg-orange-50 text-orange-600 border-orange-200',
            sub: null,
        };
    }

    if (latestCode >= 4000)
        return {
            label: 'Sudah Terkirim',
            icon: PackageCheck,
            class: 'bg-green-100 text-green-700 border-green-200',
            sub: null,
        };

    return {
        label: 'Dalam Pengiriman',
        icon: Truck,
        class: 'bg-blue-100 text-blue-700 border-blue-200',
        sub: null,
    };
});
</script>

<template>
    <AppLayout>
        <Head :title="`Pesanan ${order.order_number}`" />

        <div class="flex flex-1 flex-col gap-5 p-6">
            <!-- Header -->
            <div class="flex items-center gap-3">
                <Link :href="route(props.routeBase + '.index')">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft class="h-4 w-4"
                    /></Button>
                </Link>
                <div class="flex-1">
                    <h1
                        class="flex items-center gap-2 text-xl font-bold text-gray-900"
                    >
                        <ClipboardList class="h-5 w-5 text-primary" />
                        {{ order.order_number }}
                    </h1>
                    <p class="mt-0.5 text-xs text-gray-400">
                        Dibuat pada {{ order.created_at }}
                    </p>
                </div>
                <div
                    :class="[
                        'rounded-full border px-3 py-1 text-sm font-semibold',
                        STATUS_COLORS[order.status] ??
                            'border-gray-200 bg-gray-100 text-gray-600',
                    ]"
                >
                    <span
                        :class="[
                            'mr-1.5 inline-block h-2 w-2 rounded-full',
                            STATUS_DOT[order.status] ?? 'bg-gray-400',
                        ]"
                    />
                    {{ order.status_label }}
                </div>
                <div
                    v-if="can('order-export')"
                    class="flex gap-2"
                    data-tour="order-detail-print"
                >
                    <a
                        :href="route('transactions.orders.invoice', order.id)"
                        target="_blank"
                    >
                        <Button
                            variant="outline"
                            size="sm"
                            class="gap-1.5 border-primary/30 text-primary hover:bg-primary/5"
                        >
                            <FileDown class="h-4 w-4" /> Invoice
                        </Button>
                    </a>
                    <template v-if="order.status !== 'cancelled'">
                        <a
                            :href="
                                route('transactions.orders.receipt', order.id)
                            "
                            target="_blank"
                        >
                            <Button
                                variant="outline"
                                size="sm"
                                class="gap-1.5 border-gray-200 text-gray-600 hover:bg-gray-50"
                            >
                                <ClipboardList class="h-4 w-4" /> Packing Slip
                            </Button>
                        </a>
                    </template>
                    <!-- Tampil saat ada shipper_order_id (label Shipper) ATAU tracking_number manual (PDF web), tapi tidak untuk internal -->
                    <template
                        v-if="
                            !isInternalDelivery &&
                            (order.shipper_order_id ||
                                order.shipper_awb ||
                                order.tracking_number)
                        "
                    >
                        <a
                            :href="
                                route(
                                    'transactions.orders.shipper-label',
                                    order.id,
                                )
                            "
                            target="_blank"
                        >
                            <Button
                                variant="outline"
                                size="sm"
                                class="gap-1.5 border-orange-200 text-orange-600 hover:bg-orange-50"
                            >
                                <Printer class="h-4 w-4" /> Label Pengiriman
                            </Button>
                        </a>
                    </template>
                </div>
            </div>

            <!-- Background Processing Notification -->
            <div
                v-if="
                    !isInternalDelivery &&
                    order.status === 'processing' &&
                    !order.shipper_order_id
                "
                class="flex animate-pulse items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 shadow-sm"
            >
                <div class="rounded-lg bg-blue-100 p-2">
                    <RefreshCw class="h-5 w-5 animate-spin text-blue-600" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-bold text-blue-900">
                        Sedang Menghubungkan ke Shipper...
                    </p>
                    <p class="mt-0.5 text-xs text-blue-700">
                        Sistem sedang membuat order pengiriman secara otomatis
                        di latar belakang. Tunggu beberapa detik lalu
                        <button
                            @click="router.reload()"
                            class="font-bold underline hover:text-blue-900"
                        >
                            muat ulang halaman
                        </button>
                        untuk mencetak resi.
                    </p>
                </div>
            </div>

            <!-- Flash -->
            <div
                v-if="flash?.success"
                class="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700"
            >
                <CheckCircle class="h-4 w-4 flex-shrink-0" />
                {{ flash.success }}
            </div>
            <div
                v-if="flash?.error"
                class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700"
            >
                <XCircle class="h-4 w-4 flex-shrink-0" /> {{ flash.error }}
            </div>

            <!-- ── 3-Status Overview ──────────────────────────────────── -->
            <div
                class="grid grid-cols-1 gap-3 sm:grid-cols-3"
                data-tour="order-detail-status"
            >
                <!-- 1. Status Order -->
                <div
                    :class="[
                        'flex items-center gap-3 rounded-xl border p-4',
                        STATUS_COLORS[order.status] ??
                            'border-gray-200 bg-gray-100 text-gray-600',
                    ]"
                >
                    <div
                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-white/60"
                    >
                        <component
                            :is="statusHistoryIcon[order.status] ?? AlertCircle"
                            class="h-4 w-4"
                        />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="mb-0.5 text-[10px] font-semibold tracking-wide uppercase opacity-60"
                        >
                            Status Order
                        </p>
                        <p class="truncate text-sm font-bold">
                            {{ order.status_label }}
                        </p>
                    </div>
                </div>

                <!-- 2. Status Pembayaran -->
                <div
                    :class="[
                        'flex items-center gap-3 rounded-xl border p-4',
                        paymentStatus.class,
                    ]"
                >
                    <div
                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-white/60"
                    >
                        <component :is="paymentStatus.icon" class="h-4 w-4" />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="mb-0.5 text-[10px] font-semibold tracking-wide uppercase opacity-60"
                        >
                            Pembayaran
                        </p>
                        <p class="truncate text-sm font-bold">
                            {{ paymentStatus.label }}
                        </p>
                        <p
                            v-if="order.paid_at"
                            class="mt-0.5 text-xs opacity-70"
                        >
                            {{ order.paid_at }}
                        </p>
                    </div>
                </div>

                <!-- 3. Status Pengiriman -->
                <div
                    v-if="shippingStatus"
                    :class="[
                        'flex items-center gap-3 rounded-xl border p-4',
                        shippingStatus.class,
                    ]"
                >
                    <div
                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-white/60"
                    >
                        <component :is="shippingStatus.icon" class="h-4 w-4" />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="mb-0.5 text-[10px] font-semibold tracking-wide uppercase opacity-60"
                        >
                            Pengiriman
                        </p>
                        <p class="truncate text-sm font-bold">
                            {{ shippingStatus.label }}
                        </p>
                        <p
                            v-if="shippingStatus.sub"
                            class="mt-0.5 text-xs opacity-70"
                        >
                            {{ shippingStatus.sub }}
                        </p>
                        <p
                            v-if="order.shipper_awb"
                            class="mt-0.5 font-mono text-xs opacity-70"
                        >
                            AWB: {{ order.shipper_awb }}
                        </p>
                    </div>
                </div>
                <div
                    v-else
                    class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4"
                >
                    <div
                        class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-gray-100"
                    >
                        <Package class="h-4 w-4 text-gray-400" />
                    </div>
                    <div class="min-w-0">
                        <p
                            class="mb-0.5 text-[10px] font-semibold tracking-wide text-gray-400 uppercase"
                        >
                            Pengiriman
                        </p>
                        <p class="text-sm font-bold text-gray-400">
                            Tidak ada kurir
                        </p>
                    </div>
                </div>
            </div>

            <!-- Progress Steps (only for non-cancelled) -->
            <div
                v-if="order.status !== 'cancelled'"
                data-tour="order-detail-progress"
                class="rounded-xl border border-gray-200 bg-white p-4"
            >
                <div class="flex items-center">
                    <template
                        v-for="(step, i) in PROGRESS_STEPS"
                        :key="step.key"
                    >
                        <div class="flex min-w-0 flex-1 flex-col items-center">
                            <div
                                :class="[
                                    'flex h-9 w-9 items-center justify-center rounded-full border-2 transition-colors',
                                    i < currentStepIndex
                                        ? 'border-primary bg-primary text-white'
                                        : i === currentStepIndex
                                          ? 'border-primary bg-primary text-white ring-4 ring-primary/20'
                                          : 'border-gray-300 bg-white text-gray-400',
                                ]"
                            >
                                <component :is="step.icon" class="h-4 w-4" />
                            </div>
                            <span
                                :class="[
                                    'mt-1.5 hidden text-center text-xs leading-tight font-medium sm:block',
                                    i <= currentStepIndex
                                        ? 'text-primary'
                                        : 'text-gray-400',
                                ]"
                            >
                                {{ step.label }}
                            </span>
                        </div>
                        <div
                            v-if="i < PROGRESS_STEPS.length - 1"
                            :class="[
                                'mx-1 h-0.5 flex-1',
                                i < currentStepIndex
                                    ? 'bg-primary'
                                    : 'bg-gray-200',
                            ]"
                        />
                    </template>
                </div>
            </div>

            <!-- Cancelled banner -->
            <div
                v-else
                class="flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4"
            >
                <XCircle class="h-5 w-5 flex-shrink-0 text-red-500" />
                <div>
                    <p class="font-semibold text-red-700">Pesanan Dibatalkan</p>
                    <p v-if="order.cancelled_at" class="text-xs text-red-500">
                        {{ order.cancelled_at }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                <!-- ── Left col ──────────────────────────────────────────── -->
                <div class="space-y-4 lg:col-span-2">
                    <!-- Items & Totals -->
                    <div
                        data-tour="order-detail-items"
                        class="overflow-hidden rounded-xl border border-gray-200 bg-white"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-gray-100 bg-gray-50 px-4 py-3"
                        >
                            <Package class="h-4 w-4 text-gray-500" />
                            <h2 class="text-sm font-semibold text-gray-800">
                                Item Pesanan
                            </h2>
                            <span class="ml-auto text-xs text-gray-400"
                                >{{ order.items.length }} produk</span
                            >
                        </div>
                        <div class="divide-y divide-gray-100">
                            <div
                                v-for="item in order.items"
                                :key="item.id"
                                class="flex items-center gap-3 px-4 py-3"
                            >
                                <img
                                    v-if="item.product_image"
                                    :src="item.product_image"
                                    :alt="item.product_name"
                                    class="h-12 w-12 flex-shrink-0 rounded-lg bg-gray-100 object-cover"
                                />
                                <div
                                    v-else
                                    class="flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-lg bg-gray-100"
                                >
                                    <Package class="h-5 w-5 text-gray-300" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-sm font-medium text-gray-800"
                                    >
                                        {{ item.product_name }}
                                    </p>
                                    <p
                                        v-if="item.variant_label"
                                        class="mt-0.5 text-xs text-indigo-600"
                                    >
                                        {{ item.variant_label }}
                                    </p>
                                    <p class="font-mono text-xs text-gray-400">
                                        {{ item.sku_code }}
                                    </p>
                                </div>
                                <div class="flex-shrink-0 text-right">
                                    <p
                                        class="text-sm font-semibold text-gray-800"
                                    >
                                        {{
                                            fmt(
                                                item.price_at_purchase *
                                                    item.quantity,
                                            )
                                        }}
                                    </p>
                                    <p class="text-xs text-gray-400">
                                        {{ item.quantity }} ×
                                        {{ fmt(item.price_at_purchase) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <!-- Totals -->
                        <div
                            class="space-y-1.5 border-t border-gray-200 bg-gray-50 px-4 py-3"
                        >
                            <div
                                class="flex justify-between text-sm text-gray-600"
                            >
                                <span>Subtotal Produk</span>
                                <span>{{
                                    fmt(order.total_product_price)
                                }}</span>
                            </div>
                            <div
                                v-if="order.voucher_discount > 0"
                                class="flex justify-between text-sm text-green-600"
                            >
                                <span class="flex items-center gap-1">
                                    <Tag class="h-3 w-3" />
                                    Diskon Voucher
                                    <span
                                        class="rounded bg-green-100 px-1.5 py-0.5 font-mono text-xs"
                                        >{{ order.voucher_code }}</span
                                    >
                                </span>
                                <span>-{{ fmt(order.voucher_discount) }}</span>
                            </div>
                            <div
                                class="flex justify-between text-sm text-gray-600"
                            >
                                <span class="flex items-center gap-1">
                                    <Truck class="h-3 w-3" />
                                    Ongkos Kirim
                                    <span
                                        v-if="order.shipping_voucher_code"
                                        class="rounded bg-green-100 px-1.5 py-0.5 font-mono text-xs text-green-600"
                                    >
                                        {{ order.shipping_voucher_code }}
                                    </span>
                                </span>
                                <span class="flex items-center gap-2">
                                    <span
                                        v-if="
                                            order.shipping_voucher_discount > 0
                                        "
                                        class="text-xs text-gray-400 line-through"
                                    >
                                        {{
                                            fmt(
                                                order.shipping_cost +
                                                    order.shipping_voucher_discount,
                                            )
                                        }}
                                    </span>
                                    <span
                                        :class="
                                            order.shipping_cost === 0
                                                ? 'font-medium text-green-600'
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
                                class="flex justify-between text-sm text-gray-600"
                            >
                                <span>Biaya Layanan</span>
                                <span>{{ fmt(order.service_fee) }}</span>
                            </div>
                            <div
                                class="flex justify-between border-t border-gray-200 pt-2 font-bold text-gray-900"
                            >
                                <span>Total Bayar</span>
                                <span class="text-base text-primary">{{
                                    fmt(order.grand_total)
                                }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Shipping Info -->
                    <div
                        class="overflow-hidden rounded-xl border border-gray-200 bg-white"
                        data-tour="order-detail-shipping"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-gray-100 bg-gray-50 px-4 py-3"
                        >
                            <MapPin class="h-4 w-4 text-gray-500" />
                            <h2 class="text-sm font-semibold text-gray-800">
                                Info Pengiriman
                            </h2>
                            <div class="ml-auto flex gap-2">
                                <Button
                                    v-if="
                                        can('order-shipper') &&
                                        !isInternalDelivery &&
                                        !order.shipper_order_id &&
                                        order.status === 'processing'
                                    "
                                    variant="outline"
                                    size="sm"
                                    @click="createShipperOrder"
                                    :disabled="creatingShipper"
                                    class="gap-1.5 border-blue-300 text-blue-700 hover:bg-blue-50"
                                >
                                    <Package class="h-3.5 w-3.5" />
                                    {{
                                        creatingShipper
                                            ? 'Membuat...'
                                            : 'Buat Pengiriman Shipper'
                                    }}
                                </Button>
                                <Button
                                    v-if="
                                        can('order-shipper') &&
                                        order.shipper_order_id &&
                                        order.status === 'processing'
                                    "
                                    variant="outline"
                                    size="sm"
                                    @click="openPickupModal"
                                    class="gap-1.5 border-orange-300 text-orange-700 hover:bg-orange-50"
                                >
                                    <Truck class="h-3.5 w-3.5" />
                                    Jemput Paket
                                </Button>
                                <Button
                                    v-if="
                                        can('order-shipper') &&
                                        order.shipper_order_id &&
                                        ['processing', 'shipping'].includes(
                                            order.status,
                                        )
                                    "
                                    variant="outline"
                                    size="sm"
                                    :disabled="syncingShipper"
                                    @click="syncShipper"
                                >
                                    <RefreshCw
                                        class="mr-1 h-3.5 w-3.5"
                                        :class="{
                                            'animate-spin': syncingShipper,
                                        }"
                                    />
                                    Sync Shipper
                                </Button>
                                <Button
                                    v-if="
                                        can('order-update-shipping') &&
                                        ['processing', 'shipping'].includes(
                                            order.status,
                                        ) &&
                                        !order.shipper_order_id
                                    "
                                    variant="outline"
                                    size="sm"
                                    @click="
                                        showShippingForm = !showShippingForm
                                    "
                                >
                                    <Pencil class="mr-1 h-3.5 w-3.5" />
                                    {{
                                        showShippingForm ? 'Batal' : 'Edit Resi'
                                    }}
                                </Button>
                            </div>
                        </div>
                        <div class="space-y-4 p-4">
                            <!-- Receiver + Courier row -->
                            <div
                                class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2"
                            >
                                <div class="space-y-0.5">
                                    <p
                                        class="text-xs font-medium tracking-wide text-gray-400 uppercase"
                                    >
                                        Penerima
                                    </p>
                                    <p class="font-semibold text-gray-800">
                                        {{ order.receiver_name }}
                                    </p>
                                    <p class="text-gray-600">
                                        {{ order.receiver_phone }}
                                    </p>
                                </div>
                                <div class="space-y-0.5">
                                    <p
                                        class="text-xs font-medium tracking-wide text-gray-400 uppercase"
                                    >
                                        Kurir
                                    </p>
                                    <p class="font-semibold text-gray-800">
                                        <span v-if="order.courier"
                                            >{{ order.courier }} —
                                            {{ order.courier_service }}</span
                                        >
                                        <span
                                            v-else
                                            class="font-normal text-gray-400"
                                            >Belum diatur</span
                                        >
                                    </p>
                                    <p
                                        v-if="order.estimated_days"
                                        class="text-xs text-gray-500"
                                    >
                                        Estimasi: {{ order.estimated_days }}
                                    </p>
                                </div>
                            </div>

                            <!-- Address -->
                            <div class="space-y-0.5 text-sm">
                                <p
                                    class="text-xs font-medium tracking-wide text-gray-400 uppercase"
                                >
                                    Alamat Pengiriman
                                </p>
                                <p class="leading-relaxed text-gray-700">
                                    {{ order.shipping_address }}
                                </p>
                            </div>

                            <!-- Tracking number -->
                            <div
                                v-if="order.tracking_number"
                                class="rounded-xl border border-blue-200 bg-gradient-to-r from-blue-50 to-cyan-50 p-4"
                            >
                                <p
                                    class="mb-1 text-xs font-semibold tracking-wide text-blue-500 uppercase"
                                >
                                    Nomor Resi / AWB
                                </p>
                                <p
                                    class="font-mono text-xl font-bold text-blue-800"
                                >
                                    {{ order.tracking_number }}
                                </p>
                                <p
                                    v-if="
                                        order.shipper_awb &&
                                        order.shipper_awb !==
                                            order.tracking_number
                                    "
                                    class="mt-1 text-xs text-blue-500"
                                >
                                    Shipper AWB: {{ order.shipper_awb }}
                                </p>
                            </div>

                            <!-- Shipper integration -->
                            <div
                                v-if="order.shipper_order_id"
                                class="space-y-1 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-xs"
                            >
                                <p
                                    class="flex items-center gap-1.5 font-semibold text-gray-600"
                                >
                                    <Truck class="h-3.5 w-3.5" /> Shipper
                                    Integration
                                </p>
                                <p class="text-gray-500">
                                    Order ID:
                                    <span class="font-mono text-gray-700">{{
                                        order.shipper_order_id
                                    }}</span>
                                </p>
                                <p
                                    v-if="order.shipper_awb"
                                    class="text-gray-500"
                                >
                                    AWB:
                                    <span class="font-mono text-gray-700">{{
                                        order.shipper_awb
                                    }}</span>
                                </p>
                            </div>
                            <div
                                v-else-if="isInternalDelivery"
                                class="space-y-1 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-xs"
                            >
                                <p
                                    class="flex items-center gap-1.5 font-semibold text-green-700"
                                >
                                    <Truck class="h-3.5 w-3.5" /> Pengiriman
                                    Internal
                                </p>
                                <p class="text-green-600">
                                    Pesanan ini dikirim langsung oleh toko,
                                    tidak menggunakan Shipper.
                                </p>
                            </div>
                            <div
                                v-else-if="order.status === 'processing'"
                                class="rounded-lg border border-orange-200 bg-orange-50 p-3 text-xs text-orange-700"
                            >
                                <p class="mb-0.5 font-semibold">
                                    ⚠ Shipper belum terhubung
                                </p>
                                <p>
                                    Gagal membuat order di Shipper. Cek
                                    konfigurasi API dan coba sync ulang.
                                </p>
                            </div>

                            <!-- Tracking Events Timeline -->
                            <div
                                v-if="
                                    order.tracking_events &&
                                    order.tracking_events.length > 0
                                "
                                class="overflow-hidden rounded-xl border border-gray-200 bg-white"
                            >
                                <div
                                    class="flex items-center gap-2 border-b border-gray-100 bg-gray-50 px-4 py-3"
                                >
                                    <MapPin class="h-4 w-4 text-gray-500" />
                                    <h3
                                        class="text-sm font-semibold text-gray-700"
                                    >
                                        Riwayat Perjalanan Paket
                                    </h3>
                                </div>
                                <div class="p-4">
                                    <div class="relative">
                                        <div
                                            class="absolute top-0 bottom-0 left-3 w-px bg-gray-200"
                                        ></div>
                                        <div
                                            v-for="(
                                                ev, idx
                                            ) in order.tracking_events"
                                            :key="idx"
                                            class="relative pb-4 pl-8 last:pb-0"
                                        >
                                            <div
                                                :class="[
                                                    'absolute top-1.5 left-1.5 h-3 w-3 rounded-full border-2 border-white',
                                                    idx === 0
                                                        ? 'bg-blue-500'
                                                        : 'bg-gray-300',
                                                ]"
                                            ></div>
                                            <div
                                                :class="[
                                                    'text-xs font-semibold',
                                                    idx === 0
                                                        ? 'text-blue-700'
                                                        : 'text-gray-700',
                                                ]"
                                            >
                                                {{
                                                    ev.logistic_status ||
                                                    ev.status_name ||
                                                    'Update'
                                                }}
                                            </div>
                                            <div
                                                v-if="ev.location"
                                                class="mt-0.5 text-xs text-gray-500"
                                            >
                                                <span
                                                    class="inline-flex items-center gap-1"
                                                    >📍 {{ ev.location }}</span
                                                >
                                            </div>
                                            <div
                                                v-if="ev.remark"
                                                class="mt-0.5 text-xs text-gray-500"
                                            >
                                                {{ ev.remark }}
                                            </div>
                                            <div
                                                class="mt-1 text-xs text-gray-400"
                                            >
                                                {{
                                                    ev.timestamp
                                                        ? new Date(
                                                              ev.timestamp,
                                                          ).toLocaleString(
                                                              'id-ID',
                                                          )
                                                        : ''
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Edit shipping form -->
                            <div
                                v-if="showShippingForm"
                                class="space-y-3 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4"
                            >
                                <p class="text-sm font-semibold text-gray-700">
                                    Update Resi Pengiriman
                                </p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div class="space-y-1.5">
                                        <Label class="text-xs">Kurir</Label>
                                        <Input
                                            v-model="shippingForm.courier"
                                            placeholder="JNE"
                                        />
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label class="text-xs">Layanan</Label>
                                        <Input
                                            v-model="
                                                shippingForm.courier_service
                                            "
                                            placeholder="REG"
                                        />
                                    </div>
                                </div>
                                <div class="space-y-1.5">
                                    <Label class="text-xs"
                                        >No. Resi
                                        <span class="text-red-500"
                                            >*</span
                                        ></Label
                                    >
                                    <Input
                                        v-model="shippingForm.tracking_number"
                                        placeholder="Nomor resi pengiriman"
                                    />
                                </div>
                                <div class="space-y-1.5">
                                    <Label class="text-xs">Estimasi Tiba</Label>
                                    <Input
                                        v-model="shippingForm.estimated_days"
                                        placeholder="2-3 hari"
                                    />
                                </div>
                                <Button
                                    size="sm"
                                    @click="saveShipping"
                                    :disabled="shippingForm.processing"
                                >
                                    {{
                                        shippingForm.processing
                                            ? 'Menyimpan...'
                                            : 'Simpan Resi'
                                    }}
                                </Button>
                            </div>
                        </div>
                    </div>

                    <!-- Link Pembayaran Midtrans (manual order, pending) -->
                    <div
                        v-if="
                            order.midtrans_snap_url &&
                            order.status === 'pending'
                        "
                        class="overflow-hidden rounded-xl border border-blue-200 bg-blue-50"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-blue-200 px-4 py-3"
                        >
                            <CreditCard class="h-4 w-4 text-blue-600" />
                            <h2 class="text-sm font-semibold text-blue-800">
                                Link Pembayaran
                            </h2>
                            <span
                                class="ml-auto rounded border border-blue-200 bg-blue-100 px-1.5 py-0.5 text-[10px] font-medium text-blue-600"
                                >Menunggu Bayar</span
                            >
                        </div>
                        <div class="space-y-3 p-4">
                            <p class="text-xs text-blue-700">
                                Kirim link berikut ke pelanggan untuk
                                menyelesaikan pembayaran via Midtrans:
                            </p>
                            <div
                                class="flex items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 py-2"
                            >
                                <span
                                    class="flex-1 truncate font-mono text-xs text-gray-700"
                                    >{{ order.midtrans_snap_url }}</span
                                >
                                <button
                                    type="button"
                                    class="flex-shrink-0 text-blue-600 transition-colors hover:text-blue-800"
                                    @click="
                                        () => {
                                            navigator.clipboard.writeText(
                                                order.midtrans_snap_url!,
                                            );
                                            snapCopied = true;
                                            setTimeout(
                                                () => (snapCopied = false),
                                                2000,
                                            );
                                        }
                                    "
                                    :title="
                                        snapCopied ? 'Tersalin!' : 'Salin link'
                                    "
                                >
                                    <component
                                        :is="
                                            snapCopied
                                                ? CheckCircle
                                                : ClipboardList
                                        "
                                        class="h-4 w-4"
                                    />
                                </button>
                            </div>
                            <p class="text-[10px] text-blue-500">
                                Link berlaku selama token Midtrans aktif.
                                Setelah pelanggan bayar, status pesanan otomatis
                                diperbarui.
                            </p>
                        </div>
                    </div>

                    <!-- Payment Proof / Midtrans Info -->
                    <div
                        data-tour="order-detail-payment-proof"
                        class="overflow-hidden rounded-xl border border-gray-200 bg-white"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-gray-100 bg-gray-50 px-4 py-3"
                        >
                            <component
                                :is="
                                    order.payment_method
                                        ?.toLowerCase()
                                        .startsWith('midtrans')
                                        ? CreditCard
                                        : FileImage
                                "
                                class="h-4 w-4 text-gray-500"
                            />
                            <h2 class="text-sm font-semibold text-gray-800">
                                {{
                                    order.payment_method
                                        ?.toLowerCase()
                                        .startsWith('midtrans')
                                        ? 'Informasi Transaksi Midtrans'
                                        : 'Bukti Pembayaran'
                                }}
                            </h2>
                        </div>
                        <div class="p-4">
                            <!-- Midtrans: tampilkan detail transaksi -->
                            <template
                                v-if="
                                    order.payment_method
                                        ?.toLowerCase()
                                        .startsWith('midtrans')
                                "
                            >
                                <div class="space-y-3 text-sm">
                                    <!-- Metode pembayaran lengkap -->
                                    <div
                                        v-if="midtransPaymentLabel"
                                        class="flex justify-between gap-2"
                                    >
                                        <span
                                            class="flex-shrink-0 text-gray-400"
                                            >Metode</span
                                        >
                                        <span
                                            class="text-right font-medium text-gray-800"
                                            >{{ midtransPaymentLabel }}</span
                                        >
                                    </div>
                                    <!-- VA Number -->
                                    <div
                                        v-if="
                                            order.midtrans_payment_details
                                                ?.va_number
                                        "
                                        class="flex justify-between gap-2"
                                    >
                                        <span
                                            class="flex-shrink-0 text-gray-400"
                                            >Nomor VA</span
                                        >
                                        <span
                                            class="text-right font-mono text-xs font-semibold tracking-wider text-gray-800"
                                            >{{
                                                order.midtrans_payment_details
                                                    .va_number
                                            }}</span
                                        >
                                    </div>
                                    <!-- Bill key Mandiri Echannel -->
                                    <template
                                        v-if="
                                            order.midtrans_payment_details
                                                ?.bill_key
                                        "
                                    >
                                        <div class="flex justify-between gap-2">
                                            <span
                                                class="flex-shrink-0 text-gray-400"
                                                >Kode Bayar</span
                                            >
                                            <span
                                                class="text-right font-mono text-xs font-semibold tracking-wider text-gray-800"
                                                >{{
                                                    order
                                                        .midtrans_payment_details
                                                        .bill_key
                                                }}</span
                                            >
                                        </div>
                                        <div
                                            v-if="
                                                order.midtrans_payment_details
                                                    ?.biller_key
                                            "
                                            class="flex justify-between gap-2"
                                        >
                                            <span
                                                class="flex-shrink-0 text-gray-400"
                                                >Kode Perusahaan</span
                                            >
                                            <span
                                                class="text-right font-mono text-xs font-semibold tracking-wider text-gray-800"
                                                >{{
                                                    order
                                                        .midtrans_payment_details
                                                        .biller_key
                                                }}</span
                                            >
                                        </div>
                                    </template>
                                    <!-- Kode bayar minimarket (Indomaret / Alfamart) -->
                                    <div
                                        v-if="
                                            order.midtrans_payment_details
                                                ?.payment_code
                                        "
                                        class="flex justify-between gap-2"
                                    >
                                        <span
                                            class="flex-shrink-0 text-gray-400"
                                            >Kode Pembayaran</span
                                        >
                                        <span
                                            class="text-right font-mono text-xs font-semibold tracking-wider text-gray-800"
                                            >{{
                                                order.midtrans_payment_details
                                                    .payment_code
                                            }}</span
                                        >
                                    </div>
                                    <!-- QR Code (QRIS / GoPay / ShopeePay) -->
                                    <template
                                        v-if="
                                            order.midtrans_payment_details
                                                ?.qr_direct_url ||
                                            order.midtrans_payment_details
                                                ?.deeplink_url
                                        "
                                    >
                                        <div class="pt-1">
                                            <img
                                                v-if="
                                                    order
                                                        .midtrans_payment_details
                                                        .qr_direct_url
                                                "
                                                :src="
                                                    order
                                                        .midtrans_payment_details
                                                        .qr_direct_url
                                                "
                                                alt="QR Code Pembayaran"
                                                class="mx-auto h-40 w-40 rounded-lg border border-gray-200 object-contain"
                                            />
                                            <a
                                                v-if="
                                                    order
                                                        .midtrans_payment_details
                                                        .deeplink_url
                                                "
                                                :href="
                                                    order
                                                        .midtrans_payment_details
                                                        .deeplink_url
                                                "
                                                target="_blank"
                                                class="mt-2 flex items-center justify-center gap-1.5 text-xs text-blue-600 hover:underline"
                                            >
                                                <ExternalLink
                                                    class="h-3.5 w-3.5"
                                                />
                                                Buka di Aplikasi
                                            </a>
                                        </div>
                                    </template>
                                    <!-- Midtrans Order ID -->
                                    <div
                                        v-if="order.midtrans_order_id"
                                        class="flex justify-between gap-2"
                                    >
                                        <span
                                            class="flex-shrink-0 text-gray-400"
                                            >Midtrans Order ID</span
                                        >
                                        <span
                                            class="text-right font-mono text-xs break-all text-gray-700"
                                            >{{ order.midtrans_order_id }}</span
                                        >
                                    </div>
                                    <!-- Transaction ID -->
                                    <div
                                        v-if="order.midtrans_transaction_id"
                                        class="flex justify-between gap-2"
                                    >
                                        <span
                                            class="flex-shrink-0 text-gray-400"
                                            >Transaction ID</span
                                        >
                                        <span
                                            class="text-right font-mono text-xs break-all text-gray-700"
                                            >{{
                                                order.midtrans_transaction_id
                                            }}</span
                                        >
                                    </div>
                                    <!-- Waktu konfirmasi -->
                                    <div
                                        v-if="order.paid_at"
                                        class="flex justify-between gap-2"
                                    >
                                        <span
                                            class="flex-shrink-0 text-gray-400"
                                            >Dikonfirmasi</span
                                        >
                                        <span
                                            class="text-right font-medium text-gray-800"
                                            >{{ order.paid_at }}</span
                                        >
                                    </div>
                                    <!-- Belum terkonfirmasi -->
                                    <div
                                        v-if="
                                            !order.midtrans_transaction_id &&
                                            !order.paid_at
                                        "
                                        class="flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-600"
                                    >
                                        <Clock
                                            class="h-3.5 w-3.5 flex-shrink-0"
                                        />
                                        Menunggu konfirmasi pembayaran dari
                                        Midtrans
                                    </div>
                                </div>
                            </template>

                            <!-- Manual transfer: tampilkan bukti upload -->
                            <template v-else>
                                <div v-if="order.payment_proof">
                                    <a
                                        :href="order.payment_proof"
                                        target="_blank"
                                        class="mb-3 inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline"
                                    >
                                        <ExternalLink class="h-4 w-4" /> Lihat
                                        Bukti Pembayaran
                                    </a>
                                    <div class="mt-2">
                                        <img
                                            :src="order.payment_proof"
                                            alt="Bukti Pembayaran"
                                            class="max-h-64 rounded-lg border border-gray-200 object-contain"
                                        />
                                    </div>
                                </div>
                                <div
                                    v-else
                                    class="flex items-center gap-3 py-2 text-sm text-gray-400"
                                >
                                    <FileImage class="h-5 w-5 opacity-40" />
                                    <span
                                        v-if="
                                            ['pending', 'reviewing'].includes(
                                                order.status,
                                            )
                                        "
                                        >Menunggu upload dari pelanggan</span
                                    >
                                    <span v-else
                                        >Tidak ada bukti pembayaran</span
                                    >
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Notes -->
                    <div
                        v-if="order.notes"
                        class="flex gap-3 rounded-xl border border-gray-200 bg-white p-4"
                    >
                        <MessageSquare
                            class="mt-0.5 h-4 w-4 flex-shrink-0 text-gray-400"
                        />
                        <div>
                            <p class="mb-1 text-xs font-medium text-gray-500">
                                Catatan dari Pelanggan
                            </p>
                            <p class="text-sm text-gray-700">
                                {{ order.notes }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- ── Right col ──────────────────────────────────────────── -->
                <div class="space-y-4">
                    <!-- Customer Info -->
                    <div
                        data-tour="order-detail-customer"
                        class="rounded-xl border border-gray-200 bg-white p-4"
                    >
                        <h2
                            class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800"
                        >
                            <User class="h-4 w-4 text-gray-500" /> Informasi
                            Pelanggan
                        </h2>
                        <div class="space-y-3 text-sm">
                            <div>
                                <p class="mb-0.5 text-xs text-gray-400">Nama</p>
                                <p class="font-medium text-gray-800">
                                    {{
                                        order.user?.name ?? order.receiver_name
                                    }}
                                </p>
                            </div>
                            <div v-if="customerEmail">
                                <p class="mb-0.5 text-xs text-gray-400">
                                    Email
                                </p>
                                <p class="text-gray-700">{{ customerEmail }}</p>
                                <span
                                    v-if="!order.user"
                                    class="rounded bg-orange-100 px-1.5 py-0.5 text-xs font-medium text-orange-600"
                                    >Guest</span
                                >
                            </div>
                            <div>
                                <p class="mb-0.5 text-xs text-gray-400">
                                    No. Telepon
                                </p>
                                <p class="text-gray-700">
                                    {{ order.receiver_phone }}
                                </p>
                            </div>
                            <div
                                v-if="order.sales"
                                class="border-t border-gray-100 pt-2"
                            >
                                <p
                                    class="mb-0.5 flex items-center gap-1 text-xs text-gray-400"
                                >
                                    <Briefcase class="h-3 w-3" /> Sales
                                </p>
                                <p class="font-medium text-gray-800">
                                    {{ order.sales.name }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Info -->
                    <div
                        data-tour="order-detail-payment-info"
                        class="rounded-xl border border-gray-200 bg-white p-4"
                    >
                        <h2
                            class="mb-3 flex items-center gap-2 text-sm font-semibold text-gray-800"
                        >
                            <CreditCard class="h-4 w-4 text-gray-500" />
                            Pembayaran
                        </h2>
                        <div class="space-y-3 text-sm">
                            <div>
                                <p class="mb-0.5 text-xs text-gray-400">
                                    Metode
                                </p>
                                <p class="font-medium text-gray-800">
                                    {{
                                        paymentMethodLabel[
                                            order.payment_method
                                        ] ?? order.payment_method
                                    }}
                                </p>
                            </div>
                            <div>
                                <p class="mb-0.5 text-xs text-gray-400">
                                    Status
                                </p>
                                <span
                                    :class="[
                                        'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold',
                                        paymentStatus.class,
                                    ]"
                                >
                                    <component
                                        :is="paymentStatus.icon"
                                        class="h-3 w-3"
                                    />
                                    {{ paymentStatus.label }}
                                </span>
                            </div>
                            <div v-if="order.paid_at">
                                <p class="mb-0.5 text-xs text-gray-400">
                                    Dikonfirmasi
                                </p>
                                <p class="text-gray-700">{{ order.paid_at }}</p>
                            </div>
                            <div class="border-t border-gray-100 pt-2">
                                <p class="mb-0.5 text-xs text-gray-400">
                                    Total Tagihan
                                </p>
                                <p class="text-lg font-bold text-primary">
                                    {{ fmt(order.grand_total) }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Status Actions -->
                    <div
                        v-if="
                            can('order-update-status') &&
                            (availableActions.length > 0 ||
                                hasHiddenManualActions)
                        "
                        class="rounded-xl border border-gray-200 bg-white p-4"
                        data-tour="order-detail-actions"
                    >
                        <h2 class="mb-3 text-sm font-semibold text-gray-800">
                            Ubah Status
                        </h2>
                        <div class="flex flex-col gap-2">
                            <button
                                v-for="action in availableActions"
                                :key="action.value"
                                @click="openStatusModal(action.value)"
                                :class="[
                                    'w-full rounded-lg px-4 py-2.5 text-sm font-semibold transition-colors',
                                    ACTION_STYLE[action.variant],
                                ]"
                            >
                                {{ action.label }}
                            </button>
                        </div>
                        <!-- Override manual — visible when Shipper is connected but polling may have stalled -->
                        <details v-if="hasHiddenManualActions" class="mt-3">
                            <summary
                                class="cursor-pointer text-xs text-gray-400 select-none hover:text-gray-600"
                            >
                                Override manual (jika Shipper tidak merespons)
                            </summary>
                            <div class="mt-2 flex flex-col gap-2">
                                <button
                                    v-for="action in (
                                        NEXT_STATUSES[order.status] ?? []
                                    ).filter((a) => a.manualOnly)"
                                    :key="action.value"
                                    @click="openStatusModal(action.value)"
                                    :class="[
                                        'w-full rounded-lg border border-dashed px-4 py-2 text-sm font-semibold transition-colors',
                                        ACTION_STYLE[action.variant],
                                    ]"
                                >
                                    {{ action.label }} (manual)
                                </button>
                            </div>
                        </details>
                    </div>

                    <!-- Status Timeline -->
                    <div
                        data-tour="order-detail-history"
                        class="rounded-xl border border-gray-200 bg-white p-4"
                    >
                        <h2
                            class="mb-4 flex items-center gap-2 text-sm font-semibold text-gray-800"
                        >
                            <Clock class="h-4 w-4 text-gray-500" /> Riwayat
                            Status
                        </h2>
                        <div
                            v-if="order.status_histories.length === 0"
                            class="py-2 text-center text-sm text-gray-400"
                        >
                            Belum ada riwayat
                        </div>
                        <div v-else class="relative">
                            <!-- Vertical line -->
                            <div
                                class="absolute top-2 bottom-2 left-[14px] w-px bg-gray-200"
                            />
                            <div class="space-y-4">
                                <div
                                    v-for="(h, i) in order.status_histories"
                                    :key="i"
                                    class="relative flex gap-3"
                                >
                                    <div
                                        :class="[
                                            'z-10 flex h-7 w-7 flex-shrink-0 items-center justify-center rounded-full border-2',
                                            i ===
                                            order.status_histories.length - 1
                                                ? 'border-primary bg-primary text-white shadow-sm shadow-primary/40'
                                                : 'border-primary/50 bg-primary/10 text-primary',
                                        ]"
                                    >
                                        <component
                                            :is="
                                                statusHistoryIcon[h.status] ??
                                                AlertCircle
                                            "
                                            class="h-3 w-3"
                                        />
                                    </div>
                                    <div class="pb-1 text-sm">
                                        <p
                                            class="leading-tight font-semibold text-gray-800"
                                        >
                                            {{ h.status_label }}
                                        </p>
                                        <p
                                            v-if="h.created_by"
                                            class="text-xs text-gray-400"
                                        >
                                            oleh {{ h.created_by }}
                                        </p>
                                        <p
                                            v-if="h.note"
                                            class="mt-0.5 text-xs text-gray-500 italic"
                                        >
                                            {{ h.note }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-gray-400">
                                            {{ h.created_at }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pickup Request Modal -->
            <div
                v-if="showPickupModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            >
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-2xl">
                    <h3 class="mb-1 flex items-center gap-2 text-lg font-bold">
                        <Truck class="h-5 w-5 text-orange-500" />
                        Request Penjemputan Paket
                    </h3>
                    <p class="mb-4 text-sm text-gray-500">
                        Pilih timeslot penjemputan atau langsung request tanpa
                        timeslot.
                    </p>

                    <div
                        v-if="loadingTimeslots"
                        class="py-6 text-center text-sm text-gray-400"
                    >
                        <RefreshCw class="mx-auto mb-2 h-5 w-5 animate-spin" />
                        Memuat timeslot...
                    </div>

                    <div v-else class="mb-5 space-y-2">
                        <!-- No timeslot option -->
                        <label
                            :class="[
                                'flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors',
                                selectedTimeslot === null
                                    ? 'border-primary bg-primary/5'
                                    : 'border-gray-200 hover:border-gray-300',
                            ]"
                        >
                            <input
                                type="radio"
                                class="mt-0.5"
                                :checked="selectedTimeslot === null"
                                @change="selectedTimeslot = null"
                            />
                            <div>
                                <p class="text-sm font-medium text-gray-800">
                                    Sekarang
                                </p>
                                <p class="text-xs text-gray-500">
                                    Pickup dijadwalkan {{ '±' }}2 jam dari
                                    sekarang
                                </p>
                            </div>
                        </label>

                        <!-- Available timeslots -->
                        <template v-if="timeslots.length > 0">
                            <label
                                v-for="(slot, i) in timeslots"
                                :key="i"
                                :class="[
                                    'flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors',
                                    selectedTimeslot === slot
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 hover:border-gray-300',
                                ]"
                            >
                                <input
                                    type="radio"
                                    class="mt-0.5"
                                    :checked="selectedTimeslot === slot"
                                    @change="selectedTimeslot = slot"
                                />
                                <div>
                                    <p
                                        class="text-sm font-medium text-gray-800"
                                    >
                                        Slot {{ i + 1 }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        {{ fmtSlot(slot.start_time) }} —
                                        {{ fmtSlot(slot.end_time) }}
                                    </p>
                                </div>
                            </label>
                        </template>
                        <p
                            v-else
                            class="py-2 text-center text-xs text-gray-400"
                        >
                            Tidak ada timeslot tersedia dari Shipper.
                        </p>
                    </div>

                    <div class="flex justify-end gap-3">
                        <Button
                            variant="outline"
                            @click="showPickupModal = false"
                            >Batal</Button
                        >
                        <Button
                            :disabled="requestingPickup || loadingTimeslots"
                            class="bg-orange-500 text-white hover:bg-orange-600"
                            @click="submitPickup"
                        >
                            {{
                                requestingPickup
                                    ? 'Memproses...'
                                    : 'Request Penjemputan'
                            }}
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Status Update Modal -->
            <div
                v-if="showStatusModal"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
            >
                <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-2xl">
                    <h3 class="mb-1 text-lg font-bold">
                        Konfirmasi Perubahan Status
                    </h3>
                    <p class="mb-4 text-sm text-gray-500">
                        Ubah status pesanan menjadi:
                        <span
                            :class="[
                                'ml-1 rounded-full border px-2 py-0.5 text-xs font-semibold',
                                STATUS_COLORS[selectedStatus] ??
                                    'border-gray-200 bg-gray-100',
                            ]"
                        >
                            {{
                                NEXT_STATUSES[order.status]?.find(
                                    (a) => a.value === selectedStatus,
                                )?.label
                            }}
                        </span>
                    </p>
                    <div
                        v-if="selectedStatus === 'processing'"
                        class="mb-4 rounded-lg border border-blue-200 bg-blue-50 p-3 text-xs text-blue-700"
                    >
                        <p class="mb-0.5 font-semibold">Info Shipper</p>
                        <p>
                            Saat status diubah ke <strong>Diproses</strong>,
                            sistem akan otomatis membuat order pengiriman di
                            Shipper dan mengambil nomor AWB.
                        </p>
                    </div>
                    <div class="mb-5 space-y-1.5">
                        <Label
                            >Catatan
                            <span class="text-xs font-normal text-gray-400"
                                >(opsional)</span
                            ></Label
                        >
                        <Textarea
                            v-model="statusNote"
                            placeholder="Tambahkan catatan untuk perubahan status ini..."
                            rows="3"
                        />
                    </div>
                    <div class="flex justify-end gap-3">
                        <Button
                            variant="outline"
                            @click="showStatusModal = false"
                            >Batal</Button
                        >
                        <Button
                            :disabled="statusUpdating"
                            @click="updateStatus"
                        >
                            {{ statusUpdating ? 'Memproses...' : 'Konfirmasi' }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
