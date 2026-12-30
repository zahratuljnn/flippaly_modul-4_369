<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Dipakai untuk POST (semua field wajib) dan PATCH/PUT (field opsional -> "sometimes")
class StoreMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Normalisasi "anime" / "ANIME" -> "Anime" sebelum divalidasi
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('type'))) {
            $this->merge(['type' => ucfirst(strtolower(trim($this->input('type'))))]);
        }
    }

    public function rules(): array
    {
        $presence = $this->isMethod('POST') ? 'required' : 'sometimes';

        // Saat update, abaikan judul milik media itu sendiri agar tidak dianggap duplikat
        $uniqueTitle = Rule::unique('media', 'title')->ignore($this->route('media'));

        return [
            'title'     => [$presence, 'string', 'max:255', $uniqueTitle],
            'type'      => [$presence, Rule::in(['Anime', 'Manga'])],
            'score'     => ['nullable', 'numeric', 'between:0,10'],
            'genres'    => [$presence, 'array', 'min:1'],
            'genres.*'  => ['string', 'max:50'],
            'length'    => [$presence, 'integer', 'min:1'],

            // File upload: hanya gambar, maksimal 2 MB (2048 KB)
            'thumbnail' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'  => 'Judul media wajib diisi.',
            'title.unique'    => 'Judul media sudah terdaftar di FlipPlay.',
            'type.required'   => 'Tipe media wajib diisi.',
            'type.in'         => 'Tipe media harus Anime atau Manga.',
            'score.between'   => 'Skor harus di antara 0 sampai 10.',
            'genres.required' => 'Genre wajib diisi minimal satu.',
            'genres.min'      => 'Genre wajib diisi minimal satu.',
            'length.required' => 'Jumlah episode/chapter wajib diisi.',
            'length.integer'  => 'Jumlah episode/chapter harus berupa angka bulat.',
            'length.min'      => 'Jumlah episode/chapter minimal 1.',
            'thumbnail.image' => 'Thumbnail harus berupa gambar.',
            'thumbnail.mimes' => 'Thumbnail harus berformat jpg, jpeg, png, atau webp.',
            'thumbnail.max'   => 'Ukuran thumbnail maksimal 2 MB.',
        ];
    }
}
