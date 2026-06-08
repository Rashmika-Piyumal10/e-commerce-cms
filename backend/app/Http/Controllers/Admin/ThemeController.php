<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Controller;
use App\Http\Resources\ThemeResource;
use App\Models\Theme;
use Illuminate\Http\Request;

class ThemeController extends Controller
{
    public function show(): ThemeResource
    {
        $theme = Theme::first();
        if (! $theme) {
            $theme = Theme::create([
                'name' => 'Default',
                'tokens' => RegisterController::defaultTokens(),
                'published' => true,
            ]);
        }

        return new ThemeResource($theme);
    }

    public function update(Request $request): ThemeResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:80'],
            'tokens' => ['required', 'array'],
            'layout' => ['sometimes', 'array'],
        ]);

        $theme = Theme::first() ?? Theme::create(['name' => 'Default', 'tokens' => RegisterController::defaultTokens()]);
        $theme->update($data);

        return new ThemeResource($theme->fresh());
    }
}
