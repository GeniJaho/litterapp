<?php

namespace App\Models;

use App\DTO\PhotoFilters;
use Carbon\Carbon;
use Database\Factories\PhotoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

/**
 * @property int<0, max> $id
 * @property Collection<int, Item> $items
 * @property Collection<int, PhotoItem> $photoItems
 * @property Collection<int, PhotoSuggestion> $photoSuggestions
 * @property ?PhotoDetail $details
 * @property ?int $size_kb
 * @property ?string $share_token
 * @property ?Carbon $share_expires_at
 * @property int $share_view_count
 * @property-read string $full_path
 */
class Photo extends Model
{
    /** @use HasFactory<PhotoFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'size_kb' => 'integer',
            'share_expires_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsToMany<Item, $this>
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'photo_items')
            ->withPivot(['id', 'picked_up', 'recycled', 'deposit', 'quantity'])
            ->using(PhotoItem::class)
            ->withTimestamps();
    }

    /**
     * @return HasMany<PhotoItem, $this>
     */
    public function photoItems(): HasMany
    {
        return $this->hasMany(PhotoItem::class);
    }

    /**
     * @return HasMany<PhotoSuggestion, $this>
     */
    public function photoSuggestions(): HasMany
    {
        return $this->hasMany(PhotoSuggestion::class);
    }

    /**
     * @return HasOne<PhotoDetail, $this>
     */
    public function details(): HasOne
    {
        return $this->hasOne(PhotoDetail::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullPath(): Attribute
    {
        return Attribute::get(fn (): string => Storage::url($this->path));
    }

    /**
     * @param  Builder<Photo>  $query
     */
    protected function scopeForUser(Builder $query, User $user, ?PhotoFilters $filters = null): void
    {
        $filters ??= $user->settings->photo_filters;
        $userIds = $filters->user_ids ?? [];
        $allUsers = $filters !== null && $filters->all_users;

        if ($user->is_admin && $allUsers) {
            return;
        }

        if ($user->is_admin && $userIds !== []) {
            $query->whereIn('user_id', $userIds);

            return;
        }

        $query->where('user_id', $user->id);
    }

    /**
     * @param  Builder<Photo>  $query
     */
    protected function scopeFilter(Builder $query, ?PhotoFilters $filters): void
    {
        if (! $filters instanceof PhotoFilters) {
            return;
        }

        $brandTypeId = TagType::query()->where('slug', 'brand')->value('id');
        $materialTypeId = TagType::query()->where('slug', 'material')->value('id');
        $contentTypeId = TagType::query()->where('slug', 'content')->value('id');

        $photoItemProperties = array_filter([
            'picked_up' => $filters->picked_up,
            'recycled' => $filters->recycled,
            'deposit' => $filters->deposit,
        ], fn (?bool $value): bool => $value !== null);

        $query
            ->when($filters->item_ids !== [], fn (Builder $query) => $query
                ->whereHas('photoItems', fn (Builder $query) => $query
                    ->whereIn('item_id', $filters->item_ids)
                )
            )
            ->when($filters->tag_ids !== [], fn (Builder $query) => $query
                ->whereHas('photoItems', fn (Builder $query) => $query
                    ->join('photo_item_tag', 'photo_items.id', '=', 'photo_item_tag.photo_item_id')
                    ->whereIn('photo_item_tag.tag_id', $filters->tag_ids)
                )
            )
            ->when($filters->uploaded_from, fn (Builder $query) => $query->where('created_at', '>=', Carbon::parse($filters->uploaded_from)->toDateTimeString()))
            ->when($filters->uploaded_until, fn (Builder $query) => $query->where('created_at', '<=', Carbon::parse($filters->uploaded_until)->toDateTimeString()))
            ->when($filters->taken_from_local, fn (Builder $query) => $query->where('taken_at_local', '>=', Carbon::parse($filters->taken_from_local)->toDateTimeString()))
            ->when($filters->taken_until_local, fn (Builder $query) => $query->where('taken_at_local', '<=', Carbon::parse($filters->taken_until_local)->toDateTimeString()))
            ->when($filters->has_gps === true, fn (Builder $query) => $query->whereNotNull('latitude')->whereNotNull('longitude'))
            ->when($filters->has_gps === false, fn (Builder $query) => $query->where(fn (Builder $query) => $query->whereNull('latitude')->orWhereNull('longitude')))
            ->when($filters->is_tagged === true, fn (Builder $query) => $query->whereHas('photoItems'))
            ->when($filters->is_tagged === false, fn (Builder $query) => $query->whereDoesntHave('photoItems'))
            ->when($filters->has_item_suggestions === true, fn (Builder $query) => $query->whereHas('photoSuggestions', fn (Builder $query) => $query
                ->whereNull('is_accepted')
                ->whereNotNull('predictions')
                ->where('item_score', '>=', 30)))
            ->when($filters->has_item_suggestions === false, fn (Builder $query) => $query->whereDoesntHave('photoSuggestions', fn (Builder $query) => $query
                ->whereNull('is_accepted')
                ->whereNotNull('predictions')
                ->where('item_score', '>=', 30)))
            ->when($filters->has_brand === true && $brandTypeId, fn (Builder $query) => $query->whereHas('photoItems.tags', fn (Builder $query) => $query->where('tag_type_id', $brandTypeId)))
            ->when($filters->has_brand === false && $brandTypeId, fn (Builder $query) => $query->whereDoesntHave('photoItems.tags', fn (Builder $query) => $query->where('tag_type_id', $brandTypeId)))
            ->when($filters->has_material === true && $materialTypeId, fn (Builder $query) => $query->whereHas('photoItems.tags', fn (Builder $query) => $query->where('tag_type_id', $materialTypeId)))
            ->when($filters->has_material === false && $materialTypeId, fn (Builder $query) => $query->whereDoesntHave('photoItems.tags', fn (Builder $query) => $query->where('tag_type_id', $materialTypeId)))
            ->when($filters->has_content === true && $contentTypeId, fn (Builder $query) => $query->whereHas('photoItems.tags', fn (Builder $query) => $query->where('tag_type_id', $contentTypeId)))
            ->when($filters->has_content === false && $contentTypeId, fn (Builder $query) => $query->whereDoesntHave('photoItems.tags', fn (Builder $query) => $query->where('tag_type_id', $contentTypeId)))
            ->when($photoItemProperties !== [], fn (Builder $query) => $query->whereHas('photoItems', fn (Builder $query) => $query->where($photoItemProperties)));
    }
}
