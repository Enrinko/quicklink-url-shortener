<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Links\IndexLinksRequest;
use App\Http\Requests\Links\StoreLinkRequest;
use App\Http\Resources\LinkResource;
use App\Http\Resources\LinkStatsResource;
use App\Models\Link;
use App\Models\User;
use App\Services\LinkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class LinkController extends Controller
{
    public function __construct(private readonly LinkService $links) {}

    /**
     * The authenticated user's links, newest first.
     */
    public function index(IndexLinksRequest $request): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        $perPage = (int) ($request->validated('per_page') ?? 15);

        return LinkResource::collection(
            $user->links()->latest('id')->paginate($perPage)
        );
    }

    /**
     * Shorten a URL, optionally with an expiration moment.
     */
    public function store(StoreLinkRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $link = $this->links->create(
            $user,
            (string) $request->validated('original_url'),
            $request->date('expires_at'),
        );

        return LinkResource::make($link)
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Link $link): LinkResource
    {
        Gate::authorize('view', $link);

        return LinkResource::make($link);
    }

    /**
     * Visit statistics for a link (count + last visit).
     */
    public function stats(Link $link): LinkStatsResource
    {
        Gate::authorize('view', $link);

        return LinkStatsResource::make($link);
    }

    public function destroy(Link $link): Response
    {
        Gate::authorize('delete', $link);

        $this->links->delete($link);

        return response()->noContent();
    }
}
