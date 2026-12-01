<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ApiRequest;

/** Refus d'une candidature ou d'un souvenir : le motif est facultatif mais recommandé. */
class RejectionRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('rejection_reason');
    }

    public function rules(): array
    {
        return ['rejection_reason' => ['nullable', 'string', 'max:1000']];
    }
}
