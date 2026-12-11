<?php

declare(strict_types=1);

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class DeletePhotoFiles implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, string>  $paths
     */
    public function __construct(public readonly array $paths) {}

    public function handle(): void
    {
        Storage::delete($this->paths);
    }
}
