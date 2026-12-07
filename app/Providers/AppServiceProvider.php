<?php

namespace App\Providers;

use App\Services\Cart\CartService;
use App\Services\WhatsApp\EloquentWhatsAppProductProvider;
use App\Services\WhatsApp\WhatsAppProductProviderInterface;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            WhatsAppProductProviderInterface::class,
            EloquentWhatsAppProductProvider::class,
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('components.public.header', static function (\Illuminate\View\View $view): void {
            $cartItemCount = 0;

            if (app()->bound('session') && request()->hasSession()) {
                $cartItemCount = app(CartService::class)->countItems();
            }

            $view->with('cartItemCount', $cartItemCount);
        });
    }
}
