<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate(['role' => ['nullable', Rule::enum(Role::class)], 'status' => ['nullable', Rule::enum(AccountStatus::class)]]);

        $items = User::query()
            ->when($request->query('role'), fn ($q, $r) => $q->where('role', $r))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('search'), function ($q, $s) {
                $like = '%'.addcslashes((string) $s, '%_\\').'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })->latest()->paginate($this->perPage($request));

        return $this->paginated($items, UserResource::class);
    }

    public function show(User $user): JsonResponse
    {
        return $this->ok(new UserResource($user), 'Utilisateur récupéré avec succès.');
    }

    public function store(SaveUserRequest $request): JsonResponse
    {
        return $this->created(new UserResource($this->users->create($request->validated())), 'Compte créé.');
    }

    public function update(SaveUserRequest $request, User $user): JsonResponse
    {
        return $this->ok(new UserResource($this->users->update($user, $request->user(), $request->validated())), 'Compte mis à jour.');
    }

    public function destroy(Request $request, int $user): JsonResponse
    {
        if ((string) $request->user()->getAuthIdentifier() === (string) $user) {
            throw new ApiException('Vous ne pouvez pas supprimer votre propre compte.', 403);
        }

        DB::transaction(function () use ($user): void {
            $target = User::query()->lockForUpdate()->find($user);
            if ($target !== null) {
                $target->tokens()->delete();
                $target->delete();
            }
        });

        return $this->ok(null, 'Utilisateur supprimé avec succès.');
    }
}
