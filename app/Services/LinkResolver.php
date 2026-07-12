<?php

namespace App\Services;

use App\Models\Link;
use Illuminate\Support\Facades\Cache;

/**
 * Cache-aside resolver for the redirect hot path.
 *
 * Redis keeps a minimal projection of the link; deleting a link evicts the
 * entry immediately, and expiry is evaluated per request from the cached
 * data, so a cached row can never revive an expired link.
 */
class LinkResolver
{
    private const int EXPIRED_TTL_SECONDS = 300;

    public function resolve(string $code): ?ResolvedLink
    {
        $key = self::cacheKey($code);

        /** @var array{id: int, original_url: string, expires_at: string|null}|null $cached */
        $cached = Cache::get($key);

        if (is_array($cached)) {
            return ResolvedLink::fromArray($cached);
        }

        $link = Link::query()->where('code', $code)->first();

        if ($link === null) {
            return null;
        }

        $resolved = ResolvedLink::fromModel($link);

        Cache::put($key, $resolved->toArray(), $this->ttlSeconds($resolved));

        return $resolved;
    }

    public function forget(string $code): void
    {
        Cache::forget(self::cacheKey($code));
    }

    public static function cacheKey(string $code): string
    {
        return 'shortlink:code:'.$code;
    }

    /**
     * Cap the TTL by the link's remaining lifetime - no point keeping a link
     * cached long after it expired; already-expired links are cached briefly
     * so repeated 410s do not hammer the database.
     */
    private function ttlSeconds(ResolvedLink $link): int
    {
        $ttl = (int) config('shortlink.cache_ttl');

        if ($link->expiresAt === null) {
            return $ttl;
        }

        $remaining = (int) now()->diffInSeconds($link->expiresAt, false);

        if ($remaining <= 0) {
            return min($ttl, self::EXPIRED_TTL_SECONDS);
        }

        return min($ttl, max($remaining, 60));
    }
}
