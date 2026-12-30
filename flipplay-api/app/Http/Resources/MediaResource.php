<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'title'        => $this->title,
            'type'         => $this->type,
            'score'        => $this->score,
            'genres'       => $this->genres,
            'length'       => $this->length,
            'length_label' => $this->length_label, // accessor: "28 eps" / "364 ch"

            'thumbnail_path' => $this->thumbnail,
            'thumbnail_url'  => $this->thumbnail ? Storage::disk('public')->url($this->thumbnail) : null,

            // Hanya muncul kalau relasi/count-nya dimuat (with / load / withCount)
            'users_count'  => $this->whenCounted('users'),
            'users'        => UserResource::collection($this->whenLoaded('users')),

            // Hanya muncul saat diambil lewat relasi koleksi user (ada pivot)
            'added_at'     => $this->whenPivotLoaded('media_user', fn () => $this->pivot->created_at),

            'created_at'   => $this->created_at,
            'updated_at'   => $this->updated_at,
        ];
    }
}
