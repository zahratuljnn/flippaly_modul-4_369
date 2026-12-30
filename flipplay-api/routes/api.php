<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Support\Facades\Route;

// Semua route di sini otomatis berawalan /api (diatur di bootstrap/app.php oleh install:api)
Route::middleware(ForceJsonResponse::class)->group(function () {

    // ================= PUBLIC ROUTE (tanpa login) =================
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Katalog media boleh dilihat siapa saja
    // ->parameters() eksplisit supaya {media} tidak berubah jadi {medium} oleh pluralizer
    Route::apiResource('media', MediaController::class)
        ->only(['index', 'show'])
        ->parameters(['media' => 'media']);

    // ================= PROTECTED ROUTE (wajib Bearer token) =================
    Route::middleware('auth:api')->group(function () {

        Route::get('me', [AuthController::class, 'me']);
        Route::post('logout', [AuthController::class, 'logout']);

        // Pengguna: cukup index, show, store
        Route::apiResource('users', UserController::class)->only(['index', 'show', 'store']);

        // Custom action di luar CRUD: kelola koleksi pengguna (attach / detach pivot)
        Route::get('users/{user}/collection', [UserController::class, 'collection']);
        Route::post('users/{user}/collection', [UserController::class, 'addToCollection']);
        Route::delete('users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);

        // ============ CREATOR STUDIO (login + role creator) ============
        // Ke /api/creator/media (index, show, store, update, destroy)
        Route::prefix('creator')
            ->middleware(RoleMiddleware::class . ':creator')
            ->group(function () {
                Route::apiResource('media', MediaController::class)
                    ->parameters(['media' => 'media'])
                    ->names('creator.media');
            });
    });
});
