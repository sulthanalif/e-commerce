<?php

namespace App\Http\Requests\Testimonial;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Testimonial\TestimonialDto;

class TestimonialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subtitle'          => 'required|string|max:100',
            'title'             => 'required|string|max:100',

            // Validasi List Testimoni (Kartu-Kartu)
            'list'              => 'required|array|min:1',
            'list.*.stars'      => 'required|integer|min:1|max:5',
            'list.*.content'    => 'required|string',
            'list.*.name'       => 'required|string|max:100',
            'list.*.role'       => 'required|string|max:100',
            'list.*.initials'   => 'required|string|max:3',
            'list.*.color'      => 'required|string', // Contoh: bg-blue-600 atau #hex

            // Statistik Kepercayaan (Bawah)
            'rating_score'      => 'required|string|max:10',
            'rating_count_text' => 'required|string|max:100',

            // Validasi Array Statistik
            'stats'             => 'required|array|min:1',
            'stats.*.label'     => 'required|string|max:50',
            'stats.*.value'     => 'required|string|max:20',
        ];
    }

    public function toDto(): TestimonialDto
    {
        return new TestimonialDto($this->validated());
    }
}
