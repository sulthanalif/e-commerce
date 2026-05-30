<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import axios from 'axios'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { ArrowLeft, ClipboardList, Search, Plus, Trash2, Tag, X, Loader2, ShoppingCart, Truck, User, MapPin } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import ComboBox from '@/components/ui/combo-box/ComboBox.vue'
import InputError from '@/components/InputError.vue'

interface SalesUser {
    id: string
    name: string
    email: string
}

interface Region {
    code: string
    name: string
}

interface ProductResult {
    sku_id: string
    sku_code: string
    name: string
    price: number
    stock: number
    image: string | null
    attributes: Record<string, string>
}

interface SelectedItem {
    sku_id: string
    sku_code: string
    name: string
    price: number
    stock: number
    image: string | null
    qty: number
}

interface ShippingRate {
    courier: string
    courier_code: string
    service: string
    service_code: string
    price: number
    etd: string
}

interface AppliedVoucher {
    code: string
    name: string
    type: string
    discount: number
}

interface BankAccount {
    bank: string
    account_number: string
    account_name: string
}

const props = defineProps<{
    salesUsers: SalesUser[]
    isSales: boolean
    authSalesId: string | null
    bankAccounts: BankAccount[]
}>()

const page   = usePage()
const flash  = computed(() => (page.props as any).flash  as { success?: string; error?: string })
const errors = computed(() => (page.props as any).errors as Record<string, string> ?? {})

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID')

// ── Section 1: Pemesan ──────────────────────────────────────────────────────
// If logged-in user is sales, lock to their own ID; otherwise let admin pick
const salesId = ref<string | null>(props.authSalesId ?? null)

const salesOptions = computed(() =>
    props.salesUsers.map(s => ({ value: s.id, label: `${s.name} — ${s.email}` }))
)
const customerName  = ref('')
const customerPhone = ref('')
const customerEmail = ref('')

// ── Section 2: Alamat ────────────────────────────────────────────────────────
const provinces = ref<Region[]>([])
const cities    = ref<Region[]>([])
const districts = ref<Region[]>([])
const villages  = ref<Region[]>([])

const selProvince = ref<Region | null>(null)
const selCity     = ref<Region | null>(null)
const selDistrict = ref<Region | null>(null)
const selVillage  = ref<Region | null>(null)

const qProvince = ref('')
const qCity     = ref('')
const qDistrict = ref('')
const qVillage  = ref('')

const openProvince = ref(false)
const openCity     = ref(false)
const openDistrict = ref(false)
const openVillage  = ref(false)

const loadingCities    = ref(false)
const loadingDistricts = ref(false)
const loadingVillages  = ref(false)

const postalCode  = ref('')
const fullAddress = ref('')
const destAreaId  = ref('')

const filteredProvinces = computed(() => {
    const q = qProvince.value.trim().toLowerCase()
    return q ? provinces.value.filter(p => p.name.toLowerCase().includes(q)) : provinces.value
})
const filteredCities = computed(() => {
    const q = qCity.value.trim().toLowerCase()
    return q ? cities.value.filter(c => c.name.toLowerCase().includes(q)) : cities.value
})
const filteredDistricts = computed(() => {
    const q = qDistrict.value.trim().toLowerCase()
    return q ? districts.value.filter(d => d.name.toLowerCase().includes(q)) : districts.value
})
const filteredVillages = computed(() => {
    const q = qVillage.value.trim().toLowerCase()
    return q ? villages.value.filter(v => v.name.toLowerCase().includes(q)) : villages.value
})

const pickProvince = async (p: Region) => {
    selProvince.value   = p
    qProvince.value     = p.name
    openProvince.value  = false
    selCity.value = selDistrict.value = selVillage.value = null
    qCity.value = qDistrict.value = qVillage.value = ''
    cities.value = districts.value = villages.value = []
    destAreaId.value    = ''
    shippingRates.value = []
    selectedRate.value  = null
    loadingCities.value = true
    try {
        const res = await axios.get(`/api/region/regencies/${p.code}`)
        cities.value = res.data
    } finally { loadingCities.value = false }
}

const pickCity = async (c: Region) => {
    selCity.value   = c
    qCity.value     = c.name
    openCity.value  = false
    selDistrict.value = selVillage.value = null
    qDistrict.value = qVillage.value = ''
    districts.value = villages.value = []
    destAreaId.value    = ''
    shippingRates.value = []
    selectedRate.value  = null
    loadingDistricts.value = true
    try {
        const res = await axios.get(`/api/region/districts/${c.code}`)
        districts.value = res.data
    } finally { loadingDistricts.value = false }
}

const pickDistrict = async (d: Region) => {
    selDistrict.value  = d
    qDistrict.value    = d.name
    openDistrict.value = false
    selVillage.value   = null
    qVillage.value     = ''
    villages.value     = []
    destAreaId.value   = ''
    shippingRates.value = []
    selectedRate.value  = null
    loadingVillages.value = true
    try {
        const [vRes, sRes] = await Promise.allSettled([
            axios.get(`/api/region/villages/${d.code}`),
            axios.get('/checkout/shipper-area', { params: { q: d.name } }),
        ])
        if (vRes.status === 'fulfilled') villages.value   = vRes.value.data
        if (sRes.status === 'fulfilled') destAreaId.value = sRes.value.data.area_id ?? ''
    } finally { loadingVillages.value = false }

    fetchRates()
}

const pickVillage = (v: Region) => {
    selVillage.value  = v
    qVillage.value    = v.name
    openVillage.value = false
}

axios.get('/api/region/provinces').then(res => { provinces.value = res.data }).catch(() => {})

// ── Section 4: Produk (declared early to avoid TDZ in watch below) ───────────
const selectedItems = ref<SelectedItem[]>([])

// ── Section 3: Pengiriman ────────────────────────────────────────────────────
const shippingRates = ref<ShippingRate[]>([])
const selectedRate  = ref<ShippingRate | null>(null)
const loadingRates  = ref(false)

const fetchRates = async () => {
    loadingRates.value  = true
    shippingRates.value = []
    selectedRate.value  = null

    const rawWeightGrams = selectedItems.value.reduce((s, i) => s + i.qty * 500, 0)
    const weight = Math.max(0.1, isFinite(rawWeightGrams) ? rawWeightGrams / 1000 : 0.1)
    const value  = subtotal.value || 100000

    try {
        const res = await axios.post(route('checkout.shipping-rates'), {
            destination_area_id: destAreaId.value,
            weight,
            item_value: value,
        })
        // Endpoint mengembalikan { rates: [...], insurance: bool }
        const rates = Array.isArray(res.data) ? res.data : (res.data.rates ?? [])
        shippingRates.value = rates
        if (rates.length > 0) selectedRate.value = rates[0]
    } catch {
        shippingRates.value = []
    } finally {
        loadingRates.value = false
    }
}

// Refetch rates when cart weight/value changes (only if district already picked)
watch([() => selectedItems.value.length, () => selectedItems.value.map(i => i.qty).join()], () => {
    if (selDistrict.value) fetchRates()
})

// ── Product search ────────────────────────────────────────────────────────────
const productQuery   = ref('')
const productResults = ref<ProductResult[]>([])
const loadingSearch  = ref(false)
const showResults    = ref(false)

let searchTimer: ReturnType<typeof setTimeout>

const onProductSearch = () => {
    clearTimeout(searchTimer)
    if (!productQuery.value.trim()) {
        productResults.value = []
        showResults.value    = false
        return
    }
    searchTimer = setTimeout(async () => {
        loadingSearch.value = true
        try {
            const res = await axios.get(route('transactions.orders.search-products'), {
                params: { q: productQuery.value },
            })
            productResults.value = res.data
            showResults.value    = productResults.value.length > 0
        } catch {
            productResults.value = []
        } finally {
            loadingSearch.value = false
        }
    }, 300)
}

const addProduct = (p: ProductResult) => {
    const existing = selectedItems.value.find(i => i.sku_id === p.sku_id)
    if (existing) {
        existing.qty = Math.min(existing.qty + 1, p.stock)
    } else {
        selectedItems.value.push({ ...p, qty: 1 })
    }
    productQuery.value   = ''
    productResults.value = []
    showResults.value    = false
}

const removeItem = (skuId: string) => {
    selectedItems.value = selectedItems.value.filter(i => i.sku_id !== skuId)
}

const clampQty = (item: SelectedItem) => {
    item.qty = Math.max(1, Math.min(item.qty, item.stock))
}

// ── Section 5: Voucher & Pembayaran ──────────────────────────────────────────
const voucherInput    = ref('')
const appliedVoucher  = ref<AppliedVoucher | null>(null)
const applyingVoucher = ref(false)
const voucherError    = ref('')

const applyVoucher = async () => {
    if (!voucherInput.value.trim()) return
    applyingVoucher.value = true
    voucherError.value    = ''
    try {
        const res = await axios.post(route('transactions.orders.apply-voucher'), {
            code:     voucherInput.value.trim(),
            subtotal: subtotal.value,
        })
        appliedVoucher.value = res.data.voucher
        voucherInput.value   = ''
    } catch (err: any) {
        voucherError.value   = err.response?.data?.message ?? 'Voucher tidak valid.'
        appliedVoucher.value = null
    } finally {
        applyingVoucher.value = false
    }
}

const removeVoucher = () => {
    appliedVoucher.value = null
    voucherInput.value   = ''
    voucherError.value   = ''
}

const paymentMethod = ref(props.bankAccounts.length > 0 ? `Transfer ${props.bankAccounts[0].bank}` : '')
const notes         = ref('')

// ── Bukti pembayaran (admin upload langsung) ───────────────────────────────────
const proofFile    = ref<File | null>(null)
const proofPreview = ref<string | null>(null)
const onProofChange = (e: Event) => {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null
    proofFile.value    = file
    proofPreview.value = file && file.type.startsWith('image/') ? URL.createObjectURL(file) : null
}

// ── Totals ────────────────────────────────────────────────────────────────────
const subtotal        = computed(() => selectedItems.value.reduce((s, i) => s + i.price * i.qty, 0))
const voucherDiscount = computed(() => appliedVoucher.value?.discount ?? 0)
const shippingCost    = computed(() => selectedRate.value?.price ?? 0)
const grandTotal      = computed(() => Math.max(0, subtotal.value - voucherDiscount.value + shippingCost.value))

// ── Submit ────────────────────────────────────────────────────────────────────
const submitting  = ref(false)
const submitError = ref('')

const submit = () => {
    submitError.value = ''

    if (selectedItems.value.length === 0) {
        submitError.value = 'Tambahkan minimal satu produk.'
        return
    }
    if (!customerName.value.trim()) {
        submitError.value = 'Nama pelanggan wajib diisi.'
        return
    }
    if (!selDistrict.value) {
        submitError.value = 'Kecamatan wajib dipilih.'
        return
    }
    if (!selectedRate.value) {
        submitError.value = 'Pilih metode pengiriman.'
        return
    }
    if (!proofFile.value) {
        submitError.value = 'Bukti pembayaran wajib diunggah.'
        return
    }

    submitting.value = true

    router.post(route('transactions.orders.store'), {
        sales_id:            salesId.value ?? null,
        customer_name:       customerName.value.trim(),
        customer_phone:      customerPhone.value.trim(),
        customer_email:      customerEmail.value.trim() || null,
        province:            selProvince.value?.name ?? '',
        city:                selCity.value?.name ?? '',
        district:            selDistrict.value?.name ?? '',
        village:             selVillage.value?.name ?? null,
        postal_code:         postalCode.value.trim() || null,
        full_address:        fullAddress.value.trim(),
        destination_area_id: destAreaId.value || null,
        items: selectedItems.value.map(i => ({ sku_id: i.sku_id, qty: i.qty })),
        courier:         selectedRate.value?.courier ?? null,
        courier_service: selectedRate.value?.service ?? null,
        shipper_rate_id: selectedRate.value?.service_code ?? null,
        shipping_cost:   shippingCost.value,
        estimated_days:  selectedRate.value?.etd ?? null,
        payment_method:  paymentMethod.value,
        voucher_code:    appliedVoucher.value?.code ?? null,
        notes:           notes.value.trim() || null,
        payment_proof:   proofFile.value,
    }, {
        forceFormData:   true,
        onError:  () => { submitting.value = false },
        onFinish: () => { submitting.value = false },
    })
}
</script>

<template>
    <AppLayout>
        <Head title="Buat Pesanan Manual" />

        <div class="flex flex-1 flex-col gap-6 p-6 max-w-5xl mx-auto w-full">

            <!-- Header -->
            <div class="flex items-center gap-3">
                <Link :href="route('transactions.orders.index')">
                    <Button variant="outline" size="sm"><ArrowLeft class="w-4 h-4" /></Button>
                </Link>
                <div>
                    <h1 class="text-xl font-bold text-gray-900 flex items-center gap-2">
                        <ClipboardList class="w-5 h-5 text-primary" /> Buat Pesanan Manual
                    </h1>
                    <p class="text-sm text-gray-500">Buat pesanan atas nama pelanggan secara manual</p>
                </div>
            </div>

            <!-- Flash / Submit error -->
            <div v-if="flash?.error" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                {{ flash.error }}
            </div>
            <div v-if="submitError" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                {{ submitError }}
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- ── Left column ─────────────────────────────────────────── -->
                <div class="lg:col-span-2 space-y-5">

                    <!-- Section 1: Informasi Pemesan -->
                    <div class="bg-white rounded-xl border border-gray-200">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                            <User class="w-4 h-4 text-gray-500" />
                            <h2 class="font-semibold text-gray-800 text-sm">Informasi Pemesan</h2>
                        </div>
                        <div class="p-4 space-y-4">

                            <!-- Sales -->
                            <div v-if="isSales" class="space-y-1.5">
                                <Label>Sales</Label>
                                <p class="text-sm text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2">
                                    Pesanan ini akan dicatat atas nama Anda.
                                </p>
                            </div>
                            <div v-else class="space-y-1.5">
                                <Label>Sales <span class="text-gray-400 text-xs font-normal">(opsional)</span></Label>
                                <ComboBox
                                    v-model="salesId"
                                    :options="salesOptions"
                                    placeholder="— Tanpa Sales —"
                                    searchPlaceholder="Cari nama sales..."
                                    emptyText="Sales tidak ditemukan."
                                />
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-1.5">
                                    <Label>Nama Pelanggan <span class="text-red-500">*</span></Label>
                                    <Input v-model="customerName" placeholder="Nama lengkap" />
                                    <InputError :message="errors.customer_name" />
                                </div>
                                <div class="space-y-1.5">
                                    <Label>No. HP <span class="text-red-500">*</span></Label>
                                    <Input v-model="customerPhone" placeholder="08xxxxxxxxxx" type="tel" />
                                    <InputError :message="errors.customer_phone" />
                                </div>
                            </div>

                            <div class="space-y-1.5">
                                <Label>Email (opsional)</Label>
                                <Input v-model="customerEmail" placeholder="email@contoh.com" type="email" />
                                <InputError :message="errors.customer_email" />
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Alamat Pengiriman -->
                    <div class="bg-white rounded-xl border border-gray-200">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                            <MapPin class="w-4 h-4 text-gray-500" />
                            <h2 class="font-semibold text-gray-800 text-sm">Alamat Pengiriman</h2>
                        </div>
                        <div class="p-4 space-y-4">

                            <!-- Province -->
                            <div class="relative space-y-1.5">
                                <Label>Provinsi <span class="text-red-500">*</span></Label>
                                <Input
                                    v-model="qProvince"
                                    placeholder="Ketik nama provinsi..."
                                    autocomplete="off"
                                    @focus="openProvince = true"
                                    @input="openProvince = true"
                                />
                                <div v-if="openProvince && filteredProvinces.length"
                                     class="absolute z-50 left-0 right-0 top-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-52 overflow-y-auto">
                                    <button
                                        v-for="p in filteredProvinces" :key="p.code" type="button"
                                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 transition-colors"
                                        @mousedown.prevent="pickProvince(p)"
                                    >{{ p.name }}</button>
                                </div>
                                <InputError :message="errors.province" />
                            </div>

                            <!-- City -->
                            <div v-if="selProvince" class="relative space-y-1.5">
                                <Label>Kota / Kabupaten <span class="text-red-500">*</span></Label>
                                <Input
                                    v-model="qCity"
                                    :placeholder="loadingCities ? 'Memuat...' : 'Ketik nama kota...'"
                                    :disabled="loadingCities"
                                    autocomplete="off"
                                    @focus="openCity = true"
                                    @input="openCity = true"
                                />
                                <div v-if="openCity && filteredCities.length"
                                     class="absolute z-50 left-0 right-0 top-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-52 overflow-y-auto">
                                    <button
                                        v-for="c in filteredCities" :key="c.code" type="button"
                                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 transition-colors"
                                        @mousedown.prevent="pickCity(c)"
                                    >{{ c.name }}</button>
                                </div>
                                <InputError :message="errors.city" />
                            </div>

                            <!-- District -->
                            <div v-if="selCity" class="relative space-y-1.5">
                                <Label>Kecamatan <span class="text-red-500">*</span></Label>
                                <Input
                                    v-model="qDistrict"
                                    :placeholder="loadingDistricts ? 'Memuat...' : 'Ketik nama kecamatan...'"
                                    :disabled="loadingDistricts"
                                    autocomplete="off"
                                    @focus="openDistrict = true"
                                    @input="openDistrict = true"
                                />
                                <div v-if="openDistrict && filteredDistricts.length"
                                     class="absolute z-50 left-0 right-0 top-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-52 overflow-y-auto">
                                    <button
                                        v-for="d in filteredDistricts" :key="d.code" type="button"
                                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 transition-colors"
                                        @mousedown.prevent="pickDistrict(d)"
                                    >{{ d.name }}</button>
                                </div>
                                <p v-if="selDistrict && loadingVillages" class="text-xs text-gray-400">
                                    Mencari area pengiriman...
                                </p>
                                <InputError :message="errors.district" />
                            </div>

                            <!-- Village -->
                            <div v-if="selDistrict && !loadingVillages" class="relative space-y-1.5">
                                <Label>Kelurahan / Desa</Label>
                                <Input
                                    v-model="qVillage"
                                    placeholder="Ketik nama kelurahan (opsional)..."
                                    autocomplete="off"
                                    @focus="openVillage = true"
                                    @input="openVillage = true"
                                />
                                <div v-if="openVillage && filteredVillages.length"
                                     class="absolute z-50 left-0 right-0 top-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-52 overflow-y-auto">
                                    <button
                                        v-for="v in filteredVillages" :key="v.code" type="button"
                                        class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 transition-colors"
                                        @mousedown.prevent="pickVillage(v)"
                                    >{{ v.name }}</button>
                                </div>
                            </div>

                            <!-- Postal Code -->
                            <div v-if="selDistrict" class="space-y-1.5">
                                <Label>Kode Pos</Label>
                                <Input v-model="postalCode" placeholder="Contoh: 12160" maxlength="5" class="max-w-32" />
                                <InputError :message="errors.postal_code" />
                            </div>

                            <!-- Full Address -->
                            <div v-if="selDistrict" class="space-y-1.5">
                                <Label>Alamat Lengkap <span class="text-red-500">*</span></Label>
                                <Textarea v-model="fullAddress" placeholder="Nama jalan, nomor rumah, RT/RW, patokan..." rows="3" />
                                <InputError :message="errors.full_address" />
                            </div>

                        </div>
                    </div>

                    <!-- Section 3: Metode Pengiriman (only after district selected) -->
                    <div v-if="selDistrict" class="bg-white rounded-xl border border-gray-200">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                            <Truck class="w-4 h-4 text-gray-500" />
                            <h2 class="font-semibold text-gray-800 text-sm">Metode Pengiriman</h2>
                        </div>
                        <div class="p-4">
                            <div v-if="loadingRates" class="flex items-center gap-2 text-sm text-gray-500 py-4">
                                <Loader2 class="w-4 h-4 animate-spin" /> Mengambil tarif pengiriman...
                            </div>
                            <div v-else-if="shippingRates.length === 0" class="text-sm text-gray-400 py-4 text-center">
                                Tidak ada tarif tersedia. Pastikan area pengiriman valid.
                            </div>
                            <div v-else class="space-y-2">
                                <label
                                    v-for="rate in shippingRates"
                                    :key="rate.service_code"
                                    class="flex items-center gap-3 p-3 border rounded-lg cursor-pointer transition-colors"
                                    :class="selectedRate?.service_code === rate.service_code
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 hover:border-gray-300'"
                                >
                                    <input type="radio" :value="rate" v-model="selectedRate" class="accent-primary" />
                                    <div class="flex-1 min-w-0">
                                        <div class="text-sm font-medium text-gray-800">{{ rate.courier }} — {{ rate.service }}</div>
                                        <div class="text-xs text-gray-400">Estimasi {{ rate.etd }}</div>
                                    </div>
                                    <div class="text-sm font-semibold text-gray-800 whitespace-nowrap">{{ fmt(rate.price) }}</div>
                                </label>
                            </div>
                            <InputError :message="errors.shipping_cost" class="mt-2" />
                        </div>
                    </div>

                    <!-- Section 4: Produk -->
                    <div class="bg-white rounded-xl border border-gray-200">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                            <ShoppingCart class="w-4 h-4 text-gray-500" />
                            <h2 class="font-semibold text-gray-800 text-sm">Produk</h2>
                        </div>
                        <div class="p-4 space-y-4">

                            <!-- Product search -->
                            <div class="relative">
                                <div class="relative">
                                    <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                                    <Input
                                        v-model="productQuery"
                                        placeholder="Cari produk atau kode SKU..."
                                        class="pl-9"
                                        @input="onProductSearch"
                                        @blur="() => setTimeout(() => showResults = false, 150)"
                                        @focus="() => { if (productResults.length) showResults = true }"
                                    />
                                    <Loader2 v-if="loadingSearch" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 animate-spin text-gray-400" />
                                </div>

                                <!-- Search results dropdown -->
                                <div v-if="showResults && productResults.length"
                                     class="absolute z-50 left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-64 overflow-y-auto">
                                    <button
                                        v-for="p in productResults" :key="p.sku_id" type="button"
                                        class="w-full text-left px-3 py-2.5 hover:bg-gray-50 transition-colors flex items-center gap-3"
                                        @click="addProduct(p)"
                                    >
                                        <img v-if="p.image" :src="p.image" class="w-10 h-10 rounded object-cover flex-shrink-0" />
                                        <div v-else class="w-10 h-10 rounded bg-gray-100 flex-shrink-0 flex items-center justify-center">
                                            <ShoppingCart class="w-4 h-4 text-gray-300" />
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="text-sm font-medium text-gray-800 truncate">{{ p.name }}</div>
                                            <div class="text-xs text-gray-400">{{ p.sku_code }} · Stok: {{ p.stock }}</div>
                                        </div>
                                        <div class="text-sm font-semibold text-primary whitespace-nowrap">{{ fmt(p.price) }}</div>
                                        <Plus class="w-4 h-4 text-gray-400 flex-shrink-0" />
                                    </button>
                                </div>
                            </div>

                            <!-- Selected items table -->
                            <div v-if="selectedItems.length > 0" class="border border-gray-200 rounded-lg overflow-hidden">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50 border-b border-gray-200">
                                        <tr>
                                            <th class="text-left px-3 py-2 font-medium text-gray-600">Produk</th>
                                            <th class="text-center px-3 py-2 font-medium text-gray-600 w-28">Qty</th>
                                            <th class="text-right px-3 py-2 font-medium text-gray-600">Harga</th>
                                            <th class="text-right px-3 py-2 font-medium text-gray-600">Subtotal</th>
                                            <th class="w-10"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <tr v-for="item in selectedItems" :key="item.sku_id" class="hover:bg-gray-50">
                                            <td class="px-3 py-2.5">
                                                <div class="flex items-center gap-2">
                                                    <img v-if="item.image" :src="item.image" class="w-9 h-9 rounded object-cover flex-shrink-0" />
                                                    <div v-else class="w-9 h-9 rounded bg-gray-100 flex-shrink-0" />
                                                    <div>
                                                        <div class="font-medium text-gray-800 leading-tight">{{ item.name }}</div>
                                                        <div class="text-xs text-gray-400">{{ item.sku_code }}</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-3 py-2.5 text-center">
                                                <input
                                                    v-model.number="item.qty"
                                                    type="number" min="1" :max="item.stock"
                                                    @change="clampQty(item)"
                                                    class="w-16 text-center border border-gray-200 rounded px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"
                                                />
                                            </td>
                                            <td class="px-3 py-2.5 text-right text-gray-600">{{ fmt(item.price) }}</td>
                                            <td class="px-3 py-2.5 text-right font-medium text-gray-800">{{ fmt(item.price * item.qty) }}</td>
                                            <td class="px-3 py-2.5 text-center">
                                                <button type="button" @click="removeItem(item.sku_id)"
                                                    class="text-red-400 hover:text-red-600 transition-colors p-1">
                                                    <Trash2 class="w-4 h-4" />
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div v-else class="text-center py-8 text-gray-400 text-sm border border-dashed border-gray-200 rounded-lg">
                                <ShoppingCart class="w-8 h-8 mx-auto mb-2 opacity-40" />
                                Belum ada produk ditambahkan
                            </div>

                            <InputError :message="errors.items" />
                        </div>
                    </div>

                    <!-- Section 5: Voucher & Pembayaran -->
                    <div class="bg-white rounded-xl border border-gray-200">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                            <Tag class="w-4 h-4 text-gray-500" />
                            <h2 class="font-semibold text-gray-800 text-sm">Voucher & Pembayaran</h2>
                        </div>
                        <div class="p-4 space-y-4">

                            <!-- Voucher -->
                            <div class="space-y-1.5">
                                <Label>Kode Voucher (opsional)</Label>
                                <div v-if="appliedVoucher" class="flex items-center gap-2 p-3 bg-green-50 border border-green-200 rounded-lg text-sm">
                                    <Tag class="w-4 h-4 text-green-600 flex-shrink-0" />
                                    <div class="flex-1">
                                        <span class="font-semibold text-green-700">{{ appliedVoucher.code }}</span>
                                        <span class="text-green-600"> — {{ appliedVoucher.name }}</span>
                                        <span class="ml-2 text-green-700 font-medium">-{{ fmt(appliedVoucher.discount) }}</span>
                                    </div>
                                    <button type="button" @click="removeVoucher" class="text-green-600 hover:text-red-500 transition-colors">
                                        <X class="w-4 h-4" />
                                    </button>
                                </div>
                                <div v-else class="flex gap-2">
                                    <Input v-model="voucherInput" placeholder="Masukkan kode voucher..."
                                           @keyup.enter="applyVoucher" />
                                    <Button type="button" variant="outline"
                                            @click="applyVoucher"
                                            :disabled="applyingVoucher || !voucherInput.trim()">
                                        <Loader2 v-if="applyingVoucher" class="w-4 h-4 animate-spin" />
                                        <span v-else>Terapkan</span>
                                    </Button>
                                </div>
                                <InputError :message="voucherError" />
                            </div>

                            <!-- Payment method -->
                            <div class="space-y-1.5">
                                <Label>Metode Pembayaran <span class="text-red-500">*</span></Label>
                                <Select v-model="paymentMethod">
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih metode pembayaran" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem
                                            v-for="bank in bankAccounts"
                                            :key="bank.account_number"
                                            :value="`Transfer ${bank.bank}`"
                                        >
                                            Transfer {{ bank.bank }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError :message="errors.payment_method" />
                            </div>

                            <!-- Upload bukti pembayaran (mandatory) -->
                            <div class="space-y-1.5">
                                <Label>Bukti Pembayaran <span class="text-red-500">*</span></Label>
                                <label class="block cursor-pointer">
                                    <div :class="[
                                        'border-2 border-dashed rounded-lg px-4 py-4 text-center transition-colors',
                                        proofFile ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-primary/40 bg-gray-50'
                                    ]">
                                        <img v-if="proofPreview" :src="proofPreview" class="max-h-28 mx-auto mb-2 rounded" />
                                        <p class="text-xs text-gray-600 font-medium">
                                            {{ proofFile ? proofFile.name : 'Klik untuk upload bukti transfer' }}
                                        </p>
                                        <p class="text-[10px] text-gray-400 mt-1">JPG, PNG, PDF · Maks. 5MB</p>
                                    </div>
                                    <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf" @change="onProofChange" />
                                </label>
                                <p class="text-[11px] text-gray-500">Pesanan akan berstatus <strong>Lunas</strong> jika dibuat oleh admin, atau <strong>Sedang Ditinjau</strong> jika dibuat oleh sales.</p>
                                <InputError :message="errors.payment_proof" />
                            </div>

                            <!-- Notes -->
                            <div class="space-y-1.5">
                                <Label>Catatan (opsional)</Label>
                                <Textarea v-model="notes" placeholder="Catatan pesanan..." rows="2" />
                            </div>

                        </div>
                    </div>

                </div>

                <!-- ── Right column: Summary ────────────────────────────────── -->
                <div class="space-y-5">
                    <div class="bg-white rounded-xl border border-gray-200 sticky top-6">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl">
                            <h2 class="font-semibold text-gray-800 text-sm">Ringkasan Pesanan</h2>
                        </div>
                        <div class="p-4 space-y-3">

                            <div class="flex justify-between text-sm text-gray-600">
                                <span>Subtotal ({{ selectedItems.length }} produk)</span>
                                <span>{{ fmt(subtotal) }}</span>
                            </div>

                            <div v-if="appliedVoucher" class="flex justify-between text-sm text-green-600">
                                <span>Diskon Voucher</span>
                                <span>-{{ fmt(voucherDiscount) }}</span>
                            </div>

                            <div class="flex justify-between text-sm text-gray-600">
                                <span>Ongkos Kirim</span>
                                <span v-if="selectedRate">{{ fmt(shippingCost) }}</span>
                                <span v-else class="text-gray-400 text-xs">Pilih metode kirim</span>
                            </div>

                            <div class="border-t border-gray-200 pt-3 flex justify-between font-semibold text-gray-900">
                                <span>Grand Total</span>
                                <span class="text-primary">{{ fmt(grandTotal) }}</span>
                            </div>

                            <Button class="w-full mt-2" @click="submit"
                                :disabled="submitting || selectedItems.length === 0">
                                <Loader2 v-if="submitting" class="w-4 h-4 animate-spin mr-2" />
                                <span v-else>Buat Pesanan</span>
                            </Button>

                            <!-- Checklist -->
                            <div class="space-y-1.5 pt-2 border-t border-gray-100">
                                <div class="flex items-center gap-2 text-xs" :class="customerName ? 'text-green-600' : 'text-gray-400'">
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center"
                                          :class="customerName ? 'border-green-500 bg-green-50 text-green-600' : 'border-gray-300'">
                                        <span v-if="customerName" class="text-[10px]">✓</span>
                                    </span>
                                    Data pelanggan
                                </div>
                                <div class="flex items-center gap-2 text-xs" :class="selDistrict ? 'text-green-600' : 'text-gray-400'">
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center"
                                          :class="selDistrict ? 'border-green-500 bg-green-50 text-green-600' : 'border-gray-300'">
                                        <span v-if="selDistrict" class="text-[10px]">✓</span>
                                    </span>
                                    Alamat tujuan
                                </div>
                                <div class="flex items-center gap-2 text-xs" :class="selectedRate ? 'text-green-600' : 'text-gray-400'">
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center"
                                          :class="selectedRate ? 'border-green-500 bg-green-50 text-green-600' : 'border-gray-300'">
                                        <span v-if="selectedRate" class="text-[10px]">✓</span>
                                    </span>
                                    Metode pengiriman
                                </div>
                                <div class="flex items-center gap-2 text-xs" :class="selectedItems.length > 0 ? 'text-green-600' : 'text-gray-400'">
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center"
                                          :class="selectedItems.length > 0 ? 'border-green-500 bg-green-50 text-green-600' : 'border-gray-300'">
                                        <span v-if="selectedItems.length > 0" class="text-[10px]">✓</span>
                                    </span>
                                    Produk dipilih
                                </div>
                                <div class="flex items-center gap-2 text-xs" :class="proofFile ? 'text-green-600' : 'text-gray-400'">
                                    <span class="w-4 h-4 rounded-full border flex items-center justify-center"
                                          :class="proofFile ? 'border-green-500 bg-green-50 text-green-600' : 'border-gray-300'">
                                        <span v-if="proofFile" class="text-[10px]">✓</span>
                                    </span>
                                    Bukti pembayaran
                                </div>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AppLayout>
</template>
