<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiRequest;

class UpdateProfileRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('name', 'phone');
    }

    /** Seuls name et phone sont modifiables ici : ni rôle, ni statut, ni e-mail. */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'min:3', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^\+?[0-9\s().-]{8,18}$/'],
        ];
    }
}
