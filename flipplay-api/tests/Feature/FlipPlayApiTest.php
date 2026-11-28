<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeMedia(array $override = []): Media
    {
        return Media::create(array_merge([
            'title'  => 'Sousou no Frieren',
            'type'   => 'Anime',
            'score'  => 9.30,
            'genres' => ['Adventure', 'Drama', 'Fantasy'],
            'length' => 28,
        ], $override));
    }

    private function makeUser(string $name = 'Alif'): User
    {
        return User::create([
            'name' => $name, 'email' => strtolower($name) . '@flipplay.test', 'password' => 'password',
        ]);
    }

    // ---------- CRUD Media ----------

    public function test_index_lists_media_and_supports_search_type_and_aura(): void
    {
        $this->makeMedia();
        $this->makeMedia(['title' => 'Haikyuu!!', 'genres' => ['Sports'], 'length' => 10]);
        $this->makeMedia(['title' => 'Monster', 'type' => 'Manga', 'genres' => ['Drama', 'Mystery'], 'length' => 162]);

        $this->getJson('/api/media')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/media?search=frieren')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/media?search=zzz')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/media?type=manga')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/media?aura=binge-mode')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/media?aura=high-energy')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_store_creates_media_with_201(): void
    {
        $this->postJson('/api/media', [
            'title' => 'Steins;Gate', 'type' => 'anime', 'score' => 9.07,
            'genres' => ['Drama', 'Sci-Fi'], 'length' => 24,
        ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Steins;Gate')
            ->assertJsonPath('data.type', 'Anime')
            ->assertJsonPath('data.length_label', '24 eps');

        $this->assertDatabaseHas('media', ['title' => 'Steins;Gate']);
    }

    public function test_store_fails_with_422_for_empty_or_duplicate_title(): void
    {
        $this->makeMedia();

        $payload = ['type' => 'Anime', 'genres' => ['Drama'], 'length' => 5];

        $this->postJson('/api/media', $payload + ['title' => ''])
            ->assertStatus(422)->assertJsonValidationErrors('title');

        $this->postJson('/api/media', $payload + ['title' => 'Sousou no Frieren'])
            ->assertStatus(422)->assertJsonValidationErrors('title');
    }

    public function test_show_returns_media_with_users_and_404_when_missing(): void
    {
        $media = $this->makeMedia();
        $this->makeUser()->media()->attach($media->id);

        $this->getJson("/api/media/{$media->id}")
            ->assertOk()
            ->assertJsonPath('data.users_count', 1)
            ->assertJsonPath('data.users.0.name', 'Alif');

        $this->getJson('/api/media/999')->assertNotFound();
    }

    public function test_patch_updates_partially_and_keeps_own_title_valid(): void
    {
        $media = $this->makeMedia();

        $this->patchJson("/api/media/{$media->id}", ['score' => 9.5])
            ->assertOk()->assertJsonPath('data.score', 9.5);

        // judul sendiri tidak dianggap duplikat
        $this->patchJson("/api/media/{$media->id}", ['title' => 'Sousou no Frieren'])->assertOk();
    }

    public function test_delete_removes_media(): void
    {
        $media = $this->makeMedia();

        $this->deleteJson("/api/media/{$media->id}")->assertOk();
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        $this->deleteJson("/api/media/{$media->id}")->assertNotFound();
    }

    // ---------- Custom action: koleksi pengguna ----------

    public function test_add_to_collection_then_duplicate_returns_409(): void
    {
        $media = $this->makeMedia();
        $user  = $this->makeUser();

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id])
            ->assertCreated();

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => $media->id])
            ->assertStatus(409);

        $this->assertDatabaseCount('media_user', 1);
    }

    public function test_add_to_collection_validates_media_id(): void
    {
        $user = $this->makeUser();

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => 999])
            ->assertStatus(422)->assertJsonValidationErrors('media_id');

        $this->postJson("/api/users/{$user->id}/collection", [])
            ->assertStatus(422)->assertJsonValidationErrors('media_id');

        $this->postJson('/api/users/999/collection', ['media_id' => 1])->assertNotFound();
    }

    public function test_show_user_and_collection_listing(): void
    {
        $media = $this->makeMedia();
        $user  = $this->makeUser();
        $user->media()->attach($media->id);

        $this->getJson("/api/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.media_count', 1)
            ->assertJsonPath('data.collection.0.title', 'Sousou no Frieren');

        $this->getJson("/api/users/{$user->id}/collection")
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_remove_from_collection_and_404_when_not_in_collection(): void
    {
        $media = $this->makeMedia();
        $user  = $this->makeUser();
        $user->media()->attach($media->id);

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}")->assertOk();
        $this->assertDatabaseCount('media_user', 0);

        $this->deleteJson("/api/users/{$user->id}/collection/{$media->id}")->assertNotFound();
    }

    public function test_store_user_validation(): void
    {
        $this->postJson('/api/users', ['name' => 'Rani', 'email' => 'rani@flipplay.test'])
            ->assertCreated();

        $this->postJson('/api/users', ['name' => 'Rani 2', 'email' => 'rani@flipplay.test'])
            ->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
