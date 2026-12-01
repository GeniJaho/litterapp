<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Photos\ListPhotosForApiAction;
use App\DTO\PhotoFilters;
use App\Http\Requests\Api\ListPhotosRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

class ListPhotosController
{
    public function __invoke(
        ListPhotosRequest $request,
        PhotoFilters $filters,
        ListPhotosForApiAction $action,
        #[CurrentUser] User $user,
    ): JsonResponse {
        return response()->json($action->run($user, $filters, $request->perPage()));
    }
}
