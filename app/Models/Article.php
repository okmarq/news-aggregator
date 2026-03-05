<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\BinaryUuid;
use Illuminate\Support\Str;

class Article extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    /**
     * MySQL performance optimization:
     * - Store PK as BINARY(16)
     * - Expose PK as UUID string in the API
     */
    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (!empty($model->attributes[$model->getKeyName()] ?? null)) {
                return;
            }

            $driver = $model->getConnection()->getDriverName();
            $model->attributes[$model->getKeyName()] = $driver === 'mysql'
                ? BinaryUuid::generateBinary()
                : (string) Str::uuid7();
        });
    }

    public function getIdAttribute($value): mixed
    {
        // MySQL path: BINARY(16) -> UUID string.
        if (is_string($value) && strlen($value) === 16) {
            return BinaryUuid::toUuid($value);
        }

        return $value;
    }

    public function setIdAttribute($value): void
    {
        $driver = $this->getConnection()->getDriverName();

        if ($driver === 'mysql' && is_string($value) && BinaryUuid::isUuid($value)) {
            $this->attributes['id'] = BinaryUuid::toBinary($value);
            return;
        }

        $this->attributes['id'] = $value;
    }

    /**
     * Ensure UPDATE/DELETE uses raw binary PK in the where-clause (not the accessor UUID string).
     */
    protected function setKeysForSaveQuery($query)
    {
        $query->where($this->getKeyName(), $this->getRawOriginal($this->getKeyName()));
        return $query;
    }

    protected $fillable = [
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
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'fetched_at' => 'datetime',
        'raw' => 'array',
    ];

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Full-text when available, fallback to LIKE.
     *
     * MySQL notes:
     * - FULLTEXT won't match tokens smaller than innodb_ft_min_token_size (default 3).
     * - To avoid surprising "no results", we:
     *   - use FULLTEXT for indexable tokens
     *   - AND-require short tokens via LIKE when present
     *   - fallback entirely to LIKE when all tokens are short
     */
    public function scopeSearch(Builder $query, ?string $q): Builder
    {
        $q = trim((string) $q);
        if ($q === '') {
            return $query;
        }

        $driver = $query->getConnection()->getDriverName();

        if ($driver !== 'mysql') {
            return $this->applyLikeSearch($query, $q);
        }

        $minToken = (int) config('news.search.mysql_min_token_size', 3);

        $tokens = preg_split('/\s+/', $q) ?: [];
        $tokens = array_values(array_filter(array_map(fn ($t) => trim($t), $tokens), fn ($t) => $t !== ''));

        $long = [];
        $short = [];

        foreach ($tokens as $t) {
            $clean = $this->cleanToken($t);
            if ($clean === '') {
                continue;
            }
            if (mb_strlen($clean) < $minToken) {
                $short[] = $clean;
            } else {
                $long[] = $clean;
            }
        }

        // All tokens are too short for FULLTEXT.
        if (empty($long)) {
            return $this->applyLikeSearch($query, $q);
        }

        $boolean = implode(' ', array_map(fn ($t) => '+' . $t . '*', $long));

        $query->whereRaw(
            'MATCH(title, description, content) AGAINST (? IN BOOLEAN MODE)',
            [$boolean]
        );

        // AND-require short tokens with LIKE to avoid boolean-mode "misses".
        foreach ($short as $t) {
            $query->where(function (Builder $inner) use ($t) {
                $like = '%' . str_replace('%', '\\%', $t) . '%';
                $inner
                    ->where('title', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('content', 'like', $like);
            });
        }

        return $query;
    }

    private function applyLikeSearch(Builder $query, string $q): Builder
    {
        return $query->where(function (Builder $inner) use ($q) {
            $like = '%' . str_replace('%', '\\%', $q) . '%';
            $inner
                ->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('content', 'like', $like);
        });
    }

    private function cleanToken(string $token): string
    {
        // Strip boolean-mode operators and punctuation; keep letters/digits/underscore.
        $token = preg_replace('/[^\p{L}\p{N}_]+/u', '', $token) ?? '';
        return trim($token);
    }
}
