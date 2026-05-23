<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { ref, computed } from 'vue'
import { ArrowLeft, ClipboardList, Package, Truck, CheckCircle, XCircle, AlertCircle, ExternalLink } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'

interface OrderItem {
    id: number
    product_name: string
    sku_code: string
    product_image: string | null
    quantity: number
    price_at_purchase: number
}

interface StatusHistory {
    id: number
    status: string
    status_label: string
    note: string | null
    created_by: string | null
    created_at: string
}

interface Order {
    id: number
    order_number: string
    user: { id: number; name: string; email: string } | null
    receiver_name: string
    receiver_phone: string
    shipping_address: string
    status: string
    status_label: string
    payment_method: string
    total_product_price: number
    voucher_code: string | null
    voucher_discount: number
    shipping_cost: number
    grand_total: number
    courier: string | null
    courier_service: string | null
    estimated_days: string | null
    tracking_number: string | null
    shipper_order_id: string | null
    shipper_awb: string | null
    payment_proof: string | null
    notes: string | null
    created_at: string
    paid_at: string | null
    processed_at: string | null
    shipped_at: string | null
    completed_at: string | null
    cancelled_at: string | null
    items: OrderItem[]
    statusHistories: StatusHistory[]
}

const props = defineProps<{ order: Order }>()

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID')

const STATUS_COLORS: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-700',
    paid: 'bg-blue-100 text-blue-700',
    processing: 'bg-purple-100 text-purple-700',
    shipping: 'bg-cyan-100 text-cyan-700',
    completed: 'bg-green-100 text-green-700',
    cancelled: 'bg-red-100 text-red-600',
}

const NEXT_STATUSES: Record<string, { value: string; label: string; color: string }[]> = {
    pending: [
        { value: 'paid', label: 'Konfirmasi Pembayaran', color: 'bg-blue-600 text-white' },
        { value: 'cancelled', label: 'Batalkan Pesanan', color: 'bg-red-100 text-red-600 border border-red-200' },
    ],
    paid: [
        { value: 'processing', label: 'Proses Pesanan', color: 'bg-purple-600 text-white' },
        { value: 'cancelled', label: 'Batalkan Pesanan', color: 'bg-red-100 text-red-600 border border-red-200' },
    ],
    processing: [
        { value: 'shipping', label: 'Tandai Dikirim', color: 'bg-cyan-600 text-white' },
    ],
    shipping: [
        { value: 'completed', label: 'Selesaikan Pesanan', color: 'bg-green-600 text-white' },
    ],
}

const showStatusModal = ref(false)
const selectedStatus = ref('')
const statusNote = ref('')
const statusUpdating = ref(false)

const openStatusModal = (statusValue: string) => {
    selectedStatus.value = statusValue
    statusNote.value = ''
    showStatusModal.value = true
}

const updateStatus = () => {
    statusUpdating.value = true
    router.patch(route('transactions.orders.update-status', props.order.id), {
        status: selectedStatus.value,
        note: statusNote.value,
    }, {
        onFinish: () => { statusUpdating.value = false; showStatusModal.value = false }
    })
}

// Shipping form
const showShippingForm = ref(false)
const shippingForm = useForm({
    tracking_number: props.order.tracking_number ?? '',
    courier: props.order.courier ?? '',
    courier_service: props.order.courier_service ?? '',
    estimated_days: props.order.estimated_days ?? '',
})

// Shipper sync
const syncingShipper = ref(false)
const syncShipper = () => {
    syncingShipper.value = true
    router.post(route('transactions.orders.sync-shipper', props.order.id), {}, {
        onFinish: () => { syncingShipper.value = false },
    })
}

const saveShipping = () => {
    shippingForm.patch(route('transactions.orders.update-shipping', props.order.id), {
        onSuccess: () => { showShippingForm.value = false }
    })
}

const availableActions = computed(() => NEXT_STATUSES[props.order.status] ?? [])

const statusHistoryIcon: Record<string, any> = {
    pending: AlertCircle,
    paid: CheckCircle,
    processing: Package,
    shipping: Truck,
    completed: CheckCircle,
    cancelled: XCircle,
}
</script>

<template>
    <AppLayout>
        <Head :title="`Pesanan ${order.order_number}`" />

        <div class="flex flex-1 flex-col gap-6 p-6">
        <!-- Header -->
        <div class="flex items-center gap-3">
            <Link :href="route('transactions.orders.index')">
                <Button variant="outline" size="sm"><ArrowLeft class="w-4 h-4" /></Button>
            </Link>
            <div class="flex-1">
                <h1 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                    <ClipboardList class="w-5 h-5 text-primary" />
                    {{ order.order_number }}
                </h1>
                <p class="text-sm text-gray-500">{{ order.created_at }}</p>
            </div>
            <span :class="['px-3 py-1 rounded-full text-sm font-semibold', STATUS_COLORS[order.status] ?? 'bg-gray-100']">
                {{ order.status_label }}
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Left: Order Details -->
            <div class="lg:col-span-2 space-y-4">

                <!-- Items -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50">
                        <h2 class="font-semibold text-gray-800">Item Pesanan</h2>
                    </div>
                    <div class="divide-y divide-gray-100">
                        <div v-for="item in order.items" :key="item.id" class="flex items-center gap-3 px-4 py-3">
                            <img v-if="item.product_image" :src="item.product_image" :alt="item.product_name" class="w-12 h-12 rounded-lg object-cover bg-gray-100" />
                            <div v-else class="w-12 h-12 rounded-lg bg-gray-100 flex items-center justify-center">
                                <Package class="w-5 h-5 text-gray-400" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-gray-800 truncate">{{ item.product_name }}</p>
                                <p class="text-xs text-gray-400 font-mono">{{ item.sku_code }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-gray-800">{{ fmt(item.price_at_purchase * item.quantity) }}</p>
                                <p class="text-xs text-gray-400">{{ item.quantity }} × {{ fmt(item.price_at_purchase) }}</p>
                            </div>
                        </div>
                    </div>
                    <!-- Totals -->
                    <div class="border-t border-gray-200 px-4 py-3 space-y-1.5 bg-gray-50">
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>Subtotal Produk</span>
                            <span>{{ fmt(order.total_product_price) }}</span>
                        </div>
                        <div v-if="order.voucher_discount > 0" class="flex justify-between text-sm text-green-600">
                            <span>Diskon Voucher <span class="font-mono text-xs">({{ order.voucher_code }})</span></span>
                            <span>-{{ fmt(order.voucher_discount) }}</span>
                        </div>
                        <div class="flex justify-between text-sm text-gray-600">
                            <span>Ongkos Kirim</span>
                            <span>{{ order.shipping_cost > 0 ? fmt(order.shipping_cost) : 'GRATIS' }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-gray-900 text-base pt-1 border-t border-gray-200 mt-1">
                            <span>Total</span>
                            <span class="text-primary">{{ fmt(order.grand_total) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Shipping Info -->
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                        <h2 class="font-semibold text-gray-800">Info Pengiriman</h2>
                        <div class="flex gap-2">
                            <Button v-if="order.shipper_order_id && ['processing','shipping'].includes(order.status)"
                                variant="outline" size="sm" :disabled="syncingShipper" @click="syncShipper">
                                <Truck class="w-3.5 h-3.5 mr-1" />
                                {{ syncingShipper ? 'Sinkronisasi...' : 'Sync Shipper' }}
                            </Button>
                            <Button v-if="order.status === 'processing' || order.status === 'shipping'" variant="outline" size="sm" @click="showShippingForm = !showShippingForm">
                                {{ showShippingForm ? 'Batal' : 'Edit Resi' }}
                            </Button>
                        </div>
                    </div>
                    <div class="p-4 space-y-3">
                        <div class="grid grid-cols-2 gap-4 text-sm">
                            <div>
                                <p class="text-gray-400">Penerima</p>
                                <p class="font-medium text-gray-800">{{ order.receiver_name }}</p>
                                <p class="text-gray-600">{{ order.receiver_phone }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400">Kurir</p>
                                <p class="font-medium text-gray-800">
                                    <span v-if="order.courier">{{ order.courier }} {{ order.courier_service }}</span>
                                    <span v-else class="text-gray-400">-</span>
                                </p>
                                <p v-if="order.estimated_days" class="text-gray-500 text-xs">{{ order.estimated_days }}</p>
                            </div>
                        </div>
                        <div class="text-sm">
                            <p class="text-gray-400 mb-0.5">Alamat</p>
                            <p class="text-gray-700">{{ order.shipping_address }}</p>
                        </div>
                        <div v-if="order.tracking_number" class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                            <p class="text-xs text-blue-500 mb-1">NOMOR RESI / AWB</p>
                            <p class="font-mono font-bold text-blue-800 text-lg">{{ order.tracking_number }}</p>
                        </div>
                        <div v-if="order.shipper_order_id" class="bg-gray-50 border border-gray-200 rounded-lg p-3 text-xs text-gray-500 space-y-1">
                            <p class="font-semibold text-gray-600">Shipper Integration</p>
                            <p>Order ID: <span class="font-mono text-gray-700">{{ order.shipper_order_id }}</span></p>
                            <p v-if="order.shipper_awb">AWB: <span class="font-mono text-gray-700">{{ order.shipper_awb }}</span></p>
                        </div>
                        <div v-else-if="order.status === 'processing'" class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 text-xs text-yellow-700">
                            <p class="font-semibold mb-0.5">Shipper belum terhubung</p>
                            <p>Gagal membuat order di Shipper saat status diubah ke Diproses. Pastikan konfigurasi Shipper API benar dan coba lagi.</p>
                        </div>
                        <!-- Edit Shipping Form -->
                        <div v-if="showShippingForm" class="border border-gray-200 rounded-lg p-4 space-y-3 bg-gray-50">
                            <h3 class="text-sm font-semibold text-gray-700">Update Resi Pengiriman</h3>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="space-y-1">
                                    <Label class="text-xs">Kurir</Label>
                                    <Input v-model="shippingForm.courier" placeholder="JNE" size="sm" />
                                </div>
                                <div class="space-y-1">
                                    <Label class="text-xs">Layanan</Label>
                                    <Input v-model="shippingForm.courier_service" placeholder="REG" size="sm" />
                                </div>
                            </div>
                            <div class="space-y-1">
                                <Label class="text-xs">No. Resi</Label>
                                <Input v-model="shippingForm.tracking_number" placeholder="Nomor resi pengiriman" />
                            </div>
                            <div class="space-y-1">
                                <Label class="text-xs">Estimasi Tiba</Label>
                                <Input v-model="shippingForm.estimated_days" placeholder="2-3 hari" />
                            </div>
                            <Button size="sm" @click="saveShipping" :disabled="shippingForm.processing">
                                {{ shippingForm.processing ? 'Menyimpan...' : 'Simpan Resi' }}
                            </Button>
                        </div>
                    </div>
                </div>

                <!-- Payment Proof -->
                <div v-if="order.payment_proof" class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-4 py-3 border-b border-gray-100 bg-gray-50">
                        <h2 class="font-semibold text-gray-800">Bukti Pembayaran</h2>
                    </div>
                    <div class="p-4">
                        <a :href="order.payment_proof" target="_blank" class="inline-flex items-center gap-2 text-primary text-sm font-medium hover:underline">
                            <ExternalLink class="w-4 h-4" /> Lihat Bukti Pembayaran
                        </a>
                    </div>
                </div>

                <!-- Notes -->
                <div v-if="order.notes" class="bg-white rounded-xl border border-gray-200 p-4">
                    <p class="text-sm text-gray-500 font-medium mb-1">Catatan Pelanggan</p>
                    <p class="text-sm text-gray-700">{{ order.notes }}</p>
                </div>
            </div>

            <!-- Right: Actions + Timeline -->
            <div class="space-y-4">

                <!-- Customer Info -->
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h2 class="font-semibold text-gray-800 mb-3">Pelanggan</h2>
                    <div class="text-sm space-y-1">
                        <p class="font-medium text-gray-800">{{ order.user?.name ?? order.receiver_name }}</p>
                        <p class="text-gray-500">{{ order.user?.email ?? '-' }}</p>
                        <p class="text-gray-500">{{ order.payment_method }}</p>
                    </div>
                </div>

                <!-- Status Actions -->
                <div v-if="availableActions.length > 0" class="bg-white rounded-xl border border-gray-200 p-4">
                    <h2 class="font-semibold text-gray-800 mb-3">Ubah Status</h2>
                    <div class="flex flex-col gap-2">
                        <button v-for="action in availableActions" :key="action.value"
                            @click="openStatusModal(action.value)"
                            :class="['w-full px-4 py-2 rounded-lg text-sm font-semibold transition-opacity hover:opacity-90', action.color]">
                            {{ action.label }}
                        </button>
                    </div>
                </div>

                <!-- Status Timeline -->
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <h2 class="font-semibold text-gray-800 mb-3">Riwayat Status</h2>
                    <div class="space-y-3">
                        <div v-for="h in order.statusHistories" :key="h.id" class="flex gap-3">
                            <div :class="['w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0', STATUS_COLORS[h.status] ?? 'bg-gray-100']">
                                <component :is="statusHistoryIcon[h.status] ?? AlertCircle" class="w-3.5 h-3.5" />
                            </div>
                            <div class="text-sm">
                                <p class="font-medium text-gray-800">{{ h.status_label }}</p>
                                <p v-if="h.note" class="text-gray-500 text-xs">{{ h.note }}</p>
                                <p class="text-gray-400 text-xs">{{ h.created_at }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Update Modal -->
        <div v-if="showStatusModal" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl p-6 max-w-sm w-full shadow-xl">
                <h3 class="font-bold text-lg mb-1">Konfirmasi Perubahan Status</h3>
                <p class="text-sm text-gray-500 mb-4">
                    Ubah status pesanan menjadi:
                    <span :class="['ml-1 px-2 py-0.5 rounded-full text-xs font-semibold', STATUS_COLORS[selectedStatus] ?? 'bg-gray-100']">
                        {{ NEXT_STATUSES[order.status]?.find(a => a.value === selectedStatus)?.label }}
                    </span>
                </p>
                <div class="space-y-1.5 mb-5">
                    <Label>Catatan <span class="text-gray-400 font-normal">opsional</span></Label>
                    <Textarea v-model="statusNote" placeholder="Tambahkan catatan untuk perubahan status ini..." rows="3" />
                </div>
                <div class="flex gap-3 justify-end">
                    <Button variant="outline" @click="showStatusModal = false">Batal</Button>
                    <Button :disabled="statusUpdating" @click="updateStatus">
                        {{ statusUpdating ? 'Memproses...' : 'Konfirmasi' }}
                    </Button>
                </div>
            </div>
        </div>
        </div>
    </AppLayout>
</template>
