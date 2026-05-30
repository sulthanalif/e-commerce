<?php

namespace App\Http\Requests\Brand;

use Illuminate\Foundation\Http\FormRequest;
use App\Dto\Brand\BrandDto;

class BrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Ambil ID brand jika sedang dalam proses Update
        $brand   = $this->route('brand');
        $brandId = is_object($brand) ? $brand->id : $brand;

        return [
            'name'        => "required|string|max:100|unique:brands,name,{$brandId}",
            'logo'        => $this->isMethod('POST')
                             ? 'required|image|mimes:webp,png,jpg,svg|max:2048'
                             : 'nullable|image|mimes:webp,png,jpg,svg|max:2048',
            'description' => 'nullable|string',
            'is_active'   => 'required|boolean',
            'order'       => 'required|integer|min:0',
        ];
    }

    public function toDto(): BrandDto
    {
        return new BrandDto($this->validated());
    }
}
