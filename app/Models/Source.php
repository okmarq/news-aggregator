<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    protected $fillable = [
        'key',
        'name',
        'home_url',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'bool',
    ];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }
}
