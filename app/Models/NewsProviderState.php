<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsProviderState extends Model
{
    protected $table = 'news_provider_states';

    protected $primaryKey = 'provider_key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'provider_key',
        'last_synced_at',
        'consecutive_failures',
        'backoff_until',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
        'backoff_until' => 'datetime',
    ];
}
