<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { fmt, statusBadge, statusLabel, platformLabel, safetyBadge, safetyLabel, paymentStatusLabel } from '@/composables/useClipperFormatters';

interface Submission {
    id: string; title: string; description: string | null; video_url: string;
    platform: string; status: string; safety_status: string;
    view_count: number; payment_amount: number | null; payment_status: string;
    admin_notes: string | null; created_at: string;
}
interface Paginated { data: Submission[]; current_page: number; last_page: number; total: number; links: any[] }

const props = defineProps<{
    submissions: Paginated;
    filters: { status?: string };
}>();

const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });
const showForm  = ref(false);
const statusFilter = ref(props.filters.status ?? '');

const form = useForm({
    title: '',
    description: '',
    video_url: '',
    submitted_view_count: null as number | null,
    proof_screenshot: null as File | null,
});

// ponytail: inline detection — youtube/vimeo have API fetch, others need manual proof
const needsProof = computed(() => {
    const url = form.video_url.toLowerCase();
    return url.length > 0 && !url.includes('youtube.com') && !url.includes('youtu.be') && !url.includes('vimeo.com');
});

const doFilter = () => router.get(route('affiliate-dashboard.clipper.index'), { status: statusFilter.value }, { preserveState: true, replace: true });
const submit = () => form.post(route('affiliate-dashboard.clipper.store'), {
    forceFormData: true,
    onSuccess: () => { showForm.value = false; form.reset(); },
});

const breadcrumbs = [
    { title: 'Dashboard Affiliate', href: route('affiliate-dashboard.index') },
    { title: 'Clipper' },
];
</script>

<template>
    <Head title="Clipper Submission" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-bold">Clipper</h1>
                    <p class="text-sm text-muted-foreground mt-1">Submit video clip kamu untuk mendapatkan pembayaran berdasarkan views.</p>
                </div>
                <Button @click="showForm = !showForm">
                    {{ showForm ? 'Batal' : 'Submit Clip Baru' }}
                </Button>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ flash.success }}</div>
            <div v-if="flash.error" class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ flash.error }}</div>

            <!-- Form submit -->
            <form v-if="showForm" @submit.prevent="submit" class="rounded-xl border bg-card p-5 flex flex-col gap-4">
                <h2 class="font-semibold border-b pb-2">Form Submit Clip</h2>
                <div class="flex flex-col gap-1.5">
                    <Label>Judul <span class="text-red-500">*</span></Label>
                    <Input v-model="form.title" placeholder="Judul video clip" maxlength="255" />
                    <p v-if="form.errors.title" class="text-xs text-red-500">{{ form.errors.title }}</p>
                </div>
                <div class="flex flex-col gap-1.5">
                    <Label>Deskripsi</Label>
                    <textarea v-model="form.description" rows="3" maxlength="2000"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-ring"
                        placeholder="Deskripsi singkat tentang video ini (opsional)"></textarea>
                    <p v-if="form.errors.description" class="text-xs text-red-500">{{ form.errors.description }}</p>
                </div>
                <div class="flex flex-col gap-1.5">
                    <Label>Link Video <span class="text-red-500">*</span></Label>
                    <Input v-model="form.video_url" type="url" placeholder="https://youtube.com/watch?v=..." maxlength="500" />
                    <p class="text-xs text-muted-foreground">Platform yang didukung: YouTube, TikTok, Instagram, Facebook, Vimeo.</p>
                    <p v-if="form.errors.video_url" class="text-xs text-red-500">{{ form.errors.video_url }}</p>
                </div>

                <!-- Manual proof untuk TikTok / Instagram / Facebook / dll -->
                <template v-if="needsProof">
                    <div class="rounded-md bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-700">
                        Platform ini tidak mendukung fetch views otomatis. Masukkan jumlah views saat ini dan upload screenshot sebagai bukti.
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label>Jumlah Views Saat Ini <span class="text-red-500">*</span></Label>
                        <Input v-model.number="form.submitted_view_count" type="number" min="0" placeholder="Contoh: 50000" />
                        <p v-if="form.errors.submitted_view_count" class="text-xs text-red-500">{{ form.errors.submitted_view_count }}</p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label>Screenshot Bukti Views <span class="text-red-500">*</span></Label>
                        <input type="file" accept="image/jpeg,image/png,image/jpg,image/webp"
                            class="text-sm file:mr-3 file:rounded file:border-0 file:bg-muted file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-muted/80"
                            @change="form.proof_screenshot = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                        <p class="text-xs text-muted-foreground">Screenshot halaman video yang menampilkan jumlah views. Maks 5MB.</p>
                        <p v-if="form.errors.proof_screenshot" class="text-xs text-red-500">{{ form.errors.proof_screenshot }}</p>
                    </div>
                </template>

                <div class="flex gap-2">
                    <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Mengirim...' : 'Submit' }}</Button>
                    <Button type="button" variant="ghost" @click="showForm = false">Batal</Button>
                </div>
            </form>

            <!-- Filter -->
            <div class="flex gap-2">
                <select v-model="statusFilter" @change="doFilter" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                    <option value="flagged">Ditandai</option>
                </select>
            </div>

            <!-- Table -->
            <div class="rounded-xl border bg-card overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="border-b bg-muted/50">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium">Judul</th>
                            <th class="px-4 py-3 text-left font-medium">Platform</th>
                            <th class="px-4 py-3 text-left font-medium">Status</th>
                            <th class="px-4 py-3 text-right font-medium">Views</th>
                            <th class="px-4 py-3 text-right font-medium">Payment</th>
                            <th class="px-4 py-3 text-left font-medium">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="s in submissions.data" :key="s.id" class="border-b last:border-0 hover:bg-muted/30">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ s.title }}</div>
                                <a :href="s.video_url" target="_blank" rel="noopener noreferrer"
                                    class="text-xs text-primary underline truncate block max-w-48">{{ s.video_url }}</a>
                                <div v-if="s.admin_notes" class="text-xs text-muted-foreground mt-0.5">{{ s.admin_notes }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="capitalize">{{ platformLabel(s.platform) }}</span>
                                <div><Badge :variant="safetyBadge(s.safety_status)" class="text-xs">{{ safetyLabel(s.safety_status) }}</Badge></div>
                            </td>
                            <td class="px-4 py-3">
                                <Badge :variant="statusBadge(s.status)">{{ statusLabel(s.status) }}</Badge>
                            </td>
                            <td class="px-4 py-3 text-right">{{ s.view_count.toLocaleString('id-ID') }}</td>
                            <td class="px-4 py-3 text-right">
                                <span v-if="s.payment_amount">{{ fmt(s.payment_amount) }}</span>
                                <span v-else class="text-muted-foreground">—</span>
                                <div v-if="s.payment_amount" class="text-xs text-muted-foreground">{{ paymentStatusLabel(s.payment_status) }}</div>
                            </td>
                            <td class="px-4 py-3 text-muted-foreground">{{ s.created_at }}</td>
                        </tr>
                        <tr v-if="!submissions.data.length">
                            <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Belum ada submission clip</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="submissions.last_page > 1" class="flex gap-1">
                <template v-for="link in submissions.links" :key="link.label">
                    <a v-if="link.url" :href="link.url"
                        class="px-3 py-1 rounded text-sm border"
                        :class="link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
                        v-html="link.label" />
                    <span v-else class="px-3 py-1 rounded text-sm border text-muted-foreground" v-html="link.label" />
                </template>
            </div>
        </div>
    </AppLayout>
</template>
