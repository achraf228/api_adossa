<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function publicSettings(SettingService $settings): JsonResponse
    {
        return $this->ok($settings->all(publicOnly: true), 'Paramètres publics récupérés avec succès.');
    }
}
