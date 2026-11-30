<?php

namespace App\Support;

use Closure;
use Illuminate\Cache\TaggableStore;
use Illuminate\Support\Facades\Cache;

class CatalogCache
{
    public const TAG_CATALOG = 'catalog';

    public const TAG_HOME = 'home';

    public const TAG_CATEGORIES = 'categories';

    private const FALLBACK_INDEX_KEY = 'learnvow:catalog_cache_keys';

    /**
     * Remember using Redis cache tags when supported, with tracked-key fallback on database/file/array stores.
     *
     * @param  array<int, string>  $tags
     */
    public static function remember(array $tags, string $key, int $ttlSeconds, Closure $callback): mixed
    {
        if (Cache::getStore() instanceof TaggableStore) {
            return Cache::tags($tags)->remember($key, $ttlSeconds, $callback);
        }

        $tracked = Cache::get(self::FALLBACK_INDEX_KEY, []);
        if (! in_array($key, $tracked, true)) {
            $tracked[] = $key;
            Cache::forever(self::FALLBACK_INDEX_KEY, $tracked);
        }

        return Cache::remember($key, $ttlSeconds, $callback);
    }

    /**
     * Bust catalog caches cleanly when books, authors, or categories are published or updated.
     *
     * @param  array<int, string>  $tags
     */
    public static function flush(array $tags = [self::TAG_CATALOG, self::TAG_HOME, self::TAG_CATEGORIES]): void
    {
        if (Cache::getStore() instanceof TaggableStore) {
            Cache::tags($tags)->flush();

            return;
        }

        $tracked = Cache::get(self::FALLBACK_INDEX_KEY, []);
        foreach ($tracked as $key) {
            Cache::forget($key);
        }
        Cache::forget(self::FALLBACK_INDEX_KEY);
    }
}
