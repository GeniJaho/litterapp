<?php

use App\DTO\PhotoFilters;
use App\Models\Item;
use App\Models\Photo;
use App\Models\PhotoItem;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Storage::fake(config('filesystems.default'));
    config(['app.admin_emails' => ['admin@test.com']]);
});

test('a guest can not list photos through the API', function (): void {
    Photo::factory()->create();

    $this->getJson('/api/photos')->assertUnauthorized();
});

test('a user lists their photos with items and tags through the API', function (): void {
    $user = User::factory()->create();
    $photo = Photo::factory()->for($user)->create([
        'latitude' => 52.37,
        'longitude' => 4.89,
        'taken_at_local' => '2026-03-04 10:15:00',
    ]);
    $item = Item::factory()->create();
    $tag = Tag::factory()->create();
    $photoItem = PhotoItem::factory()->for($item)->for($photo)->create([
        'picked_up' => true,
        'recycled' => false,
        'deposit' => true,
        'quantity' => 2,
    ]);
    $photoItem->tags()->attach($tag);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/photos');

    $response->assertOk();
    $response->assertExactJson([
        'data' => [[
            'id' => $photo->id,
            'latitude' => 52.37,
            'longitude' => 4.89,
            'taken_at_local' => '2026-03-04 10:15:00',
            'created_at' => $photo->created_at->toIso8601String(),
            'photo_url' => $photo->full_path,
            'items' => [[
                'id' => $photoItem->id,
                'item_id' => $item->id,
                'name' => $item->name,
                'picked_up' => true,
                'recycled' => false,
                'deposit' => true,
                'quantity' => 2,
                'tags' => [[
                    'id' => $tag->id,
                    'type' => $tag->type->name,
                    'name' => $tag->name,
                ]],
            ]],
        ]],
        'path' => url('/api/photos'),
        'per_page' => 100,
        'next_cursor' => null,
        'next_page_url' => null,
        'prev_cursor' => null,
        'prev_page_url' => null,
    ]);
});

test('a user never gets the photos of other users through the API', function (string $filter): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $ownPhoto = Photo::factory()->for($user)->create();
    Photo::factory()->for($otherUser)->create();

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/photos?'.http_build_query(match ($filter) {
        'all users' => ['all_users' => 1],
        'user ids' => ['user_ids' => [$otherUser->id]],
        default => [],
    }));

    $response->assertOk();
    $response->assertJsonPath('data.*.id', [$ownPhoto->id]);
})->with(['no filter', 'all users', 'user ids']);

test('an admin lists only their own photos through the API by default', function (): void {
    $admin = User::factory()->create(['email' => 'admin@test.com']);
    $adminPhoto = Photo::factory()->for($admin)->create();
    Photo::factory()->create();

    Sanctum::actingAs($admin);

    $response = $this->getJson('/api/photos');

    $response->assertOk();
    $response->assertJsonPath('data.*.id', [$adminPhoto->id]);
});

test('an admin lists the photos of all users through the API', function (): void {
    $admin = User::factory()->create(['email' => 'admin@test.com']);
    $adminPhoto = Photo::factory()->for($admin)->create();
    $otherPhoto = Photo::factory()->create();

    Sanctum::actingAs($admin);

    $response = $this->getJson('/api/photos?all_users=1');

    $response->assertOk();
    $response->assertJsonPath('data.*.id', [$adminPhoto->id, $otherPhoto->id]);
});

test('an admin lists the photos of chosen users through the API', function (): void {
    $admin = User::factory()->create(['email' => 'admin@test.com']);
    Photo::factory()->for($admin)->create();
    $chosenPhoto = Photo::factory()->create();
    Photo::factory()->create();

    Sanctum::actingAs($admin);

    $response = $this->getJson('/api/photos?'.http_build_query(['user_ids' => [$chosenPhoto->user_id]]));

    $response->assertOk();
    $response->assertJsonPath('data.*.id', [$chosenPhoto->id]);
});

test('the API does not use the filters saved for the photos page', function (): void {
    $user = User::factory()->create();
    $user->settings->photo_filters = new PhotoFilters(is_tagged: true);
    $user->save();

    $untaggedPhoto = Photo::factory()->for($user)->create();

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/photos');

    $response->assertOk();
    $response->assertJsonPath('data.*.id', [$untaggedPhoto->id]);
});

test('photos are filtered by item and by the time they were taken through the API', function (): void {
    $user = User::factory()->create();
    $item = Item::factory()->create();
    $otherItem = Item::factory()->create();

    $matching = Photo::factory()->for($user)->create(['taken_at_local' => '2026-03-04 10:15:00']);
    PhotoItem::factory()->for($item)->for($matching)->create();

    $tooEarly = Photo::factory()->for($user)->create(['taken_at_local' => '2026-02-28 23:59:00']);
    PhotoItem::factory()->for($item)->for($tooEarly)->create();

    $tooLate = Photo::factory()->for($user)->create(['taken_at_local' => '2026-04-01 00:01:00']);
    PhotoItem::factory()->for($item)->for($tooLate)->create();

    $otherItemPhoto = Photo::factory()->for($user)->create(['taken_at_local' => '2026-03-04 10:15:00']);
    PhotoItem::factory()->for($otherItem)->for($otherItemPhoto)->create();

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/photos?'.http_build_query([
        'item_ids' => [$item->id],
        'taken_from_local' => '2026-03-01T00:00',
        'taken_until_local' => '2026-04-01T00:00',
    ]));

    $response->assertOk();
    $response->assertJsonPath('data.*.id', [$matching->id]);
});

test('photos are filtered by tag through the API', function (): void {
    $user = User::factory()->create();
    $tag = Tag::factory()->create();

    $tagged = Photo::factory()->for($user)->create();
    PhotoItem::factory()->for($tagged)->create()->tags()->attach($tag);

    $untagged = Photo::factory()->for($user)->create();
    PhotoItem::factory()->for($untagged)->create();

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/photos?'.http_build_query(['tag_ids' => [$tag->id]]));

    $response->assertOk();
    $response->assertJsonPath('data.*.id', [$tagged->id]);
});

test('photos are filtered by whether their items were picked up through the API', function (): void {
    $user = User::factory()->create();

    $pickedUp = Photo::factory()->for($user)->create();
    PhotoItem::factory()->for($pickedUp)->create(['picked_up' => true]);

    $leftBehind = Photo::factory()->for($user)->create();
    PhotoItem::factory()->for($leftBehind)->create(['picked_up' => false]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/photos?picked_up=1');

    $response->assertOk();
    $response->assertJsonPath('data.*.id', [$pickedUp->id]);
});

test('the API hands out photos in pages that follow each other by cursor', function (): void {
    $user = User::factory()->create();
    [$first, $second, $third] = Photo::factory()->for($user)->count(3)->create();

    Sanctum::actingAs($user);

    $firstPage = $this->getJson('/api/photos?per_page=2');

    $firstPage->assertOk();
    $firstPage->assertJsonPath('data.*.id', [$first->id, $second->id]);
    $firstPage->assertJsonPath('per_page', 2);

    $secondPage = $this->getJson('/api/photos?per_page=2&cursor='.$firstPage->json('next_cursor'));

    $secondPage->assertOk();
    $secondPage->assertJsonPath('data.*.id', [$third->id]);
    $secondPage->assertJsonPath('next_cursor', null);
});

test('the API refuses filters it can not use', function (array $query, string $field): void {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/photos?'.http_build_query($query))
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'page too large' => [['per_page' => 501], 'per_page'],
    'page too small' => [['per_page' => 0], 'per_page'],
    'unknown item' => [['item_ids' => [999]], 'item_ids.0'],
    'unknown tag' => [['tag_ids' => [999]], 'tag_ids.0'],
    'unknown user' => [['user_ids' => [999]], 'user_ids.0'],
    'date without time' => [['taken_from_local' => '2026-03-01'], 'taken_from_local'],
    'all users not a boolean' => [['all_users' => 'yes'], 'all_users'],
]);
