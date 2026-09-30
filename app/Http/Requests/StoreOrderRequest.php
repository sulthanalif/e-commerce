<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $hasAddress = $this->filled('address_id');

        return [
            'cart_items'          => ['required', 'array', 'min:1'],
            'cart_items.*.sku_id' => ['required', 'string', 'exists:product_skus,id'],
            'cart_items.*.qty'    => ['required', 'integer', 'min:1', 'max:99'],
            'address_id'          => [
                $hasAddress ? 'required' : 'nullable',
                'string',
                Auth::check()
                    ? Rule::exists('addresses', 'id')->where('user_id', Auth::id())
                    : 'exists:addresses,id',
            ],
            'guest_email'         => [Auth::check() ? 'nullable' : 'required', 'email', 'max:100'],
            'receiver_name'       => [$hasAddress ? 'nullable' : 'required', 'string', 'max:100'],
            'receiver_phone'      => [$hasAddress ? 'nullable' : 'required', 'string', 'max:20'],
            'shipping_address'    => [$hasAddress ? 'nullable' : 'required', 'string', 'max:500'],
            'courier'             => ['nullable', 'string', 'max:50'],
            'courier_service'     => ['nullable', 'string', 'max:50'],
            'shipping_cost'       => ['required', 'numeric', 'min:0'],
            'estimated_days'      => ['nullable', 'string', 'max:50'],
            'payment_method'      => ['required', 'string', 'max:50', function ($attr, $value, $fail) {
                // Gateway yang dimatikan superadmin tidak boleh dipakai, walau request dikirim manual.
                $method = strtolower((string) $value);
                if (($method === 'midtrans' && ! app(\App\Services\MidtransService::class)->isEnabled())
                    || ($method === 'faspay' && ! app(\App\Services\FaspayService::class)->isEnabled())) {
                    $fail('Metode pembayaran ini sedang tidak tersedia. Silakan pilih metode lain.');
                }
            }],
            'midtrans_method'     => ['nullable', 'string', 'max:50'],
            'faspay_channel'      => ['nullable', 'string', 'max:8'],
            'voucher_code'                => ['nullable', 'string', 'max:50'],
            'shipping_voucher_code'       => ['nullable', 'string', 'max:50'],
            'notes'                       => ['nullable', 'string', 'max:500'],
            'destination_area_id'         => ['nullable', 'string', 'max:50'],
            'shipper_rate_id'             => ['nullable', 'string', 'max:50'],
        ];
    }
}
