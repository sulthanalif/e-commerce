<?php

namespace App\Http\Controllers;

use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Http\Requests\StoreAddressRequest;
use App\Models\Address;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function show(Request $request): Response
    {
        $user      = $request->user();
        $addresses = Address::where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->get();

        $orders = $this->orderService->userPaginate($user->id, 5);

        return Inertia::render('frontend/Account', [
            'user'      => [
                'name'              => $user->name,
                'email'             => $user->email,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
            ],
            'addresses' => $addresses,
            'orders'    => $orders->through(fn ($o) => [
                'id'           => $o->id,
                'order_number' => $o->order_number,
                'status'       => $o->status,
                'status_label' => $o->status_label,
                'grand_total'  => (float) $o->grand_total,
                'item_count'   => $o->items->count(),
                'created_at'   => $o->created_at->translatedFormat('d M Y'),
            ]),
        ]);
    }

    public function updateProfile(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();
        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password'      => ['required', 'current_password'],
            'password'              => ['required', Password::defaults(), 'confirmed'],
            'password_confirmation' => ['required'],
        ]);

        $request->user()->update(['password' => $validated['password']]);
        return back()->with('success', 'Password berhasil diperbarui.');
    }

    // ── Addresses ─────────────────────────────────────────────────────

    public function storeAddress(StoreAddressRequest $request): RedirectResponse
    {
        $data            = $request->validated();
        $data['user_id'] = $request->user()->id;

        if (! empty($data['is_default'])) {
            Address::where('user_id', $data['user_id'])->update(['is_default' => false]);
        }

        if (Address::where('user_id', $data['user_id'])->count() === 0) {
            $data['is_default'] = true;
        }

        Address::create($data);
        return back()->with('success', 'Alamat berhasil ditambahkan.');
    }

    public function updateAddress(StoreAddressRequest $request, Address $address): RedirectResponse
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $data = $request->validated();

        if (! empty($data['is_default'])) {
            Address::where('user_id', $request->user()->id)->update(['is_default' => false]);
        }

        $address->update($data);
        return back()->with('success', 'Alamat berhasil diperbarui.');
    }

    public function destroyAddress(Address $address): RedirectResponse
    {
        abort_if($address->user_id !== auth()->id(), 403);
        $address->delete();

        // Set another address as default if deleted was default
        if ($address->is_default) {
            Address::where('user_id', auth()->id())->first()?->update(['is_default' => true]);
        }

        return back()->with('success', 'Alamat berhasil dihapus.');
    }

    public function setDefaultAddress(Address $address): RedirectResponse
    {
        abort_if($address->user_id !== auth()->id(), 403);
        Address::where('user_id', auth()->id())->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', 'Alamat default berhasil diubah.');
    }
}
