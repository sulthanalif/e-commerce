<?php

namespace App\Http\Controllers\Landingpage;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class EventController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-event-create', only: ['create', 'store']),
            new Middleware('can:landingpage-event-edit',   only: ['edit', 'update', 'setHomepage']),
            new Middleware('can:landingpage-event-delete', only: ['destroy']),
        ];
    }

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
            'event'     => null,
            'discounts' => $this->discountList(),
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

        return redirect()->route('landingpage.events.index')
            ->with('success', 'Event berhasil dibuat.');
    }

    public function edit(string $id)
    {
        $event = Event::findOrFail($id);

        return Inertia::render('landingpage/Events/Form', [
            'event' => [
                'id'           => $event->id,
                'name'         => $event->name,
                'slug'         => $event->slug,
                'type'         => $event->type,
                'start_date'   => $event->start_date?->format('Y-m-d\TH:i'),
                'end_date'     => $event->end_date?->format('Y-m-d\TH:i'),
                'is_active'    => $event->is_active,
                'is_homepage'  => $event->is_homepage,
                'headline'     => $event->headline,
                'subheadline'  => $event->subheadline,
                'theme_color'  => $event->theme_color,
                'banner_image' => $event->banner_image ? '/storage/' . $event->banner_image : null,
                'config'       => $event->config ?? [],
                'discount_id'  => $event->discount_id,
            ],
            'discounts' => $this->discountList(),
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
        } elseif ($request->boolean('remove_banner_image') && $event->getRawOriginal('banner_image')) {
            ImageHandler::delete($event->getRawOriginal('banner_image'));
            $event->update(['banner_image' => null]);
        }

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
            'name'         => 'required|string|max:255',
            'slug'         => ['required', 'string', 'max:255', Rule::unique('events', 'slug')->ignore($ignoreId)],
            'type'         => 'required|in:flash_sale,harbolnas,on_sale,new_arrival',
            'start_date'   => 'nullable|date',
            'end_date'     => 'nullable|date|after_or_equal:start_date',
            'remove_banner_image' => 'nullable|boolean',
            'is_active'    => 'boolean',
            'headline'     => 'nullable|string|max:255',
            'subheadline'  => 'nullable|string|max:255',
            'theme_color'  => 'nullable|string|max:20',
            'config'       => 'nullable|array',
            'discount_id'  => 'nullable|exists:discounts,id',
            'banner_image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        unset($validated['banner_image']);

        return $validated;
    }

    private function discountList(): array
    {
        return Discount::orderByDesc('start_date')
            ->withCount('items')
            ->get()
            ->map(fn ($d) => [
                'id'          => $d->id,
                'title'       => $d->title,
                'start_date'  => $d->start_date?->toDateString(),
                'end_date'    => $d->end_date?->toDateString(),
                'is_active'   => $d->is_active,
                'items_count' => $d->items_count,
            ])
            ->toArray();
    }
}
