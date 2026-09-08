<?php

namespace App\Http\Controllers\Landingpage;

use App\Helpers\ImageHandler;
use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class EventController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:landingpage-event-page',   only: ['index']),
            new Middleware('can:landingpage-event-create', only: ['create', 'store']),
            new Middleware('can:landingpage-event-edit',   only: ['edit', 'update']),
            new Middleware('can:landingpage-event-delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        $events = Event::orderByDesc('created_at')->get()->map(fn ($e) => [
            'id'           => $e->id,
            'name'         => $e->name,
            'slug'         => $e->slug,
            'type'         => $e->type,
            'start_date'   => $e->start_date?->toDateString(),
            'end_date'     => $e->end_date?->toDateString(),
            'is_active'    => $e->is_active,
            'theme_color'  => $e->theme_color,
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
        $this->validateNoOverlap($data);

        $event = Event::create($data);

        if ($request->hasFile('banner_image')) {
            $path = ImageHandler::upload($request->file('banner_image'), 'events', null, 1600);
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
                'is_active'    => (bool) $event->is_active,
                'headline'     => $event->headline,
                'subheadline'  => $event->subheadline,
                'theme_color'  => $event->theme_color,
                'banner_image' => $event->banner_image ? '/storage/' . $event->banner_image : null,
                'config'       => array_merge($event->config ?? [], [
                    'show_out_of_stock' => filter_var($event->config['show_out_of_stock'] ?? false, FILTER_VALIDATE_BOOLEAN),
                ]),
                'discount_id'  => $event->discount_id,
            ],
            'discounts' => $this->discountList(),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $event = Event::findOrFail($id);
        $data  = $this->validateEventRequest($request, $event->id);
        $this->validateNoOverlap($data, $event->id);

        $event->update($data);

        if ($request->hasFile('banner_image')) {
            $path = ImageHandler::upload($request->file('banner_image'), 'events', $event->getRawOriginal('banner_image'), 1600);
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

    private function validateNoOverlap(array $data, ?string $ignoreId = null): void
    {
        if (empty($data['is_active'])) return;

        $newStart = isset($data['start_date']) ? Carbon::parse($data['start_date']) : null;
        $newEnd   = isset($data['end_date'])   ? Carbon::parse($data['end_date'])   : null;

        $conflict = Event::where('is_active', true)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where(function ($q) use ($newStart, $newEnd) {
                // Overlap: existing.start <= new.end AND existing.end >= new.start
                // NULL start/end = -∞/+∞
                if ($newEnd) {
                    $q->where(fn ($i) => $i->whereNull('start_date')->orWhere('start_date', '<=', $newEnd));
                }
                if ($newStart) {
                    $q->where(fn ($i) => $i->whereNull('end_date')->orWhere('end_date', '>=', $newStart));
                }
            })
            ->exists();

        if ($conflict) {
            throw ValidationException::withMessages([
                'start_date' => 'Periode event bertabrakan dengan event aktif lain. Pastikan hanya satu event aktif dalam satu periode.',
            ]);
        }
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

        if (isset($validated['config']) && is_array($validated['config'])) {
            if (array_key_exists('show_out_of_stock', $validated['config'])) {
                $validated['config']['show_out_of_stock'] = filter_var($validated['config']['show_out_of_stock'], FILTER_VALIDATE_BOOLEAN);
            }
        }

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
