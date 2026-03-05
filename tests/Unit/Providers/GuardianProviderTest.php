<?php

namespace Tests\Unit\Providers;

use App\Services\News\Providers\GuardianProvider;
use App\Services\News\Support\HttpClientFactory;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GuardianProviderTest extends TestCase
{
    use RefreshDatabase;

    public function test_maps_guardian_articles_into_dto(): void
    {
        config()->set('news.providers.guardian.base_url', 'https://guardian.test');
        config()->set('news.providers.guardian.api_key', 'test-key');

        Http::fake(function ($request) {
            $url = $request->url();
            if (!str_starts_with($url, 'https://guardian.test/search')) {
                return Http::response([], 404);
            }

            parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $qs);
            $page = (int) ($qs['page'] ?? 1);

            if ($page > 1) {
                return Http::response(['response' => ['results' => []]], 200);
            }

            return Http::response([
                'response' => [
                    'results' => [
                        [
                            'id' => 'world/2026/jan/01/example',
                            'sectionId' => 'technology',
                            'webTitle' => 'Guardian Tech',
                            'webUrl' => 'https://example.com/guardian-tech',
                            'webPublicationDate' => '2026-01-01T09:00:00Z',
                            'fields' => [
                                'trailText' => 'Trail text',
                                'thumbnail' => 'https://img.example.com/gt.jpg',
                                'bodyText' => 'Body text',
                                'byline' => 'Jane Doe',
                            ],
                        ],
                    ],
                ],
            ], 200);
        });

        $provider = new GuardianProvider(app(HttpClientFactory::class));

        $items = $provider->fetch(
            CarbonImmutable::parse('2026-01-01T00:00:00Z'),
            CarbonImmutable::parse('2026-01-02T00:00:00Z'),
            50
        );

        $this->assertCount(1, $items);
        $dto = $items[0];

        $this->assertEquals('guardian', $dto->providerKey);
        $this->assertEquals('Guardian Tech', $dto->title);
        $this->assertEquals('technology', $dto->categorySlug);
        $this->assertEquals('https://example.com/guardian-tech', $dto->url);
        $this->assertNotNull($dto->publishedAt);
    }
}
