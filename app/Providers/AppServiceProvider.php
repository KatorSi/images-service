<?php

namespace App\Providers;

use App\Http\v1\Services\ProductsService;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::$wrap = 'body';

        $this->app->bind(ProductsService::class, fn () => new ProductsService());
    }
}
