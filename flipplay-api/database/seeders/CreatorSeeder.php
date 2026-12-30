<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

// Akun creator dibuat lewat seeder (role tidak bisa ditentukan dari register).
// Jalankan: php artisan db:seed --class=CreatorSeeder
class CreatorSeeder extends Seeder
{
    public function run(): void
    {
        $creator = User::firstOrNew(['email' => 'creator@flipplay.test']);

        // forceFill karena 'role' tidak ada di $fillable; password di-hash oleh cast 'hashed'
        $creator->forceFill([
            'name'     => 'Creator FlipPlay',
            'password' => 'password123',
            'role'     => 'creator',
        ])->save();
    }
}
