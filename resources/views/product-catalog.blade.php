<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>{{ $o['title'] }}</title>
@php
    $rp      = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $isGrid  = $o['layout'] !== 'table';
    $small   = $columns >= 4 || $o['paper'] === 'a5';
    $imgH    = $columns >= 4 ? 90 : ($columns === 3 ? 110 : 150);
    $maxVar  = $columns >= 4 ? 3 : 5;
@endphp
<style>
    /* Margin dalam pt, sama dengan koordinat header/footer di ProductCatalogController::drawHeaderFooter() */
    @page { margin: 56pt 28pt 44pt 28pt; }
    * { box-sizing: border-box; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: {{ $small ? 8.5 : 9.5 }}px; color: #0F172A; line-height: 1.35; margin: 0; }

    /* Header & footer digambar di ProductCatalogController::pdf() supaya tidak muncul di sampul */

    /* Sampul */
    .cover { page-break-after: always; }
    .cover-band { background: #1E3A8A; color: #fff; padding: 36px 32px; margin-top: 120px; }
    .cover-title { font-size: 30px; font-weight: 700; margin: 0 0 6px; }
    .cover-sub { font-size: 12px; color: #DBEAFE; }
    .cover-logo { max-height: 70px; max-width: 220px; margin-bottom: 18px; }
    .cover-store { font-size: 16px; font-weight: 700; color: #1E3A8A; margin: 36px 0 6px; }
    .cover-contact { font-size: 10px; color: #334155; line-height: 1.7; }

    .cat-head { font-size: 13px; font-weight: 700; color: #1E3A8A; margin: 14px 0 8px; padding-bottom: 4px; border-bottom: 1px solid #CBD5E1; page-break-after: avoid; }
    .cat-head span { font-size: 9px; font-weight: 400; color: #475569; }

    /* Kartu grid */
    table.grid { width: 100%; border-collapse: separate; border-spacing: 6px 6px; table-layout: fixed; }
    .card { border: 1px solid #E2E8F0; border-radius: 6px; padding: 8px; vertical-align: top; page-break-inside: avoid; }
    .card.empty { border: none; }
    table.img-box { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.img-box td { height: {{ $imgH }}px; text-align: center; vertical-align: middle; border-radius: 4px; color: #64748B; font-size: 8px; }
    table.img-box td.none { background: #F1F5F9; }
    table.img-box img { max-width: 100%; max-height: {{ $imgH }}px; }
    .brand { font-size: 7.5px; color: #475569; text-transform: uppercase; }
    .name { font-weight: 700; font-size: {{ $small ? 9 : 10.5 }}px; margin: 1px 0 3px; }
    .code { font-size: 7.5px; color: #475569; }
    .desc { color: #334155; margin: 3px 0; font-size: {{ $small ? 7.5 : 8.5 }}px; }
    .price { font-weight: 700; font-size: {{ $small ? 10 : 12 }}px; color: #0F172A; }
    .price.sale { color: #DC2626; }
    .from { font-size: 7.5px; color: #475569; font-weight: 400; }
    .strike { text-decoration: line-through; color: #64748B; font-size: 8px; }
    .out { display: inline-block; background: #FEF2F2; color: #B91C1C; font-size: 7.5px; font-weight: 700; padding: 1px 5px; border-radius: 3px; }
    table.vars { width: 100%; border-collapse: collapse; margin-top: 5px; font-size: {{ $small ? 7.5 : 8 }}px; }
    table.vars td { padding: 2px 0; border-top: 1px dotted #CBD5E1; }
    table.vars td.r { text-align: right; white-space: nowrap; padding-left: 4px; }
    .muted { color: #475569; }

    /* Tabel daftar harga */
    table.list { width: 100%; border-collapse: collapse; }
    table.list th { background: #1E3A8A; color: #fff; text-align: left; padding: 5px 6px; font-size: 8.5px; }
    table.list td { padding: 4px 6px; border-bottom: 1px solid #E2E8F0; vertical-align: top; }
    table.list tr { page-break-inside: avoid; }
    table.list td.r, table.list th.r { text-align: right; white-space: nowrap; }
</style>
</head>
<body>

@if ($o['cover'])
    <div class="cover">
        <div class="cover-band">
            @if ($store['logo'])<img class="cover-logo" src="{{ $store['logo'] }}"><br>@endif
            <div class="cover-title">{{ $o['title'] }}</div>
            <div class="cover-sub">Berlaku per {{ now()->locale('id')->translatedFormat('j F Y') }}{{ $o['show_price'] ? ' · Harga dapat berubah sewaktu-waktu' : '' }}</div>
        </div>
        <div style="padding: 0 32px;">
            <div class="cover-store">{{ $store['name'] }}</div>
            <div class="cover-contact">
                @if ($store['address']){{ $store['address'] }}<br>@endif
                @if ($store['phone'])Telepon: {{ $store['phone'] }}<br>@endif
                @if ($store['wa'])WhatsApp: {{ $store['wa'] }}<br>@endif
                @if ($store['email'])Email: {{ $store['email'] }}<br>@endif
                {{ preg_replace('#^https?://#', '', rtrim(config('app.url'), '/')) }}
            </div>
        </div>
    </div>
@endif

@forelse ($groups as $category => $items)
    @if ($category !== '')
        <div class="cat-head">{{ $category }} <span>({{ $items->count() }} produk)</span></div>
    @endif

    @if ($isGrid)
        <table class="grid">
            @foreach ($items->chunk($columns) as $row)
                <tr>
                    @foreach ($row as $p)
                        <td class="card" width="{{ round(100 / $columns, 2) }}%">
                            <table class="img-box"><tr><td class="{{ $p['image'] ? '' : 'none' }}">
                                @if ($p['image'])<img src="{{ $p['image'] }}">@else Tanpa foto @endif
                            </td></tr></table>
                            @if ($p['brand'])<div class="brand">{{ $p['brand'] }}</div>@endif
                            <div class="name">{{ $p['name'] }}</div>
                            @if ($o['show_code'])<div class="code">{{ $p['code'] }}</div>@endif
                            @if ($o['show_desc'] && $p['desc'])<div class="desc">{{ \Illuminate\Support\Str::limit(strip_tags($p['desc']), 140) }}</div>@endif

                            @if ($o['show_price'])
                                <div>
                                    @if ($p['variants']->count() > 1)<span class="from">Mulai </span>@endif
                                    <span class="price {{ $p['original'] ? 'sale' : '' }}">{{ $rp($p['price']) }}</span>
                                    @if ($p['original'])<br><span class="strike">{{ $rp($p['original']) }}</span>@endif
                                </div>
                            @endif
                            @if ($o['stock'] === 'label' && $p['stock'] <= 0)<div style="margin-top:3px"><span class="out">Stok Habis</span></div>@endif

                            @if ($o['show_variants'] && $p['variants']->count() > 1)
                                <table class="vars">
                                    @foreach ($p['variants']->take($maxVar) as $v)
                                        <tr>
                                            <td>{{ $v['label'] }}@if ($o['stock'] === 'label' && $v['stock'] <= 0) <span class="muted">(habis)</span>@endif</td>
                                            @if ($o['show_price'])<td class="r">{{ $rp($v['price']) }}</td>@endif
                                        </tr>
                                    @endforeach
                                    @if ($p['variants']->count() > $maxVar)
                                        <tr><td colspan="2" class="muted">+{{ $p['variants']->count() - $maxVar }} varian lain</td></tr>
                                    @endif
                                </table>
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
            </tr></thead>
            <tbody>
                @foreach ($items as $p)
                    @foreach ($o['show_variants'] ? $p['variants'] : collect([null]) as $i => $v)
                        <tr>
                            <td>
                                @if ($i === 0)
                                    <strong>{{ $p['name'] }}</strong>
                                    @if ($p['brand'])<span class="muted"> · {{ $p['brand'] }}</span>@endif
                                    @if ($o['stock'] === 'label' && $p['stock'] <= 0) <span class="out">Stok Habis</span>@endif
                                    @if ($o['show_desc'] && $p['desc'])<div class="desc">{{ \Illuminate\Support\Str::limit(strip_tags($p['desc']), 160) }}</div>@endif
                                @endif
                            </td>
                            @if ($o['show_code'])<td class="muted">{{ $i === 0 ? $p['code'] : '' }}</td>@endif
                            @if ($o['show_variants'])
                                <td>{{ $v['label'] }}@if ($o['stock'] === 'label' && $v['stock'] <= 0) <span class="muted">(habis)</span>@endif</td>
                            @endif
                            @if ($o['show_price'])
                                @php $pr = $v ?? ['price' => $p['price'], 'original' => $p['original']]; @endphp
                                <td class="r">
                                    <span class="{{ $pr['original'] ? 'price sale' : '' }}" style="font-size:inherit">{{ $rp($pr['price']) }}</span>
                                    @if ($pr['original'])<br><span class="strike">{{ $rp($pr['original']) }}</span>@endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif
@empty
    <p style="margin-top:40px; text-align:center; color:#475569;">Tidak ada produk yang cocok dengan pengaturan katalog ini.</p>
@endforelse

</body>
</html>
