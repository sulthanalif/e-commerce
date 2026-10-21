<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) filter_var(\App\Models\StoreSetting::get('checkout_enabled', '0'), FILTER_VALIDATE_BOOLEAN);
    }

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
            'payment_method'      => ['required', 'string', 'max:50'],
            'midtrans_method'     => ['nullable', 'string', 'max:50'],
            'voucher_code'                => ['nullable', 'string', 'max:50'],
            'shipping_voucher_code'       => ['nullable', 'string', 'max:50'],
            'notes'                       => ['nullable', 'string', 'max:500'],
            'destination_area_id'         => ['nullable', 'string', 'max:50'],
            'destination_city'            => ['nullable', 'string', 'max:100'],
            'shipper_rate_id'             => ['nullable', 'string', 'max:50'],
        ];
    }
}
