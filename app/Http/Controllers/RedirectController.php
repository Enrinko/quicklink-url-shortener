<?php

namespace App\Http\Controllers;

use App\Jobs\RecordLinkVisit;
use App\Services\LinkResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class RedirectController extends Controller
{
    public function __invoke(string $code, LinkResolver $resolver): RedirectResponse
    {
        $resolved = $resolver->resolve($code);

        abort_if($resolved === null, Response::HTTP_NOT_FOUND);
        abort_if($resolved->isExpired(), Response::HTTP_GONE);

        RecordLinkVisit::dispatch($resolved->id, now()->toImmutable());

        return redirect()->away($resolved->originalUrl);
    }
}
