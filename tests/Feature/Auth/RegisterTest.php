<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('registers a user and returns an api token', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'password' => 'super-secret-1',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']])
        ->assertJsonPath('user.email', 'alice@example.com');

    $user = User::query()->where('email', 'alice@example.com')->firstOrFail();
    expect(Hash::check('super-secret-1', $user->password))->toBeTrue();
});

it('rejects registration with missing fields', function () {
    $this->postJson('/api/v1/auth/register', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

it('rejects registration with an invalid email', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Alice',
        'email' => 'not-an-email',
        'password' => 'super-secret-1',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('rejects registration with a duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/v1/auth/register', [
        'name' => 'Alice',
        'email' => 'taken@example.com',
        'password' => 'super-secret-1',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('rejects registration with a too short password', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'password' => 'short',
    ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
});

it('does not return the password hash in the response', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'password' => 'super-secret-1',
    ])->assertCreated()->assertJsonMissingPath('user.password');
});
