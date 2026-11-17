# Database Schema

Semua tabel custom menggunakan **ULID primary key**. Pengecualian: tabel Spatie Permission.

---

## Tabel Utama & Relasi

### users
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | bigint AI | PK (Laravel default) |
| name | string | |
| email | string unique | |
| password | string | |
| email_verified_at | timestamp nullable | |
| is_active | bool default true | Middleware `active` mengecek ini |
| two_factor_secret | text nullable | |
| two_factor_recovery_codes | text nullable | |
| remember_token | string nullable | |
| created_at, updated_at | timestamps | |

Relasi: `hasOne(Affiliate)`, roles/permissions via Spatie pivot

---

### addresses
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | ULID | PK |
| user_id | ULID FK | → users |
| label | string | Rumah, Kantor, dll |
| slug | string | |
| receiver_name | string | |
| phone_number | string | |
| province, city, district | string | Nama dari API wilayah |
| village | string nullable | Kelurahan/desa (sejak 29 Sep 2026) |
| postal_code | string | |
| full_address | text | |
| is_default | bool | |
| shipper_area_id | string nullable | Area Shipper level kelurahan (lihat `features/shipping.md`) |

---

### categories
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| parent_id | ULID nullable FK → categories |
| name | string |
| slug | string unique |
| image | string nullable |

---

### brands
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| name | string |
| slug | string unique |
| logo | string nullable |

---

### products
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | ULID PK | |
| category_id | ULID FK | → categories |
| brand_id | ULID FK | → brands |
| name | string | |
| slug | string unique | |
| description | text nullable | |
| specifications | text nullable | JSON atau HTML |
| product_code | string nullable | Kode internal |
| online_code | string nullable | Kode penjualan online |
| performance_data | JSON nullable | Untuk PC builder scoring |

### category_product / brand_product
Kategori/brand tambahan, khusus filter & pencarian toko. PK gabungan (`product_id`, `category_id` / `brand_id`), cascade delete dua arah. Lihat `docs/features/catalog.md` → Kategori & brand tambahan.

---

### product_skus
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | ULID PK | |
| product_id | ULID FK | → products |
| sku_code | string unique | |
| price | bigint | Harga dalam rupiah |
| stock | integer | |
| warehouse_sku | string nullable | |
| weight | decimal nullable | gram |
| length, width, height | decimal nullable | cm |
| image_id | ULID nullable FK | → product_images |

---

### product_images
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| product_id | ULID FK → products |
| path | string |
| order | integer |

---

### product_attributes & product_attribute_values
Untuk variasi produk (warna, ukuran, dll).

---

### product_reviews
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | ULID PK | |
| product_id | ULID FK | → products |
| order_item_id | ULID nullable FK | Verifikasi pembelian |
| user_id | ULID nullable FK | |
| rating | tinyint | 1-5 |
| content | text | |
| media | JSON nullable | Gambar review |
| is_approved | bool | |

---

### orders
| Kolom | Tipe | Keterangan |
|-------|------|-----------|
| id | ULID PK | |
| order_number | string unique | Format: ORD-YYYYMMDD-XXXX |
| user_id | ULID nullable FK | null = guest |
| address_id | ULID nullable FK | Alamat pengiriman |
| affiliate_id | ULID nullable FK | Affiliate yang dapat komisi |
| sales_id | ULID nullable FK | Admin sales yang input |
| status | enum | pending\|waiting_confirmation\|processing\|shipped\|delivered\|completed\|cancelled |
| payment_method | string | midtrans\|bank_transfer |
| subtotal | decimal(15,2) | |
| shipping_cost | decimal(15,2) | |
| tax_amount | decimal(15,2) | |
| service_fee | decimal(15,2) | |
| total_amount | decimal(15,2) | |
| voucher_id | ULID nullable FK | Voucher produk |
| shipping_voucher_id | ULID nullable FK | Voucher ongkir |
| voucher_discount | decimal(15,2) | |
| shipping_voucher_discount | decimal(15,2) | |
| midtrans_token | string nullable | Snap token |
| midtrans_order_id | string nullable | |
| midtrans_payment_type | string nullable | |
| midtrans_payment_details | JSON nullable | |
| shipper_order_id | string nullable | |
| awb_number | string nullable | |
| shipper_tracking_data | JSON nullable | |
| pickup_requested_at | timestamp nullable | |
| access_token | string nullable | Untuk guest order |
| guest_name, guest_email, guest_phone | string nullable | Guest fields |
| shipping_address | JSON | Snapshot alamat saat order |

---

### order_items
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| order_id | ULID FK → orders |
| product_sku_id | ULID nullable FK → product_skus |
| product_name | string (snapshot) |
| sku_code | string (snapshot) |
| price | decimal |
| quantity | integer |
| discount_item_id | ULID nullable FK → discount_items |
| discount_amount | decimal |

---

### order_status_histories
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| order_id | ULID FK → orders |
| status | string |
| notes | text nullable |
| created_by | ULID nullable FK → users |

---

### vouchers
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| code | string unique |
| type | enum: product\|shipping |
| discount_type | enum: percentage\|fixed |
| discount_value | decimal |
| min_purchase | decimal |
| max_discount | decimal nullable |
| start_date | datetime |
| end_date | datetime |
| usage_limit | integer nullable |
| usage_count | integer default 0 |
| is_active | bool |
| is_new_user_only | bool |

Relasi pivot: `voucher_products` (many-to-many dengan product_skus)

---

### discounts & discount_items
| Kolom (discounts) | Tipe |
|-------|------|
| id | ULID PK |
| name | string |
| start_date, end_date | date |
| is_active | bool |

| Kolom (discount_items) | Tipe |
|-------|------|
| id | ULID PK |
| discount_id | ULID FK → discounts |
| product_sku_id | ULID FK → product_skus |
| discount_type | enum: percentage\|fixed |
| discount_value | decimal |
| max_qty | integer nullable |

---

### store_settings
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| key | string unique |
| value | text nullable |

Lihat semua key di [`docs/settings.md`](settings.md).

---

### affiliates
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| user_id | ULID unique FK → users |
| referral_code | string unique |
| status | enum: pending\|active\|suspended |
| bank_name | string nullable |
| bank_account_number | string nullable |
| bank_account_name | string nullable |
| bio | text nullable |
| nik | string nullable |
| commission_rate | decimal(5,2) nullable |
| approved_at | timestamp nullable |

---

### affiliate_commissions
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| affiliate_id | ULID FK → affiliates |
| order_id | ULID unique FK → orders |
| order_total | decimal(15,2) |
| commission_rate | decimal(5,2) |
| commission_amount | decimal(15,2) |
| status | enum: pending\|approved\|paid\|cancelled |

---

### affiliate_commission_items
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| commission_id | ULID FK → affiliate_commissions |
| order_item_id | ULID FK → order_items |
| product_sku_id | ULID FK → product_skus |
| commission_rate | decimal(5,2) |
| commission_amount | decimal(15,2) |
| source | string (rule yang dipakai) |

---

### affiliate_withdrawals
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| affiliate_id | ULID FK → affiliates |
| amount | decimal(15,2) |
| status | enum: pending\|approved\|rejected\|paid |
| bank_name, bank_account_number, bank_account_name | string (snapshot) |
| admin_notes | text nullable |

---

### affiliate_bank_accounts
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| affiliate_id | ULID FK → affiliates |
| bank_name | string |
| account_number | string |
| account_name | string |
| is_default | bool |

---

### affiliate_commission_rules
Aturan komisi override berdasarkan kategori/brand/SKU/affiliate tertentu.

Pivot tables: `affiliate_commission_rule_categories`, `affiliate_commission_rule_brands`, `affiliate_commission_rule_skus`, `affiliate_commission_rule_affiliates`

---

### affiliate_sku_rates
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| sku_code | string unique |
| commission_rate | decimal(5,2) |

---

### clipper_jobs
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| title | string(255) |
| description | text nullable |
| video_url | string nullable — video referensi dari admin |
| deadline | date |
| rate_per_thousand | decimal(10,2) nullable — null = pakai StoreSetting |
| status | enum: draft\|active\|closed |
| created_by | ULID FK → users |

---

### clipper_submissions
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| affiliate_id | ULID FK → affiliates |
| clipper_job_id | ULID FK → clipper_jobs nullable |
| title | string(255) |
| description | text nullable |
| video_url | string(500) |
| platform | enum: youtube\|tiktok\|instagram\|facebook\|vimeo\|other |
| video_id | string(100) nullable |
| status | enum: pending\|approved\|rejected\|flagged |
| safety_status | enum: unknown\|safe\|unsafe |
| view_count | bigint default 0 |
| last_fetched_at | timestamp nullable |
| rate_per_thousand | decimal(10,2) nullable |
| payment_amount | decimal(15,2) nullable |
| payment_status | enum: unpaid\|paid |
| admin_notes | text nullable |

---

### blog_posts
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| title | string |
| slug | string unique |
| content | longtext (HTML dari Tiptap) |
| excerpt | text nullable |
| thumbnail | string nullable |
| is_published | bool |
| published_at | timestamp nullable |

Pivot: `blog_post_category`, `blog_post_tag`

---

### job_postings
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| job_category_id | ULID FK |
| title, slug | string |
| description, requirements, benefits | text |
| location | string |
| type | enum: fulltime\|parttime\|contract\|intern |
| salary_min, salary_max | integer nullable |
| is_active | bool |
| expired_at | datetime nullable |

---

### job_applications
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| job_posting_id | ULID FK |
| applicant_name, email, phone | string |
| cv_file_path | string |
| cover_letter | text nullable |
| status | enum: pending\|reviewing\|interview\|accepted\|rejected |
| interview_date | datetime nullable |
| interview_notes | text nullable |
| status_updated_by | ULID nullable FK → users |

---

### activity_logs
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| user_id | ULID nullable FK → users |
| module | string |
| action | string |
| description | text |
| subject_type | string nullable (model class) |
| subject_id | string nullable (ULID) |
| properties | json nullable — detail perubahan: `{changes:[{label,before,after}], items:[{label,changes:[]}], total, truncated}`, maks 200 item |

---

### ip_blacklists
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| ip_address | string unique |
| reason | text nullable |
| is_active | bool |
| created_by | ULID nullable FK → users |

---

### user_points
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| user_id | ULID FK → users |
| type | enum: earn\|redeem\|adjustment |
| points | integer (positif masuk, negatif keluar) |
| note | string nullable |
| order_id | ULID nullable FK → orders |

### point_rewards
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| product_id | ULID nullable FK → products (null = hadiah buatan sendiri, atau produknya dihapus) |
| name, description, image | string / text / path nullable (image kosong + product_id = pakai gambar produk) |
| points_cost | unsigned int |
| stock | unsigned int nullable (null = tanpa batas) |
| is_active, order | bool, unsigned int |

### point_redemptions
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| user_id | ULID FK → users |
| point_reward_id | ULID nullable FK → point_rewards (null kalau hadiah dihapus) |
| reward_name | string (salinan nama hadiah) |
| points | unsigned int |
| status | enum: pending\|processing\|completed\|rejected |
| admin_note | string nullable |

### point_checkins
| Kolom | Tipe |
|-------|------|
| id | ULID PK |
| user_id | ULID FK → users |
| checked_on | date, unique bersama user_id (satu check-in per hari) |
| streak | unsigned smallint (hari ke berapa berturut-turut) |
| points | unsigned int (poin yang diberikan, termasuk bonus) |

---

### pc_builder_categories
Bentuk rakitan PC — `name`, `description`, `is_active`. Tiga baris bawaan (PC, PC Mini,
PC AIO) dibuat langsung oleh migration, bukan seeder, karena migration berikutnya butuh
id "PC" untuk backfill. Sumbu **terpisah** dari `pc_packages.type` (gaming/office/dst)
yang menyatakan peruntukan, bukan bentuk.

---

### pc_packages & pc_package_items
Preset rakitan PC (lihat [pc-builder.md](features/pc-builder.md)).

`builder_category_id` nullable FK → `pc_builder_categories`. Wajib diisi untuk paket
bikinan admin (divalidasi di controller); build milik pelanggan (`user_id` terisi)
membiarkannya null karena halaman "Rakit Sendiri" tidak memilih bentuk rakitan.

`pc_package_items` boleh punya **beberapa baris untuk `component_slot` yang sama**
(slot `ram` & `ssd`), masing-masing dengan kolom `quantity`.

---

### product_compatibilities
Pasangan komponen yang cocok, **di-scope per kategori builder**:
`builder_category_id` + `product_id` + `compatible_product_id`, unique `pc_compat_unique`.
Produk yang sama bisa punya daftar pasangan berbeda di PC vs PC Mini.

Tiap pasangan disimpan dua baris (bolak-balik) supaya lookup jalan dari sisi mana pun;
`is_primary` menandai baris milik anchor — sisi itulah yang tampil di daftar admin.

Index `pc_compat_product_idx` ada khusus supaya FK `product_id` tetap punya index setelah
unique lama `(product_id, compatible_product_id)` dibuang.

---

### Landing Page Tables

| Tabel | Model | Deskripsi |
|-------|-------|-----------|
| headers | Header | Section hero/banner atas |
| gaming_pcs | GamingPc | Section gaming PC |
| searching_categories | SearchingCategory | Kategori shortcut search |
| featured_sections | FeaturedSection | Produk pilihan |
| why_choose_us | WhyChooseUs | Section keunggulan |
| testimonials | Testimonial | Testimoni pelanggan |
| footers | Footer | Konten footer |
| partner_brand_sections | PartnerBrandSection | Brand partner |
| help_supports | HelpSupport | Info bantuan + jam operasional |
| events | Event | Event promo |
| portfolios | Portfolio | Halaman Portfolio (`/portfolio`) — **satu baris saja / singleton**, diakses via `Portfolio::singleton()`; kolom JSON: config, feature_blocks, gallery, specs, pc_package_ids |
| affiliate_section | AffiliateSection | Konten landing affiliate (nama tabel tunggal) |
| pc_builder_sections | PcBuilderSection | Hero, Cara Kerja, FAQ di halaman publik `/pc-builder` |
| appearances | Appearance | Setting tampilan global |

---

### pages

Halaman kustom dari Page Builder. `id` ULID, `title`, `slug` (unique, boleh berisi `/`), `type` (page|redirect), `redirect_to`, `redirect_code` (301|302), `blocks` (json, lihat [features/page-builder.md](features/page-builder.md)), `meta_title`, `meta_description`, `layout` (landing|blank), `status` (draft|published).

### chat_sessions

Sesi chat pelanggan ↔ staf. `id` ULID, `user_id` (nullable, null on delete), `guest_token_hash` (SHA-256 cookie tamu, null untuk pelanggan login), `guest_ip`, `customer_name`, `status` (open|closed|spam), `assigned_to` (staf penangan, null = antrean), `assigned_at`, `last_message_at`, `awaiting_reply` (pesan terakhir dari pelanggan), `user_unread`, `admin_unread` (counter badge), `admin_last_read_id` (ULID pesan terakhir yang dibaca staf), `closed_by`, `closed_at`, `close_reason`, `deleted_at` + `deleted_by` (soft delete). Paling banyak satu sesi `open` per user.

### chat_messages

`id` ULID (terurut, dipakai sebagai cursor polling), `chat_session_id`, `sender_id`, `sender_name`, `is_admin`, `body`, `ref` (json salinan kartu produk/pesanan), `created_at`. Tidak ada `updated_at`, pesan tidak bisa diedit atau dihapus. Lihat [features/chat.md](features/chat.md).

### push_subscriptions

Langganan Web Push dari paket `laravel-notification-channels/webpush`, PK diubah ke ULID. `id`, `subscribable_type` + `subscribable_id` (ULID morph, saat ini selalu `User`), `endpoint` (unique), `public_key`, `auth_token`, `content_encoding`, timestamps. Satu baris per browser. Lihat [features/chat.md](features/chat.md#realtime--notifikasi).

## Tabel Spatie Permission (bigInt PK)

- `roles`, `permissions`
- `model_has_roles`, `model_has_permissions` (pivot user ↔ role/permission)
- `role_has_permissions` (pivot role ↔ permission)
