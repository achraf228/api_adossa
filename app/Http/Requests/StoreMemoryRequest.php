<?php

namespace App\Http\Requests;

class StoreMemoryRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('title', 'content');
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'content' => ['nullable', 'required_without:photo', 'string', 'max:3000'],
            'photo' => ['nullable', 'file', 'max:'.config('adossa.uploads.image.max_kb')],
        ];
    }
}
