<?php

namespace App\Services\News\Support;

use App\Models\Article;
use App\Models\Category;
use App\Models\Source;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ArticleQueryBuilder
{
    /**
     * @param array<string, mixed> $filters
     */
    public function paginate(array $filters, ?User $user): LengthAwarePaginator
    {
        $query = Article::query()
            ->select([
                'id',
                'source_id',
                'external_id',
                'title',
                'description',
                'content',
                'url',
                'image_url',
                'author_id',
                'category_id',
                'language',
                'published_at',
                'fetched_at',
            ])
            ->with([
                'source:id,key,name',
                'author:id,name',
                'category:id,slug,name',
            ]);

        $this->applyFilters($query, $filters);

        if (!empty($filters['preferred'])) {
            $this->applyPreferences($query, $user);
        }

        $sort = $filters['sort'] ?? 'published_at';
        $direction = $filters['direction'] ?? 'desc';

        $perPage = (int) ($filters['per_page'] ?? 20);

        return $query
            ->orderBy($sort, $direction)
            ->orderBy('id', $direction) // stable ordering for same timestamps
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param Builder<Article> $query
     * @param array<string, mixed> $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $query->search($filters['q'] ?? null);

        if (!empty($filters['from'])) {
            $query->where('published_at', '>=', $filters['from']);
        }

        if (!empty($filters['to'])) {
            $query->where('published_at', '<=', $filters['to']);
        }

        if (!empty($filters['source'])) {
            $keys = array_filter(array_map('trim', explode(',', (string) $filters['source'])));
            $ids = Source::query()->whereIn('key', $keys)->pluck('id')->all();
            if (!empty($ids)) {
                $query->whereIn('source_id', $ids);
            } else {
                // If an unknown key is supplied, return empty result deterministically.
                $query->whereRaw('1=0');
            }
        }

        if (!empty($filters['category'])) {
            $categoryId = Category::query()->where('slug', $filters['category'])->value('id');
            if ($categoryId) {
                $query->where('category_id', $categoryId);
            } else {
                $query->whereRaw('1=0');
            }
        }

        if (!empty($filters['author'])) {
            $query->where('author_id', (int) $filters['author']);
        }
    }

    /**
     * @param Builder<Article> $query
     */
    private function applyPreferences(Builder $query, ?User $user): void
    {
        if (!$user) {
            // Controller should handle 401, but keep defense-in-depth.
            $query->whereRaw('1=0');
            return;
        }

        $sourceIds = $user->preferredSources()->pluck('sources.id')->all();
        $categoryIds = $user->preferredCategories()->pluck('categories.id')->all();
        $authorIds = $user->preferredAuthors()->pluck('authors.id')->all();

        // If user has set at least one preference bucket, we AND-filter on each non-empty bucket.
        if (!empty($sourceIds)) {
            $query->whereIn('source_id', $sourceIds);
        }
        if (!empty($categoryIds)) {
            $query->whereIn('category_id', $categoryIds);
        }
        if (!empty($authorIds)) {
            $query->whereIn('author_id', $authorIds);
        }
    }
}
