<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import type { PaginatedResponse } from '@/types';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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
    featured_image: string | null;
    is_featured: boolean;
    views_count?: number;
    published_at: string | null;
    categories: BlogCategory[];
    author: { name: string } | null;
}

const props = defineProps<{
    posts: PaginatedResponse<BlogPost>;
    categories: BlogCategory[];
    tags: BlogTag[];
    filters: { search?: string; category?: string; tag?: string };
}>();

const searchQuery = ref(props.filters.search ?? '');
const activeCategory = ref(props.filters.category ?? '');
const activeTag = ref(props.filters.tag ?? '');

const applyFilter = (overrides: Record<string, string>) => {
    const params: Record<string, string> = {};
    if (searchQuery.value) params.search = searchQuery.value;
    if (activeCategory.value) params.category = activeCategory.value;
    if (activeTag.value) params.tag = activeTag.value;
    Object.assign(params, overrides);
    Object.keys(params).forEach((k) => {
        if (!params[k]) delete params[k];
    });
    router.get(route('blog'), params, { preserveState: true, replace: true });
};

const onSearch = () => applyFilter({});

const selectCategory = (slug: string) => {
    activeCategory.value = activeCategory.value === slug ? '' : slug;
    activeTag.value = '';
    applyFilter({ category: activeCategory.value, tag: '' });
};

const selectTag = (slug: string) => {
    activeTag.value = activeTag.value === slug ? '' : slug;
    applyFilter({ tag: activeTag.value });
};

const showAllCategories = ref(false);
const showAllTags = ref(false);

const visibleCategories = computed(() => 
    showAllCategories.value ? props.categories : props.categories.slice(0, 10)
);

const visibleTags = computed(() => 
    showAllTags.value ? props.tags : props.tags.slice(0, 10)
);

const goToPage = (url: string | null) => {
    if (url) router.visit(url, { preserveState: true, replace: true });
};

const goToPageNumber = (page: number | '...') => {
    if (page === '...' || page === props.posts.current_page) return;
    applyFilter({ page: String(page) });
};

const pageNumbers = computed(() => {
    const pages: (number | '...')[] = [];
    const total = props.posts.last_page;
    const current = props.posts.current_page;
    const delta = 2;
    if (total <= delta * 2 + 5) {
        for (let i = 1; i <= total; i++) pages.push(i);
    } else {
        pages.push(1);
        if (current > delta + 2) pages.push('...');
        for (
            let i = Math.max(2, current - delta);
            i <= Math.min(total - 1, current + delta);
            i++
        ) {
            pages.push(i);
        }
        if (current < total - delta - 1) pages.push('...');
        pages.push(total);
    }
    return pages;
});

const featuredPost = computed(
    () =>
        props.posts.data.find((p) => p.is_featured) ??
        props.posts.data[0] ??
        null,
);
const regularPosts = computed(() => {
    if (!featuredPost.value) return props.posts.data;
    return props.posts.data.filter((p) => p.id !== featuredPost.value!.id);
});

const imageUrl = (path: string | null) =>
    path ? `/storage/${path}` : 'https://placehold.co/600x375?text=Blog';

const formatDate = (dateStr: string | null) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};
</script>

<template>
    <LandingLayout>
        <Head>
            <title>Blog &amp; Tips PC — Jaya PC</title>
        </Head>

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            Blog
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Blog Header -->
            <div class="jp-blog-header">
                <div class="jp-container">
                    <div class="jp-blog-header-inner">
                        <div>
                            <div class="jp-section-label">
                                Artikel &amp; Tips
                            </div>
                            <h1 class="jp-shop-page-title">Blog Jaya PC</h1>
                            <p class="jp-shop-page-desc">
                                Review, panduan rakit PC, dan tips komponen
                                terlengkap
                            </p>

                            <!-- Category chips -->
                            <div
                                v-if="props.categories.length"
                                class="jp-blog-cat-filter"
                                role="navigation"
                                aria-label="Filter kategori blog"
                            >
                                <button
                                    type="button"
                                    :class="[
                                        'jp-blog-cat-chip',
                                        { active: !activeCategory },
                                    ]"
                                    @click="selectCategory('')"
                                >
                                    <i
                                        class="fa-solid fa-th-large"
                                        aria-hidden="true"
                                    ></i>
                                    Semua
                                </button>
                                <button
                                    v-for="cat in props.categories"
                                    :key="cat.id"
                                    type="button"
                                    :class="[
                                        'jp-blog-cat-chip',
                                        { active: activeCategory === cat.slug },
                                    ]"
                                    @click="selectCategory(cat.slug)"
                                >
                                    {{ cat.name }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Blog Content -->
            <section class="jp-section jp-section-sm" aria-label="Konten blog">
                <div class="jp-container">
                    <!-- Featured Article -->
                    <article
                        v-if="featuredPost && props.posts.current_page === 1"
                        class="jp-blog-featured"
                        aria-label="Artikel utama"
                    >
                        <div class="jp-blog-featured-img">
                            <Link
                                :href="route('blog.detail', featuredPost.slug)"
                            >
                                <img
                                    :src="imageUrl(featuredPost.featured_image)"
                                    :alt="featuredPost.title"
                                    loading="eager"
                                    width="600"
                                    height="375"
                                />
                            </Link>
                        </div>
                        <div class="jp-blog-featured-body">
                            <div
                                v-if="featuredPost.categories.length"
                                class="jp-blog-featured-label"
                            >
                                <i
                                    class="fa-solid fa-star"
                                    aria-hidden="true"
                                ></i>
                                {{ featuredPost.categories[0].name }}
                            </div>
                            <h2 class="jp-blog-featured-title">
                                <Link
                                    :href="
                                        route('blog.detail', featuredPost.slug)
                                    "
                                    >{{ featuredPost.title }}</Link
                                >
                            </h2>
                            <p
                                v-if="featuredPost.excerpt"
                                class="jp-blog-featured-excerpt"
                            >
                                {{ featuredPost.excerpt }}
                            </p>
                            <div class="jp-blog-featured-meta">
                                <span v-if="featuredPost.published_at">
                                    <i
                                        class="fa-regular fa-calendar"
                                        aria-hidden="true"
                                    ></i>
                                    {{ formatDate(featuredPost.published_at) }}
                                </span>
                                <span v-if="featuredPost.author">
                                    <i
                                        class="fa-regular fa-user"
                                        aria-hidden="true"
                                    ></i>
                                    {{ featuredPost.author.name }}
                                </span>
                                <span>
                                    <i
                                        class="fa-regular fa-eye"
                                        aria-hidden="true"
                                    ></i>
                                    {{
                                        (
                                            featuredPost.views_count ?? 0
                                        ).toLocaleString('id-ID')
                                    }}
                                </span>
                            </div>
                            <Link
                                :href="route('blog.detail', featuredPost.slug)"
                                class="jp-btn jp-btn-primary jp-btn-sm"
                                style="
                                    width: fit-content;
                                    margin-top: var(--jp-space-2);
                                "
                            >
                                Baca Selengkapnya
                                <i
                                    class="fa-solid fa-arrow-right"
                                    aria-hidden="true"
                                ></i>
                            </Link>
                        </div>
                    </article>

                    <!-- Blog Layout: Grid + Sidebar -->
                    <div class="jp-blog-layout">
                        <div>
                            <!-- Post Grid -->
                            <div
                                class="jp-blog-grid"
                                role="list"
                                aria-label="Daftar artikel blog"
                            >
                                <article
                                    v-for="post in regularPosts"
                                    :key="post.id"
                                    class="jp-blog-card"
                                    role="listitem"
                                >
                                    <div class="jp-blog-card-img">
                                        <Link
                                            :href="
                                                route('blog.detail', post.slug)
                                            "
                                        >
                                            <img
                                                :src="
                                                    imageUrl(
                                                        post.featured_image,
                                                    )
                                                "
                                                :alt="post.title"
                                                loading="lazy"
                                                width="400"
                                                height="225"
                                            />
                                        </Link>
                                    </div>
                                    <div class="jp-blog-card-body">
                                        <button
                                            v-if="post.categories.length"
                                            type="button"
                                            class="jp-blog-cat"
                                            @click="
                                                selectCategory(
                                                    post.categories[0].slug,
                                                )
                                            "
                                        >
                                            {{ post.categories[0].name }}
                                        </button>
                                        <h2 class="jp-blog-title">
                                            <Link
                                                :href="
                                                    route(
                                                        'blog.detail',
                                                        post.slug,
                                                    )
                                                "
                                                >{{ post.title }}</Link
                                            >
                                        </h2>
                                        <p
                                            v-if="post.excerpt"
                                            class="jp-blog-excerpt"
                                        >
                                            {{ post.excerpt }}
                                        </p>
                                        <div class="jp-blog-meta">
                                            <span v-if="post.published_at">
                                                <i
                                                    class="fa-regular fa-calendar"
                                                    aria-hidden="true"
                                                ></i>
                                                {{
                                                    formatDate(
                                                        post.published_at,
                                                    )
                                                }}
                                            </span>
                                            <span>
                                                <i
                                                    class="fa-regular fa-eye"
                                                    aria-hidden="true"
                                                ></i>
                                                {{
                                                    (
                                                        post.views_count ?? 0
                                                    ).toLocaleString('id-ID')
                                                }}
                                            </span>
                                            <Link
                                                :href="
                                                    route(
                                                        'blog.detail',
                                                        post.slug,
                                                    )
                                                "
                                                class="jp-blog-read-more ms-auto"
                                            >
                                                Baca
                                                <i
                                                    class="fa-solid fa-arrow-right"
                                                    aria-hidden="true"
                                                ></i>
                                            </Link>
                                        </div>
                                    </div>
                                </article>
                            </div>

                            <!-- Empty state -->
                            <div
                                v-if="props.posts.data.length === 0"
                                style="
                                    text-align: center;
                                    padding: var(--jp-space-12)
                                        var(--jp-space-4);
                                    color: var(--jp-gray-500);
                                "
                            >
                                <i
                                    class="fa-solid fa-newspaper"
                                    style="
                                        font-size: 2.5rem;
                                        display: block;
                                        margin-bottom: var(--jp-space-4);
                                        color: var(--jp-gray-300);
                                    "
                                    aria-hidden="true"
                                ></i>
                                Belum ada artikel.
                            </div>

                            <!-- Pagination -->
                            <nav
                                v-if="props.posts.last_page > 1"
                                aria-label="Navigasi halaman blog"
                                style="margin-top: var(--jp-space-8); display: flex; justify-content: center;"
                            >
                                <ul class="jp-pagination" role="list">
                                    <li
                                        :class="[
                                            'jp-page-item',
                                            { disabled: !props.posts.prev_page_url },
                                        ]"
                                    >
                                        <button
                                            type="button"
                                            class="jp-page-link"
                                            :disabled="!props.posts.prev_page_url"
                                            aria-label="Halaman sebelumnya"
                                            @click="goToPage(props.posts.prev_page_url)"
                                        >
                                            <i
                                                class="fa-solid fa-chevron-left"
                                                aria-hidden="true"
                                            ></i>
                                        </button>
                                    </li>
                                    <li
                                        v-for="(p, i) in pageNumbers"
                                        :key="i"
                                        :class="[
                                            'jp-page-item',
                                            {
                                                active: p === props.posts.current_page,
                                                disabled: p === '...',
                                            },
                                        ]"
                                    >
                                        <button
                                            type="button"
                                            class="jp-page-link"
                                            :disabled="p === '...'"
                                            :aria-current="
                                                p === props.posts.current_page
                                                    ? 'page'
                                                    : undefined
                                            "
                                            @click="goToPageNumber(p)"
                                        >
                                            {{ p }}
                                        </button>
                                    </li>
                                    <li
                                        :class="[
                                            'jp-page-item',
                                            { disabled: !props.posts.next_page_url },
                                        ]"
                                    >
                                        <button
                                            type="button"
                                            class="jp-page-link"
                                            :disabled="!props.posts.next_page_url"
                                            aria-label="Halaman berikutnya"
                                            @click="goToPage(props.posts.next_page_url)"
                                        >
                                            <i
                                                class="fa-solid fa-chevron-right"
                                                aria-hidden="true"
                                            ></i>
                                        </button>
                                    </li>
                                </ul>
                            </nav>
                        </div>

                        <!-- Sidebar -->
                        <aside
                            class="jp-blog-sidebar"
                            aria-label="Sidebar blog"
                        >
                            <!-- Widget: Cari Artikel -->
                            <div class="jp-blog-widget">
                                <div class="jp-blog-widget-header">
                                    <h3 class="jp-blog-widget-title">
                                        Cari Artikel
                                    </h3>
                                </div>
                                <div class="jp-blog-widget-body">
                                    <form
                                        style="position: relative"
                                        @submit.prevent="onSearch"
                                    >
                                        <input
                                            v-model="searchQuery"
                                            type="search"
                                            class="jp-form-control"
                                            placeholder="Cari artikel..."
                                            aria-label="Cari artikel blog"
                                            style="padding-right: 48px"
                                        />
                                        <!-- Tombol selebar 44px setinggi kolom: area sentuh cukup untuk jempol. -->
                                        <button
                                            type="submit"
                                            style="
                                                position: absolute;
                                                right: 0;
                                                top: 0;
                                                bottom: 0;
                                                width: 44px;
                                                min-height: 44px;
                                                display: flex;
                                                align-items: center;
                                                justify-content: center;
                                                background: none;
                                                border: none;
                                                color: var(--jp-gray-500);
                                                cursor: pointer;
                                                font-size: var(--jp-text-sm);
                                            "
                                            aria-label="Cari"
                                        >
                                            <i
                                                class="fa-solid fa-magnifying-glass"
                                                aria-hidden="true"
                                            ></i>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Widget: Kategori -->
                            <div
                                v-if="props.categories.length"
                                class="jp-blog-widget"
                            >
                                <div class="jp-blog-widget-header">
                                    <h3 class="jp-blog-widget-title">
                                        Kategori
                                    </h3>
                                </div>
                                <div
                                    class="jp-blog-widget-body flex flex-col gap-2 py-2"
                                >
                                    <button
                                        v-for="cat in visibleCategories"
                                        :key="cat.id"
                                        type="button"
                                        :class="[
                                            'jp-blog-cat-chip',
                                            {
                                                active:
                                                    activeCategory === cat.slug,
                                            },
                                        ]"
                                        class="w-full flex text-left"
                                        @click="selectCategory(cat.slug)"
                                    >
                                        {{ cat.name }}
                                    </button>
                                    <button 
                                        v-if="props.categories.length > 10" 
                                        @click="showAllCategories = !showAllCategories"
                                        class="text-sm text-blue-600 hover:underline text-left mt-2"
                                    >
                                        {{ showAllCategories ? 'Tampilkan Lebih Sedikit' : 'Lihat Lainnya...' }}
                                    </button>
                                </div>
                            </div>

                            <!-- Widget: Tag Populer -->
                            <div
                                v-if="props.tags.length"
                                class="jp-blog-widget"
                            >
                                <div class="jp-blog-widget-header">
                                    <h3 class="jp-blog-widget-title">Tag</h3>
                                </div>
                                <div class="jp-blog-widget-body">
                                    <div class="jp-tag-cloud">
                                        <button
                                            v-for="tag in visibleTags"
                                            :key="tag.id"
                                            type="button"
                                            :class="[
                                                'jp-tag',
                                                {
                                                    active:
                                                        activeTag === tag.slug,
                                                },
                                            ]"
                                            @click="selectTag(tag.slug)"
                                        >
                                            {{ tag.name }}
                                        </button>
                                    </div>
                                    <button 
                                        v-if="props.tags.length > 10" 
                                        @click="showAllTags = !showAllTags"
                                        class="text-sm text-blue-600 hover:underline mt-4 block"
                                    >
                                        {{ showAllTags ? 'Tampilkan Lebih Sedikit' : 'Lihat Lainnya...' }}
                                    </button>
                                </div>
                            </div>

                            <!-- PC Builder CTA -->
                            <div
                                style="
                                    background: var(--jp-primary);
                                    border-radius: var(--jp-radius-xl);
                                    padding: var(--jp-space-6);
                                    color: #fff;
                                    text-align: center;
                                    margin-top: 1.5rem;
                                "
                            >
                                <i
                                    class="fa-solid fa-screwdriver-wrench"
                                    style="
                                        font-size: 2rem;
                                        color: #ffffff;
                                        opacity: 0.9;
                                        margin-bottom: var(--jp-space-4);
                                        display: block;
                                    "
                                    aria-hidden="true"
                                ></i>
                                <h3
                                    style="
                                        font-size: var(--jp-text-base);
                                        font-weight: var(--jp-fw-bold);
                                        text-transform: uppercase;
                                        letter-spacing: var(--jp-ls-tight);
                                        margin-bottom: var(--jp-space-3);
                                        color: #ffffff !important;
                                    "
                                >
                                    Siap Rakit PC?
                                </h3>
                                <p
                                    style="
                                        font-size: var(--jp-text-xs);
                                        color: rgba(255, 255, 255, 0.85) !important;
                                        margin-bottom: var(--jp-space-4);
                                        line-height: var(--jp-lh-relaxed);
                                    "
                                >
                                    Gunakan PC Configurator kami untuk menemukan
                                    komponen terbaik sesuai budget.
                                </p>
                                <Link
                                    href="/pc-builder"
                                    class="jp-btn jp-btn-accent jp-btn-sm jp-btn-block"
                                    style="color: #ffffff !important;"
                                >
                                    <i
                                        class="fa-solid fa-screwdriver-wrench"
                                        aria-hidden="true"
                                    ></i>
                                    Mulai Konfigurasi
                                </Link>
                            </div>
                        </aside>
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>
