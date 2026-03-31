<?php

namespace App\Http\Requests\Header;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Header\HeaderDto;

class HeaderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'number' => 'required|string',
            'email' => 'required|email',
            'day_open' => 'required|string',
            'hot_sale' => 'required|string',
            'navbar' => 'required|array',
            'jumbotron' => 'required|array',
            'footer' => 'required|array',
        ];
    }

    public function toDto(): HeaderDto
    {
        return new HeaderDto($this->validated());
    }
}
