<?php

namespace App\Http\Middleware;

use Inertia\Middleware;
use App\Models\Appearance;
use Illuminate\Http\Request;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Storage;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    // ponytail: static per-request cache avoids repeated DB hits inside lazy closures
    private static ?Appearance $cachedAppearance = null;
    private static ?array $cachedSettings = null;

    private function appearance(): ?Appearance
    {
        return static::$cachedAppearance ??= Appearance::latest()->first();
    }

    private function settings(): array
    {
        return static::$cachedSettings ??= \App\Models\StoreSetting::allAsArray();
    }

    /**
     * Nomor + template pesan WhatsApp untuk seluruh frontend.
     * Satu-satunya sumber; jangan hardcode nomor atau kalimat di komponen.
     */
    private function whatsapp(): array
    {
        $saved = $this->settings();

        $messages = [];
        foreach (config('whatsapp.fields') as $key => $field) {
            // Kolom yang dikosongkan admin harus balik ke default, bukan bikin
            // pesannya hilang. `??` tidak cukup — nilainya tersimpan '' bukan null.
            $value = trim((string) ($saved[$key] ?? ''));
            $messages[$key] = $value !== '' ? $value : $field['default'];
        }

        $raw = trim((string) ($saved['whatsapp_number'] ?? '')) ?: config('whatsapp.number');
        $digits = preg_replace('/\D/', '', $raw);
        $primaryNumber = str_starts_with($digits, '0') ? '62' . substr($digits, 1) : $digits;

        // Multi contacts
        $rawContacts = json_decode($saved['whatsapp_contacts'] ?? '[]', true);
        if (!is_array($rawContacts) || empty($rawContacts)) {
            $rawContacts = [
                [
                    'id' => 'wa-1',
                    'name' => 'Customer Care & Layanan Garansi',
                    'number' => $raw,
                    'role_desc' => 'Bantuan klaim, retur barang, dan status pesanan',
                    'hours' => 'Senin – Sabtu: 09.00 – 18.00 WIB',
                    'is_active' => true,
                ],
                [
                    'id' => 'wa-2',
                    'name' => 'Konsultasi Rakit PC & Gaming',
                    'number' => '081280097479',
                    'role_desc' => 'Rekomendasi spesifikasi & simulasi budget rakit',
                    'hours' => 'Setiap Hari: 09.00 – 21.00 WIB',
                    'is_active' => true,
                ],
            ];
        }

        $contacts = [];
        foreach ($rawContacts as $c) {
            if (($c['is_active'] ?? true) === false) {
                continue;
            }
            $cNum = trim((string) ($c['number'] ?? ''));
            if (!$cNum) {
                continue;
            }
            $cDigits = preg_replace('/\D/', '', $cNum);
            $cWaNumber = str_starts_with($cDigits, '0') ? '62' . substr($cDigits, 1) : $cDigits;

            $contacts[] = [
                'id'         => $c['id'] ?? uniqid('wa_'),
                'name'       => $c['name'] ?? 'Customer Support',
                'number'     => $cWaNumber,
                'raw_number' => $cNum,
                'role_desc'  => $c['role_desc'] ?? '',
                'hours'      => $c['hours'] ?? '',
            ];
        }

        return [
            // 08xx → 628xx, format yang diterima wa.me
            'number'          => $primaryNumber,
            'widget_title'    => trim((string) ($saved['whatsapp_widget_title'] ?? '')) ?: 'Ada yang bisa kami bantu?',
            'widget_subtitle' => trim((string) ($saved['whatsapp_widget_subtitle'] ?? '')) ?: 'Pilih customer support atau divisi yang ingin Anda hubungi:',
            'contacts'        => $contacts,
            'messages'        => $messages,
        ];
    }

    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return [
            ...parent::share($request),
            'siteHeader'    => function () {
                $header = \App\Models\Header::first();
                // Menu nonaktif disimpan di admin tapi tidak tampil di toko.
                if ($header && is_array($header->navbar)) {
                    $header->navbar = array_values(array_filter(
                        $header->navbar,
                        fn ($nav) => ($nav['is_active'] ?? true) !== false,
                    ));
                }

                return $header;
            },
            'whatsapp'      => fn () => $this->whatsapp(),
            'gtmId'         => fn () => ($this->settings()['gtm_container_id'] ?? null) ?: null,
            'turnstileSiteKey' => config('services.turnstile.secret_key') ? config('services.turnstile.site_key') : null,
            'helpSupport'   => function () {
                $data = \App\Models\HelpSupport::first();
                if (! $data) return null;

                $now = now()->format('H:i'); // Asia/Jakarta from config/app.php
                $isCurrentlyOnline = $data->is_team_online
                    && $data->open_time
                    && $data->close_time
                    && $now >= $data->open_time
                    && $now <= $data->close_time;

                return array_merge($data->toArray(), ['is_currently_online' => $isCurrentlyOnline]);
            },
            'siteFooter'    => fn () => \App\Models\Footer::first(),
            'footerBrands'  => function () {
                $footer = \App\Models\Footer::first();
                if (! $footer?->brand_ids) return [];
                return \App\Models\Brand::whereIn('id', $footer->brand_ids)
                    ->where('is_active', true)
                    ->orderBy('order')
                    ->get(['name', 'slug', 'logo'])
                    ->map(fn ($b) => [
                        'name' => $b->name,
                        'slug' => $b->slug,
                        'logo' => $b->logo ? \Illuminate\Support\Facades\Storage::url($b->logo) : null,
                    ])
                    ->toArray();
            },
            'name' => fn () => $this->appearance()?->name_app ?? config('app.name'),
            'icon' => fn () => ($i = $this->appearance()?->icon_app) ? Storage::url($i) : null,
            'logo' => fn () => ($l = $this->appearance()?->logo_app) ? Storage::url($l) : null,
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
                'canUsePoints' => fn () => app(\App\Services\PointService::class)->eligible($request->user()),
                'roleName' => $request->user()?->roles->sortByDesc(fn($r) => $r->name === 'user' ? 0 : 1)->first()?->name,
                'permissions' => function () use ($request) {
                    $user = $request->user();
                    if (! $user) return (object) [];

                    // ponytail: whitelist UI-only permissions. array_filter strips false entries
                    // so the client only receives permissions the user actually has — nothing more.
                    $whitelist = [
                        'dashboard', 'review-page', 'review-approve', 'review-delete',
                        'category-page','category-create','category-edit','category-delete',
                        'product-page','product-create','product-edit','product-delete',
                        'brand-page','brand-create','brand-edit','brand-delete',
                        'pc-builder-category-page','pc-builder-category-create','pc-builder-category-edit','pc-builder-category-delete',
                        'pc-option-page','pc-option-create','pc-option-edit','pc-option-delete',
                        'pc-package-page','pc-package-create','pc-package-edit','pc-package-delete',
                        'pc-compatibility-page','pc-compatibility-create','pc-compatibility-edit','pc-compatibility-delete',
                        'discount-page','discount-create','discount-edit','discount-delete',
                        'landingpage-header-page','landingpage-header-edit',
                        'landingpage-partner-brand-page','landingpage-partner-brand-create','landingpage-partner-brand-edit','landingpage-partner-brand-delete',
                        'landingpage-gaming-pc-page','landingpage-gaming-pc-edit',
                        'landingpage-searching-category-page','landingpage-searching-category-edit',
                        'landingpage-featured-section-page','landingpage-featured-section-edit',
                        'landingpage-why-choose-us-page','landingpage-why-choose-us-edit',
                        'landingpage-testimonial-page','landingpage-testimonial-edit',
                        'landingpage-footer-page','landingpage-footer-edit',
                        'landingpage-contact-page','landingpage-contact-edit',
                        'landingpage-help-support-page','landingpage-help-support-edit',
                        'landingpage-pc-builder-page','landingpage-pc-builder-edit',
                        'landingpage-event-page','landingpage-event-create','landingpage-event-edit','landingpage-event-delete',
                        'landingpage-portfolio-page','landingpage-portfolio-edit',
                        'landingpage-legal-page','landingpage-legal-edit',
                        'page-builder-page', 'chat-page', 'chat-manage', 'chat-delete', 'chat-restore', 'chat-block', 'chat-force-delete',
                        'affiliate-page','affiliate-approve','affiliate-commission-page','affiliate-commission-approve',
                        'affiliate-withdrawal-page','affiliate-withdrawal-approve',
                        'affiliate-setting','affiliate-landing-page',
                        'clipper-page','clipper-approve',
                        'blog-page',
                        'blog-post-create','blog-post-edit','blog-post-delete',
                        'blog-category-create','blog-category-edit','blog-category-delete',
                        'blog-tag-create','blog-tag-edit','blog-tag-delete',
                        'job-category-page','job-category-create','job-category-edit','job-category-delete',
                        'job-posting-page','job-posting-create','job-posting-edit','job-posting-delete',
                        'job-application-page','job-application-edit','job-application-delete',
                        'order-page','order-create','order-update-status',
                        'order-update-shipping','order-shipper','order-export',
                        'voucher-page','voucher-create','voucher-edit','voucher-delete',
                        'point-reward-page',
                        'laporan-page','laporan-orders','laporan-products','laporan-vouchers',
                        'laporan-points','laporan-sales','laporan-stock',
                        'laporan-applications','laporan-reviews',
                        'user-page','user-create','user-edit','user-delete','user-toggle-active',
                        'role-page','role-create','role-edit','role-delete',
                        'permission-page','permission-create','permission-edit','permission-delete',
                        'activity-log-page',
                        'ip-blacklist-page','ip-blacklist-create','ip-blacklist-edit',
                        'ip-blacklist-delete','ip-blacklist-toggle',
                        'setting-store','setting-shipping','setting-payment',
                        'appearance-edit','career-setting-page','career-setting-edit','chat-ai-setting','setting-notification',
                        'login-schedule-page','login-schedule-edit',
                        'finance-dashboard','laporan-keuangan',
                        'laporan-keuangan-diskon','laporan-keuangan-midtrans','laporan-keuangan-shipper',
                        'laporan-keuangan-fee-toko','laporan-keuangan-affiliate','laporan-keuangan-clipper',
                    ];

                    // One query, flip to O(1) set, then intersect with whitelist.
                    $has = $user->getAllPermissions()->pluck('name')->flip()->all();

                    return (object) array_filter(
                        array_combine($whitelist, array_map(fn ($p) => isset($has[$p]), $whitelist))
                    );
                },
            ],
            // Hanya terisi untuk user yang kena jadwal login dan jendelanya sedang buka —
            // banner hitung-mundur menghitung sendiri di klien, tanpa polling.
            'loginSchedule' => function () use ($request) {
                $user = $request->user();
                if (! $user) return null;

                $endsAt = app(\App\Services\LoginScheduleService::class)->windowEndsAt($user);

                return $endsAt ? [
                    'ends_at'      => $endsAt->toIso8601String(),
                    'warn_minutes' => \App\Services\LoginScheduleService::WARN_MINUTES,
                ] : null;
            },
            // Popup check-in di frontend. Null kalau fitur mati atau member sudah check-in hari ini,
            // jadi query status lengkap hanya jalan selama popup memang perlu tampil.
            'checkinPopup' => function () use ($request) {
                $user = $request->user();
                if (! $user || ! filter_var($this->settings()['point_checkin_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN)) return null;
                if (! app(\App\Services\PointService::class)->eligible($user)) return null;
                if (\App\Models\PointCheckin::where('user_id', $user->id)->whereDate('checked_on', today())->exists()) return null;

                return app(\App\Services\PointService::class)->checkinStatus($user->id);
            },
            // Badge chat ikut terbarui tiap pindah halaman, jadi poll badge di klien cukup jarang.
            // Staf (chat-page) melihat jumlah sesi yang menunggu balasan, pelanggan melihat pesan belum dibaca.
            'chat' => function () use ($request) {
                $user = $request->user();
                $chat = app(\App\Services\ChatService::class);
                if (! $user) {
                    $token = $chat->guestTokenFrom($request);

                    return $token ? ['staff' => false, 'count' => $chat->unreadForGuest($token)] : null;
                }

                return $user->can('chat-page')
                    ? ['staff' => true, 'count' => $chat->awaitingCount()]
                    : ['staff' => false, 'count' => $chat->unreadForUser($user)];
            },
            'sidebarOpen' =>! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => [
                'success'       => fn () => $request->session()->get('success'),
                'error'         => fn () => $request->session()->get('error'),
                'import_errors' => fn () => $request->session()->get('import_errors'),
                'import_id'     => fn () => $request->session()->get('import_id'),
                'two_factor'    => fn () => $request->session()->get('two_factor'),
            ],
            'storeTax' => fn () => [
                'enabled'    => filter_var($this->settings()['tax_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN),
                'percentage' => (float) ($this->settings()['tax_percentage'] ?? 11),
            ],
            'aiChatEnabled' => fn () => $this->isAiChatEnabledForUser($request),
            'twoFactorFeature' => fn () => filter_var($this->settings()['two_factor_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN),
            'checkoutEnabled' => fn () => filter_var($this->settings()['checkout_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN),
            'chatEnabled' => fn () => filter_var($this->settings()['chat_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN),
            'guestChatEnabled' => fn () => ! $request->user() && app(\App\Services\ChatService::class)->guestChatAvailable(),
        ];
    }

    private function isAiChatEnabledForUser(Request $request): bool
    {
        $user = $request->user();
        if (!$user) return false;
        // sama dengan EnsureAdminAccess: role ini tidak bisa memanggil /ai/chat, jadi tombolnya disembunyikan
        if ($user->hasAnyRole(['sales', 'user', 'affiliate'])) return false;

        $s = $this->settings();
        if (!filter_var($s['chat_ai_enabled'] ?? '0', FILTER_VALIDATE_BOOLEAN)) return false;

        $rolePerms = json_decode($s['chat_ai_role_permissions'] ?? '{}', true) ?? [];
        $roleName  = $user->roles->first()?->name ?? 'user';

        return !empty($rolePerms[$roleName]['enabled']);
    }
}
