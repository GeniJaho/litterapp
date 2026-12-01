<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Photos\ListPhotosForApiAction;
use App\DTO\PhotoFilters;
use App\Http\Requests\Api\ListPhotosRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class ListPhotosController
{
    /**
     * List photos with their items and tags, for reading by another system.
     *
     * A token reads its own user's photos. An admin's token can also read other
     * users' photos with `all_users` or `user_ids`, as on the "My photos" page.
     * The answer holds no user names, e-mail addresses or user ids.
     */
    public function __invoke(ListPhotosRequest $request, PhotoFilters $filters, ListPhotosForApiAction $action): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json($action->run($user, $filters, $request->perPage()));
    }
}
