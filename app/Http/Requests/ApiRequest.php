<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Base commune : autorisation par défaut ouverte (les droits sont gérés par middleware/policies) + nettoyage de texte. */
abstract class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Supprime balises HTML et espaces superflus des champs texte indiqués. */
    protected function sanitize(string ...$keys): void
    {
        $clean = [];
        foreach ($keys as $key) {
            if ($this->has($key) && is_string($this->input($key))) {
                $clean[$key] = trim(strip_tags($this->input($key)));
            }
        }
        $this->merge($clean);
    }

    protected function lowercase(string $key): void
    {
        if (is_string($this->input($key))) {
            $this->merge([$key => mb_strtolower(trim($this->input($key)))]);
        }
    }

    /** Champ « piège » invisible pour le formulaire : un robot le remplit, un humain non. */
    protected function honeypot(): array
    {
        return ['website' => ['prohibited']];
    }
}
