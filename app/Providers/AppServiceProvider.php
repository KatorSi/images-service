<?php

namespace App\Providers;

use App\Http\v1\Helpers\ImagePathGenerator;
use App\Http\v1\Services\ImageManipulatorService;
use App\Http\v1\Services\ImageProcessorService;
use App\Http\v1\Services\ImagesService;
use App\Http\v1\Services\ImageStorageService;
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
        $this->app->singleton(ImageStorageService::class, static function () {
            return new ImageStorageService();
        });

        $this->app->singleton(ImageManipulatorService::class, static function () {
            return new ImageManipulatorService();
        });

        $this->app->singleton(ImagePathGenerator::class, static function () {
            return new ImagePathGenerator();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::$wrap = 'body';

        $this->app->bind(ProductsService::class, fn () => new ProductsService());

        /*$this->app->bind(
            ImagesService::class,
            fn () => new ImagesService(
                new ImageProcessorService(
                    new ImageStorageService(),
                    new ImageManipulatorService(),
                    new ImagePathGenerator(),
                )
            )
        );

        $this->app->bind(
            ImageProcessorService::class,
            fn () => new ImageProcessorService(
                new ImageStorageService(),
                new ImageManipulatorService(),
                new ImagePathGenerator(),
            )
        );*/
    }
}
