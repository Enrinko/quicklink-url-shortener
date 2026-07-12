<?php

use App\Services\ShortCodeGenerator;

it('generates codes of the configured length', function () {
    $generator = new ShortCodeGenerator(7);

    expect(mb_strlen($generator->generate()))->toBe(7);
});

it('generates codes from the base62 alphabet only', function () {
    $generator = new ShortCodeGenerator(32);

    expect($generator->generate())->toMatch('/^[0-9A-Za-z]{32}$/');
});

it('generates different codes on consecutive calls', function () {
    $generator = new ShortCodeGenerator(16);

    expect($generator->generate())->not->toBe($generator->generate());
});
