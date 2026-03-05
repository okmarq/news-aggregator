<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\Source;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticlesTest extends TestCase
{
    use RefreshDatabase;
    
    private function urlHash(string $url): string
    {
        return app('db')->connection()->getDriverName() === 'mysql'
            ? hash('sha256', $url, true)
            : hash('sha256', $url);
    }

    public function test_can_filter_by_source_key(): void
    {
        $this->seed(\Database\Seeders\NewsSeeder::class);

        $guardian = Source::query()->where('key', 'guardian')->firstOrFail();
        $newsapi = Source::query()->where('key', 'newsapi')->firstOrFail();

        Article::query()->create([
            'source_id' => $guardian->id,
            'title' => 'Guardian A',
            'url' => 'https://example.com/a',
            'url_hash' => $this->urlHash('https://example.com/a'),
            'published_at' => now(),
        ]);

        Article::query()->create([
            'source_id' => $newsapi->id,
            'title' => 'NewsAPI B',
            'url' => 'https://example.com/b',
            'url_hash' => $this->urlHash('https://example.com/b'),
            'published_at' => now(),
        ]);

        $res = $this->getJson('/api/articles?source=guardian');
        $res->assertOk();
        $res->assertJsonCount(1, 'data');
        $res->assertJsonPath('data.0.title', 'Guardian A');
    }

    public function test_preferred_feed_requires_auth(): void
    {
        $res = $this->getJson('/api/articles?preferred=1');
        $res->assertStatus(401);
    }

    public function test_preferred_feed_applies_user_preferences(): void
    {
        $this->seed(\Database\Seeders\NewsSeeder::class);

        $guardian = Source::query()->where('key', 'guardian')->firstOrFail();
        $newsapi = Source::query()->where('key', 'newsapi')->firstOrFail();

        $catTech = Category::query()->where('slug', 'technology')->firstOrFail();

        Article::query()->create([
            'source_id' => $guardian->id,
            'category_id' => $catTech->id,
            'title' => 'Guardian Tech',
            'url' => 'https://example.com/gt',
            'url_hash' => $this->urlHash('https://example.com/gt'),
            'published_at' => now(),
        ]);

        Article::query()->create([
            'source_id' => $newsapi->id,
            'category_id' => $catTech->id,
            'title' => 'NewsAPI Tech',
            'url' => 'https://example.com/nt',
            'url_hash' => $this->urlHash('https://example.com/nt'),
            'published_at' => now(),
        ]);

        $user = User::query()->create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'password1234',
        ]);

        $user->preferredSources()->sync([$guardian->id]);
        $user->preferredCategories()->sync([$catTech->id]);

        $token = $user->createToken('api')->plainTextToken;

        $res = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/articles?preferred=1');

        $res->assertOk();
        $res->assertJsonCount(1, 'data');
        $res->assertJsonPath('data.0.title', 'Guardian Tech');
    }
}
