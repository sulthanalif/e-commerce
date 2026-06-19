<?php

namespace App\Http\Controllers\Affiliate;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Affiliate;
use App\Models\AffiliateCommissionRule;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ProductSku;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CommissionRuleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:affiliate-setting'),
        ];
    }

    public function index(Request $request): Response
    {
        $rules = AffiliateCommissionRule::with(['categories', 'brands', 'skus', 'affiliates.user:id,name'])
            ->when($request->search, fn($q) => $q->where('name', 'like', "%{$request->search}%"))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn($r) => [
                'id'               => $r->id,
                'name'             => $r->name,
                'type'             => $r->type,
                'commission_rate'  => $r->commission_rate !== null ? (float) $r->commission_rate : null,
                'is_active'        => $r->is_active,
                'effective_status' => $r->effective_status,
                'start_date'       => $r->start_date?->format('Y-m-d'),
                'end_date'         => $r->end_date?->format('Y-m-d'),
                'target_label'     => $this->targetLabel($r),
                'affiliates'       => $r->affiliates->map(fn($a) => $a->user->name),
                'breakdown'        => [
                    'categories'    => $r->categories->map(fn($c) => [
                        'name' => $c->name,
                        'rate' => $c->pivot->commission_rate !== null ? (float) $c->pivot->commission_rate : null,
                    ]),
                    'brands'        => $r->brands->map(fn($b) => [
                        'name' => $b->name,
                        'rate' => $b->pivot->commission_rate !== null ? (float) $b->pivot->commission_rate : null,
                    ]),
                    'regular_skus'  => $r->skus->filter(fn($s) => !$s->is_excluded)->values()->map(fn($s) => [
                        'code' => $s->sku_code,
                        'rate' => $s->commission_rate !== null ? (float) $s->commission_rate : null,
                    ]),
                    'excluded_count' => $r->skus->filter(fn($s) => $s->is_excluded)->count(),
                ],
            ]);

        return Inertia::render('affiliates/CommissionRules/Index', [
            'rules'   => $rules,
            'filters' => $request->only(['search', 'type']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('affiliates/CommissionRules/Form', $this->formProps());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $rule = AffiliateCommissionRule::create($data);
            $this->syncRelations($rule, $request);
            ActivityLog::record('affiliate', 'commission_rule_create', "Membuat rule komisi: {$rule->name}", AffiliateCommissionRule::class, $rule->id);
        });

        return redirect()->route('affiliate-commission-rules.index')->with('success', 'Rule komisi berhasil dibuat.');
    }

    public function edit(string $id): Response
    {
        $rule = AffiliateCommissionRule::with(['categories', 'brands', 'skus', 'affiliates:id'])->findOrFail($id);

        return Inertia::render('affiliates/CommissionRules/Form', array_merge($this->formProps(), [
            'rule' => [
                'id'              => $rule->id,
                'name'            => $rule->name,
                'type'            => $rule->type,
                'commission_rate' => $rule->commission_rate !== null ? (float) $rule->commission_rate : null,
                'is_active'       => $rule->is_active,
                'start_date'      => $rule->start_date?->format('Y-m-d'),
                'end_date'        => $rule->end_date?->format('Y-m-d'),
            ],
            'selectedCategories'   => $rule->categories->map(fn($c) => [
                'id'   => $c->id,
                'rate' => $c->pivot->commission_rate !== null ? (float) $c->pivot->commission_rate : null,
            ]),
            'selectedBrands'       => $rule->brands->map(fn($b) => [
                'id'   => $b->id,
                'rate' => $b->pivot->commission_rate !== null ? (float) $b->pivot->commission_rate : null,
            ]),
            'selectedSkus'         => $rule->skus->map(fn($s) => [
                'code'        => $s->sku_code,
                'rate'        => $s->commission_rate !== null ? (float) $s->commission_rate : null,
                'is_excluded' => (bool) $s->is_excluded,
            ]),
            'selectedAffiliateIds' => $rule->affiliates->pluck('id'),
        ]));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $rule = AffiliateCommissionRule::findOrFail($id);
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $rule, $data) {
            $rule->update($data);
            $this->syncRelations($rule, $request);
            ActivityLog::record('affiliate', 'commission_rule_update', "Mengubah rule komisi: {$rule->name}", AffiliateCommissionRule::class, $rule->id);
        });

        return redirect()->route('affiliate-commission-rules.index')->with('success', 'Rule komisi berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $rule = AffiliateCommissionRule::findOrFail($id);
        $name = $rule->name;
        $rule->delete();

        ActivityLog::record('affiliate', 'commission_rule_delete', "Menghapus rule komisi: {$name}", AffiliateCommissionRule::class, $id);

        return back()->with('success', 'Rule komisi dihapus.');
    }

    public function toggle(string $id): RedirectResponse
    {
        $rule = AffiliateCommissionRule::findOrFail($id);
        $rule->update(['is_active' => ! $rule->is_active]);

        return back()->with('success', $rule->is_active ? 'Rule diaktifkan.' : 'Rule dinonaktifkan.');
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function formProps(): array
    {
        return [
            'rule'                 => null,
            'categories'           => Category::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'brands'               => Brand::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'skuOptions'           => ProductSku::with('product:id,name,category_id,brand_id')->orderBy('sku_code')->get()
                ->map(fn($s) => [
                    'value'       => $s->sku_code,
                    'label'       => $s->sku_code . ' — ' . ($s->product?->name ?? '-'),
                    'category_id' => $s->product?->category_id,
                    'brand_id'    => $s->product?->brand_id,
                ]),
            'affiliateOptions'     => Affiliate::with('user:id,name')->where('status', 'active')->get()
                ->map(fn($a) => ['id' => $a->id, 'name' => $a->user->name, 'code' => $a->referral_code]),
            'selectedCategories'   => [],
            'selectedBrands'       => [],
            'selectedSkus'         => [],
            'selectedAffiliateIds' => [],
        ];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'              => 'required|string|max:255',
            'type'              => 'required|in:category,brand,sku',
            'commission_rate'   => 'nullable|numeric|min:0|max:100',
            'is_active'         => 'boolean',
            'start_date'        => 'nullable|date',
            'end_date'          => 'nullable|date|after_or_equal:start_date',
            'categories'        => $request->type === 'category' ? 'required|array|min:1' : 'nullable|array',
            'categories.*.id'   => 'required|exists:categories,id',
            'categories.*.rate' => 'nullable|numeric|min:0|max:100',
            'brands'            => $request->type === 'brand' ? 'required|array|min:1' : 'nullable|array',
            'brands.*.id'       => 'required|exists:brands,id',
            'brands.*.rate'     => 'nullable|numeric|min:0|max:100',
            'skus'              => $request->type === 'sku' ? 'required|array|min:1' : 'nullable|array',
            'skus.*.code'       => 'required|exists:product_skus,sku_code',
            'skus.*.rate'       => 'nullable|numeric|min:0|max:100',
            'skus.*.is_excluded' => 'boolean',
            'affiliate_ids'     => 'required|array|min:1',
            'affiliate_ids.*'   => 'exists:affiliates,id',
        ]);
    }

    private function syncRelations(AffiliateCommissionRule $rule, Request $request): void
    {
        $rule->affiliates()->sync($request->affiliate_ids ?? []);
        $rule->categories()->detach();
        $rule->brands()->detach();
        $rule->skus()->delete();

        match ($rule->type) {
            'category' => $rule->categories()->attach(
                collect($request->categories ?? [])->mapWithKeys(fn($c) => [$c['id'] => ['commission_rate' => $c['rate'] ?? null]])
            ),
            'brand' => $rule->brands()->attach(
                collect($request->brands ?? [])->mapWithKeys(fn($b) => [$b['id'] => ['commission_rate' => $b['rate'] ?? null]])
            ),
            default => null,
        };

        // SKUs: covers type=sku and extra SKUs for type=category/brand
        $skus = collect($request->skus ?? []);
        if ($skus->isNotEmpty()) {
            $rule->skus()->createMany(
                $skus->map(fn($s) => [
                    'sku_code'        => $s['code'],
                    'is_excluded'     => $s['is_excluded'] ?? false,
                    'commission_rate' => empty($s['is_excluded']) ? ($s['rate'] ?? null) : null,
                ])->all()
            );
        }
    }

    private function targetLabel(AffiliateCommissionRule $rule): string
    {
        return match ($rule->type) {
            'category' => 'Kategori: ' . $rule->categories->pluck('name')->implode(', '),
            'brand'    => 'Brand: ' . $rule->brands->pluck('name')->implode(', '),
            'sku'      => $rule->skus->count() . ' SKU',
            default    => '-',
        };
    }
}
