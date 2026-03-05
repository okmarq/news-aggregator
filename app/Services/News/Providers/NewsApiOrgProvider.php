<?php

namespace App\Services\News\Providers;

/**
 * NewsApiOrgProvider (ALIAS)
 * --------------------------
 * This project already integrates NewsAPI.org via NewsApiProvider.
 * If you prefer the naming "NewsApiOrgProvider", you can enable this alias
 * by uncommenting the registration lines in AppServiceProvider and tagging it.
 */
class NewsApiOrgProvider extends NewsApiProvider
{
    // No code needed — inherits fetch() and key() from NewsApiProvider.
    // If you want a different key, override key() and adjust filters accordingly.
}
