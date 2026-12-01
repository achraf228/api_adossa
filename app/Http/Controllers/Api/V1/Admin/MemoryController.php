<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\MemoryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectionRequest;
use App\Http\Resources\MemoryResource;
use App\Models\Memory;
use App\Services\MemoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemoryController extends Controller
{
    public function __construct(private MemoryService $memories) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('moderate', Memory::class);
        $request->validate(['status' => ['nullable', Rule::enum(MemoryStatus::class)]]);

        $items = Memory::with('user:id,name')->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->latest()->paginate($this->perPage($request));

        return $this->paginated($items, MemoryResource::class);
    }

    public function approve(Request $request, Memory $memory): JsonResponse
    {
        $this->authorize('moderate', Memory::class);

        return $this->ok(new MemoryResource($this->memories->approve($memory, $request->user())->load('user:id,name')), 'Souvenir publié.');
    }

    public function reject(RejectionRequest $request, Memory $memory): JsonResponse
    {
        $this->authorize('moderate', Memory::class);

        return $this->ok(new MemoryResource($this->memories->reject($memory, $request->user(), $request->validated('rejection_reason'))->load('user:id,name')), 'Souvenir refusé.');
    }

    public function destroy(Memory $memory): JsonResponse
    {
        $this->authorize('delete', $memory);
        $this->memories->delete($memory);

        return $this->noContent();
    }
}
