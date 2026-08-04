# Fitur: Affiliate

## Deskripsi

Sistem affiliate memungkinkan pengguna mendaftar sebagai affiliate, mendapatkan referral link, dan memperoleh komisi dari setiap order yang menggunakan referral code mereka.

---

## Files

| Komponen | Path |
|----------|------|
| Controller (admin) | `app/Http/Controllers/Affiliate/AdminAffiliateController.php` |
| Controller (commission rules) | `app/Http/Controllers/Affiliate/CommissionRuleController.php` |
| Controller (admin commission) | `app/Http/Controllers/Affiliate/AdminCommissionController.php` |
| Controller (admin withdrawal) | `app/Http/Controllers/Affiliate/AdminWithdrawalController.php` |
| Controller (dashboard) | `app/Http/Controllers/Affiliate/AffiliateDashboardController.php` |
| Controller (commission) | `app/Http/Controllers/Affiliate/AffiliateCommissionController.php` |
| Controller (withdrawal) | `app/Http/Controllers/Affiliate/AffiliateWithdrawalController.php` |
| Controller (profil) | `app/Http/Controllers/Affiliate/AffiliateProfileController.php` |
| Controller (bank account) | `app/Http/Controllers/Affiliate/AffiliateBankAccountController.php` |
| Controller (frontend) | `app/Http/Controllers/Frontend/AffiliateController.php` |
| Controller (setting) | `app/Http/Controllers/Settings/AffiliateSettingController.php` |
| Controller (landing page CMS) | `app/Http/Controllers/Landingpage/AffiliateLandingpageController.php` |
| Model | `app/Models/Affiliate.php` |
| Model | `app/Models/AffiliateCommission.php` |
| Model | `app/Models/AffiliateCommissionItem.php` |
| Model | `app/Models/AffiliateCommissionRule.php` |
| Model | `app/Models/AffiliateCommissionRuleSku.php` |
| Model | `app/Models/AffiliateBankAccount.php` |
| Model | `app/Models/AffiliateWithdrawal.php` |
| Model | `app/Models/AffiliateSkuRate.php` |
| Model | `app/Models/AffiliateSection.php` |
| Vue Pages (admin) | `resources/js/pages/affiliates/Index.vue` |
| Vue Pages (admin) | `resources/js/pages/affiliates/Show.vue` |
| Vue Pages (admin) | `resources/js/pages/affiliates/Commissions.vue` |
| Vue Pages (admin) | `resources/js/pages/affiliates/CommissionShow.vue` |
| Vue Pages (admin) | `resources/js/pages/affiliates/Withdrawals.vue` |
| Vue Pages (admin) | `resources/js/pages/affiliates/WithdrawalShow.vue` |
| Vue Pages (admin) | `resources/js/pages/affiliates/CommissionRules/` |
| Vue Pages (dashboard) | `resources/js/pages/affiliate-dashboard/` |
| Vue Pages (settings) | `resources/js/pages/settings/AffiliateSettings.vue` |

---

## Flow: Registrasi Affiliate

```
User login → /affiliate (landing page publik)
→ Klik "Daftar" → /affiliate/daftar (form)
→ POST /affiliate/daftar → AffiliateController@register
→ Buat record Affiliate (status: pending)
→ Admin review di /affiliates/
→ Admin approve/suspend → status berubah
→ Email notifikasi dikirim ke affiliate
→ Affiliate bisa akses /affiliate-dashboard/
```

## Flow: Komisi dari Order

```
Buyer kunjungi toko via referral link (?ref=KODE)
→ Cookie `affiliate_ref` disimpan (durasi: affiliate_cookie_days setting)
→ Buyer checkout → OrderService deteksi cookie
→ AffiliateCommission dibuat (status: pending)
→ Order selesai (delivered) → komisi menjadi eligible
→ Admin approve komisi → status: approved
→ Admin mark paid → status: paid
```

## Flow: Komisi Custom (Commission Rules)

Admin bisa buat aturan komisi khusus yang override rate default:
- Per kategori produk
- Per brand
- Per SKU spesifik
- Per affiliate tertentu
- Bisa set tanggal mulai/selesai

```
CommissionRule (prioritas) → override affiliate_commission_rate global
SKU-level rate (AffiliateSkuRate) → override global per SKU code
Individual affiliate commission_rate → override global untuk affiliate itu
```

> **Catatan:** `AffiliateSkuRate.sku_code` dan `AffiliateCommissionRuleSku.sku_code` adalah string biasa, **bukan foreign key** ke `product_skus`. Kalau `sku_code` produk berubah (mis. brand/category produk diganti — lihat [catalog.md](catalog.md)), aturan ini bisa jadi orphan kecuali dimigrasi eksplisit ke kode baru.

## Flow: Withdrawal (Penarikan)

```
Affiliate akses /affiliate-dashboard/withdrawals
→ Input nominal (min: affiliate_min_withdrawal setting)
→ Pilih bank account
→ POST → AffiliateWithdrawalController@store
  → Validasi: available_balance cukup?
  → Buat AffiliateWithdrawal (status: pending)
→ Admin review di /affiliate-withdrawals/
→ Admin approve → status: approved
→ Admin mark paid → status: paid
→ Email notifikasi setiap perubahan status
```

---

## Model Relationships

```
User
└── Affiliate
    ├── AffiliateCommission (hasMany)
    │   └── AffiliateCommissionItem (hasMany)
    ├── AffiliateWithdrawal (hasMany)
    ├── AffiliateBankAccount (hasMany)
    └── ClipperSubmission (hasMany)

AffiliateCommissionRule
├── AffiliateCommissionRuleCategory (pivot)
├── AffiliateCommissionRuleBrand (pivot)
├── AffiliateCommissionRuleSku (pivot)
└── Affiliate (belongsToMany via affiliate_commission_rule_affiliates)

Order → affiliate_id → Affiliate
```

---

## Key Settings (StoreSetting)

| Key | Default | Deskripsi |
|-----|---------|-----------|
| `affiliate_enabled` | false | Master switch |
| `affiliate_commission_rate` | 5% | Rate default |
| `affiliate_min_withdrawal` | Rp 100.000 | Minimal penarikan |
| `affiliate_cookie_days` | 30 hari | Masa aktif cookie |
| `affiliate_cookie_reset_after_order` | true | Reset setelah order |

---

## Computed Attributes (Affiliate model)

- `approved_earnings` — total komisi status approved + paid
- `paid_earnings` — total withdrawal yang sudah paid
- `available_balance` — approved_earnings - paid_earnings - pending_withdrawals

> **Penting:** `available_balance` adalah computed property (query ke DB). Tidak boleh dibaca di luar `DB::transaction` + `Affiliate::lockForUpdate()` untuk keperluan finansial — karena nilainya bisa berubah di tengah concurrent request.

---

## Keamanan Kritis

### Commission — Anti Double-Create
`OrderService::createAffiliateCommissionIfEligible()` dijalankan di dalam `DB::transaction` dengan `Order::lockForUpdate()`. Jika dua request mencoba complete order yang sama bersamaan, hanya satu yang berhasil — yang lain mendapat existing commission check dan return tanpa create duplikat.

### Withdrawal — Anti Over-Balance
`AffiliateWithdrawalController::store()` me-lock baris affiliate (`Affiliate::lockForUpdate()`) sebelum menghitung ulang balance. Semua di dalam satu transaksi — memastikan tidak ada dua withdrawal yang lolos validasi saldo secara bersamaan.

### Commission untuk Affiliate Suspended
Commission **tidak dibuat** jika `$affiliate->status !== 'active'` saat order di-complete. Order yang di-place saat affiliate aktif tapi di-complete setelah affiliate di-suspend → commission di-skip dan di-log.

---

## Status Enums

**Affiliate:** `pending`, `active`, `suspended`

**AffiliateCommission:** `pending`, `approved`, `paid`, `cancelled`

**AffiliateWithdrawal:** `pending`, `approved`, `rejected`, `paid`
