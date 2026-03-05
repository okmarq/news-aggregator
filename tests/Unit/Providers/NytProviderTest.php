<?php

namespace Tests\Unit\Providers;

use App\Services\News\Providers\NytProvider;
use App\Services\News\Support\HttpClientFactory;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NytProviderTest extends TestCase
{
    use RefreshDatabase;

    public function test_maps_nyt_articles_into_dto(): void
    {
        config()->set('news.providers.nyt.base_url', 'https://nyt.test/svc');
        config()->set('news.providers.nyt.api_key', 'test-key');

        Http::fake(function ($request) {
            $url = $request->url();
            if (!str_starts_with($url, 'https://nyt.test/svc/search/v2/articlesearch.json')) {
                return Http::response([], 404);
            }

            parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $qs);
            $page = (int) ($qs['page'] ?? 0);

            if ($page > 0) {
                return Http::response(['response' => ['docs' => []]], 200);
            }

            return Http::response([
                'response' => [
                    'docs' => [
                        [
                            '_id' => 'nyt-1',
                            'web_url' => 'https://example.com/nyt-1',
                            'headline' => ['main' => 'NYT Headline'],
                            'snippet' => 'Snippet',
                            'lead_paragraph' => 'Lead',
                            'byline' => ['original' => 'By John Doe'],
                            'section_name' => 'Technology',
                            'pub_date' => '2026-01-01T08:00:00Z',
                            'multimedia' => [
                                ['url' => 'images/2026/01/01/nyt.jpg'],
                            ],
                        ],
                    ],
                ],
            ], 200);
        });

        $provider = new NytProvider(app(HttpClientFactory::class));

        $items = $provider->fetch(
            CarbonImmutable::parse('2026-01-01T00:00:00Z'),
            CarbonImmutable::parse('2026-01-02T00:00:00Z'),
            50
        );

        $this->assertCount(1, $items);
        $dto = $items[0];

        $this->assertEquals('nyt', $dto->providerKey);
        $this->assertEquals('NYT Headline', $dto->title);
        $this->assertEquals('technology', $dto->categorySlug);
        $this->assertEquals('https://example.com/nyt-1', $dto->url);
        $this->assertStringContainsString('https://www.nytimes.com/', (string) $dto->imageUrl);
        $this->assertNotNull($dto->publishedAt);
    }
}
