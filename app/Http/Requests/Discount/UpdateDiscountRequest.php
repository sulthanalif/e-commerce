<?php

namespace App\Http\Requests\Discount;

use App\Dto\Discount\StoreDiscountDto;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'               => 'required|string|max:255',
            'description'         => 'nullable|string',
            'start_date'          => 'required|date',
            'end_date'            => 'required|date|after_or_equal:start_date',
            'is_active'           => 'required|boolean',
            'items'               => 'required|array|min:1',
            'items.*.product_sku_id' => 'required|string|exists:product_skus,id',
            'items.*.type'        => 'required|in:percentage,fixed',
            'items.*.value'       => 'required|numeric|min:0',
            'items.*.max_qty'     => 'nullable|integer|min:1',
        ];
    }

    public function toDto(): StoreDiscountDto
    {
        return new StoreDiscountDto(
            title:       $this->title,
            description: $this->description,
            start_date:  $this->start_date,
            end_date:    $this->end_date,
            is_active:   (bool) $this->is_active,
            items:       $this->items,
        );
    }
}
