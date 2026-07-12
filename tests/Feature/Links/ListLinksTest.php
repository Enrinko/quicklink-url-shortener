<?php

use App\Models\Link;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('lists only the links of the authenticated user', function () {
    $user = User::factory()->create();
    $own = Link::factory()->for($user)->count(2)->create();
    Link::factory()->create(); // someone else's link

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/links')->assertOk();

    expect($response->json('data'))->toHaveCount(2)
        ->and(collect($response->json('data'))->pluck('id')->sort()->values()->all())
        ->toBe($own->pluck('id')->sort()->values()->all());
});

it('returns newest links first', function () {
    $user = User::factory()->create();
    $old = Link::factory()->for($user)->create();
    $new = Link::factory()->for($user)->create();

    Sanctum::actingAs($user);

    $ids = collect($this->getJson('/api/v1/links')->json('data'))->pluck('id');

    expect($ids->first())->toBe($new->id)->and($ids->last())->toBe($old->id);
});

it('paginates the list', function () {
    $user = User::factory()->create();
    Link::factory()->for($user)->count(3)->create();

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/v1/links?per_page=2')->assertOk();

    expect($response->json('data'))->toHaveCount(2)
        ->and($response->json('meta.total'))->toBe(3)
        ->and($response->json('meta.per_page'))->toBe(2);
});

it('caps per_page at a sane maximum', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/links?per_page=500')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['per_page']);
});

it('rejects the list without a token', function () {
    $this->getJson('/api/v1/links')->assertUnauthorized();
});
