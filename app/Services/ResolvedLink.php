<?php

namespace App\Services;

use App\Models\Link;
use Carbon\CarbonImmutable;

/**
 * Minimal, cache-friendly projection of a Link for the redirect hot path.
 */
final class ResolvedLink
{
    public function __construct(
        public readonly int $id,
        public readonly string $originalUrl,
        public readonly ?CarbonImmutable $expiresAt,
    ) {}

    public static function fromModel(Link $link): self
    {
        return new self(
            $link->id,
            $link->original_url,
            $link->expires_at?->toImmutable(),
        );
    }

    /**
     * @param  array{id: int, original_url: string, expires_at: string|null}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['id'],
            $data['original_url'],
            $data['expires_at'] !== null ? CarbonImmutable::parse($data['expires_at']) : null,
        );
    }

    /**
     * @return array{id: int, original_url: string, expires_at: string|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'original_url' => $this->originalUrl,
            'expires_at' => $this->expiresAt?->toIso8601String(),
        ];
    }

    public function isExpired(): bool
    {
        return $this->expiresAt !== null && $this->expiresAt->isPast();
    }
}
