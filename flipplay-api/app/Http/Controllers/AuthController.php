<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Tymon\JWTAuth\JWTGuard;

class AuthController extends Controller
{
    // POST /api/register  -> 201
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        // Password TIDAK perlu Hash::make() karena model User sudah punya cast 'hashed'
        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'role'     => $data['role'] ?? 'user',
        ]);

        return (new UserResource($user))
            ->additional(['message' => 'Registrasi berhasil.'])
            ->response()
            ->setStatusCode(201);
    }

    // POST /api/login  -> 200 + token JWT | salah -> 401
    public function login(LoginRequest $request): JsonResponse
    {
        /** @var JWTGuard $guard */
        $guard = auth('api');

        if (! $token = $guard->attempt($request->validated())) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        return response()->json([
            'message'      => 'Login berhasil.',
            'user'         => new UserResource($guard->user()),
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => $guard->factory()->getTTL() * 60,
        ]);
    }

    // GET /api/me  -> profil user yang sedang login
    public function me(): UserResource
    {
        return new UserResource(auth('api')->user());
    }

    // POST /api/logout  -> token di-blacklist
    public function logout(): JsonResponse
    {
        /** @var JWTGuard $guard */
        $guard = auth('api');
        $guard->logout();

        return response()->json(['message' => 'Logout berhasil.']);
    }
}