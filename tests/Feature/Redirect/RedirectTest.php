<?php

use App\Jobs\RecordLinkVisit;
use App\Models\Link;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

it('redirects to the original url', function () {
    $link = Link::factory()->create([
        'original_url' => 'https://example.com/landing?utm=test',
    ]);

    $this->get("/r/{$link->code}")
        ->assertStatus(302)
        ->assertRedirect('https://example.com/landing?utm=test');
});

it('returns 404 for an unknown code', function () {
    $this->get('/r/nOSuchC0de')->assertNotFound();
});

it('returns 410 gone for an expired link', function () {
    $link = Link::factory()->expired()->create();

    $this->get("/r/{$link->code}")->assertGone();
});

it('redirects when the expiration is still in the future', function () {
    $link = Link::factory()->expiringAt(now()->addHour())->create();

    $this->get("/r/{$link->code}")->assertStatus(302);
});

it('dispatches a visit recording job on redirect', function () {
    Queue::fake();

    $link = Link::factory()->create();

    $this->get("/r/{$link->code}")->assertStatus(302);

    Queue::assertPushed(RecordLinkVisit::class, fn (RecordLinkVisit $job): bool => $job->linkId === $link->id);
});

it('does not record a visit for an expired link', function () {
    Queue::fake();

    $link = Link::factory()->expired()->create();

    $this->get("/r/{$link->code}")->assertGone();

    Queue::assertNothingPushed();
});

it('increments clicks and updates last visit through the queued job', function () {
    $link = Link::factory()->create();

    // QUEUE_CONNECTION=sync in tests: the job runs inline with the request.
    $this->get("/r/{$link->code}")->assertStatus(302);
    $this->get("/r/{$link->code}")->assertStatus(302);

    $link->refresh();

    expect($link->clicks_count)->toBe(2)
        ->and($link->last_visited_at)->not->toBeNull();
});

it('keeps the newest last_visited_at when jobs arrive out of order', function () {
    $link = Link::factory()->create();

    $newer = now()->toImmutable();
    $older = $newer->subMinutes(5);

    (new RecordLinkVisit($link->id, $newer))->handle();
    (new RecordLinkVisit($link->id, $older))->handle();

    expect($link->refresh()->last_visited_at?->timestamp)->toBe($newer->timestamp)
        ->and($link->clicks_count)->toBe(2);
});

it('serves the second redirect from cache without touching the database', function () {
    Queue::fake();

    $link = Link::factory()->create();

    $this->get("/r/{$link->code}")->assertStatus(302); // warms the cache

    DB::enableQueryLog();
    $this->get("/r/{$link->code}")->assertStatus(302);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($queries)->toBeEmpty();
});

it('stops redirecting immediately after the link is deleted', function () {
    Queue::fake();

    $user = User::factory()->create();
    $link = Link::factory()->for($user)->create();

    $this->get("/r/{$link->code}")->assertStatus(302); // warms the cache

    Sanctum::actingAs($user);
    $this->deleteJson("/api/v1/links/{$link->id}")->assertNoContent();

    $this->get("/r/{$link->code}")->assertNotFound();
});
