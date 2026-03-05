<?php

namespace App\Services\News\Providers;

use App\Services\News\Contracts\NewsProvider;
use App\Services\News\DTO\ArticleDTO;
use App\Services\News\Support\HttpClientFactory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

/**
 * NewsCredProvider
 * -----------------------------------------------
 * NewsCred APIs are tenant-specific and exposed via an OpenAPI spec.
 * This stub intentionally contains placeholders only — uncomment registration in
 * App\Providers\AppServiceProvider when you have the exact endpoint(s) + credentials.
 *
 * Suggested env/config keys:
 *   NEWS_NEWSCRED_BASE_URL=https://<your-tenant>.newscred.com
 *   NEWS_NEWSCRED_API_KEY=...
 *
 * Integration steps:
 * 1) Fill in fetch() to call the correct NewsCred endpoint that returns article-like items.
 * 2) Uncomment the singleton + tag lines in AppServiceProvider.
 */
class NewsCredProvider implements NewsProvider
{
    public function __construct(private readonly HttpClientFactory $http)
    {
    }

    public function key(): string
    {
        return 'newscred';
    }

    public function fetch(CarbonImmutable $from, CarbonImmutable $to, int $pageSize = 50): array
    {
        // STUB: Replace with your NewsCred endpoint.
        return []; // array<ArticleDTO>
    }
}
