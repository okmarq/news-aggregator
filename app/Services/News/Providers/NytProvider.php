<?php

namespace App\Services\News\Providers;

use App\Services\News\Contracts\NewsProvider;
use App\Services\News\DTO\ArticleDTO;
use App\Services\News\Support\CategoryMapper;
use App\Services\News\Support\HttpClientFactory;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;

final class NytProvider implements NewsProvider
{
    public function __construct(private readonly HttpClientFactory $http)
    {
    }

    public function key(): string
    {
        return 'nyt';
    }

    public function fetch(CarbonImmutable $from, CarbonImmutable $to, int $pageSize): array
    {
        $cfg = config('news.providers.nyt');

        $apiKey = $cfg['api_key'] ?? null;
        if (!$apiKey) {
            throw new \RuntimeException('NEWS_NYT_KEY is not configured.');
        }

        $base = rtrim($cfg['base_url'], '/');

        $out = [];

        // NYT Article Search is paginated by `page` (0-index), 10 docs per page.
        $maxPages = 2;

        for ($page = 0; $page < $maxPages; $page++) {
            $resp = $this->http->make()
                ->get($base . '/search/v2/articlesearch.json', [
                    'api-key' => $apiKey,
                    'begin_date' => $from->format('Ymd'),
                    'end_date' => $to->format('Ymd'),
                    'sort' => 'newest',
                    'page' => $page,
                ]);

            if (!$resp->successful()) {
                throw new RequestException($resp);
            }

            $docs = Arr::get($resp->json(), 'response.docs', []);
            if (empty($docs)) {
                break;
            }

            foreach ($docs as $d) {
                $url = (string) Arr::get($d, 'web_url', '');
                if ($url === '') {
                    continue;
                }

                $headline = (string) Arr::get($d, 'headline.main', '');
                $description = Arr::get($d, 'snippet') ?: Arr::get($d, 'abstract');
                $content = Arr::get($d, 'lead_paragraph');

                $imageUrl = null;
                $media = Arr::get($d, 'multimedia', []);
                if (is_array($media) && !empty($media)) {
                    // Prefer the first item.
                    $path = Arr::get($media, '0.url');
                    if ($path) {
                        $imageUrl = str_starts_with($path, 'http') ? $path : ('https://www.nytimes.com/' . ltrim($path, '/'));
                    }
                }

                $author = Arr::get($d, 'byline.original');

                $pub = Arr::get($d, 'pub_date');

                $out[] = new ArticleDTO(
                    providerKey: $this->key(),
                    externalId: Arr::get($d, '_id'),
                    title: $headline !== '' ? $headline : $url,
                    description: $description,
                    content: $content,
                    url: $url,
                    imageUrl: $imageUrl,
                    authorName: $author,
                    categorySlug: CategoryMapper::toSlug(Arr::get($d, 'section_name')),
                    language: 'en',
                    publishedAt: $pub ? CarbonImmutable::parse($pub) : null,
                    raw: $d,
                );
            }
        }

        return $out;
    }
}
