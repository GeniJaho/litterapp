<?php

namespace App\Actions\Jetstream;

use App\Jobs\DeletePhotoFiles;
use App\Models\Photo;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\Contracts\DeletesTeams;
use Laravel\Jetstream\Contracts\DeletesUsers;

class DeleteUser implements DeletesUsers
{
    /**
     * Create a new action instance.
     */
    public function __construct(
        protected DeletesTeams $deletesTeams,
    ) {}

    /**
     * Delete the given user.
     */
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $this->deletePhotoFiles($user);
            $this->deleteTeams($user);
            $user->deleteProfilePhoto();
            $user->tokens()->delete();
            $user->delete();
        });
    }

    protected function deletePhotoFiles(User $user): void
    {
        $user->photos()->select(['id', 'path'])->chunkById(500, function (Collection $photos): void {
            DeletePhotoFiles::dispatch($photos->map(fn (Photo $photo): string => $photo->path)->all())->afterCommit();
        });
    }

    /**
     * Delete the teams and team associations attached to the user.
     */
    protected function deleteTeams(User $user): void
    {
        $user->teams()->detach();

        $user->ownedTeams()->get()->ensure(Team::class)->each(fn (Team $team) => $this->deletesTeams->delete($team));
    }
}
