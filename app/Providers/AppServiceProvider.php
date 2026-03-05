<?php

namespace App\Providers;

use App\Models\Article;
use App\Services\News\NewsSyncService;
use App\Services\News\Providers\GuardianProvider;
use App\Services\News\Providers\NewsApiProvider;
use App\Services\News\Providers\NytProvider;
// use App\Services\News\Providers\NewsCredProvider;
// use App\Services\News\Providers\OpenNewsProvider;
// use App\Services\News\Providers\BbcNewsProvider;
// use App\Services\News\Providers\NewsApiOrgProvider;
use App\Services\News\Support\ArticleUpsertService;
use App\Services\News\Support\HttpClientFactory;
use Illuminate\Support\Facades\Schema;
use App\Support\BinaryUuid;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(HttpClientFactory::class);
        $this->app->singleton(ArticleUpsertService::class);

        $this->app->singleton(NewsApiProvider::class);
        $this->app->singleton(GuardianProvider::class);
        $this->app->singleton(NytProvider::class);
        // Optional stubs (uncomment to enable):
        // $this->app->singleton(\App\Services\News\Providers\NewsCredProvider::class);
        // $this->app->singleton(\App\Services\News\Providers\OpenNewsProvider::class);
        // $this->app->singleton(\App\Services\News\Providers\BbcNewsProvider::class);
        // $this->app->singleton(\App\Services\News\Providers\NewsApiOrgProvider::class);


        // If you add a new upstream data source, you can enable the stub provider by:
        // Uncommenting the lines below and adding the provider to the tag list.

        // Tag providers for easy iteration.
        $this->app->tag([
            NewsApiProvider::class,
            GuardianProvider::class,
            NytProvider::class,
            // NewsCredProvider::class,
            // OpenNewsProvider::class,
            // BbcNewsProvider::class,
            // NewsApiOrgProvider::class,
        ], 'news.providers');

        $this->app->singleton(NewsSyncService::class, function ($app) {
            return new NewsSyncService(
                providers: $app->tagged('news.providers'),
                upsert: $app->make(ArticleUpsertService::class),
            );
        });
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        
        // Middleware alias for optional token auth (API-only public endpoints).
        app('router')->aliasMiddleware('optional.sanctum', \App\Http\Middleware\OptionalSanctumAuth::class);

        // Rate limiting for different categories of API endpoints:
        // - auth: brute-force protection
        RateLimiter::for('auth', function (Request $request) {
            $perMinute = (int) config('news.rate_limits.auth_per_minute', 10);
            return Limit::perMinute($perMinute)->by($request->ip());
        });

        // - read: protects search/listing endpoints
        RateLimiter::for('read', function (Request $request) {
            $perMinute = (int) config('news.rate_limits.read_per_minute', 60);
            $key = optional($request->user())->id ? ('u:' . $request->user()->id) : ('ip:' . $request->ip());
            return Limit::perMinute($perMinute)->by($key);
        });

        // - write: protects preference updates
        RateLimiter::for('write', function (Request $request) {
            $perMinute = (int) config('news.rate_limits.write_per_minute', 30);
            $key = optional($request->user())->id ? ('u:' . $request->user()->id) : ('ip:' . $request->ip());
            return Limit::perMinute($perMinute)->by($key);
        });

        // Route model binding for MySQL BINARY(16) UUID PK.
        // Keeps API URLs using standard UUID strings: /api/articles/{uuid}
        Route::bind('article', function ($value) {
            $driver = app('db')->connection()->getDriverName();

            if ($driver === 'mysql') {
                if (!BinaryUuid::isUuid($value)) {
                    abort(404);
                }

                return Article::query()
                    ->where('id', BinaryUuid::toBinary($value))
                    ->firstOrFail();
            }

            return Article::query()->where('id', $value)->firstOrFail();
        });
    }
}
