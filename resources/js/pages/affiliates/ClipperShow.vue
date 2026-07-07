<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Label } from '@/components/ui/label';
import { fmt, statusBadge, statusLabel, platformLabel, safetyBadge, safetyLabel, paymentStatusLabel } from '@/composables/useClipperFormatters';

interface Submission {
    id: string; title: string; description: string | null; video_url: string;
    platform: string; video_id: string | null; embed_url: string | null;
    status: string; safety_status: string;
    view_count: number; likes_count: number; last_fetched_at: string | null;
    proof_screenshot_url: string | null;
    rate_per_thousand: number | null; payment_amount: number | null; payment_status: string;
    admin_notes: string | null; created_at: string;
    affiliate: { id: string; name: string; code: string };
}

const props = defineProps<{ submission: Submission; clipper_rate: number }>();

const page  = usePage();
const flash = computed(() => (page.props as any).flash as { success?: string; error?: string });
const authPermissions = (page.props.auth as any).permissions as Record<string, boolean>;
const canApprove = computed(() => !!authPermissions['clipper-approve']);

const approveForm    = useForm({ admin_notes: props.submission.admin_notes ?? '' });
const rejectForm     = useForm({ admin_notes: '' });
const flagForm       = useForm({ admin_notes: '' });
const updateViewForm = useForm({ view_count: props.submission.view_count });
const showReject     = ref(false);
const showFlag       = ref(false);
const showUpdateView = ref(false);
const showLightbox   = ref(false);

const doFetchViews  = () => router.post(route('clipper.fetch-views', props.submission.id), {}, { preserveScroll: true });
const doUpdateViews = () => updateViewForm.patch(route('clipper.update-views', props.submission.id), { preserveScroll: true, onSuccess: () => { showUpdateView.value = false; } });
const doApprove    = () => approveForm.patch(route('clipper.approve', props.submission.id), { preserveScroll: true });
const doReject     = () => rejectForm.patch(route('clipper.reject', props.submission.id), { preserveScroll: true, onSuccess: () => { showReject.value = false; } });
const doFlag       = () => flagForm.patch(route('clipper.flag', props.submission.id), { preserveScroll: true, onSuccess: () => { showFlag.value = false; } });
const doMarkPaid   = () => router.patch(route('clipper.mark-paid', props.submission.id), {}, { preserveScroll: true });

const engagementRatio = computed(() =>
    props.submission.view_count > 0 ? props.submission.likes_count / props.submission.view_count : 0
);

const estimatedPayment = computed(() => {
    const views = props.submission.view_count;
    const rate  = props.submission.rate_per_thousand ?? props.clipper_rate;
    return Math.round(views / 1000 * rate);
});

const breadcrumbs = [
    { title: 'Admin' },
    { title: 'Clipper Submissions', href: route('clipper.index') },
    { title: props.submission.title },
];
</script>

<template>
    <Head :title="submission.title" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6 max-w-4xl">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold">{{ submission.title }}</h1>
                    <p class="text-sm text-muted-foreground mt-1">
                        Oleh <strong>{{ submission.affiliate.name }}</strong> ({{ submission.affiliate.code }}) &bull; {{ submission.created_at }}
                    </p>
                </div>
                <div class="flex gap-2 flex-shrink-0 items-center">
                    <Badge :variant="statusBadge(submission.status)" class="text-sm">{{ statusLabel(submission.status) }}</Badge>
                    <Badge :variant="safetyBadge(submission.safety_status)">{{ safetyLabel(submission.safety_status) }}</Badge>
                    <button v-if="submission.safety_status === 'unknown' && canApprove"
                        type="button"
                        class="text-xs text-muted-foreground underline hover:text-foreground"
                        @click="router.post(route('clipper.recheck-safety', submission.id), {}, { preserveScroll: true })">
                        Re-cek
                    </button>
                </div>
            </div>

            <div v-if="flash.success" class="rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-3">{{ flash.success }}</div>
            <div v-if="flash.error" class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-3">{{ flash.error }}</div>

            <!-- Video info -->
            <div class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                <h2 class="font-semibold border-b pb-2">Info Video</h2>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-muted-foreground text-xs mb-0.5">Platform</p>
                        <p class="font-medium">{{ platformLabel(submission.platform) }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground text-xs mb-0.5">Video ID</p>
                        <p class="font-mono text-xs">{{ submission.video_id ?? '—' }}</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-muted-foreground text-xs mb-0.5">Link</p>
                        <a :href="submission.video_url" target="_blank" rel="noopener noreferrer"
                            class="text-primary underline text-sm break-all">{{ submission.video_url }}</a>
                    </div>
                    <div v-if="submission.description" class="col-span-2">
                        <p class="text-muted-foreground text-xs mb-0.5">Deskripsi</p>
                        <p class="text-sm">{{ submission.description }}</p>
                    </div>
                </div>

                <!-- Embed preview (YouTube & Vimeo only) -->
                <div v-if="submission.embed_url" class="mt-2">
                    <p class="text-muted-foreground text-xs mb-1.5">Preview</p>
                    <iframe :src="submission.embed_url" class="w-full rounded-lg aspect-video border" allowfullscreen
                        referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-same-origin allow-presentation"></iframe>
                </div>
                <div v-else class="mt-1 rounded-md bg-muted/50 border px-3 py-2 text-xs text-muted-foreground">
                    Preview embed tidak tersedia untuk platform ini. Buka link langsung untuk melihat.
                </div>
            </div>

            <!-- Analytics -->
            <div class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                <div class="flex items-center justify-between border-b pb-2">
                    <h2 class="font-semibold">Analisis Views</h2>
                    <div v-if="canApprove" class="flex gap-2">
                        <Button v-if="submission.platform === 'youtube'" size="sm" variant="outline" @click="doFetchViews">
                            Fetch Views (YouTube API)
                        </Button>
                        <Button v-else size="sm" variant="outline" @click="showUpdateView = !showUpdateView">
                            {{ showUpdateView ? 'Batal' : 'Update Views Manual' }}
                        </Button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-muted-foreground text-xs mb-0.5">Total Views</p>
                        <p class="text-2xl font-bold">{{ submission.view_count.toLocaleString('id-ID') }}</p>
                        <p v-if="submission.last_fetched_at" class="text-xs text-muted-foreground">Diperbarui: {{ submission.last_fetched_at }}</p>
                        <p v-else class="text-xs text-muted-foreground">Belum diperbarui</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground text-xs mb-0.5">Estimasi Payment</p>
                        <p class="text-2xl font-bold text-green-600">{{ fmt(estimatedPayment) }}</p>
                        <p class="text-xs text-muted-foreground">
                            Rate: {{ fmt(submission.rate_per_thousand ?? clipper_rate) }} / 1.000 views
                        </p>
                    </div>
                    <div v-if="submission.platform === 'youtube' && submission.likes_count > 0">
                        <p class="text-muted-foreground text-xs mb-0.5">Likes</p>
                        <p class="font-semibold">{{ submission.likes_count.toLocaleString('id-ID') }}</p>
                        <p class="text-xs" :class="engagementRatio >= 0.003 ? 'text-green-600' : 'text-red-500'">
                            Rasio {{ (engagementRatio * 100).toFixed(2) }}%
                            {{ engagementRatio >= 0.003 ? '✓' : '⚠ mencurigakan' }}
                        </p>
                    </div>
                </div>

                <!-- Manual update form (TikTok/IG/FB/dll) -->
                <form v-if="showUpdateView && submission.platform !== 'youtube'" @submit.prevent="doUpdateViews"
                    class="flex gap-2 items-end border-t pt-3">
                    <div class="flex flex-col gap-1 flex-1">
                        <label class="text-xs text-muted-foreground">Jumlah Views Terverifikasi</label>
                        <input v-model.number="updateViewForm.view_count" type="number" min="0"
                            class="h-9 rounded-md border border-input bg-background px-3 text-sm focus:outline-none focus:ring-2 focus:ring-ring" />
                    </div>
                    <Button type="submit" size="sm" :disabled="updateViewForm.processing">Simpan</Button>
                </form>

                <!-- Bukti screenshot dari clipper -->
                <div v-if="submission.proof_screenshot_url" class="border-t pt-3">
                    <p class="text-xs text-muted-foreground mb-2">Screenshot Bukti Views (dari clipper)</p>
                    <img :src="submission.proof_screenshot_url" alt="Bukti views"
                        class="max-h-64 rounded-lg border object-contain cursor-zoom-in hover:opacity-90 transition-opacity"
                        @click="showLightbox = true" />
                </div>

                <!-- Lightbox -->
                <Teleport to="body">
                    <div v-if="showLightbox && submission.proof_screenshot_url"
                        class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 cursor-zoom-out"
                        @click="showLightbox = false"
                        @keydown.escape="showLightbox = false"
                        tabindex="0">
                        <img :src="submission.proof_screenshot_url" alt="Bukti views"
                            class="max-w-[90vw] max-h-[90vh] rounded-lg object-contain shadow-2xl"
                            @click.stop />
                    </div>
                </Teleport>
                <p v-if="!submission.proof_screenshot_url && submission.platform !== 'youtube'" class="text-xs text-yellow-700 bg-yellow-50 border border-yellow-200 rounded px-3 py-2">
                    Clipper belum melampirkan screenshot bukti views.
                </p>
            </div>

            <!-- Payment -->
            <div v-if="submission.status === 'approved'" class="rounded-xl border bg-card p-5 flex flex-col gap-3">
                <h2 class="font-semibold border-b pb-2">Payment</h2>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-muted-foreground text-xs mb-0.5">Jumlah Payment</p>
                        <p class="text-xl font-bold">{{ submission.payment_amount ? fmt(submission.payment_amount) : '—' }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground text-xs mb-0.5">Status Payment</p>
                        <Badge :variant="submission.payment_status === 'paid' ? 'default' : 'secondary'">
                            {{ paymentStatusLabel(submission.payment_status) }}
                        </Badge>
                    </div>
                </div>
                <div v-if="submission.payment_status === 'unpaid' && canApprove" class="flex">
                    <Button size="sm" @click="doMarkPaid">Tandai Sudah Dibayar</Button>
                </div>
            </div>

            <!-- Admin Notes -->
            <div v-if="submission.admin_notes" class="rounded-xl border bg-muted/30 p-4 text-sm">
                <p class="text-xs text-muted-foreground mb-1">Catatan Admin</p>
                <p>{{ submission.admin_notes }}</p>
            </div>

            <!-- Actions -->
            <div v-if="['pending', 'flagged'].includes(submission.status) && canApprove" class="rounded-xl border bg-card p-5 flex flex-col gap-4">
                <h2 class="font-semibold border-b pb-2">Aksi</h2>

                <!-- Approve -->
                <form @submit.prevent="doApprove" class="flex flex-col gap-2">
                    <Label>Catatan Admin (opsional)</Label>
                    <textarea v-model="approveForm.admin_notes" rows="2" maxlength="500"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-ring"
                        placeholder="Catatan untuk affiliate..."></textarea>
                    <p v-if="approveForm.errors.admin_notes" class="text-xs text-red-500">{{ approveForm.errors.admin_notes }}</p>
                    <div class="flex gap-2 flex-wrap">
                        <Button type="submit" :disabled="approveForm.processing">
                            {{ approveForm.processing ? 'Menyetujui...' : `Setujui (${fmt(estimatedPayment)})` }}
                        </Button>
                        <Button type="button" variant="destructive" @click="showReject = !showReject; showFlag = false">
                            {{ showReject ? 'Batal Tolak' : 'Tolak' }}
                        </Button>
                        <Button type="button" variant="outline" class="border-amber-400 text-amber-600 hover:bg-amber-50" @click="showFlag = !showFlag; showReject = false">
                            {{ showFlag ? 'Batal' : '⚑ Tandai' }}
                        </Button>
                    </div>
                </form>

                <!-- Reject form -->
                <form v-if="showReject" @submit.prevent="doReject" class="flex flex-col gap-2 border-t pt-3">
                    <Label>Alasan Penolakan <span class="text-red-500">*</span></Label>
                    <textarea v-model="rejectForm.admin_notes" rows="2" maxlength="500" required
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-ring"
                        placeholder="Jelaskan alasan penolakan..."></textarea>
                    <p v-if="rejectForm.errors.admin_notes" class="text-xs text-red-500">{{ rejectForm.errors.admin_notes }}</p>
                    <Button type="submit" variant="destructive" :disabled="rejectForm.processing">
                        {{ rejectForm.processing ? 'Menolak...' : 'Konfirmasi Tolak' }}
                    </Button>
                </form>

                <!-- Flag form -->
                <form v-if="showFlag" @submit.prevent="doFlag" class="flex flex-col gap-2 border-t pt-3">
                    <Label>Alasan Ditandai <span class="text-red-500">*</span></Label>
                    <textarea v-model="flagForm.admin_notes" rows="2" maxlength="500" required
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm resize-none focus:outline-none focus:ring-2 focus:ring-ring"
                        placeholder="Jelaskan kenapa submission ini ditandai..."></textarea>
                    <p v-if="flagForm.errors.admin_notes" class="text-xs text-red-500">{{ flagForm.errors.admin_notes }}</p>
                    <Button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white" :disabled="flagForm.processing">
                        {{ flagForm.processing ? 'Menandai...' : 'Konfirmasi Tandai' }}
                    </Button>
                </form>
            </div>

            <div class="flex">
                <Link :href="route('clipper.index')" class="text-sm text-muted-foreground hover:text-foreground">← Kembali ke daftar</Link>
            </div>
        </div>
    </AppLayout>
</template>
