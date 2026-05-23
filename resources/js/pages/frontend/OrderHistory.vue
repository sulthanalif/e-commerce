<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import { ShoppingBag, ArrowRight, Package } from 'lucide-vue-next'

interface Order {
    id: number
    order_number: string
    status: string
    status_label: string
    grand_total: number
    created_at: string
    item_count: number
    first_item: { name: string; image: string | null } | null
}

interface Paginated {
    data: Order[]
    current_page: number
    last_page: number
    total: number
    links: { url: string | null; label: string; active: boolean }[]
}

defineProps<{ orders: Paginated }>()

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID')

const STATUS_COLORS: Record<string, string> = {
    pending: 'bg-yellow-100 text-yellow-700',
    paid: 'bg-blue-100 text-blue-700',
    processing: 'bg-purple-100 text-purple-700',
    shipping: 'bg-cyan-100 text-cyan-700',
    completed: 'bg-green-100 text-green-700',
    cancelled: 'bg-red-100 text-red-500',
}
</script>

<template>
    <Head title="Riwayat Pesanan" />

    <div class="max-w-3xl mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold text-gray-900 mb-6 flex items-center gap-2">
            <ShoppingBag class="w-6 h-6 text-primary" /> Riwayat Pesanan
        </h1>

        <div v-if="orders.data.length === 0" class="text-center py-16 text-gray-400">
            <Package class="w-16 h-16 mx-auto mb-3 opacity-20" />
            <p class="text-lg font-medium">Belum ada pesanan</p>
            <p class="text-sm mt-1">Mulai belanja dan pesananmu akan tampil di sini.</p>
            <Link href="/shop" class="inline-block mt-4 px-6 py-2 bg-primary text-white rounded-lg text-sm font-semibold hover:bg-primary/90 transition-colors">
                Belanja Sekarang
            </Link>
        </div>

        <div v-else class="space-y-4">
            <Link v-for="order in orders.data" :key="order.id"
                :href="route('orders.show-user', order.order_number)"
                class="block bg-white rounded-xl border border-gray-200 hover:border-primary/40 hover:shadow-sm transition-all overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 bg-gray-50">
                    <div class="flex items-center gap-3">
                        <span class="font-mono text-sm font-bold text-primary">{{ order.order_number }}</span>
                        <span :class="['px-2 py-0.5 rounded-full text-xs font-semibold', STATUS_COLORS[order.status] ?? 'bg-gray-100']">
                            {{ order.status_label }}
                        </span>
                    </div>
                    <span class="text-xs text-gray-400">{{ order.created_at }}</span>
                </div>

                <div class="px-4 py-3 flex items-center gap-3">
                    <img v-if="order.first_item?.image" :src="order.first_item.image" class="w-14 h-14 rounded-lg object-cover bg-gray-100 flex-shrink-0" :alt="order.first_item.name" />
                    <div v-else class="w-14 h-14 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0">
                        <Package class="w-6 h-6 text-gray-400" />
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-medium text-gray-800 truncate">{{ order.first_item?.name ?? '-' }}</p>
                        <p v-if="order.item_count > 1" class="text-xs text-gray-400">+{{ order.item_count - 1 }} produk lainnya</p>
                    </div>
                    <div class="text-right flex-shrink-0">
                        <p class="font-bold text-gray-900">{{ fmt(order.grand_total) }}</p>
                        <p class="text-xs text-gray-400">{{ order.item_count }} item</p>
                    </div>
                    <ArrowRight class="w-4 h-4 text-gray-400 flex-shrink-0" />
                </div>
            </Link>
        </div>

        <!-- Pagination -->
        <div v-if="orders.last_page > 1" class="flex justify-center gap-1 mt-6">
            <template v-for="link in orders.links" :key="link.label">
                <Link v-if="link.url" :href="link.url"
                    :class="['px-3 py-1.5 rounded text-sm border', link.active ? 'bg-primary text-white border-primary' : 'border-gray-200 text-gray-600 hover:bg-gray-50']"
                    v-html="link.label" />
                <span v-else class="px-3 py-1.5 rounded text-sm border border-gray-100 text-gray-300" v-html="link.label" />
            </template>
        </div>
    </div>
</template>
