<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Data sama persis dengan index.php di Modul 3 (FlipPlay versi terminal)
    public function run(): void
    {
        $media = [
            ['Sousou no Frieren',                'Anime', 9.30, ['Adventure', 'Drama', 'Fantasy'], 28],
            ['Fullmetal Alchemist: Brotherhood', 'Anime', 9.10, ['Action', 'Adventure', 'Drama', 'Fantasy'], 64],
            ['Steins;Gate',                      'Anime', 9.07, ['Drama', 'Sci-Fi', 'Suspense'], 24],
            ['Kimi no Na wa.',                   'Anime', 8.85, ['Drama', 'Romance', 'Supernatural'], 1],
            ['Haikyuu!!',                        'Anime', 8.80, ['Sports'], 10],
            ['Berserk',                          'Manga', 9.40, ['Action', 'Adventure', 'Drama', 'Fantasy'], 364],
            ['Monster',                          'Manga', 9.10, ['Drama', 'Mystery', 'Suspense'], 162],
        ];

        foreach ($media as [$title, $type, $score, $genres, $length]) {
            Media::create(compact('title', 'type', 'score', 'genres', 'length'));
        }

        $alif = User::create(['name' => 'Alif', 'email' => 'alif@flipplay.test', 'password' => 'password']);
        User::create(['name' => 'Zaaa', 'email' => 'zaaa@flipplay.test', 'password' => 'password']);

        // Koleksi awal Alif: Frieren (1) & Berserk (6), sama seperti Modul 3
        $alif->media()->attach([1, 6]);
    }
}
