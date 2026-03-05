<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Source;
use Illuminate\Database\Seeder;

class NewsSeeder extends Seeder
{
    public function run(): void
    {
        // Sources (must match config/news.php keys)
        //
        // Note: optional providers are seeded as enabled=false so they are inert by default.
        // When you decide to enable one, update BOTH:
        //  - config/news.php -> providers.<key>.enabled = true
        //  - sources.enabled = true (via DB update or by editing this seeder + re-running)
        $sources = [
            ['key' => 'newsapi', 'name' => 'NewsAPI', 'home_url' => 'https://newsapi.org', 'enabled' => true],
            ['key' => 'guardian', 'name' => 'The Guardian', 'home_url' => 'https://www.theguardian.com', 'enabled' => true],
            ['key' => 'nyt', 'name' => 'New York Times', 'home_url' => 'https://www.nytimes.com', 'enabled' => true],

            // Optional stubs (disabled by default)
            ['key' => 'bbc', 'name' => 'BBC News', 'home_url' => 'https://www.bbc.com/news', 'enabled' => false],
            ['key' => 'opennews', 'name' => 'OpenNews', 'home_url' => null, 'enabled' => false],
            ['key' => 'newscred', 'name' => 'NewsCred', 'home_url' => null, 'enabled' => false],
        ];

        foreach ($sources as $s) {
            Source::query()->updateOrCreate(['key' => $s['key']], $s);
        }

        // A small canonical set; providers may map their own sections to these.
        $categories = [
            ['slug' => 'business', 'name' => 'Business'],
            ['slug' => 'technology', 'name' => 'Technology'],
            ['slug' => 'politics', 'name' => 'Politics'],
            ['slug' => 'sports', 'name' => 'Sports'],
            ['slug' => 'health', 'name' => 'Health'],
            ['slug' => 'science', 'name' => 'Science'],
            ['slug' => 'entertainment', 'name' => 'Entertainment'],
            ['slug' => 'world', 'name' => 'World'],
        ];

        foreach ($categories as $c) {
            Category::query()->updateOrCreate(['slug' => $c['slug']], $c);
        }
    }
}
