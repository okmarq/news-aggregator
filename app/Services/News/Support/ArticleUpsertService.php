<?php

namespace App\Services\News\Support;

use App\Models\Article;
use App\Models\Author;
use App\Models\Category;
use App\Models\Source;
use App\Services\News\DTO\ArticleDTO;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Support\BinaryUuid;

final class ArticleUpsertService
{
    /**
     * @param list<ArticleDTO> $articles
     */
    public function upsertMany(array $articles): int
    {
        if (empty($articles)) {
            return 0;
        }

        $driver = DB::connection()->getDriverName();

        return $driver === 'mysql'
            ? $this->upsertManyMysql($articles)
            : $this->upsertManyPortable($articles);
    }

    /**
     * MySQL-optimized path:
     * - batch-resolve sources/authors/categories (insertOrIgnore + reload)
     * - bulk upsert articles using ON DUPLICATE KEY UPDATE with conditional merge rules
     *
     * @param list<ArticleDTO> $articles
     */
    private function upsertManyMysql(array $articles): int
    {
        $now = now();

        // 1) Normalize and pre-collect dimensions.
        $rows = [];
        $providerKeys = [];
        $authorNames = [];
        $categorySlugs = [];

        foreach ($articles as $dto) {
            $normalizedUrl = $this->normalizeUrl($dto->url);
            if ($normalizedUrl === '' || trim($dto->title) === '') {
                continue;
            }

            $providerKeys[$dto->providerKey] = true;

            if ($dto->authorName) {
                $name = trim($dto->authorName);
                if ($name !== '') {
                    $authorNames[$name] = true;
                }
            }

            if ($dto->categorySlug) {
                $slug = CategoryMapper::toSlug($dto->categorySlug);
                if ($slug) {
                    $categorySlugs[$slug] = true;
                }
            }

            $rows[] = [
                'provider_key' => $dto->providerKey,
                'external_id' => $dto->externalId ?: null,
                'title' => trim($dto->title),
                'description' => $this->nullIfBlank($dto->description),
                'content' => $this->nullIfBlank($dto->content),
                'url' => $normalizedUrl,
                'url_hash' => hash('sha256', $normalizedUrl, true), // BINARY(32)
                'image_url' => $this->nullIfBlank($dto->imageUrl),
                'author_name' => $this->nullIfBlank($dto->authorName),
                'category_slug' => $dto->categorySlug ? CategoryMapper::toSlug($dto->categorySlug) : null,
                'language' => $this->nullIfBlank($dto->language),
                'published_at' => $dto->publishedAt?->toDateTimeString(),
                'raw' => $dto->raw ? json_encode($dto->raw, JSON_UNESCAPED_UNICODE) : null,
                'fetched_at' => $now->toDateTimeString(),
                'created_at' => $now->toDateTimeString(),
                'updated_at' => $now->toDateTimeString(),
            ];
        }

        if (empty($rows)) {
            return 0;
        }

        // 2) Resolve Sources.
        $sourceIds = $this->resolveSources(array_keys($providerKeys), $now);

        // 3) Resolve Authors and Categories.
        $authorIds = $this->resolveAuthors(array_keys($authorNames), $now);
        $categoryIds = $this->resolveCategories(array_keys($categorySlugs), $now);

        // 4) Build final article rows for bulk upsert.
        $articleRows = array_map(function (array $r) use ($sourceIds, $authorIds, $categoryIds) {
            $authorId = null;
            if (!empty($r['author_name'])) {
                $authorId = $authorIds[$r['author_name']] ?? null;
            }

            $categoryId = null;
            if (!empty($r['category_slug'])) {
                $categoryId = $categoryIds[$r['category_slug']] ?? null;
            }

            return [
                // MySQL: store PK as BINARY(16) (UUIDv7 bytes) for index locality + smaller PK.
                'id' => BinaryUuid::generateBinary(),

                'source_id' => $sourceIds[$r['provider_key']] ?? null,
                'external_id' => $r['external_id'],
                'title' => $r['title'],
                'description' => $r['description'],
                'content' => $r['content'],
                'url' => $r['url'],
                'url_hash' => $r['url_hash'],
                'image_url' => $r['image_url'],
                'author_id' => $authorId,
                'category_id' => $categoryId,
                'language' => $r['language'],
                'published_at' => $r['published_at'],
                'fetched_at' => $r['fetched_at'],
                'raw' => $r['raw'],
                'created_at' => $r['created_at'],
                'updated_at' => $r['updated_at'],
            ];
        }, $rows);

        // Filter out anything missing a source_id (shouldn't happen unless config mismatch).
        $articleRows = array_values(array_filter($articleRows, fn ($r) => !empty($r['source_id'])));

        if (empty($articleRows)) {
            return 0;
        }

        // 5) Chunk + upsert.
        $total = 0;

        foreach (array_chunk($articleRows, 250) as $chunk) {
            DB::transaction(function () use ($chunk, &$total) {
                $total += $this->bulkUpsertArticlesMysql($chunk);
            }, 3);
        }

        return $total;
    }

    /**
     * Portable fallback (non-MySQL): keep the simple per-row approach.
     *
     * @param list<ArticleDTO> $articles
     */
    private function upsertManyPortable(array $articles): int
    {
        $count = 0;

        foreach ($articles as $dto) {
            $count += $this->upsertOnePortable($dto) ? 1 : 0;
        }

        return $count;
    }

    private function upsertOnePortable(ArticleDTO $dto): bool
    {
        $source = Source::query()->firstOrCreate(
            ['key' => $dto->providerKey],
            ['name' => Str::headline($dto->providerKey), 'enabled' => true]
        );

        $authorId = null;
        if ($dto->authorName) {
            $name = trim($dto->authorName);
            if ($name !== '') {
                $authorId = Author::query()->firstOrCreate(['name' => $name])->id;
            }
        }

        $categoryId = null;
        if ($dto->categorySlug) {
            $slug = CategoryMapper::toSlug($dto->categorySlug);
            if ($slug) {
                $categoryId = Category::query()->firstOrCreate(
                    ['slug' => $slug],
                    ['name' => Str::headline($slug)]
                )->id;
            }
        }

        $normalizedUrl = $this->normalizeUrl($dto->url);
        if ($normalizedUrl === '') {
            return false;
        }

        $hash = DB::connection()->getDriverName() === 'mysql'
            ? hash('sha256', $normalizedUrl, true)
            : hash('sha256', $normalizedUrl);

        $article = Article::query()->where('url_hash', $hash)->first();

        $payload = [
            'source_id' => $source->id,
            'external_id' => $dto->externalId,
            'title' => $dto->title,
            'description' => $dto->description,
            'content' => $dto->content,
            'url' => $normalizedUrl,
            'url_hash' => $hash,
            'image_url' => $dto->imageUrl,
            'author_id' => $authorId,
            'category_id' => $categoryId,
            'language' => $dto->language,
            'published_at' => $dto->publishedAt,
            'fetched_at' => now(),
            'raw' => $dto->raw,
        ];

        if (!$article) {
            Article::query()->create($payload);
            return true;
        }

        // Update only if we have new information.
        $dirty = false;

        foreach (['title', 'description', 'content', 'image_url', 'author_id', 'category_id', 'language'] as $field) {
            $incoming = $payload[$field];
            if ($incoming !== null && $incoming !== '' && $article->{$field} !== $incoming) {
                $article->{$field} = $incoming;
                $dirty = true;
            }
        }

        if ($payload['published_at'] && (!$article->published_at || $payload['published_at']->gt($article->published_at))) {
            $article->published_at = $payload['published_at'];
            $dirty = true;
        }

        $article->fetched_at = $payload['fetched_at'];
        $article->raw = $payload['raw'];
        $dirty = true;

        if ($dirty) {
            $article->save();
        }

        return true;
    }

    /**
     * @param list<string> $keys
     * @return array<string,int> key => id
     */
    private function resolveSources(array $keys, $now): array
    {
        $keys = array_values(array_unique(array_filter(array_map('trim', $keys))));
        if (empty($keys)) {
            return [];
        }

        $existing = Source::query()->whereIn('key', $keys)->pluck('id', 'key')->all();

        $missing = array_values(array_diff($keys, array_keys($existing)));
        if (!empty($missing)) {
            $rows = array_map(fn ($k) => [
                'key' => $k,
                'name' => Str::headline($k),
                'enabled' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ], $missing);

            Source::query()->insertOrIgnore($rows);
            Cache::forget('meta:sources');

            $existing = Source::query()->whereIn('key', $keys)->pluck('id', 'key')->all();
        }

        return $existing;
    }

    /**
     * @param list<string> $names
     * @return array<string,int> name => id
     */
    private function resolveAuthors(array $names, $now): array
    {
        $names = array_values(array_unique(array_filter(array_map('trim', $names))));
        if (empty($names)) {
            return [];
        }

        $existing = Author::query()->whereIn('name', $names)->pluck('id', 'name')->all();

        $missing = array_values(array_diff($names, array_keys($existing)));
        if (!empty($missing)) {
            $rows = array_map(fn ($n) => [
                'name' => $n,
                'created_at' => $now,
                'updated_at' => $now,
            ], $missing);

            Author::query()->insertOrIgnore($rows);
            Cache::forget('meta:authors');

            $existing = Author::query()->whereIn('name', $names)->pluck('id', 'name')->all();
        }

        return $existing;
    }

    /**
     * @param list<string> $slugs
     * @return array<string,int> slug => id
     */
    private function resolveCategories(array $slugs, $now): array
    {
        $slugs = array_values(array_unique(array_filter(array_map('trim', $slugs))));
        if (empty($slugs)) {
            return [];
        }

        $existing = Category::query()->whereIn('slug', $slugs)->pluck('id', 'slug')->all();

        $missing = array_values(array_diff($slugs, array_keys($existing)));
        if (!empty($missing)) {
            $rows = array_map(fn ($s) => [
                'slug' => $s,
                'name' => Str::headline($s),
                'created_at' => $now,
                'updated_at' => $now,
            ], $missing);

            Category::query()->insertOrIgnore($rows);
            Cache::forget('meta:categories');

            $existing = Category::query()->whereIn('slug', $slugs)->pluck('id', 'slug')->all();
        }

        return $existing;
    }

    /**
     * @param list<array<string,mixed>> $rows
     */
    private function bulkUpsertArticlesMysql(array $rows): int
    {
        // Explicit column order for deterministic SQL/bindings.
        $columns = [
            'id',
            'source_id',
            'external_id',
            'title',
            'description',
            'content',
            'url',
            'url_hash',
            'image_url',
            'author_id',
            'category_id',
            'language',
            'published_at',
            'fetched_at',
            'raw',
            'created_at',
            'updated_at',
        ];

        $placeholders = '(' . implode(',', array_fill(0, count($columns), '?')) . ')';
        $valuesSql = implode(',', array_fill(0, count($rows), $placeholders));

        $sql = "INSERT INTO articles (" . implode(',', $columns) . ")
                VALUES {$valuesSql}
                ON DUPLICATE KEY UPDATE
                    source_id = VALUES(source_id),
                    external_id = COALESCE(VALUES(external_id), external_id),
                    title = COALESCE(NULLIF(VALUES(title), ''), title),
                    description = COALESCE(NULLIF(VALUES(description), ''), description),
                    content = COALESCE(NULLIF(VALUES(content), ''), content),
                    url = VALUES(url),
                    image_url = COALESCE(NULLIF(VALUES(image_url), ''), image_url),
                    author_id = COALESCE(VALUES(author_id), author_id),
                    category_id = COALESCE(VALUES(category_id), category_id),
                    language = COALESCE(NULLIF(VALUES(language), ''), language),
                    published_at = CASE
                        WHEN VALUES(published_at) IS NULL THEN published_at
                        WHEN published_at IS NULL OR VALUES(published_at) > published_at THEN VALUES(published_at)
                        ELSE published_at
                    END,
                    fetched_at = VALUES(fetched_at),
                    raw = COALESCE(VALUES(raw), raw),
                    updated_at = VALUES(updated_at)";

        $bindings = [];
        foreach ($rows as $row) {
            foreach ($columns as $col) {
                $bindings[] = $row[$col] ?? null;
            }
        }

        // MySQL affected rows: insert=1, update=2. We return number of processed items for sync stats.
        DB::statement($sql, $bindings);

        return count($rows);
    }

    private function nullIfBlank(?string $v): ?string
    {
        $v = $v === null ? null : trim($v);
        return $v === '' ? null : $v;
    }

    private function normalizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        // Strip fragments and normalize trailing slash.
        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return $url;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';
        $query = isset($parts['query']) ? ('?' . $parts['query']) : '';

        $normalized = $scheme . '://' . $host . $path . $query;

        return rtrim($normalized, '/');
    }
}
