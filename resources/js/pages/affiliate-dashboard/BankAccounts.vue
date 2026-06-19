<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Badge } from '@/components/ui/badge';
import { Plus, Pencil, Trash2, Star } from 'lucide-vue-next';

interface BankAccount {
    id: string; bank_name: string; bank_custom_name: string | null;
    display_name: string; bank_account_number: string; bank_account_name: string; is_default: boolean;
}

const props = defineProps<{ accounts: BankAccount[] }>();
const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });

const BANKS = ['BCA', 'Mandiri', 'BNI', 'Dana', 'OVO', 'Lainnya'];

const showForm = ref(false);
const editId   = ref<string | null>(null);

const form = useForm({
    bank_name:           '',
    bank_custom_name:    '',
    bank_account_number: '',
    bank_account_name:   '',
});

function openAdd() {
    editId.value = null;
    form.reset();
    showForm.value = true;
}

function openEdit(a: BankAccount) {
    editId.value = a.id;
    form.bank_name           = a.bank_name;
    form.bank_custom_name    = a.bank_custom_name ?? '';
    form.bank_account_number = a.bank_account_number;
    form.bank_account_name   = a.bank_account_name;
    showForm.value = true;
}

function closeForm() { showForm.value = false; editId.value = null; form.reset(); form.clearErrors(); }

function submit() {
    if (editId.value) {
        form.put(route('affiliate-dashboard.bank-accounts.update', editId.value), { onSuccess: closeForm });
    } else {
        form.post(route('affiliate-dashboard.bank-accounts.store'), { onSuccess: closeForm });
    }
}

const destroy = (id: string) => {
    if (confirm('Hapus rekening ini?')) router.delete(route('affiliate-dashboard.bank-accounts.destroy', id));
};
const setDefault = (id: string) => router.patch(route('affiliate-dashboard.bank-accounts.set-default', id));

const breadcrumbs = [
    { title: 'Dashboard Affiliate', href: route('affiliate-dashboard.index') },
    { title: 'Rekening & Dompet' },
];
</script>

<template>
    <Head title="Rekening & Dompet" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6 max-w-2xl">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Rekening & Dompet</h1>
                    <p class="text-sm text-muted-foreground mt-1">Kelola rekening untuk pencairan komisi.</p>
                </div>
                <Button @click="openAdd" class="gap-1.5"><Plus class="h-4 w-4" />Tambah</Button>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ flash.success }}</div>

            <!-- Form tambah/edit -->
            <form v-if="showForm" @submit.prevent="submit" class="rounded-xl border bg-card p-5 flex flex-col gap-4">
                <h2 class="font-semibold border-b pb-2">{{ editId ? 'Edit Rekening' : 'Tambah Rekening' }}</h2>

                <div class="flex flex-col gap-1.5">
                    <Label>Bank / Dompet</Label>
                    <select v-model="form.bank_name" class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                        <option value="" disabled>Pilih bank...</option>
                        <option v-for="b in BANKS" :key="b" :value="b">{{ b }}</option>
                    </select>
                    <p v-if="form.errors.bank_name" class="text-xs text-red-500">{{ form.errors.bank_name }}</p>
                </div>

                <div v-if="form.bank_name === 'Lainnya'" class="flex flex-col gap-1.5">
                    <Label>Nama Bank Lainnya</Label>
                    <Input v-model="form.bank_custom_name" placeholder="Contoh: SeaBank, Jenius..." />
                    <p v-if="form.errors.bank_custom_name" class="text-xs text-red-500">{{ form.errors.bank_custom_name }}</p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label>Nomor Rekening / Nomor HP</Label>
                    <Input v-model="form.bank_account_number" placeholder="1234567890" />
                    <p v-if="form.errors.bank_account_number" class="text-xs text-red-500">{{ form.errors.bank_account_number }}</p>
                </div>

                <div class="flex flex-col gap-1.5">
                    <Label>Nama Pemilik</Label>
                    <Input v-model="form.bank_account_name" placeholder="Nama sesuai buku tabungan / akun e-wallet" />
                    <p v-if="form.errors.bank_account_name" class="text-xs text-red-500">{{ form.errors.bank_account_name }}</p>
                </div>

                <div class="flex gap-2 pt-1">
                    <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Menyimpan...' : 'Simpan' }}</Button>
                    <Button type="button" variant="ghost" @click="closeForm">Batal</Button>
                </div>
            </form>

            <!-- Daftar rekening -->
            <div v-if="accounts.length" class="flex flex-col gap-3">
                <div v-for="a in accounts" :key="a.id"
                    class="rounded-xl border bg-card p-4 flex items-center gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold">{{ a.display_name }}</span>
                            <Badge v-if="a.is_default" variant="outline" class="text-xs text-green-600 border-green-300">Utama</Badge>
                        </div>
                        <p class="text-sm text-muted-foreground mt-0.5">{{ a.bank_account_number }} &mdash; {{ a.bank_account_name }}</p>
                    </div>
                    <div class="flex items-center gap-1 shrink-0">
                        <Button v-if="!a.is_default" variant="ghost" size="icon" @click="setDefault(a.id)" title="Jadikan utama">
                            <Star class="h-4 w-4" />
                        </Button>
                        <Button variant="ghost" size="icon" @click="openEdit(a)">
                            <Pencil class="h-4 w-4" />
                        </Button>
                        <Button variant="ghost" size="icon" class="text-red-500 hover:text-red-600" @click="destroy(a.id)">
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                </div>
            </div>

            <div v-else-if="!showForm" class="rounded-xl border bg-card p-8 text-center text-sm text-muted-foreground">
                Belum ada rekening tersimpan. Tambahkan rekening untuk bisa mengajukan penarikan.
            </div>
        </div>
    </AppLayout>
</template>
