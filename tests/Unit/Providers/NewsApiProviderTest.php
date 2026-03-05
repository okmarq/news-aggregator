<?php

namespace Tests\Unit\Providers;

use App\Services\News\Providers\NewsApiProvider;
use App\Services\News\Support\HttpClientFactory;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewsApiProviderTest extends TestCase
{
    use RefreshDatabase;

    public function test_maps_newsapi_articles_into_dto(): void
    {
        config()->set('news.providers.newsapi.base_url', 'https://newsapi.test/v2');
        config()->set('news.providers.newsapi.api_key', 'test-key');

        Http::fake(function ($request) {
            $url = $request->url();
            if (!str_starts_with($url, 'https://newsapi.test/v2/top-headlines')) {
                return Http::response([], 404);
            }

            parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $qs);
            $category = $qs['category'] ?? 'general';

            return Http::response([
                'status' => 'ok',
                'articles' => [
                    [
                        'source' => ['id' => 'src-'.$category],
                        'title' => 'Title '.$category,
                        'description' => 'Desc '.$category,
                        'content' => 'Content '.$category,
                        'url' => 'https://example.com/'.$category,
                        'urlToImage' => 'https://img.example.com/'.$category.'.jpg',
                        'author' => 'Author '.$category,
                        'publishedAt' => '2026-01-01T10:00:00Z',
                    ],
                ],
            ], 200);
        });

        $provider = new NewsApiProvider(app(HttpClientFactory::class));

        $from = CarbonImmutable::parse('2026-01-01T00:00:00Z');
        $to = CarbonImmutable::parse('2026-01-02T00:00:00Z');

        $items = $provider->fetch($from, $to, 10);

        // Provider iterates categories; we expect one DTO per category.
        $this->assertGreaterThanOrEqual(3, count($items));
        $this->assertEquals('newsapi', $items[0]->providerKey);
        $this->assertNotEmpty($items[0]->title);
        $this->assertNotEmpty($items[0]->url);
        $this->assertNotNull($items[0]->publishedAt);
    }
}
