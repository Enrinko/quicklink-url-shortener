<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('revokes the current token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

it('keeps other tokens intact on logout', function () {
    $user = User::factory()->create();
    $user->createToken('other-device');
    $token = $user->createToken('api')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    expect($user->tokens()->count())->toBe(1);
});

it('rejects logout without a token', function () {
    $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
});

it('rejects logout with a revoked token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('api')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    // The guard caches the resolved user within a single test; reset it so the
    // second call re-authenticates from scratch like a real HTTP request would.
    $this->app['auth']->forgetGuards();

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertUnauthorized();
});

it('returns the authenticated user on /me', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', $user->email);
});

it('rejects /me without a token', function () {
    $this->getJson('/api/v1/me')->assertUnauthorized();
});
