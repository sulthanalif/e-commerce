<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { computed, ref } from 'vue'
import { Ticket, Plus, Pencil, Trash2, CheckCircle, XCircle } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'

interface Voucher {
    id: number
    code: string
    name: string
    type: 'product_discount' | 'shipping_discount'
    discount_type: 'percentage' | 'fixed'
    discount_value: number
    max_discount: number | null
    min_order: number | null
    quota: number | null
    used_count: number
    per_user_limit: number
    start_date: string | null
    end_date: string | null
    is_active: boolean
}

interface Paginated {
    data: Voucher[]
    current_page: number
    last_page: number
    per_page: number
    total: number
    links: { url: string | null; label: string; active: boolean }[]
}

const props = defineProps<{ vouchers: Paginated }>()

const page = usePage()
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string })

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID')

const typeLabel = (t: string) => t === 'shipping_discount' ? 'Ongkir' : 'Diskon Produk'
const typeColor = (t: string) => t === 'shipping_discount' ? 'bg-blue-100 text-blue-700' : 'bg-purple-100 text-purple-700'

const discountDisplay = (v: Voucher) => {
    if (v.type === 'shipping_discount') return 'Gratis Ongkir'
    if (v.discount_type === 'percentage') {
        let s = `${v.discount_value}%`
        if (v.max_discount) s += ` (maks. ${fmt(v.max_discount)})`
        return s
    }
    return fmt(v.discount_value)
}

const confirmDelete = ref<number | null>(null)
const deleting = ref(false)

const deleteVoucher = (id: number) => {
    deleting.value = true
    router.delete(route('transactions.vouchers.destroy', id), {
        onFinish: () => { deleting.value = false; confirmDelete.value = null },
    })
}
</script>

<template>
    <AppLayout>
        <Head title="Voucher" />

        <div class="flex flex-1 flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <Ticket class="w-6 h-6 text-primary" /> Voucher
                </h1>
                <p class="text-sm text-gray-500 mt-1">Kelola kode voucher diskon untuk pelanggan</p>
            </div>
            <Link :href="route('transactions.vouchers.create')">
                <Button><Plus class="w-4 h-4 mr-1" /> Buat Voucher</Button>
            </Link>
        </div>

        <!-- Flash -->
        <div v-if="flash?.success" class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm flex items-center gap-2">
            <CheckCircle class="w-4 h-4 flex-shrink-0" /> {{ flash.success }}
        </div>

        <!-- Table -->
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Kode</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Nama</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Tipe</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Diskon</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Min. Order</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600">Kuota</th>
                            <th class="text-left px-4 py-3 font-semibold text-gray-600">Berlaku</th>
                            <th class="text-center px-4 py-3 font-semibold text-gray-600">Status</th>
                            <th class="text-right px-4 py-3 font-semibold text-gray-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="vouchers.data.length === 0">
                            <td colspan="9" class="text-center py-12 text-gray-400">
                                <Ticket class="w-10 h-10 mx-auto mb-2 opacity-30" />
                                Belum ada voucher. Buat voucher pertamamu!
                            </td>
                        </tr>
                        <tr v-for="v in vouchers.data" :key="v.id" class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-mono font-bold text-primary">{{ v.code }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ v.name }}</td>
                            <td class="px-4 py-3">
                                <span :class="['px-2 py-0.5 rounded-full text-xs font-semibold', typeColor(v.type)]">{{ typeLabel(v.type) }}</span>
                            </td>
                            <td class="px-4 py-3 text-gray-700">{{ discountDisplay(v) }}</td>
                            <td class="px-4 py-3 text-gray-500">{{ v.min_order ? fmt(v.min_order) : '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <span v-if="v.quota">{{ v.used_count }}/{{ v.quota }}</span>
                                <span v-else class="text-gray-400">∞</span>
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs">
                                <div v-if="v.start_date || v.end_date">
                                    <div v-if="v.start_date">Mulai: {{ v.start_date }}</div>
                                    <div v-if="v.end_date">Sampai: {{ v.end_date }}</div>
                                </div>
                                <span v-else class="text-gray-400">Tidak terbatas</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span :class="['px-2 py-0.5 rounded-full text-xs font-semibold', v.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-600']">
                                    {{ v.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <Link :href="route('transactions.vouchers.edit', v.id)">
                                        <Button variant="outline" size="sm"><Pencil class="w-3 h-3" /></Button>
                                    </Link>
                                    <Button variant="outline" size="sm" class="text-red-500 hover:bg-red-50" @click="confirmDelete = v.id">
                                        <Trash2 class="w-3 h-3" />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="vouchers.last_page > 1" class="flex items-center justify-between px-4 py-3 border-t border-gray-200">
                <p class="text-sm text-gray-500">Total: {{ vouchers.total }} voucher</p>
                <div class="flex gap-1">
                    <template v-for="link in vouchers.links" :key="link.label">
                        <Link v-if="link.url" :href="link.url"
                            :class="['px-3 py-1 rounded text-sm border', link.active ? 'bg-primary text-white border-primary' : 'border-gray-200 hover:bg-gray-50']"
                            v-html="link.label" />
                        <span v-else class="px-3 py-1 rounded text-sm border border-gray-100 text-gray-300 cursor-default" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>

        <!-- Delete Confirm Modal -->
        <div v-if="confirmDelete !== null" class="fixed inset-0 bg-black/40 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl p-6 max-w-sm w-full shadow-xl">
                <h3 class="font-bold text-lg mb-2">Hapus Voucher?</h3>
                <p class="text-sm text-gray-500 mb-6">Tindakan ini tidak dapat dibatalkan.</p>
                <div class="flex gap-3 justify-end">
                    <Button variant="outline" @click="confirmDelete = null">Batal</Button>
                    <Button variant="destructive" :disabled="deleting" @click="deleteVoucher(confirmDelete!)">
                        {{ deleting ? 'Menghapus...' : 'Hapus' }}
                    </Button>
                </div>
            </div>
        </div>
        </div>
    </AppLayout>
</template>
