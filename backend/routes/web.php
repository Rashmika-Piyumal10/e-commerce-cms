<?php

use App\Application\Storefront\HydratePageHandler;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response('ShopWave API running. See /api', 200));

Route::get('/preview/pages/{page}', function (Request $request, string $page) {
    abort_unless($request->hasValidSignature(), 403);
    $pageModel = Page::withoutGlobalScopes()->findOrFail($page);
    \App\Support\StoreContext::set($pageModel->store);
    $data = (new HydratePageHandler)($pageModel);

    return response()->json($data);
})->name('page.preview');
