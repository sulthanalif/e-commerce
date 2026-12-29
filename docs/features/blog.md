# Fitur: Blog

## Deskripsi

CMS blog dengan post, kategori, dan tag. Editor menggunakan Tiptap (rich text). Post bisa dilihat publik di `/blog/{slug}`.

---

## Files

| Komponen | Path |
|----------|------|
| Controller (CMS) | `app/Http/Controllers/Blog/BlogPostController.php` |
| Controller (CMS) | `app/Http/Controllers/Blog/BlogCategoryController.php` |
| Controller (CMS) | `app/Http/Controllers/Blog/BlogTagController.php` |
| Controller (publik) | `app/Http/Controllers/BlogController.php` |
| Service | `app/Services/BlogPostService.php` |
| Service | `app/Services/BlogCategoryService.php` |
| Service | `app/Services/BlogTagService.php` |
| Model | `app/Models/BlogPost.php` |
| Model | `app/Models/BlogPostView.php` |
| Model | `app/Models/BlogCategory.php` |
| Model | `app/Models/BlogTag.php` |
| Vue (CMS) | `resources/js/pages/blog/` |

---

## Struktur

```
BlogPost
├── title, slug (unik, SEO-friendly)
├── content (HTML dari Tiptap)
├── excerpt
├── campaign_name (opsional, dipakai event CTA GA4, lihat analytics.md)
├── thumbnail / featured_image
├── views_count (penghitung total pembaca)
├── is_published, published_at
├── BlogCategory (belongsToMany via blog_post_category)
├── BlogTag (belongsToMany via blog_post_tag)
└── BlogPostView (hasMany — log pembaca per hari / IP)
```

---

## Analisis & Tracking Pembaca (Blog Analytics)

- **Tracking Views:** Setiap pembaca membuka `/blog/{slug}`, sistem mencatat kunjungan harian unik per IP/User di tabel `blog_post_views` dan menambah counter `views_count` di artikel terkait dengan proteksi session anti-spam.
- **Admin Stats Overview:** Halaman kelola artikel CMS (`blogs.posts.index`) menampilkan 4 kartu metrik analitik:
  1. **Total Pembaca:** Akumulasi total views dari seluruh artikel.
  2. **Pembaca Hari Ini:** Total pembaca unik pada hari berjalan.
  3. **Artikel Terpopuler:** Artikel dengan jumlah pembaca terbanyak.
  4. **Status Publikasi:** Rasio artikel published dibanding total post.
- **Halaman Detail & Analisis Per Post (`blogs.posts.show`):**
  - **Metrik Kunjungan:** Total Views, Views Hari Ini, Views 7 Hari Terakhir, dan Views 30 Hari Terakhir.
  - **Grafik Tren:** Visualisasi interaktif grafik batang kunjungan harian selama 14 hari terakhir.
  - **Analisis Konten & Keterbacaan:** Estimasi waktu baca, jumlah kata, jumlah karakter, sub-judul (H2/H3), dan jumlah gambar.
  - **Distribusi Perangkat:** Proporsi pengunjung Desktop vs Mobile vs Tablet.
  - **Log Kunjungan Terbaru:** Tabel 10 aktivitas pembaca terakhir lengkap dengan waktu, masked IP, dan jenis perangkat.
- **Tampilan di Frontend Publik:** Jumlah pembaca ditampilkan pada header artikel di halaman detail (`BlogDetail.vue`) dan badge kartu artikel di halaman listing (`Blog.vue`).

---

## Route

| Route Name | URL | Deskripsi |
|-----------|-----|-----------|
| `blog` | GET `/blog` | Daftar blog publik |
| `blog.detail` | GET `/blog/{slug}` | Detail post publik |
| `blogs.posts.*` | `/blogs/posts` | CRUD CMS admin |
| `blogs.categories.*` | `/blogs/categories` | CRUD kategori |
| `blogs.tags.*` | `/blogs/tags` | CRUD tag |
| `blogs.upload-image` | POST `/blogs/upload-image` | Upload gambar via Tiptap |

---

## Permission yang Dibutuhkan

| Aksi | Permission |
|------|-----------|
| Lihat blog CMS | `blog-page` |
| Buat post | `blog-post-create` |
| Edit post | `blog-post-edit` |
| Hapus post | `blog-post-delete` |
| Kelola kategori | `blog-category-create/edit/delete` |
| Kelola tag | `blog-tag-create/edit/delete` |
