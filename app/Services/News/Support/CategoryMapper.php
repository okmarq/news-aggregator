<?php

namespace App\Services\News\Support;

final class CategoryMapper
{
    /**
     * Normalize provider-specific section/category labels into our canonical slugs.
     */
    public static function toSlug(?string $value): ?string
    {
        $value = strtolower(trim((string) $value));
        if ($value === '') {
            return null;
        }

        $map = [
            // Guardian
            'tech' => 'technology',
            'technology' => 'technology',
            'business' => 'business',
            'politics' => 'politics',
            'sport' => 'sports',
            'sports' => 'sports',
            'science' => 'science',
            'health' => 'health',
            'world' => 'world',
            'film' => 'entertainment',
            'music' => 'entertainment',
            'culture' => 'entertainment',

            // NYT sections
            'u.s.' => 'politics',
            'us' => 'politics',
            'world' => 'world',
            'business' => 'business',
            'technology' => 'technology',
            'science' => 'science',
            'health' => 'health',
            'sports' => 'sports',
            'arts' => 'entertainment',
            'movies' => 'entertainment',

            // NewsAPI categories
            'general' => 'world',
            'entertainment' => 'entertainment',
        ];

        return $map[$value] ?? $value;
    }
}
