<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    BarChart3,
    MessageSquare,
    Plus,
    Save,
    Star,
    Trash2,
    TrendingUp,
} from 'lucide-vue-next';

interface TestimonialItem {
    stars: number;
    content: string;
    name: string;
    role: string;
    initials: string;
    color: string;
}

interface StatItem {
    label: string;
    value: string;
}

interface TestimonialData {
    id: string;
    subtitle: string;
    title: string;
    list: TestimonialItem[];
    rating_score: string;
    rating_count_text: string;
    stats: StatItem[];
}

const props = defineProps<{
    data: TestimonialData;
}>();

const form = useForm({
    _method: 'PUT',
    subtitle: props.data?.subtitle ?? 'DARI PELANGGAN KAMI',
    title: props.data?.title ?? 'APA KATA MEREKA',
    list: props.data?.list?.map((item) => ({
        ...item,
        color: item.color || 'bg-blue-600',
    })) ?? [
        {
            stars: 5,
            content: '',
            name: '',
            role: '',
            initials: '',
            color: 'bg-blue-600',
        },
    ],
    rating_score: props.data?.rating_score ?? '4.9',
    rating_count_text: props.data?.rating_count_text ?? 'dari 500+ ulasan',
    stats: props.data?.stats ?? [
        { label: 'PC TERJUAL', value: '5K+' },
        { label: 'TAHUN', value: '10+' },
        { label: 'PRODUK', value: '500+' },
    ],
});

// Management: Testimonials
const addTestimonial = () => {
    form.list.push({
        stars: 5,
        content: '',
        name: '',
        role: '',
        initials: '',
        color: 'bg-blue-600',
    });
};
const removeTestimonial = (index: number) => {
    form.list.splice(index, 1);
};

// Management: Stats
const addStat = () => {
    form.stats.push({ label: '', value: '' });
};
const removeStat = (index: number) => {
    form.stats.splice(index, 1);
};

const submit = () => {
    form.put(route('landingpage.testimonial.update'), {
        preserveScroll: true,
    });
};

const breadcrumbs = [{ title: 'Testimonial Settings', href: '#' }];
</script>

<template>
    <Head title="Testimonial Settings" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <form @submit.prevent="submit" class="space-y-8 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-3xl font-bold tracking-tight">
                        Pengaturan Testimoni
                    </h2>
                    <p class="text-sm text-muted-foreground italic">
                        Kelola ulasan pelanggan dan statistik kepercayaan Jaya
                        PC.
                    </p>
                </div>
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="px-8 shadow-lg shadow-primary/20"
                >
                    <Save class="mr-2 h-4 w-4" /> Simpan Perubahan
                </Button>
            </div>

            <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
                <div class="space-y-6">
                    <Card data-tour="lp-testimonial-rating">
                        <CardHeader>
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <TrendingUp class="h-4 w-4 text-blue-600" />
                                Ringkasan Rating
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <Label>Skor Rating</Label>
                                    <Input
                                        v-model="form.rating_score"
                                        placeholder="4.9"
                                    />
                                </div>
                                <div class="space-y-2">
                                    <Label>Total Ulasan</Label>
                                    <Input
                                        v-model="form.rating_count_text"
                                        placeholder="dari 500+ ulasan"
                                    />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card data-tour="lp-testimonial-stats">
                        <CardHeader
                            class="flex flex-row items-center justify-between space-y-0"
                        >
                            <CardTitle class="flex items-center gap-2 text-lg">
                                <BarChart3 class="h-4 w-4 text-blue-600" />
                                Statistik Kepercayaan
                            </CardTitle>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                @click="addStat"
                            >
                                <Plus class="h-4 w-4" />
                            </Button>
                        </CardHeader>
                        <CardContent class="space-y-4">
                            <div
                                v-for="(stat, index) in form.stats"
                                :key="index"
                                class="group flex items-end gap-2"
                            >
                                <div class="flex-1 space-y-2">
                                    <Label
                                        v-if="index === 0"
                                        class="text-[10px]"
                                        >Label</Label
                                    >
                                    <Input
                                        v-model="stat.label"
                                        placeholder="PC TERJUAL"
                                    />
                                </div>
                                <div class="w-24 space-y-2">
                                    <Label
                                        v-if="index === 0"
                                        class="text-[10px]"
                                        >Value</Label
                                    >
                                    <Input
                                        v-model="stat.value"
                                        placeholder="5K+"
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    size="icon"
                                    @click="removeStat(index)"
                                    v-if="form.stats.length > 1"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <div class="space-y-6 xl:col-span-2">
                    <Card data-tour="lp-testimonial-list">
                        <CardHeader class="border-b">
                            <div class="flex items-center justify-between">
                                <CardTitle
                                    class="flex items-center gap-2 text-lg"
                                >
                                    <MessageSquare
                                        class="h-4 w-4 text-blue-600"
                                    />
                                    Daftar Testimoni
                                </CardTitle>
                                <Button
                                    data-tour="lp-testimonial-add-btn"
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="addTestimonial"
                                >
                                    <Plus class="mr-1 h-3 w-3" /> Tambah
                                    Testimoni
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent class="space-y-6 pt-6">
                            <div
                                data-tour="lp-testimonial-header"
                                class="mb-4 grid grid-cols-2 gap-6"
                            >
                                <div class="space-y-2">
                                    <Label>Subtitle Section</Label>
                                    <Input v-model="form.subtitle" />
                                </div>
                                <div class="space-y-2">
                                    <Label>Title Section</Label>
                                    <Input v-model="form.title" />
                                </div>
                            </div>

                            <Separator />

                            <div class="grid grid-cols-1 gap-6">
                                <div
                                    v-for="(item, index) in form.list"
                                    :key="index"
                                    class="group relative space-y-4 rounded-xl border bg-slate-50/50 p-6 transition-all hover:border-blue-200"
                                >
                                    <button
                                        @click="removeTestimonial(index)"
                                        type="button"
                                        class="absolute top-4 right-4 text-destructive opacity-0 transition-opacity group-hover:opacity-100"
                                    >
                                        <Trash2 class="h-4 w-4" />
                                    </button>

                                    <div
                                        class="grid grid-cols-1 gap-6 md:grid-cols-12"
                                    >
                                        <div class="space-y-4 md:col-span-4">
                                            <div
                                                class="flex items-center gap-4"
                                            >
                                                <div class="flex-1 space-y-2">
                                                    <Label class="text-[10px]"
                                                        >Inisial</Label
                                                    >
                                                    <Input
                                                        v-model="item.initials"
                                                        placeholder="RH"
                                                        maxlength="3"
                                                    />
                                                </div>
                                                <div class="flex-1 space-y-2">
                                                    <Label class="text-[10px]"
                                                        >Warna Avatar</Label
                                                    >
                                                    <select
                                                        v-model="item.color"
                                                        class="h-10 w-full rounded-md border px-3 text-sm"
                                                    >
                                                        <option
                                                            value="bg-blue-600"
                                                        >
                                                            Biru
                                                        </option>
                                                        <option
                                                            value="bg-orange-600"
                                                        >
                                                            Oranye
                                                        </option>
                                                        <option
                                                            value="bg-green-600"
                                                        >
                                                            Hijau
                                                        </option>
                                                        <option
                                                            value="bg-purple-600"
                                                        >
                                                            Ungu
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="space-y-2">
                                                <Label>Nama Lengkap</Label>
                                                <Input
                                                    v-model="item.name"
                                                    placeholder="Rizky Hamdani"
                                                />
                                            </div>
                                            <div class="space-y-2">
                                                <Label>Peran / Lokasi</Label>
                                                <Input
                                                    v-model="item.role"
                                                    placeholder="Gamer — Jakarta"
                                                />
                                            </div>
                                        </div>

                                        <div class="space-y-4 md:col-span-8">
                                            <div
                                                class="flex items-center justify-between"
                                            >
                                                <Label>Isi Kesaksian</Label>
                                                <div class="flex gap-1">
                                                    <Star
                                                        v-for="i in 5"
                                                        :key="i"
                                                        @click="item.stars = i"
                                                        :class="[
                                                            'h-4 w-4 cursor-pointer transition-colors',
                                                            i <= item.stars
                                                                ? 'fill-orange-400 text-orange-400'
                                                                : 'text-slate-300',
                                                        ]"
                                                    />
                                                </div>
                                            </div>
                                            <Textarea
                                                v-model="item.content"
                                                rows="4"
                                                placeholder="Ketik ulasan di sini..."
                                                class="italic"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Preview Publik -->
                    <div
                        data-tour="lp-testimonial-preview"
                        class="overflow-hidden rounded-2xl border border-slate-200 shadow-sm"
                    >
                        <div
                            class="flex items-center gap-2 border-b border-slate-200 bg-slate-100 px-4 py-2.5"
                        >
                            <div class="flex gap-1.5">
                                <span
                                    class="h-3 w-3 rounded-full bg-red-400"
                                ></span>
                                <span
                                    class="h-3 w-3 rounded-full bg-yellow-400"
                                ></span>
                                <span
                                    class="h-3 w-3 rounded-full bg-green-400"
                                ></span>
                            </div>
                            <span
                                class="mx-auto font-mono text-xs text-slate-400"
                                >preview — Testimoni di halaman publik</span
                            >
                        </div>
                        <div
                            class="pointer-events-none select-none"
                            style="background: #fff; padding: 2rem 1.5rem"
                        >
                            <!-- Section header -->
                            <div
                                style="
                                    text-align: center;
                                    margin-bottom: 1.5rem;
                                "
                            >
                                <div
                                    style="
                                        display: inline-flex;
                                        align-items: center;
                                        border: 1px solid #dbeafe;
                                        background: #eff6ff;
                                        border-radius: 999px;
                                        padding: 0.15rem 0.65rem;
                                        font-size: 0.58rem;
                                        font-weight: 700;
                                        color: #1d4ed8;
                                        letter-spacing: 0.1em;
                                        text-transform: uppercase;
                                        margin-bottom: 0.5rem;
                                    "
                                >
                                    {{ form.subtitle || 'Kata Pelanggan Kami' }}
                                </div>
                                <h3
                                    style="
                                        font-size: 1.35rem;
                                        font-weight: 900;
                                        color: #111827;
                                    "
                                >
                                    {{ form.title || 'Review Nyata' }}
                                </h3>
                            </div>

                            <!-- Testimonial Cards Grid -->
                            <div
                                style="
                                    display: grid;
                                    grid-template-columns: repeat(3, 1fr);
                                    gap: 0.65rem;
                                    margin-bottom: 1.25rem;
                                "
                            >
                                <div
                                    v-for="(testi, idx) in form.list.slice(
                                        0,
                                        6,
                                    )"
                                    :key="idx"
                                    style="
                                        background: #f8fafc;
                                        border-radius: 0.65rem;
                                        border: 1px solid #e2e8f0;
                                        padding: 0.85rem 0.75rem;
                                    "
                                >
                                    <!-- Stars -->
                                    <div
                                        style="
                                            display: flex;
                                            gap: 0.2rem;
                                            margin-bottom: 0.5rem;
                                        "
                                    >
                                        <span
                                            v-for="s in 5"
                                            :key="s"
                                            :style="`font-size:.6rem;color:${s <= testi.stars ? '#f59e0b' : '#e2e8f0'};`"
                                            >★</span
                                        >
                                    </div>
                                    <!-- Quote -->
                                    <p
                                        style="
                                            font-size: 0.58rem;
                                            color: #374151;
                                            line-height: 1.55;
                                            margin-bottom: 0.65rem;
                                            font-style: italic;
                                        "
                                    >
                                        "{{
                                            testi.content
                                                ? testi.content.slice(0, 90) +
                                                  (testi.content.length > 90
                                                      ? '...'
                                                      : '')
                                                : 'Isi ulasan pelanggan akan tampil di sini.'
                                        }}"
                                    </p>
                                    <!-- Author -->
                                    <div
                                        style="
                                            display: flex;
                                            align-items: center;
                                            gap: 0.5rem;
                                        "
                                    >
                                        <div
                                            :class="[
                                                testi.color || 'bg-blue-600',
                                            ]"
                                            style="
                                                width: 1.75rem;
                                                height: 1.75rem;
                                                border-radius: 50%;
                                                display: flex;
                                                align-items: center;
                                                justify-content: center;
                                                font-size: 0.55rem;
                                                font-weight: 700;
                                                color: #fff;
                                                flex-shrink: 0;
                                            "
                                        >
                                            {{ testi.initials || '??' }}
                                        </div>
                                        <div>
                                            <div
                                                style="
                                                    font-size: 0.62rem;
                                                    font-weight: 700;
                                                    color: #111827;
                                                "
                                            >
                                                {{
                                                    testi.name ||
                                                    'Nama Pelanggan'
                                                }}
                                            </div>
                                            <div
                                                style="
                                                    font-size: 0.55rem;
                                                    color: #6b7280;
                                                "
                                            >
                                                {{ testi.role || 'Lokasi' }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Stats Bar -->
                            <div
                                style="
                                    background: #f4f6fa;
                                    border-radius: 0.65rem;
                                    padding: 0.85rem 1rem;
                                    display: flex;
                                    flex-wrap: wrap;
                                    gap: 1.5rem;
                                    justify-content: center;
                                    align-items: center;
                                "
                            >
                                <div style="text-align: center">
                                    <div
                                        style="
                                            font-size: 1.1rem;
                                            font-weight: 900;
                                            color: #111827;
                                        "
                                    >
                                        {{ form.rating_score }}
                                    </div>
                                    <div
                                        style="
                                            display: flex;
                                            gap: 0.1rem;
                                            justify-content: center;
                                            margin: 0.1rem 0;
                                        "
                                    >
                                        <span
                                            v-for="s in 5"
                                            :key="s"
                                            style="
                                                font-size: 0.65rem;
                                                color: #f59e0b;
                                            "
                                            >★</span
                                        >
                                    </div>
                                    <div
                                        style="
                                            font-size: 0.55rem;
                                            color: #6b7280;
                                            text-transform: uppercase;
                                            letter-spacing: 0.05em;
                                        "
                                    >
                                        {{ form.rating_count_text }}
                                    </div>
                                </div>
                                <div
                                    v-for="(s, i) in form.stats"
                                    :key="i"
                                    style="text-align: center"
                                >
                                    <div
                                        style="
                                            font-size: 1.1rem;
                                            font-weight: 900;
                                            color: #111827;
                                        "
                                    >
                                        {{ s.value }}
                                    </div>
                                    <div
                                        style="
                                            font-size: 0.55rem;
                                            color: #6b7280;
                                            font-weight: 600;
                                            text-transform: uppercase;
                                            letter-spacing: 0.05em;
                                        "
                                    >
                                        {{ s.label }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </AppLayout>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}
</style>
