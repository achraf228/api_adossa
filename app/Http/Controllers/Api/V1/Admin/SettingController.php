<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function __construct(private SettingService $settings) {}

    public function index(): JsonResponse
    {
        return $this->ok(['settings' => $this->settings->all(), 'definitions' => $this->settings->definitions()], 'Paramètres récupérés avec succès.');
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        return $this->ok(['settings' => $this->settings->update($request->validated('settings'))], 'Paramètres enregistrés.');
    }
}
