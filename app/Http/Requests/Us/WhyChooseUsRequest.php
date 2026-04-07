<?php

namespace App\Http\Requests\Us;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Us\WhyChooseUsDto;

class WhyChooseUsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subtitle'                  => 'required|string|max:100',
            'title'                     => 'required|string|max:100',
            'description'               => 'required|string',

            // Validasi Array Features (Poin Keunggulan)
            'features'                  => 'required|array|min:1|max:5',
            'features.*.icon'           => 'required|string',
            'features.*.title'          => 'required|string|max:100',
            'features.*.description'    => 'required|string|max:255',

            // Media & Konsultasi
            'image'                     => 'nullable|image|mimes:webp,jpg,png|max:2048', // Jika ada upload baru
            'consultation_title'        => 'required|string|max:150',
            'consultation_description'  => 'required|string',
            'consultation_button_text'  => 'required|string|max:20',
            'consultation_button_link'  => 'required|string',
        ];
    }

    public function toDto(): WhyChooseUsDto
    {
        return new WhyChooseUsDto($this->validated());
    }
}
