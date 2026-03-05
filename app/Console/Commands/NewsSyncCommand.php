<?php

namespace App\Console\Commands;

use App\Jobs\SyncProviderJob;
use App\Services\News\NewsSyncService;
use Illuminate\Console\Command;

class NewsSyncCommand extends Command
{
    protected $signature = 'news:sync {--provider=* : Provider keys to sync (newsapi|guardian|nyt)} {--queue : Dispatch sync jobs to queue}';

    protected $description = 'Fetch articles from configured providers and store them locally.';

    public function handle(NewsSyncService $sync): int
    {
        $all = array_keys((array) config('news.providers'));
        $selected = $this->option('provider');
        $providers = !empty($selected) ? $selected : $all;

        $providers = array_values(array_unique(array_filter($providers)));

        if ($this->option('queue')) {
            foreach ($providers as $key) {
                SyncProviderJob::dispatch($key);
                $this->info("Dispatched: {$key}");
            }
            return self::SUCCESS;
        }

        $results = [];

        foreach ($providers as $key) {
            try {
                $results[] = $sync->syncProvider($key);
                $this->info("Synced: {$key}");
            } catch (\Throwable $e) {
                $this->error("Failed: {$key} — {$e->getMessage()}");
                $results[] = ['provider' => $key, 'error' => $e->getMessage()];
            }
        }

        $this->line(json_encode(['results' => $results], JSON_PRETTY_PRINT));

        return self::SUCCESS;
    }
}
