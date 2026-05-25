<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { computed } from 'vue'
import { CreditCard, Plus, Trash2, CheckCircle } from 'lucide-vue-next'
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
}

const props = defineProps<{
    settings: Settings
}>()

const page = usePage()
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string })

const form = useForm({
    bank_accounts: (props.settings.bank_accounts ?? []) as BankAccount[],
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
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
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

                <!-- Save -->
                <Button type="submit" :disabled="form.processing">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Pengaturan' }}
                </Button>
            </form>
        </div>
    </AppLayout>
</template>
