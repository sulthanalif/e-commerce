<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DataTable, {
    type ActionItem,
} from '@/components/ui/data-table/DataTable.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useDataTable } from '@/composables/useDataTable';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime } from '@/lib/utils';
import { type PaginatedResponse } from '@/types';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { type ColumnDef } from '@tanstack/vue-table';
import axios from 'axios';
import {
    AlertTriangle,
    Ban,
    CheckCircle2,
    CheckSquare,
    ClipboardList,
    Eye,
    Package,
    Plus,
    RefreshCw,
    Search,
    Truck,
    X,
} from 'lucide-vue-next';
import { computed, h, ref } from 'vue';

interface Order {
    id: string;
    order_number: string;
    user: { name: string; email: string } | null;
    sales: { name: string } | null;
    receiver_name: string;
    receiver_phone: string;
    status: string;
    status_label: string;
    grand_total: number;
    payment_method: string;
    courier: string | null;
    courier_service: string | null;
    shipper_order_id: string | null;
    shipper_awb: string | null;
    shipping_status: string;
    created_at: string;
    paid_at: string | null;
}

const props = withDefaults(
    defineProps<{
        orders: PaginatedResponse<Order>;
        filters: {
            search?: string;
            status?: string;
            payment_status?: string;
            shipping_status?: string;
        };
        routeBase?: string;
    }>(),
    { routeBase: 'transactions.orders' },
);

const { handlePageChange, handlePerPageChange, handleSearchChange } =
    useDataTable({
        routeName: props.routeBase + '.index',
        componentKey: 'orders',
    });

const page = usePage();
const perms = computed(
    () =>
        ((page.props as any).auth?.permissions ?? {}) as Record<
            string,
            boolean
        >,
);
const can = (p: string) => !!perms.value[p];

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

// ── 3 Status Helpers ──────────────────────────────────────────────────────────

const PAYMENT_STATUS: Record<string, { label: string; class: string }> = {
    unpaid: {
        label: 'Belum Bayar',
        class: 'bg-red-50 text-red-600 border-red-200',
    },
    paid: {
        label: 'Lunas',
        class: 'bg-green-100 text-green-700 border-green-200',
    },
    cancelled: {
        label: 'Dibatalkan',
        class: 'bg-gray-100 text-gray-500 border-gray-200',
    },
};

const SHIPPING_STATUS: Record<string, { label: string; class: string }> = {
    pending: {
        label: 'Pending',
        class: 'bg-yellow-50 text-yellow-600 border-yellow-200',
    },
    disiapkan: {
        label: 'Sedang Disiapkan',
        class: 'bg-purple-50 text-purple-600 border-purple-200',
    },
    menunggu_jemput: {
        label: 'Menunggu Jemput',
        class: 'bg-orange-50 text-orange-600 border-orange-200',
    },
    pickup_requested: {
        label: 'Pickup Diminta',
        class: 'bg-blue-50 text-blue-600 border-blue-200',
    },
    sudah_dijemput: {
        label: 'Dalam Pengiriman',
        class: 'bg-blue-100 text-blue-700 border-blue-200',
    },
    terkirim: {
        label: 'Sudah Terkirim',
        class: 'bg-green-100 text-green-700 border-green-200',
    },
};

const getPaymentStatus = (o: Order) => {
    if (o.status === 'cancelled') return PAYMENT_STATUS.cancelled;
    if (['pending', 'reviewing'].includes(o.status))
        return PAYMENT_STATUS.unpaid;
    return PAYMENT_STATUS.paid;
};

const getShippingStatus = (o: Order) => {
    if (!o.courier) return null;
    return SHIPPING_STATUS[o.shipping_status] ?? SHIPPING_STATUS.pending;
};

const STATUS_OPTIONS = [
    { value: '__all__', label: 'Semua Status' },
    { value: 'pending', label: 'Menunggu Bayar' },
    { value: 'reviewing', label: 'Sedang Ditinjau' },
    { value: 'paid', label: 'Sudah Bayar' },
    { value: 'processing', label: 'Diproses' },
    { value: 'shipping', label: 'Dikirim' },
    { value: 'completed', label: 'Selesai' },
    { value: 'cancelled', label: 'Dibatalkan' },
];

const STATUS_COLORS: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-700 border-yellow-200',
    reviewing: 'bg-blue-50 text-blue-600 border-blue-100',
    paid: 'bg-blue-100 text-blue-700 border-blue-200',
    processing: 'bg-purple-100 text-purple-700 border-purple-200',
    shipping: 'bg-cyan-100 text-cyan-700 border-cyan-200',
    completed: 'bg-emerald-100 text-emerald-700 border-emerald-200',
    cancelled: 'bg-red-100 text-red-600 border-red-200',
};

const localSearch = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status || '__all__');
const paymentFilter = ref(props.filters.payment_status || '__all__');
const shippingFilter = ref(props.filters.shipping_status || '__all__');

const applyFilters = (overrides: Record<string, string> = {}) => {
    const current = Object.fromEntries(
        new URLSearchParams(window.location.search),
    );
    const merged = {
        ...current,
        status:
            statusFilter.value === '__all__' ? undefined : statusFilter.value,
        payment_status:
            paymentFilter.value === '__all__' ? undefined : paymentFilter.value,
        shipping_status:
            shippingFilter.value === '__all__'
                ? undefined
                : shippingFilter.value,
        page: 1,
        ...overrides,
    };
    router.get(route(props.routeBase + '.index'), merged, {
        preserveState: true,
        preserveScroll: true,
        only: ['orders'],
    });
};

const onStatusSelect = (val: string) => {
    statusFilter.value = val;
    applyFilters({ status: val === '__all__' ? '' : val });
};

const onPaymentSelect = (val: string) => {
    paymentFilter.value = val;
    applyFilters({ payment_status: val === '__all__' ? '' : val });
};

const onShippingSelect = (val: string) => {
    shippingFilter.value = val;
    applyFilters({ shipping_status: val === '__all__' ? '' : val });
};

const clearStatus = () => {
    statusFilter.value = '__all__';
    paymentFilter.value = '__all__';
    shippingFilter.value = '__all__';
    applyFilters({ status: '', payment_status: '', shipping_status: '' });
};

// ── Row Selection ─────────────────────────────────────────────────────────────

const selectedIds = ref<Set<string>>(new Set());
const currentPageIds = computed(() => props.orders.data.map((o) => o.id));

const isAllSelected = computed(
    () =>
        currentPageIds.value.length > 0 &&
        currentPageIds.value.every((id) => selectedIds.value.has(id)),
);

const toggleAll = () => {
    if (isAllSelected.value) {
        selectedIds.value = new Set();
    } else {
        selectedIds.value = new Set(currentPageIds.value);
    }
};

const toggleRow = (id: string) => {
    const s = new Set(selectedIds.value);
    s.has(id) ? s.delete(id) : s.add(id);
    selectedIds.value = s;
};

const clearSelection = () => {
    selectedIds.value = new Set();
};

// ── Bulk Action Logic ─────────────────────────────────────────────────────────

const selectedOrders = computed(() =>
    props.orders.data.filter((o) => selectedIds.value.has(o.id)),
);

const isMixedStatus = computed(() => {
    if (selectedIds.value.size <= 1) return false;
    const statuses = new Set(selectedOrders.value.map((o) => o.status));
    return statuses.size > 1;
});

const bulkStatus = computed(() => {
    if (selectedOrders.value.length === 0) return null;
    return selectedOrders.value[0].status;
});

const bulkForm = useForm({
    ids: [] as string[],
    status: '',
    note: '',
});

const applyBulkUpdate = (newStatus: string) => {
    if (isMixedStatus.value) return;
    bulkForm.ids = Array.from(selectedIds.value);
    bulkForm.status = newStatus;
    bulkForm.post(route('transactions.orders.bulk-status'), {
        preserveScroll: true,
        onSuccess: () => {
            clearSelection();
            bulkForm.reset();
        },
    });
};

// ── Bulk Pickup ─────────────────────────────────────────────────────────────

const isPickupDialogOpen = ref(false);
const pickupLoading = ref(false);
const timeslots = ref<{ start_time: string; end_time: string }[]>([]);
const selectedBulkSlot = ref<{ start_time: string; end_time: string } | null>(
    null,
);

const ineligibleOrders = computed(() =>
    selectedOrders.value
        .filter(
            (o) =>
                o.courier?.toLowerCase() === 'internal' || !o.shipper_order_id,
        )
        .map((o) => ({
            order_number: o.order_number,
            reason:
                o.courier?.toLowerCase() === 'internal'
                    ? 'Kurir internal (tidak didukung Shipper)'
                    : 'Belum memiliki ID Shipper',
        })),
);

const pickupForm = useForm({
    ids: [] as string[],
    start_time: null as string | null,
    end_time: null as string | null,
});

const fmtSlot = (iso: string) =>
    new Date(iso).toLocaleString('id-ID', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });

const openBulkPickup = async () => {
    selectedBulkSlot.value = null;
    isPickupDialogOpen.value = true;
    pickupLoading.value = true;
    try {
        const firstOrderId = Array.from(selectedIds.value)[0];
        const res = await axios.get(
            route('transactions.orders.pickup-timeslots', firstOrderId),
        );
        timeslots.value = res.data.slots ?? [];
    } catch (e) {
        console.error('Gagal mengambil timeslot', e);
    } finally {
        pickupLoading.value = false;
    }
};

const submitBulkPickup = () => {
    pickupForm.ids = Array.from(selectedIds.value);
    pickupForm.start_time = selectedBulkSlot.value?.start_time ?? null;
    pickupForm.end_time = selectedBulkSlot.value?.end_time ?? null;
    pickupForm.post(route('transactions.orders.bulk-pickup'), {
        preserveScroll: true,
        onSuccess: () => {
            isPickupDialogOpen.value = false;
            clearSelection();
            pickupForm.reset();
            selectedBulkSlot.value = null;
        },
    });
};

// ── Columns ──────────────────────────────────

const columns = computed<ColumnDef<Order>[]>(() => [
    {
        id: 'select',
        enableHiding: false,
        header: () =>
            h('input', {
                type: 'checkbox',
                checked: isAllSelected.value,
                onChange: toggleAll,
                class: 'cursor-pointer w-4 h-4 accent-primary',
            }),
        cell: ({ row }) =>
            h('input', {
                type: 'checkbox',
                checked: selectedIds.value.has(row.original.id),
                onChange: () => toggleRow(row.original.id),
                onClick: (e: Event) => e.stopPropagation(),
                class: 'cursor-pointer w-4 h-4 accent-primary',
            }),
    },
    {
        accessorKey: 'order_number',
        header: 'No. Pesanan',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'font-mono font-bold text-primary text-xs' },
                row.original.order_number,
            ),
    },
    {
        accessorKey: 'user',
        header: 'Pelanggan',
        cell: ({ row }) => {
            const o = row.original;
            return h('div', {}, [
                h(
                    'p',
                    { class: 'font-medium text-sm' },
                    o.user?.name ?? o.receiver_name,
                ),
                h(
                    'p',
                    { class: 'text-xs text-muted-foreground' },
                    o.user?.email ?? o.receiver_phone,
                ),
            ]);
        },
    },
    {
        accessorKey: 'sales',
        header: 'Sales',
        cell: ({ row }) => {
            const s = row.original.sales;
            return s
                ? h('span', { class: 'text-sm' }, s.name)
                : h('span', { class: 'text-muted-foreground' }, '—');
        },
    },
    {
        accessorKey: 'grand_total',
        header: 'Total',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'font-semibold text-sm' },
                fmt(row.original.grand_total),
            ),
    },
    {
        accessorKey: 'payment_method',
        header: 'Pembayaran',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-xs text-muted-foreground' },
                row.original.payment_method,
            ),
    },
    {
        accessorKey: 'courier',
        header: 'Kurir',
        cell: ({ row }) => {
            const o = row.original;
            return o.courier
                ? h(
                      'span',
                      { class: 'text-xs' },
                      `${o.courier} ${o.courier_service ?? ''}`.trim(),
                  )
                : h('span', { class: 'text-muted-foreground text-xs' }, '—');
        },
    },
    {
        accessorKey: 'status',
        header: 'Status',
        cell: ({ row }) => {
            const o = row.original;
            const pay = getPaymentStatus(o);
            const ship = getShippingStatus(o);
            return h('div', { class: 'flex flex-col gap-1 min-w-[140px]' }, [
                h(
                    Badge,
                    {
                        variant: 'outline',
                        class:
                            STATUS_COLORS[o.status] ??
                            'bg-slate-100 text-slate-500 border-slate-200',
                    },
                    () =>
                        h('span', { class: 'flex items-center gap-1' }, [
                            h(
                                'span',
                                { class: 'text-[10px] opacity-60 font-normal' },
                                'Order: ',
                            ),
                            o.status_label,
                        ]),
                ),
                h(Badge, { variant: 'outline', class: pay.class }, () =>
                    h('span', { class: 'flex items-center gap-1' }, [
                        h(
                            'span',
                            { class: 'text-[10px] opacity-60 font-normal' },
                            'Bayar: ',
                        ),
                        pay.label,
                    ]),
                ),
                ship
                    ? h(Badge, { variant: 'outline', class: ship.class }, () =>
                          h('span', { class: 'flex items-center gap-1' }, [
                              h(
                                  'span',
                                  {
                                      class: 'text-[10px] opacity-60 font-normal',
                                  },
                                  'Kirim: ',
                              ),
                              ship.label,
                          ]),
                      )
                    : null,
            ]);
        },
    },
    {
        accessorKey: 'created_at',
        header: 'Tanggal',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'text-xs text-muted-foreground' },
                formatDateTime(row.original.created_at),
            ),
    },
]);

const actionList = computed<ActionItem<Order>[]>(() => [
    {
        label: 'Lihat Detail',
        icon: Eye,
        onClick: (o) => router.visit(route(props.routeBase + '.show', o.id)),
    },
    ...(can('order-shipper')
        ? [
              {
                  label: 'Sync Status Shipper',
                  icon: RefreshCw,
                  onClick: (o: Order) => {
                      if (!o.id) return;
                      router.post(
                          route('transactions.orders.sync-shipper', o.id),
                          {},
                          { preserveScroll: true },
                      );
                  },
              },
          ]
        : []),
]);

const breadcrumbs = [
    { title: 'Pesanan', href: route(props.routeBase + '.index') },
];
</script>

<template>
    <Head title="Manajemen Pesanan" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                    >
                        <ClipboardList class="h-6 w-6 text-primary" /> Pesanan
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola dan pantau semua pesanan pelanggan
                    </p>
                </div>
                <Link
                    v-if="can('order-create')"
                    :href="route('transactions.orders.create')"
                >
                    <Button class="gap-2" data-tour="orders-create-btn"
                        ><Plus class="h-4 w-4" /> Buat Pesanan</Button
                    >
                </Link>
            </div>

            <!-- Bulk Action Bar -->
            <div
                v-show="selectedIds.size > 0 && can('order-update-status')"
                data-tour="orders-bulk"
                class="flex flex-col gap-3 rounded-xl border border-primary/30 bg-primary/5 px-4 py-3 sm:flex-row sm:items-center"
            >
                <div class="flex items-center gap-3">
                    <CheckSquare class="h-5 w-5 shrink-0 text-primary" />
                    <span class="text-sm font-semibold text-primary">
                        {{ selectedIds.size }} pesanan dipilih
                    </span>
                </div>

                <div class="flex flex-1 flex-wrap items-center gap-2">
                    <template v-if="isMixedStatus">
                        <div
                            class="ml-auto flex items-center gap-2 rounded-lg border border-destructive/20 bg-destructive/10 px-3 py-1.5 text-destructive"
                        >
                            <AlertTriangle class="h-4 w-4" />
                            <span
                                class="text-xs font-bold tracking-wide uppercase"
                                >Status Campuran: Pilih pesanan dengan status
                                yang sama untuk bulk action</span
                            >
                        </div>
                    </template>
                    <template v-else>
                        <div class="ml-auto flex items-center gap-2">
                            <!-- Tombol Dinamis berdasarkan status -->
                            <template v-if="bulkStatus === 'reviewing'">
                                <Button
                                    size="sm"
                                    variant="default"
                                    class="h-8 gap-1.5 bg-blue-600 hover:bg-blue-700"
                                    :disabled="bulkForm.processing"
                                    @click="applyBulkUpdate('paid')"
                                >
                                    <CheckCircle2 class="h-3.5 w-3.5" />
                                    Konfirmasi Pembayaran
                                </Button>
                            </template>

                            <template v-if="bulkStatus === 'paid'">
                                <Button
                                    size="sm"
                                    variant="default"
                                    class="h-8 gap-1.5 bg-purple-600 hover:bg-purple-700"
                                    :disabled="bulkForm.processing"
                                    @click="applyBulkUpdate('processing')"
                                >
                                    <Package class="h-3.5 w-3.5" /> Proses
                                    Pesanan
                                </Button>
                            </template>

                            <template v-if="bulkStatus === 'processing'">
                                <Button
                                    size="sm"
                                    variant="default"
                                    class="h-8 gap-1.5 bg-orange-500 hover:bg-orange-600"
                                    @click="openBulkPickup"
                                >
                                    <Truck class="h-3.5 w-3.5" /> Request Jemput
                                    Paket
                                </Button>
                            </template>

                            <template
                                v-if="
                                    ['pending', 'reviewing', 'paid'].includes(
                                        bulkStatus!,
                                    )
                                "
                            >
                                <Button
                                    size="sm"
                                    variant="outline"
                                    class="h-8 gap-1.5 border-red-200 text-red-600 hover:bg-red-50"
                                    :disabled="bulkForm.processing"
                                    @click="applyBulkUpdate('cancelled')"
                                >
                                    <Ban class="h-3.5 w-3.5" /> Batalkan Pesanan
                                </Button>
                            </template>

                            <span
                                v-else-if="bulkStatus !== 'processing'"
                                class="text-xs text-muted-foreground italic"
                                >Tidak ada bulk action untuk status ini</span
                            >
                        </div>
                    </template>
                </div>

                <Button
                    variant="ghost"
                    size="sm"
                    class="ml-auto h-8 w-8 p-0 sm:ml-0"
                    @click="clearSelection"
                >
                    <X class="h-4 w-4" />
                </Button>
            </div>

            <div
                class="overflow-hidden rounded-xl border bg-card shadow-sm"
                data-tour="orders-table"
            >
                <DataTable
                    :data="props.orders.data"
                    :columns="columns"
                    :total="props.orders.total"
                    :per-page="props.orders.per_page"
                    :current-page="props.orders.current_page"
                    :actions="true"
                    :action-list="actionList"
                    @page-change="handlePageChange"
                    @per-page-change="handlePerPageChange"
                >
                    <template #toolbar>
                        <div
                            class="relative max-w-xs flex-1"
                            data-tour="orders-search"
                        >
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                v-model="localSearch"
                                @update:model-value="handleSearchChange"
                                placeholder="Cari no. pesanan, nama, email..."
                                class="h-9 pl-9"
                            />
                        </div>
                        <Select
                            :model-value="statusFilter"
                            @update:model-value="onStatusSelect"
                            data-tour="orders-filter-status"
                        >
                            <SelectTrigger class="h-9 w-44">
                                <SelectValue placeholder="Semua Status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="opt in STATUS_OPTIONS"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                        <Select
                            :model-value="paymentFilter"
                            @update:model-value="onPaymentSelect"
                        >
                            <SelectTrigger class="h-9 w-40">
                                <SelectValue placeholder="Semua Bayar" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__all__"
                                    >Semua Pembayaran</SelectItem
                                >
                                <SelectItem value="unpaid"
                                    >Belum Bayar</SelectItem
                                >
                                <SelectItem value="paid">Lunas</SelectItem>
                                <SelectItem value="cancelled"
                                    >Dibatalkan</SelectItem
                                >
                            </SelectContent>
                        </Select>
                        <Select
                            :model-value="shippingFilter"
                            @update:model-value="onShippingSelect"
                        >
                            <SelectTrigger class="h-9 w-44">
                                <SelectValue placeholder="Semua Pengiriman" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="__all__"
                                    >Semua Pengiriman</SelectItem
                                >
                                <SelectItem value="pending">Pending</SelectItem>
                                <SelectItem value="menunggu_jemput"
                                    >Menunggu Jemput</SelectItem
                                >
                                <SelectItem value="pickup_requested"
                                    >Pickup Diminta</SelectItem
                                >
                                <SelectItem value="sudah_dijemput"
                                    >Dalam Pengiriman</SelectItem
                                >
                                <SelectItem value="terkirim"
                                    >Sudah Terkirim</SelectItem
                                >
                            </SelectContent>
                        </Select>
                        <Button
                            v-if="
                                statusFilter !== '__all__' ||
                                paymentFilter !== '__all__' ||
                                shippingFilter !== '__all__'
                            "
                            variant="ghost"
                            size="sm"
                            class="h-9 px-2"
                            @click="clearStatus"
                        >
                            <X class="h-4 w-4" />
                        </Button>
                    </template>
                </DataTable>
            </div>
        </div>

        <!-- Dialog Request Pickup Massal -->
        <Dialog v-model:open="isPickupDialogOpen">
            <DialogContent class="sm:max-w-[500px]">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <Truck class="h-5 w-5 text-orange-500" />
                        Request Jemput ({{ selectedIds.size }} Pesanan)
                    </DialogTitle>
                    <DialogDescription>
                        Pilih jadwal penjemputan paket oleh kurir Shipper.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-3 py-2">
                    <!-- Peringatan order tidak eligible -->
                    <div
                        v-if="ineligibleOrders.length > 0"
                        class="space-y-1.5 rounded-lg border border-amber-200 bg-amber-50 p-3"
                    >
                        <p
                            class="flex items-center gap-1.5 text-xs font-semibold text-amber-700"
                        >
                            <AlertTriangle class="h-3.5 w-3.5 flex-shrink-0" />
                            {{ ineligibleOrders.length }} pesanan tidak dapat
                            di-request pickup:
                        </p>
                        <ul class="space-y-0.5">
                            <li
                                v-for="o in ineligibleOrders"
                                :key="o.order_number"
                                class="pl-5 text-xs text-amber-700"
                            >
                                <span class="font-medium">{{
                                    o.order_number
                                }}</span>
                                — {{ o.reason }}
                            </li>
                        </ul>
                    </div>

                    <div
                        v-if="pickupLoading"
                        class="flex flex-col items-center justify-center gap-2 py-8 text-muted-foreground"
                    >
                        <RefreshCw class="h-6 w-6 animate-spin" />
                        <p class="text-sm">Memuat timeslot...</p>
                    </div>

                    <div v-else class="space-y-2">
                        <!-- Opsi Sekarang -->
                        <label
                            :class="[
                                'flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors',
                                selectedBulkSlot === null
                                    ? 'border-primary bg-primary/5'
                                    : 'border-gray-200 hover:border-gray-300',
                            ]"
                        >
                            <input
                                type="radio"
                                class="mt-0.5"
                                :checked="selectedBulkSlot === null"
                                @change="selectedBulkSlot = null"
                            />
                            <div>
                                <p class="text-sm font-medium text-gray-800">
                                    Sekarang
                                </p>
                                <p class="text-xs text-gray-500">
                                    Pickup dijadwalkan ±2 jam dari sekarang
                                </p>
                            </div>
                        </label>

                        <!-- Timeslot tersedia -->
                        <template v-if="timeslots.length > 0">
                            <label
                                v-for="(slot, i) in timeslots"
                                :key="i"
                                :class="[
                                    'flex cursor-pointer items-start gap-3 rounded-lg border p-3 transition-colors',
                                    selectedBulkSlot === slot
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 hover:border-gray-300',
                                ]"
                            >
                                <input
                                    type="radio"
                                    class="mt-0.5"
                                    :checked="selectedBulkSlot === slot"
                                    @change="selectedBulkSlot = slot"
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
                </div>

                <DialogFooter>
                    <Button
                        variant="ghost"
                        @click="isPickupDialogOpen = false"
                        :disabled="pickupForm.processing"
                        >Batal</Button
                    >
                    <Button
                        class="gap-2 bg-orange-500 hover:bg-orange-600"
                        :disabled="pickupForm.processing || pickupLoading"
                        @click="submitBulkPickup"
                    >
                        <RefreshCw
                            v-if="pickupForm.processing"
                            class="h-4 w-4 animate-spin"
                        />
                        Konfirmasi Request Pickup
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>
