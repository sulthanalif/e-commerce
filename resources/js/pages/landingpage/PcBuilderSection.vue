<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    HelpCircle,
    LayoutTemplate,
    ListOrdered,
    Plus,
    Save,
    Trash2,
} from 'lucide-vue-next';

interface StepItem {
    title: string;
    desc: string;
}

interface FaqItem {
    question: string;
    answer: string;
}

interface PcBuilderSectionData {
    id: string;
    hero_badge: string;
    hero_title: string;
    hero_desc: string | null;
    how_it_works: StepItem[];
    faq: FaqItem[];
}

const props = defineProps<{ data: PcBuilderSectionData }>();

const form = useForm({
    _method: 'PUT',
    hero_badge: props.data?.hero_badge ?? 'PC Configurator Gratis',
    hero_title: props.data?.hero_title ?? 'Rakit PC Impianmu',
    hero_desc: props.data?.hero_desc ?? '',
    how_it_works: props.data?.how_it_works?.length
        ? props.data.how_it_works
        : [],
    faq: props.data?.faq?.length ? props.data.faq : [],
});

const addStep = () => form.how_it_works.push({ title: '', desc: '' });
const removeStep = (i: number) => form.how_it_works.splice(i, 1);

const addFaq = () => form.faq.push({ question: '', answer: '' });
const removeFaq = (i: number) => form.faq.splice(i, 1);

const submit = () => {
    form.put(route('landingpage.pc-builder-section.update'), {
        preserveScroll: true,
    });
};

const breadcrumbs = [
    { title: 'Halaman Depan', href: '#' },
    { title: 'PC Builder', href: '#' },
];
</script>

<template>
    <Head title="PC Builder Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="space-y-6 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight">
                        PC Builder
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Kelola hero, "Cara Kerja", dan FAQ di halaman
                        /pc-builder.
                    </p>
                </div>
                <Button type="submit" :disabled="form.processing">
                    <Save class="mr-2 h-4 w-4" /> Simpan Perubahan
                </Button>
            </div>

            <!-- Hero -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base">
                        <LayoutTemplate class="h-4 w-4 text-primary" /> Hero
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div class="space-y-2">
                        <Label>Badge</Label>
                        <Input
                            v-model="form.hero_badge"
                            placeholder="PC Configurator Gratis"
                        />
                        <p
                            v-if="form.errors.hero_badge"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.hero_badge }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label>Judul</Label>
                        <Input
                            v-model="form.hero_title"
                            placeholder="Rakit PC Impianmu"
                        />
                        <p
                            v-if="form.errors.hero_title"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.hero_title }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <Label>Deskripsi</Label>
                        <Textarea
                            v-model="form.hero_desc"
                            :rows="3"
                            placeholder="Pilih budget dan kebutuhan..."
                            class="resize-none text-sm"
                        />
                        <p
                            v-if="form.errors.hero_desc"
                            class="text-xs text-destructive"
                        >
                            {{ form.errors.hero_desc }}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                <!-- Cara Kerja -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <ListOrdered class="h-4 w-4 text-primary" /> Cara
                            Kerja
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p class="text-xs text-muted-foreground">
                            Langkah-langkah yang ditampilkan di section "Cara
                            Kerja". Maks 6 langkah.
                        </p>

                        <div
                            v-for="(step, i) in form.how_it_works"
                            :key="i"
                            class="space-y-2 rounded-lg border p-3"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Langkah {{ i + 1 }}
                                </span>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-7 w-7 text-destructive"
                                    @click="removeStep(i)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                            <Input
                                v-model="form.how_it_works[i].title"
                                :placeholder="`Judul langkah ${i + 1}...`"
                                class="text-sm"
                            />
                            <Textarea
                                v-model="form.how_it_works[i].desc"
                                :placeholder="`Deskripsi langkah ${i + 1}...`"
                                :rows="2"
                                class="resize-none text-sm"
                            />
                        </div>

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="w-full gap-1.5"
                            :disabled="form.how_it_works.length >= 6"
                            @click="addStep"
                        >
                            <Plus class="h-3.5 w-3.5" /> Tambah Langkah
                        </Button>
                    </CardContent>
                </Card>

                <!-- FAQ -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <HelpCircle class="h-4 w-4 text-primary" />
                            Pertanyaan Seputar Rakit PC
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p class="text-xs text-muted-foreground">
                            Pertanyaan &amp; jawaban yang ditampilkan di section
                            FAQ. Maks 12 item.
                        </p>

                        <div
                            v-for="(item, i) in form.faq"
                            :key="i"
                            class="space-y-2 rounded-lg border p-3"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Pertanyaan {{ i + 1 }}
                                </span>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-7 w-7 text-destructive"
                                    @click="removeFaq(i)"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                            <Input
                                v-model="form.faq[i].question"
                                :placeholder="`Pertanyaan ${i + 1}...`"
                                class="text-sm"
                            />
                            <Textarea
                                v-model="form.faq[i].answer"
                                :placeholder="`Jawaban pertanyaan ${i + 1}...`"
                                :rows="2"
                                class="resize-none text-sm"
                            />
                        </div>

                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            class="w-full gap-1.5"
                            :disabled="form.faq.length >= 12"
                            @click="addFaq"
                        >
                            <Plus class="h-3.5 w-3.5" /> Tambah Pertanyaan
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </form>
    </AppLayout>
</template>
