<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { ArrowLeft } from 'lucide-vue-next';

interface Withdrawal {
    id: string; amount: number;
    bank_name: string; bank_account_number: string; bank_account_name: string;
    status: string; admin_note: string | null; paid_at: string | null; created_at: string;
    affiliate: { id: string; name: string; email: string; referral_code: string };
}

const props = defineProps<{ withdrawal: Withdrawal }>();
const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });

const showRejectForm = ref(false);
const rejectForm = useForm({ admin_note: '' });

const approve  = () => router.patch(route('affiliate-withdrawals.approve', props.withdrawal.id));
const markPaid = () => router.patch(route('affiliate-withdrawals.mark-paid', props.withdrawal.id));
const submitReject = () => {
    rejectForm.patch(route('affiliate-withdrawals.reject', props.withdrawal.id), {
        onSuccess: () => { showRejectForm.value = false; rejectForm.reset(); },
    });
};

const statusBadge = (s: string) => ({ pending: 'secondary', approved: 'default', rejected: 'destructive', paid: 'default' }[s] as any ?? 'secondary');
const fmt = (n: number) => 'Rp ' + n.toLocaleString('id-ID');

const breadcrumbs = [
    { title: 'Affiliate' },
    { title: 'Penarikan', href: route('affiliate-withdrawals.index') },
    { title: props.withdrawal.affiliate.name },
];
</script>

<template>
    <Head :title="`Penarikan — ${withdrawal.affiliate.name}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6 max-w-3xl">
            <!-- Header -->
            <div class="flex items-center gap-3">
                <Link :href="route('affiliate-withdrawals.index')">
                    <Button variant="ghost" size="sm"><ArrowLeft class="h-4 w-4 mr-1" />Kembali</Button>
                </Link>
                <div class="flex-1">
                    <h1 class="text-2xl font-bold">Detail Penarikan</h1>
                    <p class="text-sm text-muted-foreground">{{ withdrawal.created_at }}</p>
                </div>
                <Badge :variant="statusBadge(withdrawal.status)" class="capitalize text-sm px-3 py-1">
                    {{ withdrawal.status }}
                </Badge>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ flash.success }}</div>
            <div v-if="(page.props as any).errors?.general" class="rounded-lg bg-red-50 border border-red-200 text-red-600 text-sm px-4 py-3">{{ (page.props as any).errors.general }}</div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Affiliate Info -->
                <div class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                    <h2 class="font-semibold">Informasi Affiliate</h2>
                    <div class="text-sm space-y-2">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Nama</span>
                            <Link :href="route('affiliates.show', withdrawal.affiliate.id)" class="font-medium hover:underline">
                                {{ withdrawal.affiliate.name }}
                            </Link>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Email</span>
                            <span>{{ withdrawal.affiliate.email }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Kode Referral</span>
                            <span class="font-mono font-medium">{{ withdrawal.affiliate.referral_code }}</span>
                        </div>
                    </div>
                </div>

                <!-- Withdrawal Detail -->
                <div class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                    <h2 class="font-semibold">Detail Penarikan</h2>
                    <div class="text-sm space-y-2">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Jumlah</span>
                            <span class="font-bold text-xl text-green-600">{{ fmt(withdrawal.amount) }}</span>
                        </div>
                        <div class="flex justify-between border-t pt-2">
                            <span class="text-muted-foreground">Bank</span>
                            <span class="font-medium">{{ withdrawal.bank_name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">No. Rekening</span>
                            <span class="font-mono">{{ withdrawal.bank_account_number }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">A/N</span>
                            <span>{{ withdrawal.bank_account_name }}</span>
                        </div>
                        <div v-if="withdrawal.paid_at" class="flex justify-between border-t pt-2">
                            <span class="text-muted-foreground">Dibayar pada</span>
                            <span class="font-medium text-green-600">{{ withdrawal.paid_at }}</span>
                        </div>
                        <div v-if="withdrawal.admin_note" class="border-t pt-2">
                            <p class="text-muted-foreground mb-1">Catatan Admin</p>
                            <p class="bg-muted rounded p-2 text-xs">{{ withdrawal.admin_note }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div v-if="withdrawal.status === 'pending' || withdrawal.status === 'approved'" class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                <h2 class="font-semibold">Aksi</h2>

                <div v-if="!showRejectForm" class="flex gap-2 flex-wrap">
                    <Button v-if="withdrawal.status === 'pending'" @click="approve">Setujui Penarikan</Button>
                    <Button v-if="withdrawal.status === 'approved'" @click="markPaid">Tandai Sudah Dibayar</Button>
                    <Button v-if="withdrawal.status === 'pending'" variant="outline" @click="showRejectForm = true" class="text-red-600 border-red-300 hover:bg-red-50">
                        Tolak
                    </Button>
                </div>

                <form v-if="showRejectForm && withdrawal.status === 'pending'" @submit.prevent="submitReject" class="flex flex-col gap-3">
                    <div>
                        <Label>Alasan Penolakan</Label>
                        <Textarea v-model="rejectForm.admin_note" rows="3" placeholder="Jelaskan alasan penolakan..." class="mt-1" />
                        <p v-if="rejectForm.errors.admin_note" class="text-xs text-red-500 mt-1">{{ rejectForm.errors.admin_note }}</p>
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" variant="destructive" :disabled="rejectForm.processing">Tolak Penarikan</Button>
                        <Button type="button" variant="ghost" @click="showRejectForm = false">Batal</Button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
