<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            $db = 'ok';
        } catch (\Throwable) {
            $db = 'unavailable';
        }

        return $this->ok(['api' => 'ok', 'database' => $db, 'time' => now()->toIso8601String()], 'API ADOSSA-GADAO opérationnelle.');
    }
}
