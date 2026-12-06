<?php

namespace App\Models\Concerns;

use App\Support\ContentCache;

/**
 * Any write to a content model invalidates the cached public content.
 */
trait FlushesContentCache
{
    public static function bootFlushesContentCache(): void
    {
        static::saved(fn () => ContentCache::flush());
        static::deleted(fn () => ContentCache::flush());
    }
}
