<?php

namespace App\Jobs;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Records a visit off the request path: the redirect itself never writes
 * to the database. One atomic UPDATE per visit; GREATEST() keeps the newest
 * visit time even when jobs are processed out of order.
 */
class RecordLinkVisit implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $linkId,
        public readonly CarbonImmutable $visitedAt,
    ) {}

    public function handle(): void
    {
        DB::update(
            <<<'SQL'
            UPDATE links
            SET clicks_count = clicks_count + 1,
                last_visited_at = GREATEST(COALESCE(last_visited_at, ?), ?)
            WHERE id = ?
            SQL,
            [$this->visitedAt, $this->visitedAt, $this->linkId],
        );
    }
}
