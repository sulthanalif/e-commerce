<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreManualOrderRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'user_id'             => ['nullable', 'string', 'exists:users,id'],
            'sales_id'            => ['nullable', 'string', 'exists:users,id'],
            'customer_name'       => ['required', 'string', 'max:100'],
            'customer_phone'      => ['required', 'string', 'max:20'],
            'customer_email'      => ['required', 'email', 'max:100'],
            'province'            => ['required', 'string', 'max:100'],
            'city'                => ['required', 'string', 'max:100'],
            'district'            => ['required', 'string', 'max:100'],
            'village'             => ['nullable', 'string', 'max:100'],
            'postal_code'         => ['nullable', 'string', 'max:10'],
            'full_address'        => ['required', 'string', 'max:500'],
            'destination_area_id' => ['nullable', 'string', 'max:50'],
            'items'               => ['required', 'array', 'min:1'],
            'items.*.sku_id'      => ['required', 'string', 'exists:product_skus,id'],
            'items.*.qty'         => ['required', 'integer', 'min:1', 'max:99'],
            'courier'             => ['nullable', 'string', 'max:50'],
            'courier_service'     => ['nullable', 'string', 'max:50'],
            'shipper_rate_id'     => ['nullable', 'string', 'max:50'],
            'shipping_cost'       => ['required', 'numeric', 'min:0'],
            'estimated_days'      => ['nullable', 'string', 'max:50'],
            'payment_method'      => ['required', 'string', 'max:50'],
            'voucher_code'        => ['nullable', 'string', 'max:50'],
            'notes'               => ['nullable', 'string', 'max:500'],
            'payment_proof'       => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf', 'max:5120'],
        ];
    }
}
