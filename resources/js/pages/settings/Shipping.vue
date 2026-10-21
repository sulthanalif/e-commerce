<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { CheckCircle, MapPin, Search, Truck } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface Settings {
    shipper_api_key: string;
    shipper_base_url: string;
    shipper_origin_area_id: string;
    active_couriers: string[];
    shipping_insurance: boolean;
    internal_delivery_enabled: boolean;
    internal_delivery_name: string;
    internal_delivery_cost: number;
    internal_delivery_etd: string;
    internal_delivery_description: string;
    internal_delivery_area: string;
    internal_delivery_cities: string[];
    internal_delivery_min_order: number;
    internal_delivery_free_min_order: number;
    handling_fee: number;
}

interface ServiceEntry {
    logistic_id: string;
    logistic_name: string;
    logistic_code: string;
    logo_url: string | null;
    rate_id: string;
    rate_name: string;
    rate_type: string;
}

const props = defineProps<{
    settings: Settings;
    isShipperSandbox: boolean;
    shipperBaseUrl: string;
    serviceCatalog: ServiceEntry[];
}>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);
const isFinance = computed(
    () => (page.props.auth as any).roleName === 'finance',
);

const form = useForm({
    shipper_api_key: props.settings.shipper_api_key ?? '',
    shipper_base_url: props.settings.shipper_base_url ?? '',
    shipper_origin_area_id: props.settings.shipper_origin_area_id ?? '',
    active_couriers: props.settings.active_couriers ?? [],
    shipping_insurance: props.settings.shipping_insurance ?? false,
    internal_delivery_enabled:
        props.settings.internal_delivery_enabled ?? false,
    internal_delivery_name:
        props.settings.internal_delivery_name ?? 'Antar Toko',
    internal_delivery_cost: props.settings.internal_delivery_cost ?? 0,
    internal_delivery_etd: props.settings.internal_delivery_etd ?? '',
    internal_delivery_description:
        props.settings.internal_delivery_description ?? '',
    internal_delivery_area: props.settings.internal_delivery_area ?? 'all',
    internal_delivery_cities: props.settings.internal_delivery_cities ?? [],
    internal_delivery_min_order:
        props.settings.internal_delivery_min_order ?? 0,
    internal_delivery_free_min_order:
        props.settings.internal_delivery_free_min_order ?? 0,
    handling_fee: props.settings.handling_fee ?? 0,
});

const rp = (n: number) => 'Rp' + (Number(n) || 0).toLocaleString('id-ID');

const submit = () => {
    form.put(route('admin-settings.shipping.update'));
};

// ─── Connection Test ──────────────────────────────────────────────────────────
const testingConnection = ref(false);
const connectionStatus = ref<{ success: boolean; message: string } | null>(
    null,
);

const testConnection = async () => {
    testingConnection.value = true;
    connectionStatus.value = null;
    try {
        const res = await axios.get(
            route('admin-settings.shipping.test-connection'),
            { params: { api_key: form.shipper_api_key } },
        );
        connectionStatus.value = res.data;
    } catch {
        connectionStatus.value = {
            success: false,
            message: 'Terjadi kesalahan sistem saat mencoba koneksi.',
        };
    } finally {
        testingConnection.value = false;
    }
};

// ─── Shipper area search ──────────────────────────────────────────────────────
interface AreaResult {
    id: string;
    name: string;
    suburb?: string;
    city?: string;
    province?: string;
    postcode?: string;
}

const areaQuery = ref('');
const areaResults = ref<AreaResult[]>([]);
const areaLoading = ref(false);
const areaError = ref('');
const showSearch = ref(false);

const searchArea = async () => {
    if (areaQuery.value.trim().length < 3) {
        areaError.value = 'Masukkan minimal 3 karakter.';
        return;
    }
    areaLoading.value = true;
    areaError.value = '';
    areaResults.value = [];
    try {
        const res = await axios.get(
            route('admin-settings.shipping.search-area'),
            {
                params: { q: areaQuery.value.trim() },
            },
        );
        areaResults.value = res.data;
        if (!res.data.length)
            areaError.value = 'Area tidak ditemukan. Coba kata kunci lain.';
    } catch {
        areaError.value =
            'Gagal mencari area. Pastikan API Key Shipper sudah disimpan.';
    } finally {
        areaLoading.value = false;
    }
};

const pickArea = (area: AreaResult) => {
    form.shipper_origin_area_id = String(area.id);
    showSearch.value = false;
    areaQuery.value = '';
    areaResults.value = [];
    areaError.value = '';
};

// ─── Service Catalog & Tabs ───────────────────────────────────────────────────

const TAB_ORDER = ['Regular', 'Express', 'Same Day', 'Cargo', 'Instant'];

const normalizeRateType = (type: string): string => {
    const t = (type ?? '').toLowerCase();
    if (t.includes('same') || t.includes('sameday')) return 'Same Day';
    if (t.includes('express')) return 'Express';
    if (t.includes('cargo') || t.includes('trucking')) return 'Cargo';
    if (t.includes('instant')) return 'Instant';
    return 'Regular';
};

const availableTabs = computed(() => {
    const types = new Set(
        props.serviceCatalog.map((e) => normalizeRateType(e.rate_type)),
    );
    return TAB_ORDER.filter((t) => types.has(t));
});

const activeTab = ref('');

watch(
    availableTabs,
    (tabs) => {
        if (tabs.length && !activeTab.value) {
            activeTab.value = tabs[0];
        }
    },
    { immediate: true },
);

const activeTabRates = computed(() =>
    props.serviceCatalog.filter(
        (e) => normalizeRateType(e.rate_type) === activeTab.value,
    ),
);

// Migrate old format (logistic IDs) → rate IDs, or default to all selected
if (props.serviceCatalog.length > 0) {
    const rateIds = new Set(props.serviceCatalog.map((e) => e.rate_id));
    const hasValidRateId = form.active_couriers.some((id) => rateIds.has(id));
    if (!hasValidRateId) {
        form.active_couriers = props.serviceCatalog.map((e) => e.rate_id);
    }
}

const toggleCourier = (rateId: string) => {
    const idx = form.active_couriers.indexOf(rateId);
    if (idx > -1) {
        form.active_couriers.splice(idx, 1);
    } else {
        form.active_couriers.push(rateId);
    }
};

const selectAllInTab = () => {
    activeTabRates.value.forEach((e) => {
        if (!form.active_couriers.includes(e.rate_id)) {
            form.active_couriers.push(e.rate_id);
        }
    });
};

const deselectAllInTab = () => {
    const toRemove = new Set(activeTabRates.value.map((e) => e.rate_id));
    form.active_couriers = form.active_couriers.filter(
        (id) => !toRemove.has(id),
    );
};

const activeTabSelectedCount = computed(
    () =>
        activeTabRates.value.filter((e) =>
            form.active_couriers.includes(e.rate_id),
        ).length,
);

// ─── Manual Cities search-select ─────────────────────────────────────────────
interface RegencyResult {
    code: string;
    name: string;
    province: string;
}

const cityQuery = ref('');
const cityResults = ref<RegencyResult[]>([]);
const cityLoading = ref(false);
const showCityDrop = ref(false);
let cityDebounce = 0;

const onCityInput = () => {
    clearTimeout(cityDebounce);
    if (cityQuery.value.trim().length < 2) {
        cityResults.value = [];
        showCityDrop.value = false;
        return;
    }
    cityDebounce = window.setTimeout(async () => {
        cityLoading.value = true;
        try {
            const res = await axios.get('/api/region/search-regencies', {
                params: { q: cityQuery.value.trim() },
            });
            cityResults.value = res.data;
            showCityDrop.value = res.data.length > 0;
        } catch {
            cityResults.value = [];
        } finally {
            cityLoading.value = false;
        }
    }, 350);
};

const pickCity = (r: RegencyResult) => {
    if (!form.internal_delivery_cities.includes(r.name)) {
        form.internal_delivery_cities.push(r.name);
    }
    cityQuery.value = '';
    cityResults.value = [];
    showCityDrop.value = false;
};

const removeCity = (index: number) => {
    form.internal_delivery_cities.splice(index, 1);
};

const closeCityDrop = () => {
    showCityDrop.value = false;
};
</script>

<template>
    <AppLayout>
        <Head title="Pengaturan Pengiriman" />

        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-3">
                <div>
                    <h1
                        class="flex items-center gap-2 text-2xl font-bold text-gray-900"
                    >
                        <Truck class="h-6 w-6 text-primary" /> Pengaturan
                        Pengiriman
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Integrasi Shipper API dan opsi kurir yang aktif
                    </p>
                </div>
            </div>

            <!-- Flash -->
            <div
                v-if="flash?.success"
                class="mb-4 flex max-w-3xl items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700"
            >
                <CheckCircle class="h-4 w-4 flex-shrink-0" />
                {{ flash.success }}
            </div>

            <form @submit.prevent="submit" class="max-w-3xl space-y-6">
                <!-- Shipper API -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                    data-tour="setelan-shipping-api"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-gray-800">
                                Integrasi Shipper
                            </h2>
                            <p class="mt-0.5 text-sm text-gray-500">
                                Konfigurasi API Shipper untuk kalkulasi ongkos
                                kirim real-time.
                            </p>
                        </div>
                        <span
                            v-if="isShipperSandbox"
                            class="shrink-0 rounded-full border border-amber-200 bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700"
                        >
                            SANDBOX
                        </span>
                    </div>

                    <!-- Sandbox warning -->
                    <div
                        v-if="isShipperSandbox"
                        class="space-y-1 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800"
                    >
                        <p class="font-semibold">Mode Sandbox Aktif</p>
                        <p class="text-xs">
                            URL:
                            <span class="font-mono">{{ shipperBaseUrl }}</span>
                        </p>
                    </div>

                    <div v-if="!isFinance" class="space-y-3">
                        <div class="space-y-1.5">
                            <Label for="shipper_base_url">Base URL</Label>
                            <Input
                                id="shipper_base_url"
                                v-model="form.shipper_base_url"
                                placeholder="https://merchant-api-sandbox.shipper.id/v3"
                            />
                            <p class="text-xs text-gray-400">
                                Sandbox:
                                <code
                                    >https://merchant-api-sandbox.shipper.id/v3</code
                                >
                                — Production:
                                <code>https://merchant-api.shipper.id/v3</code>
                            </p>
                            <p
                                v-if="form.errors.shipper_base_url"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.shipper_base_url }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="shipper_api_key">API Key Shipper</Label>
                            <div class="flex gap-2">
                                <Input
                                    id="shipper_api_key"
                                    v-model="form.shipper_api_key"
                                    type="password"
                                    placeholder="sk-xxxxxxxx"
                                    class="flex-1"
                                />
                                <Button
                                    type="button"
                                    variant="secondary"
                                    size="sm"
                                    @click="testConnection"
                                    :disabled="
                                        testingConnection ||
                                        !form.shipper_api_key
                                    "
                                >
                                    {{
                                        testingConnection
                                            ? 'Mengecek...'
                                            : 'Cek Koneksi'
                                    }}
                                </Button>
                            </div>
                            <p
                                v-if="form.errors.shipper_api_key"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.shipper_api_key }}
                            </p>
                        </div>

                        <div
                            v-if="connectionStatus"
                            :class="[
                                'rounded-lg border p-3 text-sm',
                                connectionStatus.success
                                    ? 'border-green-200 bg-green-50 text-green-700'
                                    : 'border-red-200 bg-red-50 text-red-700',
                            ]"
                        >
                            {{ connectionStatus.message }}
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="shipper_origin_area_id"
                            >Origin Area ID</Label
                        >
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
                                <Search class="mr-1 h-4 w-4" />
                                Cari Area
                            </Button>
                        </div>
                        <p
                            v-if="!form.shipper_api_key"
                            class="text-xs text-amber-500"
                        >
                            ⚠ Simpan API Key dulu sebelum mencari area.
                        </p>
                        <p
                            v-else-if="!form.shipper_origin_area_id"
                            class="text-xs text-gray-400"
                        >
                            Klik "Cari Area" → ketik nama kota toko → pilih dari
                            hasil.
                        </p>
                        <p
                            v-if="form.shipper_origin_area_id"
                            class="text-xs text-green-600"
                        >
                            ✓ Area ID tersimpan:
                            <span class="font-mono font-bold">{{
                                form.shipper_origin_area_id
                            }}</span>
                        </p>

                        <!-- Area Search Panel -->
                        <div
                            v-if="showSearch"
                            class="mt-2 space-y-3 rounded-lg border border-gray-200 bg-gray-50 p-4"
                        >
                            <p
                                class="flex items-center gap-1 text-xs font-semibold text-gray-600"
                            >
                                <MapPin class="h-3 w-3" /> Cari berdasarkan nama
                                kecamatan / kelurahan / kota
                            </p>
                            <div class="flex gap-2">
                                <Input
                                    v-model="areaQuery"
                                    placeholder="Contoh: Kebayoran Baru, Senayan, Jakarta Selatan..."
                                    @keydown.enter.prevent="searchArea"
                                    :disabled="areaLoading"
                                />
                                <Button
                                    type="button"
                                    variant="default"
                                    size="sm"
                                    class="shrink-0"
                                    :disabled="areaLoading"
                                    @click="searchArea"
                                >
                                    {{ areaLoading ? 'Mencari...' : 'Cari' }}
                                </Button>
                            </div>

                            <p v-if="areaError" class="text-xs text-red-500">
                                {{ areaError }}
                            </p>

                            <div
                                v-if="areaResults.length"
                                class="max-h-60 space-y-1 overflow-y-auto"
                            >
                                <button
                                    v-for="area in areaResults"
                                    :key="area.id"
                                    type="button"
                                    class="flex w-full cursor-pointer items-start justify-between gap-3 rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-left transition-colors hover:border-primary hover:bg-primary/5"
                                    @click="pickArea(area)"
                                >
                                    <div class="min-w-0">
                                        <p
                                            class="truncate text-sm font-semibold text-gray-800"
                                        >
                                            {{ area.name }}
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            {{
                                                [
                                                    area.suburb,
                                                    area.city,
                                                    area.province,
                                                ]
                                                    .filter(Boolean)
                                                    .join(', ')
                                            }}
                                            <span
                                                v-if="area.postcode"
                                                class="ml-1 text-gray-400"
                                                >{{ area.postcode }}</span
                                            >
                                        </p>
                                    </div>
                                    <span
                                        class="shrink-0 rounded bg-primary/10 px-2 py-0.5 font-mono text-xs text-primary"
                                    >
                                        ID: {{ area.id }}
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Biaya & Proteksi -->
                <div
                    class="space-y-6 rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
                    data-tour="setelan-shipping-costs"
                >
                    <h2 class="font-semibold text-gray-800">
                        Biaya & Proteksi
                    </h2>

                    <div class="grid grid-cols-1 gap-8 md:grid-cols-2">
                        <div class="space-y-3">
                            <Label class="text-sm font-semibold"
                                >Asuransi Pengiriman</Label
                            >
                            <div class="flex items-center gap-3">
                                <input
                                    id="shipping_insurance"
                                    type="checkbox"
                                    v-model="form.shipping_insurance"
                                    class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary"
                                />
                                <Label
                                    for="shipping_insurance"
                                    class="cursor-pointer font-normal text-gray-600"
                                    >Bebankan Biaya Asuransi ke Pembeli</Label
                                >
                            </div>
                            <p class="text-xs text-gray-400">
                                Semua order Shipper selalu diasuransikan. Jika
                                aktif, biaya asuransi ditambahkan ke ongkir yang
                                dilihat pembeli. Jika nonaktif, biaya tersebut
                                ditanggung toko.
                            </p>
                        </div>

                        <div class="space-y-3">
                            <Label
                                for="handling_fee"
                                class="text-sm font-semibold"
                                >Tambahan Ongkir Kurir Shipper</Label
                            >
                            <div class="flex max-w-[200px] items-center gap-2">
                                <span class="text-sm text-gray-500">Rp</span>
                                <Input
                                    id="handling_fee"
                                    v-model.number="form.handling_fee"
                                    type="number"
                                    min="0"
                                    placeholder="0"
                                />
                            </div>
                            <p class="text-xs text-gray-500">
                                Ditambahkan ke setiap tarif kurir Shipper (JNE,
                                SiCepat, dan lainnya) dan tampil sebagai bagian
                                dari ongkir. Tidak berlaku untuk kurir toko.
                            </p>
                            <p
                                v-if="form.errors.handling_fee"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.handling_fee }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Kurir Tersedia -->
                <div
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-6"
                    data-tour="setelan-shipping-couriers"
                >
                    <div>
                        <h2 class="font-semibold text-gray-800">
                            Kurir Tersedia
                        </h2>
                        <p class="mt-0.5 text-sm text-gray-500">
                            Pilih layanan kurir yang aktif dan dapat dipilih
                            oleh pelanggan saat checkout.
                        </p>
                    </div>

                    <!-- No API key -->
                    <div
                        v-if="!form.shipper_api_key"
                        class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-600"
                    >
                        Mohon isi API Key Shipper terlebih dahulu untuk melihat
                        daftar kurir.
                    </div>
                    <!-- No origin area -->
                    <div
                        v-else-if="!form.shipper_origin_area_id"
                        class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-600"
                    >
                        Atur <strong>Origin Area ID</strong> terlebih dahulu,
                        lalu simpan pengaturan untuk memuat daftar kurir.
                    </div>
                    <!-- No catalog loaded -->
                    <div
                        v-else-if="serviceCatalog.length === 0"
                        class="rounded-lg border border-dashed py-8 text-center text-sm text-gray-500"
                    >
                        Gagal memuat layanan kurir. Pastikan API Key dan Origin
                        Area ID valid, lalu muat ulang halaman.
                    </div>

                    <!-- Catalog tabs -->
                    <template v-else>
                        <!-- Tabs -->
                        <div class="flex border-b border-gray-200">
                            <button
                                v-for="tab in availableTabs"
                                :key="tab"
                                type="button"
                                @click="activeTab = tab"
                                :class="[
                                    '-mb-px border-b-2 px-5 py-2.5 text-sm font-semibold transition-colors',
                                    activeTab === tab
                                        ? 'border-primary text-primary'
                                        : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700',
                                ]"
                            >
                                {{ tab }}
                            </button>
                        </div>

                        <!-- Tab actions -->
                        <div class="flex items-center justify-between">
                            <p class="text-xs text-gray-400">
                                {{ activeTabSelectedCount }} /
                                {{ activeTabRates.length }} layanan aktif
                            </p>
                            <div class="flex items-center gap-3">
                                <button
                                    type="button"
                                    class="text-xs text-primary hover:underline"
                                    @click="selectAllInTab"
                                >
                                    Pilih Semua
                                </button>
                                <span class="text-xs text-gray-300">|</span>
                                <button
                                    type="button"
                                    class="text-xs text-gray-500 hover:underline"
                                    @click="deselectAllInTab"
                                >
                                    Hapus Semua
                                </button>
                            </div>
                        </div>

                        <!-- Courier list -->
                        <div class="space-y-2">
                            <label
                                v-for="entry in activeTabRates"
                                :key="entry.rate_id"
                                :class="[
                                    'flex cursor-pointer items-center gap-4 rounded-lg border px-4 py-3 transition-colors',
                                    form.active_couriers.includes(entry.rate_id)
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 bg-white hover:border-gray-300',
                                ]"
                            >
                                <input
                                    type="checkbox"
                                    :value="entry.rate_id"
                                    :checked="
                                        form.active_couriers.includes(
                                            entry.rate_id,
                                        )
                                    "
                                    @change="toggleCourier(entry.rate_id)"
                                    class="h-4 w-4 shrink-0 rounded border-gray-300 text-primary"
                                />
                                <!-- Logo -->
                                <div
                                    class="flex h-9 w-16 shrink-0 items-center justify-center"
                                >
                                    <img
                                        v-if="entry.logo_url"
                                        :src="entry.logo_url"
                                        :alt="entry.logistic_name"
                                        class="max-h-full max-w-full object-contain"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center rounded bg-gray-100 text-xs font-bold text-gray-500"
                                    >
                                        {{ entry.logistic_code?.toUpperCase() }}
                                    </div>
                                </div>
                                <!-- Name -->
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="text-sm font-semibold text-gray-800"
                                    >
                                        {{ entry.logistic_name }} -
                                        {{ entry.rate_name }}
                                    </p>
                                </div>
                            </label>
                        </div>
                    </template>
                </div>

                <!-- Pengiriman Internal -->
                <div
                    class="space-y-5 rounded-xl border border-gray-200 bg-white p-6"
                    data-tour="setelan-shipping-internal"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-gray-800">
                                Pengiriman Internal
                            </h2>
                            <p class="mt-0.5 text-sm text-gray-500">
                                Kirim sendiri oleh toko tanpa menggunakan jasa
                                kurir pihak ketiga.
                            </p>
                        </div>
                        <label
                            class="flex shrink-0 cursor-pointer items-center gap-2"
                        >
                            <input
                                type="checkbox"
                                v-model="form.internal_delivery_enabled"
                                class="h-4 w-4 cursor-pointer rounded border-gray-300 text-primary"
                            />
                            <span class="text-sm font-medium text-gray-700"
                                >Aktifkan</span
                            >
                        </label>
                    </div>

                    <div
                        class="grid grid-cols-1 gap-4 transition-opacity md:grid-cols-2"
                        :class="
                            form.internal_delivery_enabled
                                ? 'opacity-100'
                                : 'pointer-events-none opacity-40'
                        "
                    >
                        <div class="space-y-1.5">
                            <Label for="internal_delivery_name"
                                >Nama Layanan</Label
                            >
                            <Input
                                id="internal_delivery_name"
                                v-model="form.internal_delivery_name"
                                placeholder="Antar Toko"
                                :disabled="!form.internal_delivery_enabled"
                            />
                            <p
                                v-if="form.errors.internal_delivery_name"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.internal_delivery_name }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="internal_delivery_etd"
                                >Estimasi Pengiriman</Label
                            >
                            <Input
                                id="internal_delivery_etd"
                                v-model="form.internal_delivery_etd"
                                placeholder="1-2 hari"
                                :disabled="!form.internal_delivery_enabled"
                            />
                            <p
                                v-if="form.errors.internal_delivery_etd"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.internal_delivery_etd }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="internal_delivery_cost"
                                >Ongkos Kirim</Label
                            >
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-gray-500">Rp</span>
                                <Input
                                    id="internal_delivery_cost"
                                    v-model.number="form.internal_delivery_cost"
                                    type="number"
                                    min="0"
                                    placeholder="0"
                                    :disabled="!form.internal_delivery_enabled"
                                />
                            </div>
                            <p class="text-xs text-gray-400">
                                Isi 0 untuk pengiriman gratis.
                            </p>
                            <p
                                v-if="form.errors.internal_delivery_cost"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.internal_delivery_cost }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="internal_delivery_min_order"
                                >Minimal Pembelian
                                <span class="font-normal text-gray-400"
                                    >(opsional)</span
                                ></Label
                            >
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-gray-500">Rp</span>
                                <Input
                                    id="internal_delivery_min_order"
                                    v-model.number="
                                        form.internal_delivery_min_order
                                    "
                                    type="number"
                                    min="0"
                                    placeholder="0"
                                    :disabled="!form.internal_delivery_enabled"
                                />
                            </div>
                            <p class="text-xs text-gray-400">
                                Isi 0 untuk tidak ada minimal pembelian.
                            </p>
                            <p
                                v-if="form.errors.internal_delivery_min_order"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.internal_delivery_min_order }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="internal_delivery_free_min_order"
                                >Gratis Ongkir Mulai Belanja
                                <span class="font-normal text-gray-500"
                                    >(opsional)</span
                                ></Label
                            >
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-gray-500">Rp</span>
                                <Input
                                    id="internal_delivery_free_min_order"
                                    v-model.number="
                                        form.internal_delivery_free_min_order
                                    "
                                    type="number"
                                    min="0"
                                    placeholder="0"
                                    :disabled="!form.internal_delivery_enabled"
                                />
                            </div>
                            <p class="text-xs text-gray-500">
                                {{
                                    form.internal_delivery_free_min_order > 0
                                        ? `Belanja ${rp(form.internal_delivery_free_min_order)} ke atas tidak dikenai ongkos kirim kurir toko.`
                                        : 'Isi 0 kalau kurir toko selalu memakai ongkos kirim di atas.'
                                }}
                            </p>
                            <p
                                v-if="form.errors.internal_delivery_free_min_order"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.internal_delivery_free_min_order }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="internal_delivery_description"
                                >Catatan
                                <span class="font-normal text-gray-400"
                                    >(opsional)</span
                                ></Label
                            >
                            <Input
                                id="internal_delivery_description"
                                v-model="form.internal_delivery_description"
                                placeholder="Contoh: Hubungi kami untuk konfirmasi jadwal"
                                :disabled="!form.internal_delivery_enabled"
                            />
                            <p
                                v-if="form.errors.internal_delivery_description"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.internal_delivery_description }}
                            </p>
                        </div>
                    </div>

                    <!-- Area Cakupan -->
                    <div
                        class="space-y-2 pt-2 transition-opacity"
                        :class="
                            form.internal_delivery_enabled
                                ? 'opacity-100'
                                : 'pointer-events-none opacity-40'
                        "
                    >
                        <Label class="text-sm font-semibold"
                            >Area Pengiriman</Label
                        >
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <label
                                :class="[
                                    'flex flex-1 cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 transition-colors',
                                    form.internal_delivery_area === 'all'
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 bg-white hover:border-gray-300',
                                ]"
                            >
                                <input
                                    type="radio"
                                    name="internal_delivery_area"
                                    value="all"
                                    v-model="form.internal_delivery_area"
                                    :disabled="!form.internal_delivery_enabled"
                                    class="h-4 w-4 shrink-0 border-gray-300 text-primary"
                                />
                                <div>
                                    <p
                                        class="text-sm font-semibold text-gray-800"
                                    >
                                        Seluruh Indonesia
                                    </p>
                                    <p class="mt-0.5 text-xs text-gray-400">
                                        Opsi ini tampil untuk semua alamat
                                        pengiriman
                                    </p>
                                </div>
                            </label>

                            <label
                                :class="[
                                    'flex flex-1 cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 transition-colors',
                                    form.internal_delivery_area ===
                                    'jabodetabek'
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 bg-white hover:border-gray-300',
                                ]"
                            >
                                <input
                                    type="radio"
                                    name="internal_delivery_area"
                                    value="jabodetabek"
                                    v-model="form.internal_delivery_area"
                                    :disabled="!form.internal_delivery_enabled"
                                    class="h-4 w-4 shrink-0 border-gray-300 text-primary"
                                />
                                <div>
                                    <p
                                        class="text-sm font-semibold text-gray-800"
                                    >
                                        Jabodetabek
                                    </p>
                                    <p class="mt-0.5 text-xs text-gray-400">
                                        Hanya tampil jika kota tujuan termasuk
                                        Jakarta, Bogor, Depok, Tangerang, atau
                                        Bekasi
                                    </p>
                                </div>
                            </label>

                            <label
                                :class="[
                                    'flex flex-1 cursor-pointer items-center gap-3 rounded-lg border px-4 py-3 transition-colors',
                                    form.internal_delivery_area === 'manual'
                                        ? 'border-primary bg-primary/5'
                                        : 'border-gray-200 bg-white hover:border-gray-300',
                                ]"
                            >
                                <input
                                    type="radio"
                                    name="internal_delivery_area"
                                    value="manual"
                                    v-model="form.internal_delivery_area"
                                    :disabled="!form.internal_delivery_enabled"
                                    class="h-4 w-4 shrink-0 border-gray-300 text-primary"
                                />
                                <div>
                                    <p
                                        class="text-sm font-semibold text-gray-800"
                                    >
                                        Pilih Kota Manual
                                    </p>
                                    <p class="mt-0.5 text-xs text-gray-400">
                                        Hanya tampil untuk kota-kota yang
                                        ditambahkan secara manual
                                    </p>
                                </div>
                            </label>
                        </div>
                        <p
                            v-if="form.errors.internal_delivery_area"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.internal_delivery_area }}
                        </p>

                        <!-- Manual city list -->
                        <div
                            v-if="form.internal_delivery_area === 'manual'"
                            class="space-y-3 rounded-xl border border-gray-200 bg-gray-50 p-4"
                            :class="
                                form.internal_delivery_enabled
                                    ? ''
                                    : 'pointer-events-none opacity-40'
                            "
                        >
                            <p class="text-xs font-semibold text-gray-600">
                                Daftar Kota / Kabupaten yang Dilayani
                            </p>

                            <!-- Search input -->
                            <div class="relative">
                                <div
                                    class="flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 transition-colors focus-within:border-primary"
                                >
                                    <Search
                                        class="h-4 w-4 shrink-0 text-gray-400"
                                    />
                                    <input
                                        type="text"
                                        v-model="cityQuery"
                                        @input="onCityInput"
                                        @blur="closeCityDrop"
                                        placeholder="Cari kota / kabupaten..."
                                        class="flex-1 bg-transparent text-sm placeholder-gray-400 outline-none"
                                        autocomplete="off"
                                    />
                                    <span
                                        v-if="cityLoading"
                                        class="text-xs text-gray-400"
                                        >Mencari...</span
                                    >
                                </div>

                                <!-- Dropdown results -->
                                <div
                                    v-if="showCityDrop && cityResults.length"
                                    class="absolute top-full right-0 left-0 z-50 mt-1 max-h-56 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg"
                                >
                                    <button
                                        v-for="r in cityResults"
                                        :key="r.code"
                                        type="button"
                                        :class="[
                                            'flex w-full items-center justify-between gap-2 px-4 py-2.5 text-left transition-colors',
                                            form.internal_delivery_cities.includes(
                                                r.name,
                                            )
                                                ? 'bg-primary/5'
                                                : 'hover:bg-gray-50',
                                        ]"
                                        @mousedown.prevent="pickCity(r)"
                                    >
                                        <div>
                                            <span
                                                class="text-sm font-medium text-gray-800"
                                                >{{ r.name }}</span
                                            >
                                            <span
                                                class="ml-2 text-xs text-gray-400"
                                                >{{ r.province }}</span
                                            >
                                        </div>
                                        <CheckCircle
                                            v-if="
                                                form.internal_delivery_cities.includes(
                                                    r.name,
                                                )
                                            "
                                            class="h-4 w-4 shrink-0 text-primary"
                                        />
                                    </button>
                                </div>
                            </div>

                            <!-- Kosong -->
                            <p
                                v-if="
                                    form.internal_delivery_cities.length === 0
                                "
                                class="py-2 text-center text-xs text-gray-400"
                            >
                                Belum ada kota. Cari dan pilih kota di atas.
                            </p>

                            <!-- Chips -->
                            <div v-else class="flex flex-wrap gap-2">
                                <span
                                    v-for="(
                                        city, i
                                    ) in form.internal_delivery_cities"
                                    :key="i"
                                    class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-white px-3 py-1 text-sm text-gray-700"
                                >
                                    {{ city }}
                                    <button
                                        type="button"
                                        @click="removeCity(i)"
                                        class="text-base leading-none text-gray-400 transition-colors hover:text-red-500"
                                    >
                                        ×
                                    </button>
                                </span>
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
