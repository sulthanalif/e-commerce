<?php

namespace App\Http\Controllers\Landingpage;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::orderByDesc('created_at')->get()->map(fn ($e) => [
            'id'          => $e->id,
            'name'        => $e->name,
            'slug'        => $e->slug,
            'type'        => $e->type,
            'start_date'  => $e->start_date?->toDateString(),
            'end_date'    => $e->end_date?->toDateString(),
            'is_active'   => $e->is_active,
            'is_homepage' => $e->is_homepage,
            'theme_color' => $e->theme_color,
            'banner_image' => $e->banner_image ? '/storage/' . $e->banner_image : null,
        ]);

        return Inertia::render('landingpage/Events/Index', [
            'events' => $events,
        ]);
    }

    public function create()
    {
        return Inertia::render('landingpage/Events/Form', [
            'event'    => null,
            'products' => $this->productList(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateEventRequest($request);

        $event = Event::create($data);

        if ($request->hasFile('banner_image')) {
            $path = ImageHandler::upload($request->file('banner_image'), 'events');
            $event->update(['banner_image' => $path]);
        }

        $pivot = collect($request->product_ids ?? [])->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]]);
        $event->products()->sync($pivot);

        return redirect()->route('landingpage.events.index')
            ->with('success', 'Event berhasil dibuat.');
    }

    public function edit(string $id)
    {
        $event = Event::with('products')->findOrFail($id);

        return Inertia::render('landingpage/Events/Form', [
            'event' => [
                'id'          => $event->id,
                'name'        => $event->name,
                'slug'        => $event->slug,
                'type'        => $event->type,
                'start_date'  => $event->start_date?->toDateString(),
                'end_date'    => $event->end_date?->toDateString(),
                'is_active'   => $event->is_active,
                'is_homepage' => $event->is_homepage,
                'headline'    => $event->headline,
                'subheadline' => $event->subheadline,
                'theme_color' => $event->theme_color,
                'banner_image' => $event->banner_image ? '/storage/' . $event->banner_image : null,
                'config'      => $event->config ?? [],
                'product_ids' => $event->products->pluck('id')->toArray(),
            ],
            'products' => $this->productList(),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $event = Event::findOrFail($id);
        $data  = $this->validateEventRequest($request, $event->id);

        $event->update($data);

        if ($request->hasFile('banner_image')) {
            $path = ImageHandler::upload($request->file('banner_image'), 'events', $event->getRawOriginal('banner_image'));
            $event->update(['banner_image' => $path]);
        }

        $pivot = collect($request->product_ids ?? [])->mapWithKeys(fn ($pid, $i) => [$pid => ['sort_order' => $i]]);
        $event->products()->sync($pivot);

        return redirect()->route('landingpage.events.index')
            ->with('success', 'Event berhasil diperbarui.');
    }

    public function destroy(string $id)
    {
        $event = Event::findOrFail($id);

        if ($event->banner_image) {
            ImageHandler::delete($event->banner_image);
        }

        $event->delete();

        return redirect()->route('landingpage.events.index')
            ->with('success', 'Event berhasil dihapus.');
    }

    public function setHomepage(string $id)
    {
        $event = Event::findOrFail($id);

        if ($event->is_homepage) {
            $event->clearHomepage();
            $message = 'Event dinonaktifkan dari homepage.';
        } else {
            $event->setAsHomepage();
            $message = "Event \"{$event->name}\" sekarang aktif di homepage.";
        }

        return redirect()->back()->with('success', $message);
    }

    private function validateEventRequest(Request $request, ?string $ignoreId = null): array
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'slug'        => ['required', 'string', 'max:255', Rule::unique('events', 'slug')->ignore($ignoreId)],
            'type'        => 'required|in:flash_sale,harbolnas,on_sale,new_arrival',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'is_active'   => 'boolean',
            'headline'    => 'nullable|string|max:255',
            'subheadline' => 'nullable|string|max:255',
            'theme_color' => 'nullable|string|max:20',
            'config'      => 'nullable|array',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'exists:products,id',
            'banner_image'  => 'nullable|file|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        unset($validated['banner_image'], $validated['product_ids']);

        return $validated;
    }

    private function productList(): array
    {
        return Product::where('is_active', true)
            ->with(['images', 'skus'])
            ->get()
            ->map(fn ($p) => [
                'id'        => $p->id,
                'name'      => $p->name,
                'image'     => ($img = \App\Helpers\ImageHandler::firstImagePath($p->images))
                    ? '/storage/' . $img
                    : '/images/default.jpg',
                'min_price' => (float) $p->skus->min('price'),
            ])
            ->toArray();
    }
}
