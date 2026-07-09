<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface Step {
    step: number;
    title: string;
    description: string;
}
interface Benefit {
    icon: string;
    title: string;
    description: string;
}
interface Faq {
    question: string;
    answer: string;
}
interface Section {
    hero_title: string;
    hero_subtitle: string;
    cta_text: string;
    is_active: boolean;
    benefits: Benefit[];
    how_to_register: Step[];
    how_commission_works: Step[];
    how_to_withdraw: Step[];
    faq: Faq[];
}

const props = defineProps<{ section: Partial<Section> }>();
const page = usePage();
const flash = computed(
    () => (page.props as any).flash as { success?: string; error?: string },
);

const form = useForm({
    hero_title: props.section.hero_title ?? 'Program Affiliate',
    hero_subtitle: props.section.hero_subtitle ?? '',
    cta_text: props.section.cta_text ?? 'Daftar Sekarang',
    is_active: props.section.is_active ?? true,
    benefits: props.section.benefits ?? [],
    how_to_register: props.section.how_to_register ?? [],
    how_commission_works: props.section.how_commission_works ?? [],
    how_to_withdraw: props.section.how_to_withdraw ?? [],
    faq: props.section.faq ?? [],
});

const addStep = (
    key: 'how_to_register' | 'how_commission_works' | 'how_to_withdraw',
) => {
    (form[key] as Step[]).push({
        step: (form[key] as Step[]).length + 1,
        title: '',
        description: '',
    });
};
const removeStep = (
    key: 'how_to_register' | 'how_commission_works' | 'how_to_withdraw',
    i: number,
) => {
    (form[key] as Step[]).splice(i, 1);
};
const addBenefit = () =>
    form.benefits.push({ icon: '', title: '', description: '' });
const removeBenefit = (i: number) => form.benefits.splice(i, 1);
const addFaq = () => form.faq.push({ question: '', answer: '' });
const removeFaq = (i: number) => form.faq.splice(i, 1);

const submit = () =>
    form.put(route('landingpage.affiliate.update'), { preserveScroll: true });

const breadcrumbs = [
    { title: 'Halaman Depan', href: route('landingpage.header.index') },
    { title: 'Halaman Affiliate' },
];

const stepKeys: Array<{
    key: 'how_to_register' | 'how_commission_works' | 'how_to_withdraw';
    label: string;
}> = [
    { key: 'how_to_register', label: 'Cara Mendaftar' },
    { key: 'how_commission_works', label: 'Cara Mendapat Komisi' },
    { key: 'how_to_withdraw', label: 'Cara Penarikan' },
];
</script>

<template>
    <Head title="Halaman Affiliate" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex max-w-3xl flex-1 flex-col gap-6 p-6">
            <div>
                <h1 class="text-2xl font-bold">Halaman Affiliate</h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Kustomisasi konten halaman program affiliate yang tampil di
                    website.
                </p>
            </div>

            <div
                v-if="flash.success"
                class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700"
            >
                {{ flash.success }}
            </div>

            <form @submit.prevent="submit" class="flex flex-col gap-6">
                <!-- Hero -->
                <div class="flex flex-col gap-4 rounded-xl border bg-card p-5">
                    <div
                        class="flex items-center justify-between border-b pb-2"
                    >
                        <h2 class="font-semibold">Hero Section</h2>
                        <div class="flex items-center gap-2">
                            <span class="text-sm text-muted-foreground"
                                >Aktif</span
                            >
                            <div
                                class="relative inline-flex h-5 w-9 items-center"
                            >
                                <input
                                    id="is_active"
                                    type="checkbox"
                                    v-model="form.is_active"
                                    class="peer h-5 w-9 cursor-pointer appearance-none rounded-full bg-slate-200 transition-colors checked:bg-primary"
                                />
                                <span
                                    class="pointer-events-none absolute left-0.5 h-4 w-4 rounded-full bg-white shadow-sm transition-transform peer-checked:translate-x-4"
                                ></span>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label>Judul Utama</Label>
                        <Input
                            v-model="form.hero_title"
                            placeholder="Program Affiliate"
                        />
                        <p
                            v-if="form.errors.hero_title"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.hero_title }}
                        </p>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label>Subtitle</Label>
                        <Textarea
                            v-model="form.hero_subtitle"
                            rows="3"
                            placeholder="Deskripsi singkat program affiliate..."
                        />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label>Teks Tombol Daftar</Label>
                        <Input
                            v-model="form.cta_text"
                            placeholder="Daftar Sekarang"
                        />
                    </div>
                </div>

                <!-- Keuntungan -->
                <div class="flex flex-col gap-4 rounded-xl border bg-card p-5">
                    <div
                        class="flex items-center justify-between border-b pb-2"
                    >
                        <h2 class="font-semibold">
                            Keuntungan Menjadi Affiliate
                        </h2>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="addBenefit"
                            ><Plus class="mr-1 h-4 w-4" />Tambah</Button
                        >
                    </div>
                    <div
                        v-for="(b, i) in form.benefits"
                        :key="i"
                        class="flex items-start gap-2 rounded-lg border p-3"
                    >
                        <div class="grid flex-1 grid-cols-3 gap-2">
                            <Input
                                v-model="b.icon"
                                placeholder="Icon (emoji/nama)"
                            />
                            <Input v-model="b.title" placeholder="Judul" />
                            <Input
                                v-model="b.description"
                                placeholder="Deskripsi"
                            />
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="removeBenefit(i)"
                            class="shrink-0 text-red-500"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                    <p
                        v-if="!form.benefits.length"
                        class="py-2 text-center text-sm text-muted-foreground"
                    >
                        Belum ada keuntungan ditambahkan
                    </p>
                </div>

                <!-- Steps sections -->
                <div
                    v-for="sk in stepKeys"
                    :key="sk.key"
                    class="flex flex-col gap-4 rounded-xl border bg-card p-5"
                >
                    <div
                        class="flex items-center justify-between border-b pb-2"
                    >
                        <h2 class="font-semibold">{{ sk.label }}</h2>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="addStep(sk.key)"
                            ><Plus class="mr-1 h-4 w-4" />Tambah Langkah</Button
                        >
                    </div>
                    <div
                        v-for="(s, i) in form[sk.key] as Step[]"
                        :key="i"
                        class="flex items-start gap-2 rounded-lg border p-3"
                    >
                        <div
                            class="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-bold text-primary"
                        >
                            {{ i + 1 }}
                        </div>
                        <div class="flex flex-1 flex-col gap-2">
                            <Input
                                v-model="s.title"
                                placeholder="Judul langkah"
                            />
                            <Textarea
                                v-model="s.description"
                                rows="2"
                                placeholder="Deskripsi langkah..."
                            />
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="removeStep(sk.key, i)"
                            class="shrink-0 text-red-500"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                    <p
                        v-if="!(form[sk.key] as Step[]).length"
                        class="py-2 text-center text-sm text-muted-foreground"
                    >
                        Belum ada langkah ditambahkan
                    </p>
                </div>

                <!-- FAQ -->
                <div class="flex flex-col gap-4 rounded-xl border bg-card p-5">
                    <div
                        class="flex items-center justify-between border-b pb-2"
                    >
                        <h2 class="font-semibold">FAQ</h2>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="addFaq"
                            ><Plus class="mr-1 h-4 w-4" />Tambah FAQ</Button
                        >
                    </div>
                    <div
                        v-for="(f, i) in form.faq"
                        :key="i"
                        class="flex items-start gap-2 rounded-lg border p-3"
                    >
                        <div class="flex flex-1 flex-col gap-2">
                            <Input
                                v-model="f.question"
                                placeholder="Pertanyaan"
                            />
                            <Textarea
                                v-model="f.answer"
                                rows="2"
                                placeholder="Jawaban..."
                            />
                        </div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="removeFaq(i)"
                            class="shrink-0 text-red-500"
                        >
                            <Trash2 class="h-4 w-4" />
                        </Button>
                    </div>
                    <p
                        v-if="!form.faq.length"
                        class="py-2 text-center text-sm text-muted-foreground"
                    >
                        Belum ada FAQ
                    </p>
                </div>

                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="self-start"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                </Button>
            </form>
        </div>
    </AppLayout>
</template>
