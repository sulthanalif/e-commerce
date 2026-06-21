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
├── thumbnail
├── is_published, published_at
├── BlogCategory (belongsToMany via blog_post_category)
└── BlogTag (belongsToMany via blog_post_tag)
```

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
