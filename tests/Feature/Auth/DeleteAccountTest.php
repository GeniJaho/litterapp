<?php

use App\Models\Photo;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Jetstream\Features;

test('user accounts can be deleted', function (): void {
    $this->actingAs($user = User::factory()->create());

    $response = $this->delete('/user', [
        'password' => 'password',
    ]);

    expect($user->fresh())->toBeNull();
})->skip(fn (): bool => ! Features::hasAccountDeletionFeatures(), 'Account deletion is not enabled.');

test('correct password must be provided before account can be deleted', function (): void {
    $this->actingAs($user = User::factory()->create());

    $response = $this->delete('/user', [
        'password' => 'wrong-password',
    ]);

    expect($user->fresh())->not->toBeNull();
})->skip(fn (): bool => ! Features::hasAccountDeletionFeatures(), 'Account deletion is not enabled.');

test('deleting an account deletes the photo files of that user only', function (): void {
    Storage::fake(config('filesystems.default'));
    $this->actingAs($user = User::factory()->create());
    Photo::factory()->for($user)->create(['path' => 'photos/1.jpg']);
    Photo::factory()->for($user)->create(['path' => 'photos/2.jpg']);
    Photo::factory()->create(['path' => 'photos/3.jpg']);
    Storage::put('photos/1.jpg', 'test');
    Storage::put('photos/2.jpg', 'test');
    Storage::put('photos/3.jpg', 'test');

    $this->delete('/user', [
        'password' => 'password',
    ]);

    expect($user->fresh())->toBeNull();
    Storage::assertMissing(['photos/1.jpg', 'photos/2.jpg']);
    Storage::assertExists('photos/3.jpg');
})->skip(fn (): bool => ! Features::hasAccountDeletionFeatures(), 'Account deletion is not enabled.');
