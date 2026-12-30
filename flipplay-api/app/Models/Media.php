<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    use HasFactory;

    // Eksplisit supaya tidak bergantung pada pluralisasi otomatis ("media" sudah bentuk jamak)
    protected $table = 'media';

    protected $fillable = ['title', 'type', 'score', 'genres', 'length', 'thumbnail'];

    protected function casts(): array
    {
        return [
            'genres' => 'array', // JSON <-> array otomatis
            'score'  => 'float',
            'length' => 'integer',
        ];
    }

    // ---------- Relasi: Media dikoleksi oleh banyak User (many-to-many) ----------
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')->withTimestamps();
    }

    // ---------- Accessor: padanan getLengthLabel() di Modul 3 ----------
    protected function lengthLabel(): Attribute
    {
        return Attribute::get(
            fn () => $this->length . ($this->type === 'Manga' ? ' ch' : ' eps')
        );
    }

    // ---------- Query scope ----------

    // GET /api/media?search=frieren  (padanan Library::search())
    public function scopeSearch(Builder $query, ?string $keyword): Builder
    {
        return $query->when(
            filled($keyword),
            fn (Builder $q) => $q->where('title', 'like', '%' . trim($keyword) . '%')
        );
    }

    // GET /api/media?type=anime
    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return $query->when(
            filled($type),
            fn (Builder $q) => $q->where('type', ucfirst(strtolower($type)))
        );
    }

    // GET /api/media?aura=high-energy  (padanan Library::filterByAura())
    public function scopeAura(Builder $query, ?string $aura): Builder
    {
        return match ($aura) {
            'high-energy' => self::whereAnyGenre($query, ['Action', 'Adventure', 'Sports', 'Fantasy']),
            'melancholy'  => self::whereAnyGenre($query, ['Drama', 'Romance', 'Slice of Life', 'Supernatural']),
            'binge-mode'  => $query->where('length', '>=', 24),
            default       => $query,
        };
    }

    private static function whereAnyGenre(Builder $query, array $genres): Builder
    {
        return $query->where(function (Builder $w) use ($genres) {
            foreach ($genres as $genre) {
                $w->orWhereJsonContains('genres', $genre);
            }
        });
    }
}
