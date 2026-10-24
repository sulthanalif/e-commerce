<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>{{ $o['title'] }}</title>
@php
    $rp     = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $off    = fn ($p) => $p['original'] ? (int) round((1 - $p['price'] / $p['original']) * 100) : 0;
    $theme  = $o['theme'];
    $isGrid = $o['layout'] !== 'table';
    $small  = $columns >= 4 || $o['paper'] === 'a5';
    $imgH   = $columns >= 4 ? 70 : ($columns === 3 ? 92 : 128);   // pt
    $maxVar = $columns >= 4 ? 3 : 5;
    $date   = now()->locale('id')->translatedFormat('j F Y');
    $font   = fn ($f) => resource_path('fonts/inter/' . $f);
    // Tinggi area isi = tinggi kertas - margin @page atas+bawah (56pt + 44pt)
    $bodyH  = $pageH - 100;
    $H      = $pageH;   // koordinat elemen sampul dihitung dari tinggi kertas penuh
    $site   = preg_replace('#^https?://#', '', rtrim(config('app.url'), '/'));
    $catNo  = 0;
    // Periode promo dari diskon yang dipilih (gabungan: mulai paling awal s.d. selesai paling akhir)
    $period = $promos->isNotEmpty()
        ? $promos->min('start_date')->locale('id')->translatedFormat('j M') . ' – ' . $promos->max('end_date')->locale('id')->translatedFormat('j M Y')
        : null;
    $validity = $period ? 'promo ' . $promos->pluck('title')->implode(', ') . ' · ' . $period : 'berlaku per ' . $date;
@endphp
<style>
    @font-face { font-family: 'Inter'; font-weight: normal; src: url("{{ $font('Inter-Regular.ttf') }}") format('truetype'); }
    @font-face { font-family: 'Inter'; font-weight: bold; src: url("{{ $font('Inter-SemiBold.ttf') }}") format('truetype'); }
    @font-face { font-family: 'Inter Heavy'; font-weight: normal; src: url("{{ $font('Inter-ExtraBold.ttf') }}") format('truetype'); }

    /* Margin dalam pt, sama dengan koordinat header/footer di ProductCatalogController::drawHeaderFooter() */
    @page { margin: 56pt 28pt 44pt 28pt; }
    @if ($o['cover']) @page :first { margin: 0; } @endif

    * { box-sizing: border-box; }
    body { font-family: 'Inter', sans-serif; font-size: {{ $small ? 7 : 7.8 }}pt; color: #0F172A; line-height: 1.35; margin: 0; }
    .heavy { font-family: 'Inter Heavy', sans-serif; font-weight: normal; }
    .muted { color: #64748B; }
    table { border-collapse: collapse; }

    /* ── Sampul (full-bleed, halaman pertama) ───────────────────────── */
    /* dompdf mengabaikan height:100% pada tabel, jadi isi sampul diposisikan absolut dari tinggi kertas.
       Blok sampul dibuat 24pt lebih pendek (dompdf menyisakan ±15pt di halaman pertama, kalau penuh
       ia meluber ke halaman 2); warnanya dari .cover-bg yang absolut setinggi kertas. */
    .cover { position: relative; height: {{ $pageH - 24 }}pt; page-break-after: always; }
    .cover-bg { position: absolute; top: 0; left: 0; right: 0; height: {{ $pageH }}pt; }
    .cover .abs { position: absolute; left: 40pt; right: 40pt; }
    .cover .fill { position: absolute; left: 0; right: 0; }
    .logo-chip { display: inline-block; background: #FFFFFF; border-radius: 10pt; padding: 8pt 12pt; }
    .logo-chip img { height: 34pt; }
    .cover-title { font-size: {{ $o['paper'] === 'a5' ? 28 : 40 }}pt; line-height: 1.05; margin: 0; }
    .cover-bar { width: 44pt; height: 5pt; border-radius: 3pt; margin-bottom: 12pt; }
    .hero td.tile { width: 33.3%; padding: 0 5pt; vertical-align: top; }
    .hero .ph { background: #FFFFFF; border-radius: 10pt; height: {{ $o['paper'] === 'a5' ? 70 : 110 }}pt; text-align: center; vertical-align: middle; }
    .hero .ph img { max-width: 90%; max-height: {{ $o['paper'] === 'a5' ? 62 : 98 }}pt; }
    .hero .cap { font-size: 7pt; padding-top: 5pt; }
    .contact td { font-size: 8pt; padding: 2pt 14pt 2pt 0; vertical-align: top; }
    .contact .k { font-size: 6.5pt; letter-spacing: 0.3pt; }

    /* ── Kategori ───────────────────────────────────────────────────── */
    .cat { margin: 4pt 0 8pt; page-break-after: avoid; }
    .cat-band { width: 100%; }
    .chip { display: inline-block; font-size: 6.8pt; padding: 1.5pt 6pt; border-radius: 8pt; }

    /* ── Kartu produk (grid) ────────────────────────────────────────── */
    table.grid { width: 100%; border-collapse: separate; border-spacing: 5pt 5pt; table-layout: fixed; margin-bottom: 6pt; }
    td.card { padding: 7pt; vertical-align: top; page-break-inside: avoid; }
    td.card.empty { border: none !important; background: none !important; }
    table.img-box { width: 100%; margin-bottom: 6pt; }
    table.img-box td { height: {{ $imgH }}pt; text-align: center; vertical-align: middle; font-size: 7pt; color: #64748B; }
    table.img-box img { max-width: 100%; max-height: {{ $imgH - 4 }}pt; }
    .brand { font-size: 6.2pt; color: #64748B; text-transform: uppercase; letter-spacing: 0.4pt; }
    .name { font-weight: bold; font-size: {{ $small ? 7.6 : 8.6 }}pt; line-height: 1.25; margin: 1pt 0 3pt; }
    .code { font-size: 6.2pt; color: #64748B; }
    table.qr { margin-top: 5pt; }
    table.qr td { vertical-align: middle; font-size: 6pt; color: #64748B; line-height: 1.3; }
    table.qr img { width: {{ $small ? 34 : 42 }}pt; height: {{ $small ? 34 : 42 }}pt; }
    .desc { color: #334155; margin: 2pt 0 3pt; font-size: {{ $small ? 6.4 : 7 }}pt; }
    .price { font-size: {{ $small ? 9.5 : 11.5 }}pt; }
    .from { font-size: 6.2pt; color: #64748B; }
    .strike { text-decoration: line-through; color: #64748B; font-size: 6.8pt; }
    .badge-off { display: inline-block; font-weight: bold; font-size: 6.6pt; padding: 1pt 4pt; border-radius: 3pt; }
    .out { display: inline-block; background: #FEF2F2; color: #B91C1C; font-weight: bold; font-size: 6.4pt; padding: 1pt 5pt; border-radius: 3pt; }
    table.vars { width: 100%; margin-top: 5pt; font-size: {{ $small ? 6.3 : 6.8 }}pt; }
    table.vars td { padding: 2pt 0; border-top: 0.6pt solid #E2E8F0; }
    table.vars td.r { text-align: right; white-space: nowrap; padding-left: 4pt; }

    /* ── Tabel daftar harga ─────────────────────────────────────────── */
    table.list { width: 100%; margin-bottom: 8pt; }
    table.list th { text-align: left; padding: 5pt 6pt; font-size: 7pt; font-weight: bold; }
    table.list td { padding: 4pt 6pt; border-bottom: 0.6pt solid #E2E8F0; vertical-align: top; }
    table.list tr { page-break-inside: avoid; }
    table.list .r { text-align: right; white-space: nowrap; }

    /* ── Penutup ────────────────────────────────────────────────────── */
    .back { page-break-before: always; height: {{ $bodyH - 2 }}pt; border-radius: 14pt; overflow: hidden; }
    .back table.frame { width: 100%; height: 100%; }
    .back td.pad { padding: 34pt; }
    .back-title { font-size: 26pt; line-height: 1.1; margin: 0 0 8pt; }
    .back .big { font-size: 15pt; }
    .back .line { padding: 6pt 0; }

    /* ════ Tema: Klasik Navy ════ */
    .t-klasik .cover { color: #FFFFFF; }
    .t-klasik .cover-bg { background: #1E3A8A; }
    .t-klasik .cover-bar { background: #F97316; }
    .t-klasik .cover .soft { color: #BFDBFE; }
    .t-klasik .cat-band td { background: #1E3A8A; color: #FFFFFF; padding: 6pt 10pt; border-radius: 6pt; }
    .t-klasik .cat-name { font-size: 11.5pt; }
    .t-klasik .chip { background: #FFF7ED; color: #C2410C; }
    .t-klasik td.card { border: 0.75pt solid #E2E8F0; border-radius: 9pt; background: #FFFFFF; }
    .t-klasik .price { color: #1E3A8A; }
    .t-klasik .price.sale { color: #DC2626; }
    .t-klasik .badge-off { background: #FFF7ED; color: #C2410C; }
    .t-klasik table.list th { background: #1E3A8A; color: #FFFFFF; }
    .t-klasik .back { background: #1E3A8A; color: #FFFFFF; }
    .t-klasik .back .soft { color: #BFDBFE; }

    /* ════ Tema: Promo Oranye ════ */
    .t-promo .cover .top { color: #1E3A8A; }
    .t-promo .cover .orange { background: #EA6C0A; color: #FFFFFF; }
    .t-promo .cover .strip { background: #C2410C; color: #FFFFFF; }
    .t-promo .cover-bar { background: #EA6C0A; }
    .t-promo .cat-no { font-size: 22pt; color: #EA6C0A; padding-right: 8pt; }
    .t-promo .cat-name { font-size: 13pt; color: #1E3A8A; }
    .t-promo .cat-rule { border-bottom: 2.5pt solid #F97316; }
    .t-promo .chip { background: #FFF7ED; color: #C2410C; }
    .t-promo td.card { border: 0.75pt solid #FED7AA; border-top: 3pt solid #F97316; border-radius: 6pt; background: #FFFFFF; }
    .t-promo .price { color: #0F172A; }
    .t-promo .price.sale { color: #C2410C; }
    .t-promo .badge-off { background: #C2410C; color: #FFFFFF; font-size: 7.2pt; }
    .t-promo table.list th { background: #FFF7ED; color: #9A3412; border-bottom: 2pt solid #F97316; }
    .t-promo .back { background: #EA6C0A; color: #FFFFFF; }
    .t-promo .back .soft { color: #FFFFFF; }
    .t-promo .back .panel { background: #C2410C; border-radius: 10pt; padding: 14pt 16pt; }

    /* ════ Tema: Hemat Tinta ════ */
    .t-minimal .cover { color: #0F172A; }
    .t-minimal .cover-bar { background: #1E3A8A; height: 2pt; width: 100%; }
    .t-minimal .cover .soft { color: #64748B; }
    .t-minimal .toc td { padding: 3pt 0; border-bottom: 0.5pt solid #E2E8F0; font-size: 8.5pt; }
    .t-minimal .cat-name { font-size: 12pt; color: #1E3A8A; }
    .t-minimal .cat-rule { border-bottom: 0.75pt solid #1E3A8A; padding-bottom: 3pt; }
    .t-minimal .chip { color: #64748B; padding: 0; }
    .t-minimal td.card { border: 0.6pt solid #CBD5E1; }
    .t-minimal .price { color: #0F172A; }
    .t-minimal .price.sale { color: #B91C1C; }
    .t-minimal .badge-off { border: 0.6pt solid #B91C1C; color: #B91C1C; }
    .t-minimal table.list th { color: #1E3A8A; border-bottom: 1pt solid #1E3A8A; }
    .t-minimal .back { border: 0.75pt solid #CBD5E1; }
    .t-minimal .back .soft { color: #475569; }
</style>
</head>
<body class="t-{{ $theme }}">

{{-- ═════════════════════════ SAMPUL ═════════════════════════ --}}
@if ($o['cover'])
    <div class="cover">
    <div class="cover-bg"></div>
    @if ($theme === 'klasik')
        <div class="abs" style="top: 48pt;">
            @if ($store['logo'])<span class="logo-chip"><img src="{{ $store['logo'] }}"></span>@else<span class="heavy" style="font-size:16pt">{{ $store['name'] }}</span>@endif
        </div>
        <div class="abs" style="top: {{ round($H * 0.27) }}pt;">
            <div class="cover-bar"></div>
            <h1 class="cover-title heavy">{{ $o['title'] }}</h1>
            <div class="soft" style="font-size: 10pt; margin-top: 8pt;">{{ $store['name'] }} · {{ $validity }}</div>
            <div class="soft" style="font-size: 9pt; margin-top: 3pt;">{{ $total }} produk{{ $categories->count() > 1 ? ' dalam ' . $categories->count() . ' kategori' : '' }}</div>
        </div>
        @if ($hero->isNotEmpty())
            <div class="abs" style="top: {{ round($H * 0.50) }}pt; left: 35pt; right: 35pt;">
                <table class="hero" width="100%"><tr>
                    @foreach ($hero as $h)
                        <td class="tile">
                            <table width="100%"><tr><td class="ph"><img src="{{ $h['image'] }}"></td></tr></table>
                            <div class="cap soft">{{ \Illuminate\Support\Str::limit($h['name'], 48) }}</div>
                        </td>
                    @endforeach
                </tr></table>
            </div>
        @endif
        <div class="abs" style="top: {{ $H - 82 }}pt;">
            <table class="contact"><tr>
                @if ($store['wa'])<td><div class="k soft">WHATSAPP</div>{{ $store['wa'] }}</td>@endif
                @if ($store['phone'])<td><div class="k soft">TELEPON</div>{{ $store['phone'] }}</td>@endif
                @if ($store['email'])<td><div class="k soft">EMAIL</div>{{ $store['email'] }}</td>@endif
                <td><div class="k soft">WEBSITE</div>{{ $site }}</td>
            </tr></table>
        </div>

    @elseif ($theme === 'promo')
        <div class="abs top" style="top: 48pt;">
            @if ($store['logo'])<img src="{{ $store['logo'] }}" style="height: 40pt;">@else<span class="heavy" style="font-size:16pt">{{ $store['name'] }}</span>@endif
        </div>
        <div class="abs top" style="top: {{ round($H * 0.20) }}pt;">
            <div class="cover-bar"></div>
            <h1 class="cover-title heavy">{{ $o['title'] }}</h1>
            <div style="font-size: 10pt; margin-top: 8pt; color: #334155;">{{ $store['name'] }} · {{ $validity }}</div>
        </div>
        <div class="fill orange" style="top: {{ round($H * 0.42) }}pt; height: {{ round($H * 0.58) - 46 }}pt;">
            <div style="padding: 30pt 40pt 0;">
                <div class="heavy" style="font-size: 24pt; line-height: 1.1; margin-bottom: 18pt;">
                    @if ($discounted > 0){{ $discounted }} produk {{ $period ? 'promo' : 'sedang diskon' }} @else{{ $total }} produk pilihan @endif
                </div>
                @if ($hero->isNotEmpty())
                    <table class="hero" width="100%"><tr>
                        @foreach ($hero as $h)
                            <td class="tile">
                                <table width="100%"><tr><td class="ph" style="height: {{ round($H * 0.22) }}pt;"><img src="{{ $h['image'] }}" style="max-height: {{ round($H * 0.22) - 14 }}pt;"></td></tr></table>
                            </td>
                        @endforeach
                    </tr></table>
                @endif
            </div>
        </div>
        <div class="fill strip" style="top: {{ $H - 46 }}pt; height: 46pt;">
            <table class="contact" style="margin: 15pt 40pt 0;"><tr>
                @if ($store['wa'])<td>WhatsApp {{ $store['wa'] }}</td>@endif
                @if ($store['phone'])<td>Telepon {{ $store['phone'] }}</td>@endif
                <td>{{ $site }}</td>
            </tr></table>
        </div>

    @else
        <div class="abs" style="top: 56pt;">
            @if ($store['logo'])<img src="{{ $store['logo'] }}" style="height: 36pt;">@else<span class="heavy" style="font-size:16pt">{{ $store['name'] }}</span>@endif
        </div>
        <div class="abs" style="top: {{ round($H * 0.22) }}pt;">
            <h1 class="cover-title heavy" style="color: #1E3A8A;">{{ $o['title'] }}</h1>
            <div class="soft" style="font-size: 10pt; margin: 8pt 0 18pt;">{{ $store['name'] }} · {{ $validity }}</div>
            <div class="cover-bar"></div>
            @if ($categories->count() > 1)
                <div style="font-size: 8pt; font-weight: bold; color: #1E3A8A; margin: 14pt 0 4pt;">Isi katalog</div>
                <table class="toc" width="60%">
                    @foreach ($categories->take(18) as $name => $count)
                        <tr><td>{{ $name }}</td><td class="soft" style="text-align:right">{{ $count }} produk</td></tr>
                    @endforeach
                    @if ($categories->count() > 18)
                        <tr><td class="soft" colspan="2">+{{ $categories->count() - 18 }} kategori lain</td></tr>
                    @endif
                </table>
            @endif
        </div>
        <div class="abs" style="top: {{ $H - 82 }}pt;">
            <table class="contact"><tr>
                @if ($store['wa'])<td><div class="k soft">WHATSAPP</div>{{ $store['wa'] }}</td>@endif
                @if ($store['phone'])<td><div class="k soft">TELEPON</div>{{ $store['phone'] }}</td>@endif
                @if ($store['email'])<td><div class="k soft">EMAIL</div>{{ $store['email'] }}</td>@endif
                <td><div class="k soft">WEBSITE</div>{{ $site }}</td>
            </tr></table>
        </div>
    @endif
    </div>
@endif

{{-- ═════════════════════════ ISI ═════════════════════════ --}}
@forelse ($groups as $category => $items)
    @if ($category !== '')
        @php $catNo++; @endphp
        <div class="cat">
            @if ($theme === 'klasik')
                <table class="cat-band"><tr><td>
                    <span class="cat-name heavy">{{ $category }}</span>
                    &nbsp; <span class="chip">{{ $categories[$category] ?? $items->count() }} produk</span>
                </td></tr></table>
            @elseif ($theme === 'promo')
                <table width="100%" class="cat-rule"><tr>
                    <td style="width: 1%; white-space: nowrap; vertical-align: bottom;" class="cat-no heavy">{{ str_pad($catNo, 2, '0', STR_PAD_LEFT) }}</td>
                    <td style="vertical-align: bottom; padding-bottom: 4pt;"><span class="cat-name heavy">{{ $category }}</span> &nbsp;<span class="chip">{{ $categories[$category] ?? $items->count() }} produk</span></td>
                </tr></table>
            @else
                <div class="cat-rule"><span class="cat-name heavy">{{ $category }}</span> &nbsp;<span class="chip">{{ $categories[$category] ?? $items->count() }} produk</span></div>
            @endif
        </div>
    @endif

    @if ($isGrid)
        <table class="grid">
            @foreach ($items->chunk($columns) as $row)
                <tr>
                    @foreach ($row as $p)
                        <td class="card" width="{{ round(100 / $columns, 2) }}%">
                            <table class="img-box"><tr><td style="{{ $p['image'] ? '' : 'background:#F1F5F9; border-radius:6pt;' }}">
                                @if ($p['image'])<img src="{{ $p['image'] }}">@else Tanpa foto @endif
                            </td></tr></table>
                            @if ($p['brand'])<div class="brand">{{ $p['brand'] }}</div>@endif
                            <div class="name">{{ $p['name'] }}</div>
                            @if ($o['show_code'])<div class="code">{{ $p['code'] }}</div>@endif
                            @if ($o['show_desc'] && $p['desc'])<div class="desc">{{ \Illuminate\Support\Str::limit(strip_tags($p['desc']), 130) }}</div>@endif

                            @if ($o['show_price'])
                                <div style="margin-top: 3pt;">
                                    @if ($p['variants']->count() > 1)<span class="from">Mulai </span>@endif
                                    <span class="price heavy {{ $p['original'] ? 'sale' : '' }}">{{ $rp($p['price']) }}</span>
                                </div>
                                @if ($p['original'])
                                    <div style="margin-top: 2pt;"><span class="strike">{{ $rp($p['original']) }}</span> &nbsp;<span class="badge-off">-{{ $off($p) }}%</span></div>
                                @endif
                            @endif
                            @if ($o['stock'] === 'label' && $p['stock'] <= 0)<div style="margin-top: 3pt;"><span class="out">Stok Habis</span></div>@endif

                            @if ($o['show_variants'] && $p['variants']->count() > 1)
                                <table class="vars">
                                    @foreach ($p['variants']->take($maxVar) as $v)
                                        <tr>
                                            <td>{{ $v['label'] ?? 'Varian ' . ($loop->iteration) }}@if ($o['stock'] === 'label' && $v['stock'] <= 0) <span class="muted">(habis)</span>@endif</td>
                                            @if ($o['show_price'])<td class="r">{{ $rp($v['price']) }}</td>@endif
                                        </tr>
                                    @endforeach
                                    @if ($p['variants']->count() > $maxVar)
                                        <tr><td colspan="2" class="muted">+{{ $p['variants']->count() - $maxVar }} varian lain</td></tr>
                                    @endif
                                </table>
                            @endif
                            @if ($p['qr'])
                                <table class="qr"><tr>
                                    <td><img src="{{ $p['qr'] }}"></td>
                                    <td style="padding-left: 4pt;">Pindai untuk lihat detail &amp; pesan</td>
                                </tr></table>
                            @endif
                        </td>
                    @endforeach
                    @for ($i = $row->count(); $i < $columns; $i++)
                        <td class="card empty"></td>
                    @endfor
                </tr>
            @endforeach
        </table>
    @else
        <table class="list">
            <thead><tr>
                <th>Produk</th>
                @if ($o['show_code'])<th>Kode</th>@endif
                @if ($o['show_variants'])<th>Varian</th>@endif
                @if ($o['show_price'])<th class="r">Harga</th>@endif
                @if ($o['show_qr'])<th style="width: 36pt; text-align: center;">Detail</th>@endif
            </tr></thead>
            <tbody>
                @foreach ($items as $p)
                    @foreach ($o['show_variants'] ? $p['variants'] : collect([null]) as $i => $v)
                        @php $pr = $v ?? ['price' => $p['price'], 'original' => $p['original']]; @endphp
                        <tr>
                            <td>
                                @if ($i === 0)
                                    <strong>{{ $p['name'] }}</strong>
                                    @if ($p['brand'])<span class="muted"> · {{ $p['brand'] }}</span>@endif
                                    @if ($o['stock'] === 'label' && $p['stock'] <= 0) <span class="out">Stok Habis</span>@endif
                                    @if ($o['show_desc'] && $p['desc'])<div class="desc">{{ \Illuminate\Support\Str::limit(strip_tags($p['desc']), 150) }}</div>@endif
                                @endif
                            </td>
                            @if ($o['show_code'])<td class="muted">{{ $i === 0 ? $p['code'] : '' }}</td>@endif
                            @if ($o['show_variants'])
                                <td>{{ $v['label'] ?? ($p['variants']->count() > 1 ? 'Varian ' . ($i + 1) : '') }}@if ($o['stock'] === 'label' && $v['stock'] <= 0) <span class="muted">(habis)</span>@endif</td>
                            @endif
                            @if ($o['show_price'])
                                <td class="r">
                                    <span class="{{ $pr['original'] ? 'price sale' : '' }}" style="font-size: inherit; font-weight: bold;">{{ $rp($pr['price']) }}</span>
                                    @if ($pr['original'])<br><span class="strike">{{ $rp($pr['original']) }}</span>@endif
                                </td>
                            @endif
                            @if ($o['show_qr'])
                                <td style="text-align: center; padding: 2pt;">@if ($i === 0 && $p['qr'])<img src="{{ $p['qr'] }}" style="width: 30pt; height: 30pt;">@endif</td>
                            @endif
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif
@empty
    <p style="margin-top: 40pt; text-align: center; color: #64748B;">Tidak ada produk yang cocok dengan pengaturan katalog ini.</p>
@endforelse

{{-- ═════════════════════════ PENUTUP ═════════════════════════ --}}
@if ($o['cover'] && $groups->flatten(1)->isNotEmpty())
    <div class="back">
        <table class="frame"><tr><td class="pad" style="vertical-align: middle;">
            @if ($store['logo'])
                @if ($theme === 'minimal')<img src="{{ $store['logo'] }}" style="height: 34pt; margin-bottom: 22pt;">
                @else<span class="logo-chip" style="margin-bottom: 22pt;"><img src="{{ $store['logo'] }}"></span>@endif
                <br>
            @endif
            <h2 class="back-title heavy" style="{{ $theme === 'minimal' ? 'color:#1E3A8A' : '' }}">Pesan atau tanya stok</h2>
            <div class="soft" style="font-size: 10pt; margin-bottom: 20pt;">
                Hubungi {{ $store['name'] }} untuk pemesanan, ketersediaan stok terbaru, dan rakitan PC sesuai kebutuhan.
            </div>
            <div class="{{ $theme === 'promo' ? 'panel' : '' }}">
                @if ($store['wa'])<div class="line"><div class="soft" style="font-size: 7pt;">WHATSAPP</div><div class="big heavy">{{ $store['wa'] }}</div></div>@endif
                @if ($store['phone'])<div class="line"><div class="soft" style="font-size: 7pt;">TELEPON</div><div class="big heavy">{{ $store['phone'] }}</div></div>@endif
                @if ($store['email'])<div class="line"><div class="soft" style="font-size: 7pt;">EMAIL</div><div style="font-size: 11pt; font-weight: bold;">{{ $store['email'] }}</div></div>@endif
                <div class="line"><div class="soft" style="font-size: 7pt;">WEBSITE</div><div style="font-size: 11pt; font-weight: bold;">{{ $site }}</div></div>
                @if ($store['address'])<div class="line"><div class="soft" style="font-size: 7pt;">ALAMAT</div><div style="font-size: 9pt;">{{ $store['address'] }}</div></div>@endif
            </div>
            @if ($o['show_price'])
                <div class="soft" style="font-size: 7pt; margin-top: 18pt;">{{ $period && $o['show_discount'] ? 'Harga promo berlaku ' . $period : 'Harga berlaku per ' . $date }} dan dapat berubah sewaktu-waktu.</div>
            @endif
        </td></tr></table>
    </div>
@endif

</body>
</html>
