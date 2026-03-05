<?php

namespace App\Services\News\Contracts;

use App\Services\News\DTO\ArticleDTO;
use Carbon\CarbonImmutable;

interface NewsProvider
{
    public function key(): string;

    /**
     * Fetch articles in the given window.
     *
     * @return list<ArticleDTO>
     */
    public function fetch(CarbonImmutable $from, CarbonImmutable $to, int $pageSize): array;
}
