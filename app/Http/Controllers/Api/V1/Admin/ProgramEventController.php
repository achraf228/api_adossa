<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveProgramEventRequest;
use App\Http\Resources\ProgramEventResource;
use App\Models\ProgramDay;
use App\Models\ProgramEvent;
use Illuminate\Http\JsonResponse;

/** Activités d'une journée du programme (les journées elles-mêmes se gèrent via l'édition). */
class ProgramEventController extends Controller
{
    public function store(SaveProgramEventRequest $request, ProgramDay $day): JsonResponse
    {
        $data = $request->validated();
        $data['position'] = $data['position'] ?? ((int) $day->events()->max('position') + 1);

        return $this->created(new ProgramEventResource($day->events()->create($data)), 'Activité ajoutée.');
    }

    public function update(SaveProgramEventRequest $request, ProgramEvent $event): JsonResponse
    {
        $event->update($request->validated());

        return $this->ok(new ProgramEventResource($event), 'Activité mise à jour.');
    }

    public function destroy(ProgramEvent $event): JsonResponse
    {
        $event->delete();

        return $this->noContent();
    }
}
