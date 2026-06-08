<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ThemeResource;
use App\Models\Theme;
use Illuminate\Http\JsonResponse;

class ThemeController extends Controller
{
    public function show(): JsonResponse
    {
        $theme = Theme::query()->where('published', true)->first();
        if (! $theme) {
            return response()->json(['data' => null]);
        }

        return response()->json(['data' => (new ThemeResource($theme))->toArray(request())]);
    }
}
