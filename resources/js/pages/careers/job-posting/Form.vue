<script setup lang="ts">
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
import { Switch } from '@/components/ui/switch';
import TiptapEditor from '@/components/ui/tiptap/TiptapEditor.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from 'lucide-vue-next';
import { computed } from 'vue';

interface JobCategory {
    id: string;
    name: string;
}
interface JobPosting {
    id: string;
    job_category_id: string;
    title: string;
    employment_type: string;
    location_type: string;
    location: string | null;
    description: string;
    requirements: string;
    benefits: string | null;
    salary_range: string | null;
    quota: number;
    published_at: string | null;
    expired_at: string | null;
    is_active: boolean;
}

const props = defineProps<{
    posting?: JobPosting;
    categories: JobCategory[];
}>();

const isEdit = computed(() => !!props.posting);

const form = useForm({
    job_category_id: props.posting?.job_category_id ?? '',
    title: props.posting?.title ?? '',
    employment_type: props.posting?.employment_type ?? 'full-time',
    location_type: props.posting?.location_type ?? 'on-site',
    location: props.posting?.location ?? '',
    description: props.posting?.description ?? '',
    requirements: props.posting?.requirements ?? '',
    benefits: props.posting?.benefits ?? '',
    salary_range: props.posting?.salary_range ?? '',
    quota: props.posting?.quota ?? 1,
    published_at: props.posting?.published_at
        ? props.posting.published_at.slice(0, 16)
        : '',
    expired_at: props.posting?.expired_at
        ? props.posting.expired_at.slice(0, 16)
        : '',
    is_active: props.posting?.is_active ?? true,
});

const EMPLOYMENT_TYPES = [
    { value: 'full-time', label: 'Full-time' },
    { value: 'part-time', label: 'Part-time' },
    { value: 'internship', label: 'Magang' },
    { value: 'freelance', label: 'Freelance' },
    { value: 'contract', label: 'Kontrak' },
];

const LOCATION_TYPES = [
    { value: 'on-site', label: 'On-site' },
    { value: 'remote', label: 'Remote' },
    { value: 'hybrid', label: 'Hybrid' },
];

const submit = () => {
    if (isEdit.value) {
        form.transform((data) => ({ ...data, _method: 'PUT' })).post(
            route('careers.job-postings.update', props.posting!.id),
            { preserveScroll: true },
        );
    } else {
        form.post(route('careers.job-postings.store'), {
            preserveScroll: true,
        });
    }
};

const breadcrumbs = [
    { title: 'Karir', href: route('careers.job-postings.index') },
    { title: 'Lowongan Kerja', href: route('careers.job-postings.index') },
    { title: isEdit.value ? 'Edit Lowongan' : 'Tambah Lowongan', href: '#' },
];
</script>

<template>
    <Head :title="isEdit ? 'Edit Lowongan' : 'Tambah Lowongan'" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-4xl flex-1 flex-col gap-6 p-6">
            <div class="flex items-center gap-4">
                <Button
                    variant="outline"
                    size="icon"
                    @click="router.visit(route('careers.job-postings.index'))"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Button>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">
                        {{ isEdit ? 'Edit Lowongan' : 'Tambah Lowongan' }}
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Isi detail lowongan kerja yang akan dipublikasikan.
                    </p>
                </div>
            </div>

            <form class="flex flex-col gap-6" @submit.prevent="submit">
                <!-- Info Dasar -->
                <div
                    class="flex flex-col gap-4 rounded-xl border bg-card p-6"
                    data-tour="job-form-basic"
                >
                    <h2 class="text-base font-semibold">Informasi Dasar</h2>

                    <div class="flex flex-col gap-1.5">
                        <Label
                            >Judul Posisi
                            <span class="text-destructive">*</span></Label
                        >
                        <Input
                            v-model="form.title"
                            placeholder="Contoh: Frontend Developer, Marketing Manager..."
                        />
                        <p
                            v-if="form.errors.title"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.title }}
                        </p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <Label
                                >Kategori
                                <span class="text-destructive">*</span></Label
                            >
                            <Select v-model="form.job_category_id">
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih kategori" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="cat in props.categories"
                                        :key="cat.id"
                                        :value="cat.id"
                                    >
                                        {{ cat.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <p
                                v-if="form.errors.job_category_id"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.job_category_id }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label
                                >Tipe Pekerjaan
                                <span class="text-destructive">*</span></Label
                            >
                            <Select v-model="form.employment_type">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="t in EMPLOYMENT_TYPES"
                                        :key="t.value"
                                        :value="t.value"
                                    >
                                        {{ t.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <Label
                                >Tipe Lokasi
                                <span class="text-destructive">*</span></Label
                            >
                            <Select v-model="form.location_type">
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem
                                        v-for="l in LOCATION_TYPES"
                                        :key="l.value"
                                        :value="l.value"
                                    >
                                        {{ l.label }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label
                                >Lokasi
                                <span class="text-xs text-muted-foreground"
                                    >(kota/daerah)</span
                                ></Label
                            >
                            <Input
                                v-model="form.location"
                                placeholder="Contoh: Jakarta Selatan"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <Label>Rentang Gaji</Label>
                            <Input
                                v-model="form.salary_range"
                                placeholder="Contoh: 5jt - 8jt"
                            />
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label
                                >Kuota
                                <span class="text-destructive">*</span></Label
                            >
                            <Input
                                v-model.number="form.quota"
                                type="number"
                                min="1"
                            />
                            <p
                                v-if="form.errors.quota"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.quota }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Deskripsi -->
                <div
                    class="flex flex-col gap-4 rounded-xl border bg-card p-6"
                    data-tour="job-form-description"
                >
                    <h2 class="text-base font-semibold">Deskripsi Lowongan</h2>

                    <div class="flex flex-col gap-1.5">
                        <Label
                            >Deskripsi
                            <span class="text-destructive">*</span></Label
                        >
                        <TiptapEditor
                            v-model="form.description"
                            :upload-url="route('careers.job-postings.upload-image')"
                            placeholder="Jelaskan gambaran umum posisi ini..."
                        />
                        <p
                            v-if="form.errors.description"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label
                            >Persyaratan
                            <span class="text-destructive">*</span></Label
                        >
                        <TiptapEditor
                            v-model="form.requirements"
                            :upload-url="route('careers.job-postings.upload-image')"
                            placeholder="Tuliskan kualifikasi dan persyaratan pelamar..."
                        />
                        <p
                            v-if="form.errors.requirements"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.requirements }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label>Benefit / Keuntungan</Label>
                        <TiptapEditor
                            v-model="form.benefits"
                            :upload-url="route('careers.job-postings.upload-image')"
                            placeholder="Tuliskan benefit yang ditawarkan..."
                        />
                    </div>
                </div>

                <!-- Publikasi -->
                <div
                    class="flex flex-col gap-4 rounded-xl border bg-card p-6"
                    data-tour="job-form-schedule"
                >
                    <h2 class="text-base font-semibold">
                        Pengaturan Publikasi
                    </h2>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <Label>Tanggal Terbit</Label>
                            <DatePicker
                                v-model="form.published_at"
                                :include-time="true"
                                placeholder="Pilih tanggal terbit..."
                            />
                            <p class="text-xs text-muted-foreground">
                                Kosongkan untuk segera terbit saat diaktifkan.
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <Label>Deadline Lamaran</Label>
                            <DatePicker
                                v-model="form.expired_at"
                                :include-time="true"
                                :min-value="form.published_at || undefined"
                                placeholder="Pilih deadline lamaran..."
                            />
                            <p
                                v-if="form.errors.expired_at"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.expired_at }}
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-between rounded-lg border p-3"
                    >
                        <div>
                            <Label>Tampilkan di Website</Label>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Aktifkan agar lowongan ini terlihat publik
                            </p>
                        </div>
                        <Switch v-model:checked="form.is_active" />
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex items-center justify-end gap-3">
                    <Button
                        type="button"
                        variant="outline"
                        @click="
                            router.visit(route('careers.job-postings.index'))
                        "
                    >
                        Batal
                    </Button>
                    <Button
                        type="submit"
                        class="gap-2"
                        :disabled="form.processing"
                    >
                        <Save class="h-4 w-4" />
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : isEdit
                                  ? 'Perbarui'
                                  : 'Simpan Lowongan'
                        }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
