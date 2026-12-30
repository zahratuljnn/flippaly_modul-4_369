<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'email'       => $this->email,
            'role'        => $this->role,

            'media_count' => $this->whenCounted('media'),
            'collection'  => MediaResource::collection($this->whenLoaded('media')),

            // Muncul saat user diambil lewat relasi media->users (ada pivot)
            'added_at'    => $this->whenPivotLoaded('media_user', fn () => $this->pivot->created_at),
        ];
    }
}
