<?php

namespace App\Http\Requests;

class NewsletterTokenRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->lowercase('email');
    }

    public function rules(): array
    {
        return ['email' => ['required', 'email'], 'token' => ['required', 'string', 'max:100']];
    }
}
