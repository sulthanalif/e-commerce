<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    CheckCircle,
    Coins,
    TicketPercent,
} from 'lucide-vue-next';
import { computed } from 'vue';

interface Settings {
    point_rupiah_per_point: number;
    point_base: 'subtotal' | 'grand_total';
    point_promo_multiplier: number;
    point_promo_twin_date: boolean;
    point_promo_payday: boolean;
    point_promo_payday_from: number;
}

const props = defineProps<{ settings: Settings }>();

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
});

const rp = (n: number) => 'Rp' + (Number(n) || 0).toLocaleString('id-ID');

// Contoh hitungan supaya admin langsung tahu efek angka yang diisi.
const EXAMPLE_SPEND = 1_000_000;
const examplePoints = computed(() =>
    Math.floor(EXAMPLE_SPEND / Math.max(1, form.point_rupiah_per_point || 1)),
);
const promoActive = computed(
    () => form.point_promo_twin_date || form.point_promo_payday,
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
                    Atur poin belanja dan promo poin di hari spesial.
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
