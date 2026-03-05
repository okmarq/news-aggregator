<?php

namespace App\Services\News;

use App\Models\NewsProviderState;
use App\Services\News\Contracts\NewsProvider;
use App\Services\News\Support\ArticleUpsertService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

final class NewsSyncService
{
    /**
     * @param iterable<NewsProvider> $providers
     */
    public function __construct(
        private readonly iterable $providers,
        private readonly ArticleUpsertService $upsert,
    ) {
    }

    /**
     * @throws \Throwable
     */
    public function syncProvider(string $providerKey): array
    {
        $cfg = config('news');
        $providerCfg = $cfg['providers'][$providerKey] ?? null;

        if (!$providerCfg || empty($providerCfg['enabled'])) {
            return ['provider' => $providerKey, 'skipped' => true, 'reason' => 'disabled'];
        }

        $provider = $this->resolveProvider($providerKey);

        $state = NewsProviderState::query()->firstOrCreate(['provider_key' => $providerKey]);

        if ($state->backoff_until && $state->backoff_until->isFuture()) {
            return ['provider' => $providerKey, 'skipped' => true, 'reason' => 'backoff', 'backoff_until' => $state->backoff_until->toISOString()];
        }

        $lookbackHours = (int) ($cfg['sync']['lookback_hours'] ?? 24);
        $to = CarbonImmutable::now('UTC');

        // If we have a previous sync, use it; otherwise use a bounded lookback to avoid huge first sync.
        $from = $state->last_synced_at
            ? CarbonImmutable::parse($state->last_synced_at)->subMinutes(5)
            : $to->subHours($lookbackHours);

        $pageSize = (int) ($cfg['sync']['page_size'] ?? 50);

        try {
            $articles = $provider->fetch($from, $to, $pageSize);
            $written = $this->upsert->upsertMany($articles);

            $state->update([
                'last_synced_at' => $to,
                'consecutive_failures' => 0,
                'backoff_until' => null,
            ]);

            return [
                'provider' => $providerKey,
                'window' => ['from' => $from->toISOString(), 'to' => $to->toISOString()],
                'fetched' => count($articles),
                'upserted' => $written,
                'skipped' => false,
            ];
        } catch (\Throwable $e) {
            $failures = ((int) $state->consecutive_failures) + 1;

            $backoffMinutes = (int) ($cfg['sync']['failure_backoff_minutes'] ?? 20);
            $backoffUntil = $failures >= 2 ? $to->addMinutes($backoffMinutes) : null;

            $state->update([
                'consecutive_failures' => $failures,
                'backoff_until' => $backoffUntil,
            ]);

            Log::error('News provider sync failed', [
                'provider' => $providerKey,
                'message' => $e->getMessage(),
                'failures' => $failures,
                'backoff_until' => $backoffUntil?->toISOString(),
            ]);

            throw $e;
        }
    }

    private function resolveProvider(string $key): NewsProvider
    {
        foreach ($this->providers as $provider) {
            if ($provider->key() === $key) {
                return $provider;
            }
        }

        throw new \InvalidArgumentException("Unknown provider: {$key}");
    }
}
