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
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        $appearance = Appearance::latest()->first();

        return [
            ...parent::share($request),
            'siteHeader'    => fn () => \App\Models\Header::first(),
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
            'footerBrands'  => fn () => \App\Models\Footer::first()?->brand_ids
                ? \App\Models\Brand::whereIn('id', \App\Models\Footer::first()->brand_ids)
                    ->where('is_active', true)
                    ->orderBy('order')
                    ->get(['name', 'slug', 'logo'])
                    ->map(fn ($b) => [
                        'name' => $b->name,
                        'slug' => $b->slug,
                        'logo' => $b->logo ? \Illuminate\Support\Facades\Storage::url($b->logo) : null,
                    ])
                    ->toArray()
                : [],
            'name' => $appearance?->name_app ?? config('app.name'),
            'icon' => $appearance?->icon_app ? Storage::url($appearance->icon_app) : null,
            'logo' => $appearance?->logo_app ? Storage::url($appearance->logo_app) : null,
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
                'roleName' => $request->user()?->roles->sortByDesc(fn($r) => $r->name === 'user' ? 0 : 1)->first()?->name,
                'permissions' => $request->user()?->roles->first()?->permissions->pluck('name')->toArray(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'storeTax' => fn () => [
                'enabled'    => filter_var(\App\Models\StoreSetting::get('tax_enabled', '0'), FILTER_VALIDATE_BOOLEAN),
                'percentage' => (float) \App\Models\StoreSetting::get('tax_percentage', 11),
            ],
            'aiChatEnabled' => fn () => $this->isAiChatEnabledForUser($request),
        ];
    }

    private function isAiChatEnabledForUser(Request $request): bool
    {
        $user = $request->user();
        if (!$user) return false;

        $globalEnabled = filter_var(\App\Models\StoreSetting::get('chat_ai_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
        if (!$globalEnabled) return false;

        $rolePerms = json_decode(\App\Models\StoreSetting::get('chat_ai_role_permissions', '{}'), true) ?? [];
        $roleName  = $user->roles->first()?->name ?? 'user';

        return !empty($rolePerms[$roleName]['enabled']);
    }
}
