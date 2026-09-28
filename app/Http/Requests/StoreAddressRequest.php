<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'label'          => ['required', 'string', 'max:50'],
            'receiver_name'  => ['required', 'string', 'max:100'],
            'phone_number'   => ['required', 'string', 'max:20'],
            'province'       => ['required', 'string', 'max:100'],
            'city'           => ['required', 'string', 'max:100'],
            'district'       => ['nullable', 'string', 'max:100'],
            'village'        => ['nullable', 'string', 'max:100'],
            'postal_code'    => ['required', 'string', 'max:10'],
            'full_address'   => ['required', 'string', 'max:500'],
            'is_default'      => ['boolean'],
            'shipper_area_id' => ['nullable', 'string', 'max:50'],
        ];
    }
}
