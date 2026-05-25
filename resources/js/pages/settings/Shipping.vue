<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { computed, ref, watch } from 'vue'
import { Truck, CheckCircle, Search, MapPin } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import axios from 'axios'

interface Settings {
    shipper_api_key: string
    shipper_origin_area_id: string
    active_couriers: string[]
    shipping_insurance: boolean
    handling_fee: number
}

const props = defineProps<{
    settings: Settings
    isShipperSandbox: boolean
    shipperBaseUrl: string
    logistics: any[]
}>()

const page = usePage()
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string })

const form = useForm({
    shipper_api_key: props.settings.shipper_api_key ?? '',
    shipper_origin_area_id: props.settings.shipper_origin_area_id ?? '',
    active_couriers: props.settings.active_couriers ?? [],
    shipping_insurance: props.settings.shipping_insurance ?? false,
    handling_fee: props.settings.handling_fee ?? 0,
})

const submit = () => {
    form.put(route('admin-settings.shipping.update'))
}

// ─── Connection Test ──────────────────────────────────────────────────────────
const testingConnection = ref(false)
const connectionStatus  = ref<{ success: boolean; message: string } | null>(null)

const testConnection = async () => {
    testingConnection.value = true
    connectionStatus.value  = null
    try {
        const res = await axios.get(route('admin-settings.shipping.test-connection'))
        connectionStatus.value = res.data
    } catch {
        connectionStatus.value = { success: false, message: 'Terjadi kesalahan sistem saat mencoba koneksi.' }
    } finally {
        testingConnection.value = false
    }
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
        const res = await axios.get(route('admin-settings.shipping.search-area'), {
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

// ─── Couriers Toggles ─────────────────────────────────────────────────────────

// Initialize all couriers as active if settings array is empty but logistics exist
if (props.settings.active_couriers.length === 0 && props.logistics.length > 0) {
    form.active_couriers = props.logistics.map(l => String(l.id))
}

const toggleCourier = (id: string) => {
    const idx = form.active_couriers.indexOf(id)
    if (idx > -1) {
        form.active_couriers.splice(idx, 1)
    } else {
        form.active_couriers.push(id)
    }
}

</script>

<template>
    <AppLayout>
        <Head title="Pengaturan Pengiriman" />

        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <Truck class="w-6 h-6 text-primary" /> Pengaturan Pengiriman
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">Integrasi Shipper API dan opsi kurir yang aktif</p>
                </div>
            </div>

            <!-- Flash -->
            <div v-if="flash?.success" class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm flex items-center gap-2 max-w-3xl">
                <CheckCircle class="w-4 h-4 flex-shrink-0" /> {{ flash.success }}
            </div>

            <form @submit.prevent="submit" class="max-w-3xl space-y-6">

                <!-- Shipper API -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-gray-800">Integrasi Shipper</h2>
                            <p class="text-sm text-gray-500 mt-0.5">
                                Konfigurasi API Shipper untuk kalkulasi ongkos kirim real-time.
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
                    </div>

                    <div class="space-y-3">
                        <div class="space-y-1.5">
                            <Label for="shipper_api_key">API Key Shipper</Label>
                            <div class="flex gap-2">
                                <Input id="shipper_api_key" v-model="form.shipper_api_key" type="password" placeholder="sk-xxxxxxxx" class="flex-1" />
                                <Button type="button" variant="secondary" size="sm" @click="testConnection" :disabled="testingConnection || !form.shipper_api_key">
                                    {{ testingConnection ? 'Mengecek...' : 'Cek Koneksi' }}
                                </Button>
                            </div>
                            <p v-if="form.errors.shipper_api_key" class="text-xs text-red-500">{{ form.errors.shipper_api_key }}</p>
                        </div>

                        <div v-if="connectionStatus" :class="['p-3 rounded-lg text-sm border', connectionStatus.success ? 'bg-green-50 border-green-200 text-green-700' : 'bg-red-50 border-red-200 text-red-700']">
                            {{ connectionStatus.message }}
                        </div>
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
                                type="button"
                                variant="outline"
                                size="sm"
                                class="shrink-0"
                                :disabled="!form.shipper_api_key"
                                @click="showSearch = !showSearch"
                            >
                                <Search class="w-4 h-4 mr-1" />
                                Cari Area
                            </Button>
                        </div>
                        <p v-if="!form.shipper_api_key" class="text-xs text-amber-500">
                            ⚠ Simpan API Key dulu sebelum mencari area.
                        </p>
                        <p v-else-if="!form.shipper_origin_area_id" class="text-xs text-gray-400">
                            Klik "Cari Area" → ketik nama kota toko → pilih dari hasil.
                        </p>
                        <p v-if="form.shipper_origin_area_id" class="text-xs text-green-600">
                            ✓ Area ID tersimpan: <span class="font-mono font-bold">{{ form.shipper_origin_area_id }}</span>
                        </p>

                        <!-- Area Search Panel -->
                        <div v-if="showSearch" class="border border-gray-200 rounded-lg p-4 space-y-3 bg-gray-50 mt-2">
                            <p class="text-xs font-semibold text-gray-600 flex items-center gap-1">
                                <MapPin class="w-3 h-3" /> Cari berdasarkan nama kecamatan / kelurahan / kota
                            </p>
                            <div class="flex gap-2">
                                <Input
                                    v-model="areaQuery"
                                    placeholder="Contoh: Kebayoran Baru, Senayan, Jakarta Selatan..."
                                    @keydown.enter.prevent="searchArea"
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

                <!-- Biaya & Proteksi -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-6 shadow-sm">
                    <h2 class="font-semibold text-gray-800">Biaya & Proteksi</h2>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="space-y-3">
                            <Label class="text-sm font-semibold">Asuransi Pengiriman</Label>
                            <div class="flex items-center gap-3">
                                <input
                                    id="shipping_insurance"
                                    type="checkbox"
                                    v-model="form.shipping_insurance"
                                    class="w-4 h-4 rounded border-gray-300 text-primary cursor-pointer"
                                />
                                <Label for="shipping_insurance" class="cursor-pointer font-normal text-gray-600">Aktifkan Asuransi Otomatis</Label>
                            </div>
                            <p class="text-xs text-gray-400">Shipper akan menghitung biaya asuransi berdasarkan total harga produk.</p>
                        </div>

                        <div class="space-y-3">
                            <Label for="handling_fee" class="text-sm font-semibold">Biaya Penanganan (Handling Fee)</Label>
                            <div class="flex items-center gap-2 max-w-[200px]">
                                <span class="text-sm text-gray-500">Rp</span>
                                <Input id="handling_fee" v-model.number="form.handling_fee" type="number" min="0" placeholder="0" />
                            </div>
                            <p class="text-xs text-gray-400">Ditambahkan ke total ongkir sebagai biaya packing/admin.</p>
                        </div>
                    </div>
                </div>

                <!-- Logistics / Couriers -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                    <div>
                        <h2 class="font-semibold text-gray-800">Kurir Tersedia</h2>
                        <p class="text-sm text-gray-500 mt-0.5">
                            Pilih kurir mana saja yang aktif dan dapat dipilih oleh pelanggan saat checkout.
                        </p>
                    </div>

                    <div v-if="!form.shipper_api_key" class="text-sm text-amber-600 bg-amber-50 border border-amber-200 p-3 rounded-lg">
                        Mohon isi API Key Shipper terlebih dahulu untuk melihat daftar kurir.
                    </div>
                    <div v-else-if="logistics.length === 0" class="text-sm text-gray-500 text-center py-6 border border-dashed rounded-lg">
                        Gagal memuat kurir. Pastikan API Key valid dan koneksi stabil.
                    </div>
                    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-4">
                        <label v-for="courier in logistics" :key="courier.id"
                            :class="[
                                'flex items-center gap-3 p-3 rounded-lg border cursor-pointer transition-colors',
                                form.active_couriers.includes(String(courier.id)) ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-gray-300 bg-white'
                            ]">
                            <input
                                type="checkbox"
                                :value="String(courier.id)"
                                :checked="form.active_couriers.includes(String(courier.id))"
                                @change="toggleCourier(String(courier.id))"
                                class="w-4 h-4 rounded border-gray-300 text-primary"
                            />
                            <div class="flex items-center gap-3 flex-1 min-w-0">
                                <img v-if="courier.logo_url" :src="courier.logo_url" :alt="courier.name" class="w-10 h-10 object-contain" />
                                <div v-else class="w-10 h-10 bg-gray-100 rounded flex items-center justify-center text-xs text-gray-400 font-bold">{{ courier.code }}</div>
                                <div>
                                    <p class="font-semibold text-sm text-gray-800">{{ courier.name }}</p>
                                    <p class="text-xs text-gray-500">Reguler, YES, dsb</p>
                                </div>
                            </div>
                        </label>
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
