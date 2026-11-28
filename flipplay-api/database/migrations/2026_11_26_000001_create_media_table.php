<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();          // judul tidak boleh duplikat
            $table->string('type', 10);                 // Anime | Manga (padanan getType())
            $table->decimal('score', 4, 2)->nullable(); // 0.00 - 10.00
            $table->json('genres');                     // array genre disimpan sebagai JSON
            $table->unsignedInteger('length');          // jumlah episode (Anime) / chapter (Manga)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
