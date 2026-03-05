# News Aggregator – Laravel Backend

A Laravel backend for a news aggregator that pulls articles from NewsAPI, The Guardian, and the New York Times, stores them locally, and serves them through a REST API. Includes user auth, saved preferences, and a scheduled sync that runs in the background.

---

## What's in here

- Aggregation from 3 providers (NewsAPI, Guardian, NYT)
- Scheduled sync with per-provider state tracking, retry logic, and backoff on failure
- Idempotent upserts — re-running a sync won't create duplicates
- Article search, filtering by date/category/source, and a personalised feed based on user preferences
- Sanctum token auth
- Test coverage for API contract, provider normalization, upsert/dedup rules, and rate limiting

---

## Setup

You'll need PHP 8.2+, Composer, and MySQL 8.

```bash
composer create-project laravel/laravel news-aggregator
cd news-aggregator
php artisan key:generate
composer require laravel/sanctum
php artisan install:api
```

Copy `.env.example` and fill in your API keys and sync settings:

```dotenv
NEWS_NEWSAPI_KEY=...
NEWS_GUARDIAN_KEY=...
NEWS_NYT_KEY=...

NEWS_SYNC_LOOKBACK_HOURS=24
NEWS_SYNC_PAGE_SIZE=50
NEWS_PROVIDER_TIMEOUT_SECONDS=10
NEWS_PROVIDER_RETRY_TIMES=2
NEWS_PROVIDER_RETRY_SLEEP_MS=250
NEWS_PROVIDER_FAILURE_BACKOFF_MINUTES=20

NEWS_MYSQL_MIN_TOKEN_SIZE=3
NEWS_META_CACHE_TTL_SECONDS=600
```

Then run migrations and seed the base data:

```bash
php artisan migrate
php artisan db:seed --class=NewsSeeder
```

---

## Running a sync

To pull articles immediately:

```bash
php artisan news:sync
```

For the scheduled version, add this to `routes/console.php`:

```php
Schedule::command('news:sync')->everyFifteenMinutes()->withoutOverlapping();
```

And the standard Laravel cron entry on your server:

```bash
* * * * * php artisan schedule:run >> /dev/null 2>&1
```

If you want syncs to run asynchronously (recommended for production), start a queue worker:

```bash
php artisan queue:work
```

---

## API

### Auth

```
POST /api/auth/register
POST /api/auth/login
POST /api/auth/logout
```

### Articles

```
GET /api/articles
```

Supported filters:

- `q` — full-text search
- `from`, `to` — date range (ISO8601)
- `source` — source key: `newsapi`, `guardian`, or `nyt`
- `category` — category slug
- `author` — author ID
- `preferred=1` — filter by the logged-in user's saved preferences (requires auth)

```
GET /api/articles/{id}
```

### Preferences (auth required)

```
GET /api/preferences
PUT /api/preferences
```

Example body for PUT:

```json
{
  "sources": ["newsapi"],
  "categories": ["technology"],
  "authors": [123]
}
```

### Metadata

```
GET /api/meta/sources
GET /api/meta/categories
GET /api/meta/authors
```

### Run Server

```bash
php artisan serve
```

---

## Tests

```bash
php artisan test
```

This project is **test-driven**: the core behaviors are specified as automated tests and used as the safety net while iterating on implementation.

- **Feature tests** lock the API contract (search/filter params, auth boundaries, preference-based feed behavior, and throttling responses).
- **Unit tests** cover provider response normalization (using `Http::fake()` to simulate upstream payloads) and the idempotent upsert/dedup rules.

The intent is that changes to providers, filtering rules, or persistence logic are made with a corresponding test alongside so regressions are caught before shipping.

---

## How it's structured

```
app/Services/News/         — provider contracts, DTOs, sync service, upsert logic
app/Console/Commands/      — news:sync command
app/Jobs/                  — per-provider queue job
app/Http/Controllers/Api/  — REST controllers
database/migrations/       — schema
database/seeders/          — sources and categories seed data
```

### Key decisions

**Deduplication** is done via a SHA-256 hash of the normalized URL (`url_hash`), stored as a unique index. Running a sync twice over the same window is safe.

**Provider state** is tracked in `news_provider_states`. Each provider records when it last synced, so the next run only fetches the delta rather than re-fetching everything. If a provider starts throwing errors, it gets a backoff window before being retried.

**Full-text search** uses MySQL's `MATCH() AGAINST()` with a FULLTEXT index on title, description, and content. For tokens too short for MySQL's minimum token size, it falls back to LIKE automatically.

**Sources, categories, and authors** are normalized into their own tables. This makes filtering faster and keeps the articles table clean — no duplicated strings, just foreign keys.

---

## Production setup

### Recommended stack

- Nginx + PHP-FPM
- MySQL 8
- Redis (if using Horizon or cache-backed queues)
- Supervisor for queue workers
- Standard cron for the scheduler

### Deploy steps

```bash
composer install --no-dev --optimize-autoloader
php artisan config:cache
php artisan route:cache
php artisan migrate --force
```

### A few other things worth noting for production

- Run cron on a single node if you're deploying across multiple servers, or use a leader-election approach — you don't want overlapping syncs from different machines
- Keep `APP_DEBUG=false` in production and never commit `.env`
- Rate-limit your auth and search endpoints
- Lock CORS down to your actual frontend origin
- Provider API keys should never leave the server
