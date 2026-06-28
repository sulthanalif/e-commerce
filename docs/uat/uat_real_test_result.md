# UAT Real Test Result — 26 Jun 2026

> Test real mengirim request ke Shipper Sandbox dengan data dari database.

## Skenario 2a: Create Order (Regular)

**Data Test:**
- Order: `SHP-UAT-20260626162525`
- Origin: 4828 (Karet Kuningan)
- Dest: 4840 (Gunung Sahari)
- Berat: 0.5kg, Nilai: Rp1.200.000
- Rate ID: 58 (SiCepat REG)
- Insurance: `true`

**Hasil: ✅ PASS**
- Shipper Order ID: `266DZWK658KE5`
- Order berhasil dibuat di dashboard Sandbox
- `is_activate: true`

## Skenario 3a: Pickup Request

**Hasil: ✅ PASS**
- Pickup sukses diaktivasi
- Timeslot tersedia: 2 slot hari ini, 1 slot besok
- `is_activate: true`

## Skenario 5.0: Get Shipping Label

**Hasil: ✅ PASS**
- Label URL dari S3: valid, bisa didownload
- Format: PDF thermal

## Catatan

- AWB masih kosong — normal di Sandbox, AWB terbit setelah kurir pickup fisik
- Status courier/rate detail juga kosong — informasi lengkap muncul di Production
- Semua endpoint merespons HTTP 200
