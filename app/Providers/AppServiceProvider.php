<?php

namespace App\Providers;

use App\Services\Ai\AiManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // AiManager dibangun dari config agar driver bisa ditukar lewat .env
        // tanpa mengubah satu baris pun di controller.
        $this->app->singleton(
            AiManager::class,
            fn () => new AiManager(config('services.ai', [])),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
