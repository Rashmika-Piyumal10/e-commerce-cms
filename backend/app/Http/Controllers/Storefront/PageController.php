<?php

namespace App\Http\Controllers\Storefront;

use App\Application\Storefront\HydratePageHandler;
use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\JsonResponse;

class PageController extends Controller
{
    public function home(HydratePageHandler $handler): JsonResponse
    {
        $page = Page::query()->where('is_home', true)->where('status', 'published')->first();
        if (! $page) {
            return response()->json(['message' => 'No home page configured.'], 404);
        }

        return response()->json(['data' => $handler($page)]);
    }

    public function show(string $slug, HydratePageHandler $handler): JsonResponse
    {
        $page = Page::query()->where('slug', $slug)->where('status', 'published')->first();
        if (! $page) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        return response()->json(['data' => $handler($page)]);
    }
}
