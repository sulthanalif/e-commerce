<?php

namespace App\Http\Requests\Landingpage;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLegalPolicyRequest extends FormRequest
{
    public function rules(): array
    {
        $policyId = $this->route('legal')?->id ?? $this->route('legal');

        return [
            'title'            => ['required', 'string', 'max:255'],
            'slug'             => ['required', 'string', 'max:255', Rule::unique('legal_policies', 'slug')->ignore($policyId)],
            'summary'          => ['nullable', 'string', 'max:1000'],
            'content'          => ['required', 'string'],
            'meta_title'       => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'is_active'        => ['boolean'],
            'last_updated_at'  => ['nullable', 'date'],
        ];
    }
}
