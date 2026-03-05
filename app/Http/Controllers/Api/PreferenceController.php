<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePreferencesRequest;
use App\Http\Resources\PreferenceResource;
use App\Models\Category;
use App\Models\Source;
use Illuminate\Http\JsonResponse;

class PreferenceController extends Controller
{
    public function show(): PreferenceResource
    {
        $user = request()->user();
        $user->load(['preferredSources', 'preferredCategories', 'preferredAuthors']);

        return new PreferenceResource($user);
    }

    public function update(UpdatePreferencesRequest $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validated();

        if (array_key_exists('sources', $data)) {
            $sourceIds = Source::query()->whereIn('key', $data['sources'])->pluck('id')->all();
            $user->preferredSources()->sync($sourceIds);
        }

        if (array_key_exists('categories', $data)) {
            $categoryIds = Category::query()->whereIn('slug', $data['categories'])->pluck('id')->all();
            $user->preferredCategories()->sync($categoryIds);
        }

        if (array_key_exists('authors', $data)) {
            $user->preferredAuthors()->sync($data['authors']);
        }

        $user->load(['preferredSources', 'preferredCategories', 'preferredAuthors']);

        return response()->json([
            'message' => 'Preferences updated.',
            'data' => (new PreferenceResource($user))->toArray($request),
        ]);
    }
}
