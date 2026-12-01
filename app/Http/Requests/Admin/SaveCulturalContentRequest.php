<?php

namespace App\Http\Requests\Admin;

use App\Enums\ContentCategory;
use App\Http\Requests\ApiRequest;
use Illuminate\Validation\Rule;

class SaveCulturalContentRequest extends ApiRequest
{
    /** Le contenu est du texte brut / Markdown : toute balise HTML est supprimée (le frontend le rend de façon sûre). */
    protected function prepareForValidation(): void
    {
        $this->sanitize('title', 'excerpt', 'content');
    }

    public function rules(): array
    {
        $p = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'title' => [$p, 'string', 'max:200'],
            'category' => [$p, Rule::enum(ContentCategory::class)],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string', 'max:100000'],
            'cover_image' => ['nullable', 'file', 'max:'.config('adossa.uploads.image.max_kb')],
        ];
    }
}
