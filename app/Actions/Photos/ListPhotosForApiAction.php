<?php

declare(strict_types=1);

namespace App\Actions\Photos;

use App\DTO\PhotoApiData;
use App\DTO\PhotoFilters;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\CursorPaginator;

class ListPhotosForApiAction
{
    /**
     * @return CursorPaginator<int, PhotoApiData>
     */
    public function run(User $user, PhotoFilters $filters, int $perPage): CursorPaginator
    {
        return Photo::query()
            ->forUser($user, $filters)
            ->filter($filters)
            ->with(['photoItems' => fn (Builder $q) => $q
                ->with('item:id,name')
                ->with('tags:id,tag_type_id,name')
                ->with('tags.type:id,name'),
            ])
            ->orderBy('id')
            ->cursorPaginate($perPage)
            ->withQueryString()
            ->through(fn (Photo $photo): PhotoApiData => PhotoApiData::fromModel($photo));
    }
}
