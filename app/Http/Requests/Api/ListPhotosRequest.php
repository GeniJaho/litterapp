<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\DTO\PhotoFilters;
use Illuminate\Foundation\Http\FormRequest;

class ListPhotosRequest extends FormRequest
{
    public const int DEFAULT_PER_PAGE = 100;

    public const int MAX_PER_PAGE = 500;

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'item_ids' => ['nullable', 'array'],
            'item_ids.*' => ['integer', 'exists:items,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'all_users' => ['nullable', 'boolean'],
            'uploaded_from' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'uploaded_until' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'taken_from_local' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'taken_until_local' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'is_tagged' => ['nullable', 'boolean'],
            'has_gps' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'cursor' => ['nullable', 'string'],
        ];
    }

    public function filters(): PhotoFilters
    {
        /** @var list<int|string> $itemIds */
        $itemIds = $this->validated('item_ids') ?? [];
        /** @var list<int|string> $tagIds */
        $tagIds = $this->validated('tag_ids') ?? [];
        /** @var list<int|string> $userIds */
        $userIds = $this->validated('user_ids') ?? [];

        return new PhotoFilters(
            item_ids: $itemIds,
            tag_ids: $tagIds,
            user_ids: $userIds,
            all_users: $this->boolean('all_users'),
            uploaded_from: $this->nullableString('uploaded_from'),
            uploaded_until: $this->nullableString('uploaded_until'),
            taken_from_local: $this->nullableString('taken_from_local'),
            taken_until_local: $this->nullableString('taken_until_local'),
            is_tagged: $this->nullableBoolean('is_tagged'),
            has_gps: $this->nullableBoolean('has_gps'),
        );
    }

    public function perPage(): int
    {
        return $this->integer('per_page', self::DEFAULT_PER_PAGE);
    }

    private function nullableString(string $key): ?string
    {
        return $this->filled($key) ? $this->string($key)->value() : null;
    }

    private function nullableBoolean(string $key): ?bool
    {
        return $this->filled($key) ? $this->boolean($key) : null;
    }
}
