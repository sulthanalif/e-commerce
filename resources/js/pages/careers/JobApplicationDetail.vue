<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DatePicker } from '@/components/ui/date-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Download, ExternalLink } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface JobPosting {
    id: string;
    title: string;
    employment_type: string;
}
interface StatusUpdatedBy {
    id: string;
    name: string;
}
interface JobApplication {
    id: string;
    name: string;
    email: string;
    phone: string;
    cv_path: string;
    portfolio_url: string | null;
    cover_letter: string | null;
    status: 'pending' | 'reviewing' | 'accepted' | 'rejected';
    status_updated_by: StatusUpdatedBy | null;
    status_updated_at: string | null;
    interview_at: string | null;
    interview_location: string | null;
    interview_notes: string | null;
    posting: JobPosting | null;
    created_at: string;
}

const props = defineProps<{
    application: JobApplication;
    cv_url: string;
}>();

const STATUS_OPTIONS = [
    { value: 'pending', label: 'Pending' },
    { value: 'reviewing', label: 'Sedang Direview' },
    { value: 'accepted', label: 'Diterima' },
    { value: 'rejected', label: 'Ditolak' },
];

const statusConfig: Record<string, { label: string; class: string }> = {
    pending: {
        label: 'Pending',
        class: 'bg-yellow-100 text-yellow-700 border-yellow-200',
    },
    reviewing: {
        label: 'Sedang Direview',
        class: 'bg-blue-100 text-blue-700 border-blue-200',
    },
    accepted: {
        label: 'Diterima',
        class: 'bg-green-100 text-green-700 border-green-200',
    },
    rejected: {
        label: 'Ditolak',
        class: 'bg-red-100 text-red-600 border-red-200',
    },
};

const toDatePickerValue = (val: string | null) => {
    if (!val) return '';
    // Ambil "YYYY-MM-DD HH:mm" dari datetime string
    return val.slice(0, 16).replace('T', ' ');
};

const form = useForm({
    status: props.application.status,
    interview_at: toDatePickerValue(props.application.interview_at),
    interview_location: props.application.interview_location ?? '',
    interview_notes: props.application.interview_notes ?? '',
});

const isAccepted = computed(() => form.status === 'accepted');

const isSaving = ref(false);

const saveStatus = () => {
    isSaving.value = true;
    form.put(route('careers.job-applications.update', props.application.id), {
        preserveScroll: true,
        onFinish: () => {
            isSaving.value = false;
        },
    });
};

const formatDate = (dateStr: string) =>
    new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });

const breadcrumbs = [
    { title: 'Karir', href: route('careers.job-postings.index') },
    { title: 'Lamaran Masuk', href: route('careers.job-applications.index') },
    { title: props.application.name, href: '#' },
];
</script>

<template>
    <Head :title="`Lamaran — ${application.name}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-full flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-4">
                <Button
                    variant="outline"
                    size="icon"
                    @click="
                        router.visit(route('careers.job-applications.index'))
                    "
                >
                    <ArrowLeft class="h-4 w-4" />
                </Button>
                <div class="flex-1">
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ application.name }}
                    </h1>
                    <p class="mt-0.5 text-sm text-muted-foreground">
                        Melamar {{ application.posting?.title ?? '—' }} ·
                        {{ formatDate(application.created_at) }}
                    </p>
                </div>
                <div class="flex flex-col items-end gap-1 text-right">
                    <Badge
                        variant="outline"
                        :class="statusConfig[application.status]?.class"
                    >
                        {{ statusConfig[application.status]?.label }}
                    </Badge>
                    <p
                        v-if="application.status_updated_by"
                        class="text-xs text-muted-foreground"
                    >
                        Diubah oleh
                        <span class="font-medium text-foreground">{{
                            application.status_updated_by.name
                        }}</span>
                        · {{ formatDate(application.status_updated_at!) }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-3 gap-6">
                <!-- Kolom kiri: data pelamar -->
                <div class="col-span-2 flex flex-col gap-4">
                    <div
                        data-tour="application-detail-info"
                        class="flex flex-col gap-3 rounded-xl border bg-card p-5"
                    >
                        <h2 class="font-semibold">Data Pelamar</h2>
                        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
                            <dt class="text-muted-foreground">Nama</dt>
                            <dd class="font-medium">{{ application.name }}</dd>

                            <dt class="text-muted-foreground">Email</dt>
                            <dd>{{ application.email }}</dd>

                            <dt class="text-muted-foreground">Telepon</dt>
                            <dd>{{ application.phone }}</dd>

                            <dt class="text-muted-foreground">Posisi</dt>
                            <dd>{{ application.posting?.title ?? '—' }}</dd>

                            <template v-if="application.portfolio_url">
                                <dt class="text-muted-foreground">
                                    Portofolio
                                </dt>
                                <dd>
                                    <a
                                        :href="application.portfolio_url"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 text-primary hover:underline"
                                    >
                                        Lihat <ExternalLink class="h-3 w-3" />
                                    </a>
                                </dd>
                            </template>
                        </dl>
                    </div>

                    <div
                        data-tour="application-detail-cv"
                        class="flex flex-col gap-3 rounded-xl border bg-card p-5"
                    >
                        <div class="flex items-center justify-between">
                            <h2 class="font-semibold">Curriculum Vitae</h2>
                            <a :href="cv_url" target="_blank" download>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    class="gap-2"
                                >
                                    <Download class="h-3.5 w-3.5" /> Unduh CV
                                </Button>
                            </a>
                        </div>
                        <a
                            :href="cv_url"
                            target="_blank"
                            class="text-sm text-primary hover:underline"
                        >
                            Buka PDF di tab baru
                        </a>
                    </div>

                    <div
                        v-show="application.cover_letter"
                        data-tour="application-detail-cover"
                        class="flex flex-col gap-3 rounded-xl border bg-card p-5"
                    >
                        <h2 class="font-semibold">Cover Letter</h2>
                        <p
                            class="text-sm leading-relaxed whitespace-pre-wrap text-muted-foreground"
                        >
                            {{ application.cover_letter }}
                        </p>
                    </div>
                </div>

                <!-- Kolom kanan: update status -->
                <div class="flex flex-col gap-4">
                    <div
                        data-tour="application-detail-status"
                        class="flex flex-col gap-4 rounded-xl border bg-card p-5"
                    >
                        <h2 class="font-semibold">Update Status</h2>

                        <div class="flex flex-col gap-1.5">
                            <Label>Status Lamaran</Label>
                            <Select v-model="form.status">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="s in STATUS_OPTIONS"
                                        :key="s.value"
                                        :value="s.value"
                                    >
                                        {{ s.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="form.errors.status"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.status }}
                            </p>
                        </div>

                        <!-- Info Wawancara — hanya muncul saat status Diterima -->
                        <template v-if="isAccepted">
                            <div
                                class="flex flex-col gap-3 rounded-lg border border-green-200 bg-green-50 p-3"
                            >
                                <p
                                    class="text-xs font-semibold tracking-wide text-green-700 uppercase"
                                >
                                    Informasi Wawancara
                                </p>

                                <div class="flex flex-col gap-1.5">
                                    <Label
                                        >Tanggal & Waktu
                                        <span class="text-destructive"
                                            >*</span
                                        ></Label
                                    >
                                    <DatePicker
                                        v-model="form.interview_at"
                                        :include-time="true"
                                        placeholder="Pilih tanggal & waktu..."
                                    />
                                    <p
                                        v-if="form.errors.interview_at"
                                        class="text-xs text-destructive"
                                    >
                                        {{ form.errors.interview_at }}
                                    </p>
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <Label
                                        >Tempat / Link
                                        <span class="text-destructive"
                                            >*</span
                                        ></Label
                                    >
                                    <Input
                                        v-model="form.interview_location"
                                        placeholder="Misal: Kantor Jakarta, atau https://zoom.us/j/..."
                                    />
                                    <p
                                        v-if="form.errors.interview_location"
                                        class="text-xs text-destructive"
                                    >
                                        {{ form.errors.interview_location }}
                                    </p>
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <Label>Keterangan Tambahan</Label>
                                    <Textarea
                                        v-model="form.interview_notes"
                                        rows="3"
                                        placeholder="Contoh: Harap membawa berkas asli, dresscode formal..."
                                    />
                                    <p
                                        v-if="form.errors.interview_notes"
                                        class="text-xs text-destructive"
                                    >
                                        {{ form.errors.interview_notes }}
                                    </p>
                                </div>
                            </div>
                        </template>

                        <Button
                            class="w-full"
                            :disabled="form.processing || isSaving"
                            @click="saveStatus"
                        >
                            {{
                                form.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Status'
                            }}
                        </Button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
