<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    // GET /api/media?search=&type=&aura=&per_page=   (public)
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

    // GET /api/media/{media}  -> detail + pengguna yang mengoleksinya (public)
    public function show(Media $media): MediaResource
    {
        $media->load('users')->loadCount('users');

        return new MediaResource($media);
    }

    // POST /api/creator/media  -> 201 Created (multipart/form-data, thumbnail opsional)
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->safe()->except('thumbnail');

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media = Media::create($data);

        return (new MediaResource($media))
            ->additional(['message' => 'Media berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    // PATCH /api/creator/media/{media}  -> 200
    // Catatan: upload file lewat PATCH harus POST + field _method=PATCH (form-data)
    public function update(StoreMediaRequest $request, Media $media): MediaResource
    {
        $data = $request->safe()->except('thumbnail');

        if ($request->hasFile('thumbnail')) {
            // Hapus thumbnail lama supaya storage tidak menumpuk
            if ($media->thumbnail) {
                Storage::disk('public')->delete($media->thumbnail);
            }
            $data['thumbnail'] = $request->file('thumbnail')->store('thumbnails', 'public');
        }

        $media->update($data);

        return (new MediaResource($media))
            ->additional(['message' => 'Media berhasil diperbarui.']);
    }

    // DELETE /api/creator/media/{media}  -> 200 (pivot ikut terhapus lewat cascadeOnDelete)
    public function destroy(Media $media): JsonResponse
    {
        if ($media->thumbnail) {
            Storage::disk('public')->delete($media->thumbnail);
        }

        $media->delete();

        return response()->json(['message' => 'Media berhasil dihapus.']);
    }
}
