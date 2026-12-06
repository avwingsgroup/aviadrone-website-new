<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Versioned cache for public content. Bumping the version invalidates
 * every entry at once without needing cache tags (works on any store).
 */
class ContentCache
{
    private const VERSION_KEY = 'content:version';

    public static function remember(string $key, Closure $callback): mixed
    {
        return Cache::rememberForever('content:'.self::version().':'.$key, $callback);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }

    private static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }
}
