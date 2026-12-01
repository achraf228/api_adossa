<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

/** Erreur métier maîtrisée : renvoyée telle quelle au client avec le bon code HTTP. */
class ApiException extends Exception
{
    public function __construct(string $message, private readonly int $status = 422, private readonly array $errors = [])
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        $body = ['success' => false, 'message' => $this->getMessage()];
        if ($this->errors) {
            $body['errors'] = $this->errors;
        }

        return response()->json($body, $this->status);
    }
}
