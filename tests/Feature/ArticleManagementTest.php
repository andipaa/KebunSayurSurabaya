<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_can_view_article_list_and_detail(): void
    {
        $article = Article::factory()->create([
            'title' => 'Cara Menanam Selada',
            'slug' => 'cara-menanam-selada',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get('/artikel');
        $response->assertStatus(200);
        $response->assertSee('Cara Menanam Selada');

        $detailResponse = $this->get('/artikel/' . $article->slug);
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Cara Menanam Selada');
    }

    public function test_unpublished_article_returns_404_for_public(): void
    {
        $article = Article::factory()->create([
            'title' => 'Draft Rahasia',
            'slug' => 'draft-rahasia',
            'is_published' => false,
        ]);

        $response = $this->get('/artikel/' . $article->slug);
        $response->assertStatus(404);
    }

    public function test_admin_cs_can_crud_article(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN_CS]);

        $response = $this->actingAs($admin)->get('/kelola-artikel');
        $response->assertStatus(200);

        $storeResponse = $this->actingAs($admin)->post('/kelola-artikel', [
            'title' => 'Panduan Hidroponik Pemula',
            'category' => 'Tips Hidroponik',
            'excerpt' => 'Panduan dasar...',
            'body' => 'Langkah pertama siapkan bibit dan nutrisi AB Mix.',
            'is_published' => '1',
        ]);
        $storeResponse->assertRedirect('/kelola-artikel');
        $this->assertDatabaseHas('articles', [
            'title' => 'Panduan Hidroponik Pemula',
            'category' => 'Tips Hidroponik',
        ]);

        $created = Article::where('title', 'Panduan Hidroponik Pemula')->first();

        $updateResponse = $this->actingAs($admin)->put('/kelola-artikel/' . $created->id, [
            'title' => 'Panduan Hidroponik Pemula Updated',
            'category' => 'Tips Hidroponik',
            'body' => 'Langkah update.',
            'is_published' => '1',
        ]);
        $updateResponse->assertRedirect('/kelola-artikel');
        $this->assertDatabaseHas('articles', [
            'title' => 'Panduan Hidroponik Pemula Updated',
        ]);

        $deleteResponse = $this->actingAs($admin)->delete('/kelola-artikel/' . $created->id);
        $deleteResponse->assertRedirect('/kelola-artikel');
        $this->assertDatabaseMissing('articles', ['id' => $created->id]);
    }

    public function test_cashier_cannot_access_article_admin(): void
    {
        $cashier = User::factory()->create(['role' => User::ROLE_KASIR]);

        $response = $this->actingAs($cashier)->get('/kelola-artikel');
        $response->assertStatus(403);
    }
}
