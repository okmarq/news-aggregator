<?php

namespace App\Services\News\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class HttpClientFactory
{
    public function make(): PendingRequest
    {
        $timeout = (int) config('news.sync.timeout_seconds');
        $retryTimes = (int) config('news.sync.retry_times');
        $retrySleep = (int) config('news.sync.retry_sleep_ms');

        return Http::timeout($timeout)
            ->retry($retryTimes, $retrySleep, throw: false)
            ->acceptJson()
            ->asJson();
    }
}
