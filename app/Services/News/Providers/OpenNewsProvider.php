<?php

namespace App\Services\News\Providers;

use App\Services\News\Contracts\NewsProvider;
use App\Services\News\DTO\ArticleDTO;
use App\Services\News\Support\HttpClientFactory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

/**
 * OpenNewsProvider
 * -----------------------------------------------
 * "OpenNews" can refer to different projects/APIs depending on your source.
 * This stub is intentionally generic: it assumes a REST endpoint that returns
 * an array of articles under `items` (adjust to your chosen OpenNews source).
 *
 * Suggested env/config keys:
 *   NEWS_OPENNEWS_BASE_URL=https://api.opennews.example
 *   NEWS_OPENNEWS_API_KEY=...
 */
class OpenNewsProvider implements NewsProvider
{
    public function __construct(private readonly HttpClientFactory $http)
    {
    }

    public function key(): string
    {
        return 'opennews';
    }

    public function fetch(CarbonImmutable $from, CarbonImmutable $to, int $pageSize = 50): array
    {
        // STUB: Replace endpoint + response keys with the actual OpenNews API you use.
        return []; // array<ArticleDTO>
    }
}
