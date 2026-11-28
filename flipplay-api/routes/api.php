<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

// Semua route di sini otomatis berawalan /api (diatur di bootstrap/app.php oleh install:api)
Route::middleware(ForceJsonResponse::class)->group(function () {

    // CRUD standar Media: index, show, store, update, destroy
    // ->parameters() eksplisit supaya {media} tidak berubah jadi {medium} oleh pluralizer
    Route::apiResource('media', MediaController::class)->parameters(['media' => 'media']);

    // Pengguna: cukup index, show, store
    Route::apiResource('users', UserController::class)->only(['index', 'show', 'store']);

    // Custom action di luar CRUD: kelola koleksi pengguna (attach / detach pivot)
    Route::get('users/{user}/collection', [UserController::class, 'collection']);
    Route::post('users/{user}/collection', [UserController::class, 'addToCollection']);
    Route::delete('users/{user}/collection/{media}', [UserController::class, 'removeFromCollection']);
});
