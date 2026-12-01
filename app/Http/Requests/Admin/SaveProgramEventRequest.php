<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ApiRequest;

class SaveProgramEventRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('title', 'description', 'location');
    }

    public function rules(): array
    {
        $p = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'title' => [$p, 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:3000'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'ends_at' => ['nullable', 'date_format:H:i', 'after:starts_at'],
            'location' => ['nullable', 'string', 'max:190'],
            'position' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
