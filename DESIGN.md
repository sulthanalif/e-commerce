# DESIGN.md — Jaya PC Jakarta

Arah desain yang diambil dari token yang sudah ada di kode (2026-09-25). Bagian bertanda `[OWNER]` belum ada di kode dan harus diisi pemilik, bukan agent.

## Identitas

- Produk: e-commerce komputer & PC rakitan (Jaya PC Jakarta)
- Personality / mood: `[OWNER]`
- Audiens: `[OWNER]`
- Dial: `[OWNER]` (format: `ENERGY x / RHYTHM x / MOTION x`, nilai 1-3)

## Tema

Light only. Dark mode sengaja dihapus (`resources/css/app.css`, `public/fe/assets/css/variables.css`).

## Dua sistem styling

| Area | Sumber token | Stack |
|------|--------------|-------|
| Frontend (`frontend/*`) | `public/fe/assets/css/variables.css` (prefix `--jp-`) | Bootstrap 5.3 + CSS custom |
| Admin / dashboard | `resources/css/app.css` (`:root`, oklch) | Tailwind v4 + shadcn-vue |

## Palet — Frontend

| Peran | Token | Nilai |
|-------|-------|-------|
| Primary (biru tua brand) | `--jp-primary` | `#1E3A8A` (dark `#162D6E`, light `#2D52B8`, subtle `#EFF3FF`) |
| Accent (CTA, badge, harga diskon) | `--jp-accent` | `#F97316` (dark `#EA6C0A`, subtle `#FFF7ED`) |
| Teks utama | `--jp-gray-900` | `#0F172A` |
| Background | `--jp-bg-body` / `--jp-bg-surface` | `#FFFFFF` / `#F8FAFC` |
| Topbar | `--jp-bg-topbar` | `#1E3A8A` |
| Footer | `--jp-bg-footer` | `#0F172A` |
| Border | `--jp-border-color` | `#E2E8F0` |

Semantik: success `#16A34A`, danger `#DC2626`, warning `#D97706`, info `#0284C7`.
Harga: normal `#0F172A`, sale `#DC2626`, coret `#94A3B8`. Bintang rating `#F59E0B`.
Badge produk: new `#16A34A`, sale `#DC2626`, hot `#F97316`, coming `#7C3AED`, office `#0284C7`.

## Palet — Admin

Semua hue 250 (biru). Background `oklch(0.99 0.002 250)`, foreground navy `oklch(0.25 0.04 250)`, primary royal blue `oklch(0.55 0.18 250)`, destructive `oklch(0.6 0.18 25)`, border `oklch(0.91 0.01 250)`.

## Tipografi

- Frontend: Inter 400-900 (Google Fonts, dimuat di `resources/views/app.blade.php`). Mono: JetBrains Mono.
- Admin: `--font-sans` di `app.css` menyebut Instrument Sans, tapi yang dimuat hanya Inter.
- Skala (frontend): 12 / 14 / 16 / 18 / 20 / 24 / 30 / 36 / 48 / 60 px.

## Radius

- Frontend: 4 / 8 / 12 / 16 / 24 px, pill `9999px`. Card produk 12px, Bootstrap default 8px.
- Admin: `--radius: 0.65rem` (lg), md = -2px, sm = -4px.

## Shadow

Tint biru brand untuk card: `--jp-shadow-card` `0 2px 8px rgba(30,58,138,.08)`, hover `0 8px 24px rgba(30,58,138,.15)`. Tersedia juga `--jp-shadow-primary` dan `--jp-shadow-accent` (glow warna).

## Spacing & layout

- Skala 4px: 4 / 8 / 12 / 16 / 20 / 24 / 32 / 40 / 48 / 64 / 80 / 96.
- Section padding 80px (compact 48px).
- Container mengikuti Bootstrap 5.3 (max 1320px). Topbar 36px + navbar 64px.

## Motion

Transisi 150 / 250 / 400ms ease, plus `--jp-transition-bounce`. Transisi halaman Inertia: fade + translateY 10px, 400ms.
