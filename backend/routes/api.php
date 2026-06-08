<?php

use App\Http\Controllers\Admin\Ai\GenerateController as AiGenerateController;
use App\Http\Controllers\Admin\Ai\HistoryController as AiHistoryController;
use App\Http\Controllers\Admin\Ai\StreamController as AiStreamController;
use App\Http\Controllers\Admin\CollectionController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Webhook\StripeWebhookController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\MeController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Storefront\PageController as StorefrontPageController;
use App\Http\Controllers\Storefront\ThemeController as StorefrontThemeController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/register', RegisterController::class);
Route::post('/auth/login', LoginController::class)->middleware('throttle:5,1');
Route::post('/auth/logout', LogoutController::class)->middleware('auth:sanctum');
Route::get('/auth/me', MeController::class)->middleware(['auth:sanctum', 'resolve.store.optional']);

Route::middleware(['auth:sanctum', 'resolve.store'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/ping', fn () => response()->json(['ok' => true, 'store' => app('current.store')->slug]));

        Route::get('/products', [ProductController::class, 'index']);
        Route::post('/products', [ProductController::class, 'store']);
        Route::post('/products/bulk', [ProductController::class, 'bulk']);
        Route::get('/products/{product}', [ProductController::class, 'show']);
        Route::put('/products/{product}', [ProductController::class, 'update']);
        Route::patch('/products/{product}', [ProductController::class, 'update']);
        Route::delete('/products/{product}', [ProductController::class, 'destroy']);
        Route::post('/products/{product}/duplicate', [ProductController::class, 'duplicate']);

        Route::get('/collections', [CollectionController::class, 'index']);
        Route::post('/collections', [CollectionController::class, 'store']);
        Route::get('/collections/{collection}', [CollectionController::class, 'show']);
        Route::put('/collections/{collection}', [CollectionController::class, 'update']);
        Route::patch('/collections/{collection}', [CollectionController::class, 'update']);
        Route::delete('/collections/{collection}', [CollectionController::class, 'destroy']);
        Route::post('/collections/{collection}/products', [CollectionController::class, 'attachProducts']);
        Route::delete('/collections/{collection}/products', [CollectionController::class, 'detachProducts']);
        Route::post('/collections/{collection}/reorder', [CollectionController::class, 'reorderProducts']);

        Route::get('/media', [MediaController::class, 'index']);
        Route::post('/media', [MediaController::class, 'store']);
        Route::delete('/media/{media}', [MediaController::class, 'destroy']);

        Route::get('/pages', [PageController::class, 'index']);
        Route::post('/pages', [PageController::class, 'store']);
        Route::get('/pages/{page}', [PageController::class, 'show']);
        Route::put('/pages/{page}', [PageController::class, 'update']);
        Route::patch('/pages/{page}', [PageController::class, 'update']);
        Route::delete('/pages/{page}', [PageController::class, 'destroy']);
        Route::post('/pages/{page}/publish', [PageController::class, 'publish']);
        Route::post('/pages/{page}/duplicate', [PageController::class, 'duplicate']);
        Route::get('/pages/{page}/preview-url', [PageController::class, 'previewUrl']);

        Route::post('/pages/{page}/sections', [SectionController::class, 'store']);
        Route::post('/pages/{page}/sections/reorder', [SectionController::class, 'reorder']);
        Route::put('/sections/{section}', [SectionController::class, 'update']);
        Route::patch('/sections/{section}', [SectionController::class, 'update']);
        Route::delete('/sections/{section}', [SectionController::class, 'destroy']);

        Route::get('/theme', [ThemeController::class, 'show']);
        Route::put('/theme', [ThemeController::class, 'update']);
        Route::patch('/theme', [ThemeController::class, 'update']);

        Route::post('/ai/generate', AiGenerateController::class)->middleware(['throttle:10,1']);
        Route::get('/ai/stream/{generation}', AiStreamController::class);
        Route::get('/ai/generations', [AiHistoryController::class, 'index']);
        Route::post('/ai/generations/{generation}/cancel', [AiHistoryController::class, 'cancel']);

        Route::get('/reports/dashboard', [\App\Http\Controllers\Admin\ReportsController::class, 'dashboard']);

        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{order}', [OrderController::class, 'show']);
        Route::post('/orders/{order}/fulfill', [OrderController::class, 'fulfill']);
        Route::post('/orders/{order}/refund', [OrderController::class, 'refund']);

        Route::get('/customers', [\App\Http\Controllers\Admin\CustomerController::class, 'index']);
        Route::get('/customers/{customer}', [\App\Http\Controllers\Admin\CustomerController::class, 'show']);
    });

Route::middleware(['resolve.store'])
    ->prefix('storefront')
    ->group(function () {
        Route::get('/ping', fn () => response()->json(['ok' => true, 'store' => app('current.store')->slug]));
        Route::get('/home', [StorefrontPageController::class, 'home']);
        Route::get('/pages/{slug}', [StorefrontPageController::class, 'show']);
        Route::get('/theme', [StorefrontThemeController::class, 'show']);
        Route::get('/products/{handle}', [\App\Http\Controllers\Storefront\ProductController::class, 'show']);

        Route::post('/cart', [\App\Http\Controllers\Storefront\CartController::class, 'store']);
        Route::get('/cart/{token}', [\App\Http\Controllers\Storefront\CartController::class, 'show']);
        Route::post('/cart/{token}/items', [\App\Http\Controllers\Storefront\CartController::class, 'addItem']);
        Route::patch('/cart/{token}/items', [\App\Http\Controllers\Storefront\CartController::class, 'updateItem']);

        Route::post('/checkout/session', [CheckoutController::class, 'createSession']);
        Route::post('/orders/{order}/mock-pay', [CheckoutController::class, 'mockPay']);
    });

Route::post('/webhooks/stripe', StripeWebhookController::class);
