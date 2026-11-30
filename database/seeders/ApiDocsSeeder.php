<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Item;
use App\Models\Photo;
use App\Models\PhotoItem;
use App\Models\PhotoSuggestion;
use App\Models\Tag;
use App\Models\TagShortcut;
use App\Models\TagShortcutItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class ApiDocsSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([ItemSeeder::class, TagSeeder::class]);

        $itemIds = Item::query()->pluck('id')->all();
        $tagIds = Tag::query()->pluck('id')->all();

        $user = User::factory()->create();

        $photos = Photo::factory()
            ->for($user)
            ->count(3)
            ->state(fn (): array => [
                'path' => 'photos/'.fake()->regexify('[A-Za-z0-9]{40}').'.jpg',
                'latitude' => fake()->latitude(),
                'longitude' => fake()->longitude(),
                'taken_at_local' => now()->subMinutes(fake()->numberBetween(60, 129600))->toDateTimeString(),
            ])
            ->create();

        foreach ($photos as $photo) {
            PhotoItem::factory()
                ->for($photo)
                ->count(2)
                ->state(fn (): array => [
                    'item_id' => fake()->randomElement($itemIds),
                    'picked_up' => fake()->boolean(),
                    'recycled' => fake()->boolean(),
                    'deposit' => fake()->boolean(),
                    'quantity' => fake()->numberBetween(1, 5),
                ])
                ->create()
                ->each(fn (PhotoItem $photoItem) => $photoItem->tags()->attach(fake()->randomElements($tagIds, 2)));

            PhotoSuggestion::factory()->for($photo)->create([
                'item_id' => fake()->randomElement($itemIds),
            ]);
        }

        TagShortcutItem::factory()
            ->for(TagShortcut::factory()->for($user))
            ->create([
                'item_id' => fake()->randomElement($itemIds),
                'picked_up' => true,
                'quantity' => fake()->numberBetween(1, 5),
            ])
            ->tags()
            ->attach(fake()->randomElements($tagIds, 2));
    }
}
