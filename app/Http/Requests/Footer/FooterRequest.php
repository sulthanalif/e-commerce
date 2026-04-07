<?php

namespace App\Http\Requests\Footer;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Footer\FooterDto;

class FooterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // 1. Identitas
            'logo'                          => 'nullable|image|mimes:webp,png,jpg|max:2048',
            'description'                   => 'required|string',

            // 2. Media Sosial
            'social_links'                  => 'nullable|array',
            'social_links.*.icon'           => 'required|string',
            'social_links.*.link'           => 'required|string',

            // 3. Kontak
            'phone'                         => 'required|string|max:50',
            'email'                         => 'required|email|max:100',
            'opening_hours'                 => 'required|string|max:150',
            'address'                       => 'required|string',

            // 4. Navigasi Menu (Struktur Bertingkat)
            'menu_columns'                  => 'required|array|min:1|max:4',
            'menu_columns.*.title'          => 'required|string|max:50',
            'menu_columns.*.links'          => 'required|array',
            'menu_columns.*.links.*.label'  => 'required|string|max:50',
            'menu_columns.*.links.*.url'    => 'required|string',
            'menu_columns.*.links.*.is_highlighted' => 'required|boolean',

            // 5. Brand Selection
            'brand_ids'                     => 'nullable|array',
            'brand_ids.*'                   => 'integer', // Memastikan ID brand valid

            // 6. Baris Bawah
            'copyright'                     => 'required|string|max:255',
            'policy_links'                  => 'nullable|array',
            'policy_links.*.label'          => 'required|string|max:50',
            'policy_links.*.url'            => 'required|string',
        ];
    }

    public function toDto(): FooterDto
    {
        return new FooterDto($this->validated());
    }
}
