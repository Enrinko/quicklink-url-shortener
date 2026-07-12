<?php

use App\Models\User;

it('logs in with valid credentials and returns a token', function () {
    $user = User::factory()->create([
        'email' => 'bob@example.com',
        'password' => 'correct-horse-1',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => 'bob@example.com',
        'password' => 'correct-horse-1',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']])
        ->assertJsonPath('user.id', $user->id);

    expect($user->tokens()->count())->toBe(1);
});

it('rejects login with a wrong password', function () {
    User::factory()->create(['email' => 'bob@example.com', 'password' => 'correct-horse-1']);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'bob@example.com',
        'password' => 'wrong-password',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('rejects login for an unknown email', function () {
    $this->postJson('/api/v1/auth/login', [
        'email' => 'ghost@example.com',
        'password' => 'whatever-123',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

it('rejects login with malformed payload', function () {
    $this->postJson('/api/v1/auth/login', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});

it('throttles repeated login attempts', function () {
    User::factory()->create(['email' => 'bob@example.com', 'password' => 'correct-horse-1']);

    foreach (range(1, 10) as $i) {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'bob@example.com',
            'password' => 'wrong-password',
        ]);
    }

    $this->postJson('/api/v1/auth/login', [
        'email' => 'bob@example.com',
        'password' => 'wrong-password',
    ])->assertTooManyRequests();
});
