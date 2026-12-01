<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Validator;

class UpdateSettingsRequest extends ApiRequest
{
    public function rules(): array
    {
        $rules = ['settings' => ['required', 'array', 'min:1']];
        foreach (config('adossa.settings') as $key => $def) {
            $rules["settings.$key"] = ['nullable', ...match ($def['type']) {
                'boolean' => ['boolean'],
                'integer' => ['integer', 'min:1'],
                'date' => ['date'],
                'email' => ['email', 'max:190'],
                'url' => ['url', 'max:255'],
                'text' => ['string', 'max:10000'],
                default => ['string', 'max:255'],
            }];
        }

        return $rules;
    }

    /** Seules les clés du registre sont acceptées : on ne stocke pas de paramètres arbitraires. */
    public function after(): array
    {
        return [function (Validator $v) {
            foreach (array_diff(array_keys((array) $this->input('settings', [])), array_keys(config('adossa.settings'))) as $unknown) {
                $v->errors()->add("settings.$unknown", 'Ce paramètre n’existe pas.');
            }
        }];
    }
}
