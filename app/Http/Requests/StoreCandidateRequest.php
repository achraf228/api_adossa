<?php

namespace App\Http\Requests;

class StoreCandidateRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('full_name', 'city', 'neighborhood', 'phone');
    }

    /** Aucune règle d'éligibilité (âge, résidence…) n'est imposée : elles seront définies par le comité. */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:5', 'max:150', "regex:/^[\\pL][\\pL\\s'’.-]+$/u"],
            'birth_date' => ['required', 'date', 'before:today', 'after:1920-01-01'],
            'city' => ['required', 'string', 'min:2', 'max:120'],
            'neighborhood' => ['nullable', 'string', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9\s().-]{8,18}$/'],
            'photo' => ['required', 'file', 'max:'.config('adossa.uploads.image.max_kb')],
            'public_display_consent' => ['nullable', 'boolean'],
        ] + $this->honeypot();
    }
}
