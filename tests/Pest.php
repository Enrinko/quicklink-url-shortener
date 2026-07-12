<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the framework and hit the real PostgreSQL test
| database (quicklink_test), refreshed between tests. Unit tests stay
| framework-free unless they opt in explicitly.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        // PHP tests never depend on the built Vite bundle.
        $this->withoutVite();
    })
    ->in('Feature');
