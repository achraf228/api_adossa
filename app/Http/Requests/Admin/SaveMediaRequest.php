<?php

namespace App\Http\Requests\Admin;

use App\Enums\MediaCategory;
use App\Enums\PublicationStatus;
use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rule;

class SaveMediaRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('title', 'description');
    }

    public function rules(): array
    {
        $create = $this->isMethod('post');

        return [
            'title' => [$create ? 'required' : 'sometimes', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:3000'],
            'edition_id' => ['nullable', 'integer', 'exists:editions,id'],
            'category' => ['nullable', Rule::enum(MediaCategory::class)],
            'year' => ['nullable', 'integer', 'between:1950,2100'],
            'is_featured' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::enum(PublicationStatus::class)],
            'file' => [$create ? 'required' : 'nullable', 'file', 'max:'.config('adossa.uploads.video.max_kb')],
            'thumbnail' => ['nullable', 'file', 'max:'.config('adossa.uploads.image.max_kb')],
        ];
    }
}
