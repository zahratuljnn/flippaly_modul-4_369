<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MediaController extends Controller
{
    // GET /api/media?search=&type=&aura=&per_page=
    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max((int) $request->query('per_page', 10), 1), 100);

        $media = Media::query()
            ->search($request->query('search'))
            ->ofType($request->query('type'))
            ->aura($request->query('aura'))
            ->withCount('users')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return MediaResource::collection($media);
    }

    // GET /api/media/{media}  -> detail + pengguna yang mengoleksinya (eager loading)
    // Route Model Binding: ID tidak ditemukan -> otomatis 404
    public function show(Media $media): MediaResource
    {
        $media->load('users')->loadCount('users');

        return new MediaResource($media);
    }

    // POST /api/media  -> 201 Created
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($request->validated());

        return (new MediaResource($media))
            ->additional(['message' => 'Media berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    // PATCH /api/media/{media}  -> 200
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $media->update($request->validated());

        return (new MediaResource($media))
            ->additional(['message' => 'Media berhasil diperbarui.']);
    }

    // DELETE /api/media/{media}  -> 200 (baris pivot ikut terhapus lewat cascadeOnDelete)
    public function destroy(Media $media): JsonResponse
    {
        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus.']);
    }
}
