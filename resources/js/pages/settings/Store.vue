<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { computed, ref } from 'vue'
import { Settings, Plus, Trash2, CheckCircle, Search, MapPin } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import axios from 'axios'

interface BankAccount {
    bank: string
    account_number: string
    account_name: string
}

interface StoreSettings {
    store_name: string
    store_address: string
    store_phone: string
    store_email: string
    bank_accounts: BankAccount[]
    shipper_api_key: string
    shipper_origin_area_id: string
    whatsapp_number: string
    tax_enabled: boolean
    tax_percentage: number
}

const props = defineProps<{
    settings: StoreSettings
    isShipperSandbox: boolean
    shipperBaseUrl: string
}>()

const page = usePage()
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string })

const form = useForm({
    store_name: props.settings.store_name ?? '',
    store_address: props.settings.store_address ?? '',
    store_phone: props.settings.store_phone ?? '',
    store_email: props.settings.store_email ?? '',
    bank_accounts: (props.settings.bank_accounts ?? []) as BankAccount[],
    shipper_api_key: props.settings.shipper_api_key ?? '',
    shipper_origin_area_id: props.settings.shipper_origin_area_id ?? '',
    whatsapp_number: props.settings.whatsapp_number ?? '',
    tax_enabled: props.settings.tax_enabled ?? false,
    tax_percentage: props.settings.tax_percentage ?? 11,
})

const addBank = () => {
    form.bank_accounts.push({ bank: '', account_number: '', account_name: '' })
}

const removeBank = (index: number) => {
    form.bank_accounts.splice(index, 1)
}

const submit = () => {
    form.put(route('transactions.store-settings.update'))
}

// ─── Shipper area search ──────────────────────────────────────────────────────
interface AreaResult {
    id: string
    name: string
    suburb?: string
    city?: string
    province?: string
    postcode?: string
}

const areaQuery    = ref('')
const areaResults  = ref<AreaResult[]>([])
const areaLoading  = ref(false)
const areaError    = ref('')
const showSearch   = ref(false)

const searchArea = async () => {
    if (areaQuery.value.trim().length < 3) {
        areaError.value = 'Masukkan minimal 3 karakter.'
        return
    }
    areaLoading.value = true
    areaError.value   = ''
    areaResults.value = []
    try {
        const res = await axios.get(route('transactions.store-settings.search-area'), {
            params: { q: areaQuery.value.trim() },
        })
        areaResults.value = res.data
        if (!res.data.length) areaError.value = 'Area tidak ditemukan. Coba kata kunci lain.'
    } catch {
        areaError.value = 'Gagal mencari area. Pastikan API Key Shipper sudah disimpan.'
    } finally {
        areaLoading.value = false
    }
}

const pickArea = (area: AreaResult) => {
    form.shipper_origin_area_id = String(area.id)
    showSearch.value  = false
    areaQuery.value   = ''
    areaResults.value = []
    areaError.value   = ''
}
</script>

<template>
    <AppLayout>
        <Head title="Pengaturan Toko" />

        <div class="flex flex-1 flex-col gap-6 p-6">
        <div class="flex items-center gap-3">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                    <Settings class="w-6 h-6 text-primary" /> Pengaturan Toko
                </h1>
                <p class="text-sm text-gray-500 mt-1">Konfigurasi informasi toko dan pembayaran</p>
            </div>
        </div>

        <!-- Flash -->
        <div v-if="flash?.success" class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm flex items-center gap-2">
            <CheckCircle class="w-4 h-4 flex-shrink-0" /> {{ flash.success }}
        </div>

        <form @submit.prevent="submit" class="max-w-2xl space-y-6">

            <!-- Informasi Toko -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                <h2 class="font-semibold text-gray-800">Informasi Toko</h2>

                <div class="space-y-1.5">
                    <Label for="store_name">Nama Toko</Label>
                    <Input id="store_name" v-model="form.store_name" placeholder="Jaya PC Jakarta" />
                    <p v-if="form.errors.store_name" class="text-xs text-red-500">{{ form.errors.store_name }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="store_address">Alamat Toko</Label>
                    <Textarea id="store_address" v-model="form.store_address" placeholder="Jl. Raya Jakarta..." rows="2" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <Label for="store_phone">Nomor Telepon</Label>
                        <Input id="store_phone" v-model="form.store_phone" placeholder="021-XXXXXXXX" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="store_email">Email Toko</Label>
                        <Input id="store_email" v-model="form.store_email" type="email" placeholder="toko@example.com" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="whatsapp_number">Nomor WhatsApp CS</Label>
                    <Input id="whatsapp_number" v-model="form.whatsapp_number" placeholder="628xxxxxxxxxx" />
                    <p class="text-xs text-gray-400">Format internasional tanpa + (contoh: 6281234567890)</p>
                </div>
            </div>

            <!-- Rekening Bank -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold text-gray-800">Rekening Pembayaran</h2>
                    <Button type="button" variant="outline" size="sm" @click="addBank">
                        <Plus class="w-4 h-4 mr-1" /> Tambah Rekening
                    </Button>
                </div>

                <div v-if="form.bank_accounts.length === 0" class="text-center py-6 text-gray-400 text-sm border border-dashed border-gray-200 rounded-lg">
                    Belum ada rekening. Klik "Tambah Rekening" untuk menambahkan.
                </div>

                <div v-for="(bank, i) in form.bank_accounts" :key="i" class="border border-gray-200 rounded-lg p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-semibold text-gray-700">Rekening {{ i + 1 }}</span>
                        <button type="button" @click="removeBank(i)" class="text-red-400 hover:text-red-600 transition-colors">
                            <Trash2 class="w-4 h-4" />
                        </button>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="space-y-1">
                            <Label class="text-xs">Bank</Label>
                            <Input v-model="bank.bank" placeholder="BCA" />
                        </div>
                        <div class="space-y-1">
                            <Label class="text-xs">No. Rekening</Label>
                            <Input v-model="bank.account_number" placeholder="1234567890" />
                        </div>
                        <div class="space-y-1">
                            <Label class="text-xs">Atas Nama</Label>
                            <Input v-model="bank.account_name" placeholder="Nama Pemilik" />
                        </div>
                    </div>
                </div>
                <p v-if="form.errors.bank_accounts" class="text-xs text-red-500">{{ form.errors.bank_accounts }}</p>
            </div>

            <!-- Shipper API -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-gray-800">Integrasi Shipper</h2>
                        <p class="text-sm text-gray-500 mt-0.5">
                            Konfigurasi API Shipper untuk kalkulasi ongkos kirim real-time.
                            Jika Origin Area ID kosong, checkout akan menggunakan tarif estimasi (JNE/J&T/SiCepat).
                        </p>
                    </div>
                    <span v-if="isShipperSandbox"
                        class="shrink-0 text-xs font-semibold bg-amber-100 text-amber-700 border border-amber-200 px-2.5 py-1 rounded-full">
                        SANDBOX
                    </span>
                </div>

                <!-- Sandbox warning -->
                <div v-if="isShipperSandbox" class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-sm text-amber-800 space-y-1">
                    <p class="font-semibold">Mode Sandbox Aktif</p>
                    <p class="text-xs">
                        URL: <span class="font-mono">{{ shipperBaseUrl }}</span>
                    </p>
                    <p class="text-xs">
                        Endpoint pencarian area (<code class="bg-amber-100 px-1 rounded">/location</code>) tidak tersedia di sandbox Shipper.
                        Untuk mencari Origin Area ID, gunakan API production sementara atau cari langsung dari
                        <strong>dashboard Shipper → Settings → Origin</strong> dan input ID-nya secara manual di bawah.
                    </p>
                </div>

                <div class="space-y-1.5">
                    <Label for="shipper_api_key">API Key Shipper</Label>
                    <Input id="shipper_api_key" v-model="form.shipper_api_key" type="password" placeholder="sk-xxxxxxxx" />
                    <p v-if="form.errors.shipper_api_key" class="text-xs text-red-500">{{ form.errors.shipper_api_key }}</p>
                </div>

                <div class="space-y-1.5">
                    <Label for="shipper_origin_area_id">Origin Area ID</Label>
                    <div class="flex gap-2">
                        <Input
                            id="shipper_origin_area_id"
                            v-model="form.shipper_origin_area_id"
                            placeholder="Kosongkan untuk pakai tarif estimasi"
                            class="font-mono"
                        />
                        <Button
                            v-if="!isShipperSandbox"
                            type="button"
                            variant="outline"
                            size="sm"
                            class="shrink-0"
                            :disabled="!form.shipper_api_key"
                            :title="!form.shipper_api_key ? 'Isi API Key terlebih dahulu' : 'Cari area asal pengiriman'"
                            @click="showSearch = !showSearch"
                        >
                            <Search class="w-4 h-4 mr-1" />
                            Cari Area
                        </Button>
                    </div>
                    <p v-if="isShipperSandbox && !form.shipper_origin_area_id" class="text-xs text-amber-600">
                        ⚠ Mode sandbox: input Area ID secara manual. Cari di dashboard Shipper atau gunakan API production sementara.
                    </p>
                    <p v-else-if="!form.shipper_api_key && !isShipperSandbox" class="text-xs text-amber-500">
                        ⚠ Simpan API Key dulu sebelum mencari area.
                    </p>
                    <p v-else-if="!form.shipper_origin_area_id && !isShipperSandbox" class="text-xs text-gray-400">
                        Klik "Cari Area" → ketik nama kota toko → pilih dari hasil.
                    </p>
                    <p v-if="form.shipper_origin_area_id" class="text-xs text-green-600">
                        ✓ Area ID tersimpan: <span class="font-mono font-bold">{{ form.shipper_origin_area_id }}</span>
                    </p>
                    <p v-if="form.errors.shipper_origin_area_id" class="text-xs text-red-500">{{ form.errors.shipper_origin_area_id }}</p>

                    <!-- Area Search Panel (production only) -->
                    <div v-if="showSearch && !isShipperSandbox" class="border border-gray-200 rounded-lg p-4 space-y-3 bg-gray-50">
                        <p class="text-xs font-semibold text-gray-600 flex items-center gap-1">
                            <MapPin class="w-3 h-3" /> Cari berdasarkan nama kecamatan / kelurahan / kota
                        </p>
                        <div class="flex gap-2">
                            <Input
                                v-model="areaQuery"
                                placeholder="Contoh: Kebayoran Baru, Senayan, Jakarta Selatan..."
                                @keydown.enter="searchArea"
                                :disabled="areaLoading"
                            />
                            <Button type="button" variant="default" size="sm" class="shrink-0" :disabled="areaLoading" @click="searchArea">
                                {{ areaLoading ? 'Mencari...' : 'Cari' }}
                            </Button>
                        </div>

                        <p v-if="areaError" class="text-xs text-red-500">{{ areaError }}</p>

                        <div v-if="areaResults.length" class="space-y-1 max-h-60 overflow-y-auto">
                            <button
                                v-for="area in areaResults"
                                :key="area.id"
                                type="button"
                                class="w-full text-left flex items-start justify-between gap-3 px-3 py-2.5 rounded-lg bg-white border border-gray-200 hover:border-primary hover:bg-primary/5 transition-colors cursor-pointer"
                                @click="pickArea(area)"
                            >
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-800 truncate">{{ area.name }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ [area.suburb, area.city, area.province].filter(Boolean).join(', ') }}
                                        <span v-if="area.postcode" class="ml-1 text-gray-400">{{ area.postcode }}</span>
                                    </p>
                                </div>
                                <span class="text-xs font-mono bg-primary/10 text-primary px-2 py-0.5 rounded shrink-0">
                                    ID: {{ area.id }}
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PPN / Pajak -->
            <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                <h2 class="font-semibold text-gray-800">Pajak (PPN)</h2>
                <p class="text-sm text-gray-500">Atur apakah harga produk sudah termasuk PPN dan berapa persentasenya.</p>

                <div class="flex items-center gap-3">
                    <input
                        id="tax_enabled"
                        type="checkbox"
                        v-model="form.tax_enabled"
                        class="w-4 h-4 rounded border-gray-300 text-primary cursor-pointer"
                    />
                    <Label for="tax_enabled" class="cursor-pointer">Aktifkan PPN</Label>
                </div>

                <div v-if="form.tax_enabled" class="space-y-1.5">
                    <Label for="tax_percentage">Persentase PPN (%)</Label>
                    <div class="flex items-center gap-2 max-w-xs">
                        <Input
                            id="tax_percentage"
                            v-model.number="form.tax_percentage"
                            type="number"
                            min="0"
                            max="100"
                            step="0.1"
                            placeholder="11"
                        />
                        <span class="text-sm text-gray-500 font-medium">%</span>
                    </div>
                    <p class="text-xs text-gray-400">Akan ditampilkan di halaman keranjang & checkout sebagai "Sudah termasuk PPN {{ form.tax_percentage }}%"</p>
                    <p v-if="form.errors.tax_percentage" class="text-xs text-red-500">{{ form.errors.tax_percentage }}</p>
                </div>
            </div>

            <!-- Save -->
            <Button type="submit" :disabled="form.processing">
                {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
            </Button>
        </form>
        </div>
    </AppLayout>
</template>
