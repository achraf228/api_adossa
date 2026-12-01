<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['current_password' => ['required', 'string'], 'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()]];
    }
}
