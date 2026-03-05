<?php

namespace App\Services\News\Providers;

use App\Services\News\Contracts\NewsProvider;
use App\Services\News\DTO\ArticleDTO;
use App\Services\News\Support\HttpClientFactory;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;

final class NewsApiProvider implements NewsProvider
{
    public function __construct(private readonly HttpClientFactory $http)
    {
    }

    public function key(): string
    {
        return 'newsapi';
    }

    public function fetch(CarbonImmutable $from, CarbonImmutable $to, int $pageSize): array
    {
        $cfg = config('news.providers.newsapi');

        $apiKey = $cfg['api_key'] ?? null;
        if (!$apiKey) {
            throw new \RuntimeException('NEWS_NEWSAPI_KEY is not configured.');
        }

        $base = rtrim($cfg['base_url'], '/');

        $categories = ['business', 'technology', 'sports', 'health', 'science', 'entertainment', 'general'];

        $out = [];

        foreach ($categories as $category) {
            $resp = $this->http->make()
                ->get($base . '/top-headlines', [
                    'apiKey' => $apiKey,
                    'country' => 'us',
                    'category' => $category,
                    'pageSize' => min($pageSize, 100),
                ]);

            if (!$resp->successful()) {
                throw new RequestException($resp);
            }

            $data = $resp->json();
            $articles = Arr::get($data, 'articles', []);

            foreach ($articles as $a) {
                $url = (string) Arr::get($a, 'url', '');
                if ($url === '') {
                    continue;
                }

                $publishedAt = Arr::get($a, 'publishedAt');

                $out[] = new ArticleDTO(
                    providerKey: $this->key(),
                    externalId: Arr::get($a, 'source.id'),
                    title: (string) Arr::get($a, 'title', ''),
                    description: Arr::get($a, 'description'),
                    content: Arr::get($a, 'content'),
                    url: $url,
                    imageUrl: Arr::get($a, 'urlToImage'),
                    authorName: Arr::get($a, 'author'),
                    categorySlug: $category,
                    language: null,
                    publishedAt: $publishedAt ? CarbonImmutable::parse($publishedAt) : null,
                    raw: $a,
                );
            }
        }

        return $out;
    }
}
