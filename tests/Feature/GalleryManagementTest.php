<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_view_gallery_page_with_active_items(): void
    {
        Gallery::create([
            'title' => 'Panen Pagi Selada',
            'type' => 'video',
            'source_type' => 'youtube',
            'video_url' => 'https://www.youtube.com/watch?v=ScMzIvxBSi4',
            'embed_id' => 'ScMzIvxBSi4',
            'is_active' => true,
        ]);

        $response = $this->get('/galeri');
        $response->assertStatus(200);
        $response->assertSee('Panen Pagi Selada');
        $response->assertSee('ScMzIvxBSi4');
    }

    public function test_inactive_gallery_is_hidden_from_public(): void
    {
        Gallery::create([
            'title' => 'Foto Rahasia Belum Siap',
            'type' => 'foto',
            'source_type' => 'file_foto',
            'media_path' => '/images/rahasia.jpg',
            'is_active' => false,
        ]);

        $response = $this->get('/galeri');
        $response->assertStatus(200);
        $response->assertDontSee('Foto Rahasia Belum Siap');
    }

    public function test_admin_cs_can_crud_gallery(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_CS]);

        $response = $this->actingAs($admin)->get('/kelola-galeri');
        $response->assertStatus(200);

        // Tambah galeri video YouTube
        $storeResponse = $this->actingAs($admin)->post('/kelola-galeri', [
            'title' => 'Tour GreenHouse',
            'type' => 'video',
            'source_type' => 'youtube',
            'video_url' => 'https://youtu.be/ScMzIvxBSi4',
            'description' => 'Tour instalasi...',
            'is_featured' => '1',
            'is_active' => '1',
        ]);
        $storeResponse->assertRedirect('/kelola-galeri');

        $this->assertDatabaseHas('galleries', [
            'title' => 'Tour GreenHouse',
            'embed_id' => 'ScMzIvxBSi4',
        ]);

        $created = Gallery::where('title', 'Tour GreenHouse')->first();

        // Update
        $updateResponse = $this->actingAs($admin)->put('/kelola-galeri/' . $created->id, [
            'title' => 'Tour GreenHouse Updated',
            'type' => 'video',
            'source_type' => 'youtube',
            'video_url' => 'https://www.youtube.com/watch?v=ScMzIvxBSi4',
            'description' => 'Tour instalasi updated',
            'is_featured' => '1',
            'is_active' => '1',
        ]);
        $updateResponse->assertRedirect('/kelola-galeri');
        $this->assertDatabaseHas('galleries', ['title' => 'Tour GreenHouse Updated']);

        // Hapus
        $deleteResponse = $this->actingAs($admin)->delete('/kelola-galeri/' . $created->id);
        $deleteResponse->assertRedirect('/kelola-galeri');
        $this->assertDatabaseMissing('galleries', ['id' => $created->id]);
    }

    public function test_admin_can_add_instagram_reels_and_auto_parse_id(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_CS]);

        $storeResponse = $this->actingAs($admin)->post('/kelola-galeri', [
            'title' => 'Reels Panen Pagi',
            'type' => 'video',
            'source_type' => 'instagram',
            'video_url' => 'https://www.instagram.com/reel/C8xyz123_/',
            'description' => 'Reels panen...',
            'is_featured' => '1',
            'is_active' => '1',
        ]);
        $storeResponse->assertRedirect('/kelola-galeri');

        $this->assertDatabaseHas('galleries', [
            'title' => 'Reels Panen Pagi',
            'source_type' => 'instagram',
            'embed_id' => 'C8xyz123_',
        ]);

        $gallery = Gallery::where('title', 'Reels Panen Pagi')->first();
        $this->assertEquals('Instagram', $gallery->getBadgeLabel());
        $this->assertStringContainsString('#833AB4', $gallery->getBadgeColor());
        $this->assertEquals('https://www.instagram.com/p/C8xyz123_/embed/', $gallery->getEmbedUrl());
    }

    public function test_cashier_cannot_access_gallery_admin(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_KASIR]);

        $response = $this->actingAs($cashier)->get('/kelola-galeri');
        $response->assertStatus(403);
    }
}
