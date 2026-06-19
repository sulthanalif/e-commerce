<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import ComboBox from '@/components/ui/combo-box/ComboBox.vue';
import { Users, Tag, Trash2 } from 'lucide-vue-next';

interface Settings {
    affiliate_enabled: boolean;
    affiliate_commission_rate: number;
    affiliate_min_withdrawal: number;
    affiliate_cookie_days: number;
    affiliate_cookie_reset_after_order: boolean;
}
interface SkuRate { sku_code: string; commission_rate: number }
interface Option  { value: string; label: string }

const props = defineProps<{
    settings: Settings;
    skuRates: SkuRate[];
    skuOptions: Option[];
}>();

const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });

const toInput = (n: number | string) => String(parseFloat(String(n)));

// --- Global settings ---
const form = useForm({
    affiliate_enabled:         props.settings.affiliate_enabled,
    affiliate_commission_rate: props.settings.affiliate_commission_rate,
    affiliate_min_withdrawal:  props.settings.affiliate_min_withdrawal,
    affiliate_cookie_days:              props.settings.affiliate_cookie_days,
    affiliate_cookie_reset_after_order: props.settings.affiliate_cookie_reset_after_order,
});
const submit = () => form.put(route('admin-settings.affiliate.update'), { preserveScroll: true });

// --- Per-SKU rows ---
interface SkuRow { sku_code: string; label: string; rate: string; persisted: boolean }
const skuRows    = ref<SkuRow[]>([]);
const selectedSku = ref<string | null>(null);

watch(() => props.skuRates, rates => {
    const savedCodes = new Set(rates.map(r => r.sku_code));
    const pending    = skuRows.value.filter(r => !r.persisted && !savedCodes.has(r.sku_code));
    skuRows.value = [
        ...rates.map(r => ({
            sku_code:  r.sku_code,
            label:     props.skuOptions.find(o => o.value === r.sku_code)?.label ?? r.sku_code,
            rate:      toInput(r.commission_rate),
            persisted: true,
        })),
        ...pending,
    ];
}, { immediate: true });

const skuOptionsFiltered = computed(() =>
    props.skuOptions.filter(o => !skuRows.value.some(r => r.sku_code === o.value))
);

const addSkuRow = () => {
    if (!selectedSku.value) return;
    const opt = props.skuOptions.find(o => o.value === selectedSku.value);
    skuRows.value.push({ sku_code: selectedSku.value, label: opt?.label ?? selectedSku.value, rate: '', persisted: false });
    selectedSku.value = null;
};

const saveAllSkus = () => {
    const rates = skuRows.value
        .filter(r => r.rate !== '')
        .map(r => ({ sku_code: r.sku_code, commission_rate: r.rate }));
    if (!rates.length) return;
    router.post(route('admin-settings.affiliate.sku-rates.bulk'), { rates }, { preserveScroll: true });
};

const deleteSkuRow = (row: SkuRow) => {
    if (row.persisted) {
        router.delete(route('admin-settings.affiliate.sku-rates.destroy', row.sku_code), { preserveScroll: true });
    } else {
        skuRows.value = skuRows.value.filter(r => r.sku_code !== row.sku_code);
    }
};

const breadcrumbs = [
    { title: 'Setelan', href: route('admin-settings.profile.index') },
    { title: 'Setelan Affiliate', href: route('admin-settings.affiliate.index') },
];
</script>

<template>
    <Head title="Setelan Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">

            <div>
                <h1 class="text-2xl font-bold tracking-tight">Setelan Affiliate</h1>
                <p class="text-sm text-muted-foreground mt-1">Konfigurasi program affiliate toko.</p>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ flash.success }}</div>
            <div v-if="flash.error" class="rounded-lg bg-red-50 border border-red-200 text-red-600 text-sm px-4 py-3">{{ flash.error }}</div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">

                <!-- Kiri: Global Settings -->
                <form @submit.prevent="submit" class="rounded-xl border bg-card p-6 flex flex-col gap-5">
                    <div class="flex items-center gap-3 pb-2 border-b">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                            <Users class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <p class="font-semibold text-sm">Program Affiliate</p>
                            <p class="text-xs text-muted-foreground">Konfigurasi komisi dan aturan program affiliate</p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <div>
                            <Label class="font-medium">Program Aktif</Label>
                            <p class="text-xs text-muted-foreground">Aktifkan/nonaktifkan pendaftaran affiliate baru</p>
                        </div>
                        <div class="relative inline-flex h-5 w-9 items-center">
                            <input id="affiliate_enabled" type="checkbox" v-model="form.affiliate_enabled"
                                class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary" />
                            <span class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"></span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="commission_rate">Komisi Global (%)</Label>
                        <p class="text-xs text-muted-foreground">Digunakan jika affiliate tidak punya komisi khusus dan SKU tidak ada di list</p>
                        <Input id="commission_rate" type="number" step="0.1" min="0" max="100" v-model="form.affiliate_commission_rate" />
                        <p v-if="form.errors.affiliate_commission_rate" class="text-xs text-red-500">{{ form.errors.affiliate_commission_rate }}</p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="min_withdrawal">Minimum Penarikan (Rp)</Label>
                        <Input id="min_withdrawal" type="number" min="0" v-model="form.affiliate_min_withdrawal" />
                        <p v-if="form.errors.affiliate_min_withdrawal" class="text-xs text-red-500">{{ form.errors.affiliate_min_withdrawal }}</p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="cookie_days">Durasi Cookie Referral (hari)</Label>
                        <p class="text-xs text-muted-foreground">Berapa lama link referral berlaku sejak diklik</p>
                        <Input id="cookie_days" type="number" min="1" max="365" v-model="form.affiliate_cookie_days" />
                        <p v-if="form.errors.affiliate_cookie_days" class="text-xs text-red-500">{{ form.errors.affiliate_cookie_days }}</p>
                    </div>

                    <div class="flex items-start gap-3">
                        <input id="cookie_reset" type="checkbox" v-model="form.affiliate_cookie_reset_after_order"
                            class="mt-0.5 h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary" />
                        <div class="flex flex-col gap-0.5">
                            <Label for="cookie_reset" class="cursor-pointer">Reset cookie setelah checkout</Label>
                            <p class="text-xs text-muted-foreground">
                                Jika aktif, cookie referral dihapus setelah pembeli checkout — affiliate hanya dapat kredit untuk satu order per klik link.
                                Jika nonaktif, cookie tetap aktif sampai habis masa berlakunya atau pembeli mengklik link referral lain.
                            </p>
                        </div>
                    </div>

                    <Button type="submit" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Setelan' }}
                    </Button>
                </form>

                <!-- Kanan: Global Per-SKU Rates -->
                <div class="rounded-xl border bg-card p-6 flex flex-col gap-5">
                    <div class="flex items-center gap-3 pb-2 border-b">
                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10">
                            <Tag class="h-5 w-5 text-primary" />
                        </div>
                        <div>
                            <p class="font-semibold text-sm">Komisi per SKU (Global)</p>
                            <p class="text-xs text-muted-foreground">Berlaku untuk affiliate tanpa komisi khusus. SKU tidak ada di sini → pakai komisi global.</p>
                        </div>
                    </div>

                    <div class="flex gap-2 items-center">
                        <div class="flex-1 min-w-0">
                            <ComboBox
                                v-model="selectedSku"
                                :options="skuOptionsFiltered"
                                placeholder="Pilih SKU..."
                                search-placeholder="Ketik SKU atau nama produk..."
                                empty-text="SKU tidak ditemukan / sudah ditambahkan"
                            />
                        </div>
                        <Button @click="addSkuRow" :disabled="!selectedSku" class="shrink-0">Tambah</Button>
                    </div>

                    <div v-if="skuRows.length" class="rounded-lg border overflow-hidden">
                        <table class="w-full text-sm">
                            <thead class="bg-muted/50">
                                <tr>
                                    <th class="text-left px-4 py-2.5 font-medium">SKU / Produk</th>
                                    <th class="px-3 py-2.5 font-medium w-32">Rate (%)</th>
                                    <th class="px-3 py-2.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in skuRows" :key="row.sku_code" class="border-t">
                                    <td class="px-4 py-2">
                                        <p class="font-mono text-xs font-medium">{{ row.sku_code }}</p>
                                        <p v-if="row.label !== row.sku_code" class="text-xs text-muted-foreground truncate max-w-[180px]">{{ row.label.split('—')[1]?.trim() }}</p>
                                    </td>
                                    <td class="px-3 py-2">
                                        <Input v-model="row.rate" type="number" step="0.1" min="0" max="100" placeholder="0–100" class="h-8 text-sm" />
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <button @click="deleteSkuRow(row)" class="p-1.5 rounded text-red-400 hover:bg-red-50 hover:text-red-600">
                                            <Trash2 class="h-3.5 w-3.5" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-sm text-muted-foreground text-center py-2">Belum ada rate per SKU global</p>

                    <Button v-if="skuRows.length" @click="saveAllSkus"
                        :disabled="!skuRows.some(r => r.rate !== '')"
                        class="w-full">
                        Simpan Rate SKU
                    </Button>
                </div>

            </div>
        </div>
    </AppLayout>
</template>
