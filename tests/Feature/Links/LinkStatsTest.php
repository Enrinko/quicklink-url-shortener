<?php

use App\Models\Link;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns statistics for an own link', function () {
    $user = User::factory()->create();
    $link = Link::factory()->for($user)->create([
        'clicks_count' => 7,
        'last_visited_at' => now()->subHour(),
    ]);

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/links/{$link->id}/stats")
        ->assertOk()
        ->assertJsonPath('data.clicks_count', 7)
        ->assertJsonPath('data.is_expired', false)
        ->assertJsonStructure(['data' => ['clicks_count', 'last_visited_at', 'is_expired', 'expires_at', 'created_at']]);
});

it('marks expired links in statistics', function () {
    $user = User::factory()->create();
    $link = Link::factory()->for($user)->expired()->create();

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/links/{$link->id}/stats")
        ->assertOk()
        ->assertJsonPath('data.is_expired', true);
});

it('forbids statistics of a foreign link', function () {
    $link = Link::factory()->create();

    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/v1/links/{$link->id}/stats")->assertForbidden();
});

it('returns 404 for statistics of a missing link', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/links/999999/stats')->assertNotFound();
});

it('rejects statistics without a token', function () {
    $link = Link::factory()->create();

    $this->getJson("/api/v1/links/{$link->id}/stats")->assertUnauthorized();
});
