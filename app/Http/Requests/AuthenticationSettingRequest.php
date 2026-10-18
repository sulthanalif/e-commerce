<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuthenticationSettingRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'two_factor_enabled' => 'required|boolean',
        ];
    }
}
