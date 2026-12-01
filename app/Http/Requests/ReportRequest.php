<?php

namespace App\Http\Requests;

use App\Enums\ReportReason;
use Illuminate\Validation\Rule;

class ReportRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize('details');
    }

    public function rules(): array
    {
        return ['reason' => ['required', Rule::enum(ReportReason::class)], 'details' => ['nullable', 'string', 'max:1000']];
    }
}
