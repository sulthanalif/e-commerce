<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { computed, ref } from 'vue'
import { CreditCard, Plus, Trash2, CheckCircle, Eye, EyeOff } from 'lucide-vue-next'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'

interface BankAccount {
    bank: string
    account_number: string
    account_name: string
}

interface Settings {
    bank_accounts: BankAccount[]
    tax_enabled: boolean
    tax_percentage: number
    service_fee: number
    midtrans_server_key: string
    midtrans_client_key: string
    midtrans_environment: string
    midtrans_enabled_payments: string[]
    midtrans_merchant_id: string
}

const MIDTRANS_PAYMENT_METHODS = [
    { group: 'Kartu Kredit/Debit', methods: [{ code: 'credit_card', label: 'Kartu Kredit/Debit (Visa, Mastercard, JCB)' }] },
    { group: 'Virtual Account', methods: [
        { code: 'bca_va',      label: 'BCA Virtual Account' },
        { code: 'bni_va',      label: 'BNI Virtual Account' },
        { code: 'bri_va',      label: 'BRI Virtual Account' },
        { code: 'cimb_va',     label: 'CIMB Virtual Account' },
        { code: 'permata_va',  label: 'Permata Virtual Account' },
        { code: 'other_va',    label: 'Virtual Account Lainnya' },
    ]},
    { group: 'E-Wallet & QRIS', methods: [
        { code: 'gopay',       label: 'GoPay' },
        { code: 'shopeepay',   label: 'ShopeePay' },
        { code: 'qris',        label: 'QRIS (semua dompet digital)' },
    ]},
    { group: 'Minimarket', methods: [
        { code: 'indomaret',   label: 'Indomaret' },
        { code: 'alfamart',    label: 'Alfamart' },
    ]},
    { group: 'Paylater', methods: [
        { code: 'akulaku',     label: 'Akulaku' },
        { code: 'kredivo',     label: 'Kredivo' },
    ]},
]

const props = defineProps<{
    settings: Settings
}>()

const page = usePage()
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string })
const isFinance = computed(() => (page.props.auth as any).roleName === 'finance')

const showServerKey = ref(false)

// Test koneksi Midtrans
const testingConnection = ref(false)
const connectionResult  = ref<{ success: boolean; message: string } | null>(null)

const testMidtransConnection = async () => {
    testingConnection.value = true
    connectionResult.value  = null
    try {
        const res = await (await import('axios')).default.get(route('admin-settings.payment.test-midtrans'))
        connectionResult.value = res.data
    } catch (e: any) {
        connectionResult.value = { success: false, message: e?.response?.data?.message ?? 'Gagal menghubungi server.' }
    } finally {
        testingConnection.value = false
    }
}

const form = useForm({
    bank_accounts: (props.settings.bank_accounts ?? []) as BankAccount[],
    tax_enabled: props.settings.tax_enabled ?? false,
    tax_percentage: props.settings.tax_percentage ?? 11,
    service_fee: props.settings.service_fee ?? 0,
    midtrans_merchant_id: props.settings.midtrans_merchant_id ?? '',
    midtrans_server_key: props.settings.midtrans_server_key ?? '',
    midtrans_client_key: props.settings.midtrans_client_key ?? '',
    midtrans_environment: props.settings.midtrans_environment ?? 'sandbox',
    midtrans_enabled_payments: (props.settings.midtrans_enabled_payments ?? []) as string[],
})

const addBank = () => {
    form.bank_accounts.push({ bank: '', account_number: '', account_name: '' })
}

const removeBank = (index: number) => {
    form.bank_accounts.splice(index, 1)
}

const submit = () => {
    form.put(route('admin-settings.payment.update'))
}
</script>

<template>
    <AppLayout>
        <Head title="Pengaturan Pembayaran" />

        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2">
                        <CreditCard class="w-6 h-6 text-primary" /> Pengaturan Pembayaran
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">Konfigurasi rekening bank dan pajak (PPN)</p>
                </div>
            </div>

            <!-- Flash -->
            <div v-if="flash?.success" class="mb-4 p-3 bg-green-50 border border-green-200 text-green-700 rounded-lg text-sm flex items-center gap-2 max-w-2xl">
                <CheckCircle class="w-4 h-4 flex-shrink-0" /> {{ flash.success }}
            </div>

            <form @submit.prevent="submit" class="max-w-2xl space-y-6">

                <!-- Rekening Bank -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4" data-tour="setelan-bank-accounts">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-gray-800">Rekening Manual Transfer</h2>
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

                <!-- PPN / Pajak -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4" data-tour="setelan-ppn">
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

                    <div v-if="form.tax_enabled" class="space-y-1.5 mt-3">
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

                <!-- Biaya Layanan -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4" data-tour="setelan-service-fee">
                    <h2 class="font-semibold text-gray-800">Biaya Layanan</h2>
                    <p class="text-sm text-gray-500">Biaya layanan yang dikenakan pada setiap transaksi (akan ditambahkan ke total belanja).</p>

                    <div class="space-y-1.5">
                        <Label for="service_fee">Nominal Biaya Layanan (Rp)</Label>
                        <div class="flex items-center gap-2 max-w-xs">
                            <span class="text-sm text-gray-500 font-medium">Rp</span>
                            <Input
                                id="service_fee"
                                v-model.number="form.service_fee"
                                type="number"
                                min="0"
                                step="500"
                                placeholder="0"
                            />
                        </div>
                        <p class="text-xs text-gray-400">Set ke 0 untuk tidak mengenakan biaya layanan.</p>
                        <p v-if="form.errors.service_fee" class="text-xs text-red-500">{{ form.errors.service_fee }}</p>
                    </div>
                </div>

                <!-- Midtrans Payment Gateway -->
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-5" data-tour="setelan-midtrans">
                    <div>
                        <h2 class="font-semibold text-gray-800">Payment Gateway (Midtrans)</h2>
                        <p class="text-sm text-gray-500 mt-1">
                            Konfigurasi Midtrans Snap untuk menerima pembayaran otomatis.
                            Dapatkan API key di
                            <a href="https://dashboard.sandbox.midtrans.com/settings/config_info" target="_blank" class="text-primary underline">dashboard sandbox</a> atau
                            <a href="https://dashboard.midtrans.com/settings/config_info" target="_blank" class="text-primary underline">dashboard production</a>.
                        </p>
                    </div>

                    <!-- Merchant ID -->
                    <div v-if="!isFinance" class="space-y-1.5">
                        <Label>Merchant ID <span class="text-xs text-gray-400">(untuk referensi, tersedia di dashboard Midtrans)</span></Label>
                        <Input
                            v-model="form.midtrans_merchant_id"
                            placeholder="G123456789"
                            class="font-mono text-xs max-w-xs"
                        />
                        <p v-if="form.errors.midtrans_merchant_id" class="text-xs text-red-500">{{ form.errors.midtrans_merchant_id }}</p>
                    </div>

                    <!-- Environment -->
                    <div class="space-y-2">
                        <Label>Environment</Label>
                        <div class="flex gap-3">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" v-model="form.midtrans_environment" value="sandbox" class="accent-primary" />
                                <span class="text-sm font-medium">Sandbox <span class="text-xs text-gray-400">(testing)</span></span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" v-model="form.midtrans_environment" value="production" class="accent-primary" />
                                <span class="text-sm font-medium text-green-700">Production</span>
                            </label>
                        </div>
                    </div>

                    <!-- Server Key -->
                    <div v-if="!isFinance" class="space-y-1.5">
                        <Label>Server Key <span class="text-xs text-gray-400">(rahasia — jangan bagikan)</span></Label>
                        <div class="flex gap-2">
                            <Input
                                v-model="form.midtrans_server_key"
                                :type="showServerKey ? 'text' : 'password'"
                                placeholder="SB-Mid-server-xxxxxxxx atau Mid-server-xxxxxxxx"
                                class="font-mono text-xs"
                            />
                            <Button type="button" variant="outline" size="sm" @click="showServerKey = !showServerKey" class="shrink-0">
                                <component :is="showServerKey ? EyeOff : Eye" class="w-4 h-4" />
                            </Button>
                        </div>
                        <p v-if="form.errors.midtrans_server_key" class="text-xs text-red-500">{{ form.errors.midtrans_server_key }}</p>
                    </div>

                    <!-- Client Key -->
                    <div v-if="!isFinance" class="space-y-1.5">
                        <Label>Client Key <span class="text-xs text-gray-400">(aman untuk ditampilkan di frontend)</span></Label>
                        <Input
                            v-model="form.midtrans_client_key"
                            placeholder="SB-Mid-client-xxxxxxxx atau Mid-client-xxxxxxxx"
                            class="font-mono text-xs"
                        />
                        <p v-if="form.errors.midtrans_client_key" class="text-xs text-red-500">{{ form.errors.midtrans_client_key }}</p>
                    </div>

                    <!-- Test Connection -->
                    <div v-if="!isFinance" class="pt-1">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="testingConnection || !form.midtrans_server_key"
                            @click="testMidtransConnection"
                            class="gap-1.5"
                        >
                            <span v-if="testingConnection" class="inline-block w-3 h-3 border-2 border-current border-t-transparent rounded-full animate-spin"></span>
                            <span v-else class="text-base leading-none">⚡</span>
                            {{ testingConnection ? 'Mengecek...' : 'Cek Koneksi Midtrans' }}
                        </Button>
                        <p class="text-xs text-gray-400 mt-1.5">Simpan dulu sebelum cek koneksi agar menggunakan key terbaru.</p>

                        <!-- Result -->
                        <div v-if="connectionResult" class="mt-3 flex items-center gap-2 text-sm font-medium rounded-lg px-3 py-2 w-fit"
                            :class="connectionResult.success ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-red-50 text-red-700 border border-red-200'">
                            <span>{{ connectionResult.success ? '✅' : '❌' }}</span>
                            {{ connectionResult.message }}
                        </div>
                    </div>

                    <!-- Enabled Payment Methods -->
                    <div class="space-y-3" data-tour="setelan-payment-methods">
                        <div>
                            <Label>Metode Pembayaran yang Ditampilkan</Label>
                            <p class="text-xs text-gray-400 mt-0.5">Kosongkan semua untuk menampilkan semua metode yang tersedia di akun Midtrans kamu.</p>
                        </div>
                        <div class="space-y-4">
                            <div v-for="group in MIDTRANS_PAYMENT_METHODS" :key="group.group" class="space-y-1.5">
                                <p class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ group.group }}</p>
                                <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                                    <label
                                        v-for="method in group.methods"
                                        :key="method.code"
                                        class="flex items-center gap-2 cursor-pointer p-2 rounded-lg border border-gray-100 hover:border-primary/30 hover:bg-primary/5 transition-colors"
                                    >
                                        <input
                                            type="checkbox"
                                            :value="method.code"
                                            v-model="form.midtrans_enabled_payments"
                                            class="w-4 h-4 rounded accent-primary"
                                        />
                                        <span class="text-sm text-gray-700">{{ method.label }}</span>
                                        <span class="ml-auto font-mono text-xs text-gray-300">{{ method.code }}</span>
                                    </label>
                                </div>
                            </div>
                        </div>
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
