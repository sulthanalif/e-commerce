<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { ref } from 'vue'
import { ArrowLeft, Package, Truck, CheckCircle, AlertCircle, Upload, XCircle, Clock } from 'lucide-vue-next'
import axios from 'axios'

interface OrderItem {
    id: number
    product_name: string
    sku_code: string
    product_image: string | null
    quantity: number
    price_at_purchase: number
    subtotal: number
}

interface StatusHistory {
    status: string
    status_label: string
    note: string | null
    created_at: string
}

interface BankAccount {
    bank: string
    account_number: string
    account_name: string
}

interface Order {
    id: number
    order_number: string
    status: string
    status_label: string
    payment_method: string
    payment_proof: string | null
    courier: string | null
    courier_service: string | null
    estimated_days: string | null
    tracking_number: string | null
    total_product_price: number
    shipping_cost: number
    voucher_discount: number
    grand_total: number
    voucher_code: string | null
    notes: string | null
    receiver_name: string
    receiver_phone: string
    created_at: string
    address: {
        label: string
        receiver_name: string
        phone_number: string
        full_address: string
        province: string
        city: string
        district: string
        postal_code: string
    } | null
    items: OrderItem[]
    status_histories: StatusHistory[]
}

const props = defineProps<{
    order: Order
    bankAccounts: BankAccount[]
}>()

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID')

const STATUS_COLORS: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-700',
    paid: 'bg-blue-100 text-blue-700',
    processing: 'bg-purple-100 text-purple-700',
    shipping: 'bg-cyan-100 text-cyan-700',
    completed: 'bg-green-100 text-green-700',
    cancelled: 'bg-red-100 text-red-500',
}

const STATUS_ICONS: Record<string, any> = {
    pending: Clock,
    paid: CheckCircle,
    processing: Package,
    shipping: Truck,
    completed: CheckCircle,
    cancelled: XCircle,
}

// Payment proof upload
const proofFile = ref<File | null>(null)
const proofPreview = ref<string | null>(null)
const uploadError = ref<string | null>(null)
const uploadSuccess = ref(false)
const uploading = ref(false)

const onFileChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0]
    if (!file) return
    proofFile.value = file
    proofPreview.value = file.type.startsWith('image/') ? URL.createObjectURL(file) : null
    uploadError.value = null
}

const uploadProof = async () => {
    if (!proofFile.value) return
    uploading.value = true
    uploadError.value = null

    const form = new FormData()
    form.append('payment_proof', proofFile.value)

    try {
        await axios.post(route('orders.upload-proof', props.order.order_number), form, {
            headers: { 'Content-Type': 'multipart/form-data' }
        })
        uploadSuccess.value = true
    } catch (err: any) {
        uploadError.value = err?.response?.data?.message ?? 'Upload gagal, coba lagi.'
    } finally {
        uploading.value = false
    }
}
</script>

<template>
    <Head :title="`Pesanan ${order.order_number}`" />

    <div class="max-w-3xl mx-auto px-4 py-8">
        <!-- Back -->
        <Link href="/account" class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-gray-800 mb-6 transition-colors">
            <ArrowLeft class="w-4 h-4" /> Kembali ke Akun
        </Link>

        <!-- Header -->
        <div class="flex flex-wrap items-start justify-between gap-3 mb-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900 font-mono">{{ order.order_number }}</h1>
                <p class="text-sm text-gray-500 mt-0.5">{{ order.created_at }}</p>
            </div>
            <span :class="['px-3 py-1 rounded-full text-sm font-semibold', STATUS_COLORS[order.status] ?? 'bg-gray-100']">
                {{ order.status_label }}
            </span>
        </div>

        <div class="space-y-4">

            <!-- Status Timeline -->
            <div class="bg-white rounded-xl border border-gray-200 p-4">
                <h2 class="font-semibold text-gray-800 mb-3">Status Pesanan</h2>
                <div class="space-y-3">
                    <div v-for="h in order.status_histories" :key="h.created_at" class="flex gap-3 items-start">
                        <div :class="['w-7 h-7 rounded-full flex items-center justify-center flex-shrink-0', STATUS_COLORS[h.status] ?? 'bg-gray-100']">
                            <component :is="STATUS_ICONS[h.status] ?? AlertCircle" class="w-3.5 h-3.5" />
                        </div>
                        <div class="text-sm">
                            <p class="font-medium text-gray-800">{{ h.status_label }}</p>
                            <p v-if="h.note" class="text-gray-500 text-xs">{{ h.note }}</p>
                            <p class="text-gray-400 text-xs">{{ h.created_at }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tracking Info -->
            <div v-if="order.tracking_number" class="bg-blue-50 border border-blue-200 rounded-xl p-4">
                <div class="flex items-center gap-2 mb-2">
                    <Truck class="w-5 h-5 text-blue-600" />
                    <h2 class="font-semibold text-blue-800">Informasi Pengiriman</h2>
                </div>
                <p class="text-sm text-blue-600">{{ order.courier }} {{ order.courier_service }}
                    <span v-if="order.estimated_days"> · {{ order.estimated_days }}</span>
                </p>
                <p class="text-xs text-blue-500 mt-2 mb-1">NOMOR RESI</p>
                <p class="font-mono font-bold text-blue-900 text-xl">{{ order.tracking_number }}</p>
            </div>

            <!-- Payment Proof Upload -->
            <div v-if="order.status === 'pending'" class="bg-white rounded-xl border border-gray-200 p-4">
                <h2 class="font-semibold text-gray-800 mb-1">Upload Bukti Pembayaran</h2>
                <p class="text-sm text-gray-500 mb-3">Transfer ke salah satu rekening berikut, lalu upload bukti transfer.</p>

                <!-- Bank Accounts -->
                <div v-if="bankAccounts.length > 0" class="space-y-2 mb-4">
                    <div v-for="bank in bankAccounts" :key="bank.account_number"
                        class="flex items-center justify-between bg-gray-50 rounded-lg px-3 py-2 text-sm">
                        <div>
                            <span class="font-bold text-gray-800">{{ bank.bank }}</span>
                            <span class="mx-2 text-gray-300">|</span>
                            <span class="font-mono text-gray-700">{{ bank.account_number }}</span>
                        </div>
                        <span class="text-gray-500">a.n. {{ bank.account_name }}</span>
                    </div>
                </div>

                <div v-if="uploadSuccess" class="bg-green-50 border border-green-200 rounded-lg p-3 text-sm text-green-700 flex items-center gap-2">
                    <CheckCircle class="w-4 h-4 flex-shrink-0" />
                    Bukti pembayaran berhasil diupload. Kami akan segera memverifikasi.
                </div>
                <div v-else>
                    <div v-if="order.payment_proof" class="text-sm text-gray-500 mb-2">
                        Bukti sudah diupload. Upload ulang untuk mengganti.
                    </div>
                    <label class="block cursor-pointer">
                        <div :class="['border-2 border-dashed rounded-lg p-6 text-center transition-colors', proofFile ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-gray-300']">
                            <img v-if="proofPreview" :src="proofPreview" class="max-h-40 mx-auto mb-2 rounded" />
                            <Upload v-else class="w-8 h-8 text-gray-400 mx-auto mb-2" />
                            <p class="text-sm text-gray-500">{{ proofFile ? proofFile.name : 'Klik untuk pilih foto/PDF bukti transfer' }}</p>
                            <p class="text-xs text-gray-400 mt-1">JPG, PNG, PDF · Maks. 5MB</p>
                        </div>
                        <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf" @change="onFileChange" />
                    </label>
                    <p v-if="uploadError" class="text-xs text-red-500 mt-2">{{ uploadError }}</p>
                    <button v-if="proofFile" @click="uploadProof" :disabled="uploading"
                        class="mt-3 w-full py-2 bg-primary text-white rounded-lg text-sm font-semibold disabled:opacity-60 hover:bg-primary/90 transition-colors">
                        {{ uploading ? 'Mengupload...' : 'Kirim Bukti Pembayaran' }}
                    </button>
                </div>
            </div>

            <!-- Items -->
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-100 bg-gray-50">
                    <h2 class="font-semibold text-gray-800">Item Pesanan</h2>
                </div>
                <div class="divide-y divide-gray-100">
                    <div v-for="item in order.items" :key="item.id" class="flex items-center gap-3 px-4 py-3">
                        <img v-if="item.product_image" :src="item.product_image" :alt="item.product_name" class="w-12 h-12 rounded-lg object-cover bg-gray-100 flex-shrink-0" />
                        <div v-else class="w-12 h-12 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0">
                            <Package class="w-5 h-5 text-gray-400" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="font-medium text-gray-800 text-sm truncate">{{ item.product_name }}</p>
                            <p class="text-xs text-gray-400 font-mono">{{ item.sku_code }}</p>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <p class="font-semibold text-sm text-gray-800">{{ fmt(item.subtotal) }}</p>
                            <p class="text-xs text-gray-400">{{ item.quantity }} × {{ fmt(item.price_at_purchase) }}</p>
                        </div>
                    </div>
                </div>
                <!-- Totals -->
                <div class="border-t border-gray-200 px-4 py-3 space-y-1.5 bg-gray-50 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Subtotal</span>
                        <span>{{ fmt(order.total_product_price) }}</span>
                    </div>
                    <div v-if="order.voucher_discount > 0" class="flex justify-between text-green-600">
                        <span>Diskon <span class="font-mono text-xs">({{ order.voucher_code }})</span></span>
                        <span>-{{ fmt(order.voucher_discount) }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Ongkos Kirim</span>
                        <span>{{ order.shipping_cost > 0 ? fmt(order.shipping_cost) : 'GRATIS' }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-gray-900 text-base pt-1 border-t border-gray-200 mt-1">
                        <span>Total</span>
                        <span class="text-primary">{{ fmt(order.grand_total) }}</span>
                    </div>
                </div>
            </div>

            <!-- Address -->
            <div v-if="order.address" class="bg-white rounded-xl border border-gray-200 p-4 text-sm">
                <h2 class="font-semibold text-gray-800 mb-2">Alamat Pengiriman</h2>
                <p class="font-medium text-gray-800">{{ order.address.receiver_name }} · {{ order.address.phone_number }}</p>
                <p class="text-gray-600 mt-0.5">{{ order.address.full_address }}, {{ order.address.district }}, {{ order.address.city }}, {{ order.address.province }} {{ order.address.postal_code }}</p>
            </div>

            <!-- Notes -->
            <div v-if="order.notes" class="bg-white rounded-xl border border-gray-200 p-4 text-sm">
                <p class="font-semibold text-gray-800 mb-1">Catatan</p>
                <p class="text-gray-600">{{ order.notes }}</p>
            </div>
        </div>
    </div>
</template>
