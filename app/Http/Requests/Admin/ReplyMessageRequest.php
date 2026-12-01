<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ApiRequest;

class ReplyMessageRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('body');
    }

    public function rules(): array
    {
        return ['body' => ['required', 'string', 'min:5', 'max:5000']];
    }
}
