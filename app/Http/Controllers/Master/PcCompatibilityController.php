<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PcCompatibilityRule;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;

class PcCompatibilityController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:pc-compatibility-page', only: ['index']),
            new Middleware('can:pc-compatibility-create', only: ['create', 'store']),
            new Middleware('can:pc-compatibility-edit', only: ['edit', 'update']),
            new Middleware('can:pc-compatibility-delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        $rules = PcCompatibilityRule::orderBy('slot_a')->orderBy('name')->get();

        return Inertia::render('master/pc-compatibility/Index', [
            'rules' => $rules,
        ]);
    }

    public function create()
    {
        return Inertia::render('master/pc-compatibility/Form', [
            'specSuggestions' => $this->specSuggestions(),
        ]);
    }

    public function edit(PcCompatibilityRule $pcCompatibility)
    {
        return Inertia::render('master/pc-compatibility/Form', [
            'rule'            => $pcCompatibility,
            'specSuggestions' => $this->specSuggestions(),
        ]);
    }

    private function specSuggestions(): array
    {
        $slotCategoryMap = [
            'cpu'     => 'CPU',
            'gpu'     => 'GPU',
            'mobo'    => 'MOBO',
            'ram'     => 'RAM',
            'ssd'     => 'STORAGE',
            'psu'     => 'PSU',
            'case'    => 'PC CASE',
            'cooling' => 'COOLING',
        ];

        $result = [];
        foreach ($slotCategoryMap as $slot => $categoryName) {
            $result[$slot] = Product::whereHas('category', fn ($q) => $q->where('name', $categoryName))
                ->pluck('specifications')
                ->filter()
                ->flatMap(fn ($specs) => collect($specs)->flatMap(fn ($section) => $section['rows'] ?? []))
                ->filter(fn ($row) => !empty($row['label']) && !empty($row['value']))
                ->map(fn ($row) => [
                    'label'     => $row['label'],
                    'value'     => $row['value'],
                    'attribute' => mb_strtolower($row['label']) . ': ' . $row['value'],
                ])
                ->unique('attribute')
                ->values()
                ->toArray();
        }

        return $result;
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:150',
            'slot_a'      => 'required|string|max:30',
            'attribute_a' => 'required|string|max:100',
            'slot_b'      => 'required|string|max:30',
            'attribute_b' => 'required|string|max:100',
            'is_active'   => 'required|boolean',
            'notes'       => 'nullable|string',
        ]);

        PcCompatibilityRule::create($data);

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', 'Aturan kompatibilitas berhasil ditambahkan.');
    }

    public function update(Request $request, PcCompatibilityRule $pcCompatibility)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:150',
            'slot_a'      => 'required|string|max:30',
            'attribute_a' => 'required|string|max:100',
            'slot_b'      => 'required|string|max:30',
            'attribute_b' => 'required|string|max:100',
            'is_active'   => 'required|boolean',
            'notes'       => 'nullable|string',
        ]);

        $pcCompatibility->update($data);

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', 'Aturan kompatibilitas berhasil diperbarui.');
    }

    public function destroy(PcCompatibilityRule $pcCompatibility)
    {
        $pcCompatibility->delete();

        return redirect()->route('master.pc-compatibility.index')
            ->with('success', 'Aturan kompatibilitas berhasil dihapus.');
    }
}
