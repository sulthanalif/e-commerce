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
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDateTime } from '@/lib/utils';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BarChart3,
    BookOpen,
    Calendar,
    CheckCircle2,
    Clock,
    ExternalLink,
    Eye,
    FileText,
    Globe,
    Heading,
    Image as ImageIcon,
    Laptop,
    Pencil,
    Smartphone,
    Tablet,
    Tag,
    TrendingUp,
    User,
} from 'lucide-vue-next';
import { computed } from 'vue';

interface BlogCategory {
    id: string;
    name: string;
    slug: string;
}

interface BlogTag {
    id: string;
    name: string;
    slug: string;
}

interface BlogPost {
    id: string;
    title: string;
    slug: string;
    excerpt: string | null;
    content: string;
    featured_image: string | null;
    is_featured: boolean;
    views_count: number;
    meta_title: string | null;
    meta_description: string | null;
    status: 'draft' | 'published';
    published_at: string | null;
    reading_time: number;
    is_live: boolean;
    categories: BlogCategory[];
    tags: BlogTag[];
    author: { id: string; name: string; email?: string } | null;
    created_at: string;
    updated_at: string;
}

interface ChartItem {
    date: string;
    label: string;
    views: number;
}

interface DeviceBreakdown {
    desktop: number;
    mobile: number;
    tablet: number;
    other: number;
    desktop_pct: number;
    mobile_pct: number;
    tablet_pct: number;
}

interface RecentVisitor {
    id: string;
    user_name: string;
    ip_address: string;
    device: string;
    viewed_date: string;
    created_at: string;
}

interface PostAnalytics {
    total_views: number;
    views_today: number;
    views_last_7_days: number;
    views_last_30_days: number;
    reading_time: number;
    word_count: number;
    char_count: number;
    heading_count: number;
    image_count: number;
    chart_data: ChartItem[];
    device_breakdown: DeviceBreakdown;
    recent_visitors: RecentVisitor[];
}

const props = defineProps<{
    post: BlogPost;
    analytics: PostAnalytics;
}>();

const page = usePage();
const authPermissions = (page.props.auth as any).permissions as Record<
    string,
    boolean
>;
const canEdit = computed(() => !!authPermissions['blog-post-edit']);

const maxChartView = computed(() => {
    const max = Math.max(...props.analytics.chart_data.map((c) => c.views), 1);
    return Math.max(max, 5);
});

const breadcrumbs = [
    { title: 'Blog', href: route('blogs.posts.index') },
    { title: 'Post', href: route('blogs.posts.index') },
    { title: 'Detail & Analisis', href: '#' },
];

const imageUrl = (path: string | null) =>
    path ? `/storage/${path}` : null;
</script>

<template>
    <Head :title="`Analisis Post: ${post.title}`" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-1 flex-col gap-6 p-6">
            <!-- Top Header & Actions -->
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex items-start gap-3">
                    <Link :href="route('blogs.posts.index')">
                        <Button variant="outline" size="icon" class="h-9 w-9 shrink-0">
                            <ArrowLeft class="h-4 w-4" />
                        </Button>
                    </Link>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-bold tracking-tight line-clamp-1">
                                {{ post.title }}
                            </h1>
                            <Badge
                                variant="outline"
                                :class="
                                    post.is_live
                                        ? 'bg-emerald-100 text-emerald-700 border-emerald-200'
                                        : post.status === 'published'
                                          ? 'bg-yellow-100 text-yellow-700 border-yellow-200'
                                          : 'bg-slate-100 text-slate-500 border-slate-200'
                                "
                            >
                                {{
                                    post.is_live
                                        ? 'Published'
                                        : post.status === 'published'
                                          ? 'Terjadwal'
                                          : 'Draft'
                                }}
                            </Badge>
                            <Badge
                                v-if="post.is_featured"
                                variant="outline"
                                class="bg-blue-100 text-blue-700 border-blue-200"
                            >
                                Unggulan
                            </Badge>
                        </div>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Slug: <code class="rounded bg-muted px-1.5 py-0.5 text-xs">/blog/{{ post.slug }}</code>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <a
                        :href="route('blog.detail', post.slug)"
                        target="_blank"
                        rel="noopener"
                    >
                        <Button variant="outline" class="gap-1.5">
                            <ExternalLink class="h-4 w-4" /> Lihat di FE
                        </Button>
                    </a>
                    <Button
                        v-if="canEdit"
                        class="gap-1.5"
                        @click="router.visit(route('blogs.posts.edit', post.id))"
                    >
                        <Pencil class="h-4 w-4" /> Edit Post
                    </Button>
                </div>
            </div>

            <!-- 4 Metric Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card class="border shadow-sm">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400"
                        >
                            <Eye class="h-6 w-6" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground">
                                Total Pembaca
                            </p>
                            <h3 class="text-2xl font-bold tracking-tight">
                                {{ (analytics.total_views ?? 0).toLocaleString('id-ID') }}
                            </h3>
                            <p class="text-xs text-muted-foreground truncate">
                                Sepanjang waktu (all time)
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card class="border shadow-sm">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400"
                        >
                            <TrendingUp class="h-6 w-6" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground">
                                Pembaca Hari Ini
                            </p>
                            <h3 class="text-2xl font-bold tracking-tight">
                                {{ (analytics.views_today ?? 0).toLocaleString('id-ID') }}
                            </h3>
                            <p class="text-xs text-muted-foreground truncate">
                                Kunjungan unik hari ini
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card class="border shadow-sm">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400"
                        >
                            <Calendar class="h-6 w-6" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground">
                                7 Hari Terakhir
                            </p>
                            <h3 class="text-2xl font-bold tracking-tight">
                                {{ (analytics.views_last_7_days ?? 0).toLocaleString('id-ID') }}
                            </h3>
                            <p class="text-xs text-muted-foreground truncate">
                                Pembaca minggu ini
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card class="border shadow-sm">
                    <CardContent class="flex items-center gap-4 p-5">
                        <div
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-purple-50 text-purple-600 dark:bg-purple-950/50 dark:text-purple-400"
                        >
                            <BarChart3 class="h-6 w-6" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-muted-foreground">
                                30 Hari Terakhir
                            </p>
                            <h3 class="text-2xl font-bold tracking-tight">
                                {{ (analytics.views_last_30_days ?? 0).toLocaleString('id-ID') }}
                            </h3>
                            <p class="text-xs text-muted-foreground truncate">
                                Pembaca bulan ini
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Two Columns Main Layout -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- Left Column (8 cols): Trend Chart & Recent Visitors -->
                <div class="flex flex-col gap-6 lg:col-span-8">
                    <!-- Views Trend Chart -->
                    <Card class="border shadow-sm">
                        <CardHeader class="pb-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <CardTitle class="text-base font-semibold">
                                        Tren Kunjungan (14 Hari Terakhir)
                                    </CardTitle>
                                    <CardDescription>
                                        Statistik pembaca harian untuk artikel ini
                                    </CardDescription>
                                </div>
                                <Badge variant="secondary" class="gap-1 font-normal">
                                    <Eye class="h-3.5 w-3.5" /> 14 Hari
                                </Badge>
                            </div>
                        </CardHeader>
                        <CardContent class="pt-2">
                            <!-- Visual Bar Chart -->
                            <div class="flex h-48 items-end gap-2 pt-6 pb-2">
                                <div
                                    v-for="(item, idx) in analytics.chart_data"
                                    :key="idx"
                                    class="group relative flex flex-1 flex-col items-center justify-end h-full"
                                >
                                    <!-- Tooltip -->
                                    <div
                                        class="pointer-events-none absolute -top-8 z-10 hidden rounded bg-slate-900 px-2 py-1 text-[11px] font-medium text-white shadow group-hover:block whitespace-nowrap"
                                    >
                                        {{ item.label }}: {{ item.views }} pembaca
                                    </div>
                                    <!-- Bar -->
                                    <div
                                        class="w-full rounded-t-md transition-all duration-300 group-hover:opacity-80"
                                        :class="
                                            item.views > 0
                                                ? 'bg-blue-600 dark:bg-blue-500'
                                                : 'bg-muted'
                                        "
                                        :style="{
                                            height: `${Math.max((item.views / maxChartView) * 100, 4)}%`,
                                        }"
                                    ></div>
                                    <!-- Label -->
                                    <span class="mt-2 text-[10px] text-muted-foreground truncate w-full text-center">
                                        {{ item.label }}
                                    </span>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Recent Visitors Table -->
                    <Card class="border shadow-sm">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base font-semibold">
                                Log Kunjungan Terbaru
                            </CardTitle>
                            <CardDescription>
                                10 aktivitas pembaca terakhir pada artikel ini
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <div
                                v-if="analytics.recent_visitors.length === 0"
                                class="py-8 text-center text-sm text-muted-foreground"
                            >
                                Belum ada catatan kunjungan pembaca.
                            </div>
                            <div v-else class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="border-b text-left text-xs font-medium text-muted-foreground">
                                            <th class="pb-2.5 font-medium">Pembaca</th>
                                            <th class="pb-2.5 font-medium">Perangkat</th>
                                            <th class="pb-2.5 font-medium">IP Address</th>
                                            <th class="pb-2.5 font-medium text-right">Waktu Akses</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y text-xs">
                                        <tr
                                            v-for="visitor in analytics.recent_visitors"
                                            :key="visitor.id"
                                            class="hover:bg-muted/50 transition-colors"
                                        >
                                            <td class="py-2.5 font-medium flex items-center gap-1.5">
                                                <User class="h-3.5 w-3.5 text-muted-foreground" />
                                                {{ visitor.user_name }}
                                            </td>
                                            <td class="py-2.5">
                                                <Badge variant="outline" class="text-[10px] py-0 px-1.5 font-normal">
                                                    {{ visitor.device }}
                                                </Badge>
                                            </td>
                                            <td class="py-2.5 text-muted-foreground font-mono">
                                                {{ visitor.ip_address }}
                                            </td>
                                            <td class="py-2.5 text-right text-muted-foreground">
                                                {{ visitor.created_at }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Excerpt & Content Preview -->
                    <Card class="border shadow-sm">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base font-semibold">
                                Ringkasan Konten
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-4">
                            <div v-if="imageUrl(post.featured_image)" class="overflow-hidden rounded-lg border max-h-64">
                                <img
                                    :src="imageUrl(post.featured_image)!"
                                    :alt="post.title"
                                    class="w-full h-full object-cover"
                                />
                            </div>
                            <div v-if="post.excerpt" class="rounded-lg bg-muted/50 p-4 text-sm italic text-muted-foreground">
                                "{{ post.excerpt }}"
                            </div>
                        </CardContent>
                    </Card>
                </div>

                <!-- Right Column (4 cols): Content Metrics, Device Breakdown, SEO Info -->
                <div class="flex flex-col gap-6 lg:col-span-4">
                    <!-- Content & Readability Analysis -->
                    <Card class="border shadow-sm">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base font-semibold">
                                Analisis Konten &amp; Keterbacaan
                            </CardTitle>
                            <CardDescription>
                                Statistik komposisi tulisan artikel
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-3.5">
                            <div class="flex items-center justify-between text-sm">
                                <span class="flex items-center gap-2 text-muted-foreground">
                                    <Clock class="h-4 w-4" /> Estimasi Waktu Baca
                                </span>
                                <span class="font-semibold">{{ analytics.reading_time }} Menit</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="flex items-center gap-2 text-muted-foreground">
                                    <FileText class="h-4 w-4" /> Jumlah Kata
                                </span>
                                <span class="font-semibold">{{ analytics.word_count.toLocaleString('id-ID') }} kata</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="flex items-center gap-2 text-muted-foreground">
                                    <BookOpen class="h-4 w-4" /> Jumlah Karakter
                                </span>
                                <span class="font-semibold">{{ analytics.char_count.toLocaleString('id-ID') }}</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="flex items-center gap-2 text-muted-foreground">
                                    <Heading class="h-4 w-4" /> Sub-Judul (H2/H3)
                                </span>
                                <span class="font-semibold">{{ analytics.heading_count }} Bagian</span>
                            </div>
                            <div class="flex items-center justify-between text-sm">
                                <span class="flex items-center gap-2 text-muted-foreground">
                                    <ImageIcon class="h-4 w-4" /> Total Gambar
                                </span>
                                <span class="font-semibold">{{ analytics.image_count }} Gambar</span>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Device Breakdown -->
                    <Card class="border shadow-sm">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base font-semibold">
                                Distribusi Perangkat Pembaca
                            </CardTitle>
                            <CardDescription>
                                Proporsi pengunjung berdasarkan jenis device
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-4">
                            <!-- Desktop -->
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="flex items-center gap-1.5 font-medium">
                                        <Laptop class="h-3.5 w-3.5 text-blue-600" /> Desktop
                                    </span>
                                    <span class="font-semibold text-muted-foreground">
                                        {{ analytics.device_breakdown.desktop_pct }}% ({{ analytics.device_breakdown.desktop }})
                                    </span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        class="h-full bg-blue-600 rounded-full transition-all"
                                        :style="{ width: `${analytics.device_breakdown.desktop_pct}%` }"
                                    ></div>
                                </div>
                            </div>

                            <!-- Mobile -->
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="flex items-center gap-1.5 font-medium">
                                        <Smartphone class="h-3.5 w-3.5 text-emerald-600" /> Mobile / Smartphone
                                    </span>
                                    <span class="font-semibold text-muted-foreground">
                                        {{ analytics.device_breakdown.mobile_pct }}% ({{ analytics.device_breakdown.mobile }})
                                    </span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        class="h-full bg-emerald-600 rounded-full transition-all"
                                        :style="{ width: `${analytics.device_breakdown.mobile_pct}%` }"
                                    ></div>
                                </div>
                            </div>

                            <!-- Tablet -->
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="flex items-center gap-1.5 font-medium">
                                        <Tablet class="h-3.5 w-3.5 text-purple-600" /> Tablet
                                    </span>
                                    <span class="font-semibold text-muted-foreground">
                                        {{ analytics.device_breakdown.tablet_pct }}% ({{ analytics.device_breakdown.tablet }})
                                    </span>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        class="h-full bg-purple-600 rounded-full transition-all"
                                        :style="{ width: `${analytics.device_breakdown.tablet_pct}%` }"
                                    ></div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <!-- Post & SEO Metadata Info -->
                    <Card class="border shadow-sm">
                        <CardHeader class="pb-3">
                            <CardTitle class="text-base font-semibold">
                                Informasi &amp; SEO
                            </CardTitle>
                        </CardHeader>
                        <CardContent class="flex flex-col gap-3.5 text-sm">
                            <div>
                                <span class="text-xs font-medium text-muted-foreground">Penulis</span>
                                <p class="font-medium">{{ post.author?.name ?? '—' }}</p>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-muted-foreground">Kategori</span>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <Badge
                                        v-for="cat in post.categories"
                                        :key="cat.id"
                                        variant="secondary"
                                        class="text-xs"
                                    >
                                        {{ cat.name }}
                                    </Badge>
                                    <span v-if="post.categories.length === 0" class="text-muted-foreground">—</span>
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-muted-foreground">Tag</span>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    <Badge
                                        v-for="tg in post.tags"
                                        :key="tg.id"
                                        variant="outline"
                                        class="text-xs font-normal"
                                    >
                                        #{{ tg.name }}
                                    </Badge>
                                    <span v-if="post.tags.length === 0" class="text-muted-foreground">—</span>
                                </div>
                            </div>
                            <div>
                                <span class="text-xs font-medium text-muted-foreground">Tanggal Publikasi</span>
                                <p class="text-xs font-medium">{{ formatDateTime(post.published_at) }}</p>
                            </div>
                            <div v-if="post.meta_title">
                                <span class="text-xs font-medium text-muted-foreground">Meta Title</span>
                                <p class="text-xs font-medium text-muted-foreground">{{ post.meta_title }}</p>
                            </div>
                            <div v-if="post.meta_description">
                                <span class="text-xs font-medium text-muted-foreground">Meta Description</span>
                                <p class="text-xs text-muted-foreground">{{ post.meta_description }}</p>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
