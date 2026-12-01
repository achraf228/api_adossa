<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMemoryRequest;
use App\Http\Resources\MemoryResource;
use App\Models\Memory;
use App\Services\MemoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $memories = Memory::published()->with('user:id,name')->latest()->paginate($this->perPage($request));

        return $this->paginated($memories, MemoryResource::class);
    }

    /** Souvenirs de l'utilisateur connecté (y compris ceux en attente de modération). */
    public function mine(Request $request): JsonResponse
    {
        return $this->paginated($request->user()->memories()->with('user:id,name')->latest()->paginate($this->perPage($request)), MemoryResource::class);
    }

    public function store(StoreMemoryRequest $request, MemoryService $service): JsonResponse
    {
        $memory = $service->submit($request->user(), $request->validated(), $request->file('photo'));

        return $this->created(new MemoryResource($memory->load('user:id,name')), 'Souvenir reçu : il sera publié après validation par la modération.');
    }
}
