<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\WhatsAppSettingsController;
use App\Http\Controllers\Admin\WhatsAppTemplateController;
use App\Http\Controllers\Public\CartController;
use App\Http\Controllers\Public\CatalogController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\SitemapController;
use App\Http\Middleware\EnsureAdminAuthorized;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/products', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/products/{slug}', [CatalogController::class, 'show'])->name('products.show');

Route::prefix('cart')->name('cart.')->group(function (): void {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::post('/items', [CartController::class, 'store'])->name('items.store');
    Route::patch('/items/{product}', [CartController::class, 'update'])->name('items.update');
    Route::delete('/items/{product}', [CartController::class, 'destroy'])->name('items.destroy');
    Route::delete('/', [CartController::class, 'clear'])->name('clear');
    Route::post('/checkout', [CartController::class, 'checkout'])->name('checkout');
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    });

    Route::middleware('auth')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::middleware(EnsureAdminAuthorized::class)->group(function (): void {
            Route::get('/', DashboardController::class)->name('dashboard');
            Route::get('/preview-public', [DashboardController::class, 'enterPublicPreview'])->name('preview-public');

            // Categories
            Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
            Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
            Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
            Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
            Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
            Route::patch('/categories/{category}/toggle-active', [CategoryController::class, 'toggleActive'])
                ->name('categories.toggle-active');
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

            // Products & Lifecycle
            Route::get('/products', [ProductController::class, 'index'])->name('products.index');
            Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
            Route::post('/products', [ProductController::class, 'store'])->name('products.store');
            Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
                ->withTrashed()
                ->name('products.edit');
            Route::put('/products/{product}', [ProductController::class, 'update'])
                ->withTrashed()
                ->name('products.update');
            Route::patch('/products/{product}/publish', [ProductController::class, 'publish'])->name('products.publish');
            Route::patch('/products/{product}/unpublish', [ProductController::class, 'unpublish'])->name('products.unpublish');
            Route::patch('/products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
            Route::patch('/products/{product}/unarchive', [ProductController::class, 'unarchive'])->name('products.unarchive');
            Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
            Route::post('/products/{product}/restore', [ProductController::class, 'restore'])
                ->withTrashed()
                ->name('products.restore');

            // Product Image Gallery
            Route::post('/products/{product}/images', [ProductImageController::class, 'store'])
                ->name('products.images.store');
            Route::patch('/products/{product}/images/{image}/primary', [ProductImageController::class, 'setPrimary'])
                ->name('products.images.primary');
            Route::patch('/products/{product}/images/reorder', [ProductImageController::class, 'reorder'])
                ->name('products.images.reorder');
            Route::delete('/products/{product}/images/{image}', [ProductImageController::class, 'destroy'])
                ->name('products.images.destroy');

            // WhatsApp Template Management (FR-007 - FR-011)
            Route::get('/whatsapp-templates', [WhatsAppTemplateController::class, 'index'])
                ->name('whatsapp-templates.index');
            Route::get('/whatsapp-templates/create', [WhatsAppTemplateController::class, 'create'])
                ->name('whatsapp-templates.create');
            Route::post('/whatsapp-templates', [WhatsAppTemplateController::class, 'store'])
                ->name('whatsapp-templates.store');
            Route::post('/whatsapp-templates/preview', [WhatsAppTemplateController::class, 'preview'])
                ->name('whatsapp-templates.preview');
            Route::get('/whatsapp-templates/{template}/edit', [WhatsAppTemplateController::class, 'edit'])
                ->name('whatsapp-templates.edit');
            Route::put('/whatsapp-templates/{template}', [WhatsAppTemplateController::class, 'update'])
                ->name('whatsapp-templates.update');
            Route::patch('/whatsapp-templates/{template}/activate', [WhatsAppTemplateController::class, 'activate'])
                ->name('whatsapp-templates.activate');
            Route::delete('/whatsapp-templates/{template}', [WhatsAppTemplateController::class, 'destroy'])
                ->name('whatsapp-templates.destroy');

            // WhatsApp Settings (FR-018)
            Route::get('/whatsapp-settings', [WhatsAppSettingsController::class, 'index'])
                ->name('whatsapp-settings.index');
            Route::put('/whatsapp-settings', [WhatsAppSettingsController::class, 'update'])
                ->name('whatsapp-settings.update');
            Route::post('/whatsapp-settings/validate', [WhatsAppSettingsController::class, 'validateNumber'])
                ->name('whatsapp-settings.validate');
        });
    });
});
