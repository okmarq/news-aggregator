<?php

namespace App\Services\News\Providers;

use App\Services\News\Contracts\NewsProvider;
use App\Services\News\DTO\ArticleDTO;
use App\Services\News\Support\CategoryMapper;
use App\Services\News\Support\HttpClientFactory;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;

final class GuardianProvider implements NewsProvider
{
    public function __construct(private readonly HttpClientFactory $http)
    {
    }

    public function key(): string
    {
        return 'guardian';
    }

    public function fetch(CarbonImmutable $from, CarbonImmutable $to, int $pageSize): array
    {
        $cfg = config('news.providers.guardian');

        $apiKey = $cfg['api_key'] ?? null;
        if (!$apiKey) {
            throw new \RuntimeException('NEWS_GUARDIAN_KEY is not configured.');
        }

        $base = rtrim($cfg['base_url'], '/');

        $out = [];

        $pageSize = min($pageSize, 50);
        $maxPages = 2;

        for ($page = 1; $page <= $maxPages; $page++) {
            $resp = $this->http->make()
                ->get($base . '/search', [
                    'api-key' => $apiKey,
                    'from-date' => $from->toDateString(),
                    'to-date' => $to->toDateString(),
                    'page-size' => $pageSize,
                    'page' => $page,
                    'order-by' => 'newest',
                    'show-fields' => 'trailText,thumbnail,bodyText,byline',
                ]);

            if (!$resp->successful()) {
                throw new RequestException($resp);
            }

            $results = Arr::get($resp->json(), 'response.results', []);
            if (empty($results)) {
                break;
            }

            foreach ($results as $r) {
                $url = (string) Arr::get($r, 'webUrl', '');
                if ($url === '') {
                    continue;
                }

                $publishedAt = Arr::get($r, 'webPublicationDate');
                $fields = Arr::get($r, 'fields', []);

                $out[] = new ArticleDTO(
                    providerKey: $this->key(),
                    externalId: Arr::get($r, 'id'),
                    title: (string) Arr::get($r, 'webTitle', ''),
                    description: Arr::get($fields, 'trailText'),
                    content: Arr::get($fields, 'bodyText'),
                    url: $url,
                    imageUrl: Arr::get($fields, 'thumbnail'),
                    authorName: Arr::get($fields, 'byline'),
                    categorySlug: CategoryMapper::toSlug(Arr::get($r, 'sectionId')),
                    language: null,
                    publishedAt: $publishedAt ? CarbonImmutable::parse($publishedAt) : null,
                    raw: $r,
                );
            }
        }

        return $out;
    }
}
