<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

/** Format de réponse unique : { success, message, data[, meta] }. */
trait RespondsWithJson
{
    protected function ok(mixed $data = null, string $message = 'Opération réussie.', int $status = 200): JsonResponse
    {
        return response()->json(['success' => true, 'message' => $message, 'data' => $this->resolveData($data)], $status);
    }

    protected function created(mixed $data = null, string $message = 'Ressource créée avec succès.'): JsonResponse
    {
        return $this->ok($data, $message, 201);
    }

    protected function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }

    /** @param class-string<JsonResource> $resource */
    protected function paginated(LengthAwarePaginator $paginator, string $resource, string $message = 'Liste récupérée avec succès.'): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resource::collection($paginator->getCollection())->resolve(request()),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ]);
    }

    protected function perPage(Request $request): int
    {
        $max = (int) config('adossa.pagination.max');

        return max(1, min((int) $request->query('per_page', config('adossa.pagination.default')), $max));
    }

    private function resolveData(mixed $data): mixed
    {
        return ($data instanceof JsonResource || $data instanceof ResourceCollection) ? $data->resolve(request()) : $data;
    }
}
