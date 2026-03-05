<?php

namespace Tests\Unit\Support;

use App\Models\Article;
use App\Services\News\DTO\ArticleDTO;
use App\Services\News\Support\ArticleUpsertService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ArticleUpsertServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_upsert_deduplicates_by_url_hash_and_updates_fields(): void
    {
        $svc = app(ArticleUpsertService::class);

        $dto1 = new ArticleDTO(
            providerKey: 'guardian',
            externalId: 'x1',
            title: 'Original Title',
            description: 'Original Desc',
            content: 'Original Content',
            url: 'https://example.com/same',
            imageUrl: null,
            authorName: 'Jane',
            categorySlug: 'technology',
            language: 'en',
            publishedAt: CarbonImmutable::parse('2026-01-01T00:00:00Z'),
            raw: ['a' => 1],
        );

        $dto2 = new ArticleDTO(
            providerKey: 'guardian',
            externalId: 'x1',
            title: 'Updated Title',
            description: null,
            content: null,
            url: 'https://example.com/same',
            imageUrl: null,
            authorName: 'Jane',
            categorySlug: 'technology',
            language: 'en',
            publishedAt: CarbonImmutable::parse('2026-01-02T00:00:00Z'),
            raw: ['a' => 2],
        );

        $svc->upsertMany([$dto1]);
        $this->assertEquals(1, Article::query()->count());

        $svc->upsertMany([$dto2]);
        $this->assertEquals(1, Article::query()->count());

        $article = Article::query()->firstOrFail();
        $this->assertEquals('Updated Title', $article->title);
        $this->assertEquals('2026-01-02 00:00:00', $article->published_at->format('Y-m-d H:i:s'));
        $this->assertIsArray($article->raw);
        $this->assertEquals(2, $article->raw['a']);
    }
}
