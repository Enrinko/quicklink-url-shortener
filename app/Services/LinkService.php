<?php

namespace App\Services;

use App\Models\Link;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class LinkService
{
    private const int MAX_CODE_ATTEMPTS = 5;

    public function __construct(
        private readonly ShortCodeGenerator $codes,
        private readonly LinkResolver $resolver,
    ) {}

    /**
     * Create a short link, retrying on the (astronomically rare) code collision.
     * The unique constraint stays the source of truth - no check-then-insert race.
     */
    public function create(User $user, string $originalUrl, ?DateTimeInterface $expiresAt): Link
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                // Each attempt runs in its own (sub)transaction: on PostgreSQL a
                // failed INSERT poisons the surrounding transaction, so the retry
                // must roll back to a savepoint first.
                return DB::transaction(fn (): Link => $user->links()->create([
                    'code' => $this->codes->generate(),
                    'original_url' => $originalUrl,
                    'expires_at' => $expiresAt,
                ]));
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= self::MAX_CODE_ATTEMPTS) {
                    throw $exception;
                }
            }
        }
    }

    public function delete(Link $link): void
    {
        $link->delete();

        // Evict the redirect cache so the code stops resolving immediately.
        $this->resolver->forget($link->code);
    }
}
