<?php

namespace App\Services;

use App\Dto\Section\FeaturedSectionDto;
use App\Interfaces\FeaturedSectionRepositoryInterface;
use App\Models\FeaturedSection;

class FeaturedSectionService
{
    public function __construct(
        private FeaturedSectionRepositoryInterface $repository
    ){}

    public function getLatest(): ?FeaturedSection
    {
        return $this->repository->getLatest();
    }

    /**
     * Memproses titah pembaruan dari DTO.
     */
    public function update(FeaturedSectionDto $dto): FeaturedSection
    {
        $selectedProductIds = $dto->product_ids->toArray();
        $selectedCategoryIds = $dto->category_ids->toArray();
        
        // Sync is_featured flag in products table
        \Illuminate\Support\Facades\DB::transaction(function () use ($selectedProductIds, $selectedCategoryIds) {
            // 1. Reset all featured products
            \App\Models\Product::where('is_featured', true)->update(['is_featured' => false]);
            
            // 2. Set new featured products, BUT only if they belong to the selected categories
            if (!empty($selectedProductIds) && !empty($selectedCategoryIds)) {
                \App\Models\Product::whereIn('id', $selectedProductIds)
                    ->whereIn('category_id', $selectedCategoryIds)
                    ->update(['is_featured' => true]);
            }
        });

        // Ambil kembali product_ids yang benar-benar terpilih setelah filter kategori di atas
        $finalData = $dto->toArray();
        $finalData['product_ids'] = \App\Models\Product::where('is_featured', true)->pluck('id')->toArray();

        return $this->repository->update($finalData);
    }
}
