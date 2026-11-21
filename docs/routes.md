# Routes — Inventaris Semua Route

Format: `METHOD /url` → `route.name` → `Controller@method` [middleware]

---

## Public (tanpa auth)

| Method | URL | Route Name | Controller |
|--------|-----|-----------|-----------|
| GET | `/` | `home` | `LandingPageController@index` |
| GET | `/shop` | `shop` | `ShopController@index` |
| GET | `/product/{id}` | `product.detail` | `ShopController@show` |
| POST | `/product/{id}/reviews` | `product.review.store` | `ProductReviewController@store` [throttle:5,1] |
| GET | `/cart` | `cart` | `ShopController@cart` |
| POST | `/products/stock-status` | `products.stock-status` | `ShopController@stockStatus` |
| GET | `/checkout` | `checkout` | `CheckoutController@index` |
| POST | `/checkout` | `checkout.store` | `CheckoutController@store` |
| GET | `/checkout/vouchers` | `checkout.vouchers` | `CheckoutController@availableVouchers` |
| POST | `/checkout/voucher` | `checkout.voucher` | `CheckoutController@applyVoucher` |
| POST | `/checkout/shipping-rates` | `checkout.shipping-rates` | `CheckoutController@getShippingRates` |
| GET | `/checkout/shipper-area` | `checkout.shipper-area` | `CheckoutController@searchShipperArea` |
| POST | `/checkout/resolve-skus` | `checkout.resolve-skus` | `CheckoutController@resolveSkus` |
| POST | `/cart/sync-stock` | `cart.sync-stock` | `CheckoutController@syncCartStock` |
| GET | `/order/{orderNumber}` | `orders.show-user` | `CheckoutController@showUserOrder` |
| GET | `/order/{orderNumber}/invoice` | `orders.invoice-user` | `CheckoutController@invoiceUser` |
| POST | `/order/{orderNumber}/payment-proof` | `orders.upload-proof` | `CheckoutController@uploadPaymentProof` |
| POST | `/order/{orderNumber}/sync-tracking` | `orders.sync-tracking` | `CheckoutController@syncTracking` |
| POST | `/order/{orderNumber}/renew-payment` | `orders.renew-payment` | `CheckoutController@renewPayment` [throttle:5,1] |
| POST | `/order/{orderNumber}/check-payment` | `orders.check-payment` | `CheckoutController@checkPayment` [throttle:20,1] |
| POST | `/order/{orderNumber}/change-payment` | `orders.change-payment` | `CheckoutController@changePaymentMethod` [throttle:5,1] |
| POST | `/order/{orderNumber}/reviews` | `order.review.store` | `OrderReviewController@store` [throttle:10,1] |
| GET | `/order/{orderNumber}/qr-image` | `orders.qr-image` | `CheckoutController@qrImage` |
| POST | `/webhooks/midtrans` | `webhooks.midtrans` | `MidtransWebhookController@handle` [no CSRF] |
| GET | `/api/region/provinces` | `region.provinces` | `RegionController@provinces` |
| GET | `/api/region/regencies/{provinceCode}` | `region.regencies` | `RegionController@regencies` |
| GET | `/api/region/districts/{regencyCode}` | `region.districts` | `RegionController@districts` |
| GET | `/api/region/villages/{districtCode}` | `region.villages` | `RegionController@villages` |
| GET | `/api/region/search-regencies` | `region.search-regencies` | `RegionController@searchRegencies` |
| GET | `/blog` | `blog` | `BlogController@index` |
| GET | `/blog/{slug}` | `blog.detail` | `BlogController@show` |
| GET | `/contact` | `contact` | Inertia render |
| GET | `/pc-builder` | `pc-builder` | `PcPackageController@builderIndex` |
| GET | `/wishlist` | `wishlist` | Inertia render |
| GET | `/track-order` | `track-order` | `OrderTrackingController@index` |
| GET | `/event/{slug}` | `event.show` | `EventPageController@show` |
| GET | `/portfolio` | `portfolio` | `PortfolioController@index` |
| GET | `/portfolio/{package}` | `portfolio.build` | `PortfolioController@show` |
| GET | `/careers` | `careers.index` | `CareerController@index` |
| POST | `/careers/{id}/apply` | `careers.apply` | `CareerController@apply` |
| GET | `/careers/{slug}` | `careers.show` | `CareerController@show` |
| GET | `/affiliate` | `affiliate.landing` | `AffiliateController@index` |

---

## Auth Required (`auth`, `active`)

| Method | URL | Route Name | Controller |
|--------|-----|-----------|-----------|
| GET | `/account` | `account.profile` | `AccountController@show` |
| PATCH | `/account` | `account.profile.update` | `AccountController@updateProfile` [verified] |
| PUT | `/account/password` | `account.profile.password` | `AccountController@updatePassword` [verified] |
| POST | `/account/addresses` | `account.addresses.store` | `AccountController@storeAddress` [verified] |
| PUT | `/account/addresses/{address}` | `account.addresses.update` | `AccountController@updateAddress` [verified] |
| DELETE | `/account/addresses/{address}` | `account.addresses.destroy` | `AccountController@destroyAddress` [verified] |
| PATCH | `/account/addresses/{address}/default` | `account.addresses.set-default` | `AccountController@setDefaultAddress` [verified] |
| GET | `/my-orders` | `orders.user-index` | `OrderController@userIndex` |
| GET | `/my-points` | `points.index` | `PointController@index` |
| GET | `/my-points/rewards` | `points.rewards` | `PointController@rewards` |
| POST | `/my-points/rewards/{reward}` | `points.redeem` | `PointController@redeem` |
| POST | `/my-points/checkin` | `points.checkin` | `PointController@checkin` |
| GET | `/affiliate/daftar` | `affiliate.register` | `AffiliateController@registerForm` |
| POST | `/affiliate/daftar` | `affiliate.register.store` | `AffiliateController@register` |

---

## Admin Panel (`role:superadmin|admin`)

### Dashboard & AI
| Method | URL | Route Name | Controller |
|--------|-----|-----------|-----------|
| GET | `/dashboard` | `dashboard` | `DashboardController@index` |
| POST | `/ai/chat` | `ai.chat` | `AiChatController@chat` [throttle:30,1] |
| POST | `/ai/chat/execute` | `ai.chat.execute` | `AiChatController@execute` [throttle:30,1] |

### Master Data
| Method | URL | Route Name | Controller |
|--------|-----|-----------|-----------|
| GET/POST/PUT/DELETE | `/master/categories/*` | `master.categories.*` | `CategoryController` |
| GET/POST/PUT/DELETE | `/master/products/*` | `master.products.*` | `ProductController` |
| GET | `/master/products/import/template-parent` | `master.products.import.template-parent` | `ProductImportController@templateParent` |
| GET | `/master/products/import/template-sku` | `master.products.import.template-sku` | `ProductImportController@templateSku` |
| GET | `/master/products/export/prices` | `master.products.export.prices` | `ProductImportController@exportPrices` |
| POST | `/master/products/import/parent` | `master.products.import.parent` | `ProductImportController@importParent` |
| POST | `/master/products/import/sku` | `master.products.import.sku` | `ProductImportController@importSku` |
| POST | `/master/products/import/prices` | `master.products.import.prices` | `ProductImportController@importPrices` |
| GET | `/master/products/bulk-skus` | `master.products.bulk-skus` | `ProductController@getSkusForBulkEdit` |
| PATCH | `/master/products/bulk-skus` | `master.products.bulk-skus-update` | `ProductController@bulkUpdateSkus` |
| DELETE | `/master/products/bulk-destroy` | `master.products.bulk-destroy` | `ProductController@bulkDestroy` [can:product-delete] |
| PATCH | `/master/products/bulk-toggle-status` | `master.products.bulk-toggle-status` | `ProductController@bulkToggleStatus` [can:product-edit] |
| PATCH | `/master/products/bulk-update` | `master.products.bulk-update` | `ProductController@bulkUpdateProducts` [can:product-edit] |
| PATCH | `/master/products/bulk-set-uniform` | `master.products.bulk-set-uniform` | `ProductController@bulkSetUniform` [can:product-edit] |
| PATCH | `/master/products/{product}/toggle-status` | `master.products.toggle-status` | `ProductController@toggleStatus` [can:product-edit] |
| POST | `/master/products/{product}/preview-code-change` | `master.products.preview-code-change` | `ProductController@previewCodeChange` [can:product-edit] |
| POST | `/master/products/description-image` | `master.products.description-image` | `ProductController@uploadDescriptionImage` [product-create/product-edit] |
| GET | `/master/products/catalog` | `master.products.catalog` | `ProductCatalogController@index` [can:product-page] |
| GET | `/master/products/catalog/preview` | `master.products.catalog.preview` | `ProductCatalogController@preview` [can:product-page] |
| GET | `/master/products/catalog/download` | `master.products.catalog.download` | `ProductCatalogController@download` [can:product-page] |
| GET/POST/PUT/DELETE | `/master/brands/*` | `master.brands.*` | `BrandController` |
| GET | `/master/reviews` | `master.reviews.index` | `ReviewAdminController@index` [can:review-page] |
| PATCH | `/master/reviews/settings/auto-approve` | `master.reviews.toggle-auto-approve` | `ReviewAdminController@toggleAutoApprove` |
| POST | `/master/reviews/bulk-approve` | `master.reviews.bulk-approve` | `ReviewAdminController@bulkApprove` |
| DELETE | `/master/reviews/bulk-destroy` | `master.reviews.bulk-destroy` | `ReviewAdminController@bulkDestroy` |
| PATCH | `/master/reviews/{id}/approve` | `master.reviews.approve` | `ReviewAdminController@approve` |
| DELETE | `/master/reviews/{id}` | `master.reviews.destroy` | `ReviewAdminController@destroy` |
| GET/POST/PUT/DELETE | `/master/pc-builder-categories/*` | `master.pc-builder-categories.*` | `PcBuilderCategoryController` (index/store/update/destroy) |
| GET/POST/PUT/DELETE | `/master/pc-packages/*` | `master.pc-packages.*` | `PcPackageController` |
| GET/POST/PUT/DELETE | `/master/pc-compatibility/*` | `master.pc-compatibility.*` | `PcCompatibilityController` |

### Transaksi
| Method | URL | Route Name | Controller |
|--------|-----|-----------|-----------|
| GET | `/transactions/orders` | `transactions.orders.index` | `OrderController@index` |
| GET | `/transactions/orders/create` | `transactions.orders.create` | `ManualOrderController@create` |
| POST | `/transactions/orders` | `transactions.orders.store` | `ManualOrderController@store` |
| GET | `/transactions/orders/{id}` | `transactions.orders.show` | `OrderController@show` |
| PATCH | `/transactions/orders/{id}/status` | `transactions.orders.update-status` | `OrderController@updateStatus` |
| POST | `/transactions/orders/bulk-status` | `transactions.orders.bulk-status` | `OrderController@bulkUpdateStatus` |
| PATCH | `/transactions/orders/{id}/shipping` | `transactions.orders.update-shipping` | `OrderController@updateShipping` |
| POST | `/transactions/orders/{id}/create-shipper` | `transactions.orders.create-shipper` | `OrderController@createShipperOrder` |
| POST | `/transactions/orders/{id}/sync-shipper` | `transactions.orders.sync-shipper` | `OrderController@syncShipper` |
| GET | `/transactions/orders/{id}/pickup-timeslots` | `transactions.orders.pickup-timeslots` | `OrderController@pickupTimeslots` |
| POST | `/transactions/orders/{id}/request-pickup` | `transactions.orders.request-pickup` | `OrderController@requestPickup` |
| POST | `/transactions/orders/bulk-pickup` | `transactions.orders.bulk-pickup` | `OrderController@bulkPickup` |
| GET | `/transactions/orders/{id}/invoice` | `transactions.orders.invoice` | `OrderController@invoice` |
| GET | `/transactions/orders/{id}/receipt` | `transactions.orders.receipt` | `OrderController@receipt` |
| GET/POST/PUT/DELETE | `/transactions/vouchers/*` | `transactions.vouchers.*` | `VoucherController` |
| POST | `/transactions/vouchers/bulk` | `transactions.vouchers.bulk-store` | `VoucherController@bulkStore` |
| PATCH | `/transactions/vouchers/{voucher}/toggle-active` | `transactions.vouchers.toggle-active` | `VoucherController@toggleActive` |

### Diskon
| Method | URL | Route Name |
|--------|-----|-----------|
| GET/POST/PUT/DELETE | `/discounts/*` | `discounts.*` |

### Poin Member (permission `point-reward-page`)
| Method | URL | Route Name |
|--------|-----|-----------|
| GET/POST/PUT/DELETE | `/point-rewards`, `/point-rewards/{reward}` | `point-rewards.index/store/update/destroy` |
| GET | `/point-rewards/search-products?q=` | `point-rewards.search-products` (JSON, untuk hadiah dari produk) |
| GET | `/point-rewards/redemptions` | `point-rewards.redemptions` |
| PATCH | `/point-rewards/redemptions/{redemption}` | `point-rewards.redemptions.update` |

### Laporan
| Method | URL | Route Name | Permission |
|--------|-----|-----------|-----------|
| GET | `/reports/orders` | `reports.orders` | `laporan-orders` |
| GET | `/reports/orders/export` | `reports.orders.export` | `laporan-orders` |
| GET | `/reports/products` | `reports.products` | `laporan-products` |
| GET | `/reports/vouchers` | `reports.vouchers` | `laporan-vouchers` |
| GET | `/reports/points` | `reports.points` | `laporan-points` |
| GET | `/reports/sales` | `reports.sales` | `laporan-sales` |
| GET | `/reports/stock` | `reports.stock` | `laporan-stock` |
| GET | `/reports/applications` | `reports.applications` | `laporan-applications` |
| GET | `/reports/reviews` | `reports.reviews` | `laporan-reviews` |

### Setelan Admin
| Method | URL | Route Name | Permission |
|--------|-----|-----------|-----------|
| GET/PUT | `/settings/profile` | `admin-settings.profile.*` | `setting-store` |
| GET/PUT | `/settings/shipping` | `admin-settings.shipping.*` | `setting-shipping` |
| GET/PUT | `/settings/payment` | `admin-settings.payment.*` | `setting-payment` |
| GET/PUT | `/settings/career` | `admin-settings.career.*` | `career-setting-page` |
| GET/PUT | `/settings/chat-ai` | `admin-settings.chat-ai.*` | `chat-ai-setting` |
| GET/PUT | `/settings/affiliate` | `admin-settings.affiliate.*` | `affiliate-setting` |
| GET/PUT | `/settings/clipper` | `admin-settings.clipper.*` | (tanpa guard — route dalam admin group) |
| POST/DELETE | `/settings/affiliate/sku-rates` | `admin-settings.affiliate.sku-rates.*` | `affiliate-setting` |

### Landing Page CMS
Semua di prefix `/landingpage/` dengan `can:landingpage-page`:
`header`, `gaming-pc`, `searching-category`, `featured-section`, `why-choose-us`, `testimonial`, `footer`, `partner-brand`, `help-support`, `pc-builder-section`, `events`, `affiliate`, `legal`

### Affiliate (Admin)
| Method | URL | Route Name |
|--------|-----|-----------|
| GET | `/affiliates/` | `affiliates.index` |
| GET | `/affiliates/{id}` | `affiliates.show` |
| PATCH | `/affiliates/{id}/approve` | `affiliates.approve` |
| PATCH | `/affiliates/{id}/suspend` | `affiliates.suspend` |
| GET/POST/PATCH/DELETE | `/affiliate-commission-rules/*` | `affiliate-commission-rules.*` |
| GET/POST/PATCH | `/affiliate-commissions/*` | `affiliate-commissions.*` |
| GET/POST/PATCH | `/affiliate-withdrawals/*` | `affiliate-withdrawals.*` |
| GET | `/clipper-jobs/` | `clipper-jobs.index` | `can:clipper-page` |
| POST | `/clipper-jobs/` | `clipper-jobs.store` | `can:clipper-page` |
| PUT | `/clipper-jobs/{id}` | `clipper-jobs.update` | `can:clipper-page` |
| DELETE | `/clipper-jobs/{id}` | `clipper-jobs.destroy` | `can:clipper-page` |
| GET | `/clipper/` | `clipper.index` |
| GET | `/clipper/{id}` | `clipper.show` |
| POST | `/clipper/{id}/fetch-views` | `clipper.fetch-views` |
| PATCH | `/clipper/{id}/approve` | `clipper.approve` |
| PATCH | `/clipper/{id}/reject` | `clipper.reject` |
| PATCH | `/clipper/{id}/mark-paid` | `clipper.mark-paid` |

### Blog, Karir, Access Control
| Prefix | Route Names | Controller |
|--------|------------|-----------|
| `/blogs/posts` | `blogs.posts.*` | `BlogPostController` |
| `/blogs/categories` | `blogs.categories.*` | `BlogCategoryController` |
| `/blogs/tags` | `blogs.tags.*` | `BlogTagController` |
| `/careers/job-categories` | `careers.job-categories.*` | `JobCategoryController` |
| `/careers/job-postings` | `careers.job-postings.*` | `JobPostingController` |
| `/careers/job-postings/upload-image` (POST) | `careers.job-postings.upload-image` | `JobPostingController@uploadImage` [job-posting-create/job-posting-edit] |
| `/careers/job-applications` | `careers.job-applications.*` | `JobApplicationController` |
| `/users` | `users.*` | `UserController` |
| `/roles` | `roles.*` | `RoleController` |
| `/permissions` | `permissions.*` | `PermissionController` |
| `/activity-logs` | `activity-logs.index` | `ActivityLogController` |
| `/ip-blacklists` | `ip-blacklists.*` | `IpBlacklistController` |

---

## Affiliate Dashboard (`role:affiliate|superadmin|admin|sales`)

| Method | URL | Route Name |
|--------|-----|-----------|
| GET | `/affiliate-dashboard/` | `affiliate-dashboard.index` |
| GET | `/affiliate-dashboard/commissions` | `affiliate-dashboard.commissions` |
| GET | `/affiliate-dashboard/withdrawals` | `affiliate-dashboard.withdrawals` |
| POST | `/affiliate-dashboard/withdrawals` | `affiliate-dashboard.withdrawals.store` |
| PUT | `/affiliate-dashboard/profile` | `affiliate-dashboard.profile.update` |
| GET | `/affiliate-dashboard/bank-accounts` | `affiliate-dashboard.bank-accounts.index` |
| POST | `/affiliate-dashboard/bank-accounts` | `affiliate-dashboard.bank-accounts.store` |
| PUT | `/affiliate-dashboard/bank-accounts/{id}` | `affiliate-dashboard.bank-accounts.update` |
| DELETE | `/affiliate-dashboard/bank-accounts/{id}` | `affiliate-dashboard.bank-accounts.destroy` |
| PATCH | `/affiliate-dashboard/bank-accounts/{id}/default` | `affiliate-dashboard.bank-accounts.set-default` |
| GET | `/affiliate-dashboard/clipper` | `affiliate-dashboard.clipper.index` |
| POST | `/affiliate-dashboard/clipper` | `affiliate-dashboard.clipper.store` [throttle:5,1] |

---

## Sales Dashboard (`role:sales|superadmin`)

| Method | URL | Route Name | Controller |
|--------|-----|-----------|-----------|
| GET | `/sales-dashboard/` | `sales-dashboard.index` | `Sales\SalesDashboardController@index` |
| GET | `/sales-dashboard/orders` | `sales-dashboard.orders.index` | `OrderController@index` |
| GET | `/sales-dashboard/orders/{id}` | `sales-dashboard.orders.show` | `OrderController@show` |
| PATCH | `/sales-dashboard/orders/{id}/status` | `sales-dashboard.orders.update-status` | `OrderController@updateStatus` [can:order-update-status] |
| POST | `/sales-dashboard/orders/bulk-status` | `sales-dashboard.orders.bulk-status` | `OrderController@bulkUpdateStatus` [can:order-update-status] |

> `OrderController` mendeteksi prefix route secara otomatis dan mengirim prop `routeBase` ke Vue (`sales-dashboard.orders` atau `transactions.orders`). Halaman `orders/Index.vue` dan `orders/Show.vue` menerima `routeBase` sebagai prop dengan default `transactions.orders`.

---

## Page Builder (`can:page-builder-page`)

```
CRUD /pages (tanpa show)          → pages.*
POST /pages/upload-image          → pages.upload-image
POST /pages/preview               → pages.preview-draft (simpan isi editor ke cache, balas URL)
GET  /pages/preview/{uuid}        → pages.preview-draft.show (pratinjau isi editor yang belum disimpan)
GET  /pages/products              → pages.products (JSON untuk panel blok Produk)
POST /pages/{page}/duplicate      → pages.duplicate
GET  /pages/{page}/preview        → pages.preview
GET  {any} (Route::fallback)      → Frontend\PageController@show — halaman kustom & redirect
```

Lihat [features/page-builder.md](features/page-builder.md).

## Chat Pelanggan ↔ Admin

Pelanggan (`auth`):

```
GET  /chat/state              → chat.state (sesi aktif + pesan + riwayat, tandai dibaca)
GET  /chat/poll               → chat.poll (?session&after&v, 204 kalau tidak ada perubahan)
GET  /chat/unread             → chat.unread
GET  /chat/history/{session}  → chat.history (isi sesi yang sudah ditutup)
POST /chat/messages           → chat.send [throttle:20,1]

GET  /chat/guest/state        → chat.guest.state (publik, sesi dari cookie tamu)
GET  /chat/guest/poll         → chat.guest.poll (?after&v, 204 kalau tidak ada perubahan)
GET  /chat/guest/unread       → chat.guest.unread
POST /chat/guest/start        → chat.guest.start (nama + pesan pertama + cek bot) [throttle:10,60,ip]
POST /chat/guest/messages     → chat.guest.send [throttle:10,1 + throttle:30,1,ip]
POST /admin/chat/{session}/spam → admin-chat.spam (hanya sesi tamu yang terbuka)
```

Staf (`can:chat-page`, termasuk sales):

```
GET  /admin/chat                     → admin-chat.index (Inertia chat/Index)
GET  /admin/chat/inbox               → admin-chat.inbox (?status=open|closed&awaiting&q)
GET  /admin/chat/awaiting            → admin-chat.awaiting (badge sidebar)
GET  /admin/chat/{session}           → admin-chat.show
GET  /admin/chat/{session}/poll      → admin-chat.poll
POST /admin/chat/{session}/messages  → admin-chat.send
POST /admin/chat/{session}/close     → admin-chat.close
```

Lihat [features/chat.md](features/chat.md).

## User Settings (`routes/settings.php` — Fortify)

Route untuk profil, password, 2FA, email verification (dihandle Fortify).
