<?php

namespace App\Http\Requests;

class ContactRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('name', 'subject', 'message');
        $this->lowercase('email');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'subject' => ['required', 'string', 'min:3', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ] + $this->honeypot();
    }
}
