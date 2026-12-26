<?php

namespace App\Http\Requests\Photos;

use App\Actions\Photos\ExtractsExifFromPhoto;
use App\Models\PhotoDetail;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StorePhotosRequest extends FormRequest
{
    protected $stopOnFirstFailure = true;

    /**
     * @var array<string, mixed>
     */
    private array $exifData = [];

    private string $contentHash = '';

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<int, string>|string>
     */
    public function rules(): array
    {
        return [
            'photo' => [
                'required',
                'mimes:jpg,jpeg,png,webp,heic,heif',
                'max:20480',
                // for extra security https://securinglaravel.com/p/laravel-security-file-upload-vulnerability/comment/3666187
                'dimensions:min_width=1,min_height=1',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.dimensions' => 'Use a JPG, PNG or WebP photo',
        ];
    }

    /**
     * FilePond posts a metadata string under the same name as the file,
     * and Laravel 13 lets regular input take precedence over files.
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return [...$this->all(), ...$this->allFiles()];
    }

    /**
     * @return array<int, callable>
     */
    public function after(#[CurrentUser] User $user): array
    {
        return [
            function (Validator $validator) use ($user): void {
                $photo = $this->file('photo');

                if ($validator->errors()->isNotEmpty() || ! $photo instanceof UploadedFile) {
                    return;
                }

                $this->exifData = app(ExtractsExifFromPhoto::class)->run($photo);

                $contentHash = hash_file('sha256', $photo->getPathname());

                if ($contentHash === false) {
                    $validator->errors()->add('photo', 'The photo could not be processed.');

                    return;
                }

                $this->contentHash = $contentHash;

                if ($this->photoExists($user)) {
                    $validator->errors()->add('photo', 'You have already uploaded this photo!');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getExifData(): array
    {
        return $this->exifData;
    }

    public function getContentHash(): string
    {
        return $this->contentHash;
    }

    private function photoExists(User $user): bool
    {
        return PhotoDetail::query()
            ->where('user_id', $user->id)
            ->where('content_hash', $this->contentHash)
            ->exists();
    }
}
