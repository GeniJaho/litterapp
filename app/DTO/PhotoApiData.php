<?php

namespace App\DTO;

use App\Models\Photo;
use App\Models\PhotoItem;
use App\Models\Tag;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;

/** @phpstan-consistent-constructor */
class PhotoApiData extends Data
{
    /**
     * @param  Collection<int, array<string, mixed>>  $items
     */
    public function __construct(
        public int $id,
        public ?float $latitude,
        public ?float $longitude,
        public ?string $taken_at_local,
        public ?string $created_at,
        public string $photo_url,
        public Collection $items,
    ) {}

    public static function fromModel(Photo $photo): static
    {
        return new static(
            id: $photo->id,
            latitude: $photo->latitude,
            longitude: $photo->longitude,
            taken_at_local: $photo->taken_at_local,
            created_at: $photo->created_at?->toIso8601String(),
            photo_url: $photo->full_path,
            /** @phpstan-ignore-next-line argument.type */
            items: $photo->photoItems->map(fn (PhotoItem $photoItem): array => [
                'id' => $photoItem->id,
                'item_id' => $photoItem->item_id,
                'name' => $photoItem->item?->name,
                'picked_up' => $photoItem->picked_up,
                'recycled' => $photoItem->recycled,
                'deposit' => $photoItem->deposit,
                'quantity' => $photoItem->quantity,
                'tags' => $photoItem->tags->map(fn (Tag $tag): array => [
                    'id' => $tag->id,
                    'type' => $tag->type->name,
                    'name' => $tag->name,
                ])->all(),
            ]),
        );
    }
}
