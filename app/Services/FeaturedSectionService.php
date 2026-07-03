<?php

namespace App\Services;

use App\Dto\Section\FeaturedSectionDto;
use App\Models\FeaturedSection;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class FeaturedSectionService
{
    public function getLatest(): ?FeaturedSection
    {
        return FeaturedSection::firstOrCreate([]);
    }

    public function update(FeaturedSectionDto $dto): FeaturedSection
    {
        $selectedProductIds  = $dto->product_ids->toArray();
        $selectedCategoryIds = $dto->category_ids->toArray();

        DB::transaction(function () use ($selectedProductIds, $selectedCategoryIds) {
            Product::where('is_featured', true)->update(['is_featured' => false]);

            if (! empty($selectedProductIds) && ! empty($selectedCategoryIds)) {
                Product::whereIn('id', $selectedProductIds)
                    ->whereIn('category_id', $selectedCategoryIds)
                    ->update(['is_featured' => true]);
            }
        });

        $finalData               = $dto->toArray();
        $finalData['product_ids'] = Product::where('is_featured', true)->pluck('id')->toArray();
        // Pin cuma boleh nempel di produk yang beneran lolos jadi is_featured.
        $finalData['pinned_product_ids'] = array_values(array_intersect(
            $dto->pinned_product_ids->toArray(),
            $finalData['product_ids']
        ));

        $record = $this->getLatest();

        if ($record) {
            $record->update($finalData);
            return $record->fresh();
        }

        return FeaturedSection::create($finalData);
    }
}
