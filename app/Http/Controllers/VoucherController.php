<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVoucherRequest;
use App\Http\Requests\UpdateVoucherRequest;
use App\Models\Product;
use App\Models\Voucher;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoucherController extends Controller
{
    public function __construct(private VoucherService $service) {}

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
        $this->service->store($request->validated());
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
        return redirect()->route('transactions.vouchers.index')->with('success', 'Voucher berhasil diperbarui.');
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $this->service->delete($voucher);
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
            'product_ids.*'         => ['integer', 'exists:products,id'],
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
