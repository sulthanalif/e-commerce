<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import axios from 'axios'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import {
    ArrowLeft, ArrowRight, ClipboardList, Search, Plus, Trash2, Tag, X,
    Loader2, ShoppingCart, Truck, User, MapPin, CreditCard, Check,
} from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Textarea } from '@/components/ui/textarea'
import ComboBox from '@/components/ui/combo-box/ComboBox.vue'
import InputError from '@/components/InputError.vue'

interface SalesUser     { id: string; name: string; email: string }
interface Region        { code: string; name: string }
interface ProductResult { sku_id: string; sku_code: string; name: string; price: number; original_price: number | null; discount_label: string | null; stock: number; image: string | null; attributes: Record<string, string> }
interface SelectedItem  { sku_id: string; sku_code: string; name: string; price: number; original_price: number | null; discount_label: string | null; stock: number; image: string | null; qty: number; attributes: Record<string, string> }
interface ShippingRate  { courier: string; courier_code: string; service: string; service_code: string; rate_type: string; price: number; etd: string; area_label?: string; rate_id?: string }
interface AppliedVoucher { code: string; name: string; type: string; discount: number }
interface BankAccount   { bank: string; account_number: string; account_name: string }
interface MidtransMethod { value: string; label: string; code: string }

interface CustomerAddress {
    receiver_name: string; phone_number: string; province: string; city: string
    district: string; postal_code: string; full_address: string; shipper_area_id: string | null
}
interface CustomerResult {
    id: string; name: string; email: string; phone: string | null; address: CustomerAddress | null
}

const props = defineProps<{
    salesUsers: SalesUser[]
    isSales: boolean
    authSalesId: string | null
    bankAccounts: BankAccount[]
    midtransMethods: MidtransMethod[]
}>()

const page   = usePage()
const flash  = computed(() => (page.props as any).flash  as { success?: string; error?: string })
const errors = computed(() => (page.props as any).errors as Record<string, string> ?? {})

const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID')

// ── Step navigation ───────────────────────────────────────────────────────────
const currentStep = ref(1)

const STEPS = [
    { num: 1, label: 'Pemesan & Produk', icon: User },
    { num: 2, label: 'Pengiriman',        icon: Truck },
    { num: 3, label: 'Pembayaran',        icon: CreditCard },
]

const goNext = () => {
    if (currentStep.value === 1 && !validateStep1()) return
    if (currentStep.value === 2 && !validateStep2()) return
    currentStep.value++
}
const goPrev = () => { currentStep.value-- }

// ── Step 1: Pemesan ───────────────────────────────────────────────────────────
const salesId = ref<string | null>(props.authSalesId ?? null)
const salesOptions = computed(() =>
    props.salesUsers.map(s => ({ value: s.id, label: `${s.name} — ${s.email}` }))
)

// Customer account search
const hasAccount        = ref(false)
const selectedUserId    = ref<string | null>(null)
const customerQuery     = ref('')
const customerResults   = ref<CustomerResult[]>([])
const loadingCustomers  = ref(false)
const showCustomers     = ref(false)
const selectedCustomer  = ref<CustomerResult | null>(null)
let customerTimer: ReturnType<typeof setTimeout>

const onCustomerSearch = () => {
    clearTimeout(customerTimer)
    if (!customerQuery.value.trim()) { customerResults.value = []; showCustomers.value = false; return }
    customerTimer = setTimeout(async () => {
        loadingCustomers.value = true
        try {
            const res = await axios.get(route('transactions.orders.search-customers'), { params: { q: customerQuery.value } })
            customerResults.value = res.data
            showCustomers.value   = customerResults.value.length > 0
        } catch { customerResults.value = [] }
        finally  { loadingCustomers.value = false }
    }, 300)
}

const selectCustomer = (c: CustomerResult) => {
    selectedCustomer.value = c
    selectedUserId.value   = c.id
    customerQuery.value    = c.name
    showCustomers.value    = false
    // Auto-fill pemesan
    customerName.value  = c.address?.receiver_name ?? c.name
    customerPhone.value = c.address?.phone_number  ?? c.phone ?? ''
    customerEmail.value = c.email
    // Auto-fill alamat dari alamat utama akun
    if (c.address) {
        qProvince.value   = c.address.province
        selProvince.value = { code: '', name: c.address.province }
        qCity.value       = c.address.city
        selCity.value     = { code: '', name: c.address.city }
        qDistrict.value   = c.address.district
        selDistrict.value = { code: '', name: c.address.district }
        qVillage.value    = ''
        selVillage.value  = null
        postalCode.value  = c.address.postal_code ?? ''
        fullAddress.value = c.address.full_address ?? ''
        destAreaId.value  = c.address.shipper_area_id ?? ''
        shippingRates.value = []
        selectedRate.value  = null
        if (destAreaId.value || c.address.district) fetchRates()
    }
}

const clearCustomer = () => {
    selectedCustomer.value = null
    selectedUserId.value   = null
    customerQuery.value    = ''
    customerName.value     = ''
    customerPhone.value    = ''
    customerEmail.value    = ''
    // Reset alamat
    selProvince.value = selCity.value = selDistrict.value = selVillage.value = null
    qProvince.value = qCity.value = qDistrict.value = qVillage.value = ''
    cities.value = districts.value = villages.value = []
    postalCode.value = fullAddress.value = destAreaId.value = ''
    shippingRates.value = []
    selectedRate.value  = null
}

const toggleHasAccount = (val: boolean) => {
    hasAccount.value = val
    if (!val) clearCustomer()
}

const customerName  = ref('')
const customerPhone = ref('')
const customerEmail = ref('')

// ── Step 1: Produk ────────────────────────────────────────────────────────────
const selectedItems  = ref<SelectedItem[]>([])
const productQuery   = ref('')
const productResults = ref<ProductResult[]>([])
const loadingSearch  = ref(false)
const showResults    = ref(false)
let searchTimer: ReturnType<typeof setTimeout>

const onProductSearch = () => {
    clearTimeout(searchTimer)
    if (!productQuery.value.trim()) { productResults.value = []; showResults.value = false; return }
    searchTimer = setTimeout(async () => {
        loadingSearch.value = true
        try {
            const res = await axios.get(route('transactions.orders.search-products'), { params: { q: productQuery.value } })
            productResults.value = res.data
            showResults.value    = productResults.value.length > 0
        } catch { productResults.value = [] }
        finally  { loadingSearch.value = false }
    }, 300)
}

const addProduct = (p: ProductResult) => {
    const existing = selectedItems.value.find(i => i.sku_id === p.sku_id)
    if (existing) { existing.qty = Math.min(existing.qty + 1, p.stock) }
    else          { selectedItems.value.push({ ...p, qty: 1, original_price: p.original_price, discount_label: p.discount_label }) }
    productQuery.value = ''; productResults.value = []; showResults.value = false
}

const removeItem = (skuId: string) => { selectedItems.value = selectedItems.value.filter(i => i.sku_id !== skuId) }
const clampQty   = (item: SelectedItem) => { item.qty = Math.max(1, Math.min(item.qty, item.stock)) }

const step1Error = ref('')
const validateStep1 = () => {
    if (hasAccount.value && !selectedCustomer.value) { step1Error.value = 'Pilih akun pelanggan terlebih dahulu.'; return false }
    if (!customerName.value.trim())     { step1Error.value = 'Nama penerima wajib diisi.'; return false }
    if (!customerPhone.value.trim())    { step1Error.value = 'No. HP wajib diisi.'; return false }
    if (!customerEmail.value.trim())    { step1Error.value = 'Email wajib diisi.'; return false }
    if (selectedItems.value.length === 0) { step1Error.value = 'Tambahkan minimal satu produk.'; return false }
    step1Error.value = ''
    return true
}

// ── Step 2: Alamat ────────────────────────────────────────────────────────────
const provinces = ref<Region[]>([])
const cities    = ref<Region[]>([])
const districts = ref<Region[]>([])
const villages  = ref<Region[]>([])

const selProvince = ref<Region | null>(null)
const selCity     = ref<Region | null>(null)
const selDistrict = ref<Region | null>(null)
const selVillage  = ref<Region | null>(null)

const qProvince = ref(''); const qCity = ref(''); const qDistrict = ref(''); const qVillage = ref('')
const openProvince = ref(false); const openCity = ref(false); const openDistrict = ref(false); const openVillage = ref(false)
const loadingCities = ref(false); const loadingDistricts = ref(false); const loadingVillages = ref(false)

const postalCode  = ref('')
const fullAddress = ref('')
const destAreaId  = ref('')

const filteredProvinces = computed(() => { const q = qProvince.value.trim().toLowerCase(); return q ? provinces.value.filter(p => p.name.toLowerCase().includes(q)) : provinces.value })
const filteredCities    = computed(() => { const q = qCity.value.trim().toLowerCase();     return q ? cities.value.filter(c => c.name.toLowerCase().includes(q)) : cities.value })
const filteredDistricts = computed(() => { const q = qDistrict.value.trim().toLowerCase(); return q ? districts.value.filter(d => d.name.toLowerCase().includes(q)) : districts.value })
const filteredVillages  = computed(() => { const q = qVillage.value.trim().toLowerCase();  return q ? villages.value.filter(v => v.name.toLowerCase().includes(q)) : villages.value })

const pickProvince = async (p: Region) => {
    selProvince.value = p; qProvince.value = p.name; openProvince.value = false
    selCity.value = selDistrict.value = selVillage.value = null
    qCity.value = qDistrict.value = qVillage.value = ''
    cities.value = districts.value = villages.value = []
    destAreaId.value = ''; shippingRates.value = []; selectedRate.value = null
    loadingCities.value = true
    try { cities.value = (await axios.get(`/api/region/regencies/${p.code}`)).data } finally { loadingCities.value = false }
}

const pickCity = async (c: Region) => {
    selCity.value = c; qCity.value = c.name; openCity.value = false
    selDistrict.value = selVillage.value = null
    qDistrict.value = qVillage.value = ''
    districts.value = villages.value = []
    destAreaId.value = ''; shippingRates.value = []; selectedRate.value = null
    loadingDistricts.value = true
    try { districts.value = (await axios.get(`/api/region/districts/${c.code}`)).data } finally { loadingDistricts.value = false }
}

const pickDistrict = async (d: Region) => {
    selDistrict.value = d; qDistrict.value = d.name; openDistrict.value = false
    selVillage.value = null; qVillage.value = ''; villages.value = []
    destAreaId.value = ''; shippingRates.value = []; selectedRate.value = null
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

const pickVillage = (v: Region) => { selVillage.value = v; qVillage.value = v.name; openVillage.value = false }

axios.get('/api/region/provinces').then(res => { provinces.value = res.data }).catch(() => {})

// ── Step 2: Pengiriman ────────────────────────────────────────────────────────
const shippingRates = ref<ShippingRate[]>([])
const selectedRate  = ref<ShippingRate | null>(null)
const loadingRates  = ref(false)

const fetchRates = async () => {
    loadingRates.value = true; shippingRates.value = []; selectedRate.value = null
    const rawWeight = selectedItems.value.reduce((s, i) => s + i.qty * 500, 0)
    const weight    = Math.max(0.1, isFinite(rawWeight) ? rawWeight / 1000 : 0.1)
    try {
        const res   = await axios.post(route('checkout.shipping-rates'), {
            destination_area_id: destAreaId.value,
            destination_city:    selCity.value?.name ?? null,
            weight,
            item_value: subtotal.value || 100000,
        })
        const rates = Array.isArray(res.data) ? res.data : (res.data.rates ?? [])
        shippingRates.value = rates
        if (rates.length > 0) selectedRate.value = rates[0]
    } catch { shippingRates.value = [] }
    finally  { loadingRates.value = false }
}

watch([() => selectedItems.value.length, () => selectedItems.value.map(i => i.qty).join()], () => {
    if (selDistrict.value) fetchRates()
})

const RATE_TYPE_ORDER = ['Regular', 'Express', 'Same Day', 'Cargo', 'Instant', 'Internal']

const normalizeRateType = (type: string) => {
    const t = (type ?? '').toLowerCase()
    if (t === 'internal')                             return 'Internal'
    if (t.includes('same') || t.includes('sameday')) return 'Same Day'
    if (t.includes('express'))                        return 'Express'
    if (t.includes('cargo') || t.includes('trucking')) return 'Cargo'
    if (t.includes('instant'))                        return 'Instant'
    return 'Regular'
}

const groupedRates = computed(() => {
    const groups: Record<string, ShippingRate[]> = {}
    for (const rate of shippingRates.value) {
        const type = normalizeRateType(rate.rate_type)
        if (!groups[type]) groups[type] = []
        groups[type].push(rate)
    }
    return groups
})

const orderedCategories = computed(() =>
    RATE_TYPE_ORDER.filter(t => (groupedRates.value[t]?.length ?? 0) > 0)
)

const activeRateTab = ref('')
watch(orderedCategories, (cats) => {
    if (cats.length && !cats.includes(activeRateTab.value)) activeRateTab.value = cats[0]
}, { immediate: true })

const step2Error = ref('')
const validateStep2 = () => {
    if (!selDistrict.value)  { step2Error.value = 'Kecamatan wajib dipilih.'; return false }
    if (!fullAddress.value.trim()) { step2Error.value = 'Alamat lengkap wajib diisi.'; return false }
    if (!selectedRate.value) { step2Error.value = 'Pilih metode pengiriman.'; return false }
    step2Error.value = ''
    return true
}

// ── Step 3: Voucher ───────────────────────────────────────────────────────────
const voucherInput    = ref('')
const appliedVoucher  = ref<AppliedVoucher | null>(null)
const applyingVoucher = ref(false)
const voucherError    = ref('')

const applyVoucher = async () => {
    if (!voucherInput.value.trim()) return
    applyingVoucher.value = true; voucherError.value = ''
    try {
        const res = await axios.post(route('transactions.orders.apply-voucher'), { code: voucherInput.value.trim(), subtotal: subtotal.value })
        appliedVoucher.value = res.data.voucher; voucherInput.value = ''
    } catch (err: any) {
        voucherError.value = err.response?.data?.message ?? 'Voucher tidak valid.'; appliedVoucher.value = null
    } finally { applyingVoucher.value = false }
}

const removeVoucher = () => { appliedVoucher.value = null; voucherInput.value = ''; voucherError.value = '' }

// ── Step 3: Pembayaran ────────────────────────────────────────────────────────
const paymentType           = ref<'bank_transfer' | 'midtrans'>('bank_transfer')
const selectedBank          = ref<BankAccount | null>(props.bankAccounts[0] ?? null)
const selectedMidtransMethod = ref<string>('')
const openMidtransGroup     = ref<string | null>(null)

const MIDTRANS_METHOD_LABELS: Record<string, string> = {
    credit_card: 'Kartu Kredit/Debit',
    bca_va:      'BCA Virtual Account',
    bni_va:      'BNI Virtual Account',
    bri_va:      'BRI Virtual Account',
    cimb_va:     'CIMB Niaga Virtual Account',
    permata_va:  'Permata Virtual Account',
    other_va:    'Virtual Account Lainnya',
    gopay:       'GoPay',
    shopeepay:   'ShopeePay',
    qris:        'QRIS',
    indomaret:   'Indomaret',
    alfamart:    'Alfamart',
    akulaku:     'Akulaku',
    kredivo:     'Kredivo',
}

const MIDTRANS_GROUPS = [
    { key: 'va',         label: 'Virtual Account',  methods: ['bca_va','bni_va','bri_va','cimb_va','permata_va','other_va'] },
    { key: 'ewallet',    label: 'E-Wallet & QRIS',  methods: ['gopay','shopeepay','qris'] },
    { key: 'minimarket', label: 'Minimarket',        methods: ['indomaret','alfamart'] },
    { key: 'paylater',   label: 'Paylater',          methods: ['akulaku','kredivo'] },
]

const enabledMidtransCodes = computed(() => new Set(props.midtransMethods.map(m => m.code)))

const showCreditCard = computed(() => enabledMidtransCodes.value.has('credit_card'))

const filteredMidtransGroups = computed(() =>
    MIDTRANS_GROUPS.map(g => ({
        ...g,
        methods: g.methods.filter(c => enabledMidtransCodes.value.has(c)),
    })).filter(g => g.methods.length > 0)
)

const toggleMidtransGroup = (key: string) => {
    openMidtransGroup.value = openMidtransGroup.value === key ? null : key
}

// Sync openMidtransGroup when method selected
watch(selectedMidtransMethod, (code) => {
    if (!code) return
    const grp = filteredMidtransGroups.value.find(g => g.methods.includes(code))
    if (grp) openMidtransGroup.value = grp.key
})

// Derived paymentMethod string for submit
const paymentMethod = computed(() => {
    if (paymentType.value === 'midtrans') return selectedMidtransMethod.value ? `midtrans_${selectedMidtransMethod.value}` : ''
    return selectedBank.value ? `Transfer ${selectedBank.value.bank}` : ''
})

const isMidtransMethod = computed(() => paymentType.value === 'midtrans')
const notes            = ref('')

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
    submitting.value  = true

    router.post(route('transactions.orders.store'), {
        user_id:             selectedUserId.value ?? null,
        sales_id:            salesId.value ?? null,
        customer_name:       customerName.value.trim(),
        customer_phone:      customerPhone.value.trim(),
        customer_email:      customerEmail.value.trim(),
        province:            selProvince.value?.name ?? '',
        city:                selCity.value?.name ?? '',
        district:            selDistrict.value?.name ?? '',
        village:             selVillage.value?.name ?? null,
        postal_code:         postalCode.value.trim() || null,
        full_address:        fullAddress.value.trim(),
        destination_area_id: destAreaId.value || null,
        items:               selectedItems.value.map(i => ({ sku_id: i.sku_id, qty: i.qty })),
        courier:             selectedRate.value?.courier ?? null,
        courier_service:     selectedRate.value?.service ?? null,
        shipper_rate_id:     selectedRate.value?.service_code ?? null,
        shipping_cost:       shippingCost.value,
        estimated_days:      selectedRate.value?.etd ?? null,
        payment_method:      paymentMethod.value ?? '',
        voucher_code:        appliedVoucher.value?.code ?? null,
        notes:               notes.value.trim() || null,
        payment_proof:       proofFile.value ?? null,
    }, {
        forceFormData: true,
        onError:  () => { submitting.value = false },
        onFinish: () => { submitting.value = false },
    })
}
</script>

<template>
    <AppLayout>
        <Head title="Buat Pesanan Manual" />

        <div class="flex flex-1 flex-col gap-6 p-6 max-w-6xl mx-auto w-full">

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

            <!-- Flash -->
            <div v-if="flash?.error" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">{{ flash.error }}</div>

            <!-- Step Indicator -->
            <div class="flex items-center gap-0" data-tour="manual-order-steps">
                <template v-for="(step, idx) in STEPS" :key="step.num">
                    <button
                        type="button"
                        class="flex items-center gap-2.5 px-4 py-2.5 rounded-xl transition-all text-sm font-medium"
                        :class="currentStep === step.num
                            ? 'bg-primary text-white shadow-sm'
                            : currentStep > step.num
                                ? 'text-green-700 cursor-pointer hover:bg-green-50'
                                : 'text-gray-400 cursor-default'"
                        @click="currentStep > step.num ? currentStep = step.num : null"
                    >
                        <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0"
                            :class="currentStep === step.num
                                ? 'bg-white/20 text-white'
                                : currentStep > step.num
                                    ? 'bg-green-100 text-green-700'
                                    : 'bg-gray-100 text-gray-400'">
                            <Check v-if="currentStep > step.num" class="w-3.5 h-3.5" />
                            <span v-else>{{ step.num }}</span>
                        </span>
                        <span class="hidden sm:inline">{{ step.label }}</span>
                    </button>
                    <div v-if="idx < STEPS.length - 1" class="flex-1 h-px mx-2"
                         :class="currentStep > step.num ? 'bg-green-300' : 'bg-gray-200'" />
                </template>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">

                <!-- ── Main panel ──────────────────────────────────────────── -->
                <div class="lg:col-span-2 space-y-5">

                    <!-- ═══ STEP 1: Pemesan & Produk ═══ -->
                    <template v-if="currentStep === 1">

                        <!-- Informasi Pemesan -->
                        <div data-tour="manual-order-step1-pemesan" class="bg-white rounded-xl border border-gray-200">
                            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                                <User class="w-4 h-4 text-gray-500" />
                                <h2 class="font-semibold text-gray-800 text-sm">Informasi Pemesan</h2>
                            </div>
                            <div class="p-4 space-y-4">

                                <!-- Sales -->
                                <div v-if="isSales" class="space-y-1.5">
                                    <Label>Sales</Label>
                                    <p class="text-sm text-gray-600 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2">Pesanan ini akan dicatat atas nama Anda.</p>
                                </div>
                                <div v-else class="space-y-1.5">
                                    <Label>Sales <span class="text-gray-400 text-xs font-normal">(opsional)</span></Label>
                                    <ComboBox v-model="salesId" :options="salesOptions" placeholder="— Tanpa Sales —" searchPlaceholder="Cari nama sales..." emptyText="Sales tidak ditemukan." />
                                </div>

                                <!-- Toggle: punya akun atau tidak -->
                                <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg border border-gray-200">
                                    <span class="text-sm text-gray-600 flex-1">Pelanggan memiliki akun?</span>
                                    <div class="flex gap-1.5">
                                        <button type="button"
                                            class="px-3 py-1 rounded text-xs font-medium transition-colors"
                                            :class="hasAccount ? 'bg-primary text-white' : 'bg-white border border-gray-300 text-gray-500 hover:border-gray-400'"
                                            @click="toggleHasAccount(true)">
                                            Ya
                                        </button>
                                        <button type="button"
                                            class="px-3 py-1 rounded text-xs font-medium transition-colors"
                                            :class="!hasAccount ? 'bg-primary text-white' : 'bg-white border border-gray-300 text-gray-500 hover:border-gray-400'"
                                            @click="toggleHasAccount(false)">
                                            Tidak
                                        </button>
                                    </div>
                                </div>

                                <!-- Customer account search -->
                                <div v-if="hasAccount" class="space-y-1.5">
                                    <Label>Cari Akun Pelanggan <span class="text-red-500">*</span></Label>
                                    <div class="relative">
                                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                                        <Input v-model="customerQuery"
                                               placeholder="Cari nama atau email pelanggan..."
                                               class="pl-9 pr-9"
                                               :class="selectedCustomer ? 'border-green-400 bg-green-50' : ''"
                                               @input="onCustomerSearch"
                                               @blur="() => setTimeout(() => showCustomers = false, 150)"
                                               @focus="() => { if (customerResults.length) showCustomers = true }" />
                                        <Loader2 v-if="loadingCustomers" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 animate-spin text-gray-400" />
                                        <button v-else-if="selectedCustomer" type="button"
                                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-red-500"
                                                @click="clearCustomer">
                                            <X class="w-4 h-4" />
                                        </button>
                                        <!-- Results dropdown -->
                                        <div v-if="showCustomers && customerResults.length"
                                             class="absolute z-50 left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-56 overflow-y-auto">
                                            <button v-for="c in customerResults" :key="c.id" type="button"
                                                    class="w-full text-left px-3 py-2.5 hover:bg-gray-50 transition-colors flex items-center gap-3"
                                                    @click="selectCustomer(c)">
                                                <div class="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center flex-shrink-0 text-primary text-xs font-bold">
                                                    {{ c.name.charAt(0).toUpperCase() }}
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <div class="text-sm font-medium text-gray-800">{{ c.name }}</div>
                                                    <div class="text-xs text-gray-400">{{ c.email }}{{ c.phone ? ' · ' + c.phone : '' }}</div>
                                                </div>
                                                <Check v-if="selectedCustomer?.id === c.id" class="w-4 h-4 text-green-500 flex-shrink-0" />
                                            </button>
                                        </div>
                                    </div>
                                    <p v-if="selectedCustomer" class="text-xs text-green-600 flex items-center gap-1">
                                        <Check class="w-3.5 h-3.5" />
                                        Pesanan akan terhubung ke akun <strong>{{ selectedCustomer.name }}</strong> dan muncul di riwayat mereka.
                                    </p>
                                </div>

                                <!-- Divider -->
                                <div class="border-t border-gray-100" />

                                <!-- Manual fields (selalu tampil, auto-filled jika akun dipilih) -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div class="space-y-1.5">
                                        <Label>Nama Penerima <span class="text-red-500">*</span></Label>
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
                                    <Label>Email <span class="text-red-500">*</span></Label>
                                    <Input v-model="customerEmail" placeholder="email@contoh.com" type="email"
                                           :disabled="hasAccount && !!selectedCustomer"
                                           :class="hasAccount && selectedCustomer ? 'bg-gray-50 text-gray-500' : ''" />
                                    <InputError :message="errors.customer_email" />
                                </div>
                            </div>
                        </div>

                        <!-- Produk -->
                        <div data-tour="manual-order-step1-produk" class="bg-white rounded-xl border border-gray-200">
                            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                                <ShoppingCart class="w-4 h-4 text-gray-500" />
                                <h2 class="font-semibold text-gray-800 text-sm">Produk</h2>
                            </div>
                            <div class="p-4 space-y-4">
                                <!-- Search -->
                                <div class="relative">
                                    <div class="relative">
                                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                                        <Input v-model="productQuery" placeholder="Cari produk atau kode SKU..." class="pl-9"
                                               @input="onProductSearch"
                                               @blur="() => setTimeout(() => showResults = false, 150)"
                                               @focus="() => { if (productResults.length) showResults = true }" />
                                        <Loader2 v-if="loadingSearch" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 animate-spin text-gray-400" />
                                    </div>
                                    <div v-if="showResults && productResults.length"
                                         class="absolute z-50 left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded-lg shadow-lg max-h-64 overflow-y-auto">
                                        <button v-for="p in productResults" :key="p.sku_id" type="button"
                                                class="w-full text-left px-3 py-2.5 hover:bg-gray-50 transition-colors flex items-center gap-3"
                                                @click="addProduct(p)">
                                            <div class="w-10 h-10 rounded bg-gray-100 flex-shrink-0 flex items-center justify-center relative overflow-hidden">
                                                <ShoppingCart class="w-4 h-4 text-gray-300" />
                                                <img v-if="p.image" :src="p.image" class="absolute inset-0 w-full h-full object-cover rounded" @error="(e) => (e.target as HTMLImageElement).style.display = 'none'" />
                                            </div>
                                            <div class="flex-1 min-w-0">
                                                <div class="text-sm font-medium text-gray-800 truncate">{{ p.name }}</div>
                                                <div class="text-xs text-gray-400 flex items-center gap-1 flex-wrap">
                                                    <span>{{ p.sku_code }}</span>
                                                    <span>·</span>
                                                    <span>Stok: {{ p.stock }}</span>
                                                    <template v-if="p.attributes && Object.keys(p.attributes).length">
                                                        <span>·</span>
                                                        <span v-for="(val, key) in p.attributes" :key="key"
                                                              class="bg-gray-100 text-gray-600 rounded px-1.5 py-0.5 text-[10px] font-medium">{{ val }}</span>
                                                    </template>
                                                </div>
                                            </div>
                                            <div class="text-right flex-shrink-0">
                                                <div class="text-sm font-semibold text-primary">{{ fmt(p.price) }}</div>
                                                <div v-if="p.original_price" class="text-xs text-gray-400 line-through">{{ fmt(p.original_price) }}</div>
                                            </div>
                                            <span v-if="p.discount_label" class="text-[10px] font-bold bg-red-100 text-red-600 rounded px-1.5 py-0.5 flex-shrink-0">{{ p.discount_label }}</span>
                                            <Plus class="w-4 h-4 text-gray-400 flex-shrink-0" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Selected items -->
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
                                                        <div class="w-9 h-9 rounded bg-gray-100 flex-shrink-0 flex items-center justify-center relative overflow-hidden">
                                                            <ShoppingCart class="w-4 h-4 text-gray-300" />
                                                            <img v-if="item.image" :src="item.image" class="absolute inset-0 w-full h-full object-cover rounded" @error="(e) => (e.target as HTMLImageElement).style.display = 'none'" />
                                                        </div>
                                                        <div>
                                                            <div class="font-medium text-gray-800 leading-tight">{{ item.name }}</div>
                                                            <div class="text-xs text-gray-400 flex items-center gap-1 flex-wrap">
                                                                <span>{{ item.sku_code }}</span>
                                                                <template v-if="item.attributes && Object.keys(item.attributes).length">
                                                                    <span v-for="(val, key) in item.attributes" :key="key"
                                                                          class="bg-blue-50 text-blue-600 rounded px-1.5 py-0.5 font-medium">{{ val }}</span>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-2.5 text-center">
                                                    <input v-model.number="item.qty" type="number" min="1" :max="item.stock" @change="clampQty(item)"
                                                           class="w-16 text-center border border-gray-200 rounded px-2 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30" />
                                                </td>
                                                <td class="px-3 py-2.5 text-right">
                                                    <div class="text-sm text-gray-800">{{ fmt(item.price) }}</div>
                                                    <div v-if="item.original_price" class="text-xs text-gray-400 line-through">{{ fmt(item.original_price) }}</div>
                                                    <span v-if="item.discount_label" class="text-[10px] font-bold bg-red-100 text-red-600 rounded px-1 py-0.5">{{ item.discount_label }}</span>
                                                </td>
                                                <td class="px-3 py-2.5 text-right font-medium text-gray-800">{{ fmt(item.price * item.qty) }}</td>
                                                <td class="px-3 py-2.5 text-center">
                                                    <button type="button" @click="removeItem(item.sku_id)" class="text-red-400 hover:text-red-600 transition-colors p-1">
                                                        <Trash2 class="w-4 h-4" />
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div v-else class="text-center py-10 text-gray-400 text-sm border border-dashed border-gray-200 rounded-lg">
                                    <ShoppingCart class="w-8 h-8 mx-auto mb-2 opacity-40" />
                                    Belum ada produk ditambahkan
                                </div>
                                <InputError :message="errors.items" />
                            </div>
                        </div>

                        <!-- Error step 1 -->
                        <div v-if="step1Error" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">{{ step1Error }}</div>

                    </template>

                    <!-- ═══ STEP 2: Alamat & Pengiriman ═══ -->
                    <template v-if="currentStep === 2">

                        <!-- Alamat -->
                        <div class="bg-white rounded-xl border border-gray-200">
                            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                                <MapPin class="w-4 h-4 text-gray-500" />
                                <h2 class="font-semibold text-gray-800 text-sm">Alamat Pengiriman</h2>
                            </div>
                            <div class="p-4 space-y-4">

                                <!-- Info: alamat dari akun -->
                                <div v-if="selectedCustomer?.address"
                                     class="flex items-start gap-2 p-3 bg-blue-50 border border-blue-200 rounded-lg text-xs text-blue-700">
                                    <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>Alamat diisi otomatis dari alamat utama akun <strong>{{ selectedCustomer.name }}</strong>. Kamu tetap bisa mengubahnya jika diperlukan.</span>
                                </div>

                                <!-- Province -->
                                <div class="relative space-y-1.5">
                                    <Label>Provinsi <span class="text-red-500">*</span></Label>
                                    <Input v-model="qProvince" placeholder="Ketik nama provinsi..." autocomplete="off"
                                           @focus="openProvince = true" @input="openProvince = true" />
                                    <div v-if="openProvince && filteredProvinces.length"
                                         class="absolute z-50 left-0 right-0 top-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-52 overflow-y-auto">
                                        <button v-for="p in filteredProvinces" :key="p.code" type="button"
                                                class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 transition-colors"
                                                @mousedown.prevent="pickProvince(p)">{{ p.name }}</button>
                                    </div>
                                    <InputError :message="errors.province" />
                                </div>

                                <!-- City -->
                                <div v-if="selProvince" class="relative space-y-1.5">
                                    <Label>Kota / Kabupaten <span class="text-red-500">*</span></Label>
                                    <Input v-model="qCity" :placeholder="loadingCities ? 'Memuat...' : 'Ketik nama kota...'" :disabled="loadingCities"
                                           autocomplete="off" @focus="openCity = true" @input="openCity = true" />
                                    <div v-if="openCity && filteredCities.length"
                                         class="absolute z-50 left-0 right-0 top-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-52 overflow-y-auto">
                                        <button v-for="c in filteredCities" :key="c.code" type="button"
                                                class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 transition-colors"
                                                @mousedown.prevent="pickCity(c)">{{ c.name }}</button>
                                    </div>
                                    <InputError :message="errors.city" />
                                </div>

                                <!-- District -->
                                <div v-if="selCity" class="relative space-y-1.5">
                                    <Label>Kecamatan <span class="text-red-500">*</span></Label>
                                    <Input v-model="qDistrict" :placeholder="loadingDistricts ? 'Memuat...' : 'Ketik nama kecamatan...'" :disabled="loadingDistricts"
                                           autocomplete="off" @focus="openDistrict = true" @input="openDistrict = true" />
                                    <div v-if="openDistrict && filteredDistricts.length"
                                         class="absolute z-50 left-0 right-0 top-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-52 overflow-y-auto">
                                        <button v-for="d in filteredDistricts" :key="d.code" type="button"
                                                class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 transition-colors"
                                                @mousedown.prevent="pickDistrict(d)">{{ d.name }}</button>
                                    </div>
                                    <p v-if="selDistrict && loadingVillages" class="text-xs text-gray-400">Mencari area pengiriman...</p>
                                    <InputError :message="errors.district" />
                                </div>

                                <!-- Village -->
                                <div v-if="selDistrict && !loadingVillages" class="relative space-y-1.5">
                                    <Label>Kelurahan / Desa <span class="text-gray-400 text-xs font-normal">(opsional)</span></Label>
                                    <Input v-model="qVillage" placeholder="Ketik nama kelurahan..." autocomplete="off"
                                           @focus="openVillage = true" @input="openVillage = true" />
                                    <div v-if="openVillage && filteredVillages.length"
                                         class="absolute z-50 left-0 right-0 top-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-52 overflow-y-auto">
                                        <button v-for="v in filteredVillages" :key="v.code" type="button"
                                                class="w-full text-left px-3 py-2 text-sm hover:bg-gray-50 transition-colors"
                                                @mousedown.prevent="pickVillage(v)">{{ v.name }}</button>
                                    </div>
                                </div>

                                <!-- Postal Code -->
                                <div v-if="selDistrict" class="space-y-1.5">
                                    <Label>Kode Pos <span class="text-gray-400 text-xs font-normal">(opsional)</span></Label>
                                    <Input v-model="postalCode" placeholder="Contoh: 12160" maxlength="5" class="max-w-36" />
                                </div>

                                <!-- Full Address -->
                                <div v-if="selDistrict" class="space-y-1.5">
                                    <Label>Alamat Lengkap <span class="text-red-500">*</span></Label>
                                    <Textarea v-model="fullAddress" placeholder="Nama jalan, nomor rumah, RT/RW, patokan..." rows="3" />
                                    <InputError :message="errors.full_address" />
                                </div>

                            </div>
                        </div>

                        <!-- Pengiriman -->
                        <div v-if="selDistrict" class="bg-white rounded-xl border border-gray-200">
                            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                                <Truck class="w-4 h-4 text-gray-500" />
                                <h2 class="font-semibold text-gray-800 text-sm">Metode Pengiriman</h2>
                            </div>
                            <div class="p-4">
                                <div v-if="loadingRates" class="flex items-center gap-2 text-sm text-gray-500 py-6 justify-center">
                                    <Loader2 class="w-4 h-4 animate-spin" /> Mengambil tarif pengiriman...
                                </div>
                                <div v-else-if="shippingRates.length === 0" class="text-sm text-gray-400 py-6 text-center">
                                    Tidak ada tarif tersedia. Pastikan area pengiriman valid.
                                </div>
                                <template v-else>
                                    <!-- Tab pill kategori -->
                                    <div class="flex gap-1.5 flex-wrap mb-3">
                                        <button v-for="cat in orderedCategories" :key="cat" type="button"
                                                class="px-3 py-1 rounded-full text-xs font-medium transition-colors border"
                                                :class="activeRateTab === cat
                                                    ? 'bg-primary text-white border-primary'
                                                    : 'bg-white text-gray-600 border-gray-300 hover:border-primary hover:text-primary'"
                                                @click="activeRateTab = cat">
                                            {{ cat }}
                                            <span class="ml-1 opacity-70">({{ groupedRates[cat]?.length ?? 0 }})</span>
                                        </button>
                                    </div>
                                    <!-- Daftar rate sesuai tab aktif -->
                                    <div class="space-y-2">
                                        <label v-for="rate in (groupedRates[activeRateTab] ?? [])" :key="rate.service_code"
                                               class="flex items-center gap-3 p-3 border rounded-lg cursor-pointer transition-colors"
                                               :class="selectedRate?.service_code === rate.service_code ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-gray-300'">
                                            <input type="radio" :value="rate" v-model="selectedRate" class="accent-primary" />
                                            <div class="flex-1 min-w-0">
                                                <div class="text-sm font-medium text-gray-800">
                                                    {{ rate.courier }} — {{ rate.service }}
                                                </div>
                                                <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                                    <span v-if="rate.etd" class="text-xs text-gray-400">Estimasi {{ rate.etd }}</span>
                                                    <span v-if="rate.area_label" class="text-xs bg-blue-50 text-blue-600 border border-blue-200 rounded px-1.5 py-0.5">📍 {{ rate.area_label }}</span>
                                                </div>
                                            </div>
                                            <div class="text-sm font-semibold text-gray-800 whitespace-nowrap">{{ fmt(rate.price) }}</div>
                                        </label>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Hint jika belum pilih kecamatan -->
                        <div v-if="!selDistrict" class="flex items-center gap-3 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-700">
                            <MapPin class="w-4 h-4 flex-shrink-0" />
                            Pilih alamat hingga kecamatan untuk melihat pilihan pengiriman.
                        </div>

                        <!-- Error step 2 -->
                        <div v-if="step2Error" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">{{ step2Error }}</div>

                    </template>

                    <!-- ═══ STEP 3: Pembayaran ═══ -->
                    <template v-if="currentStep === 3">

                        <!-- Voucher -->
                        <div class="bg-white rounded-xl border border-gray-200">
                            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                                <Tag class="w-4 h-4 text-gray-500" />
                                <h2 class="font-semibold text-gray-800 text-sm">Voucher</h2>
                            </div>
                            <div class="p-4">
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
                                    <Input v-model="voucherInput" placeholder="Masukkan kode voucher..." @keyup.enter="applyVoucher" />
                                    <Button type="button" variant="outline" @click="applyVoucher" :disabled="applyingVoucher || !voucherInput.trim()">
                                        <Loader2 v-if="applyingVoucher" class="w-4 h-4 animate-spin" />
                                        <span v-else>Terapkan</span>
                                    </Button>
                                </div>
                                <InputError :message="voucherError" class="mt-1.5" />
                            </div>
                        </div>

                        <!-- Metode Pembayaran -->
                        <div class="bg-white rounded-xl border border-gray-200">
                            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl flex items-center gap-2">
                                <CreditCard class="w-4 h-4 text-gray-500" />
                                <h2 class="font-semibold text-gray-800 text-sm">Metode Pembayaran</h2>
                            </div>
                            <div class="p-4 space-y-4">

                                <!-- Toggle tipe pembayaran -->
                                <div class="flex flex-col gap-2">
                                    <label class="flex items-center gap-3 p-3.5 rounded-xl cursor-pointer transition-all border-2"
                                           :class="paymentType === 'bank_transfer' ? 'bg-blue-50 border-primary' : 'bg-white border-gray-200 hover:border-gray-300'">
                                        <input type="radio" name="pay_type" value="bank_transfer" v-model="paymentType" class="accent-primary w-4 h-4 flex-shrink-0" />
                                        <div class="flex-1">
                                            <div class="text-sm font-semibold text-gray-800">Transfer Bank Manual</div>
                                            <div class="text-xs text-gray-500 mt-0.5">Upload bukti transfer, dikonfirmasi oleh admin</div>
                                        </div>
                                    </label>
                                    <label v-if="midtransMethods.length > 0"
                                           class="flex items-center gap-3 p-3.5 rounded-xl cursor-pointer transition-all border-2"
                                           :class="paymentType === 'midtrans' ? 'bg-green-50 border-green-500' : 'bg-white border-gray-200 hover:border-gray-300'">
                                        <input type="radio" name="pay_type" value="midtrans" v-model="paymentType" class="w-4 h-4 flex-shrink-0 accent-green-500" />
                                        <div class="flex-1">
                                            <div class="text-sm font-semibold text-gray-800 flex items-center gap-2">
                                                Bayar via Midtrans
                                                <span class="text-[10px] bg-green-100 text-green-700 font-bold px-2 py-0.5 rounded-full">Otomatis</span>
                                            </div>
                                            <div class="text-xs text-gray-500 mt-0.5">VA, GoPay, ShopeePay, QRIS, Kartu Kredit, dll</div>
                                        </div>
                                    </label>
                                </div>

                                <!-- ── Bank Transfer: pilih rekening ── -->
                                <template v-if="paymentType === 'bank_transfer'">
                                    <div class="flex items-start gap-2 p-3 bg-blue-50 border border-blue-200 rounded-lg text-xs text-blue-700">
                                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Transfer ke salah satu rekening di bawah, lalu upload bukti pembayaran. Pesanan diproses setelah dikonfirmasi admin.
                                    </div>

                                    <div v-if="bankAccounts.length > 0" class="flex flex-col gap-2">
                                        <label v-for="bank in bankAccounts" :key="bank.account_number"
                                               class="flex items-center gap-3 p-3.5 rounded-xl cursor-pointer transition-all border-2"
                                               :class="selectedBank?.account_number === bank.account_number ? 'bg-blue-50 border-primary' : 'bg-white border-gray-200 hover:border-gray-300'">
                                            <input type="radio" name="bank_select" :value="bank" v-model="selectedBank" class="accent-primary w-4 h-4 flex-shrink-0" />
                                            <div class="flex-1 min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-sm font-bold text-gray-800">{{ bank.bank }}</span>
                                                    <span class="font-mono text-sm text-gray-700 tracking-wide">{{ bank.account_number }}</span>
                                                </div>
                                                <div class="text-xs text-gray-500 mt-0.5">a.n. {{ bank.account_name }}</div>
                                            </div>
                                            <span v-if="selectedBank?.account_number === bank.account_number"
                                                  class="text-[11px] font-semibold text-primary bg-blue-100 px-2.5 py-0.5 rounded-full flex-shrink-0">Dipilih</span>
                                        </label>
                                    </div>
                                    <div v-else class="text-sm text-gray-400 text-center py-4 bg-gray-50 rounded-lg border border-dashed border-gray-200">
                                        Informasi rekening belum tersedia.
                                    </div>

                                    <!-- Upload bukti (opsional) -->
                                    <div class="space-y-1.5">
                                        <Label>Bukti Pembayaran <span class="text-gray-400 text-xs font-normal">(opsional — upload jika pelanggan sudah bayar)</span></Label>
                                        <label class="block cursor-pointer">
                                            <div :class="['border-2 border-dashed rounded-lg px-4 py-5 text-center transition-colors',
                                                proofFile ? 'border-primary bg-primary/5' : 'border-gray-200 hover:border-primary/40 bg-gray-50']">
                                                <img v-if="proofPreview" :src="proofPreview" class="max-h-28 mx-auto mb-2 rounded" />
                                                <p class="text-xs text-gray-600 font-medium">{{ proofFile ? proofFile.name : 'Klik untuk upload bukti transfer' }}</p>
                                                <p class="text-[10px] text-gray-400 mt-1">JPG, PNG, PDF · Maks. 5MB</p>
                                            </div>
                                            <input type="file" class="hidden" accept=".jpg,.jpeg,.png,.pdf" @change="onProofChange" />
                                        </label>
                                        <p class="text-[11px] text-gray-500">
                                            Jika diupload: status menjadi <strong>Lunas</strong> (admin) atau <strong>Sedang Ditinjau</strong> (sales).
                                            Jika tidak: pesanan tetap <strong>Menunggu Pembayaran</strong>.
                                        </p>
                                        <InputError :message="errors.payment_proof" />
                                    </div>
                                </template>

                                <!-- ── Midtrans: grouped accordion ── -->
                                <template v-if="paymentType === 'midtrans'">
                                    <div class="flex flex-col gap-2">

                                        <!-- Kartu Kredit — langsung tanpa grup -->
                                        <label v-if="showCreditCard"
                                               class="flex items-center gap-3 p-3.5 rounded-xl cursor-pointer transition-all border-2"
                                               :class="selectedMidtransMethod === 'credit_card' ? 'bg-green-50 border-green-500' : 'bg-white border-gray-200 hover:border-gray-300'">
                                            <input type="radio" name="midtrans_method" value="credit_card" v-model="selectedMidtransMethod" class="w-4 h-4 flex-shrink-0 accent-green-500" />
                                            <CreditCard class="w-4 h-4 text-green-600 flex-shrink-0" />
                                            <span class="flex-1 text-sm font-medium text-gray-800">Kartu Kredit / Debit</span>
                                            <span v-if="selectedMidtransMethod === 'credit_card'" class="text-[11px] font-semibold text-green-700 bg-green-100 px-2.5 py-0.5 rounded-full flex-shrink-0">Dipilih</span>
                                        </label>

                                        <!-- Grup accordion -->
                                        <div v-for="grp in filteredMidtransGroups" :key="grp.key"
                                             class="rounded-xl overflow-hidden border-2 transition-all"
                                             :class="grp.methods.some(c => c === selectedMidtransMethod) ? 'border-green-500' : 'border-gray-200'">

                                            <!-- Header grup -->
                                            <button type="button" @click="toggleMidtransGroup(grp.key)"
                                                    class="w-full flex items-center gap-3 px-4 py-3.5 bg-white text-left hover:bg-gray-50 transition-colors">
                                                <div class="flex-1 min-w-0">
                                                    <div class="text-sm font-semibold text-gray-800">{{ grp.label }}</div>
                                                    <div class="text-xs mt-0.5"
                                                         :class="grp.methods.some(c => c === selectedMidtransMethod) ? 'text-green-600' : 'text-gray-400'">
                                                        {{ grp.methods.some(c => c === selectedMidtransMethod)
                                                            ? MIDTRANS_METHOD_LABELS[selectedMidtransMethod] ?? selectedMidtransMethod
                                                            : 'Pilih metode' }}
                                                    </div>
                                                </div>
                                                <span v-if="grp.methods.some(c => c === selectedMidtransMethod)"
                                                      class="text-[11px] font-semibold text-green-700 bg-green-100 px-2.5 py-0.5 rounded-full flex-shrink-0">Dipilih</span>
                                                <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform"
                                                     :class="openMidtransGroup === grp.key ? 'rotate-180' : ''"
                                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>

                                            <!-- Sub-metode -->
                                            <div v-if="openMidtransGroup === grp.key"
                                                 class="border-t border-gray-100 bg-gray-50 p-2 flex flex-col gap-1.5">
                                                <label v-for="code in grp.methods" :key="code"
                                                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg cursor-pointer transition-all border-1.5"
                                                       :class="selectedMidtransMethod === code ? 'bg-green-50 border border-green-400' : 'bg-white border border-gray-200 hover:border-gray-300'">
                                                    <input type="radio" name="midtrans_method" :value="code" v-model="selectedMidtransMethod" class="w-3.5 h-3.5 flex-shrink-0 accent-green-500" />
                                                    <span class="text-sm text-gray-800">{{ MIDTRANS_METHOD_LABELS[code] ?? code }}</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Info Midtrans -->
                                    <div class="flex items-start gap-2 p-3 bg-green-50 border border-green-200 rounded-lg text-xs text-green-700">
                                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                        Setelah pesanan dibuat, link pembayaran Midtrans akan di-generate otomatis. Copy dan kirim ke pelanggan via WhatsApp / email. Konfirmasi otomatis, tanpa perlu upload bukti.
                                    </div>
                                </template>

                                <InputError :message="errors.payment_method" />
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div class="bg-white rounded-xl border border-gray-200">
                            <div class="px-4 py-3 border-b border-gray-100 bg-gray-50 rounded-t-xl">
                                <h2 class="font-semibold text-gray-800 text-sm">Catatan <span class="text-gray-400 font-normal text-xs">(opsional)</span></h2>
                            </div>
                            <div class="p-4">
                                <Textarea v-model="notes" placeholder="Catatan pesanan untuk admin / sales..." rows="3" />
                            </div>
                        </div>

                        <!-- Submit error -->
                        <div v-if="submitError" class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">{{ submitError }}</div>

                    </template>

                    <!-- ── Navigation buttons ──────────────────────────────── -->
                    <div class="flex justify-between pt-2">
                        <Button v-if="currentStep > 1" variant="outline" @click="goPrev">
                            <ArrowLeft class="w-4 h-4 mr-1.5" /> Kembali
                        </Button>
                        <div v-else />

                        <Button v-if="currentStep < 3" @click="goNext">
                            Lanjut <ArrowRight class="w-4 h-4 ml-1.5" />
                        </Button>
                        <Button v-else @click="submit" :disabled="submitting || !paymentMethod">
                            <Loader2 v-if="submitting" class="w-4 h-4 animate-spin mr-2" />
                            <span v-else>Buat Pesanan</span>
                        </Button>
                        <p v-if="currentStep === 3 && isMidtransMethod && !selectedMidtransMethod" class="text-xs text-amber-600 mt-1.5 text-right">
                            Pilih metode Midtrans terlebih dahulu
                        </p>
                    </div>

                </div>

                <!-- ── Summary sidebar ─────────────────────────────────────── -->
                <div class="sticky top-6" data-tour="manual-order-sidebar">
                    <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-100 bg-gray-50">
                            <h2 class="font-semibold text-gray-800 text-sm">Ringkasan Pesanan</h2>
                        </div>
                        <div class="p-4 space-y-3">

                            <!-- Items preview -->
                            <div v-if="selectedItems.length > 0" class="space-y-2">
                                <div v-for="item in selectedItems" :key="item.sku_id" class="flex items-center gap-2 text-xs text-gray-600">
                                    <img v-if="item.image" :src="item.image" class="w-7 h-7 rounded object-cover flex-shrink-0" />
                                    <div v-else class="w-7 h-7 rounded bg-gray-100 flex-shrink-0" />
                                    <span class="flex-1 truncate">{{ item.name }}</span>
                                    <span class="text-gray-400 flex-shrink-0">×{{ item.qty }}</span>
                                    <span class="font-medium text-gray-800 flex-shrink-0">{{ fmt(item.price * item.qty) }}</span>
                                </div>
                                <div class="border-t border-gray-100 pt-2" />
                            </div>
                            <div v-else class="text-xs text-gray-400 py-1">Belum ada produk</div>

                            <div class="flex justify-between text-sm text-gray-600">
                                <span>Subtotal</span>
                                <span>{{ fmt(subtotal) }}</span>
                            </div>

                            <div v-if="appliedVoucher" class="flex justify-between text-sm text-green-600">
                                <span>Diskon Voucher</span>
                                <span>-{{ fmt(voucherDiscount) }}</span>
                            </div>

                            <div class="flex justify-between text-sm text-gray-600">
                                <span>Ongkos Kirim</span>
                                <span v-if="selectedRate">{{ fmt(shippingCost) }}</span>
                                <span v-else class="text-gray-400 text-xs">Belum dipilih</span>
                            </div>

                            <div class="border-t border-gray-200 pt-3 flex justify-between font-semibold text-gray-900">
                                <span>Grand Total</span>
                                <span class="text-primary">{{ fmt(grandTotal) }}</span>
                            </div>

                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AppLayout>
</template>
