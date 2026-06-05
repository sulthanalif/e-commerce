<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $models = [
            //master
            'User',
            'Role',
            'Permission',
            'Category',
            'Product',
            'Brand',

            //transaction
            'Order',
            'Discount',

            //master extended
            'PcPackage',

            //landingpage
            'Header',
            'GamingPc',
            'SearchingCategory',
            'FeaturedSection',
            'WhyChooseUs',
            'Testimonial',
            'Footer',
            'PartnerBrandSection',

            //blog
            'BlogCategory',
            'BlogTag',
            'BlogPost',

            //careers
            'JobCategory',
            'JobPosting',
            'JobApplication',
        ];

        foreach ($models as $model) {
            $this->app->bind(
                "App\Interfaces\\{$model}RepositoryInterface",
                "App\Repositories\\{$model}Repository"
            );
        }
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
