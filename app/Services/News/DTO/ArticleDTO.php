<?php

namespace App\Services\News\DTO;

use Carbon\CarbonImmutable;

final readonly class ArticleDTO
{
    public function __construct(
        public string $providerKey,
        public ?string $externalId,
        public string $title,
        public ?string $description,
        public ?string $content,
        public string $url,
        public ?string $imageUrl,
        public ?string $authorName,
        public ?string $categorySlug,
        public ?string $language,
        public ?CarbonImmutable $publishedAt,
        /** @var array<string, mixed>|null */
        public ?array $raw,
    ) {
    }
}
