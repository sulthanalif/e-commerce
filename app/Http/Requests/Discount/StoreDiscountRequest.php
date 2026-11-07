<?php

namespace App\Http\Requests\Discount;

use App\Dto\Discount\StoreDiscountDto;
use Illuminate\Foundation\Http\FormRequest;

class StoreDiscountRequest extends FormRequest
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
            'is_priority'         => 'boolean',
            'items'               => 'required|array|min:1',
            'items.*.product_sku_id' => 'required|string',
            'items.*.type'        => 'required|in:percentage,fixed',
            'items.*.value'       => 'required|numeric|min:0',
            'items.*.max_qty'     => 'nullable|integer|min:1',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $items = $this->input('items', []);
            if (!is_array($items) || empty($items)) return;

            $skuIds = array_column($items, 'product_sku_id');
            $uniqueSkuIds = array_unique($skuIds);

            // Single fast batch query instead of N individual exists queries
            $existingCount = \App\Models\ProductSku::whereIn('id', $uniqueSkuIds)->count();
            if ($existingCount !== count($uniqueSkuIds)) {
                $validator->errors()->add('items', 'Terdapat SKU produk yang tidak valid atau sudah tidak tersedia.');
            }

            if (count($skuIds) !== count($uniqueSkuIds)) {
                $validator->errors()->add('items', 'Ada SKU yang dimasukkan lebih dari sekali.');
            }
        });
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
            is_priority: $this->boolean('is_priority'),
        );
    }
}
