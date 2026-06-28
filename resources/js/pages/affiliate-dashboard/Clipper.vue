<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { fmt, statusBadge, statusLabel, platformLabel, safetyBadge, safetyLabel, paymentStatusLabel } from '@/composables/useClipperFormatters';

interface ClipperJob {
    id: string; title: string; description: string | null; video_url: string | null;
    deadline: string; deadline_raw: string; rate_per_thousand: number; rate_is_custom: boolean;
}
interface Submission {
    id: string; title: string; description: string | null; video_url: string;
    platform: string; status: string; safety_status: string; view_count: number;
    payment_amount: number | null; payment_status: string; admin_notes: string | null;
    created_at: string; job_title: string | null;
}
interface Paginated { data: Submission[]; current_page: number; last_page: number; total: number; links: any[] }

const props = defineProps<{
    jobs: ClipperJob[];
    submissions: Paginated;
    filters: { status?: string };
    default_rate: number;
}>();

const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });

const selectedJob  = ref<ClipperJob | null>(null);
const statusFilter = ref(props.filters.status ?? '');

const form = useForm({
    clipper_job_id: '',
    title: '',
    description: '',
    video_url: '',
    submitted_view_count: null as number | null,
    proof_screenshot: null as File | null,
});

const selectJob = (j: ClipperJob) => {
    selectedJob.value      = j;
    form.clipper_job_id    = j.id;
    form.title             = '';
    form.description       = '';
    form.video_url         = '';
    form.submitted_view_count = null;
    form.proof_screenshot  = null;
};

const cancelSubmit = () => { selectedJob.value = null; form.reset(); };

// ponytail: inline detection — youtube/vimeo have API fetch, others need manual proof
const needsProof = computed(() => {
    const url = form.video_url.toLowerCase();
    return url.length > 0 && !url.includes('youtube.com') && !url.includes('youtu.be') && !url.includes('vimeo.com');
});

const isExpiringSoon = (raw: string) => {
    const days = Math.ceil((new Date(raw).getTime() - Date.now()) / 86_400_000);
    return days <= 3;
};

const submit = () => form.post(route('affiliate-dashboard.clipper.store'), {
    forceFormData: true,
    onSuccess: cancelSubmit,
});

const doFilter = () => router.get(route('affiliate-dashboard.clipper.index'), { status: statusFilter.value }, { preserveState: true, replace: true });

const breadcrumbs = [
    { title: 'Dashboard Affiliate', href: route('affiliate-dashboard.index') },
    { title: 'Clipper' },
];
</script>

<template>
    <Head title="Clipper" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <div>
                <h1 class="text-2xl font-bold">Clipper</h1>
                <p class="text-sm text-muted-foreground mt-1">Pilih job, submit link clip kamu, dan dapatkan bayaran berdasarkan views.</p>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ flash.success }}</div>
            <div v-if="flash.error" class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ flash.error }}</div>

            <!-- Job List -->
            <div v-if="!selectedJob">
                <h2 class="text-lg font-semibold mb-3">Job Tersedia</h2>
                <div v-if="jobs.length" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="j in jobs" :key="j.id"
                        class="rounded-xl border bg-card p-4 flex flex-col gap-3 hover:border-primary/50 transition-colors">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-semibold leading-tight">{{ j.title }}</h3>
                            <Badge v-if="isExpiringSoon(j.deadline_raw)" variant="destructive" class="text-xs shrink-0">Segera berakhir</Badge>
                        </div>
                        <p v-if="j.description" class="text-sm text-muted-foreground line-clamp-3">{{ j.description }}</p>
                        <div class="text-sm space-y-1">
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Deadline</span>
                                <span :class="isExpiringSoon(j.deadline_raw) ? 'text-destructive font-medium' : ''">{{ j.deadline }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Rate</span>
                                <span class="font-medium">{{ fmt(j.rate_per_thousand) }} / 1.000 views</span>
                            </div>
                        </div>
                        <a v-if="j.video_url" :href="j.video_url" target="_blank" rel="noopener noreferrer"
                            class="text-xs text-primary underline truncate">Lihat video referensi</a>
                        <Button size="sm" class="w-full mt-auto" @click="selectJob(j)">Submit Clip ke Job Ini</Button>
                    </div>
                </div>
                <div v-else class="rounded-xl border bg-card px-4 py-10 text-center text-muted-foreground text-sm">
                    Belum ada job yang tersedia saat ini. Cek lagi nanti.
                </div>
            </div>

            <!-- Submit Form (setelah pilih job) -->
            <div v-else>
                <div class="flex items-center gap-3 mb-4">
                    <Button variant="ghost" size="sm" @click="cancelSubmit">← Kembali</Button>
                    <div>
                        <p class="text-xs text-muted-foreground">Kamu sedang submit untuk job:</p>
                        <p class="font-semibold">{{ selectedJob.title }}</p>
                    </div>
                </div>

                <form @submit.prevent="submit" class="rounded-xl border bg-card p-5 flex flex-col gap-4 max-w-2xl">
                    <div class="rounded-md bg-muted/50 px-4 py-3 text-sm space-y-1">
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Deadline</span>
                            <span>{{ selectedJob.deadline }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground">Rate</span>
                            <span class="font-medium">{{ fmt(selectedJob.rate_per_thousand) }} / 1.000 views</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label>Judul Clip <span class="text-red-500">*</span></Label>
                        <Input v-model="form.title" placeholder="Judul video clip kamu" maxlength="255" />
                        <p v-if="form.errors.title" class="text-xs text-red-500">{{ form.errors.title }}</p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label>Deskripsi</Label>
                        <textarea v-model="form.description" rows="3" maxlength="2000"
                            class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-ring"
                            placeholder="Deskripsi singkat (opsional)"></textarea>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label>Link Video Clip Kamu <span class="text-red-500">*</span></Label>
                        <Input v-model="form.video_url" type="url" placeholder="https://youtube.com/watch?v=..." maxlength="500" />
                        <p class="text-xs text-muted-foreground">Platform yang didukung: YouTube, TikTok, Instagram, Facebook, Vimeo.</p>
                        <p v-if="form.errors.video_url" class="text-xs text-red-500">{{ form.errors.video_url }}</p>
                    </div>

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

                    <p v-if="form.errors.clipper_job_id" class="text-xs text-red-500">{{ form.errors.clipper_job_id }}</p>

                    <div class="flex gap-2">
                        <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Mengirim...' : 'Submit Clip' }}</Button>
                        <Button type="button" variant="ghost" @click="cancelSubmit">Batal</Button>
                    </div>
                </form>
            </div>

            <!-- History Submissions -->
            <div>
                <div class="flex items-center gap-3 mb-3">
                    <h2 class="text-lg font-semibold">Riwayat Submission</h2>
                    <select v-model="statusFilter" @change="doFilter" class="h-9 rounded-md border border-input bg-background px-3 text-sm">
                        <option value="">Semua Status</option>
                        <option value="pending">Menunggu</option>
                        <option value="approved">Disetujui</option>
                        <option value="rejected">Ditolak</option>
                        <option value="flagged">Ditandai</option>
                    </select>
                </div>

                <div class="rounded-xl border bg-card overflow-hidden">
                    <table class="w-full text-sm">
                        <thead class="border-b bg-muted/50">
                            <tr>
                                <th class="px-4 py-3 text-left font-medium">Job / Judul Clip</th>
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
                                    <div v-if="s.job_title" class="text-xs text-muted-foreground mb-0.5">{{ s.job_title }}</div>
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
                                <td colspan="6" class="px-4 py-8 text-center text-muted-foreground">Belum ada submission</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="submissions.last_page > 1" class="flex gap-1 mt-3">
                    <template v-for="link in submissions.links" :key="link.label">
                        <a v-if="link.url" :href="link.url"
                            class="px-3 py-1 rounded text-sm border"
                            :class="link.active ? 'bg-primary text-primary-foreground' : 'hover:bg-muted'"
                            v-html="link.label" />
                        <span v-else class="px-3 py-1 rounded text-sm border text-muted-foreground" v-html="link.label" />
                    </template>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
