<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { computed, ref } from 'vue'
import { ClipboardList, Eye, CheckCircle, Search, X, Plus } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'

interface Order {
    id: string
    order_number: string
    user: { name: string; email: string } | null
    sales: { name: string } | null
    receiver_name: string
    receiver_phone: string
    status: string
    status_label: string
    grand_total: number
    payment_method: string
    courier: string | null
    courier_service: string | null
    created_at: string
    paid_at: string | null
}

interface Paginated {
    data: Order[]
    current_page: number
    last_page: number
    total: number
    links: { url: string | null; label: string; active: boolean }[]
}

const props = defineProps<{
    orders: Paginated
    filters: { search?: string; status?: string }
}>()

const page = usePage()
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string })

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID')

const STATUS_OPTIONS = [
    { value: '', label: 'Semua Status' },
    { value: 'pending', label: 'Menunggu Bayar' },
    { value: 'paid', label: 'Sudah Bayar' },
    { value: 'processing', label: 'Diproses' },
    { value: 'shipping', label: 'Dikirim' },
    { value: 'completed', label: 'Selesai' },
    { value: 'cancelled', label: 'Dibatalkan' },
]

const STATUS_COLORS: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-700',
    paid: 'bg-blue-100 text-blue-700',
    processing: 'bg-purple-100 text-purple-700',
    shipping: 'bg-cyan-100 text-cyan-700',
    completed: 'bg-green-100 text-green-700',
    cancelled: 'bg-red-100 text-red-600',
}

const search = ref(props.filters.search ?? '')
const status = ref(props.filters.status ?? '')

const applyFilters = () => {
    router.get(route('transactions.orders.index'), {
        search: search.value || undefined,
        status: status.value || undefined,
    }, { preserveState: true, replace: true })
}

const clearFilters = () => {
    search.value = ''
    status.value = ''
    applyFilters()
}

let searchTimeout: ReturnType<typeof setTimeout>
const onSearchInput = () => {
    clearTimeout(searchTimeout)
    searchTimeout = setTimeout(applyFilters, 400)
}
</script>

<template>
    <AppLayout>
        <Head title="Manajemen Pesanan" />

        <div class="flex flex-1 flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <ClipboardList class="w-6 h-6 text-primary" /> Pesanan
                </h1>
                <p class="text-sm text-gray-500 mt-1">Kelola dan pantau semua pesanan pelanggan</p>
            </div>
            <Link :href="route('transactions.orders.create')">
                <Button size="sm"><Plus class="w-4 h-4 mr-1" /> Buat Pesanan</Button>
            </Link>
        </div>

        <!-- Flash -->
        <div v-if="flash?.success" class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm flex items-center gap-2">
            <CheckCircle class="w-4 h-4 flex-shrink-0" /> {{ flash.success }}
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-xl border border-gray-200 p-4 mb-4 flex flex-wrap gap-3 items-center">
            <div class="relative flex-1 min-w-52">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                <Input v-model="search" @input="onSearchInput" placeholder="Cari no. pesanan, nama, email..." class="pl-9" />
            </div>
            <select v-model="status" @change="applyFilters"
                class="border border-gray-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option v-for="s in STATUS_OPTIONS" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
            <Button v-if="search || status" variant="outline" size="sm" @click="clearFilters">
                <X class="w-4 h-4 mr-1" /> Reset
            </Button>
            <span class="text-sm text-gray-500 ml-auto">{{ orders.total }} pesanan</span>
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">No. Pesanan</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Pelanggan</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Sales</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Total</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Pembayaran</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Kurir</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600">Status</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Tanggal</th>
                            <th class="text-right px-4 py-3 font-semibold text-gray-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="orders.data.length === 0">
                            <td colspan="9" class="text-center py-12 text-gray-400">
                                <ClipboardList class="w-10 h-10 mx-auto mb-2 opacity-30" />
                                Tidak ada pesanan ditemukan.
                            </td>
                        </tr>
                        <tr v-for="o in orders.data" :key="o.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-mono font-bold text-primary text-xs">{{ o.order_number }}</td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800">{{ o.user?.name ?? o.receiver_name }}</p>
                                <p class="text-xs text-gray-400">{{ o.user?.email ?? o.receiver_phone }}</p>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-500">
                                <span v-if="o.sales">{{ o.sales.name }}</span>
                                <span v-else class="text-gray-300">—</span>
                            </td>
                            <td class="px-4 py-3 font-semibold text-gray-800">{{ fmt(o.grand_total) }}</td>
                            <td class="px-4 py-3 text-gray-600 text-xs">{{ o.payment_method }}</td>
                            <td class="px-4 py-3 text-gray-600 text-xs">
                                <span v-if="o.courier">{{ o.courier }} {{ o.courier_service }}</span>
                                <span v-else class="text-gray-400">-</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span :class="['px-2 py-0.5 rounded-full text-xs font-semibold', STATUS_COLORS[o.status] ?? 'bg-gray-100 text-gray-600']">
                                    {{ o.status_label }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs">{{ o.created_at }}</td>
                            <td class="px-4 py-3 text-right">
                                <Link :href="route('transactions.orders.show', o.id)">
                                    <Button variant="outline" size="sm"><Eye class="w-3 h-3 mr-1" /> Detail</Button>
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="orders.last_page > 1" class="flex items-center justify-between px-4 py-3 border-t border-gray-200">
                <p class="text-sm text-gray-500">Halaman {{ orders.current_page }} dari {{ orders.last_page }}</p>
                <div class="flex gap-1">
                    <template v-for="link in orders.links" :key="link.label">
                        <Link v-if="link.url" :href="link.url"
                            :class="['px-3 py-1 rounded text-sm border', link.active ? 'bg-primary text-white border-primary' : 'border-gray-200 hover:bg-gray-50']"
                            v-html="link.label" />
                        <span v-else class="px-3 py-1 rounded text-sm border border-gray-100 text-gray-300 cursor-default" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
        </div>
    </AppLayout>
</template>
