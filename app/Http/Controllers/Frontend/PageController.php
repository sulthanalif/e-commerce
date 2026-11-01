<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\PageService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PageController extends Controller
{
    /** Route::fallback: dipanggil hanya kalau tidak ada route lain yang cocok. */
    public function show(Request $request)
    {
        $page = Page::where('slug', trim($request->path(), '/'))
            ->where('status', Page::STATUS_PUBLISHED)
            ->first();

        abort_unless($page, 404);

        if ($page->type === Page::TYPE_REDIRECT) {
            return redirect()->to($page->redirect_to, $page->redirect_code);
        }

        return self::render($page);
    }

    public static function render(Page $page)
    {
        return Inertia::render('frontend/CustomPage', [
            'page' => [
                ...$page->only(['title', 'slug', 'type', 'redirect_to', 'meta_title', 'meta_description', 'layout', 'status']),
                'blocks' => app(PageService::class)->withProducts($page->blocks ?? []),
            ],
        ]);
    }
}
