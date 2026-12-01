<?php

namespace App\Http\Requests;

class SaveDiscussionRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('title', 'content');
    }

    public function rules(): array
    {
        $p = $this->isMethod('post') ? 'required' : 'sometimes';

        return ['title' => [$p, 'string', 'min:5', 'max:200'], 'content' => [$p, 'string', 'min:10', 'max:5000']];
    }
}
