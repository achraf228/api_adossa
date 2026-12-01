<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublicationStatus;
use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rule;

class SaveAnnouncementRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('title', 'description');
    }

    public function rules(): array
    {
        return [
            'title' => [$this->isMethod('post') ? 'required' : 'sometimes', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:5000'],
            'edition_id' => ['nullable', 'integer', 'exists:editions,id'],
            'status' => ['nullable', Rule::enum(PublicationStatus::class)],
            'document' => ['nullable', 'file', 'max:'.config('adossa.uploads.document.max_kb')],
        ];
    }
}
