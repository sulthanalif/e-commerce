<script setup lang="ts">
import LandingLayout from '@/layouts/LandingLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import DOMPurify from 'dompurify';
import { computed, ref } from 'vue';

const sanitize = (html: string) => DOMPurify.sanitize(html);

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
    views_count?: number;
    meta_title: string | null;
    meta_description: string | null;
    published_at: string | null;
    reading_time: number;
    categories: BlogCategory[];
    tags: BlogTag[];
    author: { id: string; name: string } | null;
}

const props = defineProps<{
    post: BlogPost;
    relatedPosts: BlogPost[];
}>();

const showAllCategories = ref(false);
const visibleCategories = computed(() => 
    showAllCategories.value ? props.post.categories : props.post.categories.slice(0, 10)
);

const imageUrl = (path: string | null) =>
    path ? `/storage/${path}` : 'https://placehold.co/1200x525?text=Blog';

const formatDate = (dateStr: string | null) => {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
};

const shareWA = () => {
    const url = window.location.href;
    window.open(
        'https://wa.me/?text=' +
            encodeURIComponent(props.post.title + ' - ' + url),
        '_blank',
        'noopener',
    );
};

const isCopied = ref(false);

const copyLink = async () => {
    const url = window.location.href;
    let successful = false;

    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(url);
            successful = true;
        } catch {
            successful = false;
        }
    }

    if (!successful) {
        const textArea = document.createElement('textarea');
        textArea.value = url;
        textArea.style.position = 'fixed';
        textArea.style.left = '-999999px';
        textArea.style.top = '-999999px';
        textArea.setAttribute('readonly', '');
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        textArea.setSelectionRange(0, 99999);
        try {
            successful = document.execCommand('copy');
        } catch {
            successful = false;
        }
        document.body.removeChild(textArea);
    }

    if (successful) {
        isCopied.value = true;
        setTimeout(() => {
            isCopied.value = false;
        }, 2000);
    }
};
</script>

<template>
    <LandingLayout>
        <Head>
            <title>{{ post.meta_title ?? post.title }}</title>
            <meta
                v-if="post.meta_description"
                name="description"
                :content="post.meta_description"
            />
        </Head>

        <main id="jp-main-content" class="jp-page-main">
            <!-- Breadcrumb -->
            <div class="jp-breadcrumb-wrap">
                <div class="jp-container">
                    <ol class="jp-breadcrumb-list">
                        <li class="jp-breadcrumb-item">
                            <Link href="/">Home</Link>
                        </li>
                        <li class="jp-breadcrumb-item">
                            <Link :href="route('blog')">Blog</Link>
                        </li>
                        <li
                            v-if="post.categories.length"
                            class="jp-breadcrumb-item"
                        >
                            <Link
                                :href="
                                    route('blog', {
                                        category: post.categories[0].slug,
                                    })
                                "
                                >{{ post.categories[0].name }}</Link
                            >
                        </li>
                        <li
                            class="jp-breadcrumb-item active"
                            aria-current="page"
                        >
                            {{ post.title }}
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Article Layout -->
            <section class="jp-section jp-section-sm" aria-label="Artikel blog">
                <div class="jp-container">
                    <div class="jp-article-layout">
                        <!-- Article Main -->
                        <article
                            itemscope
                            itemtype="https://schema.org/Article"
                        >
                            <!-- Article Header -->
                            <header class="jp-article-header">
                                <div
                                    v-if="post.categories.length"
                                    style="
                                        display: flex;
                                        gap: var(--jp-space-2);
                                        flex-wrap: wrap;
                                        margin-bottom: var(--jp-space-3);
                                    "
                                >
                                    <Link
                                        v-for="cat in post.categories"
                                        :key="cat.id"
                                        :href="
                                            route('blog', {
                                                category: cat.slug,
                                            })
                                        "
                                        class="jp-article-cat"
                                    >
                                        {{ cat.name }}
                                    </Link>
                                </div>
                                <h1
                                    class="jp-article-title"
                                    itemprop="headline"
                                >
                                    {{ post.title }}
                                </h1>
                                <div class="jp-article-meta">
                                    <span
                                        v-if="post.author"
                                        class="jp-article-meta-item"
                                    >
                                        <i
                                            class="fa-solid fa-user-tie"
                                            aria-hidden="true"
                                        ></i>
                                        {{ post.author.name }}
                                    </span>
                                    <span
                                        v-if="post.published_at"
                                        class="jp-article-meta-item"
                                    >
                                        <i
                                            class="fa-regular fa-calendar"
                                            aria-hidden="true"
                                        ></i>
                                        <time :datetime="post.published_at">{{
                                            formatDate(post.published_at)
                                        }}</time>
                                    </span>
                                    <span class="jp-article-meta-item">
                                        <i
                                            class="fa-regular fa-clock"
                                            aria-hidden="true"
                                        ></i>
                                        {{ post.reading_time }} menit baca
                                    </span>
                                    <span class="jp-article-meta-item">
                                        <i
                                            class="fa-regular fa-eye"
                                            aria-hidden="true"
                                        ></i>
                                        {{
                                            (
                                                post.views_count ?? 0
                                            ).toLocaleString('id-ID')
                                        }}
                                        pembaca
                                    </span>
                                </div>
                            </header>

                            <!-- Featured Image -->
                            <div
                                v-if="post.featured_image"
                                class="jp-article-featured-img"
                            >
                                <img
                                    :src="imageUrl(post.featured_image)"
                                    :alt="post.title"
                                    loading="eager"
                                    width="1200"
                                    height="525"
                                    itemprop="image"
                                />
                            </div>

                            <!-- Article Body -->
                            <!-- eslint-disable-next-line vue/no-v-html -->
                            <div
                                class="jp-article-body"
                                itemprop="articleBody"
                                v-html="sanitize(post.content)"
                            />

                            <!-- Tags -->
                            <div
                                v-if="post.tags.length"
                                style="
                                    display: flex;
                                    flex-wrap: wrap;
                                    gap: var(--jp-space-2);
                                    margin-top: var(--jp-space-8);
                                    padding-top: var(--jp-space-5);
                                    border-top: var(--jp-border-width) solid
                                        var(--jp-border-color);
                                "
                            >
                                <span
                                    style="
                                        font-size: var(--jp-text-sm);
                                        font-weight: var(--jp-fw-semibold);
                                        color: var(--jp-gray-700);
                                    "
                                    >Tags:</span
                                >
                                <Link
                                    v-for="tag in post.tags"
                                    :key="tag.id"
                                    :href="route('blog', { tag: tag.slug })"
                                    class="jp-tag"
                                >
                                    {{ tag.name }}
                                </Link>
                            </div>

                            <!-- Share Buttons -->
                            <div
                                class="jp-article-share"
                                role="complementary"
                                aria-label="Bagikan artikel"
                            >
                                <span class="jp-share-label"
                                    >Bagikan artikel ini:</span
                                >
                                <button
                                    class="jp-share-btn jp-share-btn-wa"
                                    type="button"
                                    aria-label="Bagikan via WhatsApp"
                                    @click="shareWA"
                                >
                                    <i
                                        class="fa-brands fa-whatsapp"
                                        aria-hidden="true"
                                    ></i>
                                    WhatsApp
                                </button>
                                <button
                                    class="jp-share-btn jp-share-btn-copy"
                                    type="button"
                                    aria-label="Salin link artikel"
                                    @click="copyLink"
                                >
                                    <i
                                        :class="isCopied ? 'fa-solid fa-check text-green-600' : 'fa-solid fa-link'"
                                        aria-hidden="true"
                                    ></i>
                                    {{ isCopied ? 'Tersalin!' : 'Salin Link' }}
                                </button>
                            </div>


                        </article>

                        <!-- Sidebar -->
                        <aside
                            class="jp-blog-sidebar"
                            aria-label="Sidebar artikel"
                        >
                            <!-- Related Posts -->
                            <div
                                v-if="relatedPosts.length"
                                class="jp-blog-widget"
                            >
                                <div class="jp-blog-widget-header">
                                    <h2 class="jp-blog-widget-title">
                                        Artikel Terkait
                                    </h2>
                                </div>
                                <div class="jp-blog-widget-body">
                                    <div
                                        v-for="related in relatedPosts"
                                        :key="related.id"
                                        class="jp-recent-post"
                                    >
                                        <div class="jp-recent-post-img">
                                            <img
                                                :src="
                                                    imageUrl(
                                                        related.featured_image,
                                                    )
                                                "
                                                :alt="related.title"
                                                loading="lazy"
                                            />
                                        </div>
                                        <div>
                                            <div class="jp-recent-post-title">
                                                <Link
                                                    :href="
                                                        route(
                                                            'blog.detail',
                                                            related.slug,
                                                        )
                                                    "
                                                    >{{ related.title }}</Link
                                                >
                                            </div>
                                            <div
                                                v-if="related.published_at"
                                                class="jp-recent-post-date"
                                            >
                                                <i
                                                    class="fa-regular fa-calendar"
                                                    aria-hidden="true"
                                                ></i>
                                                {{
                                                    formatDate(
                                                        related.published_at,
                                                    )
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Categories -->
                            <div
                                v-if="post.categories.length"
                                class="jp-blog-widget"
                            >
                                <div class="jp-blog-widget-header">
                                    <h2 class="jp-blog-widget-title">
                                        Kategori
                                    </h2>
                                </div>
                                <div
                                    class="jp-blog-widget-body flex flex-col gap-2 py-2"
                                >
                                    <Link
                                        v-for="cat in visibleCategories"
                                        :key="cat.id"
                                        :href="
                                            route('blog', {
                                                category: cat.slug,
                                            })
                                        "
                                        class="jp-blog-cat-chip block w-full text-left"
                                    >
                                        {{ cat.name }}
                                    </Link>
                                    <button 
                                        v-if="post.categories.length > 10" 
                                        @click="showAllCategories = !showAllCategories"
                                        class="text-sm text-blue-600 hover:underline text-left mt-2"
                                    >
                                        {{ showAllCategories ? 'Tampilkan Lebih Sedikit' : 'Lihat Lainnya...' }}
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

                    <!-- Related Posts (bottom) -->
                    <div
                        v-if="relatedPosts.length"
                        style="margin-top: var(--jp-space-10)"
                    >
                        <h2
                            class="jp-section-title"
                            style="
                                font-size: var(--jp-text-xl);
                                margin-bottom: var(--jp-space-6);
                            "
                        >
                            Artikel <span class="accent">Terkait</span>
                        </h2>
                        <div class="jp-blog-grid">
                            <article
                                v-for="related in relatedPosts"
                                :key="related.id"
                                class="jp-blog-card"
                            >
                                <div class="jp-blog-card-img">
                                    <Link
                                        :href="
                                            route('blog.detail', related.slug)
                                        "
                                    >
                                        <img
                                            :src="
                                                imageUrl(related.featured_image)
                                            "
                                            :alt="related.title"
                                            loading="lazy"
                                            width="400"
                                            height="225"
                                        />
                                    </Link>
                                </div>
                                <div class="jp-blog-card-body">
                                    <span
                                        v-if="related.categories.length"
                                        class="jp-blog-cat"
                                        >{{ related.categories[0].name }}</span
                                    >
                                    <h3 class="jp-blog-title">
                                        <Link
                                            :href="
                                                route(
                                                    'blog.detail',
                                                    related.slug,
                                                )
                                            "
                                            >{{ related.title }}</Link
                                        >
                                    </h3>
                                    <p
                                        v-if="related.excerpt"
                                        class="jp-blog-excerpt"
                                    >
                                        {{ related.excerpt }}
                                    </p>
                                    <div class="jp-blog-meta">
                                        <span v-if="related.published_at">
                                            <i
                                                class="fa-regular fa-calendar"
                                                aria-hidden="true"
                                            ></i>
                                            {{
                                                formatDate(related.published_at)
                                            }}
                                        </span>
                                        <Link
                                            :href="
                                                route(
                                                    'blog.detail',
                                                    related.slug,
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
                    </div>
                </div>
            </section>
        </main>
    </LandingLayout>
</template>

<style scoped>
:deep(.jp-article-body ul) {
    list-style-type: disc !important;
    padding-left: 1.5rem !important;
    margin-bottom: 1.25rem !important;
}

:deep(.jp-article-body ol) {
    list-style-type: decimal !important;
    padding-left: 1.5rem !important;
    margin-bottom: 1.25rem !important;
}

:deep(.jp-article-body li) {
    display: list-item !important;
    margin-bottom: 0.5rem !important;
}

:deep(.jp-article-body ul ul),
:deep(.jp-article-body ol ul) {
    list-style-type: circle !important;
    margin-top: 0.25rem !important;
    margin-bottom: 0 !important;
}

:deep(.jp-article-body ol ol),
:deep(.jp-article-body ul ol) {
    list-style-type: lower-latin !important;
    margin-top: 0.25rem !important;
    margin-bottom: 0 !important;
}
</style>
