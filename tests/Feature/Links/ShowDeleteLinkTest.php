<?php

use App\Models\Link;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('shows an own link', function () {
    $user = User::factory()->create();
    $link = Link::factory()->for($user)->create();

    Sanctum::actingAs($user);

    $this->getJson("/api/v1/links/{$link->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $link->id)
        ->assertJsonPath('data.code', $link->code);
});

it('forbids viewing a foreign link', function () {
    $link = Link::factory()->create();

    Sanctum::actingAs(User::factory()->create());

    $this->getJson("/api/v1/links/{$link->id}")->assertForbidden();
});

it('returns 404 for a missing link', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/links/999999')->assertNotFound();
});

it('deletes an own link', function () {
    $user = User::factory()->create();
    $link = Link::factory()->for($user)->create();

    Sanctum::actingAs($user);

    $this->deleteJson("/api/v1/links/{$link->id}")->assertNoContent();

    $this->assertDatabaseMissing('links', ['id' => $link->id]);
});

it('forbids deleting a foreign link', function () {
    $link = Link::factory()->create();

    Sanctum::actingAs(User::factory()->create());

    $this->deleteJson("/api/v1/links/{$link->id}")->assertForbidden();

    $this->assertDatabaseHas('links', ['id' => $link->id]);
});

it('rejects show and delete without a token', function () {
    $link = Link::factory()->create();

    $this->getJson("/api/v1/links/{$link->id}")->assertUnauthorized();
    $this->deleteJson("/api/v1/links/{$link->id}")->assertUnauthorized();
});
