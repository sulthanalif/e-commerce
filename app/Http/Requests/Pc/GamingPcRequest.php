<?php

namespace App\Http\Requests\Pc;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Pc\GamingPcDto;

class GamingPcRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'hero_title'         => 'required|string|max:255',
            'hero_description'   => 'required|string',
            'configurator_title' => 'required|string|max:255',

            // Validasi Statistik (Array)
            'stats'              => 'required|array|min:1',
            'stats.*.label'      => 'required|string|max:50',
            'stats.*.value'      => 'required|string|max:20',

            // Budget & kebutuhan pindah ke master (Katalog → Budget & Kebutuhan),
            // satu sumber dengan /pc-builder.

        ];
    }

    public function toDto(): GamingPcDto
    {
        return new GamingPcDto($this->validated());
    }
}
