<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\StoreResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid credentials.'],
            ]);
        }

        $user->load('stores');

        $token = $user->createToken('admin', ['*'])->plainTextToken;

        $currentStore = null;
        if (! empty($data['store_slug'])) {
            $currentStore = $user->stores->firstWhere('slug', $data['store_slug']);
        }

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
            'stores' => StoreResource::collection($user->stores),
            'current_store' => $currentStore ? new StoreResource($currentStore) : null,
        ]);
    }
}
