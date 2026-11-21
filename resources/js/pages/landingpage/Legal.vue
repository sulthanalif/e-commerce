<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import TiptapEditor from '@/components/ui/tiptap/TiptapEditor.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    ExternalLink,
    FileText,
    Lock,
    RotateCcw,
    Save,
    Search,
    Shield,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface LegalPolicyItem {
    id: string;
    key: string;
    title: string;
    slug: string;
    summary: string | null;
    content: string;
    meta_title: string | null;
    meta_description: string | null;
    is_active: boolean;
    last_updated_at: string | null;
}

const props = defineProps<{
    policies: LegalPolicyItem[];
}>();

const activeKey = ref<string>(props.policies[0]?.key ?? 'warranty');

const currentPolicy = computed(() => {
    return (
        props.policies.find((p) => p.key === activeKey.value) ??
        props.policies[0]
    );
});

const form = useForm({
    title: '',
    slug: '',
    summary: '',
    content: '',
    meta_title: '',
    meta_description: '',
    is_active: true,
    last_updated_at: '',
});

const initFormWithPolicy = (policy?: LegalPolicyItem) => {
    if (!policy) return;
    form.title = policy.title ?? '';
    form.slug = policy.slug ?? '';
    form.summary = policy.summary ?? '';
    form.content = policy.content ?? '';
    form.meta_title = policy.meta_title ?? '';
    form.meta_description = policy.meta_description ?? '';
    form.is_active = Boolean(policy.is_active);
    form.last_updated_at = policy.last_updated_at
        ? policy.last_updated_at.substring(0, 10)
        : '';
    form.clearErrors();
};

// Inisialisasi awal
initFormWithPolicy(currentPolicy.value);

// Sinkronisasi saat tab aktif berganti
watch(activeKey, (newKey) => {
    const target = props.policies.find((p) => p.key === newKey);
    initFormWithPolicy(target);
});

// Update form saat props berubah (setelah save)
watch(
    () => props.policies,
    (newPolicies) => {
        const target = newPolicies.find((p) => p.key === activeKey.value);
        if (target) {
            initFormWithPolicy(target);
        }
    },
    { deep: true },
);

const tabs = [
    {
        key: 'warranty',
        label: 'Kebijakan Garansi',
        short: 'Garansi & Servis',
        icon: Shield,
        badge: 'Utama',
    },
    {
        key: 'return',
        label: 'Kebijakan Retur',
        short: 'Retur & Refund 7 Hari',
        icon: RotateCcw,
        badge: 'Retur',
    },
    {
        key: 'privacy',
        label: 'Kebijakan Privasi',
        short: 'Data & Keamanan',
        icon: Lock,
        badge: 'Privasi',
    },
    {
        key: 'terms',
        label: 'Syarat & Ketentuan',
        short: 'Ketentuan Layanan',
        icon: FileText,
        badge: 'Aturan',
    },
];

const submit = () => {
    if (!currentPolicy.value) return;

    form.put(route('landingpage.legal.update', currentPolicy.value.id), {
        preserveScroll: true,
    });
};

const breadcrumbs = [
    { title: 'Halaman Depan', href: '#' },
    { title: 'Kebijakan & Legal', href: '#' },
];
</script>

<template>
    <Head title="Pusat Kebijakan & Legal" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="space-y-6 p-6">
            <!-- Header Halaman -->
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-foreground">
                        Pusat Kebijakan &amp; Legal
                    </h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola 4 dokumen hukum dan kebijakan toko: Garansi,
                        Retur &amp; Refund, Privasi, serta Syarat &amp; Ketentuan.
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <a
                        :href="`/kebijakan/${form.slug}`"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-md border border-input bg-background px-3 py-2 text-sm font-medium text-foreground shadow-xs transition-colors hover:bg-accent hover:text-accent-foreground"
                    >
                        <ExternalLink class="h-4 w-4" />
                        Lihat Halaman Publik
                    </a>

                    <Button
                        type="button"
                        :disabled="form.processing"
                        @click="submit"
                    >
                        <Save class="mr-2 h-4 w-4" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                    </Button>
                </div>
            </div>

            <!-- Tab Switcher Navigasi 4 Pilar -->
            <div
                class="grid grid-cols-2 gap-3 sm:grid-cols-4"
                role="tablist"
                aria-label="Pilihan Kebijakan Legal"
            >
                <button
                    v-for="t in tabs"
                    :key="t.key"
                    type="button"
                    role="tab"
                    :aria-selected="activeKey === t.key"
                    class="group relative flex flex-col items-start gap-2 rounded-xl border p-4 text-left transition-all"
                    :class="[
                        activeKey === t.key
                            ? 'border-primary bg-primary/5 text-foreground shadow-xs ring-1 ring-primary'
                            : 'border-border bg-card text-muted-foreground hover:border-primary/40 hover:bg-accent/40 hover:text-foreground',
                    ]"
                    @click="activeKey = t.key"
                >
                    <div class="flex w-full items-center justify-between">
                        <component
                            :is="t.icon"
                            class="h-5 w-5 transition-colors"
                            :class="
                                activeKey === t.key
                                    ? 'text-primary'
                                    : 'text-muted-foreground group-hover:text-foreground'
                            "
                        />
                        <Badge
                            variant="outline"
                            class="text-[10px] font-semibold tracking-wider uppercase"
                            :class="
                                activeKey === t.key
                                    ? 'border-primary/40 bg-primary/10 text-primary'
                                    : ''
                            "
                        >
                            {{ t.badge }}
                        </Badge>
                    </div>

                    <div>
                        <div
                            class="font-semibold text-sm"
                            :class="
                                activeKey === t.key ? 'text-primary font-bold' : ''
                            "
                        >
                            {{ t.label }}
                        </div>
                        <div class="text-xs text-muted-foreground line-clamp-1">
                            {{ t.short }}
                        </div>
                    </div>
                </button>
            </div>

            <!-- Form Editor untuk Tab Aktif -->
            <form @submit.prevent="submit" class="space-y-6">
                <!-- Card Utama: Informasi & Editor Teks Kaya -->
                <Card>
                    <CardHeader class="border-b bg-muted/20 pb-4">
                        <div
                            class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div>
                                <CardTitle class="text-lg">
                                    {{ currentPolicy?.title }}
                                </CardTitle>
                                <CardDescription class="mt-0.5">
                                    URL Publik:
                                    <code class="rounded bg-muted px-1.5 py-0.5 text-xs font-mono text-foreground">
                                        /kebijakan/{{ form.slug }}
                                    </code>
                                </CardDescription>
                            </div>

                            <div class="flex items-center gap-3">
                                <div class="flex items-center gap-2">
                                    <Switch
                                        id="policy-active"
                                        v-model="form.is_active"
                                    />
                                    <Label
                                        for="policy-active"
                                        class="cursor-pointer text-xs font-medium"
                                    >
                                        {{ form.is_active ? 'Status: Aktif' : 'Status: Nonaktif' }}
                                    </Label>
                                </div>
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent class="space-y-5 pt-6">
                        <!-- Baris Judul & Slug -->
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div class="space-y-2">
                                <Label for="policy-title">Judul Kebijakan <span class="text-destructive">*</span></Label>
                                <Input
                                    id="policy-title"
                                    v-model="form.title"
                                    placeholder="Contoh: Kebijakan Garansi & Purna Jual"
                                />
                                <p
                                    v-if="form.errors.title"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.title }}
                                </p>
                            </div>

                            <div class="space-y-2">
                                <Label for="policy-slug">URL Slug <span class="text-destructive">*</span></Label>
                                <Input
                                    id="policy-slug"
                                    v-model="form.slug"
                                    placeholder="contoh: kebijakan-garansi"
                                />
                                <p
                                    v-if="form.errors.slug"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.slug }}
                                </p>
                            </div>
                        </div>

                        <!-- Baris Ringkasan & Tanggal Update -->
                        <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                            <div class="space-y-2 md:col-span-2">
                                <Label for="policy-summary">Ringkasan / Excerpt Singkat</Label>
                                <Textarea
                                    id="policy-summary"
                                    v-model="form.summary"
                                    rows="2"
                                    placeholder="Tuliskan ringkasan isi kebijakan ini untuk ditampilkan di banner pembuka..."
                                />
                                <p
                                    v-if="form.errors.summary"
                                    class="text-xs text-destructive"
                                >
                                    {{ form.errors.summary }}
                                </p>
                            </div>

                            <div class="space-y-2">
                                <Label for="policy-updated-date">Tanggal Pembaruan Dokumen</Label>
                                <Input
                                    id="policy-updated-date"
                                    type="date"
                                    v-model="form.last_updated_at"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Tampil sebagai "Terakhir diperbarui: [Tanggal]" untuk pengunjung.
                                </p>
                            </div>
                        </div>

                        <!-- Editor Konten Teks Kaya -->
                        <div class="space-y-2">
                            <Label>Isi Konten Dokumen Legal <span class="text-destructive">*</span></Label>
                            <div class="rounded-lg border bg-background">
                                <TiptapEditor
                                    v-model="form.content"
                                    placeholder="Tulis pasal, ketentuan garansi, atau isi kebijakan di sini..."
                                />
                            </div>
                            <p
                                v-if="form.errors.content"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.content }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Gunakan Heading 2 untuk pasal/bab utama, daftar berpoin untuk rincian, dan tabel jika diperlukan.
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Card Pengaturan SEO -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Search class="h-4 w-4 text-primary" />
                            Optimasi Mesin Pencari (SEO)
                        </CardTitle>
                        <CardDescription>
                            Atur judul dan deskripsi yang akan dibaca oleh Google saat halaman ini muncul di hasil pencarian.
                        </CardDescription>
                    </CardHeader>

                    <CardContent class="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="policy-meta-title">Meta Title</Label>
                            <Input
                                id="policy-meta-title"
                                v-model="form.meta_title"
                                placeholder="Contoh: Kebijakan Garansi Resmi | Jaya PC Jakarta"
                            />
                            <p
                                v-if="form.errors.meta_title"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.meta_title }}
                            </p>
                        </div>

                        <div class="space-y-2">
                            <Label for="policy-meta-desc">Meta Description</Label>
                            <Textarea
                                id="policy-meta-desc"
                                v-model="form.meta_description"
                                rows="2"
                                placeholder="Deskripsi ringkas yang muncul di hasil pencarian mesin pencari..."
                            />
                            <p
                                v-if="form.errors.meta_description"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.meta_description }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Tombol Simpan Bawah -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <Button
                        type="submit"
                        size="lg"
                        :disabled="form.processing"
                    >
                        <Save class="mr-2 h-4 w-4" />
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Kebijakan Ini' }}
                    </Button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
