<?php

namespace App\Services\News\Providers;

use App\Services\News\Contracts\NewsProvider;
use App\Services\News\DTO\ArticleDTO;
use App\Services\News\Support\HttpClientFactory;
use Carbon\CarbonImmutable;

/**
 * BbcNewsProvider (STUB - commented registration)
 * ----------------------------------------------
 * BBC does not generally provide a single official JSON "BBC News API" for public use,
 * but it does publish official RSS headline feeds. This stub shows how to ingest
 * BBC RSS feeds and map them into ArticleDTO.
 *
 * Suggested env/config keys:
 *   NEWS_BBC_RSS_URL=http://feeds.bbci.co.uk/news/world/rss.xml
 *
 * Enable steps:
 * 1) Uncomment singleton + tag lines in AppServiceProvider.
 * 2) Set NEWS_BBC_RSS_URL (or adjust to another BBC RSS feed).
 */
class BbcNewsProvider implements NewsProvider
{
    public function __construct(private readonly HttpClientFactory $http)
    {
    }

    public function key(): string
    {
        return 'bbc';
    }

    public function fetch(CarbonImmutable $from, CarbonImmutable $to, int $pageSize = 50): array
    {
        // RSS ingestion example (works without an API key).
        return []; // array<ArticleDTO>
    }
}
