<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Convertit toutes les erreurs de l'API en JSON homogène.
 * NB : à ce stade, Laravel a déjà converti ModelNotFound en 404 et l'autorisation refusée en 403.
 */
class ApiExceptionRenderer
{
    private const MESSAGES = [
        400 => 'Requête invalide.',
        401 => 'Authentification requise.',
        403 => 'Accès interdit.',
        404 => 'Ressource introuvable.',
        405 => 'Méthode non autorisée.',
        409 => 'Conflit avec l’état actuel de la ressource.',
        413 => 'Fichier trop volumineux.',
        419 => 'Session expirée.',
        429 => 'Trop de requêtes. Réessayez dans un instant.',
    ];

    public static function register(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(fn (Request $r, Throwable $e) => self::wantsJson($r));

        $exceptions->render(function (ValidationException $e, Request $r) {
            return self::wantsJson($r) ? self::json('Les informations fournies sont invalides.', 422, ['errors' => $e->errors()]) : null;
        });

        $exceptions->render(function (AuthenticationException $e, Request $r) {
            return self::wantsJson($r) ? self::json(self::MESSAGES[401], 401) : null;
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $r) {
            if (! self::wantsJson($r)) {
                return null;
            }
            $status = $e->getStatusCode();
            $message = self::MESSAGES[$status] ?? ($status >= 500 ? 'Une erreur serveur est survenue.' : ($e->getMessage() ?: 'Erreur.'));

            return self::json($message, $status, [], $e->getHeaders());
        });

        $exceptions->render(function (Throwable $e, Request $r) {
            if (! self::wantsJson($r)) {
                return null;
            }
            $extra = config('app.debug') ? ['debug' => ['exception' => $e::class, 'message' => $e->getMessage()]] : [];

            return self::json('Une erreur serveur est survenue.', 500, $extra);
        });
    }

    private static function wantsJson(Request $r): bool
    {
        return $r->is('api/*') || $r->expectsJson();
    }

    private static function json(string $message, int $status, array $extra = [], array $headers = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message] + $extra, $status, $headers);
    }
}
