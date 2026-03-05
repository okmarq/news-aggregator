<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthorResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\SourceResource;
use App\Models\Author;
use App\Models\Category;
use App\Models\Source;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class MetaController extends Controller
{
    public function sources(): AnonymousResourceCollection
    {
        $ttl = (int) config('news.meta_cache_ttl_seconds', 600);

        $sources = Cache::remember('meta:sources', $ttl, function () {
            return Source::query()
                ->select(['id', 'key', 'name', 'home_url', 'enabled'])
                ->where('enabled', true)
                ->orderBy('name')
                ->get();
        });

        return SourceResource::collection($sources);
    }

    public function categories(): AnonymousResourceCollection
    {
        $ttl = (int) config('news.meta_cache_ttl_seconds', 600);

        $categories = Cache::remember('meta:categories', $ttl, function () {
            return Category::query()
                ->select(['id', 'slug', 'name'])
                ->orderBy('name')
                ->get();
        });

        return CategoryResource::collection($categories);
    }

    public function authors(): AnonymousResourceCollection
    {
        $ttl = (int) config('news.meta_cache_ttl_seconds', 600);

        $authors = Cache::remember('meta:authors', $ttl, function () {
            return Author::query()
                ->select(['id', 'name'])
                ->orderBy('name')
                ->limit(500)
                ->get();
        });

        return AuthorResource::collection($authors);
    }
}
