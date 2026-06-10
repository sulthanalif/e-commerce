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

            // Validasi Budget (Array)
            'budgets'            => 'required|array|min:1',
            'budgets.*.id'       => 'required|string|max:50',
            'budgets.*.label'    => 'required|string|max:50',

            // Validasi Usages/Kebutuhan (Array)
            'usages'             => 'required|array|min:1',
            'usages.*.id'        => 'required|string|max:50',
            'usages.*.icon'      => 'required|string|max:50',
            'usages.*.label'     => 'required|string|max:50',

        ];
    }

    public function toDto(): GamingPcDto
    {
        return new GamingPcDto($this->validated());
    }
}
