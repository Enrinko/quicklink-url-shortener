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

it('does not let the spa catch-all shadow redirects', function () {
    $this->get('/r/unknown1')->assertNotFound();
});
