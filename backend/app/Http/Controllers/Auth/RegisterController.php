<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\StoreResource;
use App\Http\Resources\UserResource;
use App\Models\Store;
use App\Models\Theme;
use App\Models\User;
use App\Support\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        [$user, $store] = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $store = Store::create([
                'slug' => $data['store_slug'],
                'name' => $data['store_name'],
                'plan_code' => 'free',
                'owner_id' => $user->id,
                'active' => true,
                'currency' => 'LKR',
                'country' => 'LK',
                'timezone' => 'Asia/Colombo',
            ]);

            $user->stores()->attach($store->id, [
                'role' => 'owner',
                'accepted_at' => now(),
            ]);

            StoreContext::run($store, function () {
                Theme::create([
                    'name' => 'Default',
                    'tokens' => self::defaultTokens(),
                    'published' => true,
                ]);
            });

            return [$user, $store];
        });

        $token = $user->createToken('admin', ['*'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user->load('stores')),
            'store' => new StoreResource($store),
        ], 201);
    }

    public static function defaultTokens(): array
    {
        return [
            'color' => [
                'primary' => '#4f46e5',
                'text' => '#0f172a',
                'bg' => '#ffffff',
                'muted' => '#64748b',
            ],
            'font' => [
                'heading' => 'Inter',
                'body' => 'Inter',
            ],
            'layout' => [
                'container_max_width' => 1200,
                'radius' => 12,
                'section_padding_y' => 64,
            ],
        ];
    }
}
