<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleIndexRequest;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use App\Services\News\Support\ArticleQueryBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ArticleController extends Controller
{
    public function __construct(private readonly ArticleQueryBuilder $queryBuilder)
    {
    }

    public function index(ArticleIndexRequest $request): AnonymousResourceCollection|JsonResponse
    {
        $filters = $request->validated();

        // Public endpoint (non-personalized) but may optionally resolve a user from a Bearer token..
        $user = $request->user('sanctum');

        if (!empty($filters['preferred']) && !$user) {
            return response()->json(['message' => 'Authentication required for preferred feed.'], 401);
        }

        $paginator = $this->queryBuilder->paginate($filters, $user);

        return ArticleResource::collection($paginator);
    }

    public function show(Article $article): ArticleResource
    {
        $article->load(['source', 'author', 'category']);

        return new ArticleResource($article);
    }
}
