<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Short code length
    |--------------------------------------------------------------------------
    |
    | Length of generated base62 codes. 7 characters give 62^7 ~ 3.5 * 10^12
    | combinations - collisions are practically impossible at assignment scale
    | and are still handled by a retry on the unique constraint.
    |
    */

    'code_length' => (int) env('SHORTLINK_CODE_LENGTH', 7),

    /*
    |--------------------------------------------------------------------------
    | Resolver cache TTL (seconds)
    |--------------------------------------------------------------------------
    |
    | How long a resolved short code stays in the Redis cache. Deleting a link
    | invalidates its cache entry immediately; expiry is checked per request,
    | so a cached row never revives an expired link.
    |
    */

    'cache_ttl' => (int) env('SHORTLINK_CACHE_TTL', 3600),

];
