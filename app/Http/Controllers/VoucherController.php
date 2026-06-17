<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVoucherRequest;
use App\Http\Requests\UpdateVoucherRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Voucher;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class VoucherController extends Controller implements HasMiddleware
{
    public function __construct(private VoucherService $service) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:voucher-page',   only: ['index']),
            new Middleware('can:voucher-create', only: ['create', 'store', 'bulkStore']),
            new Middleware('can:voucher-edit',   only: ['edit', 'update', 'toggleActive']),
            new Middleware('can:voucher-delete', only: ['destroy']),
        ];
    }

    public function index(Request $request): Response
    {
        $filters  = $request->only(['search']);
        $perPage  = $request->integer('per_page', 15);
        $vouchers = $this->service->paginate($perPage, $filters);
        return Inertia::render('vouchers/Index', ['vouchers' => $vouchers]);
    }

    public function create(): Response
    {
        return Inertia::render('vouchers/Form', [
            'products' => Product::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreVoucherRequest $request): RedirectResponse
    {
        $voucher = $this->service->store($request->validated());
        ActivityLog::record('voucher', 'create', "Membuat voucher: {$request->name}", Voucher::class, $voucher?->id, $request->name);
        return redirect()->route('transactions.vouchers.index')->with('success', 'Voucher berhasil dibuat.');
    }

    public function edit(Voucher $voucher): Response
    {
        $voucher->load('products:id');
        return Inertia::render('vouchers/Form', [
            'voucher'  => array_merge($voucher->toArray(), [
                'product_ids' => $voucher->products->pluck('id')->toArray(),
            ]),
            'products' => Product::select('id', 'name')->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateVoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $this->service->update($voucher, $request->validated());
        ActivityLog::record('voucher', 'update', "Mengubah voucher: {$voucher->name}", Voucher::class, $voucher->id, $voucher->name);
        return redirect()->route('transactions.vouchers.index')->with('success', 'Voucher berhasil diperbarui.');
    }

    public function toggleActive(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);
        $status = $voucher->is_active ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLog::record('voucher', 'toggle', "Voucher {$voucher->code} {$status}", Voucher::class, $voucher->id, $voucher->name);
        return back()->with('success', "Voucher \"{$voucher->code}\" berhasil {$status}.");
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $name = $voucher->name;
        $id   = $voucher->id;
        $this->service->delete($voucher);
        ActivityLog::record('voucher', 'delete', "Menghapus voucher: {$name}", Voucher::class, $id, $name);
        return back()->with('success', 'Voucher berhasil dihapus.');
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'prefix'                => ['nullable', 'string', 'max:20'],
            'quantity'              => ['required', 'integer', 'min:1', 'max:500'],
            'name'                  => ['required', 'string', 'max:100'],
            'description'           => ['nullable', 'string', 'max:500'],
            'type'                  => ['required', \Illuminate\Validation\Rule::in(['product_discount', 'shipping_discount'])],
            'discount_type'         => ['required', \Illuminate\Validation\Rule::in(['percentage', 'fixed'])],
            'discount_value'        => ['required', 'numeric', 'min:0'],
            'max_discount'          => ['nullable', 'numeric', 'min:0'],
            'min_order'             => ['nullable', 'numeric', 'min:0'],
            'quota'                 => ['nullable', 'integer', 'min:1'],
            'per_user_limit'        => ['required', 'integer', 'min:1'],
            'start_date'            => ['nullable', 'date'],
            'end_date'              => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active'             => ['boolean'],
            'product_ids'           => ['nullable', 'array'],
            'product_ids.*'         => ['string', 'exists:products,id'],
            'never_ordered'         => ['boolean'],
            'max_registration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $prefix   = $data['prefix'] ?? '';
        $quantity = (int) $data['quantity'];
        $shared   = collect($data)->except(['prefix', 'quantity'])->toArray();

        $created = $this->service->bulkCreate($shared, $prefix, $quantity);

        return redirect()->route('transactions.vouchers.index')
            ->with('success', "{$created} voucher berhasil dibuat.");
    }
}
