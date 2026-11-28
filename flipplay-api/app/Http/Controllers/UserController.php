<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCollectionRequest;
use App\Http\Requests\StoreUserRequest;
use App\Http\Resources\MediaResource;
use App\Http\Resources\UserResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class UserController extends Controller
{
    // GET /api/users
    public function index(): AnonymousResourceCollection
    {
        return UserResource::collection(User::withCount('media')->orderBy('id')->get());
    }

    // GET /api/users/{user}  -> user + koleksinya (eager loading)
    public function show(User $user): UserResource
    {
        $user->load('media')->loadCount('media');

        return new UserResource($user);
    }

    // POST /api/users  -> 201 (password opsional, diacak kalau tidak dikirim)
    public function store(StoreUserRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['password'] = $data['password'] ?? Str::random(16);

        return (new UserResource(User::create($data)))
            ->additional(['message' => 'Pengguna berhasil dibuat.'])
            ->response()
            ->setStatusCode(201);
    }

    // ---------------- Custom action: koleksi media (relasi many-to-many) ----------------

    // GET /api/users/{user}/collection
    public function collection(User $user): AnonymousResourceCollection
    {
        return MediaResource::collection($user->media()->orderBy('media_user.created_at')->get());
    }

    // POST /api/users/{user}/collection   body: { "media_id": 1 }
    // attach() -> 201 | sudah ada -> 409 | media_id tidak valid -> 422
    public function addToCollection(AddToCollectionRequest $request, User $user): JsonResponse
    {
        $media = Media::findOrFail($request->validated('media_id'));

        if ($user->media()->wherePivot('media_id', $media->id)->exists()) {
            return $this->alreadyInCollection($media, $user);
        }

        try {
            $user->media()->attach($media->id);
        } catch (UniqueConstraintViolationException) {
            // Jaring pengaman jika dua request identik masuk bersamaan (unique index di pivot)
            return $this->alreadyInCollection($media, $user);
        }

        return (new MediaResource($media))
            ->additional(['message' => "{$media->title} ditambahkan ke koleksi {$user->name}."])
            ->response()
            ->setStatusCode(201);
    }

    // DELETE /api/users/{user}/collection/{media}
    // detach() -> 200 | media tidak ada di koleksi -> 404
    public function removeFromCollection(User $user, Media $media): JsonResponse
    {
        if ($user->media()->detach($media->id) === 0) {
            return response()->json([
                'message' => "{$media->title} tidak ada di koleksi {$user->name}.",
            ], 404);
        }

        return response()->json([
            'message' => "{$media->title} dihapus dari koleksi {$user->name}.",
        ]);
    }

    private function alreadyInCollection(Media $media, User $user): JsonResponse
    {
        return response()->json([
            'message' => "{$media->title} sudah ada di koleksi {$user->name}.",
        ], 409);
    }
}
