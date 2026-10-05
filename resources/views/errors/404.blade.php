@php
    $appearance   = \App\Models\Appearance::latest()->first();
    $footer       = \App\Models\Footer::latest()->first();
    $siteName     = $appearance?->name_app ?: (\App\Models\StoreSetting::get('store_name') ?: 'Jaya PC Jakarta');

    $logoUrl = null;
    if ($appearance?->logo_app) {
        $logoUrl = \Illuminate\Support\Facades\Storage::url($appearance->logo_app);
    } elseif ($footer?->logo) {
        $logoUrl = \Illuminate\Support\Facades\Storage::url($footer->logo);
    } else {
        $storedLogos = \Illuminate\Support\Facades\Storage::disk('public')->files('logos');
        if (!empty($storedLogos)) {
            $logoUrl = \Illuminate\Support\Facades\Storage::url($storedLogos[0]);
        } else {
            $logoUrl = '/images/logo.png';
        }
    }

    $footerLogoUrl = $footer?->logo
        ? \Illuminate\Support\Facades\Storage::url($footer->logo)
        : $logoUrl;

    $phone        = $footer?->phone ?: (\App\Models\StoreSetting::get('store_phone') ?: '0812-8009-7479');
    $rawPhone     = preg_replace('/[^0-9]/', '', $phone);
    if (!str_starts_with($rawPhone, '62') && str_starts_with($rawPhone, '0')) {
        $rawPhone = '62' . substr($rawPhone, 1);
    }
    $waUrl        = 'https://wa.me/' . ($rawPhone ?: '6281280097479');
    $instagramUrl = 'https://instagram.com/jayapc';
    if ($footer && !empty($footer->social_links)) {
        foreach ($footer->social_links as $link) {
            if (($link['icon'] ?? '') === 'instagram' && !empty($link['link'])) {
                $instagramUrl = $link['link'];
            }
            if (($link['icon'] ?? '') === 'whatsapp' && !empty($link['link'])) {
                $waUrl = $link['link'];
            }
        }
    }

    // Ambil data kategori secara dinamis dari database
    $categories = \App\Models\Category::where('is_active', true)
        ->whereIn('slug', ['gpu', 'cpu', 'ram', 'storage', 'pre-built'])
        ->get()
        ->keyBy('slug');

    $cpuCategory      = $categories['cpu'] ?? \App\Models\Category::where('slug', 'cpu')->first();
    $gpuCategory      = $categories['gpu'] ?? \App\Models\Category::where('slug', 'gpu')->first();
    $ramCategory      = $categories['ram'] ?? \App\Models\Category::where('slug', 'ram')->first();
    $storageCategory  = $categories['storage'] ?? \App\Models\Category::where('slug', 'storage')->first();
    $prebuiltCategory = $categories['pre-built'] ?? \App\Models\Category::where('slug', 'pre-built')->first();

    $renderCategoryIcon = function (?App\Models\Category $category, string $defaultIcon = 'fa-solid fa-microchip') {
        $icon = $category?->icon;
        if (! $icon) {
            return '<i class="' . $defaultIcon . '" aria-hidden="true"></i>';
        }

        if (str_starts_with(trim($icon), '<svg')) {
            return $icon;
        }

        $clean = strtolower(trim($icon));

        // Format khusus CPU / Processor (Lucide Cpu atau fa-cpu)
        if ($clean === 'cpu' || str_contains($clean, 'fa-cpu')) {
            return '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="jp-cat-svg" aria-hidden="true"><rect width="16" height="16" x="4" y="4" rx="2"/><rect width="6" height="6" x="9" y="9" rx="1"/><path d="M15 2v2"/><path d="M15 20v2"/><path d="M2 15h2"/><path d="M2 9h2"/><path d="M20 15h2"/><path d="M20 9h2"/><path d="M9 2v2"/><path d="M9 20v2"/></svg>';
        }

        // FontAwesome class yang valid
        if (str_starts_with($icon, 'fa-') || str_contains($icon, 'fa-')) {
            return '<i class="' . e($icon) . '" aria-hidden="true"></i>';
        }

        // Pemetaan icon Lucide ke FontAwesome
        $lucideToFa = [
            'gpu'          => 'fa-solid fa-microchip',
            'circuitboard' => 'fa-solid fa-memory',
            'harddrive'    => 'fa-solid fa-hard-drive',
            'microchip'    => 'fa-solid fa-server',
            'zap'          => 'fa-solid fa-bolt',
            'box'          => 'fa-solid fa-box',
            'pccase'       => 'fa-solid fa-desktop',
            'monitor'      => 'fa-solid fa-desktop',
            'boxselect'    => 'fa-solid fa-cube',
            'tv'           => 'fa-solid fa-tv',
            'keyboard'     => 'fa-solid fa-keyboard',
            'wifi'         => 'fa-solid fa-wifi',
            'camera'       => 'fa-solid fa-camera',
            'filecode'     => 'fa-solid fa-file-code',
            'database'     => 'fa-solid fa-database',
            'briefcase'    => 'fa-solid fa-briefcase',
            'wind'         => 'fa-solid fa-wind',
        ];

        if (isset($lucideToFa[$clean])) {
            return '<i class="' . $lucideToFa[$clean] . '" aria-hidden="true"></i>';
        }

        return '<i class="' . $defaultIcon . '" aria-hidden="true"></i>';
    };
@endphp
<!DOCTYPE html>
<html lang="id" dir="ltr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">

  <title>404: Halaman Tidak Ditemukan | {{ $siteName }}</title>
  <meta name="description" content="Halaman yang kamu cari tidak ditemukan. Kembali ke {{ $siteName }} dan lanjut belanja komponen PC gaming terbaik.">
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" href="/favicon.ico" type="image/x-icon">
  <meta name="theme-color" content="#1E3A8A">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdnjs.cloudflare.com">

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

  <link rel="stylesheet" href="/fe/assets/css/variables.css">
  <link rel="stylesheet" href="/fe/assets/css/base.css">
  <link rel="stylesheet" href="/fe/assets/css/components.css">
  <link rel="stylesheet" href="/fe/assets/css/layout.css">
  <link rel="stylesheet" href="/fe/assets/css/pages/home.css">
  <link rel="stylesheet" href="/fe/assets/css/responsive/desktop.css">
  <link rel="stylesheet" href="/fe/assets/css/responsive/tablet.css">
  <link rel="stylesheet" href="/fe/assets/css/responsive/mobile.css">

  <style>
    .jp-error-page {
      min-height        : 100vh;
      display           : flex;
      flex-direction    : column;
      background-color  : var(--jp-bg-body);
      overflow-x        : hidden;
    }

    .jp-error-main {
      flex          : 1;
      display       : flex;
      align-items   : center;
      padding       : var(--jp-space-12) 0;
    }

    .jp-error-wrap {
      display        : flex;
      align-items    : center;
      gap            : var(--jp-space-12);
      max-width      : 1040px;
      margin         : 0 auto;
      padding        : 0 var(--jp-space-6);
      width          : 100%;
    }

    .jp-error-illustration {
      flex-shrink : 0;
      position    : relative;
      width       : 300px;
      display     : flex;
      align-items : center;
      justify-content: center;
    }

    .jp-error-code {
      font-size     : 9.5rem;
      font-weight   : var(--jp-fw-black);
      line-height   : 1;
      background    : linear-gradient(135deg, var(--jp-primary) 0%, var(--jp-primary-light) 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      letter-spacing: -0.05em;
      user-select   : none;
      position      : relative;
      z-index       : 2;
    }

    .jp-error-circle-1 {
      position        : absolute;
      top             : -15px;
      right           : -15px;
      width           : 150px;
      height          : 150px;
      border-radius   : 50%;
      background      : linear-gradient(135deg, var(--jp-accent) 0%, var(--jp-accent-light) 100%);
      opacity         : 0.12;
      z-index         : 1;
      animation       : jp-float 4s ease-in-out infinite;
    }

    .jp-error-circle-2 {
      position        : absolute;
      bottom          : 15px;
      left            : -20px;
      width           : 95px;
      height          : 95px;
      border-radius   : 50%;
      background      : var(--jp-primary);
      opacity         : 0.08;
      z-index         : 1;
      animation       : jp-float 6s ease-in-out infinite reverse;
    }

    .jp-error-icon {
      font-size       : 3.5rem;
      color           : var(--jp-primary);
      opacity         : 0.15;
      position        : absolute;
      bottom          : 5px;
      right           : 5px;
      animation       : jp-spin-slow 20s linear infinite;
    }

    .jp-error-content {
      flex      : 1;
      min-width : 0;
    }

    .jp-error-badge {
      display         : inline-flex;
      align-items     : center;
      gap             : var(--jp-space-2);
      background-color: var(--jp-danger-subtle);
      border          : 1px solid var(--jp-danger);
      color           : var(--jp-danger);
      padding         : var(--jp-space-1) var(--jp-space-4);
      border-radius   : var(--jp-radius-full);
      font-size       : var(--jp-text-xs);
      font-weight     : var(--jp-fw-bold);
      text-transform  : uppercase;
      letter-spacing  : var(--jp-ls-wider);
      margin-bottom   : var(--jp-space-4);
    }

    .jp-error-title {
      font-size     : var(--jp-text-4xl);
      font-weight   : var(--jp-fw-extrabold);
      color         : var(--jp-gray-900);
      text-transform: uppercase;
      letter-spacing: var(--jp-ls-tight);
      line-height   : var(--jp-lh-tight);
      margin-bottom : var(--jp-space-3);
    }

    .jp-error-title .accent { color: var(--jp-primary); }

    .jp-error-desc {
      font-size    : var(--jp-text-base);
      color        : var(--jp-gray-600);
      line-height  : var(--jp-lh-relaxed);
      margin-bottom: var(--jp-space-6);
      max-width    : 480px;
    }

    .jp-error-search {
      position      : relative;
      margin-bottom : var(--jp-space-6);
      max-width     : 440px;
      width         : 100%;
    }

    .jp-error-search input {
      width           : 100%;
      height          : 48px;
      padding         : 0 54px 0 var(--jp-space-5);
      border          : var(--jp-border-width-2) solid var(--jp-border-color);
      border-radius   : var(--jp-radius-full);
      font-family     : var(--jp-font-primary);
      font-size       : var(--jp-text-sm);
      color           : var(--jp-gray-900);
      background-color: var(--jp-white);
      transition      : border-color var(--jp-transition-fast), box-shadow var(--jp-transition-fast);
    }

    .jp-error-search input:focus {
      border-color : var(--jp-primary);
      box-shadow   : 0 0 0 3px rgba(30, 58, 138, 0.12);
      outline      : none;
    }

    .jp-error-search button {
      position        : absolute;
      right           : 5px;
      top             : 5px;
      width           : 38px;
      height          : 38px;
      border-radius   : var(--jp-radius-full);
      background-color: var(--jp-primary);
      border          : none;
      color           : var(--jp-white);
      font-size       : var(--jp-text-sm);
      display         : flex;
      align-items     : center;
      justify-content : center;
      cursor          : pointer;
      transition      : background-color var(--jp-transition-fast), transform var(--jp-transition-fast);
    }

    .jp-error-search button:hover {
      background-color: var(--jp-primary-dark);
      transform: scale(1.04);
    }

    .jp-error-actions {
      display      : flex;
      flex-wrap    : wrap;
      align-items  : center;
      gap          : var(--jp-space-3);
      margin-bottom: var(--jp-space-8);
    }

    .jp-error-links {
      border-top  : var(--jp-border-width) solid var(--jp-border-color);
      padding-top : var(--jp-space-6);
    }

    .jp-error-links-title {
      font-size     : var(--jp-text-xs);
      font-weight   : var(--jp-fw-semibold);
      color         : var(--jp-gray-500);
      text-transform: uppercase;
      letter-spacing: var(--jp-ls-wider);
      margin-bottom : var(--jp-space-3);
    }

    .jp-error-link-grid {
      display               : grid;
      grid-template-columns : repeat(2, 1fr);
      gap                   : var(--jp-space-3);
    }

    .jp-error-link-item {
      display         : flex;
      align-items     : center;
      gap             : var(--jp-space-3);
      padding         : var(--jp-space-3) var(--jp-space-4);
      background-color: var(--jp-bg-surface);
      border          : var(--jp-border-width) solid var(--jp-border-color);
      border-radius   : var(--jp-radius-lg);
      text-decoration : none;
      transition      : border-color var(--jp-transition-fast), background-color var(--jp-transition-fast), transform var(--jp-transition-fast);
      color           : var(--jp-gray-700);
      font-size       : var(--jp-text-sm);
      font-weight     : var(--jp-fw-medium);
    }

    .jp-error-link-item:hover {
      border-color     : var(--jp-primary);
      background-color : var(--jp-primary-subtle);
      color            : var(--jp-primary);
      transform        : translateY(-2px);
    }

    .jp-error-link-item i,
    .jp-error-link-item svg {
      font-size   : var(--jp-text-base);
      color       : var(--jp-primary);
      flex-shrink : 0;
      width       : 20px;
      height      : 20px;
      text-align  : center;
      display     : inline-flex;
      align-items : center;
      justify-content: center;
    }

    .jp-error-footer-inner {
      display         : flex;
      align-items     : center;
      justify-content : space-between;
      flex-wrap       : wrap;
      gap             : 1rem;
    }

    .jp-btn:focus-visible,
    .jp-nav-icon-btn:focus-visible,
    .jp-btn-rakit:focus-visible,
    .jp-error-link-item:focus-visible,
    .jp-error-search button:focus-visible {
      outline: 2px solid var(--jp-primary);
      outline-offset: 2px;
    }

    @keyframes jp-float {
      0%, 100% { transform: translateY(0); }
      50%       { transform: translateY(-14px); }
    }

    @keyframes jp-spin-slow {
      from { transform: rotate(0deg); }
      to   { transform: rotate(360deg); }
    }

    @media (max-width: 991px) {
      .jp-error-wrap {
        gap : var(--jp-space-8);
      }
      .jp-error-illustration {
        width : 240px;
      }
      .jp-error-code {
        font-size : 8rem;
      }
      .jp-error-title {
        font-size : var(--jp-text-3xl);
      }
    }

    @media (max-width: 767px) {
      .jp-error-main {
        padding : var(--jp-space-8) 0;
      }
      .jp-error-wrap {
        flex-direction : column;
        text-align     : center;
        gap            : var(--jp-space-6);
        padding        : 0 var(--jp-space-4);
      }
      .jp-error-illustration {
        width : 180px;
        margin: 0 auto;
      }
      .jp-error-code {
        font-size : 6.5rem;
      }
      .jp-error-title {
        font-size : var(--jp-text-2xl);
      }
      .jp-error-desc {
        max-width : 100%;
        margin-left: auto;
        margin-right: auto;
        font-size : var(--jp-text-sm);
      }
      .jp-error-search {
        max-width : 100%;
        margin-left: auto;
        margin-right: auto;
      }
      .jp-error-actions {
        justify-content: center;
      }
      .jp-error-link-grid {
        grid-template-columns: 1fr;
      }
      .jp-error-footer-inner {
        flex-direction: column;
        text-align: center;
        gap: var(--jp-space-3);
      }
    }

    @media (max-width: 520px) {
      .jp-error-code {
        font-size : 5.5rem;
      }
      .jp-error-actions {
        flex-direction: column;
        width: 100%;
        max-width: 360px;
        margin-left: auto;
        margin-right: auto;
      }
      .jp-error-actions .jp-btn {
        width: 100%;
        justify-content: center;
      }
    }
  </style>
</head>

<body class="jp-error-page">

  <!-- Navbar -->
  <nav class="jp-navbar" role="navigation" aria-label="Navigasi utama" id="jpNavbar">
    <div class="jp-container">
      <div class="jp-navbar-inner">
        <a href="/" class="jp-navbar-brand" aria-label="{{ $siteName }}: Halaman Utama">
          <img src="{{ $logoUrl }}"
               onerror="this.onerror=null; this.src='/images/logo.png';"
               alt="{{ $siteName }}"
               width="120"
               height="36"
               style="max-height:36px;width:auto;object-fit:contain;"
               loading="eager">
        </a>
        <div class="jp-navbar-actions">
          <a href="/shop" class="jp-nav-icon-btn" aria-label="Toko">
            <i class="fa-solid fa-store" aria-hidden="true"></i>
          </a>
          <a href="/cart" class="jp-nav-icon-btn" aria-label="Keranjang">
            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
          </a>
          <a href="/pc-builder" class="jp-btn-rakit">
            <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i> Rakit PC
          </a>
        </div>
      </div>
    </div>
  </nav>

  <!-- Main Error Content -->
  <main id="jp-main-content" class="jp-error-main" role="main" aria-label="Halaman error 404">
    <div class="jp-error-wrap">

      <!-- Ilustrasi Kiri -->
      <div class="jp-error-illustration" aria-hidden="true">
        <div class="jp-error-circle-1"></div>
        <div class="jp-error-circle-2"></div>
        <div class="jp-error-code">404</div>
        <i class="jp-error-icon fa-solid fa-gear"></i>
      </div>

      <!-- Konten Kanan -->
      <div class="jp-error-content">

        <div class="jp-error-badge">
          <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
          Error 404: Halaman Tidak Ditemukan
        </div>

        <h1 class="jp-error-title">
          Halaman Tidak<br>
          <span class="accent">Ditemukan</span>
        </h1>

        <p class="jp-error-desc">
          Oops! Halaman yang kamu cari sepertinya sudah dipindah, dihapus,
          atau mungkin URL-nya salah ketik. Jangan khawatir, masih banyak
          produk PC gaming terbaik yang bisa kamu temukan di {{ $siteName }}!
        </p>

        <!-- Search Form -->
        <form action="/shop" method="GET" class="jp-error-search" id="jpErrorSearchForm" role="search" aria-label="Cari produk">
          <input type="search"
                 name="q"
                 id="jpErrorSearch"
                 placeholder="Cari GPU, CPU, RAM, SSD..."
                 aria-label="Cari produk di {{ $siteName }}"
                 autocomplete="off">
          <button type="submit" id="jpErrorSearchBtn" aria-label="Cari produk">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
          </button>
        </form>

        <!-- Action Buttons -->
        <div class="jp-error-actions">
          <a href="/" class="jp-btn jp-btn-primary jp-btn-lg">
            <i class="fa-solid fa-house" aria-hidden="true"></i>
            Ke Beranda
          </a>
          <a href="/shop" class="jp-btn jp-btn-outline-primary jp-btn-lg">
            <i class="fa-solid fa-store" aria-hidden="true"></i>
            Lihat Produk
          </a>
          <button type="button" onclick="handleGoBack()" class="jp-btn jp-btn-ghost jp-btn-lg" aria-label="Kembali ke halaman sebelumnya">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            Kembali
          </button>
        </div>

        <!-- Quick Links -->
        <div class="jp-error-links">
          <p class="jp-error-links-title">Atau langsung ke</p>
          <div class="jp-error-link-grid">
            <a href="/shop?cat={{ $gpuCategory?->slug ?? 'gpu' }}" class="jp-error-link-item">
              {!! $renderCategoryIcon($gpuCategory, 'fa-solid fa-microchip') !!}
              <span>{{ $gpuCategory?->name ?? 'Graphics Card' }}</span>
            </a>
            <a href="/shop?cat={{ $cpuCategory?->slug ?? 'cpu' }}" class="jp-error-link-item">
              {!! $renderCategoryIcon($cpuCategory, 'fa-solid fa-microchip') !!}
              <span>{{ $cpuCategory?->name ?? 'Processor' }}</span>
            </a>
            <a href="/shop?cat={{ $ramCategory?->slug ?? 'ram' }}" class="jp-error-link-item">
              {!! $renderCategoryIcon($ramCategory, 'fa-solid fa-memory') !!}
              <span>{{ $ramCategory?->name ?? 'RAM DDR4 & DDR5' }}</span>
            </a>
            <a href="/shop?cat={{ $storageCategory?->slug ?? 'storage' }}" class="jp-error-link-item">
              {!! $renderCategoryIcon($storageCategory, 'fa-solid fa-hard-drive') !!}
              <span>{{ $storageCategory?->name ?? 'SSD & HDD' }}</span>
            </a>
            <a href="/shop?cat={{ $prebuiltCategory?->slug ?? 'pre-built' }}" class="jp-error-link-item">
              {!! $renderCategoryIcon($prebuiltCategory, 'fa-solid fa-desktop') !!}
              <span>{{ $prebuiltCategory?->name ?? 'Pre-Built PC' }}</span>
            </a>
            <a href="/shop?filter=sale" class="jp-error-link-item"
               style="border-color:var(--jp-danger-subtle);color:var(--jp-danger);">
              <i class="fa-solid fa-fire" aria-hidden="true" style="color:var(--jp-danger);"></i>
              On Sale: Diskon s/d 50%
            </a>
            <a href="/pc-builder" class="jp-error-link-item"
               style="border-color:var(--jp-accent);color:var(--jp-accent-dark);">
              <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true" style="color:var(--jp-accent);"></i>
              Rakit PC Configurator
            </a>
            <a href="/contact" class="jp-error-link-item">
              <i class="fa-solid fa-headset" aria-hidden="true"></i>
              Hubungi Kami
            </a>
          </div>
        </div>

      </div>
    </div>
  </main>

  <!-- Footer Minimal -->
  <footer style="background:var(--jp-bg-footer);padding:var(--jp-space-6) 0;" role="contentinfo">
    <div class="jp-container">
      <div class="jp-error-footer-inner">
        <a href="/" aria-label="{{ $siteName }}">
          <img src="{{ $footerLogoUrl }}"
               onerror="this.onerror=null; this.src='/images/logo.png';"
               alt="{{ $siteName }}"
               style="height:28px;width:auto;object-fit:contain;filter:brightness(0) invert(1);">
        </a>
        <p style="font-size:var(--jp-text-xs);color:rgba(255,255,255,0.6);margin:0;">
          &copy; {{ date('Y') }} {{ $siteName }}. Toko PC Gaming &amp; Office Terpercaya.
        </p>
        <div style="display:flex;gap:var(--jp-space-4);align-items:center;">
          <a href="{{ $waUrl }}"
             style="color:rgba(255,255,255,0.7);font-size:var(--jp-text-sm);transition:color var(--jp-transition-fast);"
             target="_blank" rel="noopener noreferrer" aria-label="WhatsApp {{ $siteName }}">
            <i class="fa-brands fa-whatsapp"></i>
          </a>
          <a href="{{ $instagramUrl }}"
             style="color:rgba(255,255,255,0.7);font-size:var(--jp-text-sm);transition:color var(--jp-transition-fast);"
             target="_blank" rel="noopener noreferrer" aria-label="Instagram {{ $siteName }}">
            <i class="fa-brands fa-instagram"></i>
          </a>
        </div>
      </div>
    </div>
  </footer>

  <!-- Floating WA -->
  <a href="{{ $waUrl }}" class="jp-wa-float"
     target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp {{ $siteName }}">
    <i class="fa-brands fa-whatsapp"></i>
  </a>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>

  <script>
    function handleGoBack() {
      if (window.history.length > 1) {
        window.history.back();
      } else {
        window.location.href = '/';
      }
    }

    document.addEventListener('DOMContentLoaded', function() {
      var searchForm = document.getElementById('jpErrorSearchForm');
      var searchInput = document.getElementById('jpErrorSearch');

      if (searchForm && searchInput) {
        searchForm.addEventListener('submit', function(e) {
          var q = searchInput.value.trim();
          if (!q) {
            e.preventDefault();
            searchInput.focus();
          }
        });
      }

      // Auto-focus search input only on desktop screens
      if (window.innerWidth >= 768 && searchInput) {
        setTimeout(function() {
          searchInput.focus();
        }, 300);
      }
    });
  </script>

</body>
</html>
