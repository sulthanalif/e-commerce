<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarCheck,
    CalendarDays,
    CheckCircle,
    Coins,
    RotateCcw,
    TicketPercent,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';

interface Settings {
    point_rupiah_per_point: number;
    point_base: 'subtotal' | 'grand_total';
    point_promo_multiplier: number;
    point_promo_twin_date: boolean;
    point_promo_payday: boolean;
    point_promo_payday_from: number;
    point_promo_custom: boolean;
    point_promo_custom_from: string;
    point_promo_custom_to: string;
    point_reset_enabled: boolean;
    point_reset_date: string;
    point_reset_interval_months: number;
    point_checkin_enabled: boolean;
    point_checkin_day_points: number[];
    point_roles: string[];
}

const props = defineProps<{ settings: Settings; roles: string[] }>();

const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);

const form = useForm({
    point_rupiah_per_point: props.settings.point_rupiah_per_point,
    point_base: props.settings.point_base,
    point_promo_multiplier: props.settings.point_promo_multiplier,
    point_promo_twin_date: props.settings.point_promo_twin_date,
    point_promo_payday: props.settings.point_promo_payday,
    point_promo_payday_from: props.settings.point_promo_payday_from,
    point_promo_custom: props.settings.point_promo_custom,
    point_promo_custom_from: props.settings.point_promo_custom_from,
    point_promo_custom_to: props.settings.point_promo_custom_to,
    point_reset_enabled: props.settings.point_reset_enabled,
    point_reset_date: props.settings.point_reset_date,
    point_reset_interval_months: props.settings.point_reset_interval_months,
    point_checkin_enabled: props.settings.point_checkin_enabled,
    point_checkin_day_points: [...props.settings.point_checkin_day_points],
    point_roles: [...props.settings.point_roles],
});

const checkinWeek = computed(() =>
    form.point_checkin_day_points.reduce((sum, p) => sum + (Number(p) || 0), 0),
);
// Error per kolom datang sebagai point_checkin_day_points.0 sampai .6; cukup tampilkan yang pertama.
const checkinDayError = computed(
    () => Object.entries(form.errors).find(([k]) => k.startsWith('point_checkin_day_points'))?.[1],
);

const RESET_INTERVALS = [
    { value: 1, label: 'Setiap bulan' },
    { value: 3, label: 'Setiap 3 bulan' },
    { value: 6, label: 'Setiap 6 bulan' },
    { value: 12, label: 'Setiap tahun' },
    { value: 24, label: 'Setiap 2 tahun' },
];
const resetDateLabel = computed(() =>
    form.point_reset_date
        ? new Date(form.point_reset_date + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' })
        : '',
);
const tomorrow = new Date(Date.now() + 86_400_000).toISOString().slice(0, 10);

const rp = (n: number) => 'Rp' + (Number(n) || 0).toLocaleString('id-ID');

// Contoh hitungan supaya admin langsung tahu efek angka yang diisi.
const EXAMPLE_SPEND = 1_000_000;
const examplePoints = computed(() =>
    Math.floor(EXAMPLE_SPEND / Math.max(1, form.point_rupiah_per_point || 1)),
);
const promoActive = computed(
    () => form.point_promo_twin_date || form.point_promo_payday || form.point_promo_custom,
);

const submit = () => form.put(route('admin-settings.promo.update'), { preserveScroll: true });
</script>

<template>
    <AppLayout>
        <Head title="Promo & Poin" />

        <div class="flex flex-1 flex-col gap-6 p-4 sm:p-6">
            <div>
                <h1
                    class="flex items-center gap-2 text-2xl font-bold text-gray-900"
                >
                    <TicketPercent class="h-6 w-6 text-primary" /> Promo & Poin
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Atur poin belanja, promo poin di hari spesial, check-in harian, dan reset poin.
                </p>
            </div>

            <div
                v-if="flash?.success"
                role="status"
                class="flex max-w-2xl items-center gap-2 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-700"
            >
                <CheckCircle class="h-4 w-4 flex-shrink-0" />
                {{ flash.success }}
            </div>

            <form @submit.prevent="submit" class="max-w-2xl space-y-6">
                <!-- Siapa yang dapat poin -->
                <section
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6"
                >
                    <div class="space-y-1">
                        <h2 class="flex items-center gap-2 font-bold text-gray-800">
                            <Users class="h-4 w-4" /> Penerima Poin
                        </h2>
                        <p class="text-xs text-gray-500">
                            Hanya role yang dicentang yang dapat poin belanja, bisa check-in, membuka Poin Saya,
                            dan menukar hadiah.
                        </p>
                    </div>
                    <fieldset class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <legend class="sr-only">Role penerima poin</legend>
                        <label
                            v-for="role in roles"
                            :key="role"
                            class="flex cursor-pointer items-center gap-2.5 text-sm"
                        >
                            <input
                                v-model="form.point_roles"
                                type="checkbox"
                                :value="role"
                                class="h-4 w-4 accent-primary"
                            />
                            <span>{{ role }}</span>
                        </label>
                    </fieldset>
                    <p v-if="form.errors.point_roles" class="text-xs text-red-600">{{ form.errors.point_roles }}</p>
                    <p v-if="!form.point_roles.length" class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        Tidak ada role yang dipilih, jadi tidak ada yang dapat poin. Saldo yang sudah ada tetap tersimpan.
                    </p>
                </section>

                <!-- Poin belanja -->
                <section
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6"
                >
                    <h2 class="flex items-center gap-2 font-bold text-gray-800">
                        <Coins class="h-4 w-4" /> Poin Belanja
                    </h2>

                    <div class="space-y-1.5">
                        <Label for="point_rupiah_per_point"
                            >Belanja per 1 poin</Label
                        >
                        <div class="flex max-w-xs items-center gap-2">
                            <span class="text-sm text-gray-500">Rp</span>
                            <Input
                                id="point_rupiah_per_point"
                                v-model.number="form.point_rupiah_per_point"
                                type="number"
                                min="1"
                            />
                        </div>
                        <p class="text-xs text-gray-500">
                            Contoh: belanja {{ rp(EXAMPLE_SPEND) }} dapat
                            <strong class="text-gray-700"
                                >{{ examplePoints.toLocaleString('id-ID') }}
                                poin</strong
                            >.
                        </p>
                        <p
                            v-if="form.errors.point_rupiah_per_point"
                            class="text-xs text-red-600"
                        >
                            {{ form.errors.point_rupiah_per_point }}
                        </p>
                    </div>

                    <fieldset class="space-y-2">
                        <legend class="text-sm font-medium text-gray-900">
                            Poin dihitung dari
                        </legend>
                        <label
                            class="flex cursor-pointer items-start gap-2.5 text-sm"
                        >
                            <input
                                v-model="form.point_base"
                                type="radio"
                                value="subtotal"
                                class="mt-0.5 h-4 w-4 accent-primary"
                            />
                            <span>
                                Harga produk setelah diskon voucher
                                <span class="block text-xs text-gray-500"
                                    >Ongkir dan biaya layanan tidak menghasilkan
                                    poin.</span
                                >
                            </span>
                        </label>
                        <label
                            class="flex cursor-pointer items-start gap-2.5 text-sm"
                        >
                            <input
                                v-model="form.point_base"
                                type="radio"
                                value="grand_total"
                                class="mt-0.5 h-4 w-4 accent-primary"
                            />
                            <span>
                                Total bayar
                                <span class="block text-xs text-gray-500"
                                    >Termasuk ongkir dan biaya layanan.</span
                                >
                            </span>
                        </label>
                    </fieldset>

                    <p class="text-xs text-gray-500">
                        Poin masuk saat pesanan selesai, hanya untuk pembeli
                        yang login.
                    </p>
                </section>

                <!-- Promo poin -->
                <section
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6"
                >
                    <div class="space-y-1">
                        <h2
                            class="flex items-center gap-2 font-bold text-gray-800"
                        >
                            <CalendarDays class="h-4 w-4" /> Promo Poin Hari
                            Spesial
                        </h2>
                        <p class="text-xs text-gray-500">
                            Dihitung dari tanggal pesanan dibuat. Kalau dua
                            promo jatuh di hari yang sama, pengali tidak
                            ditumpuk.
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="point_promo_multiplier"
                            >Pengali poin saat promo</Label
                        >
                        <div class="flex max-w-[10rem] items-center gap-2">
                            <Input
                                id="point_promo_multiplier"
                                v-model.number="form.point_promo_multiplier"
                                type="number"
                                min="1"
                                max="100"
                            />
                            <span class="text-sm text-gray-500">x</span>
                        </div>
                        <p
                            v-if="form.errors.point_promo_multiplier"
                            class="text-xs text-red-600"
                        >
                            {{ form.errors.point_promo_multiplier }}
                        </p>
                    </div>

                    <label
                        class="flex cursor-pointer items-start gap-2.5 text-sm"
                    >
                        <input
                            v-model="form.point_promo_twin_date"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 accent-primary"
                        />
                        <span>
                            Tanggal kembar
                            <span class="block text-xs text-gray-500"
                                >1/1, 2/2, sampai 12/12.</span
                            >
                        </span>
                    </label>

                    <div class="space-y-2">
                        <label
                            class="flex cursor-pointer items-start gap-2.5 text-sm"
                        >
                            <input
                                v-model="form.point_promo_payday"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 accent-primary"
                            />
                            <span>
                                Gajian
                                <span class="block text-xs text-gray-500"
                                    >Dari tanggal di bawah sampai akhir
                                    bulan.</span
                                >
                            </span>
                        </label>
                        <div class="flex items-center gap-2 pl-6">
                            <Label
                                for="point_promo_payday_from"
                                class="text-sm font-normal text-gray-700"
                                >Mulai tanggal</Label
                            >
                            <Input
                                id="point_promo_payday_from"
                                v-model.number="form.point_promo_payday_from"
                                type="number"
                                min="1"
                                max="31"
                                class="w-20"
                                :disabled="!form.point_promo_payday"
                            />
                        </div>
                        <p
                            v-if="form.errors.point_promo_payday_from"
                            class="pl-6 text-xs text-red-600"
                        >
                            {{ form.errors.point_promo_payday_from }}
                        </p>
                    </div>

                    <div class="space-y-2">
                        <label
                            class="flex cursor-pointer items-start gap-2.5 text-sm"
                        >
                            <input
                                v-model="form.point_promo_custom"
                                type="checkbox"
                                class="mt-0.5 h-4 w-4 accent-primary"
                            />
                            <span>
                                Periode khusus
                                <span class="block text-xs text-gray-500"
                                    >Pilih sendiri tanggal mulai dan akhirnya,
                                    misalnya untuk ulang tahun toko atau
                                    Harbolnas. Tanggal akhir ikut dihitung.</span
                                >
                            </span>
                        </label>
                        <!-- fieldset menonaktifkan tombol DatePicker sekaligus, karena komponennya tidak punya prop disabled. -->
                        <fieldset
                            class="grid gap-3 pl-6 sm:max-w-md sm:grid-cols-2"
                            :disabled="!form.point_promo_custom"
                        >
                            <label class="space-y-1">
                                <span class="block text-sm text-gray-700">Mulai</span>
                                <DatePicker v-model="form.point_promo_custom_from" />
                                <p
                                    v-if="form.errors.point_promo_custom_from"
                                    class="text-xs text-red-600"
                                >
                                    {{ form.errors.point_promo_custom_from }}
                                </p>
                            </label>
                            <label class="space-y-1">
                                <span class="block text-sm text-gray-700">Sampai</span>
                                <DatePicker
                                    v-model="form.point_promo_custom_to"
                                    :min-value="form.point_promo_custom_from"
                                />
                                <p
                                    v-if="form.errors.point_promo_custom_to"
                                    class="text-xs text-red-600"
                                >
                                    {{ form.errors.point_promo_custom_to }}
                                </p>
                            </label>
                        </fieldset>
                    </div>

                    <p
                        class="rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-700"
                    >
                        <template v-if="promoActive">
                            Di hari promo, belanja {{ rp(EXAMPLE_SPEND) }} dapat
                            <strong
                                >{{
                                    (
                                        examplePoints *
                                        Math.max(1, form.point_promo_multiplier || 1)
                                    ).toLocaleString('id-ID')
                                }}
                                poin</strong
                            >.
                        </template>
                        <template v-else>
                            Semua promo nonaktif. Poin dihitung normal setiap
                            hari.
                        </template>
                    </p>
                </section>

                <!-- Check-in harian -->
                <section
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6"
                >
                    <div class="space-y-1">
                        <h2 class="flex items-center gap-2 font-bold text-gray-800">
                            <CalendarCheck class="h-4 w-4" /> Check-in Harian
                        </h2>
                        <p class="text-xs text-gray-500">
                            Member check-in sekali sehari dari popup di toko atau dari halaman Poin Saya. Poin
                            mengikuti hari ke berapa berturut-turut. Setelah hari 7, hitungan mulai lagi dari hari 1.
                        </p>
                    </div>

                    <label class="flex cursor-pointer items-start gap-2.5 text-sm">
                        <input
                            v-model="form.point_checkin_enabled"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 accent-primary"
                        />
                        <span>Aktifkan check-in harian</span>
                    </label>

                    <fieldset class="space-y-2 pl-6" :disabled="!form.point_checkin_enabled">
                        <legend class="text-sm font-medium">Poin per hari berturut-turut</legend>
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-7">
                            <div v-for="(_, i) in form.point_checkin_day_points" :key="i" class="space-y-1">
                                <Label :for="`checkin_day_${i}`" class="text-xs font-normal text-gray-600">
                                    Hari {{ i + 1 }}
                                </Label>
                                <Input
                                    :id="`checkin_day_${i}`"
                                    v-model.number="form.point_checkin_day_points[i]"
                                    type="number"
                                    min="0"
                                    max="10000"
                                    class="px-2 tabular-nums"
                                />
                            </div>
                        </div>
                        <p v-if="checkinDayError" class="text-xs text-red-600">{{ checkinDayError }}</p>
                    </fieldset>

                    <p class="rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-700">
                        <template v-if="form.point_checkin_enabled">
                            Member yang check-in 7 hari penuh mendapat <strong>{{ checkinWeek.toLocaleString('id-ID') }} poin</strong>.
                            Perubahan berlaku mulai check-in berikutnya; poin yang sudah masuk tidak berubah.
                        </template>
                        <template v-else>Check-in nonaktif. Tombolnya tidak tampil ke member.</template>
                    </p>
                </section>

                <!-- Reset poin -->
                <section
                    class="space-y-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6"
                >
                    <div class="space-y-1">
                        <h2 class="flex items-center gap-2 font-bold text-gray-800">
                            <RotateCcw class="h-4 w-4" /> Reset Poin Berkala
                        </h2>
                        <p class="text-xs text-gray-500">
                            Di tanggal reset, saldo poin semua member jadi 0. Riwayatnya tetap tersimpan
                            dan member melihat baris "Poin direset" di halaman Poin Saya.
                        </p>
                    </div>

                    <label class="flex cursor-pointer items-start gap-2.5 text-sm">
                        <input
                            v-model="form.point_reset_enabled"
                            type="checkbox"
                            class="mt-0.5 h-4 w-4 accent-primary"
                        />
                        <span>
                            Aktifkan reset poin
                            <span class="block text-xs text-gray-500"
                                >Tanggal reset tampil ke member supaya mereka sempat menukar poin.</span
                            >
                        </span>
                    </label>

                    <div class="grid gap-4 pl-6 sm:grid-cols-2">
                        <fieldset :disabled="!form.point_reset_enabled">
                            <label class="space-y-1.5">
                                <span class="block text-sm font-medium">Tanggal reset berikutnya</span>
                                <DatePicker v-model="form.point_reset_date" :min-value="tomorrow" />
                            </label>
                            <p v-if="form.errors.point_reset_date" class="text-xs text-red-600">
                                {{ form.errors.point_reset_date }}
                            </p>
                        </fieldset>
                        <div class="space-y-1.5">
                            <Label for="point_reset_interval_months">Lalu diulang</Label>
                            <select
                                id="point_reset_interval_months"
                                v-model.number="form.point_reset_interval_months"
                                :disabled="!form.point_reset_enabled"
                                class="h-9 w-full rounded-md border border-input bg-white px-3 text-sm disabled:opacity-50"
                            >
                                <option v-for="o in RESET_INTERVALS" :key="o.value" :value="o.value">
                                    {{ o.label }}
                                </option>
                            </select>
                            <p v-if="form.errors.point_reset_interval_months" class="text-xs text-red-600">
                                {{ form.errors.point_reset_interval_months }}
                            </p>
                        </div>
                    </div>

                    <p class="rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-700">
                        <template v-if="form.point_reset_enabled && resetDateLabel">
                            Reset berikutnya <strong>{{ resetDateLabel }}</strong> pukul 00.05 WIB, lalu
                            {{ RESET_INTERVALS.find((o) => o.value === form.point_reset_interval_months)?.label.toLowerCase() }}.
                        </template>
                        <template v-else>Reset nonaktif. Poin member tidak pernah hangus.</template>
                    </p>
                </section>

                <div class="flex items-center gap-4">
                    <Button type="submit" :disabled="form.processing" size="lg">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Setelan' }}
                    </Button>
                    <p
                        v-if="form.hasErrors"
                        role="alert"
                        class="text-sm text-red-600"
                    >
                        Ada isian yang belum benar. Periksa kolom bertanda
                        merah.
                    </p>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
