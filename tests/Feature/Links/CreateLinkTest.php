<?php

use App\Models\Link;
use App\Models\User;
use App\Services\ShortCodeGenerator;
use Laravel\Sanctum\Sanctum;

it('creates a short link', function () {
    Sanctum::actingAs(User::factory()->create());

    $response = $this->postJson('/api/v1/links', [
        'original_url' => 'https://example.com/some/long/path?with=query',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.original_url', 'https://example.com/some/long/path?with=query')
        ->assertJsonPath('data.clicks_count', 0)
        ->assertJsonStructure(['data' => ['id', 'code', 'short_url', 'original_url', 'expires_at', 'is_expired', 'clicks_count', 'last_visited_at', 'created_at']]);

    $code = $response->json('data.code');
    expect(mb_strlen($code))->toBe(config('shortlink.code_length'))
        ->and($response->json('data.short_url'))->toEndWith("/r/{$code}");

    $this->assertDatabaseHas('links', ['code' => $code]);
});

it('creates a link with an expiration date', function () {
    Sanctum::actingAs(User::factory()->create());

    $expiresAt = now()->addDay();

    $this->postJson('/api/v1/links', [
        'original_url' => 'https://example.com',
        'expires_at' => $expiresAt->toIso8601String(),
    ])->assertCreated()->assertJsonPath('data.is_expired', false);

    expect(Link::query()->first()?->expires_at?->timestamp)->toBe($expiresAt->timestamp);
});

it('rejects a malformed url', function (string $url) {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/links', ['original_url' => $url])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['original_url']);
})->with([
    'plain text' => 'not a url',
    'ftp scheme' => 'ftp://example.com/file',
    'javascript scheme' => 'javascript:alert(1)',
    'missing scheme' => 'example.com/path',
]);

it('rejects an expiration date in the past', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/links', [
        'original_url' => 'https://example.com',
        'expires_at' => now()->subMinute()->toIso8601String(),
    ])->assertUnprocessable()->assertJsonValidationErrors(['expires_at']);
});

it('rejects link creation without a token', function () {
    $this->postJson('/api/v1/links', ['original_url' => 'https://example.com'])
        ->assertUnauthorized();
});

it('retries code generation on collision', function () {
    $user = User::factory()->create();
    Link::factory()->for($user)->create(['code' => 'AAAAAAA']);

    $generator = Mockery::mock(ShortCodeGenerator::class);
    $generator->shouldReceive('generate')->twice()->andReturn('AAAAAAA', 'BBBBBBB');
    $this->app->instance(ShortCodeGenerator::class, $generator);

    Sanctum::actingAs($user);

    $this->postJson('/api/v1/links', ['original_url' => 'https://example.com'])
        ->assertCreated()
        ->assertJsonPath('data.code', 'BBBBBBB');
});
