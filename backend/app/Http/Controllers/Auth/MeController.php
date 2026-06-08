<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\StoreResource;
use App\Http\Resources\UserResource;
use App\Support\StoreContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user()->load('stores');

        $store = StoreContext::current();

        return response()->json([
            'user' => new UserResource($user),
            'stores' => StoreResource::collection($user->stores),
            'current_store' => $store ? new StoreResource($store) : null,
        ]);
    }
}
