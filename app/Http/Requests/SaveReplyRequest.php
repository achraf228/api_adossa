<?php

namespace App\Http\Requests;

class SaveReplyRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('content');
    }

    public function rules(): array
    {
        return ['content' => ['required', 'string', 'min:2', 'max:3000']];
    }
}
