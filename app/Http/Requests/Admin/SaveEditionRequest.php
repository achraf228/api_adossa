<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rule;

class SaveEditionRequest extends ApiRequest
{
    protected function prepareForValidation(): void
    {
        $this->sanitize(
            'title',
            'theme',
            'description',
            'venue',
            'access_transport',
            'accommodation',
            'organization',
            'contact',
        );
    }

    public function rules(): array
    {
        $edition = $this->route('edition');
        $id = is_object($edition) ? $edition->id : $edition;
        $p = $id ? 'sometimes' : 'required';

        return [
            'year' => [$p, 'integer', 'between:2000,2100', Rule::unique('editions', 'year')->ignore($id)],
            'title' => [$p, 'string', 'max:190'],
            'theme' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'venue' => ['nullable', 'string', 'max:5000'],
            'access_transport' => ['nullable', 'string', 'max:5000'],
            'accommodation' => ['nullable', 'string', 'max:5000'],
            'organization' => ['nullable', 'string', 'max:5000'],
            'contact' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'official_poster' => ['nullable', 'file', 'max:'.config('adossa.uploads.document.max_kb')],
            'official_announcement_file' => ['nullable', 'file', 'mimes:pdf', 'max:'.config('adossa.uploads.document.max_kb')],
            'program_days' => ['sometimes', 'array', 'max:31'],
            'program_days.*.id' => ['nullable', 'integer'],
            'program_days.*.title' => ['required', 'string', 'max:190'],
            'program_days.*.description' => ['nullable', 'string', 'max:3000'],
            'program_days.*.event_date' => ['nullable', 'date'],
        ];
    }
}
