<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class PreferenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'sources' => $this->preferredSources->pluck('key')->values(),
            'categories' => $this->preferredCategories->pluck('slug')->values(),
            'authors' => $this->preferredAuthors->map(fn ($a) => ['id' => $a->id, 'name' => $a->name])->values(),
        ];
    }
}
