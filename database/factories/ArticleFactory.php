<?php

namespace Database\Factories;

use App\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ArticleFactory extends Factory
{
    protected $model = Article::class;

    public function definition(): array
    {
        $title = fake()->sentence(5);

        return [
            'author_id' => null,
            'title' => $title,
            'slug' => Str::slug($title) . '-' . Str::random(5),
            'category' => 'Tips Hidroponik',
            'image' => null,
            'excerpt' => fake()->paragraph(),
            'body' => fake()->paragraphs(3, true),
            'is_published' => true,
            'published_at' => now(),
        ];
    }
}
