<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVoucherRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $voucherId = $this->route('voucher')?->id ?? $this->route('voucher');

        return [
            'code'                  => ['required', 'string', 'max:50', Rule::unique('vouchers', 'code')->ignore($voucherId)],
            'name'                  => ['required', 'string', 'max:100'],
            'description'           => ['nullable', 'string', 'max:500'],
            'type'                  => ['required', Rule::in(['product_discount', 'shipping_discount'])],
            'discount_type'         => ['required', Rule::in(['percentage', 'fixed'])],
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
        ];
    }
}
