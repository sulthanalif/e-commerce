<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    CheckCircle,
    CreditCard,
    Eye,
    EyeOff,
    Plus,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface BankAccount {
    bank: string;
    account_number: string;
    account_name: string;
}

interface Settings {
    bank_accounts: BankAccount[];
    tax_enabled: boolean;
    tax_percentage: number;
    service_fee: number;
    midtrans_server_key: string;
    midtrans_client_key: string;
    midtrans_environment: string;
    midtrans_enabled_payments: string[];
    midtrans_merchant_id: string;
    payment_gateway: 'midtrans' | 'faspay' | 'none';
    // Hanya dikirim untuk superadmin
    faspay_merchant_id?: string;
    faspay_merchant_name?: string;
    faspay_user_id?: string;
    faspay_password_set?: boolean;
    faspay_xpress_url?: string;
    faspay_debit_url?: string;
    faspay_enabled_channels?: string[];
}

const MIDTRANS_PAYMENT_METHODS = [
    {
        group: 'Kartu Kredit/Debit',
        methods: [
            {
                code: 'credit_card',
                label: 'Kartu Kredit/Debit (Visa, Mastercard, JCB)',
            },
        ],
    },
    {
        group: 'Virtual Account',
        methods: [
            { code: 'bca_va', label: 'BCA Virtual Account' },
            { code: 'bni_va', label: 'BNI Virtual Account' },
            { code: 'bri_va', label: 'BRI Virtual Account' },
            { code: 'cimb_va', label: 'CIMB Virtual Account' },
            { code: 'permata_va', label: 'Permata Virtual Account' },
            { code: 'other_va', label: 'Virtual Account Lainnya' },
        ],
    },
    {
        group: 'E-Wallet & QRIS',
        methods: [
            { code: 'gopay', label: 'GoPay' },
            { code: 'shopeepay', label: 'ShopeePay' },
            { code: 'qris', label: 'QRIS (semua dompet digital)' },
        ],
    },
    {
        group: 'Minimarket',
        methods: [
            { code: 'indomaret', label: 'Indomaret' },
            { code: 'alfamart', label: 'Alfamart' },
        ],
    },
    {
        group: 'Paylater',
        methods: [
            { code: 'akulaku', label: 'Akulaku' },
            { code: 'kredivo', label: 'Kredivo' },
        ],
    },
];

const props = defineProps<{
    settings: Settings;
    isSuperadmin: boolean;
    faspayChannels: Record<string, string>;
    faspayChannelsRegistered?: boolean;
    faspayUrls: { notification: string; return: string } | null;
}>();

// Tes koneksi Faspay (superadmin)
const testingFaspay = ref(false);
const faspayResult = ref<{ success: boolean; message: string } | null>(null);
const testFaspayConnection = async () => {
    testingFaspay.value = true;
    faspayResult.value = null;
    try {
        const res = await (
            await import('axios')
        ).default.get(route('admin-settings.payment.test-faspay'));
        faspayResult.value = res.data;
    } catch (e: any) {
        faspayResult.value = {
            success: false,
            message: e?.response?.data?.message ?? 'Gagal menghubungi server.',
        };
    } finally {
        testingFaspay.value = false;
    }
};

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const isFinance = computed(
    () => (page.props.auth as any).roleName === 'finance',
);

const showServerKey = ref(false);

// Test koneksi Midtrans
const testingConnection = ref(false);
const connectionResult = ref<{ success: boolean; message: string } | null>(
    null,
);

const testMidtransConnection = async () => {
    testingConnection.value = true;
    connectionResult.value = null;
    try {
        const res = await (
            await import('axios')
        ).default.get(route('admin-settings.payment.test-midtrans'));
        connectionResult.value = res.data;
    } catch (e: any) {
        connectionResult.value = {
            success: false,
            message: e?.response?.data?.message ?? 'Gagal menghubungi server.',
        };
    } finally {
        testingConnection.value = false;
    }
};

const form = useForm({
    bank_accounts: (props.settings.bank_accounts ?? []) as BankAccount[],
    tax_enabled: props.settings.tax_enabled ?? false,
    tax_percentage: props.settings.tax_percentage ?? 11,
    service_fee: props.settings.service_fee ?? 0,
    midtrans_merchant_id: props.settings.midtrans_merchant_id ?? '',
    midtrans_server_key: props.settings.midtrans_server_key ?? '',
    midtrans_client_key: props.settings.midtrans_client_key ?? '',
    midtrans_environment: props.settings.midtrans_environment ?? 'sandbox',
    midtrans_enabled_payments: (props.settings.midtrans_enabled_payments ??
        []) as string[],
    // Field superadmin; untuk role lain diabaikan server.
    ...(props.isSuperadmin
        ? {
              payment_gateway: props.settings.payment_gateway ?? 'midtrans',
              faspay_merchant_id: props.settings.faspay_merchant_id ?? '',
              faspay_merchant_name: props.settings.faspay_merchant_name ?? '',
              faspay_user_id: props.settings.faspay_user_id ?? '',
              faspay_password: '',
              faspay_xpress_url: props.settings.faspay_xpress_url ?? '',
              faspay_debit_url: props.settings.faspay_debit_url ?? '',
              faspay_enabled_channels: (props.settings
                  .faspay_enabled_channels ?? []) as string[],
          }
        : {}),
});

const GATEWAY_OPTIONS = [
    {
        value: 'midtrans',
        label: 'Midtrans',
        hint: 'Pembeli memilih metode bayar di checkout (Snap).',
    },
    {
        value: 'faspay',
        label: 'Faspay Xpress',
        hint: 'Pembeli diarahkan ke halaman pembayaran Faspay.',
    },
    {
        value: 'none',
        label: 'Tanpa gateway',
        hint: 'Hanya transfer bank manual.',
    },
] as const;

// Hanya setting gateway yang dipilih yang ditampilkan. Role selain superadmin tidak bisa
// memilih, jadi mengikuti nilai tersimpan.
const activeGateway = computed(() =>
    props.isSuperadmin
        ? (form as any).payment_gateway
        : props.settings.payment_gateway,
);

// Error per item (faspay_enabled_channels.0) juga ditampilkan, bukan cuma error array-nya.
const faspayChannelError = computed(
    () =>
        Object.entries(form.errors as Record<string, string>).find(([key]) =>
            key.startsWith('faspay_enabled_channels'),
        )?.[1],
);

const allFaspayChannels = computed(() => Object.keys(props.faspayChannels));
const setAllFaspayChannels = (on: boolean) => {
    (form as any).faspay_enabled_channels = on
        ? [...allFaspayChannels.value]
        : [];
};

const addBank = () => {
    form.bank_accounts.push({ bank: '', account_number: '', account_name: '' });
};

const removeBank = (index: number) => {
    form.bank_accounts.splice(index, 1);
};

const submit = () => {
    form.put(route('admin-settings.payment.update'));
};
</script>

<template>
    <AppLayout>
        <Head title="Pengaturan Pembayaran" />

        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-3">
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold text-gray-900"
                    >
                        <CreditCard class="h-6 w-6 text-primary" /> Pengaturan
                        Pembayaran
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Konfigurasi rekening bank dan pajak (PPN)
                    </p>
                </div>
            </div>

            <!-- Flash -->
            <div
                v-if="flash?.success"
                class="mb-4 flex max-w-2xl items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700"
            >
                <CheckCircle class="h-4 w-4 flex-shrink-0" />
                {{ flash.success }}
            </div>

            <form @submit.prevent="submit" class="max-w-2xl space-y-6">
                <!-- Rekening Bank -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                    data-tour="setelan-bank-accounts"
                >
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-gray-800">
                            Rekening Manual Transfer
                        </h2>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="addBank"
                        >
                            <Plus class="mr-1 h-4 w-4" /> Tambah Rekening
                        </Button>
                    </div>

                    <div
                        v-if="form.bank_accounts.length === 0"
                        class="rounded-lg border border-dashed border-gray-200 py-6 text-center text-sm text-gray-400"
                    >
                        Belum ada rekening. Klik "Tambah Rekening" untuk
                        menambahkan.
                    </div>

                    <div
                        v-for="(bank, i) in form.bank_accounts"
                        :key="i"
                        class="space-y-3 rounded-lg border border-gray-200 p-4"
                    >
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-semibold text-gray-700"
                                >Rekening {{ i + 1 }}</span
                            >
                            <button
                                type="button"
                                @click="removeBank(i)"
                                class="text-red-400 transition-colors hover:text-red-600"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div class="space-y-1">
                                <Label class="text-xs">Bank</Label>
                                <Input v-model="bank.bank" placeholder="BCA" />
                            </div>
                            <div class="space-y-1">
                                <Label class="text-xs">No. Rekening</Label>
                                <Input
                                    v-model="bank.account_number"
                                    placeholder="1234567890"
                                />
                            </div>
                            <div class="space-y-1">
                                <Label class="text-xs">Atas Nama</Label>
                                <Input
                                    v-model="bank.account_name"
                                    placeholder="Nama Pemilik"
                                />
                            </div>
                        </div>
                    </div>
                    <p
                        v-if="form.errors.bank_accounts"
                        class="text-xs text-red-500"
                    >
                        {{ form.errors.bank_accounts }}
                    </p>
                </div>

                <!-- PPN / Pajak -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                    data-tour="setelan-ppn"
                >
                    <h2 class="font-semibold text-gray-800">Pajak (PPN)</h2>
                    <p class="text-sm text-gray-500">
                        Atur apakah harga produk sudah termasuk PPN dan berapa
                        persentasenya.
                    </p>

                    <div class="flex items-center gap-3">
                        <input
                            id="tax_enabled"
                            type="checkbox"
                            v-model="form.tax_enabled"
                            class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary"
                        />
                        <Label for="tax_enabled" class="cursor-pointer"
                            >Aktifkan PPN</Label
                        >
                    </div>

                    <div v-if="form.tax_enabled" class="mt-3 space-y-1.5">
                        <Label for="tax_percentage">Persentase PPN (%)</Label>
                        <div class="flex max-w-xs items-center gap-2">
                            <Input
                                id="tax_percentage"
                                v-model.number="form.tax_percentage"
                                type="number"
                                min="0"
                                max="100"
                                step="0.1"
                                placeholder="11"
                            />
                            <span class="text-sm font-medium text-gray-500"
                                >%</span
                            >
                        </div>
                        <p class="text-xs text-gray-400">
                            Akan ditampilkan di halaman keranjang & checkout
                            sebagai "Sudah termasuk PPN
                            {{ form.tax_percentage }}%"
                        </p>
                        <p
                            v-if="form.errors.tax_percentage"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.tax_percentage }}
                        </p>
                    </div>
                </div>

                <!-- Biaya Layanan -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                    data-tour="setelan-service-fee"
                >
                    <h2 class="font-semibold text-gray-800">Biaya Layanan</h2>
                    <p class="text-sm text-gray-500">
                        Biaya layanan yang dikenakan pada setiap transaksi (akan
                        ditambahkan ke total belanja).
                    </p>

                    <div class="space-y-1.5">
                        <Label for="service_fee"
                            >Nominal Biaya Layanan (Rp)</Label
                        >
                        <div class="flex max-w-xs items-center gap-2">
                            <span class="text-sm font-medium text-gray-500"
                                >Rp</span
                            >
                            <Input
                                id="service_fee"
                                v-model.number="form.service_fee"
                                type="number"
                                min="0"
                                step="500"
                                placeholder="0"
                            />
                        </div>
                        <p class="text-xs text-gray-400">
                            Set ke 0 untuk tidak mengenakan biaya layanan.
                        </p>
                        <p
                            v-if="form.errors.service_fee"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.service_fee }}
                        </p>
                    </div>
                </div>

                <!-- Payment Gateway (khusus superadmin) -->
                <div
                    v-if="isSuperadmin"
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <div>
                        <h2 class="font-semibold text-gray-800">
                            Payment Gateway
                        </h2>
                        <p class="mt-0.5 text-sm text-gray-500">
                            Hanya satu gateway yang bisa aktif. Pesanan lama
                            dari gateway lain tetap bisa dicek statusnya.
                        </p>
                    </div>
                    <fieldset class="space-y-2">
                        <legend class="sr-only">Gateway aktif</legend>
                        <label
                            v-for="opt in GATEWAY_OPTIONS"
                            :key="opt.value"
                            class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-100 p-3 hover:border-primary/30 has-[:checked]:border-primary has-[:checked]:bg-primary/5"
                        >
                            <input
                                type="radio"
                                name="payment_gateway"
                                :value="opt.value"
                                v-model="(form as any).payment_gateway"
                                class="mt-0.5 h-4 w-4 accent-primary"
                            />
                            <span>
                                <span
                                    class="block text-sm font-medium text-gray-800"
                                    >{{ opt.label }}</span
                                >
                                <span class="block text-xs text-gray-500">{{
                                    opt.hint
                                }}</span>
                            </span>
                        </label>
                    </fieldset>
                    <p
                        v-if="(form.errors as any).payment_gateway"
                        class="text-xs text-red-500"
                    >
                        {{ (form.errors as any).payment_gateway }}
                    </p>
                </div>

                <!-- Faspay Xpress (khusus superadmin) -->
                <div
                    v-if="isSuperadmin && activeGateway === 'faspay'"
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                >
                    <div>
                        <h2 class="font-semibold text-gray-800">
                            Faspay Xpress
                        </h2>
                        <p class="mt-0.5 text-sm text-gray-500">
                            Pembeli memilih metode pembayaran di halaman Faspay.
                            Kredensial didapat dari Faspay.
                        </p>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="faspay_merchant_id">Merchant ID</Label>
                            <Input
                                id="faspay_merchant_id"
                                v-model="(form as any).faspay_merchant_id"
                                placeholder="98765"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="faspay_merchant_name"
                                >Nama Merchant</Label
                            >
                            <Input
                                id="faspay_merchant_name"
                                v-model="(form as any).faspay_merchant_name"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="faspay_user_id">User ID</Label>
                            <Input
                                id="faspay_user_id"
                                v-model="(form as any).faspay_user_id"
                                autocomplete="off"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="faspay_password">Password</Label>
                            <Input
                                id="faspay_password"
                                type="password"
                                v-model="(form as any).faspay_password"
                                autocomplete="new-password"
                                :placeholder="
                                    settings.faspay_password_set
                                        ? 'Tersimpan. Isi untuk mengganti'
                                        : ''
                                "
                            />
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <Label for="faspay_xpress_url"
                            >URL Xpress (buat transaksi)</Label
                        >
                        <Input
                            id="faspay_xpress_url"
                            v-model="(form as any).faspay_xpress_url"
                        />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="faspay_debit_url"
                            >URL Debit (cek status &amp; batal)</Label
                        >
                        <Input
                            id="faspay_debit_url"
                            v-model="(form as any).faspay_debit_url"
                        />
                        <p class="text-xs text-gray-500">
                            Bawaan: sandbox. Ganti ke URL production dari Faspay
                            saat go-live.
                        </p>
                    </div>
                    <div
                        v-if="faspayUrls"
                        class="space-y-1 rounded-lg bg-gray-50 p-3 text-xs text-gray-600"
                    >
                        <p class="font-semibold text-gray-700">
                            Daftarkan ke Faspay:
                        </p>
                        <p>
                            URL notifikasi:
                            <code class="break-all">{{
                                faspayUrls.notification
                            }}</code>
                        </p>
                        <p>
                            Return URL:
                            <code class="break-all">{{
                                faspayUrls.return
                            }}</code>
                        </p>
                    </div>
                    <div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="testingFaspay"
                            @click="testFaspayConnection"
                        >
                            {{
                                testingFaspay
                                    ? 'Mengecek...'
                                    : 'Cek Koneksi Faspay'
                            }}
                        </Button>
                        <p class="mt-1.5 text-xs text-gray-500">
                            Simpan dulu sebelum cek koneksi.
                        </p>
                        <p
                            v-if="faspayResult"
                            role="status"
                            class="mt-2 w-fit rounded-lg px-3 py-2 text-sm font-medium"
                            :class="
                                faspayResult.success
                                    ? 'border border-green-200 bg-green-50 text-green-700'
                                    : 'border border-red-200 bg-red-50 text-red-700'
                            "
                        >
                            {{ faspayResult.message }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <div
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <Label
                                >Metode yang ditampilkan di halaman
                                Faspay</Label
                            >
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="setAllFaspayChannels(true)"
                                >
                                    Pilih semua
                                </Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="setAllFaspayChannels(false)"
                                >
                                    Kosongkan
                                </Button>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                            <label
                                v-for="(name, code) in faspayChannels"
                                :key="code"
                                class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-100 p-2 hover:border-primary/30 hover:bg-primary/5"
                            >
                                <input
                                    type="checkbox"
                                    :value="code"
                                    v-model="
                                        (form as any).faspay_enabled_channels
                                    "
                                    class="h-4 w-4 rounded accent-primary"
                                />
                                <span class="text-sm text-gray-700">{{
                                    name
                                }}</span>
                                <span
                                    class="ml-auto font-mono text-xs text-gray-400"
                                    >{{ code }}</span
                                >
                            </label>
                        </div>
                        <p
                            v-if="faspayChannelsRegistered"
                            class="text-xs text-gray-500"
                        >
                            Daftar ini diambil dari akun Faspay, jadi hanya
                            berisi metode yang sudah aktif. Kosongkan untuk
                            menampilkan semuanya.
                        </p>
                        <p v-else class="text-xs text-amber-700">
                            Daftar metode yang aktif belum bisa diambil dari
                            Faspay. Simpan kredensial dulu, lalu muat ulang
                            halaman ini. Sementara itu, kosongkan pilihan agar
                            Faspay menampilkan metode yang aktif; metode yang
                            dicentang tapi belum aktif membuat pembayaran gagal
                            dibuat.
                        </p>
                        <p
                            v-if="faspayChannelError"
                            class="text-xs text-red-500"
                        >
                            {{ faspayChannelError }}
                        </p>
                    </div>
                </div>

                <!-- Midtrans Payment Gateway -->
                <div
                    v-if="activeGateway === 'midtrans'"
                    class="space-y-5 rounded-xl border border-gray-200 bg-white p-6"
                    data-tour="setelan-midtrans"
                >
                    <div>
                        <h2 class="font-semibold text-gray-800">
                            Payment Gateway (Midtrans)
                        </h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Konfigurasi Midtrans Snap untuk menerima pembayaran
                            otomatis. Dapatkan API key di
                            <a
                                href="https://dashboard.sandbox.midtrans.com/settings/config_info"
                                target="_blank"
                                class="text-primary underline"
                                >dashboard sandbox</a
                            >
                            atau
                            <a
                                href="https://dashboard.midtrans.com/settings/config_info"
                                target="_blank"
                                class="text-primary underline"
                                >dashboard production</a
                            >.
                        </p>
                    </div>

                    <!-- Merchant ID -->
                    <div v-if="!isFinance" class="space-y-1.5">
                        <Label
                            >Merchant ID
                            <span class="text-xs text-gray-400"
                                >(untuk referensi, tersedia di dashboard
                                Midtrans)</span
                            ></Label
                        >
                        <Input
                            v-model="form.midtrans_merchant_id"
                            placeholder="G123456789"
                            class="max-w-xs font-mono text-xs"
                        />
                        <p
                            v-if="form.errors.midtrans_merchant_id"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.midtrans_merchant_id }}
                        </p>
                    </div>

                    <!-- Environment -->
                    <div class="space-y-2">
                        <Label>Environment</Label>
                        <div class="flex gap-3">
                            <label
                                class="flex cursor-pointer items-center gap-2"
                            >
                                <input
                                    type="radio"
                                    v-model="form.midtrans_environment"
                                    value="sandbox"
                                    class="accent-primary"
                                />
                                <span class="text-sm font-medium"
                                    >Sandbox
                                    <span class="text-xs text-gray-400"
                                        >(testing)</span
                                    ></span
                                >
                            </label>
                            <label
                                class="flex cursor-pointer items-center gap-2"
                            >
                                <input
                                    type="radio"
                                    v-model="form.midtrans_environment"
                                    value="production"
                                    class="accent-primary"
                                />
                                <span class="text-sm font-medium text-green-700"
                                    >Production</span
                                >
                            </label>
                        </div>
                    </div>

                    <!-- Server Key -->
                    <div v-if="!isFinance" class="space-y-1.5">
                        <Label
                            >Server Key
                            <span class="text-xs text-gray-400"
                                >(rahasia — jangan bagikan)</span
                            ></Label
                        >
                        <div class="flex gap-2">
                            <Input
                                v-model="form.midtrans_server_key"
                                :type="showServerKey ? 'text' : 'password'"
                                placeholder="SB-Mid-server-xxxxxxxx atau Mid-server-xxxxxxxx"
                                class="font-mono text-xs"
                            />
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="showServerKey = !showServerKey"
                                class="shrink-0"
                            >
                                <component
                                    :is="showServerKey ? EyeOff : Eye"
                                    class="h-4 w-4"
                                />
                            </Button>
                        </div>
                        <p
                            v-if="form.errors.midtrans_server_key"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.midtrans_server_key }}
                        </p>
                    </div>

                    <!-- Client Key -->
                    <div v-if="!isFinance" class="space-y-1.5">
                        <Label
                            >Client Key
                            <span class="text-xs text-gray-400"
                                >(aman untuk ditampilkan di frontend)</span
                            ></Label
                        >
                        <Input
                            v-model="form.midtrans_client_key"
                            placeholder="SB-Mid-client-xxxxxxxx atau Mid-client-xxxxxxxx"
                            class="font-mono text-xs"
                        />
                        <p
                            v-if="form.errors.midtrans_client_key"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.midtrans_client_key }}
                        </p>
                    </div>

                    <!-- Test Connection -->
                    <div v-if="!isFinance" class="pt-1">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="
                                testingConnection || !form.midtrans_server_key
                            "
                            @click="testMidtransConnection"
                            class="gap-1.5"
                        >
                            <span
                                v-if="testingConnection"
                                class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-current border-t-transparent"
                            ></span>
                            <span v-else class="text-base leading-none"
                                >⚡</span
                            >
                            {{
                                testingConnection
                                    ? 'Mengecek...'
                                    : 'Cek Koneksi Midtrans'
                            }}
                        </Button>
                        <p class="mt-1.5 text-xs text-gray-400">
                            Simpan dulu sebelum cek koneksi agar menggunakan key
                            terbaru.
                        </p>

                        <!-- Result -->
                        <div
                            v-if="connectionResult"
                            class="mt-3 flex w-fit items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium"
                            :class="
                                connectionResult.success
                                    ? 'border border-green-200 bg-green-50 text-green-700'
                                    : 'border border-red-200 bg-red-50 text-red-700'
                            "
                        >
                            <span>{{
                                connectionResult.success ? '✅' : '❌'
                            }}</span>
                            {{ connectionResult.message }}
                        </div>
                    </div>

                    <!-- Enabled Payment Methods -->
                    <div class="space-y-3" data-tour="setelan-payment-methods">
                        <div>
                            <Label>Metode Pembayaran yang Ditampilkan</Label>
                            <p class="mt-0.5 text-xs text-gray-400">
                                Kosongkan semua untuk menampilkan semua metode
                                yang tersedia di akun Midtrans kamu.
                            </p>
                        </div>
                        <div class="space-y-4">
                            <div
                                v-for="group in MIDTRANS_PAYMENT_METHODS"
                                :key="group.group"
                                class="space-y-1.5"
                            >
                                <p
                                    class="text-xs font-semibold tracking-wide text-gray-500 uppercase"
                                >
                                    {{ group.group }}
                                </p>
                                <div
                                    class="grid grid-cols-1 gap-1.5 sm:grid-cols-2"
                                >
                                    <label
                                        v-for="method in group.methods"
                                        :key="method.code"
                                        class="flex cursor-pointer items-center gap-2 rounded-lg border border-gray-100 p-2 transition-colors hover:border-primary/30 hover:bg-primary/5"
                                    >
                                        <input
                                            type="checkbox"
                                            :value="method.code"
                                            v-model="
                                                form.midtrans_enabled_payments
                                            "
                                            class="h-4 w-4 rounded accent-primary"
                                        />
                                        <span class="text-sm text-gray-700">{{
                                            method.label
                                        }}</span>
                                        <span
                                            class="ml-auto font-mono text-xs text-gray-300"
                                            >{{ method.code }}</span
                                        >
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
