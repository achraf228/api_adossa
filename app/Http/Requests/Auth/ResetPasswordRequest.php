<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->lowercase('email');
    }

    public function rules(): array
    {
        return ['token' => ['required', 'string'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]];
    }
}
