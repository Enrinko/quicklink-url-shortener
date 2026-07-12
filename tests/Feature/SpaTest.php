<?php

it('serves the spa shell on the root url', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('id="app"', false);
});

it('serves the spa shell on client-side routes', function (string $route) {
    $this->get($route)
        ->assertOk()
        ->assertSee('id="app"', false);
})->with(['/login', '/register']);

it('does not let the spa catch-all shadow the api', function () {
    $this->getJson('/api/v1/links')->assertUnauthorized();
});

it('returns json 401 for api guests even without an accept header', function () {
    // A plain curl without Accept: application/json must get a JSON 401,
    // not a broken guest redirect to a non-existent named login route.
    $this->get('/api/v1/links')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

it('does not let the spa catch-all shadow redirects', function () {
    $this->get('/r/unknown1')->assertNotFound();
});
