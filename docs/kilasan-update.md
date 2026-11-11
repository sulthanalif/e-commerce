# Standar & Format Pembuatan PDF "Kilasan Update"

Panduan resmi untuk semua AI agent (Claude Code, Antigravity, Gemini CLI, Cursor, dll.) ketika pengguna meminta dibuatkan **"Kilasan Update"** atau **"Laporan Update"**.

Dokumen ini menjadi acuan tunggal agar setiap agent dapat langsung memproduksi PDF dengan format, visual, dan standar yang konsisten **tanpa perlu membaca ulang file PDF yang pernah dibuat sebelumnya**.

---

## 1. Tujuan & Lokasi File

- **Kapan Dibuat:** Setiap kali pengguna meminta kilasan update (misal: *"buatkan kilasan update"*, *"buatkan laporan update dalam format pdf"*).
- **Target File:** Selalu simpan di folder `Downloads` pengguna:
  ```bash
  /Users/apple/Downloads/Kilasan-Update-Jaya-PC-<Tanggal/Rentang>.pdf
  # Contoh: Kilasan-Update-Jaya-PC-11-Nov-2026.pdf
  ```
- **Format:** Dokumen A4 vertikal (*portrait*), margin atas 20mm, bawah 18mm, kiri/kanan 16mm, lengkap dengan penomoran halaman footer (`Halaman X dari Y`).

---

## 2. Struktur Standar Dokumen (Halaman per Halaman)

Dokumen umumnya dirancang padat dan efisien sebanyak **3 sampai 5 halaman** (tergantung banyaknya fitur, hindari baris meluber ke halaman kosong).

```mermaid
flowchart TD
    H1["Halaman 1: Ringkasan Eksekutif & Statistik"]
    H2["Halaman 2 s.d. N-1: Fitur Baru & Cara Memakainya"]
    H3["Halaman Terakhir: Panduan Deploy & Checklist"]
    
    H1 --> H2 --> H3
```

### Halaman 1: Ringkasan Eksekutif & Statistik
1. **Header:**
   - Judul Utama: `<h1>Kilasan Update Jaya PC</h1>`
   - Metadata: `<p class="meta"><Tanggal> · commit <hash> sampai <hash> (atau ringkasan area) · dibuat <Tanggal></p>`
   - Paragraf Pembuka (*Lead*): 2–3 kalimat lugas merangkum esensi perubahan: apa dampaknya bagi pembeli/pengunjung dan apa dampaknya bagi operasional staf/admin.
2. **Statistik Utama (Grid 4 Kotak):**
   - Menampilkan 4 angka kunci pembaruan, misal: Jumlah commit/fitur, migration/kolom baru, endpoint/izin hak akses, dan status pengetesan (*100% lulus*).
3. **Tabel Daftar Pembaruan:**
   - Kolom: `Tanggal`, `Area` (Build/Chat/Event/Katalog/dll), `Ringkasan Fitur`.
4. **Tabel "Yang Berubah dari Sebelumnya":**
   - Kolom: `Sebelumnya` (50%) dan `Sekarang` (50%) untuk komparasi langsung sebelum dan sesudah fitur diterapkan.

### Halaman 2 s.d. N-1: Yang Baru dan Cara Memakainya
Setiap fitur baru dikemas dalam sebuah kartu (`.card`):
- **Judul Fitur (H3):** Penamaan fitur yang jelas dan berorientasi pengguna.
- **Jalur Menu (`.path`):** Lokasi tombol atau halaman di panel admin atau frontend publik (warna biru tebal).
- **Langkah-langkah (`<ol>`):** Butir instruksi operasional yang konkret dan to-the-point.
- **Tangkapan Layar (*Tight Crop*):**
  - **Sesuai OS Pengguna:** Tangkapan layar antarmuka atau notifikasi **wajib mencerminkan sistem operasi (OS) yang sedang digunakan oleh pengguna yang meminta** (misal macOS jika pengguna menggunakan Mac, Windows jika menggunakan Windows, Linux jika menggunakan Linux). Agen dapat mendeteksi OS aktif dari context runtime.
  - **Tightly cropped:** Potong langsung ke elemen antarmuka (modal dialog, kartu produk, form setting, atau header) tanpa menyisakan backdrop kosong yang lebar.
  - Berikan keterangan gambar (`.cap`) dan catatan bawaan (`.note`).

### Halaman Terakhir: Deploy ke Production & Cek Pasca-Deploy
1. **Instruksi Deploy Step-by-Step:**
   - Penjelasan apakah aset frontend sudah terkompilasi (jika sudah di-build, jelaskan bahwa production tidak perlu `npm run build`).
   - Perintah backup database (`mysqldump`).
   - Periksa git diff & migrations.
   - Eksekusi `git pull origin main` dan `php artisan migrate --pretend`.
   - Eksekusi `php artisan migrate` dan `php artisan optimize:clear`.
2. **Callout Rincian Migration (`.callout` oranye):**
   - Nama file migration, kolom yang ditambahkan/diubah, nilai default, dan jaminan keamanan data lama (*zero data loss*).
3. **Checklist Verifikasi Pasca-Deploy (`.check`):**
   - Daftar skenario pengujian cepat yang harus dicoba tim QA atau staf setelah deploy.
4. **Footer:**
   - `Jaya PC Jakarta · Kilasan update internal · <Tanggal>`

---

## 3. Template HTML & CSS Lengkap

Gunakan template HTML & CSS berikut sebagai basis saat membuat file HTML perantara sebelum di-render ke PDF:

```html
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Kilasan Update Jaya PC - [Tanggal]</title>
<style>
  * { box-sizing: border-box; }
  body { margin: 0; font: 11.5px/1.55 -apple-system, "Helvetica Neue", Helvetica, Arial, sans-serif; color: #0F172A; }
  h1 { font-size: 30px; line-height: 1.15; margin: 0 0 6px; letter-spacing: -0.5px; }
  h2 { font-size: 18px; margin: 16px 0 10px; padding-bottom: 6px; border-bottom: 2px solid #1E3A8A; }
  h3 { font-size: 14px; margin: 0 0 5px; color: #0F172A; }
  h4 { font-size: 13px; margin: 12px 0 6px; }
  .meta { font-size: 10.5px; color: #475569; margin: 0 0 8px; }
  .lead { font-size: 13.5px; line-height: 1.5; margin: 0 0 12px; }
  code { font: 10px ui-monospace, Menlo, Consolas, monospace; background: #EEF1F5; padding: 1px 4px; border-radius: 4px; }
  
  /* Grid Statistik 4 Kolom */
  .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 12px; }
  .stat { border: 1px solid #E2E8F0; border-radius: 8px; padding: 8px 12px; }
  .stat b { display: block; font-size: 21px; color: #1E3A8A; line-height: 1.3; }
  .stat span { font-size: 10.5px; color: #475569; }
  
  /* Tabel */
  table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
  th { text-align: left; background: #EDF1FB; padding: 6px 8px; font-size: 10.5px; color: #1E3A8A; font-weight: 700; }
  td { padding: 6px 8px; border-bottom: 1px solid #E2E8F0; vertical-align: top; font-size: 11px; }
  tr { break-inside: avoid; }
  
  /* Kartu Fitur */
  .card { border: 1px solid #E2E8F0; border-radius: 8px; padding: 12px 14px; margin-bottom: 10px; break-inside: avoid; }
  .path { color: #1E3A8A; font-weight: 700; font-size: 10.5px; margin: 0 0 6px; }
  ol { margin: 0 0 6px; padding-left: 18px; }
  ol li { margin-bottom: 3px; font-size: 11.5px; }
  .note { font-size: 10.5px; color: #475569; margin: 4px 0 0; }
  .note b { color: #0F172A; }
  
  /* Pemisah Halaman */
  .page { break-before: page; }
  .page > h2:first-child { margin-top: 0; }
  
  /* Blok Kode Terminal */
  pre { font: 10px/1.45 ui-monospace, Menlo, Consolas, monospace; background: #F4F5F7; border: 1px solid #E8EAEE; border-radius: 6px; padding: 6px 10px; margin: 3px 0 6px; white-space: pre-wrap; }
  .steps { list-style: none; padding: 0; counter-reset: s; margin: 0; }
  .steps > li { counter-increment: s; break-inside: avoid; padding-left: 18px; position: relative; margin-bottom: 6px; }
  .steps > li::before { content: counter(s) "."; position: absolute; left: 0; font-weight: bold; }
  
  /* Callout & Checklist */
  .callout { background: #FFF7ED; border-left: 4px solid #F97316; padding: 8px 12px; margin: 8px 0; break-inside: avoid; }
  .callout ul { margin: 4px 0; padding-left: 18px; }
  .callout li { margin-bottom: 2px; font-size: 11px; }
  .check { list-style: none; padding: 0; margin: 0; }
  .check li { position: relative; padding-left: 22px; margin-bottom: 5px; font-size: 11.5px; break-inside: avoid; }
  .check li::before { content: ""; position: absolute; left: 0; top: 2px; width: 13px; height: 13px; border: 1.2px solid #64748B; border-radius: 3px; }
  .foot { margin-top: 12px; padding-top: 8px; border-top: 1px solid #E2E8F0; font-size: 10.5px; color: #475569; }
  
  /* Gambar & Grid Tangkapan Layar */
  .shot { border: 1px solid #E2E8F0; border-radius: 6px; overflow: hidden; margin: 6px 0 2px; background: #fff; break-inside: avoid; }
  .shot img { display: block; width: 100%; object-fit: contain; }
  .cap { font-size: 10px; color: #475569; margin: 0 0 6px; }
  .duo { display: grid; gap: 10px; align-items: start; }
  .duo .shot { margin-top: 0; }
  
  /* Badge Status */
  .badge { display: inline-block; padding: 1px 6px; border-radius: 9999px; font-size: 9.5px; font-weight: 600; }
  .badge-blue { background: #DBEAFE; color: #1E40AF; }
  .badge-orange { background: #FFEDD5; color: #9A3412; }
  .badge-red { background: #FEE2E2; color: #991B1B; }
  .badge-green { background: #DCFCE7; color: #166534; }
</style>
</head>
<body>
  <!-- Konten HTML sesuai struktur bab 2 -->
</body>
</html>
```

---

## 4. Pipeline Pengambilan Tangkapan Layar (Playwright)

Untuk mengambil tangkapan layar antarmuka:

1. **Jalankan server lokal temporer:**
   ```bash
   (php artisan serve --port=8765 > /private/tmp/serve-kilasan.log 2>&1 &)
   ```
2. **Siapkan data demo via Tinker jika diperlukan:**
   Buat akun demo sementara (misal `demo-staff@example.test`) dan percakapan/data demo.
3. **Ambil tangkapan layar terfokus menggunakan Playwright:**
   - Gunakan `deviceScaleFactor: 2` untuk hasil tajam (Retina).
   - Gunakan `locator.screenshot()` pada elemen spesifik (misal `dialog.screenshot()`, `form.screenshot()`), **bukan `page.screenshot()` layar penuh**.
4. **Hentikan server & bersihkan data demo:**
   ```bash
   pkill -f "artisan serve --port=8765"
   # Hapus user demo & relasi via php artisan tinker
   ```

---

## 5. Pipeline Rendering PDF (Playwright Node.js)

Gunakan skrip Node.js berikut untuk merender file HTML ke PDF:

```javascript
// render.cjs
const { chromium } = require('/Users/apple/Projects/my-products/e-commerce/node_modules/playwright');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage();
    const htmlPath = process.argv[2];
    const outPdfPath = process.argv[3];

    await page.goto('file://' + htmlPath, { waitUntil: 'networkidle' });

    await page.pdf({
        path: outPdfPath,
        format: 'A4',
        printBackground: true,
        displayHeaderFooter: true,
        headerTemplate: '<span></span>',
        footerTemplate: '<div style="width:100%;text-align:center;font-size:7.5px;color:#0F172A;font-family:-apple-system,Helvetica,Arial,sans-serif">Halaman <span class="pageNumber"></span> dari <span class="totalPages"></span></div>',
        margin: { top: '20mm', bottom: '18mm', left: '16mm', right: '16mm' },
    });

    await browser.close();
    console.log('PDF berhasil dirender ke:', outPdfPath);
})();
```

**Verifikasi Halaman Menggunakan Swift:**
Setelah render, jalankan skrip berikut di terminal untuk memastikan jumlah halaman dan aliran teks tidak meluber:
```bash
swift - << 'EOF'
import Foundation
import PDFKit

let url = URL(fileURLWithPath: "/Users/apple/Downloads/Kilasan-Update-Jaya-PC-11-Nov-2026.pdf")
if let doc = PDFDocument(url: url) {
    print("Jumlah Halaman: \(doc.pageCount)")
}
EOF
```

---

## 6. Prinsip Pantangan (*Anti-Patterns*)

- **DILARANG** menggunakan tangkapan layar platform atau sistem operasi lain yang tidak sesuai dengan lingkungan OS pengguna yang sedang aktif meminta (misal menggunakan screenshot Windows saat user berada di macOS, atau sebaliknya). Agen wajib mendeteksi OS aktif pengguna.
- **DILARANG** membiarkan halaman kosong atau hanya berisi satu baris judul karena meluber (`break-inside: avoid` harus diatur presisi pada `.card`, bukan pada seluruh kontainer halaman).
- **DILARANG** menggunakan gambar mentah ukuran raksasa tanpa `max-height` atau `aspect-ratio` yang terkontrol.
- **DILARANG** meninggalkan server port terbuka atau data demo tersimpan di database setelah proses selesai.
