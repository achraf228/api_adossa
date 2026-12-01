<?php

namespace App\Http\Requests\Admin;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveUserRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('name', 'phone');
        $this->lowercase('email');
    }

    public function rules(): array
    {
        if ($this->isMethod('post')) {
            return [
                'name' => ['required', 'string', 'min:3', 'max:120'],
                'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
                'phone' => ['nullable', 'string', 'regex:/^\+?[0-9\s().-]{8,18}$/'],
                'password' => ['required', Password::min(8)->letters()->numbers()],
                'role' => ['required', Rule::enum(Role::class)],
                'status' => ['nullable', Rule::enum(AccountStatus::class)],
            ];
        }

        return [
            'name' => ['sometimes', 'string', 'min:3', 'max:120'],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^\+?[0-9\s().-]{8,18}$/'],
            'role' => ['sometimes', Rule::enum(Role::class)],
            'status' => ['sometimes', Rule::enum(AccountStatus::class)],
        ];
    }
}
