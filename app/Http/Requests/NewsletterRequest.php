<?php

namespace App\Http\Requests;

class NewsletterRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->lowercase('email');
    }

    public function rules(): array
    {
        return ['email' => ['required', 'email:rfc', 'max:190']] + $this->honeypot();
    }
}
